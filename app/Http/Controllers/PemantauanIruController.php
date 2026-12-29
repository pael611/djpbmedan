<?php

namespace App\Http\Controllers;

use App\Models\IndikatorRisiko;
use App\Models\PemantauanIru;
use App\Models\PeriodeTerkunci;
use App\Models\RiwayatPerubahan;
use Carbon\CarbonImmutable;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\Validation\Validator as ValidatorInstance;

class PemantauanIruController extends Controller
{
    public const MAX_BUKTI_FILES = 5;

    public function store(Request $request, IndikatorRisiko $indikatorRisiko): RedirectResponse
    {
        $risiko = $indikatorRisiko->risiko;
        abort_unless($risiko->bolehDiaksesOleh($request->user()), 403);
        $this->ensureFormulirMitigasiDisetujui($request, $risiko);

        $requireEvidence = ! $request->user()->isAdministrator();
        $data = $this->validatedData($request, $indikatorRisiko, null, $requireEvidence);
        $data['user_id'] = $request->user()->id;

        if ($request->hasFile('bukti_iru')) {
            $storedBukti = $this->storeEvidenceList($request->file('bukti_iru'));
            $data['bukti_path'] = $storedBukti[0] ?? null;
            $data['bukti_paths'] = $storedBukti;
        }

        $user = $request->user();
        $isKabid = $user->canValidateBidang($risiko->bidang_id);

        if ($user->isPrivileged()) {
            $data['status_verifikasi'] = 'approved';
            $data['diverifikasi_oleh'] = $user->id;
            $data['diverifikasi_pada'] = now();
        } elseif ($isKabid) {
            $data['status_verifikasi'] = 'pending';
            $data['disetujui_kabid_oleh'] = $user->id;
            $data['disetujui_kabid_pada'] = now();
        } else {
            $data['status_verifikasi'] = 'pending_kabid';
        }

        unset($data['bulan'], $data['triwulan'], $data['tahun'], $data['bukti_iru']);
        $createdIru = $indikatorRisiko->pemantauanIru()->create($data);

        RiwayatPerubahan::catat(
            modelType: 'pemantauan_iru',
            modelId: $createdIru->id,
            aksi: 'created',
            risikoId: $risiko->id,
            ringkasan: "Pelaporan Nilai Aktual IRU ({$indikatorRisiko->nama_indikator})",
            dataSesudah: $createdIru->only(['tanggal_pengukuran', 'nilai_aktual', 'status_verifikasi']),
            dilakukanOleh: $user->id
        );

        return back()->with('success', match (true) {
            $user->isPrivileged() => 'Nilai aktual IRU berhasil dicatat dan disetujui.',
            $isKabid => 'Nilai aktual IRU berhasil dikirim dan diteruskan ke Admin untuk final approval.',
            default => 'Nilai aktual IRU berhasil dikirim dan menunggu validasi Kepala Bidang.',
        });
    }

    public function update(Request $request, PemantauanIru $pemantauanIru): RedirectResponse
    {
        $indikatorRisiko = $pemantauanIru->indikatorRisiko;
        abort_unless($indikatorRisiko->risiko->bolehDiaksesOleh($request->user()), 403);
        $this->ensureFormulirMitigasiDisetujui($request, $indikatorRisiko->risiko);

        $requireEvidence = ! $request->user()->isAdministrator() && $pemantauanIru->semuaBuktiPaths() === [];
        $data = $this->validatedData($request, $indikatorRisiko, $pemantauanIru, $requireEvidence);
        unset($data['bulan'], $data['triwulan'], $data['tahun']);

        if ($request->hasFile('bukti_iru')) {
            $storedBukti = $this->storeEvidenceList($request->file('bukti_iru'));
            $data['bukti_path'] = $storedBukti[0] ?? null;
            $data['bukti_paths'] = $storedBukti;
        }
        unset($data['bukti_iru']);

        if ($request->user()->isPrivileged()) {
            $sebelum = $pemantauanIru->only(['tanggal_pengukuran', 'nilai_aktual', 'catatan', 'catatan_evaluasi', 'status_verifikasi']);
            $buktiLama = $pemantauanIru->semuaBuktiPaths();
            $pemantauanIru->update($data);

            RiwayatPerubahan::catat(
                modelType: 'pemantauan_iru',
                modelId: $pemantauanIru->id,
                aksi: 'edited',
                risikoId: $indikatorRisiko->risiko_id,
                ringkasan: "Perubahan Nilai Aktual IRU ({$indikatorRisiko->nama_indikator})",
                dataSebelum: $sebelum,
                dataSesudah: $pemantauanIru->only(['tanggal_pengukuran', 'nilai_aktual', 'catatan', 'catatan_evaluasi', 'status_verifikasi']),
                dilakukanOleh: $request->user()->id
            );

            if (isset($data['bukti_paths'])) {
                foreach (array_diff($buktiLama, $data['bukti_paths']) as $oldPath) {
                    Storage::disk('local')->delete($oldPath);
                }
            }

            return back()->with('success', 'Nilai aktual IRU diperbarui.');
        }

        $this->requestChange($request, $pemantauanIru, 'pengukuran', 'update', $data);

        return back()->with('success', 'Perubahan nilai aktual IRU diajukan untuk persetujuan Admin atau SKKI.');
    }

