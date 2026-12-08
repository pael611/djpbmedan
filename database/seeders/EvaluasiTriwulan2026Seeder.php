<?php

namespace Database\Seeders;

use App\Models\EvaluasiRisikoBulanan;
use App\Models\NilaiAwalRisiko;
use App\Models\Risiko;
use App\Models\User;
use Illuminate\Database\Seeder;

class EvaluasiTriwulan2026Seeder extends Seeder
{
    /**
     * Data besaran risiko 2026:
     * - p26 / q1: nilai awal tahun berjalan (P26 == Q1)
     * - q2: nilai Triwulan II (disimpan pada evaluasi bulan Juni / bulan 6)
     * - q3: nilai Triwulan III (disimpan pada evaluasi bulan September / bulan 9)
     */
    private const DATA_2026 = [
        1 => ['p26' => 19, 'q2' => 19, 'q3' => 19],
        2 => ['p26' => 15, 'q2' => 15, 'q3' => 15],
        3 => ['p26' => 18, 'q2' => 6,  'q3' => 8],
        4 => ['p26' => 15, 'q2' => 15, 'q3' => 15],
        5 => ['p26' => 16, 'q2' => 15, 'q3' => 15],
        6 => ['p26' => 15, 'q2' => 10, 'q3' => 10],
        7 => ['p26' => 20, 'q2' => 15, 'q3' => 15],
        8 => ['p26' => 19, 'q2' => 22, 'q3' => 22],
        9 => ['p26' => 18, 'q2' => 18, 'q3' => 18],
        10 => ['p26' => 16, 'q2' => 15, 'q3' => 15],
    ];

    public function run(): void
    {
        $tahun = 2026;
        $adminId = User::where('role', 'ADMIN')->value('id');
        $lookupMatriks = $this->petaSkorKeLkLd();

        $risikoAktif = Risiko::query()
            ->where('tahun', $tahun)
            ->where('is_aktif', true)
            ->get();

        foreach (self::DATA_2026 as $nomor => $skor) {
            $namaBaku = Risiko::DAFTAR_KEJADIAN_RISIKO[$nomor] ?? null;
            if (! $namaBaku) {
                continue;
            }

            $risiko = $this->cariRisikoCocok($risikoAktif, $namaBaku);
            if (! $risiko) {
                continue;
            }

            // 1. Pastikan Nilai Awal Tahun (P26) tersimpan
            NilaiAwalRisiko::query()->updateOrCreate(
                [
                    'tahun' => $tahun,
                    'kejadian_risiko' => $risiko->kejadian_risiko,
                ],
                [
                    'nilai_awal' => $skor['p26'],
                    'updated_by' => $adminId,
                ]
            );

            // 2. Simpan evaluasi bulanan untuk Q1 (Maret = P26), Q2 (Juni), dan Q3 (September)
            $periode = [
                3 => ['nilai' => $skor['p26'], 'catatan' => 'Penetapan awal / evaluasi Triwulan I 2026 (Q1 = P26)'],
                6 => ['nilai' => $skor['q2'],  'catatan' => 'Evaluasi Triwulan II 2026 (Q2)'],
                9 => ['nilai' => $skor['q3'],  'catatan' => 'Evaluasi Triwulan III 2026 (Q3)'],
            ];

            foreach ($periode as $bulan => $detail) {
                [$lk, $ld] = $lookupMatriks[$detail['nilai']];

                EvaluasiRisikoBulanan::query()->updateOrCreate(
                    [
                        'risiko_id' => $risiko->id,
                        'tahun' => $tahun,
                        'bulan' => $bulan,
                    ],
                    [
                        'level_kemungkinan' => $lk,
                        'level_dampak' => $ld,
                        'catatan' => $detail['catatan'],
                        'updated_by' => $adminId,
                    ]
                );
            }

            // 3. Pertahankan nilai_tahun_sebelumnya = P26 dan sinkronkan skor terkini risiko ke Q3 terbaru
            [$lkQ3, $ldQ3] = $lookupMatriks[$skor['q3']];
            $risiko->update([
                'nilai_tahun_sebelumnya' => $skor['p26'],
                'level_kemungkinan' => $lkQ3,
                'level_dampak' => $ldQ3,
            ]);
        }
    }

    /** @return array<int, array{0: int, 1: int}> */
    private function petaSkorKeLkLd(): array
    {
        $map = [];
        for ($k = 1; $k <= 5; $k++) {
            for ($d = 1; $d <= 5; $d++) {
                $map[Risiko::hitungBesaran($k, $d)] = [$k, $d];
            }
        }

        return $map;
    }

    private function cariRisikoCocok($koleksi, string $namaBaku): ?Risiko
    {
        $target = mb_strtolower(trim($namaBaku));

        return $koleksi->first(function (Risiko $item) use ($target): bool {
            $kandidat = mb_strtolower(trim($item->kejadian_risiko));

            return $kandidat === $target
                || str_starts_with($kandidat, $target)
                || str_starts_with($target, $kandidat);
        });
    }
}
