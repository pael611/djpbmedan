<?php

namespace App\Http\Controllers;

use App\Models\KejadianLed;
use App\Models\Risiko;
use App\Models\RiwayatPerubahan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class KejadianLedController extends Controller
{
    public function store(Request $request, Risiko $risiko): RedirectResponse
    {
        abort_unless($risiko->bolehDiaksesOleh($request->user()), 403);
        $data = $this->validatedData($request, ! $request->user()->isPrivileged());
        $data['user_id'] = $request->user()->id;

        $user = $request->user();
        $isKabid = $user->canValidateBidang($risiko->bidang_id);

        if ($user->isPrivileged()) {
            $data['status_verifikasi'] = 'approved';
            $data['diverifikasi_oleh'] = $user->id;
            $data['diverifikasi_pada'] = now();
        } elseif ($isKabid) {
            $data['status_verifikasi'] = 'pending';
            $data['disetujui_kabid_oleh'] = $user->id;
            $data['disetujui_kabid_pada'] = now();
            $data['diverifikasi_oleh'] = null;
            $data['diverifikasi_pada'] = null;
        } else {
            $data['status_verifikasi'] = 'pending_kabid';
            $data['disetujui_kabid_oleh'] = null;
            $data['disetujui_kabid_pada'] = null;
            $data['diverifikasi_oleh'] = null;
            $data['diverifikasi_pada'] = null;
        }
        if ($request->hasFile('bukti_kejadian')) {
            $data['bukti_path'] = $request->file('bukti_kejadian')->store('bukti-kejadian', 'local');
        }

        unset($data['bukti_kejadian']);
        $createdLed = $risiko->kejadianLed()->create($data);

        RiwayatPerubahan::catat(
            modelType: 'kejadian_led',
            modelId: $createdLed->id,
            aksi: 'created',
            risikoId: $risiko->id,
            ringkasan: "Pencatatan Kejadian LED #{$createdLed->id}",
            dataSesudah: $createdLed->only(['terjadi_pada', 'uraian_kejadian', 'status_verifikasi']),
            dilakukanOleh: $user->id
        );

        return back()->with('success', match (true) {
            $user->isPrivileged() => 'Kejadian LED berhasil dicatat dan disetujui.',
            $isKabid => 'Kejadian LED berhasil dicatat dan diteruskan ke Admin untuk final approval.',
            default => 'Kejadian LED berhasil dicatat dan menunggu validasi Kepala Bidang.',
        });
    }

    public function update(Request $request, KejadianLed $kejadianLed): RedirectResponse
    {
        $risiko = $kejadianLed->risiko;
        abort_unless($risiko->bolehDiaksesOleh($request->user()), 403);
        $data = $this->validatedData($request, ! $request->user()->isPrivileged());

        if (! $request->user()->isPrivileged()) {
            $this->ensureNoPendingRequest($kejadianLed, 'kejadian');
            $data['bukti_path'] = $request->file('bukti_kejadian')->store('bukti-kejadian', 'local');
            unset($data['bukti_kejadian']);
            $this->requestChange($request, $kejadianLed, 'kejadian', 'update', $data);

            return back()->with('success', 'Perubahan kejadian diajukan dan menunggu persetujuan Admin atau SKKI.');
        }

        $sebelum = $kejadianLed->only(['terjadi_pada', 'uraian_kejadian', 'dampak', 'tindakan_mitigasi', 'status_verifikasi']);
        $buktiPathLama = $kejadianLed->bukti_path;
        if ($request->hasFile('bukti_kejadian')) {
            $data['bukti_path'] = $request->file('bukti_kejadian')->store('bukti-kejadian', 'local');
        }
        unset($data['bukti_kejadian']);
        $kejadianLed->update($data);

        RiwayatPerubahan::catat(
            modelType: 'kejadian_led',
            modelId: $kejadianLed->id,
            aksi: 'edited',
            risikoId: $risiko->id,
            ringkasan: "Perubahan Kejadian LED #{$kejadianLed->id}",
            dataSebelum: $sebelum,
            dataSesudah: $kejadianLed->only(array_keys($sebelum)),
            dilakukanOleh: $request->user()->id
        );

        if (isset($data['bukti_path']) && $buktiPathLama && $buktiPathLama !== $data['bukti_path']) {
            Storage::disk('local')->delete($buktiPathLama);
        }

        return back()->with('success', 'Kejadian LED diperbarui.');
    }

    public function destroy(Request $request, KejadianLed $kejadianLed): RedirectResponse
    {
        abort_unless($kejadianLed->risiko->bolehDiaksesOleh($request->user()), 403);

        if (! $request->user()->isPrivileged()) {
            $this->requestChange($request, $kejadianLed, 'kejadian', 'delete');

            return back()->with('success', 'Penghapusan kejadian diajukan dan menunggu persetujuan Admin atau SKKI.');
        }

        $snapshot = $kejadianLed->toArray();
        $risikoId = $kejadianLed->risiko_id;
        $id = $kejadianLed->id;
        $buktiPath = $kejadianLed->bukti_path;

        $kejadianLed->delete();

        RiwayatPerubahan::catat(
            modelType: 'kejadian_led',
            modelId: $id,
            aksi: 'deleted',
            risikoId: $risikoId,
            ringkasan: "Penghapusan Kejadian LED #{$id}",
            dataSebelum: $snapshot,
            dilakukanOleh: $request->user()->id
        );

        if ($buktiPath) {
            Storage::disk('local')->delete($buktiPath);
        }

        return back()->with('success', 'Kejadian LED dihapus.');
    }

    public function verify(Request $request, KejadianLed $kejadianLed): RedirectResponse
    {
        $user = $request->user();
        $kejadianLed->loadMissing('risiko');
        $bolehKabid = $user->canValidateBidang($kejadianLed->risiko?->bidang_id);

        abort_unless($user->canApproveRiskSubstantive() || $bolehKabid, 403);
        abort_if(
            $kejadianLed->user_id !== null && (int) $kejadianLed->user_id === (int) $user->id,
            403,
            'Anda tidak dapat memvalidasi kejadian LED yang Anda ajukan sendiri.'
        );

        $data = $request->validate([
            'status_verifikasi' => ['required', Rule::in(['approved', 'rejected'])],
            'catatan_verifikasi' => ['required_if:status_verifikasi,rejected', 'nullable', 'string', 'max:2000'],
        ], [
            'catatan_verifikasi.required_if' => 'Alasan penolakan wajib diisi saat menolak bukti kejadian.',
        ]);

        // Tahap 1: Validasi Kepala Bidang / Plt aktif (pending_kabid -> pending atau rejected)
        if ($bolehKabid && ! $user->canApproveRiskSubstantive()) {
            $pesan = DB::transaction(function () use ($kejadianLed, $user, $data): string {
                $locked = KejadianLed::query()
                    ->lockForUpdate()
                    ->findOrFail($kejadianLed->id);

                abort_if(
                    $locked->user_id !== null && (int) $locked->user_id === (int) $user->id,
                    403,
                    'Anda tidak dapat memvalidasi kejadian LED yang Anda ajukan sendiri.'
                );
                abort_unless($locked->bukti_path, 422, 'Bukti kejadian LED wajib tersedia sebelum diverifikasi.');
                abort_unless(
                    $locked->status_verifikasi === 'pending_kabid',
                    422,
                    'Hanya kejadian LED yang menunggu validasi Kepala Bidang yang dapat diproses.'
                );

                $sebelum = $locked->only(['terjadi_pada', 'uraian_kejadian', 'status_verifikasi']);

                if ($data['status_verifikasi'] === 'approved') {
                    $locked->update([
                        'status_verifikasi' => 'pending',
                        'disetujui_kabid_oleh' => $user->id,
                        'disetujui_kabid_pada' => now(),
                        'catatan_kabid' => null,
                        'catatan_verifikasi' => null,
                    ]);

                    RiwayatPerubahan::catat(
                        modelType: 'kejadian_led',
                        modelId: $locked->id,
                        aksi: 'kabid_approved',
                        risikoId: $locked->risiko_id,
                        ringkasan: "Validasi Kepala Bidang: Kejadian LED #{$locked->id} diteruskan ke Admin",
                        dataSebelum: $sebelum,
                        dataSesudah: $locked->only(['terjadi_pada', 'uraian_kejadian', 'status_verifikasi']),
                        dilakukanOleh: $user->id
                    );

                    return 'Kejadian LED divalidasi Kepala Bidang dan diteruskan ke Admin untuk final approval.';
                }

                $catatan = trim((string) ($data['catatan_verifikasi'] ?? ''));
                $locked->update([
                    'status_verifikasi' => 'rejected',
                    'catatan_verifikasi' => $catatan,
                    'catatan_kabid' => $catatan,
                    'diverifikasi_oleh' => $user->id,
                    'diverifikasi_pada' => now(),
                ]);

                RiwayatPerubahan::catat(
                    modelType: 'kejadian_led',
                    modelId: $locked->id,
                    aksi: 'kabid_rejected',
                    risikoId: $locked->risiko_id,
                    ringkasan: "Penolakan Kepala Bidang: Kejadian LED #{$locked->id}",
                    dataSebelum: $sebelum,
                    alasan: $catatan,
                    dilakukanOleh: $user->id
                );

                return 'Kejadian LED ditolak Kepala Bidang beserta alasan penolakan.';
            });

            return back()->with('success', $pesan);
        }

        // Tahap 2: Final Approval Admin / SKKI (wajib sudah lolos validasi Kepala Bidang)
        $pesan = DB::transaction(function () use ($kejadianLed, $user, $data): string {
            $locked = KejadianLed::query()
                ->lockForUpdate()
                ->findOrFail($kejadianLed->id);

            abort_if(
                $locked->user_id !== null && (int) $locked->user_id === (int) $user->id,
                403,
                'Anda tidak dapat memvalidasi kejadian LED yang Anda ajukan sendiri.'
            );
            abort_unless($locked->bukti_path, 422, 'Bukti kejadian LED wajib tersedia sebelum diverifikasi.');
            abort_unless(
                $locked->status_verifikasi === 'pending',
                422,
                'Kejadian LED harus divalidasi Kepala Bidang terlebih dahulu sebelum final approval Admin.'
            );

            $sebelum = $locked->only(['terjadi_pada', 'uraian_kejadian', 'status_verifikasi']);
            $locked->update([
                'status_verifikasi' => $data['status_verifikasi'],
                'catatan_verifikasi' => $data['catatan_verifikasi'] ?? null,
                'diverifikasi_oleh' => $user->id,
                'diverifikasi_pada' => now(),
            ]);

            if ($data['status_verifikasi'] === 'rejected') {
                RiwayatPerubahan::catat(
                    modelType: 'kejadian_led',
                    modelId: $locked->id,
                    aksi: 'rejected',
                    risikoId: $locked->risiko_id,
                    ringkasan: "Penolakan Bukti Kejadian LED #{$locked->id}",
                    dataSebelum: $sebelum,
                    alasan: $data['catatan_verifikasi'] ?? null,
                    dilakukanOleh: $user->id
                );
            } elseif ($data['status_verifikasi'] === 'approved') {
                RiwayatPerubahan::catat(
                    modelType: 'kejadian_led',
                    modelId: $locked->id,
                    aksi: 'approved',
                    risikoId: $locked->risiko_id,
                    ringkasan: "Persetujuan Final Admin: Kejadian LED #{$locked->id}",
                    dataSebelum: $sebelum,
                    dataSesudah: $locked->only(['terjadi_pada', 'uraian_kejadian', 'status_verifikasi']),
                    dilakukanOleh: $user->id
                );
            }

            return $data['status_verifikasi'] === 'approved'
                ? 'Bukti kejadian disetujui (final).'
                : 'Bukti kejadian ditolak beserta alasan penolakan.';
        });

        return back()->with('success', $pesan);
    }

    public function evidence(Request $request, KejadianLed $kejadianLed)
    {
        abort_unless($kejadianLed->risiko->bolehDiaksesOleh($request->user()), 403);
        abort_unless($kejadianLed->bukti_path, 404);

        return Storage::disk('local')->download($kejadianLed->bukti_path);
    }

    private function validatedData(Request $request, bool $requireEvidence = false): array
    {
        return $request->validate([
            'terjadi_pada' => ['required', 'date', 'before_or_equal:now'],
            'uraian_kejadian' => ['required', 'string'],
            'dampak' => ['required', 'string'],
            'tindakan_mitigasi' => ['nullable', 'string'],
            'kondisi_setelah_mitigasi' => ['nullable', 'string'],
            'kejadian_luar_biasa' => ['required', 'boolean'],
            'bukti_kejadian' => [
                Rule::requiredIf($requireEvidence),
                'nullable',
                'file',
                'mimes:pdf,jpg,jpeg,png,doc,docx,xls,xlsx',
                'max:10240',
            ],
            'dilaporkan_pada' => [
                'nullable',
                'date',
                'after_or_equal:terjadi_pada',
                'before_or_equal:now',
            ],
        ]);
    }

    public function report(Request $request, KejadianLed $kejadianLed): RedirectResponse
    {
        abort_unless($request->user()->isPrivileged(), 403);

        $data = $request->validate([
            'dilaporkan_pada' => [
                'required',
                'date',
                'after_or_equal:'.$kejadianLed->terjadi_pada->format('Y-m-d H:i:s'),
                'before_or_equal:now',
            ],
        ]);

        $kejadianLed->update($data);

        return back()->with('success', 'Waktu pelaporan kejadian LED diperbarui.');
    }
}