    /** Validasi berjenjang (Kepala Bidang/Plt -> Admin/SKKI) laporan nilai aktual IRU dari bidang. */
    public function verify(Request $request, PemantauanIru $pemantauanIru): RedirectResponse
    {
        $user = $request->user();
        $pemantauanIru->loadMissing('indikatorRisiko.risiko');
        $bolehKabid = $user->canValidateBidang($pemantauanIru->indikatorRisiko?->risiko?->bidang_id);

        abort_unless($user->canApproveRiskSubstantive() || $bolehKabid, 403);
        abort_if(
            $pemantauanIru->user_id !== null && (int) $pemantauanIru->user_id === (int) $user->id,
            403,
            'Anda tidak dapat memvalidasi laporan IRU yang Anda ajukan sendiri.'
        );

        $data = $request->validate([
            'status_verifikasi' => ['required', Rule::in(['approved', 'rejected'])],
            'catatan_verifikasi' => ['required_if:status_verifikasi,rejected', 'nullable', 'string', 'max:2000'],
        ], [
            'catatan_verifikasi.required_if' => 'Alasan penolakan wajib diisi saat menolak laporan IRU.',
        ]);

        // Tahap 1: Validasi Kepala Bidang / Plt aktif (pending_kabid -> pending atau rejected)
        if ($bolehKabid && ! $user->canApproveRiskSubstantive()) {
            $pesan = DB::transaction(function () use ($pemantauanIru, $user, $data): string {
                $locked = PemantauanIru::query()
                    ->with('indikatorRisiko')
                    ->lockForUpdate()
                    ->findOrFail($pemantauanIru->id);

                abort_if(
                    $locked->user_id !== null && (int) $locked->user_id === (int) $user->id,
                    403,
                    'Anda tidak dapat memvalidasi laporan IRU yang Anda ajukan sendiri.'
                );
                abort_unless(
                    $locked->status_verifikasi === 'pending_kabid',
                    422,
                    'Hanya laporan IRU yang menunggu validasi Kepala Bidang yang dapat diproses.'
                );

                $sebelum = $locked->only(['tanggal_pengukuran', 'nilai_aktual', 'status_verifikasi']);

                if ($data['status_verifikasi'] === 'approved') {
                    $locked->update([
                        'status_verifikasi' => 'pending',
                        'disetujui_kabid_oleh' => $user->id,
                        'disetujui_kabid_pada' => now(),
                        'catatan_kabid' => null,
                        'catatan_verifikasi' => null,
                    ]);

                    RiwayatPerubahan::catat(
                        modelType: 'pemantauan_iru',
                        modelId: $locked->id,
                        aksi: 'kabid_approved',
                        risikoId: $locked->indikatorRisiko->risiko_id,
                        ringkasan: "Validasi Kepala Bidang: Laporan Aktual IRU ({$locked->indikatorRisiko->nama_indikator}) diteruskan ke Admin",
                        dataSebelum: $sebelum,
                        dataSesudah: $locked->only(['tanggal_pengukuran', 'nilai_aktual', 'status_verifikasi']),
                        dilakukanOleh: $user->id
                    );

                    return 'Laporan nilai aktual IRU divalidasi Kepala Bidang dan diteruskan ke Admin untuk final approval.';
                }

                $catatan = trim((string) ($data['catatan_verifikasi'] ?? ''));
                $locked->update([
                    'status_verifikasi' => 'rejected',
                    'diverifikasi_oleh' => $user->id,
                    'diverifikasi_pada' => now(),
                    'catatan_verifikasi' => $catatan,
                    'catatan_kabid' => $catatan,
                ]);

                RiwayatPerubahan::catat(
                    modelType: 'pemantauan_iru',
                    modelId: $locked->id,
                    aksi: 'kabid_rejected',
                    risikoId: $locked->indikatorRisiko->risiko_id,
                    ringkasan: "Penolakan Kepala Bidang: Laporan Aktual IRU ({$locked->indikatorRisiko->nama_indikator})",
                    dataSebelum: $sebelum,
                    alasan: $catatan,
                    dilakukanOleh: $user->id
                );

                return 'Laporan nilai aktual IRU ditolak Kepala Bidang beserta alasan penolakan.';
            });

            return back()->with('success', $pesan);
        }

        // Tahap 2: Final Approval Admin / SKKI (wajib sudah lolos validasi Kepala Bidang)
        $pesan = DB::transaction(function () use ($pemantauanIru, $user, $data): string {
            $locked = PemantauanIru::query()
                ->with('indikatorRisiko')
                ->lockForUpdate()
                ->findOrFail($pemantauanIru->id);

            abort_if(
                $locked->user_id !== null && (int) $locked->user_id === (int) $user->id,
                403,
                'Anda tidak dapat memvalidasi laporan IRU yang Anda ajukan sendiri.'
            );
            abort_unless(
                $locked->status_verifikasi === 'pending',
                422,
                'Laporan IRU harus divalidasi Kepala Bidang terlebih dahulu sebelum final approval Admin.'
            );

            $sebelum = $locked->only(['tanggal_pengukuran', 'nilai_aktual', 'status_verifikasi']);
            $locked->update([
                'status_verifikasi' => $data['status_verifikasi'],
                'diverifikasi_oleh' => $user->id,
                'diverifikasi_pada' => now(),
                'catatan_verifikasi' => $data['catatan_verifikasi'] ?? null,
            ]);

            if ($data['status_verifikasi'] === 'rejected') {
                RiwayatPerubahan::catat(
                    modelType: 'pemantauan_iru',
                    modelId: $locked->id,
                    aksi: 'rejected',
                    risikoId: $locked->indikatorRisiko->risiko_id,
                    ringkasan: "Penolakan Laporan Aktual IRU ({$locked->indikatorRisiko->nama_indikator})",
                    dataSebelum: $sebelum,
                    alasan: $data['catatan_verifikasi'] ?? null,
                    dilakukanOleh: $user->id
                );
            } elseif ($data['status_verifikasi'] === 'approved') {
                RiwayatPerubahan::catat(
                    modelType: 'pemantauan_iru',
                    modelId: $locked->id,
                    aksi: 'approved',
                    risikoId: $locked->indikatorRisiko->risiko_id,
                    ringkasan: "Persetujuan Final Admin: Laporan Aktual IRU ({$locked->indikatorRisiko->nama_indikator})",
                    dataSebelum: $sebelum,
                    dataSesudah: $locked->only(['tanggal_pengukuran', 'nilai_aktual', 'status_verifikasi']),
                    dilakukanOleh: $user->id
                );
            }

            return $data['status_verifikasi'] === 'approved'
                ? 'Laporan nilai aktual IRU disetujui (final).'
                : 'Laporan nilai aktual IRU ditolak beserta alasan penolakan.';
        });

        return back()->with('success', $pesan);
    }

