<?php

namespace App\Http\Controllers;

use App\Models\PeriodeTerkunci;
use App\Models\ProgresMitigasi;
use App\Models\RencanaMitigasi;
use App\Models\Risiko;
use App\Models\RiwayatPerubahan;
use App\Models\User;
use App\Services\MitigasiSyncService;
use App\Support\RichTextSanitizer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class MitigasiController extends Controller
{
    public const MAX_BUKTI_FILES = 5;

    public function storeRencana(Request $request, Risiko $risiko)
    {
        abort_unless($risiko->bolehDiaksesOleh($request->user()), 403);
        $this->ensureFormulirMitigasiDisetujui($request, $risiko);

        // Mode tambah beberapa rencana mitigasi sekaligus (per nomor rencana)
        if ($request->has('rencana_items') && is_array($request->input('rencana_items'))) {
            $validated = $request->validate([
                'rencana_items' => ['required', 'array', 'min:1', 'max:20'],
                'rencana_items.*' => ['required', 'string'],
            ]);

            $nomorBerikutnya = ((int) $risiko->rencana()->max('nomor_rencana')) + 1;
            $jumlahDibuat = 0;

            foreach ($validated['rencana_items'] as $itemHtml) {
                $clean = $this->sanitizeRichText($itemHtml);
                if (trim(strip_tags($clean)) === '') {
                    continue;
                }

                $risiko->rencana()->create([
                    'nomor_rencana' => $nomorBerikutnya++,
                    'deskripsi_rencana' => $clean,
                    'bukti_path' => null,
                    'user_id' => $request->user()->id,
                    'status_verifikasi' => 'approved',
                    'diverifikasi_oleh' => $request->user()->id,
                    'diverifikasi_pada' => now(),
                ]);

                $jumlahDibuat++;
            }

            if ($jumlahDibuat === 0) {
                throw ValidationException::withMessages([
                    'rencana_items' => 'Minimal satu deskripsi rencana mitigasi wajib diisi.',
                ]);
            }

            app(MitigasiSyncService::class)->syncFromRencanaToFormulir(
                $risiko,
                $request->user()->id,
                $request->user()->isPrivileged()
            );

            return back()->with('success', "{$jumlahDibuat} rencana mitigasi berhasil ditambahkan dan disinkronkan ke Formulir Mitigasi.");
        }

        $data = $this->validatedPlan($request);
        $data['deskripsi_rencana'] = $this->sanitizeRichText($data['deskripsi_rencana']);
        $this->ensureRichTextIsNotEmpty($data['deskripsi_rencana'], 'deskripsi_rencana');
        $storedBukti = $request->hasFile('bukti_mitigasi')
            ? $this->storeEvidenceList($request->file('bukti_mitigasi'))
            : [];
        $data['bukti_path'] = $storedBukti[0] ?? null;
        $data['bukti_paths'] = $storedBukti !== [] ? $storedBukti : null;
        $data['user_id'] = $request->user()->id;
        unset($data['bukti_mitigasi']);
        $data['status_verifikasi'] = 'approved';
        $data['diverifikasi_oleh'] = $request->user()->id;
        $data['diverifikasi_pada'] = now();

        $risiko->rencana()->create($data);

        app(MitigasiSyncService::class)->syncFromRencanaToFormulir(
            $risiko,
            $request->user()->id,
            $request->user()->isPrivileged()
        );

        return back()->with('success', 'Rencana mitigasi berhasil ditambahkan dan disinkronkan ke Formulir Mitigasi.');
    }

    public function updateRencana(Request $request, RencanaMitigasi $rencana)
    {
        abort_unless($rencana->risiko->bolehDiaksesOleh($request->user()), 403);
        $this->ensureFormulirMitigasiDisetujui($request, $rencana->risiko);

        $data = $this->validatedPlan($request);
        $data['deskripsi_rencana'] = $this->sanitizeRichText($data['deskripsi_rencana']);
        $this->ensureRichTextIsNotEmpty($data['deskripsi_rencana'], 'deskripsi_rencana');
        unset($data['bukti_mitigasi']);

        if (! $request->user()->isPrivileged()) {
            $this->ensureNoPendingRequest($rencana, 'rencana');

            if ($request->hasFile('bukti_mitigasi')) {
                $storedBukti = $this->storeEvidenceList($request->file('bukti_mitigasi'));
                $data['bukti_path'] = $storedBukti[0] ?? null;
                $data['bukti_paths'] = $storedBukti;
            }

            $this->requestChange($request, $rencana, 'rencana', 'update', $data);

            return back()->with('success', 'Perubahan rencana mitigasi diajukan untuk persetujuan Admin atau SKKI.');
        }

        $sebelum = $rencana->only(['deskripsi_rencana', 'bukti_path', 'status_verifikasi']);
        $buktiLama = $rencana->semuaBuktiPaths();
        if ($request->hasFile('bukti_mitigasi')) {
            $storedBukti = $this->storeEvidenceList($request->file('bukti_mitigasi'));
            $data['bukti_path'] = $storedBukti[0] ?? null;
            $data['bukti_paths'] = $storedBukti;
        }
        $data = array_merge($data, $this->verificationAttributes($request->user()));
        $rencana->update($data);

        RiwayatPerubahan::catat(
            modelType: 'rencana',
            modelId: $rencana->id,
            aksi: 'edited',
            risikoId: $rencana->risiko_id,
            ringkasan: "Perubahan Rencana Mitigasi #{$rencana->id}",
            dataSebelum: $sebelum,
            dataSesudah: $rencana->only(['deskripsi_rencana', 'bukti_path', 'status_verifikasi']),
            dilakukanOleh: $request->user()->id
        );

        if (isset($data['bukti_paths'])) {
            foreach (array_diff($buktiLama, $data['bukti_paths']) as $oldPath) {
                Storage::disk('local')->delete($oldPath);
            }
        }

        app(MitigasiSyncService::class)->syncFromRencanaToFormulir(
            $rencana->risiko,
            $request->user()->id,
            true
        );

        return back()->with('success', 'Rencana mitigasi diperbarui dan disetujui.');
    }

    /** PIC memperbaiki dan mengajukan ulang rencana mitigasi yang ditolak. */
    public function resubmitRencana(Request $request, RencanaMitigasi $rencana)
    {
        abort_unless($rencana->risiko->bolehDiaksesOleh($request->user()), 403);
        $this->ensureFormulirMitigasiDisetujui($request, $rencana->risiko);
        abort_unless($rencana->status_verifikasi === 'rejected', 422, 'Hanya rencana yang ditolak yang dapat diajukan ulang.');

        $data = $this->validatedPlan($request);
        $data['deskripsi_rencana'] = $this->sanitizeRichText($data['deskripsi_rencana']);
        $this->ensureRichTextIsNotEmpty($data['deskripsi_rencana'], 'deskripsi_rencana');
        unset($data['bukti_mitigasi']);

        $sebelum = $rencana->only(['deskripsi_rencana', 'bukti_path', 'status_verifikasi', 'catatan_verifikasi']);
        $alasanSebelumnya = $rencana->catatan_verifikasi;
        $buktiLama = $rencana->semuaBuktiPaths();

        if ($request->hasFile('bukti_mitigasi')) {
            $storedBukti = $this->storeEvidenceList($request->file('bukti_mitigasi'));
            $data['bukti_path'] = $storedBukti[0] ?? null;
            $data['bukti_paths'] = $storedBukti;
        }

        $data['status_verifikasi'] = 'pending';
        $data['diverifikasi_oleh'] = null;
        $data['diverifikasi_pada'] = null;
        $data['catatan_verifikasi'] = null;
        $rencana->update($data);

        RiwayatPerubahan::catat(
            modelType: 'rencana',
            modelId: $rencana->id,
            aksi: 'resubmitted',
            risikoId: $rencana->risiko_id,
            ringkasan: "Pengajuan ulang Rencana Mitigasi #{$rencana->id}",
            dataSebelum: $sebelum,
            dataSesudah: $rencana->only(['deskripsi_rencana', 'bukti_path', 'status_verifikasi']),
            alasan: $alasanSebelumnya,
            dilakukanOleh: $request->user()->id
        );

        if (isset($data['bukti_paths'])) {
            foreach (array_diff($buktiLama, $data['bukti_paths']) as $oldPath) {
                Storage::disk('local')->delete($oldPath);
            }
        }

        return back()->with('success', 'Perbaikan rencana mitigasi berhasil diajukan ulang untuk validasi.');
    }

    public function destroyRencana(Request $request, RencanaMitigasi $rencana)
    {
        abort_unless($rencana->risiko->bolehDiaksesOleh($request->user()), 403);

        if (! $request->user()->isPrivileged()) {
            $this->requestChange($request, $rencana, 'rencana', 'delete');

            return back()->with('success', 'Penghapusan rencana mitigasi diajukan untuk persetujuan Admin atau SKKI.');
        }

        $snapshot = $rencana->toArray();
        $risikoId = $rencana->risiko_id;
        $rencanaId = $rencana->id;

        $this->deleteEvidence($rencana);
        foreach ($rencana->progres as $progres) {
            $this->deleteEvidence($progres);
        }
        $rencana->delete();

        RiwayatPerubahan::catat(
            modelType: 'rencana',
            modelId: $rencanaId,
            aksi: 'deleted',
            risikoId: $risikoId,
            ringkasan: "Penghapusan Rencana Mitigasi #{$rencanaId}",
            dataSebelum: $snapshot,
            dilakukanOleh: $request->user()->id
        );

        if ($risikoTerkait = Risiko::find($risikoId)) {
            app(MitigasiSyncService::class)->syncFromRencanaToFormulir(
                $risikoTerkait,
                $request->user()->id,
                true
            );
        }

        return back()->with('success', 'Rencana mitigasi dihapus.');
    }

    public function storeProgres(Request $request, RencanaMitigasi $rencana)
    {
        abort_unless($rencana->risiko->bolehDiaksesOleh($request->user()), 403);
        $this->ensureFormulirMitigasiDisetujui($request, $rencana->risiko);

        $data = $this->validatedProgress($request, true);
        $this->ensurePeriodeTerbuka($request, (int) $data['tahun'], (int) $data['bulan']);
        $data['deskripsi_progres'] = $this->sanitizeRichText($data['deskripsi_progres']);
        $this->ensureRichTextIsNotEmpty($data['deskripsi_progres'], 'deskripsi_progres');
        $storedBukti = $this->storeEvidenceList($request->file('bukti_mitigasi'));
        $data['bukti_path'] = $storedBukti[0] ?? null;
        $data['bukti_paths'] = $storedBukti;
        $data['user_id'] = $request->user()->id;
        unset($data['bukti_mitigasi']);
        $data = array_merge($data, $this->verificationAttributes($request->user()));

        $rencana->progres()->create($data);

        return back()->with('success', $request->user()->isPrivileged()
            ? 'Progres mitigasi ditambahkan dan disetujui.'
            : 'Progres mitigasi ditambahkan dan menunggu validasi Admin atau SKKI.');
    }

    /** Simpan progres mitigasi secara massal (1 tombol kirim) hanya untuk rencana yang diisi. */
    public function storeProgresBatch(Request $request, Risiko $risiko)
    {
        abort_unless($risiko->bolehDiaksesOleh($request->user()), 403);
        $this->ensureFormulirMitigasiDisetujui($request, $risiko);

        $validated = $request->validate([
            'bulan' => ['required', 'integer', 'between:1,12'],
            'tahun' => ['required', 'integer', 'between:2020,2100'],
            'progres_items' => ['required', 'array', 'min:1'],
        ], [
            'progres_items.required' => 'Minimal satu progres rencana mitigasi wajib diisi.',
        ]);

        $this->ensurePeriodeTerbuka($request, (int) $validated['tahun'], (int) $validated['bulan']);

        $rencanaMap = $risiko->rencana()->get()->keyBy('id');
        $terisi = [];

        foreach ($validated['progres_items'] as $rencanaId => $item) {
            if (! is_array($item)) {
                continue;
            }

            $rencana = $rencanaMap->get((int) $rencanaId);
            if (! $rencana) {
                continue;
            }

            $clean = $this->sanitizeRichText((string) ($item['deskripsi_progres'] ?? ''));
            if (trim(strip_tags($clean)) === '') {
                continue;
            }

            $terisi[(int) $rencanaId] = [
                'rencana' => $rencana,
                'deskripsi_progres' => $clean,
            ];
        }

        if ($terisi === []) {
            throw ValidationException::withMessages([
                'progres_items' => 'Isi minimal satu progres rencana mitigasi sebelum mengirim.',
            ]);
        }

        $fileRules = [];
        $fileMessages = [];
        foreach ($terisi as $rencanaId => $entry) {
            $nomor = $entry['rencana']->nomor_rencana ?? $rencanaId;
            $uploaded = $request->file("progres_items.{$rencanaId}.bukti_mitigasi");
            if (is_array($uploaded)) {
                $fileRules["progres_items.{$rencanaId}.bukti_mitigasi"] = [
                    'required',
                    'array',
                    'min:1',
                    'max:' . self::MAX_BUKTI_FILES,
                ];
                $fileRules["progres_items.{$rencanaId}.bukti_mitigasi.*"] = [
                    'required',
                    'file',
                    'mimes:pdf,jpg,jpeg,png,doc,docx,xls,xlsx',
                    'max:10240',
                ];
                $fileMessages["progres_items.{$rencanaId}.bukti_mitigasi.max"] = "Maksimal " . self::MAX_BUKTI_FILES . " file bukti untuk Rencana #{$nomor}.";
            } else {
                $fileRules["progres_items.{$rencanaId}.bukti_mitigasi"] = [
                    'required',
                    'file',
                    'mimes:pdf,jpg,jpeg,png,doc,docx,xls,xlsx',
                    'max:10240',
                ];
            }
            $fileMessages["progres_items.{$rencanaId}.bukti_mitigasi.required"] = "Bukti pendukung wajib diunggah untuk Rencana #{$nomor} yang diisi.";
        }

        $request->validate($fileRules, $fileMessages);

        $verifikasi = $this->verificationAttributes($request->user());
        $jumlahDisimpan = 0;

        foreach ($terisi as $rencanaId => $entry) {
            $storedBukti = $this->storeEvidenceList($request->file("progres_items.{$rencanaId}.bukti_mitigasi"));

            $entry['rencana']->progres()->create(array_merge([
                'bulan' => (int) $validated['bulan'],
                'tahun' => (int) $validated['tahun'],
                'deskripsi_progres' => $entry['deskripsi_progres'],
                'bukti_path' => $storedBukti[0] ?? null,
                'bukti_paths' => $storedBukti,
                'user_id' => $request->user()->id,
            ], $verifikasi));

            $jumlahDisimpan++;
        }

        return back()->with('success', $request->user()->isPrivileged()
            ? "{$jumlahDisimpan} progres mitigasi berhasil disimpan dan disetujui."
            : "{$jumlahDisimpan} progres mitigasi berhasil dikirim dan menunggu validasi Admin atau SKKI.");
    }

    public function updateProgres(Request $request, ProgresMitigasi $progres)
    {
        abort_unless($progres->rencana->risiko->bolehDiaksesOleh($request->user()), 403);
        $this->ensureFormulirMitigasiDisetujui($request, $progres->rencana->risiko);
        $data = $this->validatedProgress($request, ! $request->user()->isPrivileged());
        $this->ensurePeriodeTerbuka($request, (int) $data['tahun'], (int) $data['bulan']);
        $data['deskripsi_progres'] = $this->sanitizeRichText($data['deskripsi_progres']);
        $this->ensureRichTextIsNotEmpty($data['deskripsi_progres'], 'deskripsi_progres');
        unset($data['bukti_mitigasi']);

        if (! $request->user()->isPrivileged()) {
            $this->ensureNoPendingRequest($progres, 'progres');

            if ($request->hasFile('bukti_mitigasi')) {
                $storedBukti = $this->storeEvidenceList($request->file('bukti_mitigasi'));
                $data['bukti_path'] = $storedBukti[0] ?? null;
                $data['bukti_paths'] = $storedBukti;
                $data['file_bukti'] = null;
            }

            $this->requestChange($request, $progres, 'progres', 'update', $data);

            return back()->with('success', 'Perubahan progres mitigasi diajukan untuk persetujuan Admin atau SKKI.');
        }

        $sebelum = $progres->only(['bulan', 'tahun', 'deskripsi_progres', 'bukti_path', 'status_verifikasi']);
        $buktiLama = $progres->bukti_path;
        $fileBuktiLama = $progres->file_bukti;
        if ($request->hasFile('bukti_mitigasi')) {
            $storedBukti = $this->storeEvidenceList($request->file('bukti_mitigasi'));
            $data['bukti_path'] = $storedBukti[0] ?? null;
            $data['bukti_paths'] = $storedBukti;
            $data['file_bukti'] = null;
        }
        $data = array_merge($data, $this->verificationAttributes($request->user()));
        $progres->update($data);

        RiwayatPerubahan::catat(
            modelType: 'progres',
            modelId: $progres->id,
            aksi: 'edited',
            risikoId: $progres->rencana->risiko_id,
            ringkasan: "Perubahan Progres Mitigasi ({$progres->bulan}/{$progres->tahun})",
            dataSebelum: $sebelum,
            dataSesudah: $progres->only(['bulan', 'tahun', 'deskripsi_progres', 'bukti_path', 'status_verifikasi']),
            dilakukanOleh: $request->user()->id
        );

        if ($buktiLama && isset($data['bukti_path']) && $buktiLama !== $data['bukti_path']) {
            Storage::disk('local')->delete($buktiLama);
        }
        if ($fileBuktiLama && isset($data['bukti_path'])) {
            Storage::disk('public')->delete($fileBuktiLama);
        }

        return back()->with('success', 'Progres mitigasi diperbarui dan disetujui.');
    }

    /** PIC memperbaiki dan mengajukan ulang progres mitigasi yang ditolak. */
    public function resubmitProgres(Request $request, ProgresMitigasi $progres)
    {
        abort_unless($progres->rencana->risiko->bolehDiaksesOleh($request->user()), 403);
        $this->ensureFormulirMitigasiDisetujui($request, $progres->rencana->risiko);
        abort_unless($progres->status_verifikasi === 'rejected', 422, 'Hanya progres yang ditolak yang dapat diajukan ulang.');

        $data = $this->validatedProgress($request, false);
        $this->ensurePeriodeTerbuka($request, (int) $data['tahun'], (int) $data['bulan']);
        $data['deskripsi_progres'] = $this->sanitizeRichText($data['deskripsi_progres']);
        $this->ensureRichTextIsNotEmpty($data['deskripsi_progres'], 'deskripsi_progres');
        unset($data['bukti_mitigasi']);

        $sebelum = $progres->only(['bulan', 'tahun', 'deskripsi_progres', 'bukti_path', 'status_verifikasi', 'catatan_verifikasi']);
        $alasanSebelumnya = $progres->catatan_verifikasi;
        $buktiLama = $progres->bukti_path;
        $fileBuktiLama = $progres->file_bukti;

        if ($request->hasFile('bukti_mitigasi')) {
            $storedBukti = $this->storeEvidenceList($request->file('bukti_mitigasi'));
            $data['bukti_path'] = $storedBukti[0] ?? null;
            $data['bukti_paths'] = $storedBukti;
            $data['file_bukti'] = null;
        }

        $data['status_verifikasi'] = 'pending';
        $data['diverifikasi_oleh'] = null;
        $data['diverifikasi_pada'] = null;
        $data['catatan_verifikasi'] = null;
        $progres->update($data);

        RiwayatPerubahan::catat(
            modelType: 'progres',
            modelId: $progres->id,
            aksi: 'resubmitted',
            risikoId: $progres->rencana->risiko_id,
            ringkasan: "Pengajuan ulang Progres Mitigasi ({$progres->bulan}/{$progres->tahun})",
            dataSebelum: $sebelum,
            dataSesudah: $progres->only(['bulan', 'tahun', 'deskripsi_progres', 'bukti_path', 'status_verifikasi']),
            alasan: $alasanSebelumnya,
            dilakukanOleh: $request->user()->id
        );

        if ($buktiLama && isset($data['bukti_path']) && $buktiLama !== $data['bukti_path']) {
            Storage::disk('local')->delete($buktiLama);
        }
        if ($fileBuktiLama && isset($data['bukti_path'])) {
            Storage::disk('public')->delete($fileBuktiLama);
        }

        return back()->with('success', 'Perbaikan progres mitigasi berhasil diajukan ulang untuk validasi.');
    }

    public function destroyProgres(Request $request, ProgresMitigasi $progres)
    {
        abort_unless($progres->rencana->risiko->bolehDiaksesOleh($request->user()), 403);

        if (! $request->user()->isPrivileged()) {
            $this->ensurePeriodeTerbuka($request, (int) $progres->tahun, (int) $progres->bulan);
            $this->requestChange($request, $progres, 'progres', 'delete');

            return back()->with('success', 'Penghapusan progres diajukan untuk persetujuan Admin atau SKKI.');
        }

        $snapshot = $progres->toArray();
        $risikoId = $progres->rencana->risiko_id;
        $progresId = $progres->id;
        $periode = "{$progres->bulan}/{$progres->tahun}";

        $this->deleteEvidence($progres);
        $progres->delete();

        RiwayatPerubahan::catat(
            modelType: 'progres',
            modelId: $progresId,
            aksi: 'deleted',
            risikoId: $risikoId,
            ringkasan: "Penghapusan Progres Mitigasi ({$periode})",
            dataSebelum: $snapshot,
            dilakukanOleh: $request->user()->id
        );

        return back()->with('success', 'Progres mitigasi dihapus.');
    }

    public function verifyRencana(Request $request, RencanaMitigasi $rencana)
    {
        abort_unless($request->user()->isPrivileged(), 403);
        $data = $this->validatedVerification($request);
        abort_unless($rencana->status_verifikasi === 'pending', 422);

        $sebelum = $rencana->only(['deskripsi_rencana', 'status_verifikasi']);
        $this->applyVerification($rencana, $request->user(), $data);

        if ($data['status_verifikasi'] === 'rejected') {
            RiwayatPerubahan::catat(
                modelType: 'rencana',
                modelId: $rencana->id,
                aksi: 'rejected',
                risikoId: $rencana->risiko_id,
                ringkasan: "Penolakan Rencana Mitigasi #{$rencana->id}",
                dataSebelum: $sebelum,
                alasan: $data['catatan_verifikasi'] ?? null,
                dilakukanOleh: $request->user()->id
            );
        }

        if ($data['status_verifikasi'] === 'approved') {
            app(MitigasiSyncService::class)->syncFromRencanaToFormulir(
                $rencana->risiko,
                $request->user()->id,
                true
            );
        }

        return back()->with('success', $data['status_verifikasi'] === 'approved'
            ? 'Rencana mitigasi disetujui.'
            : 'Rencana mitigasi ditolak beserta alasan penolakan.');
    }

    public function verifyProgres(Request $request, ProgresMitigasi $progres)
    {
        abort_unless($request->user()->isPrivileged(), 403);
        $data = $this->validatedVerification($request);
        abort_unless($progres->status_verifikasi === 'pending', 422);

        $sebelum = $progres->only(['bulan', 'tahun', 'deskripsi_progres', 'status_verifikasi']);
        $this->applyVerification($progres, $request->user(), $data);

        if ($data['status_verifikasi'] === 'rejected') {
            RiwayatPerubahan::catat(
                modelType: 'progres',
                modelId: $progres->id,
                aksi: 'rejected',
                risikoId: $progres->rencana->risiko_id,
                ringkasan: "Penolakan Progres Mitigasi ({$progres->bulan}/{$progres->tahun})",
                dataSebelum: $sebelum,
                alasan: $data['catatan_verifikasi'] ?? null,
                dilakukanOleh: $request->user()->id
            );
        }

        return back()->with('success', $data['status_verifikasi'] === 'approved'
            ? 'Progres mitigasi disetujui.'
            : 'Progres mitigasi ditolak beserta alasan penolakan.');
    }

    public function evidenceRencana(Request $request, RencanaMitigasi $rencana)
    {
        abort_unless($rencana->risiko->bolehDiaksesOleh($request->user()), 403);

        $paths = $rencana->semuaBuktiPaths();
        $index = max(0, (int) $request->query('index', 0));
        $target = $paths[$index] ?? null;
        abort_unless($target && Storage::disk('local')->exists($target), 404);

        return Storage::disk('local')->download($target);
    }

    public function evidenceProgres(Request $request, ProgresMitigasi $progres)
    {
        abort_unless($progres->rencana->risiko->bolehDiaksesOleh($request->user()), 403);

        $paths = $progres->semuaBuktiPaths();
        if ($paths !== []) {
            $index = max(0, (int) $request->query('index', 0));
            $target = $paths[$index] ?? null;
            abort_unless($target && Storage::disk('local')->exists($target), 404);

            return Storage::disk('local')->download($target);
        }

        abort_unless($progres->file_bukti, 404);

        return Storage::disk('public')->download($progres->file_bukti);
    }

    /**
     * @return array<string, mixed>
     */

    private function ensurePeriodeTerbuka(Request $request, int $tahun, int $bulan): void
    {
        if (! $request->user()->isPrivileged() && PeriodeTerkunci::isTerkunci($tahun, $bulan)) {
            $namaBulan = DashboardController::DAFTAR_BULAN[$bulan] ?? (string) $bulan;

            throw ValidationException::withMessages([
                'bulan' => "Periode {$namaBulan} {$tahun} sudah dikunci oleh Admin setelah Rapat UPR.",
            ]);
        }
    }

    /** @return array<string, mixed> */
    private function validatedPlan(Request $request): array
    {
        $isArrayUpload = is_array($request->file('bukti_mitigasi'));

        return $request->validate([
            'deskripsi_rencana' => ['required', 'string'],
            ...($isArrayUpload ? [
                'bukti_mitigasi' => ['nullable', 'array', 'max:'.self::MAX_BUKTI_FILES],
                'bukti_mitigasi.*' => ['file', 'mimes:pdf,jpg,jpeg,png,doc,docx,xls,xlsx', 'max:10240'],
            ] : [
                'bukti_mitigasi' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png,doc,docx,xls,xlsx', 'max:10240'],
            ]),
        ], [
            'bukti_mitigasi.max' => 'Maksimal '.self::MAX_BUKTI_FILES.' file bukti pendukung yang dapat diunggah sekaligus.',
        ]);
    }

    private function ensureFormulirMitigasiDisetujui(Request $request, Risiko $risiko): void
    {
        if (! $request->user()->isPrivileged() && ! $risiko->formulirMitigasiDisetujui()) {
            $status = $risiko->statusFormulirMitigasiLabel();

            throw ValidationException::withMessages([
                'formulir_mitigasi' => "Pengisian rencana, progres mitigasi, dan IRU belum dapat dilakukan karena Formulir Mitigasi Risiko untuk kejadian ini berstatus: {$status}. Lengkapi Formulir Mitigasi dan tunggu persetujuan Admin terlebih dahulu.",
            ]);
        }
    }

    private function validatedProgress(Request $request, bool $evidenceRequired): array
    {
        $rules = [
            'deskripsi_progres' => ['required', 'string'],
            'bulan' => ['required', 'integer', 'between:1,12'],
            'tahun' => ['required', 'integer', 'between:2020,2100'],
        ];
        $messages = [];

        if (is_array($request->file('bukti_mitigasi'))) {
            $rules['bukti_mitigasi'] = [
                $evidenceRequired ? 'required' : 'nullable',
                'array',
                'max:' . self::MAX_BUKTI_FILES,
            ];
            $rules['bukti_mitigasi.*'] = [
                'required',
                'file',
                'mimes:pdf,jpg,jpeg,png,doc,docx,xls,xlsx',
                'max:10240',
            ];
            $messages['bukti_mitigasi.max'] = 'Maksimal ' . self::MAX_BUKTI_FILES . ' file bukti pendukung yang dapat diunggah.';
        } else {
            $rules['bukti_mitigasi'] = [
                $evidenceRequired ? 'required' : 'nullable',
                'file',
                'mimes:pdf,jpg,jpeg,png,doc,docx,xls,xlsx',
                'max:10240',
            ];
        }

        return $request->validate($rules, $messages);
    }

    private function sanitizeRichText(string $html): string
    {
        return RichTextSanitizer::sanitize($html);
    }

    private function ensureRichTextIsNotEmpty(string $html, string $attribute): void
    {
        if (trim(strip_tags($html)) === '') {
            $label = [
                'deskripsi_rencana' => 'rencana mitigasi',
                'deskripsi_progres' => 'progres mitigasi',
            ][$attribute] ?? 'mitigasi';

            throw ValidationException::withMessages([
                $attribute => "Deskripsi {$label} wajib diisi.",
            ]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function validatedVerification(Request $request): array
    {
        return $request->validate([
            'status_verifikasi' => ['required', Rule::in(['approved', 'rejected'])],
            'catatan_verifikasi' => ['required_if:status_verifikasi,rejected', 'nullable', 'string', 'max:2000'],
        ], [
            'catatan_verifikasi.required_if' => 'Alasan penolakan wajib diisi saat menolak pengajuan.',
        ]);
    }

    private function storeEvidence(Request $request): string
    {
        $paths = $this->storeEvidenceList($request->file('bukti_mitigasi'));

        return $paths[0] ?? throw new RuntimeException('Bukti mitigasi gagal disimpan.');
    }

    /**
     * @param  mixed  $uploaded
     * @return array<int, string>
     */
    private function storeEvidenceList(mixed $uploaded): array
    {
        $files = is_array($uploaded) ? array_values(array_filter($uploaded)) : ($uploaded ? [$uploaded] : []);
        $paths = [];

        foreach (array_slice($files, 0, self::MAX_BUKTI_FILES) as $file) {
            $path = $file->store('bukti-mitigasi', 'local');
            if (! is_string($path)) {
                throw new RuntimeException('Bukti mitigasi gagal disimpan.');
            }
            $paths[] = $path;
        }

        return $paths;
    }

    /**
     * @return array<string, mixed>
     */
    private function verificationAttributes(User $user): array
    {
        return [
            'status_verifikasi' => $user->isPrivileged() ? 'approved' : 'pending',
            'diverifikasi_oleh' => $user->isPrivileged() ? $user->id : null,
            'diverifikasi_pada' => $user->isPrivileged() ? now() : null,
            'catatan_verifikasi' => null,
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function applyVerification(RencanaMitigasi|ProgresMitigasi $subject, User $user, array $data): void
    {
        $subject->update([
            'status_verifikasi' => $data['status_verifikasi'],
            'diverifikasi_oleh' => $user->id,
            'diverifikasi_pada' => now(),
            'catatan_verifikasi' => $data['catatan_verifikasi'] ?? null,
        ]);
    }

    private function deleteEvidence(RencanaMitigasi|ProgresMitigasi $subject): void
    {
        foreach ($subject->semuaBuktiPaths() as $path) {
            Storage::disk('local')->delete($path);
        }

        if ($subject instanceof ProgresMitigasi && $subject->file_bukti) {
            Storage::disk('public')->delete($subject->file_bukti);
        }
    }
}
