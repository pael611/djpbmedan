<?php

namespace App\Services;

use App\Models\Risiko;
use RuntimeException;

/**
 * Parser murni PHP (tanpa dependensi eksternal) untuk membaca PDF
 * "FORMULIR PROFIL DAN PETA RISIKO" (ekspor incrima.kemenkeu.go.id).
 */
class ProfilRisikoPdfParser
{
    /**
     * @return array{unit_organisasi: string, tahun: int, items: array<int, array<string, mixed>>}
     */
    public function parse(string $filePath): array
    {
        if (! is_file($filePath) || ! is_readable($filePath)) {
            throw new RuntimeException('File PDF tidak dapat dibaca.');
        }

        $raw = (string) file_get_contents($filePath);
        if (! str_starts_with($raw, '%PDF')) {
            throw new RuntimeException('File yang diunggah bukan dokumen PDF yang valid.');
        }

        $objects = $this->extractObjects($raw);
        $fontCmaps = $this->extractFontCmaps($objects);
        $pageNums = $this->resolvePageNumbers($objects);

        if ($pageNums === []) {
            throw new RuntimeException('Halaman PDF tidak ditemukan.');
        }

        $unitOrganisasi = '';
        $tahun = (int) now()->year;
        $rows = [];

        foreach ($pageNums as $pageIndex => $pageObjNum) {
            if (! isset($objects[$pageObjNum])) {
                continue;
            }

            $blocks = $this->extractTextBlocks($objects[$pageObjNum], $objects, $fontCmaps);
            if ($blocks === []) {
                continue;
            }

            // Ambil metadata Unit Organisasi & Periode Penetapan pada halaman 1
            if ($pageIndex === 0) {
                [$unitOrganisasi, $tahun] = $this->extractHeaderMetadata($blocks, $tahun);
            }

            // Berhenti saat memasuki bagian "2. Peta Risiko"
            foreach ($blocks as $b) {
                if (str_starts_with($b['text'], '2. Peta Risiko')) {
                    break 2;
                }
            }

            $minY = $pageIndex === 0 ? 148.0 : 40.0;
            $filtered = array_values(array_filter(
                $blocks,
                fn (array $b): bool => $b['y'] >= $minY && ! $this->isBrowserMarginText($b['text'])
            ));

            // Cari jangkar baris di kolom "No." (misal: 1.1, 2.1, 7.3)
            $anchors = [];
            foreach ($filtered as $b) {
                if ($this->columnOf($b['x']) === 'no' && preg_match('/^\d+\.\d+$/', $b['text'])) {
                    $anchors[] = ['y' => $b['y'], 'no' => $b['text']];
                }
            }
            usort($anchors, fn (array $a, array $b): int => $a['y'] <=> $b['y']);

            $totalAnchors = count($anchors);
            for ($i = 0; $i < $totalAnchors; $i++) {
                $yStart = $anchors[$i]['y'] - 4.0;
                $yEnd = ($i + 1 < $totalAnchors) ? ($anchors[$i + 1]['y'] - 4.0) : 999999.0;

                $cols = [];
                foreach ($filtered as $b) {
                    if ($b['y'] >= $yStart && $b['y'] < $yEnd) {
                        $col = $this->columnOf($b['x']);
                        if ($col !== 'no') {
                            $cols[$col][] = $b;
                        }
                    }
                }

                $joined = [];
                foreach ($cols as $colName => $items) {
                    usort($items, fn (array $a, array $b): int => ($a['y'] <=> $b['y']) ?: ($a['x'] <=> $b['x']));
                    $joined[$colName] = $this->cleanText(implode(' ', array_column($items, 'text')));
                }

                $rows[] = $this->normalizeRow($anchors[$i]['no'], $joined);
            }
        }

        if ($rows === []) {
            throw new RuntimeException('Tidak ada baris Profil Risiko yang terbaca dari PDF. Pastikan dokumen berasal dari Formulir Profil dan Peta Risiko (INCRIMA).');
        }

        return [
            'unit_organisasi' => $unitOrganisasi,
            'tahun' => $tahun,
            'items' => $rows,
        ];
    }

