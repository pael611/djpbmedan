<?php

namespace App\Services;

use App\Models\Bidang;
use App\Models\NilaiAwalRisiko;
use App\Models\ProgresMitigasi;
use App\Models\RencanaMitigasi;
use App\Models\Risiko;
use DOMDocument;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;
use PhpOffice\PhpPresentation\DocumentLayout;
use PhpOffice\PhpPresentation\IOFactory;
use PhpOffice\PhpPresentation\PhpPresentation;
use PhpOffice\PhpPresentation\Shape\Drawing\Gd as DrawingGd;
use PhpOffice\PhpPresentation\Shape\RichText;
use PhpOffice\PhpPresentation\Shape\Table\Cell;
use PhpOffice\PhpPresentation\Slide;
use PhpOffice\PhpPresentation\Slide\Background\Image as SlideBackgroundImage;
use PhpOffice\PhpPresentation\Style\Alignment;
use PhpOffice\PhpPresentation\Style\Border;
use PhpOffice\PhpPresentation\Style\Color;
use PhpOffice\PhpPresentation\Style\Fill;

class UprPptxExportService
{
    private const BULAN = [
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

    private const ROMAWI = [
        1 => 'I',
        2 => 'II',
        3 => 'III',
        4 => 'IV',
    ];

    private const STATUS_VERIFIKASI = [
        'pending' => 'Menunggu validasi',
        'approved' => 'Terverifikasi',
        'rejected' => 'Ditolak',
    ];

    private const WARNA_MATRIKS = [
        'biru' => 'FF5CC8FF',
        'hijau' => 'FF1EEB77',
        'kuning' => 'FFFFFF00',
        'oranye' => 'FFF79646',
        'merah' => 'FFF24C4C',
    ];

    private const WARNA_DAFTAR = [
        'merah' => 'FFFF0000',
        'oranye' => 'FFFFC000',
        'kuning' => 'FFFFFF00',
        'hijau' => 'FF92D050',
        'biru' => 'FF5B9BD5',
    ];

    private int $logoCounter = 0;

    /**
     * Menghasilkan file .pptx Rapat UPR (Cover + Peta Risiko 5x5 + Divider & Detail per Bidang)
     * dan mengembalikan path file sementara.
     */
    public function generate(
        int $tahun,
        ?int $bulan = null,
        ?int $triwulan = null,
        ?int $bidangId = null
    ): string {
        $this->logoCounter = 0;

        // Default ke triwulan & bulan waktu sistem kecuali Admin memilih filter triwulan/bulan tertentu
        $kuartalAktif = $triwulan ?? ($bulan ? (int) ceil($bulan / 3) : now()->quarter);
        $bulanRapat = $bulan ?? ($triwulan ? min(12, $triwulan * 3) : now()->month);
        $bulanAktual = $bulan ?? ($triwulan ? min(12, $triwulan * 3) : now()->month);
        $tahunAktual = $tahun;
        $triwulanEfektif = $kuartalAktif;
        $bulanAwalTriwulan = ($kuartalAktif - 1) * 3 + 1;
        $bulanAkhirTriwulan = $kuartalAktif * 3;
        $triwulanRekomendasi = $kuartalAktif === 4 ? 1 : $kuartalAktif + 1;
        $tahunRekomendasi = $kuartalAktif === 4 ? $tahun + 1 : $tahun;

        $namaBulanRapat = self::BULAN[$bulanRapat] ?? 'Oktober';
        $namaBulanAktual = self::BULAN[$bulanAktual] ?? 'September';
        $labelAwalTahun = 'P'.substr((string) $tahun, -2);
        $labelKuartal = 'Q'.$kuartalAktif;

        $presentation = new PhpPresentation();
        $presentation->getLayout()->setDocumentLayout(DocumentLayout::LAYOUT_SCREEN_16X9, true);
        $presentation->getDocumentProperties()
            ->setCreator('PARIBAN — Kanwil DJPb Provinsi Sumatera Utara')
            ->setTitle("Rapat UPR Kanwil {$namaBulanRapat} {$tahun}")
            ->setSubject('Progress Mitigasi Risiko');

        // Slide 1: Cover
        $this->buildCoverSlide(
            $presentation->getActiveSlide(),
            $namaBulanRapat,
            $namaBulanAktual,
            $tahun,
            $tahunAktual
        );

        // Ambil data Dashboard (Matriks 5x5 + 10 Daftar Kejadian Risiko)
        [$matriksSaatIni, $daftarKejadian] = $this->loadDashboardData(
            $tahun,
            $triwulanEfektif,
            $kuartalAktif,
            $bidangId,
            $bulan
        );

        // Slide 2: Peta Risiko Kanwil (Matriks 5x5 + Legenda + Tabel 10 Kejadian Risiko)
        $this->buildPetaRisikoSlide(
            $presentation->createSlide(),
            $tahun,
            $labelAwalTahun,
            $labelKuartal,
            $matriksSaatIni,
            $daftarKejadian
        );

        // Slide 3+: Divider Bidang + Detail Risiko per Bidang
        $bidangList = Bidang::query()
            ->when($bidangId, fn (Builder $q) => $q->where('id', $bidangId))
            ->orderBy('id')
            ->get();

        foreach ($bidangList as $bidang) {
            $risikoBidang = Risiko::query()
                ->where('bidang_id', $bidang->id)
                ->where('tahun', $tahun)
                ->where('is_aktif', true)
                ->where(function (Builder $q) use ($kuartalAktif, $bulanAwalTriwulan, $bulanAkhirTriwulan, $tahun): void {
                    $q->where('triwulan', $kuartalAktif)
                        ->orWhereHas('evaluasiBulanan', fn (Builder $e) => $e
                            ->where('tahun', $tahun)
                            ->whereBetween('bulan', [$bulanAwalTriwulan, $bulanAkhirTriwulan]))
                        ->orWhereHas('rencana.progres', fn (Builder $p) => $p
                            ->where('tahun', $tahun)
                            ->where('status_verifikasi', 'approved')
                            ->whereBetween('bulan', [$bulanAwalTriwulan, $bulanAkhirTriwulan]));
                })
                ->with([
                    'bidang:id,kode,nama',
                    'rencana' => fn (HasMany $q) => $q
                        ->select(['id', 'risiko_id', 'deskripsi_rencana', 'status_verifikasi'])
                        ->orderBy('id'),
                    'rencana.progres' => function (HasMany $q) use ($tahun, $bulanAwalTriwulan, $bulanAkhirTriwulan): void {
                        $q->select(['id', 'rencana_id', 'deskripsi_progres', 'bulan', 'tahun', 'status_verifikasi'])
                            ->where('tahun', $tahun)
                            ->where('status_verifikasi', 'approved')
                            ->whereBetween('bulan', [$bulanAwalTriwulan, $bulanAkhirTriwulan])
                            ->orderBy('bulan')
                            ->orderBy('id');
                    },
                    'rekomendasiRisiko' => fn (HasMany $q) => $q
                        ->orderByDesc('tahun')
                        ->orderByDesc('triwulan')
                        ->orderByDesc('id'),
                ])
                ->orderByPriority()
                ->get();

            if ($risikoBidang->isEmpty()) {
                continue;
            }

            $this->buildBidangDividerSlide($presentation->createSlide(), $bidang->nama, $tahun);

            foreach ($risikoBidang as $risiko) {
                // Prioritas pencocokan rekomendasi fleksibel:
                // 1. Tepat pada periode default (triwulan berjalan + 1), misal Feb (TW I) -> TW II
                // 2. Rekomendasi periode terdekat >= triwulan aktif pada tahun berjalan (hasil input fleksibel Admin)
                // 3. Rekomendasi terbaru pada tahun berjalan jika ada
                $rekDipilih = $risiko->rekomendasiRisiko->first(
                    fn ($rek): bool => (int) $rek->tahun === $tahunRekomendasi && (int) $rek->triwulan === $triwulanRekomendasi
                ) ?? $risiko->rekomendasiRisiko
                    ->filter(fn ($rek): bool => (int) $rek->tahun === $tahun && (int) $rek->triwulan >= $kuartalAktif)
                    ->sortBy('triwulan')
                    ->first()
                  ?? $risiko->rekomendasiRisiko->first(
                      fn ($rek): bool => (int) $rek->tahun === $tahun
                  );

                $twRekTampil = $rekDipilih ? (int) $rekDipilih->triwulan : $triwulanRekomendasi;
                $thnRekTampil = $rekDipilih ? (int) $rekDipilih->tahun : $tahunRekomendasi;
                $risiko->setRelation('rekomendasiRisiko', $rekDipilih ? collect([$rekDipilih]) : collect());

                $this->buildRisikoSlides(
                    $presentation,
                    $risiko,
                    $namaBulanAktual,
                    $tahunAktual,
                    self::ROMAWI[$twRekTampil] ?? 'I',
                    $thnRekTampil
                );
            }
        }

        // Slide penutup "Terima Kasih"
        $this->buildClosingSlide($presentation->createSlide(), $tahun);

        $baseTemp = tempnam(sys_get_temp_dir(), 'pariban_pptx_');
        if ($baseTemp === false) {
            throw new \RuntimeException('Gagal membuat file sementara untuk export PPTX.');
        }
        @unlink($baseTemp);
        $tempPath = $baseTemp.'.pptx';

        $writer = IOFactory::createWriter($presentation, 'PowerPoint2007');
        $writer->save($tempPath);

        return $tempPath;
    }

    /**
     * @return array{0: array<int, array<int, Collection<int, Risiko>>>, 1: array<int, array<string, mixed>>}
     */
    private function loadDashboardData(
        int $tahun,
        ?int $triwulanEfektif,
        int $kuartalAktif,
        ?int $bidangId,
        ?int $bulan = null
    ): array {
        $risiko = Risiko::with([
            'bidang',
            'evaluasiBulanan' => fn ($query) => $query
                ->where('tahun', $tahun)
                ->orderByDesc('bulan'),
            'rekomendasiRisiko' => fn ($query) => $query
                ->where('tahun', $tahun)
                ->when($triwulanEfektif, fn ($q) => $q->where('triwulan', $triwulanEfektif)),
        ])
            ->where('tahun', $tahun)
            ->where('is_aktif', true)
            ->where(function (Builder $q) use ($triwulanEfektif, $bulan, $tahun): void {
                if ($bulan !== null) {
                    $q->where('triwulan', (int) ceil($bulan / 3))
                        ->orWhereHas('evaluasiBulanan', fn (Builder $e) => $e
                            ->where('tahun', $tahun)
                            ->where('bulan', $bulan))
                        ->orWhereHas('rencana.progres', fn (Builder $p) => $p
                            ->where('tahun', $tahun)
                            ->where('bulan', $bulan)
                            ->where('status_verifikasi', 'approved'));
                } elseif ($triwulanEfektif) {
                    $q->where('triwulan', $triwulanEfektif)
                        ->orWhereHas('evaluasiBulanan', fn (Builder $e) => $e
                            ->where('tahun', $tahun)
                            ->whereBetween('bulan', [($triwulanEfektif - 1) * 3 + 1, $triwulanEfektif * 3]));
                }
            })
            ->when($bidangId, fn ($q) => $q->where('bidang_id', $bidangId))
            ->orderByPriority()
            ->get();

        $matriks = [];
        for ($k = 1; $k <= 5; $k++) {
            for ($d = 1; $d <= 5; $d++) {
                $matriks[$k][$d] = collect();
            }
        }
        foreach ($risiko as $r) {
            $evalAktif = $r->evaluasiUntukPeriode($bulan, $triwulanEfektif, $tahun);
            $lk = $evalAktif ? (int) $evalAktif->level_kemungkinan : (int) $r->level_kemungkinan;
            $ld = $evalAktif ? (int) $evalAktif->level_dampak : (int) $r->level_dampak;
            $matriks[$lk][$ld]->push($r);
        }

        $risikoTahunIniCollection = Risiko::with([
            'evaluasiBulanan' => fn ($query) => $query
                ->where('tahun', $tahun)
                ->orderByDesc('bulan'),
            'rekomendasiRisiko' => fn ($query) => $query
                ->where('tahun', $tahun)
                ->orderByDesc('triwulan'),
        ])
            ->where('tahun', $tahun)
            ->where('is_aktif', true)
            ->when($bidangId, fn ($q) => $q->where('bidang_id', $bidangId))
            ->orderByPriority()
            ->get();

        $risikoTahunIni = $risikoTahunIniCollection->groupBy('kejadian_risiko');

        $nilaiAwalMap = NilaiAwalRisiko::query()
            ->where('tahun', $tahun)
            ->get()
            ->keyBy(fn (NilaiAwalRisiko $item): string => mb_strtolower(trim($item->kejadian_risiko)));

        $sudahAdaPenetapanTahun = Risiko::query()
            ->where('tahun', $tahun)
            ->when($bidangId, fn ($q) => $q->where('bidang_id', $bidangId))
            ->exists();

        $semuaNamaKejadian = $risikoTahunIniCollection->isNotEmpty()
            ? $risikoTahunIni->keys()->all()
            : ($sudahAdaPenetapanTahun ? [] : array_values(Risiko::DAFTAR_KEJADIAN_RISIKO));

        $daftarKejadian = [];
        $nomorUrut = 1;
        foreach ($semuaNamaKejadian as $namaKejadian) {
            $kunciNorm = mb_strtolower(trim((string) $namaKejadian));
            $kandidat = $risikoTahunIni->get($namaKejadian, collect());
            $risikoKuartal = $kandidat->firstWhere('triwulan', $kuartalAktif)
                ?? $kandidat->first(fn (Risiko $item): bool => (int) $item->triwulan <= $kuartalAktif)
                ?? $kandidat->first();

            $nilaiAwal = $nilaiAwalMap->get($kunciNorm)?->nilai_awal
                ?? $risikoKuartal?->nilai_tahun_sebelumnya
                ?? ($risikoKuartal ? (int) $risikoKuartal->besaran_risiko : null);

            $nilaiKuartal = null;
            if ($risikoKuartal) {
                $bulanAwalQ = ($kuartalAktif - 1) * 3 + 1;
                $bulanAkhirQ = $kuartalAktif * 3;
                $evalKuartal = $risikoKuartal->evaluasiBulanan->first(
                    fn ($e) => (int) $e->bulan >= $bulanAwalQ && (int) $e->bulan <= $bulanAkhirQ
                );
                if ($evalKuartal) {
                    $nilaiKuartal = (int) $evalKuartal->besaran_risiko;
                } else {
                    $rekomendasiKuartal = $risikoKuartal->rekomendasiRisiko->firstWhere('triwulan', $kuartalAktif);
                    $nilaiKuartal = $rekomendasiKuartal?->rekomendasi_besaran ?? (int) $risikoKuartal->besaran_risiko;
                }
            }

            $nilaiResidual = $risikoKuartal?->besaranResidualHarapan();

            $daftarKejadian[] = [
                'no' => $nomorUrut++,
                'kejadian_risiko' => $namaKejadian,
                'nilai_awal' => $nilaiAwal,
                'kode_awal' => $nilaiAwal ? Risiko::klasifikasi($nilaiAwal)['kode'] : null,
                'nilai_kuartal' => $nilaiKuartal,
                'kode_kuartal' => $nilaiKuartal ? Risiko::klasifikasi($nilaiKuartal)['kode'] : null,
                'nilai_residual' => $nilaiResidual,
                'kode_residual' => $nilaiResidual ? Risiko::klasifikasi($nilaiResidual)['kode'] : null,
            ];
        }

        return [$matriks, $daftarKejadian];
    }

    private function buildCoverSlide(
        Slide $slide,
        string $namaBulanRapat,
        string $namaBulanAktual,
        int $tahun,
        int $tahunAktual
    ): void {
        $this->addLogo($slide, 28, 20, 52);

        $this->createFilledBox($slide, 430, 26, 510, 464, 'FFC4C400');

        $badge = $this->createFilledBox($slide, 470, 56, 430, 48, 'FFDCE6D5', 'FF005FAC');
        $badge->getActiveParagraph()->getAlignment()
            ->setHorizontal(Alignment::HORIZONTAL_CENTER)
            ->setVertical(Alignment::VERTICAL_CENTER);
        $badge->createTextRun('PROGRESS MITIGASI RISIKO')->getFont()
            ->setName('Calibri')->setBold(true)->setSize(22)->setColor(new Color('FF1F2937'));

        $title = $slide->createRichTextShape()->setOffsetX(28)->setOffsetY(132)->setWidth(385)->setHeight(110);
        $this->writeLines($title, [
            'RAPAT UPR BULAN',
            strtoupper($namaBulanRapat).' '.$tahun,
        ], 28, true, 'FF005FAC');

        $sub = $slide->createRichTextShape()->setOffsetX(28)->setOffsetY(258)->setWidth(385)->setHeight(135);
        $this->writeLines($sub, [
            'PROGRESS MITIGASI RISIKO',
            'S.D. BULAN '.strtoupper($namaBulanAktual).' '.$tahunAktual,
            'KANWIL DJPb PROVINSI',
            'SUMATERA UTARA TAHUN '.$tahun,
        ], 15, true, 'FF111827');

        $this->createFilledBox($slide, 28, 405, 360, 2, 'FF005FAC');
        $footer = $slide->createRichTextShape()->setOffsetX(28)->setOffsetY(416)->setWidth(370)->setHeight(55);
        $this->writeLines($footer, [
            'Kanwil DJPb Provinsi Sumatera Utara',
            (string) $tahun,
        ], 13, true, 'FF334155');

        $this->createFilledBox($slide, 0, 490, 420, 18, 'FFFAB715');
        $this->createFilledBox($slide, 0, 508, 960, 32, 'FF0066B3');
    }

    /**
     * @param  array<int, array<int, Collection<int, Risiko>>>  $matriksSaatIni
     * @param  array<int, array<string, mixed>>  $daftarKejadian
     */
    private function buildPetaRisikoSlide(
        Slide $slide,
        int $tahun,
        string $labelAwalTahun,
        string $labelKuartal,
        array $matriksSaatIni,
        array $daftarKejadian
    ): void {
        $heading = $slide->createRichTextShape()->setOffsetX(24)->setOffsetY(12)->setWidth(430)->setHeight(32);
        $heading->createTextRun("Peta Risiko Kanwil DJPb Sumut {$tahun}")->getFont()
            ->setName('Calibri')->setBold(true)->setSize(18)->setColor(new Color('FF111827'));

        // Header atas Matriks (tanpa colSpan agar 100% valid di Microsoft PowerPoint)
        $hdrLeft = $this->createFilledBox($slide, 24, 48, 90, 22, 'FFF8FAFC', 'FF374151');
        $hdrLeft->getActiveParagraph()->getAlignment()
            ->setHorizontal(Alignment::HORIZONTAL_CENTER)
            ->setVertical(Alignment::VERTICAL_CENTER);
        $hdrLeft->createTextRun('Matriks 5x5')->getFont()
            ->setName('Calibri')->setBold(true)->setSize(8)->setColor(new Color('FF111827'));

        $hdrRight = $this->createFilledBox($slide, 114, 48, 325, 22, 'FFF8FAFC', 'FF374151');
        $hdrRight->getActiveParagraph()->getAlignment()
            ->setHorizontal(Alignment::HORIZONTAL_CENTER)
            ->setVertical(Alignment::VERTICAL_CENTER);
        $hdrRight->createTextRun('Level Dampak')->getFont()
            ->setName('Calibri')->setBold(true)->setSize(9)->setColor(new Color('FF111827'));

        // Tabel Matriks 5x5 (7 kolom murni tanpa colSpan/rowSpan)
        $matriksTable = $slide->createTableShape(7);
        $matriksTable->setOffsetX(24)->setOffsetY(70)->setWidth(415);

        $colWidths = [22, 68, 65, 65, 65, 65, 65];
        $labelD = [1 => '1-Tdk Sig.', 2 => '2-Minor', 3 => '3-Moderat', 4 => '4-Sig.', 5 => '5-Sgt Sig.'];
        $labelK = [5 => 'Hampir Pasti', 4 => 'Sering', 3 => 'Kadang', 2 => 'Jarang', 1 => 'Sgt Jarang'];

        $rHeader = $matriksTable->createRow()->setHeight(20);
        $this->styleCell($rHeader->nextCell()->setWidth($colWidths[0]), 'K', 'FFFFFFFF', 'FF111827', 7, true, Alignment::HORIZONTAL_CENTER, 'FF374151');
        $this->styleCell($rHeader->nextCell()->setWidth($colWidths[1]), 'Kemungkinan', 'FFFFFFFF', 'FF111827', 7, true, Alignment::HORIZONTAL_LEFT, 'FF374151');
        for ($d = 1; $d <= 5; $d++) {
            $this->styleCell($rHeader->nextCell()->setWidth($colWidths[$d + 1]), $labelD[$d], 'FFFFFFFF', 'FF111827', 7, false, Alignment::HORIZONTAL_CENTER, 'FF374151');
        }

        for ($k = 5; $k >= 1; $k--) {
            $row = $matriksTable->createRow()->setHeight(52);
            $this->styleCell($row->nextCell()->setWidth($colWidths[0]), (string) $k, 'FFFFFFFF', 'FF111827', 8, true, Alignment::HORIZONTAL_CENTER, 'FF374151');
            $this->styleCell($row->nextCell()->setWidth($colWidths[1]), $labelK[$k], 'FFFFFFFF', 'FF111827', 7, false, Alignment::HORIZONTAL_LEFT, 'FF374151');

            for ($d = 1; $d <= 5; $d++) {
                $besaran = Risiko::hitungBesaran($k, $d);
                $kode = Risiko::klasifikasi($besaran)['kode'];
                $bg = self::WARNA_MATRIKS[$kode] ?? 'FFFFFFFF';

                $cellRisks = $matriksSaatIni[$k][$d];
                $cell = $row->nextCell()->setWidth($colWidths[$d + 1]);
                $this->styleCell($cell, (string) $besaran, $bg, 'FF111827', 14, true, Alignment::HORIZONTAL_LEFT, 'FF374151', Alignment::VERTICAL_TOP);

                if ($cellRisks->isNotEmpty()) {
                    if (extension_loaded('gd')) {
                        $cellX = 114 + (($d - 1) * 65);
                        $cellY = 90 + ((5 - $k) * 52);
                        $this->addMatrixRiskIcons($slide, $cellRisks, $cellX, $cellY);
                    } else {
                        $ids = $cellRisks->pluck('id')->map(fn ($id) => '#'.$id)->implode(' ');
                        $p = $cell->createParagraph();
                        $p->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);
                        $p->createTextRun($ids)->getFont()->setName('Calibri')->setBold(true)->setSize(7)->setColor(new Color('FF111827'));
                    }
                }
            }
        }

        // Tabel Legenda (kiri bawah)
        $legenda = $slide->createTableShape(3);
        $legenda->setOffsetX(24)->setOffsetY(368)->setWidth(315);
        $legWidths = [130, 100, 85];

        $lh = $legenda->createRow()->setHeight(22);
        $this->styleCell($lh->nextCell()->setWidth($legWidths[0]), 'Level Risiko', 'FFFFFFFF', 'FF111827', 9, true, Alignment::HORIZONTAL_CENTER, 'FF374151');
        $this->styleCell($lh->nextCell()->setWidth($legWidths[1]), 'Besaran Risiko', 'FFFFFFFF', 'FF111827', 9, true, Alignment::HORIZONTAL_CENTER, 'FF374151');
        $this->styleCell($lh->nextCell()->setWidth($legWidths[2]), 'Warna', 'FFFFFFFF', 'FF111827', 9, true, Alignment::HORIZONTAL_CENTER, 'FF374151');

        $legRows = [
            ['Sangat Tinggi (5)', '20 - 25', 'Merah', 'FFFF0000'],
            ['Tinggi (4)', '16 - 19', 'Oranye', 'FFFFC000'],
            ['Sedang (3)', '12 - 15', 'Kuning', 'FFFFFF00'],
            ['Rendah (2)', '6 - 11', 'Hijau', 'FF00B050'],
            ['Sangat Rendah (1)', '1 - 5', 'Biru', 'FF5B9BD5'],
        ];
        foreach ($legRows as [$lvl, $range, $warna, $hex]) {
            $lr = $legenda->createRow()->setHeight(22);
            $this->styleCell($lr->nextCell()->setWidth($legWidths[0]), $lvl, 'FFFCECE2', 'FF111827', 8, false, Alignment::HORIZONTAL_CENTER, 'FF374151');
            $this->styleCell($lr->nextCell()->setWidth($legWidths[1]), $range, 'FFFCECE2', 'FF111827', 8, false, Alignment::HORIZONTAL_CENTER, 'FF374151');
            $this->styleCell($lr->nextCell()->setWidth($legWidths[2]), $warna, $hex, 'FF111827', 8, true, Alignment::HORIZONTAL_CENTER, 'FF374151');
        }

        // Legenda Jenis Risiko (Bintang = Downside Risk, Oval = Upside Risk) di kanan tabel legenda
        $this->addJenisRisikoLegend($slide, 345, 368, 107, 132);

        // Tabel Daftar Kejadian Risiko (kanan penuh) — termasuk kolom Residual Harapan
        $daftar = $slide->createTableShape(5);
        $daftar->setOffsetX(460)->setOffsetY(12)->setWidth(486);
        $dWidths = [28, 310, 46, 46, 56];

        $dh = $daftar->createRow()->setHeight(30);
        $this->styleCell($dh->nextCell()->setWidth($dWidths[0]), 'No', 'FF4BACC6', 'FFFFFFFF', 9, true, Alignment::HORIZONTAL_CENTER, 'FFFFFFFF');
        $this->styleCell($dh->nextCell()->setWidth($dWidths[1]), 'Kejadian Risiko', 'FF4BACC6', 'FFFFFFFF', 9, true, Alignment::HORIZONTAL_CENTER, 'FFFFFFFF');
        $this->styleCell($dh->nextCell()->setWidth($dWidths[2]), $labelAwalTahun, 'FF4BACC6', 'FFFFFFFF', 9, true, Alignment::HORIZONTAL_CENTER, 'FFFFFFFF');
        $this->styleCell($dh->nextCell()->setWidth($dWidths[3]), $labelKuartal, 'FF4BACC6', 'FFFFFFFF', 9, true, Alignment::HORIZONTAL_CENTER, 'FFFFFFFF');
        $this->styleCell($dh->nextCell()->setWidth($dWidths[4]), 'Residual Harapan', 'FF005FAC', 'FFFFFFFF', 8, true, Alignment::HORIZONTAL_CENTER, 'FFFFFFFF');

        if ($daftarKejadian === []) {
            $emptyRow = $daftar->createRow()->setHeight(36);
            $this->styleCell($emptyRow->nextCell()->setWidth($dWidths[0]), '-', 'FFF8FAFC', 'FF64748B', 9, false, Alignment::HORIZONTAL_CENTER, 'FFFFFFFF');
            $this->styleCell($emptyRow->nextCell()->setWidth($dWidths[1]), "Belum ada kejadian risiko aktif pada tahun {$tahun}.", 'FFF8FAFC', 'FF64748B', 9, false, Alignment::HORIZONTAL_LEFT, 'FFFFFFFF');
            $this->styleCell($emptyRow->nextCell()->setWidth($dWidths[2]), '-', 'FFF8FAFC', 'FF64748B', 9, false, Alignment::HORIZONTAL_CENTER, 'FFFFFFFF');
            $this->styleCell($emptyRow->nextCell()->setWidth($dWidths[3]), '-', 'FFF8FAFC', 'FF64748B', 9, false, Alignment::HORIZONTAL_CENTER, 'FFFFFFFF');
            $this->styleCell($emptyRow->nextCell()->setWidth($dWidths[4]), '-', 'FFF8FAFC', 'FF64748B', 9, false, Alignment::HORIZONTAL_CENTER, 'FFFFFFFF');

            return;
        }

        $rowHeight = max(24, min(48, (int) floor(480 / max(1, count($daftarKejadian)))));
        foreach ($daftarKejadian as $item) {
            $bgBaris = $item['kode_awal']
                ? (self::WARNA_DAFTAR[$item['kode_awal']] ?? 'FFF8FAFC')
                : ($item['kode_kuartal'] ? (self::WARNA_DAFTAR[$item['kode_kuartal']] ?? 'FFF8FAFC') : 'FFF8FAFC');
            $bgAwal = $item['kode_awal'] ? (self::WARNA_DAFTAR[$item['kode_awal']] ?? 'FFF8FAFC') : 'FFF8FAFC';
            $bgKuartal = $item['kode_kuartal'] ? (self::WARNA_DAFTAR[$item['kode_kuartal']] ?? 'FFF8FAFC') : 'FFF8FAFC';
            $bgResidual = ($item['kode_residual'] ?? null)
                ? (self::WARNA_DAFTAR[$item['kode_residual']] ?? 'FFF8FAFC')
                : 'FFF8FAFC';

            $dr = $daftar->createRow()->setHeight($rowHeight);
            $this->styleCell($dr->nextCell()->setWidth($dWidths[0]), (string) $item['no'], $bgBaris, 'FF111827', 9, true, Alignment::HORIZONTAL_CENTER, 'FFFFFFFF');
            $this->styleCell($dr->nextCell()->setWidth($dWidths[1]), (string) $item['kejadian_risiko'], $bgBaris, 'FF111827', 9, false, Alignment::HORIZONTAL_LEFT, 'FFFFFFFF');
            $this->styleCell($dr->nextCell()->setWidth($dWidths[2]), $item['nilai_awal'] !== null ? (string) $item['nilai_awal'] : '-', $bgAwal, 'FF111827', 11, true, Alignment::HORIZONTAL_CENTER, 'FFFFFFFF');
            $this->styleCell($dr->nextCell()->setWidth($dWidths[3]), $item['nilai_kuartal'] !== null ? (string) $item['nilai_kuartal'] : '-', $bgKuartal, 'FF111827', 11, true, Alignment::HORIZONTAL_CENTER, 'FFFFFFFF');
            $this->styleCell($dr->nextCell()->setWidth($dWidths[4]), ($item['nilai_residual'] ?? null) !== null ? (string) $item['nilai_residual'] : '-', $bgResidual, 'FF111827', 11, true, Alignment::HORIZONTAL_CENTER, 'FFFFFFFF');
        }
    }

