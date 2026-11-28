@extends('layouts.app')

@section('title', 'Reportes y Bitácora de Auditoría (CU-20) — InfoMeta')
@section('breadcrumb-parent', 'Panel de Administrador')
@section('breadcrumb-current', 'Reportes y Auditoría')

@section('content')
    <div class="page-header">
        <div class="page-title-group">
            <span class="page-eyebrow">Trazabilidad Inmutable y Reportes Operativos · CU-20 · RNF-08 · RF-23</span>
            <h1 class="page-title">Reportes y Bitácora de Auditoría</h1>
            <p class="page-subtitle">
                Consulta estrictamente en modo solo lectura (prohibido editar o eliminar movimientos históricos) con exportación limpia a CSV/Excel.
            </p>
        </div>
        <div class="header-actions">
            <a href="{{ route('admin.auditoria', ['seccion' => 'bitacora', 'desde' => $desde, 'hasta' => $hasta]) }}" class="btn {{ $seccion === 'bitacora' ? 'btn-primary' : 'btn-secondary' }}">
                Bitácora de Auditoría
            </a>
            <a href="{{ route('admin.auditoria', ['seccion' => 'reportes', 'desde' => $desde, 'hasta' => $hasta]) }}" class="btn {{ $seccion === 'reportes' ? 'btn-primary' : 'btn-secondary' }}">
                Reportes Operativos (RF-23)
            </a>
        </div>
    </div>

    @if ($seccion === 'bitacora')
        <!-- SECCIÓN 1: BITÁCORA DE AUDITORÍA INMUTABLE -->
        <section class="card">
            <form method="GET" action="{{ route('admin.auditoria') }}" class="toolbar">
                <input type="hidden" name="seccion" value="bitacora" />
                <div class="toolbar-filters" style="width: 100%; justify-content: space-between;">
                    <div style="display: flex; gap: 8px; flex-wrap: wrap; align-items: center;">
                        <input type="date" name="desde" value="{{ request('desde') }}" class="input-control" title="Desde" />
                        <input type="date" name="hasta" value="{{ request('hasta') }}" class="input-control" title="Hasta" />
                        <select name="id_usuario" class="input-control">
                            <option value="">Todos los usuarios</option>
                            @foreach ($usuarios as $u)
                                <option value="{{ $u->id_usuario }}" @selected((string) request('id_usuario') === (string) $u->id_usuario)>
                                    {{ $u->nombre_completo }}
                                </option>
                            @endforeach
                        </select>
                        <select name="tipo_movimiento" class="input-control">
                            <option value="">Todos los movimientos</option>
                            @foreach ([
                                'Entrada de Stock',
                                'Reserva de Stock',
                                'Salida de Stock',
                                'Cuarentena RMA',
                                'Ajuste / Consumo Interno',
                            ] as $tm)
                                <option value="{{ $tm }}" @selected(request('tipo_movimiento') === $tm)>{{ $tm }}</option>
                            @endforeach
                        </select>
                        <input
                            type="text"
                            name="documento_origen"
                            value="{{ request('documento_origen') }}"
                            class="input-control code-mono"
                            style="width: 195px;"
                            placeholder="Doc. (ORD, ING, SAL...) o SKU"
                        />
                        <button type="submit" class="btn btn-secondary">Filtrar</button>
                    </div>

                    <a href="{{ route('admin.auditoria.exportar-bitacora', request()->query()) }}" class="btn btn-secondary">
                        ↓ Exportar CSV
                    </a>
                </div>
            </form>

            <div class="table-responsive">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>ID / Fecha</th>
                            <th>Usuario / Rol</th>
                            <th>Tipo Movimiento</th>
                            <th>SKU</th>
                            <th>Variación</th>
                            <th>Físico Ant. → Nuevo</th>
                            <th>Doc. Origen</th>
                            <th>Justificación</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($movimientos as $mov)
                            <tr>
                                <td>
                                    <span class="code-mono">#{{ $mov->id_movimiento }}</span>
                                    <span class="cell-sub">{{ $mov->fecha_hora->format('d/m/Y H:i:s') }}</span>
                                </td>
                                <td>
                                    <span class="cell-main">{{ $mov->usuario?->nombre_completo }}</span>
                                    <span class="cell-sub">{{ $mov->rol_activo }}</span>
                                </td>
                                <td>
                                    <span class="badge {{ $mov->tipo_movimiento === 'Entrada de Stock' ? 'badge-success' : ($mov->tipo_movimiento === 'Salida de Stock' ? 'badge-info' : 'badge-warning') }}">
                                        {{ $mov->tipo_movimiento }}
                                    </span>
                                </td>
                                <td><span class="code-mono">{{ $mov->sku }}</span></td>
                                <td>
                                    <strong class="code-mono" style="color: {{ $mov->cantidad_variacion > 0 ? 'var(--success-text)' : ($mov->cantidad_variacion < 0 ? 'var(--danger-text)' : 'var(--text-secondary)') }};">
                                        {{ $mov->cantidad_variacion > 0 ? '+' . $mov->cantidad_variacion : $mov->cantidad_variacion }}
                                    </strong>
                                </td>
                                <td><span class="code-mono">{{ $mov->stock_fisico_anterior }} → {{ $mov->stock_fisico_nuevo }}</span></td>
                                <td><span class="code-mono">{{ $mov->documento_origen }}</span></td>
                                <td style="max-width: 280px; font-size: 12px; color: var(--text-secondary);">{{ $mov->justificacion }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" style="text-align: center; padding: 28px; color: var(--text-muted);">
                                    No se encontraron registros en la bitácora para los criterios aplicados.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($movimientos->hasPages())
                <div style="padding: 14px 20px; border-top: 1px solid var(--border-light);">
                    {{ $movimientos->links() }}
                </div>
            @endif
        </section>
    @else
        <!-- SECCIÓN 2: REPORTES OPERATIVOS (RF-23) -->
        <section class="card">
            <form method="GET" action="{{ route('admin.auditoria') }}" class="toolbar">
                <input type="hidden" name="seccion" value="reportes" />
                <div style="display: flex; align-items: center; gap: 10px; flex-wrap: wrap;">
                    <span class="form-label">Rango del Periodo:</span>
                    <input type="date" name="desde" value="{{ $desde }}" class="input-control" style="width: auto;" />
                    <span>a</span>
                    <input type="date" name="hasta" value="{{ $hasta }}" class="input-control" style="width: auto;" />
                    <button type="submit" class="btn btn-primary btn-sm">Actualizar Reportes</button>
                </div>
                <a href="{{ route('admin.auditoria.exportar-reporte', ['tipo' => 'financiero', 'desde' => $desde, 'hasta' => $hasta]) }}" class="btn btn-secondary btn-sm">
                    ↓ Exportar Financiero CSV
                </a>
            </form>
        </section>

        @php $fin = $reportes['financiero']; @endphp
        <!-- 1. Resumen Financiero Consolidado en Bs. -->
        <section class="kpi-grid">
            <div class="kpi-card">
                <div class="kpi-info">
                    <span class="kpi-label">Cobros Brutos Consolidados</span>
                    <span class="kpi-value">Bs. {{ number_format($fin['cobros_brutos_bs'], 2) }}</span>
                    <span class="kpi-meta">{{ $fin['cantidad_operaciones'] }} transacciones con TC histórica</span>
                </div>
                <div class="kpi-icon blue">BRU</div>
            </div>
            <div class="kpi-card">
                <div class="kpi-info">
                    <span class="kpi-label">Reembolsos Efectuados</span>
                    <span class="kpi-value" style="color: var(--danger-text);">Bs. {{ number_format($fin['reembolsos_bs'], 2) }}</span>
                    <span class="kpi-meta">Autorizados mediante AUT</span>
                </div>
                <div class="kpi-icon amber">REE</div>
            </div>
            <div class="kpi-card">
                <div class="kpi-info">
                    <span class="kpi-label">Recaudación Neta Consolidada</span>
                    <span class="kpi-value" style="color: var(--success-text);">Bs. {{ number_format($fin['neto_bs'], 2) }}</span>
                    <span class="kpi-meta positive">
                        BOB: {{ number_format($fin['neto_efectivo_bob'], 2) }} · USD(Bs): {{ number_format($fin['neto_usd_en_bs'], 2) }} · QR/Trf: {{ number_format($fin['neto_qr_bs'] + $fin['neto_transf_bs'], 2) }}
                    </span>
                </div>
                <div class="kpi-icon green">NET</div>
            </div>
        </section>

        <div class="form-grid-2" style="align-items: start;">
            <!-- 2. Top Productos Más Vendidos -->
            <section class="card">
                <div class="toolbar">
                    <span class="cell-main" style="font-size: 14.5px;">Top Productos Más Vendidos</span>
                    <a href="{{ route('admin.auditoria.exportar-reporte', ['tipo' => 'top_productos', 'desde' => $desde, 'hasta' => $hasta]) }}" class="btn btn-secondary btn-sm">↓ CSV</a>
                </div>
                <div class="table-responsive">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>SKU</th>
                                <th>Producto</th>
                                <th>Unid.</th>
                                <th style="text-align: right;">Total USD</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($reportes['top_productos'] as $tp)
                                <tr>
                                    <td><span class="code-mono">{{ $tp->sku }}</span></td>
                                    <td>{{ $tp->nombre }}</td>
                                    <td><strong>{{ $tp->unidades_vendidas }}</strong></td>
                                    <td style="text-align: right;"><span class="code-mono">$us {{ number_format((float) $tp->importe_usd, 2) }}</span></td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" style="text-align: center; padding: 20px; color: var(--text-muted);">Sin ventas liquidadas en este rango.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>

            <!-- 3. Listado de Compras Sugeridas -->
            <section class="card">
                <div class="toolbar">
                    <span class="cell-main" style="font-size: 14.5px;">Compras Sugeridas (Stock ≤ Mínimo)</span>
                    <a href="{{ route('admin.auditoria.exportar-reporte', ['tipo' => 'compras_sugeridas']) }}" class="btn btn-secondary btn-sm">↓ CSV</a>
                </div>
                <div class="table-responsive">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>SKU</th>
                                <th>Producto</th>
                                <th>Disp. / Mín.</th>
                                <th style="text-align: right;">Sugerido</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($reportes['compras_sugeridas'] as $cs)
                                <tr>
                                    <td><span class="code-mono">{{ $cs->sku }}</span></td>
                                    <td>{{ $cs->nombre }}</td>
                                    <td>
                                        <span class="badge badge-warning">{{ $cs->stock_disponible }} / {{ $cs->stock_minimo }}</span>
                                    </td>
                                    <td style="text-align: right;">
                                        <strong>+{{ max(1, ($cs->stock_minimo * 2) - $cs->stock_disponible) }} u.</strong>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" style="text-align: center; padding: 20px; color: var(--text-muted);">Todo el catálogo supera el stock mínimo.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>
        </div>

        <!-- 4. Historial de Ensamblajes y Reparaciones Completadas -->
        <section class="card">
            <div class="toolbar">
                <span class="cell-main" style="font-size: 14.5px;">Ensamblajes y Reparaciones Completadas en el Periodo</span>
                <a href="{{ route('admin.auditoria.exportar-reporte', ['tipo' => 'taller', 'desde' => $desde, 'hasta' => $hasta]) }}" class="btn btn-secondary btn-sm">↓ CSV</a>
            </div>
            <div class="table-responsive">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Tipo</th>
                            <th>Código</th>
                            <th>Cliente</th>
                            <th>Estado Técnico</th>
                            <th>Estado Entrega</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($reportes['ensamblajes_completados'] as $eo)
                            <tr>
                                <td><span class="badge badge-info">Ensamblaje</span></td>
                                <td><span class="code-mono">{{ $eo->codigo_ord }}</span></td>
                                <td>{{ $eo->cliente?->nombre_razon_social }}</td>
                                <td>{{ $eo->estado_tecnico }}</td>
                                <td>{{ $eo->estado_entrega }}</td>
                            </tr>
                        @endforeach
                        @foreach ($reportes['reparaciones_completadas'] as $rc)
                            <tr>
                                <td><span class="badge badge-neutral">Reparación</span></td>
                                <td><span class="code-mono">{{ $rc->codigo_rep }}</span></td>
                                <td>{{ $rc->cliente?->nombre_razon_social }}</td>
                                <td>{{ $rc->estado_tecnico }}</td>
                                <td>{{ $rc->estado_entrega }}</td>
                            </tr>
                        @endforeach
                        @if ($reportes['ensamblajes_completados']->isEmpty() && $reportes['reparaciones_completadas']->isEmpty())
                            <tr>
                                <td colspan="5" style="text-align: center; padding: 20px; color: var(--text-muted);">Sin órdenes técnicas completadas en este rango.</td>
                            </tr>
                        @endif
                    </tbody>
                </table>
            </div>
        </section>
    @endif
@endsection
