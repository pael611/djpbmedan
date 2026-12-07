<?php

namespace Tests\Feature;

use App\Models\Bidang;
use App\Models\IndikatorRisiko;
use App\Models\NilaiAwalRisiko;
use App\Models\Risiko;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ImportProfilRisikoTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_import_profil_risiko_and_assign_only_mitigated_items(): void
    {
        $ppa1 = Bidang::create(['kode' => 'PPA_I', 'nama' => 'Bidang PPA I']);
        $admin = User::create([
            'name' => 'Admin Import',
            'username' => 'admin-import-pdf',
            'email' => 'admin-import@example.test',
            'password' => 'password',
            'role' => 'ADMIN',
        ]);
        $pic = User::create([
            'name' => 'PIC PPA I',
            'username' => 'pic-import-pdf',
            'email' => 'pic-import@example.test',
            'password' => 'password',
            'role' => 'PPA_I',
            'bidang_id' => $ppa1->id,
        ]);

        // Admin bisa membuka halaman impor
        $this->actingAs($admin)
            ->get(route('risiko.import-profil'))
            ->assertOk()
            ->assertSee('Impor PDF Profil');

        // PIC tidak bisa membuka halaman impor
        $this->actingAs($pic)
            ->get(route('risiko.import-profil'))
            ->assertRedirect(route('dashboard.bidang'));

        // Simpan 2 item hasil pembacaan PDF: 1 Keputusan Mitigasi = Ya, 1 Keputusan Mitigasi = Tidak
        $this->actingAs($admin)
            ->post(route('risiko.import-profil.store'), [
                'tahun' => 2026,
                'items' => [
                    0 => [
                        'pilih' => 1,
                        'kode_risiko' => '1.1',
                        'sasaran' => 'Penganggaran dan belanja yang berkualitas',
                        'kejadian_risiko' => 'Tingginya deviasi antara RPD Halaman III DIPA dengan realisasinya',
                        'area_dampak' => 'Penurunan kinerja',
                        'bobot_area_dampak' => 7,
                        'kategori_risiko' => 'Operasional',
                        'jenis_risiko' => 'downside',
                        'level_kemungkinan' => 4,
                        'level_dampak' => 4,
                        'level_risiko' => 4,
                        'prioritas_risiko' => 3,
                        'keputusan_mitigasi' => 1,
                        'bidang_id' => $ppa1->id,
                        'residual_lk' => 3,
                        'residual_ld' => 4,
                        'residual_lr' => 4,
                        'iru_nama' => 'Persentase satker yang melakukan revisi DIPA tepat waktu',
                        'iru_satuan' => '%',
                        'iru_polarisasi' => 'maximize',
                        'iru_batas_aman' => 100,
                        'iru_batas_bawah' => 98,
                    ],
                    1 => [
                        'pilih' => 1,
                        'kode_risiko' => '4.1',
                        'sasaran' => 'Pertanggungjawaban keuangan negara yang akuntabel',
                        'kejadian_risiko' => 'Penggunaan CMS satker masih rendah',
                        'area_dampak' => 'Penurunan kinerja',
                        'bobot_area_dampak' => 7,
                        'kategori_risiko' => 'Operasional',
                        'jenis_risiko' => 'downside',
                        'level_kemungkinan' => 2,
                        'level_dampak' => 3,
                        'level_risiko' => 2,
                        'prioritas_risiko' => 11,
                        'keputusan_mitigasi' => 0,
                        'bidang_id' => null,
                        'residual_lk' => 1,
                        'residual_ld' => 3,
                        'residual_lr' => 2,
                    ],
                ],
            ])
            ->assertRedirect(route('risiko.index', ['tahun' => 2026]))
            ->assertSessionHasNoErrors();

        // Item 1 (Ya): di-assign ke bidang, aktif, ada residual harapan, ada IRU, ada P26
        $rYa = Risiko::where('kode_risiko', '1.1')->firstOrFail();
        $this->assertSame($ppa1->id, $rYa->bidang_id);
        $this->assertTrue($rYa->is_aktif);
        $this->assertTrue($rYa->keputusan_mitigasi);
        $this->assertSame(19, (int) $rYa->besaran_risiko);
        $this->assertSame(3, (int) $rYa->residual_lk);
        $this->assertSame(4, (int) $rYa->residual_ld);
        $this->assertSame(4, (int) $rYa->residual_lr);
        $this->assertSame(1, IndikatorRisiko::where('risiko_id', $rYa->id)->count());
        $this->assertDatabaseHas('nilai_awal_risiko', [
            'tahun' => 2026,
            'kejadian_risiko' => $rYa->kejadian_risiko,
            'nilai_awal' => 19,
        ]);

        // Item 2 (Tidak): tidak di-assign ke bidang dan nonaktif
        $rTidak = Risiko::where('kode_risiko', '4.1')->firstOrFail();
        $this->assertNull($rTidak->bidang_id);
        $this->assertFalse($rTidak->is_aktif);
        $this->assertFalse($rTidak->keputusan_mitigasi);

        // PIC hanya melihat risiko yang di-assign (Ya), bukan yang Tidak
        $this->actingAs($pic)
            ->get(route('dashboard.bidang', ['tahun' => 2026]))
            ->assertOk()
            ->assertSee('Tingginya deviasi antara RPD Halaman III DIPA')
            ->assertDontSee('Penggunaan CMS satker masih rendah');
    }
}
