<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AdendumPiagam extends Model
{
    protected $table = 'adendum_piagam';

    protected $fillable = [
        'tahun',
        'nomor_adendum',
        'judul',
        'tanggal_terbit',
        'dasar_perubahan',
        'ringkasan_perubahan',
        'jumlah_perubahan',
        'riwayat_ids',
        'diterbitkan_oleh',
    ];

    protected function casts(): array
    {
        return [
            'tahun' => 'integer',
            'tanggal_terbit' => 'date',
            'ringkasan_perubahan' => 'array',
            'jumlah_perubahan' => 'integer',
            'riwayat_ids' => 'array',
        ];
    }

    public function penerbit(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diterbitkan_oleh');
    }
}