    private function applyKemenkeuBackground(Slide $slide, int $tahun): bool
    {
        $bgPath = public_path('image/image.png');
        if (is_file($bgPath) && is_readable($bgPath)) {
            $bg = new SlideBackgroundImage();
            $bg->setPath($bgPath);
            $slide->setBackground($bg);

            return true;
        }

        // Fallback tema Kemenkeu/DJPb jika public/image/image.png belum tersedia
        $this->createFilledBox($slide, 0, 0, 340, 96, 'FF005FAC');
        $this->createFilledBox($slide, 0, 96, 340, 4, 'FFF59E0B');
        $this->addLogo($slide, 26, 20, 52);

        $footerBar = $this->createFilledBox($slide, 0, 506, 960, 34, 'FF005FAC');
        $footerBar->getActiveParagraph()->getAlignment()
            ->setHorizontal(Alignment::HORIZONTAL_LEFT)
            ->setVertical(Alignment::VERTICAL_CENTER);
        $footerBar->createTextRun("© {$tahun} Direktorat Jenderal Perbendaharaan — Kanwil DJPb Provinsi Sumatera Utara")
            ->getFont()->setName('Calibri')->setSize(11)->setColor(new Color('FFFFFFFF'));

        return false;
    }

    private function buildBidangDividerSlide(Slide $slide, string $namaBidang, int $tahun): void
    {
        $this->applyKemenkeuBackground($slide, $tahun);

        // Garis aksen emas tipis di atas judul bidang
        $this->createFilledBox($slide, 420, 198, 120, 4, 'FFF59E0B');

        $kicker = $slide->createRichTextShape()->setOffsetX(80)->setOffsetY(210)->setWidth(800)->setHeight(28);
        $kicker->getActiveParagraph()->getAlignment()
            ->setHorizontal(Alignment::HORIZONTAL_CENTER)
            ->setVertical(Alignment::VERTICAL_CENTER);
        $kicker->createTextRun('PEMAPARAN PROGRES MITIGASI RISIKO')
            ->getFont()->setName('Calibri')->setBold(true)->setSize(12)->setColor(new Color('FFB45309'));

        $center = $slide->createRichTextShape()->setOffsetX(80)->setOffsetY(238)->setWidth(800)->setHeight(84);
        $center->getActiveParagraph()->getAlignment()
            ->setHorizontal(Alignment::HORIZONTAL_CENTER)
            ->setVertical(Alignment::VERTICAL_CENTER);
        $center->createTextRun(strtoupper($namaBidang))->getFont()
            ->setName('Calibri')->setBold(true)->setSize(42)->setColor(new Color('FF00427A'));
    }

