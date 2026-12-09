<?php

namespace Tests\Feature;

use App\Models\Bidang;
use App\Models\PeriodeTerkunci;
use App\Models\FormulirMitigasi;
use App\Models\Risiko;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class GovernanceWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_lock_month_and_pic_is_blocked_from_submitting_locked_month(): void
    {
        Storage::fake('local');

        $bidang = Bidang::create(['kode' => 'PPA_I', 'nama' => 'Bidang PPA I']);
        $admin = User::create([
            'name' => 'Admin Lock',
            'username' => 'admin-lock-test',
            'email' => 'admin-lock@example.test',
            'password' => 'password',
            'role' => 'ADMIN',
        ]);
        $pic = User::create([
            'name' => 'PIC Lock',
            'username' => 'pic-lock-test',
            'email' => 'pic-lock@example.test',
            'password' => 'password',
            'role' => 'PPA_I',
            'bidang_id' => $bidang->id,
        ]);

        $risiko = Risiko::create([
            'bidang_id' => $bidang->id,
            'sasaran' => 'Sasaran Uji Kunci',
            'kejadian_risiko' => 'Risiko Uji Kunci Bulan',
            'jenis_risiko' => 'downside',
            'level_kemungkinan' => 3,
            'level_dampak' => 4,
            'triwulan' => 1,
            'tahun' => 2026,
            'is_aktif' => true,
        ]);
        $rencana = $risiko->rencana()->create(['nomor_rencana' => 1, 'deskripsi_rencana' => '<p>Rencana Kunci</p>']);

        // Kunci Maret 2026
        $this->actingAs($admin)
            ->post(route('periode.lock.toggle'), ['tahun' => 2026, 'bulan' => 3])
            ->assertRedirect();

        $this->assertTrue(PeriodeTerkunci::isTerkunci(2026, 3));

        // PIC ditolak saat kirim progres pada Maret 2026
        $this->actingAs($pic)
            ->post(route('progres.store-batch', tap($risiko, fn ($r) => FormulirMitigasi::updateOrCreate(['risiko_id' => $r->id], ['opsi_mitigasi' => 'Mengurangi KEMUNGKINAN Terjadinya Risiko', 'rencana_aksi' => 'Aksi 1',
            'output' => 'Laporan kegiatan',
            'target' => '100%', 'status_verifikasi' => 'approved']))), [
                'bulan' => 3,
                'tahun' => 2026,
                'progres_items' => [
                    $rencana->id => [
                        'deskripsi_progres' => '<p>Progres saat terkunci</p>',
                        'bukti_mitigasi' => UploadedFile::fake()->create('bukti.pdf', 100, 'application/pdf'),
                    ],
                ],
            ])
            ->assertSessionHasErrors('bulan');

        $this->assertDatabaseCount('progres_mitigasi', 0);

        // Buka kunci Maret 2026 -> PIC kembali bisa mengirim
        $this->actingAs($admin)
            ->post(route('periode.lock.toggle'), ['tahun' => 2026, 'bulan' => 3])
            ->assertRedirect();

        $this->assertFalse(PeriodeTerkunci::isTerkunci(2026, 3));
    }

    public function test_dashboard_bidang_shows_monthly_checklist_and_rejected_fix_link(): void
    {
        $bidang = Bidang::create(['kode' => 'PAPK', 'nama' => 'Bidang PAPK']);
        $pic = User::create([
            'name' => 'PIC PAPK',
            'username' => 'pic-papk-dash',
            'email' => 'pic-papk@example.test',
            'password' => 'password',
            'role' => 'PAPK',
            'bidang_id' => $bidang->id,
        ]);

        $risiko = Risiko::create([
            'bidang_id' => $bidang->id,
            'sasaran' => 'Sasaran PAPK',
            'kejadian_risiko' => 'Risiko Uji Kewajiban Bulanan',
            'jenis_risiko' => 'downside',
            'level_kemungkinan' => 3,
            'level_dampak' => 4,
            'triwulan' => 1,
            'tahun' => 2026,
            'is_aktif' => true,
        ]);
        $rencana = $risiko->rencana()->create([
            'nomor_rencana' => 1,
            'deskripsi_rencana' => '<p>Rencana mitigasi aktif</p>',
            'status_verifikasi' => 'approved',
        ]);
        $rencana->progres()->create([
            'user_id' => $pic->id,
            'bulan' => 4,
            'tahun' => 2026,
            'deskripsi_progres' => '<p>Progres ditolak</p>',
            'status_verifikasi' => 'rejected',
            'catatan_verifikasi' => 'Lengkapi target waktu',
        ]);

        $this->actingAs($pic)
            ->get(route('dashboard.bidang', ['tahun' => 2026, 'bulan' => 4]))
            ->assertOk()
            ->assertSee('Kewajiban Bulan April 2026')
            ->assertSee('Perbaiki Sekarang')
            ->assertSee('Lengkapi target waktu');
    }

    public function test_dashboard_master_shows_compliance_matrix_and_navbar_pending_count(): void
    {
        $bidang = Bidang::create(['kode' => 'UMUM', 'nama' => 'Bagian Umum']);
        $admin = User::create([
            'name' => 'Admin Monitor',
            'username' => 'admin-monitor',
            'email' => 'admin-monitor@example.test',
            'password' => 'password',
            'role' => 'ADMIN',
        ]);

        $risiko = Risiko::create([
            'bidang_id' => $bidang->id,
            'sasaran' => 'Sasaran Umum',
            'kejadian_risiko' => Risiko::DAFTAR_KEJADIAN_RISIKO[9],
            'jenis_risiko' => 'downside',
            'level_kemungkinan' => 3,
            'level_dampak' => 4,
            'triwulan' => 1,
            'tahun' => 2026,
            'is_aktif' => true,
        ]);
        $rencana = $risiko->rencana()->create([
            'nomor_rencana' => 1,
            'deskripsi_rencana' => '<p>Rencana aktif</p>',
            'status_verifikasi' => 'approved',
        ]);
        $rencana->progres()->create([
            'user_id' => $admin->id,
            'bulan' => 4,
            'tahun' => 2026,
            'deskripsi_progres' => '<p>Progres menunggu validasi</p>',
            'status_verifikasi' => 'pending',
        ]);

        $this->actingAs($admin)
            ->get(route('dashboard.index', ['tahun' => 2026, 'bulan' => 4]))
            ->assertOk()
            ->assertSee('Kepatuhan Pelaporan Bulanan per Bidang (April 2026)')
            ->assertSee('1 menunggu validasi');
    }
}
