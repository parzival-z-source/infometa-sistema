<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class CheckRole
{
    /**
     * Valida que el usuario autenticado esté activo y pertenezca al rol único permitido (RN-06).
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $usuario = Auth::user();

        if (! $usuario) {
            return redirect()->route('login');
        }

        if ($usuario->estado !== 'Activo') {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()
                ->route('login')
                ->withErrors(['correo' => 'Tu cuenta se encuentra inactiva o bloqueada. Contacta al Administrador.']);
        }

        $rolActual = $usuario->rol?->nombre;

        if (! $rolActual || ! in_array($rolActual, $roles, true)) {
            abort(403, 'Acceso denegado. Tu rol actual no tiene permisos para este módulo.');
        }

        return $next($request);
    }
}
