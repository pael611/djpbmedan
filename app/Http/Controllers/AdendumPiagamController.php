<?php

namespace App\Http\Controllers;

use App\Models\AdendumPiagam;
use App\Models\Bidang;
use App\Models\Risiko;
use App\Models\RiwayatPerubahan;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Str;

class AdendumPiagamController extends Controller
{
    public function index(Request $request)
    {
        abort_unless($request->user()->isPrivileged(), 403);

        $tahun = max(2020, min(2100, (int) $request->input('tahun', now()->year)));

        $adendumList = AdendumPiagam::with('penerbit')
            ->where('tahun', $tahun)
            ->orderByDesc('tanggal_terbit')
            ->orderByDesc('id')
            ->get();

        $sudahDiadendumIds = $adendumList
            ->flatMap(fn (AdendumPiagam $a): array => $a->riwayat_ids ?? [])
            ->map(fn ($id): int => (int) $id)
            ->unique()
            ->all();

        $riwayatList = RiwayatPerubahan::with(['risiko.bidang', 'pelaku'])
            ->where(function ($q) use ($tahun): void {
                $q->whereHas('risiko', fn ($rq) => $rq->where('tahun', $tahun))
                    ->orWhere(function ($q2) use ($tahun): void {
                        $q2->whereNull('risiko_id')->whereYear('terjadi_pada', $tahun);
                    });
            })
            ->latest('terjadi_pada')
            ->limit(200)
            ->get();

        $penomoran = Risiko::petaPenomoranBakuTahun($tahun);
        $bidangMap = Bidang::pluck('nama', 'id')->all();

        $riwayatFormatted = $riwayatList->map(function (RiwayatPerubahan $rw) use ($penomoran, $bidangMap, $sudahDiadendumIds): array {
            $risiko = $rw->risiko;
            $nomorRisiko = $risiko ? ($penomoran['risiko'][$risiko->id] ?? ($risiko->kode_risiko ?: 'Nonaktif')) : '-';

            return [
                'id' => $rw->id,
                'risiko_id' => $rw->risiko_id,
                'nomor_risiko' => $nomorRisiko,
                'kejadian_risiko' => $risiko?->kejadian_risiko ?? ($rw->ringkasan ?: 'Objek Terhapus'),
                'bidang' => $risiko?->bidang?->nama ?? '-',
                'model_type' => $rw->model_type,
                'aksi' => $rw->aksi,
                'aksi_label' => $rw->label_aksi,
                'ringkasan' => $rw->ringkasan ?: '-',
                'sebelum' => $this->formatSnapshot($rw->data_sebelum, $bidangMap),
                'sesudah' => $this->formatSnapshot($rw->data_sesudah, $bidangMap),
                'alasan' => $rw->alasan ?: '-',
                'pelaku' => $rw->pelaku?->name ?? 'Sistem',
                'terjadi_pada' => $rw->terjadi_pada?->format('d/m/Y H:i') ?? '-',
                'sudah_diadendum' => in_array($rw->id, $sudahDiadendumIds, true),
            ];
        })->values();

        $urutanBerikutnya = str_pad((string) ($adendumList->count() + 1), 2, '0', STR_PAD_LEFT);
        $nomorDefault = "ADD-{$urutanBerikutnya}/UPR-SUMUT/{$tahun}";

        return view('risiko.adendum', compact(
            'tahun',
            'adendumList',
            'riwayatFormatted',
            'nomorDefault'
        ));
    }