    /**
     * @return array<int, string>
     */
    private function extractObjects(string $raw): array
    {
        $objects = [];
        if (preg_match_all('/(\d+)\s+\d+\s+obj\b(.*?)endobj/s', $raw, $matches, PREG_SET_ORDER)) {
            foreach ($matches as $m) {
                $objects[(int) $m[1]] = $m[2];
            }
        }

        return $objects;
    }

    private function decodeStream(string $body): string
    {
        if (! preg_match('/stream\r?\n(.*?)\r?\n?endstream/s', $body, $m)) {
            return '';
        }

        $data = $m[1];
        if (str_contains($body, '/FlateDecode')) {
            $inflated = @gzuncompress($data);
            if ($inflated === false) {
                $inflated = @gzinflate($data);
            }

            return $inflated === false ? '' : $inflated;
        }

        return $data;
    }

    /**
     * @param  array<int, string>  $objects
     * @return array<int, array<string, string>>
     */
    private function extractFontCmaps(array $objects): array
    {
        $cmaps = [];
        foreach ($objects as $num => $body) {
            if (preg_match('/\/ToUnicode\s+(\d+)\s+\d+\s+R/', $body, $m)) {
                $cmapObj = (int) $m[1];
                if (isset($objects[$cmapObj])) {
                    $cmaps[$num] = $this->parseCmap($this->decodeStream($objects[$cmapObj]));
                }
            }
        }

        return $cmaps;
    }

    /**
     * @return array<string, string>
     */
    private function parseCmap(string $cmapStream): array
    {
        $cmap = [];

        if (preg_match_all('/beginbfchar(.*?)endbfchar/s', $cmapStream, $blocks)) {
            foreach ($blocks[1] as $blk) {
                if (preg_match_all('/<([0-9A-Fa-f]+)>\s*<([0-9A-Fa-f]+)>/', $blk, $pairs, PREG_SET_ORDER)) {
                    foreach ($pairs as $p) {
                        $cmap[strtoupper($p[1])] = $this->hexToUtf8($p[2]);
                    }
                }
            }
        }

        if (preg_match_all('/beginbfrange(.*?)endbfrange/s', $cmapStream, $blocks)) {
            foreach ($blocks[1] as $blk) {
                if (preg_match_all('/<([0-9A-Fa-f]+)>\s*<([0-9A-Fa-f]+)>\s*<([0-9A-Fa-f]+)>/', $blk, $ranges, PREG_SET_ORDER)) {
                    foreach ($ranges as $r) {
                        $start = hexdec($r[1]);
                        $end = hexdec($r[2]);
                        $dst = hexdec($r[3]);
                        $srcWidth = strlen($r[1]);
                        $dstWidth = strlen($r[3]);

                        for ($i = 0; $i <= ($end - $start); $i++) {
                            $srcHex = strtoupper(str_pad(dechex((int) ($start + $i)), $srcWidth, '0', STR_PAD_LEFT));
                            $dstHex = str_pad(dechex((int) ($dst + $i)), $dstWidth, '0', STR_PAD_LEFT);
                            $cmap[$srcHex] = $this->hexToUtf8($dstHex);
                        }
                    }
                }
            }
        }

        return $cmap;
    }

    private function hexToUtf8(string $hex): string
    {
        if (strlen($hex) % 2 !== 0) {
            $hex = '0'.$hex;
        }
        $bin = @hex2bin($hex);
        if ($bin === false) {
            return '';
        }

        return mb_convert_encoding($bin, 'UTF-8', 'UTF-16BE');
    }

    /**
     * @param  array<int, string>  $objects
     * @return array<int, int>
     */
    private function resolvePageNumbers(array $objects): array
    {
        foreach ($objects as $body) {
            if (preg_match('/\/Type\s*\/Pages\b/', $body) && preg_match('/\/Kids\s*\[(.*?)\]/s', $body, $km)) {
                if (preg_match_all('/(\d+)\s+\d+\s+R/', $km[1], $refs)) {
                    return array_map('intval', $refs[1]);
                }
            }
        }

        $fallback = [];
        foreach ($objects as $num => $body) {
            if (preg_match('/\/Type\s*\/Page\b(?!s)/', $body)) {
                $fallback[] = $num;
            }
        }

        return $fallback;
    }

