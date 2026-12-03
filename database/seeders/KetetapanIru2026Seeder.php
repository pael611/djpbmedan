<?php

namespace Database\Seeders;

use App\Models\Bidang;
use App\Models\IndikatorRisiko;
use App\Models\NilaiAwalRisiko;
use App\Models\RencanaMitigasi;
use App\Models\Risiko;
use App\Models\User;
use Illuminate\Database\Seeder;

class KetetapanIru2026Seeder extends Seeder
{
    public function run(): void
    {
        $tahun = 2026;
        $adminId = User::where('role', 'ADMIN')->value('id');
        $bidangMap = Bidang::pluck('id', 'kode');

        $ketetapan = [
            1 => [
                'iru' => [
                    'nama_indikator' => 'Persentase satker yang melakukan revisi DIPA sesuai dengan batas waktu yang ditetapkan',
                    'satuan' => '%',
                    'polarisasi' => 'maximize',
                    'batas_aman' => 100,
                    'batas_bawah' => 98,
                    'batas_atas' => null,
                ],
                'mitigasi' => '<ol><li>Membuat surat ke satker secara berkala.</li><li>Melakukan monitoring berkala terhadap satuan kerja yang tidak bisa melaksanakan revisi dan menyampaikan hasil monitoring.</li><li>Membuat dan menyampaikan broadcast kepada satker terkait kewajiban revisi halaman III DIPA.</li><li>Melaksanakan one on one meeting/monev PA terkait pelaksanaan anggaran dengan 12 satker dari 10 KL pagu terbesar.</li></ol>',
            ],
            2 => [
                'iru' => [
                    'nama_indikator' => 'Jumlah pelatihan terkait peningkatan kompetensi CSO',
                    'satuan' => 'pelatihan',
                    'polarisasi' => 'maximize',
                    'batas_aman' => 3,
                    'batas_bawah' => 0,
                    'batas_atas' => null,
                ],
                'mitigasi' => '<ol><li>Melakukan GKM pada pegawai internal untuk peningkatan kompetensi petugas.</li><li>Menyampaikan informasi-informasi yang berdampak pada pengajuan revisi DIPA, pengajuan register hibah dan MP PNBP kepada satker.</li><li>Pelatihan Service Excellent/In House Training (IHT) bagi petugas CSO.</li></ol>',
            ],
            3 => [
                'iru' => [
                    'nama_indikator' => 'Jumlah temuan hasil analisis sesuai Per-56/PB/2016 setiap periode',
                    'satuan' => 'temuan',
                    'polarisasi' => 'minimize',
                    'batas_aman' => 5,
                    'batas_atas' => 10,
                    'batas_bawah' => null,
                ],
                'mitigasi' => '<p>Sosialisasi analisis LK BUN sesuai Per-56/PB/2016 secara berkala.</p>',
            ],
            4 => [
                'iru' => [
                    'nama_indikator' => 'Frekuensi kebijakan pemotongan dana dari DJPK secara mendadak',
                    'satuan' => 'frekuensi',
                    'polarisasi' => 'minimize',
                    'batas_aman' => 0,
                    'batas_atas' => 1,
                    'batas_bawah' => null,
                ],
                'mitigasi' => '<ol><li>Monitoring secara berkala.</li><li>Sosialisasi (aturan dinamis sehingga masih tinggi, menjaga awareness).</li></ol>',
            ],
            5 => [
                'iru' => [
                    'nama_indikator' => 'Jumlah pengaduan terkait judi online/pinjaman online',
                    'satuan' => 'pengaduan',
                    'polarisasi' => 'minimize',
                    'batas_aman' => 1,
                    'batas_atas' => 2,
                    'batas_bawah' => null,
                ],
                'mitigasi' => '<p>Mengadakan internalisasi penguatan integritas dan kode etik terhadap pegawai melalui berbagai kegiatan.</p>',
            ],
            6 => [
                'iru' => [
                    'nama_indikator' => 'Jumlah pegawai yang melakukan flexing/menyebarkan ujaran kebencian di media sosial',
                    'satuan' => 'pegawai',
                    'polarisasi' => 'minimize',
                    'batas_aman' => 1,
                    'batas_atas' => 2,
                    'batas_bawah' => null,
                ],
                'mitigasi' => '<ol><li>Melakukan Penandatanganan Pakta Integritas.</li><li>Pemantauan kode etik dan disiplin.</li><li>Melakukan diseminasi integritas pegawai melalui GKM/Morning Call.</li></ol>',
            ],
            7 => [
                'iru' => [
                    'nama_indikator' => 'Persentase kewajaran data LHKPN pegawai',
                    'satuan' => '%',
                    'polarisasi' => 'maximize',
                    'batas_aman' => 25,
                    'batas_bawah' => 24,
                    'batas_atas' => null,
                ],
                'mitigasi' => '<p>Penguatan Integritas melalui injeksi Materi Kepatuhan Internal.</p>',
            ],
            8 => [
                'iru' => [
                    'nama_indikator' => 'Jumlah postingan terkait integritas dan antikorupsi/antigratifikasi pada media sosial',
                    'satuan' => 'postingan',
                    'polarisasi' => 'maximize',
                    'batas_aman' => 6,
                    'batas_bawah' => 5,
                    'batas_atas' => null,
                ],
                'mitigasi' => '<p>Melakukan posting mengenai penguatan integritas pada media sosial.</p>',
            ],
            9 => [
                'iru' => [
                    'nama_indikator' => 'Jumlah penghuni tidak berhak yang tidak mau mengosongkan rumah dinas',
                    'satuan' => 'penghuni',
                    'polarisasi' => 'minimize',
                    'batas_aman' => 36,
                    'batas_atas' => 41,
                    'batas_bawah' => null,
                ],
                'mitigasi' => '<ol><li>Melakukan penertiban rumah dinas.</li><li>Melakukan pendekatan persuasif kepada para penghuni rumah dinas (pensiunan/anak pensiunan/keluarga pensiunan).</li><li>Berkoordinasi dengan aparat penegak hukum dan aparat pemerintah setempat.</li></ol>',
            ],
            10 => [
                'iru' => [
                    'nama_indikator' => 'Jumlah pegawai yang kurang memahami dan sadar security awareness',
                    'satuan' => 'pegawai',
                    'polarisasi' => 'minimize',
                    'batas_aman' => 2,
                    'batas_atas' => 3,
                    'batas_bawah' => null,
                ],
                'mitigasi' => '<ol><li>Melaksanakan sosialisasi penguatan keamanan informasi kepada para pegawai.</li><li>Pemantauan perangkat TIK pegawai secara berkala.</li></ol>',
            ],
        ];

        foreach (Risiko::DAFTAR_KEJADIAN_RISIKO as $nomor => $kejadian) {
            $profil = Risiko::PROFIL_KEJADIAN_RISIKO[$kejadian] ?? null;
            $item = $ketetapan[$nomor] ?? null;
            if (! $profil || ! $item) {
                continue;
            }

            $bidangId = $bidangMap[$profil['bidang']] ?? null;
            if (! $bidangId) {
                continue;
            }

            $risiko = Risiko::updateOrCreate(
                [
                    'kejadian_risiko' => $kejadian,
                    'tahun' => $tahun,
                    'triwulan' => 1,
                ],
                [
                    'bidang_id' => $bidangId,
                    'sasaran' => $profil['sasaran'],
                    'jenis_risiko' => $profil['jenis_risiko'],
                    'level_kemungkinan' => $profil['level_kemungkinan'],
                    'level_dampak' => $profil['level_dampak'],
                    'kategori_risiko' => $profil['kategori_risiko'],
                    'area_dampak' => $profil['area_dampak'],
                    'bobot_area_dampak' => $profil['bobot_area_dampak'],
                ]
            );

            NilaiAwalRisiko::updateOrCreate(
                [
                    'tahun' => $tahun,
                    'kejadian_risiko' => $kejadian,
                ],
                [
                    'nilai_awal' => $profil['besaran_awal_2026'],
                    'updated_by' => $adminId,
                ]
            );

            IndikatorRisiko::updateOrCreate(
                [
                    'risiko_id' => $risiko->id,
                    'nama_indikator' => $item['iru']['nama_indikator'],
                ],
                [
                    'satuan' => $item['iru']['satuan'],
                    'polarisasi' => $item['iru']['polarisasi'],
                    'batas_aman' => $item['iru']['batas_aman'],
                    'batas_atas' => $item['iru']['batas_atas'],
                    'batas_bawah' => $item['iru']['batas_bawah'],
                    'periode_pemantauan' => 'bulanan',
                    'jenis_konsolidasi' => 'tidak_ada',
                    'penanggung_jawab' => 'Bidang '.$profil['bidang'],
                ]
            );

            if ($risiko->rencana()->count() === 0) {
                RencanaMitigasi::create([
                    'risiko_id' => $risiko->id,
                    'user_id' => $adminId,
                    'deskripsi_rencana' => $item['mitigasi'],
                    'status_verifikasi' => 'approved',
                    'diverifikasi_oleh' => $adminId,
                    'diverifikasi_pada' => now(),
                ]);
            }
        }
    }
}
