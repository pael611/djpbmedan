<?php

namespace Tests\Feature;

use App\Models\AdendumPiagam;
use App\Models\Bidang;
use App\Models\FormulirMitigasi;
use App\Models\IndikatorRisiko;
use App\Models\KejadianLed;
use App\Models\PenilaianTkpmr;
use App\Models\PeriodeTerkunci;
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

    public function test_ukmr_skki_can_submit_weighted_tkpmr_self_assessment_and_export_pdf(): void
    {
        $bidang = Bidang::create(['kode' => 'SKKI', 'nama' => 'Bidang SKKI']);
        $skki = User::create([
            'name' => 'Ketua UKMR SKKI',
            'username' => 'skki-tkpmr',
            'email' => 'skki-tkpmr@example.test',
            'password' => 'password',
            'role' => 'SKKI',
            'bidang_id' => $bidang->id,
        ]);

        $pic = User::create([
            'name' => 'PIC Biasa',
            'username' => 'pic-tkpmr',
            'email' => 'pic-tkpmr@example.test',
            'password' => 'password',
            'role' => 'PPA_I',
            'bidang_id' => $bidang->id,
        ]);

        // Siapkan data aktual agar seluruh query metrik TKPMR (IRU, LED, PeriodeTerkunci) teruji
        $risikoTkpmr = Risiko::create([
            'bidang_id' => $bidang->id,
            'sasaran' => 'Sasaran TKPMR',
            'kejadian_risiko' => 'Risiko Uji TKPMR',
            'jenis_risiko' => 'downside',
            'kategori_risiko' => 'Operasional',
            'level_kemungkinan' => 3,
            'level_dampak' => 3,
            'besaran_risiko' => 11,
            'level_risiko' => 'Sedang',
            'tahun' => 2026,
            'triwulan' => 1,
            'is_aktif' => true,
        ]);
        $indikatorTkpmr = $risikoTkpmr->indikatorIru()->create([
            'nama_indikator' => 'IRU Uji TKPMR',
            'satuan' => '%',
            'polarisasi' => 'minimize',
            'batas_aman' => 5,
            'batas_atas' => 10,
            'periode_pemantauan' => 'bulanan',
        ]);
        $indikatorTkpmr->pemantauanIru()->create([
            'tanggal_pengukuran' => '2026-03-15',
            'nilai_aktual' => 4,
            'status_verifikasi' => 'approved',
        ]);
        KejadianLed::create([
            'risiko_id' => $risikoTkpmr->id,
            'user_id' => $skki->id,
            'terjadi_pada' => '2026-03-10 09:00:00',
            'uraian_kejadian' => 'Insiden Uji TKPMR',
            'dampak' => 'Dampak minor',
            'status_verifikasi' => 'approved',
        ]);
        PeriodeTerkunci::create([
            'tahun' => 2026,
            'bulan' => 1,
            'dikunci_oleh' => $skki->id,
            'dikunci_pada' => now(),
        ]);

        // Non-privileged user ditolak
        $this->actingAs($pic)
            ->get(route('tkpmr.index', ['tahun' => 2026]))
            ->assertRedirect(route('dashboard.bidang'));

        $this->actingAs($skki)
            ->get(route('tkpmr.index', ['tahun' => 2026]))
            ->assertOk()
            ->assertSee('Penilaian Mandiri TKPMR')
            ->assertSee('Perencanaan (Bobot 30%)')
            ->assertSee('Kapabilitas (Bobot 50%)')
            ->assertSee('Hasil (Bobot 20%)');

        // Perencanaan = 4.00 (30% = 1.20), Kapabilitas = 5.00 (50% = 2.50), Hasil = 3.00 (20% = 0.60) => Total = 4.30 (Risk Enabled)
        $this->actingAs($skki)
            ->post(route('tkpmr.store'), [
                'tahun' => 2026,
                'status' => 'final',
                'catatan_ukmr' => 'Kematangan manajemen risiko telah membudaya di seluruh bidang.',
                'skor' => [
                    'P1' => 4, 'P2' => 4, 'P3' => 4, 'P4' => 4,
                    'K1' => 5, 'K2' => 5, 'K3' => 5, 'K4' => 5, 'K5' => 5,
                    'H1' => 3, 'H2' => 3, 'H3' => 3,
                ],
                'catatan' => [
                    'P1' => 'Sudah lengkap di halaman penetapan.',
                ],
            ])
            ->assertRedirect(route('tkpmr.index', ['tahun' => 2026]));

        $penilaian = PenilaianTkpmr::where('tahun', 2026)->firstOrFail();
        $this->assertEquals(4.00, $penilaian->skor_perencanaan);
        $this->assertEquals(5.00, $penilaian->skor_kapabilitas);
        $this->assertEquals(3.00, $penilaian->skor_hasil);
        $this->assertEquals(4.30, $penilaian->skor_total);
        $this->assertSame('Risk Enabled', $penilaian->level_maturitas);
        $this->assertSame('final', $penilaian->status);

        $this->actingAs($skki)
            ->get(route('tkpmr.pdf', $penilaian))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');
    }
}
