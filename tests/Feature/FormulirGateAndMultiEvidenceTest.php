<?php

namespace Tests\Feature;

use App\Models\Bidang;
use App\Models\FormulirMitigasi;
use App\Models\IndikatorRisiko;
use App\Models\PemantauanIru;
use App\Models\ProgresMitigasi;
use App\Models\RencanaMitigasi;
use App\Models\Risiko;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class FormulirGateAndMultiEvidenceTest extends TestCase
{
    use RefreshDatabase;

    public function test_pic_is_blocked_from_progres_and_iru_until_formulir_mitigasi_is_approved(): void
    {
        Storage::fake('local');

        $bidang = Bidang::create(['kode' => 'PPA1', 'nama' => 'Bidang PPA I']);
        $pic = User::create([
            'name' => 'PIC PPA1',
            'username' => 'pic-gate-test',
            'email' => 'pic-gate@example.test',
            'password' => 'password',
            'role' => 'PPA_I',
            'bidang_id' => $bidang->id,
        ]);

        $risiko = Risiko::create([
            'bidang_id' => $bidang->id,
            'kejadian_risiko' => 'Risiko Uji Gate Formulir',
            'sasaran' => 'Sasaran Uji',
            'jenis_risiko' => 'downside',
            'level_kemungkinan' => 3,
            'level_dampak' => 3,
            'tahun' => 2026,
            'triwulan' => 1,
            'is_aktif' => true,
        ]);
        $rencana = RencanaMitigasi::create([
            'risiko_id' => $risiko->id,
            'nomor_rencana' => 1,
            'deskripsi_rencana' => '<p>Rencana Aksi 1</p>',
            'status_verifikasi' => 'approved',
        ]);
        $indikator = IndikatorRisiko::create([
            'risiko_id' => $risiko->id,
            'nama_indikator' => 'IRU Uji Gate',
            'satuan' => '%',
            'polarisasi' => 'minimize',
            'batas_aman' => 5,
            'batas_atas' => 10,
            'periode_pemantauan' => 'bulanan',
        ]);

        // 1. Belum ada Formulir Mitigasi -> diblokir untuk Rencana, Progres & IRU
        $this->actingAs($pic)->get(route('risiko.show', $risiko))
            ->assertOk()
            ->assertSee('Pengisian Rencana Mitigasi Dikunci')
            ->assertSee('Pengisian Progres Mitigasi Dikunci')
            ->assertSee('Pengisian IRU dikunci');

        $this->actingAs($pic)->post(route('rencana.store', $risiko), [
            'deskripsi_rencana' => '<p>Rencana coba-coba sebelum approve</p>',
            'bukti_mitigasi' => [UploadedFile::fake()->create('r1.pdf', 10, 'application/pdf')],
        ])->assertSessionHasErrors('formulir_mitigasi');

        $this->actingAs($pic)->post(route('progres.store', $rencana), [
            'bulan' => 3,
            'tahun' => 2026,
            'deskripsi_progres' => '<p>Progres coba-coba</p>',
            'bukti_mitigasi' => [UploadedFile::fake()->create('b1.pdf', 10, 'application/pdf')],
        ])->assertSessionHasErrors('formulir_mitigasi');

        $this->actingAs($pic)
            ->from(route('risiko.show', $risiko))
            ->post(route('pemantauan-iru.store', $indikator), [
                'bulan' => 3,
                'tahun' => 2026,
                'tanggal_pengukuran' => '2026-03-15',
                'nilai_aktual' => 4,
                'bukti_iru' => [UploadedFile::fake()->create('i1.pdf', 10, 'application/pdf')],
            ])
            ->assertRedirect()
            ->assertSessionHasErrors('formulir_mitigasi');

        // 2. Formulir Mitigasi masih pending -> tetap diblokir
        $formulir = FormulirMitigasi::create([
            'risiko_id' => $risiko->id,
            'opsi_mitigasi' => 'Mengurangi KEMUNGKINAN Terjadinya Risiko',
            'rencana_aksi' => 'Aksi 1',
            'output' => 'Laporan kegiatan',
            'target' => '100%',
            'status_verifikasi' => 'pending',
        ]);

        $this->actingAs($pic)->post(route('progres.store', $rencana), [
            'bulan' => 3,
            'tahun' => 2026,
            'deskripsi_progres' => '<p>Progres saat pending</p>',
            'bukti_mitigasi' => [UploadedFile::fake()->create('b1.pdf', 10, 'application/pdf')],
        ])->assertSessionHasErrors('formulir_mitigasi');

        // 3. Admin menyetujui Formulir Mitigasi -> PIC dapat upload hingga 5 bukti (6 ditolak)
        $formulir->update(['status_verifikasi' => 'approved']);

        $enamFile = collect(range(1, 6))
            ->map(fn ($n) => UploadedFile::fake()->create("f{$n}.pdf", 10, 'application/pdf'))
            ->all();

        $this->actingAs($pic)->post(route('rencana.store', $risiko), [
            'deskripsi_rencana' => '<p>Rencana 6 bukti</p>',
            'bukti_mitigasi' => $enamFile,
        ])->assertSessionHasErrors('bukti_mitigasi');

        $limaFileRencana = collect(range(1, 5))
            ->map(fn ($n) => UploadedFile::fake()->create("r{$n}.pdf", 10, 'application/pdf'))
            ->all();

        $this->actingAs($pic)->post(route('rencana.store', $risiko), [
            'deskripsi_rencana' => '<p>Rencana 5 bukti valid</p>',
            'bukti_mitigasi' => $limaFileRencana,
        ])->assertRedirect()->assertSessionHasNoErrors();

        $rencanaBaru = RencanaMitigasi::latest('id')->firstOrFail();
        $this->assertCount(5, $rencanaBaru->semuaBuktiPaths());
        $this->actingAs($pic)->get(route('rencana.evidence', ['rencana' => $rencanaBaru, 'index' => 4]))->assertOk();

        // Setelah PIC menambah rencana, sinkronisasi mengubah formulir ke pending -> approve kembali oleh Admin sebelum uji progres & IRU
        $formulir->refresh()->update(['status_verifikasi' => 'approved']);

        $this->actingAs($pic)->post(route('progres.store', $rencana), [
            'bulan' => 3,
            'tahun' => 2026,
            'deskripsi_progres' => '<p>Progres 6 bukti</p>',
            'bukti_mitigasi' => $enamFile,
        ])->assertSessionHasErrors('bukti_mitigasi');

        $this->actingAs($pic)->post(route('pemantauan-iru.store', $indikator), [
            'bulan' => 3,
            'tahun' => 2026,
            'tanggal_pengukuran' => '2026-03-15',
            'nilai_aktual' => 4,
            'bukti_iru' => $enamFile,
        ])->assertSessionHasErrors('bukti_iru');

        $limaFileProgres = collect(range(1, 5))
            ->map(fn ($n) => UploadedFile::fake()->create("p{$n}.pdf", 10, 'application/pdf'))
            ->all();

        $this->actingAs($pic)->post(route('progres.store', $rencana), [
            'bulan' => 3,
            'tahun' => 2026,
            'deskripsi_progres' => '<p>Progres 5 bukti valid</p>',
            'bukti_mitigasi' => $limaFileProgres,
        ])->assertRedirect()->assertSessionHasNoErrors();

        $progres = ProgresMitigasi::firstOrFail();
        $this->assertCount(5, $progres->semuaBuktiPaths());
        $this->actingAs($pic)->get(route('progres.evidence', ['progres' => $progres, 'index' => 4]))->assertOk();

        $limaFileIru = collect(range(1, 5))
            ->map(fn ($n) => UploadedFile::fake()->create("iru{$n}.pdf", 10, 'application/pdf'))
            ->all();

        $this->actingAs($pic)->post(route('pemantauan-iru.store', $indikator), [
            'bulan' => 3,
            'tahun' => 2026,
            'tanggal_pengukuran' => '2026-03-15',
            'nilai_aktual' => 4,
            'bukti_iru' => $limaFileIru,
        ])->assertRedirect()->assertSessionHasNoErrors();

        $ukur = PemantauanIru::firstOrFail();
        $this->assertCount(5, $ukur->semuaBuktiPaths());
        $this->actingAs($pic)->get(route('pemantauan-iru.evidence', ['pemantauanIru' => $ukur, 'index' => 4]))->assertOk();
    }
}
