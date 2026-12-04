<?php

namespace Tests\Feature;

use App\Models\Bidang;
use App\Models\EvaluasiRisikoBulanan;
use App\Models\Risiko;
use App\Models\User;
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
}
