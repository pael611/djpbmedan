<?php

namespace App\Models;

use App\Traits\HitungMatriksRisiko;
use Database\Factories\RisikoFactory;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Risiko extends Model
{
    /** @use HasFactory<RisikoFactory> */
    use HasFactory;

    use HitungMatriksRisiko;

    public const DAFTAR_KEJADIAN_RISIKO = [
        1 => 'Tingginya deviasi antara RPD Halaman III DIPA dengan realisasinya',
        2 => 'Respon atas pertanyaan/konsultasi dari pengguna layanan tidak tepat waktu',
        3 => 'Adanya anomali data pada hasil analisis LK BUN sesuai Per-56/PB/2016',
        4 => 'Gagal salur penyaluran TKDD',
        5 => 'Ownership pegawai terhadap organisasi',
        6 => 'Persepsi negatif masyarakat atas pemberitaan di media massa dan media sosial',
        7 => 'Adanya perilaku korupsi pada pegawai Kemenkeu',
        8 => 'Penyebaran pesan integritas pada media sosial unit kerja',
        9 => 'Rumah dinas masih dikuasai oleh pihak lain yang tidak berhak',
        10 => 'Kebocoran data dan informasi bersifat konfidensial/rahasia',
    ];

    /** Pasangan baku Sasaran Organisasi untuk masing-masing 10 Kejadian Risiko. */
    public const SASARAN_PER_KEJADIAN = [
        self::DAFTAR_KEJADIAN_RISIKO[1] => 'Penganggaran dan belanja yang berkualitas',
        self::DAFTAR_KEJADIAN_RISIKO[2] => 'Dukungan manajemen yang efektif',
        self::DAFTAR_KEJADIAN_RISIKO[3] => 'Pelaksanaan anggaran yang optimal',
        self::DAFTAR_KEJADIAN_RISIKO[4] => 'Pelaksanaan anggaran yang optimal',
        self::DAFTAR_KEJADIAN_RISIKO[5] => 'Organisasi dan SDM yang agile serta pengawasan dan pengendalian internal yang efektif',
        self::DAFTAR_KEJADIAN_RISIKO[6] => 'Organisasi dan SDM yang agile serta pengawasan dan pengendalian internal yang efektif',
        self::DAFTAR_KEJADIAN_RISIKO[7] => 'Organisasi dan SDM yang agile serta pengawasan dan pengendalian internal yang efektif',
        self::DAFTAR_KEJADIAN_RISIKO[8] => 'Organisasi dan SDM yang agile serta pengawasan dan pengendalian internal yang efektif',
        self::DAFTAR_KEJADIAN_RISIKO[9] => 'Pengelolaan keuangan yang akuntabel, BMN yang produktif serta teknologi dan informasi yang andal',
        self::DAFTAR_KEJADIAN_RISIKO[10] => 'Pengelolaan keuangan yang akuntabel, BMN yang produktif serta teknologi dan informasi yang andal',
    ];

    /** Pasangan baku kode Bidang untuk masing-masing 10 Kejadian Risiko. */
    public const BIDANG_PER_KEJADIAN = [
        self::DAFTAR_KEJADIAN_RISIKO[1] => 'PPA_I',
        self::DAFTAR_KEJADIAN_RISIKO[2] => 'PPA_I',
        self::DAFTAR_KEJADIAN_RISIKO[3] => 'PAPK',
        self::DAFTAR_KEJADIAN_RISIKO[4] => 'PPA_II',
        self::DAFTAR_KEJADIAN_RISIKO[5] => 'SKKI',
        self::DAFTAR_KEJADIAN_RISIKO[6] => 'SKKI',
        self::DAFTAR_KEJADIAN_RISIKO[7] => 'SKKI',
        self::DAFTAR_KEJADIAN_RISIKO[8] => 'SKKI',
        self::DAFTAR_KEJADIAN_RISIKO[9] => 'UMUM',
        self::DAFTAR_KEJADIAN_RISIKO[10] => 'SKKI',
    ];

    public static function sasaranUntuk(?string $kejadianRisiko): ?string
    {
        if ($kejadianRisiko === null || $kejadianRisiko === '') {
            return null;
        }

        return self::SASARAN_PER_KEJADIAN[$kejadianRisiko] ?? null;
    }

    public static function bidangKodeUntuk(?string $kejadianRisiko): ?string
    {
        if ($kejadianRisiko === null || $kejadianRisiko === '') {
            return null;
        }

        return self::BIDANG_PER_KEJADIAN[$kejadianRisiko] ?? null;
    }

    public const KATEGORI_RISIKO = [
        'Kebijakan' => 1,
        'Reputasi' => 2,
        'Fraud' => 3,
        'Legal' => 4,
        'Kepatuhan' => 5,
        'Operasional' => 6,
    ];

    public const JENIS_RISIKO = [
        'downside' => 'Downside Risk',
        'upside' => 'Upside Risk',
    ];

    protected $attributes = [
        'jenis_risiko' => 'downside',
    ];

    protected $table = 'risiko';

    protected $fillable = [
        'bidang_id', 'sasaran', 'kejadian_risiko', 'jenis_risiko',
        'level_kemungkinan', 'level_dampak',
        'besaran_risiko', 'warna_risiko',
        'triwulan', 'tahun', 'kategori_risiko', 'bobot_area_dampak',
    ];

    protected static function booted(): void
    {
        // Hitung otomatis setiap kali disimpan
        static::saving(function (Risiko $risiko) {
            $risiko->besaran_risiko = self::hitungBesaran(
                (int) $risiko->level_kemungkinan,
                (int) $risiko->level_dampak
            );
            $risiko->warna_risiko = self::klasifikasi($risiko->besaran_risiko)['kode'];
        });
    }

    // ---------- Relasi ----------
    public function bidang(): BelongsTo
    {
        return $this->belongsTo(Bidang::class);
    }

    public function rencana(): HasMany
    {
        return $this->hasMany(RencanaMitigasi::class, 'risiko_id');
    }

    public function rekomendasiRisiko(): HasMany
    {
        return $this->hasMany(RekomendasiRisiko::class, 'risiko_id');
    }

    public function indikatorIru(): HasMany
    {
        return $this->hasMany(IndikatorRisiko::class);
    }

    public function kejadianLed(): HasMany
    {
        return $this->hasMany(KejadianLed::class);
    }

    // ---------- Helper ----------
    public function getKlasifikasiAttribute(): array
    {
        return self::klasifikasi($this->besaran_risiko);
    }

    /** Rekomendasi terbaru yang memiliki level kemungkinan dan dampak. */
    public function getProyeksiAttribute(): ?RekomendasiRisiko
    {
        $rekomendasi = $this->relationLoaded('rekomendasiRisiko')
            ? $this->getRelation('rekomendasiRisiko')
            : $this->rekomendasiRisiko()->get();

        return $rekomendasi
            ->filter(fn (RekomendasiRisiko $item): bool => $item->rekomendasi_level_kemungkinan
                && $item->rekomendasi_level_dampak)
            ->sortByDesc(fn (RekomendasiRisiko $item): int => (int) $item->tahun * 10 + (int) $item->triwulan)
            ->first();
    }

    public function bolehDiaksesOleh(User $user): bool
    {
        return $user->isPrivileged() || $user->bidang_id === $this->bidang_id;
    }

    #[Scope]
    protected function orderByPriority(Builder $query): void
    {
        $categoryOrder = 'CASE';
        foreach (self::KATEGORI_RISIKO as $category => $order) {
            $categoryOrder .= ' WHEN kategori_risiko = ? THEN '.$order;
        }

        $query
            ->orderByDesc('besaran_risiko')
            ->orderByRaw('CASE WHEN bobot_area_dampak IS NULL THEN 1 ELSE 0 END')
            ->orderByDesc('bobot_area_dampak')
            ->orderByRaw($categoryOrder.' ELSE 7 END', array_keys(self::KATEGORI_RISIKO))
            ->orderBy('id');
    }
}