    private function buildClosingSlide(Slide $slide, int $tahun): void
    {
        $this->applyKemenkeuBackground($slide, $tahun);

        $this->createFilledBox($slide, 420, 186, 120, 4, 'FFF59E0B');

        $title = $slide->createRichTextShape()->setOffsetX(80)->setOffsetY(200)->setWidth(800)->setHeight(82);
        $title->getActiveParagraph()->getAlignment()
            ->setHorizontal(Alignment::HORIZONTAL_CENTER)
            ->setVertical(Alignment::VERTICAL_CENTER);
        $title->createTextRun('TERIMA KASIH')->getFont()
            ->setName('Calibri')->setBold(true)->setSize(46)->setColor(new Color('FF00427A'));

        $sub = $slide->createRichTextShape()->setOffsetX(120)->setOffsetY(284)->setWidth(720)->setHeight(54);
        $p1 = $sub->getActiveParagraph();
        $p1->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $p1->setSpacingAfter(4);
        $p1->createTextRun('Kanwil DJPb Provinsi Sumatera Utara')
            ->getFont()->setName('Calibri')->setBold(true)->setSize(14)->setColor(new Color('FF1E293B'));

        $p2 = $sub->createParagraph();
        $p2->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $p2->createTextRun("PARIBAN — Pemantauan Risiko Berbasis Online · Tahun {$tahun}")
            ->getFont()->setName('Calibri')->setBold(false)->setSize(11)->setColor(new Color('FF475569'));
    }

