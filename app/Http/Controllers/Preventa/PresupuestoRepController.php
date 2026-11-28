<?php

namespace App\Http\Controllers\Preventa;

use App\Http\Controllers\Controller;
use App\Models\PresupuestoRep;
use App\Services\ReparacionService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class PresupuestoRepController extends Controller
{
    public function __construct(
        private readonly ReparacionService $reparacionService
    ) {}

    public function index(): View
    {
        $pendientes = PresupuestoRep::with([
            'reparacion.cliente',
            'reparacion.tecnico',
            'reparacion.presupuestos' => fn ($q) => $q->orderBy('id_presupuesto'),
            'detallesRepuestos.producto',
        ])
            ->where('estado', 'Pendiente de Autorización')
            ->orderByDesc('fecha_hora')
            ->get();

        $historialDecisiones = PresupuestoRep::with([
            'reparacion.cliente',
            'asesorDecision',
            'detallesRepuestos.producto',
        ])
            ->whereIn('estado', ['Aprobado', 'Rechazado'])
            ->orderByDesc('fecha_decision')
            ->limit(20)
            ->get();

        return view('preventa.presupuestos.index', compact('pendientes', 'historialDecisiones'));
    }

    public function aprobar(Request $request, PresupuestoRep $presupuesto): RedirectResponse
    {
        $datos = $request->validate([
            'observacion_cliente' => ['nullable', 'string', 'max:1000'],
        ]);

        try {
            $this->reparacionService->aprobarPresupuesto(
                Auth::user(),
                $presupuesto,
                $datos['observacion_cliente'] ?? null
            );
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()
            ->route('preventa.presupuestos')
            ->with(
                'success',
                "Presupuesto {$presupuesto->version} de {$presupuesto->codigo_rep} aprobado. Repuestos reservados en inventario y orden habilitada En Reparación."
            );
    }

    public function rechazar(Request $request, PresupuestoRep $presupuesto): RedirectResponse
    {
        $datos = $request->validate([
            'observacion_cliente' => ['required', 'string', 'min:5', 'max:1000'],
        ], [
            'observacion_cliente.required' => 'Ingresa el motivo de rechazo comunicado por el cliente.',
        ]);

        try {
            $this->reparacionService->rechazarPresupuesto(
                Auth::user(),
                $presupuesto,
                $datos['observacion_cliente']
            );
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()
            ->route('preventa.presupuestos')
            ->with(
                'success',
                "Presupuesto {$presupuesto->version} de {$presupuesto->codigo_rep} marcado como Rechazado (sin reservar stock). Devuelto a Taller."
            );
    }
}
