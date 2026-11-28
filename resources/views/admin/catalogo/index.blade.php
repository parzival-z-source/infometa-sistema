@extends('layouts.app')

@section('title', 'Catálogo e Inventario (CU-10) — InfoMeta')
@section('breadcrumb-parent', 'Panel de Administrador')
@section('breadcrumb-current', 'Catálogo e Inventario')

@section('content')
    @php
        $tasaUsd = $tasaVigente ? (float) $tasaVigente->tasa_usd : 0;
    @endphp

    <div class="page-header">
        <div class="page-title-group">
            <span class="page-eyebrow">Inventario y Precios · CU-10</span>
            <h1 class="page-title">Gestión de Catálogo e Inventario</h1>
            <p class="page-subtitle">
                Administra componentes, precios multi-moneda
                @if ($tasaVigente)
                    (TC: USD Bs. {{ number_format((float) $tasaVigente->tasa_usd, 2) }} · USDT Bs. {{ number_format((float) $tasaVigente->tasa_usdt, 2) }})
                @endif
                y niveles de stock desacoplado.
            </p>
        </div>
        <div class="header-actions">
            <button type="button" class="btn btn-secondary" onclick="abrirModalAjuste()">Solicitar Ajuste</button>
            <button type="button" class="btn btn-primary" onclick="abrirModalCrearProducto()">+ Nuevo Producto</button>
        </div>
    </div>

    <!-- KPIs reales desde BD -->
    <section class="kpi-grid">
        <div class="kpi-card">
            <div class="kpi-info">
                <span class="kpi-label">Productos en catálogo</span>
                <span class="kpi-value">{{ $totalActivos }}</span>
                <span class="kpi-meta">{{ $totalCategorias }} categorías oficiales activas</span>
            </div>
            <div class="kpi-icon blue">CAT</div>
        </div>

        <div class="kpi-card">
            <div class="kpi-info">
                <span class="kpi-label">Unidades disponibles</span>
                <span class="kpi-value">{{ $unidadesDisponibles }}</span>
                <span class="kpi-meta positive">
                    {{ $totalFisico }} físicas · {{ $totalReservado }} reservadas · {{ $totalCuarentena }} cuarentena
                </span>
            </div>
            <div class="kpi-icon green">INV</div>
        </div>

        <div class="kpi-card">
            <div class="kpi-info">
                <span class="kpi-label">Productos con stock bajo</span>
                <span class="kpi-value" style="color: {{ $productosStockBajo > 0 ? 'var(--warning-accent)' : 'var(--text-primary)' }};">
                    {{ $productosStockBajo }}
                </span>
                <span class="kpi-meta {{ $productosStockBajo > 0 ? 'warning' : '' }}">
                    Disponible menor o igual al mínimo
                </span>
            </div>
            <div class="kpi-icon amber">MIN</div>
        </div>
    </section>

    <!-- Tabla de Productos -->
    <section class="card">
        <form method="GET" action="{{ route('admin.catalogo') }}" class="toolbar">
            <input
                type="text"
                name="buscar"
                value="{{ request('buscar') }}"
                class="input-control search-input"
                placeholder="Buscar por código SKU, nombre o marca..."
            />
            <div class="toolbar-filters">
                <select name="id_categoria" class="input-control">
                    <option value="">Todas las categorías</option>
                    @foreach ($categorias as $cat)
                        <option value="{{ $cat->id_categoria }}" @selected((string) request('id_categoria') === (string) $cat->id_categoria)>
                            {{ $cat->prefijo_sku }} · {{ $cat->nombre }}
                        </option>
                    @endforeach
                </select>

                <select name="estado_stock" class="input-control">
                    <option value="">Stock: Todos</option>
                    <option value="optimo" @selected(request('estado_stock') === 'optimo')>Óptimo</option>
                    <option value="bajo" @selected(request('estado_stock') === 'bajo')>Stock bajo</option>
                    <option value="agotado" @selected(request('estado_stock') === 'agotado')>Agotado</option>
                </select>

                <select name="estado" class="input-control">
                    <option value="">Estado: Todos</option>
                    <option value="Activo" @selected(request('estado') === 'Activo')>Activo</option>
                    <option value="Inactivo" @selected(request('estado') === 'Inactivo')>Inactivo</option>
                </select>

                <button type="submit" class="btn btn-secondary">Filtrar</button>
                @if (request()->hasAny(['buscar', 'id_categoria', 'estado_stock', 'estado']))
                    <a href="{{ route('admin.catalogo') }}" class="btn btn-secondary">Limpiar</a>
                @endif
            </div>
        </form>

        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Código SKU</th>
                        <th>Producto</th>
                        <th>Precio Venta</th>
                        <th>Físico</th>
                        <th>Reserv.</th>
                        <th>Cuarent.</th>
                        <th>Disponible</th>
                        <th>Estado Stock</th>
                        <th style="text-align: right;">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($productos as $prod)
                        @php
                            $precioVenta = (float) $prod->precio_venta;
                            $equivBs = $prod->moneda_venta === 'USD' && $tasaUsd > 0
                                ? $precioVenta * $tasaUsd
                                : $precioVenta;
                            $disp = (int) $prod->stock_disponible;
                            $min = (int) $prod->stock_minimo;
                        @endphp
                        <tr style="{{ $prod->estado === 'Inactivo' ? 'opacity: 0.65;' : '' }}">
                            <td>
                                <span class="code-mono">{{ $prod->sku }}</span>
                                @if ($prod->estado === 'Inactivo')
                                    <span class="badge badge-neutral" style="margin-top: 4px;">Inactivo</span>
                                @endif
                            </td>
                            <td>
                                <span class="cell-main">{{ $prod->nombre }}</span>
                                <span class="cell-sub">
                                    {{ $prod->categoria?->nombre ?? 'Sin categoría' }} · {{ $prod->marca }}
                                    · {{ $prod->requiere_serie ? 'Requiere S/N' : 'Sin serie' }}
                                </span>
                            </td>
                            <td>
                                @if ($prod->moneda_venta === 'USD')
                                    <span class="cell-main">$us {{ number_format($precioVenta, 2) }}</span>
                                    <span class="cell-sub">
                                        {{ $tasaUsd > 0 ? '(Bs. ' . number_format($equivBs, 2) . ')' : 'Sin TC USD' }}
                                    </span>
                                @else
                                    <span class="cell-main">Bs. {{ number_format($precioVenta, 2) }}</span>
                                    <span class="cell-sub">Moneda nacional</span>
                                @endif
                            </td>
                            <td>{{ $prod->stock_fisico }}</td>
                            <td>{{ $prod->stock_reservado }}</td>
                            <td>{{ $prod->stock_cuarentena }}</td>
                            <td>
                                <strong style="color: {{ $disp <= 0 ? 'var(--danger-text)' : ($disp <= $min ? 'var(--warning-accent)' : 'var(--text-primary)') }};">
                                    {{ $disp }}
                                </strong>
                            </td>
                            <td>
                                @if ($disp <= 0)
                                    <span class="badge badge-danger">● Agotado</span>
                                @elseif ($disp <= $min)
                                    <span class="badge badge-warning">⚠ Stock bajo (mín. {{ $min }})</span>
                                @else
                                    <span class="badge badge-success">● Óptimo</span>
                                @endif
                            </td>
                            <td style="text-align: right; white-space: nowrap;">
                                @php
                                    $prodPayload = [
                                        'sku' => $prod->sku,
                                        'id_categoria' => $prod->id_categoria,
                                        'marca' => $prod->marca,
                                        'nombre' => $prod->nombre,
                                        'especificaciones' => $prod->especificaciones,
                                        'requiere_serie' => (bool) $prod->requiere_serie,
                                        'moneda_compra' => $prod->moneda_compra,
                                        'precio_compra' => $prod->precio_compra,
                                        'moneda_venta' => $prod->moneda_venta,
                                        'precio_venta' => $prod->precio_venta,
                                        'stock_minimo' => $prod->stock_minimo,
                                    ];
                                @endphp
                                <div style="display: inline-flex; gap: 6px; align-items: center;">
                                    <button
                                        type="button"
                                        class="btn btn-secondary btn-sm"
                                        data-payload="{{ json_encode($prodPayload, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) }}"
                                        onclick="abrirModalEditarProducto(JSON.parse(this.dataset.payload))"
                                    >
                                        Editar
                                    </button>

                                    <form
                                        method="POST"
                                        action="{{ route('admin.catalogo.toggle-estado', $prod->sku) }}"
                                        style="display: inline;"
                                        onsubmit="return confirm('¿Confirmas {{ $prod->estado === 'Activo' ? 'inactivar' : 'activar' }} el producto {{ $prod->sku }}?');"
                                    >
                                        @csrf
                                        @method('PATCH')
                                        @if ($prod->estado === 'Activo')
                                            <button type="submit" class="btn btn-danger-outline btn-sm">Inactivar</button>
                                        @else
                                            <button type="submit" class="btn btn-success-outline btn-sm">Activar</button>
                                        @endif
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" style="text-align: center; padding: 28px; color: var(--text-muted);">
                                No se encontraron productos con los filtros seleccionados.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <div class="banner-info">
        <strong>Regla de inventario (RF-01, RN-02, RN-05):</strong> El stock disponible refleja las existencias físicas vendibles menos las unidades reservadas (<span class="code-mono">stock_fisico - stock_reservado</span>). Las unidades en cuarentena RMA nunca suman al stock vendible.
    </div>

    <!-- MODAL CREAR NUEVO PRODUCTO -->
    <div id="modalCrearProducto" class="modal-backdrop">
        <div class="modal-card" style="max-width: 640px;">
            <div class="modal-header">
                <div>
                    <h2 class="modal-title">Registrar Nuevo Producto</h2>
                    <p class="cell-sub">Todo producto nuevo nace obligatoriamente con stock físico, reservado y cuarentena en 0 (CU-10 flujo 6b).</p>
                </div>
                <button type="button" class="modal-close" onclick="cerrarModalesCatalogo()">×</button>
            </div>

            <form method="POST" action="{{ route('admin.catalogo.store') }}" style="display: flex; flex-direction: column; gap: 14px;">
                @csrf
                <input type="hidden" name="_modal" value="crear_producto" />

                <div class="form-grid-2">
                    <div class="form-group">
                        <label for="c_id_categoria" class="form-label">Categoría *</label>
                        <select id="c_id_categoria" name="id_categoria" class="input-control" required>
                            <option value="">Selecciona categoría</option>
                            @foreach ($categorias as $cat)
                                <option value="{{ $cat->id_categoria }}" @selected(old('_modal') === 'crear_producto' && (string) old('id_categoria') === (string) $cat->id_categoria)>
                                    {{ $cat->prefijo_sku }} · {{ $cat->nombre }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="c_marca" class="form-label">Marca *</label>
                        <input
                            id="c_marca"
                            type="text"
                            name="marca"
                            value="{{ old('_modal') === 'crear_producto' ? old('marca') : '' }}"
                            class="input-control"
                            placeholder="Ej. Kingston, MSI, AMD"
                            required
                        />
                    </div>
                </div>

                <div class="form-grid-2">
                    <div class="form-group">
                        <label for="c_prefijo_marca" class="form-label">Prefijo Marca (2-3 letras, opcional)</label>
                        <input
                            id="c_prefijo_marca"
                            type="text"
                            name="prefijo_marca"
                            maxlength="3"
                            value="{{ old('_modal') === 'crear_producto' ? old('prefijo_marca') : '' }}"
                            class="input-control code-mono"
                            placeholder="Auto desde Marca (ej. KIN)"
                        />
                    </div>
                    <div class="form-group">
                        <label for="c_sku_manual" class="form-label">SKU Manual (opcional, vacío = auto)</label>
                        <input
                            id="c_sku_manual"
                            type="text"
                            name="sku_manual"
                            value="{{ old('_modal') === 'crear_producto' ? old('sku_manual') : '' }}"
                            class="input-control code-mono"
                            placeholder="Ej. SSD-KIN-000001"
                        />
                    </div>
                </div>

                <div class="form-group">
                    <label for="c_nombre" class="form-label">Nombre del Producto *</label>
                    <input
                        id="c_nombre"
                        type="text"
                        name="nombre"
                        value="{{ old('_modal') === 'crear_producto' ? old('nombre') : '' }}"
                        class="input-control"
                        placeholder="Ej. Kingston NV2 1TB NVMe PCIe 4.0"
                        required
                    />
                </div>

                <div class="form-group">
                    <label for="c_especificaciones" class="form-label">Especificaciones Técnicas</label>
                    <textarea
                        id="c_especificaciones"
                        name="especificaciones"
                        rows="2"
                        class="input-control"
                        placeholder="Detalles técnicos relevantes para Preventa y Taller..."
                    >{{ old('_modal') === 'crear_producto' ? old('especificaciones') : '' }}</textarea>
                </div>

                <div class="form-grid-2">
                    <div class="form-group">
                        <label for="c_moneda_compra" class="form-label">Moneda Compra *</label>
                        <select id="c_moneda_compra" name="moneda_compra" class="input-control" required>
                            <option value="USD" @selected(old('moneda_compra', 'USD') === 'USD')>USD ($us)</option>
                            <option value="USDT" @selected(old('moneda_compra') === 'USDT')>USDT (Solo compras)</option>
                            <option value="BOB" @selected(old('moneda_compra') === 'BOB')>BOB (Bs.)</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="c_precio_compra" class="form-label">Precio Compra Referencial *</label>
                        <input
                            id="c_precio_compra"
                            type="number"
                            name="precio_compra"
                            step="0.01"
                            min="0"
                            value="{{ old('_modal') === 'crear_producto' ? old('precio_compra', '0.00') : '0.00' }}"
                            class="input-control code-mono"
                            required
                        />
                    </div>
                </div>

                <div class="form-grid-3">
                    <div class="form-group">
                        <label for="c_moneda_venta" class="form-label">Moneda Venta * (RN-09)</label>
                        <select id="c_moneda_venta" name="moneda_venta" class="input-control" required>
                            <option value="USD" @selected(old('moneda_venta', 'USD') === 'USD')>USD ($us)</option>
                            <option value="BOB" @selected(old('moneda_venta') === 'BOB')>BOB (Bs.)</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="c_precio_venta" class="form-label">Precio Venta *</label>
                        <input
                            id="c_precio_venta"
                            type="number"
                            name="precio_venta"
                            step="0.01"
                            min="0.01"
                            value="{{ old('_modal') === 'crear_producto' ? old('precio_venta') : '' }}"
                            class="input-control code-mono"
                            required
                        />
                    </div>
                    <div class="form-group">
                        <label for="c_stock_minimo" class="form-label">Stock Mínimo (Alerta) *</label>
                        <input
                            id="c_stock_minimo"
                            type="number"
                            name="stock_minimo"
                            min="0"
                            value="{{ old('_modal') === 'crear_producto' ? old('stock_minimo', 3) : 3 }}"
                            class="input-control code-mono"
                            required
                        />
                    </div>
                </div>

                <label style="display: flex; align-items: center; gap: 8px; font-size: 13px; font-weight: 500; cursor: pointer;">
                    <input type="checkbox" name="requiere_serie" value="1" @checked(old('_modal') === 'crear_producto' ? old('requiere_serie') : true) />
                    <span>Requiere control obligatorio de Número de Serie (S/N)</span>
                </label>

                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" onclick="cerrarModalesCatalogo()">Cancelar</button>
                    <button type="submit" class="btn btn-primary">Guardar Producto (Stock 0)</button>
                </div>
            </form>
        </div>
    </div>

    <!-- MODAL EDITAR PRODUCTO -->
    <div id="modalEditarProducto" class="modal-backdrop">
        <div class="modal-card" style="max-width: 640px;">
            <div class="modal-header">
                <div>
                    <h2 class="modal-title">Editar Producto <span id="edit_sku_titulo" class="code-mono"></span></h2>
                    <p class="cell-sub">Actualiza información comercial, precios, trazabilidad S/N y alerta mínima.</p>
                </div>
                <button type="button" class="modal-close" onclick="cerrarModalesCatalogo()">×</button>
            </div>

            <div class="banner-info">
                <strong>Control de integridad (CU-10 flujo 6c):</strong> El stock físico no puede editarse manualmente aquí. Solo varía mediante Ingreso físico (<span class="code-mono">ING</span>), Liquidación en Caja (<span class="code-mono">SAL</span>) o Ajuste autorizado (<span class="code-mono">AUT</span>).
            </div>

            <form id="formEditarProducto" method="POST" action="" style="display: flex; flex-direction: column; gap: 14px;">
                @csrf
                @method('PUT')

                <div class="form-grid-2">
                    <div class="form-group">
                        <label for="e_id_categoria" class="form-label">Categoría *</label>
                        <select id="e_id_categoria" name="id_categoria" class="input-control" required>
                            @foreach ($categorias as $cat)
                                <option value="{{ $cat->id_categoria }}">{{ $cat->prefijo_sku }} · {{ $cat->nombre }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="e_marca" class="form-label">Marca *</label>
                        <input id="e_marca" type="text" name="marca" class="input-control" required />
                    </div>
                </div>

                <div class="form-group">
                    <label for="e_nombre" class="form-label">Nombre del Producto *</label>
                    <input id="e_nombre" type="text" name="nombre" class="input-control" required />
                </div>

                <div class="form-group">
                    <label for="e_especificaciones" class="form-label">Especificaciones Técnicas</label>
                    <textarea id="e_especificaciones" name="especificaciones" rows="2" class="input-control"></textarea>
                </div>

                <div class="form-grid-2">
                    <div class="form-group">
                        <label for="e_moneda_compra" class="form-label">Moneda Compra *</label>
                        <select id="e_moneda_compra" name="moneda_compra" class="input-control" required>
                            <option value="USD">USD ($us)</option>
                            <option value="USDT">USDT (Solo compras)</option>
                            <option value="BOB">BOB (Bs.)</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="e_precio_compra" class="form-label">Precio Compra *</label>
                        <input id="e_precio_compra" type="number" name="precio_compra" step="0.01" min="0" class="input-control code-mono" required />
                    </div>
                </div>

                <div class="form-grid-3">
                    <div class="form-group">
                        <label for="e_moneda_venta" class="form-label">Moneda Venta *</label>
                        <select id="e_moneda_venta" name="moneda_venta" class="input-control" required>
                            <option value="USD">USD ($us)</option>
                            <option value="BOB">BOB (Bs.)</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="e_precio_venta" class="form-label">Precio Venta *</label>
                        <input id="e_precio_venta" type="number" name="precio_venta" step="0.01" min="0.01" class="input-control code-mono" required />
                    </div>
                    <div class="form-group">
                        <label for="e_stock_minimo" class="form-label">Stock Mínimo *</label>
                        <input id="e_stock_minimo" type="number" name="stock_minimo" min="0" class="input-control code-mono" required />
                    </div>
                </div>

                <label style="display: flex; align-items: center; gap: 8px; font-size: 13px; font-weight: 500; cursor: pointer;">
                    <input id="e_requiere_serie" type="checkbox" name="requiere_serie" value="1" />
                    <span>Requiere control obligatorio de Número de Serie (S/N)</span>
                </label>

                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" onclick="cerrarModalesCatalogo()">Cancelar</button>
                    <button type="submit" class="btn btn-primary">Guardar Cambios</button>
                </div>
            </form>
        </div>
    </div>

    <!-- MODAL SOLICITAR AJUSTE EXCEPCIONAL (AUT-000000) -->
    <div id="modalSolicitarAjuste" class="modal-backdrop">
        <div class="modal-card">
            <div class="modal-header">
                <div>
                    <h2 class="modal-title">Solicitar Ajuste de Inventario</h2>
                    <p class="cell-sub">Genera una autorización excepcional (<span class="code-mono">AUT-000000</span>) en estado Pendiente.</p>
                </div>
                <button type="button" class="modal-close" onclick="cerrarModalesCatalogo()">×</button>
            </div>

            <div class="banner-warning">
                <strong>Aviso de control (CU-21 / RNF-08):</strong> Esta solicitud <strong>no modifica el stock inmediatamente</strong>. Quedará pendiente de aprobación y ejecución auditada en el módulo de Autorizaciones.
            </div>

            <form method="POST" action="{{ route('admin.catalogo.solicitar-ajuste') }}" style="display: flex; flex-direction: column; gap: 14px;">
                @csrf
                <input type="hidden" name="_modal" value="solicitar_ajuste" />

                <div class="form-group">
                    <label for="a_sku" class="form-label">Producto (SKU) *</label>
                    <select id="a_sku" name="sku" class="input-control" required>
                        <option value="">Selecciona un producto</option>
                        @foreach ($productosActivosSelect as $p)
                            <option value="{{ $p->sku }}" @selected(old('_modal') === 'solicitar_ajuste' && old('sku') === $p->sku)>
                                {{ $p->sku }} — {{ $p->nombre }} (Físico: {{ $p->stock_fisico }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="form-group">
                    <label for="a_cantidad" class="form-label">Variación de Cantidad (+ ingreso / - egreso) *</label>
                    <input
                        id="a_cantidad"
                        type="number"
                        name="cantidad"
                        value="{{ old('_modal') === 'solicitar_ajuste' ? old('cantidad') : '' }}"
                        class="input-control code-mono"
                        placeholder="Ej. +2 o -1"
                        required
                    />
                </div>

                <div class="form-group">
                    <label for="a_justificacion" class="form-label">Justificación Obligatoria *</label>
                    <textarea
                        id="a_justificacion"
                        name="justificacion_solicitud"
                        rows="3"
                        class="input-control"
                        placeholder="Explica el motivo del ajuste físico (mínimo 10 caracteres)..."
                        required
                    >{{ old('_modal') === 'solicitar_ajuste' ? old('justificacion_solicitud') : '' }}</textarea>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" onclick="cerrarModalesCatalogo()">Cancelar</button>
                    <button type="submit" class="btn btn-primary">Registrar Solicitud AUT</button>
                </div>
            </form>
        </div>
    </div>
@endsection

@push('scripts')
<script>
    const catalogoBaseUrl = "{{ url('/admin/catalogo') }}";

    function abrirModalCrearProducto() {
        cerrarModalesCatalogo();
        document.getElementById('modalCrearProducto').classList.add('open');
    }

    function abrirModalEditarProducto(prod) {
        cerrarModalesCatalogo();
        document.getElementById('formEditarProducto').action = `${catalogoBaseUrl}/${encodeURIComponent(prod.sku)}`;
        document.getElementById('edit_sku_titulo').textContent = prod.sku;
        document.getElementById('e_id_categoria').value = prod.id_categoria;
        document.getElementById('e_marca').value = prod.marca;
        document.getElementById('e_nombre').value = prod.nombre;
        document.getElementById('e_especificaciones').value = prod.especificaciones ?? '';
        document.getElementById('e_moneda_compra').value = prod.moneda_compra;
        document.getElementById('e_precio_compra').value = prod.precio_compra;
        document.getElementById('e_moneda_venta').value = prod.moneda_venta;
        document.getElementById('e_precio_venta').value = prod.precio_venta;
        document.getElementById('e_stock_minimo').value = prod.stock_minimo;
        document.getElementById('e_requiere_serie').checked = Boolean(prod.requiere_serie);
        document.getElementById('modalEditarProducto').classList.add('open');
    }

    function abrirModalAjuste() {
        cerrarModalesCatalogo();
        document.getElementById('modalSolicitarAjuste').classList.add('open');
    }

    function cerrarModalesCatalogo() {
        document.getElementById('modalCrearProducto').classList.remove('open');
        document.getElementById('modalEditarProducto').classList.remove('open');
        document.getElementById('modalSolicitarAjuste').classList.remove('open');
    }

    @if ($errors->any() && old('_modal') === 'crear_producto')
        abrirModalCrearProducto();
    @elseif ($errors->any() && old('_modal') === 'solicitar_ajuste')
        abrirModalAjuste();
    @endif
</script>
@endpush
