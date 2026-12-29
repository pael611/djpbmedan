<?php

namespace App\Http\Controllers;

use App\Models\Bidang;
use App\Models\IndikatorRisiko;
use App\Models\NilaiAwalRisiko;
use App\Models\PeriodeTerkunci;
use App\Models\PermintaanPersetujuan;
use App\Models\Risiko;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

class DashboardController extends Controller
{
    public const DAFTAR_BULAN = [
        1 => 'Januari',
        2 => 'Februari',
        3 => 'Maret',
        4 => 'April',
        5 => 'Mei',
        6 => 'Juni',
        7 => 'Juli',
        8 => 'Agustus',
        9 => 'September',
        10 => 'Oktober',
        11 => 'November',
        12 => 'Desember',
    ];

    /** Arahkan user sesuai role setelah login. */
    public function home(Request $request)
    {
        return $request->user()->isPrivileged()
            ? redirect()->route('dashboard.index')
            : redirect()->route('dashboard.bidang');
    }

    /**
     * Dashboard Master (ADMIN & SKKI):
     * - Matriks 5x5 per bulan/triwulan (kosong bila bulan terpilih belum memiliki isian)
     * - Tabel Daftar Kejadian Risiko aktif tahun berjalan (urut Prioritas Mitigasi) dengan kolom P(Y) awal tahun dan Q1..Q4
     * - Riwayat IRU 3 tahun
     */
    public function index(Request $request)
    {
        [$tahun, $triwulan, $bulan] = $this->filter($request);
        $triwulanEfektif = $triwulan ?? ($bulan ? (int) ceil($bulan / 3) : null);
        $kuartalAktif = $triwulanEfektif ?? now()->quarter;
        $labelAwalTahun = 'P'.substr((string) $tahun, -2);
        $labelKuartal = 'Q'.$kuartalAktif;

        // Seluruh kejadian risiko aktif yang berlaku pada tahun berjalan
        $risikoTahunIni = Risiko::with([
            'bidang',
            'evaluasiBulanan' => fn ($q) => $q
                ->where('tahun', $tahun)
                ->orderByDesc('bulan'),
            'indikatorIru.pemantauanIru' => fn ($q) => $q
                ->whereYear('tanggal_pengukuran', $tahun)
                ->where('status_verifikasi', 'approved')
                ->orderByDesc('tanggal_pengukuran'),
            'rencana.progres' => fn ($q) => $q
                ->where('tahun', $tahun)
                ->where('status_verifikasi', 'approved')
                ->orderByDesc('bulan'),
            'rekomendasiRisiko' => fn ($query) => $query
                ->where('tahun', $tahun)
                ->orderByDesc('triwulan'),
        ])
            ->where('tahun', $tahun)
            ->where('is_aktif', true)
            ->when($request->filled('bidang_id'), fn ($q) => $q->where('bidang_id', $request->bidang_id))
            ->orderByPriority()
            ->get();

        // Filter matriks sesuai periode bulan/triwulan yang dipilih & terapkan skor evaluasi bulanan jika ada
        $risiko = $risikoTahunIni->filter(function (Risiko $item) use ($bulan, $triwulan): bool {
            if ($bulan !== null) {
                $adaEvalBulan = $item->evaluasiBulanan->contains('bulan', $bulan);
                $adaProgresBulan = $item->rencana->flatMap->progres->contains('bulan', $bulan);
                $adaIruBulan = $item->indikatorIru->flatMap->pemantauanIru
                    ->contains(fn ($p) => $p->tanggal_pengukuran && (int) $p->tanggal_pengukuran->month === $bulan);
                $cocokTriwulan = (int) $item->triwulan === (int) ceil($bulan / 3);

                return $adaEvalBulan || $adaProgresBulan || $adaIruBulan || $cocokTriwulan;
            }

            if ($triwulan !== null) {
                return $item->evaluasiBulanan->contains(fn ($e) => (int) ceil($e->bulan / 3) === $triwulan)
                    || (int) $item->triwulan === $triwulan
                    || $item->rekomendasiRisiko->contains('triwulan', $triwulan)
                    || $item->rencana->flatMap->progres->contains(fn ($p) => (int) ceil($p->bulan / 3) === $triwulan);
            }

            return true;
        })->map(fn (Risiko $item): Risiko => $item->denganSkorPeriode($bulan, $triwulan, $tahun))->values();

        $nilaiAwalMap = NilaiAwalRisiko::query()
            ->where('tahun', $tahun)
            ->get()
            ->keyBy('kejadian_risiko');

        // Susun tabel Daftar Kejadian Risiko dinamis (seluruh risiko aktif tahun berjalan; kosong jika semua dinonaktifkan)
        $daftarKejadian = [];
        $groupedRisiko = $risikoTahunIni->groupBy('kejadian_risiko');
        $sudahAdaPenetapanTahun = Risiko::query()
            ->where('tahun', $tahun)
            ->when($request->filled('bidang_id'), fn ($q) => $q->where('bidang_id', $request->bidang_id))
            ->exists();
        $semuaNamaKejadian = $risikoTahunIni->isNotEmpty()
            ? $groupedRisiko->keys()->all()
            : ($sudahAdaPenetapanTahun ? [] : array_values(Risiko::DAFTAR_KEJADIAN_RISIKO));

        $nomorIndex = 1;
        foreach ($semuaNamaKejadian as $namaKejadian) {
            $profil = Risiko::profilUntuk($namaKejadian);
            $kandidatRisiko = $groupedRisiko->get($namaKejadian, collect());
            $risikoUtama = $kandidatRisiko->first();

            $nilaiAwal = $nilaiAwalMap->get($namaKejadian)?->nilai_awal
                ?? $risikoUtama?->nilai_tahun_sebelumnya;

            // Nilai Q1..Q4: ambil nilai dari bulan terbaru pada kuartal tersebut; kosong (null) jika belum ada isian
            $nilaiPerKuartal = [];
            for ($q = 1; $q <= 4; $q++) {
                $bulanAwalQ = ($q - 1) * 3 + 1;
                $bulanAkhirQ = $q * 3;
                $nilaiQ = null;

                if ($risikoUtama) {
                    // Prioritas 1: Penilaian besaran risiko bulan terbaru dalam triwulan ini (evaluasi_risiko_bulanan)
                    $evalBulanTerbaruQ = $risikoUtama->evaluasiBulanan->first(
                        fn ($e) => (int) $e->bulan >= $bulanAwalQ && (int) $e->bulan <= $bulanAkhirQ
                    );
                    if ($evalBulanTerbaruQ) {
                        $nilaiQ = (int) $evalBulanTerbaruQ->besaran_risiko;
                    } else {
                        $rekomQ = $risikoUtama->rekomendasiRisiko->firstWhere('triwulan', $q);
                        if ($rekomQ && $rekomQ->rekomendasi_besaran) {
                            $nilaiQ = (int) $rekomQ->rekomendasi_besaran;
                        } else {
                            $adaAktivitasBulanQ = $risikoUtama->rencana->flatMap->progres
                                ->contains(fn ($p) => (int) $p->bulan >= $bulanAwalQ && (int) $p->bulan <= $bulanAkhirQ)
                                || $risikoUtama->indikatorIru->flatMap->pemantauanIru
                                    ->contains(fn ($p) => $p->tanggal_pengukuran && (int) $p->tanggal_pengukuran->quarter === $q)
                                || (int) $risikoUtama->triwulan === $q;

                            if ($adaAktivitasBulanQ) {
                                $nilaiQ = (int) $risikoUtama->besaran_risiko;
                            }
                        }
                    }
                }

                $nilaiPerKuartal[$q] = $nilaiQ;
            }

            $nilaiKuartalAktif = $nilaiPerKuartal[$kuartalAktif] ?? null;
            $besaranUntukUrut = $nilaiKuartalAktif ?? $risikoUtama?->besaran_risiko ?? $nilaiAwal ?? ($profil['besaran_awal_2026'] ?? 0);
            $urutanArea = (int) ($risikoUtama?->bobot_area_dampak ?? $profil['bobot_area_dampak'] ?? 99);
            $kategori = $risikoUtama?->kategori_risiko ?? ($profil['kategori_risiko'] ?? null);
            $urutanKategori = $kategori ? (Risiko::KATEGORI_RISIKO[$kategori] ?? 7) : 7;
            $urutanJudgement = (int) ($risikoUtama?->urutan_judgement ?? 9999);

            $residualBesaran = $risikoUtama?->besaranResidualHarapan();
            $daftarKejadian[] = [
                'no' => array_search($namaKejadian, Risiko::DAFTAR_KEJADIAN_RISIKO, true) ?: $nomorIndex,
                'kejadian_risiko' => $namaKejadian,
                'bidang_nama' => $risikoUtama?->bidang?->nama,
                'nilai_awal' => $nilaiAwal,
                'klasifikasi_awal' => $nilaiAwal ? Risiko::klasifikasi($nilaiAwal) : null,
                'nilai_kuartal' => $nilaiKuartalAktif,
                'klasifikasi_kuartal' => $nilaiKuartalAktif ? Risiko::klasifikasi($nilaiKuartalAktif) : null,
                'kuartal' => $nilaiPerKuartal,
                'residual_lk' => $risikoUtama?->residual_lk,
                'residual_ld' => $risikoUtama?->residual_ld,
                'residual_lr' => $risikoUtama?->residual_lr,
                'residual_besaran' => $residualBesaran,
                'klasifikasi_residual' => $residualBesaran ? Risiko::klasifikasi($residualBesaran) : null,
                'risiko_id' => $risikoUtama?->id,
                'area_dampak' => $risikoUtama?->area_dampak ?? ($profil['area_dampak'] ?? null),
                'kategori_risiko' => $kategori,
                'besaran_sort' => (int) $besaranUntukUrut,
                'area_sort' => $urutanArea,
                'kategori_sort' => $urutanKategori,
                'judgement_sort' => $urutanJudgement,
            ];
            $nomorIndex++;
        }

        // Urutkan Daftar Kejadian Risiko berdasarkan Prioritas Mitigasi (Besaran DESC -> Area Dampak 1..7 ASC -> Kategori 1..6 ASC -> Judgement ASC)
        usort($daftarKejadian, function (array $a, array $b): int {
            return ($b['besaran_sort'] <=> $a['besaran_sort'])
                ?: ($a['area_sort'] <=> $b['area_sort'])
                ?: ($a['kategori_sort'] <=> $b['kategori_sort'])
                ?: ($a['judgement_sort'] <=> $b['judgement_sort'])
                ?: ($a['no'] <=> $b['no']);
        });

        foreach ($daftarKejadian as $index => &$item) {
            $item['prioritas'] = $index + 1;
        }
        unset($item);

        $opsiKejadianIru = collect($semuaNamaKejadian)
            ->merge(Risiko::DAFTAR_KEJADIAN_RISIKO)
            ->unique()
            ->values();

        $kejadianTerpilih = $request->input('kejadian_risiko');
        if (! $kejadianTerpilih || ! $opsiKejadianIru->contains($kejadianTerpilih)) {
            $kejadianTerpilih = $opsiKejadianIru->first() ?? Risiko::DAFTAR_KEJADIAN_RISIKO[1];
        }

        $indikatorRiwayat = IndikatorRisiko::query()
            ->with([
                'risiko.bidang',
                'pemantauanIru' => fn ($query) => $query
                    ->where('status_verifikasi', 'approved')
                    ->whereBetween('tanggal_pengukuran', [
                        ($tahun - 2).'-01-01',
                        $tahun.'-12-31',
                    ])
                    ->orderByDesc('tanggal_pengukuran'),
            ])
            ->whereHas('risiko', function ($query) use ($kejadianTerpilih, $request): void {
                $query->where('kejadian_risiko', $kejadianTerpilih)
                    ->where('is_aktif', true)
                    ->when($request->filled('bidang_id'), fn ($q) => $q->where('bidang_id', $request->bidang_id));
            })
            ->orderBy('id')
            ->get();

        // Ringkasan kepatuhan pelaporan bulanan lintas bidang (Admin / SKKI)
        $bulanKepatuhan = $bulan ?? now()->month;
        $periodeTerkunci = PeriodeTerkunci::isTerkunci($tahun, $bulanKepatuhan);
        $risikoSemuaStatus = Risiko::with([
            'bidang',
            'rencana.progres' => fn ($q) => $q->where('tahun', $tahun)->where('bulan', $bulanKepatuhan),
            'indikatorIru.pemantauanIru' => fn ($q) => $q->whereYear('tanggal_pengukuran', $tahun)->whereMonth('tanggal_pengukuran', $bulanKepatuhan),
        ])
            ->where('tahun', $tahun)
            ->where('is_aktif', true)
            ->get()
            ->groupBy('bidang_id');

        $bidangList = Bidang::orderBy('id')->get();
        $kepatuhanPerBidang = $bidangList->map(function (Bidang $b) use ($risikoSemuaStatus): array {
            $items = $risikoSemuaStatus->get($b->id, collect());
            $total = $items->count();
            $progresTerisi = $items->filter(fn (Risiko $r) => $r->rencana->flatMap->progres->whereIn('status_verifikasi', ['approved', 'pending'])->isNotEmpty())->count();
            $iruTerisi = $items->filter(fn (Risiko $r) => $r->indikatorIru->flatMap->pemantauanIru->whereIn('status_verifikasi', ['approved', 'pending'])->isNotEmpty())->count();
            $menunggu = $items->sum(fn (Risiko $r) => $r->rencana->where('status_verifikasi', 'pending')->count()
                + $r->rencana->flatMap->progres->where('status_verifikasi', 'pending')->count()
                + $r->indikatorIru->flatMap->pemantauanIru->where('status_verifikasi', 'pending')->count());

            return [
                'bidang' => $b,
                'total' => $total,
                'progres_terisi' => $progresTerisi,
                'iru_terisi' => $iruTerisi,
                'menunggu' => $menunggu,
            ];
        })->filter(fn (array $row) => $row['total'] > 0)->values();

        return view('dashboard.index', [
            'risiko' => $risiko,
            'matriksSaatIni' => $this->petakan($risiko, false),
            'matriksProyeksi' => $this->petakan($risiko, true),
            'bidangList' => $bidangList,
            'tahun' => $tahun,
            'triwulan' => $triwulan,
            'bulan' => $bulan,
            'bulanKepatuhan' => $bulanKepatuhan,
            'periodeTerkunci' => $periodeTerkunci,
            'kepatuhanPerBidang' => $kepatuhanPerBidang,
            'daftarBulan' => self::DAFTAR_BULAN,
            'kuartalAktif' => $kuartalAktif,
            'labelAwalTahun' => $labelAwalTahun,
            'labelKuartal' => $labelKuartal,
            'daftarKejadian' => $daftarKejadian,
            'opsiKejadianIru' => $opsiKejadianIru,
            'kejadianTerpilih' => $kejadianTerpilih,
            'indikatorRiwayat' => $indikatorRiwayat,
            'ringkasan' => $risiko->groupBy('warna_risiko')->map->count(),
        ]);
    }

