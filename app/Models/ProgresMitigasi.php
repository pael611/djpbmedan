<?php

namespace App\Models;

use App\Support\RichTextSanitizer;
use App\Traits\HitungMatriksRisiko;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProgresMitigasi extends Model
{
    use HitungMatriksRisiko;

    protected $attributes = [
        'status_verifikasi' => 'approved',
    ];

    protected $table = 'progres_mitigasi';

    protected $fillable = [
        'rencana_id', 'user_id', 'deskripsi_progres',
        'rekomendasi_level_kemungkinan', 'rekomendasi_level_dampak', 'rekomendasi_besaran',
        'bulan', 'tahun', 'file_bukti', 'bukti_path', 'bukti_paths',
        'status_verifikasi', 'diverifikasi_oleh', 'diverifikasi_pada', 'catatan_verifikasi',
        'disetujui_kabid_oleh', 'disetujui_kabid_pada', 'catatan_kabid',
    ];

    public function getDeskripsiProgresAttribute(?string $value): string
    {
        return RichTextSanitizer::sanitize($value ?? '');
    }

    protected function casts(): array
    {
        return [
            'diverifikasi_pada' => 'datetime',
            'disetujui_kabid_pada' => 'datetime',
            'bukti_paths' => 'array',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (ProgresMitigasi $p) {
            if ($p->rekomendasi_level_kemungkinan && $p->rekomendasi_level_dampak) {
                $p->rekomendasi_besaran = self::hitungBesaran(
                    (int) $p->rekomendasi_level_kemungkinan,
                    (int) $p->rekomendasi_level_dampak
                );
            } else {
                $p->rekomendasi_besaran = null;
            }
        });
    }

    public function rencana(): BelongsTo
    {
        return $this->belongsTo(RencanaMitigasi::class, 'rencana_id');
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

    /**
     * @return array<int, string>
     */
    public function semuaBuktiPaths(): array
    {
        $paths = is_array($this->bukti_paths)
            ? array_values(array_filter($this->bukti_paths, fn ($p) => is_string($p) && $p !== ''))
            : [];

        if ($paths !== []) {
            return $paths;
        }

        return $this->bukti_path ? [$this->bukti_path] : [];
    }

    public function getKlasifikasiRekomendasiAttribute(): ?array
    {
        return $this->rekomendasi_besaran ? self::klasifikasi($this->rekomendasi_besaran) : null;
    }
}
