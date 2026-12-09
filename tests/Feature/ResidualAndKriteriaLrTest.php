<?php

namespace Tests\Feature;

use App\Models\Bidang;
use App\Models\Risiko;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ResidualAndKriteriaLrTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_save_residual_harapan_and_kriteria_kemungkinan_and_see_residual_column_on_master_dashboard(): void
    {
        $bidang = Bidang::create(['kode' => 'PPA1', 'nama' => 'Bidang PPA I']);
        $admin = User::create([
            'name' => 'Admin Residual Test',
            'username' => 'admin-residual-test',
            'email' => 'admin-residual@example.test',
            'password' => 'password',
            'role' => 'ADMIN',
        ]);

        // Form tambah risiko menampilkan tabel kriteria Low Frequency Event & Residual Harapan
        $this->actingAs($admin)->get(route('risiko.create'))
            ->assertOk()
            ->assertSee('Kriteria Low Frequency Event')
            ->assertSee('Minimal 1 kejadian dalam 24 bulan (2 tahun) terakhir')
            ->assertSee('Risiko Residual Harapan');

        // Simpan risiko baru dengan kriteria Low Frequency Event [2,3,4] -> LK 4, LD 4 (Besaran 19, LR 4)
        // dan Residual Harapan LK 2, LD 3 (Besaran 11, otomatis LR 2)
        $response = $this->actingAs($admin)->post(route('risiko.store'), [
            'bidang_id' => $bidang->id,
            'kejadian_risiko' => 'Risiko Uji Residual & Kriteria LFE',
            'sasaran' => 'Sasaran Uji Strategis',
            'jenis_risiko' => 'downside',
            'level_kemungkinan' => 4,
            'level_dampak' => 4,
            'tahun' => 2026,
            'triwulan' => 1,
            'is_aktif' => 1,
            'kriteria_kemungkinan' => [2, 3, 4],
            'residual_lk' => 2,
            'residual_ld' => 3,
        ]);

        $response->assertRedirect();

        $risiko = Risiko::where('kejadian_risiko', 'Risiko Uji Residual & Kriteria LFE')->firstOrFail();
        $this->assertSame(19, $risiko->besaran_risiko);
        $this->assertSame(4, $risiko->level_risiko);
        $this->assertSame([2, 3, 4], $risiko->kriteria_kemungkinan);
        $this->assertSame(2, $risiko->residual_lk);
        $this->assertSame(3, $risiko->residual_ld);
        $this->assertSame(2, $risiko->residual_lr);
        $this->assertSame(11, $risiko->besaranResidualHarapan());

        // Master Dashboard menampilkan kolom terakhir Residual Harapan (Besaran 11, 2/3 · LR2)
        $this->actingAs($admin)->get(route('dashboard.index', ['tahun' => 2026]))
            ->assertOk()
            ->assertSee('Residual Harapan')
            ->assertSee('2/3 · LR2');
    }
}
