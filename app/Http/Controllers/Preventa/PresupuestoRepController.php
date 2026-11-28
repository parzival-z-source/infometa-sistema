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
        $tab = $request->input('tab') === 'historial' ? 'historial' : 'pendientes';

        $countPendientes = PresupuestoRep::where('estado', 'Pendiente de Autorización')->count();
        $countHistorial = PresupuestoRep::whereIn('estado', ['Aprobado', 'Rechazado'])->count();

        $pendientes = collect();
        $presupuestoSeleccionado = null;

        $historialDecisiones = collect();
        $ultimaVersionPorRep = [];
        $trazaRep = null;
        $trazaCodigoActivo = null;

        if ($tab === 'pendientes') {
            $pendientes = PresupuestoRep::with([
                'reparacion.cliente',
                'reparacion.tecnico',
                'reparacion.presupuestos' => fn ($q) => $q->orderBy('id_presupuesto'),
                'detallesRepuestos.producto',
            ])
                ->where('estado', 'Pendiente de Autorización')
                ->orderByDesc('fecha_hora')
                ->orderByDesc('id_presupuesto')
                ->get();

            if ($request->filled('presupuesto')) {
                $presupuestoSeleccionado = $pendientes->firstWhere('id_presupuesto', (int) $request->input('presupuesto'));
            }
            $presupuestoSeleccionado = $presupuestoSeleccionado ?? $pendientes->first();
        } else {
            $query = PresupuestoRep::with([
                'reparacion.cliente',
                'reparacion.tecnico',
                'asesorDecision',
                'detallesRepuestos.producto',
            ])
                ->whereIn('estado', ['Aprobado', 'Rechazado'])
                ->orderByDesc('fecha_decision')
                ->orderByDesc('id_presupuesto');

            if ($request->filled('q')) {
                $termino = trim((string) $request->input('q'));
                $query->where(function ($q) use ($termino) {
                    $q->where('codigo_rep', 'like', "%{$termino}%")
                        ->orWhereHas('reparacion.cliente', fn ($cq) => $cq
                            ->where('nombre_razon_social', 'like', "%{$termino}%")
                            ->orWhere('ci_nit', 'like', "%{$termino}%"));
                });
            }

            if ($request->filled('decision') && in_array($request->input('decision'), ['Aprobado', 'Rechazado'], true)) {
                $query->where('estado', $request->input('decision'));
            }

            $mesInput = trim((string) $request->input('mes', ''));
            if (preg_match('/^\d{4}-\d{2}$/', $mesInput)) {
                $fechaMes = Carbon::createFromFormat('Y-m', $mesInput)->startOfMonth();
                $query->whereYear('fecha_decision', $fechaMes->year)
                    ->whereMonth('fecha_decision', $fechaMes->month);
            }

            $historialDecisiones = $query->get();

            $codigosRep = $historialDecisiones->pluck('codigo_rep')->unique()->values();
            if ($codigosRep->isNotEmpty()) {
                $conteoPorRep = PresupuestoRep::whereIn('codigo_rep', $codigosRep)
                    ->selectRaw('codigo_rep, MAX(id_presupuesto) as max_id, COUNT(*) as total_ver')
                    ->groupBy('codigo_rep')
                    ->get()
                    ->keyBy('codigo_rep');

                foreach ($conteoPorRep as $cod => $row) {
                    $ultimaVersionPorRep[$cod] = (int) $row->max_id;
                }

                if ($request->filled('traza')) {
                    $trazaCodigoActivo = strtoupper(trim((string) $request->input('traza')));
                } else {
                    $repConMultiples = $historialDecisiones->first(
                        fn (PresupuestoRep $p) => (int) ($conteoPorRep[$p->codigo_rep]->total_ver ?? 1) > 1
                    );
                    $trazaCodigoActivo = $repConMultiples?->codigo_rep ?? $historialDecisiones->first()?->codigo_rep;
                }

                if ($trazaCodigoActivo) {
                    $trazaRep = Reparacion::with([
                        'cliente',
                        'tecnico',
                        'presupuestos' => fn ($q) => $q
                            ->with(['asesorDecision', 'detallesRepuestos.producto'])
                            ->orderBy('id_presupuesto'),
                    ])->where('codigo_rep', $trazaCodigoActivo)->first();
                }
            }
        }

        return view('preventa.presupuestos.index', compact(
            'tab',
            'countPendientes',
            'countHistorial',
            'pendientes',
            'presupuestoSeleccionado',
            'historialDecisiones',
            'ultimaVersionPorRep',
            'trazaRep',
            'trazaCodigoActivo'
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
