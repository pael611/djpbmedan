<?php

namespace App\Http\Controllers;

use App\Models\Bidang;
use App\Models\NilaiAwalRisiko;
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

        return Risiko::with('bidang')
            ->when(! $user->isPrivileged(), fn ($q) => $q->where('bidang_id', $user->bidang_id));
    }

    private function aturan(Request $request): array
    {
        $rules = [
            'sasaran' => ['nullable', 'string'],
            'kejadian_risiko' => ['required', 'string', Rule::in(Risiko::DAFTAR_KEJADIAN_RISIKO)],
            'jenis_risiko' => ['required', Rule::in(array_keys(Risiko::JENIS_RISIKO))],
            'level_kemungkinan' => ['required', 'integer', 'between:1,5'],
            'level_dampak' => ['required', 'integer', 'between:1,5'],
            'triwulan' => ['required', 'integer', 'between:1,4'],
            'tahun' => ['required', 'integer', 'between:2020,2100'],
            'kategori_risiko' => ['nullable', Rule::in(array_keys(Risiko::KATEGORI_RISIKO))],
            'area_dampak' => ['nullable', 'string', 'max:120'],
            'bobot_area_dampak' => ['nullable', 'integer', 'between:1,7'],
            'urutan_judgement' => ['nullable', 'integer', 'between:1,100'],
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
        $triwulanEfektif = $request->filled('triwulan')
            ? (int) $request->input('triwulan')
            : ($bulan ? (int) ceil($bulan / 3) : null);

        $risiko = $this->scope($request)
            ->when($request->filled('tahun'), fn ($q) => $q->where('tahun', $request->tahun))
            ->when($triwulanEfektif, fn ($q) => $q->where('triwulan', $triwulanEfektif))
            ->when($request->user()->isPrivileged() && $request->filled('bidang_id'),
                fn ($q) => $q->where('bidang_id', $request->bidang_id))
            ->orderByPriority()
            ->paginate(15)->withQueryString();

        return view('risiko.index', [
            'risiko' => $risiko,
            'bulan' => $bulan,
            'daftarBulan' => DashboardController::DAFTAR_BULAN,
            'bidangList' => Bidang::orderBy('id')->get(),
        ]);
    }

    public function create(Request $request)
    {
        abort_unless($request->user()->isPrivileged(), 403, 'Hanya Admin atau SKKI yang dapat menambah kejadian risiko.');

        return view('risiko.form', [
            'risiko' => new Risiko(['tahun' => now()->year, 'triwulan' => ceil(now()->month / 3)]),
            'bidangList' => Bidang::all(),
            'nilaiAwalTahun' => null,
        ]);
    }

    public function store(Request $request)
    {
        abort_unless($request->user()->isPrivileged(), 403, 'Hanya Admin atau SKKI yang dapat menambah kejadian risiko.');

        $data = $request->validate($this->aturan($request));
        $profil = Risiko::profilUntuk($data['kejadian_risiko']);
        $data['sasaran'] = Risiko::sasaranUntuk($data['kejadian_risiko']) ?? (string) ($data['sasaran'] ?? '');

        if ($profil) {
            $data['kategori_risiko'] = $data['kategori_risiko'] ?? $profil['kategori_risiko'];
            $data['bobot_area_dampak'] = $data['bobot_area_dampak'] ?? $profil['bobot_area_dampak'];
            $data['area_dampak'] = $data['area_dampak']
                ?? Risiko::areaDampakUntuk($data['bobot_area_dampak'] ? (int) $data['bobot_area_dampak'] : null)
                ?? $profil['area_dampak'];
        } elseif (! empty($data['bobot_area_dampak']) && empty($data['area_dampak'])) {
            $data['area_dampak'] = Risiko::areaDampakUntuk((int) $data['bobot_area_dampak']);
        }

        $nilaiAwalTahun = $data['nilai_awal_tahun'] ?? null;
        unset($data['nilai_awal_tahun']);

        $risiko = Risiko::create($data);

        if ($request->user()->isAdministrator() && $nilaiAwalTahun !== null) {
            NilaiAwalRisiko::query()->updateOrCreate(
                ['tahun' => (int) $risiko->tahun, 'kejadian_risiko' => $risiko->kejadian_risiko],
                ['nilai_awal' => (int) $nilaiAwalTahun, 'updated_by' => $request->user()->id]
            );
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
        $triwulanEvaluasi = isset($periode['triwulan']) && $periode['triwulan'] !== ''
            ? (int) $periode['triwulan']
            : ($bulanEvaluasi ? (int) ceil($bulanEvaluasi / 3) : (int) ceil(now()->month / 3));
        $tahunEvaluasi = (int) ($periode['tahun'] ?? now()->year);

        if ($bulanEvaluasi) {
            $awalPeriode = CarbonImmutable::create($tahunEvaluasi, $bulanEvaluasi, 1)->startOfDay();
            $akhirPeriode = $awalPeriode->endOfMonth()->endOfDay();
        } else {
            $awalPeriode = CarbonImmutable::create($tahunEvaluasi, ($triwulanEvaluasi - 1) * 3 + 1, 1)->startOfDay();
            $akhirPeriode = $awalPeriode->addMonths(3)->subSecond();
        }
        $awalJendelaIru = $akhirPeriode->subMonths(6)->startOfDay();

        $risiko->load([
            'bidang',
            'rencana.progres' => fn ($query) => $query
                ->when($bulanEvaluasi, fn ($q) => $q->where('bulan', $bulanEvaluasi)->where('tahun', $tahunEvaluasi))
                ->orderByDesc('tahun')
                ->orderByDesc('bulan'),
            'rekomendasiRisiko' => fn ($query) => $query
                ->orderByDesc('tahun')
                ->orderByDesc('triwulan'),
            'indikatorIru.pemantauanIru' => fn ($query) => $query
                ->whereBetween('tanggal_pengukuran', [
                    $awalJendelaIru->toDateString(),
                    $akhirPeriode->toDateString(),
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

        $triwulanBasisRekomendasi = $request->filled('triwulan') || $bulanEvaluasi ? $triwulanEvaluasi : (int) $risiko->triwulan;
        $tahunBasisRekomendasi = $request->filled('tahun') ? $tahunEvaluasi : (int) $risiko->tahun;
        $triwulanRekomendasiBerikutnya = $triwulanBasisRekomendasi === 4 ? 1 : $triwulanBasisRekomendasi + 1;
        $tahunRekomendasiBerikutnya = $triwulanBasisRekomendasi === 4 ? $tahunBasisRekomendasi + 1 : $tahunBasisRekomendasi;
        $daftarBulan = DashboardController::DAFTAR_BULAN;

        return view('risiko.show', compact(
            'risiko',
            'bulanEvaluasi',
            'daftarBulan',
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
            ->value('nilai_awal');

        return view('risiko.form', [
            'risiko' => $risiko,
            'bidangList' => Bidang::all(),
            'nilaiAwalTahun' => $nilaiAwalTahun,
        ]);
    }

    public function update(Request $request, Risiko $risiko)
    {
        abort_unless($request->user()->isPrivileged(), 403, 'Hanya Admin atau SKKI yang dapat mengubah kejadian risiko.');

        $data = $request->validate($this->aturan($request));
        $data['sasaran'] = Risiko::sasaranUntuk($data['kejadian_risiko']) ?? (string) ($data['sasaran'] ?? '');
        if (! empty($data['bobot_area_dampak']) && empty($data['area_dampak'])) {
            $data['area_dampak'] = Risiko::areaDampakUntuk((int) $data['bobot_area_dampak']);
        }
        $nilaiAwalTahun = $data['nilai_awal_tahun'] ?? null;
        unset($data['nilai_awal_tahun']);

        $sebelum = $risiko->only([
            'bidang_id', 'kejadian_risiko', 'sasaran', 'jenis_risiko',
            'level_kemungkinan', 'level_dampak', 'besaran_risiko',
            'kategori_risiko', 'area_dampak', 'bobot_area_dampak', 'urutan_judgement',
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

        if ($request->user()->isAdministrator() && $request->has('nilai_awal_tahun')) {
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
            ->with([
                'rencana' => fn ($q) => $q->where('status_verifikasi', 'approved'),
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
            ->when($triwulanEfektif, fn ($q) => $q->where('triwulan', $triwulanEfektif))
            ->when($request->user()->isPrivileged() && $request->filled('bidang_id'),
                fn ($q) => $q->where('bidang_id', $request->bidang_id))
            ->orderByPriority()
            ->get();

        return view('risiko.laporan', [
            'risiko' => $risiko,
            'tahun' => $tahun,
            'bulan' => $bulan,
            'daftarBulan' => DashboardController::DAFTAR_BULAN,
            'bidangList' => Bidang::all(),
        ]);
    }
}