    /** PIC memperbaiki dan mengajukan ulang laporan nilai aktual IRU yang ditolak. */
    public function resubmit(Request $request, PemantauanIru $pemantauanIru): RedirectResponse
    {
        $indikatorRisiko = $pemantauanIru->indikatorRisiko;
        abort_unless($indikatorRisiko->risiko->bolehDiaksesOleh($request->user()), 403);
        $this->ensureFormulirMitigasiDisetujui($request, $indikatorRisiko->risiko);
        abort_unless($pemantauanIru->status_verifikasi === 'rejected', 422, 'Hanya laporan IRU yang ditolak yang dapat diajukan ulang.');

        $data = $this->validatedData($request, $indikatorRisiko, $pemantauanIru, false);
        unset($data['bulan'], $data['triwulan'], $data['tahun'], $data['bukti_iru']);

        $sebelum = $pemantauanIru->only(['tanggal_pengukuran', 'nilai_aktual', 'catatan', 'catatan_evaluasi', 'status_verifikasi', 'catatan_verifikasi']);
        $alasanSebelumnya = $pemantauanIru->catatan_verifikasi;
        $buktiLama = $pemantauanIru->semuaBuktiPaths();

        if ($request->hasFile('bukti_iru')) {
            $storedBukti = $this->storeEvidenceList($request->file('bukti_iru'));
            $data['bukti_path'] = $storedBukti[0] ?? null;
            $data['bukti_paths'] = $storedBukti;
        }

        $data['status_verifikasi'] = $request->user()->canValidateBidang($indikatorRisiko->risiko->bidang_id)
            ? 'pending'
            : 'pending_kabid';
        $data['diverifikasi_oleh'] = null;
        $data['diverifikasi_pada'] = null;
        $data['catatan_verifikasi'] = null;
        $pemantauanIru->update($data);

        RiwayatPerubahan::catat(
            modelType: 'pemantauan_iru',
            modelId: $pemantauanIru->id,
            aksi: 'resubmitted',
            risikoId: $indikatorRisiko->risiko_id,
            ringkasan: "Pengajuan ulang Laporan Aktual IRU ({$indikatorRisiko->nama_indikator})",
            dataSebelum: $sebelum,
            dataSesudah: $pemantauanIru->only(['tanggal_pengukuran', 'nilai_aktual', 'catatan', 'catatan_evaluasi', 'status_verifikasi']),
            alasan: $alasanSebelumnya,
            dilakukanOleh: $request->user()->id
        );

        if (isset($data['bukti_paths'])) {
            foreach (array_diff($buktiLama, $data['bukti_paths']) as $oldPath) {
                Storage::disk('local')->delete($oldPath);
            }
        }

        return back()->with('success', 'Perbaikan laporan aktual IRU berhasil diajukan ulang untuk validasi.');
    }

