<?php

namespace Database\Seeders;

use App\Models\Bidang;
use App\Models\EvaluasiRisikoBulanan;
use App\Models\FormulirMitigasi;
use App\Models\IndikatorRisiko;
use App\Models\NilaiAwalRisiko;
use App\Models\Risiko;
use App\Models\User;
use App\Services\MitigasiSyncService;
use Illuminate\Database\Seeder;

class KetetapanIru2026Seeder extends Seeder
{
    public function run(): void
    {
        $tahun = 2026;
        $adminId = User::where('role', 'ADMIN')->value('id') ?? User::query()->value('id');
        $bidangMap = Bidang::query()->pluck('id', 'kode');
        $lookupMatriks = $this->petaSkorKeLkLd();
        $syncService = app(MitigasiSyncService::class);

        $daftarProfil = [
            [
                'kode_risiko' => '1.1',
                'sasaran' => 'Penganggaran dan belanja yang berkualitas',
                'kejadian_risiko' => Risiko::DAFTAR_KEJADIAN_RISIKO[1],
                'jenis_risiko' => 'downside',
                'area_dampak' => Risiko::AREA_DAMPAK[7],
                'bobot_area_dampak' => 7,
                'kategori_risiko' => 'Operasional',
                'lk' => 4, 'ld' => 4, 'lr' => 4, 'prioritas' => 3,
                'keputusan_mitigasi' => true,
                'residual' => [3, 4, 4],
                'bidang_kode' => 'PPA_I',
                'iru' => [
                    'nama' => 'Persentase satker yang melakukan revisi DIPA sesuai dengan batas waktu yang ditetapkan',
                    'satuan' => '%', 'polarisasi' => 'maximize',
                    'batas_aman' => 100.0, 'batas_atas' => null, 'batas_bawah' => 98.0,
                ],
                'formulir' => [
                    'opsi_mitigasi' => 'Mengurangi KEMUNGKINAN Terjadinya Risiko',
                    'rencana_aksi' => "1. Membuat surat ke satker secara berkala.\n2. Melakukan monitoring berkala terhadap satuan kerja yang tidak bisa melaksanakan revisi dan menyampaikan hasil monitoring.\n3. Membuat dan menyampaikan broadcast kepada satker terkait kewajiban revisi",
                    'output' => 'Laporan kegiatan', 'target' => '2',
                    'kendala' => 'jadwal padat sehingga harus menyusun rencana kegiatan yang tepat',
                    'sumber_daya' => 'SDM dan regulasi', 'jadwal_implementasi' => 'Triwulanan',
                    'penanggung_jawab' => 'Bidang PPA I',
                ],
                'q2' => 19, 'q3' => 19,
            ],
            [
                'kode_risiko' => '2.1',
                'sasaran' => 'Dukungan manajemen yang efektif',
                'kejadian_risiko' => Risiko::DAFTAR_KEJADIAN_RISIKO[2],
                'jenis_risiko' => 'downside',
                'area_dampak' => Risiko::AREA_DAMPAK[7],
                'bobot_area_dampak' => 7,
                'kategori_risiko' => 'Operasional',
                'lk' => 1, 'ld' => 4, 'lr' => 3, 'prioritas' => 10,
                'keputusan_mitigasi' => true,
                'residual' => [1, 3, 2],
                'bidang_kode' => 'PPA_I',
                'iru' => [
                    'nama' => 'Jumlah pelatihan terkait peningkatan kompetensi CSO',
                    'satuan' => 'kegiatan', 'polarisasi' => 'maximize',
                    'batas_aman' => 3.0, 'batas_atas' => null, 'batas_bawah' => 0.0,
                ],
                'formulir' => [
                    'opsi_mitigasi' => 'Mengurangi KEMUNGKINAN & Menurunkan DAMPAK',
                    'rencana_aksi' => 'Melaksanakan pelatihan Service Excellence kepada para pegawai termasuk Customer Service',
                    'output' => 'Laporan kegiatan', 'target' => '4', 'kendala' => 'tidak ada',
                    'sumber_daya' => 'SDM dan regulasi', 'jadwal_implementasi' => 'Triwulanan',
                    'penanggung_jawab' => 'Bidang PPA I dan SKKI',
                ],
                'q2' => 15, 'q3' => 15,
            ],
            [
                'kode_risiko' => '3.1',
                'sasaran' => 'Pelaksanaan anggaran yang optimal',
                'kejadian_risiko' => Risiko::DAFTAR_KEJADIAN_RISIKO[3],
                'jenis_risiko' => 'downside',
                'area_dampak' => Risiko::AREA_DAMPAK[7],
                'bobot_area_dampak' => 7,
                'kategori_risiko' => 'Operasional',
                'lk' => 3, 'ld' => 4, 'lr' => 4, 'prioritas' => 6,
                'keputusan_mitigasi' => true,
                'residual' => [2, 4, 4],
                'bidang_kode' => 'PAPK',
                'iru' => [
                    'nama' => 'Jumlah temuan hasil analisis sesuai Per-56/PB/2016 setiap periode',
                    'satuan' => 'temuan', 'polarisasi' => 'minimize',
                    'batas_aman' => 5.0, 'batas_atas' => 10.0, 'batas_bawah' => null,
                ],
                'formulir' => [
                    'opsi_mitigasi' => 'Mengurangi KEMUNGKINAN Terjadinya Risiko',
                    'rencana_aksi' => 'Mengadakan sosialisasi',
                    'output' => 'Laporan kegiatan', 'target' => '1', 'kendala' => 'waktu untuk pelaksanaan',
                    'sumber_daya' => 'SDM dan regulasi', 'jadwal_implementasi' => 'Triwulanan',
                    'penanggung_jawab' => 'Bidang PAPK',
                ],
                'q2' => 6, 'q3' => 8,
            ],
            [
                'kode_risiko' => '3.2',
                'sasaran' => 'Pelaksanaan anggaran yang optimal',
                'kejadian_risiko' => Risiko::DAFTAR_KEJADIAN_RISIKO[4],
                'jenis_risiko' => 'downside',
                'area_dampak' => Risiko::AREA_DAMPAK[7],
                'bobot_area_dampak' => 7,
                'kategori_risiko' => 'Operasional',
                'lk' => 3, 'ld' => 4, 'lr' => 4, 'prioritas' => 5,
                'keputusan_mitigasi' => true,
                'residual' => [2, 4, 4],
                'bidang_kode' => 'PPA_II',
                'iru' => [
                    'nama' => 'Frekuensi kebijakan pemotongan dana dari DJPK secara mendadak',
                    'satuan' => 'kali', 'polarisasi' => 'minimize',
                    'batas_aman' => 0.0, 'batas_atas' => 1.0, 'batas_bawah' => null,
                ],
                'formulir' => [
                    'opsi_mitigasi' => 'Mengurangi KEMUNGKINAN Terjadinya Risiko',
                    'rencana_aksi' => "1. Monitoring secara berkala\n2. Sosialisasi (aturan dinamis sehingga masih tinggi, menjaga awareness)",
                    'output' => 'Laporan', 'target' => '2', 'kendala' => 'tidak ada',
                    'sumber_daya' => 'SDM dan regulasi', 'jadwal_implementasi' => 'Triwulanan',
                    'penanggung_jawab' => 'Bidang PPA II',
                ],
                'q2' => 15, 'q3' => 15,
            ],
            [
                'kode_risiko' => '4.1',
                'sasaran' => 'Pertanggungjawaban keuangan negara yang akuntabel',
                'kejadian_risiko' => 'Penggunaan CMS satker masih rendah',
                'jenis_risiko' => 'downside',
                'area_dampak' => Risiko::AREA_DAMPAK[7],
                'bobot_area_dampak' => 7,
                'kategori_risiko' => 'Operasional',
                'lk' => 2, 'ld' => 3, 'lr' => 2, 'prioritas' => 11,
                'keputusan_mitigasi' => false,
                'residual' => [1, 3, 2],
                'bidang_kode' => null,
            ],
            [
                'kode_risiko' => '5.1',
                'sasaran' => 'Pencapaian tugas khusus yang efektif',
                'kejadian_risiko' => 'Terhambatnya penyaluran DAU specific grant',
                'jenis_risiko' => 'downside',
                'area_dampak' => Risiko::AREA_DAMPAK[2],
                'bobot_area_dampak' => 2,
                'kategori_risiko' => 'Kepatuhan',
                'lk' => 1, 'ld' => 3, 'lr' => 2, 'prioritas' => 13,
                'keputusan_mitigasi' => false,
                'residual' => [1, 3, 2],
                'bidang_kode' => null,
            ],
            [
                'kode_risiko' => '6.1',
                'sasaran' => 'Organisasi dan SDM yang agile serta pengawasan dan pengendalian internal yang efektif',
                'kejadian_risiko' => Risiko::DAFTAR_KEJADIAN_RISIKO[5],
                'jenis_risiko' => 'downside',
                'area_dampak' => Risiko::AREA_DAMPAK[2],
                'bobot_area_dampak' => 2,
                'kategori_risiko' => 'Reputasi',
                'lk' => 2, 'ld' => 4, 'lr' => 4, 'prioritas' => 8,
                'keputusan_mitigasi' => true,
                'residual' => [1, 3, 2],
                'bidang_kode' => 'SKKI',
                'iru' => [
                    'nama' => 'Jumlah pengaduan terkait judi online/pinjaman online',
                    'satuan' => 'pengaduan', 'polarisasi' => 'minimize',
                    'batas_aman' => 1.0, 'batas_atas' => 2.0, 'batas_bawah' => null,
                ],
                'formulir' => [
                    'opsi_mitigasi' => 'Mengurangi KEMUNGKINAN & Menurunkan DAMPAK',
                    'rencana_aksi' => 'Mengadakan internalisasi penguatan integritas dan kode etik terhadap pegawai melalui berbagai kegiatan',
                    'output' => 'Laporan kegiatan', 'target' => '3', 'kendala' => 'jadwal pelaksanaan kegiatan',
                    'sumber_daya' => 'SDM dan regulasi', 'jadwal_implementasi' => 'Triwulanan',
                    'penanggung_jawab' => 'Bidang SKKI',
                ],
                'q2' => 15, 'q3' => 15,
            ],
            [
                'kode_risiko' => '6.2',
                'sasaran' => 'Organisasi dan SDM yang agile serta pengawasan dan pengendalian internal yang efektif',
                'kejadian_risiko' => Risiko::DAFTAR_KEJADIAN_RISIKO[6],
                'jenis_risiko' => 'downside',
                'area_dampak' => Risiko::AREA_DAMPAK[2],
                'bobot_area_dampak' => 2,
                'kategori_risiko' => 'Reputasi',
                'lk' => 1, 'ld' => 4, 'lr' => 3, 'prioritas' => 9,
                'keputusan_mitigasi' => true,
                'residual' => [1, 3, 2],
                'bidang_kode' => 'SKKI',
                'iru' => [
                    'nama' => 'Jumlah pegawai yang melakukan flexing/menyebarkan ujaran kebencian di media sosial',
                    'satuan' => 'pegawai', 'polarisasi' => 'minimize',
                    'batas_aman' => 1.0, 'batas_atas' => 2.0, 'batas_bawah' => null,
                ],
                'formulir' => [
                    'opsi_mitigasi' => 'Mengurangi KEMUNGKINAN & Menurunkan DAMPAK',
                    'rencana_aksi' => "Melakukan Penandatanganan Pakta Integritas\nPemantauan kode etik dan disiplin\nMelakukan diseminasi integritas pegawai melalui GKM/Morning Call",
                    'output' => 'Jumlah postingan', 'target' => '2', 'kendala' => 'tidak ada',
                    'sumber_daya' => 'SDM dan regulasi', 'jadwal_implementasi' => 'Triwulanan',
                    'penanggung_jawab' => 'Bidang SKKI',
                ],
                'q2' => 10, 'q3' => 10,
            ],
            [
                'kode_risiko' => '6.3',
                'sasaran' => 'Organisasi dan SDM yang agile serta pengawasan dan pengendalian internal yang efektif',
                'kejadian_risiko' => Risiko::DAFTAR_KEJADIAN_RISIKO[7],
                'jenis_risiko' => 'downside',
                'area_dampak' => Risiko::AREA_DAMPAK[1],
                'bobot_area_dampak' => 1,
                'kategori_risiko' => 'Fraud',
                'lk' => 1, 'ld' => 5, 'lr' => 5, 'prioritas' => 1,
                'keputusan_mitigasi' => true,
                'residual' => [1, 4, 3],
                'bidang_kode' => 'SKKI',
                'iru' => [
                    'nama' => 'Persentase kewajaran data LHKPN pegawai',
                    'satuan' => '%', 'polarisasi' => 'maximize',
                    'batas_aman' => 25.0, 'batas_atas' => null, 'batas_bawah' => 24.0,
                ],
                'formulir' => [
                    'opsi_mitigasi' => 'Mengurangi KEMUNGKINAN & Menurunkan DAMPAK',
                    'rencana_aksi' => 'Penguatan Integritas melalui injeksi Materi Kepatuhan Internal',
                    'output' => 'Laporan kegiatan', 'target' => '2',
                    'kendala' => 'penentuan jadwal di tengah padatnya kegiatan',
                    'sumber_daya' => 'SDM, regulasi', 'jadwal_implementasi' => 'Triwulan I 2026',
                    'penanggung_jawab' => 'Bidang SKKI',
                ],
                'q2' => 15, 'q3' => 15,
            ],
            [
                'kode_risiko' => '6.4',
                'sasaran' => 'Organisasi dan SDM yang agile serta pengawasan dan pengendalian internal yang efektif',
                'kejadian_risiko' => Risiko::DAFTAR_KEJADIAN_RISIKO[8],
                'jenis_risiko' => 'upside',
                'area_dampak' => Risiko::AREA_DAMPAK[2],
                'bobot_area_dampak' => 2,
                'kategori_risiko' => 'Reputasi',
                'lk' => 4, 'ld' => 4, 'lr' => 4, 'prioritas' => 2,
                'keputusan_mitigasi' => true,
                'residual' => [5, 4, 5],
                'bidang_kode' => 'SKKI',
                'iru' => [
                    'nama' => 'Jumlah postingan terkait integritas dan antikorupsi/antigratifikasi pada media sosial',
                    'satuan' => 'postingan', 'polarisasi' => 'maximize',
                    'batas_aman' => 6.0, 'batas_atas' => null, 'batas_bawah' => 5.0,
                ],
                'formulir' => [
                    'opsi_mitigasi' => 'Eksploitasi Risiko',
                    'rencana_aksi' => 'Melakukan posting mengenai penguatan integritas pada media sosial',
                    'output' => 'Postingan di media sosial', 'target' => '4',
                    'kendala' => 'jadwal yang tetap agar tidak terlupa',
                    'sumber_daya' => 'SDM dan regulasi', 'jadwal_implementasi' => 'Triwulanan',
                    'penanggung_jawab' => 'Bidang SKKI dan Bagian Umum',
                ],
                'q2' => 22, 'q3' => 22,
            ],
            [
                'kode_risiko' => '7.1',
                'sasaran' => 'Pengelolaan keuangan yang akuntabel, BMN yang produktif serta teknologi dan informasi yang andal',
                'kejadian_risiko' => Risiko::DAFTAR_KEJADIAN_RISIKO[9],
                'jenis_risiko' => 'downside',
                'area_dampak' => Risiko::AREA_DAMPAK[2],
                'bobot_area_dampak' => 2,
                'kategori_risiko' => 'Kepatuhan',
                'lk' => 3, 'ld' => 4, 'lr' => 4, 'prioritas' => 4,
                'keputusan_mitigasi' => true,
                'residual' => [3, 3, 3],
                'bidang_kode' => 'UMUM',
                'iru' => [
                    'nama' => 'Jumlah penghuni tidak berhak yang tidak mau mengosongkan rumah dinas',
                    'satuan' => 'penghuni', 'polarisasi' => 'minimize',
                    'batas_aman' => 36.0, 'batas_atas' => 41.0, 'batas_bawah' => null,
                ],
                'formulir' => [
                    'opsi_mitigasi' => 'Menurunkan DAMPAK Risiko',
                    'rencana_aksi' => "Melakukan penertiban rumah dinas\nMelakukan pendekatan persuasif kepada para penghuni rumah dinas (pensiunan/anak pensiunan/keluarga pensiunan)",
                    'output' => 'Laporan kegiatan', 'target' => '3', 'kendala' => 'waktu untuk pelaksanaan',
                    'sumber_daya' => 'SDM dan regulasi', 'jadwal_implementasi' => 'Triwulanan',
                    'penanggung_jawab' => 'Bagian Umum',
                ],
                'q2' => 18, 'q3' => 18,
            ],
            [
                'kode_risiko' => '7.2',
                'sasaran' => 'Pengelolaan keuangan yang akuntabel, BMN yang produktif serta teknologi dan informasi yang andal',
                'kejadian_risiko' => 'Kerusakan mesin server',
                'jenis_risiko' => 'downside',
                'area_dampak' => Risiko::AREA_DAMPAK[1],
                'bobot_area_dampak' => 1,
                'kategori_risiko' => 'Operasional',
                'lk' => 1, 'ld' => 3, 'lr' => 2, 'prioritas' => 12,
                'keputusan_mitigasi' => false,
                'residual' => [1, 2, 1],
                'bidang_kode' => null,
            ],
            [
                'kode_risiko' => '7.3',
                'sasaran' => 'Pengelolaan keuangan yang akuntabel, BMN yang produktif serta teknologi dan informasi yang andal',
                'kejadian_risiko' => Risiko::DAFTAR_KEJADIAN_RISIKO[10],
                'jenis_risiko' => 'downside',
                'area_dampak' => Risiko::AREA_DAMPAK[1],
                'bobot_area_dampak' => 1,
                'kategori_risiko' => 'Operasional',
                'lk' => 2, 'ld' => 4, 'lr' => 4, 'prioritas' => 7,
                'keputusan_mitigasi' => true,
                'residual' => [1, 3, 2],
                'bidang_kode' => 'SKKI',
                'iru' => [
                    'nama' => 'Jumlah pegawai yang kurang memahami dan sadar security awareness',
                    'satuan' => 'pegawai', 'polarisasi' => 'minimize',
                    'batas_aman' => 2.0, 'batas_atas' => 3.0, 'batas_bawah' => null,
                ],
                'formulir' => [
                    'opsi_mitigasi' => 'Mengurangi KEMUNGKINAN & Menurunkan DAMPAK',
                    'rencana_aksi' => 'Melaksanakan sosialisasi penguatan keamanan informasi kepada para pegawai',
                    'output' => 'Laporan kegiatan', 'target' => '2', 'kendala' => 'penentuan jadwal kegiatan',
                    'sumber_daya' => 'SDM dan regulasi', 'jadwal_implementasi' => 'Triwulanan',
                    'penanggung_jawab' => 'Bidang SKKI',
                ],
                'q2' => 15, 'q3' => 15,
            ],
        ];

        foreach ($daftarProfil as $item) {
            $mitigasiYa = (bool) $item['keputusan_mitigasi'];
            $bidangId = $mitigasiYa && $item['bidang_kode'] ? ($bidangMap[$item['bidang_kode']] ?? null) : null;
            $besaranAwal = Risiko::hitungBesaran($item['lk'], $item['ld']);

            $risiko = Risiko::query()->updateOrCreate(
                [
                    'tahun' => $tahun,
                    'kejadian_risiko' => $item['kejadian_risiko'],
                ],
                [
                    'kode_risiko' => $item['kode_risiko'],
                    'bidang_id' => $bidangId,
                    'sasaran' => $item['sasaran'],
                    'jenis_risiko' => $item['jenis_risiko'],
                    'area_dampak' => $item['area_dampak'],
                    'bobot_area_dampak' => $item['bobot_area_dampak'],
                    'kategori_risiko' => $item['kategori_risiko'],
                    'level_kemungkinan' => $item['lk'],
                    'level_dampak' => $item['ld'],
                    'nilai_tahun_sebelumnya' => $besaranAwal,
                    'level_risiko' => $item['lr'],
                    'prioritas_risiko' => $item['prioritas'],
                    'keputusan_mitigasi' => $mitigasiYa,
                    'residual_lk' => $item['residual'][0],
                    'residual_ld' => $item['residual'][1],
                    'residual_lr' => $item['residual'][2],
                    'triwulan' => 1,
                    'is_aktif' => $mitigasiYa,
                ]
            );

            if (! $mitigasiYa) {
                continue;
            }

            NilaiAwalRisiko::query()->updateOrCreate(
                ['tahun' => $tahun, 'kejadian_risiko' => $risiko->kejadian_risiko],
                ['nilai_awal' => $besaranAwal, 'updated_by' => $adminId]
            );

            if (! empty($item['iru'])) {
                $iru = $item['iru'];
                IndikatorRisiko::query()->updateOrCreate(
                    ['risiko_id' => $risiko->id, 'nama_indikator' => mb_substr($iru['nama'], 0, 150)],
                    [
                        'satuan' => $iru['satuan'],
                        'polarisasi' => $iru['polarisasi'],
                        'batas_aman' => $iru['batas_aman'],
                        'batas_atas' => $iru['batas_atas'],
                        'batas_bawah' => $iru['batas_bawah'],
                        'periode_pemantauan' => 'bulanan',
                    ]
                );
            }

            if (! empty($item['formulir'])) {
                $fm = $item['formulir'];
                $formulir = FormulirMitigasi::query()->updateOrCreate(
                    ['risiko_id' => $risiko->id],
                    [
                        'opsi_mitigasi' => $fm['opsi_mitigasi'],
                        'rencana_aksi' => $fm['rencana_aksi'],
                        'output' => $fm['output'],
                        'target' => $fm['target'],
                        'kendala' => $fm['kendala'],
                        'sumber_daya' => $fm['sumber_daya'],
                        'jadwal_implementasi' => $fm['jadwal_implementasi'],
                        'penanggung_jawab' => $fm['penanggung_jawab'],
                        'status_verifikasi' => 'approved',
                        'catatan_verifikasi' => null,
                        'diisi_oleh' => $adminId,
                        'diverifikasi_oleh' => $adminId,
                        'diverifikasi_pada' => now(),
                    ]
                );

                if ($adminId) {
                    $syncService->syncFromFormulirToRencana($formulir, $adminId);
                }
            }

            $periode = [
                3 => ['nilai' => $besaranAwal, 'catatan' => 'Evaluasi Triwulan I 2026 (Q1 = P26)'],
                6 => ['nilai' => $item['q2'],  'catatan' => 'Evaluasi Triwulan II 2026 (Q2)'],
                9 => ['nilai' => $item['q3'],  'catatan' => 'Evaluasi Triwulan III 2026 (Q3)'],
            ];

            foreach ($periode as $bulan => $detail) {
                [$lk, $ld] = $lookupMatriks[$detail['nilai']];
                EvaluasiRisikoBulanan::query()->updateOrCreate(
                    ['risiko_id' => $risiko->id, 'tahun' => $tahun, 'bulan' => $bulan],
                    [
                        'level_kemungkinan' => $lk,
                        'level_dampak' => $ld,
                        'catatan' => $detail['catatan'],
                        'updated_by' => $adminId,
                    ]
                );
            }

            [$lkQ3, $ldQ3] = $lookupMatriks[$item['q3']];
            $risiko->update([
                'nilai_tahun_sebelumnya' => $besaranAwal,
                'level_kemungkinan' => $lkQ3,
                'level_dampak' => $ldQ3,
            ]);
        }
    }

    /** @return array<int, array{0: int, 1: int}> */
    private function petaSkorKeLkLd(): array
    {
        $map = [];
        for ($k = 1; $k <= 5; $k++) {
            for ($d = 1; $d <= 5; $d++) {
                $map[Risiko::hitungBesaran($k, $d)] = [$k, $d];
            }
        }

        return $map;
    }
}