    /** Simpan/perbarui nilai risiko awal tahun (P25/P26, dst.) — khusus ADMIN. */
    public function updateNilaiAwal(Request $request): RedirectResponse
    {
        abort_unless($request->user()->isAdministrator(), 403);

        if ($request->has('nilai_awal_batch')) {
            $data = $request->validate([
                'tahun' => ['required', 'integer', 'between:2020,2100'],
                'nilai_awal_batch' => ['required', 'array'],
                'nilai_awal_batch.*' => ['nullable', 'integer', 'between:1,25'],
            ]);

            foreach ($data['nilai_awal_batch'] as $kunci => $nilai) {
                $namaKejadian = is_numeric($kunci) && isset(Risiko::DAFTAR_KEJADIAN_RISIKO[(int) $kunci])
                    ? Risiko::DAFTAR_KEJADIAN_RISIKO[(int) $kunci]
                    : (string) $kunci;

                if ($nilai === null || $nilai === '') {
                    NilaiAwalRisiko::query()
                        ->where('tahun', (int) $data['tahun'])
                        ->where('kejadian_risiko', $namaKejadian)
                        ->delete();
                    Risiko::query()
                        ->where('tahun', (int) $data['tahun'])
                        ->where('kejadian_risiko', $namaKejadian)
                        ->update(['nilai_tahun_sebelumnya' => null]);
                } else {
                    NilaiAwalRisiko::query()->updateOrCreate(
                        [
                            'tahun' => (int) $data['tahun'],
                            'kejadian_risiko' => $namaKejadian,
                        ],
                        [
                            'nilai_awal' => (int) $nilai,
                            'updated_by' => $request->user()->id,
                        ]
                    );
                    Risiko::query()
                        ->where('tahun', (int) $data['tahun'])
                        ->where('kejadian_risiko', $namaKejadian)
                        ->update(['nilai_tahun_sebelumnya' => (int) $nilai]);
                }
            }

            $label = 'P'.substr((string) $data['tahun'], -2);

            return back()->with('success', "Seluruh nilai awal tahun ({$label}) berhasil disimpan.");
        }

        $data = $request->validate([
            'tahun' => ['required', 'integer', 'between:2020,2100'],
            'kejadian_risiko' => ['required', 'string', 'max:255'],
            'nilai_awal' => ['nullable', 'integer', 'between:1,25'],
        ]);

        if ($data['nilai_awal'] === null) {
            NilaiAwalRisiko::query()
                ->where('tahun', $data['tahun'])
                ->where('kejadian_risiko', $data['kejadian_risiko'])
                ->delete();
            Risiko::query()
                ->where('tahun', (int) $data['tahun'])
                ->where('kejadian_risiko', $data['kejadian_risiko'])
                ->update(['nilai_tahun_sebelumnya' => null]);

            return back()->with('success', 'Nilai awal tahun risiko dihapus.');
        }

        NilaiAwalRisiko::query()->updateOrCreate(
            [
                'tahun' => (int) $data['tahun'],
                'kejadian_risiko' => $data['kejadian_risiko'],
            ],
            [
                'nilai_awal' => (int) $data['nilai_awal'],
                'updated_by' => $request->user()->id,
            ]
        );
        Risiko::query()
            ->where('tahun', (int) $data['tahun'])
            ->where('kejadian_risiko', $data['kejadian_risiko'])
            ->update(['nilai_tahun_sebelumnya' => (int) $data['nilai_awal']]);

        $label = 'P'.substr((string) $data['tahun'], -2);

        return back()->with('success', "Nilai awal tahun ({$label}) berhasil disimpan.");
    }

