<?php

namespace Tests\Feature;

use App\Models\Bidang;
use App\Models\IndikatorRisiko;
use App\Models\RencanaMitigasi;
use App\Models\FormulirMitigasi;
use App\Models\Risiko;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AnnualRiskSetupAndAssignmentTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_new_risk_event_with_previous_year_score_and_inline_iru(): void
    {
        $bidang = Bidang::create(['kode' => 'PPA_I', 'nama' => 'PPA I']);
        $admin = User::create([
            'name' => 'Admin',
            'username' => 'admin-annual',
            'email' => 'admin-annual@example.test',
            'password' => 'password',
            'role' => 'ADMIN',
        ]);

        $this->actingAs($admin)->post(route('risiko.store'), [
            'kejadian_risiko' => 'Keterlambatan rekonsiliasi data SPAN baru 2027',
            'bidang_id' => $bidang->id,
            'sasaran' => 'Pelaksanaan anggaran yang akuntabel',
            'jenis_risiko' => 'downside',
            'level_kemungkinan' => 3,
            'level_dampak' => 4,
            'tahun' => 2027,
            'is_aktif' => 1,
            'bobot_area_dampak' => 1,
            'kategori_risiko' => 'Operasional',
            'urutan_judgement' => 1,
            'nilai_tahun_sebelumnya' => 16,
            'iru_nama_indikator' => 'Jumlah satker terlambat rekonsiliasi SPAN',
            'iru_satuan' => 'satker',
            'iru_polarisasi' => 'minimize',
            'iru_batas_aman' => 2,
            'iru_batas_atas' => 5,
        ])->assertRedirect();

        $risiko = Risiko::where('kejadian_risiko', 'Keterlambatan rekonsiliasi data SPAN baru 2027')->firstOrFail();
        $this->assertSame(18, (int) $risiko->besaran_risiko);
        $this->assertSame(16, (int) $risiko->nilai_tahun_sebelumnya);
        $this->assertTrue($risiko->is_aktif);
        $this->assertDatabaseHas('indikator_risiko', [
            'risiko_id' => $risiko->id,
            'nama_indikator' => 'Jumlah satker terlambat rekonsiliasi SPAN',
            'polarisasi' => 'minimize',
            'periode_pemantauan' => 'bulanan',
        ]);
    }

    public function test_admin_can_apply_previous_year_risks_with_iru_and_assign_bidang(): void
    {
        $ppa1 = Bidang::create(['kode' => 'PPA_I', 'nama' => 'PPA I']);
        $papk = Bidang::create(['kode' => 'PAPK', 'nama' => 'PAPK']);
        $admin = User::create([
            'name' => 'Admin',
            'username' => 'admin-apply',
            'email' => 'admin-apply@example.test',
            'password' => 'password',
            'role' => 'ADMIN',
        ]);

        $lama = Risiko::create([
            'bidang_id' => $ppa1->id,
            'sasaran' => 'Penganggaran berkualitas',
            'kejadian_risiko' => Risiko::DAFTAR_KEJADIAN_RISIKO[1],
            'jenis_risiko' => 'downside',
            'level_kemungkinan' => 4,
            'level_dampak' => 4,
            'triwulan' => 1,
            'tahun' => 2026,
            'kategori_risiko' => 'Operasional',
            'bobot_area_dampak' => 7,
        ]);

        IndikatorRisiko::create([
            'risiko_id' => $lama->id,
            'nama_indikator' => 'Persentase revisi DIPA tepat waktu',
            'satuan' => '%',
            'polarisasi' => 'maximize',
            'batas_aman' => 100,
            'batas_bawah' => 98,
            'periode_pemantauan' => 'bulanan',
        ]);

        // Terapkan ke tahun 2027 dan assign ke PAPK
        $this->actingAs($admin)->post(route('risiko.penetapan.apply'), [
            'tahun_target' => 2027,
            'sumber_ids' => [$lama->id],
            'bidang_override' => [$lama->id => $papk->id],
        ])->assertRedirect(route('risiko.penetapan', ['tahun' => 2027]));

        $baru = Risiko::where('tahun', 2027)->where('kejadian_risiko', Risiko::DAFTAR_KEJADIAN_RISIKO[1])->firstOrFail();
        $this->assertSame($papk->id, (int) $baru->bidang_id);
        $this->assertSame(19, (int) $baru->nilai_tahun_sebelumnya);
        $this->assertSame(1, $baru->indikatorIru()->count());
    }

    public function test_admin_cannot_activate_risk_without_iru_on_penetapan(): void
    {
        $bidang = Bidang::create(['kode' => 'UMUM', 'nama' => 'Umum']);
        $admin = User::create([
            'name' => 'Admin',
            'username' => 'admin-no-iru',
            'email' => 'admin-no-iru@example.test',
            'password' => 'password',
            'role' => 'ADMIN',
        ]);

        $risiko = Risiko::create([
            'bidang_id' => $bidang->id,
            'sasaran' => 'Pengelolaan BMN',
            'kejadian_risiko' => 'Risiko baru tanpa IRU',
            'level_kemungkinan' => 3,
            'level_dampak' => 3,
            'tahun' => 2026,
            'is_aktif' => false,
        ]);

        $this->actingAs($admin)->put(route('risiko.penetapan.assign', $risiko), [
            'bidang_id' => $bidang->id,
            'is_aktif' => 1,
        ])->assertSessionHas('error');

        $this->assertFalse($risiko->fresh()->is_aktif);
    }

    public function test_pic_can_add_multiple_numbered_mitigation_plans_and_attach_monthly_progress_per_plan(): void
    {
        Storage::fake('local');

        $bidang = Bidang::create(['kode' => 'PPA_I', 'nama' => 'PPA I']);
        $pic = User::create([
            'name' => 'PIC PPA I',
            'username' => 'pic-multi-plan',
            'email' => 'pic-multi-plan@example.test',
            'password' => 'password',
            'role' => 'PPA_I',
            'bidang_id' => $bidang->id,
        ]);

        $risiko = Risiko::create([
            'bidang_id' => $bidang->id,
            'sasaran' => 'Penganggaran berkualitas',
            'kejadian_risiko' => Risiko::DAFTAR_KEJADIAN_RISIKO[1],
            'level_kemungkinan' => 4,
            'level_dampak' => 4,
            'tahun' => 2026,
            'is_aktif' => true,
        ]);

        // Tambah 2 rencana sekaligus tanpa bukti
        FormulirMitigasi::updateOrCreate(['risiko_id' => $risiko->id], [
            'opsi_mitigasi' => 'Mengurangi KEMUNGKINAN Terjadinya Risiko',
            'rencana_aksi' => 'Aksi 1',
            'output' => 'Laporan kegiatan',
            'target' => '100%',
            'status_verifikasi' => 'approved',
        ]);
        $this->actingAs($pic)->post(route('rencana.store', $risiko), [
            'rencana_items' => [
                '<p>Langkah mitigasi pertama</p>',
                '<p>Langkah mitigasi kedua</p>',
            ],
        ])->assertRedirect();

        $rencanaList = $risiko->rencana()->orderBy('nomor_rencana')->get();
        $this->assertCount(2, $rencanaList);
        $this->assertSame(1, (int) $rencanaList[0]->nomor_rencana);
        $this->assertSame(2, (int) $rencanaList[1]->nomor_rencana);

        // Input progres bulanan + bukti pada Rencana #1
        FormulirMitigasi::updateOrCreate(['risiko_id' => $risiko->id], ['opsi_mitigasi' => 'Mengurangi KEMUNGKINAN Terjadinya Risiko', 'rencana_aksi' => 'Aksi 1',
            'output' => 'Laporan kegiatan',
            'target' => '100%', 'status_verifikasi' => 'approved']);

        $this->actingAs($pic)->post(route('progres.store', $rencanaList[0]), [
            'bulan' => 4,
            'tahun' => 2026,
            'deskripsi_progres' => '<p>Pelaksanaan surat edaran April</p>',
            'bukti_mitigasi' => UploadedFile::fake()->create('bukti-april.pdf', 30, 'application/pdf'),
        ])->assertRedirect();

        $this->assertDatabaseHas('progres_mitigasi', [
            'rencana_id' => $rencanaList[0]->id,
            'bulan' => 4,
            'tahun' => 2026,
            'status_verifikasi' => 'pending_kabid',
        ]);

        // Bidang dashboard menampilkan tabel terpisah per tahun
        $this->actingAs($pic)->get(route('dashboard.bidang', ['tahun' => 2026]))
            ->assertOk()
            ->assertSee('Tahun 2026')
            ->assertSee('Jan')
            ->assertSee('Des');
    }

    public function test_progres_batch_only_stores_filled_plans_and_skips_empty_ones(): void
    {
        Storage::fake('local');

        $bidang = Bidang::create(['kode' => 'PPA_I', 'nama' => 'Bidang PPA I']);
        $pic = User::create([
            'name' => 'PIC PPA I',
            'username' => 'pic-batch-test',
            'email' => 'pic-batch@example.test',
            'password' => 'password',
            'role' => 'PPA_I',
            'bidang_id' => $bidang->id,
        ]);

        $risiko = Risiko::create([
            'bidang_id' => $bidang->id,
            'sasaran' => 'Penganggaran berkualitas',
            'kejadian_risiko' => 'Risiko Uji Batch Progres',
            'jenis_risiko' => 'downside',
            'level_kemungkinan' => 3,
            'level_dampak' => 4,
            'triwulan' => 2,
            'tahun' => 2026,
            'is_aktif' => true,
        ]);

        $r1 = $risiko->rencana()->create(['nomor_rencana' => 1, 'deskripsi_rencana' => '<p>Rencana Satu</p>']);
        $r2 = $risiko->rencana()->create(['nomor_rencana' => 2, 'deskripsi_rencana' => '<p>Rencana Dua</p>']);

        $this->actingAs($pic)
            ->post(route('progres.store-batch', tap($risiko, fn ($r) => FormulirMitigasi::updateOrCreate(['risiko_id' => $r->id], ['opsi_mitigasi' => 'Mengurangi KEMUNGKINAN Terjadinya Risiko', 'rencana_aksi' => 'Aksi 1',
            'output' => 'Laporan kegiatan',
            'target' => '100%', 'status_verifikasi' => 'approved']))), [
                'bulan' => 5,
                'tahun' => 2026,
                'progres_items' => [
                    $r1->id => [
                        'deskripsi_progres' => '<p>Progres Mei untuk rencana 1</p>',
                        'bukti_mitigasi' => UploadedFile::fake()->create('bukti-mei.pdf', 100, 'application/pdf'),
                    ],
                    $r2->id => [
                        'deskripsi_progres' => '<p><br></p>',
                    ],
                ],
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->assertDatabaseCount('progres_mitigasi', 1);
        $this->assertDatabaseHas('progres_mitigasi', [
            'rencana_id' => $r1->id,
            'bulan' => 5,
            'tahun' => 2026,
        ]);
        $this->assertDatabaseMissing('progres_mitigasi', [
            'rencana_id' => $r2->id,
        ]);
    }

    public function test_progres_batch_supports_all_twelve_months_and_dashboard_derives_quarter_from_month(): void
    {
        Storage::fake('local');

        $bidang = Bidang::create(['kode' => 'SKKI', 'nama' => 'Bidang SKKI']);
        $admin = User::create([
            'name' => 'Admin Full Year',
            'username' => 'admin-fy-test',
            'email' => 'admin-fy@example.test',
            'password' => 'password',
            'role' => 'ADMIN',
        ]);

        $risiko = Risiko::create([
            'bidang_id' => $bidang->id,
            'sasaran' => 'Sasaran Tahunan',
            'kejadian_risiko' => 'Risiko Berlaku 1 Tahun Penuh',
            'jenis_risiko' => 'downside',
            'level_kemungkinan' => 3,
            'level_dampak' => 4,
            'triwulan' => 1,
            'tahun' => 2026,
            'is_aktif' => true,
        ]);

        $r1 = $risiko->rencana()->create(['nomor_rencana' => 1, 'deskripsi_rencana' => '<p>Rencana Tahunan</p>']);

        $this->actingAs($admin)
            ->post(route('progres.store-batch', tap($risiko, fn ($r) => FormulirMitigasi::updateOrCreate(['risiko_id' => $r->id], ['opsi_mitigasi' => 'Mengurangi KEMUNGKINAN Terjadinya Risiko', 'rencana_aksi' => 'Aksi 1',
            'output' => 'Laporan kegiatan',
            'target' => '100%', 'status_verifikasi' => 'approved']))), [
                'bulan' => 10,
                'tahun' => 2026,
                'progres_items' => [
                    $r1->id => [
                        'deskripsi_progres' => '<p>Progres Oktober (TW IV)</p>',
                        'bukti_mitigasi' => UploadedFile::fake()->create('bukti-okt.pdf', 100, 'application/pdf'),
                    ],
                ],
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('progres_mitigasi', [
            'rencana_id' => $r1->id,
            'bulan' => 10,
            'tahun' => 2026,
        ]);

        $this->actingAs($admin)
            ->get(route('dashboard.index', ['tahun' => 2026, 'bulan' => 10]))
            ->assertOk()
            ->assertSee('Triwulan IV (otomatis)');
    }

    public function test_deactivated_risks_are_excluded_from_dashboard_pptx_pdf_and_bidang(): void
    {
        $bidang = Bidang::create(['kode' => 'PPA1', 'nama' => 'Bidang PPA I']);
        $admin = User::create([
            'name' => 'Admin',
            'username' => 'admin-nonaktif-check',
            'email' => 'admin-nonaktif@example.test',
            'password' => 'password',
            'role' => 'ADMIN',
        ]);
        $pic = User::create([
            'name' => 'PIC PPA1',
            'username' => 'pic-nonaktif-check',
            'email' => 'pic-nonaktif@example.test',
            'password' => 'password',
            'role' => 'PPA_I',
            'bidang_id' => $bidang->id,
        ]);

        // Buat 5 risiko sumber tahun 2026 lengkap dengan IRU
        $sumberIds = [];
        foreach (range(1, 5) as $idx) {
            $r = Risiko::create([
                'bidang_id' => $bidang->id,
                'sasaran' => Risiko::SASARAN_PER_KEJADIAN[Risiko::DAFTAR_KEJADIAN_RISIKO[$idx]],
                'kejadian_risiko' => Risiko::DAFTAR_KEJADIAN_RISIKO[$idx],
                'jenis_risiko' => 'downside',
                'level_kemungkinan' => 3,
                'level_dampak' => 4,
                'triwulan' => 1,
                'tahun' => 2026,
                'is_aktif' => true,
            ]);
            IndikatorRisiko::create([
                'risiko_id' => $r->id,
                'nama_indikator' => "IRU Uji {$idx}",
                'satuan' => '%',
                'polarisasi' => 'minimize',
                'batas_aman' => 5,
                'batas_atas' => 10,
                'periode_pemantauan' => 'bulanan',
            ]);
            $sumberIds[] = $r->id;
        }

        // Terapkan 5 risiko ke tahun 2027 (otomatis aktif)
        $this->actingAs($admin)->post(route('risiko.penetapan.apply'), [
            'tahun_target' => 2027,
            'sumber_ids' => $sumberIds,
        ])->assertRedirect();

        $risiko2027 = Risiko::where('tahun', 2027)->get();
        $this->assertCount(5, $risiko2027);

        // Nonaktifkan seluruh 5 risiko 2027 lewat menu Penetapan
        foreach ($risiko2027 as $r2027) {
            $this->actingAs($admin)->put(route('risiko.penetapan.assign', $r2027), [
                'bidang_id' => $bidang->id,
                'is_aktif' => 0,
            ])->assertRedirect();
        }

        // 1. Master Dashboard 2027 tidak boleh menampilkan risiko nonaktif ataupun 10 risiko default
        $dashResponse = $this->actingAs($admin)->get(route('dashboard.index', ['tahun' => 2027]))->assertOk();
        $dashResponse->assertSee('Belum ada kejadian risiko aktif pada tahun 2027.');
        $dashKejadian = $dashResponse->viewData('daftarKejadian');
        $this->assertSame([], $dashKejadian);

        // 2. Export PPTX 2027 tidak boleh menyertakan 5 risiko nonaktif ataupun 10 risiko default
        $pptxResponse = $this->actingAs($admin)->get(route('dashboard.export-pptx', [
            'tahun' => 2027,
            'bulan' => 1,
        ]))->assertOk();

        $zip = new \ZipArchive();
        $this->assertTrue($zip->open($pptxResponse->getFile()->getPathname()) === true);
        $pptxText = '';
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $name = $zip->getNameIndex($i);
            if (is_string($name) && str_starts_with($name, 'ppt/slides/slide') && str_ends_with($name, '.xml')) {
                $xml = $zip->getFromIndex($i);
                if (is_string($xml) && preg_match_all('/<a:t[^>]*>(.*?)<\/a:t>/s', $xml, $matches)) {
                    foreach ($matches[1] as $run) {
                        $pptxText .= ' '.html_entity_decode(str_replace(['<![CDATA[', ']]>'], '', $run), ENT_QUOTES | ENT_XML1, 'UTF-8');
                    }
                }
            }
        }
        $zip->close();
        $this->assertStringContainsString('Belum ada kejadian risiko aktif pada tahun 2027.', $pptxText);
        $this->assertStringNotContainsString(Risiko::DAFTAR_KEJADIAN_RISIKO[1], $pptxText);
        $this->assertStringNotContainsString(Risiko::DAFTAR_KEJADIAN_RISIKO[10], $pptxText);

        // 3. Export PDF Profil Risiko 2027 tidak boleh menyertakan risiko nonaktif
        $pdfResponse = $this->actingAs($admin)->get(route('risiko.export-profil-pdf', ['tahun' => 2027]))->assertOk();
        $this->assertStringStartsWith('%PDF-', $pdfResponse->getContent());

        // 4. Portal Bidang (tahun 2027), daftar risiko, & detail risiko diblokir untuk risiko nonaktif
        $bidangResp = $this->actingAs($pic)->get(route('dashboard.bidang', ['tahun' => 2027]))->assertOk();
        $this->assertCount(0, $bidangResp->viewData('risiko'));
        $this->assertFalse($bidangResp->viewData('risikoPerTahun')->has(2027));
        $this->actingAs($pic)->get(route('risiko.index', ['tahun' => 2027]))
            ->assertOk()
            ->assertDontSee(Risiko::DAFTAR_KEJADIAN_RISIKO[1]);
        $this->actingAs($pic)->get(route('risiko.show', $risiko2027->first()))
            ->assertForbidden();
    }
}
