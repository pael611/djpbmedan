<?php

namespace Tests\Feature;

use App\Models\AdendumPiagam;
use App\Models\Bidang;
use App\Models\FormulirMitigasi;
use App\Models\IndikatorRisiko;
use App\Models\Risiko;
use App\Models\RiwayatPerubahan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Kmk105GovernanceComplianceTest extends TestCase
{
    use RefreshDatabase;

    public function test_penetapan_displays_kmk105_category_composition_banner_warning_and_compliant_states(): void
    {
        $bidang = Bidang::create(['kode' => 'SKKI', 'nama' => 'Bidang SKKI']);
        $admin = User::create([
            'name' => 'Admin Uji',
            'username' => 'admin-komposisi',
            'email' => 'admin-komposisi@example.test',
            'password' => 'password',
            'role' => 'ADMIN',
        ]);

        // Hanya 1 kategori (Kepatuhan) -> Belum Memenuhi KMK-105
        Risiko::create([
            'bidang_id' => $bidang->id,
            'sasaran' => 'Sasaran 1',
            'kejadian_risiko' => 'Risiko Kepatuhan Saja',
            'jenis_risiko' => 'downside',
            'kategori_risiko' => 'Kepatuhan',
            'level_kemungkinan' => 3,
            'level_dampak' => 3,
            'tahun' => 2026,
            'triwulan' => 1,
            'is_aktif' => true,
        ]);

        $this->actingAs($admin)
            ->get(route('risiko.penetapan', ['tahun' => 2026]))
            ->assertOk()
            ->assertSee('Belum Memenuhi KMK-105')
            ->assertSee('Minimal 3 kategori risiko berbeda belum terpenuhi')
            ->assertSee('Kategori Risiko Fraud wajib tercakup')
            ->assertSee('Kategori Risiko Operasional wajib tercakup');

        // Tambah kategori Fraud & Operasional -> Terpenuhi
        Risiko::create([
            'bidang_id' => $bidang->id,
            'sasaran' => 'Sasaran 1',
            'kejadian_risiko' => 'Risiko Fraud Uji',
            'jenis_risiko' => 'downside',
            'kategori_risiko' => 'Fraud',
            'level_kemungkinan' => 2,
            'level_dampak' => 4,
            'tahun' => 2026,
            'triwulan' => 1,
            'is_aktif' => true,
        ]);

        Risiko::create([
            'bidang_id' => $bidang->id,
            'sasaran' => 'Sasaran 2',
            'kejadian_risiko' => 'Risiko Operasional Uji',
            'jenis_risiko' => 'downside',
            'kategori_risiko' => 'Operasional',
            'level_kemungkinan' => 3,
            'level_dampak' => 4,
            'tahun' => 2026,
            'triwulan' => 1,
            'is_aktif' => true,
        ]);

        $this->actingAs($admin)
            ->get(route('risiko.penetapan', ['tahun' => 2026]))
            ->assertOk()
            ->assertSee('Kepatuhan KMK-105 Terpenuhi')
            ->assertSee('Min. 3 Kategori (3/3)');
    }

    public function test_standard_kmk105_numbering_1_1_and_1_1_a_is_consistent_across_all_pdf_exports(): void
    {
        $bidang = Bidang::create(['kode' => 'PPA1', 'nama' => 'Bidang PPA I']);
        $admin = User::create([
            'name' => 'Admin Penomoran',
            'username' => 'admin-nomor',
            'email' => 'admin-nomor@example.test',
            'password' => 'password',
            'role' => 'ADMIN',
        ]);

        $r1 = Risiko::create([
            'bidang_id' => $bidang->id,
            'sasaran' => 'Sasaran Pertama',
            'kejadian_risiko' => 'Kejadian Risiko Satu',
            'jenis_risiko' => 'downside',
            'kategori_risiko' => 'Operasional',
            'level_kemungkinan' => 4,
            'level_dampak' => 4,
            'tahun' => 2026,
            'triwulan' => 1,
            'is_aktif' => true,
        ]);

        $r2 = Risiko::create([
            'bidang_id' => $bidang->id,
            'sasaran' => 'Sasaran Kedua',
            'kejadian_risiko' => 'Kejadian Risiko Dua',
            'jenis_risiko' => 'downside',
            'kategori_risiko' => 'Fraud',
            'level_kemungkinan' => 3,
            'level_dampak' => 3,
            'tahun' => 2026,
            'triwulan' => 1,
            'is_aktif' => true,
        ]);

        $iru1 = IndikatorRisiko::create([
            'risiko_id' => $r1->id,
            'nama_indikator' => 'Persentase Deviasi RPD',
            'satuan' => '%',
            'polarisasi' => 'minimize',
            'batas_aman' => 5,
            'batas_atas' => 15,
            'periode_pemantauan' => 'bulanan',
        ]);

        $iru2 = IndikatorRisiko::create([
            'risiko_id' => $r1->id,
            'nama_indikator' => 'Jumlah Keterlambatan Revisi',
            'satuan' => 'dokumen',
            'polarisasi' => 'minimize',
            'batas_aman' => 1,
            'batas_atas' => 5,
            'periode_pemantauan' => 'bulanan',
        ]);

        FormulirMitigasi::create([
            'risiko_id' => $r1->id,
            'opsi_mitigasi' => 'Mengurangi KEMUNGKINAN Terjadinya Risiko',
            'rencana_aksi' => 'Monitoring RPD bulanan',
            'output' => 'Laporan Monitoring',
            'target' => '100%',
            'status_verifikasi' => 'approved',
        ]);

        $penomoran = Risiko::petaPenomoranBakuTahun(2026);
        $this->assertSame('1.1', $penomoran['risiko'][$r1->id]);
        $this->assertSame('2.1', $penomoran['risiko'][$r2->id]);
        $this->assertSame('1.1 a', $penomoran['iru'][$iru1->id]);
        $this->assertSame('1.1 b', $penomoran['iru'][$iru2->id]);

        // Verifikasi seluruh endpoint PDF mengembalikan 200 & application/pdf
        $this->actingAs($admin)
            ->get(route('risiko.export-profil-pdf', ['tahun' => 2026]))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');

        $this->actingAs($admin)
            ->get(route('indikator-iru.manual-pdf', ['indikatorRisiko' => $iru1->id, 'tahun' => 2026]))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');

        $this->actingAs($admin)
            ->get(route('formulir-mitigasi.export-pdf', ['tahun' => 2026]))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');

        $this->actingAs($admin)
            ->get(route('risiko.export-pdf', [
                'bidang' => 'PPA1',
                'bulan_aktual' => 'Maret',
                'tahun_aktual' => 2026,
                'triwulan_rekomendasi' => 'I',
                'tahun_rekomendasi' => 2026,
            ]))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');
    }

    public function test_privileged_user_can_issue_adendum_piagam_from_riwayat_perubahan_and_export_pdf(): void
    {
        $bidang1 = Bidang::create(['kode' => 'PPA1', 'nama' => 'Bidang PPA I']);
        $bidang2 = Bidang::create(['kode' => 'PAPK', 'nama' => 'Bidang PAPK']);

        $admin = User::create([
            'name' => 'Admin Adendum',
            'username' => 'admin-adendum',
            'email' => 'admin-adendum@example.test',
            'password' => 'password',
            'role' => 'ADMIN',
        ]);

        $pic = User::create([
            'name' => 'PIC PPA1',
            'username' => 'pic-adendum',
            'email' => 'pic-adendum@example.test',
            'password' => 'password',
            'role' => 'PPA_I',
            'bidang_id' => $bidang1->id,
        ]);

        $risiko = Risiko::create([
            'bidang_id' => $bidang1->id,
            'sasaran' => 'Sasaran Uji Adendum',
            'kejadian_risiko' => 'Risiko Diubah Bidang',
            'jenis_risiko' => 'downside',
            'kategori_risiko' => 'Operasional',
            'level_kemungkinan' => 3,
            'level_dampak' => 3,
            'tahun' => 2026,
            'triwulan' => 1,
            'is_aktif' => true,
        ]);

        IndikatorRisiko::create([
            'risiko_id' => $risiko->id,
            'nama_indikator' => 'IRU Adendum',
            'satuan' => '%',
            'polarisasi' => 'minimize',
            'batas_aman' => 5,
            'batas_atas' => 10,
            'periode_pemantauan' => 'bulanan',
        ]);

        // PIC tidak boleh mengakses modul Adendum
        $this->actingAs($pic)
            ->get(route('risiko.adendum.index', ['tahun' => 2026]))
            ->assertRedirect(route('dashboard.bidang'));

        // Ubah assignment untuk memicu catatan RiwayatPerubahan
        $this->actingAs($admin)
            ->put(route('risiko.penetapan.assign', $risiko), [
                'bidang_id' => $bidang2->id,
                'is_aktif' => 1,
            ])
            ->assertRedirect();

        $riwayat = RiwayatPerubahan::where('risiko_id', $risiko->id)->firstOrFail();

        $this->actingAs($admin)
            ->get(route('risiko.adendum.index', ['tahun' => 2026]))
            ->assertOk()
            ->assertSee('Risiko Diubah Bidang')
            ->assertSee('Belum diadendum');

        $this->actingAs($admin)
            ->post(route('risiko.adendum.store'), [
                'tahun' => 2026,
                'nomor_adendum' => 'ADD-01/UPR-SUMUT/2026',
                'judul' => 'Adendum Piagam Risiko 2026',
                'tanggal_terbit' => '2026-06-15',
                'dasar_perubahan' => 'Hasil Rapat UPR Triwulan II',
                'riwayat_ids' => [$riwayat->id],
            ])
            ->assertRedirect(route('risiko.adendum.index', ['tahun' => 2026]));

        $adendum = AdendumPiagam::where('nomor_adendum', 'ADD-01/UPR-SUMUT/2026')->firstOrFail();
        $this->assertSame(1, $adendum->jumlah_perubahan);
        $this->assertStringContainsString('Bidang PPA I', $adendum->ringkasan_perubahan[0]['sebelum']);
        $this->assertStringContainsString('Bidang PAPK', $adendum->ringkasan_perubahan[0]['sesudah']);

        $this->actingAs($admin)
            ->get(route('risiko.adendum.pdf', $adendum))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');
    }

    public function test_adendum_diff_filters_technical_metadata_and_shows_only_changed_fields(): void
    {
        $bidang = Bidang::create(['kode' => 'PPA1', 'nama' => 'Bidang PPA I']);
        $admin = User::create([
            'name' => 'Admin Diff',
            'username' => 'admin-diff',
            'email' => 'admin-diff@example.test',
            'password' => 'password',
            'role' => 'ADMIN',
        ]);

        $risiko = Risiko::create([
            'bidang_id' => $bidang->id,
            'sasaran' => 'Sasaran Diff',
            'kejadian_risiko' => 'Risiko Uji Diff Adendum',
            'jenis_risiko' => 'downside',
            'kategori_risiko' => 'Operasional',
            'level_kemungkinan' => 3,
            'level_dampak' => 3,
            'tahun' => 2026,
            'triwulan' => 1,
            'is_aktif' => true,
        ]);

        $riwayat = RiwayatPerubahan::catat(
            modelType: 'RencanaMitigasi',
            modelId: 5,
            aksi: 'edited',
            risikoId: $risiko->id,
            ringkasan: 'Perubahan rencana mitigasi',
            dataSebelum: [
                'id' => 5,
                'user_id' => 1,
                'risiko_id' => $risiko->id,
                'created_at' => '2026-12-15T04:03:06.000000Z',
                'updated_at' => '2026-12-15T04:03:06.000000Z',
                'nomor_rencana' => 1,
                'deskripsi_rencana' => 'Mengadakan sosialisasi',
                'diverifikasi_oleh' => 1,
                'diverifikasi_pada' => '2026-12-15 04:03:06',
                'status_verifikasi' => 'approved',
            ],
            dataSesudah: [
                'id' => 5,
                'user_id' => 1,
                'risiko_id' => $risiko->id,
                'created_at' => '2026-12-15T04:03:06.000000Z',
                'updated_at' => '2026-12-15T09:52:11.000000Z',
                'nomor_rencana' => 1,
                'deskripsi_rencana' => 'Mengadakan sosialisasi (UBAH TEST ADENDUM)',
                'diverifikasi_oleh' => 1,
                'diverifikasi_pada' => '2026-12-15T09:52:11.416011Z',
                'status_verifikasi' => 'approved',
            ],
            dilakukanOleh: $admin->id,
        );

        $this->actingAs($admin)
            ->get(route('risiko.adendum.index', ['tahun' => 2026]))
            ->assertOk()
            ->assertSee('Rencana Mitigasi: Mengadakan sosialisasi')
            ->assertSee('Rencana Mitigasi: Mengadakan sosialisasi (UBAH TEST ADENDUM)')
            ->assertDontSee('User Id:')
            ->assertDontSee('Created At:')
            ->assertDontSee('Updated At:')
            ->assertDontSee('Diverifikasi Oleh:');

        $this->actingAs($admin)
            ->post(route('risiko.adendum.store'), [
                'tahun' => 2026,
                'nomor_adendum' => 'ADD-02/UPR-SUMUT/2026',
                'judul' => 'Adendum Uji Diff',
                'tanggal_terbit' => '2026-12-15',
                'riwayat_ids' => [$riwayat->id],
            ])
            ->assertRedirect(route('risiko.adendum.index', ['tahun' => 2026]));

        $adendum = AdendumPiagam::where('nomor_adendum', 'ADD-02/UPR-SUMUT/2026')->firstOrFail();
        $this->assertSame('Rencana Mitigasi: Mengadakan sosialisasi', $adendum->ringkasan_perubahan[0]['sebelum']);
        $this->assertSame('Rencana Mitigasi: Mengadakan sosialisasi (UBAH TEST ADENDUM)', $adendum->ringkasan_perubahan[0]['sesudah']);

        $this->actingAs($admin)
            ->get(route('risiko.adendum.pdf', $adendum))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');
    }

    public function test_privileged_user_can_edit_and_delete_adendum_piagam(): void
    {
        $bidang = Bidang::create(['kode' => 'PPA1', 'nama' => 'Bidang PPA I']);
        $admin = User::create([
            'name' => 'Admin Edit Adendum',
            'username' => 'admin-edit-adendum',
            'email' => 'admin-edit-adendum@example.test',
            'password' => 'password',
            'role' => 'ADMIN',
        ]);
        $pic = User::create([
            'name' => 'PIC Bidang',
            'username' => 'pic-edit-adendum',
            'email' => 'pic-edit-adendum@example.test',
            'password' => 'password',
            'role' => 'PPA_I',
            'bidang_id' => $bidang->id,
        ]);

        $adendum = AdendumPiagam::create([
            'tahun' => 2026,
            'nomor_adendum' => 'ADD-03/UPR-SUMUT/2026',
            'judul' => 'Adendum Awal',
            'tanggal_terbit' => '2026-06-15',
            'dasar_perubahan' => 'Dasar Awal',
            'ringkasan_perubahan' => [
                [
                    'riwayat_id' => null,
                    'nomor_risiko' => '1.1',
                    'kejadian_risiko' => 'Risiko Contoh',
                    'bidang' => 'Bidang PPA I',
                    'sebelum' => 'Rencana Mitigasi: Sosialisasi awal',
                    'sesudah' => 'Rencana Mitigasi: Sosialisasi revisi',
                ],
            ],
            'jumlah_perubahan' => 1,
            'riwayat_ids' => [],
            'diterbitkan_oleh' => $admin->id,
        ]);

        // Bidang PIC dilarang mengakses edit atau hapus
        $this->actingAs($pic)
            ->get(route('risiko.adendum.edit', $adendum))
            ->assertRedirect(route('dashboard.bidang'));

        $this->actingAs($pic)
            ->delete(route('risiko.adendum.destroy', $adendum))
            ->assertRedirect(route('dashboard.bidang'));

        // Admin membuka form edit
        $this->actingAs($admin)
            ->get(route('risiko.adendum.edit', $adendum))
            ->assertOk()
            ->assertSee('ADD-03/UPR-SUMUT/2026')
            ->assertSee('Rencana Mitigasi: Sosialisasi awal');

        // Admin memperbarui metadata dan redaksi Sebelum/Setelah Adendum
        $this->actingAs($admin)
            ->put(route('risiko.adendum.update', $adendum), [
                'nomor_adendum' => 'ADD-03-REV/UPR-SUMUT/2026',
                'judul' => 'Adendum Revisi',
                'tanggal_terbit' => '2026-06-20',
                'dasar_perubahan' => 'Hasil Rapat UPR',
                'butir' => [
                    [
                        'sebelum' => 'Rencana Mitigasi: Sosialisasi awal (disunting)',
                        'sesudah' => 'Rencana Mitigasi: Sosialisasi final',
                    ],
                ],
            ])
            ->assertRedirect(route('risiko.adendum.index', ['tahun' => 2026]));

        $adendum->refresh();
        $this->assertSame('ADD-03-REV/UPR-SUMUT/2026', $adendum->nomor_adendum);
        $this->assertSame('Adendum Revisi', $adendum->judul);
        $this->assertSame('Rencana Mitigasi: Sosialisasi awal (disunting)', $adendum->ringkasan_perubahan[0]['sebelum']);
        $this->assertSame('Rencana Mitigasi: Sosialisasi final', $adendum->ringkasan_perubahan[0]['sesudah']);

        $this->actingAs($admin)
            ->get(route('risiko.adendum.pdf', $adendum))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');

        // Admin menghapus Adendum
        $this->actingAs($admin)
            ->delete(route('risiko.adendum.destroy', $adendum))
            ->assertRedirect(route('risiko.adendum.index', ['tahun' => 2026]));

        $this->assertDatabaseMissing('adendum_piagam', ['id' => $adendum->id]);
    }

    public function test_adendum_deduplicates_per_risiko_and_excludes_kabid_intermediate_approvals(): void
    {
        $bidang = Bidang::create(['kode' => 'PAPK', 'nama' => 'Bidang PAPK']);

        $admin = User::create([
            'name' => 'Administrator',
            'username' => 'admin-dedup',
            'email' => 'admin-dedup@example.test',
            'password' => 'password',
            'role' => 'ADMIN',
        ]);

        $kabid = User::create([
            'name' => 'Kepala Bidang PAPK',
            'username' => 'kabid-dedup',
            'email' => 'kabid-dedup@example.test',
            'password' => 'password',
            'role' => 'KEPALA_BIDANG',
            'bidang_id' => $bidang->id,
        ]);

        $risiko = Risiko::create([
            'bidang_id' => $bidang->id,
            'sasaran' => 'Sasaran PAPK',
            'kejadian_risiko' => 'Adanya anomali data pada hasil analisis LK BUN',
            'jenis_risiko' => 'downside',
            'kategori_risiko' => 'Operasional',
            'level_kemungkinan' => 3,
            'level_dampak' => 3,
            'tahun' => 2026,
            'triwulan' => 1,
            'is_aktif' => true,
        ]);

        // Log tahap perantara Kepala Bidang (harus dikecualikan dari Adendum)
        $rwKabid = RiwayatPerubahan::catat(
            modelType: 'rencana',
            modelId: 5,
            aksi: 'kabid_approved',
            risikoId: $risiko->id,
            ringkasan: 'Validasi Kepala Bidang (update): Rencana mitigasi #5 diteruskan ke Admin',
            dataSebelum: ['deskripsi_rencana' => 'Mengadakan sosialisasi'],
            dataSesudah: ['deskripsi_rencana' => 'Mengadakan sosialisasi (TESST ADEDUM)'],
            dilakukanOleh: $kabid->id,
        );

        // Log Admin pertama (lebih lama, harus terdeduplikasi oleh log Admin terbaru pada risiko yang sama)
        $rwAdminLama = RiwayatPerubahan::catat(
            modelType: 'rencana',
            modelId: 5,
            aksi: 'edited',
            risikoId: $risiko->id,
            ringkasan: 'Perubahan disetujui: Rencana mitigasi #5 (versi lama)',
            dataSebelum: ['deskripsi_rencana' => 'Mengadakan sosialisasi awal'],
            dataSesudah: ['deskripsi_rencana' => 'Mengadakan sosialisasi'],
            dilakukanOleh: $admin->id,
        );
        $rwAdminLama->update(['terjadi_pada' => now()->subHour()]);

        // Log final approval Admin terbaru (satu-satunya yang harus tampil untuk risiko ini)
        $rwAdminFinal = RiwayatPerubahan::catat(
            modelType: 'rencana',
            modelId: 5,
            aksi: 'edited',
            risikoId: $risiko->id,
            ringkasan: 'Perubahan disetujui: Rencana mitigasi #5',
            dataSebelum: ['deskripsi_rencana' => 'Mengadakan sosialisasi'],
            dataSesudah: ['deskripsi_rencana' => 'Mengadakan sosialisasi (TESST ADEDUM)'],
            dilakukanOleh: $admin->id,
        );

        // 1. Halaman /risiko/adendum hanya menampilkan 1 baris (approval final Admin) dan tidak menampilkan baris Kabid
        $response = $this->actingAs($admin)
            ->get(route('risiko.adendum.index', ['tahun' => 2026]))
            ->assertOk()
            ->assertSee('Perubahan disetujui: Rencana mitigasi #5')
            ->assertDontSee('Disetujui Kepala Bidang')
            ->assertDontSee('Kepala Bidang PAPK')
            ->assertDontSee('versi lama');

        $this->assertSame(1, substr_count($response->getContent(), 'name="riwayat_ids[]"'));

        // 2. Penerbitan Adendum mengabaikan ID kabid_approved dan tetap menyimpan 1 entri final Admin per risiko
        $this->actingAs($admin)
            ->post(route('risiko.adendum.store'), [
                'tahun' => 2026,
                'nomor_adendum' => 'ADD-DEDUP/UPR-SUMUT/2026',
                'judul' => 'Adendum Tanpa Redudansi',
                'tanggal_terbit' => '2026-12-16',
                'riwayat_ids' => [$rwKabid->id, $rwAdminLama->id, $rwAdminFinal->id],
            ])
            ->assertRedirect(route('risiko.adendum.index', ['tahun' => 2026]));

        $adendum = AdendumPiagam::where('nomor_adendum', 'ADD-DEDUP/UPR-SUMUT/2026')->firstOrFail();
        $this->assertSame(1, $adendum->jumlah_perubahan);
        $this->assertSame([$rwAdminFinal->id], $adendum->riwayat_ids);
        $this->assertSame('Rencana Mitigasi: Mengadakan sosialisasi (TESST ADEDUM)', $adendum->ringkasan_perubahan[0]['sesudah']);

        // 3. Adendum lama yang terlanjur berisi baris Kabid + Admin tetap tersaring bersih saat Edit & Export PDF
        $legacyAdendum = AdendumPiagam::create([
            'tahun' => 2026,
            'nomor_adendum' => 'ADD-LEGACY/UPR-SUMUT/2026',
            'judul' => 'Adendum Legacy Redudan',
            'tanggal_terbit' => '2026-12-16',
            'ringkasan_perubahan' => [
                [
                    'riwayat_id' => $rwKabid->id,
                    'risiko_id' => $risiko->id,
                    'aksi' => 'Disetujui Kepala Bidang',
                    'ringkasan' => 'Validasi Kepala Bidang (update): Rencana mitigasi #5 diteruskan ke Admin',
                    'sebelum' => 'Rencana Mitigasi: Mengadakan sosialisasi',
                    'sesudah' => 'Rencana Mitigasi: Mengadakan sosialisasi (TESST ADEDUM)',
                ],
                [
                    'riwayat_id' => $rwAdminFinal->id,
                    'risiko_id' => $risiko->id,
                    'aksi' => 'Diubah',
                    'ringkasan' => 'Perubahan disetujui: Rencana mitigasi #5',
                    'sebelum' => 'Rencana Mitigasi: Mengadakan sosialisasi',
                    'sesudah' => 'Rencana Mitigasi: Mengadakan sosialisasi (TESST ADEDUM)',
                ],
            ],
            'jumlah_perubahan' => 2,
            'riwayat_ids' => [$rwKabid->id, $rwAdminFinal->id],
            'diterbitkan_oleh' => $admin->id,
        ]);

        $this->actingAs($admin)
            ->get(route('risiko.adendum.edit', $legacyAdendum))
            ->assertOk()
            ->assertSee('Perubahan disetujui: Rencana mitigasi #5')
            ->assertDontSee('Validasi Kepala Bidang');

        $this->actingAs($admin)
            ->get(route('risiko.adendum.pdf', $legacyAdendum))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');
    }
}