    /**
     * Menggambar ikon Bintang (Downside Risk) & Oval (Upside Risk) dengan nomor ID risiko di tengahnya
     * langsung pada sel Matriks 5x5 menggunakan PHP GD agar tajam di PowerPoint.
     *
     * @param  Collection<int, Risiko>  $cellRisks
     */
    private function addMatrixRiskIcons(Slide $slide, Collection $cellRisks, int $cellX, int $cellY): void
    {
        $perRow = 3;
        $maxShow = 6;
        $shown = $cellRisks->take($maxShow)->values();

        foreach ($shown as $idx => $r) {
            /** @var Risiko $r */
            $isUpside = $r->jenis_risiko === 'upside';
            $col = $idx % $perRow;
            $rowIdx = intdiv($idx, $perRow);

            $iconW = $isUpside ? 21 : 20;
            $iconH = $isUpside ? 16 : 20;
            $x = $cellX + 2 + ($col * 21);
            $y = $cellY + ($shown->count() > 3 ? 13 : 27) + ($rowIdx * 18);

            $this->placeRiskBadgeGd($slide, $isUpside, (string) $r->id, $x, $y, $iconW, $iconH);
        }
    }

    private function addJenisRisikoLegend(Slide $slide, int $x, int $y, int $w, int $h): void
    {
        $hdr = $this->createFilledBox($slide, $x, $y, $w, 22, 'FF005FAC', 'FF374151');
        $hdr->getActiveParagraph()->getAlignment()
            ->setHorizontal(Alignment::HORIZONTAL_CENTER)
            ->setVertical(Alignment::VERTICAL_CENTER);
        $hdr->createTextRun('Jenis Risiko')->getFont()
            ->setName('Calibri')->setBold(true)->setSize(8.5)->setColor(new Color('FFFFFFFF'));

        $this->createFilledBox($slide, $x, $y + 22, $w, $h - 22, 'FFF8FAFC', 'FF374151');

        if (extension_loaded('gd')) {
            $this->placeRiskBadgeGd($slide, false, '', $x + 8, $y + 34, 18, 18);
            $this->placeRiskBadgeGd($slide, true, '', $x + 7, $y + 78, 20, 15);
        }

        $lblDown = $slide->createRichTextShape()->setOffsetX($x + 28)->setOffsetY($y + 30)->setWidth($w - 32)->setHeight(36);
        $this->writeLines($lblDown, ['Downside Risk', '(Risiko Negatif)'], 7.5, false, 'FF1E293B');

        $lblUp = $slide->createRichTextShape()->setOffsetX($x + 28)->setOffsetY($y + 72)->setWidth($w - 32)->setHeight(36);
        $this->writeLines($lblUp, ['Upside Risk', '(Peluang Positif)'], 7.5, false, 'FF1E293B');
    }

