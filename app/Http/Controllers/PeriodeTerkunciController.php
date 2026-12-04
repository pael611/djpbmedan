<?php

namespace App\Http\Controllers;

use App\Models\PeriodeTerkunci;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class PeriodeTerkunciController extends Controller
{
    /** Kunci atau buka kunci periode bulanan setelah Rapat UPR (khusus ADMIN). */
    public function toggle(Request $request): RedirectResponse
    {
        abort_unless($request->user()->isAdministrator(), 403, 'Hanya Admin yang dapat mengunci atau membuka periode.');

        $data = $request->validate([
            'tahun' => ['required', 'integer', 'between:2020,2100'],
            'bulan' => ['required', 'integer', 'between:1,12'],
            'catatan' => ['nullable', 'string', 'max:255'],
        ]);

        $tahun = (int) $data['tahun'];
        $bulan = (int) $data['bulan'];
        $namaBulan = DashboardController::DAFTAR_BULAN[$bulan] ?? (string) $bulan;

        $existing = PeriodeTerkunci::query()
            ->where('tahun', $tahun)
            ->where('bulan', $bulan)
            ->first();

        if ($existing) {
            $existing->delete();

            return back()->with('success', "Periode {$namaBulan} {$tahun} berhasil dibuka kembali untuk pengisian bidang.");
        }

        PeriodeTerkunci::create([
            'tahun' => $tahun,
            'bulan' => $bulan,
            'dikunci_oleh' => $request->user()->id,
            'dikunci_pada' => now(),
            'catatan' => $data['catatan'] ?? 'Dikunci setelah Rapat UPR',
        ]);

        return back()->with('success', "Periode {$namaBulan} {$tahun} berhasil dikunci. PIC bidang tidak dapat mengubah data pada bulan ini.");
    }
}
