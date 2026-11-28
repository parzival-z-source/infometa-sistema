@extends('layouts.app')

@section('title', ($cotizacion ? 'Editar ' . $cotizacion->codigo_cot : 'Nueva Cotización / Armado') . ' — InfoMeta')
@section('breadcrumb-parent', 'Cotizaciones y Armado')
@section('breadcrumb-current', $cotizacion ? 'Editar ' . $cotizacion->codigo_cot : 'Nueva Cotización')

@section('content')
    <div class="page-header">
        <div class="page-title-group">
            <span class="page-eyebrow">Cotizador Comercial y Armado de PC · CU-02 · CU-03 · RF-08</span>
            <h1 class="page-title">
                {{ $cotizacion ? 'Editar Cotización ' . $cotizacion->codigo_cot : 'Nueva Cotización / Armado de PC' }}
            </h1>
            <p class="page-subtitle">
                Tasa USD vigente en solo lectura:
                <span class="code-mono">Bs. {{ number_format($tasaUsd, 2) }}</span> ·
                Plazo de reserva al confirmar: <span class="code-mono">{{ $tasaVigente?->plazo_reserva_minutos ?? 120 }} min</span>.
            </p>
        </div>
        <div class="header-actions">
            @if (! $cotizacion)
                <button type="button" id="btnVaciarProformaDraft" class="btn btn-secondary" style="display: none;" onclick="vaciarBorradorProforma()">
                    Vaciar borrador
                </button>
            @endif
            <a href="{{ route('preventa.cotizaciones') }}" class="btn btn-secondary">← Volver al Listado</a>
        </div>
    </div>

    @if (! $tasaHoy)
        <div class="banner-warning">
            <strong>Aviso de tasa diaria:</strong> El Administrador aún no ha fijado la tasa USD de hoy. Puedes guardar borradores con la tasa vigente de referencia, pero <strong>Confirmar y Enviar a Caja</strong> requerirá que la tasa de hoy esté registrada en CU-14.
        </div>
    @endif

    <form
        id="formCotizador"
        method="POST"
        action="{{ $cotizacion ? route('preventa.cotizaciones.update', $cotizacion->codigo_cot) : route('preventa.cotizaciones.store') }}"
        style="display: flex; flex-direction: column; gap: 20px;"
    >
        @csrf
        @if ($cotizacion)
            @method('PUT')
        @endif
        <input type="hidden" id="inputAccion" name="accion" value="borrador" />

        <!-- Cabecera: Cliente y Modalidad -->
        <section class="card">
            <div class="card-body">
                <div class="form-grid-2">
                    <div class="form-group">
                        <div style="display: flex; justify-content: space-between; align-items: center;">
                            <label for="selCliente" class="form-label">Cliente *</label>
                            <button type="button" class="btn btn-secondary btn-sm" style="height: 26px; font-size: 11.5px;" onclick="abrirModalClienteRapido()">
                                + Nuevo Cliente
                            </button>
                        </div>
                        <select id="selCliente" name="id_cliente" class="input-control" required>
                            <option value="">Selecciona un cliente registrado...</option>
                            @foreach ($clientes as $cli)
                                <option
                                    value="{{ $cli->id_cliente }}"
                                    @selected((string) old('id_cliente', $cotizacion?->id_cliente) === (string) $cli->id_cliente)
                                >
                                    {{ $cli->ci_nit }} — {{ $cli->nombre_razon_social }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="selTipoOrden" class="form-label">Modalidad de Operación *</label>
                        <select id="selTipoOrden" name="tipo_orden" class="input-control" onchange="actualizarInterfazCotizador()" required>
                            <option value="Venta Directa" @selected(old('tipo_orden', $modalidadInicial) === 'Venta Directa')>
                                Venta Directa (Piezas sueltas / Periféricos / Laptops)
                            </option>
                            <option value="Ensamblaje" @selected(old('tipo_orden', $modalidadInicial) === 'Ensamblaje')>
                                Ensamblaje Completo de PC (Exige las 6 piezas esenciales)
                            </option>
                        </select>
                    </div>
                </div>
            </div>
        </section>

        <!-- Checklist visual de 6 componentes esenciales (solo visible en Ensamblaje) -->
        <section id="panelChecklistEnsamblaje" class="card" style="display: none;">
            <div class="toolbar">
                <div>
                    <span class="cell-main" style="font-size: 14.5px;">Checklist Obligatorio de Ensamblaje Completo (CU-03 flujo 6a)</span>
                    <span class="cell-sub">Para confirmar una orden de Ensamblaje deben incluirse las 6 categorías esenciales. Puedes guardar borrador en cualquier momento.</span>
                </div>
                <span id="badgeEstadoEnsamblaje" class="badge badge-warning">Incompleto</span>
            </div>
            <div class="card-body">
                <div id="gridChecklist6" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(155px, 1fr)); gap: 10px;">
                    <!-- Renderizado por JS -->
                </div>
                <div id="avisoFaltantesEnsamblaje" class="banner-warning" style="margin-top: 14px; display: none;"></div>
            </div>
        </section>

        <!-- Alertas de Compatibilidad RF-08 en vivo -->
        <div id="contenedorAlertasCompatibilidad" style="display: none; flex-direction: column; gap: 10px;"></div>

        <!-- Buscador rápido de productos para agregar al detalle -->
        <section class="card">
            <div class="toolbar">
                <div style="flex: 1; min-width: 260px;">
                    <input
                        id="inputBuscadorRapido"
                        type="text"
                        class="input-control"
                        placeholder="Escribe SKU, nombre, marca o especificación (ej. Ryzen, AM4, DDR4, RTX, SSD) para añadir productos..."
                        oninput="filtrarResultadosRapidos()"
                    />
                </div>
                <select id="filtroCatRapido" class="input-control" style="width: auto;" onchange="filtrarResultadosRapidos()">
                    <option value="">Todas las categorías</option>
                    <option value="CPU">CPU · Procesadores</option>
                    <option value="MBD">MBD · Placas Madre</option>
                    <option value="RAM">RAM · Memorias</option>
                    <option value="SSD">SSD · Almacenamiento</option>
                    <option value="GPU">GPU · Tarjetas Gráficas</option>
                    <option value="PSU">PSU · Fuentes</option>
                    <option value="CAS">CAS · Gabinetes</option>
                    <option value="REF">REF · Refrigeración</option>
                </select>
            </div>

            <div id="resultadosRapidos" style="max-height: 250px; overflow-y: auto; border-bottom: 1px solid var(--border-light);">
                <!-- Resultados en vivo -->
            </div>

            <!-- Tabla del Detalle de Cotización -->
            <div class="table-responsive">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>SKU / Categoría</th>
                            <th>Componente Seleccionado</th>
                            <th>Precio Unit. USD</th>
                            <th>Stock Disp.</th>
                            <th style="width: 115px;">Cantidad</th>
                            <th>Subtotal USD</th>
                            <th style="text-align: right;">Quitar</th>
                        </tr>
                    </thead>
                    <tbody id="tbodyCarrito">
                        <!-- Filas dinámicas -->
                    </tbody>
                </table>
            </div>

            <!-- Totales y Acciones -->
            <div style="padding: 20px 22px; background: var(--bg-subtle); display: flex; justify-content: space-between; align-items: flex-end; gap: 20px; flex-wrap: wrap;">
                <div class="form-group" style="width: 220px;">
                    <label for="inputDescuentoUsd" class="form-label">Descuento Comercial ($us)</label>
                    <input
                        id="inputDescuentoUsd"
                        type="number"
                        name="descuento_usd"
                        step="0.01"
                        min="0"
                        value="{{ old('descuento_usd', $cotizacion?->descuento_usd ?? '0.00') }}"
                        class="input-control code-mono"
                        oninput="recalcularTotalesCarrito()"
                    />
                </div>

                <div style="display: flex; flex-direction: column; align-items: flex-end; gap: 6px;">
                    <div style="font-size: 13px; color: var(--text-secondary);">
                        Subtotal: <span id="lblSubtotalUsd" class="code-mono">$us 0.00</span>
                    </div>
                    <div style="font-size: 22px; font-weight: 700; color: var(--text-primary);">
                        Total USD: <span id="lblTotalUsd" class="code-mono" style="font-size: 22px; color: var(--primary);">$us 0.00</span>
                    </div>
                    <div style="font-size: 13px; color: var(--text-muted); font-weight: 600;">
                        Equivalente referencial: <span id="lblTotalBs" class="code-mono">Bs. 0.00</span>
                    </div>

                    <div style="display: flex; gap: 10px; margin-top: 10px; flex-wrap: wrap;">
                        <button type="button" class="btn btn-secondary" onclick="enviarFormulario('borrador')">
                            Guardar Borrador
                        </button>
                        <button
                            id="btnConfirmarCaja"
                            type="button"
                            class="btn btn-primary"
                            onclick="enviarFormulario('confirmar')"
                        >
                            Confirmar y Enviar a Caja (ORD)
                        </button>
                    </div>
                </div>
            </div>
        </section>
    </form>

    <!-- MODAL CREAR CLIENTE INLINE (CU-17 / AJAX) -->
    <div id="modalClienteRapido" class="modal-backdrop">
        <div class="modal-card">
            <div class="modal-header">
                <div>
                    <h2 class="modal-title">Nuevo Cliente Rápido</h2>
                    <p class="cell-sub">Registra al cliente sin salir del armado de la cotización.</p>
                </div>
                <button type="button" class="modal-close" onclick="cerrarModalClienteRapido()">×</button>
            </div>

            <div id="errorClienteRapido" class="banner-danger" style="display: none;"></div>

            <div style="display: flex; flex-direction: column; gap: 14px;">
                <div class="form-group">
                    <label class="form-label">Nombre Completo o Razón Social *</label>
                    <input id="cr_nombre" type="text" class="input-control" placeholder="Ej. Jorge Vargas" />
                </div>
                <div class="form-grid-2">
                    <div class="form-group">
                        <label class="form-label">CI / NIT *</label>
                        <input id="cr_ci_nit" type="text" class="input-control code-mono" placeholder="Ej. 6231904" />
                    </div>
                    <div class="form-group">
                        <label class="form-label">Teléfono</label>
                        <input id="cr_telefono" type="text" class="input-control" placeholder="Ej. 77011223" />
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label">Correo</label>
                    <input id="cr_correo" type="email" class="input-control" placeholder="opcional@correo.com" />
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" onclick="cerrarModalClienteRapido()">Cancelar</button>
                    <button type="button" class="btn btn-primary" onclick="guardarClienteRapido()">Guardar y Seleccionar</button>
                </div>
            </div>
        </div>
    </div>

    <!-- MODAL SUSTITUTOS INLINE -->
    <div id="modalSustitutosBuilder" class="modal-backdrop">
        <div class="modal-card" style="max-width: 620px;">
            <div class="modal-header">
                <div>
                    <h2 class="modal-title">Sustitutos Disponibles</h2>
                    <p id="subSustitutosBuilder" class="cell-sub"></p>
                </div>
                <button type="button" class="modal-close" onclick="document.getElementById('modalSustitutosBuilder').classList.remove('open')">×</button>
            </div>
            <div id="bodySustitutosBuilder" style="display: flex; flex-direction: column; gap: 8px;"></div>
        </div>
    </div>
