<?php

namespace App\Providers;

use App\Models\FormulirMitigasi;
use App\Models\KejadianLed;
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

        // Penghitung antrean persetujuan & validasi di navbar untuk Admin / SKKI
        View::composer('layouts.app', function ($view): void {
            $jumlahAntrean = 0;

            if (auth()->check() && auth()->user()->isPrivileged() && Schema::hasTable('progres_mitigasi')) {
                $jumlahAntrean = ProgresMitigasi::where('status_verifikasi', 'pending')->count()
                    + PemantauanIru::where('status_verifikasi', 'pending')->count()
                    + PermintaanPersetujuan::where('status', 'pending')->count();
            }

            $jumlahFormulirMitigasi = 0;
            if (auth()->check() && auth()->user()->isPrivileged() && Schema::hasTable('formulir_mitigasi')) {
                $jumlahFormulirMitigasi = FormulirMitigasi::where('status_verifikasi', 'pending')->count();
            }

            $view->with('jumlahAntreanPersetujuan', $jumlahAntrean);
            $view->with('jumlahAntreanFormulirMitigasi', $jumlahFormulirMitigasi);
        });
    }
}
