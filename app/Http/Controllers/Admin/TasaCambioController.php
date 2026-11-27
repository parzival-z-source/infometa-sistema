<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\TasaCambioService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class TasaCambioController extends Controller
{
    public function __construct(
        private readonly TasaCambioService $tasaCambioService
    ) {}

    public function index(): View
    {
        $tasaHoy = $this->tasaCambioService->obtenerTasaHoy();
        $tasaVigente = $this->tasaCambioService->obtenerTasaVigente();
        $historial = $this->tasaCambioService->obtenerHistorial();

        return view('admin.tasa-cambio.index', compact(
            'tasaHoy',
            'tasaVigente',
            'historial'
        ));
    }

    public function store(Request $request): RedirectResponse
    {
        $tasaHoy = $this->tasaCambioService->obtenerTasaHoy();

        $reglas = [
            'tasa_usd' => ['required', 'numeric', 'gt:0', 'max:99999999.99'],
            'tasa_usdt' => ['required', 'numeric', 'gt:0', 'max:99999999.99'],
            'plazo_reserva_minutos' => ['required', 'integer', 'gt:0', 'max:10080'],
        ];

        if ($tasaHoy !== null) {
            $reglas['motivo_correccion'] = ['required', 'string', 'min:5', 'max:500'];
        }

        $datos = $request->validate($reglas, [
            'tasa_usd.gt' => 'La tasa USD debe ser mayor a 0.',
            'tasa_usdt.gt' => 'La tasa USDT debe ser mayor a 0.',
            'plazo_reserva_minutos.gt' => 'El plazo de reserva debe ser mayor a 0 minutos.',
            'motivo_correccion.required' => 'La tasa de hoy ya está bloqueada. Debes indicar un motivo de corrección obligatorio (CU-14).',
            'motivo_correccion.min' => 'El motivo de corrección debe tener al menos 5 caracteres.',
        ]);

        $this->tasaCambioService->fijarOActualizarTasa(
            Auth::user(),
            (float) $datos['tasa_usd'],
            (float) $datos['tasa_usdt'],
            (int) $datos['plazo_reserva_minutos'],
            $datos['motivo_correccion'] ?? null
        );

        $mensaje = $tasaHoy !== null
            ? 'Tasa de cambio diaria corregida y bloqueada nuevamente para hoy.'
            : 'Tasa de cambio diaria fijada y bloqueada correctamente para hoy.';

        return redirect()
            ->route('admin.tasa-cambio.index')
            ->with('success', $mensaje);
    }
}
