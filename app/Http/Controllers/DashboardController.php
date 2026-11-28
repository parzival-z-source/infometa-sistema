<?php

namespace App\Http\Controllers;

use App\Models\AutorizacionExcepcional;
use App\Models\Categoria;
use App\Models\Cliente;
use App\Models\CobroPago;
use App\Models\Cotizacion;
use App\Models\DocumentoTecnico;
use App\Models\GarantiaRma;
use App\Models\OrdenMaestra;
use App\Models\PresupuestoRep;
use App\Models\Producto;
use App\Models\Reparacion;
use App\Models\Usuario;
use App\Services\CajaService;
use App\Services\EnsamblajeService;
use App\Services\PreventaService;
use App\Services\QrSvgService;
use App\Services\ReparacionService;
use App\Services\TasaCambioService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\URL;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(
        private readonly TasaCambioService $tasaCambioService,
        private readonly PreventaService $preventaService,
        private readonly CajaService $cajaService,
        private readonly EnsamblajeService $ensamblajeService,
        private readonly QrSvgService $qrSvgService
    ) {}

    public function admin(): View
    {
        $totalUsuarios = Usuario::count();
        $usuariosActivos = Usuario::where('estado', 'Activo')->count();
        $usuariosInactivos = Usuario::where('estado', 'Inactivo')->count();
        $totalCategorias = Categoria::count();
        $totalProductosActivos = Producto::where('estado', 'Activo')->count();
        $unidadesDisponibles = (int) Producto::where('estado', 'Activo')->sum('stock_disponible');
        $productosStockBajo = Producto::where('estado', 'Activo')
            ->whereColumn('stock_disponible', '<=', 'stock_minimo')
            ->count();

        $cobrosMes = (float) CobroPago::whereYear('fecha_hora', now()->year)
            ->whereMonth('fecha_hora', now()->month)
            ->where('tipo_operacion', '!=', 'Reembolso')
            ->sum('total_consolidado_bs');
        $reembolsosMes = (float) CobroPago::whereYear('fecha_hora', now()->year)
            ->whereMonth('fecha_hora', now()->month)
            ->where('tipo_operacion', 'Reembolso')
            ->sum('total_consolidado_bs');
        $ventasMesBs = round($cobrosMes - $reembolsosMes, 2);

        $rmasActivos = GarantiaRma::where('estado', '!=', 'Cerrado')->count();
        $autorizacionesPendientes = AutorizacionExcepcional::where('estado', 'Pendiente')->count();

        $tasaHoy = $this->tasaCambioService->obtenerTasaHoy();
        $tasaVigente = $this->tasaCambioService->obtenerTasaVigente();

        return view('dashboards.admin', compact(
            'totalUsuarios',
            'usuariosActivos',
            'usuariosInactivos',
            'totalCategorias',
            'totalProductosActivos',
            'unidadesDisponibles',
            'productosStockBajo',
            'ventasMesBs',
            'rmasActivos',
            'autorizacionesPendientes',
            'tasaHoy',
            'tasaVigente'
        ));
    }

    public function preventa(): View
    {
        $this->preventaService->liberarReservasVencidas(Auth::user());

        $tasaVigente = $this->tasaCambioService->obtenerTasaVigente();
        $tasaUsd = $tasaVigente ? (float) $tasaVigente->tasa_usd : 0.0;

        $cotizacionesBorrador = Cotizacion::where('estado', 'Borrador')->count();
        $ordenesPendientesCobro = OrdenMaestra::where('estado_financiero', 'Pendiente de Cobro')->count();
        $clientesRegistrados = Cliente::count();
        $productosAgotados = Producto::where('estado', 'Activo')
            ->where('stock_disponible', '<=', 0)
            ->count();
        $presupuestosPendientesRep = PresupuestoRep::where('estado', 'Pendiente de Autorización')->count();

        $ultimasCots = Cotizacion::with('cliente')
            ->orderByDesc('fecha_hora')
            ->limit(5)
            ->get()
            ->map(fn (Cotizacion $c) => [
                'ts' => $c->fecha_hora?->timestamp ?? 0,
                'tipo' => 'COT',
                'codigo' => $c->codigo_cot,
                'cliente' => $c->cliente?->nombre_razon_social ?? '—',
                'fecha' => $c->fecha_hora?->format('d/m/Y H:i') ?? '—',
                'monto_bs' => number_format((float) $c->total_bs_ref, 2, ',', '.'),
                'estado' => $c->estado,
                'url' => route('preventa.cotizaciones.show', $c->codigo_cot),
            ]);

        $ultimasOrds = OrdenMaestra::with('cliente')
            ->orderByDesc('fecha_hora')
            ->limit(5)
            ->get()
            ->map(fn (OrdenMaestra $o) => [
                'ts' => $o->fecha_hora?->timestamp ?? 0,
                'tipo' => 'ORD',
                'codigo' => $o->codigo_ord,
                'cliente' => $o->cliente?->nombre_razon_social ?? '—',
                'fecha' => $o->fecha_hora?->format('d/m/Y H:i') ?? '—',
                'monto_bs' => number_format((float) $o->total_usd * $tasaUsd, 2, ',', '.'),
                'estado' => $o->estado_financiero,
                'url' => route('preventa.ordenes', ['buscar' => $o->codigo_ord]),
            ]);

        $actividadReciente = $ultimasCots
            ->concat($ultimasOrds)
            ->sortByDesc('ts')
            ->take(5)
            ->values();

        return view('dashboards.preventa', compact(
            'tasaVigente',
            'cotizacionesBorrador',
            'ordenesPendientesCobro',
            'clientesRegistrados',
            'productosAgotados',
            'presupuestosPendientesRep',
            'actividadReciente'
        ));
    }

    public function caja(): View
    {
        $cajero = Auth::user();
        $this->preventaService->liberarReservasVencidas($cajero);

        $tasaHoy = $this->tasaCambioService->obtenerTasaHoy();
        $tasaVigente = $tasaHoy ?? $this->tasaCambioService->obtenerTasaVigente();
        $turnoAbierto = $this->cajaService->obtenerTurnoAbierto($cajero);

        $ordenesPorCobrar = OrdenMaestra::whereIn('estado_financiero', ['Pendiente de Cobro', 'Anticipo Recibido'])
            ->where('saldo_pendiente_usd', '>', 0)
            ->count();

        $reparacionesPorCobrar = Reparacion::whereIn('estado_financiero', ['Pendiente de Cobro', 'Anticipo Recibido'])
            ->whereIn('estado_tecnico', ['Lista para Entrega', 'Preparada para Devolución'])
            ->count();

        $cobrosRecientes = $turnoAbierto
            ? CobroPago::with(['ordenMaestra.cliente', 'reparacion.cliente'])
                ->where('id_sesion', $turnoAbierto->id_sesion)
                ->orderByDesc('id_cobro')
                ->limit(5)
                ->get()
                ->map(function (CobroPago $c): array {
                    $cliente = $c->ordenMaestra?->cliente ?? $c->reparacion?->cliente;
                    $codigoOrden = $c->codigo_ord ?? $c->codigo_rep ?? $c->codigo_rma ?? $c->codigo_aut ?? ('#' . $c->id_cobro);

                    if ($c->tipo_operacion === 'Reembolso') {
                        $metodoPago = 'Reembolso';
                    } else {
                        $metodos = [];
                        if ((float) $c->monto_usd_fisico > 0) {
                            $metodos[] = 'USD';
                        }
                        if ((float) $c->monto_bs_efectivo > 0) {
                            $metodos[] = 'BOB';
                        }
                        if ((float) $c->monto_qr_bs > 0) {
                            $metodos[] = 'QR';
                        }
                        if ((float) $c->monto_transferencia_bs > 0) {
                            $metodos[] = 'Transferencia';
                        }

                        if (count($metodos) > 1) {
                            $metodoPago = 'Mixto (' . implode(' + ', $metodos) . ')';
                        } elseif (count($metodos) === 1) {
                            $metodoPago = match ($metodos[0]) {
                                'BOB' => 'Efectivo BOB',
                                'USD' => 'Efectivo USD',
                                'QR' => 'QR',
                                'Transferencia' => 'Transferencia',
                                default => $metodos[0],
                            };
                        } else {
                            $metodoPago = 'Efectivo BOB';
                        }
                    }

                    return [
                        'id_cobro' => $c->id_cobro,
                        'codigo_orden' => $codigoOrden,
                        'cliente_nombre' => $cliente?->nombre_razon_social ?? 'Cliente en caja',
                        'metodo_pago' => $metodoPago,
                        'monto_bs' => (float) $c->total_consolidado_bs,
                        'es_reembolso' => $c->tipo_operacion === 'Reembolso',
                        'hora' => $c->fecha_hora?->format('H:i') ?? '—',
                        'url_ticket' => route('caja.comprobantes.show', $c->id_cobro),
                    ];
                })
                ->values()
            : collect();

        return view('dashboards.caja', compact(
            'tasaHoy',
            'tasaVigente',
            'turnoAbierto',
            'ordenesPorCobrar',
            'reparacionesPorCobrar',
            'cobrosRecientes'
        ));
    }

    public function taller(Request $request): View
    {
        $tipoFiltro = in_array($request->input('tipo'), ['ord', 'rep'], true)
            ? (string) $request->input('tipo')
            : 'todos';
        $openQrCodigo = is_string($request->input('open_qr')) ? trim($request->input('open_qr')) : null;

        $usuarioActual = Auth::user();
        $tasaVigente = $this->tasaCambioService->obtenerTasaVigente();
        $tasaUsd = $tasaVigente ? (float) $tasaVigente->tasa_usd : 0.0;

        // RN-04 estricto: solo ORD de Ensamblaje habilitadas por Caja (Anticipo Recibido o Pagada)
        $ordenesEnsamblaje = OrdenMaestra::with([
            'cliente',
            'detalles.producto.categoria',
            'intervencionesTecnicas' => fn ($q) => $q->with('tecnico')->orderByDesc('id_intervencion'),
            'unidadesSerializadas',
        ])
            ->where('tipo_orden', 'Ensamblaje')
            ->whereIn('estado_financiero', ['Anticipo Recibido', 'Pagada'])
            ->orderByDesc('fecha_hora')
            ->get();

        // Órdenes REP activas (RN-04: ingresan directo sin pago previo)
        $reparaciones = Reparacion::with([
            'cliente',
            'tecnico',
            'presupuestos' => fn ($q) => $q->with(['asesorDecision', 'detallesRepuestos.producto'])->orderByDesc('version'),
            'intervencionesTecnicas' => fn ($q) => $q->with('tecnico')->orderByDesc('id_intervencion'),
        ])
            ->whereNotIn('estado_tecnico', ['Anulada', 'Cancelada'])
            ->orderByDesc('fecha_ingreso')
            ->get();

        $inicialesDe = static function (?string $nombre): string {
            $partes = preg_split('/\s+/', trim((string) $nombre));
            $a = strtoupper(substr($partes[0] ?? 'T', 0, 1));
            $b = strtoupper(substr($partes[1] ?? ($partes[0] ?? 'E'), 0, 1));
            return $a . $b;
        };

        $totalChecklist = max(1, count(EnsamblajeService::CHECKLIST_ITEMS));

        $pendientesAll = collect();
        $enProcesoAll = collect();
        $listasEntregaAll = collect();
        $completadasHoy = 0;

        foreach ($ordenesEnsamblaje as $ord) {
            $intervencion = $ord->intervencionesTecnicas->first();
            $tecnicoNombre = $intervencion?->tecnico?->nombre_completo ?? 'Sin asignar';
            $totalUnidades = (int) $ord->detalles->sum('cantidad');

            $primerProd = $ord->detalles->first()?->producto?->nombre;
            $tituloArmado = $primerProd
                ? ('PC Ensamblada · ' . \Illuminate\Support\Str::limit($primerProd, 28))
                : 'Ensamblaje de PC Personalizada';

            // Progreso real basado en S/N registrados, fase y QA
            $seriesRequeridas = 0;
            foreach ($ord->detalles as $det) {
                if ($det->producto?->requiere_serie) {
                    $seriesRequeridas += (int) $det->cantidad;
                }
            }
            $seriesRegistradas = $ord->unidadesSerializadas->count();
            $ratioSeries = $seriesRequeridas > 0 ? min(1.0, $seriesRegistradas / $seriesRequeridas) : 1.0;

            $scoreFase = match ($ord->estado_tecnico) {
                'En Ensamblaje' => 0.35,
                'Instalación de Programas' => 0.70,
                'Control de Calidad' => 0.95,
                'Lista para Entrega' => 1.0,
                default => 0.0,
            };

            $qaJson = is_array($intervencion?->checklist_calidad_json) ? $intervencion->checklist_calidad_json : [];
            $qaMarcados = count(array_filter($qaJson, fn ($v) => (bool) $v));
            $ratioQa = min(1.0, $qaMarcados / $totalChecklist);

            $porcentajeAvance = max(12, min(98, (int) round(($ratioSeries * 45) + ($scoreFase * 35) + ($ratioQa * 20))));

            $seriesPorSku = $ord->unidadesSerializadas->groupBy('sku');
            $estadoStockItem = $ord->estado_tecnico === 'Pendiente' ? 'Reservado' : 'Asignado';

            $piezasDetalle = $ord->detalles->map(function ($det) use ($seriesPorSku, $estadoStockItem): array {
                $seriesSku = $seriesPorSku->get($det->sku, collect())->pluck('numero_serie')->values()->all();
                $prod = $det->producto;
                $espec = trim((string) ($prod?->especificaciones ?? ''));
                $marca = trim((string) ($prod?->marca ?? ''));
                $modeloEspecificacion = $prod?->nombre ?? $det->sku;
                if ($espec !== '') {
                    $modeloEspecificacion .= ' — ' . \Illuminate\Support\Str::limit($espec, 60);
                } elseif ($marca !== '') {
                    $modeloEspecificacion .= ' (' . $marca . ')';
                }

                return [
                    'categoria' => $prod?->categoria?->nombre ?? 'Componente',
                    'sku' => $det->sku,
                    'nombre' => $prod?->nombre ?? $det->sku,
                    'especificaciones' => $modeloEspecificacion,
                    'cantidad' => (int) $det->cantidad,
                    'estado_stock' => $estadoStockItem,
                    'requiere_serie' => (bool) ($prod?->requiere_serie ?? false),
                    'series' => $seriesSku,
                ];
            })->values()->all();

            // QR firmado temporal (5 min) para auto-login móvil vía taller.movil.handoff
            $esMiOrden = $intervencion !== null && (int) $intervencion->id_tecnico === (int) $usuarioActual->id_usuario;
            $qrSvg = null;
            $qrUrl = null;
            if ($esMiOrden && in_array($ord->estado_tecnico, ['En Ensamblaje', 'Instalación de Programas', 'Control de Calidad'], true)) {
                $qrUrl = URL::temporarySignedRoute(
                    'taller.movil.handoff',
                    now()->addMinutes(5),
                    [
                        'user' => $usuarioActual->id_usuario,
                        'orden' => $ord->codigo_ord,
                    ]
                );
                $qrSvg = $this->qrSvgService->generarSvg($qrUrl, 224);
            }

            // Reporte de calidad para órdenes Listas para Entrega
            $totalOrdBs = round((float) $ord->total_usd * $tasaUsd, 2);
            $saldoOrdBs = round((float) $ord->saldo_pendiente_usd * $tasaUsd, 2);
            $abonadoOrdBs = max(0.0, round($totalOrdBs - $saldoOrdBs, 2));

            $qaItemsLista = [];
            foreach (EnsamblajeService::CHECKLIST_ITEMS as $clave => $etiqueta) {
                $qaItemsLista[] = [
                    'etiqueta' => $etiqueta,
                    'aprobado' => isset($qaJson[$clave]) ? (bool) $qaJson[$clave] : ($ord->estado_tecnico === 'Lista para Entrega'),
                ];
            }

            $reportePayload = [
                'tipo' => 'ord',
                'codigo' => $ord->codigo_ord,
                'cliente' => $ord->cliente?->nombre_razon_social ?? '—',
                'ingreso' => $ord->fecha_hora?->format('d/m/Y H:i') ?? '—',
                'egreso' => ($intervencion?->fecha_fin ?? $ord->updated_at)?->format('d/m/Y H:i') ?? '—',
                'tecnico' => $tecnicoNombre,
                'actividades' => trim((string) ($intervencion?->actividades_realizadas ?? '')) ?: 'Ensamblaje completo de hardware, configuración inicial y verificación térmica.',
                'programas' => trim((string) ($intervencion?->programas_instalados ?? '')),
                'observaciones' => trim((string) ($intervencion?->observaciones_cierre ?? '')) ?: 'Equipo ensamblado y verificado sin novedades pendientes.',
                'financiero' => [
                    'es_rep' => false,
                    'estado' => $ord->estado_financiero,
                    'total_bs' => number_format($totalOrdBs, 2, ',', '.'),
                    'abonado_bs' => number_format($abonadoOrdBs, 2, ',', '.'),
                    'saldo_bs' => number_format($saldoOrdBs, 2, ',', '.'),
                    'saldo_num' => $saldoOrdBs,
                ],
                'componentes' => array_map(static fn (array $pz): array => [
                    'cantidad' => $pz['cantidad'],
                    'nombre' => $pz['nombre'],
                    'sku' => $pz['sku'],
                    'series' => $pz['series'],
                ], $piezasDetalle),
                'qa_estado' => $ord->estado_tecnico === 'Lista para Entrega'
                    ? 'Lista para entrega (Pruebas superadas)'
                    : $ord->estado_tecnico,
                'qa_items' => $qaItemsLista,
                'estados' => [
                    'tecnico' => $ord->estado_tecnico,
                    'financiero' => $ord->estado_financiero,
                    'entrega' => $ord->estado_entrega,
                ],
                'url_show' => route('taller.ensamblajes.show', $ord->codigo_ord),
            ];

            $card = [
                'tipo' => 'ord',
                'ts' => $ord->fecha_hora?->timestamp ?? 0,
                'codigo' => $ord->codigo_ord,
                'titulo' => $tituloArmado,
                'estado_tecnico' => $ord->estado_tecnico,
                'estado_financiero' => $ord->estado_financiero,
                'estado_entrega' => $ord->estado_entrega,
                'ingreso_hora' => $ord->fecha_hora?->format('H:i') ?? '—',
                'egreso_hora' => ($intervencion?->fecha_fin ?? $ord->updated_at)?->format('H:i') ?? '—',
                'total_unidades' => $totalUnidades,
                'cliente' => $ord->cliente?->nombre_razon_social ?? '—',
                'tecnico_nombre' => $tecnicoNombre,
                'tecnico_iniciales' => $inicialesDe($tecnicoNombre),
                'es_mi_orden' => $esMiOrden,
                'porcentaje_avance' => $porcentajeAvance,
                'url_show' => route('taller.ensamblajes.show', $ord->codigo_ord),
                'url_iniciar' => route('taller.ensamblajes.iniciar', $ord->codigo_ord),
                'qr_svg' => $qrSvg,
                'qr_payload' => [
                    'codigo' => $ord->codigo_ord,
                    'tecnico' => $tecnicoNombre,
                    'es_mi_orden' => $esMiOrden,
                    'expires_in_seconds' => 300,
                    'url_show' => route('taller.ensamblajes.show', $ord->codigo_ord),
                    'url_renovar' => route('taller.dashboard', ['tipo' => $tipoFiltro, 'open_qr' => $ord->codigo_ord]),
                ],
                'piezas_payload' => [
                    'codigo' => $ord->codigo_ord,
                    'titulo' => $tituloArmado,
                    'cliente' => $ord->cliente?->nombre_razon_social ?? '—',
                    'estado_tecnico' => $ord->estado_tecnico,
                    'estado_financiero' => $ord->estado_financiero,
                    'total_unidades' => $totalUnidades,
                    'es_pendiente' => $ord->estado_tecnico === 'Pendiente',
                    'url_show' => route('taller.ensamblajes.show', $ord->codigo_ord),
                    'url_iniciar' => route('taller.ensamblajes.iniciar', $ord->codigo_ord),
                    'piezas' => $piezasDetalle,
                ],
                'iniciar_payload' => [
                    'tipo' => 'ord',
                    'codigo' => $ord->codigo_ord,
                    'tecnico' => $usuarioActual->nombre_completo,
                    'url_post' => route('taller.ensamblajes.iniciar', $ord->codigo_ord),
                ],
                'reporte_payload' => $reportePayload,
            ];

            if ($ord->estado_tecnico === 'Pendiente') {
                $pendientesAll->push($card);
            } elseif (in_array($ord->estado_tecnico, ['En Ensamblaje', 'Instalación de Programas', 'Control de Calidad'], true)) {
                $enProcesoAll->push($card);
            } elseif ($ord->estado_tecnico === 'Lista para Entrega') {
                $fechaCierre = $intervencion?->fecha_fin ?? $ord->updated_at;
                if ($fechaCierre && $fechaCierre->isToday()) {
                    $completadasHoy++;
                }
                if ($ord->estado_entrega !== 'Entregada') {
                    $listasEntregaAll->push($card);
                }
            }
        }

        foreach ($reparaciones as $rep) {
            $intervencion = $rep->intervencionesTecnicas->first();
            $tecnicoNombre = $intervencion?->tecnico?->nombre_completo
                ?? $rep->tecnico?->nombre_completo
                ?? 'Sin asignar';

            $ultimoPres = $rep->presupuestos->first();
            $presAprobado = $rep->presupuestos->firstWhere('estado', 'Aprobado');
            $presBadgeTexto = 'En evaluación técnica';
            $presBadgeTipo = 'neutral';

            if ($rep->es_sin_cargo) {
                $presBadgeTexto = 'Servicio sin cargo';
                $presBadgeTipo = 'info';
            } elseif ($ultimoPres) {
                if ($ultimoPres->estado === 'Aprobado') {
                    $presBadgeTexto = 'Presupuesto aprobado (v' . $ultimoPres->version . ')';
                    $presBadgeTipo = 'success';
                } elseif ($ultimoPres->estado === 'Pendiente de Autorización') {
                    $presBadgeTexto = 'Presupuesto pendiente (v' . $ultimoPres->version . ')';
                    $presBadgeTipo = 'warning';
                } elseif ($ultimoPres->estado === 'Rechazado') {
                    $presBadgeTexto = 'Presupuesto rechazado (v' . $ultimoPres->version . ')';
                    $presBadgeTipo = 'danger';
                }
            }

            // Datos del reporte técnico y de calidad para REP
            $resumenFinRep = $this->cajaService->obtenerResumenFinancieroRep($rep);
            $repuestosUsados = [];
            foreach ($rep->presupuestos->where('estado', 'Aprobado') as $presAp) {
                foreach ($presAp->detallesRepuestos as $detRep) {
                    $repuestosUsados[] = [
                        'cantidad' => (int) $detRep->cantidad,
                        'nombre' => $detRep->producto?->nombre ?? $detRep->sku,
                        'sku' => $detRep->sku,
                        'series' => $detRep->numero_serie_asignado ? [$detRep->numero_serie_asignado] : [],
                    ];
                }
            }

            $qaRepJson = is_array($intervencion?->checklist_calidad_json) ? $intervencion->checklist_calidad_json : [];
            $qaRepItems = [];
            foreach (ReparacionService::CHECKLIST_ITEMS_REP as $clave => $etiqueta) {
                $qaRepItems[] = [
                    'etiqueta' => $etiqueta,
                    'aprobado' => isset($qaRepJson[$clave]) ? (bool) $qaRepJson[$clave] : ($rep->estado_tecnico === 'Lista para Entrega'),
                ];
            }

            $reporteRepPayload = [
                'tipo' => 'rep',
                'codigo' => $rep->codigo_rep,
                'cliente' => $rep->cliente?->nombre_razon_social ?? '—',
                'ingreso' => $rep->fecha_ingreso?->format('d/m/Y H:i') ?? '—',
                'egreso' => ($intervencion?->fecha_fin ?? $rep->updated_at)?->format('d/m/Y H:i') ?? '—',
                'tecnico' => $tecnicoNombre,
                'actividades' => trim((string) ($intervencion?->actividades_realizadas ?? $rep->diagnostico ?? '')) ?: 'Diagnóstico y revisión técnica registrada en taller.',
                'programas' => trim((string) ($intervencion?->programas_instalados ?? '')),
                'observaciones' => trim((string) ($intervencion?->observaciones_cierre ?? '')) ?: 'Servicio técnico finalizado y listo para entrega en mostrador.',
                'financiero' => [
                    'es_rep' => true,
                    'es_sin_cargo' => (bool) $rep->es_sin_cargo,
                    'estado' => $rep->es_sin_cargo ? 'Sin Cargo' : $rep->estado_financiero,
                    'presupuesto_estado' => $presAprobado
                        ? ('Aprobado (v' . $presAprobado->version . ')')
                        : ($rep->es_sin_cargo ? 'Servicio sin cargo' : ($ultimoPres?->estado ?? 'Sin presupuesto con costo')),
                    'fecha_autorizacion' => $presAprobado?->fecha_decision?->format('d/m/Y H:i') ?? '—',
                    'asesor_responsable' => $presAprobado?->asesorDecision?->nombre_completo ?? '—',
                    'total_bs' => number_format((float) ($resumenFinRep['total_bs'] ?? 0), 2, ',', '.'),
                    'abonado_bs' => number_format((float) ($resumenFinRep['abonado_bs'] ?? 0), 2, ',', '.'),
                    'saldo_bs' => number_format((float) ($resumenFinRep['saldo_bs'] ?? 0), 2, ',', '.'),
                    'saldo_num' => (float) ($resumenFinRep['saldo_bs'] ?? 0),
                ],
                'componentes' => $repuestosUsados,
                'qa_estado' => $rep->estado_tecnico === 'Lista para Entrega'
                    ? 'Lista para entrega (Pruebas superadas)'
                    : ($rep->estado_tecnico === 'Preparada para Devolución'
                        ? 'Preparada para devolución al cliente'
                        : $rep->estado_tecnico),
                'qa_items' => $qaRepItems,
                'estados' => [
                    'tecnico' => $rep->estado_tecnico,
                    'financiero' => $rep->es_sin_cargo ? 'Sin Cargo' : $rep->estado_financiero,
                    'entrega' => $rep->estado_entrega,
                ],
                'url_show' => route('taller.reparaciones.show', $rep->codigo_rep),
            ];

            $presRechazado = $rep->presupuestos->firstWhere('estado', 'Rechazado');
            $tieneRechazoSinAprobar = $presRechazado !== null && $presAprobado === null;
            $verRechStr = $presRechazado
                ? (str_starts_with(strtolower((string) $presRechazado->version), 'v') ? (string) $presRechazado->version : ('v' . $presRechazado->version))
                : null;

            $card = [
                'tipo' => 'rep',
                'ts' => $rep->fecha_ingreso?->timestamp ?? 0,
                'codigo' => $rep->codigo_rep,
                'titulo' => \Illuminate\Support\Str::limit($rep->equipo_descripcion, 42),
                'estado_tecnico' => $rep->estado_tecnico,
                'estado_financiero' => $rep->es_sin_cargo ? 'Sin Cargo' : $rep->estado_financiero,
                'estado_entrega' => $rep->estado_entrega,
                'es_sin_cargo' => (bool) $rep->es_sin_cargo,
                'pres_badge_texto' => $presBadgeTexto,
                'pres_badge_tipo' => $presBadgeTipo,
                'tiene_rechazo_sin_aprobar' => $tieneRechazoSinAprobar,
                'ingreso_hora' => $rep->fecha_ingreso?->format('H:i') ?? '—',
                'egreso_hora' => ($intervencion?->fecha_fin ?? $rep->updated_at)?->format('H:i') ?? '—',
                'cliente' => $rep->cliente?->nombre_razon_social ?? '—',
                'tecnico_nombre' => $tecnicoNombre,
                'tecnico_iniciales' => $inicialesDe($tecnicoNombre),
                'url_show' => route('taller.reparaciones.show', $rep->codigo_rep),
                'iniciar_payload' => [
                    'tipo' => 'rep',
                    'codigo' => $rep->codigo_rep,
                    'tecnico' => $usuarioActual->nombre_completo,
                    'url_post' => route('taller.reparaciones.aceptar', $rep->codigo_rep),
                ],
                'devolucion_payload' => [
                    'codigo_rep' => $rep->codigo_rep,
                    'cliente' => $rep->cliente?->nombre_razon_social ?? '—',
                    'cliente_doc' => ($rep->cliente?->tipo_documento ?: 'CI') . ': ' . ($rep->cliente?->ci_nit ?? '—'),
                    'equipo' => $rep->equipo_descripcion,
                    'accesorios' => $rep->accesorios_recibidos ?: 'Sin accesorios declarados',
                    'tiene_presupuesto' => $presRechazado !== null,
                    'version' => $verRechStr,
                    'fecha_contexto' => ($presRechazado?->fecha_decision ?? $rep->fecha_ingreso ?? now())->format('d/m/Y · H:i'),
                    'monto_ref_bs' => $presRechazado ? number_format((float) $presRechazado->total_bs, 2, ',', '.') : null,
                    'url_post' => route('taller.reparaciones.preparar-devolucion', $rep->codigo_rep),
                ],
                'reporte_payload' => $reporteRepPayload,
            ];

            if ($rep->estado_tecnico === 'Pendiente de Diagnóstico') {
                $pendientesAll->push($card);
            } elseif (in_array($rep->estado_tecnico, ['En Diagnóstico', 'Pendiente de Autorización', 'En Reparación', 'Control de Calidad'], true)) {
                $enProcesoAll->push($card);
            } elseif (in_array($rep->estado_tecnico, ['Lista para Entrega', 'Preparada para Devolución'], true)) {
                $fechaCierre = $intervencion?->fecha_fin ?? $rep->updated_at;
                if ($fechaCierre && $fechaCierre->isToday()) {
                    $completadasHoy++;
                }
                if ($rep->estado_entrega !== 'Entregada') {
                    $listasEntregaAll->push($card);
                }
            }
        }

        // KPIs globales del tablero/día
        $ordenesHoy = $pendientesAll->count() + $enProcesoAll->count() + $listasEntregaAll->count();
        $enProceso = $enProcesoAll->count();

        // Aplicar filtro rápido (?tipo=todos|ord|rep)
        $filtrar = static fn ($col) => ($tipoFiltro === 'todos'
            ? $col
            : $col->where('tipo', $tipoFiltro)
        )->sortByDesc('ts')->values();

        $pendientes = $filtrar($pendientesAll);
        $enProcesoLista = $filtrar($enProcesoAll);
        $listasEntrega = $filtrar($listasEntregaAll);

        return view('dashboards.taller', compact(
            'tipoFiltro',
            'openQrCodigo',
            'ordenesHoy',
            'enProceso',
            'completadasHoy',
            'pendientes',
            'enProcesoLista',
            'listasEntrega'
        ));
    }
}
