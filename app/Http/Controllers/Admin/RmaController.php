<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AutorizacionExcepcional;
use App\Models\BitacoraAuditoria;
use App\Models\Cliente;
use App\Models\DetalleCompra;
use App\Models\EvidenciaFotografica;
use App\Models\GarantiaRma;
use App\Models\OrdenMaestra;
use App\Models\Producto;
use App\Models\Proveedor;
use App\Models\Reparacion;
use App\Models\UnidadSerializada;
use App\Services\BitacoraService;
use App\Services\CodigoGeneratorService;
use App\Services\ImagenWebpService;
use App\Services\RmaService;
use DomainException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class RmaController extends Controller
{
    public function __construct(
        private readonly RmaService $rmaService,
        private readonly ImagenWebpService $imagenWebpService,
        private readonly CodigoGeneratorService $codigoGenerator,
        private readonly BitacoraService $bitacoraService
    ) {}

    public function index(Request $request): View
    {
        $termino = trim((string) $request->input('q', $request->input('buscar', '')));
        $estadoFiltro = trim((string) $request->input('estado', ''));

        $casosRma = $this->construirQueryRma($request)
            ->paginate(10)
            ->withQueryString();

        // Evidencias fotográficas de la página actual en una sola consulta
        $codigosPagina = $casosRma->getCollection()->pluck('codigo_rma')->all();
        $evidenciasPorRma = count($codigosPagina) > 0
            ? EvidenciaFotografica::where('tipo_origen', 'RMA')
                ->whereIn('codigo_origen', $codigosPagina)
                ->orderByDesc('fecha_hora')
                ->get()
                ->groupBy('codigo_origen')
            : collect();

        // Órdenes REP escaladas por Taller sin RMA abierto aún
        $repEscaladas = Reparacion::with('cliente')
            ->where('estado_tecnico', 'Derivada a RMA')
            ->whereDoesntHave('garantiasRma')
            ->orderByDesc('fecha_ingreso')
            ->get();

        // KPIs reales
        $countCuarentena = GarantiaRma::where('estado', 'En Cuarentena')->count();
        $countProveedor = GarantiaRma::where('estado', 'En Gestión con Proveedor')->count();
        $totalRma = GarantiaRma::count();

        // Alias de compatibilidad
        $kpiCuarentena = $countCuarentena;
        $kpiProveedor = $countProveedor;
        $kpiResueltos = GarantiaRma::where('estado', 'Resuelto')->count();
        $kpiCerrados = GarantiaRma::where('estado', 'Cerrado')->count();
        $expedientes = $casosRma;

        $proveedores = Proveedor::where('estado', 'Activo')->orderBy('razon_social')->get();
        $productos = Producto::where('estado', 'Activo')->orderBy('nombre')->get();
        $clientes = Cliente::orderBy('nombre_razon_social')->get();
        $ordenesRecientes = OrdenMaestra::with('cliente')
            ->orderByDesc('fecha_hora')
            ->limit(40)
            ->get(['codigo_ord', 'id_cliente', 'fecha_hora']);

        return view('admin.rma.index', compact(
            'casosRma',
            'expedientes',
            'evidenciasPorRma',
            'repEscaladas',
            'countCuarentena',
            'countProveedor',
            'totalRma',
            'kpiCuarentena',
            'kpiProveedor',
            'kpiResueltos',
            'kpiCerrados',
            'proveedores',
            'productos',
            'clientes',
            'ordenesRecientes',
            'termino',
            'estadoFiltro'
        ));
    }

    public function exportar(Request $request): StreamedResponse
    {
        $registros = $this->construirQueryRma($request)->get();
        $nombreArchivo = 'infometa_garantias_rma_' . now()->format('Ymd_His') . '.csv';

        return response()->streamDownload(function () use ($registros): void {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");

            fputcsv($out, [
                'Fecha',
                'Nro. RMA',
                'Origen',
                'SKU',
                'Producto',
                'Nro. Serie (S/N)',
                'Cliente Origen',
                'Orden Origen',
                'Proveedor',
                'Falla Reportada',
                'Dictamen',
                'Resolución',
                'Estado',
            ], ';');

            foreach ($registros as $rma) {
                fputcsv($out, [
                    $rma->created_at?->format('d/m/Y') ?? '',
                    $rma->codigo_rma,
                    $rma->origen,
                    $rma->sku,
                    $rma->producto?->nombre ?? $rma->sku,
                    $rma->numero_serie_defectuoso ?: 'Sin S/N',
                    $rma->cliente?->nombre_razon_social ?? 'Stock Propio InfoMeta',
                    $rma->codigo_ord_origen ?? $rma->codigo_rep_origen ?? '—',
                    $rma->proveedor?->razon_social ?? '—',
                    $rma->descripcion_falla,
                    $rma->dictamen_proveedor,
                    $rma->tipo_resolucion ?? 'En evaluación',
                    $rma->estado,
                ], ';');
            }

            fclose($out);
        }, $nombreArchivo, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function trazabilidad(Request $request): JsonResponse
    {
        $resultados = $this->rmaService->buscarTrazabilidad((string) $request->query('q', ''));

        return response()->json(['resultados' => $resultados]);
    }

    public function store(Request $request): RedirectResponse
    {
        $origenInput = (string) $request->input('origen_producto', $request->input('origen', 'cliente'));
        $origenNormalizado = match ($origenInput) {
            'stock_propio', 'Stock Propio' => 'Stock Propio',
            default => 'Devolución de Cliente',
        };

        $sku = trim((string) $request->input('sku', $request->input('id_producto', '')));
        $sn = trim((string) $request->input('numero_serie', $request->input('numero_serie_defectuoso', '')));
        $codigoOrd = strtoupper(trim((string) $request->input('codigo_ord', $request->input('codigo_ord_origen', ''))));
        $codigoRep = strtoupper(trim((string) $request->input('codigo_rep_origen', '')));

        $request->merge([
            'origen' => $origenNormalizado,
            'sku' => $sku,
            'numero_serie_defectuoso' => $sn !== '' ? $sn : null,
            'codigo_ord_origen' => $codigoOrd !== '' ? $codigoOrd : null,
            'codigo_rep_origen' => $codigoRep !== '' ? $codigoRep : null,
        ]);

        $datos = $request->validate([
            'origen' => ['required', Rule::in(['Devolución de Cliente', 'Stock Propio'])],
            'codigo_ord_origen' => ['nullable', 'exists:orden_maestra,codigo_ord'],
            'codigo_rep_origen' => ['nullable', 'exists:reparacion,codigo_rep'],
            'id_cliente' => ['nullable', 'exists:cliente,id_cliente'],
            'sku' => ['required', 'exists:producto,sku'],
            'numero_serie_defectuoso' => ['nullable', 'string', 'max:100'],
            'id_proveedor' => ['nullable', 'exists:proveedor,id_proveedor'],
            'estado_fisico_accesorios' => ['nullable', 'string', 'max:1000'],
            'descripcion_falla' => ['required', 'string', 'min:5', 'max:2000'],
            'evaluacion_tecnica' => ['nullable', 'string', 'max:2000'],
            'solicitar_verificacion_taller' => ['nullable', 'boolean'],
            'evidencias' => ['nullable', 'array', 'max:5'],
            'evidencias.*' => ['file', 'image', 'max:5120'],
        ], [
            'sku.required' => 'Selecciona el producto defectuoso a aislar.',
            'codigo_ord_origen.exists' => 'La orden ingresada no existe en el sistema. Verifica el código ORD.',
            'descripcion_falla.required' => 'Describe la falla reportada antes de aislar el producto.',
            'descripcion_falla.min' => 'La descripción de la falla debe tener al menos 5 caracteres.',
            'evidencias.*.image' => 'Todas las evidencias adjuntas deben ser imágenes válidas.',
        ]);

        if ($origenNormalizado === 'Devolución de Cliente' && empty($datos['id_cliente']) && ! empty($datos['codigo_ord_origen'])) {
            $ord = OrdenMaestra::find($datos['codigo_ord_origen']);
            if ($ord) {
                $datos['id_cliente'] = $ord->id_cliente;
            }
        }

        if ($origenNormalizado === 'Devolución de Cliente' && empty($datos['id_cliente'])) {
            return back()
                ->withInput()
                ->withErrors(['id_cliente' => 'Selecciona el cliente origen cuando se trata de una devolución de cliente.']);
        }

        $idProveedor = $datos['id_proveedor'] ?? $this->resolverProveedorParaRma($datos['sku'], $datos['numero_serie_defectuoso'] ?? null);
        if (! $idProveedor) {
            return back()
                ->withInput()
                ->with('error', 'No existe un proveedor activo registrado para vincular el expediente RMA.');
        }
        $datos['id_proveedor'] = $idProveedor;

        $notas = [];
        if (! empty($datos['estado_fisico_accesorios'])) {
            $notas[] = 'Estado físico y accesorios: ' . trim($datos['estado_fisico_accesorios']);
        }
        if (! empty($datos['evaluacion_tecnica'])) {
            $notas[] = trim($datos['evaluacion_tecnica']);
        }
        if ($request->boolean('solicitar_verificacion_taller')) {
            $notas[] = '[Verificación técnica solicitada al Taller]';
        }
        $datos['evaluacion_tecnica'] = count($notas) > 0 ? implode("\n", $notas) : null;

        try {
            $rma = $this->rmaService->crearRma(Auth::user(), $datos);
        } catch (DomainException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        if ($request->hasFile('evidencias')) {
            foreach ($request->file('evidencias') as $archivo) {
                try {
                    $procesada = $this->imagenWebpService->procesarYGuardar($archivo, 'rma');
                    EvidenciaFotografica::create([
                        'tipo_origen' => 'RMA',
                        'codigo_origen' => $rma->codigo_rma,
                        'tipo_foto' => 'Recepción Falla',
                        'ruta_archivo_webp' => $procesada['ruta_archivo_webp'],
                        'peso_kb' => $procesada['peso_kb'],
                        'fecha_hora' => now(),
                    ]);
                } catch (DomainException) {
                    // Continúa sin abortar el aislamiento confirmado
                }
            }
        }

        return redirect()
            ->route('admin.rma.show', $rma->codigo_rma)
            ->with('success', "Expediente {$rma->codigo_rma} registrado y unidad aislada en cuarentena.");
    }

    public function show(GarantiaRma $rma): View
    {
        $rma->load([
            'cliente',
            'producto.categoria',
            'proveedor',
            'administrador',
            'ordenOrigen.cliente',
            'reparacionOrigen.tecnico',
            'entregasActas.asesor',
            'cobrosPagos',
        ]);

        $autorizaciones = AutorizacionExcepcional::with(['solicitante', 'administradorResolutor'])
            ->where('documento_origen', $rma->codigo_rma)
            ->orderByDesc('fecha_solicitud')
            ->get();

        $evidencias = EvidenciaFotografica::where('tipo_origen', 'RMA')
            ->where('codigo_origen', $rma->codigo_rma)
            ->orderByDesc('fecha_hora')
            ->get();

        $codigosAudit = array_merge([$rma->codigo_rma], $autorizaciones->pluck('codigo_aut')->all());
        $bitacoraEventos = BitacoraAuditoria::with('usuario')
            ->whereIn('documento_origen', $codigosAudit)
            ->orderBy('fecha_hora')
            ->get();

        $productosDisponibles = Producto::where('estado', 'Activo')
            ->where('stock_disponible', '>', 0)
            ->orderByRaw('CASE WHEN sku = ? THEN 0 ELSE 1 END', [$rma->sku])
            ->orderBy('nombre')
            ->get(['sku', 'nombre', 'marca', 'stock_disponible', 'requiere_serie']);

        $skusDisponibles = $productosDisponibles->pluck('sku')->all();
        $seriesPorSku = count($skusDisponibles) > 0
            ? UnidadSerializada::where('estado', 'Disponible')
                ->whereIn('sku', $skusDisponibles)
                ->orderBy('numero_serie')
                ->get(['sku', 'numero_serie'])
                ->groupBy('sku')
                ->map(fn ($items) => $items->pluck('numero_serie')->values()->all())
                ->all()
            : [];

        $seriesSanasDisponibles = UnidadSerializada::where('sku', $rma->sku)
            ->where('estado', 'Disponible')
            ->orderBy('numero_serie')
            ->get();

        $proveedores = Proveedor::where('estado', 'Activo')->orderBy('razon_social')->get();

        $timeline = $this->construirHistorialRma($rma, $autorizaciones, $bitacoraEventos);

        return view('admin.rma.show', compact(
            'rma',
            'autorizaciones',
            'evidencias',
            'bitacoraEventos',
            'productosDisponibles',
            'seriesPorSku',
            'seriesSanasDisponibles',
            'proveedores',
            'timeline'
        ));
    }

    public function reportePdf(GarantiaRma $rma): View
    {
        $rma->load(['cliente', 'producto', 'proveedor', 'administrador', 'ordenOrigen', 'reparacionOrigen']);
        $evidencias = EvidenciaFotografica::where('tipo_origen', 'RMA')
            ->where('codigo_origen', $rma->codigo_rma)
            ->orderByDesc('fecha_hora')
            ->get();

        return view('admin.rma.reporte-pdf', compact('rma', 'evidencias'));
    }

    public function actualizarSeguimiento(Request $request, GarantiaRma $rma): RedirectResponse
    {
        $datos = $request->validate([
            'referencia_reclamo' => ['nullable', 'string', 'max:100'],
            'evaluacion_tecnica' => ['nullable', 'string', 'max:2000'],
        ]);

        if (
            $rma->estado === 'En Cuarentena'
            && ! empty($datos['referencia_reclamo'])
            && $datos['referencia_reclamo'] !== $rma->referencia_reclamo
        ) {
            try {
                $this->rmaService->registrarEnvioProveedor(Auth::user(), $rma, $datos['referencia_reclamo']);
            } catch (DomainException $e) {
                return back()->with('error', $e->getMessage());
            }
        }

        $actualizacion = [];
        if (array_key_exists('evaluacion_tecnica', $datos)) {
            $actualizacion['evaluacion_tecnica'] = trim((string) ($datos['evaluacion_tecnica'] ?? '')) ?: null;
        }
        if (! empty($datos['referencia_reclamo']) && $rma->estado !== 'En Cuarentena') {
            $actualizacion['referencia_reclamo'] = trim($datos['referencia_reclamo']);
        }
        if (! empty($actualizacion)) {
            $rma->update($actualizacion);
        }

        return redirect()
            ->route('admin.rma.show', $rma->codigo_rma)
            ->with('success', "Seguimiento actualizado para {$rma->codigo_rma}.");
    }

    public function enviarProveedor(Request $request, GarantiaRma $rma): RedirectResponse
    {
        $datos = $request->validate([
            'id_proveedor' => ['nullable', 'exists:proveedor,id_proveedor'],
            'referencia_reclamo' => ['required', 'string', 'max:100'],
            'observaciones_envio' => ['nullable', 'string', 'max:1500'],
            'generar_reporte_pdf' => ['nullable', 'boolean'],
        ], [
            'referencia_reclamo.required' => 'Ingresa la guía o referencia de reclamo del proveedor.',
        ]);

        try {
            $this->rmaService->registrarEnvioProveedor(
                Auth::user(),
                $rma,
                $datos['referencia_reclamo'],
                isset($datos['id_proveedor']) ? (int) $datos['id_proveedor'] : null,
                $datos['observaciones_envio'] ?? null
            );
        } catch (DomainException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        $redirect = $this->redirigirSegunOrigen($request, $rma)
            ->with('success', "Expediente {$rma->codigo_rma} actualizado a «En Gestión con Proveedor».");

        if ($request->boolean('generar_reporte_pdf')) {
            $redirect->with('abrir_reporte_pdf', route('admin.rma.reporte-pdf', $rma->codigo_rma));
        }

        return $redirect;
    }

    public function registrarRespuesta(Request $request, GarantiaRma $rma): RedirectResponse
    {
        $datos = $request->validate([
            'dictamen_proveedor' => ['required', Rule::in(['Aceptado', 'Rechazado'])],
            'tipo_resolucion' => ['required', Rule::in([
                'Reemplazo',
                'Reparación',
                'Nota de Crédito',
                'Devolución sin solución favorable',
            ])],
            'numero_serie_reemplazo' => ['nullable', 'string', 'max:100'],
            'condicion_recibida' => ['required', Rule::in(['apta', 'no_apta'])],
            'destino_unidad' => ['required', Rule::in([
                'entrega_cliente',
                'reembolso_caja',
                'reingreso_stock',
                'baja_definitiva',
            ])],
            'detalle_proveedor' => ['required', 'string', 'min:5', 'max:2000'],
        ], [
            'detalle_proveedor.required' => 'Ingresa el detalle y respaldo de la respuesta del proveedor.',
            'detalle_proveedor.min' => 'El detalle del proveedor debe tener al menos 5 caracteres.',
        ]);

        if (
            $datos['dictamen_proveedor'] === 'Aceptado'
            && $datos['tipo_resolucion'] === 'Reemplazo'
            && empty(trim((string) ($datos['numero_serie_reemplazo'] ?? '')))
        ) {
            return back()
                ->withInput()
                ->withErrors(['numero_serie_reemplazo' => 'Ingresa el nuevo número de serie (S/N) de la unidad de reemplazo.']);
        }

        $destinosTexto = [
            'entrega_cliente' => 'Entrega al cliente (Entregas)',
            'reembolso_caja' => 'Reembolso en Caja (AUT)',
            'reingreso_stock' => 'Reingreso a Stock Propio',
            'baja_definitiva' => 'Baja definitiva',
        ];
        $condTexto = $datos['condicion_recibida'] === 'apta'
            ? 'Verificada · Unidad apta'
            : 'Con observaciones / No apta';

        $resumenNota = "[Respuesta proveedor · {$condTexto} · Destino: " . ($destinosTexto[$datos['destino_unidad']] ?? $datos['destino_unidad']) . '] ' . trim($datos['detalle_proveedor']);
        $notaPrevia = trim((string) ($rma->evaluacion_tecnica ?? ''));
        $notaCompleta = $notaPrevia !== '' ? ($notaPrevia . "\n" . $resumenNota) : $resumenNota;

        $payloadServicio = [
            'dictamen_proveedor' => $datos['dictamen_proveedor'],
            'tipo_resolucion' => $datos['dictamen_proveedor'] === 'Rechazado'
                ? 'Devolución sin solución favorable'
                : $datos['tipo_resolucion'],
            'numero_serie_reemplazo' => $datos['numero_serie_reemplazo'] ?? null,
            'evaluacion_tecnica' => $notaCompleta,
            'condicion_apta' => $datos['condicion_recibida'] === 'apta',
            'generar_aut_reembolso' => $datos['destino_unidad'] === 'reembolso_caja' || $datos['tipo_resolucion'] === 'Nota de Crédito',
        ];

        try {
            $this->rmaService->registrarDictamenProveedor(Auth::user(), $rma, $payloadServicio);
        } catch (DomainException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        $mensaje = $datos['condicion_recibida'] === 'no_apta' && $datos['dictamen_proveedor'] === 'Aceptado'
            ? "Se registraron observaciones en {$rma->codigo_rma}; el reclamo permanece abierto con el proveedor."
            : "Resolución guardada para {$rma->codigo_rma}. Expediente actualizado a Resuelto y listo para entrega.";

        return redirect()
            ->route('admin.rma.show', $rma->codigo_rma)
            ->with('success', $mensaje);
    }

    public function dictamen(Request $request, GarantiaRma $rma): RedirectResponse
    {
        $datos = $request->validate([
            'dictamen_proveedor' => ['required', Rule::in(['Aceptado', 'Rechazado'])],
            'tipo_resolucion' => ['required', Rule::in([
                'Reemplazo',
                'Reparación',
                'Nota de Crédito',
                'Devolución sin solución favorable',
            ])],
            'numero_serie_reemplazo' => ['nullable', 'string', 'max:100'],
            'evaluacion_tecnica' => ['nullable', 'string', 'max:2000'],
            'condicion_apta' => ['nullable', 'boolean'],
            'generar_aut_reembolso' => ['nullable', 'boolean'],
        ]);

        try {
            $this->rmaService->registrarDictamenProveedor(Auth::user(), $rma, $datos);
        } catch (DomainException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return $this->redirigirSegunOrigen($request, $rma)
            ->with('success', "Resolución registrada correctamente para {$rma->codigo_rma}.");
    }

    public function solicitarAut(Request $request, GarantiaRma $rma): RedirectResponse
    {
        $datos = $request->validate([
            'tipo_operacion' => ['required', Rule::in(['Reemplazo RMA', 'Reembolso'])],
            'justificacion_solicitud' => ['required', 'string', 'min:10', 'max:1000'],
        ]);

        try {
            $aut = $this->rmaService->solicitarAutDesdeRma(
                Auth::user(),
                $rma,
                $datos['tipo_operacion'],
                $datos['justificacion_solicitud']
            );
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return $this->redirigirSegunOrigen($request, $rma)
            ->with('success', "Solicitud {$aut->codigo_aut} ({$aut->tipo_operacion}) creada en Autorizaciones.");
    }

    public function solicitarReemplazo(Request $request, GarantiaRma $rma): RedirectResponse
    {
        $datos = $request->validate([
            'sku_sustituto' => ['required', 'exists:producto,sku'],
            'numero_serie_sustituto' => ['required', 'string', 'max:100'],
            'justificacion_solicitud' => ['required', 'string', 'min:10', 'max:1000'],
        ], [
            'sku_sustituto.required' => 'Selecciona la unidad propuesta del inventario vendible.',
            'numero_serie_sustituto.required' => 'Ingresa el número de serie (S/N) de la unidad sustituta.',
            'justificacion_solicitud.required' => 'Ingresa la justificación del reemplazo inmediato.',
            'justificacion_solicitud.min' => 'La justificación debe tener al menos 10 caracteres.',
        ]);

        $snSustituto = strtoupper(trim($datos['numero_serie_sustituto']));

        try {
            $aut = DB::transaction(function () use ($rma, $datos, $snSustituto): AutorizacionExcepcional {
                $yaExiste = AutorizacionExcepcional::where('documento_origen', $rma->codigo_rma)
                    ->where('tipo_operacion', 'Reemplazo RMA')
                    ->whereIn('estado', ['Pendiente', 'Aprobada Pendiente'])
                    ->exists();

                if ($yaExiste) {
                    throw new DomainException("Ya existe una solicitud de Reemplazo RMA activa para {$rma->codigo_rma}.");
                }

                $producto = Producto::where('sku', $datos['sku_sustituto'])->lockForUpdate()->firstOrFail();
                if ((int) $producto->stock_disponible < 1) {
                    throw new DomainException("El producto {$producto->nombre} no cuenta con unidades disponibles en stock vendible.");
                }

                $codigoAut = $this->codigoGenerator->generarCodigoDocumento('AUT');
                $justificacionCompleta = "[S/N sustituto: {$snSustituto}] " . trim($datos['justificacion_solicitud']);

                $aut = AutorizacionExcepcional::create([
                    'codigo_aut' => $codigoAut,
                    'tipo_operacion' => 'Reemplazo RMA',
                    'documento_origen' => $rma->codigo_rma,
                    'sku' => $producto->sku,
                    'cantidad' => 1,
                    'id_solicitante' => Auth::id(),
                    'justificacion_solicitud' => $justificacionCompleta,
                    'fecha_solicitud' => now(),
                    'estado' => 'Pendiente',
                ]);

                // Traza inmutable en bitácora sin alterar el stock físico hasta aprobación
                $this->bitacoraService->registrar(
                    usuario: Auth::user(),
                    tipoMovimiento: 'Ajuste / Consumo Interno',
                    sku: $producto->sku,
                    cantidadVariacion: 0,
                    stockFisicoAnterior: (int) $producto->stock_fisico,
                    stockFisicoNuevo: (int) $producto->stock_fisico,
                    documentoOrigen: $codigoAut,
                    justificacion: "Solicitud de autorización {$codigoAut} para reemplazo con stock propio en {$rma->codigo_rma} (S/N sustituto: {$snSustituto}). Pendiente de aprobación."
                );

                return $aut;
            });
        } catch (DomainException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()
            ->route('admin.rma.show', $rma->codigo_rma)
            ->with('success', "Solicitud de autorización {$aut->codigo_aut} generada en estado Pendiente para reemplazo con stock propio.");
    }

    public function prepararEntrega(Request $request, GarantiaRma $rma): RedirectResponse
    {
        $autAprobada = AutorizacionExcepcional::where('documento_origen', $rma->codigo_rma)
            ->where('tipo_operacion', 'Reemplazo RMA')
            ->where('estado', 'Aprobada Pendiente')
            ->first();

        // 1. Si existe una autorización AUT aprobada, ejecutar el reemplazo desde stock propio
        if ($autAprobada) {
            $sn = trim((string) $request->input('numero_serie_reemplazo', ''));
            if ($sn === '' && preg_match('/\[S\/N sustituto:\s*([^\]]+)\]/i', (string) $autAprobada->justificacion_solicitud, $m)) {
                $sn = trim($m[1]);
            }

            if ($sn === '') {
                return back()->with('error', 'Indica el número de serie de la unidad sustituta para habilitar la entrega.');
            }

            try {
                $this->rmaService->ejecutarReemplazoConStockPropio(Auth::user(), $rma, $autAprobada, $sn);
            } catch (DomainException $e) {
                return back()->with('error', $e->getMessage());
            }

            return redirect()
                ->route('admin.rma.show', $rma->codigo_rma)
                ->with('success', "Reemplazo {$autAprobada->codigo_aut} ejecutado y habilitado para entrega por el Asesor de Ventas.");
        }

        // 2. Si el caso aún está abierto y viene una resolución seleccionada, registrarla y pasar a Listo para Entrega
        $resultado = trim((string) $request->input('resultado_proveedor', ''));
        if (in_array($rma->estado, ['En Cuarentena', 'En Gestión con Proveedor'], true) && $resultado !== '' && $resultado !== 'pendiente') {
            $mapeo = match ($resultado) {
                'reemplazo' => ['dictamen_proveedor' => 'Aceptado', 'tipo_resolucion' => 'Reemplazo'],
                'reparacion' => ['dictamen_proveedor' => 'Aceptado', 'tipo_resolucion' => 'Reparación'],
                'nota_credito' => ['dictamen_proveedor' => 'Aceptado', 'tipo_resolucion' => 'Nota de Crédito', 'generar_aut_reembolso' => true],
                'rechazado' => ['dictamen_proveedor' => 'Rechazado', 'tipo_resolucion' => 'Devolución sin solución favorable'],
                default => null,
            };

            if ($mapeo !== null) {
                $mapeo['condicion_apta'] = true;
                $mapeo['evaluacion_tecnica'] = trim((string) $request->input('detalle_resolucion', '')) ?: $rma->evaluacion_tecnica;
                $mapeo['numero_serie_reemplazo'] = trim((string) $request->input('numero_serie_reemplazo', '')) ?: null;

                try {
                    $this->rmaService->registrarDictamenProveedor(Auth::user(), $rma, $mapeo);
                } catch (DomainException $e) {
                    return back()->with('error', $e->getMessage());
                }

                return redirect()
                    ->route('admin.rma.show', $rma->codigo_rma)
                    ->with('success', "Expediente {$rma->codigo_rma} preparado y habilitado para entrega al cliente por el Asesor de Ventas.");
            }
        }

        if ($rma->estado === 'Resuelto') {
            return redirect()
                ->route('admin.rma.show', $rma->codigo_rma)
                ->with('success', "El expediente {$rma->codigo_rma} ya se encuentra habilitado en el módulo de Entregas para el Asesor de Ventas.");
        }

        return back()->with('error', 'Registra primero la respuesta del proveedor o espera la aprobación de la solicitud AUT antes de preparar la entrega.');
    }

    public function ejecutarReemplazoAut(
        Request $request,
        GarantiaRma $rma,
        AutorizacionExcepcional $autorizacion
    ): RedirectResponse {
        $datos = $request->validate([
            'numero_serie_reemplazo' => ['required', 'string', 'max:100'],
        ]);

        try {
            $this->rmaService->ejecutarReemplazoConStockPropio(
                Auth::user(),
                $rma,
                $autorizacion,
                $datos['numero_serie_reemplazo']
            );
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return $this->redirigirSegunOrigen($request, $rma)
            ->with('success', 'Reemplazo desde stock propio ejecutado correctamente y habilitado para entrega al cliente.');
    }

    public function cerrar(Request $request, GarantiaRma $rma): RedirectResponse
    {
        try {
            $this->rmaService->cerrarExpediente($rma);
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return $this->redirigirSegunOrigen($request, $rma)
            ->with('success', "Expediente {$rma->codigo_rma} cerrado definitivamente.");
    }

    private function construirQueryRma(Request $request): Builder
    {
        $query = GarantiaRma::with(['cliente', 'producto', 'proveedor', 'entregasActas', 'cobrosPagos'])
            ->orderByDesc('created_at')
            ->orderByDesc('codigo_rma');

        $termino = trim((string) $request->input('q', $request->input('buscar', '')));
        if ($termino !== '') {
            $query->where(function ($q) use ($termino) {
                $q->where('codigo_rma', 'like', "%{$termino}%")
                    ->orWhere('numero_serie_defectuoso', 'like', "%{$termino}%")
                    ->orWhere('sku', 'like', "%{$termino}%")
                    ->orWhere('codigo_ord_origen', 'like', "%{$termino}%")
                    ->orWhere('codigo_rep_origen', 'like', "%{$termino}%")
                    ->orWhere('descripcion_falla', 'like', "%{$termino}%")
                    ->orWhereHas('producto', fn ($p) => $p->where('nombre', 'like', "%{$termino}%")->orWhere('marca', 'like', "%{$termino}%"))
                    ->orWhereHas('cliente', fn ($c) => $c->where('nombre_razon_social', 'like', "%{$termino}%"));
            });
        }

        $estado = trim((string) $request->input('estado', ''));
        if ($estado !== '' && $estado !== 'Todos') {
            if ($estado === 'Listo para Entrega') {
                $query->where('estado', 'Resuelto');
            } elseif ($estado === 'Resuelto / Cerrado') {
                $query->whereIn('estado', ['Resuelto', 'Cerrado']);
            } else {
                $query->where('estado', $estado);
            }
        }

        if ($request->filled('origen')) {
            $query->where('origen', $request->input('origen'));
        }

        return $query;
    }

    /**
     * @return array<int, array{titulo: string, detalle: string, completado: bool}>
     */
    private function construirHistorialRma(GarantiaRma $rma, $autorizaciones, $bitacoraEventos): array
    {
        $eventos = [];

        $eventos[] = [
            'titulo' => 'Recepción y aislamiento en cuarentena',
            'detalle' => ($rma->created_at?->format('d/m/Y H:i') ?? '—') . ' · ' . ($rma->administrador?->nombre_completo ?? 'Administrador'),
            'completado' => true,
        ];

        if ($rma->referencia_reclamo || $rma->estado !== 'En Cuarentena') {
            $eventos[] = [
                'titulo' => 'Reclamación enviada al proveedor',
                'detalle' => ($rma->proveedor?->razon_social ?? 'Proveedor') . ($rma->referencia_reclamo ? ' · Ref. ' . $rma->referencia_reclamo : ''),
                'completado' => true,
            ];
        } else {
            $eventos[] = [
                'titulo' => 'Pendiente envío al proveedor',
                'detalle' => 'Unidad en Almacén de Cuarentena esperando despacho o reemplazo autorizado.',
                'completado' => false,
            ];
        }

        foreach ($autorizaciones as $aut) {
            $eventos[] = [
                'titulo' => "Autorización {$aut->codigo_aut} ({$aut->tipo_operacion})",
                'detalle' => ($aut->fecha_solicitud?->format('d/m/Y H:i') ?? '—') . ' · Estado: ' . $aut->estado,
                'completado' => in_array($aut->estado, ['Aprobada Pendiente', 'Ejecutada'], true),
            ];
        }

        if ($rma->tipo_resolucion) {
            $eventos[] = [
                'titulo' => 'Resolución registrada: ' . $rma->tipo_resolucion,
                'detalle' => 'Dictamen: ' . $rma->dictamen_proveedor . ($rma->numero_serie_reemplazo ? ' · S/N: ' . $rma->numero_serie_reemplazo : ''),
                'completado' => true,
            ];
        } elseif ($rma->estado === 'En Gestión con Proveedor') {
            $eventos[] = [
                'titulo' => 'En espera de dictamen del proveedor',
                'detalle' => 'Evaluación de garantía en curso con ' . ($rma->proveedor?->razon_social ?? 'el proveedor') . '.',
                'completado' => false,
            ];
        }

        $entrega = $rma->entregasActas->first();
        $reembolso = $rma->cobrosPagos->where('tipo_operacion', 'Reembolso')->first();

        if ($entrega) {
            $eventos[] = [
                'titulo' => 'Entrega física confirmada al cliente',
                'detalle' => ($entrega->fecha_hora?->format('d/m/Y H:i') ?? '—') . ' · Recibió: ' . $entrega->receptor_nombre,
                'completado' => true,
            ];
        } elseif ($reembolso) {
            $eventos[] = [
                'titulo' => 'Reembolso ejecutado en Caja',
                'detalle' => ($reembolso->fecha_hora?->format('d/m/Y H:i') ?? '—') . ' · Bs. ' . number_format((float) $reembolso->total_consolidado_bs, 2, ',', '.'),
                'completado' => true,
            ];
        } elseif ($rma->estado === 'Resuelto') {
            $eventos[] = [
                'titulo' => 'Pendiente de entrega o reembolso final',
                'detalle' => 'Habilitado para Asesor de Ventas (Entregas) o Caja antes de cerrar el expediente.',
                'completado' => false,
            ];
        }

        if ($rma->estado === 'Cerrado') {
            $eventos[] = [
                'titulo' => 'Expediente RMA cerrado',
                'detalle' => ($rma->updated_at?->format('d/m/Y H:i') ?? '—') . ' · Cierre definitivo',
                'completado' => true,
            ];
        }

        return $eventos;
    }

    private function resolverProveedorParaRma(string $sku, ?string $sn): ?int
    {
        if ($sn) {
            $unidad = UnidadSerializada::with('ingresoAlmacen.compra')
                ->where('numero_serie', strtoupper(trim($sn)))
                ->first();
            $provId = $unidad?->ingresoAlmacen?->compra?->id_proveedor;
            if ($provId) {
                return (int) $provId;
            }
        }

        $ultimoDetalle = DetalleCompra::with('compra')
            ->where('sku', $sku)
            ->orderByDesc('id_detalle')
            ->first();

        if ($ultimoDetalle?->compra?->id_proveedor) {
            return (int) $ultimoDetalle->compra->id_proveedor;
        }

        $primerProveedor = Proveedor::where('estado', 'Activo')->orderBy('id_proveedor')->first();

        return $primerProveedor ? (int) $primerProveedor->id_proveedor : null;
    }

    private function redirigirSegunOrigen(Request $request, GarantiaRma $rma): RedirectResponse
    {
        if ($request->input('_from') === 'index') {
            return redirect()->route('admin.rma');
        }

        return redirect()->route('admin.rma.show', $rma->codigo_rma);
    }
}
