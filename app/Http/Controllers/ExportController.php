<?php

namespace App\Http\Controllers;

use App\Models\Bidang;
use App\Models\NilaiAwalRisiko;
use App\Models\IndikatorRisiko;
use App\Models\ProgresMitigasi;
use App\Models\Risiko;
use App\Services\UprPptxExportService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ExportController extends Controller
{
    private const MONTHS = [
        'Januari' => 1,
        'Februari' => 2,
        'Maret' => 3,
        'April' => 4,
        'Mei' => 5,
        'Juni' => 6,
        'Juli' => 7,
        'Agustus' => 8,
        'September' => 9,
        'Oktober' => 10,
        'November' => 11,
        'Desember' => 12,
    ];

    private const QUARTERS = [
        'I' => 1,
        'II' => 2,
        'III' => 3,
        'IV' => 4,
    ];

    public function exportRisikoPdf(Request $request): Response
    {
        abort_unless($request->user()?->role === 'ADMIN', 403);

        $filters = $request->validate([
            'bidang' => ['required', 'string', 'exists:bidang,kode'],
            'bulan_aktual' => ['required', Rule::in(array_keys(self::MONTHS))],
            'tahun_aktual' => ['required', 'integer', 'between:2020,2100'],
            'triwulan_rekomendasi' => ['required', Rule::in(array_keys(self::QUARTERS))],
            'tahun_rekomendasi' => ['required', 'integer', 'between:2020,2100'],
        ]);

        $actualMonth = self::MONTHS[$filters['bulan_aktual']];
        $actualYear = (int) $filters['tahun_aktual'];
        $recommendationYear = (int) $filters['tahun_rekomendasi'];
        $recommendationQuarter = self::QUARTERS[$filters['triwulan_rekomendasi']];
        $bidang = Bidang::query()->where('kode', $filters['bidang'])->firstOrFail();

        $risiko = Risiko::query()
            ->where('bidang_id', $bidang->id)
            ->where('is_aktif', true)
            ->with([
                'bidang:id,kode,nama',
                'indikatorIru' => fn (HasMany $query) => $query->orderBy('id'),
                'rencana' => fn (HasMany $query) => $query
                    ->select('id', 'risiko_id', 'deskripsi_rencana', 'status_verifikasi')
                    ->orderBy('id'),
                'rencana.progres' => function (HasMany $query) use ($actualMonth, $actualYear): void {
                    $query->getQuery()
                        ->where(function (Builder $query) use ($actualMonth, $actualYear): void {
                            $query
                                ->where('tahun', '<', $actualYear)
                                ->orWhere(function (Builder $query) use ($actualMonth, $actualYear): void {
                                    $query
                                        ->where('tahun', $actualYear)
                                        ->where('bulan', '<=', $actualMonth);
                                });
                        })
                        ->orderBy('tahun')
                        ->orderBy('bulan')
                        ->orderBy('id');
                },
                'rekomendasiRisiko' => fn (HasMany $query) => $query
                    ->where('tahun', $recommendationYear)
                    ->where('triwulan', $recommendationQuarter)
                    ->orderBy('id'),
            ])
            ->orderByPriority()
            ->get();

        $penomoranTahun = Risiko::petaPenomoranBakuTahun($actualYear);
        $penomoranFallback = Risiko::petaPenomoranBaku($risiko);
        $reports = [];

        foreach ($risiko as $risk) {
            $progress = $risk->rencana->flatMap(
                fn ($plan) => $plan->progres
            );

            $nomorRisiko = $penomoranTahun['risiko'][$risk->id]
                ?? $penomoranFallback['risiko'][$risk->id]
                ?? '1.1';

            $iruList = $risk->indikatorIru->values()->map(function (IndikatorRisiko $iru, int $idx) use ($penomoranTahun, $penomoranFallback, $nomorRisiko): array {
                $kodeIru = $penomoranTahun['iru'][$iru->id]
                    ?? $penomoranFallback['iru'][$iru->id]
                    ?? ($nomorRisiko.' '.chr(97 + ($idx % 26)));

                return [
                    'kode' => $kodeIru,
                    'nama' => $iru->nama_indikator,
                ];
            })->all();

            $reports[] = [
                'risiko' => $risk,
                'nomor_risiko' => $nomorRisiko,
                'iru_list' => $iruList,
                'progresAktual' => $progress
                    ->filter(fn (ProgresMitigasi $item): bool => (int) $item->tahun < $actualYear
                        || (int) $item->tahun === $actualYear && (int) $item->bulan <= $actualMonth)
                    ->values(),
                'rekomendasi' => $risk->rekomendasiRisiko,
            ];
        }

        $pdf = Pdf::loadView('exports.risiko_pdf', [
            'reports' => $reports,
            'bulanAktual' => $filters['bulan_aktual'],
            'tahunAktual' => $actualYear,
            'triwulanRekomendasi' => $filters['triwulan_rekomendasi'],
            'tahunRekomendasi' => $recommendationYear,
        ])->setPaper('a4', 'landscape');

        $filename = Str::slug(
            "laporan-risiko-{$bidang->kode}-{$filters['bulan_aktual']}-{$actualYear}"
        ).'.pdf';

        return $pdf->download($filename);
    }

    /** Cetak PDF Manual IRU untuk satu indikator IRU tertentu. */
    public function exportManualIruPdf(Request $request, IndikatorRisiko $indikatorRisiko): Response
    {
        $risiko = $indikatorRisiko->risiko;
        abort_unless($risiko->bolehDiaksesOleh($request->user()), 403);

        $validated = $request->validate([
            'tahun' => ['nullable', 'integer', 'between:2020,2100'],
        ]);
        $tahun = (int) ($validated['tahun'] ?? now()->year);

        $indikatorRisiko->load([
            'risiko.bidang',
            'pemantauanIru' => fn (HasMany $query) => $query
                ->whereBetween('tanggal_pengukuran', [
                    ($tahun - 2).'-01-01',
                    $tahun.'-12-31',
                ])
                ->orderByDesc('tanggal_pengukuran'),
        ]);

        $penomoran = Risiko::petaPenomoranBakuTahun((int) ($indikatorRisiko->risiko->tahun ?? $tahun));
        $nomorRisiko = $penomoran['risiko'][$indikatorRisiko->risiko_id] ?? '1.1';
        $nomorIru = $penomoran['iru'][$indikatorRisiko->id] ?? ($nomorRisiko.' a');

        $pdf = Pdf::loadView('exports.manual_iru_pdf', [
            'items' => [[
                'risiko' => $indikatorRisiko->risiko,
                'indikator' => $indikatorRisiko,
                'riwayat' => $indikatorRisiko->riwayatTriwulanan($tahun),
                'nomor_risiko' => $nomorRisiko,
                'nomor_iru' => $nomorIru,
            ]],
            'tahun' => $tahun,
            'kejadianDipilih' => $indikatorRisiko->risiko->kejadian_risiko,
        ])->setPaper('a4', 'portrait');

        $filename = Str::slug("manual-iru-{$indikatorRisiko->nama_indikator}-{$tahun}").'.pdf';

        return $pdf->download($filename);
    }

    /** Cetak PDF Manual IRU untuk seluruh indikator pada kejadian risiko yang dipilih. */
    public function exportManualIruByKejadianPdf(Request $request): Response
    {
        $validated = $request->validate([
            'kejadian_risiko' => ['required', 'string', Rule::in(Risiko::DAFTAR_KEJADIAN_RISIKO)],
            'tahun' => ['nullable', 'integer', 'between:2020,2100'],
            'bidang_id' => ['nullable', 'integer', 'exists:bidang,id'],
        ]);

        $tahun = (int) ($validated['tahun'] ?? now()->year);
        $user = $request->user();

        $indikatorList = IndikatorRisiko::query()
            ->with([
                'risiko.bidang',
                'pemantauanIru' => fn (HasMany $query) => $query
                    ->whereBetween('tanggal_pengukuran', [
                        ($tahun - 2).'-01-01',
                        $tahun.'-12-31',
                    ])
                    ->orderByDesc('tanggal_pengukuran'),
            ])
            ->whereHas('risiko', function (Builder $query) use ($validated, $user): void {
                $query->where('kejadian_risiko', $validated['kejadian_risiko'])
                    ->where('is_aktif', true);
                if (! $user->isPrivileged()) {
                    $query->where('bidang_id', $user->bidang_id);
                } elseif (! empty($validated['bidang_id'])) {
                    $query->where('bidang_id', $validated['bidang_id']);
                }
            })
            ->orderBy('id')
            ->get();

        $penomoran = Risiko::petaPenomoranBakuTahun($tahun);
        $items = $indikatorList->values()->map(function (IndikatorRisiko $indikator, int $idx) use ($penomoran, $tahun): array {
            $nomorRisiko = $penomoran['risiko'][$indikator->risiko_id] ?? '1.1';
            $nomorIru = $penomoran['iru'][$indikator->id] ?? ($nomorRisiko.' '.chr(97 + ($idx % 26)));

            return [
                'risiko' => $indikator->risiko,
                'indikator' => $indikator,
                'riwayat' => $indikator->riwayatTriwulanan($tahun),
                'nomor_risiko' => $nomorRisiko,
                'nomor_iru' => $nomorIru,
            ];
        })->all();

        $pdf = Pdf::loadView('exports.manual_iru_pdf', [
            'items' => $items,
            'tahun' => $tahun,
            'kejadianDipilih' => $validated['kejadian_risiko'],
        ])->setPaper('a4', 'portrait');

        $nomorKejadian = array_search($validated['kejadian_risiko'], Risiko::DAFTAR_KEJADIAN_RISIKO, true);
        $filename = Str::slug("manual-iru-kejadian-{$nomorKejadian}-{$tahun}").'.pdf';

        return $pdf->download($filename);
    }
    /** Export PDF Formulir Profil dan Peta Risiko (18 kolom resmi INCRIMA + Halaman 2 Peta Risiko 5x5). */
    public function exportProfilRisikoPdf(Request $request): Response
    {
        $user = $request->user();
        $tahun = (int) $request->input('tahun', now()->year);
        $bulan = $request->filled('bulan') ? (int) $request->input('bulan') : null;
        if ($bulan !== null && ($bulan < 1 || $bulan > 12)) {
            $bulan = null;
        }
        $mode = $request->input('mode') === 'awal' ? 'awal' : 'terkini';
        $bidangId = $user->isPrivileged()
            ? ($request->filled('bidang_id') ? (int) $request->input('bidang_id') : null)
            : $user->bidang_id;

        $bidangFilter = $bidangId ? Bidang::find($bidangId) : null;

        $daftarRisiko = Risiko::with([
            'bidang',
            'indikatorIru',
            'evaluasiBulanan' => fn ($q) => $q->where('tahun', $tahun)->orderByDesc('bulan'),
        ])
            ->where('tahun', $tahun)
            ->where('is_aktif', true)
            ->when($bidangId, fn (Builder $q) => $q->where('bidang_id', $bidangId))
            ->orderByRaw('CASE WHEN kode_risiko IS NULL THEN 1 ELSE 0 END, kode_risiko ASC')
            ->orderByRaw('CASE WHEN prioritas_risiko IS NULL THEN 1 ELSE 0 END, prioritas_risiko ASC')
            ->orderByPriority()
            ->get();

        $matriksPeta = [];
        for ($k = 1; $k <= 5; $k++) {
            for ($d = 1; $d <= 5; $d++) {
                $matriksPeta[$k][$d] = collect();
            }
        }

        $penomoran = Risiko::petaPenomoranBaku($daftarRisiko);

        $items = $daftarRisiko->map(function (Risiko $r, int $idx) use ($bulan, $tahun, $mode, $penomoran, &$matriksPeta): array {
            if ($mode === 'awal') {
                $lk = (int) ($r->lk_awal ?? $r->level_kemungkinan);
                $ld = (int) ($r->ld_awal ?? $r->level_dampak);
                $besaran = Risiko::hitungBesaran($lk, $ld);
                $bulanEvaluasi = null;
            } else {
                $evalAktif = $r->evaluasiUntukPeriode($bulan, null, $tahun);
                $lk = $evalAktif ? (int) $evalAktif->level_kemungkinan : (int) $r->level_kemungkinan;
                $ld = $evalAktif ? (int) $evalAktif->level_dampak : (int) $r->level_dampak;
                $besaran = Risiko::hitungBesaran($lk, $ld);
                $bulanEvaluasi = $evalAktif?->bulan;
            }

            $lr = Risiko::hitungLevelRisiko($besaran);
            $kodeLabel = $penomoran['risiko'][$r->id] ?? ($r->kode_risiko ?: (string) ($idx + 1));
            $matriksPeta[$lk][$ld]->push([
                'kode' => $kodeLabel,
                'jenis_risiko' => $r->jenis_risiko ?? 'downside',
            ]);

            return [
                'risiko' => $r,
                'nomor_risiko' => $kodeLabel,
                'lk' => $lk,
                'ld' => $ld,
                'besaran' => $besaran,
                'lr' => $lr,
                'klasifikasi' => Risiko::klasifikasi($besaran),
                'bulan_evaluasi' => $bulanEvaluasi,
            ];
        });

        $daftarBulan = DashboardController::DAFTAR_BULAN;
        $modeLabel = $mode === 'awal'
            ? 'Penetapan Awal Tahun'
            : ($bulan && isset($daftarBulan[$bulan]) ? 'Kondisi '.$daftarBulan[$bulan].' '.$tahun : 'Kondisi Terkini '.$tahun);

        $pdf = Pdf::loadView('exports.profil_risiko_pdf', [
            'items' => $items,
            'penomoranIru' => $penomoran['iru'],
            'matriksPeta' => $matriksPeta,
            'tahun' => $tahun,
            'bulan' => $bulan,
            'mode' => $mode,
            'modeLabel' => $modeLabel,
            'bidangFilter' => $bidangFilter,
        ])->setPaper('a4', 'landscape');

        $suffix = $bidangFilter ? '-'.Str::slug($bidangFilter->kode) : '';
        $filename = Str::slug("formulir-profil-dan-peta-risiko-{$tahun}{$suffix}").'.pdf';

        return $pdf->download($filename);
    }

    /** Export gabungan Dashboard + Detail Risiko per Bidang ke format .pptx (Rapat UPR) khusus ADMIN. */
    public function exportRapatUprPptx(Request $request, UprPptxExportService $service): BinaryFileResponse
    {
        abort_unless($request->user()?->isAdministrator(), 403);

        $tahun = (int) $request->input('tahun', now()->year);
        $bulan = $request->filled('bulan') ? (int) $request->input('bulan') : null;
        if ($bulan !== null && ($bulan < 1 || $bulan > 12)) {
            $bulan = null;
        }
        $triwulan = $request->filled('triwulan') ? (int) $request->input('triwulan') : null;
        $bidangId = $request->filled('bidang_id') ? (int) $request->input('bidang_id') : null;

        $tempPath = $service->generate($tahun, $bulan, $triwulan, $bidangId);
        $filename = Str::slug("rapat-upr-kanwil-{$tahun}".($bulan ? "-bulan-{$bulan}" : '')).'.pptx';

        return response()->download($tempPath, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.presentationml.presentation',
        ])->deleteFileAfterSend(true);
    }
}
