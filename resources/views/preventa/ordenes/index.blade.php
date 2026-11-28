@extends('layouts.app')

@section('title', 'Órdenes Maestras (CU-03) — InfoMeta')
@section('breadcrumb-parent', 'Panel de Preventa')
@section('breadcrumb-current', 'Órdenes Maestras')

@section('content')
    <div class="page-header">
        <div class="page-title-group">
            <span class="page-eyebrow">Seguimiento Comercial · CU-03 · RN-12</span>
            <h1 class="page-title">Órdenes Maestras</h1>
            <p class="page-subtitle">
                Control de órdenes con separación estricta de estado financiero, estado técnico y estado de entrega.
            </p>
        </div>
        <div class="header-actions">
            <a href="{{ route('preventa.cotizaciones.create') }}" class="btn btn-primary">+ Nueva Cotización</a>
        </div>
    </div>

    <section class="card">
        <form method="GET" action="{{ route('preventa.ordenes') }}" class="toolbar">
            <input
                type="text"
                name="buscar"
                value="{{ request('buscar') }}"
                class="input-control search-input"
                placeholder="Buscar por código ORD, COT, cliente o CI/NIT..."
            />
            <div class="toolbar-filters">
                <select name="tipo_orden" class="input-control">
                    <option value="">Tipo: Todos</option>
                    <option value="Venta Directa" @selected(request('tipo_orden') === 'Venta Directa')>Venta Directa</option>
                    <option value="Ensamblaje" @selected(request('tipo_orden') === 'Ensamblaje')>Ensamblaje</option>
                </select>
                <select name="estado_financiero" class="input-control">
                    <option value="">Financiero: Todos</option>
                    <option value="Pendiente de Cobro" @selected(request('estado_financiero') === 'Pendiente de Cobro')>Pendiente de Cobro</option>
                    <option value="Anticipo Recibido" @selected(request('estado_financiero') === 'Anticipo Recibido')>Anticipo Recibido</option>
                    <option value="Pagada" @selected(request('estado_financiero') === 'Pagada')>Pagada</option>
                    <option value="Anulada" @selected(request('estado_financiero') === 'Anulada')>Anulada</option>
                </select>
                <button type="submit" class="btn btn-secondary">Filtrar</button>
                @if (request()->hasAny(['buscar', 'tipo_orden', 'estado_financiero']))
                    <a href="{{ route('preventa.ordenes') }}" class="btn btn-secondary">Limpiar</a>
                @endif
            </div>
        </form>

        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Código ORD</th>
                        <th>Cliente</th>
                        <th>Tipo</th>
                        <th>Total / Saldo USD</th>
                        <th>Est. Financiero</th>
                        <th>Est. Técnico</th>
                        <th>Est. Entrega</th>
                        <th>Vigencia Reserva</th>
                        <th style="text-align: right;">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($ordenes as $ord)
                        @php
                            $minutosRestantes = ($ord->estado_financiero === 'Pendiente de Cobro' && $ord->fecha_vencimiento_reserva)
                                ? (int) max(0, now()->diffInMinutes($ord->fecha_vencimiento_reserva, false))
                                : null;
                        @endphp
                        <tr>
                            <td>
                                <span class="code-mono">{{ $ord->codigo_ord }}</span>
                                @if ($ord->codigo_cot)
                                    <span class="cell-sub">Origen: {{ $ord->codigo_cot }}</span>
                                @endif
                            </td>
                            <td>
                                <span class="cell-main">{{ $ord->cliente?->nombre_razon_social }}</span>
                                <span class="cell-sub">CI/NIT: {{ $ord->cliente?->ci_nit }}</span>
                            </td>
                            <td>
                                <span class="badge {{ $ord->tipo_orden === 'Ensamblaje' ? 'badge-info' : 'badge-neutral' }}">
                                    {{ $ord->tipo_orden }}
                                </span>
                            </td>
                            <td>
                                <span class="cell-main">$us {{ number_format((float) $ord->total_usd, 2) }}</span>
                                <span class="cell-sub">Saldo: $us {{ number_format((float) $ord->saldo_pendiente_usd, 2) }}</span>
                            </td>
                            <td>
                                @if ($ord->estado_financiero === 'Pagada')
                                    <span class="badge badge-success">● Pagada</span>
                                @elseif ($ord->estado_financiero === 'Anticipo Recibido')
                                    <span class="badge badge-info">● Anticipo Recibido</span>
                                @elseif ($ord->estado_financiero === 'Anulada')
                                    <span class="badge badge-danger">● Anulada</span>
                                @else
                                    <span class="badge badge-warning">● Pendiente de Cobro</span>
                                @endif
                            </td>
                            <td>
                                <span class="badge {{ $ord->estado_tecnico === 'Lista para Entrega' ? 'badge-success' : 'badge-neutral' }}">
                                    {{ $ord->estado_tecnico }}
                                </span>
                            </td>
                            <td>
                                <span class="badge {{ $ord->estado_entrega === 'Entregada' ? 'badge-success' : 'badge-warning' }}">
                                    {{ $ord->estado_entrega }}
                                </span>
                            </td>
                            <td>
                                @if ($minutosRestantes !== null)
                                    <span class="code-mono" style="color: var(--warning-accent);">
                                        {{ $minutosRestantes }} min (vence {{ $ord->fecha_vencimiento_reserva->format('H:i') }})
                                    </span>
                                @else
                                    <span class="cell-sub">—</span>
                                @endif
                            </td>
                            <td style="text-align: right; white-space: nowrap;">
                                @php
                                    $ordenPayload = [
                                        'codigo_ord' => $ord->codigo_ord,
                                        'cliente' => $ord->cliente?->nombre_razon_social,
                                        'tipo_orden' => $ord->tipo_orden,
                                        'total_usd' => number_format((float) $ord->total_usd, 2),
                                        'items' => $ord->detalles->map(fn ($d) => [
                                            'sku' => $d->sku,
                                            'nombre' => $d->producto?->nombre,
                                            'cantidad' => $d->cantidad,
                                            'precio_unitario_usd' => number_format((float) $d->precio_unitario_usd, 2),
                                            'subtotal_usd' => number_format((float) $d->subtotal_usd, 2),
                                        ])->values(),
                                    ];
                                @endphp
                                <div style="display: inline-flex; gap: 6px;">
                                    <button
                                        type="button"
                                        class="btn btn-secondary btn-sm"
                                        data-payload="{{ json_encode($ordenPayload, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) }}"
                                        onclick="verDetalleOrden(JSON.parse(this.dataset.payload))"
                                    >
                                        Ítems
                                    </button>

                                    @if ($ord->estado_financiero === 'Pendiente de Cobro')
                                        <button
                                            type="button"
                                            class="btn btn-danger-outline btn-sm"
                                            onclick="abrirModalAnularOrden('{{ $ord->codigo_ord }}')"
                                        >
                                            Anular Orden
                                        </button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" style="text-align: center; padding: 28px; color: var(--text-muted);">
                                No existen órdenes maestras registradas todavía.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <div class="banner-info">
        <strong>Separación estricta de estados (RN-12):</strong> Pagar en Caja o concluir el ensamblaje técnico nunca marca la orden como entregada. Toda entrega requiere acta formal en CU-19.
    </div>

    <!-- MODAL DETALLE DE ÍTEMS -->
    <div id="modalItemsOrden" class="modal-backdrop">
        <div class="modal-card" style="max-width: 620px;">
            <div class="modal-header">
                <div>
                    <h2 class="modal-title">Detalle de Orden <span id="det_codigo_ord" class="code-mono"></span></h2>
                    <p id="det_sub_ord" class="cell-sub"></p>
                </div>
                <button type="button" class="modal-close" onclick="cerrarModalesOrden()">×</button>
            </div>

            <div class="table-responsive">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>SKU</th>
                            <th>Producto</th>
                            <th>Cant.</th>
                            <th>Subtotal</th>
                        </tr>
                    </thead>
                    <tbody id="tbodyItemsOrden"></tbody>
                </table>
            </div>

            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="cerrarModalesOrden()">Cerrar</button>
            </div>
        </div>
    </div>

    <!-- MODAL ANULAR ORDEN ANTES DE COBRO -->
    <div id="modalAnularOrden" class="modal-backdrop">
        <div class="modal-card">
            <div class="modal-header">
                <div>
                    <h2 class="modal-title">Anular Orden <span id="anu_codigo_ord" class="code-mono"></span></h2>
                    <p class="cell-sub">Disponible únicamente antes de registrar pagos en Caja (CU-03 flujo 6b).</p>
                </div>
                <button type="button" class="modal-close" onclick="cerrarModalesOrden()">×</button>
            </div>

            <div class="banner-warning">
                <strong>Liberación ACID:</strong> Al anular la orden se liberarán inmediatamente las unidades reservadas en inventario y se asentará el movimiento en <span class="code-mono">bitacora_auditoria</span>.
            </div>

            <form id="formAnularOrden" method="POST" action="" style="display: flex; flex-direction: column; gap: 14px;">
                @csrf
                @method('PATCH')

                <div class="form-group">
                    <label for="anu_motivo" class="form-label">Motivo de Anulación *</label>
                    <textarea
                        id="anu_motivo"
                        name="motivo"
                        rows="3"
                        class="input-control"
                        placeholder="Indica la razón por la cual el cliente desistió o modificó la compra..."
                        required
                    ></textarea>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" onclick="cerrarModalesOrden()">Cancelar</button>
                    <button type="submit" class="btn btn-danger-outline">Confirmar Anulación y Liberar Stock</button>
                </div>
            </form>
        </div>
    </div>
