<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BitacoraAuditoria;
use App\Models\CobroPago;
use App\Models\DetalleOrden;
use App\Models\OrdenMaestra;
use App\Models\Producto;
use App\Models\Reparacion;
use App\Models\Usuario;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * CU-20: Bitácora de Auditoría Inmutable y Reportes Operativos (RF-23).
 * Estrictamente SOLO LECTURA (prohibido editar o eliminar registros).
 */
class AuditoriaController extends Controller
{
    public function index(Request $request): View
    {
        $seccion = $request->query('seccion', 'bitacora');
        $desde = $request->query('desde', now()->startOfMonth()->toDateString());
        $hasta = $request->query('hasta', now()->toDateString());

        $usuarios = Usuario::orderBy('nombre_completo')->get();

        // 1. Bitácora paginada con filtros
        $bitacoraQuery = $this->construirQueryBitacora($request);
        $movimientos = $bitacoraQuery->paginate(25)->withQueryString();

        // 2. Reportes operativos consolidados por rango de fechas (RF-23)
        $reportes = $this->calcularReportesOperativos($desde, $hasta);

        return view('admin.auditoria.index', compact(
            'seccion',
            'desde',
            'hasta',
            'usuarios',
            'movimientos',
            'reportes'
        ));
    }

    public function exportarBitacoraCsv(Request $request): StreamedResponse
    {
        $registros = $this->construirQueryBitacora($request)->get();
        $nombreArchivo = 'infometa_bitacora_' . now()->format('Ymd_His') . '.csv';

        return response()->streamDownload(function () use ($registros): void {
            $out = fopen('php://output', 'w');
            // BOM UTF-8 para apertura limpia en Microsoft Excel
            fwrite($out, "\xEF\xBB\xBF");

            fputcsv($out, [
                'ID Movimiento',
                'Fecha y Hora',
                'Usuario',
                'Rol Activo',
                'Tipo Movimiento',
                'SKU',
                'Producto',
                'Variación',
                'Stock Físico Anterior',
                'Stock Físico Nuevo',
                'Documento Origen',
                'Justificación',
            ], ';');

            foreach ($registros as $m) {
                fputcsv($out, [
                    $m->id_movimiento,
                    $m->fecha_hora->format('Y-m-d H:i:s'),
                    $m->usuario?->nombre_completo,
                    $m->rol_activo,
                    $m->tipo_movimiento,
                    $m->sku,
                    $m->producto?->nombre,
                    $m->cantidad_variacion,
                    $m->stock_fisico_anterior,
                    $m->stock_fisico_nuevo,
                    $m->documento_origen,
                    $m->justificacion,
                ], ';');
            }

            fclose($out);
        }, $nombreArchivo, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function exportarReporteCsv(Request $request): StreamedResponse
    {
        $tipo = $request->query('tipo', 'financiero');
        $desde = $request->query('desde', now()->startOfMonth()->toDateString());
        $hasta = $request->query('hasta', now()->toDateString());
        $reportes = $this->calcularReportesOperativos($desde, $hasta);
        $nombreArchivo = "infometa_reporte_{$tipo}_" . now()->format('Ymd_His') . '.csv';

        return response()->streamDownload(function () use ($tipo, $reportes): void {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");

            if ($tipo === 'top_productos') {
                fputcsv($out, ['SKU', 'Producto', 'Marca', 'Unidades Vendidas', 'Importe Acumulado USD'], ';');
                foreach ($reportes['top_productos'] as $tp) {
                    fputcsv($out, [$tp->sku, $tp->nombre, $tp->marca, $tp->unidades_vendidas, $tp->importe_usd], ';');
                }
            } elseif ($tipo === 'compras_sugeridas') {
                fputcsv($out, ['SKU', 'Producto', 'Marca', 'Stock Físico', 'Stock Reservado', 'Stock Disponible', 'Stock Mínimo', 'Sugerido Reponer'], ';');
                foreach ($reportes['compras_sugeridas'] as $cs) {
                    $sugerido = max(1, ($cs->stock_minimo * 2) - $cs->stock_disponible);
                    fputcsv($out, [$cs->sku, $cs->nombre, $cs->marca, $cs->stock_fisico, $cs->stock_reservado, $cs->stock_disponible, $cs->stock_minimo, $sugerido], ';');
                }
            } elseif ($tipo === 'taller') {
                fputcsv($out, ['Tipo', 'Código', 'Cliente', 'Estado Técnico', 'Estado Entrega', 'Fecha'], ';');
                foreach ($reportes['ensamblajes_completados'] as $ord) {
                    fputcsv($out, ['Ensamblaje ORD', $ord->codigo_ord, $ord->cliente?->nombre_razon_social, $ord->estado_tecnico, $ord->estado_entrega, $ord->fecha_hora->format('Y-m-d H:i')], ';');
                }
                foreach ($reportes['reparaciones_completadas'] as $rep) {
                    fputcsv($out, ['Reparación REP', $rep->codigo_rep, $rep->cliente?->nombre_razon_social, $rep->estado_tecnico, $rep->estado_entrega, $rep->fecha_ingreso->format('Y-m-d H:i')], ';');
                }
            } else {
                $fin = $reportes['financiero'];
                fputcsv($out, ['Concepto', 'Monto Consolidado Bs.'], ';');
                fputcsv($out, ['Cobros Brutos Consolidados', number_format($fin['cobros_brutos_bs'], 2, '.', '')], ';');
                fputcsv($out, ['Reembolsos Efectuados', number_format($fin['reembolsos_bs'], 2, '.', '')], ';');
                fputcsv($out, ['Recaudación Neta Consolidada', number_format($fin['neto_bs'], 2, '.', '')], ';');
                fputcsv($out, ['Efectivo BOB Neto (cobrado - cambios - reembolsos)', number_format($fin['neto_efectivo_bob'], 2, '.', '')], ';');
                fputcsv($out, ['Efectivo USD expresado en Bs. (tasas históricas)', number_format($fin['neto_usd_en_bs'], 2, '.', '')], ';');
                fputcsv($out, ['Pagos QR Bs. Neto', number_format($fin['neto_qr_bs'], 2, '.', '')], ';');
                fputcsv($out, ['Transferencias Bancarias Bs. Neto', number_format($fin['neto_transf_bs'], 2, '.', '')], ';');
            }

            fclose($out);
        }, $nombreArchivo, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function construirQueryBitacora(Request $request)
    {
        $query = BitacoraAuditoria::with(['usuario', 'producto'])
            ->orderByDesc('fecha_hora')
            ->orderByDesc('id_movimiento');

        if ($request->filled('desde')) {
            $query->whereDate('fecha_hora', '>=', $request->input('desde'));
        }
        if ($request->filled('hasta')) {
            $query->whereDate('fecha_hora', '<=', $request->input('hasta'));
        }
        if ($request->filled('id_usuario')) {
            $query->where('id_usuario', $request->input('id_usuario'));
        }
        if ($request->filled('tipo_movimiento')) {
            $query->where('tipo_movimiento', $request->input('tipo_movimiento'));
        }
        if ($request->filled('documento_origen')) {
            $doc = trim((string) $request->input('documento_origen'));
            $query->where(function ($q) use ($doc) {
                $q->where('documento_origen', 'like', "%{$doc}%")
                    ->orWhere('sku', 'like', "%{$doc}%");
            });
        }

        return $query;
    }

    private function calcularReportesOperativos(string $desde, string $hasta): array
    {
        // 1. Resumen financiero respetando tasas históricas de cada cobro_pago
        $pagos = CobroPago::whereDate('fecha_hora', '>=', $desde)
            ->whereDate('fecha_hora', '<=', $hasta)
            ->get();

        $cobros = $pagos->where('tipo_operacion', '!=', 'Reembolso');
        $reembolsos = $pagos->where('tipo_operacion', 'Reembolso');

        $cobrosBrutosBs = (float) $cobros->sum('total_consolidado_bs');
        $reembolsosBs = (float) $reembolsos->sum('total_consolidado_bs');

        $netoEfectivoBob = (float) $cobros->sum('monto_bs_efectivo')
            - (float) $cobros->sum('cambio_entregado_bs')
            - (float) $reembolsos->sum('monto_bs_efectivo');

        $cobrosUsdEnBs = (float) $cobros->sum(fn ($c) => (float) $c->monto_usd_fisico * (float) $c->tasa_usd_aplicada);
        $reembUsdEnBs = (float) $reembolsos->sum(fn ($r) => (float) $r->monto_usd_fisico * (float) $r->tasa_usd_aplicada);

        $netoQrBs = (float) $cobros->sum('monto_qr_bs') - (float) $reembolsos->sum('monto_qr_bs');
        $netoTransfBs = (float) $cobros->sum('monto_transferencia_bs') - (float) $reembolsos->sum('monto_transferencia_bs');

        // 2. Top productos más vendidos (órdenes Pagadas en el periodo)
        $topProductos = DetalleOrden::query()
            ->join('orden_maestra', 'detalle_orden.codigo_ord', '=', 'orden_maestra.codigo_ord')
            ->join('producto', 'detalle_orden.sku', '=', 'producto.sku')
            ->where('orden_maestra.estado_financiero', 'Pagada')
            ->whereDate('orden_maestra.fecha_hora', '>=', $desde)
            ->whereDate('orden_maestra.fecha_hora', '<=', $hasta)
            ->select(
                'detalle_orden.sku',
                'producto.nombre',
                'producto.marca',
                DB::raw('SUM(detalle_orden.cantidad) as unidades_vendidas'),
                DB::raw('SUM(detalle_orden.subtotal_usd) as importe_usd')
            )
            ->groupBy('detalle_orden.sku', 'producto.nombre', 'producto.marca')
            ->orderByDesc('unidades_vendidas')
            ->limit(10)
            ->get();

        // 3. Compras sugeridas (stock_disponible <= stock_minimo)
        $comprasSugeridas = Producto::with('categoria')
            ->where('estado', 'Activo')
            ->whereColumn('stock_disponible', '<=', 'stock_minimo')
            ->orderBy('stock_disponible')
            ->get();

        // 4. Historial de ensamblajes y reparaciones completadas
        $ensamblajesCompletados = OrdenMaestra::with('cliente')
            ->where('tipo_orden', 'Ensamblaje')
            ->where('estado_tecnico', 'Lista para Entrega')
            ->whereDate('fecha_hora', '>=', $desde)
            ->whereDate('fecha_hora', '<=', $hasta)
            ->orderByDesc('fecha_hora')
            ->get();

        $reparacionesCompletadas = Reparacion::with('cliente')
            ->whereIn('estado_tecnico', ['Lista para Entrega', 'Preparada para Devolución'])
            ->whereDate('fecha_ingreso', '>=', $desde)
            ->whereDate('fecha_ingreso', '<=', $hasta)
            ->orderByDesc('fecha_ingreso')
            ->get();

        return [
            'financiero' => [
                'cobros_brutos_bs' => round($cobrosBrutosBs, 2),
                'reembolsos_bs' => round($reembolsosBs, 2),
                'neto_bs' => round($cobrosBrutosBs - $reembolsosBs, 2),
                'neto_efectivo_bob' => round($netoEfectivoBob, 2),
                'neto_usd_en_bs' => round($cobrosUsdEnBs - $reembUsdEnBs, 2),
                'neto_qr_bs' => round($netoQrBs, 2),
                'neto_transf_bs' => round($netoTransfBs, 2),
                'cantidad_operaciones' => $pagos->count(),
            ],
            'top_productos' => $topProductos,
            'compras_sugeridas' => $comprasSugeridas,
            'ensamblajes_completados' => $ensamblajesCompletados,
            'reparaciones_completadas' => $reparacionesCompletadas,
        ];
    }
}
