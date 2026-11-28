@extends('layouts.app')

@section('title', 'POS Reparación ' . $reparacion->codigo_rep . ' — InfoMeta')
@section('breadcrumb-parent', 'Cobros y Comprobantes')
@section('breadcrumb-current', $reparacion->codigo_rep)

@section('content')
    @php
        $saldoBs = $resumenFin['saldo_bs'];
    @endphp

    <div class="page-header">
        <div class="page-title-group">
            <span class="page-eyebrow">Punto de Venta Servicio Técnico · CU-07 · CU-08</span>
            <h1 class="page-title">
                Cobro de Reparación <span class="code-mono" style="font-size: 26px; color: var(--primary);">{{ $reparacion->codigo_rep }}</span>
            </h1>
            <p class="page-subtitle">
                Cliente: <strong>{{ $reparacion->cliente?->nombre_razon_social }}</strong> ·
                Equipo: {{ $reparacion->equipo_descripcion }} ·
                TC USD en solo lectura: <span class="code-mono">Bs. {{ number_format($tasaUsd, 2) }}</span>
            </p>
        </div>
        <div class="header-actions">
            <a href="{{ route('caja.cobros') }}" class="btn btn-secondary">← Volver a Bandeja</a>
            @if (in_array($reparacion->estado_financiero, ['Anticipo Recibido', 'Pagada'], true) && ! $solicitudReembolsoActiva)
                <button type="button" class="btn btn-secondary" onclick="document.getElementById('modalReembolsoRep').classList.add('open')">
                    Solicitar Reembolso (AUT)
                </button>
            @endif
        </div>
    </div>

    <section class="kpi-grid">
        <div class="kpi-card">
            <div class="kpi-info">
                <span class="kpi-label">Presupuesto Aprobado</span>
                <span class="kpi-value">Bs. {{ number_format($resumenFin['total_bs'], 2) }}</span>
                <span class="kpi-meta">Versión {{ $resumenFin['presupuesto']?->version ?? '—' }}</span>
            </div>
            <div class="kpi-icon blue">PRE</div>
        </div>

        <div class="kpi-card">
            <div class="kpi-info">
                <span class="kpi-label">Abonos Previos</span>
                <span class="kpi-value" style="color: var(--success-text);">Bs. {{ number_format($resumenFin['abonado_bs'], 2) }}</span>
                <span class="kpi-meta">Estado técnico: {{ $reparacion->estado_tecnico }}</span>
            </div>
            <div class="kpi-icon green">ABO</div>
        </div>

        <div class="kpi-card">
            <div class="kpi-info">
                <span class="kpi-label">Saldo Exigible en Bs.</span>
                <span class="kpi-value" style="color: var(--primary);">Bs. {{ number_format($saldoBs, 2) }}</span>
                <span class="kpi-meta warning">Liquidación genera SAL-000000</span>
            </div>
            <div class="kpi-icon amber">SAL</div>
        </div>
    </section>

    @if ($saldoBs > 0)
        <section class="card">
            <div class="toolbar">
                <span class="cell-main" style="font-size: 15px;">Registrar Cobro de Servicio Técnico</span>
            </div>
            <form method="POST" action="{{ route('caja.cobros.cobrar-rep', $reparacion->codigo_rep) }}" class="card-body" style="display: flex; flex-direction: column; gap: 16px;">
                @csrf
                <div class="form-group">
                    <label class="form-label">Modalidad de Cobro *</label>
                    <select id="rep_tipo_op" name="tipo_operacion" class="input-control" onchange="recalcularPosRep()">
                        @if ($reparacion->estado_financiero === 'Pendiente de Cobro')
                            <option value="Pago Total">Pago Total (100%)</option>
                            <option value="Anticipo">Anticipo Parcial</option>
                        @else
                            <option value="Cobro de Saldo">Cobro de Saldo Restante</option>
                        @endif
                    </select>
                </div>

                <div class="form-grid-2">
                    <div class="form-group">
                        <label class="form-label">Efectivo BOB (Bs.)</label>
                        <input id="rep_bob" type="number" name="monto_bs_efectivo" step="0.01" min="0" value="{{ number_format($saldoBs, 2, '.', '') }}" class="input-control code-mono" oninput="recalcularPosRep()" />
                    </div>
                    <div class="form-group">
                        <label class="form-label">Efectivo USD ($us)</label>
                        <input id="rep_usd" type="number" name="monto_usd_fisico" step="0.01" min="0" value="0.00" class="input-control code-mono" oninput="recalcularPosRep()" @disabled(! $tasaHoy) />
                    </div>
                </div>

                <div class="form-grid-2">
                    <div class="form-group">
                        <label class="form-label">Pago QR (Bs.)</label>
                        <input id="rep_qr" type="number" name="monto_qr_bs" step="0.01" min="0" value="0.00" class="input-control code-mono" oninput="recalcularPosRep()" />
                    </div>
                    <div class="form-group">
                        <label class="form-label">Transferencia Bancaria (Bs.)</label>
                        <input id="rep_transf" type="number" name="monto_transferencia_bs" step="0.01" min="0" value="0.00" class="input-control code-mono" oninput="recalcularPosRep()" />
                    </div>
                </div>

                <div id="rep_grupo_ref" class="form-group" style="display: none;">
                    <label class="form-label">Referencia Electrónica Obligatoria *</label>
                    <input id="rep_ref" type="text" name="referencia_electronica" class="input-control code-mono" placeholder="Nro. comprobante QR / Transferencia" />
                </div>

                <div style="padding: 12px 16px; background: var(--bg-subtle); border-radius: var(--radius-md); display: flex; justify-content: space-between;">
                    <span>Total Recibido: <strong id="rep_lbl_recibido" class="code-mono">Bs. 0.00</strong></span>
                    <span>Cambio a Entregar: <strong id="rep_lbl_cambio" class="code-mono" style="color: var(--success-text);">Bs. 0.00</strong></span>
                </div>

                <div style="display: flex; justify-content: flex-end;">
                    <button type="submit" class="btn btn-primary">Confirmar Cobro y Emitir Ticket</button>
                </div>
            </form>
        </section>
    @endif

    <!-- MODAL REEMBOLSO AUT -->
    <div id="modalReembolsoRep" class="modal-backdrop">
        <div class="modal-card">
            <div class="modal-header">
                <h2 class="modal-title">Solicitar Reembolso ({{ $reparacion->codigo_rep }})</h2>
                <button type="button" class="modal-close" onclick="document.getElementById('modalReembolsoRep').classList.remove('open')">×</button>
            </div>
            <form method="POST" action="{{ route('caja.cobros.solicitar-reembolso') }}" style="display: flex; flex-direction: column; gap: 14px;">
                @csrf
                <input type="hidden" name="documento_origen" value="{{ $reparacion->codigo_rep }}" />
                <div class="form-group">
                    <label class="form-label">Justificación *</label>
                    <textarea name="justificacion_solicitud" rows="3" class="input-control" required></textarea>
                </div>
                <div class="modal-footer">
                    <button type="submit" class="btn btn-primary">Enviar Solicitud AUT</button>
                </div>
            </form>
        </div>
    </div>
@endsection

@push('scripts')
<script>
    const saldoRepBs = {{ $saldoBs }};
    const tasaUsdRep = {{ $tasaUsd }};

    function recalcularPosRep() {
        const bob = parseFloat(document.getElementById('rep_bob')?.value) || 0;
        const usd = parseFloat(document.getElementById('rep_usd')?.value) || 0;
        const qr = parseFloat(document.getElementById('rep_qr')?.value) || 0;
        const tr = parseFloat(document.getElementById('rep_transf')?.value) || 0;
        const reqRef = qr > 0 || tr > 0;
        document.getElementById('rep_grupo_ref').style.display = reqRef ? 'flex' : 'none';
        document.getElementById('rep_ref').required = reqRef;

        const rec = bob + (usd * tasaUsdRep) + qr + tr;
        const cambio = Math.max(0, rec - saldoRepBs);
        document.getElementById('rep_lbl_recibido').textContent = `Bs. ${rec.toFixed(2)}`;
        document.getElementById('rep_lbl_cambio').textContent = `Bs. ${cambio.toFixed(2)}`;
    }
    recalcularPosRep();
</script>
@endpush
