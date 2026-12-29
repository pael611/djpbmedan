<?php

namespace App\Http\Controllers;

use App\Models\Bidang;
use App\Models\FormulirMitigasi;
use App\Models\PermintaanPersetujuan;
use App\Models\Risiko;
use App\Models\RiwayatPerubahan;
use App\Services\MitigasiSyncService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class FormulirMitigasiController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $tahun = max(2020, min(2100, (int) $request->input('tahun', now()->year)));
        $bidangId = $user->isPrivileged()
            ? ($request->filled('bidang_id') ? (int) $request->input('bidang_id') : null)
            : $user->bidang_id;
        $statusFilter = $request->input('status', '');

        $semuaRisiko = Risiko::with([
            'bidang',
            'formulirMitigasi.pengisi',
            'formulirMitigasi.disetujuiKabidOleh',
            'formulirMitigasi.verifikator',
        ])
            ->where('tahun', $tahun)
            ->where('is_aktif', true)
            ->whereNotNull('bidang_id')
            ->when($bidangId, fn (Builder $q) => $q->where('bidang_id', $bidangId))
            ->orderByRaw('CASE WHEN kode_risiko IS NULL THEN 1 ELSE 0 END, kode_risiko ASC')
            ->orderByPriority()
            ->get();

        $ringkasan = [
            'total' => $semuaRisiko->count(),
            'belum' => $semuaRisiko->filter(fn (Risiko $r) => $r->formulirMitigasi === null)->count(),
            'pending_kabid' => $semuaRisiko->filter(fn (Risiko $r) => $r->formulirMitigasi?->status_verifikasi === 'pending_kabid')->count(),
            'pending' => $semuaRisiko->filter(fn (Risiko $r) => $r->formulirMitigasi?->status_verifikasi === 'pending')->count(),
            'approved' => $semuaRisiko->filter(fn (Risiko $r) => $r->formulirMitigasi?->status_verifikasi === 'approved')->count(),
            'rejected' => $semuaRisiko->filter(fn (Risiko $r) => $r->formulirMitigasi?->status_verifikasi === 'rejected')->count(),
        ];

        $daftarRisiko = $semuaRisiko->filter(function (Risiko $r) use ($statusFilter): bool {
            return match ($statusFilter) {
                'belum' => $r->formulirMitigasi === null,
                'pending_kabid' => $r->formulirMitigasi?->status_verifikasi === 'pending_kabid',
                'pending' => $r->formulirMitigasi?->status_verifikasi === 'pending',
                'approved' => $r->formulirMitigasi?->status_verifikasi === 'approved',
                'rejected' => $r->formulirMitigasi?->status_verifikasi === 'rejected',
                default => true,
            };
        })->values();

        $formulirIds = $daftarRisiko
            ->map(fn (Risiko $r) => $r->formulirMitigasi?->id)
            ->filter()
            ->values()
            ->all();

        $permintaanFormulirMap = $formulirIds === []
            ? []
            : PermintaanPersetujuan::query()
                ->with(['requester', 'disetujuiKabidOleh', 'reviewer'])
                ->where('subject_type', 'formulir_mitigasi')
                ->whereIn('subject_id', $formulirIds)
                ->latest('id')
                ->get()
                ->groupBy('subject_id')
                ->map(fn ($group) => $group->first())
                ->all();

        return view('formulir_mitigasi.index', [
            'tahun' => $tahun,
            'bidangId' => $bidangId,
            'statusFilter' => $statusFilter,
            'bidangList' => Bidang::orderBy('id')->get(),
            'daftarRisiko' => $daftarRisiko,
            'ringkasan' => $ringkasan,
            'opsiMitigasiList' => FormulirMitigasi::OPSI_MITIGASI,
            'permintaanFormulirMap' => $permintaanFormulirMap,
        ]);
    }

    public function upsert(Request $request, Risiko $risiko): RedirectResponse
    {
        $user = $request->user();
        abort_unless($risiko->bolehDiaksesOleh($user), 403, 'Anda tidak memiliki akses untuk mengisi formulir mitigasi risiko ini.');

        $data = $request->validate([
            'opsi_mitigasi' => ['required', 'string', 'max:150'],
            'rencana_aksi' => ['required', 'string', 'max:5000'],
            'output' => ['required', 'string', 'max:255'],
            'target' => ['required', 'string', 'max:100'],
            'kendala' => ['nullable', 'string', 'max:2000'],
            'sumber_daya' => ['nullable', 'string', 'max:255'],
            'jadwal_implementasi' => ['nullable', 'string', 'max:150'],
            'penanggung_jawab' => ['nullable', 'string', 'max:150'],
        ], [
            'opsi_mitigasi.required' => 'Pilih Opsi Mitigasi Risiko terlebih dahulu.',
            'rencana_aksi.required' => 'Rencana Aksi Mitigasi Risiko wajib diisi.',
            'output.required' => 'Kolom Output wajib diisi.',
            'target.required' => 'Kolom Target wajib diisi.',
        ]);

        $risiko->loadMissing('bidang');
        $penanggungJawab = trim((string) ($data['penanggung_jawab'] ?? ''));
        if ($penanggungJawab === '') {
            $penanggungJawab = $risiko->bidang?->nama ?? 'Belum ditentukan';
        }

        $lama = $risiko->formulirMitigasi;
        $isPrivileged = $user->isPrivileged();
        $isKabid = $user->canValidateBidang($risiko->bidang_id);

        $substantiveFields = [
            'opsi_mitigasi' => trim($data['opsi_mitigasi']),
            'rencana_aksi' => trim($data['rencana_aksi']),
            'output' => trim($data['output']),
            'target' => trim($data['target']),
            'kendala' => isset($data['kendala']) && trim((string) $data['kendala']) !== '' ? trim((string) $data['kendala']) : 'tidak ada',
            'sumber_daya' => isset($data['sumber_daya']) && trim((string) $data['sumber_daya']) !== '' ? trim((string) $data['sumber_daya']) : 'SDM dan regulasi',
            'jadwal_implementasi' => isset($data['jadwal_implementasi']) && trim((string) $data['jadwal_implementasi']) !== '' ? trim((string) $data['jadwal_implementasi']) : 'Triwulanan',
            'penanggung_jawab' => $penanggungJawab,
        ];

        // Perubahan atas formulir yang sudah disetujui oleh non-privileged diarahkan ke PermintaanPersetujuan
        // agar data aktif tidak tertimpa dan gerbang pengisian lanjutan tidak ikut terkunci kembali.
        if ($lama !== null && $lama->status_verifikasi === 'approved' && ! $isPrivileged) {
            $this->requestChange($request, $lama, 'formulir_mitigasi', 'update', $substantiveFields);

            return back()->with('success', $isKabid
                ? 'Usulan perubahan Formulir Mitigasi diteruskan ke Admin/SKKI untuk final approval.'
                : 'Usulan perubahan Formulir Mitigasi diajukan untuk validasi Kepala Bidang.');
        }

        $auditKeys = array_merge(array_keys($substantiveFields), ['status_verifikasi']);
        $dataSebelum = $lama ? $lama->only($auditKeys) : null;

        $statusVerifikasi = $isPrivileged
            ? 'approved'
            : ($isKabid ? 'pending' : 'pending_kabid');

        $payload = array_merge($substantiveFields, [
            'diisi_oleh' => $user->id,
            'status_verifikasi' => $statusVerifikasi,
            'catatan_verifikasi' => null,
            'disetujui_kabid_oleh' => $isKabid ? $user->id : null,
            'disetujui_kabid_pada' => $isKabid ? now() : null,
            'catatan_kabid' => null,
            'diverifikasi_oleh' => $isPrivileged ? $user->id : null,
            'diverifikasi_pada' => $isPrivileged ? now() : null,
        ]);

        $formulir = FormulirMitigasi::query()->updateOrCreate(
            ['risiko_id' => $risiko->id],
            $payload
        );

        if ($isPrivileged) {
            app(MitigasiSyncService::class)->syncFromFormulirToRencana($formulir, $user->id);
        }

        RiwayatPerubahan::catat(
            modelType: 'formulir_mitigasi',
            modelId: $formulir->id,
            aksi: $lama ? 'edited' : 'created',
            risikoId: $risiko->id,
            ringkasan: "Formulir Mitigasi ({$risiko->tahun}): {$risiko->kejadian_risiko}",
            dataSebelum: $dataSebelum,
            dataSesudah: $formulir->only($auditKeys),
            dilakukanOleh: $user->id
        );

        $pesan = match (true) {
            $isPrivileged => 'Formulir mitigasi risiko berhasil disimpan dan disetujui.',
            $isKabid => 'Formulir mitigasi risiko berhasil disimpan dan diteruskan ke Admin untuk final approval.',
            default => 'Formulir mitigasi risiko berhasil dikirim untuk validasi Kepala Bidang.',
        };

        return back()->with('success', $pesan);
    }

    public function verify(Request $request, FormulirMitigasi $formulirMitigasi): RedirectResponse
    {
        $user = $request->user();
        $formulirMitigasi->loadMissing('risiko');
        $bolehKabid = $user->canValidateBidang($formulirMitigasi->risiko?->bidang_id);

        abort_unless(
            $user->canApproveRiskSubstantive() || $bolehKabid,
            403,
            'Hanya Kepala Bidang/Plt terkait, Admin, atau SKKI yang berwenang memvalidasi formulir mitigasi ini.'
        );
        abort_if(
            $formulirMitigasi->diisi_oleh !== null && (int) $formulirMitigasi->diisi_oleh === (int) $user->id,
            403,
            'Anda tidak dapat memvalidasi formulir mitigasi yang Anda isi sendiri.'
        );

        $data = $request->validate([
            'status_verifikasi' => ['required', Rule::in(['approved', 'rejected'])],
            'catatan_verifikasi' => ['required_if:status_verifikasi,rejected', 'nullable', 'string', 'max:2000'],
        ], [
            'catatan_verifikasi.required_if' => 'Alasan penolakan wajib diisi saat menolak formulir mitigasi.',
        ]);

        // Tahap 1: Validasi oleh Kepala Bidang / Plt aktif (pending_kabid -> pending atau rejected)
        if ($bolehKabid && ! $user->canApproveRiskSubstantive()) {
            $pesan = DB::transaction(function () use ($formulirMitigasi, $user, $data): string {
                $locked = FormulirMitigasi::query()
                    ->lockForUpdate()
                    ->findOrFail($formulirMitigasi->id);

                abort_if(
                    $locked->diisi_oleh !== null && (int) $locked->diisi_oleh === (int) $user->id,
                    403,
                    'Anda tidak dapat memvalidasi formulir mitigasi yang Anda isi sendiri.'
                );
                abort_unless(
                    $locked->status_verifikasi === 'pending_kabid',
                    422,
                    'Hanya formulir mitigasi yang menunggu validasi Kepala Bidang yang dapat diproses.'
                );

                if ($data['status_verifikasi'] === 'approved') {
                    $locked->update([
                        'status_verifikasi' => 'pending',
                        'disetujui_kabid_oleh' => $user->id,
                        'disetujui_kabid_pada' => now(),
                        'catatan_kabid' => null,
                        'catatan_verifikasi' => null,
                    ]);

                    RiwayatPerubahan::catat(
                        modelType: 'formulir_mitigasi',
                        modelId: $locked->id,
                        aksi: 'kabid_approved',
                        risikoId: $locked->risiko_id,
                        ringkasan: 'Validasi Kepala Bidang: Formulir Mitigasi disetujui dan diteruskan ke Admin.',
                        dilakukanOleh: $user->id
                    );

                    return 'Formulir mitigasi divalidasi Kepala Bidang dan diteruskan ke Admin untuk final approval.';
                }

                $catatan = trim((string) $data['catatan_verifikasi']);
                $locked->update([
                    'status_verifikasi' => 'rejected',
                    'catatan_verifikasi' => $catatan,
                    'catatan_kabid' => $catatan,
                    'diverifikasi_oleh' => $user->id,
                    'diverifikasi_pada' => now(),
                ]);

                RiwayatPerubahan::catat(
                    modelType: 'formulir_mitigasi',
                    modelId: $locked->id,
                    aksi: 'kabid_rejected',
                    risikoId: $locked->risiko_id,
                    ringkasan: "Penolakan Kepala Bidang (Formulir Mitigasi): {$catatan}",
                    alasan: $catatan,
                    dilakukanOleh: $user->id
                );

                return 'Formulir mitigasi ditolak Kepala Bidang dan dikembalikan ke PIC bidang dengan catatan perbaikan.';
            });

            return back()->with('success', $pesan);
        }

        // Tahap 2: Final Approval oleh Admin / SKKI (termasuk superaccess approval formulir mitigasi)
        $pesan = DB::transaction(function () use ($formulirMitigasi, $user, $data): string {
            $locked = FormulirMitigasi::query()
                ->lockForUpdate()
                ->findOrFail($formulirMitigasi->id);

            abort_if(
                $locked->diisi_oleh !== null && (int) $locked->diisi_oleh === (int) $user->id,
                403,
                'Anda tidak dapat memvalidasi formulir mitigasi yang Anda isi sendiri.'
            );

            $isSuperaccess = $locked->status_verifikasi === 'pending_kabid' && $data['status_verifikasi'] === 'approved';
            $catatanInput = trim((string) ($data['catatan_verifikasi'] ?? ''));

            if ($isSuperaccess && $catatanInput === '') {
                throw ValidationException::withMessages([
                    'catatan_verifikasi' => 'Alasan tertulis wajib diisi saat melakukan superaccess approval melompati validasi Kepala Bidang.',
                ]);
            }

            $dataSebelum = $locked->only(['opsi_mitigasi', 'rencana_aksi', 'status_verifikasi']);

            $locked->update([
                'status_verifikasi' => $data['status_verifikasi'],
                'catatan_verifikasi' => ($data['status_verifikasi'] === 'rejected' || $isSuperaccess)
                    ? $catatanInput
                    : null,
                'diverifikasi_oleh' => $user->id,
                'diverifikasi_pada' => now(),
            ]);

            $jumlahRencanaBaru = 0;
            if ($data['status_verifikasi'] === 'approved') {
                $jumlahRencanaBaru = app(MitigasiSyncService::class)->syncFromFormulirToRencana($locked->fresh(), $user->id);
            }

            $labelRingkasan = $isSuperaccess
                ? "Superaccess Final Approval Admin (Formulir Mitigasi): approved ({$catatanInput})"
                : "Final Approval Admin (Formulir Mitigasi): {$data['status_verifikasi']}" . ($data['status_verifikasi'] === 'rejected' ? " ({$locked->catatan_verifikasi})" : '');

            RiwayatPerubahan::catat(
                modelType: 'formulir_mitigasi',
                modelId: $locked->id,
                aksi: $data['status_verifikasi'],
                risikoId: $locked->risiko_id,
                ringkasan: $labelRingkasan,
                dataSebelum: $dataSebelum,
                dataSesudah: $locked->only(['opsi_mitigasi', 'rencana_aksi', 'status_verifikasi']),
                alasan: ($data['status_verifikasi'] === 'rejected' || $isSuperaccess) ? $catatanInput : null,
                dilakukanOleh: $user->id
            );

            return $data['status_verifikasi'] === 'approved'
                ? ('Formulir mitigasi risiko disetujui (final)' . ($jumlahRencanaBaru > 0 ? " dan {$jumlahRencanaBaru} rencana aksi otomatis ditambahkan ke Rencana Mitigasi." : ' dan tersinkron dengan Rencana Mitigasi.'))
                : 'Formulir mitigasi risiko ditolak dan dikembalikan ke bidang dengan catatan perbaikan.';
        });

        return back()->with('success', $pesan);
    }

    public function exportPdf(Request $request): Response
    {
        $user = $request->user();
        abort_unless($user->isPrivileged(), 403, 'Hanya Admin atau SKKI yang dapat mengekspor PDF Formulir Mitigasi Risiko.');

        $tahun = max(2020, min(2100, (int) $request->input('tahun', now()->year)));
        $bidangId = $request->filled('bidang_id') ? (int) $request->input('bidang_id') : null;
        $bidangFilter = $bidangId ? Bidang::find($bidangId) : null;

        $daftarRisiko = Risiko::with(['bidang', 'formulirMitigasi'])
            ->where('tahun', $tahun)
            ->where('is_aktif', true)
            ->whereNotNull('bidang_id')
            ->when($bidangId, fn (Builder $q) => $q->where('bidang_id', $bidangId))
            ->orderByRaw('CASE WHEN kode_risiko IS NULL THEN 1 ELSE 0 END, kode_risiko ASC')
            ->orderByPriority()
            ->get();

        $penomoran = Risiko::petaPenomoranBaku($daftarRisiko);

        $pdf = Pdf::loadView('exports.formulir_mitigasi_pdf', [
            'tahun' => $tahun,
            'daftarRisiko' => $daftarRisiko,
            'bidangFilter' => $bidangFilter,
            'penomoranRisiko' => $penomoran['risiko'],
        ])->setPaper('a4', 'landscape');

        $suffix = $bidangFilter ? '-'.Str::slug($bidangFilter->kode) : '';
        $filename = Str::slug("formulir-mitigasi-risiko-{$tahun}{$suffix}").'.pdf';

        return $pdf->download($filename);
    }
}
