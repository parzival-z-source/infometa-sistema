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
use App\Services\TasaCambioService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(
        private readonly TasaCambioService $tasaCambioService,
        private readonly PreventaService $preventaService,
        private readonly CajaService $cajaService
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
            'presupuestos' => fn ($q) => $q->orderByDesc('version'),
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

            // Construir título legible del armado
            $primerProd = $ord->detalles->first()?->producto?->nombre;
            $tituloArmado = $primerProd
                ? ('PC Ensamblada · ' . \Illuminate\Support\Str::limit($primerProd, 28))
                : 'Ensamblaje de PC Personalizada';

            // Calcular progreso real basado en S/N registrados, fase y QA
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
            $piezasDetalle = $ord->detalles->map(function ($det) use ($seriesPorSku): array {
                $seriesSku = $seriesPorSku->get($det->sku, collect())->pluck('numero_serie')->values()->all();
                return [
                    'sku' => $det->sku,
                    'nombre' => $det->producto?->nombre ?? $det->sku,
                    'categoria' => $det->producto?->categoria?->nombre ?? 'Componente',
                    'cantidad' => (int) $det->cantidad,
                    'requiere_serie' => (bool) ($det->producto?->requiere_serie ?? false),
                    'series' => $seriesSku,
                ];
            })->values()->all();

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
                'porcentaje_avance' => $porcentajeAvance,
                'url_show' => route('taller.ensamblajes.show', $ord->codigo_ord),
                'piezas_payload' => [
                    'codigo' => $ord->codigo_ord,
                    'titulo' => $tituloArmado,
                    'cliente' => $ord->cliente?->nombre_razon_social ?? '—',
                    'estado_tecnico' => $ord->estado_tecnico,
                    'estado_financiero' => $ord->estado_financiero,
                    'total_unidades' => $totalUnidades,
                    'url_show' => route('taller.ensamblajes.show', $ord->codigo_ord),
                    'piezas' => $piezasDetalle,
                ],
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
                'ingreso_hora' => $rep->fecha_ingreso?->format('H:i') ?? '—',
                'egreso_hora' => ($intervencion?->fecha_fin ?? $rep->updated_at)?->format('H:i') ?? '—',
                'cliente' => $rep->cliente?->nombre_razon_social ?? '—',
                'tecnico_nombre' => $tecnicoNombre,
                'tecnico_iniciales' => $inicialesDe($tecnicoNombre),
                'url_show' => route('taller.reparaciones.show', $rep->codigo_rep),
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
            'ordenesHoy',
            'enProceso',
            'completadasHoy',
            'pendientes',
            'enProcesoLista',
            'listasEntrega'
        ));
    }
}
