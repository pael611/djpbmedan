<?php

namespace App\Support;

use App\Models\FormulirMitigasi;
use App\Models\IndikatorRisiko;
use App\Models\KejadianLed;
use App\Models\PemantauanIru;
use App\Models\PermintaanPersetujuan;
use App\Models\ProgresMitigasi;
use App\Models\RekomendasiRisiko;
use App\Models\RencanaMitigasi;
use App\Models\Risiko;
use App\Models\RiwayatPerubahan;
use Illuminate\Database\Eloquent\Model;

class PerubahanAuditFormatter
{
    private const BULAN_NAMES = [
        1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
        5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
        9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
    ];

    private const IGNORED_KEYS = [
        'id',
        'user_id',
        'risiko_id',
        'rencana_id',
        'rencana_mitigasi_id',
        'indikator_risiko_id',
        'diterbitkan_oleh',
        'dilakukan_oleh',
        'diverifikasi_oleh',
        'diverifikasi_pada',
        'disetujui_kabid_oleh',
        'disetujui_kabid_pada',
        'catatan_kabid',
        'catatan_verifikasi',
        'status_verifikasi',
        'created_at',
        'updated_at',
        'deleted_at',
        'bukti_path',
        'bukti_paths',
        'file_bukti',
        'rekomendasi_besaran',
    ];

    private const LABELS = [
        'nomor_rencana' => 'Nomor Rencana',
        'deskripsi_rencana' => 'Rencana Mitigasi',
        'bulan' => 'Bulan',
        'tahun' => 'Tahun',
        'deskripsi_progres' => 'Progres Mitigasi',
        'rekomendasi_level_kemungkinan' => 'Rekomendasi LK',
        'rekomendasi_level_dampak' => 'Rekomendasi LD',
        'nama_indikator' => 'Nama IRU',
        'satuan' => 'Satuan',
        'polarisasi' => 'Polarisasi',
        'batas_aman' => 'Batas Aman',
        'batas_atas' => 'Batas Atas',
        'batas_bawah' => 'Batas Bawah',
        'nilai_aktual' => 'Nilai Aktual IRU',
        'tanggal_pengukuran' => 'Tanggal Pengukuran',
        'catatan' => 'Catatan',
        'uraian_kejadian' => 'Uraian Kejadian LED',
        'terjadi_pada' => 'Tanggal Kejadian',
        'dampak_aktual' => 'Dampak Aktual',
        'tindakan_perbaikan' => 'Tindakan Perbaikan',
        'deskripsi_rekomendasi' => 'Deskripsi Rekomendasi',
        'triwulan' => 'Triwulan',
        'kejadian_risiko' => 'Kejadian Risiko',
        'sasaran' => 'Sasaran',
        'kategori_risiko' => 'Kategori Risiko',
        'opsi_mitigasi' => 'Opsi Mitigasi',
        'rencana_aksi' => 'Rencana Aksi',
        'output' => 'Output',
        'target' => 'Target',
        'kendala' => 'Kendala',
        'sumber_daya' => 'Sumber Daya',
        'jadwal_implementasi' => 'Jadwal Implementasi',
        'penanggung_jawab' => 'Penanggung Jawab',
    ];

