<?php

namespace App\Models;

use Database\Factories\PemantauanIruFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PemantauanIru extends Model
{
    /** @use HasFactory<PemantauanIruFactory> */
    use HasFactory;

    protected $attributes = [
        'status_verifikasi' => 'approved',
    ];

    protected $table = 'pemantauan_iru';

    protected $fillable = [
        'indikator_risiko_id',
        'user_id',
        'tanggal_pengukuran',
        'nilai_aktual',
        'catatan',
        'jenis_pegawai_perbaikan',
        'jumlah_pegawai_perbaikan',
        'catatan_evaluasi',
        'bukti_path',
        'status_verifikasi',
        'diverifikasi_oleh',
        'diverifikasi_pada',
        'catatan_verifikasi',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_pengukuran' => 'date',
            'nilai_aktual' => 'decimal:4',
            'diverifikasi_pada' => 'datetime',
        ];
    }

    public function indikatorRisiko(): BelongsTo
    {
        return $this->belongsTo(IndikatorRisiko::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function diverifikasiOleh(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diverifikasi_oleh');
    }

    public function getStatusAttribute(): string
    {
        return $this->indikatorRisiko->statusUntuk((float) $this->nilai_aktual);
    }
}
