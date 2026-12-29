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
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class PermintaanPersetujuanController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $validatableBidangIds = $user->validatableBidangIds();
        abort_unless($user->canApproveRiskSubstantive() || $validatableBidangIds !== [], 403);

        if (! $user->canApproveRiskSubstantive()) {
            $pendingFormulir = FormulirMitigasi::query()
                ->where('status_verifikasi', 'pending_kabid')
                ->whereHas('risiko', fn ($q) => $q->whereIn('bidang_id', $validatableBidangIds))
                ->with(['risiko.bidang', 'pengisi'])
                ->oldest()
                ->paginate(20, ['*'], 'formulir_page');

            $pendingPlans = RencanaMitigasi::query()
                ->where('status_verifikasi', 'pending_kabid')
                ->whereHas('risiko', fn ($q) => $q->whereIn('bidang_id', $validatableBidangIds))
                ->with(['risiko.bidang', 'user'])
                ->oldest()
                ->paginate(20, ['*'], 'rencana_page');

            $pendingProgress = ProgresMitigasi::query()
                ->where('status_verifikasi', 'pending_kabid')
                ->whereHas('rencana.risiko', fn ($q) => $q->whereIn('bidang_id', $validatableBidangIds))
                ->with(['rencana.risiko.bidang', 'user'])
                ->oldest()
                ->paginate(20, ['*'], 'progres_page');

            $pendingEvidence = KejadianLed::query()
                ->where('status_verifikasi', 'pending_kabid')
                ->whereHas('risiko', fn ($q) => $q->whereIn('bidang_id', $validatableBidangIds))
                ->with(['risiko.bidang', 'user'])
                ->oldest('terjadi_pada')
                ->paginate(20, ['*'], 'bukti_page');

            $pendingIru = PemantauanIru::query()
                ->where('status_verifikasi', 'pending_kabid')
                ->whereHas('indikatorRisiko.risiko', fn ($q) => $q->whereIn('bidang_id', $validatableBidangIds))
                ->with(['indikatorRisiko.risiko.bidang', 'user'])
                ->oldest('tanggal_pengukuran')
                ->paginate(20, ['*'], 'iru_page');

            $formulirIds = FormulirMitigasi::query()
                ->whereHas('risiko', fn ($q) => $q->whereIn('bidang_id', $validatableBidangIds))
                ->pluck('id')
                ->all();
            $rencanaIds = RencanaMitigasi::query()
                ->whereHas('risiko', fn ($q) => $q->whereIn('bidang_id', $validatableBidangIds))
                ->pluck('id')
                ->all();
            $progresIds = ProgresMitigasi::query()
                ->whereHas('rencana.risiko', fn ($q) => $q->whereIn('bidang_id', $validatableBidangIds))
                ->pluck('id')
                ->all();
            $iruIds = PemantauanIru::query()
                ->whereHas('indikatorRisiko.risiko', fn ($q) => $q->whereIn('bidang_id', $validatableBidangIds))
                ->pluck('id')
                ->all();
            $ledIds = KejadianLed::query()
                ->whereHas('risiko', fn ($q) => $q->whereIn('bidang_id', $validatableBidangIds))
                ->pluck('id')
                ->all();

            $permintaan = PermintaanPersetujuan::query()
                ->with(['requester', 'reviewer', 'disetujuiKabidOleh'])
                ->where('status', 'pending_kabid')
                ->where(function ($q) use ($formulirIds, $rencanaIds, $progresIds, $iruIds, $ledIds): void {
                    $q->where(function ($fq) use ($formulirIds): void {
                        $fq->where('subject_type', 'formulir_mitigasi')->whereIn('subject_id', $formulirIds ?: [-1]);
                    })->orWhere(function ($rq) use ($rencanaIds): void {
                        $rq->where('subject_type', 'rencana')->whereIn('subject_id', $rencanaIds ?: [-1]);
                    })->orWhere(function ($pq) use ($progresIds): void {
                        $pq->where('subject_type', 'progres')->whereIn('subject_id', $progresIds ?: [-1]);
                    })->orWhere(function ($iq) use ($iruIds): void {
                        $iq->where('subject_type', 'pengukuran')->whereIn('subject_id', $iruIds ?: [-1]);
                    })->orWhere(function ($lq) use ($ledIds): void {
                        $lq->where('subject_type', 'kejadian')->whereIn('subject_id', $ledIds ?: [-1]);
                    });
                })
                ->latest()
                ->paginate(30);

            $riwayatTerbaru = RiwayatPerubahan::query()
                ->whereHas('risiko', fn ($q) => $q->whereIn('bidang_id', $validatableBidangIds))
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
            && in_array($permintaanPersetujuan->subject_type, self::KABID_STAGE_SUBJECTS, true);

        abort_unless($user->canApproveRiskSubstantive() || $bolehKabid, 403);
        abort_if((int) $permintaanPersetujuan->requested_by === (int) $user->id, 403);

        // Tahap 1: Validasi Kepala Bidang / Plt aktif (pending_kabid -> pending)
        if ($bolehKabid && ! $user->canApproveRiskSubstantive()) {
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
        $localFilesSubjectLama = [];
        $publicFileSubjectLama = null;
        if ($subject instanceof KejadianLed && $subject->bukti_path) {
            $localFilesSubjectLama = [$subject->bukti_path];
            $localFilesLama = [$subject->bukti_path];
        } elseif ($subject instanceof PemantauanIru) {
            $localFilesSubjectLama = $subject->semuaBuktiPaths();
            $localFilesLama = $localFilesSubjectLama;
        } elseif ($subject instanceof RencanaMitigasi) {
            $localFilesSubjectLama = $subject->semuaBuktiPaths();
            $localFilesLama = $localFilesSubjectLama;
            foreach ($subject->progres as $progres) {
                $localFilesLama = array_merge($localFilesLama, $progres->semuaBuktiPaths());
                if ($progres->file_bukti) {
                    $publicFilesLama[] = $progres->file_bukti;
                }
            }
            $localFilesLama = array_values(array_unique($localFilesLama));
        } elseif ($subject instanceof ProgresMitigasi) {
            $localFilesSubjectLama = $subject->semuaBuktiPaths();
            $localFilesLama = $localFilesSubjectLama;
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
                    if ($lockedRequest->disetujui_kabid_oleh) {
                        $payload['disetujui_kabid_oleh'] = $lockedRequest->disetujui_kabid_oleh;
                        $payload['disetujui_kabid_pada'] = $lockedRequest->disetujui_kabid_pada;
                    }
                } elseif ($lockedSubject instanceof FormulirMitigasi || $lockedSubject instanceof RencanaMitigasi || $lockedSubject instanceof ProgresMitigasi || $lockedSubject instanceof PemantauanIru) {
                    $payload['status_verifikasi'] = 'approved';
                    $payload['diverifikasi_oleh'] = $request->user()->id;
                    $payload['diverifikasi_pada'] = now();
                    $payload['catatan_verifikasi'] = null;
                    if ($lockedRequest->disetujui_kabid_oleh) {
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
        } elseif ($permintaanPersetujuan->action === 'update' && $localFilesSubjectLama !== []) {
            $fresh = $subject->fresh();
            $localFilesBaru = match (true) {
                $fresh instanceof PemantauanIru || $fresh instanceof RencanaMitigasi || $fresh instanceof ProgresMitigasi => $fresh->semuaBuktiPaths(),
                $fresh instanceof KejadianLed && $fresh->bukti_path => [$fresh->bukti_path],
                default => [],
            };
            foreach (array_diff($localFilesSubjectLama, $localFilesBaru) as $oldPath) {
                Storage::disk('local')->delete($oldPath);
            }
            if ($fresh instanceof ProgresMitigasi && $publicFileSubjectLama && $fresh->file_bukti !== $publicFileSubjectLama) {
                Storage::disk('public')->delete($publicFileSubjectLama);
            }
        }

        if ($subject instanceof FormulirMitigasi) {
            app(MitigasiSyncService::class)->syncFromFormulirToRencana(
                $subject->fresh(),
                $request->user()->id
            );
        } elseif ($subject instanceof RencanaMitigasi && $requestRisk) {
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
            && in_array($permintaanPersetujuan->subject_type, self::KABID_STAGE_SUBJECTS, true);
        $isKabidStage = $bolehKabid && ! $user->canApproveRiskSubstantive();

        abort_unless($user->canApproveRiskSubstantive() || $bolehKabid, 403);
        abort_if((int) $permintaanPersetujuan->requested_by === (int) $user->id, 403);

        $expectedStatus = $isKabidStage ? 'pending_kabid' : 'pending';
        $this->ensureStatus($permintaanPersetujuan, $expectedStatus, 'Permintaan ini tidak dapat ditolak pada tahap saat ini.');

        $data = $request->validate([
            'review_note' => ['required', 'string', 'max:2000'],
        ], [
            'review_note.required' => 'Alasan penolakan wajib diisi.',
        ]);

        DB::transaction(function () use ($user, $permintaanPersetujuan, $data, $requestRisk, $expectedStatus, $isKabidStage): void {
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
            if ($isKabidStage) {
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
                aksi: $isKabidStage ? 'kabid_rejected' : 'rejected',
                risikoId: $requestRisk?->id,
                ringkasan: ($isKabidStage ? 'Penolakan Kepala Bidang' : 'Penolakan permintaan') . " ({$lockedRequest->action}): {$lockedRequest->subjectDescription()}",
                dataSebelum: $logSebelum,
                dataSesudah: $logUsulan,
                alasan: $data['review_note'],
                dilakukanOleh: $user->id
            );
        });

        $subject = $permintaanPersetujuan->subject();
        $subjectPaths = match (true) {
            $subject instanceof PemantauanIru || $subject instanceof RencanaMitigasi || $subject instanceof ProgresMitigasi => $subject->semuaBuktiPaths(),
            $subject instanceof KejadianLed && $subject->bukti_path => [$subject->bukti_path],
            default => [],
        };
        $payloadPaths = $this->extractPayloadBuktiPaths($permintaanPersetujuan->payload ?? []);
        foreach (array_diff($payloadPaths, $subjectPaths) as $unusedPath) {
            Storage::disk('local')->delete($unusedPath);
        }
        if ($subject instanceof ProgresMitigasi
            && isset($permintaanPersetujuan->payload['file_bukti'])
            && $permintaanPersetujuan->payload['file_bukti'] !== $subject->file_bukti) {
            Storage::disk('public')->delete($permintaanPersetujuan->payload['file_bukti']);
        }

        return back()->with('success', $isKabidStage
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
        $paths = $this->extractPayloadBuktiPaths($permintaanPersetujuan->payload ?? []);
        $index = max(0, (int) $request->query('index', 0));
        $path = $paths[$index] ?? null;
        abort_unless(is_string($path) && Storage::disk('local')->exists($path), 404);

        return response()->download(Storage::disk('local')->path($path));
    }

    /** Verifikasi massal (batch approve/reject) oleh Kepala Bidang/Plt atau Admin/SKKI. */
    public function batchVerify(Request $request): RedirectResponse
    {
        $user = $request->user();
        $isAdminStage = $user->canApproveRiskSubstantive();
        abort_unless($isAdminStage || $user->isValidatorForAnyBidang(), 403);

        $data = $request->validate([
            'subject_type' => ['required', Rule::in(['formulir_mitigasi', 'rencana', 'progres', 'pengukuran', 'kejadian'])],
            'ids' => ['required', 'array', 'min:1', 'max:50'],
            'ids.*' => ['integer'],
            'status_verifikasi' => ['required', Rule::in(['approved', 'rejected'])],
            'catatan_verifikasi' => ['required_if:status_verifikasi,rejected', 'nullable', 'string', 'max:2000'],
        ], [
            'catatan_verifikasi.required_if' => 'Alasan penolakan wajib diisi saat menolak pengajuan secara massal.',
        ]);

        $modelMap = [
            'formulir_mitigasi' => FormulirMitigasi::class,
            'rencana' => RencanaMitigasi::class,
            'progres' => ProgresMitigasi::class,
            'pengukuran' => PemantauanIru::class,
            'kejadian' => KejadianLed::class,
        ];
        $modelClass = $modelMap[$data['subject_type']];
        $expectedStatus = $isAdminStage ? 'pending' : 'pending_kabid';
        $berhasil = 0;
        $dilewati = 0;

        DB::transaction(function () use ($modelClass, $data, $user, $isAdminStage, $expectedStatus, &$berhasil, &$dilewati): void {
            $records = $modelClass::query()
                ->whereIn('id', array_unique($data['ids']))
                ->lockForUpdate()
                ->get();

            foreach ($records as $record) {
                $risiko = match (true) {
                    $record instanceof ProgresMitigasi => $record->rencana?->risiko,
                    $record instanceof PemantauanIru => $record->indikatorRisiko?->risiko,
                    default => $record->risiko,
                };

                if (! $isAdminStage && ! $user->canValidateBidang($risiko?->bidang_id)) {
                    $dilewati++;
                    continue;
                }

                $ownerId = $record instanceof FormulirMitigasi ? $record->diisi_oleh : $record->user_id;
                if ($ownerId !== null && (int) $ownerId === (int) $user->id) {
                    $dilewati++;
                    continue;
                }

                if ($record->status_verifikasi !== $expectedStatus) {
                    $dilewati++;
                    continue;
                }

                if ($record instanceof KejadianLed && ! $record->bukti_path) {
                    $dilewati++;
                    continue;
                }

                $catatan = $data['status_verifikasi'] === 'rejected'
                    ? trim((string) ($data['catatan_verifikasi'] ?? ''))
                    : null;

                if (! $isAdminStage && $data['status_verifikasi'] === 'approved') {
                    $record->update([
                        'status_verifikasi' => 'pending',
                        'disetujui_kabid_oleh' => $user->id,
                        'disetujui_kabid_pada' => now(),
                        'catatan_kabid' => null,
                        'catatan_verifikasi' => null,
                    ]);
                    $aksi = 'kabid_approved';
                } elseif (! $isAdminStage) {
                    $record->update([
                        'status_verifikasi' => 'rejected',
                        'diverifikasi_oleh' => $user->id,
                        'diverifikasi_pada' => now(),
                        'catatan_verifikasi' => $catatan,
                        'catatan_kabid' => $catatan,
                    ]);
                    $aksi = 'kabid_rejected';
                } else {
                    $record->update([
                        'status_verifikasi' => $data['status_verifikasi'],
                        'diverifikasi_oleh' => $user->id,
                        'diverifikasi_pada' => now(),
                        'catatan_verifikasi' => $catatan,
                    ]);
                    $aksi = $data['status_verifikasi'];
                }

                if ($isAdminStage && $data['status_verifikasi'] === 'approved') {
                    if ($record instanceof FormulirMitigasi) {
                        app(MitigasiSyncService::class)->syncFromFormulirToRencana($record->fresh(), $user->id);
                    } elseif ($record instanceof RencanaMitigasi && $risiko) {
                        app(MitigasiSyncService::class)->syncFromRencanaToFormulir($risiko, $user->id, true);
                    }
                }

                RiwayatPerubahan::catat(
                    modelType: $data['subject_type'],
                    modelId: $record->id,
                    aksi: $aksi,
                    risikoId: $risiko?->id,
                    ringkasan: "Verifikasi Massal ({$aksi}): {$data['subject_type']} #{$record->id}",
                    alasan: $catatan,
                    dilakukanOleh: $user->id
                );

                $berhasil++;
            }
        });

        return back()->with('success', "Verifikasi massal selesai: {$berhasil} data diproses, {$dilewati} dilewati.");
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<int, string>
     */
    private function extractPayloadBuktiPaths(array $payload): array
    {
        $paths = is_array($payload['bukti_paths'] ?? null)
            ? array_values(array_filter($payload['bukti_paths'], fn ($p) => is_string($p) && $p !== ''))
            : [];

        if ($paths !== []) {
            return $paths;
        }

        return is_string($payload['bukti_path'] ?? null) && $payload['bukti_path'] !== ''
            ? [$payload['bukti_path']]
            : [];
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
