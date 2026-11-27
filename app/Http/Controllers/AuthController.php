<?php

namespace App\Http\Controllers;

use App\Models\Usuario;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function showLogin(): View|RedirectResponse
    {
        if (Auth::check()) {
            return redirect()->to($this->dashboardUrlPara(Auth::user()));
        }

        return view('auth.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $credenciales = $request->validate([
            'correo' => ['required', 'email'],
            'password' => ['required', 'string'],
        ], [
            'correo.required' => 'Ingresa tu correo institucional.',
            'correo.email' => 'Ingresa un correo electrónico válido.',
            'password.required' => 'Ingresa tu contraseña.',
        ]);

        $usuario = Usuario::with('rol')
            ->where('correo', $credenciales['correo'])
            ->first();

        if (! $usuario || ! Hash::check($credenciales['password'], $usuario->password_hash)) {
            return back()
                ->withInput($request->only('correo'))
                ->withErrors(['correo' => 'Credenciales incorrectas. Verifica tu correo y contraseña.']);
        }

        if ($usuario->estado !== 'Activo') {
            return back()
                ->withInput($request->only('correo'))
                ->withErrors(['correo' => 'Tu cuenta se encuentra inactiva o bloqueada. Contacta al Administrador.']);
        }

        Auth::login($usuario, $request->boolean('remember'));
        $request->session()->regenerate();

        $usuario->forceFill(['ultimo_acceso' => now()])->save();

        return redirect()->intended($this->dashboardUrlPara($usuario));
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('status', 'Sesión cerrada correctamente.');
    }

    public function dashboardUrlPara(Usuario $usuario): string
    {
        $usuario->loadMissing('rol');

        return match ($usuario->rol?->nombre) {
            'Administrador' => route('admin.dashboard'),
            'Asesor de Ventas' => route('preventa.dashboard'),
            'Cajero' => route('caja.dashboard'),
            'Técnico de Ensamblaje' => route('taller.dashboard'),
            default => route('login'),
        };
    }
}