    /** Dashboard khusus bidang: matriks + tabel kejadian risiko terpisah per tahun dengan progres per bulan (Jan–Des). */
    public function bidang(Request $request)
    {
        $user = $request->user();
        abort_if(! $user->bidang_id, 403, 'Akun Anda belum ditautkan ke bidang.');

        [$tahun, $triwulan, $bulan] = $this->filter($request);
        $triwulanEfektif = $triwulan ?? ($bulan ? (int) ceil($bulan / 3) : null);

        $semuaRisikoBidang = Risiko::with([
            'bidang',
            'formulirMitigasi.disetujuiKabidOleh',
            'formulirMitigasi.verifikator',
            'evaluasiBulanan' => fn ($q) => $q->orderByDesc('tahun')->orderByDesc('bulan'),
            'indikatorIru.pemantauanIru' => fn ($q) => $q->orderByDesc('tanggal_pengukuran'),
            'rencana.progres' => fn ($q) => $q->orderBy('tahun')->orderBy('bulan'),
            'kejadianLed' => fn ($q) => $q->orderByDesc('terjadi_pada'),
            'rekomendasiRisiko' => fn ($query) => $query->orderByDesc('tahun')->orderByDesc('triwulan'),
        ])
            ->where('bidang_id', $user->bidang_id)
            ->where('is_aktif', true)
            ->orderByDesc('tahun')
            ->orderByPriority()
            ->get();

        // Seluruh risiko aktif tahun berjalan tetap tampil di Matriks Bidang pada setiap bulan/triwulan,
        // dengan skor LK/LD/Besaran otomatis mengikuti evaluasi bulanan Admin untuk periode terpilih.
        $risiko = $semuaRisikoBidang
            ->where('tahun', $tahun)
            ->map(fn (Risiko $item): Risiko => $item->denganSkorPeriode($bulan, $triwulanEfektif, $tahun))
            ->values();

        $risikoPerTahun = $semuaRisikoBidang->groupBy('tahun')->sortKeysDesc();

        // Checklist Kewajiban Bulan Ini & Daftar Pengajuan Ditolak untuk PIC Bidang
        $bulanKewajiban = $bulan ?? now()->month;
        $periodeTerkunci = PeriodeTerkunci::isTerkunci($tahun, $bulanKewajiban);
        $risikoAktifTahun = $semuaRisikoBidang->where('tahun', $tahun)->values();
        $daftarBelumLengkap = collect();
        $daftarDitolak = collect();
        $daftarStatusApproval = collect();
        $ringkasanApproval = [
            'pending_kabid' => 0,
            'pending' => 0,
            'rejected' => 0,
            'approved' => 0,
        ];
        $sudahProgres = 0;
        $sudahIru = 0;

        $catatStatus = function (string $status, array $item) use (&$ringkasanApproval, $daftarStatusApproval): void {
            if (array_key_exists($status, $ringkasanApproval)) {
                $ringkasanApproval[$status]++;
            }
            if (in_array($status, ['pending_kabid', 'pending', 'rejected'], true)) {
                $daftarStatusApproval->push(array_merge($item, ['status' => $status]));
            }
        };

        foreach ($risikoAktifTahun as $r) {
            $adaProgres = $r->rencana->flatMap->progres
                ->where('tahun', $tahun)
                ->where('bulan', $bulanKewajiban)
                ->whereIn('status_verifikasi', ['approved', 'pending', 'pending_kabid'])
                ->isNotEmpty();
            $adaIru = $r->indikatorIru->flatMap->pemantauanIru
                ->filter(fn ($p) => $p->tanggal_pengukuran && (int) $p->tanggal_pengukuran->year === $tahun && (int) $p->tanggal_pengukuran->month === $bulanKewajiban)
                ->whereIn('status_verifikasi', ['approved', 'pending', 'pending_kabid'])
                ->isNotEmpty();

            if ($adaProgres) {
                $sudahProgres++;
            }
            if ($adaIru) {
                $sudahIru++;
            }
            if (! $adaProgres || (! $adaIru && $r->indikatorIru->isNotEmpty())) {
                $daftarBelumLengkap->push([
                    'risiko' => $r,
                    'butuh_progres' => ! $adaProgres,
                    'butuh_iru' => ! $adaIru && $r->indikatorIru->isNotEmpty(),
                ]);
            }

            if ($fm = $r->formulirMitigasi) {
                $catatStatus((string) $fm->status_verifikasi, [
                    'risiko_id' => $r->id,
                    'kejadian' => $r->kejadian_risiko,
                    'jenis' => 'Formulir Mitigasi',
                    'alasan' => $fm->catatan_verifikasi ?: $fm->catatan_kabid,
                    'url' => route('formulir-mitigasi.index', ['tahun' => $tahun]),
                    'updated_at' => $fm->updated_at,
                ]);
                if ($fm->status_verifikasi === 'rejected') {
                    $daftarDitolak->push([
                        'risiko_id' => $r->id,
                        'kejadian' => $r->kejadian_risiko,
                        'jenis' => 'Formulir Mitigasi',
                        'alasan' => $fm->catatan_verifikasi ?: $fm->catatan_kabid,
                        'url' => route('formulir-mitigasi.index', ['tahun' => $tahun]),
                    ]);
                }
            }

            foreach ($r->rencana as $ren) {
                $urlRisiko = route('risiko.show', ['risiko' => $r->id, 'tahun' => $tahun, 'bulan' => $bulanKewajiban]);
                $catatStatus((string) $ren->status_verifikasi, [
                    'risiko_id' => $r->id,
                    'kejadian' => $r->kejadian_risiko,
                    'jenis' => 'Rencana Mitigasi',
                    'alasan' => $ren->catatan_verifikasi ?: $ren->catatan_kabid,
                    'url' => $urlRisiko,
                    'updated_at' => $ren->updated_at,
                ]);
                if ($ren->status_verifikasi === 'rejected') {
                    $daftarDitolak->push([
                        'risiko_id' => $r->id,
                        'kejadian' => $r->kejadian_risiko,
                        'jenis' => 'Rencana Mitigasi',
                        'alasan' => $ren->catatan_verifikasi ?: $ren->catatan_kabid,
                        'url' => $urlRisiko,
                    ]);
                }
            }

            foreach ($r->rencana->flatMap->progres as $prog) {
                $urlRisiko = route('risiko.show', ['risiko' => $r->id, 'tahun' => $tahun, 'bulan' => $prog->bulan]);
                $labelProg = 'Progres ' . (self::DAFTAR_BULAN[$prog->bulan] ?? $prog->bulan) . ' ' . $prog->tahun;
                $catatStatus((string) $prog->status_verifikasi, [
                    'risiko_id' => $r->id,
                    'kejadian' => $r->kejadian_risiko,
                    'jenis' => $labelProg,
                    'alasan' => $prog->catatan_verifikasi ?: $prog->catatan_kabid,
                    'url' => $urlRisiko,
                    'updated_at' => $prog->updated_at,
                ]);
                if ($prog->status_verifikasi === 'rejected') {
                    $daftarDitolak->push([
                        'risiko_id' => $r->id,
                        'kejadian' => $r->kejadian_risiko,
                        'jenis' => $labelProg,
                        'alasan' => $prog->catatan_verifikasi ?: $prog->catatan_kabid,
                        'url' => $urlRisiko,
                    ]);
                }
            }

            foreach ($r->indikatorIru->flatMap->pemantauanIru as $ukur) {
                $urlRisiko = route('risiko.show', ['risiko' => $r->id, 'tahun' => $tahun, 'bulan' => $bulanKewajiban]);
                $labelIru = 'IRU (' . ($ukur->tanggal_pengukuran?->format('d/m/Y') ?? '-') . ')';
                $catatStatus((string) $ukur->status_verifikasi, [
                    'risiko_id' => $r->id,
                    'kejadian' => $r->kejadian_risiko,
                    'jenis' => $labelIru,
                    'alasan' => $ukur->catatan_verifikasi ?: $ukur->catatan_kabid,
                    'url' => $urlRisiko,
                    'updated_at' => $ukur->updated_at,
                ]);
                if ($ukur->status_verifikasi === 'rejected') {
                    $daftarDitolak->push([
                        'risiko_id' => $r->id,
                        'kejadian' => $r->kejadian_risiko,
                        'jenis' => $labelIru,
                        'alasan' => $ukur->catatan_verifikasi ?: $ukur->catatan_kabid,
                        'url' => $urlRisiko,
                    ]);
                }
            }

            foreach ($r->kejadianLed as $led) {
                $urlRisiko = route('risiko.show', ['risiko' => $r->id, 'tahun' => $tahun, 'bulan' => $bulanKewajiban]);
                $labelLed = 'LED (' . ($led->terjadi_pada?->format('d/m/Y') ?? '-') . ')';
                $catatStatus((string) $led->status_verifikasi, [
                    'risiko_id' => $r->id,
                    'kejadian' => $r->kejadian_risiko,
                    'jenis' => $labelLed,
                    'alasan' => $led->catatan_verifikasi ?: $led->catatan_kabid,
                    'url' => $urlRisiko,
                    'updated_at' => $led->updated_at,
                ]);
                if ($led->status_verifikasi === 'rejected') {
                    $daftarDitolak->push([
                        'risiko_id' => $r->id,
                        'kejadian' => $r->kejadian_risiko,
                        'jenis' => $labelLed,
                        'alasan' => $led->catatan_verifikasi ?: $led->catatan_kabid,
                        'url' => $urlRisiko,
                    ]);
                }
            }
        }

        // Sertakan usulan edit/hapus terbaru dari bidang ini agar PIC tahu status approval (Kabid/Admin/Ditolak)
        $permintaanBidang = PermintaanPersetujuan::query()
            ->with(['disetujuiKabidOleh', 'reviewer'])
            ->whereHas('requester', fn ($q) => $q->where('bidang_id', $user->bidang_id))
            ->whereIn('status', ['pending_kabid', 'pending', 'rejected'])
            ->latest('updated_at')
            ->limit(15)
            ->get();

        foreach ($permintaanBidang as $perm) {
            $risikoPerm = $perm->subjectRisk();
            $labelAksi = $perm->action === 'delete' ? 'Usulan Hapus' : 'Usulan Edit';
            $labelSubjek = match ($perm->subject_type) {
                'formulir_mitigasi' => 'Formulir Mitigasi',
                'rencana' => 'Rencana Mitigasi',
                'progres' => 'Progres Mitigasi',
                'pengukuran' => 'IRU',
                'kejadian' => 'LED',
                default => ucfirst(str_replace('_', ' ', (string) $perm->subject_type)),
            };
            $urlPerm = $perm->subject_type === 'formulir_mitigasi'
                ? route('formulir-mitigasi.index', ['tahun' => $tahun])
                : ($risikoPerm ? route('risiko.show', ['risiko' => $risikoPerm->id, 'tahun' => $tahun, 'bulan' => $bulanKewajiban]) : route('formulir-mitigasi.index', ['tahun' => $tahun]));

            $catatStatus((string) $perm->status, [
                'risiko_id' => $risikoPerm?->id,
                'kejadian' => $risikoPerm?->kejadian_risiko ?? $perm->subjectDescription(),
                'jenis' => "{$labelAksi} {$labelSubjek}",
                'alasan' => $perm->review_note ?: $perm->catatan_kabid,
                'url' => $urlPerm,
                'updated_at' => $perm->updated_at,
            ]);
        }

        $daftarStatusApproval = $daftarStatusApproval
            ->sortByDesc(fn (array $item) => ($item['status'] === 'rejected' ? 2 : 1) * 10000000000 + ($item['updated_at']?->timestamp ?? 0))
            ->values();

        return view('dashboard.bidang', [
            'risiko' => $risiko,
            'risikoPerTahun' => $risikoPerTahun,
            'matriksSaatIni' => $this->petakan($risiko, false),
            'matriksProyeksi' => $this->petakan($risiko, true),
            'bidang' => $user->bidang,
            'tahun' => $tahun,
            'triwulan' => $triwulan,
            'bulan' => $bulan,
            'bulanKewajiban' => $bulanKewajiban,
            'periodeTerkunci' => $periodeTerkunci,
            'kewajiban' => [
                'total' => $risikoAktifTahun->count(),
                'sudah_progres' => $sudahProgres,
                'sudah_iru' => $sudahIru,
            ],
            'formulirRingkasan' => [
                'total' => $risikoAktifTahun->count(),
                'disetujui' => $risikoAktifTahun->filter(fn (Risiko $r): bool => $r->formulirMitigasiDisetujui())->count(),
                'menunggu_kabid' => $risikoAktifTahun->filter(fn (Risiko $r): bool => ($r->formulirMitigasi?->status_verifikasi ?? null) === 'pending_kabid')->count(),
                'menunggu_admin' => $risikoAktifTahun->filter(fn (Risiko $r): bool => ($r->formulirMitigasi?->status_verifikasi ?? null) === 'pending')->count(),
                'menunggu' => $risikoAktifTahun->filter(fn (Risiko $r): bool => in_array($r->formulirMitigasi?->status_verifikasi ?? null, ['pending_kabid', 'pending'], true))->count(),
                'ditolak' => $risikoAktifTahun->filter(fn (Risiko $r): bool => ($r->formulirMitigasi?->status_verifikasi ?? null) === 'rejected')->count(),
                'belum_isi' => $risikoAktifTahun->filter(fn (Risiko $r): bool => $r->formulirMitigasi === null)->count(),
            ],
            'ringkasanApproval' => $ringkasanApproval,
            'daftarStatusApproval' => $daftarStatusApproval,
            'daftarBelumLengkap' => $daftarBelumLengkap,
            'daftarDitolak' => $daftarDitolak,
            'daftarBulan' => self::DAFTAR_BULAN,
        ]);
    }