    /**
     * @param  array<int, string>  $objects
     * @param  array<int, array<string, string>>  $fontCmaps
     * @return array<int, array{x: float, y: float, text: string}>
     */
    private function extractTextBlocks(string $pageBody, array $objects, array $fontCmaps): array
    {
        if (! preg_match('/\/Contents\s+(\d+)\s+\d+\s+R/', $pageBody, $cm)) {
            return [];
        }
        $contentObj = (int) $cm[1];
        if (! isset($objects[$contentObj])) {
            return [];
        }

        $resBody = $pageBody;
        if (preg_match('/\/Resources\s+(\d+)\s+\d+\s+R/', $pageBody, $rm) && isset($objects[(int) $rm[1]])) {
            $resBody = $objects[(int) $rm[1]];
        }

        $fontMap = [];
        if (preg_match('/\/Font\s*<<(.*?)>>/s', $resBody, $fm)) {
            if (preg_match_all('/\/(F\d+)\s+(\d+)\s+\d+\s+R/', $fm[1], $fmatches, PREG_SET_ORDER)) {
                foreach ($fmatches as $f) {
                    $fontMap[$f[1]] = $fontCmaps[(int) $f[2]] ?? [];
                }
            }
        }

        $stream = $this->decodeStream($objects[$contentObj]);
        $blocks = [];

        if (! preg_match_all('/BT(.*?)ET/s', $stream, $btMatches)) {
            return [];
        }

        $pattern = '/\/(F\d+)\s+[\d.]+\s+Tf|([-\d.]+)\s+([-\d.]+)\s+([-\d.]+)\s+([-\d.]+)\s+([-\d.]+)\s+([-\d.]+)\s+Tm|<([0-9A-Fa-f]+)>\s*Tj|\[(.*?)\]\s*TJ/s';

        foreach ($btMatches[1] as $bt) {
            $curFont = [];
            $startX = null;
            $startY = null;
            $pieces = [];

            if (preg_match_all($pattern, $bt, $ops, PREG_SET_ORDER)) {
                foreach ($ops as $op) {
                    if (! empty($op[1])) {
                        $curFont = $fontMap[$op[1]] ?? [];
                    } elseif (isset($op[6]) && $op[6] !== '' && $startX === null) {
                        $startX = (float) $op[6];
                        $startY = (float) $op[7];
                    } elseif (isset($op[8]) && $op[8] !== '') {
                        $pieces[] = $this->decodeHexString($op[8], $curFont);
                    } elseif (isset($op[9]) && $op[9] !== '') {
                        if (preg_match_all('/<([0-9A-Fa-f]+)>/', $op[9], $hexParts)) {
                            foreach ($hexParts[1] as $hp) {
                                $pieces[] = $this->decodeHexString($hp, $curFont);
                            }
                        }
                    }
                }
            }

            $joined = trim(implode('', $pieces));
            if ($joined !== '' && $startX !== null && $startY !== null) {
                $blocks[] = ['x' => $startX, 'y' => $startY, 'text' => $joined];
            }
        }

        return $blocks;
    }

    /**
     * @param  array<string, string>  $cmap
     */
    private function decodeHexString(string $hex, array $cmap): string
    {
        $hex = strtoupper($hex);
        $len = strlen($hex);
        $out = '';

        for ($i = 0; $i < $len; $i += 4) {
            $chunk = substr($hex, $i, 4);
            $out .= $cmap[$chunk] ?? '';
        }

        return $out;
    }

    /**
     * @param  array<int, array{x: float, y: float, text: string}>  $blocks
     * @return array{0: string, 1: int}
     */
    private function extractHeaderMetadata(array $blocks, int $defaultYear): array
    {
        $unit = '';
        $tahun = $defaultYear;

        foreach ($blocks as $b) {
            if ($b['y'] > 90.0) {
                continue;
            }
            if ($b['y'] >= 40.0 && $b['y'] <= 55.0 && $b['x'] > 170.0) {
                $unit = trim($unit.' '.$b['text']);
            }
            if ($b['y'] >= 55.0 && $b['y'] <= 75.0 && preg_match('/\b(20\d{2})\b/', $b['text'], $ym)) {
                $tahun = (int) $ym[1];
            }
        }

        return [trim($unit), $tahun];
    }

