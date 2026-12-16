<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RiwayatPerubahan extends Model
{
    public const LABEL_AKSI = [
        'rejected' => 'Ditolak',
        'edited' => 'Diubah',
        'deleted' => 'Dihapus',
        'resubmitted' => 'Diajukan Ulang',
        'iru_updated' => 'Perubahan Ketetapan IRU',
        'kabid_approved' => 'Disetujui Kepala Bidang',
        'kabid_rejected' => 'Ditolak Kepala Bidang',
    ];

    protected $table = 'riwayat_perubahan';

    protected $fillable = [
        'risiko_id',
        'model_type',
        'model_id',
        'aksi',
        'ringkasan',
        'data_sebelum',
        'data_sesudah',
        'alasan',
        'dilakukan_oleh',
        'terjadi_pada',
    ];

    protected function casts(): array
    {
        return [
            'data_sebelum' => 'array',
            'data_sesudah' => 'array',
            'terjadi_pada' => 'datetime',
        ];
    }

    public function risiko(): BelongsTo
    {
        return $this->belongsTo(Risiko::class);
    }

    public function pelaku(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dilakukan_oleh');
    }

    public function getLabelAksiAttribute(): string
    {
        return self::LABEL_AKSI[$this->aksi] ?? ucfirst($this->aksi);
    }

    /**
     * Mencatat snapshot historis untuk aksi penolakan, perubahan, penghapusan, atau pengajuan ulang.
     *
     * @param  array<string, mixed>|null  $dataSebelum
     * @param  array<string, mixed>|null  $dataSesudah
     */
    public static function catat(
        string $modelType,
        int $modelId,
        string $aksi,
        ?int $risikoId = null,
        ?string $ringkasan = null,
        ?array $dataSebelum = null,
        ?array $dataSesudah = null,
        ?string $alasan = null,
        ?int $dilakukanOleh = null
    ): self {
        return self::create([
            'risiko_id' => $risikoId,
            'model_type' => $modelType,
            'model_id' => $modelId,
            'aksi' => $aksi,
            'ringkasan' => $ringkasan,
            'data_sebelum' => $dataSebelum,
            'data_sesudah' => $dataSesudah,
            'alasan' => $alasan,
            'dilakukan_oleh' => $dilakukanOleh,
            'terjadi_pada' => now(),
        ]);
    }
}
