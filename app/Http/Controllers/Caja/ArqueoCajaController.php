<?php

namespace App\Http\Controllers\Caja;

use App\Http\Controllers\Controller;
use App\Models\CajaSesion;
use App\Models\CobroPago;
use App\Services\CajaService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class ArqueoCajaController extends Controller
{
    public function __construct(
        private readonly CajaService $cajaService
    ) {}

    public function index(): View
    {
        $cajero = Auth::user();
        $turnoAbierto = $this->cajaService->obtenerTurnoAbierto($cajero);

        $resumen = $turnoAbierto
            ? $this->cajaService->calcularResumenArqueo($turnoAbierto)
            : null;

        $ultimosCierres = CajaSesion::where('id_cajero', $cajero->id_usuario)
            ->where('estado', 'Cerrado')
            ->orderByDesc('id_sesion')
            ->limit(10)
            ->get();

        return view('caja.arqueo.index', compact('turnoAbierto', 'resumen', 'ultimosCierres'));
    }

    public function cerrar(Request $request): RedirectResponse
    {
        $cajero = Auth::user();
        $turnoAbierto = $this->cajaService->obtenerTurnoAbierto($cajero);

        if ($turnoAbierto === null) {
            return redirect()
                ->route('caja.turno')
                ->with('warning', 'No tienes ningún turno abierto para realizar arqueo.');
        }

        $datos = $request->validate([
            'efectivo_declarado_bob' => ['required', 'numeric', 'min:0', 'max:99999999.99'],
            'efectivo_declarado_usd' => ['required', 'numeric', 'min:0', 'max:99999999.99'],
            'justificacion_descuadre' => ['nullable', 'string', 'max:1000'],
        ]);

        try {
            $sesionCerrada = $this->cajaService->cerrarTurno(
                $cajero,
                $turnoAbierto,
                (float) $datos['efectivo_declarado_bob'],
                (float) $datos['efectivo_declarado_usd'],
                $datos['justificacion_descuadre'] ?? null
            );
        } catch (DomainException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()
            ->route('caja.arqueo.reporte', $sesionCerrada->id_sesion)
            ->with('success', "Turno #{$sesionCerrada->id_sesion} arqueado y cerrado correctamente.");
    }

    public function reporte(CajaSesion $sesion): View
    {
        if ($sesion->id_cajero !== Auth::id()) {
            abort(403, 'Solo puedes consultar reportes de tus propias sesiones de caja.');
        }

        $sesion->load('cajero');
        $resumen = $this->cajaService->calcularResumenArqueo($sesion);
        $movimientos = CobroPago::where('id_sesion', $sesion->id_sesion)
            ->orderBy('id_cobro')
            ->get();

        return view('caja.arqueo.reporte', compact('sesion', 'resumen', 'movimientos'));
    }
}
