<?php

namespace App\Http\Controllers\Caja;

use App\Http\Controllers\Controller;
use App\Models\CajaSesion;
use App\Services\CajaService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class TurnoCajaController extends Controller
{
    public function __construct(
        private readonly CajaService $cajaService
    ) {}

    public function index(): View
    {
        $cajero = Auth::user();
        $turnoAbierto = $this->cajaService->obtenerTurnoAbierto($cajero);

        $historialTurnos = CajaSesion::where('id_cajero', $cajero->id_usuario)
            ->where('estado', 'Cerrado')
            ->orderByDesc('fecha')
            ->orderByDesc('id_sesion')
            ->limit(20)
            ->get();

        return view('caja.turno.index', compact('turnoAbierto', 'historialTurnos'));
    }

    public function abrir(Request $request): RedirectResponse
    {
        $datos = $request->validate([
            'monto_inicial_bob' => ['required', 'numeric', 'min:0', 'max:99999999.99'],
            'monto_inicial_usd' => ['required', 'numeric', 'min:0', 'max:99999999.99'],
        ], [
            'monto_inicial_bob.min' => 'El fondo inicial en BOB no puede ser negativo.',
            'monto_inicial_usd.min' => 'El fondo inicial en USD no puede ser negativo.',
        ]);

        try {
            $sesion = $this->cajaService->abrirTurno(
                Auth::user(),
                (float) $datos['monto_inicial_bob'],
                (float) $datos['monto_inicial_usd']
            );
        } catch (DomainException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()
            ->route('caja.cobros')
            ->with(
                'success',
                "Turno de Caja #{$sesion->id_sesion} abierto a las " . substr($sesion->hora_apertura, 0, 5) . ". Ya puedes procesar cobros."
            );
    }
}
