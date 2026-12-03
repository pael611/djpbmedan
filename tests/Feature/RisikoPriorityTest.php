<?php

namespace Tests\Feature;

use App\Models\Bidang;
use App\Models\Risiko;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Barryvdh\DomPDF\PDF as DomPdfDocument;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Response;
use Tests\TestCase;

class RisikoPriorityTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_risk_form_persists_priority_and_area_dampak_attributes(): void
    {
        $bidang = Bidang::create(['kode' => 'PPA_I', 'nama' => 'PPA I']);
        $admin = User::create([
            'name' => 'Admin',
            'username' => 'admin-form-priority',
            'email' => 'admin-form-priority@example.test',
            'password' => 'password',
            'role' => 'ADMIN',
        ]);

        $response = $this->actingAs($admin)->post(route('risiko.store'), [
            'bidang_id' => $bidang->id,
            'sasaran' => 'Dukungan manajemen yang efektif',
            'kejadian_risiko' => Risiko::DAFTAR_KEJADIAN_RISIKO[2],
            'jenis_risiko' => 'downside',
            'level_kemungkinan' => 3,
            'level_dampak' => 4,
            'triwulan' => 1,
            'tahun' => 2026,
            'kategori_risiko' => 'Kepatuhan',
            'bobot_area_dampak' => 5,
            'urutan_judgement' => 2,
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('risiko', [
            'bidang_id' => $bidang->id,
            'kategori_risiko' => 'Kepatuhan',
            'bobot_area_dampak' => 5,
            'area_dampak' => Risiko::AREA_DAMPAK[5],
            'urutan_judgement' => 2,
        ]);
    }

    public function test_invalid_priority_attributes_are_rejected(): void
    {
        $bidang = Bidang::create(['kode' => 'PPA_I', 'nama' => 'PPA I']);
        $admin = User::create([
            'name' => 'Admin',
            'username' => 'admin-invalid-priority',
            'email' => 'admin-invalid-priority@example.test',
            'password' => 'password',
            'role' => 'ADMIN',
        ]);

        $this->actingAs($admin)
            ->from(route('risiko.create'))
            ->post(route('risiko.store'), [
                'bidang_id' => $bidang->id,
                'sasaran' => 'Meningkatkan kepatuhan',
                'kejadian_risiko' => Risiko::DAFTAR_KEJADIAN_RISIKO[2],
                'jenis_risiko' => 'downside',
                'level_kemungkinan' => 3,
                'level_dampak' => 4,
                'triwulan' => 1,
                'tahun' => 2026,
                'kategori_risiko' => 'Lainnya',
                'bobot_area_dampak' => 8,
            ])
            ->assertSessionHasErrors(['kategori_risiko', 'bobot_area_dampak']);

        $this->assertDatabaseCount('risiko', 0);
    }

    public function test_report_orders_equal_scores_by_kmk_area_dampak_then_category_then_judgement(): void
    {
        $bidang = Bidang::create(['kode' => 'A', 'nama' => 'Bidang A']);
        $admin = User::create([
            'name' => 'Admin',
            'username' => 'admin-priority',
            'email' => 'admin-priority@example.test',
            'password' => 'password',
            'role' => 'ADMIN',
        ]);
        $this->createPrioritizedRisks($bidang);

        $this->actingAs($admin)
            ->get(route('risiko.laporan', ['tahun' => 2026]))
            ->assertOk()
            ->assertSeeInOrder([
                'Prioritas area satu kebijakan judgement satu',
                'Prioritas area satu kebijakan judgement dua',
                'Prioritas area satu reputasi',
                'Prioritas area dua kebijakan',
            ]);
    }

    public function test_pdf_report_orders_equal_scores_by_kmk_priority_rules(): void
    {
        $bidang = Bidang::create(['kode' => 'A', 'nama' => 'Bidang A']);
        $admin = User::create([
            'name' => 'Admin',
            'username' => 'admin-pdf-priority',
            'email' => 'admin-pdf-priority@example.test',
            'password' => 'password',
            'role' => 'ADMIN',
        ]);
        $this->createPrioritizedRisks($bidang);

        $document = \Mockery::mock(DomPdfDocument::class);
        $document->shouldReceive('setPaper')->once()->with('a4', 'landscape')->andReturnSelf();
        $document->shouldReceive('download')->once()->andReturn(new Response('%PDF-test'));
        Pdf::shouldReceive('loadView')
            ->once()
            ->withArgs(function (string $view, array $data): bool {
                $this->assertSame('exports.risiko_pdf', $view);
                $this->assertSame([
                    'Prioritas area satu kebijakan judgement satu',
                    'Prioritas area satu kebijakan judgement dua',
                    'Prioritas area satu reputasi',
                    'Prioritas area dua kebijakan',
                ], array_map(
                    fn (array $report): string => $report['risiko']->kejadian_risiko,
                    $data['reports']
                ));

                return true;
            })
            ->andReturn($document);

        $this->actingAs($admin)
            ->get(route('risiko.export-pdf', [
                'bidang' => 'A',
                'bulan_aktual' => 'September',
                'tahun_aktual' => 2026,
                'triwulan_rekomendasi' => 'IV',
                'tahun_rekomendasi' => 2026,
            ]))
            ->assertOk();
    }

    /**
     * @return array<int, Risiko>
     */
    private function createPrioritizedRisks(Bidang $bidang): array
    {
        $areaDua = $bidang->risiko()->create([
            'sasaran' => 'Sasaran area dua',
            'kejadian_risiko' => 'Prioritas area dua kebijakan',
            'level_kemungkinan' => 4,
            'level_dampak' => 4,
            'triwulan' => 4,
            'tahun' => 2026,
            'kategori_risiko' => 'Kebijakan',
            'bobot_area_dampak' => 2,
        ]);
        $areaSatuReputasi = $bidang->risiko()->create([
            'sasaran' => 'Sasaran area satu reputasi',
            'kejadian_risiko' => 'Prioritas area satu reputasi',
            'level_kemungkinan' => 4,
            'level_dampak' => 4,
            'triwulan' => 4,
            'tahun' => 2026,
            'kategori_risiko' => 'Reputasi',
            'bobot_area_dampak' => 1,
        ]);
        $judgementDua = $bidang->risiko()->create([
            'sasaran' => 'Sasaran judgement dua',
            'kejadian_risiko' => 'Prioritas area satu kebijakan judgement dua',
            'level_kemungkinan' => 4,
            'level_dampak' => 4,
            'triwulan' => 4,
            'tahun' => 2026,
            'kategori_risiko' => 'Kebijakan',
            'bobot_area_dampak' => 1,
            'urutan_judgement' => 2,
        ]);
        $judgementSatu = $bidang->risiko()->create([
            'sasaran' => 'Sasaran judgement satu',
            'kejadian_risiko' => 'Prioritas area satu kebijakan judgement satu',
            'level_kemungkinan' => 4,
            'level_dampak' => 4,
            'triwulan' => 4,
            'tahun' => 2026,
            'kategori_risiko' => 'Kebijakan',
            'bobot_area_dampak' => 1,
            'urutan_judgement' => 1,
        ]);

        return [$areaDua, $areaSatuReputasi, $judgementDua, $judgementSatu];
    }
}
