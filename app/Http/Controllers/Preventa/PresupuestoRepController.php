<?php

namespace App\Http\Controllers\Preventa;

use App\Http\Controllers\Controller;
use App\Models\PresupuestoRep;
use App\Models\Reparacion;
use App\Services\ReparacionService;
use Carbon\Carbon;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PresupuestoRepController extends Controller
{
    public function __construct(
        private readonly ReparacionService $reparacionService
    ) {}

    public function index(Request $request): View
    {
        $countPendientes = PresupuestoRep::where('estado', 'Pendiente de Autorización')->count();
        $countAprobados = PresupuestoRep::where('estado', 'Aprobado')->count();
        $countRechazados = PresupuestoRep::where('estado', 'Rechazado')->count();

        $query = PresupuestoRep::with([
            'reparacion.cliente',
            'reparacion.tecnico',
            'asesorDecision',
        ])
            ->orderByRaw("CASE WHEN estado = 'Pendiente de Autorización' THEN 0 ELSE 1 END ASC")
            ->orderByDesc('fecha_hora')
            ->orderByDesc('id_presupuesto');

        $q = trim((string) $request->input('q', ''));
        if ($q !== '') {
            $query->where(function ($sub) use ($q) {
                $sub->where('codigo_rep', 'like', "%{$q}%")
                    ->orWhere('version', 'like', "%{$q}%")
                    ->orWhereHas('reparacion', fn ($rq) => $rq
                        ->where('equipo_descripcion', 'like', "%{$q}%")
                        ->orWhereHas('cliente', fn ($cq) => $cq
                            ->where('nombre_razon_social', 'like', "%{$q}%")
                            ->orWhere('ci_nit', 'like', "%{$q}%")));
            });
        }

        $estadoFiltro = (string) $request->input('estado', '');
        if (in_array($estadoFiltro, ['Pendiente de Autorización', 'Aprobado', 'Rechazado'], true)) {
            $query->where('estado', $estadoFiltro);
        }

        $mesInput = trim((string) $request->input('mes', ''));
        if (preg_match('/^\d{4}-\d{2}$/', $mesInput)) {
            $fechaMes = Carbon::createFromFormat('Y-m', $mesInput)->startOfMonth();
            $query->whereYear('fecha_hora', $fechaMes->year)
                ->whereMonth('fecha_hora', $fechaMes->month);
        }

        $presupuestos = $query->paginate(12)->withQueryString();

        return view('preventa.presupuestos.index', compact(
            'presupuestos',
            'countPendientes',
            'countAprobados',
            'countRechazados'
        ));
    }

    public function show(Request $request, Reparacion $reparacion): View
    {
        $reparacion->load([
            'cliente',
            'asesor',
            'tecnico',
            'presupuestos' => fn ($q) => $q
                ->with(['asesorDecision', 'detallesRepuestos.producto'])
                ->orderBy('id_presupuesto'),
        ]);

        if ($reparacion->presupuestos->isEmpty()) {
            abort(404, 'Esta orden de reparación aún no tiene presupuestos emitidos.');
        }

        $presupuestoActual = null;
        if ($request->filled('presupuesto')) {
            $presupuestoActual = $reparacion->presupuestos
                ->firstWhere('id_presupuesto', (int) $request->input('presupuesto'));
        }

        if (! $presupuestoActual) {
            $presupuestoActual = $reparacion->presupuestos
                ->where('estado', 'Pendiente de Autorización')
                ->last()
                ?? $reparacion->presupuestos->last();
        }

        return view('preventa.presupuestos.show', compact(
            'reparacion',
            'presupuestoActual'
        ));
    }

    public function aprobar(Request $request, PresupuestoRep $presupuesto): RedirectResponse
    {
        $datos = $request->validate([
            'medio_comunicacion' => ['required', Rule::in(['Llamada telefónica', 'WhatsApp', 'Presencial', 'Correo electrónico'])],
            'observacion_cliente' => ['nullable', 'string', 'max:1000'],
        ], [
            'medio_comunicacion.required' => 'Selecciona el medio de comunicación por el cual respondió el cliente.',
        ]);

        try {
            $this->reparacionService->aprobarPresupuesto(
                Auth::user(),
                $presupuesto,
                $datos['observacion_cliente'] ?? null,
                $datos['medio_comunicacion']
            );
        } catch (DomainException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        $presupuesto->load('reparacion.cliente');

        return redirect()
            ->route('preventa.presupuestos')
            ->with('success', "Aprobación registrada para {$presupuesto->codigo_rep} ({$presupuesto->version}). Repuestos reservados y reparación habilitada en Taller.")
            ->with('decision_presupuesto', [
                'estado' => 'Aprobado',
                'codigo_rep' => $presupuesto->codigo_rep,
                'version' => $presupuesto->version,
                'cliente' => $presupuesto->reparacion?->cliente?->nombre_razon_social ?? '—',
                'cliente_ci' => $presupuesto->reparacion?->cliente?->ci_nit ?? '—',
                'total_bs' => number_format((float) $presupuesto->total_bs, 2, ',', '.'),
                'fecha_hora' => now()->format('d/m/Y H:i'),
                'asesor' => Auth::user()?->nombre_completo ?? 'Asesor de Ventas',
                'medio_comunicacion' => $datos['medio_comunicacion'],
            ]);
    }

    public function rechazar(Request $request, PresupuestoRep $presupuesto): RedirectResponse
    {
        $datos = $request->validate([
            'medio_comunicacion' => ['required', Rule::in(['Llamada telefónica', 'WhatsApp', 'Presencial', 'Correo electrónico'])],
            'observacion_cliente' => ['required', 'string', 'min:5', 'max:1000'],
        ], [
            'medio_comunicacion.required' => 'Selecciona el medio de comunicación por el cual respondió el cliente.',
            'observacion_cliente.required' => 'Ingresa el motivo de rechazo comunicado por el cliente.',
            'observacion_cliente.min' => 'El motivo de rechazo debe tener al menos 5 caracteres.',
        ]);

        try {
            $this->reparacionService->rechazarPresupuesto(
                Auth::user(),
                $presupuesto,
                $datos['observacion_cliente'],
                $datos['medio_comunicacion']
            );
        } catch (DomainException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        $presupuesto->load('reparacion.cliente');

        return redirect()
            ->route('preventa.presupuestos')
            ->with('success', "Rechazo registrado para {$presupuesto->codigo_rep} ({$presupuesto->version}). La orden retornó a Taller para devolución sin reparación.")
            ->with('decision_presupuesto', [
                'estado' => 'Rechazado',
                'codigo_rep' => $presupuesto->codigo_rep,
                'version' => $presupuesto->version,
                'cliente' => $presupuesto->reparacion?->cliente?->nombre_razon_social ?? '—',
                'cliente_ci' => $presupuesto->reparacion?->cliente?->ci_nit ?? '—',
                'total_bs' => number_format((float) $presupuesto->total_bs, 2, ',', '.'),
                'fecha_hora' => now()->format('d/m/Y H:i'),
                'asesor' => Auth::user()?->nombre_completo ?? 'Asesor de Ventas',
                'medio_comunicacion' => $datos['medio_comunicacion'],
            ]);
    }
}
