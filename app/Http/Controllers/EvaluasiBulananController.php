<?php

namespace App\Http\Controllers;

use App\Models\Bidang;
use App\Models\EvaluasiRisikoBulanan;
use App\Models\Risiko;
use App\Models\RiwayatPerubahan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class EvaluasiBulananController extends Controller
{
    public function index(Request $request)
    {
        abort_unless($request->user()->isPrivileged(), 403);

        $tahun = max(2020, min(2100, (int) $request->input('tahun', now()->year)));
        $bulan = max(1, min(12, (int) $request->input('bulan', now()->month)));
        $triwulan = (int) ceil($bulan / 3);
        $bidangId = $request->filled('bidang_id') ? (int) $request->input('bidang_id') : null;

        $daftarRisiko = Risiko::with([
            'bidang',
            'evaluasiBulanan' => fn ($q) => $q->where('tahun', $tahun)->orderByDesc('bulan'),
            'indikatorIru.pemantauanIru' => fn ($q) => $q
                ->whereYear('tanggal_pengukuran', $tahun)
                ->where('status_verifikasi', 'approved')
                ->orderByDesc('tanggal_pengukuran'),
            'rencana.progres' => fn ($q) => $q
                ->where('tahun', $tahun)
                ->where('bulan', $bulan)
                ->where('status_verifikasi', 'approved'),
        ])
            ->where('tahun', $tahun)
            ->where('is_aktif', true)
            ->when($bidangId, fn ($q) => $q->where('bidang_id', $bidangId))
            ->orderByPriority()
            ->get();

        $baris = $daftarRisiko->map(function (Risiko $r) use ($bulan): array {
            $evalBulanIni = $r->evaluasiBulanan->firstWhere('bulan', $bulan);
            $evalSebelumnya = $r->evaluasiBulanan->first(fn (EvaluasiRisikoBulanan $e) => (int) $e->bulan < $bulan);

            $lkDefault = $evalBulanIni?->level_kemungkinan
                ?? $evalSebelumnya?->level_kemungkinan
                ?? (int) $r->level_kemungkinan;
            $ldDefault = $evalBulanIni?->level_dampak
                ?? $evalSebelumnya?->level_dampak
                ?? (int) $r->level_dampak;

            $statusIru = null;
            foreach ($r->indikatorIru as $indikator) {
                $ukur = $indikator->pemantauanIru->first(
                    fn ($p) => $p->tanggal_pengukuran && (int) $p->tanggal_pengukuran->month <= $bulan
                );
                if ($ukur) {
                    $st = $indikator->statusUntuk((float) $ukur->nilai_aktual);
                    if ($st === 'Awas' || ($st === 'Waspada' && $statusIru !== 'Awas') || $statusIru === null) {
                        $statusIru = $st;
                    }
                }
            }

            $jumlahProgres = $r->rencana->flatMap->progres->count();

            return [
                'risiko' => $r,
                'evaluasi' => $evalBulanIni,
                'sebelumnya' => $evalSebelumnya,
                'lk_default' => $lkDefault,
                'ld_default' => $ldDefault,
                'besaran_default' => Risiko::hitungBesaran($lkDefault, $ldDefault),
                'status_iru' => $statusIru,
                'jumlah_progres' => $jumlahProgres,
            ];
        });

        return view('risiko.evaluasi_bulanan', [
            'tahun' => $tahun,
            'bulan' => $bulan,
            'triwulan' => $triwulan,
            'bidangId' => $bidangId,
            'bidangList' => Bidang::orderBy('id')->get(),
            'daftarBulan' => DashboardController::DAFTAR_BULAN,
            'baris' => $baris,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        abort_unless($request->user()->isPrivileged(), 403);

        $validated = $request->validate([
            'tahun' => ['required', 'integer', 'between:2020,2100'],
            'bulan' => ['required', 'integer', 'between:1,12'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.simpan' => ['nullable', 'boolean'],
            'items.*.level_kemungkinan' => ['nullable', 'integer', 'between:1,5'],
            'items.*.level_dampak' => ['nullable', 'integer', 'between:1,5'],
            'items.*.catatan' => ['nullable', 'string', 'max:500'],
        ]);

        $tahun = (int) $validated['tahun'];
        $bulan = (int) $validated['bulan'];

        $risikoMap = Risiko::query()
            ->where('tahun', $tahun)
            ->where('is_aktif', true)
            ->get()
            ->keyBy('id');

        $jumlahDisimpan = 0;

        foreach ($validated['items'] as $risikoId => $item) {
            if (! is_array($item)) {
                continue;
            }

            if (array_key_exists('simpan', $item) && ! filter_var($item['simpan'], FILTER_VALIDATE_BOOLEAN)) {
                continue;
            }

            $risiko = $risikoMap->get((int) $risikoId);
            if (! $risiko) {
                continue;
            }

            $lk = isset($item['level_kemungkinan']) && $item['level_kemungkinan'] !== '' ? (int) $item['level_kemungkinan'] : null;
            $ld = isset($item['level_dampak']) && $item['level_dampak'] !== '' ? (int) $item['level_dampak'] : null;
            if ($lk === null || $ld === null) {
                continue;
            }

            $lama = EvaluasiRisikoBulanan::query()
                ->where('risiko_id', $risiko->id)
                ->where('tahun', $tahun)
                ->where('bulan', $bulan)
                ->first();
            $sebelum = $lama?->only(['level_kemungkinan', 'level_dampak', 'besaran_risiko', 'catatan']);

            if ($risiko->nilai_tahun_sebelumnya === null) {
                $risiko->nilai_tahun_sebelumnya = (int) $risiko->besaran_risiko;
                $risiko->save();
            }

            $evaluasi = EvaluasiRisikoBulanan::query()->updateOrCreate(
                [
                    'risiko_id' => $risiko->id,
                    'tahun' => $tahun,
                    'bulan' => $bulan,
                ],
                [
                    'level_kemungkinan' => $lk,
                    'level_dampak' => $ld,
                    'catatan' => isset($item['catatan']) && trim((string) $item['catatan']) !== '' ? trim((string) $item['catatan']) : null,
                    'updated_by' => $request->user()->id,
                ]
            );

            $evalTerbaru = EvaluasiRisikoBulanan::query()
                ->where('risiko_id', $risiko->id)
                ->where('tahun', $tahun)
                ->orderByDesc('bulan')
                ->first();
            if ($evalTerbaru) {
                $risiko->update([
                    'level_kemungkinan' => (int) $evalTerbaru->level_kemungkinan,
                    'level_dampak' => (int) $evalTerbaru->level_dampak,
                ]);
            }

            RiwayatPerubahan::catat(
                modelType: 'evaluasi_bulanan',
                modelId: $evaluasi->id,
                aksi: $lama ? 'edited' : 'created',
                risikoId: $risiko->id,
                ringkasan: "Penilaian Besaran Risiko ({$bulan}/{$tahun}): LK {$lk} × LD {$ld} = {$evaluasi->besaran_risiko}",
                dataSebelum: $sebelum,
                dataSesudah: $evaluasi->only(['level_kemungkinan', 'level_dampak', 'besaran_risiko', 'catatan']),
                dilakukanOleh: $request->user()->id
            );

            $jumlahDisimpan++;
        }

        if ($jumlahDisimpan === 0) {
            throw ValidationException::withMessages([
                'items' => 'Pilih minimal satu kejadian risiko untuk disimpan penilaian bulanannya.',
            ]);
        }

        $namaBulan = DashboardController::DAFTAR_BULAN[$bulan] ?? (string) $bulan;

        return back()->with('success', "Penilaian besaran risiko {$namaBulan} {$tahun} berhasil disimpan untuk {$jumlahDisimpan} kejadian risiko.");
    }
}
