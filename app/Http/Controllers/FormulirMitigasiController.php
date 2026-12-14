<?php

namespace App\Http\Controllers;

use App\Models\Bidang;
use App\Models\FormulirMitigasi;
use App\Models\Risiko;
use App\Models\RiwayatPerubahan;
use App\Services\MitigasiSyncService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class FormulirMitigasiController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $tahun = max(2020, min(2100, (int) $request->input('tahun', now()->year)));
        $bidangId = $user->isPrivileged()
            ? ($request->filled('bidang_id') ? (int) $request->input('bidang_id') : null)
            : $user->bidang_id;
        $statusFilter = $request->input('status', '');

        $semuaRisiko = Risiko::with(['bidang', 'formulirMitigasi.pengisi', 'formulirMitigasi.verifikator'])
            ->where('tahun', $tahun)
            ->where('is_aktif', true)
            ->whereNotNull('bidang_id')
            ->when($bidangId, fn (Builder $q) => $q->where('bidang_id', $bidangId))
            ->orderByRaw('CASE WHEN kode_risiko IS NULL THEN 1 ELSE 0 END, kode_risiko ASC')
            ->orderByPriority()
            ->get();

        $ringkasan = [
            'total' => $semuaRisiko->count(),
            'belum' => $semuaRisiko->filter(fn (Risiko $r) => $r->formulirMitigasi === null)->count(),
            'pending' => $semuaRisiko->filter(fn (Risiko $r) => $r->formulirMitigasi?->status_verifikasi === 'pending')->count(),
            'approved' => $semuaRisiko->filter(fn (Risiko $r) => $r->formulirMitigasi?->status_verifikasi === 'approved')->count(),
            'rejected' => $semuaRisiko->filter(fn (Risiko $r) => $r->formulirMitigasi?->status_verifikasi === 'rejected')->count(),
        ];

        $daftarRisiko = $semuaRisiko->filter(function (Risiko $r) use ($statusFilter): bool {
            return match ($statusFilter) {
                'belum' => $r->formulirMitigasi === null,
                'pending' => $r->formulirMitigasi?->status_verifikasi === 'pending',
                'approved' => $r->formulirMitigasi?->status_verifikasi === 'approved',
                'rejected' => $r->formulirMitigasi?->status_verifikasi === 'rejected',
                default => true,
            };
        })->values();

        return view('formulir_mitigasi.index', [
            'tahun' => $tahun,
            'bidangId' => $bidangId,
            'statusFilter' => $statusFilter,
            'bidangList' => Bidang::orderBy('id')->get(),
            'daftarRisiko' => $daftarRisiko,
            'ringkasan' => $ringkasan,
            'opsiMitigasiList' => FormulirMitigasi::OPSI_MITIGASI,
        ]);
    }

    public function upsert(Request $request, Risiko $risiko): RedirectResponse
    {
        $user = $request->user();
        abort_unless($risiko->bolehDiaksesOleh($user), 403, 'Anda tidak memiliki akses untuk mengisi formulir mitigasi risiko ini.');

        $data = $request->validate([
            'opsi_mitigasi' => ['required', 'string', 'max:150'],
            'rencana_aksi' => ['required', 'string', 'max:5000'],
            'output' => ['required', 'string', 'max:255'],
            'target' => ['required', 'string', 'max:100'],
            'kendala' => ['nullable', 'string', 'max:2000'],
            'sumber_daya' => ['nullable', 'string', 'max:255'],
            'jadwal_implementasi' => ['nullable', 'string', 'max:150'],
            'penanggung_jawab' => ['nullable', 'string', 'max:150'],
        ], [
            'opsi_mitigasi.required' => 'Pilih Opsi Mitigasi Risiko terlebih dahulu.',
            'rencana_aksi.required' => 'Rencana Aksi Mitigasi Risiko wajib diisi.',
            'output.required' => 'Kolom Output wajib diisi.',
            'target.required' => 'Kolom Target wajib diisi.',
        ]);

        $risiko->loadMissing('bidang');
        $penanggungJawab = trim((string) ($data['penanggung_jawab'] ?? ''));
        if ($penanggungJawab === '') {
            $penanggungJawab = $risiko->bidang?->nama ?? 'Belum ditentukan';
        }

        $lama = $risiko->formulirMitigasi;
        $isPrivileged = $user->isPrivileged();

        $payload = [
            'opsi_mitigasi' => trim($data['opsi_mitigasi']),
            'rencana_aksi' => trim($data['rencana_aksi']),
            'output' => trim($data['output']),
            'target' => trim($data['target']),
            'kendala' => isset($data['kendala']) && trim((string) $data['kendala']) !== '' ? trim((string) $data['kendala']) : 'tidak ada',
            'sumber_daya' => isset($data['sumber_daya']) && trim((string) $data['sumber_daya']) !== '' ? trim((string) $data['sumber_daya']) : 'SDM dan regulasi',
            'jadwal_implementasi' => isset($data['jadwal_implementasi']) && trim((string) $data['jadwal_implementasi']) !== '' ? trim((string) $data['jadwal_implementasi']) : 'Triwulanan',
            'penanggung_jawab' => $penanggungJawab,
            'diisi_oleh' => $user->id,
            'status_verifikasi' => $isPrivileged ? 'approved' : 'pending',
            'catatan_verifikasi' => null,
            'diverifikasi_oleh' => $isPrivileged ? $user->id : null,
            'diverifikasi_pada' => $isPrivileged ? now() : null,
        ];

        $formulir = FormulirMitigasi::query()->updateOrCreate(
            ['risiko_id' => $risiko->id],
            $payload
        );

        if ($isPrivileged) {
            app(MitigasiSyncService::class)->syncFromFormulirToRencana($formulir, $user->id);
        }

        RiwayatPerubahan::catat(
            modelType: 'formulir_mitigasi',
            modelId: $formulir->id,
            aksi: $lama ? 'edited' : 'created',
            risikoId: $risiko->id,
            ringkasan: "Formulir Mitigasi ({$risiko->tahun}): {$risiko->kejadian_risiko}",
            dilakukanOleh: $user->id
        );

        return back()->with('success', $isPrivileged
            ? 'Formulir mitigasi risiko berhasil disimpan dan disetujui.'
            : 'Formulir mitigasi risiko berhasil dikirim untuk cross-check Admin.');
    }

    public function verify(Request $request, FormulirMitigasi $formulirMitigasi): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user->isPrivileged(), 403, 'Hanya Admin atau SKKI yang dapat melakukan cross-check formulir mitigasi.');

        $data = $request->validate([
            'status_verifikasi' => ['required', Rule::in(['approved', 'rejected'])],
            'catatan_verifikasi' => ['required_if:status_verifikasi,rejected', 'nullable', 'string', 'max:2000'],
        ], [
            'catatan_verifikasi.required_if' => 'Alasan penolakan wajib diisi saat menolak formulir mitigasi.',
        ]);

        $formulirMitigasi->update([
            'status_verifikasi' => $data['status_verifikasi'],
            'catatan_verifikasi' => $data['status_verifikasi'] === 'rejected'
                ? trim((string) $data['catatan_verifikasi'])
                : null,
            'diverifikasi_oleh' => $user->id,
            'diverifikasi_pada' => now(),
        ]);

        $jumlahRencanaBaru = 0;
        if ($data['status_verifikasi'] === 'approved') {
            $jumlahRencanaBaru = app(MitigasiSyncService::class)->syncFromFormulirToRencana($formulirMitigasi->fresh(), $user->id);
        }

        RiwayatPerubahan::catat(
            modelType: 'formulir_mitigasi',
            modelId: $formulirMitigasi->id,
            aksi: $data['status_verifikasi'],
            risikoId: $formulirMitigasi->risiko_id,
            ringkasan: "Cross-check Formulir Mitigasi: {$data['status_verifikasi']}" . ($data['status_verifikasi'] === 'rejected' ? " ({$formulirMitigasi->catatan_verifikasi})" : ''),
            dilakukanOleh: $user->id
        );

        return back()->with('success', $data['status_verifikasi'] === 'approved'
            ? ('Formulir mitigasi risiko disetujui' . ($jumlahRencanaBaru > 0 ? " dan {$jumlahRencanaBaru} rencana aksi otomatis ditambahkan ke Rencana Mitigasi." : ' dan tersinkron dengan Rencana Mitigasi.'))
            : 'Formulir mitigasi risiko ditolak dan dikembalikan ke bidang dengan catatan perbaikan.');
    }

    public function exportPdf(Request $request): Response
    {
        $user = $request->user();
        abort_unless($user->isPrivileged(), 403, 'Hanya Admin atau SKKI yang dapat mengekspor PDF Formulir Mitigasi Risiko.');

        $tahun = max(2020, min(2100, (int) $request->input('tahun', now()->year)));
        $bidangId = $request->filled('bidang_id') ? (int) $request->input('bidang_id') : null;
        $bidangFilter = $bidangId ? Bidang::find($bidangId) : null;

        $daftarRisiko = Risiko::with(['bidang', 'formulirMitigasi'])
            ->where('tahun', $tahun)
            ->where('is_aktif', true)
            ->whereNotNull('bidang_id')
            ->when($bidangId, fn (Builder $q) => $q->where('bidang_id', $bidangId))
            ->orderByRaw('CASE WHEN kode_risiko IS NULL THEN 1 ELSE 0 END, kode_risiko ASC')
            ->orderByPriority()
            ->get();

        $penomoran = Risiko::petaPenomoranBaku($daftarRisiko);

        $pdf = Pdf::loadView('exports.formulir_mitigasi_pdf', [
            'tahun' => $tahun,
            'daftarRisiko' => $daftarRisiko,
            'bidangFilter' => $bidangFilter,
            'penomoranRisiko' => $penomoran['risiko'],
        ])->setPaper('a4', 'landscape');

        $suffix = $bidangFilter ? '-'.Str::slug($bidangFilter->kode) : '';
        $filename = Str::slug("formulir-mitigasi-risiko-{$tahun}{$suffix}").'.pdf';

        return $pdf->download($filename);
    }
}
