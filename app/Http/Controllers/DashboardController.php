<?php

namespace App\Http\Controllers;

use App\Models\Bidang;
use App\Models\IndikatorRisiko;
use App\Models\NilaiAwalRisiko;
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

        // Filter matriks sesuai periode bulan/triwulan yang dipilih
        $risiko = $risikoTahunIni->filter(function (Risiko $item) use ($bulan, $triwulan): bool {
            if ($bulan !== null) {
                $adaProgresBulan = $item->rencana->flatMap->progres->contains('bulan', $bulan);
                $adaIruBulan = $item->indikatorIru->flatMap->pemantauanIru
                    ->contains(fn ($p) => $p->tanggal_pengukuran && (int) $p->tanggal_pengukuran->month === $bulan);
                $cocokTriwulan = (int) $item->triwulan === (int) ceil($bulan / 3);

                return $adaProgresBulan || $adaIruBulan || $cocokTriwulan;
            }

            if ($triwulan !== null) {
                return (int) $item->triwulan === $triwulan
                    || $item->rekomendasiRisiko->contains('triwulan', $triwulan)
                    || $item->rencana->flatMap->progres->contains(fn ($p) => (int) ceil($p->bulan / 3) === $triwulan);
            }

            return true;
        })->values();

        $nilaiAwalMap = NilaiAwalRisiko::query()
            ->where('tahun', $tahun)
            ->get()
            ->keyBy('kejadian_risiko');

        // Susun tabel Daftar Kejadian Risiko dinamis (seluruh risiko aktif tahun berjalan + 10 baku jika tahun kosong)
        $daftarKejadian = [];
        $groupedRisiko = $risikoTahunIni->groupBy('kejadian_risiko');
        $semuaNamaKejadian = $risikoTahunIni->isNotEmpty()
            ? $groupedRisiko->keys()->all()
            : array_values(Risiko::DAFTAR_KEJADIAN_RISIKO);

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

                $nilaiPerKuartal[$q] = $nilaiQ;
            }

            $nilaiKuartalAktif = $nilaiPerKuartal[$kuartalAktif] ?? null;
            $besaranUntukUrut = $nilaiKuartalAktif ?? $risikoUtama?->besaran_risiko ?? $nilaiAwal ?? ($profil['besaran_awal_2026'] ?? 0);
            $urutanArea = (int) ($risikoUtama?->bobot_area_dampak ?? $profil['bobot_area_dampak'] ?? 99);
            $kategori = $risikoUtama?->kategori_risiko ?? ($profil['kategori_risiko'] ?? null);
            $urutanKategori = $kategori ? (Risiko::KATEGORI_RISIKO[$kategori] ?? 7) : 7;
            $urutanJudgement = (int) ($risikoUtama?->urutan_judgement ?? 9999);

            $daftarKejadian[] = [
                'no' => array_search($namaKejadian, Risiko::DAFTAR_KEJADIAN_RISIKO, true) ?: $nomorIndex,
                'kejadian_risiko' => $namaKejadian,
                'bidang_nama' => $risikoUtama?->bidang?->nama,
                'nilai_awal' => $nilaiAwal,
                'klasifikasi_awal' => $nilaiAwal ? Risiko::klasifikasi($nilaiAwal) : null,
                'nilai_kuartal' => $nilaiKuartalAktif,
                'klasifikasi_kuartal' => $nilaiKuartalAktif ? Risiko::klasifikasi($nilaiKuartalAktif) : null,
                'kuartal' => $nilaiPerKuartal,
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
                    ->when($request->filled('bidang_id'), fn ($q) => $q->where('bidang_id', $request->bidang_id));
            })
            ->orderBy('id')
            ->get();

        return view('dashboard.index', [
            'risiko' => $risiko,
            'matriksSaatIni' => $this->petakan($risiko, false),
            'matriksProyeksi' => $this->petakan($risiko, true),
            'bidangList' => Bidang::orderBy('id')->get(),
            'tahun' => $tahun,
            'triwulan' => $triwulan,
            'bulan' => $bulan,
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
            'indikatorIru',
            'rencana.progres' => fn ($q) => $q->orderBy('tahun')->orderBy('bulan'),
            'rekomendasiRisiko' => fn ($query) => $query->orderByDesc('tahun')->orderByDesc('triwulan'),
        ])
            ->where('bidang_id', $user->bidang_id)
            ->where('is_aktif', true)
            ->orderByDesc('tahun')
            ->orderByPriority()
            ->get();

        $risiko = $semuaRisikoBidang
            ->where('tahun', $tahun)
            ->filter(function (Risiko $item) use ($bulan, $triwulanEfektif): bool {
                if ($bulan !== null) {
                    return $item->rencana->flatMap->progres->contains('bulan', $bulan)
                        || (int) $item->triwulan === (int) ceil($bulan / 3);
                }
                if ($triwulanEfektif !== null) {
                    return (int) $item->triwulan === $triwulanEfektif
                        || $item->rencana->flatMap->progres->contains(fn ($p) => (int) ceil($p->bulan / 3) === $triwulanEfektif);
                }

                return true;
            })
            ->values();

        $risikoPerTahun = $semuaRisikoBidang->groupBy('tahun')->sortKeysDesc();

        return view('dashboard.bidang', [
            'risiko' => $risiko,
            'risikoPerTahun' => $risikoPerTahun,
            'matriksSaatIni' => $this->petakan($risiko, false),
            'matriksProyeksi' => $this->petakan($risiko, true),
            'bidang' => $user->bidang,
            'tahun' => $tahun,
            'triwulan' => $triwulan,
            'bulan' => $bulan,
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
