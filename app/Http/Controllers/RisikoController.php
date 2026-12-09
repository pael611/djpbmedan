<?php

namespace App\Http\Controllers;

use App\Models\Bidang;
use App\Models\IndikatorRisiko;
use App\Models\NilaiAwalRisiko;
use App\Models\PemantauanIru;
use App\Models\PeriodeTerkunci;
use App\Models\Risiko;
use App\Models\RiwayatPerubahan;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class RisikoController extends Controller
{
    private function scope(Request $request)
    {
        $user = $request->user();

        return Risiko::with(['bidang', 'indikatorIru'])
            ->when(! $user->isPrivileged(), fn ($q) => $q->where('bidang_id', $user->bidang_id)->where('is_aktif', true));
    }

    private function aturan(Request $request): array
    {
        $rules = [
            'sasaran' => [Rule::requiredIf(fn () => Risiko::sasaranUntuk($request->input('kejadian_risiko')) === null), 'nullable', 'string'],
            'kejadian_risiko' => ['required', 'string', 'max:255'],
            'penyebab' => ['nullable', 'string'],
            'sistem_pengendalian' => ['nullable', 'string'],
            'penjelasan_lk' => ['nullable', 'string'],
            'penjelasan_ld' => ['nullable', 'string'],
            'kriteria_kemungkinan' => ['nullable', 'array'],
            'kriteria_kemungkinan.*' => ['integer', 'between:1,5'],
            'residual_lk' => ['nullable', 'integer', 'between:1,5'],
            'residual_ld' => ['nullable', 'integer', 'between:1,5'],
            'residual_lr' => ['nullable', 'integer', 'between:1,5'],
            'jenis_risiko' => ['required', Rule::in(array_keys(Risiko::JENIS_RISIKO))],
            'level_kemungkinan' => ['required', 'integer', 'between:1,5'],
            'level_dampak' => ['required', 'integer', 'between:1,5'],
            'triwulan' => ['nullable', 'integer', 'between:1,4'],
            'tahun' => ['required', 'integer', 'between:2020,2100'],
            'is_aktif' => ['nullable', 'boolean'],
            'kategori_risiko' => ['nullable', Rule::in(array_keys(Risiko::KATEGORI_RISIKO))],
            'area_dampak' => ['nullable', 'string', 'max:120'],
            'bobot_area_dampak' => ['nullable', 'integer', 'between:1,7'],
            'urutan_judgement' => ['nullable', 'integer', 'between:1,100'],
            'nilai_tahun_sebelumnya' => ['nullable', 'integer', 'between:1,25'],
            // Opsional penetapan IRU langsung saat tambah kejadian risiko baru
            'iru_nama_indikator' => ['nullable', 'string', 'max:150'],
            'iru_satuan' => ['nullable', 'required_with:iru_nama_indikator', 'string', 'max:50'],
            'iru_polarisasi' => ['nullable', 'required_with:iru_nama_indikator', Rule::in(['minimize', 'maximize', 'stabilize'])],
            'iru_batas_aman' => ['nullable', 'numeric'],
            'iru_batas_atas' => ['nullable', 'numeric'],
            'iru_batas_bawah' => ['nullable', 'numeric'],
            'iru_batas_aman_atas' => ['nullable', 'numeric'],
            'iru_batas_aman_bawah' => ['nullable', 'numeric'],
        ];

        if ($request->user()->isPrivileged()) {
            $rules['bidang_id'] = ['required', 'exists:bidang,id'];
        }

        if ($request->user()->isAdministrator()) {
            $rules['nilai_awal_tahun'] = ['nullable', 'integer', 'between:1,25'];
        }

        return $rules;
    }

    public function index(Request $request)
    {
        $bulan = $request->filled('bulan') ? (int) $request->input('bulan') : null;
        if ($bulan !== null && ($bulan < 1 || $bulan > 12)) {
            $bulan = null;
        }
        $triwulanFilter = $request->filled('triwulan') ? (int) $request->input('triwulan') : null;

        $query = $this->scope($request)
            ->with([
                'evaluasiBulanan' => fn ($q) => $q->orderByDesc('tahun')->orderByDesc('bulan'),
                'rencana.progres' => fn ($q) => $q->orderBy('tahun')->orderBy('bulan'),
            ])
            ->when($request->filled('tahun'), fn ($q) => $q->where('tahun', (int) $request->tahun))
            ->when($triwulanFilter, fn ($q) => $q->where('triwulan', $triwulanFilter))
            ->when($request->user()->isPrivileged() && $request->filled('bidang_id'),
                fn ($q) => $q->where('bidang_id', $request->bidang_id))
            ->orderByPriority();

        $risiko = (clone $query)->paginate(20)->withQueryString();
        $risiko->setCollection(
            $risiko->getCollection()->map(fn (Risiko $item): Risiko => $item->denganSkorPeriode($bulan, $triwulanFilter, (int) $item->tahun))
        );

        // Untuk PIC (bidang), kelompokkan tabel kejadian risiko per Tahun dengan progres per bulan (Jan-Des)
        $risikoPerTahun = ! $request->user()->isPrivileged()
            ? (clone $query)->get()
                ->map(fn (Risiko $item): Risiko => $item->denganSkorPeriode($bulan, $triwulanFilter, (int) $item->tahun))
                ->groupBy('tahun')
                ->sortKeysDesc()
            : collect();

        $nilaiAwalMap = NilaiAwalRisiko::query()
            ->get()
            ->mapWithKeys(fn (NilaiAwalRisiko $n): array => [
                $n->tahun.'|'.mb_strtolower(trim($n->kejadian_risiko)) => (int) $n->nilai_awal,
            ]);

        return view('risiko.index', [
            'risiko' => $risiko,
            'risikoPerTahun' => $risikoPerTahun,
            'nilaiAwalMap' => $nilaiAwalMap,
            'bulan' => $bulan,
            'daftarBulan' => DashboardController::DAFTAR_BULAN,
            'bidangList' => Bidang::orderBy('id')->get(),
        ]);
    }

    public function create(Request $request)
    {
        abort_unless($request->user()->isPrivileged(), 403, 'Hanya Admin atau SKKI yang dapat menambah kejadian risiko.');

        $tahunDefault = $request->filled('tahun')
            ? max(2020, min(2100, (int) $request->input('tahun')))
            : now()->year;
        $triwulanDefault = $request->filled('triwulan')
            ? max(1, min(4, (int) $request->input('triwulan')))
            : now()->quarter;

        return view('risiko.form', [
            'risiko' => new Risiko([
                'tahun' => $tahunDefault,
                'triwulan' => $triwulanDefault,
                'is_aktif' => true,
            ]),
            'bidangList' => Bidang::orderBy('id')->get(),
            'nilaiAwalTahun' => null,
        ]);
    }

    public function store(Request $request)
    {
        abort_unless($request->user()->isPrivileged(), 403, 'Hanya Admin atau SKKI yang dapat menambah kejadian risiko.');

        $data = $request->validate($this->aturan($request));
        $profil = Risiko::profilUntuk($data['kejadian_risiko']);
        $data['sasaran'] = Risiko::sasaranUntuk($data['kejadian_risiko'])
            ?? (string) ($data['sasaran'] ?? '');
        $data['triwulan'] = (int) ($data['triwulan'] ?? now()->quarter);
        $data['is_aktif'] = $request->has('is_aktif') ? $request->boolean('is_aktif') : true;

        if ($profil) {
            $data['kategori_risiko'] = $data['kategori_risiko'] ?? $profil['kategori_risiko'];
            $data['bobot_area_dampak'] = $data['bobot_area_dampak'] ?? $profil['bobot_area_dampak'];
            $data['area_dampak'] = $data['area_dampak']
                ?? Risiko::areaDampakUntuk($data['bobot_area_dampak'] ? (int) $data['bobot_area_dampak'] : null)
                ?? $profil['area_dampak'];
        } elseif (! empty($data['bobot_area_dampak']) && empty($data['area_dampak'])) {
            $data['area_dampak'] = Risiko::areaDampakUntuk((int) $data['bobot_area_dampak']);
        }

        $nilaiAwalTahun = $data['nilai_tahun_sebelumnya'] ?? $data['nilai_awal_tahun'] ?? null;
        $data['nilai_tahun_sebelumnya'] = $nilaiAwalTahun !== null ? (int) $nilaiAwalTahun : null;

        $iruInput = [
            'nama_indikator' => $data['iru_nama_indikator'] ?? null,
            'satuan' => $data['iru_satuan'] ?? null,
            'polarisasi' => $data['iru_polarisasi'] ?? null,
            'batas_aman' => $data['iru_batas_aman'] ?? null,
            'batas_atas' => $data['iru_batas_atas'] ?? null,
            'batas_bawah' => $data['iru_batas_bawah'] ?? null,
            'batas_aman_atas' => $data['iru_batas_aman_atas'] ?? null,
            'batas_aman_bawah' => $data['iru_batas_aman_bawah'] ?? null,
        ];

        unset(
            $data['nilai_awal_tahun'],
            $data['iru_nama_indikator'],
            $data['iru_satuan'],
            $data['iru_polarisasi'],
            $data['iru_batas_aman'],
            $data['iru_batas_atas'],
            $data['iru_batas_bawah'],
            $data['iru_batas_aman_atas'],
            $data['iru_batas_aman_bawah']
        );

        if (array_key_exists('kriteria_kemungkinan', $data)) {
            $data['kriteria_kemungkinan'] = collect($data['kriteria_kemungkinan'] ?? [])
                ->map(fn ($v) => (int) $v)
                ->filter(fn ($v) => $v >= 1 && $v <= 5)
                ->unique()
                ->sort()
                ->values()
                ->all();
        }
        $risiko = Risiko::create($data);

        if ($request->user()->isAdministrator() && $nilaiAwalTahun !== null) {
            NilaiAwalRisiko::query()->updateOrCreate(
                ['tahun' => (int) $risiko->tahun, 'kejadian_risiko' => $risiko->kejadian_risiko],
                ['nilai_awal' => (int) $nilaiAwalTahun, 'updated_by' => $request->user()->id]
            );
        }

        // Jika Admin langsung menetapkan Nilai IRU pada formulir input kejadian risiko
        if (! empty($iruInput['nama_indikator']) && ! empty($iruInput['polarisasi'])) {
            IndikatorRisiko::create([
                'risiko_id' => $risiko->id,
                'nama_indikator' => $iruInput['nama_indikator'],
                'satuan' => $iruInput['satuan'] ?: 'unit',
                'polarisasi' => $iruInput['polarisasi'],
                'batas_aman' => $iruInput['polarisasi'] === 'stabilize' ? null : $iruInput['batas_aman'],
                'batas_atas' => $iruInput['polarisasi'] === 'maximize' ? null : $iruInput['batas_atas'],
                'batas_bawah' => $iruInput['polarisasi'] === 'minimize' ? null : $iruInput['batas_bawah'],
                'batas_aman_atas' => $iruInput['polarisasi'] === 'stabilize' ? $iruInput['batas_aman_atas'] : null,
                'batas_aman_bawah' => $iruInput['polarisasi'] === 'stabilize' ? $iruInput['batas_aman_bawah'] : null,
                'periode_pemantauan' => 'bulanan',
                'jenis_konsolidasi' => 'tidak_ada',
                'penanggung_jawab' => 'Bidang '.($risiko->bidang?->nama ?? ''),
            ]);
        }

        return redirect()->route('risiko.show', $risiko)->with('success', 'Kejadian risiko berhasil ditambahkan.');
    }

    public function show(Request $request, Risiko $risiko)
    {
        abort_unless($risiko->bolehDiaksesOleh($request->user()), 403);

        $periode = $request->validate([
            'bulan' => ['nullable', 'integer', 'between:1,12'],
            'triwulan' => ['sometimes', 'nullable', 'integer', 'between:1,4'],
            'tahun' => ['sometimes', 'integer', 'between:2020,2100'],
        ]);
        $bulanEvaluasi = isset($periode['bulan']) && $periode['bulan'] !== '' ? (int) $periode['bulan'] : null;
        $triwulanEvaluasi = $bulanEvaluasi
            ? (int) ceil($bulanEvaluasi / 3)
            : (isset($periode['triwulan']) && $periode['triwulan'] !== ''
                ? (int) $periode['triwulan']
                : (int) ceil(now()->month / 3));
        $tahunEvaluasi = (int) ($periode['tahun'] ?? $risiko->tahun ?? now()->year);

        if ($bulanEvaluasi) {
            $awalPeriode = CarbonImmutable::create($tahunEvaluasi, $bulanEvaluasi, 1)->startOfDay();
            $akhirPeriode = $awalPeriode->endOfMonth()->endOfDay();
        } else {
            $awalPeriode = CarbonImmutable::create($tahunEvaluasi, ($triwulanEvaluasi - 1) * 3 + 1, 1)->startOfDay();
            $akhirPeriode = $awalPeriode->addMonths(3)->subSecond();
        }
        $awalJendelaIru = $akhirPeriode->subMonths(6)->startOfDay();

        $risiko->load([
            'formulirMitigasi',
            'bidang',
            'evaluasiBulanan' => fn ($query) => $query
                ->where('tahun', $tahunEvaluasi)
                ->orderBy('bulan'),
            'rencana' => fn ($query) => $query->orderBy('nomor_rencana')->orderBy('id'),
            'rencana.progres' => fn ($query) => $query
                ->when($bulanEvaluasi, fn ($q) => $q->where('bulan', $bulanEvaluasi)->where('tahun', $tahunEvaluasi))
                ->orderByDesc('tahun')
                ->orderByDesc('bulan'),
            'rekomendasiRisiko' => fn ($query) => $query
                ->orderByDesc('tahun')
                ->orderByDesc('triwulan'),
            'indikatorIru.pemantauanIru' => fn ($query) => $query
                ->whereBetween('tanggal_pengukuran', [
                    min($awalJendelaIru->toDateString(), $tahunEvaluasi.'-01-01'),
                    max($akhirPeriode->toDateString(), $tahunEvaluasi.'-12-31'),
                ])
                ->orderByDesc('tanggal_pengukuran'),
            'kejadianLed' => fn ($query) => $query
                ->whereBetween('terjadi_pada', [$awalPeriode, $akhirPeriode])
                ->orderByDesc('terjadi_pada'),
            'riwayatPerubahan' => fn ($query) => $query
                ->with('pelaku')
                ->limit(50),
        ]);

        $rekomendasiSebelumnya = $risiko->rekomendasiRisiko
            ->first(fn ($rekomendasi): bool => (int) $rekomendasi->tahun < $tahunEvaluasi
                || (int) $rekomendasi->tahun === $tahunEvaluasi
                    && (int) $rekomendasi->triwulan < $triwulanEvaluasi);
        $levelKemungkinanSebelumnya = $rekomendasiSebelumnya?->rekomendasi_level_kemungkinan
            ?? $risiko->level_kemungkinan;
        $kejadianLedTerverifikasi = $risiko->kejadianLed
            ->where('status_verifikasi', 'approved');
        $indikatorWaspada = $risiko->indikatorIru->filter(function ($indikator): bool {
            $terverifikasi = $indikator->pemantauanIru->where('status_verifikasi', 'approved')->first();

            return $terverifikasi !== null
                && $indikator->statusUntuk((float) $terverifikasi->nilai_aktual) !== 'Aman';
        });
        $indikatorTanpaDataTerkini = $risiko->indikatorIru->filter(
            fn ($indikator): bool => $indikator->pemantauanIru->where('status_verifikasi', 'approved')->isEmpty()
        );
        $adaPeringatanKemungkinan = $indikatorWaspada->isNotEmpty()
            || $kejadianLedTerverifikasi->isNotEmpty();
        $saranLevelKemungkinan = $adaPeringatanKemungkinan
            ? min(5, (int) $levelKemungkinanSebelumnya + 1)
            : null;

        $triwulanBasisRekomendasi = $request->filled('triwulan') || $bulanEvaluasi ? $triwulanEvaluasi : ((int) $risiko->tahun === now()->year ? now()->quarter : (int) $risiko->triwulan);
        $tahunBasisRekomendasi = $request->filled('tahun') ? $tahunEvaluasi : (int) $risiko->tahun;
        $triwulanRekomendasiBerikutnya = $triwulanBasisRekomendasi === 4 ? 1 : $triwulanBasisRekomendasi + 1;
        $tahunRekomendasiBerikutnya = $triwulanBasisRekomendasi === 4 ? $tahunBasisRekomendasi + 1 : $tahunBasisRekomendasi;
        $daftarBulan = DashboardController::DAFTAR_BULAN;
        $iruTahunanPerIndikator = PemantauanIru::query()
            ->whereIn('indikator_risiko_id', $risiko->indikatorIru->pluck('id'))
            ->whereYear('tanggal_pengukuran', $tahunEvaluasi)
            ->orderByDesc('tanggal_pengukuran')
            ->get()
            ->groupBy('indikator_risiko_id');
        $periodeTerkunci = PeriodeTerkunci::isTerkunci($tahunEvaluasi, $bulanEvaluasi ?? now()->month);
        $evaluasiBulanAktif = $risiko->evaluasiUntukPeriode($bulanEvaluasi, $triwulanEvaluasi, $tahunEvaluasi);

        return view('risiko.show', compact(
            'risiko',
            'evaluasiBulanAktif',
            'bulanEvaluasi',
            'daftarBulan',
            'iruTahunanPerIndikator',
            'periodeTerkunci',
            'triwulanEvaluasi',
            'tahunEvaluasi',
            'triwulanRekomendasiBerikutnya',
            'tahunRekomendasiBerikutnya',
            'awalPeriode',
            'akhirPeriode',
            'rekomendasiSebelumnya',
            'levelKemungkinanSebelumnya',
            'indikatorWaspada',
            'indikatorTanpaDataTerkini',
            'kejadianLedTerverifikasi',
            'adaPeringatanKemungkinan',
            'saranLevelKemungkinan'
        ));
    }

    public function edit(Request $request, Risiko $risiko)
    {
        abort_unless($request->user()->isPrivileged(), 403, 'Hanya Admin atau SKKI yang dapat mengubah kejadian risiko.');

        $nilaiAwalTahun = NilaiAwalRisiko::query()
            ->where('tahun', $risiko->tahun)
            ->where('kejadian_risiko', $risiko->kejadian_risiko)
            ->value('nilai_awal')
            ?? $risiko->nilai_tahun_sebelumnya;

        return view('risiko.form', [
            'risiko' => $risiko,
            'bidangList' => Bidang::orderBy('id')->get(),
            'nilaiAwalTahun' => $nilaiAwalTahun,
        ]);
    }

    public function update(Request $request, Risiko $risiko)
    {
        abort_unless($request->user()->isPrivileged(), 403, 'Hanya Admin atau SKKI yang dapat mengubah kejadian risiko.');

        $data = $request->validate($this->aturan($request));
        $data['sasaran'] = Risiko::sasaranUntuk($data['kejadian_risiko'])
            ?? (trim((string) ($data['sasaran'] ?? '')) !== '' ? $data['sasaran'] : $risiko->sasaran);
        $data['triwulan'] = (int) ($data['triwulan'] ?? $risiko->triwulan ?? now()->quarter);
        $data['is_aktif'] = $request->has('is_aktif') ? $request->boolean('is_aktif') : $risiko->is_aktif;

        if (! empty($data['bobot_area_dampak']) && empty($data['area_dampak'])) {
            $data['area_dampak'] = Risiko::areaDampakUntuk((int) $data['bobot_area_dampak']);
        }

        $nilaiAwalTahun = $data['nilai_tahun_sebelumnya'] ?? $data['nilai_awal_tahun'] ?? null;
        if ($request->has('nilai_tahun_sebelumnya') || $request->has('nilai_awal_tahun')) {
            $data['nilai_tahun_sebelumnya'] = $nilaiAwalTahun !== null ? (int) $nilaiAwalTahun : null;
        }

        unset(
            $data['nilai_awal_tahun'],
            $data['iru_nama_indikator'],
            $data['iru_satuan'],
            $data['iru_polarisasi'],
            $data['iru_batas_aman'],
            $data['iru_batas_atas'],
            $data['iru_batas_bawah'],
            $data['iru_batas_aman_atas'],
            $data['iru_batas_aman_bawah']
        );

        if ($request->has('kriteria_kemungkinan_submitted')) {
            $data['kriteria_kemungkinan'] = collect($data['kriteria_kemungkinan'] ?? [])
                ->map(fn ($v) => (int) $v)
                ->filter(fn ($v) => $v >= 1 && $v <= 5)
                ->unique()
                ->sort()
                ->values()
                ->all();
        }

        $sebelum = $risiko->only([
            'bidang_id', 'kejadian_risiko', 'sasaran', 'jenis_risiko',
            'level_kemungkinan', 'level_dampak', 'besaran_risiko', 'level_risiko',
            'residual_lk', 'residual_ld', 'residual_lr', 'kriteria_kemungkinan',
            'nilai_tahun_sebelumnya', 'is_aktif', 'kategori_risiko',
            'area_dampak', 'bobot_area_dampak', 'urutan_judgement',
        ]);

        $risiko->update($data);

        RiwayatPerubahan::catat(
            modelType: 'risiko',
            modelId: $risiko->id,
            aksi: 'edited',
            risikoId: $risiko->id,
            ringkasan: "Perubahan Risiko #{$risiko->id}: {$risiko->kejadian_risiko}",
            dataSebelum: $sebelum,
            dataSesudah: $risiko->only(array_keys($sebelum)),
            dilakukanOleh: $request->user()->id
        );

        if ($request->user()->isAdministrator() && ($request->has('nilai_tahun_sebelumnya') || $request->has('nilai_awal_tahun'))) {
            if ($nilaiAwalTahun === null) {
                NilaiAwalRisiko::query()
                    ->where('tahun', (int) $risiko->tahun)
                    ->where('kejadian_risiko', $risiko->kejadian_risiko)
                    ->delete();
            } else {
                NilaiAwalRisiko::query()->updateOrCreate(
                    ['tahun' => (int) $risiko->tahun, 'kejadian_risiko' => $risiko->kejadian_risiko],
                    ['nilai_awal' => (int) $nilaiAwalTahun, 'updated_by' => $request->user()->id]
                );
            }
        }

        return redirect()->route('risiko.show', $risiko)->with('success', 'Kejadian risiko diperbarui.');
    }

    public function destroy(Request $request, Risiko $risiko)
    {
        abort_unless($request->user()->isPrivileged(), 403, 'Hanya Admin atau SKKI yang dapat menghapus kejadian risiko.');

        $snapshot = $risiko->toArray();
        $risikoId = $risiko->id;
        $kejadian = $risiko->kejadian_risiko;

        $risiko->delete();

        RiwayatPerubahan::catat(
            modelType: 'risiko',
            modelId: $risikoId,
            aksi: 'deleted',
            risikoId: null,
            ringkasan: "Penghapusan Risiko #{$risikoId}: {$kejadian}",
            dataSebelum: $snapshot,
            dilakukanOleh: $request->user()->id
        );

        return redirect()->route('risiko.index')->with('success', 'Kejadian risiko dihapus.');
    }

    /** Laporan gabungan perbulanan/triwulanan: Risiko + Rencana Mitigasi + Progres (hanya data terverifikasi). */
    public function laporan(Request $request)
    {
        $tahun = (int) $request->input('tahun', now()->year);
        $bulan = $request->filled('bulan') ? (int) $request->input('bulan') : null;
        if ($bulan !== null && ($bulan < 1 || $bulan > 12)) {
            $bulan = null;
        }
        $triwulanEfektif = $request->filled('triwulan')
            ? (int) $request->input('triwulan')
            : ($bulan ? (int) ceil($bulan / 3) : null);

        $risiko = $this->scope($request)
            ->where('is_aktif', true)
            ->with([
                'evaluasiBulanan' => fn ($q) => $q->where('tahun', $tahun)->orderByDesc('bulan'),
                'rencana' => fn ($q) => $q->where('status_verifikasi', 'approved')->orderBy('nomor_rencana')->orderBy('id'),
                'rencana.progres' => fn ($q) => $q
                    ->where('status_verifikasi', 'approved')
                    ->when($bulan, fn ($query) => $query->where('bulan', $bulan)->where('tahun', $tahun))
                    ->orderBy('tahun')
                    ->orderBy('bulan'),
                'rekomendasiRisiko' => fn ($query) => $query
                    ->where('tahun', $tahun)
                    ->when($triwulanEfektif, fn ($query) => $query->where('triwulan', $triwulanEfektif))
                    ->orderByDesc('tahun')
                    ->orderByDesc('triwulan'),
            ])
            ->where('tahun', $tahun)
            ->when($request->user()->isPrivileged() && $request->filled('bidang_id'),
                fn ($q) => $q->where('bidang_id', $request->bidang_id))
            ->orderByPriority()
            ->get()
            ->map(fn (Risiko $item): Risiko => $item->denganSkorPeriode($bulan, $triwulanEfektif, $tahun))
            ->values();

        return view('risiko.laporan', [
            'risiko' => $risiko,
            'tahun' => $tahun,
            'bulan' => $bulan,
            'daftarBulan' => DashboardController::DAFTAR_BULAN,
            'bidangList' => Bidang::orderBy('id')->get(),
        ]);
    }
}