@endsection

@push('scripts')
<script>
    const ordenesBaseUrl = "{{ url('/preventa/ordenes') }}";

    function verDetalleOrden(ord) {
        cerrarModalesOrden();
        document.getElementById('det_codigo_ord').textContent = ord.codigo_ord;
        document.getElementById('det_sub_ord').textContent = `${ord.cliente} · ${ord.tipo_orden} · Total: $us ${ord.total_usd}`;
        document.getElementById('tbodyItemsOrden').innerHTML = ord.items.map(it => `
            <tr>
                <td><span class="code-mono">${it.sku}</span></td>
                <td>${it.nombre}</td>
                <td><strong>${it.cantidad}</strong></td>
                <td><span class="code-mono">$us ${it.subtotal_usd}</span></td>
            </tr>
        `).join('');
        document.getElementById('modalItemsOrden').classList.add('open');
    }

    function abrirModalAnularOrden(codigoOrd) {
        cerrarModalesOrden();
        document.getElementById('anu_codigo_ord').textContent = codigoOrd;
        document.getElementById('formAnularOrden').action = `${ordenesBaseUrl}/${encodeURIComponent(codigoOrd)}/anular`;
        document.getElementById('anu_motivo').value = '';
        document.getElementById('modalAnularOrden').classList.add('open');
    }

    function cerrarModalesOrden() {
        document.getElementById('modalItemsOrden').classList.remove('open');
        document.getElementById('modalAnularOrden').classList.remove('open');
    }
</script>
@endpush