@endsection

@push('scripts')
<script>
    const catalogo = {!! json_encode($catalogoJs, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!};
    const tasaUsdActual = {{ $tasaUsd }};
    const tieneTasaHoy = {{ $tasaHoy ? 'true' : 'false' }};
    const csrfToken = document.querySelector('meta[name="csrf-token"]').content;
    const urlValidarCompat = "{{ route('preventa.cotizaciones.validar-compatibilidad') }}";
    const urlClienteRapido = "{{ route('preventa.clientes.rapido') }}";

    const mapaCatalogo = {};
    catalogo.forEach(p => { mapaCatalogo[p.sku] = p; });

    const PROFORMA_DRAFT_KEY = 'infometa_proforma_draft';
    const esNuevaCotizacion = {{ $cotizacion ? 'false' : 'true' }};

    // Estado del carrito: [{ sku, cantidad }]
    let carrito = {!! json_encode($itemsIniciales, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!};

    function cargarBorradorDesdeLocalStorage() {
        if (!esNuevaCotizacion) return;
        try {
            const raw = localStorage.getItem(PROFORMA_DRAFT_KEY);
            if (!raw) return;
            const draft = JSON.parse(raw);
            if (!Array.isArray(draft) || draft.length === 0) return;

            draft.forEach(item => {
                if (!item || !item.sku) return;
                const prod = mapaCatalogo[item.sku];
                if (!prod || prod.stock_disponible <= 0) return;

                const cantSolicitada = Math.max(1, parseInt(item.cantidad, 10) || 1);
                const existente = carrito.find(c => c.sku === item.sku);
                if (existente) {
                    existente.cantidad = Math.min(prod.stock_disponible, existente.cantidad + cantSolicitada);
                } else {
                    carrito.push({
                        sku: item.sku,
                        cantidad: Math.min(prod.stock_disponible, cantSolicitada),
                    });
                }
            });
        } catch (e) {
            // Ignorar borrador inválido
        }
        actualizarBotonVaciarDraft();
    }

    function actualizarBotonVaciarDraft() {
        const btn = document.getElementById('btnVaciarProformaDraft');
        if (!btn || !esNuevaCotizacion) return;
        let tieneDraft = false;
        try {
            const raw = localStorage.getItem(PROFORMA_DRAFT_KEY);
            const parsed = raw ? JSON.parse(raw) : [];
            tieneDraft = Array.isArray(parsed) && parsed.length > 0;
        } catch (e) {
            tieneDraft = false;
        }
        btn.style.display = (tieneDraft || carrito.length > 0) ? 'inline-flex' : 'none';
    }

    function vaciarBorradorProforma() {
        if (!confirm('¿Vaciar los productos cargados en esta proforma y limpiar el borrador guardado?')) return;
        carrito = [];
        try {
            localStorage.removeItem(PROFORMA_DRAFT_KEY);
        } catch (e) {}
        renderizarCarrito();
        ejecutarValidacionCompatibilidad();
        actualizarBotonVaciarDraft();
    }
    let estadoCompatibilidad = {
        compatible: true,
        alertas: [],
        checklist: {
            CPU: { codigo: 'CPU', nombre: 'Procesador (CPU)', presente: false },
            MBD: { codigo: 'MBD', nombre: 'Placa Madre (MBD)', presente: false },
            RAM: { codigo: 'RAM', nombre: 'Memoria RAM (RAM)', presente: false },
            SSD: { codigo: 'SSD', nombre: 'Almacenamiento (SSD)', presente: false },
            PSU: { codigo: 'PSU', nombre: 'Fuente de Poder (PSU)', presente: false },
            CAS: { codigo: 'CAS', nombre: 'Gabinete / Case (CAS)', presente: false },
        },
        faltantes: ['CPU', 'MBD', 'RAM', 'SSD', 'PSU', 'CAS'],
        ensamblaje_completo: false,
    };

    function filtrarResultadosRapidos() {
        const q = (document.getElementById('inputBuscadorRapido').value || '').trim().toLowerCase();
        const cat = document.getElementById('filtroCatRapido').value;
        const cont = document.getElementById('resultadosRapidos');

        const filtrados = catalogo.filter(p => {
            if (cat && p.prefijo_cat !== cat) return false;
            if (!q) return true;
            return (
                p.sku.toLowerCase().includes(q) ||
                p.nombre.toLowerCase().includes(q) ||
                p.marca.toLowerCase().includes(q) ||
                p.especificaciones.toLowerCase().includes(q) ||
                p.categoria_nombre.toLowerCase().includes(q)
            );
        }).slice(0, 12);

        if (filtrados.length === 0) {
            cont.innerHTML = `<div style="padding: 14px 22px; font-size: 12.5px; color: var(--text-muted);">Sin coincidencias en catálogo activo.</div>`;
            return;
        }

        cont.innerHTML = filtrados.map(p => {
            const agotado = p.stock_disponible <= 0;
            const bs = (p.precio_usd * tasaUsdActual).toFixed(2);
            return `
                <div style="padding: 10px 22px; border-bottom: 1px solid var(--border-row); display: flex; justify-content: space-between; align-items: center; gap: 12px; flex-wrap: wrap;">
                    <div style="flex: 1; min-width: 240px;">
                        <span class="badge badge-neutral" style="margin-right: 6px;">${p.prefijo_cat}</span>
                        <span class="code-mono">${p.sku}</span> — <strong style="font-size: 13px;">${p.nombre}</strong>
                        <span class="cell-sub">${p.marca} ${p.especificaciones ? '· ' + p.especificaciones : ''}</span>
                    </div>
                    <div style="display: flex; align-items: center; gap: 12px;">
                        <div style="text-align: right;">
                            <span class="code-mono" style="color: var(--text-primary);">$us ${p.precio_usd.toFixed(2)}</span>
                            <span class="cell-sub">Bs. ${bs} · Disp: <strong style="color:${agotado ? 'var(--danger-text)' : 'var(--success-text)'}">${p.stock_disponible}</strong></span>
                        </div>
                        ${agotado
                            ? `<button type="button" class="btn btn-secondary btn-sm" style="border-color: var(--primary); color: var(--primary);" onclick="verSustitutosCat(${p.id_categoria}, '${p.nombre.replace(/'/g, "\\'")}')">Ver alternativas</button>`
                            : `<button type="button" class="btn btn-primary btn-sm" onclick="agregarAlCarrito('${p.sku}')">+ Añadir</button>`
                        }
                    </div>
                </div>
            `;
        }).join('');
    }

    function verSustitutosCat(idCategoria, nombreOriginal) {
        document.getElementById('subSustitutosBuilder').textContent = `Alternativas con stock disponible para: ${nombreOriginal}`;
        const alternativas = catalogo.filter(p => p.id_categoria === idCategoria && p.stock_disponible > 0);
        const body = document.getElementById('bodySustitutosBuilder');

        if (alternativas.length === 0) {
            body.innerHTML = `<div class="banner-warning">No hay alternativas con stock disponible en esta misma categoría.</div>`;
        } else {
            body.innerHTML = alternativas.map(a => `
                <div style="padding: 10px 14px; border: 1px solid var(--border-light); border-radius: var(--radius-md); display: flex; justify-content: space-between; align-items: center; gap: 10px;">
                    <div>
                        <span class="code-mono">${a.sku}</span>
                        <span class="cell-main">${a.nombre}</span>
                        <span class="cell-sub">Stock disponible: ${a.stock_disponible} · $us ${a.precio_usd.toFixed(2)}</span>
                    </div>
                    <button type="button" class="btn btn-primary btn-sm" onclick="agregarAlCarrito('${a.sku}'); document.getElementById('modalSustitutosBuilder').classList.remove('open');">+ Seleccionar</button>
                </div>
            `).join('');
        }
        document.getElementById('modalSustitutosBuilder').classList.add('open');
    }

    function agregarAlCarrito(sku) {
        const prod = mapaCatalogo[sku];
        if (!prod || prod.stock_disponible <= 0) return;

        const existente = carrito.find(item => item.sku === sku);
        if (existente) {
            if (existente.cantidad < prod.stock_disponible) {
                existente.cantidad += 1;
            } else {
                alert(`Solo existen ${prod.stock_disponible} unidades disponibles de ${prod.nombre}.`);
            }
        } else {
            carrito.push({ sku, cantidad: 1 });
        }

        renderizarCarrito();
        ejecutarValidacionCompatibilidad();
    }

    function reemplazarPorSugerencia(tipoConflicto, skuSugerido) {
        const prodSugerido = mapaCatalogo[skuSugerido];
        if (!prodSugerido) return;

        // Quitar piezas de la misma categoría de la sugerencia y agregar la sugerida
        carrito = carrito.filter(item => {
            const p = mapaCatalogo[item.sku];
            return p && p.prefijo_cat !== prodSugerido.prefijo_cat;
        });
        carrito.push({ sku: skuSugerido, cantidad: 1 });
        renderizarCarrito();
        ejecutarValidacionCompatibilidad();
    }

    function cambiarCantidad(idx, valor) {
        const item = carrito[idx];
        if (!item) return;
        const prod = mapaCatalogo[item.sku];
        let cant = parseInt(valor, 10) || 1;
        if (cant < 1) cant = 1;
        if (prod && cant > prod.stock_disponible) {
            cant = prod.stock_disponible;
            alert(`Máximo disponible para ${prod.nombre}: ${prod.stock_disponible} unidades.`);
        }
        item.cantidad = cant;
        renderizarCarrito();
    }

    function quitarDelCarrito(idx) {
        carrito.splice(idx, 1);
        renderizarCarrito();
        ejecutarValidacionCompatibilidad();
    }

    function renderizarCarrito() {
        const tbody = document.getElementById('tbodyCarrito');
        if (carrito.length === 0) {
            tbody.innerHTML = `
                <tr>
                    <td colspan="7" style="text-align: center; padding: 28px; color: var(--text-muted);">
                        Aún no has añadido componentes. Usa el buscador superior para armar la cotización.
                    </td>
                </tr>
            `;
            recalcularTotalesCarrito();
            actualizarBotonConfirmar();
            return;
        }

        tbody.innerHTML = carrito.map((item, idx) => {
            const p = mapaCatalogo[item.sku];
            if (!p) return '';
            const sub = p.precio_usd * item.cantidad;
            return `
                <tr>
                    <td>
                        <span class="code-mono">${p.sku}</span>
                        <span class="badge badge-info" style="margin-left: 4px;">${p.prefijo_cat}</span>
                        <input type="hidden" name="items[${idx}][sku]" value="${p.sku}" />
                    </td>
                    <td>
                        <span class="cell-main">${p.nombre}</span>
                        <span class="cell-sub">${p.marca} ${p.especificaciones ? '· ' + p.especificaciones : ''}</span>
                    </td>
                    <td><span class="code-mono">$us ${p.precio_usd.toFixed(2)}</span></td>
                    <td><strong>${p.stock_disponible}</strong></td>
                    <td>
                        <input
                            type="number"
                            name="items[${idx}][cantidad]"
                            min="1"
                            max="${p.stock_disponible}"
                            value="${item.cantidad}"
                            class="input-control code-mono"
                            onchange="cambiarCantidad(${idx}, this.value)"
                        />
                    </td>
                    <td><span class="code-mono">$us ${sub.toFixed(2)}</span></td>
                    <td style="text-align: right;">
                        <button type="button" class="btn btn-danger-outline btn-sm" onclick="quitarDelCarrito(${idx})">Quitar</button>
                    </td>
                </tr>
            `;
        }).join('');

        recalcularTotalesCarrito();
        actualizarBotonConfirmar();
    }

    function recalcularTotalesCarrito() {
        let subtotal = 0;
        carrito.forEach(item => {
            const p = mapaCatalogo[item.sku];
            if (p) subtotal += p.precio_usd * item.cantidad;
        });

        const desc = Math.max(0, parseFloat(document.getElementById('inputDescuentoUsd').value) || 0);
        const totalUsd = Math.max(0, subtotal - desc);
        const totalBs = totalUsd * tasaUsdActual;

        document.getElementById('lblSubtotalUsd').textContent = `$us ${subtotal.toFixed(2)}`;
        document.getElementById('lblTotalUsd').textContent = `$us ${totalUsd.toFixed(2)}`;
        document.getElementById('lblTotalBs').textContent = `Bs. ${totalBs.toFixed(2)}`;
    }

    async function ejecutarValidacionCompatibilidad() {
        const skus = carrito.map(i => i.sku);
        try {
            const resp = await fetch(urlValidarCompat, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                },
                body: JSON.stringify({ skus }),
            });
            if (resp.ok) {
                estadoCompatibilidad = await resp.json();
            }
        } catch (err) {
            console.error('Error validando compatibilidad:', err);
        }
        actualizarInterfazCotizador();
    }

    function actualizarInterfazCotizador() {
        const modalidad = document.getElementById('selTipoOrden').value;
        const panelEns = document.getElementById('panelChecklistEnsamblaje');
        const contAlertas = document.getElementById('contenedorAlertasCompatibilidad');

        // 1. Alertas rojas de compatibilidad RF-08 (aplican siempre que haya CPU+MBD o MBD+RAM seleccionados)
        if (estadoCompatibilidad.alertas && estadoCompatibilidad.alertas.length > 0) {
            contAlertas.style.display = 'flex';
            contAlertas.innerHTML = estadoCompatibilidad.alertas.map(al => `
                <div class="banner-danger" style="display: flex; justify-content: space-between; align-items: center; gap: 12px; flex-wrap: wrap;">
                    <div>
                        <strong>⚠ Alerta de Compatibilidad Técnica (RF-08):</strong> ${al.mensaje}
                        ${al.sugerencia ? `<div style="margin-top: 4px;">Sugerencia compatible disponible: <strong>${al.sugerencia.sku} — ${al.sugerencia.nombre}</strong> (Disp: ${al.sugerencia.stock_disponible})</div>` : ''}
                    </div>
                    ${al.sugerencia ? `<button type="button" class="btn btn-secondary btn-sm" onclick="reemplazarPorSugerencia('${al.tipo}', '${al.sugerencia.sku}')">Reemplazar por pieza compatible</button>` : ''}
                </div>
            `).join('');
        } else {
            contAlertas.style.display = 'none';
            contAlertas.innerHTML = '';
        }

        // 2. Checklist de 6 piezas esenciales para Ensamblaje
        if (modalidad === 'Ensamblaje') {
            panelEns.style.display = 'block';
            const grid = document.getElementById('gridChecklist6');
            const itemsCheck = Object.values(estadoCompatibilidad.checklist || {});
            grid.innerHTML = itemsCheck.map(ch => `
                <div style="padding: 10px 12px; border-radius: var(--radius-md); border: 1px solid ${ch.presente ? 'var(--success-border)' : 'var(--border-input)'}; background: ${ch.presente ? 'var(--success-bg)' : 'var(--bg-surface)'}; display: flex; align-items: center; justify-content: space-between;">
                    <span style="font-size: 12.5px; font-weight: 600; color: ${ch.presente ? 'var(--success-text)' : 'var(--text-secondary)'};">${ch.nombre}</span>
                    <span style="font-weight: 700; color: ${ch.presente ? 'var(--success-text)' : 'var(--text-muted)'};">${ch.presente ? '✓' : 'Pend.'}</span>
                </div>
            `).join('');

            const badge = document.getElementById('badgeEstadoEnsamblaje');
            const aviso = document.getElementById('avisoFaltantesEnsamblaje');
            if (estadoCompatibilidad.ensamblaje_completo) {
                badge.className = 'badge badge-success';
                badge.textContent = '● 6/6 Esenciales Completos';
                aviso.style.display = 'none';
            } else {
                const faltan = (estadoCompatibilidad.faltantes || []).join(', ');
                badge.className = 'badge badge-warning';
                badge.textContent = `⚠ Faltan: ${faltan}`;
                aviso.style.display = 'block';
                aviso.innerHTML = `<strong>Ensamblaje incompleto:</strong> Para habilitar «Confirmar y Enviar a Caja» debes añadir: <strong>${faltan}</strong>. Aún puedes guardar la cotización como Borrador.`;
            }
        } else {
            panelEns.style.display = 'none';
        }

        actualizarBotonConfirmar();
    }

    function actualizarBotonConfirmar() {
        const btn = document.getElementById('btnConfirmarCaja');
        const modalidad = document.getElementById('selTipoOrden').value;
        const sinItems = carrito.length === 0;
        const incompletoEnsamblaje = modalidad === 'Ensamblaje' && !estadoCompatibilidad.ensamblaje_completo;
        const incompatible = modalidad === 'Ensamblaje' && !estadoCompatibilidad.compatible;

        const bloqueado = sinItems || incompletoEnsamblaje || incompatible || !tieneTasaHoy;
        btn.disabled = bloqueado;
        btn.style.opacity = bloqueado ? '0.5' : '1';
        btn.style.cursor = bloqueado ? 'not-allowed' : 'pointer';
    }

    function enviarFormulario(accion) {
        if (carrito.length === 0) {
            alert('Debes añadir al menos un producto a la cotización.');
            return;
        }
        if (!document.getElementById('selCliente').value) {
            alert('Selecciona o registra un cliente para continuar.');
            return;
        }
        document.getElementById('inputAccion').value = accion;
        if (esNuevaCotizacion) {
            try {
                localStorage.removeItem(PROFORMA_DRAFT_KEY);
            } catch (e) {}
        }
        document.getElementById('formCotizador').submit();
    }

    // Modal Cliente Rápido AJAX
    function abrirModalClienteRapido() {
        document.getElementById('errorClienteRapido').style.display = 'none';
        document.getElementById('modalClienteRapido').classList.add('open');
    }

    function cerrarModalClienteRapido() {
        document.getElementById('modalClienteRapido').classList.remove('open');
    }

    async function guardarClienteRapido() {
        const errBox = document.getElementById('errorClienteRapido');
        errBox.style.display = 'none';

        const payload = {
            nombre_razon_social: document.getElementById('cr_nombre').value,
            ci_nit: document.getElementById('cr_ci_nit').value,
            telefono: document.getElementById('cr_telefono').value,
            correo: document.getElementById('cr_correo').value,
        };

        try {
            const resp = await fetch(urlClienteRapido, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                },
                body: JSON.stringify(payload),
            });

            const data = await resp.json();

            if (!resp.ok) {
                const primerError = data?.errors
                    ? Object.values(data.errors)[0][0]
                    : (data?.message || 'Error al registrar el cliente.');
                errBox.textContent = primerError;
                errBox.style.display = 'block';
                return;
            }

            const sel = document.getElementById('selCliente');
            const opt = document.createElement('option');
            opt.value = data.cliente.id_cliente;
            opt.textContent = `${data.cliente.ci_nit} — ${data.cliente.nombre_razon_social}`;
            opt.selected = true;
            sel.appendChild(opt);

            document.getElementById('cr_nombre').value = '';
            document.getElementById('cr_ci_nit').value = '';
            document.getElementById('cr_telefono').value = '';
            document.getElementById('cr_correo').value = '';
            cerrarModalClienteRapido();
        } catch (e) {
            errBox.textContent = 'No se pudo conectar con el servidor.';
            errBox.style.display = 'block';
        }
    }

    // Inicializar vista
    cargarBorradorDesdeLocalStorage();
    filtrarResultadosRapidos();
    renderizarCarrito();
    ejecutarValidacionCompatibilidad();
    actualizarBotonVaciarDraft();
</script>
@endpush
