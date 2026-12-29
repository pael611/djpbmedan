<?php

namespace Tests\Feature;

use App\Models\Bidang;
use App\Models\DelegasiKabid;
use App\Models\FormulirMitigasi;
use App\Models\PermintaanPersetujuan;
use App\Models\RencanaMitigasi;
use App\Models\Risiko;
use App\Models\RiwayatPerubahan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GovernanceHardeningTest extends TestCase
{
    use RefreshDatabase;

    public function test_edit_approved_formulir_routes_to_permintaan_persetujuan(): void
    {
        $bidang = Bidang::factory()->create();
        $risiko = Risiko::factory()->create(['bidang_id' => $bidang->id, 'is_aktif' => true]);
        $pic = $this->makeUser('UMUM', $bidang->id);

        $formulir = FormulirMitigasi::create([
            'risiko_id' => $risiko->id,
            'opsi_mitigasi' => 'Mengurangi KEMUNGKINAN Terjadinya Risiko',
            'rencana_aksi' => 'Aksi awal yang sudah disetujui',
            'output' => 'Output awal',
            'target' => '100%',
            'status_verifikasi' => 'approved',
        ]);

        $this->actingAs($pic)
            ->post(route('formulir-mitigasi.upsert', $risiko), [
                'opsi_mitigasi' => 'Mengurangi KEMUNGKINAN Terjadinya Risiko',
                'rencana_aksi' => 'Aksi usulan baru',
                'output' => 'Output baru',
                'target' => '95%',
            ])
            ->assertRedirect();

        $this->assertSame('approved', $formulir->fresh()->status_verifikasi);
        $this->assertSame('Aksi awal yang sudah disetujui', $formulir->fresh()->rencana_aksi);
        $this->assertDatabaseHas('permintaan_persetujuans', [
            'subject_type' => 'formulir_mitigasi',
            'subject_id' => $formulir->id,
            'action' => 'update',
            'status' => 'pending_kabid',
            'requested_by' => $pic->id,
        ]);
    }

    public function test_superaccess_formulir_approval_requires_written_reason(): void
    {
        $bidang = Bidang::factory()->create();
        $risiko = Risiko::factory()->create(['bidang_id' => $bidang->id, 'is_aktif' => true]);
        $pic = $this->makeUser('UMUM', $bidang->id);
        $admin = $this->makeUser('ADMIN');

        $formulir = FormulirMitigasi::create([
            'risiko_id' => $risiko->id,
            'opsi_mitigasi' => 'Mengurangi KEMUNGKINAN Terjadinya Risiko',
            'rencana_aksi' => 'Aksi menunggu kabid',
            'output' => 'Output',
            'target' => '100%',
            'diisi_oleh' => $pic->id,
            'status_verifikasi' => 'pending_kabid',
        ]);

        $this->actingAs($admin)
            ->post(route('formulir-mitigasi.verify', $formulir), [
                'status_verifikasi' => 'approved',
                'catatan_verifikasi' => '',
            ])
            ->assertSessionHasErrors('catatan_verifikasi');

        $this->assertSame('pending_kabid', $formulir->fresh()->status_verifikasi);

        $this->actingAs($admin)
            ->post(route('formulir-mitigasi.verify', $formulir), [
                'status_verifikasi' => 'approved',
                'catatan_verifikasi' => 'Kabid sedang dinas luar mendesak.',
            ])
            ->assertRedirect();

        $this->assertSame('approved', $formulir->fresh()->status_verifikasi);
        $this->assertSame('Kabid sedang dinas luar mendesak.', $formulir->fresh()->catatan_verifikasi);
    }

    public function test_plt_kabid_delegation_grants_and_revokes_validation_access(): void
    {
        $bidang = Bidang::factory()->create();
        $risiko = Risiko::factory()->create(['bidang_id' => $bidang->id, 'is_aktif' => true]);
        $pic = $this->makeUser('UMUM', $bidang->id);
        $plt = $this->makeUser('PPA_I', $bidang->id);
        $admin = $this->makeUser('ADMIN');

        $rencana = RencanaMitigasi::create([
            'risiko_id' => $risiko->id,
            'nomor_rencana' => 1,
            'user_id' => $pic->id,
            'deskripsi_rencana' => 'Rencana uji delegasi',
            'status_verifikasi' => 'pending_kabid',
        ]);

        $this->assertFalse($plt->canValidateBidang($bidang->id));

        $delegasi = DelegasiKabid::create([
            'bidang_id' => $bidang->id,
            'delegate_user_id' => $plt->id,
            'berlaku_mulai' => now()->subDay()->toDateString(),
            'berlaku_selesai' => now()->addDay()->toDateString(),
            'nomor_sk' => 'ND-01/WPB.02/2026',
            'is_aktif' => true,
            'ditetapkan_oleh' => $admin->id,
        ]);

        $this->assertTrue($plt->fresh()->canValidateBidang($bidang->id));

        $this->actingAs($plt)
            ->post(route('rencana.verify', $rencana), ['status_verifikasi' => 'approved'])
            ->assertRedirect();

        $this->assertSame('pending', $rencana->fresh()->status_verifikasi);
        $this->assertSame($plt->id, (int) $rencana->fresh()->disetujui_kabid_oleh);

        $this->actingAs($admin)
            ->post(route('delegasi-kabid.deactivate', $delegasi))
            ->assertRedirect();

        $this->assertFalse($plt->fresh()->canValidateBidang($bidang->id));
    }

    public function test_batch_verify_processes_valid_and_skips_self_approval(): void
    {
        $bidang = Bidang::factory()->create();
        $risiko = Risiko::factory()->create(['bidang_id' => $bidang->id, 'is_aktif' => true]);
        $pic = $this->makeUser('UMUM', $bidang->id);
        $kabid = $this->makeUser('KEPALA_BIDANG', $bidang->id);

        $validRencana = RencanaMitigasi::create([
            'risiko_id' => $risiko->id,
            'nomor_rencana' => 1,
            'user_id' => $pic->id,
            'deskripsi_rencana' => 'Rencana valid',
            'status_verifikasi' => 'pending_kabid',
        ]);
        $ownRencana = RencanaMitigasi::create([
            'risiko_id' => $risiko->id,
            'nomor_rencana' => 2,
            'user_id' => $kabid->id,
            'deskripsi_rencana' => 'Rencana milik kabid sendiri',
            'status_verifikasi' => 'pending_kabid',
        ]);

        $this->actingAs($kabid)
            ->post(route('persetujuan.batch-verify'), [
                'subject_type' => 'rencana',
                'ids' => [$validRencana->id, $ownRencana->id],
                'status_verifikasi' => 'approved',
            ])
            ->assertRedirect();

        $this->assertSame('pending', $validRencana->fresh()->status_verifikasi);
        $this->assertSame('pending_kabid', $ownRencana->fresh()->status_verifikasi);
        $this->assertTrue(
            RiwayatPerubahan::query()
                ->where('model_type', 'rencana')
                ->where('model_id', $validRencana->id)
                ->where('aksi', 'kabid_approved')
                ->exists()
        );
    }

    public function test_strict_admin_skki_separation_flag(): void
    {
        $admin = new User(['role' => 'ADMIN']);
        $skki = new User(['role' => 'SKKI']);

        config(['governance.strict_admin_skki_separation' => false]);
        $this->assertTrue($admin->canManageSystem());
        $this->assertTrue($admin->canApproveRiskSubstantive());
        $this->assertTrue($skki->canManageSystem());
        $this->assertTrue($skki->canApproveRiskSubstantive());

        config(['governance.strict_admin_skki_separation' => true]);
        $this->assertTrue($admin->canManageSystem());
        $this->assertFalse($admin->canApproveRiskSubstantive());
        $this->assertFalse($skki->canManageSystem());
        $this->assertTrue($skki->canApproveRiskSubstantive());
    }

    private int $userSeq = 0;

    private function makeUser(string $role, ?int $bidangId = null): User
    {
        $this->userSeq++;
        $slug = strtolower($role)."-gov-{$this->userSeq}";

        return User::create([
            'name' => "User {$role} {$this->userSeq}",
            'username' => $slug,
            'email' => "{$slug}@example.test",
            'password' => 'password',
            'role' => $role,
            'bidang_id' => $bidangId,
        ]);
    }
}
