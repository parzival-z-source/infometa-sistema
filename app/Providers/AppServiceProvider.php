<?php

namespace App\Providers;

use App\Models\AutorizacionExcepcional;
use App\Models\CajaSesion;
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
            $cajaTurnoAbierto = false;

            if (Auth::check()) {
                $rolActual = Auth::user()?->rol?->nombre;
                if ($rolActual === 'Administrador') {
                    $autPendientesCount = AutorizacionExcepcional::where('estado', 'Pendiente')->count();
                } elseif ($rolActual === 'Cajero') {
                    $cajaTurnoAbierto = CajaSesion::where('id_cajero', Auth::id())
                        ->where('estado', 'Abierto')
                        ->exists();
                }
            }

            $view->with([
                'topbarTasaVigente' => $tasaVigente,
                'sidebarAutPendientesCount' => $autPendientesCount,
                'sidebarCajaTurnoAbierto' => $cajaTurnoAbierto,
            ]);
        });
    }
}
