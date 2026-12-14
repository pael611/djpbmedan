<?php

namespace App\Http\Controllers;

use App\Models\Bidang;
use App\Models\IndikatorRisiko;
use App\Models\NilaiAwalRisiko;
use App\Models\Risiko;
use App\Models\RiwayatPerubahan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PenetapanRisikoController extends Controller
{
    /**
     * Halaman Penetapan Kejadian Risiko Berlaku Tahunan, Ketetapan IRU, & Assign Bidang (khusus Admin/SKKI).
     */
    public function index(Request $request)
    {
        abort_unless($request->user()->isPrivileged(), 403);

        $tahun = (int) $request->input('tahun', now()->year);
        $bidangList = Bidang::orderBy('id')->get();

        $risikoTahunBerjalan = Risiko::query()
            ->with(['bidang', 'indikatorIru'])
            ->where('tahun', $tahun)
            ->orderByPriority()
            ->get();

        $namaSudahAda = $risikoTahunBerjalan->pluck('kejadian_risiko')->all();

        // Kandidat kejadian risiko dari tahun-tahun sebelumnya yang dapat diterapkan ke tahun berjalan
        $kandidatTahunLalu = Risiko::query()
            ->with(['bidang', 'indikatorIru'])
            ->where('tahun', '<', $tahun)
            ->when(! empty($namaSudahAda), fn ($q) => $q->whereNotIn('kejadian_risiko', $namaSudahAda))
            ->orderByDesc('tahun')
            ->orderByPriority()
            ->get()
            ->unique('kejadian_risiko')
            ->values();

        $komposisiKategori = Risiko::evaluasiKomposisiKategori($risikoTahunBerjalan);

        return view('risiko.penetapan', compact(
            'tahun',
            'bidangList',
            'risikoTahunBerjalan',
            'kandidatTahunLalu',
            'komposisiKategori'
        ));
    }

    /**
     * Terapkan (salin & aktifkan) kejadian risiko terpilih dari tahun lalu ke tahun berjalan beserta IRU dan assign bidang.
     */
    public function applyFromPrevious(Request $request): RedirectResponse
    {
        abort_unless($request->user()->isPrivileged(), 403);

        $data = $request->validate([
            'tahun_target' => ['required', 'integer', 'between:2020,2100'],
            'sumber_ids' => ['required', 'array', 'min:1'],
            'sumber_ids.*' => ['integer', 'exists:risiko,id'],
            'bidang_override' => ['nullable', 'array'],
            'bidang_override.*' => ['nullable', 'integer', 'exists:bidang,id'],
        ]);

        $tahunTarget = (int) $data['tahun_target'];
        $sumberList = Risiko::with('indikatorIru')
            ->whereIn('id', $data['sumber_ids'])
            ->get();

        $jumlahDiterapkan = 0;

        DB::transaction(function () use ($sumberList, $tahunTarget, $data, $request, &$jumlahDiterapkan): void {
            foreach ($sumberList as $sumber) {
                $sudahAda = Risiko::query()
                    ->where('tahun', $tahunTarget)
                    ->where('kejadian_risiko', $sumber->kejadian_risiko)
                    ->exists();

                if ($sudahAda) {
                    continue;
                }

                $bidangId = ! empty($data['bidang_override'][$sumber->id])
                    ? (int) $data['bidang_override'][$sumber->id]
                    : (int) $sumber->bidang_id;

                $baru = Risiko::create([
                    'bidang_id' => $bidangId,
                    'sasaran' => $sumber->sasaran,
                    'kejadian_risiko' => $sumber->kejadian_risiko,
                    'jenis_risiko' => $sumber->jenis_risiko,
                    'level_kemungkinan' => $sumber->level_kemungkinan,
                    'level_dampak' => $sumber->level_dampak,
                    'nilai_tahun_sebelumnya' => $sumber->besaran_risiko,
                    'triwulan' => 1,
                    'tahun' => $tahunTarget,
                    'is_aktif' => true,
                    'kategori_risiko' => $sumber->kategori_risiko,
                    'area_dampak' => $sumber->area_dampak,
                    'bobot_area_dampak' => $sumber->bobot_area_dampak,
                    'urutan_judgement' => $sumber->urutan_judgement,
                ]);

                NilaiAwalRisiko::updateOrCreate(
                    ['tahun' => $tahunTarget, 'kejadian_risiko' => $baru->kejadian_risiko],
                    ['nilai_awal' => (int) $sumber->besaran_risiko, 'updated_by' => $request->user()->id]
                );

                // Salin ketetapan IRU dari risiko sumber agar risiko tahun berjalan langsung memiliki IRU
                foreach ($sumber->indikatorIru as $iru) {
                    IndikatorRisiko::create([
                        'risiko_id' => $baru->id,
                        'nama_indikator' => $iru->nama_indikator,
                        'definisi' => $iru->definisi,
                        'satuan' => $iru->satuan,
                        'jenis_konsolidasi' => $iru->jenis_konsolidasi,
                        'formula' => $iru->formula,
                        'polarisasi' => $iru->polarisasi,
                        'batas_aman' => $iru->batas_aman,
                        'batas_aman_bawah' => $iru->batas_aman_bawah,
                        'batas_aman_atas' => $iru->batas_aman_atas,
                        'batas_atas' => $iru->batas_atas,
                        'batas_bawah' => $iru->batas_bawah,
                        'periode_pemantauan' => $iru->periode_pemantauan ?: 'bulanan',
                        'penanggung_jawab' => $iru->penanggung_jawab,
                        'penyedia_data' => $iru->penyedia_data,
                        'sumber_data' => $iru->sumber_data,
                    ]);
                }

                $jumlahDiterapkan++;
            }
        });

        return redirect()
            ->route('risiko.penetapan', ['tahun' => $tahunTarget])
            ->with('success', "{$jumlahDiterapkan} kejadian risiko berhasil diterapkan untuk tahun {$tahunTarget}.");
    }

    /**
     * Assign kejadian risiko ke bidang penanggung jawab dan atur status berlaku pada tahun berjalan.
     */
    public function updateAssignment(Request $request, Risiko $risiko): RedirectResponse
    {
        abort_unless($request->user()->isPrivileged(), 403);

        $data = $request->validate([
            'bidang_id' => ['required', 'integer', 'exists:bidang,id'],
            'is_aktif' => ['required', 'boolean'],
        ]);

        if ((bool) $data['is_aktif'] && $risiko->indikatorIru()->count() === 0) {
            return back()->with('error', "Risiko \"{$risiko->kejadian_risiko}\" belum memiliki Ketetapan IRU. Tetapkan minimal 1 IRU terlebih dahulu sebelum mengaktifkan/menugaskan ke bidang.");
        }

        $sebelum = $risiko->only(['bidang_id', 'is_aktif']);
        $risiko->update([
            'bidang_id' => (int) $data['bidang_id'],
            'is_aktif' => (bool) $data['is_aktif'],
        ]);

        RiwayatPerubahan::catat(
            modelType: 'risiko',
            modelId: $risiko->id,
            aksi: 'edited',
            risikoId: $risiko->id,
            ringkasan: "Penetapan & Assign Bidang Risiko #{$risiko->id}",
            dataSebelum: $sebelum,
            dataSesudah: $risiko->only(['bidang_id', 'is_aktif']),
            dilakukanOleh: $request->user()->id
        );

        return back()->with('success', "Penetapan dan penugasan bidang untuk Risiko #{$risiko->id} berhasil diperbarui.");
    }
}
