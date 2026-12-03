<?php

namespace Tests\Feature;

use App\Models\Bidang;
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
        $this->actingAs($pic)->post(route('progres.store', $rencana), [
            'bulan' => 3,
            'tahun' => 2026,
            'deskripsi_progres' => '<p>Progres Maret awal</p>',
            'bukti_mitigasi' => UploadedFile::fake()->create('bukti-awal.pdf', 50, 'application/pdf'),
        ])->assertRedirect();

        $progres = ProgresMitigasi::firstOrFail();
        $this->assertSame('pending', $progres->status_verifikasi);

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
        $this->assertSame('pending', $progres->status_verifikasi);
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

        $this->actingAs($pic)->post(route('pemantauan-iru.store', $indikator), [
            'bulan' => 2,
            'tahun' => 2026,
            'tanggal_pengukuran' => '2026-02-20',
            'nilai_aktual' => 38,
            'bukti_iru' => UploadedFile::fake()->create('bukti-iru.pdf', 50, 'application/pdf'),
        ])->assertRedirect();

        $pemantauan = PemantauanIru::firstOrFail();
        $this->assertSame('pending', $pemantauan->status_verifikasi);

        // Tolak dengan alasan wajib
        $this->actingAs($admin)->post(route('pemantauan-iru.verify', $pemantauan), [
            'status_verifikasi' => 'rejected',
            'catatan_verifikasi' => 'Data rekap rumah dinas belum terbaru.',
        ])->assertRedirect();

        $pemantauan->refresh();
        $this->assertSame('rejected', $pemantauan->status_verifikasi);

        // Ajukan ulang oleh PIC
        $this->actingAs($pic)->put(route('pemantauan-iru.resubmit', $pemantauan), [
            'tahun' => 2026,
            'tanggal_pengukuran' => '2026-02-20',
            'nilai_aktual' => 35,
        ])->assertRedirect();

        $pemantauan->refresh();
        $this->assertSame('pending', $pemantauan->status_verifikasi);

        // Setujui oleh Admin
        $this->actingAs($admin)->post(route('pemantauan-iru.verify', $pemantauan), [
            'status_verifikasi' => 'approved',
        ])->assertRedirect();

        $this->assertSame('approved', $pemantauan->fresh()->status_verifikasi);
        $this->assertSame(2, RiwayatPerubahan::where('model_type', 'pemantauan_iru')->count());
    }

    public function test_ketetapan_iru_2026_seeder_populates_ten_risks_and_is_idempotent(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->seed(KetetapanIru2026Seeder::class);

        $this->assertSame(10, Risiko::where('tahun', 2026)->count());
        $this->assertSame(10, NilaiAwalRisiko::where('tahun', 2026)->count());
        $this->assertSame(10, IndikatorRisiko::count());
        $this->assertSame(10, RencanaMitigasi::count());

        // Cek salah satu ketetapan: Risiko #1 (Deviasi RPD) BM=100, BB=98, maximize
        $risiko1 = Risiko::where('kejadian_risiko', Risiko::DAFTAR_KEJADIAN_RISIKO[1])->firstOrFail();
        $iru1 = $risiko1->indikatorIru()->firstOrFail();
        $this->assertSame('maximize', $iru1->polarisasi);
        $this->assertSame('Aman', $iru1->statusUntuk(100));
        $this->assertSame('Waspada', $iru1->statusUntuk(99));
        $this->assertSame('Awas', $iru1->statusUntuk(97));

        // Cek Risiko #7 (Perilaku korupsi) besaran awal 20 (ST) = prioritas #1
        $urutanTeratas = Risiko::orderByPriority()->firstOrFail();
        $this->assertSame(Risiko::DAFTAR_KEJADIAN_RISIKO[7], $urutanTeratas->kejadian_risiko);
        $this->assertSame(20, (int) $urutanTeratas->besaran_risiko);
    }
}
