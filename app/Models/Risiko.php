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
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Collection;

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

    /**
     * Urutan prioritas Area Dampak sesuai Panduan Manajemen Risiko Kemenkeu (hal. 42).
     * Nomor urut 1 = prioritas tertinggi, nomor urut 7 = prioritas terendah.
     */
    public const AREA_DAMPAK = [
        1 => 'Beban Keuangan Negara / Keuangan Negara',
        2 => 'Penurunan Reputasi / Peningkatan Reputasi',
        3 => 'Sanksi Pidana, Perdata, dan/atau Administratif',
        4 => 'Kecelakaan dan Penyakit Akibat Kerja',
        5 => 'Gangguan Terhadap Layanan Organisasi / Peningkatan Layanan Organisasi',
        6 => 'Inisiatif Strategis / Proyek',
        7 => 'Penurunan Kinerja / Peningkatan Kinerja',
    ];

    /**
     * Urutan prioritas Kategori Risiko sesuai Panduan Manajemen Risiko Kemenkeu (hal. 42–43).
     * Nomor urut 1 = prioritas tertinggi, nomor urut 6 = prioritas terendah.
     */
    public const KATEGORI_RISIKO = [
        'Kebijakan' => 1,
        'Reputasi' => 2,
        'Fraud' => 3,
        'Legal' => 4,
        'Kepatuhan' => 5,
        'Operasional' => 6,
    ];

    /**
     * Tabel 2.2 Kriteria Kemungkinan (Kolom 4: Low Frequency Event) Kemenkeu.
     * Penentuan LK sistematis menggunakan level tertinggi yang terpenuhi.
     */
    public const KRITERIA_LOW_FREQUENCY_EVENT = [
        1 => [
            'label' => 'Hampir tidak terjadi',
            'kriteria' => '≤ 1 kejadian dalam lebih dari 60 bulan (5 tahun) terakhir',
        ],
        2 => [
            'label' => 'Jarang terjadi',
            'kriteria' => 'Minimal 1 kejadian dalam 60 bulan (5 tahun) terakhir',
        ],
        3 => [
            'label' => 'Kadang terjadi',
            'kriteria' => 'Minimal 1 kejadian dalam 36 bulan (3 tahun) terakhir',
        ],
        4 => [
            'label' => 'Sering terjadi',
            'kriteria' => 'Minimal 1 kejadian dalam 24 bulan (2 tahun) terakhir',
        ],
        5 => [
            'label' => 'Hampir pasti terjadi',
            'kriteria' => 'Minimal 1 kejadian dalam 12 bulan (1 tahun) terakhir',
        ],
    ];

    public const JENIS_RISIKO = [
        'downside' => 'Downside Risk',
        'upside' => 'Upside Risk',
    ];

    /**
     * Pemetaan otomatis terintegrasi untuk 10 Kejadian Risiko 2026:
     * Bidang, Sasaran, Jenis Risiko, Area Dampak (1–7), Kategori Risiko (1–6), LK/LD awal & Besaran Awal 2026.
     */
    public const PROFIL_KEJADIAN_RISIKO = [
        self::DAFTAR_KEJADIAN_RISIKO[1] => [
            'bidang' => 'PPA_I',
            'sasaran' => self::SASARAN_PER_KEJADIAN[self::DAFTAR_KEJADIAN_RISIKO[1]],
            'jenis_risiko' => 'downside',
            'bobot_area_dampak' => 7,
            'area_dampak' => self::AREA_DAMPAK[7],
            'kategori_risiko' => 'Operasional',
            'level_kemungkinan' => 4,
            'level_dampak' => 4,
            'besaran_awal_2026' => 19,
        ],
        self::DAFTAR_KEJADIAN_RISIKO[2] => [
            'bidang' => 'PPA_I',
            'sasaran' => self::SASARAN_PER_KEJADIAN[self::DAFTAR_KEJADIAN_RISIKO[2]],
            'jenis_risiko' => 'downside',
            'bobot_area_dampak' => 5,
            'area_dampak' => self::AREA_DAMPAK[5],
            'kategori_risiko' => 'Operasional',
            'level_kemungkinan' => 1,
            'level_dampak' => 4,
            'besaran_awal_2026' => 15,
        ],
        self::DAFTAR_KEJADIAN_RISIKO[3] => [
            'bidang' => 'PAPK',
            'sasaran' => self::SASARAN_PER_KEJADIAN[self::DAFTAR_KEJADIAN_RISIKO[3]],
            'jenis_risiko' => 'downside',
            'bobot_area_dampak' => 7,
            'area_dampak' => self::AREA_DAMPAK[7],
            'kategori_risiko' => 'Kepatuhan',
            'level_kemungkinan' => 3,
            'level_dampak' => 4,
            'besaran_awal_2026' => 18,
        ],
        self::DAFTAR_KEJADIAN_RISIKO[4] => [
            'bidang' => 'PPA_II',
            'sasaran' => self::SASARAN_PER_KEJADIAN[self::DAFTAR_KEJADIAN_RISIKO[4]],
            'jenis_risiko' => 'downside',
            'bobot_area_dampak' => 1,
            'area_dampak' => self::AREA_DAMPAK[1],
            'kategori_risiko' => 'Kebijakan',
            'level_kemungkinan' => 3,
            'level_dampak' => 4,
            'besaran_awal_2026' => 18,
        ],
        self::DAFTAR_KEJADIAN_RISIKO[5] => [
            'bidang' => 'SKKI',
            'sasaran' => self::SASARAN_PER_KEJADIAN[self::DAFTAR_KEJADIAN_RISIKO[5]],
            'jenis_risiko' => 'downside',
            'bobot_area_dampak' => 2,
            'area_dampak' => self::AREA_DAMPAK[2],
            'kategori_risiko' => 'Kepatuhan',
            'level_kemungkinan' => 2,
            'level_dampak' => 4,
            'besaran_awal_2026' => 16,
        ],
        self::DAFTAR_KEJADIAN_RISIKO[6] => [
            'bidang' => 'SKKI',
            'sasaran' => self::SASARAN_PER_KEJADIAN[self::DAFTAR_KEJADIAN_RISIKO[6]],
            'jenis_risiko' => 'downside',
            'bobot_area_dampak' => 2,
            'area_dampak' => self::AREA_DAMPAK[2],
            'kategori_risiko' => 'Reputasi',
            'level_kemungkinan' => 1,
            'level_dampak' => 4,
            'besaran_awal_2026' => 15,
        ],
        self::DAFTAR_KEJADIAN_RISIKO[7] => [
            'bidang' => 'SKKI',
            'sasaran' => self::SASARAN_PER_KEJADIAN[self::DAFTAR_KEJADIAN_RISIKO[7]],
            'jenis_risiko' => 'downside',
            'bobot_area_dampak' => 2,
            'area_dampak' => self::AREA_DAMPAK[2],
            'kategori_risiko' => 'Fraud',
            'level_kemungkinan' => 1,
            'level_dampak' => 5,
            'besaran_awal_2026' => 20,
        ],
        self::DAFTAR_KEJADIAN_RISIKO[8] => [
            'bidang' => 'SKKI',
            'sasaran' => self::SASARAN_PER_KEJADIAN[self::DAFTAR_KEJADIAN_RISIKO[8]],
            'jenis_risiko' => 'upside',
            'bobot_area_dampak' => 2,
            'area_dampak' => self::AREA_DAMPAK[2],
            'kategori_risiko' => 'Reputasi',
            'level_kemungkinan' => 4,
            'level_dampak' => 4,
            'besaran_awal_2026' => 19,
        ],
        self::DAFTAR_KEJADIAN_RISIKO[9] => [
            'bidang' => 'UMUM',
            'sasaran' => self::SASARAN_PER_KEJADIAN[self::DAFTAR_KEJADIAN_RISIKO[9]],
            'jenis_risiko' => 'downside',
            'bobot_area_dampak' => 1,
            'area_dampak' => self::AREA_DAMPAK[1],
            'kategori_risiko' => 'Legal',
            'level_kemungkinan' => 3,
            'level_dampak' => 4,
            'besaran_awal_2026' => 18,
        ],
        self::DAFTAR_KEJADIAN_RISIKO[10] => [
            'bidang' => 'SKKI',
            'sasaran' => self::SASARAN_PER_KEJADIAN[self::DAFTAR_KEJADIAN_RISIKO[10]],
            'jenis_risiko' => 'downside',
            'bobot_area_dampak' => 3,
            'area_dampak' => self::AREA_DAMPAK[3],
            'kategori_risiko' => 'Operasional',
            'level_kemungkinan' => 2,
            'level_dampak' => 4,
            'besaran_awal_2026' => 16,
        ],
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

    /**
     * @return array<string, mixed>|null
     */
    public static function profilUntuk(?string $kejadianRisiko): ?array
    {
        if ($kejadianRisiko === null || $kejadianRisiko === '') {
            return null;
        }

        return self::PROFIL_KEJADIAN_RISIKO[$kejadianRisiko] ?? null;
    }

    public static function areaDampakUntuk(?int $urutan): ?string
    {
        if ($urutan === null) {
            return null;
        }

        return self::AREA_DAMPAK[$urutan] ?? null;
    }

    protected $attributes = [
        'jenis_risiko' => 'downside',
        'is_aktif' => true,
        'triwulan' => 1,
    ];

    protected function casts(): array
    {
        return [
            'is_aktif' => 'boolean',
            'keputusan_mitigasi' => 'boolean',
            'level_risiko' => 'integer',
            'lk_awal' => 'integer',
            'ld_awal' => 'integer',
            'prioritas_risiko' => 'integer',
            'residual_lk' => 'integer',
            'residual_ld' => 'integer',
            'residual_lr' => 'integer',
            'kriteria_kemungkinan' => 'array',
        ];
    }

    protected $table = 'risiko';

    protected $fillable = [
        'bidang_id', 'sasaran', 'kejadian_risiko', 'jenis_risiko',
        'level_kemungkinan', 'level_dampak',
        'besaran_risiko', 'nilai_tahun_sebelumnya', 'warna_risiko',
        'triwulan', 'tahun', 'is_aktif', 'kategori_risiko', 'area_dampak',
        'bobot_area_dampak', 'urutan_judgement',
        'kode_risiko', 'level_risiko', 'prioritas_risiko', 'keputusan_mitigasi',
        'residual_lk', 'residual_ld', 'residual_lr', 'kriteria_kemungkinan',
        'penyebab', 'sistem_pengendalian', 'penjelasan_lk', 'penjelasan_ld',
        'lk_awal', 'ld_awal',
    ];

    protected static function booted(): void
    {
        // Hitung otomatis setiap kali disimpan
        static::saving(function (Risiko $risiko) {
            $lk = (int) $risiko->level_kemungkinan;
            $ld = (int) $risiko->level_dampak;
            $risiko->besaran_risiko = self::hitungBesaran($lk, $ld);
            $risiko->level_risiko = self::hitungLevelRisiko($risiko->besaran_risiko);
            $risiko->warna_risiko = self::klasifikasi($risiko->besaran_risiko)['kode'];

            if ($risiko->lk_awal === null) {
                $risiko->lk_awal = $lk;
            }
            if ($risiko->ld_awal === null) {
                $risiko->ld_awal = $ld;
            }
            if ($risiko->nilai_tahun_sebelumnya === null) {
                $risiko->nilai_tahun_sebelumnya = $risiko->besaran_risiko;
            }

            if ($risiko->residual_lk !== null && $risiko->residual_ld !== null) {
                $besaranResidual = self::hitungBesaran((int) $risiko->residual_lk, (int) $risiko->residual_ld);
                $risiko->residual_lr = self::hitungLevelRisiko($besaranResidual);
            } elseif ($risiko->residual_lk === null && $risiko->residual_ld === null) {
                $risiko->residual_lr = null;
            }

            if ($risiko->bobot_area_dampak && ! $risiko->area_dampak) {
                $risiko->area_dampak = self::areaDampakUntuk((int) $risiko->bobot_area_dampak);
            }
        });
    }

    public function besaranResidualHarapan(): ?int
    {
        if ($this->residual_lk === null || $this->residual_ld === null) {
            return null;
        }

        return self::hitungBesaran((int) $this->residual_lk, (int) $this->residual_ld);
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

    /**
     * Ambil evaluasi besaran risiko bulanan yang berlaku untuk periode tertentu.
     * Prioritas: bulan persis -> bulan terakhir <= bulan terpilih -> kuartal terpilih -> evaluasi terbaru di tahun tsb.
     */
    public function evaluasiUntukPeriode(?int $bulan = null, ?int $triwulan = null, ?int $tahun = null): ?EvaluasiRisikoBulanan
    {
        if (! $this->relationLoaded('evaluasiBulanan')) {
            return null;
        }

        $tahunTarget = $tahun ?? (int) $this->tahun;
        $kandidat = $this->evaluasiBulanan
            ->where('tahun', $tahunTarget)
            ->sortByDesc('bulan')
            ->values();

        if ($kandidat->isEmpty()) {
            return null;
        }

        if ($bulan !== null) {
            return $kandidat->firstWhere('bulan', $bulan)
                ?? $kandidat->first(fn (EvaluasiRisikoBulanan $e): bool => (int) $e->bulan <= $bulan);
        }

        if ($triwulan !== null) {
            return $kandidat->first(fn (EvaluasiRisikoBulanan $e): bool => (int) ceil($e->bulan / 3) === $triwulan)
                ?? $kandidat->first(fn (EvaluasiRisikoBulanan $e): bool => (int) ceil($e->bulan / 3) <= $triwulan);
        }

        return $kandidat->first();
    }

    /** Kembalikan klon Risiko dengan skor LK/LD/Besaran/Warna sesuai evaluasi bulanan periode aktif. */
    public function denganSkorPeriode(?int $bulan = null, ?int $triwulan = null, ?int $tahun = null): self
    {
        $eval = $this->evaluasiUntukPeriode($bulan, $triwulan, $tahun);
        if (! $eval) {
            return $this;
        }

        $klon = clone $this;
        $klon->level_kemungkinan = (int) $eval->level_kemungkinan;
        $klon->level_dampak = (int) $eval->level_dampak;
        $klon->besaran_risiko = (int) $eval->besaran_risiko;
        $klon->warna_risiko = $eval->warna_risiko;

        return $klon;
    }

    public function formulirMitigasi(): HasOne
    {
        return $this->hasOne(FormulirMitigasi::class);
    }

    /**
     * Formulir Mitigasi Risiko dianggap lengkap & sah hanya jika sudah diisi dan disetujui Admin.
     */
    public function formulirMitigasiDisetujui(): bool
    {
        $formulir = $this->relationLoaded('formulirMitigasi')
            ? $this->formulirMitigasi
            : $this->formulirMitigasi()->first();

        return $formulir !== null && $formulir->status_verifikasi === 'approved';
    }

    public function statusFormulirMitigasiLabel(): string
    {
        $formulir = $this->relationLoaded('formulirMitigasi')
            ? $this->formulirMitigasi
            : $this->formulirMitigasi()->first();

        if ($formulir === null) {
            return 'Belum diisi';
        }

        return match ($formulir->status_verifikasi) {
            'approved' => 'Disetujui Admin',
            'pending_kabid' => 'Menunggu validasi Kepala Bidang',
            'rejected' => 'Ditolak (perlu perbaikan)',
            default => 'Menunggu final approval Admin',
        };
    }

    public function evaluasiBulanan(): HasMany
    {
        return $this->hasMany(EvaluasiRisikoBulanan::class, 'risiko_id')
            ->orderByDesc('tahun')
            ->orderByDesc('bulan');
    }

    public function riwayatPerubahan(): HasMany
    {
        return $this->hasMany(RiwayatPerubahan::class, 'risiko_id')->latest('terjadi_pada');
    }

    // ---------- Helper ----------
    public function getKlasifikasiAttribute(): array
    {
        return self::klasifikasi($this->besaran_risiko);
    }

    /** Sesuai KMK Selera Risiko (hal. 44): besaran >= 12 (Sedang/Tinggi/Sangat Tinggi) wajib IRU & mitigasi. */
    public function isRisikoUtama(): bool
    {
        return (int) $this->besaran_risiko >= 12;
    }

    public function getLabelSeleraRisikoAttribute(): string
    {
        return $this->isRisikoUtama()
            ? 'Risiko Utama (Wajib Mitigasi)'
            : 'Area Penerimaan Risiko';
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
        return $user->isPrivileged()
            || ($this->is_aktif && $this->bidang_id !== null && $user->bidang_id === $this->bidang_id);
    }

    /**
     * Evaluasi kepatuhan komposisi kategori risiko aktif terhadap ketentuan KMK-105 UPR-Two:
     * minimal 3 kategori berbeda, wajib mencakup Fraud dan Operasional.
     *
     * @param  Collection<int, self>  $daftarRisiko
     * @return array<string, mixed>
     */
    public static function evaluasiKomposisiKategori(Collection $daftarRisiko): array
    {
        $risikoAktif = $daftarRisiko->filter(fn (self $r): bool => (bool) $r->is_aktif)->values();
        $distribusi = $risikoAktif
            ->groupBy(fn (self $r): string => trim((string) $r->kategori_risiko) !== '' ? trim((string) $r->kategori_risiko) : 'Belum Dikategorikan')
            ->map(fn (Collection $items): int => $items->count())
            ->all();

        $kategoriAktif = $risikoAktif
            ->pluck('kategori_risiko')
            ->map(fn ($k): string => trim((string) $k))
            ->filter(fn (string $k): bool => $k !== '')
            ->unique()
            ->values();

        $jumlahKategori = $kategoriAktif->count();
        $minimalTiga = $jumlahKategori >= 3;
        $punyaFraud = $kategoriAktif->contains('Fraud');
        $punyaOperasional = $kategoriAktif->contains('Operasional');

        $kekurangan = [];
        if (! $minimalTiga) {
            $kekurangan[] = "Minimal 3 kategori risiko berbeda belum terpenuhi (saat ini {$jumlahKategori} kategori).";
        }
        if (! $punyaFraud) {
            $kekurangan[] = 'Kategori Risiko Fraud wajib tercakup pada risiko berstatus Berlaku.';
        }
        if (! $punyaOperasional) {
            $kekurangan[] = 'Kategori Risiko Operasional wajib tercakup pada risiko berstatus Berlaku.';
        }

        return [
            'memenuhi' => $minimalTiga && $punyaFraud && $punyaOperasional,
            'jumlah_risiko_aktif' => $risikoAktif->count(),
            'jumlah_kategori' => $jumlahKategori,
            'minimal_tiga_kategori' => $minimalTiga,
            'punya_fraud' => $punyaFraud,
            'punya_operasional' => $punyaOperasional,
            'kategori_aktif' => $kategoriAktif->all(),
            'distribusi' => $distribusi,
            'kekurangan' => $kekurangan,
        ];
    }

    /**
     * Menghasilkan peta penomoran baku KMK-105: 1.1 untuk Risiko (berdasarkan Sasaran)
     * dan 1.1 a untuk masing-masing IRU di bawah Risiko tersebut.
     *
     * @param  Collection<int, self>  $daftarRisiko
     * @return array{risiko: array<int, string>, iru: array<int, string>}
     */
    public static function petaPenomoranBaku(Collection $daftarRisiko): array
    {
        $nomorRisikoMap = [];
        $nomorIruMap = [];
        $sasaranIndexMap = [];
        $risikoCounterPerSasaran = [];
        $nextSasaranNo = 1;

        foreach ($daftarRisiko as $risiko) {
            $sasaranKey = trim((string) $risiko->sasaran);
            if ($sasaranKey === '') {
                $sasaranKey = '__sasaran_'.$risiko->id;
            }

            if (! isset($sasaranIndexMap[$sasaranKey])) {
                $sasaranIndexMap[$sasaranKey] = $nextSasaranNo++;
                $risikoCounterPerSasaran[$sasaranKey] = 0;
            }

            $risikoCounterPerSasaran[$sasaranKey]++;
            $nomorRisiko = $sasaranIndexMap[$sasaranKey].'.'.$risikoCounterPerSasaran[$sasaranKey];
            $nomorRisikoMap[$risiko->id] = $nomorRisiko;

            $indikatorList = $risiko->relationLoaded('indikatorIru')
                ? $risiko->indikatorIru->sortBy('id')->values()
                : $risiko->indikatorIru()->orderBy('id')->get();

            foreach ($indikatorList as $idx => $iru) {
                $nomorIruMap[$iru->id] = $nomorRisiko.' '.self::hurufUrutan($idx);
            }
        }

        return [
            'risiko' => $nomorRisikoMap,
            'iru' => $nomorIruMap,
        ];
    }

    /**
     * Peta penomoran baku untuk seluruh risiko aktif pada tahun tertentu.
     *
     * @return array{risiko: array<int, string>, iru: array<int, string>}
     */
    public static function petaPenomoranBakuTahun(int $tahun): array
    {
        $daftarRisiko = self::query()
            ->with(['indikatorIru' => fn ($q) => $q->orderBy('id')])
            ->where('tahun', $tahun)
            ->where('is_aktif', true)
            ->orderByRaw('CASE WHEN kode_risiko IS NULL THEN 1 ELSE 0 END, kode_risiko ASC')
            ->orderByRaw('CASE WHEN prioritas_risiko IS NULL THEN 1 ELSE 0 END, prioritas_risiko ASC')
            ->orderByPriority()
            ->get();

        return self::petaPenomoranBaku($daftarRisiko);
    }

    private static function hurufUrutan(int $index): string
    {
        $hasil = '';
        $n = $index;
        do {
            $hasil = chr(97 + ($n % 26)).$hasil;
            $n = intdiv($n, 26) - 1;
        } while ($n >= 0);

        return $hasil;
    }

    #[Scope]
    protected function aktif(Builder $query): void
    {
        $query->where('is_aktif', true);
    }

    /**
     * Pengurutan Prioritas Mitigasi sesuai Panduan Manajemen Risiko Kemenkeu (hal. 42–43):
     * 1. Besaran risiko tertinggi -> terendah (DESC)
     * 2. Urutan Area Dampak 1 (Beban Keuangan Negara) -> 7 (Penurunan Kinerja) (ASC)
     * 3. Urutan Kategori Risiko 1 (Kebijakan) -> 6 (Operasional) (ASC)
     * 4. Judgement Pimpinan UPR (ASC, NULL terakhir)
     * 5. ID (ASC)
     */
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
            ->orderBy('bobot_area_dampak')
            ->orderByRaw($categoryOrder.' ELSE 7 END', array_keys(self::KATEGORI_RISIKO))
            ->orderByRaw('CASE WHEN urutan_judgement IS NULL THEN 1 ELSE 0 END')
            ->orderBy('urutan_judgement')
            ->orderBy('id');
    }
}