    private function isBrowserMarginText(string $text): bool
    {
        if (str_contains($text, 'incrima.kemenkeu.go.id')) {
            return true;
        }
        if (preg_match('/^\d+\s*\/\s*\d+$/', $text)) {
            return true;
        }
        if (preg_match('/^\d{1,2}\/\d{1,2}\/\d{2,4},\s+\d{1,2}:\d{2}/', $text)) {
            return true;
        }

        return false;
    }

    private function columnOf(float $x): string
    {
        return match (true) {
            $x < 90.0 => 'sasaran',
            $x < 110.0 => 'no',
            $x < 195.0 => 'kejadian',
            $x < 295.0 => 'penyebab',
            $x < 345.0 => 'dampak',
            $x < 395.0 => 'kategori',
            $x < 495.0 => 'pengendalian',
            $x < 514.0 => 'lk',
            $x < 604.0 => 'penjelasan_lk',
            $x < 624.0 => 'ld',
            $x < 720.0 => 'penjelasan_ld',
            $x < 755.0 => 'besaran',
            $x < 775.0 => 'lr',
            $x < 810.0 => 'prioritas',
            $x < 858.0 => 'keputusan',
            $x < 875.0 => 'res_lk',
            $x < 891.0 => 'res_ld',
            $x < 908.0 => 'res_lr',
            $x < 1000.0 => 'iru_nama',
            default => 'iru_batasan',
        };
    }

    private function cleanText(string $text): string
    {
        $text = str_replace(["\u{FFFD}", "\u{00AD}", "\u{2010}", "\u{2011}", "\u{2013}"], '-', $text);
        $text = preg_replace('/\s+/', ' ', $text) ?? $text;

        return trim($text);
    }

    /**
     * @param  array<string, string>  $raw
     * @return array<string, mixed>
     */
    private function normalizeRow(string $no, array $raw): array
    {
        $kejadian = $raw['kejadian'] ?? '';
        $sasaran = $raw['sasaran'] ?? '';
        $dampak = $raw['dampak'] ?? '';
        $kategoriRaw = $raw['kategori'] ?? '';
        $kategori = $this->normalizeKategori($kategoriRaw);
        $bobotArea = $this->mapDampakToBobotArea($dampak);
        $jenisRisiko = str_contains(strtolower($dampak), 'peningkatan') ? 'upside' : 'downside';

        $lk = max(1, min(5, (int) ($raw['lk'] ?? 1)));
        $ld = max(1, min(5, (int) ($raw['ld'] ?? 1)));
        $besaran = (int) ($raw['besaran'] ?? Risiko::hitungBesaran($lk, $ld));
        $lr = isset($raw['lr']) && $raw['lr'] !== '' ? (int) $raw['lr'] : null;
        $prioritas = isset($raw['prioritas']) && $raw['prioritas'] !== '' ? (int) $raw['prioritas'] : null;
        $keputusanMitigasi = strtolower(trim($raw['keputusan'] ?? '')) === 'ya';

        $resLk = isset($raw['res_lk']) && $raw['res_lk'] !== '' ? (int) $raw['res_lk'] : null;
        $resLd = isset($raw['res_ld']) && $raw['res_ld'] !== '' ? (int) $raw['res_ld'] : null;
        $resLr = isset($raw['res_lr']) && $raw['res_lr'] !== '' ? (int) $raw['res_lr'] : null;

        $iruNama = $raw['iru_nama'] ?? '';
        $iruBatasan = $this->parseIruBatasan($raw['iru_batasan'] ?? '');
        $iruSatuan = $this->inferIruSatuan($iruNama);

        $bidangKode = $this->suggestBidangKode($kejadian);

        return [
            'kode_risiko' => $no,
            'sasaran' => $sasaran,
            'kejadian_risiko' => $kejadian,
            'penyebab' => $raw['penyebab'] ?? '',
            'sistem_pengendalian' => $raw['pengendalian'] ?? '',
            'penjelasan_lk' => $raw['penjelasan_lk'] ?? '',
            'penjelasan_ld' => $raw['penjelasan_ld'] ?? '',
            'dampak' => $dampak,
            'bobot_area_dampak' => $bobotArea,
            'area_dampak' => Risiko::areaDampakUntuk($bobotArea) ?? $dampak,
            'kategori_risiko' => $kategori,
            'jenis_risiko' => $jenisRisiko,
            'level_kemungkinan' => $lk,
            'level_dampak' => $ld,
            'besaran_risiko' => $besaran,
            'level_risiko' => $lr,
            'prioritas_risiko' => $prioritas,
            'keputusan_mitigasi' => $keputusanMitigasi,
            'residual_lk' => $resLk,
            'residual_ld' => $resLd,
            'residual_lr' => $resLr,
            'iru_nama' => $iruNama,
            'iru_satuan' => $iruSatuan,
            'iru_polarisasi' => $iruBatasan['polarisasi'],
            'iru_batas_aman' => $iruBatasan['batas_aman'],
            'iru_batas_atas' => $iruBatasan['batas_atas'],
            'iru_batas_bawah' => $iruBatasan['batas_bawah'],
            'iru_batasan_raw' => $raw['iru_batasan'] ?? '',
            'bidang_kode' => $bidangKode,
        ];
    }

