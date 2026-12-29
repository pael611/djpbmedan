<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

class DelegasiKabid extends Model
{
    protected $table = 'delegasi_kabid';

    protected $fillable = [
        'bidang_id',
        'kabid_id',
        'delegate_user_id',
        'berlaku_mulai',
        'berlaku_selesai',
        'nomor_sk',
        'catatan',
        'is_aktif',
        'ditetapkan_oleh',
    ];

    protected function casts(): array
    {
        return [
            'berlaku_mulai' => 'date',
            'berlaku_selesai' => 'date',
            'is_aktif' => 'boolean',
        ];
    }

    public function bidang(): BelongsTo
    {
        return $this->belongsTo(Bidang::class);
    }

    public function kabid(): BelongsTo
    {
        return $this->belongsTo(User::class, 'kabid_id');
    }

    public function delegateUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'delegate_user_id');
    }

    public function ditetapkanOleh(): BelongsTo
    {
        return $this->belongsTo(User::class, 'ditetapkan_oleh');
    }

    public function scopeActiveOn(Builder $query, ?Carbon $date = null): Builder
    {
        $tanggal = ($date ?? now())->toDateString();

        return $query
            ->where('is_aktif', true)
            ->whereDate('berlaku_mulai', '<=', $tanggal)
            ->whereDate('berlaku_selesai', '>=', $tanggal);
    }
}