    private function placeRiskBadgeGd(
        Slide $slide,
        bool $isUpside,
        string $label,
        int $x,
        int $y,
        int $displayW,
        int $displayH
    ): void {
        $srcW = $isUpside ? 140 : 128;
        $srcH = $isUpside ? 104 : 128;
        $img = imagecreatetruecolor($srcW, $srcH);
        if ($img === false) {
            return;
        }

        imagealphablending($img, false);
        imagesavealpha($img, true);
        $transparent = imagecolorallocatealpha($img, 0, 0, 0, 127);
        imagefilledrectangle($img, 0, 0, $srcW, $srcH, $transparent);
        imagealphablending($img, true);

        $white = imagecolorallocate($img, 255, 255, 255);
        $stroke = imagecolorallocate($img, 17, 24, 39);
        imagesetthickness($img, 4);

        if ($isUpside) {
            imagefilledellipse($img, (int) ($srcW / 2), (int) ($srcH / 2), $srcW - 10, $srcH - 10, $white);
            imageellipse($img, (int) ($srcW / 2), (int) ($srcH / 2), $srcW - 10, $srcH - 10, $stroke);
        } else {
            $cx = $srcW / 2;
            $cy = $srcH / 2;
            $outerR = ($srcW / 2) - 6;
            $innerR = $outerR * 0.44;
            $points = [];
            for ($i = 0; $i < 10; $i++) {
                $angle = deg2rad(-90 + ($i * 36));
                $radius = ($i % 2 === 0) ? $outerR : $innerR;
                $points[] = (int) round($cx + ($radius * cos($angle)));
                $points[] = (int) round($cy + ($radius * sin($angle)));
            }
            imagefilledpolygon($img, $points, $white);
            imagepolygon($img, $points, $stroke);
        }

        if ($label !== '') {
            $font = 5;
            $tw = imagefontwidth($font) * strlen($label);
            $th = imagefontheight($font);
            $tx = (int) round(($srcW - $tw) / 2);
            $ty = (int) round(($srcH - $th) / 2) + ($isUpside ? 0 : 4);
            imagestring($img, $font, $tx, $ty, $label, $stroke);
        }

        $this->logoCounter++;
        $shape = new DrawingGd();
        $shape->setName('RiskIcon_'.$this->logoCounter)
            ->setDescription($isUpside ? 'Upside Risk' : 'Downside Risk')
            ->setImageResource($img)
            ->setRenderingFunction(DrawingGd::RENDERING_PNG)
            ->setMimeType(DrawingGd::MIMETYPE_DEFAULT)
            ->setWidth($displayW)
            ->setHeight($displayH)
            ->setOffsetX($x)
            ->setOffsetY($y);

        $slide->addShape($shape);
    }

