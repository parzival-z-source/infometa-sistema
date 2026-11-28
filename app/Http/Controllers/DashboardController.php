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
use App\Services\PreventaService;
use App\Services\TasaCambioService;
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

    public function taller(): View
    {
        $tecnicoId = Auth::id();

        $ensamblajesPendientes = OrdenMaestra::where('tipo_orden', 'Ensamblaje')
            ->whereIn('estado_financiero', ['Anticipo Recibido', 'Pagada'])
            ->where('estado_tecnico', 'Pendiente')
            ->count();

        $enProcesoPorMi = OrdenMaestra::where('tipo_orden', 'Ensamblaje')
            ->whereIn('estado_financiero', ['Anticipo Recibido', 'Pagada'])
            ->whereIn('estado_tecnico', ['En Ensamblaje', 'Instalación de Programas', 'Control de Calidad'])
            ->whereHas('intervencionesTecnicas', fn ($q) => $q->where('id_tecnico', $tecnicoId))
            ->count();

        $listosEntrega = OrdenMaestra::where('tipo_orden', 'Ensamblaje')
            ->whereIn('estado_financiero', ['Anticipo Recibido', 'Pagada'])
            ->where('estado_tecnico', 'Lista para Entrega')
            ->where('estado_entrega', 'Pendiente')
            ->count();

        $repPendientesDiagnostico = Reparacion::where('estado_tecnico', 'Pendiente de Diagnóstico')->count();
        $repEnReparacion = Reparacion::whereIn('estado_tecnico', ['En Diagnóstico', 'En Reparación', 'Control de Calidad'])->count();
        $manualesDisponibles = DocumentoTecnico::where('titulo', 'not like', '[ARCHIVADO]%')->count();

        return view('dashboards.taller', compact(
            'ensamblajesPendientes',
            'enProcesoPorMi',
            'listosEntrega',
            'repPendientesDiagnostico',
            'repEnReparacion',
            'manualesDisponibles'
        ));
    }
}
