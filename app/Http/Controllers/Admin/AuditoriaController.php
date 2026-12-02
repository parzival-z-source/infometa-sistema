<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AutorizacionExcepcional;
use App\Models\BitacoraAuditoria;
use App\Models\CobroPago;
use App\Models\Compra;
use App\Models\DetalleOrden;
use App\Models\EntregaActa;
use App\Models\GarantiaRma;
use App\Models\IngresoAlmacen;
use App\Models\OrdenMaestra;
use App\Models\Producto;
use App\Models\Reparacion;
use App\Models\SalidaComercial;
use App\Models\TasaCambio;
use App\Models\Usuario;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Bitácora de Auditoría Inmutable y Reportes Operativos.
 * Estrictamente SOLO LECTURA (prohibido editar o eliminar registros históricos).
 */
class AuditoriaController extends Controller
{
    public function index(Request $request): View
    {
        $fechaDesde = trim((string) $request->input('fecha_desde', $request->input('desde', '')));
        $fechaHasta = trim((string) $request->input('fecha_hasta', $request->input('hasta', '')));
        $usuarioFiltro = trim((string) $request->input('id_usuario', ''));
        $tipoFiltro = trim((string) $request->input('tipo_movimiento', ''));

        $usuarios = Usuario::with('rol')->orderBy('nombre_completo')->get();

        // 1. Consulta filtrada de bitácora (más reciente primero)
        $bitacoraQuery = $this->construirQueryBitacora($request);

        // Resumen dinámico sobre el universo filtrado actual
        $conteosPorTipo = (clone $bitacoraQuery)
            ->reorder()
            ->select('tipo_movimiento', DB::raw('COUNT(*) as total'))
            ->groupBy('tipo_movimiento')
            ->pluck('total', 'tipo_movimiento');

        $resumenFiltros = [
            'entradas' => (int) ($conteosPorTipo['Entrada de Stock'] ?? 0),
            'reservas' => (int) ($conteosPorTipo['Reserva de Stock'] ?? 0),
            'salidas' => (int) ($conteosPorTipo['Salida de Stock'] ?? 0),
            'cuarentena' => (int) ($conteosPorTipo['Cuarentena RMA'] ?? 0),
            'ajustes' => (int) ($conteosPorTipo['Ajuste / Consumo Interno'] ?? 0),
        ];

        $movimientos = $bitacoraQuery->paginate(10)->withQueryString();

        // 2. Historial de Fluctuación Cambiaria (tasa_cambio más reciente primero)
        $tasasCambio = TasaCambio::with('administrador')
            ->orderByDesc('fecha')
            ->orderByDesc('id_tasa')
            ->limit(15)
            ->get();

        return view('admin.auditoria.index', compact(
            'usuarios',
            'movimientos',
            'resumenFiltros',
            'tasasCambio',
            'fechaDesde',
            'fechaHasta',
            'usuarioFiltro',
            'tipoFiltro'
        ));
    }