    private function buildRisikoSlides(
        PhpPresentation $presentation,
        Risiko $risiko,
        string $namaBulanAktual,
        int $tahunAktual,
        string $romawiRekomendasi,
        int $tahunRekomendasi
    ): void {
        $rencanaEntries = [];
        $progresEntries = [];
        $nomorRencana = 0;

        foreach ($risiko->rencana as $rencana) {
            /** @var RencanaMitigasi $rencana */
            $nomorRencana++;
            $statusRencana = $this->formatStatusVerifikasi($rencana->status_verifikasi);
            $linesRencana = $this->extractRichTextLines($rencana->deskripsi_rencana);
            if ($linesRencana === []) {
                $linesRencana = ['—'];
            }

            $totalLinesRencana = count($linesRencana);
            foreach ($linesRencana as $lineIdx => $lineText) {
                $isFirst = $lineIdx === 0;
                $isLast = $lineIdx === ($totalLinesRencana - 1);

                $rencanaEntries[] = [
                    'prefix' => $isFirst ? "{$nomorRencana}. " : '• ',
                    'period' => '',
                    'text' => $lineText,
                    'status' => $isLast ? $statusRencana : null,
                    'indent' => ! $isFirst,
                ];
            }

            $progresRencana = $rencana->progres
                ->sortBy([
                    ['tahun', 'asc'],
                    ['bulan', 'asc'],
                    ['id', 'asc'],
                ])
                ->values();

            $nomorProgres = 0;
            foreach ($progresRencana as $progres) {
                /** @var ProgresMitigasi $progres */
                $nomorProgres++;
                $statusProgres = $this->formatStatusVerifikasi($progres->status_verifikasi);
                $linesProgres = $this->extractRichTextLines($progres->deskripsi_progres);
                if ($linesProgres === []) {
                    $linesProgres = ['—'];
                }

                $totalLinesProgres = count($linesProgres);
                foreach ($linesProgres as $lineIdx => $lineText) {
                    $isFirst = $lineIdx === 0;
                    $isLast = $lineIdx === ($totalLinesProgres - 1);

                    $progresEntries[] = [
                        'prefix' => $isFirst ? "{$nomorRencana}.{$nomorProgres}. " : '',
                        'period' => $isFirst ? "{$progres->bulan}/{$progres->tahun} — " : '',
                        'text' => $lineText,
                        'status' => $isLast ? $statusProgres : null,
                        'indent' => ! $isFirst,
                    ];
                }
            }
        }

        // Dimensi kanvas 16:9 simetris (x=36, w=888; area konten y=188..506 di Slide 1, y=96..506 di slide lanjutan)
        $cardX = 36;
        $cardW = 888;
        $headerBarH = 26;
        $bottomLimitY = 506;
        $charsPerLine = 96;   // Konservatif untuk lebar 888px (inset 12px kiri-kanan) pada Calibri 10pt regular
        $lineHeightPx = 16;
        $paraGapPx = 4;
        $boxPadPx = 18;
        $maxCombinedBodyH = 256; // 318px total - (2 * 26px header) - 10px gap antar kartu

        $rencanaBodyEst = $this->estimateBoxHeight($rencanaEntries, $charsPerLine, $lineHeightPx, $paraGapPx, $boxPadPx);
        $progresBodyEst = $this->estimateBoxHeight($progresEntries, $charsPerLine, $lineHeightPx, $paraGapPx, $boxPadPx);
        $muatSatuSlide = ($rencanaBodyEst + $progresBodyEst) <= $maxCombinedBodyH;

        $slide1 = $presentation->createSlide();
        $this->addRisikoHeader($slide1, $risiko);
        $this->addRisikoSummaryCards($slide1, $risiko, $namaBulanAktual, $tahunAktual, $romawiRekomendasi, $tahunRekomendasi);
        $this->addRisikoFooter($slide1, $tahunAktual);

        if ($muatSatuSlide) {
            $sisaRuang = $maxCombinedBodyH - ($rencanaBodyEst + $progresBodyEst);
            $extraRencana = (int) floor($sisaRuang * ($rencanaBodyEst / max(1, $rencanaBodyEst + $progresBodyEst)));
            $extraProgres = $sisaRuang - $extraRencana;

            $rencanaH = $rencanaBodyEst + $extraRencana;
            $progresH = $progresBodyEst + $extraProgres;

            $this->addSectionCard($slide1, $cardX, 188, $cardW, $headerBarH, $rencanaH, 'FF005FAC', 'Rencana Mitigasi', $rencanaEntries, 'Belum ada rencana mitigasi.', 10);

            $progresY = 188 + $headerBarH + $rencanaH + 10;
            $this->addSectionCard($slide1, $cardX, $progresY, $cardW, $headerBarH, $progresH, 'FF0F766E', 'Progress Mitigasi Risiko', $progresEntries, 'Belum ada progres mitigasi sampai periode ini.', 10);

            return;
        }

        // Mode hybrid: jika Rencana Mitigasi ringkas (<= 132px), tempatkan di bagian atas Slide 1
        // dan langsung mulai Progress Mitigasi di bawahnya agar Slide 1 tetap padat, informatif, dan seimbang.
        if ($rencanaBodyEst <= 132) {
            $rencanaH = max(56, min(136, $rencanaBodyEst + 6));
            $this->addSectionCard($slide1, $cardX, 188, $cardW, $headerBarH, $rencanaH, 'FF005FAC', 'Rencana Mitigasi', $rencanaEntries, 'Belum ada rencana mitigasi.', 10);

            $progresY = 188 + $headerBarH + $rencanaH + 10;
            $progresBody1H = max(70, $bottomLimitY - ($progresY + $headerBarH));
            $contBodyH = $bottomLimitY - (96 + $headerBarH); // 384px

            $progresChunks = $this->paginateEntriesByHeight(
                $progresEntries,
                $progresBody1H,
                $contBodyH,
                $charsPerLine,
                $lineHeightPx,
                $paraGapPx,
                $boxPadPx
            );
            if ($progresChunks === []) {
                $progresChunks = [[]];
            }

            $totalProgresPages = count($progresChunks);
            $titleFirst = $totalProgresPages > 1 ? "Progress Mitigasi Risiko (Bagian 1/{$totalProgresPages})" : 'Progress Mitigasi Risiko';
            $this->addSectionCard($slide1, $cardX, $progresY, $cardW, $headerBarH, $progresBody1H, 'FF0F766E', $titleFirst, $progresChunks[0], 'Belum ada progres mitigasi sampai periode ini.', 10);

            for ($idx = 1; $idx < $totalProgresPages; $idx++) {
                $contSlide = $presentation->createSlide();
                $this->addRisikoHeader($contSlide, $risiko);
                $this->addRisikoFooter($contSlide, $tahunAktual);
                $pageNum = $idx + 1;
                $this->addSectionCard(
                    $contSlide,
                    $cardX,
                    96,
                    $cardW,
                    $headerBarH,
                    $contBodyH,
                    'FF0F766E',
                    "Progress Mitigasi Risiko (Lanjutan — Bagian {$pageNum}/{$totalProgresPages})",
                    $progresChunks[$idx],
                    'Belum ada progres mitigasi sampai periode ini.',
                    10
                );
            }

            return;
        }

        // Mode multi-slide penuh: Rencana Mitigasi panjang menempati Slide 1 bawah + slide lanjutan jika perlu
        $rencanaBody1H = $bottomLimitY - (188 + $headerBarH); // 292px
        $contBodyH = $bottomLimitY - (96 + $headerBarH);      // 384px

        $rencanaChunks = $this->paginateEntriesByHeight(
            $rencanaEntries,
            $rencanaBody1H,
            $contBodyH,
            $charsPerLine,
            $lineHeightPx,
            $paraGapPx,
            $boxPadPx
        );
        $totalRencanaPages = max(1, count($rencanaChunks));
        $rencanaTitle1 = $totalRencanaPages > 1 ? "Rencana Mitigasi (Bagian 1/{$totalRencanaPages})" : 'Rencana Mitigasi';
        $this->addSectionCard($slide1, $cardX, 188, $cardW, $headerBarH, $rencanaBody1H, 'FF005FAC', $rencanaTitle1, $rencanaChunks[0] ?? [], 'Belum ada rencana mitigasi.', 10);

        for ($i = 1; $i < count($rencanaChunks); $i++) {
            $contSlide = $presentation->createSlide();
            $this->addRisikoHeader($contSlide, $risiko);
            $this->addRisikoFooter($contSlide, $tahunAktual);
            $pageNum = $i + 1;
            $this->addSectionCard(
                $contSlide,
                $cardX,
                96,
                $cardW,
                $headerBarH,
                $contBodyH,
                'FF005FAC',
                "Rencana Mitigasi (Lanjutan — Bagian {$pageNum}/{$totalRencanaPages})",
                $rencanaChunks[$i],
                'Belum ada rencana mitigasi.',
                10
            );
        }

        // Progress Mitigasi Risiko mendapat slide tersendiri
        $progresChunks = $this->paginateEntriesByHeight(
            $progresEntries,
            $contBodyH,
            $contBodyH,
            $charsPerLine,
            $lineHeightPx,
            $paraGapPx,
            $boxPadPx
        );
        if ($progresChunks === []) {
            $progresChunks = [[]];
        }
        $totalProgresPages = count($progresChunks);
        foreach ($progresChunks as $idx => $chunk) {
            $contSlide = $presentation->createSlide();
            $this->addRisikoHeader($contSlide, $risiko);
            $this->addRisikoFooter($contSlide, $tahunAktual);
            $pageNum = $idx + 1;
            $tabTitle = $totalProgresPages > 1
                ? ($idx === 0 ? "Progress Mitigasi Risiko (Bagian 1/{$totalProgresPages})" : "Progress Mitigasi Risiko (Lanjutan — Bagian {$pageNum}/{$totalProgresPages})")
                : 'Progress Mitigasi Risiko';
            $this->addSectionCard($contSlide, $cardX, 96, $cardW, $headerBarH, $contBodyH, 'FF0F766E', $tabTitle, $chunk, 'Belum ada progres mitigasi sampai periode ini.', 10);
        }
    }

    private function formatStatusVerifikasi(?string $status): string
    {
        return self::STATUS_VERIFIKASI[$status ?? ''] ?? 'Belum divalidasi';
    }

    private function addRisikoHeader(Slide $slide, Risiko $risiko): void
    {
        // Header eksekutif Navy Kemenkeu dengan aksen emas tipis di atas
        $this->createFilledBox($slide, 36, 14, 888, 4, 'FFF59E0B');

        $header = $this->createFilledBox($slide, 36, 18, 888, 64, 'FF00427A', null, true);
        $header->setInsetLeft(14)->setInsetRight(140)->setInsetTop(6)->setInsetBottom(6);

        $p1 = $header->getActiveParagraph();
        $p1->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);
        $p1->setSpacingAfter(2);
        $p1->createTextRun('Sasaran  : ')->getFont()->setName('Calibri')->setBold(true)->setSize(10)->setColor(new Color('FFBAE6FD'));
        $p1->createTextRun(trim((string) $risiko->sasaran))->getFont()->setName('Calibri')->setBold(false)->setSize(10)->setColor(new Color('FFFFFFFF'));

