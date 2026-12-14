<?php

namespace App\Http\Controllers;

use App\Models\PenilaianTkpmr;
use App\Services\TkpmrService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class TkpmrController extends Controller
{
    public function index(Request $request, TkpmrService $service)
    {
        abort_unless($request->user()->isPrivileged(), 403);

        $tahun = max(2020, min(2100, (int) $request->input('tahun', now()->year)));
        $penilaian = PenilaianTkpmr::with('penilai')->where('tahun', $tahun)->first();
        $checklistBase = $service->bangunChecklist($tahun);

        $savedMap = [];
        if ($penilaian && is_array($penilaian->detail_indikator)) {
            foreach ($penilaian->detail_indikator as $row) {
                if (! empty($row['kode'])) {
                    $savedMap[$row['kode']] = $row;
                }
            }
        }

        $checklist = array_map(function (array $item) use ($savedMap): array {
            $saved = $savedMap[$item['kode']] ?? null;
            $item['skor'] = isset($saved['skor']) ? (int) $saved['skor'] : (int) $item['saran_skor'];
            $item['catatan'] = (string) ($saved['catatan'] ?? '');

            return $item;
        }, $checklistBase);

        $rekap = $service->hitungRekap($checklist);
        $skalaMaturitas = PenilaianTkpmr::LEVEL_MATURITAS;

        return view('tkpmr.index', compact(
            'tahun',
            'penilaian',
            'checklist',
            'rekap',
            'skalaMaturitas'
        ));
    }

    public function store(Request $request, TkpmrService $service): RedirectResponse
    {
        abort_unless($request->user()->isPrivileged(), 403);

        $data = $request->validate([
            'tahun' => ['required', 'integer', 'between:2020,2100'],
            'skor' => ['required', 'array'],
            'skor.*' => ['required', 'integer', 'between:1,5'],
            'catatan' => ['nullable', 'array'],
            'catatan.*' => ['nullable', 'string', 'max:1000'],
            'catatan_ukmr' => ['nullable', 'string', 'max:2000'],
            'status' => ['required', Rule::in(['draft', 'final'])],
        ]);

        $tahun = (int) $data['tahun'];
        $checklistBase = $service->bangunChecklist($tahun);

        $detailIndikator = array_map(function (array $item) use ($data): array {
            $kode = $item['kode'];
            $item['skor'] = (int) ($data['skor'][$kode] ?? $item['saran_skor']);
            $item['catatan'] = trim((string) ($data['catatan'][$kode] ?? ''));

            return $item;
        }, $checklistBase);

        $rekap = $service->hitungRekap($detailIndikator);
        $status = $data['status'];

        $penilaian = PenilaianTkpmr::updateOrCreate(
            ['tahun' => $tahun],
            [
                'skor_perencanaan' => $rekap['skor_perencanaan'],
                'skor_kapabilitas' => $rekap['skor_kapabilitas'],
                'skor_hasil' => $rekap['skor_hasil'],
                'skor_total' => $rekap['skor_total'],
                'level_maturitas' => $rekap['level_maturitas'],
                'detail_indikator' => $detailIndikator,
                'catatan_ukmr' => $data['catatan_ukmr'] ?? null,
                'status' => $status,
                'dinilai_oleh' => $request->user()->id,
                'difinalisasi_pada' => $status === 'final' ? now() : null,
            ]
        );

        $pesan = $status === 'final'
            ? "Penilaian Mandiri TKPMR Tahun {$tahun} difinalisasi: Skor {$penilaian->skor_total} ({$penilaian->level_maturitas})."
            : "Draf Penilaian Mandiri TKPMR Tahun {$tahun} disimpan (Skor sementara {$penilaian->skor_total} | {$penilaian->level_maturitas}).";

        return redirect()
            ->route('tkpmr.index', ['tahun' => $tahun])
            ->with('success', $pesan);
    }

    public function exportPdf(Request $request, PenilaianTkpmr $penilaianTkpmr): Response
    {
        abort_unless($request->user()->isPrivileged(), 403);

        $penilaianTkpmr->load('penilai');
        $levelDetail = PenilaianTkpmr::tentukanLevelMaturitas((float) $penilaianTkpmr->skor_total);

        $pdf = Pdf::loadView('exports.tkpmr_pdf', [
            'penilaian' => $penilaianTkpmr,
            'levelDetail' => $levelDetail,
        ])->setPaper('a4', 'portrait');

        $filename = Str::slug("penilaian-mandiri-tkpmr-{$penilaianTkpmr->tahun}").'.pdf';

        return $pdf->download($filename);
    }
}
