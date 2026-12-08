<?php

namespace App\Services;

use App\Models\FormulirMitigasi;
use App\Models\RencanaMitigasi;
use App\Models\Risiko;

class MitigasiSyncService
{
    /**
     * Arah 1: Formulir Mitigasi (approved) -> Rencana Mitigasi di halaman Risiko.
     * Menambahkan setiap poin Rencana Aksi Mitigasi Risiko ke tabel rencana_mitigasi
     * tanpa menduplikasi rencana yang sudah ada dan tanpa menghapus progres bulanan.
     */
    public function syncFromFormulirToRencana(FormulirMitigasi $formulir, int $approverId): int
    {
        if ($formulir->status_verifikasi !== 'approved') {
            return 0;
        }

        $risiko = $formulir->risiko()->with('rencana')->first();
        if (! $risiko) {
            return 0;
        }

        $poinAksi = $this->parseActionLines($formulir->rencana_aksi);
        if (empty($poinAksi)) {
            return 0;
        }

        $existingNorm = $risiko->rencana
            ->map(fn (RencanaMitigasi $r): string => $this->normalizeText($r->deskripsi_rencana))
            ->filter()
            ->all();

        $nomorBerikutnya = ((int) $risiko->rencana->max('nomor_rencana')) + 1;
        $ditambahkan = 0;

        foreach ($poinAksi as $poin) {
            $norm = $this->normalizeText($poin);
            if ($norm === '' || in_array($norm, $existingNorm, true)) {
                continue;
            }

            $risiko->rencana()->create([
                'nomor_rencana' => $nomorBerikutnya++,
                'deskripsi_rencana' => '<p>'.e($poin).'</p>',
                'bukti_path' => null,
                'user_id' => $formulir->diisi_oleh ?? $approverId,
                'status_verifikasi' => 'approved',
                'diverifikasi_oleh' => $approverId,
                'diverifikasi_pada' => now(),
            ]);

            $existingNorm[] = $norm;
            $ditambahkan++;
        }

        return $ditambahkan;
    }

    /**
     * Arah 2: Rencana Mitigasi di halaman Risiko -> Formulir Mitigasi Risiko.
     * Menyinkronkan daftar rencana mitigasi aktif ke kolom rencana_aksi pada Formulir Mitigasi.
     * Jika diubah/disetujui Admin ($approvedByAdmin = true), status formulir langsung approved.
     * Jika ditambah oleh PIC bidang ($approvedByAdmin = false), status formulir menjadi pending untuk cross-check Admin.
     */
    public function syncFromRencanaToFormulir(Risiko $risiko, int $actorId, bool $approvedByAdmin): ?FormulirMitigasi
    {
        $risiko->load(['bidang', 'formulirMitigasi', 'rencana' => fn ($q) => $q
            ->where('status_verifikasi', 'approved')
            ->orderBy('nomor_rencana')
            ->orderBy('id'),
        ]);

        $barisRencana = [];
        $seen = [];
        foreach ($risiko->rencana as $rencana) {
            $teks = $this->htmlToPlainLine($rencana->deskripsi_rencana);
            $norm = $this->normalizeText($teks);
            if ($teks === '' || in_array($norm, $seen, true)) {
                continue;
            }
            $barisRencana[] = $teks;
            $seen[] = $norm;
        }

        $formulir = $risiko->formulirMitigasi;
        if (empty($barisRencana)) {
            return $formulir;
        }

        $rencanaAksiGabungan = implode("\n", $barisRencana);

        if ($formulir) {
            $update = [
                'rencana_aksi' => $rencanaAksiGabungan,
                'diisi_oleh' => $actorId,
            ];

            if ($approvedByAdmin) {
                $update['status_verifikasi'] = 'approved';
                $update['catatan_verifikasi'] = null;
                $update['diverifikasi_oleh'] = $actorId;
                $update['diverifikasi_pada'] = now();
            } else {
                $update['status_verifikasi'] = 'pending';
                $update['catatan_verifikasi'] = null;
                $update['diverifikasi_oleh'] = null;
                $update['diverifikasi_pada'] = null;
            }

            $formulir->update($update);

            return $formulir->fresh();
        }

        if ($risiko->bidang_id === null) {
            return null;
        }

        $defaultOpsi = $risiko->jenis_risiko === 'upside'
            ? 'Eksploitasi Risiko'
            : 'Mengurangi KEMUNGKINAN Terjadinya Risiko';

        return FormulirMitigasi::query()->create([
            'risiko_id' => $risiko->id,
            'opsi_mitigasi' => $defaultOpsi,
            'rencana_aksi' => $rencanaAksiGabungan,
            'output' => 'Laporan kegiatan',
            'target' => '1',
            'kendala' => 'tidak ada',
            'sumber_daya' => 'SDM dan regulasi',
            'jadwal_implementasi' => 'Triwulanan',
            'penanggung_jawab' => $risiko->bidang?->nama ?? 'Belum ditentukan',
            'diisi_oleh' => $actorId,
            'status_verifikasi' => $approvedByAdmin ? 'approved' : 'pending',
            'catatan_verifikasi' => null,
            'diverifikasi_oleh' => $approvedByAdmin ? $actorId : null,
            'diverifikasi_pada' => $approvedByAdmin ? now() : null,
        ]);
    }

    /** @return array<int, string> */
    private function parseActionLines(?string $text): array
    {
        $raw = trim((string) $text);
        if ($raw === '') {
            return [];
        }

        $lines = preg_split('/\r\n|\r|\n/', $raw) ?: [];
        $result = [];
        foreach ($lines as $line) {
            $clean = trim($line);
            $clean = preg_replace('/^(?:[•\-\*]+\s*)/u', '', $clean) ?? $clean;
            $clean = trim($clean);
            if ($clean !== '') {
                $result[] = $clean;
            }
        }

        return $result;
    }

    private function htmlToPlainLine(?string $html): string
    {
        $plain = html_entity_decode(strip_tags((string) $html), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $plain = preg_replace('/\s+/u', ' ', $plain) ?? $plain;

        return trim($plain);
    }

    private function normalizeText(?string $text): string
    {
        $plain = $this->htmlToPlainLine($text);
        $plain = preg_replace('/^(?:\d+[\.\)]\s*|[•\-\*]+\s*)/u', '', $plain) ?? $plain;

        return mb_strtolower(trim($plain));
    }
}