        $p2 = $header->createParagraph();
        $p2->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);
        $p2->createTextRun('Risiko     : ')->getFont()->setName('Calibri')->setBold(true)->setSize(11)->setColor(new Color('FFBAE6FD'));
        $p2->createTextRun(trim((string) $risiko->kejadian_risiko))->getFont()->setName('Calibri')->setBold(true)->setSize(11)->setColor(new Color('FFFFFFFF'));

        // Pill Bidang di sisi kanan header (tidak bertabrakan dengan teks)
        $badge = $this->createFilledBox($slide, 796, 33, 114, 34, 'FF005FAC', 'FF93C5FD');
        $badge->getActiveParagraph()->getAlignment()
            ->setHorizontal(Alignment::HORIZONTAL_CENTER)
            ->setVertical(Alignment::VERTICAL_CENTER);
        $badge->createTextRun($risiko->bidang->nama ?? $risiko->bidang->kode ?? 'UPR')
            ->getFont()->setName('Calibri')->setBold(true)->setSize(10)->setColor(new Color('FFFFFFFF'));
    }

    private function addRisikoSummaryCards(
        Slide $slide,
        Risiko $risiko,
        string $namaBulanAktual,
        int $tahunAktual,
        string $romawiRekomendasi,
        int $tahunRekomendasi
    ): void {
        // Kartu kiri: Besaran/Level Risiko Aktual
        $this->createFilledBox($slide, 36, 92, 5, 84, 'FF005FAC');
        $cardLeft = $this->createFilledBox($slide, 41, 92, 431, 84, 'FFF8FAFC', 'FFCBD5E1', true);
        $cardLeft->setInsetLeft(12)->setInsetRight(12)->setInsetTop(7)->setInsetBottom(7);

        $pL1 = $cardLeft->getActiveParagraph();
        $pL1->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);
        $pL1->setSpacingAfter(4);
        $pL1->createTextRun("BESARAN / LEVEL RISIKO AKTUAL S.D. ".strtoupper($namaBulanAktual)." {$tahunAktual}")
            ->getFont()->setName('Calibri')->setBold(true)->setSize(9)->setColor(new Color('FF005FAC'));

        $pL2 = $cardLeft->createParagraph();
        $pL2->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);
        $pL2->setSpacingAfter(3);
        $pL2->createTextRun("Level {$risiko->besaran_risiko} ({$risiko->klasifikasi['label']})")
            ->getFont()->setName('Calibri')->setBold(true)->setSize(13)->setColor(new Color('FF0F172A'));

        $pL3 = $cardLeft->createParagraph();
        $pL3->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);
        $pL3->createTextRun("Level Kemungkinan {$risiko->level_kemungkinan} · Level Dampak {$risiko->level_dampak} · Periode TW {$risiko->triwulan}/{$risiko->tahun}")
            ->getFont()->setName('Calibri')->setBold(false)->setSize(9.5)->setColor(new Color('FF475569'));

        // Kartu kanan: Rekomendasi Besaran Risiko
        $this->createFilledBox($slide, 488, 92, 5, 84, 'FFD97706');
        $cardRight = $this->createFilledBox($slide, 493, 92, 431, 84, 'FFF8FAFC', 'FFCBD5E1', true);
        $cardRight->setInsetLeft(12)->setInsetRight(12)->setInsetTop(7)->setInsetBottom(7);

        $pR1 = $cardRight->getActiveParagraph();
        $pR1->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);
        $pR1->setSpacingAfter(4);
        $pR1->createTextRun("REKOMENDASI BESARAN RISIKO TRIWULAN {$romawiRekomendasi} {$tahunRekomendasi}")
            ->getFont()->setName('Calibri')->setBold(true)->setSize(9)->setColor(new Color('FFB45309'));

        $rek = $risiko->rekomendasiRisiko->first();
        if ($rek) {
            $pR2 = $cardRight->createParagraph();
            $pR2->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);
            $pR2->setSpacingAfter(3);
            $pR2->createTextRun(trim((string) $rek->deskripsi_rekomendasi))
                ->getFont()->setName('Calibri')->setBold(false)->setSize(9.5)->setColor(new Color('FF1E293B'));

            if ($rek->rekomendasi_besaran) {
                $pR3 = $cardRight->createParagraph();
                $pR3->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);
                $pR3->createTextRun("Proyeksi: LK {$rek->rekomendasi_level_kemungkinan} × LD {$rek->rekomendasi_level_dampak} = {$rek->rekomendasi_besaran} ({$rek->klasifikasiRekomendasi['label']})")
                    ->getFont()->setName('Calibri')->setBold(true)->setSize(9.5)->setColor(new Color('FF0F172A'));
            }
        } else {
            $pR2 = $cardRight->createParagraph();
            $pR2->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);
            $pR2->createTextRun('Belum ada rekomendasi manual untuk periode yang dipilih.')
                ->getFont()->setName('Calibri')->setItalic(true)->setSize(9.5)->setColor(new Color('FF64748B'));
        }
    }

    /**
     * @param  array<int, array{prefix: string, period: string, text: string, status: ?string, indent: bool}>  $entries
     */
    private function addSectionCard(
        Slide $slide,
        int $x,
        int $y,
        int $w,
        int $headerH,
        int $bodyH,
        string $headerBgHex,
        string $title,
        array $entries,
        string $emptyText,
        int $fontSize
    ): void {
        $bar = $this->createFilledBox($slide, $x, $y, $w, $headerH, $headerBgHex);
        $bar->setInsetLeft(12)->setInsetRight(12)->setInsetTop(3)->setInsetBottom(3);
        $bar->getActiveParagraph()->getAlignment()
            ->setHorizontal(Alignment::HORIZONTAL_LEFT)
            ->setVertical(Alignment::VERTICAL_CENTER);
        $bar->createTextRun($title)->getFont()
            ->setName('Calibri')->setBold(true)->setSize(10.5)->setColor(new Color('FFFFFFFF'));

        $body = $this->createFilledBox($slide, $x, $y + $headerH, $w, $bodyH, 'FFFFFFFF', 'FFCBD5E1', true);
        $body->setInsetLeft(12)->setInsetRight(12)->setInsetTop(7)->setInsetBottom(7);
        $this->writeEntries($body, $entries, $emptyText, $fontSize);
    }

    private function addRisikoFooter(Slide $slide, int $tahun): void
    {
        $footer = $slide->createRichTextShape()->setOffsetX(36)->setOffsetY(514)->setWidth(888)->setHeight(18);
        $footer->getActiveParagraph()->getAlignment()
            ->setHorizontal(Alignment::HORIZONTAL_LEFT)
            ->setVertical(Alignment::VERTICAL_CENTER);
        $footer->createTextRun("PARIBAN · Pemantauan Risiko Berbasis Online — Kanwil DJPb Provinsi Sumatera Utara ({$tahun})")
            ->getFont()->setName('Calibri')->setSize(8.5)->setColor(new Color('FF64748B'));
    }

    private function addLogo(Slide $slide, int $x, int $y, int $height): void
    {
        $logoPath = public_path('image/Logo.png');
        if (! is_file($logoPath) || ! is_readable($logoPath)) {
            return;
        }

        $this->logoCounter++;
        $logo = $slide->createDrawingShape();
        $logo->setName('Logo_'.$this->logoCounter)
            ->setDescription('Logo DJPb')
            ->setPath($logoPath)
            ->setHeight($height)
            ->setOffsetX($x)
            ->setOffsetY($y);
    }

    /**
     * @param  array<int, string>  $lines
     */
    private function writeLines(
        RichText $box,
        array $lines,
        int|float $fontSize,
        bool $bold,
        string $colorHex
    ): void {
        foreach ($lines as $idx => $line) {
            $p = $idx === 0 ? $box->getActiveParagraph() : $box->createParagraph();
            $p->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);
            $p->setSpacingAfter(3);
            $p->createTextRun($line)->getFont()
                ->setName('Calibri')->setBold($bold)->setSize($fontSize)->setColor(new Color($colorHex));
        }
    }

    /**
     * Memperkirakan tinggi piksel total yang dibutuhkan daftar entri termasuk spasi antar-paragraf.
     *
     * @param  array<int, array{prefix: string, period: string, text: string, status: ?string, indent: bool}>  $entries
     */
    private function estimateBoxHeight(
        array $entries,
        int $charsPerLine,
        int $lineHeightPx,
        int $paraGapPx,
        int $boxPadPx
    ): int {
        if ($entries === []) {
            return 56;
        }

        $totalPx = $boxPadPx;
        foreach ($entries as $entry) {
            $effChars = $entry['indent'] ? max(65, $charsPerLine - 6) : $charsPerLine;
            $full = $entry['prefix'].$entry['period'].$entry['text'].(! empty($entry['status']) ? " ({$entry['status']})" : '');
            $lines = max(1, (int) ceil(mb_strlen($full) / $effChars));
            $totalPx += ($lines * $lineHeightPx) + $paraGapPx;
        }

        return max(56, $totalPx);
    }

    /**
     * Membagi daftar entri ke beberapa slide berdasarkan tinggi piksel kartu yang tersedia.
     * Paragraf tunggal yang sangat panjang dipecah rapi pada batas kata tanpa terpotong di bawah kartu.
     *
     * @param  array<int, array{prefix: string, period: string, text: string, status: ?string, indent: bool}>  $entries
     * @return array<int, array<int, array{prefix: string, period: string, text: string, status: ?string, indent: bool}>>
     */
    private function paginateEntriesByHeight(
        array $entries,
        int $firstBoxHeightPx,
        int $nextBoxHeightPx,
        int $charsPerLine,
        int $lineHeightPx,
        int $paraGapPx,
        int $boxPadPx
    ): array {
        if ($entries === []) {
            return [];
        }

        $pages = [];
        $currentPage = [];
        $usedPx = $boxPadPx;
        $maxPx = $firstBoxHeightPx;

        foreach ($entries as $entry) {
            $prefix = $entry['prefix'];
            $period = $entry['period'];
            $text = $entry['text'];
            $status = $entry['status'];
            $indent = $entry['indent'];
            $effChars = $indent ? max(65, $charsPerLine - 6) : $charsPerLine;
            $statusLen = $status ? mb_strlen(" ({$status})") : 0;

            while ($text !== '') {
                $availPx = $maxPx - $usedPx;
                $leadLen = mb_strlen($prefix) + mb_strlen($period);
                $neededLines = max(1, (int) ceil(($leadLen + mb_strlen($text) + $statusLen) / $effChars));
                $neededPx = ($neededLines * $lineHeightPx) + $paraGapPx;

                if ($neededPx <= $availPx) {
                    $currentPage[] = [
                        'prefix' => $prefix,
                        'period' => $period,
                        'text' => $text,
                        'status' => $status,
                        'indent' => $indent,
                    ];
                    $usedPx += $neededPx;
                    break;
                }

                // Pindahkan ke slide baru jika kartu saat ini sudah terisi dan entri muat utuh di slide penuh
                $nextAvailPx = $nextBoxHeightPx - $boxPadPx;
                if ($currentPage !== [] && $neededPx <= $nextAvailPx) {
                    $pages[] = $currentPage;
                    $currentPage = [];
                    $usedPx = $boxPadPx;
                    $maxPx = $nextBoxHeightPx;

                    continue;
                }

                // Jika sisa ruang di kartu saat ini kurang dari 2 baris, buka slide baru sebelum memecah teks
                $availLines = (int) floor(($availPx - $paraGapPx) / $lineHeightPx);
                if ($availLines < 2 && $currentPage !== []) {
                    $pages[] = $currentPage;
                    $currentPage = [];
                    $usedPx = $boxPadPx;
                    $maxPx = $nextBoxHeightPx;

                    continue;
                }

                $usableLines = max(1, $availLines);
                $maxChars = max(55, ($usableLines * $effChars) - $leadLen - 6);
                $wrapped = wordwrap($text, $maxChars, "\n", true);
                $parts = explode("\n", $wrapped, 2);

                $currentPage[] = [
                    'prefix' => $prefix,
                    'period' => $period,
                    'text' => trim($parts[0]),
                    'status' => null,
                    'indent' => $indent,
                ];
                $pages[] = $currentPage;
                $currentPage = [];
                $usedPx = $boxPadPx;
                $maxPx = $nextBoxHeightPx;

                $prefix = '';
                $period = '';
                $indent = true;
                $effChars = max(65, $charsPerLine - 6);
                $text = isset($parts[1]) ? trim($parts[1]) : '';
            }
        }

        if ($currentPage !== []) {
            $pages[] = $currentPage;
        }

        return $pages;
    }

    /**
     * Menulis daftar berhierarki (1., 2. untuk Rencana; 1.1., 1.2. untuk Progres)
     * dengan tipografi regular bersih, indentasi sub-poin, dan jarak antar-paragraf.
     *
     * @param  array<int, array{prefix: string, period: string, text: string, status: ?string, indent: bool}>  $entries
     */
    private function writeEntries(
        RichText $box,
        array $entries,
        string $emptyText,
        int $fontSize
    ): void {
        if ($entries === []) {
            $box->createTextRun($emptyText)->getFont()
                ->setName('Calibri')->setItalic(true)->setSize($fontSize)->setColor(new Color('FF64748B'));

            return;
        }

        foreach ($entries as $idx => $entry) {
            $p = $idx === 0 ? $box->getActiveParagraph() : $box->createParagraph();
            $p->getAlignment()
                ->setHorizontal(Alignment::HORIZONTAL_LEFT)
                ->setMarginLeft($entry['indent'] ? 18 : 0);
            $p->setSpacingAfter(4);

            if ($entry['prefix'] !== '') {
                $p->createTextRun($entry['prefix'])->getFont()
                    ->setName('Calibri')->setBold(true)->setSize($fontSize)->setColor(new Color('FF005FAC'));
            }

            if ($entry['period'] !== '') {
                $p->createTextRun($entry['period'])->getFont()
                    ->setName('Calibri')->setBold(true)->setSize($fontSize)->setColor(new Color('FF0F172A'));
            }

            $p->createTextRun($entry['text'])->getFont()
                ->setName('Calibri')->setBold(false)->setSize($fontSize)->setColor(new Color('FF1E293B'));

            if (! empty($entry['status'])) {
                $p->createTextRun(" ({$entry['status']})")->getFont()
                    ->setName('Calibri')->setBold(false)->setItalic(true)->setSize(max(9, $fontSize - 1))->setColor(new Color('FF64748B'));
            }
        }
    }

    /**
     * Mengonversi HTML hasil Quill (ol/ul/li/p/br) menjadi baris poin bersih tanpa menggabungkan kata antar-tag,
     * serta memecah daftar bernomor sebaris berpemisah titik koma/titik dua (;2., :13., dst.) menjadi sub-poin terpisah.
     *
     * @return array<int, string>
     */
    private function extractRichTextLines(string $html): array
    {
        $normalized = str_replace("\u{00A0}", ' ', $html);

        $dom = new DOMDocument('1.0', 'UTF-8');
        $prev = libxml_use_internal_errors(true);
        $dom->loadHTML(
            '<!DOCTYPE html><html><head><meta charset="utf-8"></head><body>'.$normalized.'</body></html>',
            LIBXML_NONET | LIBXML_HTML_NODEFDTD
        );
        libxml_clear_errors();
        libxml_use_internal_errors($prev);

        $rawLines = [];
        $listItems = $dom->getElementsByTagName('li');
        if ($listItems->length > 0) {
            foreach ($listItems as $li) {
                $text = $this->cleanTextSegment($li->textContent);
                if ($text !== '') {
                    $rawLines[] = $text;
                }
            }
        } else {
            $withBreaks = preg_replace('/<\s*br\s*\/?>/i', "\n", $normalized) ?? $normalized;
            $withBreaks = preg_replace('/<\/\s*(p|div|li|h[1-6]|tr)\s*>/i', "\n", $withBreaks) ?? $withBreaks;
            $plain = html_entity_decode(strip_tags($withBreaks), ENT_QUOTES | ENT_HTML5, 'UTF-8');
            foreach (preg_split('/\R+/', $plain) ?: [] as $segment) {
                $text = $this->cleanTextSegment($segment);
                if ($text !== '') {
                    $rawLines[] = $text;
                }
            }
        }

        // Pecah poin bernomor sebaris (mis. ";2.Telah...", ":13.Telah...") maupun pemisah ";" antar kalimat panjang
        $lines = [];
        foreach ($rawLines as $line) {
            $subParts = preg_split('/\s*[;:]\s*(?=\d+\.\s*\S)|\s*;\s*(?=Telah\b|Melaksanakan\b|Melakukan\b)/i', $line) ?: [$line];
            foreach ($subParts as $part) {
                $cleaned = $this->cleanTextSegment($part);
                if ($cleaned === '') {
                    continue;
                }
                // Tambahkan spasi setelah nomor jika menempel (mis. "1.Telah" -> "1. Telah")
                $cleaned = preg_replace('/^(\d+\.)(?=\S)/', '$1 ', $cleaned) ?? $cleaned;
                $lines[] = $cleaned;
            }
        }

        return $lines;
    }

    private function cleanTextSegment(string $text): string
    {
        $text = str_replace("\u{00A0}", ' ', $text);

        return trim(preg_replace('/\s+/u', ' ', $text) ?? '');
    }

    private function createFilledBox(
        Slide $slide,
        int $x,
        int $y,
        int $w,
        int $h,
        string $fillHex,
        ?string $borderHex = null,
        bool $autoFit = false
    ): RichText {
        $shape = $slide->createRichTextShape()
            ->setOffsetX($x)->setOffsetY($y)
            ->setWidth($w)->setHeight($h)
            ->setInsetLeft(8)->setInsetRight(8)->setInsetTop(5)->setInsetBottom(5);

        if ($autoFit) {
            $shape->setAutoFit(RichText::AUTOFIT_NORMAL);
        }

        $shape->getFill()->setFillType(Fill::FILL_SOLID)->setStartColor(new Color($fillHex));

        if ($borderHex !== null) {
            $shape->getBorder()
                ->setLineStyle(Border::LINE_SINGLE)
                ->setLineWidth(1)
                ->setColor(new Color($borderHex));
        }

        return $shape;
    }

    private function styleCell(
        Cell $cell,
        string $text,
        string $bgHex,
        string $textHex,
        int $fontSize,
        bool $bold,
        string $hAlign,
        string $borderHex,
        string $vAlign = Alignment::VERTICAL_CENTER
    ): void {
        $cell->getFill()->setFillType(Fill::FILL_SOLID)->setStartColor(new Color($bgHex));
        $cell->getActiveParagraph()->getAlignment()
            ->setHorizontal($hAlign)
            ->setVertical($vAlign);
        $cell->createTextRun($text)->getFont()
            ->setName('Calibri')
            ->setBold($bold)
            ->setSize($fontSize)
            ->setColor(new Color($textHex));

        $borders = $cell->getBorders();
        foreach ([$borders->getTop(), $borders->getBottom(), $borders->getLeft(), $borders->getRight()] as $side) {
            $side->setLineStyle(Border::LINE_SINGLE)->setLineWidth(1)->setColor(new Color($borderHex));
        }
    }
}
