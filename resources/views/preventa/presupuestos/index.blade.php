@extends('layouts.app')

@section('title', 'Autorización de Presupuestos REP (CU-22) — InfoMeta')
@section('breadcrumb-parent', 'Panel de Preventa')
@section('breadcrumb-current', 'Presupuestos REP')

@section('content')
    <div class="page-header">
        <div class="page-title-group">
            <span class="page-eyebrow">Aprobación de Cliente y Reserva Única ACID · CU-22 · RN-13 · RF-13</span>
            <h1 class="page-title">Presupuestos de Reparación (REP)</h1>
            <p class="page-subtitle">
                Registra la decisión del cliente sobre presupuestos v1 o ampliaciones v2. Al aprobar se reservan automáticamente los repuestos en inventario.
            </p>
        </div>
    </div>

    <div class="banner-info">
        <strong>Reserva única de repuestos (RF-13):</strong> Los repuestos cotizados por Taller se reservan en <span class="code-mono">stock_reservado</span> una sola vez bajo bloqueo ACID en el instante en que registras la aprobación aquí. Si el cliente rechaza, no se compromete inventario.
    </div>

    <!-- Bandeja de Pendientes de Autorización -->
    <section class="card">
        <div class="toolbar">
            <div>
                <span class="cell-main" style="font-size: 15px;">Presupuestos Pendientes de Autorización del Cliente</span>
                <span class="cell-sub">Comunica el importe al cliente y registra su aprobación o rechazo.</span>
            </div>
            <span class="badge badge-warning">{{ $pendientes->count() }} pendientes</span>
        </div>

        <div class="card-body" style="display: flex; flex-direction: column; gap: 18px;">
            @forelse ($pendientes as $pres)
                @php
                    $rep = $pres->reparacion;
                    $versionesPrevias = $rep
                        ? $rep->presupuestos->where('id_presupuesto', '<', $pres->id_presupuesto)
                        : collect();
                @endphp
                <div style="border: 1px solid var(--border-light); border-radius: var(--radius-lg); padding: 18px 20px; display: flex; flex-direction: column; gap: 14px;">
                    <div style="display: flex; justify-content: space-between; align-items: flex-start; gap: 12px; flex-wrap: wrap;">
                        <div>
                            <div style="display: flex; align-items: center; gap: 8px;">
                                <span class="code-mono" style="font-size: 16px; color: var(--primary);">{{ $pres->codigo_rep }}</span>
                                <span class="badge badge-info">Versión {{ $pres->version }}</span>
                                <span class="badge badge-warning">Pendiente de Autorización</span>
                            </div>
                            <span class="cell-main" style="margin-top: 4px;">
                                Cliente: {{ $rep?->cliente?->nombre_razon_social }} (Tel: {{ $rep?->cliente?->telefono ?? '—' }})
                            </span>
                            <span class="cell-sub">
                                Equipo: {{ $rep?->equipo_descripcion }} · Técnico: {{ $rep?->tecnico?->nombre_completo ?? 'Taller' }}
                            </span>
                        </div>

                        <div style="text-align: right;">
                            <span class="cell-sub">Total Presupuestado ({{ $pres->version }})</span>
                            <span class="code-mono" style="font-size: 20px; color: var(--text-primary);">Bs. {{ number_format((float) $pres->total_bs, 2) }}</span>
                            <span class="cell-sub">
                                Mano de obra: Bs. {{ number_format((float) $pres->costo_mano_obra_bs, 2) }} ·
                                Repuestos: Bs. {{ number_format((float) $pres->costo_repuestos_bs, 2) }}
                            </span>
                        </div>
                    </div>

                    @if ($rep?->diagnostico)
                        <div style="padding: 10px 14px; background: var(--bg-subtle); border-radius: var(--radius-md); font-size: 13px;">
                            <strong>Informe de Diagnóstico Técnico:</strong> {{ $rep->diagnostico }}
                        </div>
                    @endif

                    @if ($pres->detallesRepuestos->isNotEmpty())
                        <div class="table-responsive">
                            <table class="data-table">
                                <thead>
                                    <tr>
                                        <th>SKU Repuesto</th>
                                        <th>Componente</th>
                                        <th>Cant.</th>
                                        <th>Precio Unit. Bs.</th>
                                        <th>Stock Disp. Actual</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($pres->detallesRepuestos as $det)
                                        @php
                                            $disp = (int) ($det->producto?->stock_disponible ?? 0);
                                        @endphp
                                        <tr>
                                            <td><span class="code-mono">{{ $det->sku }}</span></td>
                                            <td>{{ $det->producto?->nombre }}</td>
                                            <td><strong>{{ $det->cantidad }}</strong></td>
                                            <td><span class="code-mono">Bs. {{ number_format((float) $det->precio_unitario_bs, 2) }}</span></td>
                                            <td>
                                                <span class="badge {{ $disp >= $det->cantidad ? 'badge-success' : 'badge-danger' }}">
                                                    Disp: {{ $disp }}
                                                </span>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif

                    @if ($versionesPrevias->isNotEmpty())
                        <div style="font-size: 12px; color: var(--text-muted);">
                            <strong>Historial previo en esta REP:</strong>
                            @foreach ($versionesPrevias as $vp)
                                <span class="badge badge-neutral" style="margin-left: 4px;">
                                    {{ $vp->version }}: Bs. {{ number_format((float) $vp->total_bs, 2) }} ({{ $vp->estado }})
                                </span>
                            @endforeach
                        </div>
                    @endif

                    <div style="display: flex; justify-content: space-between; align-items: center; gap: 12px; flex-wrap: wrap; border-top: 1px solid var(--border-row); padding-top: 12px;">
                        <form method="POST" action="{{ route('preventa.presupuestos.aprobar', $pres->id_presupuesto) }}" style="display: flex; gap: 8px; align-items: center; flex: 1; min-width: 280px;">
                            @csrf
                            <input
                                type="text"
                                name="observacion_cliente"
                                class="input-control"
                                placeholder="Observación opcional de aprobación (ej. aprobado vía llamada)..."
                            />
                            <button type="submit" class="btn btn-primary" style="white-space: nowrap;">
                                Registrar Aprobación
                            </button>
                        </form>

                        <button
                            type="button"
                            class="btn btn-danger-outline"
                            onclick="abrirModalRechazoPresupuesto({{ $pres->id_presupuesto }}, '{{ $pres->codigo_rep }}', '{{ $pres->version }}')"
                        >
                            Registrar Rechazo
                        </button>
                    </div>
                </div>
            @empty
                <div style="text-align: center; padding: 26px; color: var(--text-muted);">
                    No existen presupuestos pendientes de autorización en este momento.
                </div>
            @endforelse
        </div>
    </section>

    <!-- Historial de Decisiones -->
    <section class="card">
        <div class="toolbar">
            <span class="cell-main" style="font-size: 15px;">Últimas Decisiones Registradas</span>
        </div>
        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Código REP / Versión</th>
                        <th>Cliente</th>
                        <th>Total Bs.</th>
                        <th>Decisión</th>
                        <th>Observación del Cliente</th>
                        <th>Fecha Decisión</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($historialDecisiones as $h)
                        <tr>
                            <td>
                                <span class="code-mono">{{ $h->codigo_rep }}</span>
                                <span class="badge badge-neutral" style="margin-left: 4px;">{{ $h->version }}</span>
                            </td>
                            <td>{{ $h->reparacion?->cliente?->nombre_razon_social }}</td>
                            <td><span class="code-mono">Bs. {{ number_format((float) $h->total_bs, 2) }}</span></td>
                            <td>
                                <span class="badge {{ $h->estado === 'Aprobado' ? 'badge-success' : 'badge-danger' }}">
                                    {{ $h->estado }}
                                </span>
                            </td>
                            <td>{{ $h->observacion_cliente ?? '—' }}</td>
                            <td><span class="code-mono">{{ $h->fecha_decision?->format('d/m/Y H:i') }}</span></td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" style="text-align: center; padding: 22px; color: var(--text-muted);">Sin decisiones previas.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <!-- MODAL REGISTRAR RECHAZO -->
    <div id="modalRechazarPres" class="modal-backdrop">
        <div class="modal-card">
            <div class="modal-header">
                <div>
                    <h2 class="modal-title">Registrar Rechazo (<span id="rec_label" class="code-mono"></span>)</h2>
                    <p class="cell-sub">No se reservarán repuestos y la orden volverá al Técnico para devolución.</p>
                </div>
                <button type="button" class="modal-close" onclick="document.getElementById('modalRechazarPres').classList.remove('open')">×</button>
            </div>
            <form id="formRechazarPres" method="POST" action="" style="display: flex; flex-direction: column; gap: 14px;">
                @csrf
                <div class="form-group">
                    <label class="form-label">Motivo / Observación del Cliente *</label>
                    <textarea name="observacion_cliente" rows="3" class="input-control" placeholder="Ej. Cliente indica que el costo supera su presupuesto actual y solicita devolución del equipo..." required></textarea>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" onclick="document.getElementById('modalRechazarPres').classList.remove('open')">Cancelar</button>
                    <button type="submit" class="btn btn-danger-outline">Confirmar Rechazo</button>
                </div>
            </form>
        </div>
    </div>
@endsection

@push('scripts')
<script>
    const basePresUrl = "{{ url('/preventa/presupuestos') }}";
    function abrirModalRechazoPresupuesto(idPres, codRep, version) {
        document.getElementById('rec_label').textContent = `${codRep} · ${version}`;
        document.getElementById('formRechazarPres').action = `${basePresUrl}/${idPres}/rechazar`;
        document.getElementById('modalRechazarPres').classList.add('open');
    }
</script>
@endpush
