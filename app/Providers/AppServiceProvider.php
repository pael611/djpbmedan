<?php

namespace App\Providers;

use App\Models\FormulirMitigasi;
use App\Models\PemantauanIru;
use App\Models\PermintaanPersetujuan;
use App\Models\ProgresMitigasi;
use App\Models\RencanaMitigasi;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        if ($this->app->isProduction()) {
            URL::forceScheme('https');
        }

        RateLimiter::for('login', function (Request $request): Limit {
            $username = strtolower(trim((string) $request->input('username')));

            return Limit::perMinute(5)->by($username.'|'.$request->ip());
        });

        // Penghitung antrean persetujuan & validasi di navbar untuk Admin/SKKI maupun Kepala Bidang
        View::composer('layouts.app', function ($view): void {
            $jumlahAntrean = 0;
            $jumlahFormulirMitigasi = 0;

            if (auth()->check()) {
                $user = auth()->user();

                if ($user->isPrivileged()) {
                    if (Schema::hasTable('progres_mitigasi')) {
                        $jumlahAntrean = ProgresMitigasi::where('status_verifikasi', 'pending')->count()
                            + RencanaMitigasi::where('status_verifikasi', 'pending')->count()
                            + PemantauanIru::where('status_verifikasi', 'pending')->count()
                            + PermintaanPersetujuan::where('status', 'pending')->count();
                    }
                    if (Schema::hasTable('formulir_mitigasi')) {
                        $jumlahFormulirMitigasi = FormulirMitigasi::where('status_verifikasi', 'pending')->count();
                        $jumlahAntrean += $jumlahFormulirMitigasi;
                    }
                } elseif ($user->isKepalaBidang() && $user->bidang_id) {
                    $bidangId = (int) $user->bidang_id;

                    if (Schema::hasTable('progres_mitigasi')) {
                        $rencanaIds = RencanaMitigasi::whereHas('risiko', fn ($q) => $q->where('bidang_id', $bidangId))
                            ->pluck('id')
                            ->all();
                        $progresIds = ProgresMitigasi::whereHas('rencana.risiko', fn ($q) => $q->where('bidang_id', $bidangId))
                            ->pluck('id')
                            ->all();

                        $jumlahAntrean = ProgresMitigasi::where('status_verifikasi', 'pending_kabid')
                            ->whereHas('rencana.risiko', fn ($q) => $q->where('bidang_id', $bidangId))
                            ->count()
                            + RencanaMitigasi::where('status_verifikasi', 'pending_kabid')
                                ->whereHas('risiko', fn ($q) => $q->where('bidang_id', $bidangId))
                                ->count()
                            + PermintaanPersetujuan::where('status', 'pending_kabid')
                                ->where(function ($q) use ($rencanaIds, $progresIds): void {
                                    $q->where(function ($rq) use ($rencanaIds): void {
                                        $rq->where('subject_type', 'rencana')->whereIn('subject_id', $rencanaIds ?: [-1]);
                                    })->orWhere(function ($pq) use ($progresIds): void {
                                        $pq->where('subject_type', 'progres')->whereIn('subject_id', $progresIds ?: [-1]);
                                    });
                                })
                                ->count();
                    }

                    if (Schema::hasTable('formulir_mitigasi')) {
                        $jumlahFormulirMitigasi = FormulirMitigasi::where('status_verifikasi', 'pending_kabid')
                            ->whereHas('risiko', fn ($q) => $q->where('bidang_id', $bidangId))
                            ->count();
                        $jumlahAntrean += $jumlahFormulirMitigasi;
                    }
                }
            }

            $view->with('jumlahAntreanPersetujuan', $jumlahAntrean);
            $view->with('jumlahAntreanFormulirMitigasi', $jumlahFormulirMitigasi);
        });
    }
}
