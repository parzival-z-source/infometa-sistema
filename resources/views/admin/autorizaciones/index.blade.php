@extends('layouts.app')

@section('title', 'Autorizaciones Excepcionales (CU-21) — InfoMeta')
@section('breadcrumb-parent', 'Panel de Administrador')
@section('breadcrumb-current', 'Autorizaciones')

@section('content')
    <div class="page-header">
        <div class="page-title-group">
            <span class="page-eyebrow">Control Interno de Uso Único · CU-21 · RN-03</span>
            <h1 class="page-title">Autorizaciones Administrativas Excepcionales</h1>
            <p class="page-subtitle">
                Aprueba o rechaza ajustes de inventario, consumos internos gratuitos, reembolsos de Caja y reemplazos RMA con stock propio.
            </p>
        </div>
    </div>

    <section class="kpi-grid">
        <div class="kpi-card">
            <div class="kpi-info">
                <span class="kpi-label">Solicitudes pendientes</span>
                <span class="kpi-value" style="color: {{ $kpiPendientes > 0 ? 'var(--warning-accent)' : 'var(--text-primary)' }};">
                    {{ $kpiPendientes }}
                </span>
                <span class="kpi-meta {{ $kpiPendientes > 0 ? 'warning' : 'positive' }}">Requieren decisión administrativa</span>
            </div>
            <div class="kpi-icon amber">PEN</div>
        </div>
        <div class="kpi-card">
            <div class="kpi-info">
                <span class="kpi-label">Aprobadas pendientes de ejecución</span>
                <span class="kpi-value" style="color: var(--primary);">{{ $kpiAprobadasPend }}</span>
                <span class="kpi-meta">Reembolsos en Caja / Reemplazos RMA</span>
            </div>
            <div class="kpi-icon blue">APR</div>
        </div>
        <div class="kpi-card">
            <div class="kpi-info">
                <span class="kpi-label">Autorizaciones ejecutadas</span>
                <span class="kpi-value" style="color: var(--success-text);">{{ $kpiEjecutadas }}</span>
                <span class="kpi-meta positive">Uso único consumido e inmutable</span>
            </div>
            <div class="kpi-icon green">EJE</div>
        </div>
    </section>

    <section class="card">
        <form method="GET" action="{{ route('admin.autorizaciones') }}" class="toolbar">
            <input
                type="text"
                name="buscar"
                value="{{ request('buscar') }}"
                class="input-control search-input"
                placeholder="Buscar por código AUT, documento origen o SKU..."
            />
            <div class="toolbar-filters">
                <select name="tipo_operacion" class="input-control">
                    <option value="">Tipo: Todos</option>
                    <option value="Ajuste de inventario" @selected(request('tipo_operacion') === 'Ajuste de inventario')>Ajuste de inventario</option>
                    <option value="Consumo interno" @selected(request('tipo_operacion') === 'Consumo interno')>Consumo interno</option>
                    <option value="Reembolso" @selected(request('tipo_operacion') === 'Reembolso')>Reembolso</option>
                    <option value="Reemplazo RMA" @selected(request('tipo_operacion') === 'Reemplazo RMA')>Reemplazo RMA</option>
                </select>
                <select name="estado" class="input-control">
                    <option value="">Estado: Todos</option>
                    <option value="Pendiente" @selected(request('estado') === 'Pendiente')>Pendiente</option>
                    <option value="Aprobada Pendiente" @selected(request('estado') === 'Aprobada Pendiente')>Aprobada Pendiente</option>
                    <option value="Ejecutada" @selected(request('estado') === 'Ejecutada')>Ejecutada</option>
                    <option value="Rechazada" @selected(request('estado') === 'Rechazada')>Rechazada</option>
                </select>
                <button type="submit" class="btn btn-secondary">Filtrar</button>
                @if (request()->hasAny(['buscar', 'tipo_operacion', 'estado']))
                    <a href="{{ route('admin.autorizaciones') }}" class="btn btn-secondary">Limpiar</a>
                @endif
            </div>
        </form>

        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Código AUT</th>
                        <th>Operación / Origen</th>
                        <th>SKU / Cant.</th>
                        <th>Solicitante y Justificación</th>
                        <th>Estado</th>
                        <th style="text-align: right;">Resolución</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($autorizaciones as $aut)
                        <tr>
                            <td>
                                <span class="code-mono">{{ $aut->codigo_aut }}</span>
                                <span class="cell-sub">{{ $aut->fecha_solicitud->format('d/m/Y H:i') }}</span>
                            </td>
                            <td>
                                <span class="cell-main">{{ $aut->tipo_operacion }}</span>
                                <span class="cell-sub">Origen: <span class="code-mono">{{ $aut->documento_origen }}</span></span>
                            </td>
                            <td>
                                @if ($aut->sku)
                                    <span class="code-mono">{{ $aut->sku }}</span>
                                    <span class="cell-sub">Cant: <strong>{{ $aut->cantidad > 0 && $aut->tipo_operacion === 'Ajuste de inventario' ? '+' . $aut->cantidad : $aut->cantidad }}</strong></span>
                                @else
                                    <span class="cell-sub">Financiera</span>
                                @endif
                            </td>
                            <td style="max-width: 320px;">
                                <span class="cell-main">{{ $aut->solicitante?->nombre_completo }} ({{ $aut->solicitante?->rol?->nombre }})</span>
                                <span class="cell-sub">{{ $aut->justificacion_solicitud }}</span>
                                @if ($aut->justificacion_decision)
                                    <span class="cell-sub" style="color: var(--primary);">Decisión: {{ $aut->justificacion_decision }}</span>
                                @endif
                            </td>
                            <td>
                                @if ($aut->estado === 'Pendiente')
                                    <span class="badge badge-warning">● Pendiente</span>
                                @elseif ($aut->estado === 'Aprobada Pendiente')
                                    <span class="badge badge-info">● Aprobada Pendiente</span>
                                @elseif ($aut->estado === 'Ejecutada')
                                    <span class="badge badge-success">● Ejecutada</span>
                                @else
                                    <span class="badge badge-danger">● Rechazada</span>
                                @endif
                            </td>
                            <td style="text-align: right;">
                                @if ($aut->estado === 'Pendiente')
                                    @php
                                        $autPayload = [
                                            'codigo_aut' => $aut->codigo_aut,
                                            'tipo_operacion' => $aut->tipo_operacion,
                                            'documento_origen' => $aut->documento_origen,
                                            'sku' => $aut->sku,
                                            'cantidad' => $aut->cantidad,
                                        ];
                                    @endphp
                                    <button
                                        type="button"
                                        class="btn btn-primary btn-sm"
                                        data-payload="{{ json_encode($autPayload, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) }}"
                                        onclick="abrirModalResolver(JSON.parse(this.dataset.payload))"
                                    >
                                        Evaluar / Resolver
                                    </button>
                                @else
                                    <span class="cell-sub">{{ $aut->fecha_resolucion?->format('d/m/Y H:i') }}</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" style="text-align: center; padding: 28px; color: var(--text-muted);">
                                No existen solicitudes de autorización con los filtros seleccionados.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <div class="banner-info">
        <strong>Diferenciación de estados (CU-21):</strong> Los ajustes y consumos internos actualizan inventario de inmediato y pasan a <span class="code-mono">Ejecutada</span>. Los reembolsos y reemplazos RMA pasan a <span class="code-mono">Aprobada Pendiente</span> hasta su ejecución física/financiera única.
    </div>

    <!-- MODAL RESOLVER AUTORIZACIÓN -->
    <div id="modalResolverAut" class="modal-backdrop">
        <div class="modal-card">
            <div class="modal-header">
                <div>
                    <h2 class="modal-title">Resolver <span id="res_codigo" class="code-mono"></span></h2>
                    <p id="res_sub" class="cell-sub"></p>
                </div>
                <button type="button" class="modal-close" onclick="document.getElementById('modalResolverAut').classList.remove('open')">×</button>
            </div>

            <form id="formResolverAut" method="POST" action="" style="display: flex; flex-direction: column; gap: 14px;">
                @csrf
                <div class="form-group">
                    <label class="form-label">Decisión Administrativa *</label>
                    <select name="accion" class="input-control" required>
                        <option value="aprobar">Aprobar Solicitud</option>
                        <option value="rechazar">Rechazar Solicitud</option>
                    </select>
                </div>

                <div class="form-group">
                    <label class="form-label">Justificación de la Decisión (Obligatoria) *</label>
                    <textarea
                        name="justificacion_decision"
                        rows="3"
                        class="input-control"
                        placeholder="Documenta el sustento administrativo para auditoría..."
                        required
                    ></textarea>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" onclick="document.getElementById('modalResolverAut').classList.remove('open')">Cancelar</button>
                    <button type="submit" class="btn btn-primary">Confirmar Resolución</button>
                </div>
            </form>
        </div>
    </div>
@endsection

@push('scripts')
<script>
    const autBaseUrl = "{{ url('/admin/autorizaciones') }}";

    function abrirModalResolver(aut) {
        document.getElementById('res_codigo').textContent = aut.codigo_aut;
        document.getElementById('res_sub').textContent =
            `${aut.tipo_operacion} · Origen: ${aut.documento_origen}` + (aut.sku ? ` · ${aut.sku} (${aut.cantidad})` : '');
        document.getElementById('formResolverAut').action = `${autBaseUrl}/${encodeURIComponent(aut.codigo_aut)}/resolver`;
        document.getElementById('modalResolverAut').classList.add('open');
    }
</script>
@endpush