    /**
     * Menghapus kunci metadata internal (diawali "_") sebelum payload disimpan ke model target.
     *
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    public static function stripInternalKeys(array $payload): array
    {
        return array_filter(
            $payload,
            static fn ($key): bool => ! str_starts_with((string) $key, '_'),
            ARRAY_FILTER_USE_KEY
        );
    }

    /**
     * Mengambil metadata ringkas (bidang, kejadian risiko, label subjek) agar riwayat tetap terbaca
     * meskipun data target sudah dihapus dari database.
     *
     * @return array{bidang: string, kejadian_risiko: string, label_subjek: string}
     */
    public static function extractMeta(Model $subject): array
    {
        $risk = match (true) {
            $subject instanceof Risiko => $subject,
            $subject instanceof IndikatorRisiko => $subject->risiko,
            $subject instanceof PemantauanIru => $subject->indikatorRisiko?->risiko,
            $subject instanceof KejadianLed => $subject->risiko,
            $subject instanceof RekomendasiRisiko => $subject->risiko,
            $subject instanceof FormulirMitigasi => $subject->risiko,
            $subject instanceof RencanaMitigasi => $subject->risiko,
            $subject instanceof ProgresMitigasi => $subject->rencana?->risiko,
            default => null,
        };

        $labelSubjek = match (true) {
            $subject instanceof FormulirMitigasi => 'Formulir Mitigasi',
            $subject instanceof RencanaMitigasi => 'Rencana Mitigasi' . ($subject->nomor_rencana ? " #{$subject->nomor_rencana}" : ''),
            $subject instanceof ProgresMitigasi => 'Progres Mitigasi (' . self::formatBulan((int) $subject->bulan) . " {$subject->tahun})",
            $subject instanceof PemantauanIru => 'Laporan Aktual IRU' . ($subject->tanggal_pengukuran ? ' (' . $subject->tanggal_pengukuran->format('d/m/Y') . ')' : ''),
            $subject instanceof IndikatorRisiko => 'IRU: ' . $subject->nama_indikator,
            $subject instanceof KejadianLed => 'Kejadian LED',
            $subject instanceof RekomendasiRisiko => 'Rekomendasi Risiko',
            $subject instanceof Risiko => 'Kejadian Risiko',
            default => 'Data',
        };

        return [
            'bidang' => $risk?->bidang?->nama ?? '-',
            'kejadian_risiko' => $risk?->kejadian_risiko ?? '-',
            'label_subjek' => $labelSubjek,
        ];
    }

    /**
     * Mengambil snapshot substantif (bersih dari kolom teknis DB) dari model yang akan diubah/dihapus.
     *
     * @return array<string, mixed>
     */
    public static function extractSubstantiveSnapshot(Model $subject): array
    {
        return match (true) {
            $subject instanceof FormulirMitigasi => array_filter([
                'opsi_mitigasi' => $subject->opsi_mitigasi,
                'rencana_aksi' => self::cleanText($subject->rencana_aksi),
                'output' => $subject->output,
                'target' => $subject->target,
                'kendala' => $subject->kendala,
                'sumber_daya' => $subject->sumber_daya,
                'jadwal_implementasi' => $subject->jadwal_implementasi,
                'penanggung_jawab' => $subject->penanggung_jawab,
            ], static fn ($v): bool => $v !== null && $v !== ''),
            $subject instanceof RencanaMitigasi => array_filter([
                'nomor_rencana' => $subject->nomor_rencana,
                'deskripsi_rencana' => self::cleanText($subject->deskripsi_rencana),
            ], static fn ($v): bool => $v !== null && $v !== ''),
            $subject instanceof ProgresMitigasi => array_filter([
                'bulan' => $subject->bulan,
                'tahun' => $subject->tahun,
                'deskripsi_progres' => self::cleanText($subject->deskripsi_progres),
                'rekomendasi_level_kemungkinan' => $subject->rekomendasi_level_kemungkinan,
                'rekomendasi_level_dampak' => $subject->rekomendasi_level_dampak,
            ], static fn ($v): bool => $v !== null && $v !== ''),
            $subject instanceof PemantauanIru => array_filter([
                'tanggal_pengukuran' => $subject->tanggal_pengukuran?->format('d/m/Y'),
                'nilai_aktual' => $subject->nilai_aktual,
                'catatan' => self::cleanText($subject->catatan),
            ], static fn ($v): bool => $v !== null && $v !== ''),
            $subject instanceof KejadianLed => array_filter([
                'terjadi_pada' => $subject->terjadi_pada?->format('d/m/Y'),
                'uraian_kejadian' => self::cleanText($subject->uraian_kejadian),
                'dampak_aktual' => self::cleanText($subject->dampak_aktual ?? null),
            ], static fn ($v): bool => $v !== null && $v !== ''),
            $subject instanceof IndikatorRisiko => array_filter([
                'nama_indikator' => $subject->nama_indikator,
                'satuan' => $subject->satuan,
                'polarisasi' => $subject->polarisasi,
                'batas_aman' => $subject->batas_aman,
                'batas_atas' => $subject->batas_atas,
                'batas_bawah' => $subject->batas_bawah,
            ], static fn ($v): bool => $v !== null && $v !== ''),
            $subject instanceof RekomendasiRisiko => array_filter([
                'tahun' => $subject->tahun,
                'triwulan' => $subject->triwulan,
                'deskripsi_rekomendasi' => self::cleanText($subject->deskripsi_rekomendasi),
            ], static fn ($v): bool => $v !== null && $v !== ''),
            $subject instanceof Risiko => array_filter([
                'sasaran' => $subject->sasaran,
                'kejadian_risiko' => $subject->kejadian_risiko,
                'kategori_risiko' => $subject->kategori_risiko,
            ], static fn ($v): bool => $v !== null && $v !== ''),
            default => self::filterRawArray($subject->toArray()),
        };
    }

