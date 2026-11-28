<?php

namespace App\Http\Controllers\Taller;

use App\Http\Controllers\Controller;
use App\Models\AutorizacionExcepcional;
use App\Models\DetalleRepuestoRep;
use App\Models\EvidenciaFotografica;
use App\Models\Producto;
use App\Models\Reparacion;
use App\Models\UnidadSerializada;
use App\Models\Usuario;
use App\Services\CajaService;
use App\Services\ReparacionService;
use App\Services\TasaCambioService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ReparacionTallerController extends Controller
{
    public function __construct(
        private readonly ReparacionService $reparacionService,
        private readonly TasaCambioService $tasaCambioService,
        private readonly CajaService $cajaService
    ) {}

    public function index(): View
    {
        $reparaciones = Reparacion::with(['cliente', 'tecnico', 'presupuestos'])
            ->orderByDesc('fecha_ingreso')
            ->get();

        $grupos = [
            'pendientes_diagnostico' => $reparaciones->where('estado_tecnico', 'Pendiente de Diagnóstico')->values(),
            'en_diagnostico' => $reparaciones->where('estado_tecnico', 'En Diagnóstico')->values(),
            'pendientes_autorizacion' => $reparaciones->where('estado_tecnico', 'Pendiente de Autorización')->values(),
            'en_reparacion_qa' => $reparaciones->whereIn('estado_tecnico', ['En Reparación', 'Control de Calidad'])->values(),
            'finalizadas_salidas' => $reparaciones->whereIn('estado_tecnico', ['Lista para Entrega', 'Preparada para Devolución', 'Derivada a RMA'])->values(),
        ];

        return view('taller.reparaciones.index', compact('grupos'));
    }

    public function show(Request $request, Reparacion $reparacion): View
    {
        $reparacion->load([
            'cliente',
            'asesor',
            'tecnico',
            'presupuestos' => fn ($q) => $q->with(['detallesRepuestos.producto', 'asesorDecision'])->orderBy('id_presupuesto'),
        ]);

        $intervencion = $this->reparacionService->obtenerIntervencionActiva($reparacion);

        $evidencias = EvidenciaFotografica::where('tipo_origen', 'REP')
            ->where('codigo_origen', $reparacion->codigo_rep)
            ->orderByDesc('id_evidencia')
            ->get();

        $autorizacionesConsumo = AutorizacionExcepcional::where('tipo_operacion', 'Consumo interno')
            ->where('documento_origen', $reparacion->codigo_rep)
            ->orderByDesc('fecha_solicitud')
            ->get();

        $tasaRef = $this->tasaCambioService->obtenerTasaVigente();
        $tasaUsd = $tasaRef ? (float) $tasaRef->tasa_usd : 0.0;

        $repuestosCatalogo = Producto::with('categoria')
            ->where('estado', 'Activo')
            ->where('stock_disponible', '>', 0)
            ->orderBy('sku')
            ->get()
            ->map(function (Producto $p) use ($tasaUsd) {
                $precioBs = $p->moneda_venta === 'USD'
                    ? round((float) $p->precio_venta * $tasaUsd, 2)
                    : (float) $p->precio_venta;

                return [
                    'sku' => $p->sku,
                    'nombre' => $p->nombre,
                    'categoria' => $p->categoria?->nombre ?? 'Repuesto',
                    'stock_disponible' => (int) $p->stock_disponible,
                    'precio_bs' => number_format($precioBs, 2, '.', ''),
                    'requiere_serie' => (bool) $p->requiere_serie,
                ];
            })->values();

        // Series disponibles para repuestos aprobados serializados
        $detallesAprobados = $reparacion->presupuestos
            ->where('estado', 'Aprobado')
            ->flatMap(fn ($p) => $p->detallesRepuestos);

        $skusReqSerie = $detallesAprobados
            ->filter(fn ($d) => $d->producto?->requiere_serie)
            ->pluck('sku')
            ->unique()
            ->values()
            ->all();

        $seriesPorSku = empty($skusReqSerie)
            ? collect()
            : UnidadSerializada::whereIn('sku', $skusReqSerie)
                ->where('estado', 'Disponible')
                ->whereNull('codigo_ord')
                ->whereNull('codigo_rep')
                ->orderBy('numero_serie')
                ->get()
                ->groupBy('sku');

        $asesoresVentas = Usuario::whereHas('rol', fn ($q) => $q->where('nombre', 'Asesor de Ventas'))
            ->where('estado', 'Activo')
            ->orderBy('nombre_completo')
            ->get();

        $paso = $request->input('paso') === 'presupuesto' ? 'presupuesto' : 'diagnostico';
        $esMiOrden = (int) $reparacion->id_tecnico === (int) Auth::id();
        $checklistDefinicion = ReparacionService::CHECKLIST_ITEMS_REP;
        $resumenFinRep = $this->cajaService->obtenerResumenFinancieroRep($reparacion);

        return view('taller.reparaciones.show', compact(
            'reparacion',
            'intervencion',
            'evidencias',
            'autorizacionesConsumo',
            'repuestosCatalogo',
            'detallesAprobados',
            'seriesPorSku',
            'asesoresVentas',
            'tasaUsd',
            'paso',
            'esMiOrden',
            'checklistDefinicion',
            'resumenFinRep'
        ));
    }

    public function movil(Reparacion $reparacion): View
    {
        $reparacion->load([
            'cliente',
            'asesor',
            'tecnico',
            'presupuestos' => fn ($q) => $q->with(['detallesRepuestos.producto.categoria', 'asesorDecision'])->orderBy('id_presupuesto'),
        ]);

        $intervencion = $this->reparacionService->obtenerIntervencionActiva($reparacion);
        $evidencias = EvidenciaFotografica::where('tipo_origen', 'REP')
            ->where('codigo_origen', $reparacion->codigo_rep)
            ->orderByDesc('id_evidencia')
            ->get();

        $detallesAprobados = $reparacion->presupuestos
            ->where('estado', 'Aprobado')
            ->flatMap(fn ($p) => $p->detallesRepuestos)
            ->values();

        $skusReqSerie = $detallesAprobados
            ->filter(fn ($d) => $d->producto?->requiere_serie)
            ->pluck('sku')
            ->unique()
            ->values()
            ->all();

        $seriesPorSku = empty($skusReqSerie)
            ? collect()
            : UnidadSerializada::whereIn('sku', $skusReqSerie)
                ->where('estado', 'Disponible')
                ->whereNull('codigo_ord')
                ->whereNull('codigo_rep')
                ->orderBy('numero_serie')
                ->get()
                ->groupBy('sku');

        $resumenFinRep = $this->cajaService->obtenerResumenFinancieroRep($reparacion);
        $esMiOrden = (int) $reparacion->id_tecnico === (int) Auth::id();

        return view('taller.reparaciones.movil', compact(
            'reparacion',
            'intervencion',
            'evidencias',
            'detallesAprobados',
            'seriesPorSku',
            'resumenFinRep',
            'esMiOrden'
        ));
    }

    public function aceptar(Request $request, Reparacion $reparacion): RedirectResponse
    {
        try {
            $this->reparacionService->aceptarOrdenDiagnostico(Auth::user(), $reparacion);
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        if ($request->input('origen') === 'movil') {
            return redirect()
                ->route('taller.reparaciones.movil', $reparacion->codigo_rep)
                ->with('success', "Orden {$reparacion->codigo_rep} aceptada. Puedes registrar la intervención técnica.");
        }

        return redirect()
            ->route('taller.reparaciones.show', $reparacion->codigo_rep)
            ->with('success', "Orden {$reparacion->codigo_rep} aceptada. Puedes registrar el diagnóstico técnico.");
    }

    public function escalarRma(Request $request, Reparacion $reparacion): RedirectResponse
    {
        $datos = $request->validate([
            'diagnostico' => ['required', 'string', 'min:10', 'max:3000'],
        ]);

        try {
            $this->reparacionService->escalarAGarantiaRma(Auth::user(), $reparacion, $datos['diagnostico']);
        } catch (DomainException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()
            ->route('taller.reparaciones.show', $reparacion->codigo_rep)
            ->with('success', "Orden {$reparacion->codigo_rep} escalada a Garantía RMA como Sin Cargo.");
    }

    public function emitirPresupuesto(Request $request, Reparacion $reparacion): RedirectResponse
    {
        $datos = $request->validate([
            'diagnostico' => ['required', 'string', 'min:8', 'max:3000'],
            'costo_mano_obra_bs' => ['required', 'numeric', 'min:0', 'max:99999999.99'],
            'id_asesor_asignado' => ['nullable', 'integer', 'exists:usuario,id_usuario'],
            'repuestos' => ['nullable', 'array'],
            'repuestos.*.sku' => ['nullable', 'string', 'exists:producto,sku'],
            'repuestos.*.cantidad' => ['nullable', 'integer', 'min:1'],
        ]);

        try {
            $pres = $this->reparacionService->emitirPresupuesto(
                Auth::user(),
                $reparacion,
                $datos['diagnostico'],
                (float) $datos['costo_mano_obra_bs'],
                $datos['repuestos'] ?? []
            );
        } catch (DomainException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        $pres->load('detallesRepuestos.producto');
        $reparacion->load(['cliente', 'asesor']);

        $asesorAsignado = ! empty($datos['id_asesor_asignado'])
            ? Usuario::find((int) $datos['id_asesor_asignado'])
            : $reparacion->asesor;

        $nombresRep = $pres->detallesRepuestos
            ->map(fn ($d) => $d->producto?->nombre ?? $d->sku)
            ->filter()
            ->values();

        $repuestosResumen = $nombresRep->isNotEmpty()
            ? $nombresRep->take(3)->implode(', ') . ($nombresRep->count() > 3 ? ' y otros repuestos' : '')
            : 'los repuestos propuestos';

        $verStr = (string) $pres->version;
        if (! str_starts_with(strtolower($verStr), 'v')) {
            $verStr = 'v' . $verStr;
        }

        return redirect()
            ->route('taller.reparaciones.show', $reparacion->codigo_rep)
            ->with('presupuesto_enviado', [
                'codigo_rep' => $reparacion->codigo_rep,
                'version' => $verStr,
                'cliente' => $reparacion->cliente?->nombre_razon_social ?? '—',
                'equipo' => $reparacion->equipo_descripcion,
                'asesor' => $asesorAsignado?->nombre_completo ?? 'Asesor de Ventas',
                'fecha_hora' => ($pres->fecha_hora ?? now())->format('d/m/Y · H:i'),
                'cantidad_repuestos' => (int) $pres->detallesRepuestos->sum('cantidad'),
                'total_bs' => number_format((float) $pres->total_bs, 2, ',', '.'),
                'repuestos_resumen' => $repuestosResumen,
            ]);
    }

    public function registrarSinCargo(Request $request, Reparacion $reparacion): RedirectResponse
    {
        $datos = $request->validate([
            'diagnostico' => ['required', 'string', 'min:8', 'max:3000'],
            'justificacion_sin_cargo' => ['required', 'string', 'min:10', 'max:1000'],
            'repuestos_internos' => ['nullable', 'array'],
            'repuestos_internos.*.sku' => ['nullable', 'string', 'exists:producto,sku'],
            'repuestos_internos.*.cantidad' => ['nullable', 'integer', 'min:1'],
        ]);

        try {
            $this->reparacionService->registrarServicioSinCargo(
                Auth::user(),
                $reparacion,
                $datos['diagnostico'],
                $datos['justificacion_sin_cargo'],
                $datos['repuestos_internos'] ?? []
            );
        } catch (DomainException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()
            ->route('taller.reparaciones.show', $reparacion->codigo_rep)
            ->with('success', "Servicio gratuito registrado para {$reparacion->codigo_rep}.");
    }

    public function reanudarSinCargo(Reparacion $reparacion): RedirectResponse
    {
        try {
            $this->reparacionService->reanudarSinCargoConAutAprobada(Auth::user(), $reparacion);
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()
            ->route('taller.reparaciones.show', $reparacion->codigo_rep)
            ->with('success', "Consumos internos verificados. Orden {$reparacion->codigo_rep} en estado En Reparación.");
    }

    public function prepararDevolucion(Request $request, Reparacion $reparacion): RedirectResponse
    {
        $datos = $request->validate([
            'cargo_diagnostico_bs' => ['required', 'numeric', 'min:0', 'max:99999999.99'],
            'observaciones_devolucion' => ['required', 'string', 'min:5', 'max:1000'],
        ]);

        try {
            $this->reparacionService->prepararDevolucionSinReparacion(
                Auth::user(),
                $reparacion,
                (float) $datos['cargo_diagnostico_bs'],
                $datos['observaciones_devolucion']
            );
        } catch (DomainException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()
            ->route('taller.reparaciones.show', $reparacion->codigo_rep)
            ->with('success', "Equipo marcado como «Preparada para Devolución».");
    }

    public function asignarSerie(Request $request, Reparacion $reparacion, DetalleRepuestoRep $detalle): RedirectResponse
    {
        $datos = $request->validate([
            'numero_serie' => ['required', 'string', 'max:100'],
            'foto_etiqueta' => ['required', 'file', 'image', 'max:15360'],
        ]);

        try {
            $this->reparacionService->asignarSerieRepuesto(
                Auth::user(),
                $reparacion,
                $detalle,
                $datos['numero_serie'],
                $request->file('foto_etiqueta')
            );
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        $returnUrl = $request->input('return_url');
        if (is_string($returnUrl) && str_starts_with($returnUrl, url('/'))) {
            return redirect($returnUrl)
                ->with('success', "S/N {$datos['numero_serie']} y foto WebP vinculados al repuesto.");
        }

        return redirect()
            ->route('taller.reparaciones.show', $reparacion->codigo_rep)
            ->with('success', "S/N {$datos['numero_serie']} y foto WebP vinculados al repuesto.");
    }

    public function subirFoto(Request $request, Reparacion $reparacion): RedirectResponse
    {
        $returnUrl = $request->input('return_url');
        $destino = (is_string($returnUrl) && str_starts_with($returnUrl, url('/')))
            ? redirect($returnUrl)
            : redirect()->route('taller.reparaciones.show', $reparacion->codigo_rep);

        $campoMulti = $request->hasFile('fotos_qa')
            ? 'fotos_qa'
            : ($request->hasFile('fotos_diagnostico') ? 'fotos_diagnostico' : null);

        if ($campoMulti !== null) {
            $request->validate([
                $campoMulti => ['required', 'array', 'min:1', 'max:10'],
                $campoMulti . '.*' => ['required', 'file', 'image', 'max:15360'],
            ]);

            $subidas = 0;
            try {
                foreach ($request->file($campoMulti) as $archivo) {
                    $this->reparacionService->subirFotoTrabajo(
                        Auth::user(),
                        $reparacion,
                        $archivo
                    );
                    $subidas++;
                }
            } catch (DomainException $e) {
                return back()->with('error', $e->getMessage());
            }

            return $destino->with('success', $subidas === 1
                ? '1 fotografía comprimida en WebP guardada correctamente.'
                : "{$subidas} fotografías comprimidas en WebP guardadas correctamente.");
        }

        $request->validate([
            'foto_trabajo' => ['required', 'file', 'image', 'max:15360'],
        ]);

        try {
            $ev = $this->reparacionService->subirFotoTrabajo(
                Auth::user(),
                $reparacion,
                $request->file('foto_trabajo')
            );
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return $destino->with('success', "Evidencia fotográfica WebP ({$ev->peso_kb} KB) guardada.");
    }

    public function guardarAvance(Request $request, Reparacion $reparacion): RedirectResponse
    {
        $datos = $request->validate([
            'estado_tecnico' => ['required', Rule::in(['En Reparación', 'Control de Calidad'])],
            'actividades_realizadas' => ['nullable', 'string', 'max:3000'],
            'programas_instalados' => ['nullable', 'string', 'max:2000'],
            'incidencias' => ['nullable', 'string', 'max:2000'],
            'observaciones_cierre' => ['nullable', 'string', 'max:2000'],
            'checklist' => ['nullable', 'array'],
            'resultado_calidad' => ['nullable', Rule::in(['Control Aprobado', 'Requiere Correcciones'])],
            'return_url' => ['nullable', 'string'],
        ]);

        try {
            $this->reparacionService->guardarAvanceYCalidad(Auth::user(), $reparacion, $datos);

            if (array_key_exists('observaciones_cierre', $datos)) {
                $interv = $this->reparacionService->obtenerIntervencionActiva($reparacion);
                if ($interv) {
                    $interv->update([
                        'observaciones_cierre' => trim((string) ($datos['observaciones_cierre'] ?? '')) ?: null,
                    ]);
                }
            }
        } catch (DomainException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        if (
            $datos['estado_tecnico'] !== 'Control de Calidad'
            && is_string($datos['return_url'] ?? null)
            && str_starts_with($datos['return_url'], url('/'))
        ) {
            return redirect($datos['return_url'])
                ->with('success', 'Avance técnico guardado correctamente.');
        }

        return redirect()
            ->route('taller.reparaciones.show', $reparacion->codigo_rep)
            ->with('success', 'Pruebas de control de calidad y avance guardados.');
    }

    public function finalizar(Request $request, Reparacion $reparacion): RedirectResponse
    {
        $datos = $request->validate([
            'observaciones_cierre' => ['nullable', 'string', 'max:2000'],
            'checklist' => ['nullable', 'array'],
            'resultado_calidad' => ['nullable', Rule::in(['Control Aprobado', 'Requiere Correcciones'])],
        ]);

        try {
            if (($datos['resultado_calidad'] ?? null) === 'Control Aprobado' && ! empty($datos['checklist'])) {
                $this->reparacionService->guardarAvanceYCalidad(Auth::user(), $reparacion, [
                    'estado_tecnico' => 'Control de Calidad',
                    'checklist' => $datos['checklist'],
                    'resultado_calidad' => 'Control Aprobado',
                ]);
            }

            $this->reparacionService->finalizarReparacion(
                Auth::user(),
                $reparacion,
                $datos['observaciones_cierre'] ?? null
            );
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()
            ->route('taller.dashboard')
            ->with('success', "Reparación {$reparacion->codigo_rep} finalizada como «Lista para Entrega».");
    }
}
