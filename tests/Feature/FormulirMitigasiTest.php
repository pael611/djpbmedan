<?php

namespace Tests\Feature;

use App\Models\Bidang;
use App\Models\FormulirMitigasi;
use App\Models\Risiko;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FormulirMitigasiTest extends TestCase
{
    use RefreshDatabase;

    public function test_bidang_fills_formulir_mitigasi_and_admin_can_reject_then_approve(): void
    {
        $bidangPpa1 = Bidang::create(['kode' => 'PPA_I', 'nama' => 'Bidang PPA I']);
        $bidangPapk = Bidang::create(['kode' => 'PAPK', 'nama' => 'Bidang PAPK']);

        $admin = User::create([
            'name' => 'Admin UPR',
            'username' => 'admin-fm',
            'email' => 'admin-fm@example.test',
            'password' => 'password',
            'role' => 'ADMIN',
        ]);
        $picPpa1 = User::create([
            'name' => 'PIC PPA I',
            'username' => 'pic-ppa1-fm',
            'email' => 'pic-ppa1-fm@example.test',
            'password' => 'password',
            'role' => 'PPA_I',
            'bidang_id' => $bidangPpa1->id,
        ]);

        $rPpa1 = Risiko::create([
            'kode_risiko' => '1.1',
            'bidang_id' => $bidangPpa1->id,
            'sasaran' => 'Penganggaran berkualitas',
            'kejadian_risiko' => 'Tingginya deviasi RPD',
            'jenis_risiko' => 'downside',
            'level_kemungkinan' => 4,
            'level_dampak' => 4,
            'triwulan' => 1,
            'tahun' => 2026,
            'is_aktif' => true,
        ]);

        $rPapk = Risiko::create([
            'kode_risiko' => '3.1',
            'bidang_id' => $bidangPapk->id,
            'sasaran' => 'Pelaksanaan anggaran optimal',
            'kejadian_risiko' => 'Anomali data LK BUN',
            'jenis_risiko' => 'downside',
            'level_kemungkinan' => 3,
            'level_dampak' => 4,
            'triwulan' => 1,
            'tahun' => 2026,
            'is_aktif' => true,
        ]);

        // PIC PPA I hanya melihat risiko bidangnya sendiri
        $this->actingAs($picPpa1)
            ->get(route('formulir-mitigasi.index', ['tahun' => 2026]))
            ->assertOk()
            ->assertSee('Tingginya deviasi RPD')
            ->assertDontSee('Anomali data LK BUN');

        // PIC PPA I tidak bisa mengisi formulir bidang lain
        $this->actingAs($picPpa1)
            ->post(route('formulir-mitigasi.upsert', $rPapk), [
                'opsi_mitigasi' => 'Mengurangi KEMUNGKINAN Terjadinya Risiko',
                'rencana_aksi' => 'Sosialisasi',
                'output' => 'Laporan kegiatan',
                'target' => '1',
            ])
            ->assertForbidden();

        // PIC PPA I mengisi formulir bidangnya (penanggung_jawab kosong -> otomatis diisi nama bidang)
        $this->actingAs($picPpa1)
            ->post(route('formulir-mitigasi.upsert', $rPpa1), [
                'opsi_mitigasi' => 'Mengurangi KEMUNGKINAN Terjadinya Risiko',
                'rencana_aksi' => '1. Membuat surat ke satker secara berkala.',
                'output' => 'Laporan kegiatan',
                'target' => '2',
                'kendala' => 'Jadwal padat',
                'sumber_daya' => 'SDM dan regulasi',
                'jadwal_implementasi' => 'Triwulanan',
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $fm = FormulirMitigasi::where('risiko_id', $rPpa1->id)->firstOrFail();
        $this->assertSame('pending_kabid', $fm->status_verifikasi);
        $this->assertSame('Bidang PPA I', $fm->penanggung_jawab);

        // Admin menolak tanpa alasan -> gagal validasi
        $this->actingAs($admin)
            ->post(route('formulir-mitigasi.verify', $fm), [
                'status_verifikasi' => 'rejected',
                'catatan_verifikasi' => '',
            ])
            ->assertSessionHasErrors('catatan_verifikasi');

        // Admin menolak dengan alasan wajib
        $this->actingAs($admin)
            ->post(route('formulir-mitigasi.verify', $fm), [
                'status_verifikasi' => 'rejected',
                'catatan_verifikasi' => 'Tambahkan poin monitoring berkala.',
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $fm->refresh();
        $this->assertSame('rejected', $fm->status_verifikasi);
        $this->assertSame('Tambahkan poin monitoring berkala.', $fm->catatan_verifikasi);

        // PIC melihat alasan penolakan lalu memperbaiki & kirim ulang
        $this->actingAs($picPpa1)
            ->get(route('formulir-mitigasi.index', ['tahun' => 2026]))
            ->assertOk()
            ->assertSee('Tambahkan poin monitoring berkala.');

        $this->actingAs($picPpa1)
            ->post(route('formulir-mitigasi.upsert', $rPpa1), [
                'opsi_mitigasi' => 'Mengurangi KEMUNGKINAN Terjadinya Risiko',
                'rencana_aksi' => "1. Membuat surat ke satker secara berkala.\n2. Melakukan monitoring berkala.",
                'output' => 'Laporan kegiatan',
                'target' => '2',
                'kendala' => 'Jadwal padat',
                'sumber_daya' => 'SDM dan regulasi',
                'jadwal_implementasi' => 'Triwulanan',
                'penanggung_jawab' => 'Bidang PPA I',
            ])
            ->assertRedirect();

        $this->assertSame('pending_kabid', $fm->fresh()->status_verifikasi);

        // Admin menyetujui (superaccess melompati Kabid wajib alasan tertulis)
        $this->actingAs($admin)
            ->post(route('formulir-mitigasi.verify', $fm), [
                'status_verifikasi' => 'approved',
                'catatan_verifikasi' => 'Disetujui langsung oleh Admin saat Kabid berhalangan.',
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->assertSame('approved', $fm->fresh()->status_verifikasi);
    }

    public function test_admin_has_full_fill_access_and_can_export_formulir_mitigasi_pdf(): void
    {
        $bidang = Bidang::create(['kode' => 'SKKI', 'nama' => 'Bidang SKKI']);
        $admin = User::create([
            'name' => 'Admin Full',
            'username' => 'admin-fm-pdf',
            'email' => 'admin-fm-pdf@example.test',
            'password' => 'password',
            'role' => 'ADMIN',
        ]);
        $pic = User::create([
            'name' => 'PIC SKKI',
            'username' => 'pic-fm-pdf',
            'email' => 'pic-fm-pdf@example.test',
            'password' => 'password',
            'role' => 'UMUM',
            'bidang_id' => $bidang->id,
        ]);

        $risiko = Risiko::create([
            'kode_risiko' => '6.4',
            'bidang_id' => $bidang->id,
            'sasaran' => 'Organisasi dan SDM agile',
            'kejadian_risiko' => 'Penyebaran Pesan Integritas pada Media Sosial Unit Kerja',
            'jenis_risiko' => 'upside',
            'level_kemungkinan' => 4,
            'level_dampak' => 4,
            'triwulan' => 1,
            'tahun' => 2026,
            'is_aktif' => true,
        ]);

        // Admin mengisi langsung -> otomatis approved
        $this->actingAs($admin)
            ->post(route('formulir-mitigasi.upsert', $risiko), [
                'opsi_mitigasi' => 'Eksploitasi Risiko',
                'rencana_aksi' => 'Melakukan posting penguatan integritas pada media sosial',
                'output' => 'Postingan di media sosial',
                'target' => '4',
                'kendala' => 'Jadwal tetap agar tidak terlupa',
                'sumber_daya' => 'SDM dan regulasi',
                'jadwal_implementasi' => 'Triwulanan',
                'penanggung_jawab' => 'Bidang SKKI dan Bagian Umum',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('formulir_mitigasi', [
            'risiko_id' => $risiko->id,
            'status_verifikasi' => 'approved',
            'penanggung_jawab' => 'Bidang SKKI dan Bagian Umum',
        ]);

        // PIC non-admin tidak bisa akses export PDF
        $this->actingAs($pic)
            ->get(route('formulir-mitigasi.export-pdf', ['tahun' => 2026]))
            ->assertForbidden();

        // Admin bisa export PDF
        $pdf = $this->actingAs($admin)
            ->get(route('formulir-mitigasi.export-pdf', ['tahun' => 2026]));
        $pdf->assertOk();
        $this->assertStringStartsWith('%PDF-', $pdf->getContent());
    }

    public function test_bidirectional_sync_between_formulir_mitigasi_and_rencana_mitigasi(): void
    {
        $bidang = Bidang::create(['kode' => 'PPA_I', 'nama' => 'Bidang PPA I']);
        $admin = User::create([
            'name' => 'Admin Sync FM',
            'username' => 'admin-sync-fm',
            'email' => 'admin-sync-fm@example.test',
            'password' => 'password',
            'role' => 'ADMIN',
        ]);
        $pic = User::create([
            'name' => 'PIC PPA I',
            'username' => 'pic-sync-fm',
            'email' => 'pic-sync-fm@example.test',
            'password' => 'password',
            'role' => 'PPA_I',
            'bidang_id' => $bidang->id,
        ]);

        $risiko = Risiko::create([
            'kode_risiko' => '1.1',
            'bidang_id' => $bidang->id,
            'sasaran' => 'Penganggaran berkualitas',
            'kejadian_risiko' => 'Tingginya deviasi RPD',
            'jenis_risiko' => 'downside',
            'level_kemungkinan' => 4,
            'level_dampak' => 4,
            'triwulan' => 1,
            'tahun' => 2026,
            'is_aktif' => true,
        ]);

        // 1. Bidang mengisi Formulir Mitigasi (2 poin) -> masih pending, belum masuk rencana_mitigasi
        $this->actingAs($pic)
            ->post(route('formulir-mitigasi.upsert', $risiko), [
                'opsi_mitigasi' => 'Mengurangi KEMUNGKINAN Terjadinya Risiko',
                'rencana_aksi' => "1. Membuat surat ke satker secara berkala.
2. Melakukan monitoring berkala terhadap satker.",
                'output' => 'Laporan kegiatan',
                'target' => '2',
                'kendala' => 'Jadwal padat',
                'sumber_daya' => 'SDM dan regulasi',
                'jadwal_implementasi' => 'Triwulanan',
            ])
            ->assertRedirect();

        $fm = FormulirMitigasi::where('risiko_id', $risiko->id)->firstOrFail();
        $this->assertSame(0, $risiko->rencana()->count());

        // 2. Admin approve Formulir Mitigasi (superaccess wajib alasan tertulis) -> 2 poin otomatis masuk ke rencana_mitigasi
        $this->actingAs($admin)
            ->post(route('formulir-mitigasi.verify', $fm), [
                'status_verifikasi' => 'approved',
                'catatan_verifikasi' => 'Superaccess approval untuk sinkronisasi awal rencana mitigasi.',
            ])
            ->assertRedirect();

        $this->assertSame(2, $risiko->rencana()->count());
        $this->assertDatabaseHas('rencana_mitigasi', [
            'risiko_id' => $risiko->id,
            'status_verifikasi' => 'approved',
        ]);

        // 3. Bidang menambah rencana mitigasi baru -> pending_kabid -> divalidasi Kabid -> final approval Admin -> sinkron ke Formulir Mitigasi
        $kabid = User::create([
            'name' => 'Kepala Bidang PPA I',
            'username' => 'kabid-sync-test',
            'email' => 'kabid-sync@example.test',
            'password' => 'password',
            'role' => 'KEPALA_BIDANG',
            'bidang_id' => $bidang->id,
        ]);

        $this->actingAs($pic)
            ->post(route('rencana.store', $risiko), [
                'deskripsi_rencana' => '<p>3. Menyampaikan broadcast kewajiban revisi ke satker.</p>',
            ])
            ->assertRedirect();

        $rencanaBaru = $risiko->rencana()->orderByDesc('id')->firstOrFail();
        $this->assertSame('pending_kabid', $rencanaBaru->status_verifikasi);

        $this->actingAs($kabid)
            ->post(route('rencana.verify', $rencanaBaru), ['status_verifikasi' => 'approved'])
            ->assertRedirect();
        $this->assertSame('pending', $rencanaBaru->fresh()->status_verifikasi);

        // 4. Admin melakukan Final Approval rencana baru -> otomatis sinkron ke Formulir Mitigasi tanpa duplikasi
        $this->actingAs($admin)
            ->post(route('rencana.verify', $rencanaBaru), ['status_verifikasi' => 'approved'])
            ->assertRedirect();

        $fm->refresh();
        $this->assertSame('approved', $fm->status_verifikasi);
        $this->assertStringContainsString('broadcast kewajiban revisi', $fm->rencana_aksi);
        $this->assertSame(3, $risiko->rencana()->count());
    }
}
