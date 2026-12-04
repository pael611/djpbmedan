<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EvaluasiRisikoBulanan extends Model
{
    protected $table = 'evaluasi_risiko_bulanan';

    protected $fillable = [
        'risiko_id',
        'tahun',
        'bulan',
        'level_kemungkinan',
        'level_dampak',
        'besaran_risiko',
        'warna_risiko',
        'catatan',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'tahun' => 'integer',
            'bulan' => 'integer',
            'level_kemungkinan' => 'integer',
            'level_dampak' => 'integer',
            'besaran_risiko' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (EvaluasiRisikoBulanan $evaluasi): void {
            $evaluasi->besaran_risiko = Risiko::hitungBesaran(
                (int) $evaluasi->level_kemungkinan,
                (int) $evaluasi->level_dampak
            );
            $evaluasi->warna_risiko = Risiko::klasifikasi($evaluasi->besaran_risiko)['kode'];
        });
    }

    public function risiko(): BelongsTo
    {
        return $this->belongsTo(Risiko::class, 'risiko_id');
    }

    public function pengubah(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function getKlasifikasiAttribute(): array
    {
        return Risiko::klasifikasi((int) $this->besaran_risiko);
    }

    public function getTriwulanAttribute(): int
    {
        return (int) ceil(((int) $this->bulan) / 3);
    }
}
