<?php

namespace App\Services;

use App\Models\AdendumPiagam;
use App\Models\EvaluasiRisikoBulanan;
use App\Models\FormulirMitigasi;
use App\Models\KejadianLed;
use App\Models\PemantauanIru;
use App\Models\PenilaianTkpmr;
use App\Models\PeriodeTerkunci;
use App\Models\ProgresMitigasi;
use App\Models\Risiko;

class TkpmrService
{
    /**
     * Bangun daftar indikator penilaian mandiri TKPMR tahunan beserta bukti dukung aktual dari PARIBAN.
     *
     * @return array<int, array<string, mixed>>
     */
    public function bangunChecklist(int $tahun): array
    {
        $risikoTahun = Risiko::with(['indikatorIru', 'formulirMitigasi', 'evaluasiBulanan' => fn ($q) => $q->where('tahun', $tahun)])
            ->where('tahun', $tahun)
            ->get();

        $risikoAktif = $risikoTahun->where('is_aktif', true)->values();
        $jumlahAktif = $risikoAktif->count();
        $jumlahAssigned = $risikoAktif->whereNotNull('bidang_id')->count();
        $komposisi = Risiko::evaluasiKomposisiKategori($risikoAktif);
        $jumlahPunyaIru = $risikoAktif->filter(fn (Risiko $r): bool => $r->indikatorIru->isNotEmpty())->count();

        $risikoIdsAktif = $risikoAktif->pluck('id')->all();
        $jumlahFormulirApproved = empty($risikoIdsAktif)
            ? 0
            : FormulirMitigasi::whereIn('risiko_id', $risikoIdsAktif)
                ->where('status_verifikasi', 'approved')
                ->count();

        $bulanEvaluasi = empty($risikoIdsAktif)
            ? 0
            : EvaluasiRisikoBulanan::whereIn('risiko_id', $risikoIdsAktif)
                ->where('tahun', $tahun)
                ->distinct('bulan')
                ->count('bulan');

        $progresApproved = ProgresMitigasi::where('tahun', $tahun)
            ->where('status_verifikasi', 'approved')
            ->whereHas('rencana.risiko', fn ($q) => $q->where('tahun', $tahun)->where('is_aktif', true))
            ->count();

        $pemantauanIruApproved = PemantauanIru::with('indikatorRisiko')
            ->whereYear('tanggal_pengukuran', $tahun)
            ->where('status_verifikasi', 'approved')
            ->whereHas('indikatorRisiko.risiko', fn ($q) => $q->where('tahun', $tahun)->where('is_aktif', true))
            ->get();

        $jumlahIruApproved = $pemantauanIruApproved->count();
        $jumlahIruAman = $pemantauanIruApproved->filter(fn (PemantauanIru $p): bool => strtolower($p->status) === 'aman')->count();

        $jumlahLed = empty($risikoIdsAktif)
            ? 0
            : KejadianLed::whereIn('risiko_id', $risikoIdsAktif)
                ->whereYear('tanggal_kejadian', $tahun)
                ->count();

        $jumlahPeriodeTerkunci = PeriodeTerkunci::where('tahun', $tahun)->where('is_locked', true)->count();
        $jumlahAdendum = AdendumPiagam::where('tahun', $tahun)->count();

        $risikoTerkendali = $risikoAktif->filter(function (Risiko $r) use ($tahun): bool {
            $eval = $r->evaluasiUntukPeriode(null, null, $tahun);
            $besaranAktual = $eval ? (int) $eval->besaran_risiko : (int) $r->besaran_risiko;
            $pembanding = (int) ($r->nilai_tahun_sebelumnya ?? $r->besaran_risiko);

            return $besaranAktual <= $pembanding;
        })->count();

        return [
            // DIMENSI 1: PERENCANAAN (30%)
            [
                'kode' => 'P1',
                'dimensi' => 'perencanaan',
                'judul' => 'Penetapan Konteks, Risiko Tahunan, & Penugasan Pemilik Risiko (Bidang)',
                'kriteria_kmk105' => 'Seluruh kejadian risiko tahun berjalan telah ditetapkan (Berlaku) dan ditugaskan ke Bidang penanggung jawab.',
                'metrik_aktual' => "{$jumlahAssigned} dari {$jumlahAktif} risiko aktif telah di-assign ke Bidang penanggung jawab.",
                'saran_skor' => $this->skorRasio($jumlahAssigned, max(1, $jumlahAktif), $jumlahAktif > 0),
                'tautan_label' => 'Buka Halaman Penetapan',
                'tautan_url' => route('risiko.penetapan', ['tahun' => $tahun]),
            ],
            [
                'kode' => 'P2',
                'dimensi' => 'perencanaan',
                'judul' => 'Kepatuhan Komposisi Kategori Risiko UPR-Two',
                'kriteria_kmk105' => 'Risiko berlaku minimal mencakup 3 kategori berbeda, wajib termasuk Risiko Fraud dan Risiko Operasional.',
                'metrik_aktual' => $komposisi['memenuhi']
                    ? "Terpenuhi ({$komposisi['jumlah_kategori']} kategori aktif, mencakup Fraud & Operasional)."
                    : "Belum terpenuhi ({$komposisi['jumlah_kategori']} kategori; Fraud: ".($komposisi['punya_fraud'] ? 'Ada' : 'Belum').', Operasional: '.($komposisi['punya_operasional'] ? 'Ada' : 'Belum').').',
                'saran_skor' => $komposisi['memenuhi'] ? 5 : ($komposisi['jumlah_kategori'] >= 2 ? 3 : 1),
                'tautan_label' => 'Cek Komposisi di Penetapan',
                'tautan_url' => route('risiko.penetapan', ['tahun' => $tahun]),
            ],
            [
                'kode' => 'P3',
                'dimensi' => 'perencanaan',
                'judul' => 'Penetapan Indikator Risiko Utama (IRU) & Batasan Nilai',
                'kriteria_kmk105' => 'Setiap kejadian risiko aktif memiliki minimal 1 IRU lengkap dengan batas aman/atas/bawah dan Manual IRU.',
                'metrik_aktual' => "{$jumlahPunyaIru} dari {$jumlahAktif} risiko aktif telah memiliki Ketetapan IRU.",
                'saran_skor' => $this->skorRasio($jumlahPunyaIru, max(1, $jumlahAktif), $jumlahAktif > 0),
                'tautan_label' => 'Lihat Profil & IRU Risiko',
                'tautan_url' => route('risiko.index', ['tahun' => $tahun]),
            ],
            [
                'kode' => 'P4',
                'dimensi' => 'perencanaan',
                'judul' => 'Penyusunan & Persetujuan Formulir Mitigasi Risiko',
                'kriteria_kmk105' => 'Rencana mitigasi (opsi, rencana aksi, output, target, jadwal) terisi dan disetujui Admin/UKMR sebelum eksekusi.',
                'metrik_aktual' => "{$jumlahFormulirApproved} dari {$jumlahAktif} risiko aktif memiliki Formulir Mitigasi berstatus Disetujui.",
                'saran_skor' => $this->skorRasio($jumlahFormulirApproved, max(1, $jumlahAktif), $jumlahAktif > 0),
                'tautan_label' => 'Buka Formulir Mitigasi',
                'tautan_url' => route('formulir-mitigasi.index', ['tahun' => $tahun]),
            ],

            // DIMENSI 2: KAPABILITAS (50%)
            [
                'kode' => 'K1',
                'dimensi' => 'kapabilitas',
                'judul' => 'Pelaksanaan Rapat UPR & Evaluasi Besaran Risiko Bulanan',
                'kriteria_kmk105' => 'Pimpinan UPR dan UKMR melaksanakan pemantauan/evaluasi besaran risiko bulanan secara konsisten.',
                'metrik_aktual' => "{$bulanEvaluasi} bulan evaluasi besaran risiko tercatat pada tahun {$tahun}.",
                'saran_skor' => $bulanEvaluasi >= 10 ? 5 : ($bulanEvaluasi >= 6 ? 4 : ($bulanEvaluasi >= 3 ? 3 : ($bulanEvaluasi >= 1 ? 2 : 1))),
                'tautan_label' => 'Buka Evaluasi Bulanan',
                'tautan_url' => route('risiko.evaluasi-bulanan', ['tahun' => $tahun]),
            ],
            [
                'kode' => 'K2',
                'dimensi' => 'kapabilitas',
                'judul' => 'Pemantauan & Verifikasi Progres Mitigasi oleh Bidang',
                'kriteria_kmk105' => 'Bidang secara aktif melaporkan progres mitigasi beserta bukti dukung dan diverifikasi oleh UKMR/Admin.',
                'metrik_aktual' => "{$progresApproved} entri progres mitigasi telah terverifikasi pada tahun {$tahun}.",
                'saran_skor' => $progresApproved >= 12 ? 5 : ($progresApproved >= 6 ? 4 : ($progresApproved >= 3 ? 3 : ($progresApproved >= 1 ? 2 : 1))),
                'tautan_label' => 'Buka Laporan Mitigasi',
                'tautan_url' => route('risiko.laporan', ['tahun' => $tahun]),
            ],
            [
                'kode' => 'K3',
                'dimensi' => 'kapabilitas',
                'judul' => 'Pemantauan Indikator Risiko Utama (IRU) Berkala',
                'kriteria_kmk105' => 'Nilai aktual IRU dipantau secara berkala untuk mendeteksi dini potensi pelampauan batas aman.',
                'metrik_aktual' => "{$jumlahIruApproved} pemantauan IRU terverifikasi tercatat pada tahun {$tahun}.",
                'saran_skor' => $jumlahIruApproved >= 12 ? 5 : ($jumlahIruApproved >= 6 ? 4 : ($jumlahIruApproved >= 3 ? 3 : ($jumlahIruApproved >= 1 ? 2 : 1))),
                'tautan_label' => 'Buka Dashboard Master',
                'tautan_url' => route('dashboard.index', ['tahun' => $tahun]),
            ],
            [
                'kode' => 'K4',
                'dimensi' => 'kapabilitas',
                'judul' => 'Pencatatan Loss Event Database (LED) & Pelaporan Insiden',
                'kriteria_kmk105' => 'Kejadian kerugian/insiden terdokumentasi di LED beserta langkah perbaikan dan eskalasi sesuai ketentuan 1x24 jam.',
                'metrik_aktual' => "{$jumlahLed} kejadian LED tercatat pada tahun {$tahun}.",
                'saran_skor' => $jumlahLed > 0 ? 4 : 3,
                'tautan_label' => 'Lihat Daftar Risiko & LED',
                'tautan_url' => route('risiko.index', ['tahun' => $tahun]),
            ],
            [
                'kode' => 'K5',
                'dimensi' => 'kapabilitas',
                'judul' => 'Tata Kelola Penguncian Periode & Adendum Piagam',
                'kriteria_kmk105' => 'Perubahan penetapan risiko/IRU terdokumentasi dalam jejak audit, penguncian periode pasca Rapat UPR, dan Adendum Piagam.',
                'metrik_aktual' => "{$jumlahPeriodeTerkunci} periode bulanan dikunci; {$jumlahAdendum} Adendum Piagam diterbitkan pada {$tahun}.",
                'saran_skor' => ($jumlahPeriodeTerkunci > 0 && $jumlahAdendum > 0) ? 5 : (($jumlahPeriodeTerkunci > 0 || $jumlahAdendum > 0) ? 4 : 2),
                'tautan_label' => 'Buka Modul Adendum Piagam',
                'tautan_url' => route('risiko.adendum.index', ['tahun' => $tahun]),
            ],

            // DIMENSI 3: HASIL (20%)
            [
                'kode' => 'H1',
                'dimensi' => 'hasil',
                'judul' => 'Pengendalian Besaran Risiko terhadap Nilai Awal / Tahun Sebelumnya',
                'kriteria_kmk105' => 'Besaran risiko aktual terkendali atau menurun dibandingkan nilai awal/tahun sebelumnya menuju residual harapan.',
                'metrik_aktual' => "{$risikoTerkendali} dari {$jumlahAktif} risiko aktif memiliki besaran aktual <= nilai pembanding awal.",
                'saran_skor' => $this->skorRasio($risikoTerkendali, max(1, $jumlahAktif), $jumlahAktif > 0),
                'tautan_label' => 'Cek Tren Besaran di Dashboard',
                'tautan_url' => route('dashboard.index', ['tahun' => $tahun]),
            ],
            [
                'kode' => 'H2',
                'dimensi' => 'hasil',
                'judul' => 'Ketercapaian Batas Aman (Status Hijau) Indikator Risiko Utama',
                'kriteria_kmk105' => 'Realisasi IRU berada dalam rentang Batas Aman sehingga memberikan peringatan dini yang efektif.',
                'metrik_aktual' => $jumlahIruApproved > 0
                    ? "{$jumlahIruAman} dari {$jumlahIruApproved} pemantauan IRU terverifikasi berada pada status Aman."
                    : "Belum ada pemantauan IRU terverifikasi pada tahun {$tahun}.",
                'saran_skor' => $this->skorRasio($jumlahIruAman, max(1, $jumlahIruApproved), $jumlahIruApproved > 0),
                'tautan_label' => 'Lihat Status IRU di Dashboard',
                'tautan_url' => route('dashboard.index', ['tahun' => $tahun]),
            ],
            [
                'kode' => 'H3',
                'dimensi' => 'hasil',
                'judul' => 'Kelengkapan Pelaporan Resmi (Profil Risiko, Formulir Mitigasi, & Materi UPR)',
                'kriteria_kmk105' => 'Seluruh dokumen pelaporan periodik (Profil Risiko, Manual IRU, Formulir Mitigasi, PPT Rapat UPR) siap dan konsisten.',
                'metrik_aktual' => "{$jumlahAktif} risiko aktif dan {$jumlahFormulirApproved} formulir mitigasi siap diekspor dengan penomoran baku.",
                'saran_skor' => ($jumlahAktif > 0 && $jumlahFormulirApproved >= $jumlahAktif) ? 5 : ($jumlahAktif > 0 ? 3 : 1),
                'tautan_label' => 'Buka Pusat Laporan & Ekspor',
                'tautan_url' => route('risiko.laporan', ['tahun' => $tahun]),
            ],
        ];
    }

