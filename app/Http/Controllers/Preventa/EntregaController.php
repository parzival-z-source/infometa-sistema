<?php

namespace App\Http\Controllers\Preventa;

use App\Http\Controllers\Controller;
use App\Models\AutorizacionExcepcional;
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
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class EntregaController extends Controller
{
    public function __construct(
        private readonly EntregaService $entregaService,
        private readonly QrSvgService $qrSvgService
    ) {}

    public function index(Request $request): View
    {
        $operaciones = collect();

        // 1. Órdenes ORD pendientes de entrega (no anuladas)
        $ordenes = OrdenMaestra::with(['cliente', 'detalles.producto', 'unidadesSerializadas'])
            ->where('estado_entrega', 'Pendiente')
            ->where('estado_financiero', '!=', 'Anulada')
            ->orderByDesc('fecha_hora')
            ->get();

        foreach ($ordenes as $ord) {
            $esEnsamblaje = $ord->tipo_orden === 'Ensamblaje';
            $finOk = $ord->estado_financiero === 'Pagada';
            $tecOk = ! $esEnsamblaje || $ord->estado_tecnico === 'Lista para Entrega';
            $habilitada = $finOk && $tecOk;

            $motivos = [];
            $acciones = [];
            if (! $finOk) {
                $motivos[] = "Saldo pendiente en Caja (estado: {$ord->estado_financiero}, saldo: \$us " . number_format((float) $ord->saldo_pendiente_usd, 2) . ').';
                $acciones[] = 'El cliente debe liquidar el 100% del saldo en Caja.';
            }
            if (! $tecOk) {
                $motivos[] = "Ensamblaje inconcluso en Taller (estado técnico: {$ord->estado_tecnico}).";
                $acciones[] = 'Esperar a que el Técnico finalice el ensamblaje y pase a «Lista para Entrega».';
            }

            $seriesTxt = $ord->unidadesSerializadas->pluck('numero_serie')->implode(' ');

            $operaciones->push([
                'ts' => $ord->fecha_hora?->timestamp ?? 0,
                'seleccion_key' => 'ord:' . $ord->codigo_ord,
                'codigo' => $ord->codigo_ord,
                'tipo_clave' => 'ord',
                'cliente' => $ord->cliente?->nombre_razon_social ?? '—',
                'cliente_ci' => $ord->cliente?->ci_nit ?? '—',
                'fecha_hora' => $ord->fecha_hora?->format('d/m/Y H:i') ?? '—',
                'tipo_operacion' => $esEnsamblaje ? 'Ensamblaje' : 'Venta directa',
                'estado_tecnico' => $esEnsamblaje ? $ord->estado_tecnico : 'No aplica',
                'estado_financiero' => $ord->estado_financiero,
                'habilitada' => $habilitada,
                'condicion_financiera_ok' => $finOk,
                'condicion_tecnica_ok' => $tecOk,
                'requiere_tecnico' => $esEnsamblaje,
                'motivos_bloqueo' => $motivos,
                'accion_requerida' => implode(' ', $acciones),
                'series_busqueda' => $seriesTxt,
            ]);
        }

        // 2. Reparaciones REP pendientes de entrega (no anuladas ni derivadas a RMA)
        $reparaciones = Reparacion::with(['cliente', 'unidadesSerializadas'])
            ->where('estado_entrega', 'Pendiente')
            ->where('estado_tecnico', '!=', 'Derivada a RMA')
            ->where('estado_financiero', '!=', 'Anulada')
            ->orderByDesc('fecha_ingreso')
            ->get();

        foreach ($reparaciones as $rep) {
            $finOk = in_array($rep->estado_financiero, ['Pagada', 'Sin Cargo'], true);
            $tecOk = in_array($rep->estado_tecnico, ['Lista para Entrega', 'Preparada para Devolución'], true);
            $habilitada = $finOk && $tecOk;

            $motivos = [];
            $acciones = [];
            if (! $finOk) {
                $motivos[] = "Saldo pendiente en Caja (estado financiero: {$rep->estado_financiero}).";
                $acciones[] = 'Regularizar el cobro del presupuesto aprobado en Caja.';
            }
            if (! $tecOk) {
                $motivos[] = "Equipo en proceso técnico (estado: {$rep->estado_tecnico}).";
                $acciones[] = 'Esperar conclusión técnica en Taller («Lista para Entrega» o «Preparada para Devolución»).';
            }

            $seriesTxt = $rep->unidadesSerializadas->pluck('numero_serie')->implode(' ');

            $operaciones->push([
                'ts' => $rep->fecha_ingreso?->timestamp ?? 0,
                'seleccion_key' => 'rep:' . $rep->codigo_rep,
                'codigo' => $rep->codigo_rep,
                'tipo_clave' => 'rep',
                'cliente' => $rep->cliente?->nombre_razon_social ?? '—',
                'cliente_ci' => $rep->cliente?->ci_nit ?? '—',
                'fecha_hora' => $rep->fecha_ingreso?->format('d/m/Y H:i') ?? '—',
                'tipo_operacion' => $rep->estado_tecnico === 'Preparada para Devolución' ? 'Devolución sin reparación' : 'Reparación',
                'estado_tecnico' => $rep->estado_tecnico,
                'estado_financiero' => $rep->estado_financiero,
                'habilitada' => $habilitada,
                'condicion_financiera_ok' => $finOk,
                'condicion_tecnica_ok' => $tecOk,
                'requiere_tecnico' => true,
                'motivos_bloqueo' => $motivos,
                'accion_requerida' => implode(' ', $acciones),
                'series_busqueda' => $seriesTxt,
            ]);
        }

        // 3. Garantías RMA activas con cliente (sin acta emitida y no Nota de Crédito)
        $rmas = GarantiaRma::with(['cliente', 'producto'])
            ->where('origen', 'Devolución de Cliente')
            ->where('estado', '!=', 'Cerrado')
            ->where(function ($q) {
                $q->whereNull('tipo_resolucion')
                    ->orWhere('tipo_resolucion', '!=', 'Nota de Crédito');
            })
            ->whereDoesntHave('entregasActas')
            ->orderByDesc('codigo_rma')
            ->get();

        foreach ($rmas as $rma) {
            $tecOk = $rma->estado === 'Resuelto';
            $finOk = true;
            $habilitada = $tecOk;

            $motivos = [];
            $acciones = [];
            if (! $tecOk) {
                $motivos[] = "Expediente RMA aún en trámite ({$rma->estado}).";
                $acciones[] = 'El Administrador debe registrar la resolución del proveedor o reemplazo en Garantías y RMA hasta estado «Resuelto».';
            }

            $seriesTxt = trim(($rma->numero_serie_defectuoso ?? '') . ' ' . ($rma->numero_serie_reemplazo ?? ''));

            $operaciones->push([
                'ts' => $rma->created_at?->timestamp ?? 0,
                'seleccion_key' => 'rma:' . $rma->codigo_rma,
                'codigo' => $rma->codigo_rma,
                'tipo_clave' => 'rma',
                'cliente' => $rma->cliente?->nombre_razon_social ?? '—',
                'cliente_ci' => $rma->cliente?->ci_nit ?? '—',
                'fecha_hora' => $rma->created_at?->format('d/m/Y H:i') ?? '—',
                'tipo_operacion' => 'Garantía RMA',
                'estado_tecnico' => $rma->estado,
                'estado_financiero' => 'Garantía',
                'habilitada' => $habilitada,
                'condicion_financiera_ok' => $finOk,
                'condicion_tecnica_ok' => $tecOk,
                'requiere_tecnico' => true,
                'motivos_bloqueo' => $motivos,
                'accion_requerida' => implode(' ', $acciones),
                'series_busqueda' => $seriesTxt,
            ]);
        }

        // Ordenar: habilitadas primero, luego más recientes
        $operaciones = $operaciones->sort(function (array $a, array $b) {
            if ($a['habilitada'] !== $b['habilitada']) {
                return $a['habilitada'] ? -1 : 1;
            }
            return $b['ts'] <=> $a['ts'];
        })->values();

        // KPIs globales reales
        $totalPendientes = $operaciones->count();
        $totalHabilitadas = $operaciones->where('habilitada', true)->count();
        $totalBloqueadas = $operaciones->where('habilitada', false)->count();

        // Filtros de la barra superior
        $q = trim((string) $request->input('q', ''));
        $tipoFiltro = (string) $request->input('tipo', '');
        $estadoValFiltro = (string) $request->input('estado_validacion', '');

        $filtradas = $operaciones->filter(function (array $op) use ($q, $tipoFiltro, $estadoValFiltro) {
            if ($q !== '') {
                $needle = mb_strtolower($q);
                $hay = str_contains(mb_strtolower($op['codigo']), $needle)
                    || str_contains(mb_strtolower($op['cliente']), $needle)
                    || str_contains(mb_strtolower($op['cliente_ci']), $needle)
                    || str_contains(mb_strtolower($op['series_busqueda']), $needle);
                if (! $hay) {
                    return false;
                }
            }

            if ($tipoFiltro !== '') {
                if ($tipoFiltro === 'Reparación') {
                    if (! in_array($op['tipo_operacion'], ['Reparación', 'Devolución sin reparación'], true)) {
                        return false;
                    }
                } elseif ($op['tipo_operacion'] !== $tipoFiltro) {
                    return false;
                }
            }

            if ($estadoValFiltro === 'Habilitada' && ! $op['habilitada']) {
                return false;
            }
            if ($estadoValFiltro === 'Bloqueada' && $op['habilitada']) {
                return false;
            }

            return true;
        })->values();

        // Paginación limpia (10 por página)
        $perPage = 10;
        $currentPage = LengthAwarePaginator::resolveCurrentPage();
        $pageItems = $filtradas->slice(($currentPage - 1) * $perPage, $perPage)->values();
        $operacionesPaginadas = new LengthAwarePaginator(
            $pageItems,
            $filtradas->count(),
            $perPage,
            $currentPage,
            ['path' => $request->url(), 'query' => $request->query()]
        );

        $ultimasActas = EntregaActa::with(['asesor', 'ordenMaestra.cliente', 'reparacion.cliente', 'garantiaRma.cliente'])
            ->orderByDesc('id_entrega')
            ->limit(15)
            ->get();

        return view('preventa.entregas.index', compact(
            'operacionesPaginadas',
            'totalPendientes',
            'totalHabilitadas',
            'totalBloqueadas',
            'ultimasActas'
        ));
    }

    public function show(string $tipo, string $codigo): View
    {
        $detalle = $this->construirDetalleOperacion($tipo, $codigo);
        if (! $detalle) {
            abort(404);
        }

        return view('preventa.entregas.show', [
            'detalle' => $detalle,
            'tipo' => $detalle['tipo'],
            'codigo' => $detalle['codigo'],
            'diagnostico' => $detalle['diagnostico'],
            'orden' => $detalle['orden'],
            'reparacion' => $detalle['reparacion'],
            'rma' => $detalle['rma'],
            'progresoSeries' => $detalle['progresoSeries'],
            'seriesDisponiblesPorSku' => $detalle['seriesDisponiblesPorSku'],
            'urlMovil' => $detalle['urlMovil'],
            'qrSvg' => $detalle['qrSvg'],
            'clienteNombre' => $detalle['clienteNombre'],
            'clienteCi' => $detalle['clienteCi'],
        ]);
    }

    public function movilOrden(Request $request, OrdenMaestra $orden): View
    {
        if (! $request->hasValidSignature() || (int) $request->query('asesor') !== (int) Auth::id()) {
            abort(403, 'El enlace móvil de despacho expiró o pertenece a otro asesor.');
        }

        $orden->loadMissing('cliente');
        $progresoSeries = $this->entregaService->calcularProgresoSeriesVentaDirecta($orden);
        $seriesDisponiblesPorSku = $this->obtenerSeriesDisponiblesPorSku($orden, $progresoSeries);
        $evidencias = EvidenciaFotografica::where('tipo_origen', 'ORD')
            ->where('codigo_origen', $orden->codigo_ord)
            ->orderByDesc('id_evidencia')
            ->get();
        $evidenciasPorRuta = $evidencias->keyBy('ruta_archivo_webp');

        $urlActualFirmada = $request->fullUrl();

        return view('preventa.entregas.movil-orden', compact(
            'orden',
            'progresoSeries',
            'seriesDisponiblesPorSku',
            'evidencias',
            'evidenciasPorRuta',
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
        ], [
            'numero_serie.required' => 'Ingresa o selecciona el número de serie (S/N) de la unidad.',
            'foto_etiqueta.required' => 'Debes subir una fotografía legible de la etiqueta del número de serie (S/N) para poder confirmar.',
            'foto_etiqueta.file' => 'Debes subir una fotografía legible de la etiqueta del número de serie (S/N) para poder confirmar.',
            'foto_etiqueta.image' => 'El archivo adjunto debe ser una fotografía válida (JPG, PNG o WebP).',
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
            'tipo_receptor' => ['required', Rule::in(['Titular', 'Tercero autorizado'])],
            'observaciones' => ['nullable', 'string', 'max:1000'],
            'confirmacion_verificada' => ['accepted'],
        ], [
            'receptor_nombre.required' => 'Ingresa el nombre completo de la persona que recibe.',
            'receptor_ci.required' => 'Ingresa la cédula de identidad del receptor.',
            'tipo_receptor.required' => 'Selecciona el tipo de receptor.',
            'confirmacion_verificada.accepted' => 'Debes marcar la casilla de verificación de identidad y productos antes de confirmar.',
        ]);

        $tipo = strtolower($tipo);
        $codigo = strtoupper(trim($codigo));

        $tipoLabel = '';
        $itemsSerializados = [];
        $resumenSinSerie = [];

        try {
            if ($tipo === 'ord') {
                $orden = OrdenMaestra::with(['detalles.producto', 'unidadesSerializadas'])
                    ->where('codigo_ord', $codigo)
                    ->firstOrFail();

                $acta = $this->entregaService->confirmarEntregaOrden(
                    Auth::user(),
                    $orden,
                    $datos['receptor_nombre'],
                    $datos['receptor_ci'],
                    $datos['tipo_receptor'],
                    $datos['observaciones'] ?? null
                );

                $tipoLabel = $orden->tipo_orden === 'Ensamblaje' ? 'Ensamblaje' : 'Venta directa';
                $unidades = UnidadSerializada::with('producto')
                    ->where('codigo_ord', $orden->codigo_ord)
                    ->get();

                foreach ($unidades as $u) {
                    $itemsSerializados[] = [
                        'nombre' => $u->producto?->nombre ?? $u->sku,
                        'sku' => $u->sku,
                        'numero_serie' => $u->numero_serie,
                    ];
                }

                foreach ($orden->detalles as $det) {
                    if (! $det->producto?->requiere_serie) {
                        $resumenSinSerie[] = [
                            'nombre' => $det->producto?->nombre ?? $det->sku,
                            'sku' => $det->sku,
                            'cantidad' => (int) $det->cantidad,
                        ];
                    }
                }
            } elseif ($tipo === 'rep') {
                $rep = Reparacion::with('unidadesSerializadas.producto')
                    ->where('codigo_rep', $codigo)
                    ->firstOrFail();

                $tipoLabel = $rep->estado_tecnico === 'Preparada para Devolución'
                    ? 'Devolución sin reparación'
                    : 'Reparación';

                $acta = $this->entregaService->confirmarEntregaReparacion(
                    Auth::user(),
                    $rep,
                    $datos['receptor_nombre'],
                    $datos['receptor_ci'],
                    $datos['tipo_receptor'],
                    $datos['observaciones'] ?? null
                );

                foreach ($rep->unidadesSerializadas as $u) {
                    $itemsSerializados[] = [
                        'nombre' => $u->producto?->nombre ?? $u->sku,
                        'sku' => $u->sku,
                        'numero_serie' => $u->numero_serie,
                    ];
                }

                $resumenSinSerie[] = [
                    'nombre' => $rep->equipo_descripcion,
                    'sku' => $rep->codigo_rep,
                    'cantidad' => 1,
                ];
            } elseif ($tipo === 'rma') {
                $rma = GarantiaRma::with('producto')
                    ->where('codigo_rma', $codigo)
                    ->firstOrFail();

                $acta = $this->entregaService->confirmarEntregaRma(
                    Auth::user(),
                    $rma,
                    $datos['receptor_nombre'],
                    $datos['receptor_ci'],
                    $datos['tipo_receptor'],
                    $datos['observaciones'] ?? null
                );

                $tipoLabel = 'Garantía RMA';
                $itemsSerializados[] = [
                    'nombre' => $rma->producto?->nombre ?? $rma->sku,
                    'sku' => $rma->sku,
                    'numero_serie' => $rma->numero_serie_reemplazo ?? $rma->numero_serie_defectuoso,
                ];
            } else {
                abort(404);
            }
        } catch (DomainException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()
            ->route('preventa.entregas')
            ->with('entrega_registrada', [
                'id_entrega' => $acta->id_entrega,
                'codigo' => $codigo,
                'tipo_label' => $tipoLabel,
                'receptor_nombre' => $acta->receptor_nombre,
                'receptor_ci' => $acta->receptor_ci,
                'tipo_receptor' => $acta->tipo_receptor,
                'fecha_hora' => $acta->fecha_hora->format('d/m/Y H:i'),
                'asesor' => Auth::user()?->nombre_completo ?? 'Asesor de Ventas',
                'items_serializados' => $itemsSerializados,
                'resumen_sin_serie' => $resumenSinSerie,
            ]);
    }

    public function acta(EntregaActa $entrega): View
    {
        $relaciones = ['asesor'];

        if ($entrega->codigo_rep) {
            $relaciones = array_merge($relaciones, [
                'reparacion.cliente',
                'reparacion.tecnico',
                'reparacion.presupuestos' => fn ($q) => $q->with(['detallesRepuestos.producto', 'asesorDecision'])->orderBy('id_presupuesto'),
                'reparacion.intervencionesTecnicas' => fn ($q) => $q->with('tecnico')->orderByDesc('id_intervencion'),
                'reparacion.unidadesSerializadas.producto',
            ]);
        }

        if ($entrega->codigo_ord) {
            $relaciones = array_merge($relaciones, [
                'ordenMaestra.cliente',
                'ordenMaestra.detalles.producto',
                'ordenMaestra.unidadesSerializadas',
                'ordenMaestra.intervencionesTecnicas' => fn ($q) => $q->with('tecnico')->orderByDesc('id_intervencion'),
            ]);
        }

        if ($entrega->codigo_rma) {
            $relaciones = array_merge($relaciones, [
                'garantiaRma.cliente',
                'garantiaRma.producto',
                'garantiaRma.proveedor',
                'garantiaRma.ordenOrigen',
                'garantiaRma.reparacionOrigen',
            ]);
        }

        $entrega->load($relaciones);

        $autorizacionesConsumo = collect();
        if ($entrega->codigo_rep) {
            $autorizacionesConsumo = AutorizacionExcepcional::with('producto')
                ->where('tipo_operacion', 'Consumo interno')
                ->where('documento_origen', $entrega->codigo_rep)
                ->whereIn('estado', ['Aprobada', 'Aprobada Pendiente', 'Ejecutada'])
                ->orderBy('fecha_solicitud')
                ->get();
        }

        $ultimaIntervencion = $entrega->reparacion?->intervencionesTecnicas?->first()
            ?? $entrega->ordenMaestra?->intervencionesTecnicas?->first();

        $tipoOrigenEv = $entrega->codigo_ord ? 'ORD' : ($entrega->codigo_rep ? 'REP' : 'RMA');
        $codigoOrigenEv = $entrega->codigo_ord ?? $entrega->codigo_rep ?? $entrega->codigo_rma;

        $evidenciasRaw = $codigoOrigenEv
            ? EvidenciaFotografica::where('tipo_origen', $tipoOrigenEv)
                ->where('codigo_origen', $codigoOrigenEv)
                ->orderByDesc('id_evidencia')
                ->get()
            : collect();

        $unidadesConFoto = collect();
        if ($entrega->ordenMaestra) {
            $unidadesConFoto = $entrega->ordenMaestra->unidadesSerializadas
                ->loadMissing('producto')
                ->filter(fn ($u) => ! empty($u->url_foto_etiqueta))
                ->values();
        } elseif ($entrega->reparacion) {
            $unidadesConFoto = $entrega->reparacion->unidadesSerializadas
                ->filter(fn ($u) => ! empty($u->url_foto_etiqueta))
                ->values();
        }

        $evidenciasPorRuta = $evidenciasRaw->keyBy('ruta_archivo_webp');
        $evidenciasFotos = collect();
        $rutasVistas = [];

        foreach ($unidadesConFoto as $u) {
            $ruta = (string) $u->url_foto_etiqueta;
            $ev = $evidenciasPorRuta->get($ruta);
            $rutasVistas[$ruta] = true;

            $evidenciasFotos->push([
                'url' => asset('storage/' . $ruta),
                'numero_serie' => $u->numero_serie,
                'sku' => $u->sku,
                'nombre' => $u->producto?->nombre ?? $u->sku,
                'tipo_foto' => $ev?->tipo_foto ?? 'Etiqueta S/N',
                'peso_kb' => $ev?->peso_kb ? (int) $ev->peso_kb : null,
                'fecha_hora' => $ev?->fecha_hora?->format('d/m/Y H:i') ?? '',
            ]);
        }

        foreach ($evidenciasRaw as $ev) {
            $ruta = (string) $ev->ruta_archivo_webp;
            if ($ruta === '' || isset($rutasVistas[$ruta])) {
                continue;
            }
            $rutasVistas[$ruta] = true;

            $evidenciasFotos->push([
                'url' => asset('storage/' . $ruta),
                'numero_serie' => null,
                'sku' => null,
                'nombre' => $ev->tipo_foto ?: 'Evidencia fotográfica',
                'tipo_foto' => $ev->tipo_foto ?: 'Evidencia fotográfica',
                'peso_kb' => $ev->peso_kb ? (int) $ev->peso_kb : null,
                'fecha_hora' => $ev->fecha_hora?->format('d/m/Y H:i') ?? '',
            ]);
        }

        return view('preventa.entregas.acta', compact(
            'entrega',
            'autorizacionesConsumo',
            'ultimaIntervencion',
            'evidenciasFotos'
        ));
    }

    private function construirDetalleOperacion(string $tipo, string $codigo): ?array
    {
        $tipo = strtolower($tipo);
        $codigo = strtoupper(trim($codigo));
        $diagnostico = $this->entregaService->diagnosticarEstadoEntrega($tipo, $codigo);

        $orden = null;
        $reparacion = null;
        $rma = null;
        $actaRegistrada = null;
        $progresoSeries = null;
        $seriesDisponiblesPorSku = collect();
        $evidenciasEtiquetas = collect();
        $urlMovil = null;
        $qrSvg = null;
        $clienteNombre = '';
        $clienteCi = '';
        $tipoOperacionLabel = '';
        $estadoFinanciero = '';
        $estadoTecnico = '';
        $filasProductos = [];

        if ($tipo === 'ord') {
            $orden = OrdenMaestra::with(['cliente', 'detalles.producto'])->where('codigo_ord', $codigo)->first();
            if (! $orden) {
                return null;
            }
            $actaRegistrada = EntregaActa::with('asesor')
                ->where('codigo_ord', $orden->codigo_ord)
                ->latest('id_entrega')
                ->first();
            $clienteNombre = $orden->cliente?->nombre_razon_social ?? '';
            $clienteCi = $orden->cliente?->ci_nit ?? '';
            $tipoOperacionLabel = $orden->tipo_orden === 'Ensamblaje' ? 'Ensamblaje' : 'Venta directa';
            $estadoFinanciero = $orden->estado_financiero;
            $estadoTecnico = $orden->tipo_orden === 'Ensamblaje' ? $orden->estado_tecnico : 'No aplica';
            $progresoSeries = $this->entregaService->calcularProgresoSeriesVentaDirecta($orden);

            $evidenciasPorRuta = EvidenciaFotografica::where('tipo_origen', 'ORD')
                ->where('codigo_origen', $orden->codigo_ord)
                ->orderByDesc('id_evidencia')
                ->get()
                ->keyBy('ruta_archivo_webp');

            foreach ($progresoSeries['items'] as $it) {
                if (! $it['requiere_serie']) {
                    $filasProductos[] = [
                        'nombre' => $it['nombre'],
                        'sku' => $it['sku'],
                        'marca' => $it['marca'] ?? '',
                        'cantidad' => $it['cantidad_requerida'],
                        'requiere_serie' => false,
                        'sn' => null,
                        'pendiente' => false,
                        'cantidad_requerida' => $it['cantidad_requerida'],
                        'cantidad_registrada' => $it['cantidad_requerida'],
                        'pendientes_sku' => 0,
                        'verificacion' => 'No requiere S/N',
                        'verificacion_ok' => true,
                        'tiene_foto' => false,
                        'foto_url' => null,
                        'foto_peso_kb' => null,
                        'foto_aplica' => false,
                    ];
                } else {
                    $regs = $it['unidades_registradas'];
                    $cantReg = count($regs);

                    foreach ($regs as $u) {
                        $tieneFoto = ! empty($u->url_foto_etiqueta);
                        $fotoUrl = $tieneFoto ? asset('storage/' . $u->url_foto_etiqueta) : null;
                        $ev = $tieneFoto ? $evidenciasPorRuta->get($u->url_foto_etiqueta) : null;

                        $filasProductos[] = [
                            'nombre' => $it['nombre'],
                            'sku' => $it['sku'],
                            'marca' => $it['marca'] ?? '',
                            'cantidad' => 1,
                            'requiere_serie' => true,
                            'sn' => $u->numero_serie,
                            'pendiente' => false,
                            'cantidad_requerida' => $it['cantidad_requerida'],
                            'cantidad_registrada' => $cantReg,
                            'pendientes_sku' => $it['pendientes'],
                            'verificacion' => 'Coincide',
                            'verificacion_ok' => true,
                            'tiene_foto' => $tieneFoto,
                            'foto_url' => $fotoUrl,
                            'foto_peso_kb' => $ev?->peso_kb ? (int) $ev->peso_kb : null,
                            'foto_aplica' => true,
                        ];

                        if ($tieneFoto && $fotoUrl) {
                            $evidenciasEtiquetas->push([
                                'url' => $fotoUrl,
                                'numero_serie' => $u->numero_serie,
                                'sku' => $it['sku'],
                                'nombre' => $it['nombre'],
                                'peso_kb' => $ev?->peso_kb ? (int) $ev->peso_kb : null,
                                'fecha_hora' => $ev?->fecha_hora?->format('d/m/Y H:i') ?? '',
                            ]);
                        }
                    }

                    if ($it['pendientes'] > 0) {
                        $filasProductos[] = [
                            'nombre' => $it['nombre'],
                            'sku' => $it['sku'],
                            'marca' => $it['marca'] ?? '',
                            'cantidad' => $it['pendientes'],
                            'requiere_serie' => true,
                            'sn' => null,
                            'pendiente' => true,
                            'cantidad_requerida' => $it['cantidad_requerida'],
                            'cantidad_registrada' => $cantReg,
                            'pendientes_sku' => $it['pendientes'],
                            'verificacion' => 'Pendiente S/N',
                            'verificacion_ok' => false,
                            'tiene_foto' => false,
                            'foto_url' => null,
                            'foto_peso_kb' => null,
                            'foto_aplica' => true,
                        ];
                    }
                }
            }

            if ($orden->tipo_orden === 'Venta Directa' && ! $progresoSeries['completo'] && $diagnostico['habilitado']) {
                $seriesDisponiblesPorSku = $this->obtenerSeriesDisponiblesPorSku($orden, $progresoSeries);

                $urlMovil = $this->entregaService->generarUrlMovilEntrega($orden, Auth::user());
                $qrSvg = $this->qrSvgService->generarSvg($urlMovil, 210);
            }
        } elseif ($tipo === 'rep') {
            $reparacion = Reparacion::with(['cliente', 'unidadesSerializadas.producto'])
                ->where('codigo_rep', $codigo)
                ->first();
            if (! $reparacion) {
                return null;
            }
            $actaRegistrada = EntregaActa::with('asesor')
                ->where('codigo_rep', $reparacion->codigo_rep)
                ->latest('id_entrega')
                ->first();
            $clienteNombre = $reparacion->cliente?->nombre_razon_social ?? '';
            $clienteCi = $reparacion->cliente?->ci_nit ?? '';
            $tipoOperacionLabel = $reparacion->estado_tecnico === 'Preparada para Devolución'
                ? 'Devolución sin reparación'
                : 'Reparación';
            $estadoFinanciero = $reparacion->estado_financiero;
            $estadoTecnico = $reparacion->estado_tecnico;

            $evidenciasRepPorRuta = EvidenciaFotografica::where('tipo_origen', 'REP')
                ->where('codigo_origen', $reparacion->codigo_rep)
                ->orderByDesc('id_evidencia')
                ->get()
                ->keyBy('ruta_archivo_webp');

            $filasProductos[] = [
                'nombre' => $reparacion->equipo_descripcion,
                'sku' => $reparacion->codigo_rep,
                'marca' => '',
                'cantidad' => 1,
                'requiere_serie' => false,
                'sn' => 'Equipo de cliente',
                'pendiente' => false,
                'cantidad_requerida' => 1,
                'cantidad_registrada' => 1,
                'pendientes_sku' => 0,
                'verificacion' => 'Revisado',
                'verificacion_ok' => true,
                'tiene_foto' => false,
                'foto_url' => null,
                'foto_peso_kb' => null,
                'foto_aplica' => false,
            ];

            foreach ($reparacion->unidadesSerializadas as $u) {
                $tieneFoto = ! empty($u->url_foto_etiqueta);
                $fotoUrl = $tieneFoto ? asset('storage/' . $u->url_foto_etiqueta) : null;
                $ev = $tieneFoto ? $evidenciasRepPorRuta->get($u->url_foto_etiqueta) : null;

                $filasProductos[] = [
                    'nombre' => 'Repuesto: ' . ($u->producto?->nombre ?? $u->sku),
                    'sku' => $u->sku,
                    'marca' => $u->producto?->marca ?? '',
                    'cantidad' => 1,
                    'requiere_serie' => true,
                    'sn' => $u->numero_serie,
                    'pendiente' => false,
                    'cantidad_requerida' => 1,
                    'cantidad_registrada' => 1,
                    'pendientes_sku' => 0,
                    'verificacion' => 'Coincide',
                    'verificacion_ok' => true,
                    'tiene_foto' => $tieneFoto,
                    'foto_url' => $fotoUrl,
                    'foto_peso_kb' => $ev?->peso_kb ? (int) $ev->peso_kb : null,
                    'foto_aplica' => true,
                ];

                if ($tieneFoto && $fotoUrl) {
                    $evidenciasEtiquetas->push([
                        'url' => $fotoUrl,
                        'numero_serie' => $u->numero_serie,
                        'sku' => $u->sku,
                        'nombre' => 'Repuesto: ' . ($u->producto?->nombre ?? $u->sku),
                        'peso_kb' => $ev?->peso_kb ? (int) $ev->peso_kb : null,
                        'fecha_hora' => $ev?->fecha_hora?->format('d/m/Y H:i') ?? '',
                    ]);
                }
            }
        } elseif ($tipo === 'rma') {
            $rma = GarantiaRma::with(['cliente', 'producto'])->where('codigo_rma', $codigo)->first();
            if (! $rma) {
                return null;
            }
            $actaRegistrada = EntregaActa::with('asesor')
                ->where('codigo_rma', $rma->codigo_rma)
                ->latest('id_entrega')
                ->first();
            $clienteNombre = $rma->cliente?->nombre_razon_social ?? '';
            $clienteCi = $rma->cliente?->ci_nit ?? '';
            $tipoOperacionLabel = 'Garantía RMA';
            $estadoFinanciero = 'Garantía';
            $estadoTecnico = $rma->estado;

            $filasProductos[] = [
                'nombre' => ($rma->producto?->nombre ?? $rma->sku) . ' (' . ($rma->tipo_resolucion ?? 'Resuelto') . ')',
                'sku' => $rma->sku,
                'marca' => $rma->producto?->marca ?? '',
                'cantidad' => 1,
                'requiere_serie' => true,
                'sn' => $rma->numero_serie_reemplazo ?? $rma->numero_serie_defectuoso,
                'pendiente' => false,
                'cantidad_requerida' => 1,
                'cantidad_registrada' => 1,
                'pendientes_sku' => 0,
                'verificacion' => 'Coincide',
                'verificacion_ok' => true,
                'tiene_foto' => false,
                'foto_url' => null,
                'foto_peso_kb' => null,
                'foto_aplica' => false,
            ];
        } else {
            return null;
        }

        return compact(
            'tipo',
            'codigo',
            'diagnostico',
            'orden',
            'reparacion',
            'rma',
            'actaRegistrada',
            'progresoSeries',
            'seriesDisponiblesPorSku',
            'evidenciasEtiquetas',
            'urlMovil',
            'qrSvg',
            'clienteNombre',
            'clienteCi',
            'tipoOperacionLabel',
            'estadoFinanciero',
            'estadoTecnico',
            'filasProductos'
        );
    }

    private function obtenerSeriesDisponiblesPorSku(OrdenMaestra $orden, array $progresoSeries): Collection
    {
        $skus = collect($progresoSeries['items'] ?? [])
            ->where('requiere_serie', true)
            ->pluck('sku')
            ->unique()
            ->values()
            ->all();

        if (empty($skus)) {
            return collect();
        }

        return UnidadSerializada::whereIn('sku', $skus)
            ->where(function ($query) use ($orden): void {
                $query->where(function ($disponible): void {
                    $disponible->where('estado', 'Disponible')
                        ->whereNull('codigo_ord')
                        ->whereNull('codigo_rep')
                        ->whereNull('codigo_rma');
                })->orWhere(function ($reservada) use ($orden): void {
                    $reservada->where('estado', 'Reservada')
                        ->where('codigo_ord', $orden->codigo_ord)
                        ->whereNull('url_foto_etiqueta');
                });
            })
            ->orderBy('numero_serie')
            ->get()
            ->groupBy('sku');
    }
}
