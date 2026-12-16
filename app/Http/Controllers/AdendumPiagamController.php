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
    /**
     * Kolom teknis/metadata yang tidak relevan ditampilkan pada naskah Adendum Piagam.
     *
     * @var array<int, string>
     */
    private const IGNORED_SNAPSHOT_KEYS = [
        'id',
        'user_id',
        'risiko_id',
        'rencana_mitigasi_id',
        'indikator_risiko_id',
        'diterbitkan_oleh',
        'dilakukan_oleh',
        'diverifikasi_oleh',
        'diverifikasi_pada',
        'created_at',
        'updated_at',
        'deleted_at',
        'remember_token',
        'password',
        'bukti_dukung',
        'bukti_dukung_list',
        'urutan_judgement',
    ];

    /**
     * Pemetaan nama kolom ke label formal bahasa Indonesia.
     *
     * @var array<string, string>
     */
    private const SNAPSHOT_LABEL_MAP = [
        'bidang_id' => 'Bidang',
        'is_aktif' => 'Status Berlaku',
        'kode_risiko' => 'Kode Risiko',
        'sasaran' => 'Sasaran',
        'kejadian_risiko' => 'Kejadian Risiko',
        'penyebab_risiko' => 'Penyebab Risiko',
        'dampak_risiko' => 'Dampak Risiko',
        'jenis_risiko' => 'Jenis Risiko',
        'kategori_risiko' => 'Kategori Risiko',
        'level_kemungkinan' => 'Level Kemungkinan (LK)',
        'level_dampak' => 'Level Dampak (LD)',
        'besaran_risiko' => 'Besaran Risiko',
        'prioritas_risiko' => 'Prioritas Risiko',
        'tahun' => 'Tahun',
        'triwulan' => 'Triwulan',
        'bulan' => 'Bulan',
        'nomor_rencana' => 'Nomor Rencana',
        'deskripsi_rencana' => 'Rencana Mitigasi',
        'deskripsi_progres' => 'Progres Mitigasi',
        'opsi_mitigasi' => 'Opsi Mitigasi',
        'rencana_aksi' => 'Rencana Aksi',
        'output' => 'Output',
        'target' => 'Target',
        'jadwal_pelaksanaan' => 'Jadwal Pelaksanaan',
        'penanggung_jawab' => 'Penanggung Jawab',
        'nama_indikator' => 'Nama IRU',
        'satuan' => 'Satuan',
        'polarisasi' => 'Polarisasi',
        'batas_aman' => 'Batas Aman',
        'batas_atas' => 'Batas Atas',
        'batas_bawah' => 'Batas Bawah',
        'periode_pemantauan' => 'Periode Pemantauan',
        'nilai_aktual' => 'Nilai Aktual IRU',
        'tanggal_pengukuran' => 'Tanggal Pengukuran',
        'status_verifikasi' => 'Status Verifikasi',
        'catatan_verifikasi' => 'Catatan Verifikasi',
        'kejadian' => 'Uraian Kejadian LED',
        'terjadi_pada' => 'Tanggal Kejadian',
        'dampak_finansial' => 'Dampak Finansial',
        'tindakan_perbaikan' => 'Tindakan Perbaikan',
    ];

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
            $perubahan = $this->formatPerubahan($rw->data_sebelum, $rw->data_sesudah, $bidangMap);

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
                'sebelum' => $perubahan['sebelum'],
                'sesudah' => $perubahan['sesudah'],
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
            $perubahan = $this->formatPerubahan($rw->data_sebelum, $rw->data_sesudah, $bidangMap);

            return [
                'riwayat_id' => $rw->id,
                'risiko_id' => $rw->risiko_id,
                'nomor_risiko' => $nomorRisiko,
                'kejadian_risiko' => $risiko?->kejadian_risiko ?? ($rw->ringkasan ?: 'Objek Terhapus'),
                'bidang' => $risiko?->bidang?->nama ?? '-',
                'model_type' => $rw->model_type,
                'aksi' => $rw->label_aksi,
                'ringkasan' => $rw->ringkasan ?: '-',
                'sebelum' => $perubahan['sebelum'],
                'sesudah' => $perubahan['sesudah'],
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

    public function edit(Request $request, AdendumPiagam $adendum)
    {
        abort_unless($request->user()->isPrivileged(), 403);

        $butirPerubahan = $this->resolveButirPerubahan($adendum);

        return view('risiko.adendum_edit', compact('adendum', 'butirPerubahan'));
    }

    public function update(Request $request, AdendumPiagam $adendum): RedirectResponse
    {
        abort_unless($request->user()->isPrivileged(), 403);

        $data = $request->validate([
            'nomor_adendum' => ['required', 'string', 'max:80'],
            'judul' => ['required', 'string', 'max:255'],
            'tanggal_terbit' => ['required', 'date'],
            'dasar_perubahan' => ['nullable', 'string', 'max:2000'],
            'butir' => ['required', 'array', 'min:1'],
            'butir.*.riwayat_id' => ['nullable', 'integer'],
            'butir.*.risiko_id' => ['nullable', 'integer'],
            'butir.*.nomor_risiko' => ['nullable', 'string', 'max:50'],
            'butir.*.kejadian_risiko' => ['nullable', 'string', 'max:500'],
            'butir.*.bidang' => ['nullable', 'string', 'max:255'],
            'butir.*.aksi' => ['nullable', 'string', 'max:100'],
            'butir.*.ringkasan' => ['nullable', 'string', 'max:500'],
            'butir.*.sebelum' => ['required', 'string', 'max:2000'],
            'butir.*.sesudah' => ['required', 'string', 'max:2000'],
            'butir.*.alasan' => ['nullable', 'string', 'max:1000'],
            'butir.*.pelaku' => ['nullable', 'string', 'max:255'],
            'butir.*.terjadi_pada' => ['nullable', 'string', 'max:100'],
        ]);

        $ringkasanPerubahan = collect($data['butir'])
            ->map(fn (array $item): array => [
                'riwayat_id' => isset($item['riwayat_id']) && $item['riwayat_id'] !== '' ? (int) $item['riwayat_id'] : null,
                'risiko_id' => isset($item['risiko_id']) && $item['risiko_id'] !== '' ? (int) $item['risiko_id'] : null,
                'nomor_risiko' => trim((string) ($item['nomor_risiko'] ?? '-')) ?: '-',
                'kejadian_risiko' => trim((string) ($item['kejadian_risiko'] ?? '-')) ?: '-',
                'bidang' => trim((string) ($item['bidang'] ?? '-')) ?: '-',
                'aksi' => trim((string) ($item['aksi'] ?? 'Diubah')) ?: 'Diubah',
                'ringkasan' => trim((string) ($item['ringkasan'] ?? '-')) ?: '-',
                'sebelum' => trim((string) $item['sebelum']),
                'sesudah' => trim((string) $item['sesudah']),
                'alasan' => trim((string) ($item['alasan'] ?? '-')) ?: '-',
                'pelaku' => trim((string) ($item['pelaku'] ?? $request->user()->name)) ?: $request->user()->name,
                'terjadi_pada' => trim((string) ($item['terjadi_pada'] ?? now()->format('d/m/Y H:i'))) ?: now()->format('d/m/Y H:i'),
            ])
            ->values()
            ->all();

        $riwayatIds = collect($ringkasanPerubahan)
            ->pluck('riwayat_id')
            ->filter(fn ($id): bool => is_int($id) && $id > 0)
            ->unique()
            ->values()
            ->all();

        $adendum->update([
            'nomor_adendum' => trim((string) $data['nomor_adendum']),
            'judul' => trim((string) $data['judul']),
            'tanggal_terbit' => $data['tanggal_terbit'],
            'dasar_perubahan' => isset($data['dasar_perubahan']) && trim((string) $data['dasar_perubahan']) !== ''
                ? trim((string) $data['dasar_perubahan'])
                : null,
            'ringkasan_perubahan' => $ringkasanPerubahan,
            'jumlah_perubahan' => count($ringkasanPerubahan),
            'riwayat_ids' => $riwayatIds,
        ]);

        return redirect()
            ->route('risiko.adendum.index', ['tahun' => $adendum->tahun])
            ->with('success', "Adendum Piagam {$adendum->nomor_adendum} berhasil diperbarui.");
    }

    public function destroy(Request $request, AdendumPiagam $adendum): RedirectResponse
    {
        abort_unless($request->user()->isPrivileged(), 403);

        $tahun = $adendum->tahun;
        $nomor = $adendum->nomor_adendum;
        $adendum->delete();

        return redirect()
            ->route('risiko.adendum.index', ['tahun' => $tahun])
            ->with('success', "Adendum Piagam {$nomor} berhasil dihapus.");
    }

    public function exportPdf(Request $request, AdendumPiagam $adendum): Response
    {
        abort_unless($request->user()->isPrivileged(), 403);

        $adendum->load('penerbit');

        $butirPerubahan = $this->resolveButirPerubahan($adendum);
        $logoDataUri = $this->resolveLogoDataUri();

        $pdf = Pdf::loadView('exports.adendum_piagam_pdf', [
            'adendum' => $adendum,
            'butirPerubahan' => $butirPerubahan,
            'logoDataUri' => $logoDataUri,
        ])->setPaper('a4', 'portrait');

        $filename = Str::slug("adendum-piagam-{$adendum->nomor_adendum}").'.pdf';

        return $pdf->download($filename);
    }

    /**
     * Mengembalikan butir perubahan yang sudah bersih.
     * Hanya memformat ulang dari RiwayatPerubahan jika data lama masih mengandung kolom teknis DB,
     * sehingga suntingan manual Admin pada fitur Edit tetap dipertahankan.
     *
     * @return array<int, array<string, mixed>>
     */
    private function resolveButirPerubahan(AdendumPiagam $adendum): array
    {
        $items = $adendum->ringkasan_perubahan ?? [];
        $hasLegacyRawDump = collect($items)->contains(function (array $item): bool {
            return $this->looksLikeLegacyRawDump((string) ($item['sebelum'] ?? ''))
                || $this->looksLikeLegacyRawDump((string) ($item['sesudah'] ?? ''));
        });

        if (! $hasLegacyRawDump || empty($adendum->riwayat_ids)) {
            return array_values($items);
        }

        $bidangMap = Bidang::pluck('nama', 'id')->all();
        $riwayatMap = RiwayatPerubahan::whereIn('id', $adendum->riwayat_ids)->get()->keyBy('id');

        return collect($items)
            ->map(function (array $item) use ($riwayatMap, $bidangMap): array {
                $riwayatId = $item['riwayat_id'] ?? null;
                $needsCleanup = $this->looksLikeLegacyRawDump((string) ($item['sebelum'] ?? ''))
                    || $this->looksLikeLegacyRawDump((string) ($item['sesudah'] ?? ''));

                if ($needsCleanup && $riwayatId !== null && $riwayatMap->has($riwayatId)) {
                    $rw = $riwayatMap->get($riwayatId);
                    $perubahan = $this->formatPerubahan($rw->data_sebelum, $rw->data_sesudah, $bidangMap);
                    $item['sebelum'] = $perubahan['sebelum'];
                    $item['sesudah'] = $perubahan['sesudah'];
                }

                return $item;
            })
            ->values()
            ->all();
    }

    private function looksLikeLegacyRawDump(string $text): bool
    {
        return preg_match('/\b(User Id|Created At|Updated At|Diverifikasi Oleh):/', $text) === 1;
    }

    private function resolveLogoDataUri(): ?string
    {
        $logoPath = public_path('image/Logo.png');
        if (! is_file($logoPath)) {
            return null;
        }

        $contents = @file_get_contents($logoPath);
        if ($contents === false) {
            return null;
        }

        return 'data:image/png;base64,'.base64_encode($contents);
    }

    /**
     * Membandingkan snapshot sebelum dan sesudah perubahan agar hanya menampilkan
     * atribut substantif yang benar-benar berubah (bebas kolom teknis DB).
     *
     * @param  array<string, mixed>|null  $sebelum
     * @param  array<string, mixed>|null  $sesudah
     * @param  array<int, string>  $bidangMap
     * @return array{sebelum: string, sesudah: string}
     */
    private function formatPerubahan(?array $sebelum, ?array $sesudah, array $bidangMap): array
    {
        $cleanSebelum = $this->filterSubstantiveKeys($sebelum ?? []);
        $cleanSesudah = $this->filterSubstantiveKeys($sesudah ?? []);

        if ($cleanSebelum === [] && $cleanSesudah === []) {
            return ['sebelum' => '-', 'sesudah' => '-'];
        }

        if ($cleanSebelum === []) {
            return [
                'sebelum' => '-',
                'sesudah' => $this->formatFields($cleanSesudah, $bidangMap),
            ];
        }

        if ($cleanSesudah === []) {
            return [
                'sebelum' => $this->formatFields($cleanSebelum, $bidangMap),
                'sesudah' => 'Dihapus',
            ];
        }

        $allKeys = array_values(array_unique(array_merge(array_keys($cleanSebelum), array_keys($cleanSesudah))));
        $changedBefore = [];
        $changedAfter = [];

        foreach ($allKeys as $key) {
            $valBefore = $this->formatFieldValue((string) $key, $cleanSebelum[$key] ?? null, $bidangMap);
            $valAfter = $this->formatFieldValue((string) $key, $cleanSesudah[$key] ?? null, $bidangMap);

            if ($valBefore !== $valAfter) {
                if ($valBefore !== '') {
                    $changedBefore[$key] = $cleanSebelum[$key] ?? null;
                }
                if ($valAfter !== '') {
                    $changedAfter[$key] = $cleanSesudah[$key] ?? null;
                }
            }
        }

        if ($changedBefore === [] && $changedAfter === []) {
            return [
                'sebelum' => $this->formatFields($cleanSebelum, $bidangMap),
                'sesudah' => $this->formatFields($cleanSesudah, $bidangMap),
            ];
        }

        return [
            'sebelum' => $this->formatFields($changedBefore, $bidangMap),
            'sesudah' => $this->formatFields($changedAfter, $bidangMap),
        ];
    }

    /**
     * @param  array<string, mixed>  $snapshot
     * @return array<string, mixed>
     */
    private function filterSubstantiveKeys(array $snapshot): array
    {
        return array_filter(
            $snapshot,
            static fn ($key): bool => ! in_array((string) $key, self::IGNORED_SNAPSHOT_KEYS, true),
            ARRAY_FILTER_USE_KEY
        );
    }

    /**
     * @param  array<string, mixed>  $fields
     * @param  array<int, string>  $bidangMap
     */
    private function formatFields(array $fields, array $bidangMap): string
    {
        if ($fields === []) {
            return '-';
        }

        $lines = [];
        foreach ($fields as $key => $value) {
            $clean = $this->formatFieldValue((string) $key, $value, $bidangMap);
            if ($clean === '') {
                continue;
            }
            if (mb_strlen($clean) > 220) {
                $clean = mb_substr($clean, 0, 217).'...';
            }
            $label = self::SNAPSHOT_LABEL_MAP[$key] ?? ucwords(str_replace('_', ' ', (string) $key));
            $lines[] = "{$label}: {$clean}";
        }

        return $lines === [] ? '-' : implode("\n", $lines);
    }

    /**
     * @param  array<int, string>  $bidangMap
     */
    private function formatFieldValue(string $key, mixed $value, array $bidangMap): string
    {
        if ($value === null) {
            return '';
        }

        if (is_array($value)) {
            $value = implode(', ', array_map(
                static fn ($v): string => is_scalar($v) ? (string) $v : '',
                $value
            ));
        }

        if ($key === 'bidang_id' && isset($bidangMap[(int) $value])) {
            return $bidangMap[(int) $value];
        }

        if ($key === 'is_aktif') {
            return (bool) $value ? 'Berlaku' : 'Nonaktif';
        }

        if ($key === 'status_verifikasi') {
            return match (strtolower(trim((string) $value))) {
                'approved' => 'Disetujui',
                'rejected' => 'Ditolak',
                'pending' => 'Menunggu Verifikasi',
                default => ucfirst(trim((string) $value)),
            };
        }

        if ($key === 'jenis_risiko') {
            return match (strtolower(trim((string) $value))) {
                'downside' => 'Downside (Negatif)',
                'upside' => 'Upside (Positif)',
                default => ucfirst(trim((string) $value)),
            };
        }

        if ($key === 'polarisasi') {
            return match (strtolower(trim((string) $value))) {
                'minimize' => 'Minimize',
                'maximize' => 'Maximize',
                'stabilize' => 'Stabilize',
                default => ucfirst(trim((string) $value)),
            };
        }

        if (is_bool($value)) {
            return $value ? 'Ya' : 'Tidak';
        }

        $clean = trim(preg_replace('/\s+/', ' ', strip_tags((string) $value)) ?? '');

        return $clean;
    }
}
