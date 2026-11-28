@extends('layouts.app')

@section('title', 'Compras a Proveedores (CU-11) — InfoMeta')
@section('breadcrumb-parent', 'Panel de Administrador')
@section('breadcrumb-current', 'Compras a Proveedores')

@section('content')
    <div class="page-header">
        <div class="page-title-group">
            <span class="page-eyebrow">Abastecimiento · CU-11</span>
            <h1 class="page-title">Compras a Proveedores e Ingresos</h1>
            <p class="page-subtitle">
                Registra compras en BOB, USD o USDT (exclusivo CU-11) y controla los ingresos físicos con trazabilidad S/N.
            </p>
        </div>
        <div class="header-actions">
            <a href="{{ route('admin.proveedores.index') }}" class="btn btn-secondary">Gestionar Proveedores</a>
            <button type="button" class="btn btn-primary" onclick="abrirModalNuevaCompra()">+ Nueva Compra</button>
        </div>
    </div>

    @if (! $tasaHoy)
        <div class="banner-warning">
            <strong>Tasa de cambio diaria pendiente (CU-14 flujo 4a):</strong> Hoy ({{ now()->format('d/m/Y') }}) aún no existe una tasa bloqueada. No se pueden confirmar compras en <strong>USD</strong> ni <strong>USDT</strong> hasta fijarla.
            <a href="{{ route('admin.tasa-cambio.index') }}" style="color: inherit; font-weight: 700; text-decoration: underline;">Ir a Tasa de Cambio</a>.
        </div>
    @endif

    <!-- KPIs -->
    <section class="kpi-grid">
        <div class="kpi-card">
            <div class="kpi-info">
                <span class="kpi-label">Compras del mes</span>
                <span class="kpi-value">{{ $comprasMes }}</span>
                <span class="kpi-meta">{{ now()->format('m/Y') }} · Documentos COM</span>
            </div>
            <div class="kpi-icon blue">COM</div>
        </div>

        <div class="kpi-card">
            <div class="kpi-info">
                <span class="kpi-label">Pendientes de recepción</span>
                <span class="kpi-value" style="color: {{ $pendientesRecepcion > 0 ? 'var(--warning-accent)' : 'var(--text-primary)' }};">
                    {{ $pendientesRecepcion }}
                </span>
                <span class="kpi-meta {{ $pendientesRecepcion > 0 ? 'warning' : 'positive' }}">
                    En estado Pendiente o Recepción Parcial
                </span>
            </div>
            <div class="kpi-icon amber">PEN</div>
        </div>

        <div class="kpi-card">
            <div class="kpi-info">
                <span class="kpi-label">Total unidades ingresadas</span>
                <span class="kpi-value">{{ $totalUnidadesIngresadas }}</span>
                <span class="kpi-meta positive">Respaldadas por actas ING y bitácora</span>
            </div>
            <div class="kpi-icon green">ING</div>
        </div>
    </section>

    <!-- Tabla de Compras -->
    <section class="card">
        <form method="GET" action="{{ route('admin.compras') }}" class="toolbar">
            <input
                type="text"
                name="buscar"
                value="{{ request('buscar') }}"
                class="input-control search-input"
                placeholder="Buscar por código COM, proveedor o factura/recibo..."
            />
            <div class="toolbar-filters">
                <select name="estado" class="input-control">
                    <option value="">Estado: Todos</option>
                    <option value="Pendiente" @selected(request('estado') === 'Pendiente')>Pendiente</option>
                    <option value="Recepción Parcial" @selected(request('estado') === 'Recepción Parcial')>Recepción Parcial</option>
                    <option value="Completada" @selected(request('estado') === 'Completada')>Completada</option>
                </select>
                <button type="submit" class="btn btn-secondary">Filtrar</button>
                @if (request()->hasAny(['buscar', 'estado']))
                    <a href="{{ route('admin.compras') }}" class="btn btn-secondary">Limpiar</a>
                @endif
            </div>
        </form>

        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Código COM</th>
                        <th>Proveedor</th>
                        <th>Factura / Recibo</th>
                        <th>Fecha</th>
                        <th>Total Origen / Bs.</th>
                        <th>Estado</th>
                        <th style="text-align: right;">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($compras as $compra)
                        <tr>
                            <td><span class="code-mono">{{ $compra->codigo_com }}</span></td>
                            <td>
                                <span class="cell-main">{{ $compra->proveedor?->razon_social }}</span>
                                <span class="cell-sub">NIT: {{ $compra->proveedor?->nit }}</span>
                            </td>
                            <td><span class="code-mono">{{ $compra->nro_factura_recibo }}</span></td>
                            <td><span class="code-mono">{{ $compra->fecha->format('d/m/Y') }}</span></td>
                            <td>
                                <span class="cell-main">
                                    {{ $compra->moneda_origen }} {{ number_format((float) $compra->total_moneda_origen, 2) }}
                                </span>
                                <span class="cell-sub">
                                    Consolidado: Bs. {{ number_format((float) $compra->total_consolidado_bs, 2) }}
                                </span>
                            </td>
                            <td>
                                @if ($compra->estado === 'Completada')
                                    <span class="badge badge-success">● Completada</span>
                                @elseif ($compra->estado === 'Recepción Parcial')
                                    <span class="badge badge-warning">⚠ Recepción Parcial</span>
                                @else
                                    <span class="badge badge-info">● Pendiente</span>
                                @endif
                            </td>
                            <td style="text-align: right;">
                                <a href="{{ route('admin.compras.show', $compra->codigo_com) }}" class="btn {{ $compra->estado === 'Completada' ? 'btn-secondary' : 'btn-primary' }} btn-sm">
                                    {{ $compra->estado === 'Completada' ? 'Ver Detalle' : 'Registrar Ingreso (ING)' }}
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" style="text-align: center; padding: 28px; color: var(--text-muted);">
                                Aún no existen compras registradas. Haz clic en «+ Nueva Compra» para iniciar.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <div class="banner-info">
        <strong>Control de ingresos (RF-05, CU-11):</strong> Crear una compra (<span class="code-mono">COM-000000</span>) no altera el stock físico. El inventario aumenta únicamente cuando se registra el ingreso físico (<span class="code-mono">ING-000000</span>) con escaneo de series S/N.
    </div>

    <!-- MODAL NUEVA COMPRA -->
    <div id="modalNuevaCompra" class="modal-backdrop">
        <div class="modal-card" style="max-width: 760px;">
            <div class="modal-header">
                <div>
                    <h2 class="modal-title">Registrar Nueva Compra a Proveedor</h2>
                    <p class="cell-sub">Se creará en estado Pendiente y guardará las tasas históricas de hoy (RN-09).</p>
                </div>
                <button type="button" class="modal-close" onclick="cerrarModalNuevaCompra()">×</button>
            </div>

            <form id="formNuevaCompra" method="POST" action="{{ route('admin.compras.store') }}" style="display: flex; flex-direction: column; gap: 16px;">
                @csrf

                <div class="form-grid-2">
                    <div class="form-group">
                        <label for="com_id_proveedor" class="form-label">Proveedor *</label>
                        <select id="com_id_proveedor" name="id_proveedor" class="input-control" required>
                            <option value="">Selecciona proveedor</option>
                            @foreach ($proveedoresActivos as $prov)
                                <option value="{{ $prov->id_proveedor }}">{{ $prov->razon_social }} (NIT: {{ $prov->nit }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="com_nro_factura" class="form-label">Nro. Factura o Recibo *</label>
                        <input id="com_nro_factura" type="text" name="nro_factura_recibo" class="input-control code-mono" placeholder="Ej. FAC-2026-00412" required />
                    </div>
                </div>

                <div class="form-grid-2">
                    <div class="form-group">
                        <label for="com_fecha" class="form-label">Fecha de Compra *</label>
                        <input id="com_fecha" type="date" name="fecha" value="{{ now()->toDateString() }}" class="input-control" required />
                    </div>
                    <div class="form-group">
                        <label for="com_moneda" class="form-label">Moneda de Origen *</label>
                        <select id="com_moneda" name="moneda_origen" class="input-control" onchange="recalcularTotalesCompra()" required>
                            <option value="USD" @disabled(! $tasaHoy)>USD ($us) {{ $tasaHoy ? '· TC Bs. ' . number_format((float) $tasaHoy->tasa_usd, 2) : '· Requiere TC hoy' }}</option>
                            <option value="USDT" @disabled(! $tasaHoy)>USDT (Exclusivo CU-11) {{ $tasaHoy ? '· TC Bs. ' . number_format((float) $tasaHoy->tasa_usdt, 2) : '· Requiere TC hoy' }}</option>
                            <option value="BOB">BOB (Bs.)</option>
                        </select>
                    </div>
                </div>

                <div style="border: 1px solid var(--border-light); border-radius: var(--radius-md); overflow: hidden;">
                    <div style="padding: 10px 14px; background: var(--bg-subtle); border-bottom: 1px solid var(--border-light); display: flex; justify-content: space-between; align-items: center;">
                        <span class="form-label">Productos de la Compra</span>
                        <button type="button" class="btn btn-secondary btn-sm" onclick="agregarLineaCompra()">+ Añadir Producto</button>
                    </div>

                    <div id="lineasCompraContainer" style="padding: 12px; display: flex; flex-direction: column; gap: 10px;">
                        <!-- Líneas dinámicas JS -->
                    </div>
                </div>

                <div style="display: flex; justify-content: space-between; align-items: center; padding: 12px 16px; background: var(--bg-subtle); border: 1px solid var(--border-light); border-radius: var(--radius-md); flex-wrap: wrap; gap: 12px;">
                    <div>
                        <span class="cell-sub">Total Moneda Origen</span>
                        <span id="lblTotalOrigen" class="code-mono" style="font-size: 16px; color: var(--text-primary);">USD 0.00</span>
                    </div>
                    <div style="text-align: right;">
                        <span class="cell-sub">Total Consolidado (Bs.)</span>
                        <span id="lblTotalBs" class="code-mono" style="font-size: 16px; color: var(--primary);">Bs. 0.00</span>
                    </div>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" onclick="cerrarModalNuevaCompra()">Cancelar</button>
                    <button type="submit" class="btn btn-primary">Confirmar Compra (COM)</button>
                </div>
            </form>
        </div>
    </div>
@endsection

@push('scripts')
@php
    $productosCatalogoJs = $productosActivos->map(fn ($p) => [
        'sku' => $p->sku,
        'nombre' => $p->nombre,
        'precio_compra' => (float) $p->precio_compra,
    ])->values();
@endphp
<script>
    const tasaUsdHoy = {{ $tasaHoy ? (float) $tasaHoy->tasa_usd : 0 }};
    const tasaUsdtHoy = {{ $tasaHoy ? (float) $tasaHoy->tasa_usdt : 0 }};
    const tieneTasaHoy = {{ $tasaHoy ? 'true' : 'false' }};
    const productosCatalogo = {!! json_encode($productosCatalogoJs, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!};

    let indiceLinea = 0;

    function abrirModalNuevaCompra() {
        const container = document.getElementById('lineasCompraContainer');
        if (container.children.length === 0) {
            agregarLineaCompra();
        }
        if (!tieneTasaHoy) {
            document.getElementById('com_moneda').value = 'BOB';
        }
        recalcularTotalesCompra();
        document.getElementById('modalNuevaCompra').classList.add('open');
    }

    function cerrarModalNuevaCompra() {
        document.getElementById('modalNuevaCompra').classList.remove('open');
    }

    function agregarLineaCompra() {
        const container = document.getElementById('lineasCompraContainer');
        const idx = indiceLinea++;
        const opciones = productosCatalogo.map(p =>
            `<option value="${p.sku}" data-costo="${p.precio_compra}">${p.sku} — ${p.nombre}</option>`
        ).join('');

        const row = document.createElement('div');
        row.className = 'linea-compra-row';
        row.style.cssText = 'display: grid; grid-template-columns: 2fr 95px 125px 38px; gap: 8px; align-items: center;';
        row.innerHTML = `
            <select name="items[${idx}][sku]" class="input-control" required onchange="autocompletarCosto(this)">
                <option value="">Selecciona producto...</option>
                ${opciones}
            </select>
            <input type="number" name="items[${idx}][cantidad_adquirida]" min="1" value="1" class="input-control code-mono" placeholder="Cant." required oninput="recalcularTotalesCompra()" />
            <input type="number" name="items[${idx}][costo_unitario]" step="0.01" min="0.01" value="0.00" class="input-control code-mono" placeholder="Costo" required oninput="recalcularTotalesCompra()" />
            <button type="button" class="btn btn-danger-outline btn-sm" style="height: 40px; padding: 0;" onclick="eliminarLineaCompra(this)" title="Quitar">×</button>
        `;
        container.appendChild(row);
        recalcularTotalesCompra();
    }

    function autocompletarCosto(selectEl) {
        const opt = selectEl.options[selectEl.selectedIndex];
        const costo = parseFloat(opt?.dataset?.costo || '0');
        const row = selectEl.closest('.linea-compra-row');
        const inputCosto = row.querySelector('input[name*="[costo_unitario]"]');
        if (costo > 0 && (parseFloat(inputCosto.value) || 0) === 0) {
            inputCosto.value = costo.toFixed(2);
        }
        recalcularTotalesCompra();
    }

    function eliminarLineaCompra(btn) {
        const container = document.getElementById('lineasCompraContainer');
        if (container.children.length <= 1) {
            return;
        }
        btn.closest('.linea-compra-row').remove();
        recalcularTotalesCompra();
    }

    function recalcularTotalesCompra() {
        const moneda = document.getElementById('com_moneda').value;
        const filas = document.querySelectorAll('.linea-compra-row');
        let totalOrigen = 0;

        filas.forEach(row => {
            const cant = parseFloat(row.querySelector('input[name*="[cantidad_adquirida]"]').value) || 0;
            const costo = parseFloat(row.querySelector('input[name*="[costo_unitario]"]').value) || 0;
            totalOrigen += cant * costo;
        });

        let totalBs = totalOrigen;
        if (moneda === 'USD') {
            totalBs = totalOrigen * tasaUsdHoy;
        } else if (moneda === 'USDT') {
            totalBs = totalOrigen * tasaUsdtHoy;
        }

        document.getElementById('lblTotalOrigen').textContent = `${moneda} ${totalOrigen.toFixed(2)}`;
        document.getElementById('lblTotalBs').textContent = `Bs. ${totalBs.toFixed(2)}`;
    }
</script>
@endpush