    /**
     * Membandingkan snapshot sebelum dan sesudah untuk menyimpan hanya bagian yang benar-benar diperbarui.
     *
     * @param  array<string, mixed>  $sebelum
     * @param  array<string, mixed>  $sesudah
     * @return array{sebelum: array<string, mixed>, sesudah: array<string, mixed>}
     */
    public static function extractChangedOnly(array $sebelum, array $sesudah): array
    {
        $cleanBefore = self::filterRawArray($sebelum);
        $cleanAfter = self::filterRawArray($sesudah);

        $keys = array_values(array_unique(array_merge(array_keys($cleanBefore), array_keys($cleanAfter))));
        $diffBefore = [];
        $diffAfter = [];

        foreach ($keys as $key) {
            $b = self::formatValue((string) $key, $cleanBefore[$key] ?? null);
            $a = self::formatValue((string) $key, $cleanAfter[$key] ?? null);
            if ($b !== $a) {
                if ($b !== '') {
                    $diffBefore[$key] = $cleanBefore[$key];
                }
                if ($a !== '') {
                    $diffAfter[$key] = $cleanAfter[$key];
                }
            }
        }

        if ($diffBefore === [] && $diffAfter === []) {
            return ['sebelum' => $cleanBefore, 'sesudah' => $cleanAfter];
        }

        return ['sebelum' => $diffBefore, 'sesudah' => $diffAfter];
    }

    /**
     * Menyusun ringkasan ramah orang awam untuk kartu PermintaanPersetujuan di halaman /persetujuan.
     *
     * @return array{
     *     judul: string,
     *     bidang: string,
     *     kejadian_risiko: string,
     *     is_delete: bool,
     *     sebelum_rows: array<int, array{label: string, value: string}>,
     *     sesudah_rows: array<int, array{label: string, value: string}>,
     *     ada_bukti_baru: bool
     * }
     */
    public static function describePermintaan(PermintaanPersetujuan $item): array
    {
        $subject = $item->subject();
        $risk = $item->subjectRisk();
        $payload = is_array($item->payload) ? $item->payload : [];
        $meta = is_array($payload['_meta'] ?? null) ? $payload['_meta'] : [];

        $subjectLabel = $meta['label_subjek'] ?? match ($item->subject_type) {
            'rencana' => 'Rencana Mitigasi' . ($subject instanceof RencanaMitigasi && $subject->nomor_rencana ? " #{$subject->nomor_rencana}" : ''),
            'progres' => 'Progres Mitigasi' . ($subject instanceof ProgresMitigasi ? ' (' . self::formatBulan((int) $subject->bulan) . " {$subject->tahun})" : ''),
            'pengukuran' => 'Laporan Aktual IRU',
            'indikator' => 'Indikator Risiko Utama (IRU)',
            'kejadian' => 'Kejadian LED',
            'rekomendasi' => 'Rekomendasi Risiko',
            'risiko' => 'Kejadian Risiko',
            default => ucfirst(str_replace('_', ' ', (string) $item->subject_type)),
        };

        $aksiLabel = $item->action === 'delete' ? 'Usulan Hapus' : 'Usulan Ubah';
        $judul = "{$aksiLabel} {$subjectLabel}";

        $bidang = $risk?->bidang?->nama ?? ($meta['bidang'] ?? '-');
        $kejadianRisiko = $risk?->kejadian_risiko ?? ($meta['kejadian_risiko'] ?? $item->subjectDescription());

        if ($item->action === 'delete') {
            $snapshot = is_array($payload['_snapshot'] ?? null) && $payload['_snapshot'] !== []
                ? $payload['_snapshot']
                : ($subject ? self::extractSubstantiveSnapshot($subject) : []);

            return [
                'judul' => $judul,
                'bidang' => $bidang,
                'kejadian_risiko' => $kejadianRisiko,
                'is_delete' => true,
                'sebelum_rows' => self::toLabeledRows($snapshot),
                'sesudah_rows' => [],
                'ada_bukti_baru' => false,
            ];
        }

        // Jika sudah disetujui atau subjek sudah hilang, gunakan snapshot sebelum perubahan agar diff tetap akurat
        $useStoredSnapshot = $item->status === 'approved' || ! $subject;
        $sebelum = ($useStoredSnapshot && is_array($payload['_snapshot'] ?? null))
            ? $payload['_snapshot']
            : ($subject
                ? self::extractSubstantiveSnapshot($subject)
                : (is_array($payload['_snapshot'] ?? null) ? $payload['_snapshot'] : []));

        $usulan = self::filterRawArray($payload);
        // Lengkapi konteks yang tidak diubah dari snapshot sebelumnya agar perbandingan fokus pada field yang berubah
        $mergedUsulan = array_merge($sebelum, $usulan);
        $diff = self::extractChangedOnly($sebelum, $mergedUsulan);
        $adaBuktiBaru = ! empty($payload['bukti_path']) || ! empty($payload['bukti_paths']);

        return [
            'judul' => $judul,
            'bidang' => $bidang,
            'kejadian_risiko' => $kejadianRisiko,
            'is_delete' => false,
            'sebelum_rows' => self::toLabeledRows($diff['sebelum']),
            'sesudah_rows' => self::toLabeledRows($diff['sesudah']),
            'ada_bukti_baru' => $adaBuktiBaru,
        ];
    }

