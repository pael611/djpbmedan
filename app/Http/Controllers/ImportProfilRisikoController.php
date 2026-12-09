<?php

namespace App\Http\Controllers;

use App\Models\Bidang;
use App\Models\IndikatorRisiko;
use App\Models\NilaiAwalRisiko;
use App\Models\Risiko;
use App\Models\RiwayatPerubahan;
use App\Services\ProfilRisikoPdfParser;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Throwable;

class ImportProfilRisikoController extends Controller
{
    public function index(Request $request)
    {
        abort_unless($request->user()->isAdministrator(), 403, 'Hanya Admin yang dapat mengimpor dokumen Profil dan Peta Risiko.');

        return view('risiko.import_profil', [
            'bidangList' => Bidang::orderBy('id')->get(),
            'preview' => null,
        ]);
    }

    public function preview(Request $request, ProfilRisikoPdfParser $parser)
    {
        abort_unless($request->user()->isAdministrator(), 403, 'Hanya Admin yang dapat mengimpor dokumen Profil dan Peta Risiko.');

        $request->validate([
            'dokumen_pdf' => ['required', 'file', 'mimes:pdf', 'max:15360'],
        ], [
            'dokumen_pdf.required' => 'Pilih file PDF Formulir Profil dan Peta Risiko terlebih dahulu.',
            'dokumen_pdf.mimes' => 'File harus berformat PDF (.pdf).',
        ]);

        try {
            $parsed = $parser->parse($request->file('dokumen_pdf')->getRealPath());
        } catch (Throwable $e) {
            throw ValidationException::withMessages([
                'dokumen_pdf' => $e->getMessage(),
            ]);
        }

        $bidangList = Bidang::orderBy('id')->get();
        $bidangByKode = $bidangList->keyBy('kode');

        foreach ($parsed['items'] as &$item) {
            $kode = $item['bidang_kode'] ?? null;
            $item['bidang_id'] = ($kode && $bidangByKode->has($kode)) ? $bidangByKode->get($kode)->id : null;
        }
        unset($item);

        return view('risiko.import_profil', [
            'bidangList' => $bidangList,
            'preview' => $parsed,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        abort_unless($request->user()->isAdministrator(), 403, 'Hanya Admin yang dapat menyimpan hasil impor Profil Risiko.');

        $validated = $request->validate([
            'tahun' => ['required', 'integer', 'between:2020,2100'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.pilih' => ['nullable', 'boolean'],
            'items.*.kode_risiko' => ['nullable', 'string', 'max:20'],
            'items.*.sasaran' => ['required', 'string'],
            'items.*.kejadian_risiko' => ['required', 'string', 'max:255'],
            'items.*.penyebab' => ['nullable', 'string'],
            'items.*.sistem_pengendalian' => ['nullable', 'string'],
            'items.*.penjelasan_lk' => ['nullable', 'string'],
            'items.*.penjelasan_ld' => ['nullable', 'string'],
            'items.*.area_dampak' => ['nullable', 'string', 'max:120'],
            'items.*.bobot_area_dampak' => ['nullable', 'integer', 'between:1,7'],
            'items.*.kategori_risiko' => ['nullable', Rule::in(array_keys(Risiko::KATEGORI_RISIKO))],
            'items.*.jenis_risiko' => ['nullable', Rule::in(array_keys(Risiko::JENIS_RISIKO))],
            'items.*.level_kemungkinan' => ['required', 'integer', 'between:1,5'],
            'items.*.level_dampak' => ['required', 'integer', 'between:1,5'],
            'items.*.level_risiko' => ['nullable', 'integer', 'between:1,5'],
            'items.*.prioritas_risiko' => ['nullable', 'integer', 'between:1,500'],
            'items.*.keputusan_mitigasi' => ['required', 'boolean'],
            'items.*.bidang_id' => ['nullable', 'exists:bidang,id'],
            'items.*.residual_lk' => ['nullable', 'integer', 'between:1,5'],
            'items.*.residual_ld' => ['nullable', 'integer', 'between:1,5'],
            'items.*.residual_lr' => ['nullable', 'integer', 'between:1,5'],
            'items.*.iru_nama' => ['nullable', 'string', 'max:255'],
            'items.*.iru_satuan' => ['nullable', 'string', 'max:50'],
            'items.*.iru_polarisasi' => ['nullable', Rule::in(['minimize', 'maximize', 'stabilize'])],
            'items.*.iru_batas_aman' => ['nullable', 'numeric'],
            'items.*.iru_batas_atas' => ['nullable', 'numeric'],
            'items.*.iru_batas_bawah' => ['nullable', 'numeric'],
        ]);

        $tahun = (int) $validated['tahun'];
        $jumlahDiassign = 0;
        $jumlahTidakMitigasi = 0;
        $jumlahIru = 0;

        foreach ($validated['items'] as $idx => $item) {
            if (array_key_exists('pilih', $item) && ! filter_var($item['pilih'], FILTER_VALIDATE_BOOLEAN)) {
                continue;
            }

            $keputusanMitigasi = filter_var($item['keputusan_mitigasi'], FILTER_VALIDATE_BOOLEAN);
            $bidangId = $keputusanMitigasi && ! empty($item['bidang_id']) ? (int) $item['bidang_id'] : null;

            if ($keputusanMitigasi && $bidangId === null) {
                throw ValidationException::withMessages([
                    "items.{$idx}.bidang_id" => "Pilih Bidang Penanggung Jawab untuk risiko \"{$item['kejadian_risiko']}\" (Keputusan Mitigasi: Ya).",
                ]);
            }

            $lk = (int) $item['level_kemungkinan'];
            $ld = (int) $item['level_dampak'];
            $besaran = Risiko::hitungBesaran($lk, $ld);
            $bobotArea = ! empty($item['bobot_area_dampak']) ? (int) $item['bobot_area_dampak'] : null;

            $risiko = Risiko::query()->updateOrCreate(
                [
                    'tahun' => $tahun,
                    'kejadian_risiko' => trim((string) $item['kejadian_risiko']),
                ],
                [
                    'kode_risiko' => ($item['kode_risiko'] ?? null) ?: null,
                    'bidang_id' => $keputusanMitigasi ? $bidangId : null,
                    'sasaran' => trim((string) $item['sasaran']),
                    'jenis_risiko' => ($item['jenis_risiko'] ?? null) ?: 'downside',
                    'penyebab' => ($item['penyebab'] ?? null) ?: null,
                    'sistem_pengendalian' => ($item['sistem_pengendalian'] ?? null) ?: null,
                    'penjelasan_lk' => ($item['penjelasan_lk'] ?? null) ?: null,
                    'penjelasan_ld' => ($item['penjelasan_ld'] ?? null) ?: null,
                    'level_kemungkinan' => $lk,
                    'level_dampak' => $ld,
                    'lk_awal' => $lk,
                    'ld_awal' => $ld,
                    'besaran_risiko' => $besaran,
                    'nilai_tahun_sebelumnya' => $besaran,
                    'level_risiko' => ! empty($item['level_risiko']) ? (int) $item['level_risiko'] : null,
                    'prioritas_risiko' => ! empty($item['prioritas_risiko']) ? (int) $item['prioritas_risiko'] : null,
                    'keputusan_mitigasi' => $keputusanMitigasi,
                    'residual_lk' => ! empty($item['residual_lk']) ? (int) $item['residual_lk'] : null,
                    'residual_ld' => ! empty($item['residual_ld']) ? (int) $item['residual_ld'] : null,
                    'residual_lr' => ! empty($item['residual_lr']) ? (int) $item['residual_lr'] : null,
                    'bobot_area_dampak' => $bobotArea,
                    'area_dampak' => ($item['area_dampak'] ?? null) ?: Risiko::areaDampakUntuk($bobotArea),
                    'kategori_risiko' => ($item['kategori_risiko'] ?? null) ?: null,
                    'triwulan' => 1,
                    'is_aktif' => $keputusanMitigasi,
                ]
            );

            if ($keputusanMitigasi) {
                $jumlahDiassign++;

                NilaiAwalRisiko::query()->updateOrCreate(
                    [
                        'tahun' => $tahun,
                        'kejadian_risiko' => $risiko->kejadian_risiko,
                    ],
                    [
                        'risiko_id' => $risiko->id,
                        'nilai_awal' => $besaran,
                        'updated_by' => $request->user()->id,
                    ]
                );

                if (! empty($item['iru_nama']) && ! empty($item['iru_polarisasi'])) {
                    IndikatorRisiko::query()->updateOrCreate(
                        [
                            'risiko_id' => $risiko->id,
                            'nama_indikator' => mb_substr(trim((string) $item['iru_nama']), 0, 150),
                        ],
                        [
                            'satuan' => trim((string) ($item['iru_satuan'] ?? 'jumlah')) ?: 'jumlah',
                            'polarisasi' => $item['iru_polarisasi'],
                            'batas_aman' => isset($item['iru_batas_aman']) && $item['iru_batas_aman'] !== '' ? (float) $item['iru_batas_aman'] : null,
                            'batas_atas' => isset($item['iru_batas_atas']) && $item['iru_batas_atas'] !== '' ? (float) $item['iru_batas_atas'] : null,
                            'batas_bawah' => isset($item['iru_batas_bawah']) && $item['iru_batas_bawah'] !== '' ? (float) $item['iru_batas_bawah'] : null,
                            'periode_pemantauan' => 'bulanan',
                        ]
                    );
                    $jumlahIru++;
                }
            } else {
                $jumlahTidakMitigasi++;
            }

            RiwayatPerubahan::catat(
                modelType: 'risiko',
                modelId: $risiko->id,
                aksi: 'created',
                risikoId: $risiko->id,
                ringkasan: "Impor Profil Risiko {$tahun}: {$risiko->kejadian_risiko} (Mitigasi: " . ($keputusanMitigasi ? 'Ya' : 'Tidak') . ')',
                dilakukanOleh: $request->user()->id
            );
        }

        $total = $jumlahDiassign + $jumlahTidakMitigasi;
        if ($total === 0) {
            throw ValidationException::withMessages([
                'items' => 'Pilih minimal satu kejadian risiko untuk diimpor.',
            ]);
        }

        return redirect()
            ->route('risiko.index', ['tahun' => $tahun])
            ->with('success', "Berhasil mengimpor {$total} kejadian risiko tahun {$tahun} ({$jumlahDiassign} di-assign ke bidang dengan {$jumlahIru} IRU, {$jumlahTidakMitigasi} tidak dimitigasi).");
    }
}
