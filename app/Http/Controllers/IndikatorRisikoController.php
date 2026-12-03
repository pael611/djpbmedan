<?php

namespace App\Http\Controllers;

use App\Models\IndikatorRisiko;
use App\Models\Risiko;
use App\Models\RiwayatPerubahan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator as ValidatorInstance;

class IndikatorRisikoController extends Controller
{
    public function store(Request $request, Risiko $risiko): RedirectResponse
    {
        abort_unless($request->user()->isAdministrator(), 403);

        $risiko->indikatorIru()->create($this->validatedData($request, $risiko));

        return back()->with('success', 'Indikator IRU berhasil ditetapkan.');
    }

    public function update(Request $request, IndikatorRisiko $indikatorRisiko): RedirectResponse
    {
        abort_unless($request->user()->isAdministrator(), 403);
        $risiko = $indikatorRisiko->risiko;
        $data = $this->validatedData($request, $risiko, $indikatorRisiko);

        $sebelum = $indikatorRisiko->only([
            'nama_indikator', 'satuan', 'polarisasi',
            'batas_aman', 'batas_aman_atas', 'batas_aman_bawah', 'batas_atas', 'batas_bawah',
            'periode_pemantauan',
        ]);

        $indikatorRisiko->update($data);

        RiwayatPerubahan::catat(
            modelType: 'indikator_iru',
            modelId: $indikatorRisiko->id,
            aksi: 'iru_updated',
            risikoId: $risiko->id,
            ringkasan: "Perubahan Ketetapan IRU: {$indikatorRisiko->nama_indikator}",
            dataSebelum: $sebelum,
            dataSesudah: $indikatorRisiko->only(array_keys($sebelum)),
            dilakukanOleh: $request->user()->id
        );

        return back()->with('success', 'Ketetapan indikator IRU diperbarui.');
    }

    public function destroy(Request $request, IndikatorRisiko $indikatorRisiko): RedirectResponse
    {
        abort_unless($request->user()->isAdministrator(), 403);

        $snapshot = $indikatorRisiko->toArray();
        $risikoId = $indikatorRisiko->risiko_id;
        $id = $indikatorRisiko->id;
        $nama = $indikatorRisiko->nama_indikator;

        $indikatorRisiko->delete();

        RiwayatPerubahan::catat(
            modelType: 'indikator_iru',
            modelId: $id,
            aksi: 'deleted',
            risikoId: $risikoId,
            ringkasan: "Penghapusan Indikator IRU: {$nama}",
            dataSebelum: $snapshot,
            dilakukanOleh: $request->user()->id
        );

        return back()->with('success', 'Indikator IRU dihapus.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validatedData(
        Request $request,
        Risiko $risiko,
        ?IndikatorRisiko $indikatorRisiko = null
    ): array {
        $uniqueName = Rule::unique('indikator_risiko')
            ->where(fn ($query) => $query->where('risiko_id', $risiko->id));

        if ($indikatorRisiko) {
            $uniqueName->ignore($indikatorRisiko->id);
        }

        $validator = Validator::make($request->all(), [
            'nama_indikator' => [
                'required',
                'string',
                'max:150',
                $uniqueName,
            ],
            'definisi' => ['nullable', 'string'],
            'satuan' => ['required', 'string', 'max:50'],
            'jenis_konsolidasi' => ['nullable', Rule::in(array_keys(IndikatorRisiko::JENIS_KONSOLIDASI))],
            'formula' => ['nullable', 'string'],
            'polarisasi' => ['required', Rule::in(['minimize', 'maximize', 'stabilize'])],
            'batas_aman' => ['nullable', 'decimal:0,4', 'between:-99999999999999.9999,99999999999999.9999', 'required_if:polarisasi,minimize,maximize'],
            'batas_aman_bawah' => ['nullable', 'decimal:0,4', 'between:-99999999999999.9999,99999999999999.9999', 'required_if:polarisasi,stabilize'],
            'batas_aman_atas' => ['nullable', 'decimal:0,4', 'between:-99999999999999.9999,99999999999999.9999', 'required_if:polarisasi,stabilize'],
            'batas_atas' => ['nullable', 'decimal:0,4', 'between:-99999999999999.9999,99999999999999.9999', 'required_if:polarisasi,minimize,stabilize'],
            'batas_bawah' => ['nullable', 'decimal:0,4', 'between:-99999999999999.9999,99999999999999.9999', 'required_if:polarisasi,maximize,stabilize'],
            'periode_pemantauan' => ['required', Rule::in(['bulanan', 'triwulanan', 'semesteran'])],
            'penanggung_jawab' => ['nullable', 'string', 'max:150'],
            'penyedia_data' => ['nullable', 'string', 'max:150'],
            'sumber_data' => ['nullable', 'string'],
        ]);

        $validator->after(function (ValidatorInstance $validator) use ($request): void {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $polarisasi = $request->input('polarisasi');
            $batasAman = (float) $request->input('batas_aman');
            $batasAtas = (float) $request->input('batas_atas');
            $batasBawah = (float) $request->input('batas_bawah');
            $batasAmanBawah = (float) $request->input('batas_aman_bawah');
            $batasAmanAtas = (float) $request->input('batas_aman_atas');

            $valid = match ($polarisasi) {
                'minimize' => $batasAman < $batasAtas,
                'maximize' => $batasBawah < $batasAman,
                'stabilize' => $batasBawah < $batasAmanBawah
                    && $batasAmanBawah <= $batasAmanAtas
                    && $batasAmanAtas < $batasAtas,
                default => false,
            };

            if (! $valid) {
                $validator->errors()->add(
                    'polarisasi',
                    'Urutan ambang harus konsisten dengan polarisasi dan rentang status IRU.'
                );
            }
        });

        $data = $validator->validate();
        $data['jenis_konsolidasi'] = $data['jenis_konsolidasi'] ?? 'tidak_ada';

        if ($data['polarisasi'] === 'minimize') {
            $data['batas_aman_bawah'] = null;
            $data['batas_aman_atas'] = null;
            $data['batas_bawah'] = null;
        } elseif ($data['polarisasi'] === 'maximize') {
            $data['batas_aman_bawah'] = null;
            $data['batas_aman_atas'] = null;
            $data['batas_atas'] = null;
        } else {
            $data['batas_aman'] = null;
        }

        return $data;
    }
}
