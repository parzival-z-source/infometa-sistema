@extends('layouts.app')

@section('title', 'Cobros y Comprobantes (CU-07) — InfoMeta')
@section('breadcrumb-parent', 'Panel de Caja')
@section('breadcrumb-current', 'Cobros y Comprobantes')

@section('content')
    @php
        $tasaUsd = $tasaVigente ? (float) $tasaVigente->tasa_usd : 0.0;
    @endphp

    <div class="page-header">
        <div class="page-title-group">
            <span class="page-eyebrow">Punto de Venta y Liquidación ACID · CU-07 · CU-08</span>
            <h1 class="page-title">Bandeja de Cobros y Comprobantes</h1>
            <p class="page-subtitle">
                Turno activo <span class="code-mono">#{{ $turnoAbierto->id_sesion }}</span> ·
                Tasa USD en solo lectura: <span class="code-mono">Bs. {{ number_format($tasaUsd, 2) }}</span> (Prohibido USDT — RN-09).
            </p>
        </div>
        <div class="header-actions">
            <a href="{{ route('caja.arqueo') }}" class="btn btn-secondary">Ir a Arqueo Diario</a>
        </div>
    </div>

    @if (! $tasaHoy)
        <div class="banner-warning">
            <strong>Tasa USD diaria no configurada (CU-14 flujo 4a):</strong> Contacta al Administrador para fijar la tasa de hoy antes de procesar cobros en USD o sobre órdenes en dólares.
        </div>
    @endif

    <!-- Reembolsos Autorizados Pendientes (CU-07 flujo 6c) -->
    @if ($reembolsosAutorizados->isNotEmpty())
        <section class="card" style="border-color: var(--warning-border);">
            <div class="toolbar" style="background: var(--warning-bg);">
                <div>
                    <span class="cell-main" style="font-size: 15px; color: var(--warning-text);">Reembolsos Autorizados Pendientes de Ejecución</span>
                    <span class="cell-sub" style="color: var(--warning-text);">Autorizaciones AUT en estado «Aprobada Pendiente» listas para desembolso único.</span>
                </div>
                <span class="badge badge-warning">{{ $reembolsosAutorizados->count() }} pendientes</span>
            </div>
            <div class="table-responsive">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Código AUT</th>
                            <th>Doc. Origen</th>
                            <th>Justificación / Decisión Admin</th>
                            <th style="text-align: right;">Acción</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($reembolsosAutorizados as $aut)
                            <tr>
                                <td><span class="code-mono">{{ $aut->codigo_aut }}</span></td>
                                <td><span class="code-mono">{{ $aut->documento_origen }}</span></td>
                                <td>
                                    <span class="cell-main">{{ $aut->justificacion_solicitud }}</span>
                                    @if ($aut->justificacion_decision)
                                        <span class="cell-sub">Admin: {{ $aut->justificacion_decision }}</span>
                                    @endif
                                </td>
                                <td style="text-align: right;">
                                    <button
                                        type="button"
                                        class="btn btn-primary btn-sm"
                                        onclick="abrirModalReembolso('{{ $aut->codigo_aut }}', '{{ $aut->documento_origen }}')"
                                    >
                                        Ejecutar Reembolso Autorizado
                                    </button>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>
    @endif

    <!-- Órdenes Maestras listas para cobrar -->
    <section class="card">
        <form method="GET" action="{{ route('caja.cobros') }}" class="toolbar">
            <div>
                <span class="cell-main" style="font-size: 15px;">Órdenes Comerciales por Cobrar (ORD)</span>
                <span class="cell-sub">Ventas directas y ensamblajes con saldo pendiente.</span>
            </div>
            <div class="toolbar-filters">
                <input
                    type="text"
                    name="buscar"
                    value="{{ request('buscar') }}"
                    class="input-control"
                    style="width: 260px;"
                    placeholder="Buscar ORD, cliente o CI/NIT..."
                />
                <button type="submit" class="btn btn-secondary">Buscar</button>
            </div>
        </form>

        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Código ORD</th>
                        <th>Cliente</th>
                        <th>Modalidad</th>
                        <th>Total USD</th>
                        <th>Saldo Exigible</th>
                        <th>Estado Financiero</th>
                        <th style="text-align: right;">Acción</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($ordenesPendientes as $ord)
                        @php
                            $saldoBs = round((float) $ord->saldo_pendiente_usd * $tasaUsd, 2);
                        @endphp
                        <tr>
                            <td><span class="code-mono">{{ $ord->codigo_ord }}</span></td>
                            <td>
                                <span class="cell-main">{{ $ord->cliente?->nombre_razon_social }}</span>
                                <span class="cell-sub">CI/NIT: {{ $ord->cliente?->ci_nit }}</span>
                            </td>
                            <td>
                                <span class="badge {{ $ord->tipo_orden === 'Ensamblaje' ? 'badge-info' : 'badge-neutral' }}">
                                    {{ $ord->tipo_orden }}
                                </span>
                            </td>
                            <td><span class="code-mono">$us {{ number_format((float) $ord->total_usd, 2) }}</span></td>
                            <td>
                                <span class="cell-main">$us {{ number_format((float) $ord->saldo_pendiente_usd, 2) }}</span>
                                <span class="cell-sub">Bs. {{ number_format($saldoBs, 2) }}</span>
                            </td>
                            <td>
                                <span class="badge {{ $ord->estado_financiero === 'Anticipo Recibido' ? 'badge-info' : 'badge-warning' }}">
                                    {{ $ord->estado_financiero }}
                                </span>
                            </td>
                            <td style="text-align: right;">
                                <a href="{{ route('caja.cobros.pos-orden', $ord->codigo_ord) }}" class="btn btn-primary btn-sm">
                                    Abrir POS Cobro
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" style="text-align: center; padding: 24px; color: var(--text-muted);">
                                No existen órdenes comerciales pendientes de cobro en este momento.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <!-- Reparaciones listas para cobrar -->
    @if ($reparacionesPendientes->isNotEmpty())
        <section class="card">
            <div class="toolbar">
                <div>
                    <span class="cell-main" style="font-size: 15px;">Reparaciones de Taller Listas para Cobro (REP)</span>
                    <span class="cell-sub">Equipos en estado Lista para Entrega o Preparada para Devolución con saldo pendiente.</span>
                </div>
            </div>
            <div class="table-responsive">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Código REP</th>
                            <th>Cliente</th>
                            <th>Equipo</th>
                            <th>Saldo Bs.</th>
                            <th>Estado Técnico</th>
                            <th style="text-align: right;">Acción</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($reparacionesPendientes as $rep)
                            <tr>
                                <td><span class="code-mono">{{ $rep->codigo_rep }}</span></td>
                                <td><span class="cell-main">{{ $rep->cliente?->nombre_razon_social }}</span></td>
                                <td>{{ $rep->equipo_descripcion }}</td>
                                <td><span class="code-mono">Bs. {{ number_format($rep->resumen_fin['saldo_bs'], 2) }}</span></td>
                                <td><span class="badge badge-info">{{ $rep->estado_tecnico }}</span></td>
                                <td style="text-align: right;">
                                    <a href="{{ route('caja.cobros.pos-rep', $rep->codigo_rep) }}" class="btn btn-primary btn-sm">
                                        Abrir POS Cobro
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>
    @endif

    <!-- Historial de cobros del turno actual -->
    <section class="card">
        <div class="toolbar">
            <div>
                <span class="cell-main" style="font-size: 15px;">Movimientos Registrados en este Turno</span>
                <span class="cell-sub">Cobros y reembolsos procesados durante la sesión #{{ $turnoAbierto->id_sesion }}.</span>
            </div>
            <span class="badge badge-neutral">{{ $movimientosTurno->count() }} movimientos</span>
        </div>

        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Recibo</th>
                        <th>Hora</th>
                        <th>Documento</th>
                        <th>Operación</th>
                        <th>Consolidado Bs.</th>
                        <th>Salida SAL</th>
                        <th style="text-align: right;">Ticket 80 mm</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($movimientosTurno as $mov)
                        @php
                            $sal = $mov->salidasComerciales->first();
                            $docRef = $mov->codigo_ord ?? $mov->codigo_rep ?? $mov->codigo_rma ?? $mov->codigo_aut;
                        @endphp
                        <tr>
                            <td><span class="code-mono">#{{ $mov->id_cobro }}</span></td>
                            <td><span class="code-mono">{{ $mov->fecha_hora->format('H:i') }}</span></td>
                            <td><span class="code-mono">{{ $docRef }}</span></td>
                            <td>
                                <span class="badge {{ $mov->tipo_operacion === 'Reembolso' ? 'badge-danger' : ($mov->tipo_operacion === 'Anticipo' ? 'badge-info' : 'badge-success') }}">
                                    {{ $mov->tipo_operacion }}
                                </span>
                            </td>
                            <td>
                                <span class="code-mono" style="color: {{ $mov->tipo_operacion === 'Reembolso' ? 'var(--danger-text)' : 'var(--text-primary)' }};">
                                    {{ $mov->tipo_operacion === 'Reembolso' ? '-' : '' }}Bs. {{ number_format((float) $mov->total_consolidado_bs, 2) }}
                                </span>
                            </td>
                            <td>
                                @if ($sal)
                                    <span class="badge badge-success code-mono">{{ $sal->codigo_sal }}</span>
                                @else
                                    <span class="cell-sub">—</span>
                                @endif
                            </td>
                            <td style="text-align: right;">
                                <a href="{{ route('caja.comprobantes.show', $mov->id_cobro) }}" class="btn btn-secondary btn-sm">
                                    Ver / Imprimir Ticket
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" style="text-align: center; padding: 24px; color: var(--text-muted);">
                                Aún no se registraron cobros en este turno.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <!-- MODAL EJECUTAR REEMBOLSO AUTORIZADO -->
    <div id="modalEjecutarReembolso" class="modal-backdrop">
        <div class="modal-card">
            <div class="modal-header">
                <div>
                    <h2 class="modal-title">Ejecutar Reembolso <span id="reem_codigo_aut" class="code-mono"></span></h2>
                    <p id="reem_sub" class="cell-sub"></p>
                </div>
                <button type="button" class="modal-close" onclick="cerrarModalReembolso()">×</button>
            </div>

            <form id="formEjecutarReembolso" method="POST" action="" style="display: flex; flex-direction: column; gap: 14px;">
                @csrf
                <div class="form-grid-2">
                    <div class="form-group">
                        <label class="form-label">Efectivo BOB devuelto (Bs.)</label>
                        <input type="number" name="monto_bs_efectivo" step="0.01" min="0" value="0.00" class="input-control code-mono" />
                    </div>
                    <div class="form-group">
                        <label class="form-label">Efectivo USD devuelto ($us)</label>
                        <input type="number" name="monto_usd_fisico" step="0.01" min="0" value="0.00" class="input-control code-mono" @disabled(! $tasaHoy) />
                    </div>
                </div>
                <div class="form-grid-2">
                    <div class="form-group">
                        <label class="form-label">QR Bs. devuelto</label>
                        <input type="number" name="monto_qr_bs" step="0.01" min="0" value="0.00" class="input-control code-mono" />
                    </div>
                    <div class="form-group">
                        <label class="form-label">Transferencia Bs. devuelta</label>
                        <input type="number" name="monto_transferencia_bs" step="0.01" min="0" value="0.00" class="input-control code-mono" />
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label">Referencia Electrónica (obligatoria si usa QR/Transferencia)</label>
                    <input type="text" name="referencia_electronica" class="input-control code-mono" placeholder="Nro. comprobante bancario" />
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" onclick="cerrarModalReembolso()">Cancelar</button>
                    <button type="submit" class="btn btn-primary">Confirmar Desembolso</button>
                </div>
            </form>
        </div>
    </div>
@endsection

@push('scripts')
<script>
    const baseReembolsoUrl = "{{ url('/caja/cobros/reembolsos') }}";

    function abrirModalReembolso(codigoAut, docOrigen) {
        document.getElementById('reem_codigo_aut').textContent = codigoAut;
        document.getElementById('reem_sub').textContent = `Documento origen: ${docOrigen} (Uso único)`;
        document.getElementById('formEjecutarReembolso').action = `${baseReembolsoUrl}/${encodeURIComponent(codigoAut)}/ejecutar`;
        document.getElementById('modalEjecutarReembolso').classList.add('open');
    }

    function cerrarModalReembolso() {
        document.getElementById('modalEjecutarReembolso').classList.remove('open');
    }
</script>
@endpush
