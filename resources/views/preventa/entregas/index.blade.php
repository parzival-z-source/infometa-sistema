@extends('layouts.app')

@section('title', 'Entregas y Actas de Recepción (CU-19) — InfoMeta')
@section('breadcrumb-parent', 'Panel de Preventa')
@section('breadcrumb-current', 'Entregas')

@section('content')
    <div class="page-header">
        <div class="page-title-group">
            <span class="page-eyebrow">Despacho en Mostrador y Actas · CU-19 · RN-12</span>
            <h1 class="page-title">Registro de Entrega de Productos y Equipos</h1>
            <p class="page-subtitle">
                Emite actas formales de entrega para órdenes ORD, reparaciones REP y garantías RMA resueltas sin generar nuevas ventas ni ejecutar CU-08.
            </p>
        </div>
    </div>

    <!-- Buscador diagnóstico de estado de entrega (flujos 4a y 4b) -->
    <section class="card">
        <form method="GET" action="{{ route('preventa.entregas') }}" class="toolbar">
            <div style="flex: 1; min-width: 260px;">
                <input
                    type="text"
                    name="verificar_codigo"
                    value="{{ request('verificar_codigo') }}"
                    class="input-control code-mono"
                    placeholder="Verificar estado de cualquier orden (ej. ORD-000001, REP-000001 o RMA-000001)..."
                />
            </div>
            <button type="submit" class="btn btn-secondary">Diagnosticar Estado</button>
        </form>

        @if ($diagnosticoBusqueda)
            <div class="card-body">
                @if ($diagnosticoBusqueda['habilitado'])
                    <div class="banner-success" style="display: flex; justify-content: space-between; align-items: center; gap: 12px; flex-wrap: wrap;">
                        <div>
                            <strong>{{ $diagnosticoBusqueda['codigo'] }}:</strong> {{ $diagnosticoBusqueda['motivo'] }}
                        </div>
                        <a href="{{ route('preventa.entregas.show', [$diagnosticoBusqueda['tipo'], $diagnosticoBusqueda['codigo']]) }}" class="btn btn-primary btn-sm">
                            Continuar a Entrega
                        </a>
                    </div>
                @else
                    <div class="banner-warning">
                        <strong>{{ $diagnosticoBusqueda['codigo'] }} no habilitado aún:</strong> {{ $diagnosticoBusqueda['motivo'] }}
                    </div>
                @endif
            </div>
        @endif
    </section>

    <!-- Selector de Pestañas -->
    <div style="display: flex; gap: 10px; flex-wrap: wrap;">
        <button type="button" id="btnTab_ord" class="btn btn-primary" onclick="mostrarTabEntrega('ord')">
            Órdenes ORD Listas ({{ $ordenesListas->count() }})
        </button>
        <button type="button" id="btnTab_rep" class="btn btn-secondary" onclick="mostrarTabEntrega('rep')">
            Reparaciones REP Listas ({{ $reparacionesListas->count() }})
        </button>
        <button type="button" id="btnTab_rma" class="btn btn-secondary" onclick="mostrarTabEntrega('rma')">
            Garantías RMA Listas ({{ $rmasListos->count() }})
        </button>
    </div>

    <!-- TAB 1: ÓRDENES ORD LISTAS -->
    <section id="tabEnt_ord" class="card">
        <div class="toolbar">
            <span class="cell-main" style="font-size: 15px;">Órdenes Comerciales y Ensamblajes Listos para Entregar</span>
        </div>
        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Código ORD</th>
                        <th>Cliente</th>
                        <th>Modalidad</th>
                        <th>Est. Financiero</th>
                        <th>Est. Técnico</th>
                        <th style="text-align: right;">Acción</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($ordenesListas as $ord)
                        <tr>
                            <td><span class="code-mono">{{ $ord->codigo_ord }}</span></td>
                            <td>
                                <span class="cell-main">{{ $ord->cliente?->nombre_razon_social }}</span>
                                <span class="cell-sub">CI/NIT: {{ $ord->cliente?->ci_nit }}</span>
                            </td>
                            <td><span class="badge badge-info">{{ $ord->tipo_orden }}</span></td>
                            <td><span class="badge badge-success">● {{ $ord->estado_financiero }}</span></td>
                            <td><span class="badge badge-neutral">{{ $ord->estado_tecnico }}</span></td>
                            <td style="text-align: right;">
                                <a href="{{ route('preventa.entregas.show', ['ord', $ord->codigo_ord]) }}" class="btn btn-primary btn-sm">
                                    Preparar Acta CU-19
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" style="text-align: center; padding: 24px; color: var(--text-muted);">
                                No hay órdenes ORD pendientes de entrega que cumplan pago total y estado técnico listo.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <!-- TAB 2: REPARACIONES REP LISTAS -->
    <section id="tabEnt_rep" class="card" style="display: none;">
        <div class="toolbar">
            <span class="cell-main" style="font-size: 15px;">Equipos de Servicio Técnico Listos para Entrega o Devolución</span>
        </div>
        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Código REP</th>
                        <th>Cliente</th>
                        <th>Equipo</th>
                        <th>Est. Financiero</th>
                        <th>Est. Técnico</th>
                        <th style="text-align: right;">Acción</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($reparacionesListas as $rep)
                        <tr>
                            <td><span class="code-mono">{{ $rep->codigo_rep }}</span></td>
                            <td><span class="cell-main">{{ $rep->cliente?->nombre_razon_social }}</span></td>
                            <td>{{ $rep->equipo_descripcion }}</td>
                            <td><span class="badge badge-success">{{ $rep->estado_financiero }}</span></td>
                            <td><span class="badge badge-info">{{ $rep->estado_tecnico }}</span></td>
                            <td style="text-align: right;">
                                <a href="{{ route('preventa.entregas.show', ['rep', $rep->codigo_rep]) }}" class="btn btn-primary btn-sm">
                                    Preparar Acta CU-19
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" style="text-align: center; padding: 24px; color: var(--text-muted);">
                                No hay reparaciones listas y saldadas pendientes de entrega.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <!-- TAB 3: GARANTÍAS RMA LISTAS -->
    <section id="tabEnt_rma" class="card" style="display: none;">
        <div class="toolbar">
            <span class="cell-main" style="font-size: 15px;">Expedientes RMA Resueltos Listos para Entrega Física</span>
        </div>
        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Código RMA</th>
                        <th>Cliente</th>
                        <th>Producto</th>
                        <th>Resolución</th>
                        <th>S/N a Entregar</th>
                        <th style="text-align: right;">Acción</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($rmasListos as $rma)
                        <tr>
                            <td><span class="code-mono">{{ $rma->codigo_rma }}</span></td>
                            <td><span class="cell-main">{{ $rma->cliente?->nombre_razon_social }}</span></td>
                            <td>{{ $rma->producto?->nombre }}</td>
                            <td><span class="badge badge-info">{{ $rma->tipo_resolucion }}</span></td>
                            <td><span class="code-mono">{{ $rma->numero_serie_reemplazo ?? $rma->numero_serie_defectuoso }}</span></td>
                            <td style="text-align: right;">
                                <a href="{{ route('preventa.entregas.show', ['rma', $rma->codigo_rma]) }}" class="btn btn-primary btn-sm">
                                    Preparar Acta CU-19
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" style="text-align: center; padding: 24px; color: var(--text-muted);">
                                No hay garantías RMA pendientes de entrega física en mostrador.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <!-- Últimas Actas Emitidas -->
    <section class="card">
        <div class="toolbar">
            <span class="cell-main" style="font-size: 15px;">Últimas Actas de Entrega Registradas</span>
        </div>
        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Acta</th>
                        <th>Fecha y Hora</th>
                        <th>Documento</th>
                        <th>Tipo de Acta</th>
                        <th>Receptor (CI)</th>
                        <th style="text-align: right;">Comprobante</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($ultimasActas as $ac)
                        <tr>
                            <td><span class="code-mono">#{{ $ac->id_entrega }}</span></td>
                            <td><span class="code-mono">{{ $ac->fecha_hora->format('d/m/Y H:i') }}</span></td>
                            <td><span class="code-mono">{{ $ac->codigo_ord ?? $ac->codigo_rep ?? $ac->codigo_rma }}</span></td>
                            <td><span class="badge badge-success">{{ $ac->tipo_acta }}</span></td>
                            <td>{{ $ac->receptor_nombre }} (<span class="code-mono">{{ $ac->receptor_ci }}</span>)</td>
                            <td style="text-align: right;">
                                <a href="{{ route('preventa.entregas.acta', $ac->id_entrega) }}" class="btn btn-secondary btn-sm">
                                    Imprimir Acta
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" style="text-align: center; padding: 22px; color: var(--text-muted);">Sin actas emitidas aún.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
@endsection

@push('scripts')
<script>
    function mostrarTabEntrega(tab) {
        ['ord', 'rep', 'rma'].forEach(t => {
            document.getElementById(`tabEnt_${t}`).style.display = (t === tab) ? 'block' : 'none';
            document.getElementById(`btnTab_${t}`).className = (t === tab) ? 'btn btn-primary' : 'btn btn-secondary';
        });
    }
</script>
@endpush
