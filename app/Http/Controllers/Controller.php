<?php

namespace App\Http\Controllers;

use App\Models\PermintaanPersetujuan;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

abstract class Controller
{
    /**
     * Subjek mitigasi yang wajib melalui validasi berjenjang Kepala Bidang -> Admin.
     *
     * @var array<int, string>
     */
    private const KABID_STAGE_SUBJECTS = ['rencana', 'progres'];

    protected function requestChange(
        Request $request,
        Model $subject,
        string $subjectType,
        string $action,
        ?array $payload = null
    ): void {
        $this->ensureNoPendingRequest($subject, $subjectType);

        $user = $request->user();
        $requiresKabidStage = in_array($subjectType, self::KABID_STAGE_SUBJECTS, true);

        $attributes = [
            'subject_type' => $subjectType,
            'subject_id' => $subject->getKey(),
            'action' => $action,
            'payload' => $payload,
            'requested_by' => $user->id,
            'status' => 'pending',
        ];

        if ($requiresKabidStage) {
            if ($user->isKepalaBidang()) {
                $attributes['status'] = 'pending';
                $attributes['disetujui_kabid_oleh'] = $user->id;
                $attributes['disetujui_kabid_pada'] = now();
            } elseif (! $user->isPrivileged()) {
                $attributes['status'] = 'pending_kabid';
            }
        }

        PermintaanPersetujuan::query()->create($attributes);
    }

    protected function ensureNoPendingRequest(Model $subject, string $subjectType): void
    {
        $pendingRequestExists = PermintaanPersetujuan::query()
            ->where('subject_type', $subjectType)
            ->where('subject_id', $subject->getKey())
            ->whereIn('status', ['pending_kabid', 'pending'])
            ->exists();

        if ($pendingRequestExists) {
            throw ValidationException::withMessages([
                'approval' => 'Sudah ada permintaan perubahan yang menunggu persetujuan untuk data ini.',
            ]);
        }
    }
}