    public function destroy(Request $request, PemantauanIru $pemantauanIru): RedirectResponse
    {
        abort_unless(
            $pemantauanIru->indikatorRisiko->risiko->bolehDiaksesOleh($request->user()),
            403
        );

        if (! $request->user()->isPrivileged()) {
            $this->requestChange($request, $pemantauanIru, 'pengukuran', 'delete');

            return back()->with('success', 'Penghapusan nilai aktual diajukan untuk persetujuan Admin atau SKKI.');
        }

        $snapshot = $pemantauanIru->toArray();
        $risikoId = $pemantauanIru->indikatorRisiko->risiko_id;
        $namaIru = $pemantauanIru->indikatorRisiko->nama_indikator;
        $id = $pemantauanIru->id;
        $buktiPath = $pemantauanIru->bukti_path;

        $pemantauanIru->delete();

        RiwayatPerubahan::catat(
            modelType: 'pemantauan_iru',
            modelId: $id,
            aksi: 'deleted',
            risikoId: $risikoId,
            ringkasan: "Penghapusan Nilai Aktual IRU ({$namaIru})",
            dataSebelum: $snapshot,
            dilakukanOleh: $request->user()->id
        );

        if ($buktiPath) {
            Storage::disk('local')->delete($buktiPath);
        }

        return back()->with('success', 'Nilai aktual IRU dihapus.');
    }

    public function evidence(Request $request, PemantauanIru $pemantauanIru)
    {
        abort_unless(
            $pemantauanIru->indikatorRisiko->risiko->bolehDiaksesOleh($request->user()),
            403
        );

        $paths = $pemantauanIru->semuaBuktiPaths();
        $index = max(0, (int) $request->query('index', 0));
        $target = $paths[$index] ?? null;
        abort_unless($target && Storage::disk('local')->exists($target), 404);

        /** @var FilesystemAdapter $disk */
        $disk = Storage::disk('local');

        return $disk->download($target);
    }

