<?php

namespace Tests\Feature;

use App\Models\Bidang;
use App\Models\NilaiAwalRisiko;
use App\Models\Risiko;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UprPptxExportTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_download_combined_rapat_upr_pptx(): void
    {
        $bidang = Bidang::create(['kode' => 'UMUM', 'nama' => 'Umum']);
        $admin = User::create([
            'name' => 'Admin',
            'username' => 'admin-pptx',
            'email' => 'admin-pptx@example.test',
            'password' => 'password',
            'role' => 'ADMIN',
        ]);

        $kejadian = Risiko::DAFTAR_KEJADIAN_RISIKO[9];
        $risiko = Risiko::factory()->create([
            'bidang_id' => $bidang->id,
            'sasaran' => 'Pengelolaan keuangan yang akuntabel dan BMN produktif',
            'kejadian_risiko' => $kejadian,
            'level_kemungkinan' => 3,
            'level_dampak' => 4,
            'triwulan' => 3,
            'tahun' => 2026,
        ]);

        NilaiAwalRisiko::create([
            'tahun' => 2026,
            'kejadian_risiko' => $kejadian,
            'nilai_awal' => 18,
            'updated_by' => $admin->id,
        ]);

        $rencana = $risiko->rencana()->create([
            'user_id' => $admin->id,
            'deskripsi_rencana' => '<ol><li>Mengajukan SKPT ke Kantor Pertanahan</li><li>Menyampaikan surat peringatan pertama</li></ol>',
            'status_verifikasi' => 'approved',
        ]);

        $rencana->progres()->create([
            'user_id' => $admin->id,
            'deskripsi_progres' => '<p>Melaksanakan One on One Meeting dengan penghuni rumah dinas.</p>',
            'bulan' => 9,
            'tahun' => 2026,
            'status_verifikasi' => 'approved',
        ]);

        $risiko->rekomendasiRisiko()->create([
            'triwulan' => 4,
            'tahun' => 2026,
            'deskripsi_rekomendasi' => 'Mempertahankan pengawasan dan tindak lanjut penertiban.',
            'rekomendasi_level_kemungkinan' => 3,
            'rekomendasi_level_dampak' => 4,
        ]);

        $response = $this->actingAs($admin)->get(route('dashboard.export-pptx', [
            'tahun' => 2026,
            'bulan' => 10,
        ]));

        $response
            ->assertOk()
            ->assertHeader(
                'Content-Type',
                'application/vnd.openxmlformats-officedocument.presentationml.presentation'
            )
            ->assertDownload('rapat-upr-kanwil-2026-bulan-10.pptx');

        // File .pptx adalah arsip ZIP OpenXML yang diawali signature "PK"
        $this->assertStringStartsWith('PK', $response->getFile()->getContent());
    }

    public function test_non_admin_cannot_download_rapat_upr_pptx(): void
    {
        $bidang = Bidang::create(['kode' => 'SKKI', 'nama' => 'SKKI']);
        $skki = User::create([
            'name' => 'SKKI User',
            'username' => 'skki-pptx',
            'email' => 'skki-pptx@example.test',
            'password' => 'password',
            'role' => 'SKKI',
            'bidang_id' => $bidang->id,
        ]);

        $this->actingAs($skki)
            ->get(route('dashboard.export-pptx', ['tahun' => 2026]))
            ->assertForbidden();
    }

    public function test_guest_is_redirected_to_login_before_exporting_pptx(): void
    {
        $this->get(route('dashboard.export-pptx'))
            ->assertRedirect(route('login'));
    }

    public function test_pptx_export_defaults_to_system_quarter_and_supports_optional_quarter_filter(): void
    {
        $this->travelTo('2026-12-02 10:00:00'); // Triwulan IV

        $bidang = Bidang::create(['kode' => 'UMUM', 'nama' => 'Umum']);
        $admin = User::create([
            'name' => 'Admin Quarter',
            'username' => 'admin-quarter-pptx',
            'email' => 'admin-quarter-pptx@example.test',
            'password' => 'password',
            'role' => 'ADMIN',
        ]);

        Risiko::factory()->create([
            'bidang_id' => $bidang->id,
            'sasaran' => 'Sasaran Triwulan Tiga Unik',
            'kejadian_risiko' => Risiko::DAFTAR_KEJADIAN_RISIKO[9],
            'level_kemungkinan' => 2,
            'level_dampak' => 3,
            'triwulan' => 3,
            'tahun' => 2026,
        ]);

        Risiko::factory()->create([
            'bidang_id' => $bidang->id,
            'sasaran' => 'Sasaran Triwulan Empat Unik',
            'kejadian_risiko' => Risiko::DAFTAR_KEJADIAN_RISIKO[9],
            'level_kemungkinan' => 3,
            'level_dampak' => 5,
            'triwulan' => 4,
            'tahun' => 2026,
        ]);

        // 1. Default export (tanpa parameter triwulan/bulan) -> hanya mengekspor TW 4 (waktu sistem)
        $defaultResponse = $this->actingAs($admin)->get(route('dashboard.export-pptx', [
            'tahun' => 2026,
        ]))->assertOk();

        $defaultText = $this->extractPptxText($defaultResponse->getFile()->getPathname());
        $this->assertStringContainsString('Sasaran Triwulan Empat Unik', $defaultText);
        $this->assertStringNotContainsString('Sasaran Triwulan Tiga Unik', $defaultText);

        // 2. Optional choice triwulan=3 -> hanya mengekspor TW 3
        $q3Response = $this->actingAs($admin)->get(route('dashboard.export-pptx', [
            'tahun' => 2026,
            'triwulan' => 3,
        ]))->assertOk();

        $q3Text = $this->extractPptxText($q3Response->getFile()->getPathname());
        $this->assertStringContainsString('Sasaran Triwulan Tiga Unik', $q3Text);
        $this->assertStringNotContainsString('Sasaran Triwulan Empat Unik', $q3Text);
    }

    public function test_recommendation_quarter_rolls_over_from_q4_to_q1_next_year_in_detail_and_pptx(): void
    {
        $this->travelTo('2026-12-02 10:00:00');
        $bidang = Bidang::create(['kode' => 'PPA_I', 'nama' => 'PPA I']);
        $admin = User::create([
            'name' => 'Admin Rollover',
            'username' => 'admin-rollover',
            'email' => 'admin-rollover@example.test',
            'password' => 'password',
            'role' => 'ADMIN',
        ]);

        // Risiko TW 4 / 2026 -> otomatis meminta & mengekspor rekomendasi TW 1 / 2027
        $risikoQ4 = Risiko::factory()->create([
            'bidang_id' => $bidang->id,
            'sasaran' => 'Penganggaran dan belanja yang berkualitas',
            'kejadian_risiko' => Risiko::DAFTAR_KEJADIAN_RISIKO[1],
            'level_kemungkinan' => 3,
            'level_dampak' => 4,
            'triwulan' => 4,
            'tahun' => 2026,
        ]);
        $risikoQ4->rekomendasiRisiko()->create([
            'triwulan' => 1,
            'tahun' => 2027,
            'deskripsi_rekomendasi' => 'Rekomendasi lintas tahun Triwulan I 2027.',
            'rekomendasi_level_kemungkinan' => 2,
            'rekomendasi_level_dampak' => 4,
        ]);

        $this->actingAs($admin)
            ->get(route('risiko.show', $risikoQ4))
            ->assertOk()
            ->assertSee('name="triwulan"', false)
            ->assertSee('value="2027"', false);

        $pptxQ4 = $this->actingAs($admin)->get(route('dashboard.export-pptx', [
            'tahun' => 2026,
            'triwulan' => 4,
        ]))->assertOk();

        $textQ4 = $this->extractPptxText($pptxQ4->getFile()->getPathname());
        $this->assertStringContainsString('REKOMENDASI BESARAN RISIKO TRIWULAN I 2027', $textQ4);
        $this->assertStringContainsString('Rekomendasi lintas tahun Triwulan I 2027.', $textQ4);

        // Risiko TW 1 / 2027 -> otomatis meminta & mengekspor rekomendasi TW 2 / 2027
        $risikoQ1 = Risiko::factory()->create([
            'bidang_id' => $bidang->id,
            'sasaran' => 'Penganggaran dan belanja yang berkualitas',
            'kejadian_risiko' => Risiko::DAFTAR_KEJADIAN_RISIKO[1],
            'level_kemungkinan' => 2,
            'level_dampak' => 4,
            'triwulan' => 1,
            'tahun' => 2027,
        ]);

        $this->actingAs($admin)
            ->get(route('risiko.show', $risikoQ1))
            ->assertOk()
            ->assertSee('name="triwulan"', false)
            ->assertSee('value="2027"', false);

        $pptxQ1 = $this->actingAs($admin)->get(route('dashboard.export-pptx', [
            'tahun' => 2027,
            'triwulan' => 1,
        ]))->assertOk();

        $textQ1 = $this->extractPptxText($pptxQ1->getFile()->getPathname());
        $this->assertStringContainsString('REKOMENDASI BESARAN RISIKO TRIWULAN II 2027', $textQ1);
    }


    public function test_february_pptx_export_syncs_triwulan_ii_and_flexible_admin_recommendations(): void
    {
        $bidang = Bidang::create(['kode' => 'PPA_I', 'nama' => 'PPA I']);
        $admin = User::create([
            'name' => 'Admin Feb PPTX',
            'username' => 'admin-feb-pptx',
            'email' => 'admin-feb-pptx@example.test',
            'password' => 'password',
            'role' => 'ADMIN',
        ]);

        $risiko = Risiko::factory()->create([
            'bidang_id' => $bidang->id,
            'sasaran' => 'Penganggaran berkualitas Februari',
            'kejadian_risiko' => Risiko::DAFTAR_KEJADIAN_RISIKO[1],
            'level_kemungkinan' => 4,
            'level_dampak' => 4,
            'triwulan' => 1,
            'tahun' => 2026,
            'is_aktif' => true,
        ]);

        // Admin mengisi rekomendasi untuk Triwulan II 2026
        $risiko->rekomendasiRisiko()->create([
            'triwulan' => 2,
            'tahun' => 2026,
            'deskripsi_rekomendasi' => 'Monitoring RPD satker untuk Triwulan II 2026.',
            'rekomendasi_level_kemungkinan' => 3,
            'rekomendasi_level_dampak' => 4,
        ]);

        // Export PPT bulan Februari (bulan = 2 -> Triwulan I) otomatis sinkron dengan rekomendasi Triwulan II 2026
        $pptxFeb = $this->actingAs($admin)->get(route('dashboard.export-pptx', [
            'tahun' => 2026,
            'bulan' => 2,
        ]))->assertOk();

        $textFeb = $this->extractPptxText($pptxFeb->getFile()->getPathname());
        $this->assertStringContainsString('REKOMENDASI BESARAN RISIKO TRIWULAN II 2026', $textFeb);
        $this->assertStringContainsString('Monitoring RPD satker untuk Triwulan II 2026.', $textFeb);
    }


    public function test_pptx_export_only_includes_approved_progress_within_selected_quarter(): void
    {
        $bidang = Bidang::create(['kode' => 'PPA_I', 'nama' => 'PPA I']);
        $admin = User::create([
            'name' => 'Admin Q Progress',
            'username' => 'admin-q-prog',
            'email' => 'admin-q-prog@example.test',
            'password' => 'password',
            'role' => 'ADMIN',
        ]);

        $risiko = Risiko::factory()->create([
            'bidang_id' => $bidang->id,
            'sasaran' => 'Penganggaran berkualitas',
            'kejadian_risiko' => Risiko::DAFTAR_KEJADIAN_RISIKO[1],
            'level_kemungkinan' => 4,
            'level_dampak' => 4,
            'triwulan' => 2,
            'tahun' => 2026,
            'is_aktif' => true,
        ]);

        $rencana = $risiko->rencana()->create([
            'user_id' => $admin->id,
            'deskripsi_rencana' => '<p>Rencana mitigasi utama</p>',
            'status_verifikasi' => 'approved',
        ]);

        // Progres Q1 (Maret) -> TIDAK boleh muncul saat export bulan Mei (Q2)
        $rencana->progres()->create([
            'user_id' => $admin->id,
            'deskripsi_progres' => '<p>Progres Maret Q1 Lama</p>',
            'bulan' => 3,
            'tahun' => 2026,
            'status_verifikasi' => 'approved',
        ]);

        // Progres Q2 (April, Mei, Juni) -> HARUS muncul saat export bulan Mei (akumulasi awal s.d. akhir TW II)
        $rencana->progres()->create([
            'user_id' => $admin->id,
            'deskripsi_progres' => '<p>Progres April Awal TW2</p>',
            'bulan' => 4,
            'tahun' => 2026,
            'status_verifikasi' => 'approved',
        ]);
        $rencana->progres()->create([
            'user_id' => $admin->id,
            'deskripsi_progres' => '<p>Progres Mei Tengah TW2</p>',
            'bulan' => 5,
            'tahun' => 2026,
            'status_verifikasi' => 'approved',
        ]);
        $rencana->progres()->create([
            'user_id' => $admin->id,
            'deskripsi_progres' => '<p>Progres Juni Akhir TW2</p>',
            'bulan' => 6,
            'tahun' => 2026,
            'status_verifikasi' => 'approved',
        ]);

        // Progres Q3 (Juli) -> TIDAK boleh muncul saat export bulan Mei (Q2)
        $rencana->progres()->create([
            'user_id' => $admin->id,
            'deskripsi_progres' => '<p>Progres Juli Q3 Berikutnya</p>',
            'bulan' => 7,
            'tahun' => 2026,
            'status_verifikasi' => 'approved',
        ]);

        $pptxMei = $this->actingAs($admin)->get(route('dashboard.export-pptx', [
            'tahun' => 2026,
            'bulan' => 5,
        ]))->assertOk();

        $textMei = $this->extractPptxText($pptxMei->getFile()->getPathname());
        $this->assertStringContainsString('Progres April Awal TW2', $textMei);
        $this->assertStringContainsString('Progres Mei Tengah TW2', $textMei);
        $this->assertStringContainsString('Progres Juni Akhir TW2', $textMei);
        $this->assertStringNotContainsString('Progres Maret Q1 Lama', $textMei);
        $this->assertStringNotContainsString('Progres Juli Q3 Berikutnya', $textMei);
    }

    private function extractPptxText(string $path): string
    {
        $zip = new \ZipArchive();
        $this->assertTrue($zip->open($path) === true);
        $text = '';
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $name = $zip->getNameIndex($i);
            if (is_string($name) && str_starts_with($name, 'ppt/slides/slide') && str_ends_with($name, '.xml')) {
                $xml = $zip->getFromIndex($i);
                if (is_string($xml) && preg_match_all('/<a:t[^>]*>(.*?)<\/a:t>/s', $xml, $matches)) {
                    foreach ($matches[1] as $run) {
                        $text .= ' '.str_replace(['<![CDATA[', ']]>'], '', $run);
                    }
                }
            }
        }
        $zip->close();

        return $text;
    }
}
