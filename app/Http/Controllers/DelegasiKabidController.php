<?php

namespace App\Http\Controllers;

use App\Models\Bidang;
use App\Models\DelegasiKabid;
use App\Models\RiwayatPerubahan;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DelegasiKabidController extends Controller
{
    public function index(Request $request)
    {
        abort_unless($request->user()->canManageSystem(), 403, 'Hanya pengelola sistem yang dapat mengakses delegasi Plt Kepala Bidang.');

        $delegasi = DelegasiKabid::query()
            ->with(['bidang', 'kabid', 'delegateUser', 'ditetapkanOleh'])
            ->latest('berlaku_mulai')
            ->paginate(20);

        return view('delegasi_kabid.index', [
            'delegasi' => $delegasi,
            'bidangList' => Bidang::orderBy('id')->get(),
            'userList' => User::orderBy('name')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user->canManageSystem(), 403, 'Hanya pengelola sistem yang dapat menetapkan delegasi Plt Kepala Bidang.');

        $data = $request->validate([
            'bidang_id' => ['required', 'integer', 'exists:bidang,id'],
            'kabid_id' => ['nullable', 'integer', 'exists:users,id'],
            'delegate_user_id' => ['required', 'integer', 'exists:users,id'],
            'berlaku_mulai' => ['required', 'date'],
            'berlaku_selesai' => ['required', 'date', 'after_or_equal:berlaku_mulai'],
            'nomor_sk' => ['nullable', 'string', 'max:150'],
            'catatan' => ['nullable', 'string', 'max:1000'],
        ], [
            'berlaku_selesai.after_or_equal' => 'Tanggal selesai delegasi tidak boleh lebih awal dari tanggal mulai.',
        ]);

        if (isset($data['kabid_id']) && (int) $data['kabid_id'] === (int) $data['delegate_user_id']) {
            return back()->withErrors([
                'delegate_user_id' => 'Penerima delegasi Plt harus berbeda dari Kepala Bidang definitif.',
            ]);
        }

        $delegasi = DB::transaction(function () use ($data, $user): DelegasiKabid {
            $created = DelegasiKabid::query()->create([
                ...$data,
                'is_aktif' => true,
                'ditetapkan_oleh' => $user->id,
            ]);

            RiwayatPerubahan::catat(
                modelType: 'delegasi_kabid',
                modelId: $created->id,
                aksi: 'created',
                risikoId: null,
                ringkasan: "Penetapan Plt Kepala Bidang untuk bidang #{$created->bidang_id} kepada pengguna #{$created->delegate_user_id}",
                dataSesudah: $created->only(['bidang_id', 'kabid_id', 'delegate_user_id', 'berlaku_mulai', 'berlaku_selesai', 'nomor_sk', 'is_aktif']),
                dilakukanOleh: $user->id
            );

            return $created;
        });

        return back()->with('success', "Delegasi Plt Kepala Bidang (#{$delegasi->id}) berhasil ditetapkan.");
    }

    public function deactivate(Request $request, DelegasiKabid $delegasiKabid): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user->canManageSystem(), 403, 'Hanya pengelola sistem yang dapat menonaktifkan delegasi Plt Kepala Bidang.');

        DB::transaction(function () use ($delegasiKabid, $user): void {
            $locked = DelegasiKabid::query()
                ->lockForUpdate()
                ->findOrFail($delegasiKabid->id);

            $sebelum = $locked->only(['is_aktif', 'berlaku_selesai']);
            $locked->update(['is_aktif' => false]);

            RiwayatPerubahan::catat(
                modelType: 'delegasi_kabid',
                modelId: $locked->id,
                aksi: 'edited',
                risikoId: null,
                ringkasan: "Penonaktifan delegasi Plt Kepala Bidang #{$locked->id}",
                dataSebelum: $sebelum,
                dataSesudah: ['is_aktif' => false, 'berlaku_selesai' => $locked->berlaku_selesai?->toDateString()],
                dilakukanOleh: $user->id
            );
        });

        return back()->with('success', 'Delegasi Plt Kepala Bidang berhasil dinonaktifkan.');
    }
}
