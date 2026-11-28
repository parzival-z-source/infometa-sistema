<?php

namespace App\Http\Controllers\Preventa;

use App\Http\Controllers\Controller;
use App\Models\EntregaActa;
use App\Models\EvidenciaFotografica;
use App\Models\GarantiaRma;
use App\Models\OrdenMaestra;
use App\Models\Reparacion;
use App\Models\UnidadSerializada;
use App\Services\EntregaService;
use App\Services\QrSvgService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class EntregaController extends Controller
{
    public function __construct(
        private readonly EntregaService $entregaService,
        private readonly QrSvgService $qrSvgService
    ) {}

    public function index(Request $request): View
    {
        // 1. Órdenes ORD listas según RN-12
        $ordenesListas = OrdenMaestra::with(['cliente', 'detalles.producto'])
            ->where('estado_financiero', 'Pagada')
            ->where('estado_entrega', 'Pendiente')
            ->where(function ($q) {
                $q->where('tipo_orden', 'Venta Directa')
                    ->orWhere(function ($q2) {
                        $q2->where('tipo_orden', 'Ensamblaje')
                            ->where('estado_tecnico', 'Lista para Entrega');
                    });
            })
            ->orderByDesc('fecha_hora')
            ->get();

        // 2. Reparaciones REP listas según RN-12
        $reparacionesListas = Reparacion::with('cliente')
            ->where('estado_entrega', 'Pendiente')
            ->whereIn('estado_financiero', ['Pagada', 'Sin Cargo'])
            ->whereIn('estado_tecnico', ['Lista para Entrega', 'Preparada para Devolución'])
            ->orderByDesc('fecha_ingreso')
            ->get();

        // 3. Garantías RMA listas para entrega física a cliente
        $rmasListos = GarantiaRma::with(['cliente', 'producto'])
            ->where('origen', 'Devolución de Cliente')
            ->where('estado', 'Resuelto')
            ->where('tipo_resolucion', '!=', 'Nota de Crédito')
            ->whereDoesntHave('entregasActas')
            ->orderByDesc('codigo_rma')
            ->get();

        // Consulta diagnóstica de por qué cualquier documento está bloqueado (flujos 4a y 4b)
        $diagnosticoBusqueda = null;
        if ($request->filled('verificar_codigo')) {
            $cod = strtoupper(trim((string) $request->input('verificar_codigo')));
            $pref = substr($cod, 0, 3);
            if (in_array($pref, ['ORD', 'REP', 'RMA'], true)) {
                $diagnosticoBusqueda = array_merge(
                    ['tipo' => strtolower($pref), 'codigo' => $cod],
                    $this->entregaService->diagnosticarEstadoEntrega($pref, $cod)
                );
            } else {
                $diagnosticoBusqueda = [
                    'tipo' => '',
                    'codigo' => $cod,
                    'habilitado' => false,
                    'motivo' => 'Ingresa un código oficial que inicie con ORD-, REP- o RMA-.',
                ];
            }
        }

        $ultimasActas = EntregaActa::with(['asesor', 'ordenMaestra.cliente', 'reparacion.cliente', 'garantiaRma.cliente'])
            ->orderByDesc('id_entrega')
            ->limit(15)
            ->get();

        return view('preventa.entregas.index', compact(
            'ordenesListas',
            'reparacionesListas',
            'rmasListos',
            'diagnosticoBusqueda',
            'ultimasActas'
        ));
    }

    public function show(string $tipo, string $codigo): View
    {
        $tipo = strtolower($tipo);
        $codigo = strtoupper(trim($codigo));
        $diagnostico = $this->entregaService->diagnosticarEstadoEntrega($tipo, $codigo);

        $orden = null;
        $reparacion = null;
        $rma = null;
        $progresoSeries = null;
        $seriesDisponiblesPorSku = collect();
        $urlMovil = null;
        $qrSvg = null;
        $clienteNombre = '';
        $clienteCi = '';

        if ($tipo === 'ord') {
            $orden = OrdenMaestra::with(['cliente', 'detalles.producto'])->where('codigo_ord', $codigo)->firstOrFail();
            $clienteNombre = $orden->cliente?->nombre_razon_social ?? '';
            $clienteCi = $orden->cliente?->ci_nit ?? '';
            $progresoSeries = $this->entregaService->calcularProgresoSeriesVentaDirecta($orden);

            if ($orden->tipo_orden === 'Venta Directa' && ! $progresoSeries['completo'] && $diagnostico['habilitado']) {
                $skus = collect($progresoSeries['items'])->where('requiere_serie', true)->pluck('sku')->all();
                $seriesDisponiblesPorSku = UnidadSerializada::whereIn('sku', $skus)
                    ->where('estado', 'Disponible')
                    ->whereNull('codigo_ord')
                    ->get()
                    ->groupBy('sku');

                $urlMovil = $this->entregaService->generarUrlMovilEntrega($orden, Auth::user());
                $qrSvg = $this->qrSvgService->generarSvg($urlMovil, 190);
            }
        } elseif ($tipo === 'rep') {
            $reparacion = Reparacion::with('cliente')->where('codigo_rep', $codigo)->firstOrFail();
            $clienteNombre = $reparacion->cliente?->nombre_razon_social ?? '';
            $clienteCi = $reparacion->cliente?->ci_nit ?? '';
        } elseif ($tipo === 'rma') {
            $rma = GarantiaRma::with(['cliente', 'producto'])->where('codigo_rma', $codigo)->firstOrFail();
            $clienteNombre = $rma->cliente?->nombre_razon_social ?? '';
            $clienteCi = $rma->cliente?->ci_nit ?? '';
        } else {
            abort(404);
        }

        return view('preventa.entregas.show', compact(
            'tipo',
            'codigo',
            'diagnostico',
            'orden',
            'reparacion',
            'rma',
            'progresoSeries',
            'seriesDisponiblesPorSku',
            'urlMovil',
            'qrSvg',
            'clienteNombre',
            'clienteCi'
        ));
    }

    public function movilOrden(Request $request, OrdenMaestra $orden): View
    {
        if (! $request->hasValidSignature() || (int) $request->query('asesor') !== (int) Auth::id()) {
            abort(403, 'El enlace móvil de despacho expiró o pertenece a otro asesor.');
        }

        $progresoSeries = $this->entregaService->calcularProgresoSeriesVentaDirecta($orden);
        $evidencias = EvidenciaFotografica::where('tipo_origen', 'ORD')
            ->where('codigo_origen', $orden->codigo_ord)
            ->orderByDesc('id_evidencia')
            ->get();

        $urlActualFirmada = $request->fullUrl();

        return view('preventa.entregas.movil-orden', compact(
            'orden',
            'progresoSeries',
            'evidencias',
            'urlActualFirmada'
        ));
    }

    public function registrarSerieOrden(Request $request, OrdenMaestra $orden): RedirectResponse
    {
        $datos = $request->validate([
            'sku' => ['required', 'string', 'max:50'],
            'numero_serie' => ['required', 'string', 'max:100'],
            'foto_etiqueta' => ['required', 'file', 'image', 'max:15360'],
            'return_url' => ['nullable', 'string'],
        ]);

        try {
            $unidad = $this->entregaService->registrarSerieVentaDirecta(
                $orden,
                $datos['sku'],
                $datos['numero_serie'],
                $request->file('foto_etiqueta')
            );
        } catch (DomainException $e) {
            return back()->withInput($request->except('foto_etiqueta'))->with('error', $e->getMessage());
        }

        if (! empty($datos['return_url']) && str_starts_with($datos['return_url'], url('/preventa/entregas'))) {
            return redirect()->to($datos['return_url'])
                ->with('success', "S/N {$unidad->numero_serie} y etiqueta WebP registrados.");
        }

        return redirect()
            ->route('preventa.entregas.show', ['ord', $orden->codigo_ord])
            ->with('success', "S/N {$unidad->numero_serie} y etiqueta WebP registrados.");
    }

    public function confirmar(Request $request, string $tipo, string $codigo): RedirectResponse
    {
        $datos = $request->validate([
            'receptor_nombre' => ['required', 'string', 'max:255'],
            'receptor_ci' => ['required', 'string', 'max:30'],
        ], [
            'receptor_nombre.required' => 'Ingresa el nombre completo de la persona que recibe.',
            'receptor_ci.required' => 'Ingresa la cédula de identidad del receptor.',
        ]);

        $tipo = strtolower($tipo);
        $codigo = strtoupper(trim($codigo));

        try {
            if ($tipo === 'ord') {
                $orden = OrdenMaestra::where('codigo_ord', $codigo)->firstOrFail();
                $acta = $this->entregaService->confirmarEntregaOrden(
                    Auth::user(),
                    $orden,
                    $datos['receptor_nombre'],
                    $datos['receptor_ci']
                );
            } elseif ($tipo === 'rep') {
                $rep = Reparacion::where('codigo_rep', $codigo)->firstOrFail();
                $acta = $this->entregaService->confirmarEntregaReparacion(
                    Auth::user(),
                    $rep,
                    $datos['receptor_nombre'],
                    $datos['receptor_ci']
                );
            } elseif ($tipo === 'rma') {
                $rma = GarantiaRma::where('codigo_rma', $codigo)->firstOrFail();
                $acta = $this->entregaService->confirmarEntregaRma(
                    Auth::user(),
                    $rma,
                    $datos['receptor_nombre'],
                    $datos['receptor_ci']
                );
            } else {
                abort(404);
            }
        } catch (DomainException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()
            ->route('preventa.entregas.acta', $acta->id_entrega)
            ->with('success', "Acta de entrega #{$acta->id_entrega} registrada exitosamente.");
    }

    public function acta(EntregaActa $entrega): View
    {
        $entrega->load([
            'asesor',
            'ordenMaestra.cliente',
            'ordenMaestra.detalles.producto',
            'ordenMaestra.unidadesSerializadas',
            'reparacion.cliente',
            'reparacion.unidadesSerializadas',
            'garantiaRma.cliente',
            'garantiaRma.producto',
        ]);

        return view('preventa.entregas.acta', compact('entrega'));
    }
}