    private function filter(Request $request): array
    {
        $bulan = $request->filled('bulan') ? (int) $request->input('bulan') : null;
        if ($bulan !== null && ($bulan < 1 || $bulan > 12)) {
            $bulan = null;
        }
        $triwulan = $bulan !== null
            ? (int) ceil($bulan / 3)
            : ($request->filled('triwulan') ? (int) $request->triwulan : null);

        return [
            (int) $request->input('tahun', now()->year),
            $triwulan,
            $bulan,
        ];
    }

    /**
     * Petakan risiko ke koordinat matriks: [kemungkinan][dampak] => Collection<Risiko>
     * $proyeksi = true -> gunakan rekomendasi level triwulanan terbaru (jika ada).
     */
    private function petakan(Collection $risiko, bool $proyeksi): array
    {
        $matriks = [];
        for ($k = 1; $k <= 5; $k++) {
            for ($d = 1; $d <= 5; $d++) {
                $matriks[$k][$d] = collect();
            }
        }

        foreach ($risiko as $r) {
            $k = $r->level_kemungkinan;
            $d = $r->level_dampak;

            if ($proyeksi && ($p = $r->proyeksi)) {
                $k = $p->rekomendasi_level_kemungkinan;
                $d = $p->rekomendasi_level_dampak;
            }

            $matriks[$k][$d]->push($r);
        }

        return $matriks;
    }
}
