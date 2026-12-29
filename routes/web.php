<?php

use App\Http\Controllers\AdendumPiagamController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DelegasiKabidController;
use App\Http\Controllers\EvaluasiBulananController;
use App\Http\Controllers\ExportController;
use App\Http\Controllers\FormulirMitigasiController;
use App\Http\Controllers\ImportProfilRisikoController;
use App\Http\Controllers\IndikatorRisikoController;
use App\Http\Controllers\KejadianLedController;
use App\Http\Controllers\MitigasiController;
use App\Http\Controllers\PemantauanIruController;
use App\Http\Controllers\PenetapanRisikoController;
use App\Http\Controllers\PeriodeTerkunciController;
use App\Http\Controllers\PermintaanPersetujuanController;
use App\Http\Controllers\RekomendasiRisikoController;
use App\Http\Controllers\RisikoController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [LoginController::class, 'login'])->middleware('throttle:login');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [LoginController::class, 'logout'])->name('logout');
    Route::get('/', [DashboardController::class, 'home'])->name('home');
    Route::get('/persetujuan-perubahan', [PermintaanPersetujuanController::class, 'index'])
        ->name('persetujuan.index');
    Route::post('/persetujuan-perubahan/{permintaanPersetujuan}/approve', [PermintaanPersetujuanController::class, 'approve'])
        ->name('persetujuan.approve');
    Route::post('/persetujuan-perubahan/{permintaanPersetujuan}/reject', [PermintaanPersetujuanController::class, 'reject'])
        ->name('persetujuan.reject');
    Route::post('/persetujuan-perubahan/batch-verify', [PermintaanPersetujuanController::class, 'batchVerify'])
        ->name('persetujuan.batch-verify');
    Route::get('/persetujuan-perubahan/{permintaanPersetujuan}/bukti', [PermintaanPersetujuanController::class, 'evidence'])
        ->name('persetujuan.evidence');

    // Delegasi Plt Kepala Bidang (pengelola sistem)
    Route::get('/delegasi-kabid', [DelegasiKabidController::class, 'index'])
        ->middleware('role.dashboard')->name('delegasi-kabid.index');
    Route::post('/delegasi-kabid', [DelegasiKabidController::class, 'store'])
        ->middleware('role.dashboard')->name('delegasi-kabid.store');
    Route::post('/delegasi-kabid/{delegasiKabid}/nonaktifkan', [DelegasiKabidController::class, 'deactivate'])
        ->middleware('role.dashboard')->name('delegasi-kabid.deactivate');

    // Dashboard Master: hanya ADMIN & SKKI (alias middleware: role.dashboard)
    Route::get('/dashboard', [DashboardController::class, 'index'])
        ->middleware('role.dashboard')->name('dashboard.index');
    Route::put('/dashboard/nilai-awal', [DashboardController::class, 'updateNilaiAwal'])
        ->middleware('role.dashboard')->name('dashboard.nilai-awal.update');
    Route::get('/dashboard/export-pptx', [ExportController::class, 'exportRapatUprPptx'])
        ->middleware('role.dashboard')->name('dashboard.export-pptx');

    // Dashboard per bidang
    Route::get('/dashboard/bidang', [DashboardController::class, 'bidang'])->name('dashboard.bidang');

    // Penguncian Periode Bulanan (Lock/Unlock setelah Rapat UPR — khusus Admin)
    Route::post('/periode/kunci-toggle', [PeriodeTerkunciController::class, 'toggle'])
        ->middleware('role.dashboard')->name('periode.lock.toggle');

    // Penilaian Besaran Risiko Bulanan (Rapat UPR -> otomatis mengisi kolom Q1..Q4 & Matriks)
    Route::get('/risiko/evaluasi-bulanan', [EvaluasiBulananController::class, 'index'])
        ->middleware('role.dashboard')->name('risiko.evaluasi-bulanan');
    Route::post('/risiko/evaluasi-bulanan', [EvaluasiBulananController::class, 'store'])
        ->middleware('role.dashboard')->name('risiko.evaluasi-bulanan.store');

    // Impor Otomatis Dokumen PDF Profil dan Peta Risiko (INCRIMA) — khusus Admin
    Route::get('/risiko/import-profil', [ImportProfilRisikoController::class, 'index'])
        ->middleware('role.dashboard')->name('risiko.import-profil');
    Route::post('/risiko/import-profil/preview', [ImportProfilRisikoController::class, 'preview'])
        ->middleware('role.dashboard')->name('risiko.import-profil.preview');
    Route::post('/risiko/import-profil/store', [ImportProfilRisikoController::class, 'store'])
        ->middleware('role.dashboard')->name('risiko.import-profil.store');

    // Penetapan Kejadian Risiko Berlaku Tahunan & Assign Bidang (Aksi 2 Admin)
    Route::get('/risiko/penetapan', [PenetapanRisikoController::class, 'index'])
        ->middleware('role.dashboard')->name('risiko.penetapan');
    Route::post('/risiko/penetapan/terapkan', [PenetapanRisikoController::class, 'applyFromPrevious'])
        ->middleware('role.dashboard')->name('risiko.penetapan.apply');
    Route::put('/risiko/{risiko}/assign', [PenetapanRisikoController::class, 'updateAssignment'])
        ->middleware('role.dashboard')->name('risiko.penetapan.assign');

    // Adendum Piagam Manajemen Risiko (KMK-105 — khusus Admin/SKKI)
    Route::get('/risiko/adendum', [AdendumPiagamController::class, 'index'])
        ->middleware('role.dashboard')->name('risiko.adendum.index');
    Route::post('/risiko/adendum', [AdendumPiagamController::class, 'store'])
        ->middleware('role.dashboard')->name('risiko.adendum.store');
    Route::get('/risiko/adendum/{adendum}/pdf', [AdendumPiagamController::class, 'exportPdf'])
        ->middleware('role.dashboard')->name('risiko.adendum.pdf');
    Route::get('/risiko/adendum/{adendum}/edit', [AdendumPiagamController::class, 'edit'])
        ->middleware('role.dashboard')->name('risiko.adendum.edit');
    Route::put('/risiko/adendum/{adendum}', [AdendumPiagamController::class, 'update'])
        ->middleware('role.dashboard')->name('risiko.adendum.update');
    Route::delete('/risiko/adendum/{adendum}', [AdendumPiagamController::class, 'destroy'])
        ->middleware('role.dashboard')->name('risiko.adendum.destroy');

    // Formulir Mitigasi Risiko (Diisi tiap bidang & Admin, Cross-Check Admin, Export PDF)
    Route::get('/formulir-mitigasi', [FormulirMitigasiController::class, 'index'])
        ->name('formulir-mitigasi.index');
    Route::get('/formulir-mitigasi/export-pdf', [FormulirMitigasiController::class, 'exportPdf'])
        ->name('formulir-mitigasi.export-pdf');
    Route::post('/formulir-mitigasi/{risiko}', [FormulirMitigasiController::class, 'upsert'])
        ->name('formulir-mitigasi.upsert');
    Route::post('/formulir-mitigasi/{formulirMitigasi}/verifikasi', [FormulirMitigasiController::class, 'verify'])
        ->name('formulir-mitigasi.verify');

    // Manajemen risiko & ekspor PDF
    Route::get('/risiko/laporan', [RisikoController::class, 'laporan'])->name('risiko.laporan');
    Route::get('/risiko/laporan/pdf', [ExportController::class, 'exportRisikoPdf'])
        ->name('risiko.export-pdf');
    Route::get('/risiko/profil/pdf', [ExportController::class, 'exportProfilRisikoPdf'])
        ->name('risiko.export-profil-pdf');
    Route::get('/risiko/manual-iru/pdf', [ExportController::class, 'exportManualIruByKejadianPdf'])
        ->name('risiko.manual-iru-pdf');
    Route::resource('risiko', RisikoController::class)->parameters(['risiko' => 'risiko']);

    // Mitigasi
    Route::post('/risiko/{risiko}/rencana', [MitigasiController::class, 'storeRencana'])->name('rencana.store');
    Route::put('/rencana/{rencana}', [MitigasiController::class, 'updateRencana'])->name('rencana.update');
    Route::put('/rencana/{rencana}/ajukan-ulang', [MitigasiController::class, 'resubmitRencana'])->name('rencana.resubmit');
    Route::delete('/rencana/{rencana}', [MitigasiController::class, 'destroyRencana'])->name('rencana.destroy');
    Route::get('/rencana/{rencana}/bukti', [MitigasiController::class, 'evidenceRencana'])->name('rencana.evidence');
    Route::post('/rencana/{rencana}/verifikasi', [MitigasiController::class, 'verifyRencana'])->name('rencana.verify');
    Route::post('/rencana/{rencana}/progres', [MitigasiController::class, 'storeProgres'])->name('progres.store');
    Route::post('/risiko/{risiko}/progres-batch', [MitigasiController::class, 'storeProgresBatch'])->name('progres.store-batch');
    Route::put('/progres/{progres}', [MitigasiController::class, 'updateProgres'])->name('progres.update');
    Route::put('/progres/{progres}/ajukan-ulang', [MitigasiController::class, 'resubmitProgres'])->name('progres.resubmit');
    Route::delete('/progres/{progres}', [MitigasiController::class, 'destroyProgres'])->name('progres.destroy');
    Route::get('/progres/{progres}/bukti', [MitigasiController::class, 'evidenceProgres'])->name('progres.evidence');
    Route::post('/progres/{progres}/verifikasi', [MitigasiController::class, 'verifyProgres'])->name('progres.verify');

    // Rekomendasi
    Route::post('/risiko/{risiko}/rekomendasi', [RekomendasiRisikoController::class, 'store'])
        ->name('rekomendasi.store');
    Route::put('/rekomendasi-risiko/{rekomendasiRisiko}', [RekomendasiRisikoController::class, 'update'])
        ->name('rekomendasi.update');
    Route::delete('/rekomendasi-risiko/{rekomendasiRisiko}', [RekomendasiRisikoController::class, 'destroy'])
        ->name('rekomendasi.destroy');

    // Indikator & Pemantauan IRU
    Route::post('/risiko/{risiko}/indikator-iru', [IndikatorRisikoController::class, 'store'])
        ->name('indikator-iru.store');
    Route::put('/indikator-iru/{indikatorRisiko}', [IndikatorRisikoController::class, 'update'])
        ->name('indikator-iru.update');
    Route::delete('/indikator-iru/{indikatorRisiko}', [IndikatorRisikoController::class, 'destroy'])
        ->name('indikator-iru.destroy');
    Route::get('/indikator-iru/{indikatorRisiko}/manual-pdf', [ExportController::class, 'exportManualIruPdf'])
        ->name('indikator-iru.manual-pdf');
    Route::post('/indikator-iru/{indikatorRisiko}/pemantauan', [PemantauanIruController::class, 'store'])
        ->name('pemantauan-iru.store');
    Route::put('/pemantauan-iru/{pemantauanIru}', [PemantauanIruController::class, 'update'])
        ->name('pemantauan-iru.update');
    Route::put('/pemantauan-iru/{pemantauanIru}/ajukan-ulang', [PemantauanIruController::class, 'resubmit'])
        ->name('pemantauan-iru.resubmit');
    Route::post('/pemantauan-iru/{pemantauanIru}/verifikasi', [PemantauanIruController::class, 'verify'])
        ->name('pemantauan-iru.verify');
    Route::delete('/pemantauan-iru/{pemantauanIru}', [PemantauanIruController::class, 'destroy'])
        ->name('pemantauan-iru.destroy');
    Route::get('/pemantauan-iru/{pemantauanIru}/bukti', [PemantauanIruController::class, 'evidence'])
        ->name('pemantauan-iru.evidence');

    // Loss Event Database (LED)
    Route::post('/risiko/{risiko}/led', [KejadianLedController::class, 'store'])
        ->name('kejadian-led.store');
    Route::put('/kejadian-led/{kejadianLed}', [KejadianLedController::class, 'update'])
        ->name('kejadian-led.update');
    Route::delete('/kejadian-led/{kejadianLed}', [KejadianLedController::class, 'destroy'])
        ->name('kejadian-led.destroy');
    Route::post('/kejadian-led/{kejadianLed}/verifikasi', [KejadianLedController::class, 'verify'])
        ->name('kejadian-led.verify');
    Route::get('/kejadian-led/{kejadianLed}/bukti', [KejadianLedController::class, 'evidence'])
        ->name('kejadian-led.evidence');
    Route::put('/kejadian-led/{kejadianLed}/report', [KejadianLedController::class, 'report'])
        ->name('kejadian-led.report');
});
