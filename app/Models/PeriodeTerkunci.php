<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Schema;

class PeriodeTerkunci extends Model
{
    protected $table = 'periode_terkunci';

    protected $fillable = [
        'tahun',
        'bulan',
        'dikunci_oleh',
        'dikunci_pada',
        'catatan',
    ];

    protected function casts(): array
    {
        return [
            'tahun' => 'integer',
            'bulan' => 'integer',
            'dikunci_pada' => 'datetime',
        ];
    }

    public function pengunci(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dikunci_oleh');
    }

    public static function isTerkunci(int $tahun, int $bulan): bool
    {
        if (! Schema::hasTable('periode_terkunci')) {
            return false;
        }

        return self::query()
            ->where('tahun', $tahun)
            ->where('bulan', $bulan)
            ->exists();
    }
}
