<?php

namespace App\Http\Controllers;

use App\Models\FormulirMitigasi;
use App\Models\KejadianLed;
use App\Models\PemantauanIru;
use App\Models\PermintaanPersetujuan;
use App\Models\ProgresMitigasi;
use App\Models\RencanaMitigasi;
use App\Models\RiwayatPerubahan;
use App\Services\MitigasiSyncService;
use App\Support\PerubahanAuditFormatter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class PermintaanPersetujuanController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        abort_unless($user->isPrivileged() || $user->isKepalaBidang(), 403);

        if ($user->isKepalaBidang()) {
            $bidangId = (int) $user->bidang_id;

            $pendingFormulir = FormulirMitigasi::query()
                ->where('status_verifikasi', 'pending_kabid')
                ->whereHas('risiko', fn ($q) => $q->where('bidang_id', $bidangId))
                ->with(['risiko.bidang', 'pengisi'])
                ->oldest()
                ->paginate(20, ['*'], 'formulir_page');

            $pendingPlans = RencanaMitigasi::query()
                ->where('status_verifikasi', 'pending_kabid')
                ->whereHas('risiko', fn ($q) => $q->where('bidang_id', $bidangId))
                ->with(['risiko.bidang', 'user'])
                ->oldest()
                ->paginate(20, ['*'], 'rencana_page');

            $pendingProgress = ProgresMitigasi::query()
                ->where('status_verifikasi', 'pending_kabid')
                ->whereHas('rencana.risiko', fn ($q) => $q->where('bidang_id', $bidangId))
                ->with(['rencana.risiko.bidang', 'user'])
                ->oldest()
                ->paginate(20, ['*'], 'progres_page');

            $rencanaIds = RencanaMitigasi::query()
                ->whereHas('risiko', fn ($q) => $q->where('bidang_id', $bidangId))
                ->pluck('id')
                ->all();
            $progresIds = ProgresMitigasi::query()
                ->whereHas('rencana.risiko', fn ($q) => $q->where('bidang_id', $bidangId))
                ->pluck('id')
                ->all();

            $permintaan = PermintaanPersetujuan::query()
                ->with(['requester', 'reviewer', 'disetujuiKabidOleh'])
                ->where('status', 'pending_kabid')
                ->where(function ($q) use ($rencanaIds, $progresIds): void {
                    $q->where(function ($rq) use ($rencanaIds): void {
                        $rq->where('subject_type', 'rencana')->whereIn('subject_id', $rencanaIds ?: [-1]);
                    })->orWhere(function ($pq) use ($progresIds): void {
                        $pq->where('subject_type', 'progres')->whereIn('subject_id', $progresIds ?: [-1]);
                    });
                })
                ->latest()
                ->paginate(30);

            $pendingEvidence = new LengthAwarePaginator([], 0, 20, 1, ['pageName' => 'bukti_page']);
            $pendingIru = new LengthAwarePaginator([], 0, 20, 1, ['pageName' => 'iru_page']);
            $riwayatTerbaru = RiwayatPerubahan::query()
                ->whereHas('risiko', fn ($q) => $q->where('bidang_id', $bidangId))
                ->with(['pelaku', 'risiko.bidang'])
                ->latest('terjadi_pada')
                ->limit(25)
                ->get();

            $permintaanDetails = $this->buildPermintaanDetails($permintaan);
            $riwayatDetails = $this->buildRiwayatDetails($riwayatTerbaru);

            return view('persetujuan.index', compact(
                'permintaan',
                'pendingFormulir',
                'pendingEvidence',
                'pendingPlans',
                'pendingProgress',
                'pendingIru',
                'riwayatTerbaru',
                'permintaanDetails',
                'riwayatDetails'
            ));
        }

        // Admin / SKKI: Final Approval atas pengajuan yang sudah lolos validasi Kepala Bidang
        $pendingFormulir = FormulirMitigasi::query()
            ->where('status_verifikasi', 'pending')
            ->with(['risiko.bidang', 'pengisi', 'disetujuiKabidOleh'])
            ->oldest()
            ->paginate(20, ['*'], 'formulir_page');

        $permintaan = PermintaanPersetujuan::query()
            ->with(['requester', 'reviewer', 'disetujuiKabidOleh'])
            ->where('status', '!=', 'pending_kabid')
            ->orderByRaw("CASE WHEN status = 'pending' THEN 0 ELSE 1 END")
            ->latest()
            ->paginate(30);

        $pendingEvidence = KejadianLed::query()
            ->where('status_verifikasi', 'pending')
            ->with(['risiko.bidang', 'user'])
            ->oldest('terjadi_pada')
            ->paginate(20, ['*'], 'bukti_page');

        $pendingPlans = RencanaMitigasi::query()
            ->where('status_verifikasi', 'pending')
            ->with(['risiko.bidang', 'user', 'disetujuiKabidOleh'])
            ->oldest()
            ->paginate(20, ['*'], 'rencana_page');

        $pendingProgress = ProgresMitigasi::query()
            ->where('status_verifikasi', 'pending')
            ->with(['rencana.risiko.bidang', 'user', 'disetujuiKabidOleh'])
            ->oldest()
            ->paginate(20, ['*'], 'progres_page');

        $pendingIru = PemantauanIru::query()
            ->where('status_verifikasi', 'pending')
            ->with(['indikatorRisiko.risiko.bidang', 'user'])
            ->oldest('tanggal_pengukuran')
            ->paginate(20, ['*'], 'iru_page');

        $riwayatTerbaru = RiwayatPerubahan::query()
            ->with(['pelaku', 'risiko.bidang'])
            ->latest('terjadi_pada')
            ->limit(25)
            ->get();

        $permintaanDetails = $this->buildPermintaanDetails($permintaan);
        $riwayatDetails = $this->buildRiwayatDetails($riwayatTerbaru);

        return view('persetujuan.index', compact(
            'permintaan',
            'pendingFormulir',
            'pendingEvidence',
            'pendingPlans',
            'pendingProgress',
            'pendingIru',
            'riwayatTerbaru',
            'permintaanDetails',
            'riwayatDetails'
        ));
    }

    public function approve(Request $request, PermintaanPersetujuan $permintaanPersetujuan): RedirectResponse
    {
        $user = $request->user();
        $subject = $permintaanPersetujuan->subject();
        abort_if(! $subject, 404);
        $requestRisk = $permintaanPersetujuan->subjectRisk();

        $bolehKabid = $user->canValidateBidang($requestRisk?->bidang_id)
            && in_array($permintaanPersetujuan->subject_type, ['rencana', 'progres'], true);

        abort_unless($user->isPrivileged() || $bolehKabid, 403);
        abort_if((int) $permintaanPersetujuan->requested_by === (int) $user->id, 403);

        // Tahap 1: Validasi Kepala Bidang (pending_kabid -> pending)
        if ($user->isKepalaBidang()) {
            $this->ensureStatus($permintaanPersetujuan, 'pending_kabid', 'Hanya permintaan yang menunggu validasi Kepala Bidang yang dapat diproses.');

            DB::transaction(function () use ($user, $permintaanPersetujuan, $requestRisk, $subject): void {
                $lockedRequest = PermintaanPersetujuan::query()
                    ->lockForUpdate()
                    ->findOrFail($permintaanPersetujuan->id);
                $this->ensureStatus($lockedRequest, 'pending_kabid', 'Permintaan ini sudah ditinjau sebelumnya.');

                $lockedRequest->update([
                    'status' => 'pending',
                    'disetujui_kabid_oleh' => $user->id,
                    'disetujui_kabid_pada' => now(),
                    'catatan_kabid' => null,
                ]);

                $substantiveSebelum = PerubahanAuditFormatter::extractSubstantiveSnapshot($subject);
                $logSebelum = $substantiveSebelum;
                $logSesudah = null;
                if ($lockedRequest->action === 'update') {
                    $cleanUsulan = PerubahanAuditFormatter::stripInternalKeys($lockedRequest->payload ?? []);
                    $diff = PerubahanAuditFormatter::extractChangedOnly(
                        $substantiveSebelum,
                        array_merge($substantiveSebelum, $cleanUsulan)
                    );
                    $logSebelum = $diff['sebelum'];
                    $logSesudah = $diff['sesudah'];
                }

                RiwayatPerubahan::catat(
                    modelType: $lockedRequest->subject_type,
                    modelId: $lockedRequest->subject_id,
                    aksi: 'kabid_approved',
                    risikoId: $requestRisk?->id,
                    ringkasan: "Validasi Kepala Bidang ({$lockedRequest->action}): {$lockedRequest->subjectDescription()} diteruskan ke Admin",
                    dataSebelum: $logSebelum,
                    dataSesudah: $logSesudah,
                    dilakukanOleh: $user->id
                );
            });

            return back()->with('success', 'Permintaan perubahan divalidasi Kepala Bidang dan diteruskan ke Admin untuk final approval.');
        }

        // Tahap 2: Final Approval Admin / SKKI (wajib sudah lolos validasi Kepala Bidang)
        $this->ensureStatus(
            $permintaanPersetujuan,
            'pending',
            $permintaanPersetujuan->status === 'pending_kabid'
                ? 'Permintaan ini harus divalidasi Kepala Bidang terlebih dahulu sebelum final approval Admin.'
                : 'Permintaan ini sudah ditinjau sebelumnya.'
        );

        if ($permintaanPersetujuan->action === 'update' && $subject instanceof KejadianLed) {
            abort_unless($permintaanPersetujuan->payload['bukti_path'] ?? null, 422);
        }

        $localFilesLama = [];
        $publicFilesLama = [];
        $localFileSubjectLama = null;
        $publicFileSubjectLama = null;
        if (($subject instanceof KejadianLed || $subject instanceof PemantauanIru) && $subject->bukti_path) {
            $localFileSubjectLama = $subject->bukti_path;
            $localFilesLama[] = $subject->bukti_path;
        } elseif ($subject instanceof RencanaMitigasi) {
            if ($subject->bukti_path) {
                $localFileSubjectLama = $subject->bukti_path;
                $localFilesLama[] = $subject->bukti_path;
            }
            foreach ($subject->progres as $progres) {
                if ($progres->bukti_path) {
                    $localFilesLama[] = $progres->bukti_path;
                }
                if ($progres->file_bukti) {
                    $publicFilesLama[] = $progres->file_bukti;
                }
            }
        } elseif ($subject instanceof ProgresMitigasi) {
            if ($subject->bukti_path) {
                $localFileSubjectLama = $subject->bukti_path;
                $localFilesLama[] = $subject->bukti_path;
            }
            if ($subject->file_bukti) {
                $publicFileSubjectLama = $subject->file_bukti;
                $publicFilesLama[] = $subject->file_bukti;
            }
        }

        DB::transaction(function () use ($request, $permintaanPersetujuan, $requestRisk): void {
            $lockedRequest = PermintaanPersetujuan::query()
                ->lockForUpdate()
                ->findOrFail($permintaanPersetujuan->id);
            $this->ensureStatus($lockedRequest, 'pending', 'Permintaan ini sudah ditinjau sebelumnya.');
            $subjectClass = PermintaanPersetujuan::SUBJECT_TYPES[$lockedRequest->subject_type] ?? null;
            if (! $subjectClass) {
                throw ValidationException::withMessages([
                    'approval' => 'Jenis data pada permintaan tidak dikenali.',
                ]);
            }
            $lockedSubject = $subjectClass::query()
                ->lockForUpdate()
                ->findOrFail($lockedRequest->subject_id);

            $substantiveSebelum = PerubahanAuditFormatter::extractSubstantiveSnapshot($lockedSubject);
            $metaSubjek = PerubahanAuditFormatter::extractMeta($lockedSubject);
            $storedPayload = is_array($lockedRequest->payload) ? $lockedRequest->payload : [];
            $storedPayload['_snapshot'] = $storedPayload['_snapshot'] ?? $substantiveSebelum;
            $storedPayload['_meta'] = $storedPayload['_meta'] ?? $metaSubjek;
            $deskripsiSubjek = $lockedRequest->subjectDescription();

            if ($lockedRequest->action === 'delete') {
                $lockedSubject->delete();
                RiwayatPerubahan::catat(
                    modelType: $lockedRequest->subject_type,
                    modelId: $lockedRequest->subject_id,
                    aksi: 'deleted',
                    risikoId: $requestRisk?->id,
                    ringkasan: "Penghapusan disetujui: {$deskripsiSubjek}",
                    dataSebelum: $substantiveSebelum,
                    dilakukanOleh: $request->user()->id
                );
            } elseif ($lockedRequest->action === 'update') {
                $payload = PerubahanAuditFormatter::stripInternalKeys($storedPayload);

                if ($lockedSubject instanceof KejadianLed) {
                    $payload['status_verifikasi'] = 'pending';
                    $payload['diverifikasi_oleh'] = null;
                    $payload['diverifikasi_pada'] = null;
                    $payload['catatan_verifikasi'] = null;
                } elseif ($lockedSubject instanceof RencanaMitigasi || $lockedSubject instanceof ProgresMitigasi || $lockedSubject instanceof PemantauanIru) {
                    $payload['status_verifikasi'] = 'approved';
                    $payload['diverifikasi_oleh'] = $request->user()->id;
                    $payload['diverifikasi_pada'] = now();
                    $payload['catatan_verifikasi'] = null;
                    if (($lockedSubject instanceof RencanaMitigasi || $lockedSubject instanceof ProgresMitigasi) && $lockedRequest->disetujui_kabid_oleh) {
                        $payload['disetujui_kabid_oleh'] = $lockedRequest->disetujui_kabid_oleh;
                        $payload['disetujui_kabid_pada'] = $lockedRequest->disetujui_kabid_pada;
                    }
                }

                $lockedSubject->update($payload);
                $substantiveSesudah = PerubahanAuditFormatter::extractSubstantiveSnapshot($lockedSubject);
                $diff = PerubahanAuditFormatter::extractChangedOnly($substantiveSebelum, $substantiveSesudah);

                RiwayatPerubahan::catat(
                    modelType: $lockedRequest->subject_type,
                    modelId: $lockedRequest->subject_id,
                    aksi: 'edited',
                    risikoId: $requestRisk?->id,
                    ringkasan: "Perubahan disetujui: {$deskripsiSubjek}",
                    dataSebelum: $diff['sebelum'],
                    dataSesudah: $diff['sesudah'],
                    dilakukanOleh: $request->user()->id
                );
            } else {
                throw ValidationException::withMessages([
                    'approval' => 'Jenis permintaan tidak dikenali.',
                ]);
            }

            $lockedRequest->update([
                'status' => 'approved',
                'payload' => $storedPayload,
                'reviewed_by' => $request->user()->id,
                'reviewed_at' => now(),
            ]);
        });

        if ($permintaanPersetujuan->action === 'delete') {
            Storage::disk('local')->delete($localFilesLama);
            Storage::disk('public')->delete($publicFilesLama);
        } elseif ($permintaanPersetujuan->action === 'update') {
            if (($subject instanceof KejadianLed || $subject instanceof PemantauanIru) && $localFileSubjectLama
                && $subject->fresh()?->bukti_path !== $localFileSubjectLama) {
                Storage::disk('local')->delete($localFileSubjectLama);
            } elseif ($subject instanceof RencanaMitigasi && $localFileSubjectLama
                && $subject->fresh()?->bukti_path !== $localFileSubjectLama) {
                Storage::disk('local')->delete($localFileSubjectLama);
            } elseif ($subject instanceof ProgresMitigasi) {
                $fresh = $subject->fresh();
                if ($localFileSubjectLama && $fresh?->bukti_path !== $localFileSubjectLama) {
                    Storage::disk('local')->delete($localFileSubjectLama);
                }
                if ($publicFileSubjectLama && $fresh?->file_bukti !== $publicFileSubjectLama) {
                    Storage::disk('public')->delete($publicFileSubjectLama);
                }
            }
        }

        if ($subject instanceof RencanaMitigasi && $requestRisk) {
            app(MitigasiSyncService::class)->syncFromRencanaToFormulir(
                $requestRisk,
                $request->user()->id,
                true
            );
        }

        return back()->with('success', 'Permintaan perubahan telah disetujui (final).');
    }

    public function reject(Request $request, PermintaanPersetujuan $permintaanPersetujuan): RedirectResponse
    {
        $user = $request->user();
        $requestRisk = $permintaanPersetujuan->subjectRisk();
        $bolehKabid = $user->canValidateBidang($requestRisk?->bidang_id)
            && in_array($permintaanPersetujuan->subject_type, ['rencana', 'progres'], true);

        abort_unless($user->isPrivileged() || $bolehKabid, 403);
        abort_if((int) $permintaanPersetujuan->requested_by === (int) $user->id, 403);

        $expectedStatus = $user->isKepalaBidang() ? 'pending_kabid' : 'pending';
        $this->ensureStatus($permintaanPersetujuan, $expectedStatus, 'Permintaan ini tidak dapat ditolak pada tahap saat ini.');

        $data = $request->validate([
            'review_note' => ['required', 'string', 'max:2000'],
        ], [
            'review_note.required' => 'Alasan penolakan wajib diisi.',
        ]);

        DB::transaction(function () use ($user, $permintaanPersetujuan, $data, $requestRisk, $expectedStatus): void {
            $lockedRequest = PermintaanPersetujuan::query()
                ->lockForUpdate()
                ->findOrFail($permintaanPersetujuan->id);
            $this->ensureStatus($lockedRequest, $expectedStatus, 'Permintaan ini sudah ditinjau sebelumnya.');

            $updatePayload = [
                'status' => 'rejected',
                'reviewed_by' => $user->id,
                'reviewed_at' => now(),
                'review_note' => $data['review_note'],
            ];
            if ($user->isKepalaBidang()) {
                $updatePayload['catatan_kabid'] = $data['review_note'];
            }

            $lockedRequest->update($updatePayload);

            $subject = $lockedRequest->subject();
            $logSebelum = $subject
                ? PerubahanAuditFormatter::extractSubstantiveSnapshot($subject)
                : (is_array($lockedRequest->payload['_snapshot'] ?? null) ? $lockedRequest->payload['_snapshot'] : null);
            $logUsulan = $lockedRequest->action === 'update'
                ? PerubahanAuditFormatter::stripInternalKeys($lockedRequest->payload ?? [])
                : null;

            RiwayatPerubahan::catat(
                modelType: $lockedRequest->subject_type,
                modelId: $lockedRequest->subject_id,
                aksi: $user->isKepalaBidang() ? 'kabid_rejected' : 'rejected',
                risikoId: $requestRisk?->id,
                ringkasan: ($user->isKepalaBidang() ? 'Penolakan Kepala Bidang' : 'Penolakan permintaan') . " ({$lockedRequest->action}): {$lockedRequest->subjectDescription()}",
                dataSebelum: $logSebelum,
                dataSesudah: $logUsulan,
                alasan: $data['review_note'],
                dilakukanOleh: $user->id
            );
        });

        $subject = $permintaanPersetujuan->subject();
        if (isset($permintaanPersetujuan->payload['bukti_path'])
            && $permintaanPersetujuan->payload['bukti_path'] !== $subject?->bukti_path) {
            Storage::disk('local')->delete($permintaanPersetujuan->payload['bukti_path']);
        }
        if ($subject instanceof ProgresMitigasi
            && isset($permintaanPersetujuan->payload['file_bukti'])
            && $permintaanPersetujuan->payload['file_bukti'] !== $subject->file_bukti) {
            Storage::disk('public')->delete($permintaanPersetujuan->payload['file_bukti']);
        }

        return back()->with('success', $user->isKepalaBidang()
            ? 'Permintaan perubahan ditolak Kepala Bidang beserta alasan penolakan.'
            : 'Permintaan perubahan ditolak beserta alasan penolakan.');
    }

    public function evidence(Request $request, PermintaanPersetujuan $permintaanPersetujuan)
    {
        $user = $request->user();
        $requestRisk = $permintaanPersetujuan->subjectRisk();

        abort_unless(
            $user->isPrivileged()
                || (int) $permintaanPersetujuan->requested_by === (int) $user->id
                || $user->canValidateBidang($requestRisk?->bidang_id),
            403
        );
        abort_unless($permintaanPersetujuan->action === 'update', 404);
        $path = $permintaanPersetujuan->payload['bukti_path'] ?? null;
        abort_unless(is_string($path), 404);

        return response()->download(Storage::disk('local')->path($path));
    }

    /**
     * @param  iterable<int, PermintaanPersetujuan>  $permintaan
     * @return array<int, array<string, mixed>>
     */
    private function buildPermintaanDetails(iterable $permintaan): array
    {
        $details = [];
        foreach ($permintaan as $item) {
            $details[$item->id] = PerubahanAuditFormatter::describePermintaan($item);
        }

        return $details;
    }

    /**
     * @param  iterable<int, RiwayatPerubahan>  $riwayatTerbaru
     * @return array<int, array<string, mixed>>
     */
    private function buildRiwayatDetails(iterable $riwayatTerbaru): array
    {
        $details = [];
        foreach ($riwayatTerbaru as $rw) {
            $details[$rw->id] = PerubahanAuditFormatter::describeRiwayat($rw);
        }

        return $details;
    }

    private function ensureStatus(PermintaanPersetujuan $permintaan, string $expected, string $message): void
    {
        if ($permintaan->status !== $expected) {
            throw ValidationException::withMessages([
                'approval' => $message,
            ]);
        }
    }
}
