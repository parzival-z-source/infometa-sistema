@extends('layouts.app')

@section('title', 'Garantías y Cuarentena RMA (CU-12) — InfoMeta')
@section('breadcrumb-parent', 'Panel de Administrador')
@section('breadcrumb-current', 'Garantías y RMA')

@section('content')
    <div class="page-header">
        <div class="page-title-group">
            <span class="page-eyebrow">Aislamiento en Cuarentena y Proveedores · CU-12 · RN-02</span>
            <h1 class="page-title">Gestión de Garantías y RMA</h1>
            <p class="page-subtitle">
                Aísla unidades defectuosas en <span class="code-mono">stock_cuarentena</span> sin contaminar jamás el inventario vendible.
            </p>
        </div>
        <div class="header-actions">
            <button type="button" class="btn btn-primary" onclick="abrirModalNuevoRma()">+ Abrir Expediente RMA</button>
        </div>
    </div>

    <section class="kpi-grid">
        <div class="kpi-card">
            <div class="kpi-info">
                <span class="kpi-label">En Cuarentena Local</span>
                <span class="kpi-value">{{ $kpiCuarentena }}</span>
                <span class="kpi-meta warning">Aisladas pendientes de envío a proveedor</span>
            </div>
            <div class="kpi-icon amber">CUA</div>
        </div>
        <div class="kpi-card">
            <div class="kpi-info">
                <span class="kpi-label">En Gestión con Proveedor</span>
                <span class="kpi-value" style="color: var(--primary);">{{ $kpiProveedor }}</span>
                <span class="kpi-meta">Esperando dictamen / reposición</span>
            </div>
            <div class="kpi-icon blue">PRV</div>
        </div>
        <div class="kpi-card">
            <div class="kpi-info">
                <span class="kpi-label">Resueltos / Cerrados</span>
                <span class="kpi-value">{{ $kpiResueltos }} / {{ $kpiCerrados }}</span>
                <span class="kpi-meta positive">Resueltos esperan acta CU-19 o reembolso CU-07</span>
            </div>
            <div class="kpi-icon green">RMA</div>
        </div>
    </section>

    <!-- Bandeja 1-clic de Reparaciones Escaladas desde Taller -->
    @if ($repEscaladas->isNotEmpty())
        <section class="card" style="border-color: var(--warning-border);">
            <div class="toolbar" style="background: var(--warning-bg);">
                <div>
                    <span class="cell-main" style="color: var(--warning-text);">Órdenes REP Escaladas por Taller (Pendientes de Abrir RMA)</span>
                    <span class="cell-sub" style="color: var(--warning-text);">Haz clic para precargar el expediente de garantía en 1 paso.</span>
                </div>
                <span class="badge badge-warning">{{ $repEscaladas->count() }} escaladas</span>
            </div>
            <div class="table-responsive">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Código REP</th>
                            <th>Cliente</th>
                            <th>Equipo y Diagnóstico Técnico</th>
                            <th style="text-align: right;">Acción</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($repEscaladas as $rep)
                            <tr>
                                <td><span class="code-mono">{{ $rep->codigo_rep }}</span></td>
                                <td>{{ $rep->cliente?->nombre_razon_social }}</td>
                                <td>
                                    <span class="cell-main">{{ $rep->equipo_descripcion }}</span>
                                    <span class="cell-sub">{{ \Illuminate\Support\Str::limit($rep->diagnostico, 90) }}</span>
                                </td>
                                <td style="text-align: right;">
                                    @php
                                        $repPayload = [
                                            'codigo_rep' => $rep->codigo_rep,
                                            'id_cliente' => $rep->id_cliente,
                                            'falla' => $rep->falla_reportada,
                                            'diagnostico' => $rep->diagnostico,
                                        ];
                                    @endphp
                                    <button
                                        type="button"
                                        class="btn btn-primary btn-sm"
                                        data-payload="{{ json_encode($repPayload, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) }}"
                                        onclick="precargarDesdeRep(JSON.parse(this.dataset.payload))"
                                    >
                                        Abrir RMA en 1 clic
                                    </button>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>
    @endif

    <!-- Tabla de Expedientes RMA -->
    <section class="card">
        <form method="GET" action="{{ route('admin.rma') }}" class="toolbar">
            <input
                type="text"
                name="buscar"
                value="{{ request('buscar') }}"
                class="input-control search-input"
                placeholder="Buscar por RMA, S/N defectuoso, SKU, ORD o REP..."
            />
            <div class="toolbar-filters">
                <select name="origen" class="input-control">
                    <option value="">Origen: Todos</option>
                    <option value="Devolución de Cliente" @selected(request('origen') === 'Devolución de Cliente')>Devolución de Cliente</option>
                    <option value="Stock Propio" @selected(request('origen') === 'Stock Propio')>Stock Propio</option>
                </select>
                <select name="estado" class="input-control">
                    <option value="">Estado: Todos</option>
                    <option value="En Cuarentena" @selected(request('estado') === 'En Cuarentena')>En Cuarentena</option>
                    <option value="En Gestión con Proveedor" @selected(request('estado') === 'En Gestión con Proveedor')>En Gestión con Proveedor</option>
                    <option value="Resuelto" @selected(request('estado') === 'Resuelto')>Resuelto</option>
                    <option value="Cerrado" @selected(request('estado') === 'Cerrado')>Cerrado</option>
                </select>
                <button type="submit" class="btn btn-secondary">Filtrar</button>
                @if (request()->hasAny(['buscar', 'origen', 'estado']))
                    <a href="{{ route('admin.rma') }}" class="btn btn-secondary">Limpiar</a>
                @endif
            </div>
        </form>

        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Código RMA</th>
                        <th>Origen / Cliente</th>
                        <th>SKU y S/N Defectuoso</th>
                        <th>Proveedor</th>
                        <th>Dictamen / Resolución</th>
                        <th>Estado</th>
                        <th style="text-align: right;">Gestión</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($expedientes as $rma)
                        <tr>
                            <td>
                                <span class="code-mono">{{ $rma->codigo_rma }}</span>
                                @if ($rma->codigo_ord_origen || $rma->codigo_rep_origen)
                                    <span class="cell-sub">{{ $rma->codigo_ord_origen ?? $rma->codigo_rep_origen }}</span>
                                @endif
                            </td>
                            <td>
                                <span class="cell-main">{{ $rma->origen }}</span>
                                <span class="cell-sub">{{ $rma->cliente?->nombre_razon_social ?? 'Almacén InfoMeta' }}</span>
                            </td>
                            <td>
                                <span class="code-mono">{{ $rma->sku }}</span>
                                <span class="cell-sub">S/N: <strong>{{ $rma->numero_serie_defectuoso }}</strong></span>
                            </td>
                            <td>{{ $rma->proveedor?->razon_social }}</td>
                            <td>
                                <span class="cell-main">{{ $rma->dictamen_proveedor }}</span>
                                <span class="cell-sub">{{ $rma->tipo_resolucion ?? 'En evaluación' }}</span>
                            </td>
                            <td>
                                @if ($rma->estado === 'Cerrado')
                                    <span class="badge badge-neutral">Cerrado</span>
                                @elseif ($rma->estado === 'Resuelto')
                                    <span class="badge badge-success">● Resuelto</span>
                                @elseif ($rma->estado === 'En Gestión con Proveedor')
                                    <span class="badge badge-info">● Con Proveedor</span>
                                @else
                                    <span class="badge badge-warning">● En Cuarentena</span>
                                @endif
                            </td>
                            <td style="text-align: right;">
                                <a href="{{ route('admin.rma.show', $rma->codigo_rma) }}" class="btn btn-primary btn-sm">
                                    Gestionar
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" style="text-align: center; padding: 28px; color: var(--text-muted);">
                                No existen expedientes RMA registrados.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <!-- MODAL NUEVO EXPEDIENTE RMA CON TRAZABILIDAD RF-18 -->
    <div id="modalNuevoRma" class="modal-backdrop">
        <div class="modal-card" style="max-width: 700px;">
            <div class="modal-header">
                <div>
                    <h2 class="modal-title">Abrir Expediente de Garantía RMA (CU-12)</h2>
                    <p class="cell-sub">Busca por S/N o Código ORD para autocompletar fecha de compra, cliente y proveedor de origen (RF-18).</p>
                </div>
                <button type="button" class="modal-close" onclick="document.getElementById('modalNuevoRma').classList.remove('open')">×</button>
            </div>

            <!-- Buscador RF-18 -->
            <div style="padding: 12px; background: var(--bg-subtle); border: 1px solid var(--border-light); border-radius: var(--radius-md); display: flex; flex-direction: column; gap: 8px;">
                <div style="display: flex; gap: 8px;">
                    <input id="inpBuscarTraza" type="text" class="input-control code-mono" placeholder="Buscar S/N o ORD-000001 para autocompletar trazabilidad..." />
                    <button type="button" class="btn btn-secondary" onclick="buscarTrazabilidadRma()">Buscar S/N / ORD</button>
                </div>
                <div id="resultadosTrazaRma" style="display: flex; flex-direction: column; gap: 6px;"></div>
            </div>

            <form method="POST" action="{{ route('admin.rma.store') }}" style="display: flex; flex-direction: column; gap: 14px;">
                @csrf
                <div class="form-grid-2">
                    <div class="form-group">
                        <label class="form-label">Origen del Caso *</label>
                        <select id="rma_origen" name="origen" class="input-control" onchange="toggleOrigenRma()" required>
                            <option value="Devolución de Cliente">Devolución de Cliente (Suma cuarentena sin restar físico)</option>
                            <option value="Stock Propio">Stock Propio (Resta 1 físico y suma 1 cuarentena)</option>
                        </select>
                    </div>
                    <div id="grupoClienteRma" class="form-group">
                        <label class="form-label">Cliente *</label>
                        <select id="rma_id_cliente" name="id_cliente" class="input-control">
                            <option value="">Selecciona cliente...</option>
                            @foreach ($clientes as $cli)
                                <option value="{{ $cli->id_cliente }}">{{ $cli->ci_nit }} — {{ $cli->nombre_razon_social }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="form-grid-2">
                    <div class="form-group">
                        <label class="form-label">Orden Comercial Origen (opcional)</label>
                        <input id="rma_cod_ord" type="text" name="codigo_ord_origen" class="input-control code-mono" placeholder="Ej. ORD-000001" />
                    </div>
                    <div class="form-group">
                        <label class="form-label">Orden Reparación Origen (opcional)</label>
                        <input id="rma_cod_rep" type="text" name="codigo_rep_origen" class="input-control code-mono" placeholder="Ej. REP-000001" />
                    </div>
                </div>

                <div class="form-grid-3">
                    <div class="form-group">
                        <label class="form-label">Producto (SKU) *</label>
                        <select id="rma_sku" name="sku" class="input-control" required>
                            <option value="">Selecciona SKU...</option>
                            @foreach ($productos as $prod)
                                <option value="{{ $prod->sku }}">{{ $prod->sku }} — {{ $prod->nombre }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">S/N Defectuoso *</label>
                        <input id="rma_sn" type="text" name="numero_serie_defectuoso" class="input-control code-mono" placeholder="S/N..." required />
                    </div>
                    <div class="form-group">
                        <label class="form-label">Proveedor Mayorista *</label>
                        <select id="rma_id_proveedor" name="id_proveedor" class="input-control" required>
                            <option value="">Selecciona proveedor...</option>
                            @foreach ($proveedores as $prov)
                                <option value="{{ $prov->id_proveedor }}">{{ $prov->razon_social }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="form-grid-2">
                    <div class="form-group">
                        <label class="form-label">Descripción de la Falla *</label>
                        <textarea id="rma_falla" name="descripcion_falla" rows="2" class="input-control" required></textarea>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Evaluación Técnica Inicial</label>
                        <textarea id="rma_eval" name="evaluacion_tecnica" rows="2" class="input-control"></textarea>
                    </div>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" onclick="document.getElementById('modalNuevoRma').classList.remove('open')">Cancelar</button>
                    <button type="submit" class="btn btn-primary">Confirmar Aislamiento en Cuarentena</button>
                </div>
            </form>
        </div>
    </div>
@endsection

@push('scripts')
<script>
    const urlTrazaRma = "{{ route('admin.rma.trazabilidad') }}";

    function abrirModalNuevoRma() {
        document.getElementById('modalNuevoRma').classList.add('open');
        toggleOrigenRma();
    }

    function toggleOrigenRma() {
        const esCliente = document.getElementById('rma_origen').value === 'Devolución de Cliente';
        document.getElementById('grupoClienteRma').style.display = esCliente ? 'flex' : 'none';
    }

    function precargarDesdeRep(rep) {
        abrirModalNuevoRma();
        document.getElementById('rma_origen').value = 'Devolución de Cliente';
        toggleOrigenRma();
        document.getElementById('rma_id_cliente').value = rep.id_cliente || '';
        document.getElementById('rma_cod_rep').value = rep.codigo_rep || '';
        document.getElementById('rma_falla').value = rep.falla || '';
        document.getElementById('rma_eval').value = rep.diagnostico || '';
    }

    async function buscarTrazabilidadRma() {
        const q = document.getElementById('inpBuscarTraza').value.trim();
        const cont = document.getElementById('resultadosTrazaRma');
        if (!q) return;

        const resp = await fetch(`${urlTrazaRma}?q=${encodeURIComponent(q)}`);
        const data = await resp.json();
        const lista = data.resultados || [];

        if (lista.length === 0) {
            cont.innerHTML = `<span class="cell-sub">Sin coincidencias en unidades serializadas.</span>`;
            return;
        }

        cont.innerHTML = lista.map(r => `
            <div style="padding: 8px 10px; background: #FFF; border: 1px solid var(--border-light); border-radius: var(--radius-sm); display: flex; justify-content: space-between; align-items: center; gap: 8px; flex-wrap: wrap; font-size: 12px;">
                <div>
                    <span class="code-mono">${r.numero_serie}</span> · <strong>${r.sku}</strong>
                    <div class="cell-sub">
                        Prov: ${r.proveedor_nombre || '—'} (${r.codigo_com || '—'}) ·
                        Venta: ${r.codigo_ord || 'En almacén'} ${r.fecha_venta ? '(' + r.fecha_venta + ')' : ''} ·
                        Cliente: ${r.cliente_nombre || 'Stock propio'}
                        ${r.rma_activo ? `<strong style="color:var(--danger-text)"> · RMA Activo: ${r.rma_activo}</strong>` : ''}
                    </div>
                </div>
                ${r.rma_activo ? '' : `<button type="button" class="btn btn-secondary btn-sm" data-payload="${JSON.stringify(r).replace(/&/g, '&amp;').replace(/"/g, '&quot;')}" onclick="seleccionarTraza(JSON.parse(this.dataset.payload))">Usar</button>`}
            </div>
        `).join('');
    }

    function seleccionarTraza(r) {
        document.getElementById('rma_sku').value = r.sku || '';
        document.getElementById('rma_sn').value = r.numero_serie || '';
        if (r.id_proveedor) document.getElementById('rma_id_proveedor').value = r.id_proveedor;
        if (r.codigo_ord) {
            document.getElementById('rma_origen').value = 'Devolución de Cliente';
            document.getElementById('rma_cod_ord').value = r.codigo_ord;
            if (r.id_cliente) document.getElementById('rma_id_cliente').value = r.id_cliente;
        } else {
            document.getElementById('rma_origen').value = 'Stock Propio';
        }
        toggleOrigenRma();
    }
</script>
@endpush
