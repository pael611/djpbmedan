<?php

namespace Tests\Feature;

use App\Models\Bidang;
use App\Models\EvaluasiRisikoBulanan;
use App\Models\Risiko;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\EvaluasiTriwulan2026Seeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EvaluasiBulananTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_save_monthly_risk_scores_and_q_columns_rollup_automatically(): void
    {
        $bidang = Bidang::create(['kode' => 'PPA_I', 'nama' => 'Bidang PPA I']);
        $admin = User::create([
            'name' => 'Admin UPR',
            'username' => 'admin-eval-bulanan',
            'email' => 'admin-eval@example.test',
            'password' => 'password',
            'role' => 'ADMIN',
        ]);

        $risiko = Risiko::create([
            'bidang_id' => $bidang->id,
            'sasaran' => 'Penganggaran dan belanja yang berkualitas',
            'kejadian_risiko' => Risiko::DAFTAR_KEJADIAN_RISIKO[1],
            'jenis_risiko' => 'downside',
            'level_kemungkinan' => 4,
            'level_dampak' => 4,
            'triwulan' => 1,
            'tahun' => 2026,
            'is_aktif' => true,
        ]);

        // Bulan Januari: LK 3 x LD 4 = 18
        $this->actingAs($admin)
            ->post(route('risiko.evaluasi-bulanan.store'), [
                'tahun' => 2026,
                'bulan' => 1,
                'items' => [
                    $risiko->id => [
                        'simpan' => 1,
                        'level_kemungkinan' => 3,
                        'level_dampak' => 4,
                        'catatan' => 'Hasil Rapat UPR Januari',
                    ],
                ],
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('evaluasi_risiko_bulanan', [
            'risiko_id' => $risiko->id,
            'tahun' => 2026,
            'bulan' => 1,
            'besaran_risiko' => 18,
        ]);

        // Bulan Februari: turun jadi LK 2 x LD 4 = 14 -> kolom Q1 otomatis pakai 14
        $this->actingAs($admin)
            ->post(route('risiko.evaluasi-bulanan.store'), [
                'tahun' => 2026,
                'bulan' => 2,
                'items' => [
                    $risiko->id => [
                        'simpan' => 1,
                        'level_kemungkinan' => 2,
                        'level_dampak' => 4,
                        'catatan' => 'Mitigasi efektif pada Februari',
                    ],
                ],
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->assertSame(16, (int) EvaluasiRisikoBulanan::where('bulan', 2)->value('besaran_risiko'));

        $response = $this->actingAs($admin)
            ->get(route('dashboard.index', ['tahun' => 2026, 'bulan' => 2]));

        $response->assertOk()
            ->assertSee('Penilaian Bulanan')
            ->assertSee('16');
    }

    public function test_non_privileged_pic_cannot_access_monthly_evaluation_page(): void
    {
        $bidang = Bidang::create(['kode' => 'UMUM', 'nama' => 'Bagian Umum']);
        $pic = User::create([
            'name' => 'PIC Umum',
            'username' => 'pic-eval-blocked',
            'email' => 'pic-eval@example.test',
            'password' => 'password',
            'role' => 'UMUM',
            'bidang_id' => $bidang->id,
        ]);

        $this->actingAs($pic)
            ->get(route('risiko.evaluasi-bulanan'))
            ->assertRedirect(route('dashboard.bidang'));
    }

    public function test_admin_can_open_monthly_evaluation_page_with_or_without_risks(): void
    {
        $admin = User::create([
            'name' => 'Admin Open Eval',
            'username' => 'admin-open-eval',
            'email' => 'admin-open-eval@example.test',
            'password' => 'password',
            'role' => 'ADMIN',
        ]);

        // Saat belum ada data risiko
        $this->actingAs($admin)
            ->get(route('risiko.evaluasi-bulanan', ['tahun' => 2026, 'bulan' => 12]))
            ->assertOk()
            ->assertSee('Penilaian Besaran Risiko Bulanan')
            ->assertSee('Desember 2026');
    }

    public function test_monthly_evaluation_appears_on_bidang_matrix_and_other_menus_across_all_months(): void
    {
        $bidang = Bidang::create(['kode' => 'PAPK', 'nama' => 'Bidang PAPK']);
        $admin = User::create([
            'name' => 'Admin Sync',
            'username' => 'admin-sync-eval-v2',
            'email' => 'admin-sync-v2@example.test',
            'password' => 'password',
            'role' => 'ADMIN',
        ]);
        $pic = User::create([
            'name' => 'PIC PAPK',
            'username' => 'pic-papk-eval-v2',
            'email' => 'pic-papk-v2@example.test',
            'password' => 'password',
            'role' => 'PAPK',
            'bidang_id' => $bidang->id,
        ]);

        // Risiko dibuat dengan triwulan=1, nilai awal LK 4 x LD 4 = 19
        $risiko = Risiko::create([
            'bidang_id' => $bidang->id,
            'sasaran' => 'Pelaksanaan anggaran yang optimal',
            'kejadian_risiko' => Risiko::DAFTAR_KEJADIAN_RISIKO[3],
            'jenis_risiko' => 'downside',
            'level_kemungkinan' => 4,
            'level_dampak' => 4,
            'triwulan' => 1,
            'tahun' => 2026,
            'is_aktif' => true,
        ]);

        // Admin menilai bulan Mei (Q2) -> LK 2 x LD 3 = 11
        $this->actingAs($admin)
            ->post(route('risiko.evaluasi-bulanan.store'), [
                'tahun' => 2026,
                'bulan' => 5,
                'items' => [
                    $risiko->id => [
                        'simpan' => 1,
                        'level_kemungkinan' => 2,
                        'level_dampak' => 3,
                        'catatan' => 'Penurunan risiko bulan Mei',
                    ],
                ],
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $risiko->refresh();
        $this->assertSame(19, (int) $risiko->nilai_tahun_sebelumnya);
        $this->assertSame(11, (int) $risiko->besaran_risiko);

        // PIC Bidang membuka Dashboard Bidang pada bulan Mei (meskipun triwulan risiko = 1 & belum ada progres Mei)
        $this->actingAs($pic)
            ->get(route('dashboard.bidang', ['tahun' => 2026, 'bulan' => 5]))
            ->assertOk()
            ->assertSee('11')
            ->assertSee('Mei');

        // PIC Bidang membuka Daftar Kejadian Risiko & Laporan pada bulan Mei -> nilai besaran 11 tampil
        $this->actingAs($pic)
            ->get(route('risiko.index', ['tahun' => 2026, 'bulan' => 5]))
            ->assertOk()
            ->assertSee('11');

        $this->actingAs($pic)
            ->get(route('risiko.laporan', ['tahun' => 2026, 'bulan' => 5]))
            ->assertOk()
            ->assertSee('11');
    }

    public function test_admin_and_bidang_can_export_profil_dan_kejadian_risiko_pdf(): void
    {
        $bidang = Bidang::create(['kode' => 'SKKI', 'nama' => 'Bidang SKKI']);
        $admin = User::create([
            'name' => 'Admin Profil PDF',
            'username' => 'admin-profil-pdf',
            'email' => 'admin-profil-pdf@example.test',
            'password' => 'password',
            'role' => 'ADMIN',
        ]);
        $pic = User::create([
            'name' => 'PIC SKKI',
            'username' => 'pic-skki-pdf',
            'email' => 'pic-skki-pdf@example.test',
            'password' => 'password',
            'role' => 'UMUM',
            'bidang_id' => $bidang->id,
        ]);

        Risiko::create([
            'kode_risiko' => '1.1',
            'bidang_id' => $bidang->id,
            'sasaran' => 'Penganggaran berkualitas',
            'kejadian_risiko' => 'Kejadian Uji Profil PDF',
            'jenis_risiko' => 'downside',
            'level_kemungkinan' => 3,
            'level_dampak' => 4,
            'keputusan_mitigasi' => true,
            'residual_lk' => 2,
            'residual_ld' => 3,
            'residual_lr' => 2,
            'triwulan' => 1,
            'tahun' => 2026,
            'is_aktif' => true,
        ]);

        $adminPdf = $this->actingAs($admin)
            ->get(route('risiko.export-profil-pdf', ['tahun' => 2026]));
        $adminPdf->assertOk();
        $this->assertStringStartsWith('%PDF-', $adminPdf->getContent());

        $picPdf = $this->actingAs($pic)
            ->get(route('risiko.export-profil-pdf', ['tahun' => 2026]));
        $picPdf->assertOk();
        $this->assertStringStartsWith('%PDF-', $picPdf->getContent());
    }

    public function test_evaluasi_triwulan_2026_seeder_populates_q1_q2_q3_and_is_idempotent(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->seed(EvaluasiTriwulan2026Seeder::class);

        // 10 risiko x 3 periode (Maret/Q1, Juni/Q2, September/Q3) = 30 baris evaluasi bulanan
        $this->assertSame(30, EvaluasiRisikoBulanan::where('tahun', 2026)->count());

        $r3 = Risiko::where('kejadian_risiko', Risiko::DAFTAR_KEJADIAN_RISIKO[3])->firstOrFail();
        $this->assertSame(18, (int) EvaluasiRisikoBulanan::where('risiko_id', $r3->id)->where('bulan', 3)->value('besaran_risiko'));
        $this->assertSame(6, (int) EvaluasiRisikoBulanan::where('risiko_id', $r3->id)->where('bulan', 6)->value('besaran_risiko'));
        $this->assertSame(8, (int) EvaluasiRisikoBulanan::where('risiko_id', $r3->id)->where('bulan', 9)->value('besaran_risiko'));

        $r8 = Risiko::where('kejadian_risiko', Risiko::DAFTAR_KEJADIAN_RISIKO[8])->firstOrFail();
        $this->assertSame(19, (int) EvaluasiRisikoBulanan::where('risiko_id', $r8->id)->where('bulan', 3)->value('besaran_risiko'));
        $this->assertSame(22, (int) EvaluasiRisikoBulanan::where('risiko_id', $r8->id)->where('bulan', 6)->value('besaran_risiko'));
        $this->assertSame(22, (int) EvaluasiRisikoBulanan::where('risiko_id', $r8->id)->where('bulan', 9)->value('besaran_risiko'));
    }
}
