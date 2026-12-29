<?php

namespace Tests\Feature;

use App\Models\Bidang;
use App\Models\FormulirMitigasi;
use App\Models\PermintaanPersetujuan;
use App\Models\ProgresMitigasi;
use App\Models\RencanaMitigasi;
use App\Models\Risiko;
use App\Models\RiwayatPerubahan;
use App\Models\User;
use Database\Seeders\KepalaBidangSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class KepalaBidangGovernanceTest extends TestCase
{
    use RefreshDatabase;

    private function setupActors(): array
    {
        $bidangA = Bidang::create(['kode' => 'PPA_I', 'nama' => 'Bidang PPA I']);
        $bidangB = Bidang::create(['kode' => 'PAPK', 'nama' => 'Bidang PAPK']);

        $admin = User::create([
            'name' => 'Admin UPR',
            'username' => 'admin-gov',
            'email' => 'admin-gov@example.test',
            'password' => 'password',
            'role' => 'ADMIN',
        ]);

        $kabidA = User::create([
            'name' => 'Kepala Bidang PPA I',
            'username' => 'kabid_ppa_i',
            'email' => 'kabid-ppa1@example.test',
            'password' => 'password',
            'role' => 'KEPALA_BIDANG',
            'bidang_id' => $bidangA->id,
        ]);

        $kabidB = User::create([
            'name' => 'Kepala Bidang PAPK',
            'username' => 'kabid_papk',
            'email' => 'kabid-papk@example.test',
            'password' => 'password',
            'role' => 'KEPALA_BIDANG',
            'bidang_id' => $bidangB->id,
        ]);

        $picA = User::create([
            'name' => 'PIC PPA I',
            'username' => 'pic_ppa_i',
            'email' => 'pic-ppa1@example.test',
            'password' => 'password',
            'role' => 'PPA_I',
            'bidang_id' => $bidangA->id,
        ]);

        $risikoA = Risiko::create([
            'bidang_id' => $bidangA->id,
            'sasaran' => 'Sasaran Governance',
            'kejadian_risiko' => 'Risiko Uji Alur Kepala Bidang',
            'jenis_risiko' => 'downside',
            'kategori_risiko' => 'Operasional',
            'level_kemungkinan' => 3,
            'level_dampak' => 4,
            'tahun' => 2026,
            'triwulan' => 1,
            'is_aktif' => true,
        ]);

        return [$bidangA, $bidangB, $admin, $kabidA, $kabidB, $picA, $risikoA];
    }

    public function test_two_stage_governance_for_formulir_rencana_progres_and_plan_changes(): void
    {
        Storage::fake('local');
        [$bidangA, $bidangB, $admin, $kabidA, $kabidB, $picA, $risikoA] = $this->setupActors();

        // 1. PIC Bidang mengisi Formulir Mitigasi -> status pending_kabid
        $this->actingAs($picA)
            ->post(route('formulir-mitigasi.upsert', $risikoA), [
                'opsi_mitigasi' => 'Mengurangi KEMUNGKINAN Terjadinya Risiko',
                'rencana_aksi' => 'Sosialisasi berkala',
                'output' => 'Laporan Sosialisasi',
                'target' => '100%',
            ])
            ->assertRedirect();

        $formulir = FormulirMitigasi::where('risiko_id', $risikoA->id)->firstOrFail();
        $this->assertSame('pending_kabid', $formulir->status_verifikasi);

        // Kepala Bidang bidang lain (bidang B) dilarang memvalidasi bidang A (403)
        $this->actingAs($kabidB)
            ->post(route('formulir-mitigasi.verify', $formulir), [
                'status_verifikasi' => 'approved',
            ])
            ->assertForbidden();

        // Kepala Bidang A memvalidasi -> status naik ke pending (menunggu Admin)
        $this->actingAs($kabidA)
            ->post(route('formulir-mitigasi.verify', $formulir), [
                'status_verifikasi' => 'approved',
            ])
            ->assertRedirect();

        $formulir->refresh();
        $this->assertSame('pending', $formulir->status_verifikasi);
        $this->assertSame($kabidA->id, $formulir->disetujui_kabid_oleh);
        $this->assertNotNull($formulir->disetujui_kabid_pada);

        // Admin melakukan Final Approval Formulir Mitigasi -> approved
        $this->actingAs($admin)
            ->post(route('formulir-mitigasi.verify', $formulir), [
                'status_verifikasi' => 'approved',
            ])
            ->assertRedirect();

        $this->assertSame('approved', $formulir->fresh()->status_verifikasi);

        // 2. PIC Bidang menambah Rencana Mitigasi baru -> status pending_kabid
        $this->actingAs($picA)
            ->post(route('rencana.store', $risikoA), [
                'deskripsi_rencana' => '<p>Rencana tambahan oleh PIC</p>',
            ])
            ->assertRedirect();

        $rencanaBaru = RencanaMitigasi::where('risiko_id', $risikoA->id)
            ->orderByDesc('id')
            ->firstOrFail();
        $this->assertSame('pending_kabid', $rencanaBaru->status_verifikasi);

        // Admin tidak boleh melompati validasi Kepala Bidang pada Rencana Mitigasi (422)
        $this->actingAs($admin)
            ->post(route('rencana.verify', $rencanaBaru), [
                'status_verifikasi' => 'approved',
            ])
            ->assertStatus(422);

        // Kepala Bidang A memvalidasi Rencana -> pending
        $this->actingAs($kabidA)
            ->post(route('rencana.verify', $rencanaBaru), [
                'status_verifikasi' => 'approved',
            ])
            ->assertRedirect();
        $this->assertSame('pending', $rencanaBaru->fresh()->status_verifikasi);

        // Admin melakukan Final Approval Rencana -> approved
        $this->actingAs($admin)
            ->post(route('rencana.verify', $rencanaBaru), [
                'status_verifikasi' => 'approved',
            ])
            ->assertRedirect();
        $this->assertSame('approved', $rencanaBaru->fresh()->status_verifikasi);

        // 3. PIC Bidang mengajukan perubahan Rencana -> PermintaanPersetujuan berstatus pending_kabid
        $this->actingAs($picA)
            ->put(route('rencana.update', $rencanaBaru), [
                'deskripsi_rencana' => '<p>Rencana tambahan revisi PIC</p>',
            ])
            ->assertRedirect();

        $permintaan = PermintaanPersetujuan::where('subject_type', 'rencana')
            ->where('subject_id', $rencanaBaru->id)
            ->firstOrFail();
        $this->assertSame('pending_kabid', $permintaan->status);

        // Admin tidak boleh melompati validasi Kepala Bidang pada PermintaanPersetujuan
        $this->actingAs($admin)
            ->post(route('persetujuan.approve', $permintaan))
            ->assertSessionHasErrors('approval');

        // Kepala Bidang A memvalidasi -> status naik ke pending (rencana asli belum berubah)
        $this->actingAs($kabidA)
            ->post(route('persetujuan.approve', $permintaan))
            ->assertRedirect();
        $this->assertSame('pending', $permintaan->fresh()->status);
        $this->assertStringContainsString('Rencana tambahan oleh PIC', $rencanaBaru->fresh()->deskripsi_rencana);

        // Admin melakukan Final Approval -> perubahan resmi diterapkan
        $this->actingAs($admin)
            ->post(route('persetujuan.approve', $permintaan))
            ->assertRedirect();
        $this->assertSame('approved', $permintaan->fresh()->status);
        $this->assertStringContainsString('Rencana tambahan revisi PIC', $rencanaBaru->fresh()->deskripsi_rencana);

        // 4. PIC Bidang mengirim Progres Mitigasi Bulanan -> pending_kabid -> Kabid -> Admin Final
        $this->actingAs($picA)
            ->post(route('progres.store', $rencanaBaru), [
                'bulan' => 4,
                'tahun' => 2026,
                'deskripsi_progres' => '<p>Progres April 2026</p>',
                'bukti_mitigasi' => UploadedFile::fake()->create('bukti.pdf', 100, 'application/pdf'),
            ])
            ->assertRedirect();

        $progres = ProgresMitigasi::where('rencana_id', $rencanaBaru->id)->firstOrFail();
        $this->assertSame('pending_kabid', $progres->status_verifikasi);

        // Admin tidak boleh bypass Kepala Bidang pada Progres (422)
        $this->actingAs($admin)
            ->post(route('progres.verify', $progres), [
                'status_verifikasi' => 'approved',
            ])
            ->assertStatus(422);

        // Kepala Bidang A melihat antrean di /persetujuan dan memvalidasi Progres -> pending
        $this->actingAs($kabidA)
            ->get(route('persetujuan.index'))
            ->assertOk()
            ->assertSee('Validasi Kepala Bidang')
            ->assertSee('Progres April 2026');

        $this->actingAs($kabidA)
            ->post(route('progres.verify', $progres), [
                'status_verifikasi' => 'approved',
            ])
            ->assertRedirect();
        $this->assertSame('pending', $progres->fresh()->status_verifikasi);

        // Admin melakukan Final Approval Progres -> approved (resmi tercatat)
        $this->actingAs($admin)
            ->post(route('progres.verify', $progres), [
                'status_verifikasi' => 'approved',
            ])
            ->assertRedirect();
        $this->assertSame('approved', $progres->fresh()->status_verifikasi);
    }

    public function test_kabid_rejection_returns_to_pic_and_seeder_provisions_all_six_bidang(): void
    {
        Storage::fake('local');
        [$bidangA, $bidangB, $admin, $kabidA, $kabidB, $picA, $risikoA] = $this->setupActors();

        FormulirMitigasi::create([
            'risiko_id' => $risikoA->id,
            'opsi_mitigasi' => 'Mengurangi KEMUNGKINAN Terjadinya Risiko',
            'rencana_aksi' => 'Aksi 1',
            'output' => 'Output',
            'target' => '100%',
            'status_verifikasi' => 'approved',
        ]);
        $rencana = $risikoA->rencana()->create([
            'nomor_rencana' => 1,
            'deskripsi_rencana' => '<p>Rencana 1</p>',
            'status_verifikasi' => 'approved',
        ]);

        $this->actingAs($picA)
            ->post(route('progres.store', $rencana), [
                'bulan' => 5,
                'tahun' => 2026,
                'deskripsi_progres' => '<p>Progres Mei kurang lengkap</p>',
                'bukti_mitigasi' => UploadedFile::fake()->create('bukti.pdf', 100, 'application/pdf'),
            ])
            ->assertRedirect();

        $progres = ProgresMitigasi::firstOrFail();
        $this->assertSame('pending_kabid', $progres->status_verifikasi);

        // Kepala Bidang menolak dengan alasan wajib -> rejected
        $this->actingAs($kabidA)
            ->post(route('progres.verify', $progres), [
                'status_verifikasi' => 'rejected',
                'catatan_verifikasi' => 'Lampirkan daftar hadir peserta',
            ])
            ->assertRedirect();

        $progres->refresh();
        $this->assertSame('rejected', $progres->status_verifikasi);
        $this->assertSame('Lampirkan daftar hadir peserta', $progres->catatan_verifikasi);

        // PIC mengajukan ulang -> kembali ke pending_kabid
        $this->actingAs($picA)
            ->put(route('progres.resubmit', $progres), [
                'bulan' => 5,
                'tahun' => 2026,
                'deskripsi_progres' => '<p>Progres Mei sudah dilengkapi daftar hadir</p>',
            ])
            ->assertRedirect();

        $this->assertSame('pending_kabid', $progres->fresh()->status_verifikasi);

        // Uji KepalaBidangSeeder dengan 6 bidang
        Bidang::create(['kode' => 'UMUM', 'nama' => 'Bagian Umum']);
        Bidang::create(['kode' => 'PPA_II', 'nama' => 'Bidang PPA II']);
        Bidang::create(['kode' => 'SKKI', 'nama' => 'Bidang SKKI']);
        Bidang::create(['kode' => 'BIDANG_6', 'nama' => 'Bidang Keenam']);

        $this->seed(KepalaBidangSeeder::class);

        $this->assertSame(6, User::where('role', 'KEPALA_BIDANG')->count());
    }

    public function test_kabid_and_admin_see_change_and_delete_details_and_preserve_clean_audit_logs(): void
    {
        Storage::fake('local');
        [$bidangA, $bidangB, $admin, $kabidA, $kabidB, $picA, $risikoA] = $this->setupActors();

        FormulirMitigasi::create([
            'risiko_id' => $risikoA->id,
            'opsi_mitigasi' => 'Mengurangi KEMUNGKINAN Terjadinya Risiko',
            'rencana_aksi' => 'Aksi Awal',
            'output' => 'Output',
            'target' => '100%',
            'status_verifikasi' => 'approved',
        ]);

        $rencana = $risikoA->rencana()->create([
            'nomor_rencana' => 1,
            'deskripsi_rencana' => '<p>Rencana awal sebelum diubah</p>',
            'status_verifikasi' => 'approved',
        ]);

        // 1. PIC mengajukan perubahan rencana
        $this->actingAs($picA)
            ->put(route('rencana.update', $rencana), [
                'deskripsi_rencana' => '<p>Rencana baru usulan PIC</p>',
            ])
            ->assertRedirect();

        $permintaanUbah = PermintaanPersetujuan::where('subject_type', 'rencana')
            ->where('subject_id', $rencana->id)
            ->where('action', 'update')
            ->firstOrFail();

        // Kepala Bidang melihat detail sebelum vs usulan perubahan di /persetujuan
        $this->actingAs($kabidA)
            ->get(route('persetujuan.index'))
            ->assertOk()
            ->assertSee('Rencana awal sebelum diubah')
            ->assertSee('Rencana baru usulan PIC');

        // Kepala Bidang validasi -> diteruskan ke Admin
        $this->actingAs($kabidA)
            ->post(route('persetujuan.approve', $permintaanUbah))
            ->assertRedirect();

        // Admin juga melihat detail sebelum vs usulan perubahan di /persetujuan
        $this->actingAs($admin)
            ->get(route('persetujuan.index'))
            ->assertOk()
            ->assertSee('Rencana awal sebelum diubah')
            ->assertSee('Rencana baru usulan PIC');

        // Admin final approval -> log riwayat hanya menyimpan bagian yang berubah tanpa kolom teknis DB
        $this->actingAs($admin)
            ->post(route('persetujuan.approve', $permintaanUbah))
            ->assertRedirect();

        $logEdit = RiwayatPerubahan::where('model_type', 'rencana')
            ->where('model_id', $rencana->id)
            ->where('aksi', 'edited')
            ->latest('id')
            ->firstOrFail();

        $this->assertSame(['deskripsi_rencana' => 'Rencana awal sebelum diubah'], $logEdit->data_sebelum);
        $this->assertSame(['deskripsi_rencana' => 'Rencana baru usulan PIC'], $logEdit->data_sesudah);
        $this->assertArrayNotHasKey('id', $logEdit->data_sebelum);
        $this->assertArrayNotHasKey('updated_at', $logEdit->data_sesudah);

        // 2. PIC mengajukan penghapusan rencana
        $this->actingAs($picA)
            ->delete(route('rencana.destroy', $rencana))
            ->assertRedirect();

        $permintaanHapus = PermintaanPersetujuan::where('subject_type', 'rencana')
            ->where('subject_id', $rencana->id)
            ->where('action', 'delete')
            ->firstOrFail();

        // Kepala Bidang melihat isi data yang akan dihapus
        $this->actingAs($kabidA)
            ->get(route('persetujuan.index'))
            ->assertOk()
            ->assertSee('Data yang Akan Dihapus')
            ->assertSee('Rencana baru usulan PIC');

        $this->actingAs($kabidA)
            ->post(route('persetujuan.approve', $permintaanHapus))
            ->assertRedirect();

        // Admin melihat isi data yang akan dihapus lalu menyetujui penghapusan
        $this->actingAs($admin)
            ->get(route('persetujuan.index'))
            ->assertOk()
            ->assertSee('Data yang Akan Dihapus')
            ->assertSee('Rencana baru usulan PIC');

        $this->actingAs($admin)
            ->post(route('persetujuan.approve', $permintaanHapus))
            ->assertRedirect();

        $this->assertDatabaseMissing('rencana_mitigasi', ['id' => $rencana->id]);

        // Log penghapusan tetap mempertahankan isi substantif data yang dihapus
        $logDelete = RiwayatPerubahan::where('model_type', 'rencana')
            ->where('model_id', $rencana->id)
            ->where('aksi', 'deleted')
            ->latest('id')
            ->firstOrFail();

        $this->assertSame('Rencana baru usulan PIC', $logDelete->data_sebelum['deskripsi_rencana'] ?? null);
        $this->assertArrayNotHasKey('created_at', $logDelete->data_sebelum);

        // Halaman /persetujuan tetap menampilkan data yang telah dihapus di Log Riwayat
        $this->actingAs($admin)
            ->get(route('persetujuan.index'))
            ->assertOk()
            ->assertSee('Log Riwayat Perubahan & Penghapusan', false)
            ->assertSee('Rencana baru usulan PIC');
    }

    public function test_verify_endpoints_block_self_approval(): void
    {
        $bidang = Bidang::factory()->create();
        $risiko = Risiko::factory()->create(['bidang_id' => $bidang->id, 'is_aktif' => true]);
        $kabid = User::create([
            'name' => 'Kabid Self Check',
            'username' => 'kabid-self-check',
            'email' => 'kabid-self-check@example.test',
            'password' => 'password',
            'role' => 'KEPALA_BIDANG',
            'bidang_id' => $bidang->id,
        ]);
        $admin = User::create([
            'name' => 'Admin Self Check',
            'username' => 'admin-self-check',
            'email' => 'admin-self-check@example.test',
            'password' => 'password',
            'role' => 'ADMIN',
        ]);

        $formulir = FormulirMitigasi::create([
            'risiko_id' => $risiko->id,
            'opsi_mitigasi' => 'Mengurangi KEMUNGKINAN Terjadinya Risiko',
            'rencana_aksi' => 'Aksi milik sendiri',
            'output' => 'Output',
            'target' => '100%',
            'diisi_oleh' => $kabid->id,
            'status_verifikasi' => 'pending_kabid',
        ]);
        $this->actingAs($kabid)
            ->post(route('formulir-mitigasi.verify', $formulir), ['status_verifikasi' => 'approved'])
            ->assertForbidden();

        $rencana = RencanaMitigasi::create([
            'risiko_id' => $risiko->id,
            'nomor_rencana' => 1,
            'user_id' => $kabid->id,
            'deskripsi_rencana' => 'Rencana milik sendiri',
            'status_verifikasi' => 'pending_kabid',
        ]);
        $this->actingAs($kabid)
            ->post(route('rencana.verify', $rencana), ['status_verifikasi' => 'approved'])
            ->assertForbidden();

        $progres = ProgresMitigasi::create([
            'rencana_id' => $rencana->id,
            'user_id' => $kabid->id,
            'bulan' => 1,
            'tahun' => 2026,
            'deskripsi_progres' => 'Progres milik sendiri',
            'status_verifikasi' => 'pending_kabid',
        ]);
        $this->actingAs($kabid)
            ->post(route('progres.verify', $progres), ['status_verifikasi' => 'approved'])
            ->assertForbidden();

        $led = $risiko->kejadianLed()->create([
            'user_id' => $admin->id,
            'terjadi_pada' => now()->subDay(),
            'uraian_kejadian' => 'Kejadian milik admin',
            'dampak' => 'Dampak uji',
            'kejadian_luar_biasa' => false,
            'bukti_path' => 'bukti-kejadian/dummy.pdf',
            'status_verifikasi' => 'pending',
        ]);
        $this->actingAs($admin)
            ->post(route('kejadian-led.verify', $led), ['status_verifikasi' => 'approved'])
            ->assertForbidden();
    }
}