    /**
     * Hitung skor per dimensi (skala 1.00 - 5.00) dan total skor berbobot (30% / 50% / 20%).
     *
     * @param  array<int, array<string, mixed>>  $items
     * @return array<string, mixed>
     */
    public function hitungRekap(array $items): array
    {
        $perDimensi = [
            'perencanaan' => [],
            'kapabilitas' => [],
            'hasil' => [],
        ];

        foreach ($items as $item) {
            $dimensi = $item['dimensi'] ?? '';
            if (isset($perDimensi[$dimensi])) {
                $perDimensi[$dimensi][] = (float) ($item['skor'] ?? 1);
            }
        }

        $avg = static function (array $vals): float {
            if (empty($vals)) {
                return 1.0;
            }

            return round(array_sum($vals) / count($vals), 2);
        };

        $skorPerencanaan = $avg($perDimensi['perencanaan']);
        $skorKapabilitas = $avg($perDimensi['kapabilitas']);
        $skorHasil = $avg($perDimensi['hasil']);

        $skorTotal = round(
            ($skorPerencanaan * PenilaianTkpmr::BOBOT_DIMENSI['perencanaan'])
            + ($skorKapabilitas * PenilaianTkpmr::BOBOT_DIMENSI['kapabilitas'])
            + ($skorHasil * PenilaianTkpmr::BOBOT_DIMENSI['hasil']),
            2
        );

        $level = PenilaianTkpmr::tentukanLevelMaturitas($skorTotal);

        return [
            'skor_perencanaan' => $skorPerencanaan,
            'skor_kapabilitas' => $skorKapabilitas,
            'skor_hasil' => $skorHasil,
            'skor_total' => $skorTotal,
            'level_maturitas' => $level['label'],
            'level_detail' => $level,
        ];
    }

    private function skorRasio(int $numerator, int $denominator, bool $adaData): int
    {
        if (! $adaData) {
            return 1;
        }

        $rasio = $numerator / max(1, $denominator);

        return match (true) {
            $rasio >= 0.95 => 5,
            $rasio >= 0.75 => 4,
            $rasio >= 0.50 => 3,
            $rasio > 0 => 2,
            default => 1,
        };
    }
}
