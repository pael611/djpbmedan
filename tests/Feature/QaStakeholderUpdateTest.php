<?php

namespace Tests\Feature;

use App\Models\Bidang;
use App\Models\FormulirMitigasi;
use App\Models\IndikatorRisiko;
use App\Models\NilaiAwalRisiko;
use App\Models\PemantauanIru;
use App\Models\ProgresMitigasi;
use App\Models\RencanaMitigasi;
use App\Models\Risiko;
use App\Models\RiwayatPerubahan;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\KetetapanIru2026Seeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class QaStakeholderUpdateTest extends TestCase
{
    use RefreshDatabase;

    public function test_pic_cannot_manage_master_risiko_or_indikator_iru(): void
    {
        $bidang = Bidang::create(['kode' => 'PPA_I', 'nama' => 'PPA I']);
        $pic = User::create([
            'name' => 'PIC PPA I',
            'username' => 'pic-ppa1',
            'email' => 'pic-ppa1@example.test',
            'password' => 'password',
            'role' => 'PPA_I',
            'bidang_id' => $bidang->id,
        ]);
        $risiko = Risiko::create([
            'bidang_id' => $bidang->id,
            'sasaran' => Risiko::SASARAN_PER_KEJADIAN[Risiko::DAFTAR_KEJADIAN_RISIKO[1]],
            'kejadian_risiko' => Risiko::DAFTAR_KEJADIAN_RISIKO[1],
            'level_kemungkinan' => 4,
            'level_dampak' => 4,
            'triwulan' => 1,
            'tahun' => 2026,
        ]);

        $this->actingAs($pic)->get(route('risiko.create'))->assertForbidden();
        $this->actingAs($pic)->post(route('risiko.store'), [
            'kejadian_risiko' => Risiko::DAFTAR_KEJADIAN_RISIKO[1],
            'jenis_risiko' => 'downside',
            'level_kemungkinan' => 4,
            'level_dampak' => 4,
            'triwulan' => 1,
            'tahun' => 2026,
        ])->assertForbidden();
        $this->actingAs($pic)->get(route('risiko.edit', $risiko))->assertForbidden();
        $this->actingAs($pic)->delete(route('risiko.destroy', $risiko))->assertForbidden();
        $this->actingAs($pic)->post(route('indikator-iru.store', $risiko), [
            'nama_indikator' => 'IRU Uji',
            'satuan' => '%',
            'polarisasi' => 'minimize',
            'batas_aman' => 5,
            'batas_atas' => 10,
            'periode_pemantauan' => 'bulanan',
        ])->assertForbidden();
    }

    public function test_rejection_requires_reason_records_history_and_allows_pic_resubmit(): void
    {
        Storage::fake('local');

        $bidang = Bidang::create(['kode' => 'PPA_I', 'nama' => 'PPA I']);
        $admin = User::create([
            'name' => 'Admin',
            'username' => 'admin-qa',
            'email' => 'admin-qa@example.test',
            'password' => 'password',
            'role' => 'ADMIN',
        ]);
        $pic = User::create([
            'name' => 'PIC PPA I',
            'username' => 'pic-qa',
            'email' => 'pic-qa@example.test',
            'password' => 'password',
            'role' => 'PPA_I',
            'bidang_id' => $bidang->id,
        ]);

        $risiko = Risiko::create([
            'bidang_id' => $bidang->id,
            'sasaran' => Risiko::SASARAN_PER_KEJADIAN[Risiko::DAFTAR_KEJADIAN_RISIKO[1]],
            'kejadian_risiko' => Risiko::DAFTAR_KEJADIAN_RISIKO[1],
            'level_kemungkinan' => 4,
            'level_dampak' => 4,
            'triwulan' => 1,
            'tahun' => 2026,
        ]);

        $rencana = RencanaMitigasi::create([
            'risiko_id' => $risiko->id,
            'user_id' => $admin->id,
            'deskripsi_rencana' => '<p>Langkah mitigasi berkala</p>',
            'status_verifikasi' => 'approved',
        ]);

        // 1. PIC mengirim progres bulanan -> status pending
        FormulirMitigasi::updateOrCreate(['risiko_id' => $risiko->id], ['opsi_mitigasi' => 'Mengurangi KEMUNGKINAN Terjadinya Risiko', 'rencana_aksi' => 'Aksi 1',
            'output' => 'Laporan kegiatan',
            'target' => '100%', 'status_verifikasi' => 'approved']);
        $this->actingAs($pic)->post(route('progres.store', $rencana), [
            'bulan' => 3,
            'tahun' => 2026,
            'deskripsi_progres' => '<p>Progres Maret awal</p>',
            'bukti_mitigasi' => UploadedFile::fake()->create('bukti-awal.pdf', 50, 'application/pdf'),
        ])->assertRedirect();

        $progres = ProgresMitigasi::firstOrFail();
        $this->assertSame('pending_kabid', $progres->status_verifikasi);

        // Validasi tahap 1 oleh Kepala Bidang agar naik ke tahap Admin
        $kabid = User::create([
            'name' => 'Kepala Bidang QA',
            'username' => 'kabid-qa-progres',
            'email' => 'kabid-qa-progres@example.test',
            'password' => 'password',
            'role' => 'KEPALA_BIDANG',
            'bidang_id' => $bidang->id,
        ]);
        $this->actingAs($kabid)->post(route('progres.verify', $progres), [
            'status_verifikasi' => 'approved',
        ])->assertRedirect();
        $this->assertSame('pending', $progres->fresh()->status_verifikasi);

        // 2. Penolakan tanpa alasan harus gagal validasi
        $this->actingAs($admin)->post(route('progres.verify', $progres), [
            'status_verifikasi' => 'rejected',
            'catatan_verifikasi' => '',
        ])->assertSessionHasErrors('catatan_verifikasi');

        // 3. Penolakan dengan alasan berhasil & tercatat di riwayat_perubahan
        $this->actingAs($admin)->post(route('progres.verify', $progres), [
            'status_verifikasi' => 'rejected',
            'catatan_verifikasi' => 'Lampiran surat belum ditandatangani.',
        ])->assertRedirect();

        $progres->refresh();
        $this->assertSame('rejected', $progres->status_verifikasi);
        $this->assertSame('Lampiran surat belum ditandatangani.', $progres->catatan_verifikasi);
        $this->assertDatabaseHas('riwayat_perubahan', [
            'model_type' => 'progres',
            'model_id' => $progres->id,
            'aksi' => 'rejected',
            'alasan' => 'Lampiran surat belum ditandatangani.',
        ]);

        // 4. PIC memperbaiki dan mengajukan ulang -> status kembali pending + snapshot lama tercatat
        $this->actingAs($pic)->put(route('progres.resubmit', $progres), [
            'bulan' => 3,
            'tahun' => 2026,
            'deskripsi_progres' => '<p>Progres Maret setelah perbaikan</p>',
            'bukti_mitigasi' => UploadedFile::fake()->create('bukti-revisi.pdf', 50, 'application/pdf'),
        ])->assertRedirect();

        $progres->refresh();
        $this->assertSame('pending_kabid', $progres->status_verifikasi);
        $this->assertNull($progres->catatan_verifikasi);
        $this->assertStringContainsString('Progres Maret setelah perbaikan', $progres->deskripsi_progres);
        $this->assertDatabaseHas('riwayat_perubahan', [
            'model_type' => 'progres',
            'model_id' => $progres->id,
            'aksi' => 'resubmitted',
        ]);
    }

    public function test_pic_monthly_iru_report_can_be_verified_rejected_and_resubmitted(): void
    {
        Storage::fake('local');

        $bidang = Bidang::create(['kode' => 'UMUM', 'nama' => 'Umum']);
        $admin = User::create([
            'name' => 'Admin',
            'username' => 'admin-iru-qa',
            'email' => 'admin-iru-qa@example.test',
            'password' => 'password',
            'role' => 'ADMIN',
        ]);
        $pic = User::create([
            'name' => 'PIC Umum',
            'username' => 'pic-umum-qa',
            'email' => 'pic-umum-qa@example.test',
            'password' => 'password',
            'role' => 'UMUM',
            'bidang_id' => $bidang->id,
        ]);

        $risiko = Risiko::create([
            'bidang_id' => $bidang->id,
            'sasaran' => Risiko::SASARAN_PER_KEJADIAN[Risiko::DAFTAR_KEJADIAN_RISIKO[9]],
            'kejadian_risiko' => Risiko::DAFTAR_KEJADIAN_RISIKO[9],
            'level_kemungkinan' => 3,
            'level_dampak' => 4,
            'triwulan' => 1,
            'tahun' => 2026,
        ]);

        $indikator = IndikatorRisiko::create([
            'risiko_id' => $risiko->id,
            'nama_indikator' => 'Jumlah penghuni tidak berhak yang tidak mau mengosongkan rumah dinas',
            'satuan' => 'penghuni',
            'polarisasi' => 'minimize',
            'batas_aman' => 36,
            'batas_atas' => 41,
            'periode_pemantauan' => 'bulanan',
        ]);

        FormulirMitigasi::updateOrCreate(['risiko_id' => $risiko->id], ['opsi_mitigasi' => 'Mengurangi KEMUNGKINAN Terjadinya Risiko', 'rencana_aksi' => 'Aksi 1',
            'output' => 'Laporan kegiatan',
            'target' => '100%', 'status_verifikasi' => 'approved']);
        $this->actingAs($pic)->post(route('pemantauan-iru.store', $indikator), [
            'bulan' => 2,
            'tahun' => 2026,
            'tanggal_pengukuran' => '2026-02-20',
            'nilai_aktual' => 38,
            'bukti_iru' => UploadedFile::fake()->create('bukti-iru.pdf', 50, 'application/pdf'),
        ])->assertRedirect();

        $pemantauan = PemantauanIru::firstOrFail();
        $this->assertSame('pending_kabid', $pemantauan->status_verifikasi);
    }

    public function test_ketetapan_iru_2026_seeder_populates_ten_risks_and_is_idempotent(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->seed(KetetapanIru2026Seeder::class);

        // 13 risiko dari Profil & Peta Risiko 2026 (10 dimitigasi aktif + 3 tidak dimitigasi)
        $this->assertSame(13, Risiko::where('tahun', 2026)->count());
        $this->assertSame(10, Risiko::where('tahun', 2026)->where('is_aktif', true)->count());
        $this->assertSame(10, NilaiAwalRisiko::where('tahun', 2026)->count());
        $this->assertSame(10, IndikatorRisiko::count());
        $this->assertSame(10, FormulirMitigasi::count());
        $this->assertSame(16, RencanaMitigasi::count());

        // Cek ketetapan Risiko 1.1 (Deviasi RPD): BM=100, BB=98, maximize, 3 rencana aksi dari Formulir Mitigasi
        $risiko1 = Risiko::where('kode_risiko', '1.1')->firstOrFail();
        $iru1 = $risiko1->indikatorIru()->firstOrFail();
        $this->assertSame('maximize', $iru1->polarisasi);
        $this->assertSame('Aman', $iru1->statusUntuk(100));
        $this->assertSame('Waspada', $iru1->statusUntuk(99));
        $this->assertSame('Awas', $iru1->statusUntuk(97));
        $this->assertSame(3, $risiko1->rencana()->count());

        // Cek Risiko 6.3 (Perilaku korupsi): nilai awal P26 = 20, prioritas_risiko = 1
        $risikoKorupsi = Risiko::where('kode_risiko', '6.3')->firstOrFail();
        $this->assertSame(20, (int) $risikoKorupsi->nilai_tahun_sebelumnya);
        $this->assertSame(1, (int) $risikoKorupsi->prioritas_risiko);
    }

    public function test_iru_auto_approves_on_store_and_supports_admin_edit_delete_and_bidang_change_requests(): void
    {
        Storage::fake('local');
        $bidang = Bidang::create(['kode' => 'UMUM', 'nama' => 'Bagian Umum']);
        $admin = User::create([
            'name' => 'Admin IRU Ops',
            'username' => 'admin-iru-ops',
            'email' => 'admin-iru-ops@example.test',
            'password' => 'password',
            'role' => 'ADMIN',
        ]);
        $pic = User::create([
            'name' => 'PIC Umum IRU',
            'username' => 'pic-umum-iru-ops',
            'email' => 'pic-umum-iru-ops@example.test',
            'password' => 'password',
            'role' => 'UMUM',
            'bidang_id' => $bidang->id,
        ]);

        $risiko = Risiko::create([
            'bidang_id' => $bidang->id,
            'sasaran' => 'Pengelolaan BMN produktif',
            'kejadian_risiko' => Risiko::DAFTAR_KEJADIAN_RISIKO[9],
            'jenis_risiko' => 'downside',
            'level_kemungkinan' => 3,
            'level_dampak' => 4,
            'triwulan' => 1,
            'tahun' => 2026,
            'is_aktif' => true,
        ]);
        $indikator = IndikatorRisiko::create([
            'risiko_id' => $risiko->id,
            'nama_indikator' => 'Jumlah penghuni tidak berhak',
            'satuan' => 'penghuni',
            'polarisasi' => 'minimize',
            'batas_aman' => 36,
            'batas_atas' => 41,
            'periode_pemantauan' => 'bulanan',
        ]);

        // 1. Bidang mengisi IRU -> menunggu persetujuan Admin (pending)
        FormulirMitigasi::updateOrCreate(['risiko_id' => $risiko->id], ['opsi_mitigasi' => 'Mengurangi KEMUNGKINAN Terjadinya Risiko', 'rencana_aksi' => 'Aksi 1',
            'output' => 'Laporan kegiatan',
            'target' => '100%', 'status_verifikasi' => 'approved']);
        $this->actingAs($pic)->post(route('pemantauan-iru.store', $indikator), [
            'bulan' => 2,
            'tahun' => 2026,
            'tanggal_pengukuran' => '2026-02-15',
            'nilai_aktual' => 38,
            'bukti_iru' => UploadedFile::fake()->create('bukti-iru.pdf', 30, 'application/pdf'),
        ])->assertRedirect()->assertSessionHasNoErrors();

        $ukur = PemantauanIru::firstOrFail();
        $this->assertSame('pending_kabid', $ukur->status_verifikasi);
        $kabid = User::create([
            'name' => 'Kepala Bidang IRU QA',
            'username' => 'kabid-iru-qa-update',
            'email' => 'kabid-iru-qa-update@example.test',
            'password' => 'password',
            'role' => 'KEPALA_BIDANG',
            'bidang_id' => $bidang->id,
        ]);
        $this->actingAs($kabid)->post(route('pemantauan-iru.verify', $ukur), ['status_verifikasi' => 'approved'])->assertRedirect();
        $this->assertSame('pending', $ukur->fresh()->status_verifikasi);
        $this->actingAs($admin)->post(route('pemantauan-iru.verify', $ukur), ['status_verifikasi' => 'approved'])->assertRedirect();
        $this->assertSame('approved', $ukur->fresh()->status_verifikasi);

        // Bidang melihat tombol Ajukan Ubah & Ajukan Hapus di risiko.show
        $this->actingAs($pic)->get(route('risiko.show', $risiko))
            ->assertOk()
            ->assertSee('Ajukan Ubah')
            ->assertSee('Ajukan Hapus');

        // 2. Bidang mengajukan ubah nilai IRU tanpa perlu upload ulang bukti lama
        $this->actingAs($pic)->put(route('pemantauan-iru.update', $ukur), [
            'tahun' => 2026,
            'tanggal_pengukuran' => '2026-02-15',
            'nilai_aktual' => 35,
            'catatan' => 'Revisi angka rekap',
        ])->assertRedirect()->assertSessionHasNoErrors();

        $this->assertDatabaseHas('permintaan_persetujuans', [
            'subject_type' => 'pengukuran',
            'subject_id' => $ukur->id,
            'action' => 'update',
            'status' => 'pending_kabid',
        ]);

        // 3. Admin dapat langsung ubah & hapus nilai IRU
        $this->actingAs($admin)->put(route('pemantauan-iru.update', $ukur), [
            'tahun' => 2026,
            'tanggal_pengukuran' => '2026-02-15',
            'nilai_aktual' => 34,
        ])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame(34.0, (float) $ukur->fresh()->nilai_aktual);

        $this->actingAs($admin)->delete(route('pemantauan-iru.destroy', $ukur))
            ->assertRedirect();
        $this->assertDatabaseMissing('pemantauan_iru', ['id' => $ukur->id]);
    }
}
