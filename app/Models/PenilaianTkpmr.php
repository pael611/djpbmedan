<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PenilaianTkpmr extends Model
{
    public const BOBOT_DIMENSI = [
        'perencanaan' => 0.30,
        'kapabilitas' => 0.50,
        'hasil' => 0.20,
    ];

    public const LABEL_DIMENSI = [
        'perencanaan' => 'Perencanaan (30%)',
        'kapabilitas' => 'Kapabilitas (50%)',
        'hasil' => 'Hasil (20%)',
    ];

    public const LEVEL_MATURITAS = [
        ['min' => 4.21, 'max' => 5.00, 'label' => 'Risk Enabled', 'tingkat' => 5, 'warna' => '#059669', 'deskripsi' => 'Budaya sadar risiko melekat di seluruh unit dan mendorong penciptaan nilai serta kinerja berkelanjutan.'],
        ['min' => 3.41, 'max' => 4.20, 'label' => 'Risk Managed', 'tingkat' => 4, 'warna' => '#0284c7', 'deskripsi' => 'Pengelolaan risiko terukur, dipantau secara berkala melalui IRU/LED, dan terintegrasi dengan pengambilan keputusan.'],
        ['min' => 2.61, 'max' => 3.40, 'label' => 'Risk Defined', 'tingkat' => 3, 'warna' => '#d97706', 'deskripsi' => 'Kebijakan, proses, dan perangkat manajemen risiko telah terdefinisi dan dijalankan secara konsisten.'],
        ['min' => 1.81, 'max' => 2.60, 'label' => 'Risk Aware', 'tingkat' => 2, 'warna' => '#ea580c', 'deskripsi' => 'Kesadaran risiko mulai tumbuh namun penerapan proses dan pemantauan masih belum merata.'],
        ['min' => 1.00, 'max' => 1.80, 'label' => 'Risk Naïve', 'tingkat' => 1, 'warna' => '#dc2626', 'deskripsi' => 'Penerapan manajemen risiko masih bersifat reaktif/ad-hoc dan belum terstruktur.'],
    ];

    protected $table = 'penilaian_tkpmr';

    protected $fillable = [
        'tahun',
        'skor_perencanaan',
        'skor_kapabilitas',
        'skor_hasil',
        'skor_total',
        'level_maturitas',
        'detail_indikator',
        'catatan_ukmr',
        'status',
        'dinilai_oleh',
        'difinalisasi_pada',
    ];

    protected function casts(): array
    {
        return [
            'tahun' => 'integer',
            'skor_perencanaan' => 'float',
            'skor_kapabilitas' => 'float',
            'skor_hasil' => 'float',
            'skor_total' => 'float',
            'detail_indikator' => 'array',
            'difinalisasi_pada' => 'datetime',
        ];
    }

    public function penilai(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dinilai_oleh');
    }

    public static function tentukanLevelMaturitas(float $skorTotal): array
    {
        foreach (self::LEVEL_MATURITAS as $level) {
            if ($skorTotal >= $level['min']) {
                return $level;
            }
        }

        return self::LEVEL_MATURITAS[count(self::LEVEL_MATURITAS) - 1];
    }
}