    /**
     * Menyusun ringkasan ramah orang awam untuk Log RiwayatPerubahan.
     *
     * @return array{
     *     sebelum_rows: array<int, array{label: string, value: string}>,
     *     sesudah_rows: array<int, array{label: string, value: string}>
     * }
     */
    public static function describeRiwayat(RiwayatPerubahan $rw): array
    {
        $sebelum = is_array($rw->data_sebelum) ? self::filterRawArray($rw->data_sebelum) : [];
        $sesudah = is_array($rw->data_sesudah) ? self::filterRawArray($rw->data_sesudah) : [];

        if ($sebelum !== [] && $sesudah !== []) {
            $diff = self::extractChangedOnly($sebelum, $sesudah);

            return [
                'sebelum_rows' => self::toLabeledRows($diff['sebelum']),
                'sesudah_rows' => self::toLabeledRows($diff['sesudah']),
            ];
        }

        return [
            'sebelum_rows' => self::toLabeledRows($sebelum),
            'sesudah_rows' => self::toLabeledRows($sesudah),
        ];
    }

    /**
     * @param  array<string, mixed>  $raw
     * @return array<string, mixed>
     */
    private static function filterRawArray(array $raw): array
    {
        $filtered = [];
        foreach ($raw as $key => $value) {
            $k = (string) $key;
            if (str_starts_with($k, '_') || in_array($k, self::IGNORED_KEYS, true)) {
                continue;
            }
            if ($value === null || $value === '' || $value === []) {
                continue;
            }
            $filtered[$k] = is_string($value) ? self::cleanText($value) : $value;
        }

        return $filtered;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<int, array{label: string, value: string}>
     */
    private static function toLabeledRows(array $data): array
    {
        $rows = [];
        foreach ($data as $key => $value) {
            $formatted = self::formatValue((string) $key, $value);
            if ($formatted === '') {
                continue;
            }
            $rows[] = [
                'label' => self::LABELS[$key] ?? ucwords(str_replace('_', ' ', (string) $key)),
                'value' => $formatted,
            ];
        }

        return $rows;
    }

    private static function formatValue(string $key, mixed $value): string
    {
        if ($value === null) {
            return '';
        }
        if (is_array($value)) {
            $value = implode(', ', array_filter(array_map(static fn ($v) => is_scalar($v) ? (string) $v : '', $value)));
        }
        if ($key === 'bulan' && is_numeric($value)) {
            return self::formatBulan((int) $value);
        }
        if (is_bool($value)) {
            return $value ? 'Ya' : 'Tidak';
        }

        return self::cleanText((string) $value);
    }

    private static function formatBulan(int $bulan): string
    {
        return self::BULAN_NAMES[$bulan] ?? (string) $bulan;
    }

    private static function cleanText(?string $value): string
    {
        if ($value === null) {
            return '';
        }

        $plain = html_entity_decode(strip_tags($value), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $plain = preg_replace('/\s+/u', ' ', $plain) ?? $plain;

        return trim($plain);
    }
}
