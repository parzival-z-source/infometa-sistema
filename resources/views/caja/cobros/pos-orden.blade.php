@extends('layouts.app')

@section('title', 'POS Cobro ' . $orden->codigo_ord . ' — InfoMeta')
@section('breadcrumb-parent', 'Cobros y Comprobantes')
@section('breadcrumb-current', $orden->codigo_ord)

@section('content')
    <div class="page-header">
        <div class="page-title-group">
            <span class="page-eyebrow">Punto de Venta Bimonetario · CU-07 · CU-08</span>
            <h1 class="page-title">
                Cobro de Orden <span class="code-mono" style="font-size: 26px; color: var(--primary);">{{ $orden->codigo_ord }}</span>
            </h1>
            <p class="page-subtitle">
                Cliente: <strong>{{ $orden->cliente?->nombre_razon_social }}</strong> (CI/NIT: <span class="code-mono">{{ $orden->cliente?->ci_nit }}</span>) ·
                Modalidad: <strong>{{ $orden->tipo_orden }}</strong> ·
                TC en solo lectura: <span class="code-mono">Bs. {{ number_format($tasaUsd, 2) }}</span>
            </p>
        </div>
        <div class="header-actions">
            <a href="{{ route('caja.cobros') }}" class="btn btn-secondary">← Volver a Bandeja</a>

            @if ($orden->estado_financiero === 'Pendiente de Cobro' && $orden->cobrosPagos->isEmpty())
                <button type="button" class="btn btn-danger-outline" onclick="document.getElementById('modalAnularCaja').classList.add('open')">
                    Anular Orden
                </button>
            @elseif (in_array($orden->estado_financiero, ['Anticipo Recibido', 'Pagada'], true) && ! $solicitudReembolsoActiva)
                <button type="button" class="btn btn-secondary" onclick="document.getElementById('modalReembolsoAut').classList.add('open')">
                    Solicitar Reembolso (AUT)
                </button>
            @endif
        </div>
    </div>

    @if ($solicitudReembolsoActiva)
        <div class="banner-warning">
            <strong>Solicitud de reembolso registrada:</strong> Esta orden tiene la autorización <span class="code-mono">{{ $solicitudReembolsoActiva->codigo_aut }}</span> en estado <strong>{{ $solicitudReembolsoActiva->estado }}</strong>.
        </div>
    @endif

    <!-- KPIs de la Orden -->
    <section class="kpi-grid">
        <div class="kpi-card">
            <div class="kpi-info">
                <span class="kpi-label">Total Orden (Inmutable)</span>
                <span class="kpi-value">$us {{ number_format($totalUsd, 2) }}</span>
                <span class="kpi-meta">Bs. {{ number_format(round($totalUsd * $tasaUsd, 2), 2) }}</span>
            </div>
            <div class="kpi-icon blue">TOT</div>
        </div>

        <div class="kpi-card">
            <div class="kpi-info">
                <span class="kpi-label">Abonos Previos</span>
                <span class="kpi-value" style="color: var(--success-text);">$us {{ number_format($abonadoUsd, 2) }}</span>
                <span class="kpi-meta">{{ $orden->cobrosPagos->where('tipo_operacion', '!=', 'Reembolso')->count() }} pagos previos</span>
            </div>
            <div class="kpi-icon green">ABO</div>
        </div>

        <div class="kpi-card">
            <div class="kpi-info">
                <span class="kpi-label">Saldo Exigible Ahora</span>
                <span class="kpi-value" style="color: var(--primary);">Bs. {{ number_format($saldoBs, 2) }}</span>
                <span class="kpi-meta warning">Equivalente: $us {{ number_format($saldoUsd, 2) }}</span>
            </div>
            <div class="kpi-icon amber">SAL</div>
        </div>
    </section>

    <div class="form-grid-2" style="align-items: start;">
        <!-- Detalle de Ítems (Solo lectura) -->
        <section class="card">
            <div class="toolbar">
                <div>
                    <span class="cell-main" style="font-size: 14.5px;">Detalle de Ítems (Solo Lectura)</span>
                    <span class="cell-sub">Caja no puede modificar precios ni descuentos comerciales.</span>
                </div>
                <span class="badge badge-info">{{ $orden->estado_financiero }}</span>
            </div>
            <div class="table-responsive">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>SKU</th>
                            <th>Producto</th>
                            <th>Cant.</th>
                            <th style="text-align: right;">Subtotal</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($orden->detalles as $det)
                            <tr>
                                <td><span class="code-mono">{{ $det->sku }}</span></td>
                                <td><span class="cell-main">{{ $det->producto?->nombre }}</span></td>
                                <td><strong>{{ $det->cantidad }}</strong></td>
                                <td style="text-align: right;"><span class="code-mono">$us {{ number_format((float) $det->subtotal_usd, 2) }}</span></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>

        <!-- Calculadora POS Bimonetaria -->
        @if (in_array($orden->estado_financiero, ['Pendiente de Cobro', 'Anticipo Recibido'], true) && $saldoUsd > 0)
            <section class="card">
                <div class="toolbar">
                    <div>
                        <span class="cell-main" style="font-size: 14.5px;">Calculadora POS Bimonetaria (BOB / USD)</span>
                        <span class="cell-sub">Prohibido recibir USDT en Caja (RN-09).</span>
                    </div>
                </div>

                <form id="formPosCobro" method="POST" action="{{ route('caja.cobros.cobrar-orden', $orden->codigo_ord) }}" class="card-body" style="display: flex; flex-direction: column; gap: 16px;">
                    @csrf

                    <div class="form-group">
                        <label for="tipo_operacion" class="form-label">Modalidad de Cobro *</label>
                        <select id="tipo_operacion" name="tipo_operacion" class="input-control" onchange="recalcularPos()">
                            @if ($orden->estado_financiero === 'Pendiente de Cobro')
                                <option value="Pago Total" @selected(old('tipo_operacion') === 'Pago Total')>
                                    Pago Total (100% — Ejecuta descuento físico SAL-000000)
                                </option>
                                <option value="Anticipo" @selected(old('tipo_operacion') === 'Anticipo')>
                                    Anticipo Parcial (Mantiene stock reservado / Habilita Taller si es Ensamblaje)
                                </option>
                            @else
                                <option value="Cobro de Saldo" selected>
                                    Cobro de Saldo Restante (Liquida 100% — Ejecuta descuento físico SAL-000000)
                                </option>
                            @endif
                        </select>
                    </div>

                    <div class="form-grid-2">
                        <div class="form-group">
                            <label class="form-label">Efectivo BOB (Bs.)</label>
                            <input id="inp_bob" type="number" name="monto_bs_efectivo" step="0.01" min="0" value="{{ old('monto_bs_efectivo', '0.00') }}" class="input-control code-mono" oninput="recalcularPos()" />
                        </div>
                        <div class="form-group">
                            <label class="form-label">Efectivo USD ($us × {{ number_format($tasaUsd, 2) }})</label>
                            <input id="inp_usd" type="number" name="monto_usd_fisico" step="0.01" min="0" value="{{ old('monto_usd_fisico', '0.00') }}" class="input-control code-mono" oninput="recalcularPos()" @disabled(! $tasaHoy) />
                        </div>
                    </div>

                    <div class="form-grid-2">
                        <div class="form-group">
                            <label class="form-label">Pago QR (Bs.)</label>
                            <input id="inp_qr" type="number" name="monto_qr_bs" step="0.01" min="0" value="{{ old('monto_qr_bs', '0.00') }}" class="input-control code-mono" oninput="recalcularPos()" />
                        </div>
                        <div class="form-group">
                            <label class="form-label">Transferencia Bancaria (Bs.)</label>
                            <input id="inp_transf" type="number" name="monto_transferencia_bs" step="0.01" min="0" value="{{ old('monto_transferencia_bs', '0.00') }}" class="input-control code-mono" oninput="recalcularPos()" />
                        </div>
                    </div>

                    <div id="grupoReferencia" class="form-group" style="display: none;">
                        <label for="inp_ref" class="form-label">Referencia Electrónica Obligatoria (QR / Transferencia) *</label>
                        <input id="inp_ref" type="text" name="referencia_electronica" value="{{ old('referencia_electronica') }}" class="input-control code-mono" placeholder="Ej. QR-8941203 / TRF-BNB-5521" />
                    </div>

                    <!-- Resumen en vivo -->
                    <div style="padding: 14px 16px; background: var(--bg-subtle); border: 1px solid var(--border-light); border-radius: var(--radius-md); display: flex; flex-direction: column; gap: 8px;">
                        <div style="display: flex; justify-content: space-between; font-size: 13px;">
                            <span>Total recibido consolidado:</span>
                            <strong id="lblRecibidoBs" class="code-mono">Bs. 0.00</strong>
                        </div>
                        <div style="display: flex; justify-content: space-between; font-size: 13px;">
                            <span id="lblEtiquetaDiferencia">Faltante por cubrir:</span>
                            <strong id="lblValorDiferencia" class="code-mono" style="color: var(--danger-text);">Bs. {{ number_format($saldoBs, 2) }}</strong>
                        </div>
                        <div style="display: flex; justify-content: space-between; font-size: 13px; border-top: 1px dashed var(--border-input); padding-top: 8px;">
                            <span>Cambio a entregar en Bs.:</span>
                            <strong id="lblCambioBs" class="code-mono" style="color: var(--success-text);">Bs. 0.00</strong>
                        </div>
                        <div style="display: flex; justify-content: space-between; font-size: 12.5px; color: var(--text-muted);">
                            <span>Saldo pendiente tras operación:</span>
                            <span id="lblSaldoRestanteUsd" class="code-mono">$us {{ number_format($saldoUsd, 2) }}</span>
                        </div>
                    </div>

                    <div style="display: flex; gap: 10px; justify-content: flex-end;">
                        <button type="button" class="btn btn-secondary btn-sm" onclick="rellenarExactoBob()">Exacto en BOB</button>
                        <button type="button" class="btn btn-secondary btn-sm" onclick="rellenarExactoUsd()" @disabled(! $tasaHoy)>Exacto en USD</button>
                        <button id="btnConfirmarCobro" type="submit" class="btn btn-primary" @disabled(! $tasaHoy)>
                            Confirmar Cobro y Emitir Ticket
                        </button>
                    </div>
                </form>
            </section>
        @endif
    </div>

    <!-- MODAL ANULAR ORDEN SIN PAGOS -->
    <div id="modalAnularCaja" class="modal-backdrop">
        <div class="modal-card">
            <div class="modal-header">
                <div>
                    <h2 class="modal-title">Anular Orden {{ $orden->codigo_ord }}</h2>
                    <p class="cell-sub">Libera stock reservado en transacción ACID (CU-07 flujo 6a).</p>
                </div>
                <button type="button" class="modal-close" onclick="document.getElementById('modalAnularCaja').classList.remove('open')">×</button>
            </div>
            <form method="POST" action="{{ route('caja.cobros.anular-orden', $orden->codigo_ord) }}" style="display: flex; flex-direction: column; gap: 14px;">
                @csrf
                @method('PATCH')
                <div class="form-group">
                    <label class="form-label">Motivo de Anulación *</label>
                    <textarea name="motivo" rows="3" class="input-control" placeholder="Ej. Cliente desistió de la compra en ventanilla de Caja..." required></textarea>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" onclick="document.getElementById('modalAnularCaja').classList.remove('open')">Cancelar</button>
                    <button type="submit" class="btn btn-danger-outline">Confirmar Anulación</button>
                </div>
            </form>
        </div>
    </div>

    <!-- MODAL SOLICITAR REEMBOLSO AUT -->
    <div id="modalReembolsoAut" class="modal-backdrop">
        <div class="modal-card">
            <div class="modal-header">
                <div>
                    <h2 class="modal-title">Solicitar Autorización de Reembolso</h2>
                    <p class="cell-sub">Genera solicitud <span class="code-mono">AUT-000000</span> para {{ $orden->codigo_ord }} (CU-07 flujo 6b).</p>
                </div>
                <button type="button" class="modal-close" onclick="document.getElementById('modalReembolsoAut').classList.remove('open')">×</button>
            </div>
            <form method="POST" action="{{ route('caja.cobros.solicitar-reembolso') }}" style="display: flex; flex-direction: column; gap: 14px;">
                @csrf
                <input type="hidden" name="documento_origen" value="{{ $orden->codigo_ord }}" />
                <div class="form-group">
                    <label class="form-label">Justificación del Reembolso *</label>
                    <textarea name="justificacion_solicitud" rows="3" class="input-control" placeholder="Explica el motivo de la devolución (mínimo 10 caracteres)..." required></textarea>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" onclick="document.getElementById('modalReembolsoAut').classList.remove('open')">Cancelar</button>
                    <button type="submit" class="btn btn-primary">Enviar Solicitud AUT</button>
                </div>
            </form>
        </div>
    </div>
