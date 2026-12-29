<?php

namespace Tests\Feature;

use App\Models\Bidang;
use App\Models\PermintaanPersetujuan;
use App\Models\FormulirMitigasi;
use App\Models\Risiko;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class IruLedMonitoringTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_indicator_with_ordered_minimize_thresholds(): void
    {
        $risiko = Risiko::factory()->create();
        $admin = $this->adminUser();

        $this->actingAs($admin)
            ->post(route('indikator-iru.store', $risiko), $this->minimizeIndicatorData())
            ->assertRedirect();

        $this->assertDatabaseHas('indikator_risiko', [
            'risiko_id' => $risiko->id,
            'nama_indikator' => 'Persentase kesalahan',
            'polarisasi' => 'minimize',
            'batas_aman' => 10,
            'batas_atas' => 20,
            'batas_bawah' => null,
        ]);
    }

    #[DataProvider('invalidThresholds')]
    public function test_indicator_rejects_thresholds_in_wrong_order(array $changes): void
    {
        $risiko = Risiko::factory()->create();
        $user = $this->adminUser();
        $data = array_replace($this->minimizeIndicatorData(), $changes);

        $this->actingAs($user)
            ->from(route('risiko.show', $risiko))
            ->post(route('indikator-iru.store', $risiko), $data)
            ->assertSessionHasErrors([
                'polarisasi' => 'Urutan ambang harus konsisten dengan polarisasi dan rentang status IRU.',
            ]);

        $this->assertDatabaseCount('indikator_risiko', 0);
    }

    public static function invalidThresholds(): array
    {
        return [
            'minimize boundaries reversed' => [[
                'batas_aman' => 20,
                'batas_atas' => 10,
            ]],
            'maximize boundaries reversed' => [[
                'polarisasi' => 'maximize',
                'batas_aman' => 10,
                'batas_bawah' => 20,
            ]],
            'stabilize safe range reversed' => [[
                'polarisasi' => 'stabilize',
                'batas_aman_bawah' => 60,
                'batas_aman_atas' => 40,
                'batas_bawah' => 30,
                'batas_atas' => 70,
            ]],
        ];
    }

    public function test_indicator_rejects_thresholds_with_more_than_four_decimal_places(): void
    {
        $risiko = Risiko::factory()->create();
        $user = $this->adminUser();
        $data = $this->minimizeIndicatorData();
        $data['batas_aman'] = '10.12345';

        $this->actingAs($user)
            ->from(route('risiko.show', $risiko))
            ->post(route('indikator-iru.store', $risiko), $data)
            ->assertSessionHasErrors('batas_aman');

        $this->assertDatabaseCount('indikator_risiko', 0);
    }

    public function test_non_admin_users_cannot_manage_iru_indicators(): void
    {
        $risiko = Risiko::factory()->create();
        $fieldUser = $this->userFor($risiko->bidang);
        $skki = User::create([
            'name' => 'SKKI',
            'username' => 'skki-no-iru',
            'email' => 'skki-no-iru@example.test',
            'password' => 'password',
            'role' => 'SKKI',
        ]);
        $existing = $risiko->indikatorIru()->create($this->minimizeIndicatorData());

        foreach ([$fieldUser, $skki] as $actor) {
            $this->actingAs($actor)
                ->get(route('risiko.show', $risiko))
                ->assertOk()
                ->assertDontSee('+ Tambah Indikator IRU');

            $this->actingAs($actor)
                ->post(route('indikator-iru.store', $risiko), array_replace($this->minimizeIndicatorData(), [
                    'nama_indikator' => 'Indikator baru '.$actor->role,
                ]))
                ->assertForbidden();

            $this->actingAs($actor)
                ->put(route('indikator-iru.update', $existing), $this->minimizeIndicatorData())
                ->assertForbidden();

            $this->actingAs($actor)
                ->delete(route('indikator-iru.destroy', $existing))
                ->assertForbidden();
        }

        $this->assertDatabaseCount('indikator_risiko', 1);
    }

    public function test_non_admin_must_attach_evidence_when_recording_actual_iru_value(): void
    {
        $this->travelTo('2026-06-15 12:00:00');
        Storage::fake('local');
        $risiko = Risiko::factory()->create();
        $fieldUser = $this->userFor($risiko->bidang);
        $otherFieldUser = $this->userFor(Bidang::factory()->create());
        $indikator = $risiko->indikatorIru()->create($this->minimizeIndicatorData());

        // Tanpa upload bukti -> ditolak
        $this->actingAs($fieldUser)
            ->from(route('risiko.show', $risiko))
            ->post(route('pemantauan-iru.store', tap($indikator, fn ($i) => FormulirMitigasi::updateOrCreate(['risiko_id' => $i->risiko_id], ['opsi_mitigasi' => 'Mengurangi KEMUNGKINAN Terjadinya Risiko', 'rencana_aksi' => 'Aksi 1',
            'output' => 'Laporan kegiatan',
            'target' => '100%', 'status_verifikasi' => 'approved']))), [
                'triwulan' => 2,
                'tahun' => 2026,
                'tanggal_pengukuran' => '2026-05-01',
                'nilai_aktual' => 8,
            ])
            ->assertSessionHasErrors('bukti_iru');
        $this->assertDatabaseCount('pemantauan_iru', 0);

        // Dengan upload bukti -> berhasil & bukti privat hanya bisa diunduh bidang sendiri / privileged
        $this->actingAs($fieldUser)
            ->post(route('pemantauan-iru.store', tap($indikator, fn ($i) => FormulirMitigasi::updateOrCreate(['risiko_id' => $i->risiko_id], ['opsi_mitigasi' => 'Mengurangi KEMUNGKINAN Terjadinya Risiko', 'rencana_aksi' => 'Aksi 1',
            'output' => 'Laporan kegiatan',
            'target' => '100%', 'status_verifikasi' => 'approved']))), [
                'triwulan' => 2,
                'tahun' => 2026,
                'tanggal_pengukuran' => '2026-05-01',
                'nilai_aktual' => 8,
                'bukti_iru' => UploadedFile::fake()->create('bukti-iru.pdf', 20, 'application/pdf'),
            ])
            ->assertRedirect();

        $measurement = $indikator->pemantauanIru()->firstOrFail();
        $this->assertNotNull($measurement->bukti_path);
        Storage::disk('local')->assertExists($measurement->bukti_path);

        $this->actingAs($fieldUser)->get(route('pemantauan-iru.evidence', $measurement))->assertOk();
        $this->actingAs($otherFieldUser)->get(route('pemantauan-iru.evidence', $measurement))->assertForbidden();
    }

    public function test_waspada_iru_suggests_reviewing_likelihood_without_changing_risk(): void
    {
        $this->travelTo('2026-06-15 12:00:00');
        Storage::fake('local');
        $risiko = Risiko::factory()->create(['level_kemungkinan' => 2]);
        $user = $this->userFor($risiko->bidang);
        $indikator = $risiko->indikatorIru()->create($this->minimizeIndicatorData());

        $this->actingAs($user)
            ->post(route('pemantauan-iru.store', tap($indikator, fn ($i) => FormulirMitigasi::updateOrCreate(['risiko_id' => $i->risiko_id], ['opsi_mitigasi' => 'Mengurangi KEMUNGKINAN Terjadinya Risiko', 'rencana_aksi' => 'Aksi 1',
            'output' => 'Laporan kegiatan',
            'target' => '100%', 'status_verifikasi' => 'approved']))), [
                'triwulan' => 2,
                'tahun' => 2026,
                'tanggal_pengukuran' => '2026-05-01',
                'nilai_aktual' => 15,
                'jenis_pegawai_perbaikan' => 'Analis pelayanan',
                'jumlah_pegawai_perbaikan' => 3,
                'catatan_evaluasi' => 'Waktu layanan membaik.',
                'bukti_iru' => UploadedFile::fake()->create('bukti-waspada.pdf', 20, 'application/pdf'),
            ])
            ->assertRedirect();

        $measurement = $indikator->pemantauanIru()->firstOrFail();
        $this->assertSame('pending_kabid', $measurement->status_verifikasi);
        $kabid = User::create([
            'name' => 'Kepala Bidang 1',
            'username' => 'waspada-kabid',
            'email' => 'waspada-kabid@example.test',
            'password' => 'password',
            'role' => 'KEPALA_BIDANG',
            'bidang_id' => $risiko->bidang_id,
        ]);
        $this->actingAs($kabid)->post(route('pemantauan-iru.verify', $measurement), [
            'status_verifikasi' => 'approved',
        ])->assertRedirect();
        $this->assertSame('pending', $measurement->fresh()->status_verifikasi);
        $admin = User::create([
            'name' => 'Admin IRU',
            'username' => 'admin-waspada-verify',
            'email' => 'admin-waspada-verify@example.test',
            'password' => 'password',
            'role' => 'ADMIN',
        ]);
        $this->actingAs($admin)->post(route('pemantauan-iru.verify', $measurement), [
            'status_verifikasi' => 'approved',
        ])->assertRedirect();

        $this->actingAs($user)->get(route('risiko.show', [
            'risiko' => $risiko,
            'triwulan' => 2,
            'tahun' => 2026,
        ]))
            ->assertOk()
            ->assertSee('Waspada')
            ->assertSee('LK 2 → 3')
            ->assertSee('Perlu meninjau kembali estimasi Level Kemungkinan (LK)')
            ->assertSee('Perbaikan: Analis pelayanan')
            ->assertSee('Waktu layanan membaik.');

        $this->assertSame(2, (int) $risiko->fresh()->level_kemungkinan);
        $this->assertDatabaseHas('pemantauan_iru', [
            'jenis_pegawai_perbaikan' => 'Analis pelayanan',
            'jumlah_pegawai_perbaikan' => 3,
            'catatan_evaluasi' => 'Waktu layanan membaik.',
        ]);
    }

    public function test_measurement_date_must_match_selected_quarter(): void
    {
        $this->travelTo('2026-06-15 12:00:00');
        $risiko = Risiko::factory()->create();
        $user = $this->userFor($risiko->bidang);
        $indikator = $risiko->indikatorIru()->create($this->minimizeIndicatorData());

        $this->actingAs($user)
            ->from(route('risiko.show', $risiko))
            ->post(route('pemantauan-iru.store', tap($indikator, fn ($i) => FormulirMitigasi::updateOrCreate(['risiko_id' => $i->risiko_id], ['opsi_mitigasi' => 'Mengurangi KEMUNGKINAN Terjadinya Risiko', 'rencana_aksi' => 'Aksi 1',
            'output' => 'Laporan kegiatan',
            'target' => '100%', 'status_verifikasi' => 'approved']))), [
                'triwulan' => 2,
                'tahun' => 2026,
                'tanggal_pengukuran' => '2026-03-31',
                'nilai_aktual' => 15,
                'bukti_iru' => UploadedFile::fake()->create('bukti.pdf', 20, 'application/pdf'),
            ])
            ->assertSessionHasErrors('tanggal_pengukuran');

        $this->assertDatabaseCount('pemantauan_iru', 0);
    }

    public function test_measurement_rejects_an_invalid_improvement_employee_count(): void
    {
        $this->travelTo('2026-06-15 12:00:00');
        $risiko = Risiko::factory()->create();
        $user = $this->userFor($risiko->bidang);
        $indikator = $risiko->indikatorIru()->create($this->minimizeIndicatorData());

        $this->actingAs($user)
            ->from(route('risiko.show', $risiko))
            ->post(route('pemantauan-iru.store', tap($indikator, fn ($i) => FormulirMitigasi::updateOrCreate(['risiko_id' => $i->risiko_id], ['opsi_mitigasi' => 'Mengurangi KEMUNGKINAN Terjadinya Risiko', 'rencana_aksi' => 'Aksi 1',
            'output' => 'Laporan kegiatan',
            'target' => '100%', 'status_verifikasi' => 'approved']))), [
                'triwulan' => 2,
                'tahun' => 2026,
                'tanggal_pengukuran' => '2026-05-01',
                'nilai_aktual' => 15,
                'jumlah_pegawai_perbaikan' => 0,
            ])
            ->assertSessionHasErrors('jumlah_pegawai_perbaikan');

        $this->assertDatabaseCount('pemantauan_iru', 0);
    }

    public function test_latest_semiannual_iru_measurement_is_used_for_the_next_quarter(): void
    {
        $this->travelTo('2026-06-15 12:00:00');
        $risiko = Risiko::factory()->create(['level_kemungkinan' => 2]);
        $user = $this->userFor($risiko->bidang);
        $indikator = $risiko->indikatorIru()->create(array_replace(
            $this->minimizeIndicatorData(),
            ['periode_pemantauan' => 'semesteran']
        ));
        $indikator->pemantauanIru()->create([
            'tanggal_pengukuran' => '2026-03-31',
            'nilai_aktual' => 15,
        ]);

        $this->actingAs($user)
            ->get(route('risiko.show', [
                'risiko' => $risiko,
                'triwulan' => 2,
                'tahun' => 2026,
            ]))
            ->assertOk()
            ->assertSee('31/03/2026 | 15.0000 (Waspada)')
            ->assertSee('LK 2 → 3');
    }

    public function test_led_event_triggers_review_and_flags_late_extraordinary_report(): void
    {
        $this->travelTo('2026-06-15 12:00:00');
        Storage::fake('local');
        $risiko = Risiko::factory()->create(['level_kemungkinan' => 3]);
        $user = $this->userFor($risiko->bidang);

        $this->actingAs($user)
            ->post(route('kejadian-led.store', $risiko), [
                'terjadi_pada' => '2026-06-13 08:00:00',
                'uraian_kejadian' => 'Gangguan layanan',
                'dampak' => 'Pelayanan tertunda',
                'kejadian_luar_biasa' => true,
                'bukti_kejadian' => UploadedFile::fake()->create('bukti.pdf', 20, 'application/pdf'),
            ])
            ->assertRedirect();

        $event = $risiko->kejadianLed()->firstOrFail();
        $this->assertSame('pending_kabid', $event->status_verifikasi);
        $this->assertNull($event->disetujui_kabid_oleh);
        $this->assertNull($event->diverifikasi_oleh);

        $kabid = User::create([
            'name' => 'Kepala Bidang 2',
            'username' => 'led-kabid',
            'email' => 'led-kabid@example.test',
            'password' => 'password',
            'role' => 'KEPALA_BIDANG',
            'bidang_id' => $risiko->bidang_id,
        ]);
        $this->actingAs($kabid)
            ->post(route('kejadian-led.verify', $event), [
                'status_verifikasi' => 'approved',
            ])
            ->assertRedirect();
        $this->assertSame('pending', $event->fresh()->status_verifikasi);

        $admin = $this->adminUser();
        $this->actingAs($admin)
            ->post(route('kejadian-led.verify', $event), [
                'status_verifikasi' => 'approved',
            ])
            ->assertRedirect();

        $this->assertSame('approved', $event->fresh()->status_verifikasi);
        $this->assertSame($admin->id, (int) $event->fresh()->diverifikasi_oleh);

        $this->actingAs($user)->get(route('risiko.show', [
            'risiko' => $risiko,
            'triwulan' => 2,
            'tahun' => 2026,
        ]))
            ->assertOk()
            ->assertSee('Terdapat 1 kejadian LED')
            ->assertSee('LK 3 → 4')
            ->assertSee('Terlambat dilaporkan');

        $this->assertTrue($event->terlambatDilaporkan());
        $this->assertSame(3, (int) $risiko->fresh()->level_kemungkinan);
    }

    public function test_led_report_cannot_be_recorded_before_event_time(): void
    {
        $this->travelTo('2026-06-15 12:00:00');
        $risiko = Risiko::factory()->create();
        $user = $this->userFor($risiko->bidang);
        $admin = User::create([
            'name' => 'Admin',
            'username' => 'admin-report-invalid',
            'email' => 'admin-report-invalid@example.test',
            'password' => 'password',
            'role' => 'ADMIN',
        ]);
        $event = $risiko->kejadianLed()->create([
            'user_id' => $user->id,
            'terjadi_pada' => '2026-06-13 08:00:00',
            'uraian_kejadian' => 'Gangguan layanan',
            'dampak' => 'Pelayanan tertunda',
            'kejadian_luar_biasa' => true,
        ]);

        $this->actingAs($admin)
            ->from(route('risiko.show', $risiko))
            ->put(route('kejadian-led.report', $event), [
                'dilaporkan_pada' => '2026-06-13 07:59:00',
            ])
            ->assertSessionHasErrors('dilaporkan_pada');

        $this->assertNull($event->fresh()->dilaporkan_pada);
    }

    public function test_extraordinary_led_event_can_be_reported_within_one_day(): void
    {
        $this->travelTo('2026-06-15 12:00:00');
        $risiko = Risiko::factory()->create();
        $user = $this->userFor($risiko->bidang);
        $admin = User::create([
            'name' => 'Admin',
            'username' => 'admin-report-valid',
            'email' => 'admin-report-valid@example.test',
            'password' => 'password',
            'role' => 'ADMIN',
        ]);
        $event = $risiko->kejadianLed()->create([
            'user_id' => $user->id,
            'terjadi_pada' => '2026-06-13 08:00:00',
            'uraian_kejadian' => 'Gangguan layanan',
            'dampak' => 'Pelayanan tertunda',
            'kejadian_luar_biasa' => true,
        ]);

        $this->actingAs($admin)
            ->put(route('kejadian-led.report', $event), [
                'dilaporkan_pada' => '2026-06-14 08:00:00',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('kejadian_led', [
            'id' => $event->id,
            'dilaporkan_pada' => '2026-06-14 08:00:00',
        ]);
        $this->assertFalse($event->fresh()->terlambatDilaporkan());
    }

    public function test_user_cannot_create_led_event_for_another_field(): void
    {
        $risiko = Risiko::factory()->create();
        $user = $this->userFor(Bidang::factory()->create());

        $this->actingAs($user)
            ->post(route('kejadian-led.store', $risiko), [
                'terjadi_pada' => now()->subHour()->format('Y-m-d H:i:s'),
                'uraian_kejadian' => 'Gangguan layanan',
                'dampak' => 'Pelayanan tertunda',
                'kejadian_luar_biasa' => false,
            ])
            ->assertForbidden();

        $this->assertDatabaseCount('kejadian_led', 0);
    }

    public function test_field_user_must_attach_evidence_to_an_led_submission(): void
    {
        $risiko = Risiko::factory()->create();
        $user = $this->userFor($risiko->bidang);

        $this->actingAs($user)
            ->from(route('risiko.show', $risiko))
            ->post(route('kejadian-led.store', $risiko), [
                'terjadi_pada' => now()->subHour()->format('Y-m-d H:i:s'),
                'uraian_kejadian' => 'Gangguan layanan',
                'dampak' => 'Pelayanan tertunda',
                'kejadian_luar_biasa' => false,
            ])
            ->assertSessionHasErrors('bukti_kejadian');

        $this->assertDatabaseCount('kejadian_led', 0);
    }

    public function test_field_user_risk_edit_is_applied_only_after_approval(): void
    {
        $risiko = Risiko::factory()->create(['kejadian_risiko' => Risiko::DAFTAR_KEJADIAN_RISIKO[1]]);
        $user = $this->userFor($risiko->bidang);

        // Sesuai aturan QA terbaru, PIC bidang tidak diperbolehkan mengubah master kejadian risiko
        $this->actingAs($user)
            ->put(route('risiko.update', $risiko), [
                'sasaran' => $risiko->sasaran,
                'kejadian_risiko' => Risiko::DAFTAR_KEJADIAN_RISIKO[2],
                'jenis_risiko' => $risiko->jenis_risiko,
                'level_kemungkinan' => $risiko->level_kemungkinan,
                'level_dampak' => $risiko->level_dampak,
                'triwulan' => $risiko->triwulan,
                'tahun' => $risiko->tahun,
                'kategori_risiko' => $risiko->kategori_risiko,
                'bobot_area_dampak' => $risiko->bobot_area_dampak,
            ])
            ->assertForbidden();

        $this->assertSame(Risiko::DAFTAR_KEJADIAN_RISIKO[1], $risiko->fresh()->kejadian_risiko);
    }

    public function test_field_user_recommendation_edits_and_deletes_require_approval(): void
    {
        $risiko = Risiko::factory()->create();
        $user = $this->userFor($risiko->bidang);
        $recommendation = $risiko->rekomendasiRisiko()->create([
            'triwulan' => 1,
            'tahun' => 2026,
            'deskripsi_rekomendasi' => 'Rekomendasi supervisor.',
        ]);

        $this->actingAs($user)
            ->put(route('rekomendasi.update', $recommendation), [
                'triwulan' => 1,
                'tahun' => 2026,
                'deskripsi_rekomendasi' => 'Tidak boleh diubah.',
            ])
            ->assertRedirect();

        $this->assertSame('Rekomendasi supervisor.', $recommendation->fresh()->deskripsi_rekomendasi);
        $request = PermintaanPersetujuan::query()->firstOrFail();
        $admin = User::create([
            'name' => 'Admin',
            'username' => 'admin-recommendation-approval',
            'email' => 'admin-recommendation-approval@example.test',
            'password' => 'password',
            'role' => 'ADMIN',
        ]);
        $this->actingAs($admin)->post(route('persetujuan.approve', $request))->assertRedirect();
        $this->assertSame('Tidak boleh diubah.', $recommendation->fresh()->deskripsi_rekomendasi);

        $this->actingAs($user)->delete(route('rekomendasi.destroy', $recommendation))->assertRedirect();
        $deleteRequest = PermintaanPersetujuan::query()->where('status', 'pending')->firstOrFail();
        $this->actingAs($admin)->post(route('persetujuan.approve', $deleteRequest))->assertRedirect();
        $this->assertDatabaseMissing('rekomendasi_risiko', ['id' => $recommendation->id]);
    }

    public function test_field_user_change_to_actual_iru_value_requires_supervisor_approval(): void
    {
        Storage::fake('local');
        $risiko = Risiko::factory()->create();
        \App\Models\FormulirMitigasi::create([
            'risiko_id' => $risiko->id,
            'opsi_mitigasi' => 'Mengurangi KEMUNGKINAN Terjadinya Risiko',
            'rencana_aksi' => 'Aksi 1',
            'output' => 'Laporan kegiatan',
            'target' => '100%',
            'status_verifikasi' => 'approved',
        ]);
        $user = $this->userFor($risiko->bidang);
        $indikator = $risiko->indikatorIru()->create($this->minimizeIndicatorData());
        $measurement = $indikator->pemantauanIru()->create([
            'user_id' => $user->id,
            'tanggal_pengukuran' => '2026-05-01',
            'nilai_aktual' => 15,
        ]);

        $this->actingAs($user)
            ->put(route('pemantauan-iru.update', $measurement), [
                'triwulan' => 2,
                'tahun' => 2026,
                'tanggal_pengukuran' => '2026-05-01',
                'nilai_aktual' => 9,
                'catatan' => 'Nilai dikoreksi.',
                'jenis_pegawai_perbaikan' => 'Analis layanan',
                'jumlah_pegawai_perbaikan' => 3,
                'catatan_evaluasi' => 'Waktu penyelesaian membaik.',
                'bukti_iru' => UploadedFile::fake()->create('koreksi-iru.pdf', 20, 'application/pdf'),
            ])
            ->assertRedirect()
            ->assertSessionHas('success', 'Perubahan nilai aktual IRU diajukan untuk persetujuan Admin atau SKKI.');

        $this->assertSame('15.0000', $measurement->fresh()->nilai_aktual);

        $admin = User::create([
            'name' => 'Supervisor',
            'username' => 'supervisor-iru-approval',
            'email' => 'supervisor-iru-approval@example.test',
            'password' => 'password',
            'role' => 'SKKI',
        ]);
        $kabid = User::create([
            'name' => 'Kepala Bidang 3',
            'username' => 'iru-change-kabid',
            'email' => 'iru-change-kabid@example.test',
            'password' => 'password',
            'role' => 'KEPALA_BIDANG',
            'bidang_id' => $risiko->bidang_id,
        ]);
        $request = PermintaanPersetujuan::query()->firstOrFail();
        $this->assertSame('pending_kabid', $request->status);

        $this->actingAs($kabid)
            ->post(route('persetujuan.approve', $request))
            ->assertRedirect();
        $this->assertSame('pending', $request->fresh()->status);

        $this->actingAs($admin)
            ->post(route('persetujuan.approve', $request))
            ->assertRedirect();

        $this->assertSame('9.0000', $measurement->fresh()->nilai_aktual);
        $this->assertSame('Analis layanan', $measurement->fresh()->jenis_pegawai_perbaikan);
        $this->assertSame(3, $measurement->fresh()->jumlah_pegawai_perbaikan);
        $this->assertSame('Waktu penyelesaian membaik.', $measurement->fresh()->catatan_evaluasi);
        $this->assertDatabaseHas('permintaan_persetujuans', [
            'id' => $request->id,
            'status' => 'approved',
            'reviewed_by' => $admin->id,
        ]);

        $this->actingAs($user)
            ->delete(route('pemantauan-iru.destroy', $measurement))
            ->assertRedirect();
        $this->assertDatabaseHas('pemantauan_iru', ['id' => $measurement->id]);
        $deleteRequest = PermintaanPersetujuan::query()->where('status', 'pending_kabid')->firstOrFail();
        $this->actingAs($kabid)
            ->post(route('persetujuan.approve', $deleteRequest))
            ->assertRedirect();
        $this->assertSame('pending', $deleteRequest->fresh()->status);

        $this->actingAs($admin)
            ->post(route('persetujuan.approve', $deleteRequest))
            ->assertRedirect();
        $this->assertDatabaseMissing('pemantauan_iru', ['id' => $measurement->id]);
    }

    public function test_field_user_can_submit_mitigation_plan_with_private_evidence_for_validation(): void
    {
        Storage::fake('local');
        $risiko = Risiko::factory()->create();
        FormulirMitigasi::updateOrCreate(['risiko_id' => $risiko->id], [
            'opsi_mitigasi' => 'Mengurangi KEMUNGKINAN Terjadinya Risiko',
            'rencana_aksi' => 'Aksi 1',
            'output' => 'Laporan kegiatan',
            'target' => '100%',
            'status_verifikasi' => 'approved',
        ]);
        $user = $this->userFor($risiko->bidang);

        $this->actingAs($user)
            ->post(route('rencana.store', $risiko), [
                'deskripsi_rencana' => 'Rencana baru.',
                'bukti_mitigasi' => UploadedFile::fake()->create('rencana.pdf', 20, 'application/pdf'),
            ])
            ->assertRedirect();

        FormulirMitigasi::updateOrCreate(['risiko_id' => $risiko->id], [
            'opsi_mitigasi' => 'Mengurangi KEMUNGKINAN Terjadinya Risiko',
            'rencana_aksi' => 'Aksi 1',
            'output' => 'Laporan kegiatan',
            'target' => '100%',
            'status_verifikasi' => 'approved',
        ]);

        $rencana = $risiko->rencana()->firstOrFail();
        $this->assertSame('pending_kabid', $rencana->status_verifikasi);
        $this->assertSame($user->id, $rencana->user_id);
        Storage::disk('local')->assertExists($rencana->bukti_path);

        $otherField = $this->userFor(Bidang::factory()->create());
        $this->actingAs($user)
            ->get(route('risiko.show', $risiko))
            ->assertOk()
            ->assertSee('Tambah Rencana')
            ->assertSee('Tambah Progres');
        $this->get(route('rencana.evidence', $rencana))->assertOk();
        $this->actingAs($otherField)->get(route('rencana.evidence', $rencana))->assertForbidden();

        $this->assertDatabaseHas('rencana_mitigasi', [
            'id' => $rencana->id,
            'status_verifikasi' => 'pending_kabid',
        ]);
    }

    public function test_rich_text_plan_is_sanitized_when_created_and_updated(): void
    {
        Storage::fake('local');
        $risiko = Risiko::factory()->create();
        $user = $this->userFor($risiko->bidang);
        FormulirMitigasi::updateOrCreate(['risiko_id' => $risiko->id], [
            'opsi_mitigasi' => 'Mengurangi KEMUNGKINAN Terjadinya Risiko',
            'rencana_aksi' => 'Aksi 1',
            'output' => 'Laporan kegiatan',
            'target' => '100%',
            'status_verifikasi' => 'approved',
        ]);
        $description = '<p onclick="alert(1)">Rencana&nbsp;<strong>aman</strong> <a href="javascript:alert(2)" onclick="alert(3)">tautan buruk</a> <a href="https://example.com/panduan">tautan aman</a></p><script>alert(4)</script>';

        $this->actingAs($user)
            ->post(route('rencana.store', $risiko), [
                'deskripsi_rencana' => $description,
                'bukti_mitigasi' => UploadedFile::fake()->create('rencana.pdf', 20, 'application/pdf'),
            ])
            ->assertRedirectBackWithoutErrors();

        $rencana = $risiko->rencana()->firstOrFail();
        $storedDescription = $rencana->deskripsi_rencana;
        $this->assertStringContainsString('<strong>aman</strong>', $storedDescription);
        $this->assertStringContainsString(
            '<a href="https://example.com/panduan" target="_blank" rel="noopener noreferrer nofollow">tautan aman</a>',
            $storedDescription
        );
        $this->assertStringContainsString('tautan buruk', $storedDescription);
        $this->assertStringNotContainsString('onclick', $storedDescription);
        $this->assertStringNotContainsString('<script', $storedDescription);
        $this->assertStringNotContainsString('javascript:', $storedDescription);
        $this->assertStringNotContainsString('&nbsp;', $storedDescription);
        $this->assertStringNotContainsString("\u{00A0}", $storedDescription);

        $admin = User::create([
            'name' => 'Admin',
            'username' => 'admin-rich-plan',
            'email' => 'admin-rich-plan@example.test',
            'password' => 'password',
            'role' => 'ADMIN',
        ]);
        $this->actingAs($admin)
            ->put(route('rencana.update', $rencana), [
                'deskripsi_rencana' => '<p><b onclick="alert(1)">Pembaruan</b>&nbsp;aman</p>',
            ])
            ->assertRedirectBackWithoutErrors();

        $this->assertSame('<p><b>Pembaruan</b> aman</p>', $rencana->fresh()->deskripsi_rencana);
    }

    public function test_rich_text_progress_is_sanitized_when_created_and_updated(): void
    {
        Storage::fake('local');
        $risiko = Risiko::factory()->create();
        $rencana = $risiko->rencana()->create(['deskripsi_rencana' => 'Rencana awal.']);
        $user = $this->userFor($risiko->bidang);
        $description = '<p onclick="alert(1)">Progres&nbsp;<em>aman</em> <a href="data:text/html,hi">tautan buruk</a> <a href="http://example.com/panduan">tautan aman</a></p><script>alert(2)</script>';

        $this->actingAs($user)
            ->post(route('progres.store', tap($rencana, fn ($rc) => FormulirMitigasi::updateOrCreate(['risiko_id' => $rc->risiko_id], ['opsi_mitigasi' => 'Mengurangi KEMUNGKINAN Terjadinya Risiko', 'rencana_aksi' => 'Aksi 1',
            'output' => 'Laporan kegiatan',
            'target' => '100%', 'status_verifikasi' => 'approved']))), [
                'bulan' => 6,
                'tahun' => 2026,
                'deskripsi_progres' => $description,
                'bukti_mitigasi' => UploadedFile::fake()->create('progres.pdf', 20, 'application/pdf'),
            ])
            ->assertRedirectBackWithoutErrors();

        $progres = $rencana->progres()->firstOrFail();
        $storedDescription = $progres->deskripsi_progres;
        $this->assertStringContainsString('<em>aman</em>', $storedDescription);
        $this->assertStringContainsString(
            '<a href="http://example.com/panduan" target="_blank" rel="noopener noreferrer nofollow">tautan aman</a>',
            $storedDescription
        );
        $this->assertStringContainsString('tautan buruk', $storedDescription);
        $this->assertStringNotContainsString('onclick', $storedDescription);
        $this->assertStringNotContainsString('<script', $storedDescription);
        $this->assertStringNotContainsString('data:', $storedDescription);
        $this->assertStringNotContainsString('&nbsp;', $storedDescription);

        $admin = User::create([
            'name' => 'Admin',
            'username' => 'admin-rich-progress',
            'email' => 'admin-rich-progress@example.test',
            'password' => 'password',
            'role' => 'ADMIN',
        ]);
        $this->actingAs($admin)
            ->put(route('progres.update', $progres), [
                'bulan' => 6,
                'tahun' => 2026,
                'deskripsi_progres' => '<p><i onclick="alert(1)">Pembaruan</i>&nbsp;aman</p>',
            ])
            ->assertRedirectBackWithoutErrors();

        $this->assertSame('<p><i>Pembaruan</i> aman</p>', $progres->fresh()->deskripsi_progres);
    }

    public function test_mitigation_plan_and_progress_without_visible_text_are_rejected(): void
    {
        Storage::fake('local');
        $risiko = Risiko::factory()->create();
        $user = $this->userFor($risiko->bidang);
        $emptyDescription = '<script>alert(1)</script><p><br></p>';

        FormulirMitigasi::updateOrCreate(['risiko_id' => $risiko->id], [
            'opsi_mitigasi' => 'Mengurangi KEMUNGKINAN Terjadinya Risiko',
            'rencana_aksi' => 'Aksi 1',
            'output' => 'Laporan kegiatan',
            'target' => '100%',
            'status_verifikasi' => 'approved',
        ]);
        $this->actingAs($user)
            ->from(route('risiko.show', $risiko))
            ->post(route('rencana.store', $risiko), [
                'deskripsi_rencana' => $emptyDescription,
                'bukti_mitigasi' => UploadedFile::fake()->create('rencana.pdf', 20, 'application/pdf'),
            ])
            ->assertSessionHasErrors('deskripsi_rencana');
        $this->assertDatabaseCount('rencana_mitigasi', 0);

        $rencana = $risiko->rencana()->create(['deskripsi_rencana' => 'Rencana awal.']);
        $this->from(route('risiko.show', $risiko))
            ->post(route('progres.store', tap($rencana, fn ($rc) => FormulirMitigasi::updateOrCreate(['risiko_id' => $rc->risiko_id], ['opsi_mitigasi' => 'Mengurangi KEMUNGKINAN Terjadinya Risiko', 'rencana_aksi' => 'Aksi 1',
            'output' => 'Laporan kegiatan',
            'target' => '100%', 'status_verifikasi' => 'approved']))), [
                'bulan' => 6,
                'tahun' => 2026,
                'deskripsi_progres' => $emptyDescription,
                'bukti_mitigasi' => UploadedFile::fake()->create('progres.pdf', 20, 'application/pdf'),
            ])
            ->assertSessionHasErrors('deskripsi_progres');
        $this->assertDatabaseCount('progres_mitigasi', 0);
    }

    public function test_field_user_can_submit_mitigation_plan_without_attaching_evidence(): void
    {
        $risiko = Risiko::factory()->create();
        $user = $this->userFor($risiko->bidang);

        FormulirMitigasi::updateOrCreate(['risiko_id' => $risiko->id], [
            'opsi_mitigasi' => 'Mengurangi KEMUNGKINAN Terjadinya Risiko',
            'rencana_aksi' => 'Aksi 1',
            'output' => 'Laporan kegiatan',
            'target' => '100%',
            'status_verifikasi' => 'approved',
        ]);
        $this->actingAs($user)
            ->from(route('risiko.show', $risiko))
            ->post(route('rencana.store', $risiko), ['deskripsi_rencana' => 'Rencana baru tanpa bukti.'])
            ->assertRedirect();

        $this->assertDatabaseHas('rencana_mitigasi', [
            'risiko_id' => $risiko->id,
            'bukti_path' => null,
            'status_verifikasi' => 'pending_kabid',
        ]);
    }

    public function test_field_user_plan_edits_wait_for_evidence_approval(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('bukti-mitigasi/lama.pdf', 'Bukti lama');
        $risiko = Risiko::factory()->create();
        $user = $this->userFor($risiko->bidang);
        $rencana = $risiko->rencana()->create([
            'user_id' => $user->id,
            'deskripsi_rencana' => 'Rencana awal.',
            'bukti_path' => 'bukti-mitigasi/lama.pdf',
            'status_verifikasi' => 'approved',
        ]);

        FormulirMitigasi::updateOrCreate(['risiko_id' => $risiko->id], [
            'opsi_mitigasi' => 'Mengurangi KEMUNGKINAN Terjadinya Risiko',
            'rencana_aksi' => 'Aksi 1',
            'output' => 'Laporan kegiatan',
            'target' => '100%',
            'status_verifikasi' => 'approved',
        ]);
        $this->actingAs($user)
            ->put(route('rencana.update', $rencana), [
                'deskripsi_rencana' => 'Rencana diperbarui.',
                'bukti_mitigasi' => UploadedFile::fake()->create('rencana-baru.pdf', 20, 'application/pdf'),
            ])
            ->assertRedirect();

        $rencana->refresh();
        $request = PermintaanPersetujuan::query()->firstOrFail();
        $this->assertSame('Rencana awal.', $rencana->deskripsi_rencana);
        $this->assertSame('pending_kabid', $request->status);

        $kabid = User::create([
            'name' => 'Kepala Bidang Plan Edit',
            'username' => 'kabid-plan-edit',
            'email' => 'kabid-plan-edit@example.test',
            'password' => 'password',
            'role' => 'KEPALA_BIDANG',
            'bidang_id' => $risiko->bidang_id,
        ]);
        $this->actingAs($kabid)->post(route('persetujuan.approve', $request))->assertRedirect();
        $this->assertSame('pending', $request->fresh()->status);

        $supervisor = User::create([
            'name' => 'Supervisor',
            'username' => 'supervisor-plan-edit',
            'email' => 'supervisor-plan-edit@example.test',
            'password' => 'password',
            'role' => 'SKKI',
        ]);
        $this->actingAs($supervisor)
            ->get(route('persetujuan.evidence', $request))
            ->assertOk();
        $this->post(route('persetujuan.approve', $request))->assertRedirect();

        $this->assertDatabaseHas('rencana_mitigasi', [
            'id' => $rencana->id,
            'deskripsi_rencana' => 'Rencana diperbarui.',
            'status_verifikasi' => 'approved',
            'diverifikasi_oleh' => $supervisor->id,
        ]);
        Storage::disk('local')->assertMissing('bukti-mitigasi/lama.pdf');
        Storage::disk('local')->assertExists($request->fresh()->payload['bukti_path']);
    }

    public function test_approving_a_plan_edit_preserves_child_progress_evidence(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('bukti-mitigasi/progres.pdf', 'Bukti progres');
        $risiko = Risiko::factory()->create();
        $user = $this->userFor($risiko->bidang);
        $rencana = $risiko->rencana()->create(['deskripsi_rencana' => 'Rencana awal.']);
        $progres = $rencana->progres()->create([
            'deskripsi_progres' => 'Progres awal.',
            'bulan' => 6,
            'tahun' => 2026,
            'bukti_path' => 'bukti-mitigasi/progres.pdf',
        ]);

        FormulirMitigasi::updateOrCreate(['risiko_id' => $risiko->id], [
            'opsi_mitigasi' => 'Mengurangi KEMUNGKINAN Terjadinya Risiko',
            'rencana_aksi' => 'Aksi 1',
            'output' => 'Laporan kegiatan',
            'target' => '100%',
            'status_verifikasi' => 'approved',
        ]);
        $this->actingAs($user)
            ->put(route('rencana.update', $rencana), [
                'deskripsi_rencana' => 'Rencana diperbarui.',
                'bukti_mitigasi' => UploadedFile::fake()->create('rencana.pdf', 20, 'application/pdf'),
            ])
            ->assertRedirect();

        $request = PermintaanPersetujuan::query()->firstOrFail();
        $kabid = User::create([
            'name' => 'Kepala Bidang Child Evidence',
            'username' => 'kabid-child-evidence',
            'email' => 'kabid-child-evidence@example.test',
            'password' => 'password',
            'role' => 'KEPALA_BIDANG',
            'bidang_id' => $risiko->bidang_id,
        ]);
        $this->actingAs($kabid)
            ->post(route('persetujuan.approve', $request))
            ->assertRedirect();

        $supervisor = User::create([
            'name' => 'Supervisor',
            'username' => 'supervisor-child-evidence',
            'email' => 'supervisor-child-evidence@example.test',
            'password' => 'password',
            'role' => 'SKKI',
        ]);
        $this->actingAs($supervisor)
            ->post(route('persetujuan.approve', $request))
            ->assertRedirect();

        Storage::disk('local')->assertExists($progres->bukti_path);
    }

    public function test_field_user_can_submit_mitigation_progress_for_validation(): void
    {
        Storage::fake('local');
        $risiko = Risiko::factory()->create();
        $user = $this->userFor($risiko->bidang);
        $rencana = $risiko->rencana()->create(['deskripsi_rencana' => 'Rencana yang disetujui.']);

        $this->actingAs($user)
            ->post(route('progres.store', tap($rencana, fn ($rc) => FormulirMitigasi::updateOrCreate(['risiko_id' => $rc->risiko_id], ['opsi_mitigasi' => 'Mengurangi KEMUNGKINAN Terjadinya Risiko', 'rencana_aksi' => 'Aksi 1',
            'output' => 'Laporan kegiatan',
            'target' => '100%', 'status_verifikasi' => 'approved']))), [
                'bulan' => 6,
                'tahun' => 2026,
                'deskripsi_progres' => 'Progres bidang.',
                'bukti_mitigasi' => UploadedFile::fake()->create('progres.pdf', 20, 'application/pdf'),
            ])
            ->assertRedirect();

        $progres = $rencana->progres()->firstOrFail();
        $this->assertSame('pending_kabid', $progres->status_verifikasi);
        Storage::disk('local')->assertExists($progres->bukti_path);
        $this->actingAs($user)
            ->get(route('risiko.show', $risiko))
            ->assertOk()
            ->assertSee('Progres bidang.')
            ->assertSee('Menunggu validasi Kepala Bidang');

        $kabid = User::create([
            'name' => 'Kepala Bidang Progress Review',
            'username' => 'kabid-progress-review',
            'email' => 'kabid-progress-review@example.test',
            'password' => 'password',
            'role' => 'KEPALA_BIDANG',
            'bidang_id' => $risiko->bidang_id,
        ]);
        $this->actingAs($kabid)
            ->post(route('progres.verify', $progres), ['status_verifikasi' => 'approved'])
            ->assertRedirect();
        $this->assertSame('pending', $progres->fresh()->status_verifikasi);

        $supervisor = User::create([
            'name' => 'Supervisor',
            'username' => 'supervisor-progress-review',
            'email' => 'supervisor-progress-review@example.test',
            'password' => 'password',
            'role' => 'SKKI',
        ]);
        $this->actingAs($supervisor)
            ->post(route('progres.verify', $progres), [
                'status_verifikasi' => 'rejected',
                'catatan_verifikasi' => 'Bukti belum memadai.',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('progres_mitigasi', [
            'id' => $progres->id,
            'status_verifikasi' => 'rejected',
            'diverifikasi_oleh' => $supervisor->id,
            'catatan_verifikasi' => 'Bukti belum memadai.',
        ]);
    }

    public function test_supervisor_can_create_led_and_directly_edit_or_delete_iru_measurements(): void
    {
        $this->travelTo('2026-06-15 12:00:00');
        $risiko = Risiko::factory()->create();
        $supervisor = User::create([
            'name' => 'Supervisor',
            'username' => 'supervisor-direct-led',
            'email' => 'supervisor-direct-led@example.test',
            'password' => 'password',
            'role' => 'SKKI',
        ]);
        $indikator = $risiko->indikatorIru()->create($this->minimizeIndicatorData());
        $measurement = $indikator->pemantauanIru()->create([
            'tanggal_pengukuran' => '2026-05-01',
            'nilai_aktual' => 15,
        ]);

        $this->actingAs($supervisor)
            ->post(route('kejadian-led.store', $risiko), [
                'terjadi_pada' => '2026-06-14 08:00:00',
                'uraian_kejadian' => 'Gangguan layanan',
                'dampak' => 'Pelayanan tertunda',
                'kejadian_luar_biasa' => false,
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('kejadian_led', [
            'risiko_id' => $risiko->id,
            'status_verifikasi' => 'approved',
            'diverifikasi_oleh' => $supervisor->id,
        ]);

        Storage::fake('local');
        $this->put(route('pemantauan-iru.update', $measurement), [
            'triwulan' => 2,
            'tahun' => 2026,
            'tanggal_pengukuran' => '2026-05-01',
            'nilai_aktual' => 9,
            'bukti_iru' => UploadedFile::fake()->create('skki-iru.pdf', 20, 'application/pdf'),
        ])->assertRedirect();

        $this->assertSame('9.0000', $measurement->fresh()->nilai_aktual);
        $this->delete(route('pemantauan-iru.destroy', $measurement))->assertRedirect();
        $this->assertDatabaseMissing('pemantauan_iru', ['id' => $measurement->id]);
        $this->assertDatabaseCount('permintaan_persetujuans', 0);
    }

    public function test_event_evidence_is_private_and_limited_to_the_same_field_or_a_manager(): void
    {
        Storage::fake('local');
        $risiko = Risiko::factory()->create();
        $user = $this->userFor($risiko->bidang);
        $otherFieldRisk = Risiko::factory()->create();
        $otherFieldUser = $this->userFor($otherFieldRisk->bidang);

        $this->actingAs($user)
            ->post(route('kejadian-led.store', $risiko), [
                'terjadi_pada' => now()->subHour()->format('Y-m-d H:i:s'),
                'uraian_kejadian' => 'Gangguan layanan',
                'dampak' => 'Pelayanan tertunda',
                'kejadian_luar_biasa' => false,
                'bukti_kejadian' => UploadedFile::fake()->create('bukti.pdf', 20, 'application/pdf'),
            ])
            ->assertRedirect();
        $event = $risiko->kejadianLed()->firstOrFail();

        $this->get(route('kejadian-led.evidence', $event))->assertOk();
        $this->actingAs($otherFieldUser)
            ->get(route('kejadian-led.evidence', $event))
            ->assertForbidden();

        $admin = User::create([
            'name' => 'Admin',
            'username' => 'admin-evidence-download',
            'email' => 'admin-evidence-download@example.test',
            'password' => 'password',
            'role' => 'ADMIN',
        ]);
        $this->actingAs($admin)
            ->get(route('kejadian-led.evidence', $event))
            ->assertOk();
    }

    private function adminUser(): User
    {
        return User::create([
            'name' => 'Admin IRU',
            'username' => fake()->unique()->userName(),
            'email' => fake()->unique()->safeEmail(),
            'password' => 'password',
            'role' => 'ADMIN',
        ]);
    }

    private function userFor(Bidang $bidang): User
    {
        return User::create([
            'name' => 'Pengguna Bidang',
            'username' => fake()->unique()->userName(),
            'email' => fake()->unique()->safeEmail(),
            'password' => 'password',
            'role' => 'UMUM',
            'bidang_id' => $bidang->id,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function minimizeIndicatorData(): array
    {
        return [
            'nama_indikator' => 'Persentase kesalahan',
            'definisi' => 'Rasio kesalahan penyelesaian pekerjaan.',
            'satuan' => 'persen',
            'formula' => 'jumlah kesalahan / total pekerjaan',
            'polarisasi' => 'minimize',
            'batas_aman' => 10,
            'batas_atas' => 20,
            'periode_pemantauan' => 'bulanan',
            'penanggung_jawab' => 'Unit Pemilik Risiko',
            'penyedia_data' => 'Bidang terkait',
            'sumber_data' => 'Laporan bulanan',
        ];
    }
}
