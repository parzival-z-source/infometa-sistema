<?php

namespace App\Providers;

use App\Models\AutorizacionExcepcional;
use App\Services\TasaCambioService;
use Illuminate\Support\Facades\Auth;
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
        View::composer('layouts.app', function ($view): void {
            $tasaVigente = app(TasaCambioService::class)->obtenerTasaVigente();
            $autPendientesCount = 0;

            if (Auth::check() && Auth::user()?->rol?->nombre === 'Administrador') {
                $autPendientesCount = AutorizacionExcepcional::where('estado', 'Pendiente')->count();
            }

            $view->with([
                'topbarTasaVigente' => $tasaVigente,
                'sidebarAutPendientesCount' => $autPendientesCount,
            ]);
        });
    }
}