    private function normalizeKategori(string $raw): ?string
    {
        $lower = strtolower($raw);
        foreach (array_keys(Risiko::KATEGORI_RISIKO) as $kat) {
            if (str_contains($lower, strtolower($kat))) {
                return $kat;
            }
        }

        return null;
    }

    private function mapDampakToBobotArea(string $dampak): ?int
    {
        $lower = strtolower($dampak);

        return match (true) {
            str_contains($lower, 'keuangan negara') => 1,
            str_contains($lower, 'reputasi') => 2,
            str_contains($lower, 'sanksi') || str_contains($lower, 'pidana') || str_contains($lower, 'administratif') => 3,
            str_contains($lower, 'kecelakaan') || str_contains($lower, 'penyakit') => 4,
            str_contains($lower, 'layanan') => 5,
            str_contains($lower, 'strategis') || str_contains($lower, 'proyek') => 6,
            str_contains($lower, 'kinerja') => 7,
            default => null,
        };
    }

    /**
     * @return array{polarisasi: ?string, batas_aman: ?float, batas_atas: ?float, batas_bawah: ?float}
     */
    private function parseIruBatasan(string $raw): array
    {
        $bm = null;
        $ba = null;
        $bb = null;

        if (preg_match('/BM\s*:\s*([0-9.,]+)/i', $raw, $m)) {
            $bm = (float) str_replace(',', '.', $m[1]);
        }
        if (preg_match('/BA\s*:\s*([0-9.,]+)/i', $raw, $m)) {
            $ba = (float) str_replace(',', '.', $m[1]);
        }
        if (preg_match('/BB\s*:\s*([0-9.,]+)/i', $raw, $m)) {
            $bb = (float) str_replace(',', '.', $m[1]);
        }

        $polarisasi = null;
        if ($bm !== null && $ba !== null && $bb !== null) {
            $polarisasi = 'stabilize';
        } elseif ($bm !== null && $ba !== null) {
            $polarisasi = 'minimize';
        } elseif ($bm !== null && $bb !== null) {
            $polarisasi = 'maximize';
        }

        return [
            'polarisasi' => $polarisasi,
            'batas_aman' => $bm,
            'batas_atas' => $ba,
            'batas_bawah' => $bb,
        ];
    }

    private function inferIruSatuan(string $nama): string
    {
        $lower = strtolower($nama);
        if (str_contains($lower, 'persentase') || str_contains($lower, '%')) {
            return '%';
        }
        if (str_contains($lower, 'frekuensi')) {
            return 'kali';
        }

        return 'jumlah';
    }

    private function suggestBidangKode(string $kejadian): ?string
    {
        $exact = Risiko::bidangKodeUntuk($kejadian);
        if ($exact !== null) {
            return $exact;
        }

        $lower = strtolower($kejadian);

        return match (true) {
            str_contains($lower, 'rpd') || str_contains($lower, 'dipa') || str_contains($lower, 'konsultasi') => 'PPA_I',
            str_contains($lower, 'tkdd') || str_contains($lower, 'dau') => 'PPA_II',
            str_contains($lower, 'lk bun') || str_contains($lower, 'cms') => 'PAPK',
            str_contains($lower, 'rumah dinas') || str_contains($lower, 'server') => 'UMUM',
            str_contains($lower, 'ownership') || str_contains($lower, 'media') || str_contains($lower, 'korupsi') || str_contains($lower, 'integritas') || str_contains($lower, 'kebocoran') => 'SKKI',
            default => null,
        };
    }
}
