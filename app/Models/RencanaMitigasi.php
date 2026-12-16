<?php

namespace App\Models;

use App\Support\RichTextSanitizer;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class RencanaMitigasi extends Model
{
    protected $attributes = [
        'status_verifikasi' => 'approved',
    ];

    protected $table = 'rencana_mitigasi';

    protected $fillable = [
        'risiko_id',
        'nomor_rencana',
        'user_id',
        'deskripsi_rencana',
        'bukti_path',
        'bukti_paths',
        'status_verifikasi',
        'diverifikasi_oleh',
        'diverifikasi_pada',
        'catatan_verifikasi',
        'disetujui_kabid_oleh',
        'disetujui_kabid_pada',
        'catatan_kabid',
    ];

    protected function casts(): array
    {
        return [
            'bukti_paths' => 'array',
            'diverifikasi_pada' => 'datetime',
            'disetujui_kabid_pada' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (RencanaMitigasi $rencana): void {
            if (! $rencana->nomor_rencana && $rencana->risiko_id) {
                $maxNomor = self::query()
                    ->where('risiko_id', $rencana->risiko_id)
                    ->max('nomor_rencana');
                $rencana->nomor_rencana = ((int) $maxNomor) + 1;
            }
        });
    }

    /** @return array<int, string> */
    public function semuaBuktiPaths(): array
    {
        $paths = is_array($this->bukti_paths)
            ? array_values(array_filter($this->bukti_paths, fn ($p) => is_string($p) && $p !== ''))
            : [];

        if ($paths === [] && is_string($this->bukti_path) && $this->bukti_path !== '') {
            $paths[] = $this->bukti_path;
        }

        return array_values(array_unique($paths));
    }

    public function getDeskripsiRencanaAttribute(?string $value): string
    {
        return RichTextSanitizer::sanitize($value ?? '');
    }

    public function risiko(): BelongsTo
    {
        return $this->belongsTo(Risiko::class, 'risiko_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function diverifikasiOleh(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diverifikasi_oleh');
    }

    public function disetujuiKabidOleh(): BelongsTo
    {
        return $this->belongsTo(User::class, 'disetujui_kabid_oleh');
    }

    public function progres(): HasMany
    {
        return $this->hasMany(ProgresMitigasi::class, 'rencana_id')->orderBy('tahun')->orderBy('bulan');
    }
}