    public function store(Request $request): RedirectResponse
    {
        abort_unless($request->user()->isPrivileged(), 403);

        $data = $request->validate([
            'tahun' => ['required', 'integer', 'between:2020,2100'],
            'nomor_adendum' => ['nullable', 'string', 'max:80'],
            'judul' => ['nullable', 'string', 'max:255'],
            'tanggal_terbit' => ['nullable', 'date'],
            'dasar_perubahan' => ['nullable', 'string', 'max:2000'],
            'riwayat_ids' => ['required', 'array', 'min:1'],
            'riwayat_ids.*' => ['integer', 'exists:riwayat_perubahan,id'],
        ]);

        $tahun = (int) $data['tahun'];
        $existingCount = AdendumPiagam::where('tahun', $tahun)->count();
        $urutan = str_pad((string) ($existingCount + 1), 2, '0', STR_PAD_LEFT);

        $nomorAdendum = trim((string) ($data['nomor_adendum'] ?? '')) !== ''
            ? trim((string) $data['nomor_adendum'])
            : "ADD-{$urutan}/UPR-SUMUT/{$tahun}";
        $judul = trim((string) ($data['judul'] ?? '')) !== ''
            ? trim((string) $data['judul'])
            : "Adendum Piagam Manajemen Risiko Tahun {$tahun} #{$urutan}";
        $tanggalTerbit = $data['tanggal_terbit'] ?? now()->toDateString();

        $riwayatRecords = RiwayatPerubahan::with(['risiko.bidang', 'pelaku'])
            ->whereIn('id', $data['riwayat_ids'])
            ->orderBy('terjadi_pada')
            ->get();

        $penomoran = Risiko::petaPenomoranBakuTahun($tahun);
        $bidangMap = Bidang::pluck('nama', 'id')->all();

        $ringkasanPerubahan = $riwayatRecords->map(function (RiwayatPerubahan $rw) use ($penomoran, $bidangMap): array {
            $risiko = $rw->risiko;
            $nomorRisiko = $risiko ? ($penomoran['risiko'][$risiko->id] ?? ($risiko->kode_risiko ?: 'Nonaktif')) : '-';

            return [
                'riwayat_id' => $rw->id,
                'risiko_id' => $rw->risiko_id,
                'nomor_risiko' => $nomorRisiko,
                'kejadian_risiko' => $risiko?->kejadian_risiko ?? ($rw->ringkasan ?: 'Objek Terhapus'),
                'bidang' => $risiko?->bidang?->nama ?? '-',
                'model_type' => $rw->model_type,
                'aksi' => $rw->label_aksi,
                'ringkasan' => $rw->ringkasan ?: '-',
                'sebelum' => $this->formatSnapshot($rw->data_sebelum, $bidangMap),
                'sesudah' => $this->formatSnapshot($rw->data_sesudah, $bidangMap),
                'alasan' => $rw->alasan ?: '-',
                'pelaku' => $rw->pelaku?->name ?? 'Sistem',
                'terjadi_pada' => $rw->terjadi_pada?->format('d/m/Y H:i') ?? '-',
            ];
        })->values()->all();

        $adendum = AdendumPiagam::create([
            'tahun' => $tahun,
            'nomor_adendum' => $nomorAdendum,
            'judul' => $judul,
            'tanggal_terbit' => $tanggalTerbit,
            'dasar_perubahan' => $data['dasar_perubahan'] ?? null,
            'ringkasan_perubahan' => $ringkasanPerubahan,
            'jumlah_perubahan' => count($ringkasanPerubahan),
            'riwayat_ids' => $riwayatRecords->pluck('id')->all(),
            'diterbitkan_oleh' => $request->user()->id,
        ]);

        return redirect()
            ->route('risiko.adendum.index', ['tahun' => $tahun])
            ->with('success', "Adendum Piagam {$adendum->nomor_adendum} berhasil diterbitkan dengan {$adendum->jumlah_perubahan} butir perubahan.");
    }

    public function exportPdf(Request $request, AdendumPiagam $adendum): Response
    {
        abort_unless($request->user()->isPrivileged(), 403);

        $adendum->load('penerbit');
        $risikoAktif = Risiko::with(['bidang', 'indikatorIru'])
            ->where('tahun', $adendum->tahun)
            ->where('is_aktif', true)
            ->orderByRaw('CASE WHEN kode_risiko IS NULL THEN 1 ELSE 0 END, kode_risiko ASC')
            ->orderByRaw('CASE WHEN prioritas_risiko IS NULL THEN 1 ELSE 0 END, prioritas_risiko ASC')
            ->orderByPriority()
            ->get();

        $penomoran = Risiko::petaPenomoranBaku($risikoAktif);
        $komposisiKategori = Risiko::evaluasiKomposisiKategori($risikoAktif);

        $pdf = Pdf::loadView('exports.adendum_piagam_pdf', [
            'adendum' => $adendum,
            'risikoAktif' => $risikoAktif,
            'penomoran' => $penomoran,
            'komposisiKategori' => $komposisiKategori,
        ])->setPaper('a4', 'landscape');

        $filename = Str::slug("adendum-piagam-{$adendum->nomor_adendum}").'.pdf';

        return $pdf->download($filename);
    }

    /**
     * @param  array<string, mixed>|null  $snapshot
     * @param  array<int, string>  $bidangMap
     */
    private function formatSnapshot(?array $snapshot, array $bidangMap): string
    {
        if (empty($snapshot)) {
            return '-';
        }

        $labelMap = [
            'bidang_id' => 'Bidang',
            'is_aktif' => 'Status Berlaku',
            'level_kemungkinan' => 'LK',
            'level_dampak' => 'LD',
            'besaran_risiko' => 'Besaran Risiko',
            'kategori_risiko' => 'Kategori',
            'status_verifikasi' => 'Status Verifikasi',
            'deskripsi_rencana' => 'Rencana Mitigasi',
            'deskripsi_progres' => 'Progres Mitigasi',
            'nama_indikator' => 'Nama IRU',
            'batas_aman' => 'Batas Aman',
            'batas_atas' => 'Batas Atas',
            'batas_bawah' => 'Batas Bawah',
            'opsi_mitigasi' => 'Opsi Mitigasi',
            'rencana_aksi' => 'Rencana Aksi',
            'target' => 'Target',
        ];

        $parts = [];
        foreach ($snapshot as $key => $value) {
            if (is_array($value)) {
                $value = implode(', ', array_map('strval', $value));
            }
            if ($key === 'bidang_id' && isset($bidangMap[(int) $value])) {
                $value = $bidangMap[(int) $value];
            } elseif ($key === 'is_aktif') {
                $value = (bool) $value ? 'Berlaku' : 'Nonaktif';
            } elseif (is_bool($value)) {
                $value = $value ? 'Ya' : 'Tidak';
            }

            $clean = trim(strip_tags((string) $value));
            if ($clean === '') {
                continue;
            }
            if (mb_strlen($clean) > 120) {
                $clean = mb_substr($clean, 0, 117).'...';
            }
            $label = $labelMap[$key] ?? ucwords(str_replace('_', ' ', (string) $key));
            $parts[] = "{$label}: {$clean}";
        }

        return empty($parts) ? '-' : implode('; ', $parts);
    }
}