@endsection

@push('scripts')
<script>
    const saldoExigibleUsd = {{ $saldoUsd }};
    const saldoExigibleBs = {{ $saldoBs }};
    const tasaUsdPos = {{ $tasaUsd }};

    function rellenarExactoBob() {
        document.getElementById('inp_bob').value = saldoExigibleBs.toFixed(2);
        document.getElementById('inp_usd').value = '0.00';
        document.getElementById('inp_qr').value = '0.00';
        document.getElementById('inp_transf').value = '0.00';
        recalcularPos();
    }

    function rellenarExactoUsd() {
        document.getElementById('inp_bob').value = '0.00';
        document.getElementById('inp_usd').value = saldoExigibleUsd.toFixed(2);
        document.getElementById('inp_qr').value = '0.00';
        document.getElementById('inp_transf').value = '0.00';
        recalcularPos();
    }

    function recalcularPos() {
        const tipo = document.getElementById('tipo_operacion')?.value || 'Pago Total';
        const bob = Math.max(0, parseFloat(document.getElementById('inp_bob')?.value) || 0);
        const usd = Math.max(0, parseFloat(document.getElementById('inp_usd')?.value) || 0);
        const qr = Math.max(0, parseFloat(document.getElementById('inp_qr')?.value) || 0);
        const transf = Math.max(0, parseFloat(document.getElementById('inp_transf')?.value) || 0);

        const grupoRef = document.getElementById('grupoReferencia');
        const inpRef = document.getElementById('inp_ref');
        if (grupoRef && inpRef) {
            const requiereRef = (qr > 0 || transf > 0);
            grupoRef.style.display = requiereRef ? 'flex' : 'none';
            inpRef.required = requiereRef;
        }

        const recibidoBs = bob + (usd * tasaUsdPos) + qr + transf;
        document.getElementById('lblRecibidoBs').textContent = `Bs. ${recibidoBs.toFixed(2)}`;

        const etqDif = document.getElementById('lblEtiquetaDiferencia');
        const valDif = document.getElementById('lblValorDiferencia');
        const lblCambio = document.getElementById('lblCambioBs');
        const lblSaldoRest = document.getElementById('lblSaldoRestanteUsd');

        if (tipo === 'Anticipo') {
            const restanteBs = Math.max(0, saldoExigibleBs - recibidoBs);
            const restanteUsd = tasaUsdPos > 0 ? Math.max(0, saldoExigibleUsd - (recibidoBs / tasaUsdPos)) : 0;
            etqDif.textContent = 'Saldo que quedará pendiente (Bs.):';
            valDif.textContent = `Bs. ${restanteBs.toFixed(2)}`;
            valDif.style.color = 'var(--warning-accent)';
            lblCambio.textContent = 'Bs. 0.00';
            lblSaldoRest.textContent = `$us ${restanteUsd.toFixed(2)}`;
        } else {
            const faltante = saldoExigibleBs - recibidoBs;
            if (faltante > 0.05) {
                etqDif.textContent = 'Monto faltante para liquidar:';
                valDif.textContent = `Bs. ${faltante.toFixed(2)}`;
                valDif.style.color = 'var(--danger-text)';
                lblCambio.textContent = 'Bs. 0.00';
                lblSaldoRest.textContent = `$us ${saldoExigibleUsd.toFixed(2)}`;
            } else {
                const cambio = Math.max(0, recibidoBs - saldoExigibleBs);
                etqDif.textContent = 'Estado de cobertura:';
                valDif.textContent = 'Cubierto al 100%';
                valDif.style.color = 'var(--success-text)';
                lblCambio.textContent = `Bs. ${cambio.toFixed(2)}`;
                lblSaldoRest.textContent = '$us 0.00 (Pagada)';
            }
        }
    }

    recalcularPos();
</script>
@endpush