    private function ensureFormulirMitigasiDisetujui(Request $request, \App\Models\Risiko $risiko): void
    {
        if (! $request->user()->isPrivileged() && ! $risiko->formulirMitigasiDisetujui()) {
            $status = $risiko->statusFormulirMitigasiLabel();

            throw ValidationException::withMessages([
                'formulir_mitigasi' => "Pengisian nilai aktual IRU belum dapat dilakukan karena Formulir Mitigasi Risiko untuk kejadian ini berstatus: {$status}. Lengkapi Formulir Mitigasi dan tunggu persetujuan Admin terlebih dahulu.",
            ]);
        }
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
            $path = $file->store('bukti-iru', 'local');
            if (is_string($path)) {
                $paths[] = $path;
            }
        }

        return $paths;
    }

    /**
     * @return array<string, mixed>
     */
    private function validatedData(
        Request $request,
        IndikatorRisiko $indikatorRisiko,
        ?PemantauanIru $pemantauanIru = null,
        bool $requireEvidence = false
    ): array {
        $uniqueDate = Rule::unique('pemantauan_iru')
            ->where(fn ($query) => $query->where('indikator_risiko_id', $indikatorRisiko->id));

        if ($pemantauanIru) {
            $uniqueDate->ignore($pemantauanIru->id);
        }

        $validator = Validator::make($request->all(), [
            'bulan' => ['nullable', 'integer', 'between:1,12'],
            'triwulan' => ['nullable', 'integer', 'between:1,4'],
            'tahun' => ['required', 'integer', 'between:2020,2100'],
            'tanggal_pengukuran' => [
                'required',
                'date',
                'before_or_equal:today',
                $uniqueDate,
            ],
            'nilai_aktual' => [
                'required',
                'decimal:0,4',
                'between:-99999999999999.9999,99999999999999.9999',
            ],
            'catatan' => ['nullable', 'string'],
            'jenis_pegawai_perbaikan' => ['nullable', 'string', 'max:150'],
            'jumlah_pegawai_perbaikan' => ['nullable', 'integer', 'between:1,65535'],
            'catatan_evaluasi' => ['nullable', 'string'],
            ...(is_array($request->file('bukti_iru')) ? [
                'bukti_iru' => [
                    Rule::requiredIf($requireEvidence),
                    'nullable',
                    'array',
                    'max:' . self::MAX_BUKTI_FILES,
                ],
                'bukti_iru.*' => [
                    'required',
                    'file',
                    'mimes:pdf,jpg,jpeg,png,doc,docx,xls,xlsx',
                    'max:10240',
                ],
            ] : [
                'bukti_iru' => [
                    Rule::requiredIf($requireEvidence),
                    'nullable',
                    'file',
                    'mimes:pdf,jpg,jpeg,png,doc,docx,xls,xlsx',
                    'max:10240',
                ],
            ]),
        ]);

        $validator->after(function (ValidatorInstance $validator) use ($request): void {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $date = CarbonImmutable::parse($request->input('tanggal_pengukuran'));
            $year = (int) $request->input('tahun');

            if ($request->filled('bulan')) {
                $month = (int) $request->input('bulan');
                if ($date->month !== $month || $date->year !== $year) {
                    $validator->errors()->add(
                        'tanggal_pengukuran',
                        'Tanggal pengukuran harus berada pada bulan dan tahun yang dipilih.'
                    );
                }

                if (! $request->user()->isPrivileged() && PeriodeTerkunci::isTerkunci($date->year, $date->month)) {
                    $namaBulan = DashboardController::DAFTAR_BULAN[$date->month] ?? (string) $date->month;
                    $validator->errors()->add(
                        'tanggal_pengukuran',
                        "Periode {$namaBulan} {$date->year} sudah dikunci oleh Admin setelah Rapat UPR."
                    );
                }

                return;
            }

            if ($request->filled('triwulan')) {
                $quarter = (int) $request->input('triwulan');
                if ($date->quarter !== $quarter || $date->year !== $year) {
                    $validator->errors()->add(
                        'tanggal_pengukuran',
                        'Tanggal pengukuran harus berada pada triwulan dan tahun yang dipilih.'
                    );
                }
            }

            if (! $request->user()->isPrivileged() && PeriodeTerkunci::isTerkunci($date->year, $date->month)) {
                $namaBulan = DashboardController::DAFTAR_BULAN[$date->month] ?? (string) $date->month;
                $validator->errors()->add(
                    'tanggal_pengukuran',
                    "Periode {$namaBulan} {$date->year} sudah dikunci oleh Admin setelah Rapat UPR."
                );
            }
        });

        return $validator->validate();
    }
}