    public function show(int $movimiento): View
    {
        $registro = BitacoraAuditoria::with(['usuario.rol', 'producto.categoria'])
            ->findOrFail($movimiento);

        $idFormateado = str_pad((string) $registro->id_movimiento, 5, '0', STR_PAD_LEFT);
        $metaAccion = $this->obtenerMetaAccion($registro->tipo_movimiento, $registro->documento_origen);
        $contexto = $this->reconstruirContextoDocumental($registro);
        $productosAfectados = $this->reconstruirProductosAfectados($registro);

        return view('admin.auditoria.show', [
            'movimiento' => $registro,
            'idFormateado' => $idFormateado,
            'metaAccion' => $metaAccion,
            'respaldo' => $contexto['respaldo'],
            'recorrido' => $contexto['recorrido'],
            'productosAfectados' => $productosAfectados,
        ]);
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
                'Usuario Responsable',
                'Rol Activo',
                'Tipo Movimiento',
                'SKU',
                'Producto',
                'Cantidad',
                'Stock Físico Anterior',
                'Stock Físico Nuevo',
                'Documento Origen',
                'Justificación',
            ], ';');

            foreach ($registros as $m) {
                fputcsv($out, [
                    str_pad((string) $m->id_movimiento, 5, '0', STR_PAD_LEFT),
                    $m->fecha_hora?->format('Y-m-d H:i:s'),
                    $m->usuario?->nombre_completo ?? 'Sistema',
                    $m->rol_activo,
                    $m->tipo_movimiento,
                    $m->sku,
                    $m->producto?->nombre ?? $m->sku,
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

    public function exportarBitacoraPdf(Request $request): View
    {
        $registros = $this->construirQueryBitacora($request)->limit(200)->get();
        $tasasCambio = TasaCambio::with('administrador')
            ->orderByDesc('fecha')
            ->orderByDesc('id_tasa')
            ->limit(10)
            ->get();

        $fechaDesde = trim((string) $request->input('fecha_desde', $request->input('desde', '')));
        $fechaHasta = trim((string) $request->input('fecha_hasta', $request->input('hasta', '')));
        $tipoFiltro = trim((string) $request->input('tipo_movimiento', ''));

        $usuarioNombre = 'Todos los usuarios';
        if ($request->filled('id_usuario')) {
            $u = Usuario::find($request->input('id_usuario'));
            if ($u) {
                $usuarioNombre = $u->nombre_completo;
            }
        }

        return view('admin.auditoria.export-pdf', compact(
            'registros',
            'tasasCambio',
            'fechaDesde',
            'fechaHasta',
            'tipoFiltro',
            'usuarioNombre'
        ));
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
                fputcsv($out, ['Efectivo BOB Neto', number_format($fin['neto_efectivo_bob'], 2, '.', '')], ';');
                fputcsv($out, ['Efectivo USD expresado en Bs.', number_format($fin['neto_usd_en_bs'], 2, '.', '')], ';');
                fputcsv($out, ['Pagos QR Bs. Neto', number_format($fin['neto_qr_bs'], 2, '.', '')], ';');
                fputcsv($out, ['Transferencias Bancarias Bs. Neto', number_format($fin['neto_transf_bs'], 2, '.', '')], ';');
            }

            fclose($out);
        }, $nombreArchivo, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function construirQueryBitacora(Request $request): Builder
    {
        $query = BitacoraAuditoria::with(['usuario', 'producto'])
            ->orderByDesc('fecha_hora')
            ->orderByDesc('id_movimiento');

        $desde = trim((string) $request->input('fecha_desde', $request->input('desde', '')));
        if ($desde !== '') {
            $query->whereDate('fecha_hora', '>=', $desde);
        }

        $hasta = trim((string) $request->input('fecha_hasta', $request->input('hasta', '')));
        if ($hasta !== '') {
            $query->whereDate('fecha_hora', '<=', $hasta);
        }

        if ($request->filled('id_usuario')) {
            $query->where('id_usuario', $request->input('id_usuario'));
        }

        $tipo = trim((string) $request->input('tipo_movimiento', ''));
        if ($tipo !== '') {
            if ($tipo === 'Ajuste de Inventario') {
                $query->where('tipo_movimiento', 'Ajuste / Consumo Interno');
            } elseif ($tipo === 'Reembolso') {
                $query->where(function ($q) {
                    $q->where('justificacion', 'like', '%reembolso%')
                        ->orWhere('justificacion', 'like', '%devoluci%');
                });
            } else {
                $query->where('tipo_movimiento', $tipo);
            }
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

    /**
     * @return array{etiqueta: string, sigla: string, bg: string, color: string, icono: string}
     */
    private function obtenerMetaAccion(string $tipo, string $documento): array
    {
        $prefijo = strtoupper(explode('-', $documento)[0] ?? '');

        return match ($tipo) {
            'Salida de Stock' => [
                'etiqueta' => 'Salida de Stock' . ($prefijo !== '' ? " ({$prefijo})" : ''),
                'sigla' => $prefijo ?: 'SAL',
                'bg' => '#FEF2F2',
                'color' => '#B91C1C',
                'icono' => '↗',
            ],
            'Entrada de Stock' => [
                'etiqueta' => 'Entrada de Stock' . ($prefijo !== '' ? " ({$prefijo})" : ''),
                'sigla' => $prefijo ?: 'ING',
                'bg' => '#ECFDF3',
                'color' => '#157448',
                'icono' => '↙',
            ],
            'Reserva de Stock' => [
                'etiqueta' => 'Reserva de Stock' . ($prefijo !== '' ? " ({$prefijo})" : ''),
                'sigla' => $prefijo ?: 'ORD',
                'bg' => '#FFF8EB',
                'color' => '#96651D',
                'icono' => '◷',
            ],
            'Cuarentena RMA' => [
                'etiqueta' => 'Cuarentena RMA' . ($prefijo !== '' ? " ({$prefijo})" : ''),
                'sigla' => $prefijo ?: 'RMA',
                'bg' => '#F3E8FF',
                'color' => '#7E22CE',
                'icono' => '⊘',
            ],
            default => [
                'etiqueta' => 'Ajuste de Inventario' . ($prefijo !== '' ? " ({$prefijo})" : ''),
                'sigla' => $prefijo ?: 'AUT',
                'bg' => '#F1F5F9',
                'color' => '#475569',
                'icono' => '⇄',
            ],
        };
    }

    /**
     * @return array{respaldo: array<int, array{label: string, valor: string, destacado?: string}>, recorrido: array<int, array{paso: string, titulo: string, codigo: string, detalle: string, fecha: string, activo: bool}>}
     */
    private function reconstruirContextoDocumental(BitacoraAuditoria $mov): array
    {
        $doc = strtoupper(trim((string) $mov->documento_origen));
        $tasaDia = TasaCambio::whereDate('fecha', '<=', $mov->fecha_hora?->toDateString() ?? now()->toDateString())
            ->orderByDesc('fecha')
            ->first();

        $tasaFallbackTexto = $tasaDia
            ? 'Bs. ' . number_format((float) $tasaDia->tasa_usd, 2, ',', '.') . ' / $us (referencial del día)'
            : 'No registrada en la fecha';

        // 1. Documento de Salida Comercial (SAL) o Orden Maestra (ORD)
        if (str_starts_with($doc, 'SAL-') || str_starts_with($doc, 'ORD-')) {
            $salida = null;
            $orden = null;
            $reparacion = null;

            if (str_starts_with($doc, 'SAL-')) {
                $salida = SalidaComercial::with(['cobroPago', 'ordenMaestra.cotizacion', 'ordenMaestra.cliente', 'ordenMaestra.entregasActas', 'reparacion.cliente', 'reparacion.entregasActas'])
                    ->find($doc);
                $orden = $salida?->ordenMaestra;
                $reparacion = $salida?->reparacion;
            } else {
                $orden = OrdenMaestra::with(['cotizacion', 'cliente', 'cobrosPagos', 'salidasComerciales.cobroPago', 'entregasActas'])
                    ->find($doc);
                $salida = $orden?->salidasComerciales?->sortByDesc('fecha_hora')->first();
            }

            $cobro = $salida?->cobroPago ?? $orden?->cobrosPagos?->sortByDesc('fecha_hora')->first();
            $entrega = $orden?->entregasActas?->sortByDesc('fecha_hora')->first()
                ?? $reparacion?->entregasActas?->sortByDesc('fecha_hora')->first();

            $autVinculada = $cobro?->codigo_aut
                ? AutorizacionExcepcional::find($cobro->codigo_aut)
                : null;

            $importeTexto = 'Sin cobro liquidado aún';
            $desgloseTexto = 'Reserva preventiva en espera de Caja';
            $tasaTexto = $tasaFallbackTexto;

            if ($cobro) {
                $importeTexto = 'Bs. ' . number_format((float) $cobro->total_consolidado_bs, 2, ',', '.');
                if ($orden) {
                    $importeTexto .= ' ($us ' . number_format((float) $orden->total_usd, 2, ',', '.') . ')';
                }
                $partesPago = [];
                if ((float) $cobro->monto_bs_efectivo > 0) {
                    $partesPago[] = 'Efectivo Bs. ' . number_format((float) $cobro->monto_bs_efectivo, 2, ',', '.');
                }
                if ((float) $cobro->monto_usd_fisico > 0) {
                    $partesPago[] = 'Efectivo $us ' . number_format((float) $cobro->monto_usd_fisico, 2, ',', '.');
                }
                if ((float) $cobro->monto_qr_bs > 0) {
                    $partesPago[] = 'QR Bs. ' . number_format((float) $cobro->monto_qr_bs, 2, ',', '.');
                }
                if ((float) $cobro->monto_transferencia_bs > 0) {
                    $partesPago[] = 'Transf. Bs. ' . number_format((float) $cobro->monto_transferencia_bs, 2, ',', '.');
                }
                $desgloseTexto = count($partesPago) > 0 ? implode(' + ', $partesPago) : $cobro->tipo_operacion;
                $tasaTexto = 'Bs. ' . number_format((float) $cobro->tasa_usd_aplicada, 2, ',', '.') . ' / $us (fijada al cobro)';
            } elseif ($orden) {
                $importeTexto = '$us ' . number_format((float) $orden->total_usd, 2, ',', '.') . ' (Saldo pendiente: $us ' . number_format((float) $orden->saldo_pendiente_usd, 2, ',', '.') . ')';
            }

            $respaldo = [
                ['label' => 'Documento de salida', 'valor' => $salida?->codigo_sal ?? ($mov->tipo_movimiento === 'Reserva de Stock' ? 'Pendiente de liquidación' : $doc)],
                ['label' => 'Orden origen', 'valor' => $orden?->codigo_ord ?? $reparacion?->codigo_rep ?? $doc],
                ['label' => 'Importe liquidado', 'valor' => $importeTexto],
                ['label' => 'Desglose de pago', 'valor' => $desgloseTexto],
                ['label' => 'Tasa histórica aplicada', 'valor' => $tasaTexto, 'destacado' => 'green'],
                ['label' => 'Autorización excepcional', 'valor' => $autVinculada ? "{$autVinculada->codigo_aut} · {$autVinculada->estado}" : 'No requerida'],
            ];

            $esSalidaActual = $mov->tipo_movimiento === 'Salida de Stock';
            $esReservaActual = $mov->tipo_movimiento === 'Reserva de Stock';

            $recorrido = [
                [
                    'paso' => 'Paso 1',
                    'titulo' => 'Cotización / Preventa',
                    'codigo' => $orden?->codigo_cot ?? 'Venta directa',
                    'detalle' => $orden?->cliente?->nombre_razon_social ?? $reparacion?->cliente?->nombre_razon_social ?? 'Cliente registrado',
                    'fecha' => $orden?->cotizacion?->fecha_emision?->format('d/m/Y H:i') ?? ($orden?->fecha_hora?->format('d/m/Y H:i') ?? '—'),
                    'activo' => false,
                ],
                [
                    'paso' => 'Paso 2',
                    'titulo' => 'Orden Maestra y Reserva',
                    'codigo' => $orden?->codigo_ord ?? ($reparacion?->codigo_rep ?? $doc),
                    'detalle' => $orden ? ($orden->tipo_orden . ' · ' . $orden->estado_financiero) : 'Orden vinculada',
                    'fecha' => $orden?->fecha_hora?->format('d/m/Y H:i') ?? $mov->fecha_hora?->format('d/m/Y H:i') ?? '—',
                    'activo' => $esReservaActual,
                ],
                [
                    'paso' => 'Paso 3',
                    'titulo' => 'Liquidación y Salida (Caja)',
                    'codigo' => $salida?->codigo_sal ?? 'Pendiente de SAL',
                    'detalle' => $salida ? 'Descuento automático de inventario físico' : 'En espera de liquidación total',
                    'fecha' => $salida?->fecha_hora?->format('d/m/Y H:i') ?? 'Pendiente',
                    'activo' => $esSalidaActual,
                ],
                [
                    'paso' => 'Paso 4',
                    'titulo' => 'Taller y Entrega Final',
                    'codigo' => $entrega ? ('Acta #' . $entrega->id_entrega) : ($orden?->estado_entrega ?? 'Pendiente'),
                    'detalle' => $entrega
                        ? ('Entregado a ' . $entrega->receptor_nombre)
                        : ($orden ? ('Técnico: ' . $orden->estado_tecnico) : 'En seguimiento'),
                    'fecha' => $entrega?->fecha_hora?->format('d/m/Y H:i') ?? 'En curso',
                    'activo' => ! $esSalidaActual && ! $esReservaActual,
                ],
            ];

            return compact('respaldo', 'recorrido');
        }

        // 2. Documento de Ingreso de Almacén (ING) o Compra (COM)
        if (str_starts_with($doc, 'ING-') || str_starts_with($doc, 'COM-')) {
            $ingreso = str_starts_with($doc, 'ING-')
                ? IngresoAlmacen::with(['compra.proveedor', 'administrador'])->find($doc)
                : IngresoAlmacen::with(['compra.proveedor', 'administrador'])->where('codigo_com', $doc)->latest('fecha_hora')->first();

            $compra = $ingreso?->compra ?? (str_starts_with($doc, 'COM-') ? Compra::with('proveedor')->find($doc) : null);

            $importeCompra = $compra
                ? 'Bs. ' . number_format((float) $compra->total_consolidado_bs, 2, ',', '.') . ' (' . $compra->moneda_origen . ' ' . number_format((float) $compra->total_moneda_origen, 2, ',', '.') . ')'
                : 'Registro de ingreso físico';

            $tasaCompra = $compra
                ? 'USD Bs. ' . number_format((float) $compra->tasa_usd_hist, 2, ',', '.') . ' · USDT Bs. ' . number_format((float) $compra->tasa_usdt_hist, 2, ',', '.')
                : $tasaFallbackTexto;

            $respaldo = [
                ['label' => 'Documento de entrada', 'valor' => $ingreso?->codigo_ing ?? $doc],
                ['label' => 'Compra origen', 'valor' => $compra?->codigo_com ?? 'Ingreso directo'],
                ['label' => 'Importe consolidado', 'valor' => $importeCompra],
                ['label' => 'Proveedor y comprobante', 'valor' => $compra ? (($compra->proveedor?->razon_social ?? 'Proveedor') . ' · Fact. ' . $compra->nro_factura_recibo) : 'Recepción de mercadería'],
                ['label' => 'Tasa histórica aplicada', 'valor' => $tasaCompra, 'destacado' => 'green'],
                ['label' => 'Autorización excepcional', 'valor' => 'No requerida'],
            ];

            $recorrido = [
                [
                    'paso' => 'Paso 1',
                    'titulo' => 'Orden de Compra',
                    'codigo' => $compra?->codigo_com ?? 'Compra registrada',
                    'detalle' => $compra?->proveedor?->razon_social ?? 'Proveedor oficial',
                    'fecha' => $compra?->fecha?->format('d/m/Y') ?? '—',
                    'activo' => false,
                ],
                [
                    'paso' => 'Paso 2',
                    'titulo' => 'Recepción Física (ING)',
                    'codigo' => $ingreso?->codigo_ing ?? $doc,
                    'detalle' => ($ingreso ? $ingreso->total_unidades . ' unidades recibidas' : 'Verificación en almacén'),
                    'fecha' => $ingreso?->fecha_hora?->format('d/m/Y H:i') ?? $mov->fecha_hora?->format('d/m/Y H:i') ?? '—',
                    'activo' => true,
                ],
                [
                    'paso' => 'Paso 3',
                    'titulo' => 'Actualización de Inventario',
                    'codigo' => 'ID ' . str_pad((string) $mov->id_movimiento, 5, '0', STR_PAD_LEFT),
                    'detalle' => 'Stock físico: ' . $mov->stock_fisico_anterior . ' → ' . $mov->stock_fisico_nuevo,
                    'fecha' => $mov->fecha_hora?->format('d/m/Y H:i') ?? '—',
                    'activo' => false,
                ],
                [
                    'paso' => 'Paso 4',
                    'titulo' => 'Estado de la Compra',
                    'codigo' => $compra?->estado ?? 'Completada',
                    'detalle' => 'Disponible para venta y ensamblaje',
                    'fecha' => $compra?->updated_at?->format('d/m/Y H:i') ?? 'Vigente',
                    'activo' => false,
                ],
            ];

            return compact('respaldo', 'recorrido');
        }

        // 3. Garantía RMA o Reparación (RMA / REP)
        if (str_starts_with($doc, 'RMA-') || str_starts_with($doc, 'REP-')) {
            $rma = str_starts_with($doc, 'RMA-')
                ? GarantiaRma::with(['cliente', 'proveedor', 'ordenOrigen', 'reparacionOrigen', 'entregasActas', 'cobrosPagos'])->find($doc)
                : GarantiaRma::with(['cliente', 'proveedor', 'ordenOrigen', 'reparacionOrigen', 'entregasActas', 'cobrosPagos'])->where('codigo_rep_origen', $doc)->latest()->first();

            $rep = str_starts_with($doc, 'REP-')
                ? Reparacion::with(['cliente', 'salidasComerciales.cobroPago', 'entregasActas'])->find($doc)
                : $rma?->reparacionOrigen;

            $autRelacionada = AutorizacionExcepcional::where('documento_origen', $doc)->latest('fecha_solicitud')->first();
            $entrega = $rma?->entregasActas?->sortByDesc('fecha_hora')->first()
                ?? $rep?->entregasActas?->sortByDesc('fecha_hora')->first();
            $reembolso = $rma?->cobrosPagos?->where('tipo_operacion', 'Reembolso')?->sortByDesc('fecha_hora')?->first();

            $justLower = mb_strtolower((string) $mov->justificacion);
            $pasoActivoRma = 2;

            if (
                str_contains($justLower, 'acta #')
                || str_contains($justLower, 'entrega de garantía')
                || str_contains($justLower, 'devolución de unidad original')
                || str_contains($justLower, 'devolución física')
                || str_contains($justLower, 'cierre definitivo')
                || str_contains($justLower, 'reembolso')
            ) {
                $pasoActivoRma = 4;
            } elseif (
                str_contains($justLower, 'dictamen')
                || str_contains($justLower, 'respuesta favorable')
                || str_contains($justLower, 'nota de crédito')
                || str_contains($justLower, 'reemplazo')
                || str_contains($justLower, 'reparación')
                || str_contains($justLower, 'resolución')
                || str_contains($justLower, 'reingreso a stock vendible')
                || str_contains($justLower, 'no apta')
            ) {
                $pasoActivoRma = 3;
            }

            $respaldo = [
                ['label' => 'Documento técnico / RMA', 'valor' => $rma?->codigo_rma ?? $rep?->codigo_rep ?? $doc],
                ['label' => 'Documento origen', 'valor' => $rma?->codigo_ord_origen ?? $rma?->codigo_rep_origen ?? $rep?->codigo_rep ?? $doc],
                ['label' => 'Cliente / Proveedor', 'valor' => $rma?->cliente?->nombre_razon_social ?? $rep?->cliente?->nombre_razon_social ?? ($rma?->proveedor?->razon_social ?? 'Gestión interna')],
                ['label' => 'Estado del caso', 'valor' => $rma?->estado ?? $rep?->estado_tecnico ?? 'Registrado'],
                ['label' => 'Tasa histórica aplicada', 'valor' => $tasaFallbackTexto, 'destacado' => 'green'],
                ['label' => 'Autorización excepcional', 'valor' => $autRelacionada ? "{$autRelacionada->codigo_aut} · {$autRelacionada->estado}" : 'No requerida'],
            ];

            $paso4Codigo = $entrega
                ? ('Acta #' . $entrega->id_entrega)
                : ($reembolso ? 'Reembolso en Caja' : ($rma?->estado ?? 'Abierto'));
            $paso4Detalle = $entrega
                ? ('Entregado a ' . $entrega->receptor_nombre)
                : ($reembolso
                    ? ('Bs. ' . number_format((float) $reembolso->total_consolidado_bs, 2, ',', '.'))
                    : ($rma?->estado === 'Cerrado' ? 'Expediente cerrado definitivamente' : 'Sin acta emitida aún'));
            $paso4Fecha = $pasoActivoRma === 4
                ? ($mov->fecha_hora?->format('d/m/Y H:i') ?? '—')
                : ($entrega?->fecha_hora?->format('d/m/Y H:i')
                    ?? $reembolso?->fecha_hora?->format('d/m/Y H:i')
                    ?? ($rma?->estado === 'Cerrado' ? ($rma->updated_at?->format('d/m/Y H:i') ?? 'Cerrado') : 'Pendiente'));

            $recorrido = [
                [
                    'paso' => 'Paso 1',
                    'titulo' => 'Origen del Caso',
                    'codigo' => $rma?->codigo_ord_origen ?? $rma?->codigo_rep_origen ?? $rep?->codigo_rep ?? $doc,
                    'detalle' => $rma ? ('Origen: ' . $rma->origen) : ($rep?->equipo_descripcion ?? 'Recepción técnica'),
                    'fecha' => $rep?->fecha_ingreso?->format('d/m/Y H:i') ?? $rma?->created_at?->format('d/m/Y H:i') ?? $mov->fecha_hora?->format('d/m/Y H:i') ?? '—',
                    'activo' => false,
                ],
                [
                    'paso' => 'Paso 2',
                    'titulo' => 'Cuarentena / Diagnóstico',
                    'codigo' => $rma?->codigo_rma ?? $doc,
                    'detalle' => $rma ? ('S/N: ' . ($rma->numero_serie_defectuoso ?: 'Registrado')) : ($mov->tipo_movimiento),
                    'fecha' => $pasoActivoRma === 2
                        ? ($mov->fecha_hora?->format('d/m/Y H:i') ?? '—')
                        : ($rma?->created_at?->format('d/m/Y H:i') ?? '—'),
                    'activo' => $pasoActivoRma === 2,
                ],
                [
                    'paso' => 'Paso 3',
                    'titulo' => 'Dictamen / Resolución',
                    'codigo' => $rma?->tipo_resolucion ?? ($autRelacionada?->codigo_aut ?? 'En evaluación'),
                    'detalle' => $rma?->dictamen_proveedor ?? ($autRelacionada ? 'Autorización ' . $autRelacionada->estado : 'Seguimiento en curso'),
                    'fecha' => $pasoActivoRma === 3
                        ? ($mov->fecha_hora?->format('d/m/Y H:i') ?? '—')
                        : ($rma?->tipo_resolucion ? ($rma->updated_at?->format('d/m/Y H:i') ?? 'Registrado') : 'Pendiente'),
                    'activo' => $pasoActivoRma === 3,
                ],
                [
                    'paso' => 'Paso 4',
                    'titulo' => 'Cierre y Entrega',
                    'codigo' => $paso4Codigo,
                    'detalle' => $paso4Detalle,
                    'fecha' => $paso4Fecha,
                    'activo' => $pasoActivoRma === 4,
                ],
            ];

            return compact('respaldo', 'recorrido');
        }

        // 4. Autorización Excepcional (AUT) u otros ajustes
        $aut = str_starts_with($doc, 'AUT-')
            ? AutorizacionExcepcional::with(['solicitante', 'administradorResolutor'])->find($doc)
            : null;

        $respaldo = [
            ['label' => 'Documento de control', 'valor' => $aut?->codigo_aut ?? $doc],
            ['label' => 'Documento / SKU origen', 'valor' => $aut?->documento_origen ?? $mov->sku],
            ['label' => 'Importe liquidado', 'valor' => 'Sin movimiento comercial (control interno)'],
            ['label' => 'Tipo de autorización', 'valor' => $aut?->tipo_operacion ?? $mov->tipo_movimiento],
            ['label' => 'Tasa histórica aplicada', 'valor' => $tasaFallbackTexto, 'destacado' => 'green'],
            ['label' => 'Autorización excepcional', 'valor' => $aut ? "{$aut->codigo_aut} · {$aut->estado}" : 'Registro directo'],
        ];

        $recorrido = [
            [
                'paso' => 'Paso 1',
                'titulo' => 'Solicitud Excepcional',
                'codigo' => $aut?->codigo_aut ?? $doc,
                'detalle' => 'Solicitante: ' . ($aut?->solicitante?->nombre_completo ?? $mov->usuario?->nombre_completo ?? 'Administrador'),
                'fecha' => $aut?->fecha_solicitud?->format('d/m/Y H:i') ?? $mov->fecha_hora?->format('d/m/Y H:i') ?? '—',
                'activo' => false,
            ],
            [
                'paso' => 'Paso 2',
                'titulo' => 'Resolución Administrativa',
                'codigo' => $aut?->estado ?? 'Aprobada',
                'detalle' => 'Resolutor: ' . ($aut?->administradorResolutor?->nombre_completo ?? $mov->usuario?->nombre_completo ?? 'Administrador'),
                'fecha' => $aut?->fecha_resolucion?->format('d/m/Y H:i') ?? $mov->fecha_hora?->format('d/m/Y H:i') ?? '—',
                'activo' => false,
            ],
            [
                'paso' => 'Paso 3',
                'titulo' => 'Impacto en Inventario',
                'codigo' => 'ID ' . str_pad((string) $mov->id_movimiento, 5, '0', STR_PAD_LEFT),
                'detalle' => 'Variación: ' . ($mov->cantidad_variacion > 0 ? '+' . $mov->cantidad_variacion : $mov->cantidad_variacion) . ' uds.',
                'fecha' => $mov->fecha_hora?->format('d/m/Y H:i') ?? '—',
                'activo' => true,
            ],
            [
                'paso' => 'Paso 4',
                'titulo' => 'Estado Actual del Producto',
                'codigo' => $mov->sku,
                'detalle' => 'Stock físico actual: ' . ($mov->producto?->stock_fisico ?? $mov->stock_fisico_nuevo) . ' uds.',
                'fecha' => 'Vigente',
                'activo' => false,
            ],
        ];

        return compact('respaldo', 'recorrido');
    }

    /**
     * @return array<int, array{nombre: string, sku: string, variacion: int, tipo: string, fisico_antes: int, fisico_despues: int, reservadas_antes: int, reservadas_despues: int, disponible_antes: int, disponible_despues: int, impacto_cuarentena: ?string, es_actual: bool}>
     */
    private function reconstruirProductosAfectados(BitacoraAuditoria $mov): array
    {
        $docUpper = strtoupper(trim((string) $mov->documento_origen));
        $esMovimientoIndividual = in_array($mov->tipo_movimiento, ['Cuarentena RMA', 'Ajuste / Consumo Interno'], true)
            || str_starts_with($docUpper, 'RMA-')
            || str_starts_with($docUpper, 'AUT-');

        if ($esMovimientoIndividual) {
            $hermanos = collect([$mov]);
        } else {
            $ventanaInicio = $mov->fecha_hora?->copy()->subSeconds(5);
            $ventanaFin = $mov->fecha_hora?->copy()->addSeconds(5);

            $candidatos = BitacoraAuditoria::with('producto')
                ->where('documento_origen', $mov->documento_origen)
                ->where('tipo_movimiento', $mov->tipo_movimiento)
                ->when($ventanaInicio && $ventanaFin, fn ($q) => $q->whereBetween('fecha_hora', [$ventanaInicio, $ventanaFin]))
                ->orderBy('id_movimiento')
                ->get();

            if (! $candidatos->contains('id_movimiento', $mov->id_movimiento)) {
                $candidatos->push($mov);
            }

            // Evitar filas repetidas para un mismo SKU priorizando el movimiento consultado
            $hermanos = $candidatos
                ->sortBy(fn (BitacoraAuditoria $item) => $item->id_movimiento === $mov->id_movimiento ? 0 : 1)
                ->unique('sku')
                ->sortBy('id_movimiento')
                ->values();
        }

        $filas = [];
        foreach ($hermanos as $item) {
            $fisAntes = (int) $item->stock_fisico_anterior;
            $fisDespues = (int) $item->stock_fisico_nuevo;
            $var = (int) $item->cantidad_variacion;
            $resActual = (int) ($item->producto?->stock_reservado ?? 0);

            if ($item->tipo_movimiento === 'Reserva de Stock') {
                // La reserva sube o libera stock_reservado sin alterar stock_fisico
                if ($var >= 0) {
                    $resDespues = max($resActual, $var);
                    $resAntes = max(0, $resDespues - $var);
                } else {
                    $resDespues = $resActual;
                    $resAntes = $resDespues + abs($var);
                }
            } elseif ($item->tipo_movimiento === 'Salida de Stock') {
                // La liquidación en Caja libera la reserva previa y descuenta stock_fisico
                $liberadas = abs($var);
                $resDespues = $resActual;
                $resAntes = $resDespues + $liberadas;
                // Evita que reservadas_antes supere fisico_antes si fue salida directa sin reserva previa
                if ($resAntes > $fisAntes) {
                    $resAntes = min($fisAntes, $resDespues);
                }
            } else {
                // Entradas, cuarentena y ajustes mantienen el stock reservado intacto
                $resAntes = min($resActual, $fisAntes);
                $resDespues = min($resActual, $fisDespues);
            }

            $dispAntes = max(0, $fisAntes - $resAntes);
            $dispDespues = max(0, $fisDespues - $resDespues);

            $impactoCuarentena = null;
            if ($item->tipo_movimiento === 'Cuarentena RMA') {
                if ($var === 0) {
                    $impactoCuarentena = 'Custodia de Cuarentena · Stock vendible sin cambios';
                } elseif ($var < 0) {
                    $impactoCuarentena = 'Aislado en Cuarentena desde Stock Propio';
                } else {
                    $impactoCuarentena = 'Reingreso a Stock vendible desde Cuarentena';
                }
            }

            $filas[] = [
                'nombre' => $item->producto?->nombre ?? $item->sku,
                'sku' => $item->sku,
                'variacion' => $var,
                'tipo' => $item->tipo_movimiento,
                'fisico_antes' => $fisAntes,
                'fisico_despues' => $fisDespues,
                'reservadas_antes' => $resAntes,
                'reservadas_despues' => $resDespues,
                'disponible_antes' => $dispAntes,
                'disponible_despues' => $dispDespues,
                'impacto_cuarentena' => $impactoCuarentena,
                'es_actual' => $item->id_movimiento === $mov->id_movimiento,
            ];
        }

        return $filas;
    }

    private function calcularReportesOperativos(string $desde, string $hasta): array
    {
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

        $comprasSugeridas = Producto::with('categoria')
            ->where('estado', 'Activo')
            ->whereColumn('stock_disponible', '<=', 'stock_minimo')
            ->orderBy('stock_disponible')
            ->get();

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
