<?php

namespace App\Http\Middleware;

use App\Models\CajaSesion;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureTurnoCajaAbierto
{
    /**
     * Bloquea el acceso a cobros si el cajero no tiene una sesión de caja abierta (RF-16.2 / CU-16).
     */
    public function handle(Request $request, Closure $next): Response
    {
        $usuario = Auth::user();

        $tieneTurnoAbierto = $usuario && CajaSesion::where('id_cajero', $usuario->id_usuario)
            ->where('estado', 'Abierto')
            ->exists();

        if (! $tieneTurnoAbierto) {
            return redirect()
                ->route('caja.turno')
                ->with('warning', 'Debes abrir un turno de Caja (CU-16) antes de acceder a Cobros o procesar pagos.');
        }

        return $next($request);
    }
}
