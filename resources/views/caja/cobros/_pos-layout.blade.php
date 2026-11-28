@php
    $posTipoDefault = $pos['estado_financiero'] === 'Anticipo Recibido' ? 'Cobro de Saldo' : old('tipo_operacion', 'Pago Total');
    $tasaUsdFmt = number_format($pos['tasa_usd'], 2, ',', '.');
@endphp

<style>
    .pos-page {
        display: flex;
        flex-direction: column;
        gap: 20px;
    }

    .pos-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 16px;
        flex-wrap: wrap;
    }

    .pos-title {
        font-size: 28px;
        font-weight: 700;
        color: #172B38;
        line-height: 1.2;
        letter-spacing: -0.02em;
    }

    .pos-subtitle {
        font-size: 14px;
        color: #6C7C88;
        margin-top: 4px;
    }

    .pos-loc-pill {
        background-color: #FFFFFF;
        border: 1px solid #E2E8ED;
        border-radius: 8px;
        padding: 10px 14px;
        display: inline-flex;
        align-items: center;
        gap: 8px;
        font-size: 13px;
        font-weight: 500;
        color: #172B38;
    }

    /* Grid 2 columnas */
    .pos-grid {
        display: grid;
        grid-template-columns: minmax(0, 1.25fr) minmax(440px, 1fr);
        gap: 24px;
        align-items: start;
    }

    .pos-card {
        background-color: #FFFFFF;
        border: 1px solid #E2E8ED;
        border-radius: 12px;
        padding: 24px;
        display: flex;
        flex-direction: column;
        gap: 18px;
        box-shadow: var(--shadow-card);
    }

    .pos-card-head {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        flex-wrap: wrap;
    }

    .pos-code-pill {
        padding: 5px 14px;
        border-radius: 15px;
        background-color: rgba(189, 211, 222, 0.52);
        color: #68849A;
        font-family: var(--font-mono);
        font-size: 15px;
        font-weight: 600;
    }

    .pos-client-box {
        background-color: #F8FAFB;
        border-radius: 8px;
        padding: 14px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        flex-wrap: wrap;
    }

    /* Tabla productos */
    .pos-table {
        width: 100%;
        border-collapse: collapse;
    }

    .pos-table thead tr {
        border-bottom: 1px solid #E2E8ED;
    }

    .pos-table th {
        padding: 8px 10px 10px 0;
        font-size: 10px;
        font-weight: 700;
        color: #6C7C88;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        text-align: left;
        white-space: nowrap;
    }

    .pos-table td {
        padding: 12px 10px 12px 0;
        border-bottom: 1px solid #F1F5F9;
        vertical-align: middle;
    }

    .pos-table tbody tr:last-child td {
        border-bottom: none;
    }

    .pos-thumb {
        width: 54px;
        height: 58px;
        border-radius: 6px;
        background-color: #F1F5F9;
        border: 1px solid #E2E8ED;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        gap: 2px;
        color: #475569;
        flex-shrink: 0;
    }

    .pos-divider {
        height: 1px;
        background-color: #E2E8ED;
    }

    .pos-banner-blue {
        background-color: #658BF2;
        border-radius: 8px;
        padding: 12px 14px;
        color: #FFFFFF;
        font-size: 12px;
        display: flex;
        align-items: center;
        gap: 10px;
        line-height: 1.4;
        flex: 1;
        min-width: 220px;
    }

    /* Columna derecha: POS */
    .pos-total-hero {
        background-color: #658BF2;
        border-radius: 8px;
        padding: 16px 20px;
        color: #FFFFFF;
        display: flex;
        flex-direction: column;
        gap: 8px;
    }

    .pos-tc-bar {
        background-color: #F8FAFB;
        border: 1px solid #E2E8ED;
        border-radius: 8px;
        padding: 12px 14px;
        font-size: 12px;
        font-weight: 600;
        color: #172B38;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
    }

    .pos-op-radios {
        display: grid;
        grid-template-columns: repeat(3, 1fr);
        gap: 8px;
    }

    .pos-op-radio {
        padding: 9px 10px;
        border-radius: 8px;
        border: 1px solid #E2E8ED;
        background-color: #FFFFFF;
        color: #475569;
        font-size: 12px;
        font-weight: 600;
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 6px;
        cursor: pointer;
        text-align: center;
        transition: all 0.15s ease;
    }

    .pos-op-radio.active {
        background-color: #EFF6FF;
        border-color: #1A3459;
        color: #1A3459;
    }

    .pos-op-radio.disabled {
        opacity: 0.45;
        cursor: not-allowed;
        pointer-events: none;
    }

    .pos-methods-grid {
        display: grid;
        grid-template-columns: repeat(3, 1fr);
        gap: 10px;
    }

    .pos-method-btn {
        padding: 12px 10px;
        border-radius: 8px;
        border: 1px solid #E2E8ED;
        background-color: #FFFFFF;
        color: #172B38;
        font-family: var(--font-sans);
        font-size: 12px;
        font-weight: 600;
        display: flex;
        flex-direction: column;
        align-items: center;
        gap: 6px;
        cursor: pointer;
        transition: all 0.15s ease;
    }

    .pos-method-btn.active {
        background-color: #658BF2;
        border: 1.5px solid #1A3459;
        color: #FFFFFF;
    }

    .pos-method-kbd {
        padding: 2px 6px;
        border-radius: 4px;
        background-color: rgba(15, 23, 42, 0.08);
        font-family: var(--font-mono);
        font-size: 10px;
    }

    .pos-method-btn.active .pos-method-kbd {
        background-color: rgba(255, 255, 255, 0.2);
        color: #FFFFFF;
    }

    .pos-method-check {
        width: 16px;
        height: 16px;
        border-radius: 99px;
        background-color: #16A34A;
        color: #FFFFFF;
        font-size: 10px;
        display: none;
        align-items: center;
        justify-content: center;
    }

    .pos-method-btn.active .pos-method-check {
        display: inline-flex;
    }

    .pos-money-input-wrap {
        height: 46px;
        padding: 0 12px;
        border: 1px solid #D1D5DB;
        border-radius: 8px;
        background-color: #FFFFFF;
        display: flex;
        align-items: center;
        gap: 8px;
    }

    .pos-money-input-wrap:focus-within {
        border-color: #1A3459;
        box-shadow: 0 0 0 3px rgba(26, 52, 89, 0.1);
    }

    .pos-money-input-wrap input {
        width: 100%;
        border: none;
        outline: none;
        background: transparent;
        text-align: right;
        font-family: var(--font-mono);
        font-size: 18px;
        font-weight: 600;
        color: #172B38;
    }

    .pos-confirm-btn {
        width: 100%;
        height: 48px;
        border-radius: 8px;
        border: none;
        background-color: #1A3459;
        color: #FFFFFF;
        font-family: var(--font-sans);
        font-size: 15px;
        font-weight: 700;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 10px;
        cursor: pointer;
        transition: background-color 0.15s ease;
    }

    .pos-confirm-btn:hover:not(:disabled) {
        background-color: #122642;
    }

    @media (max-width: 1080px) {
        .pos-grid {
            grid-template-columns: 1fr;
        }
    }

    @media (max-width: 560px) {
        .pos-op-radios,
        .pos-methods-grid {
            grid-template-columns: 1fr;
        }
    }
</style>

<div class="pos-page">
    <!-- Encabezado -->
    <div class="pos-header">
        <div>
            <h1 class="pos-title">Punto de venta</h1>
            <p class="pos-subtitle">Revisa la orden y registra el cobro para completar la venta.</p>
        </div>

        <div style="display: inline-flex; align-items: center; gap: 10px; flex-wrap: wrap;">
            <a href="{{ route('caja.cobros') }}" class="btn btn-secondary btn-sm">← Volver</a>
            <div class="pos-loc-pill">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#172B38" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"></path>
                    <polyline points="9 22 9 12 15 12 15 22"></polyline>
                </svg>
                <span>Alto San Pedro · Caja Principal</span>
            </div>
        </div>
    </div>

    @if (! empty($pos['solicitud_reembolso']))
        <div class="banner-warning">
            <strong>Solicitud de reembolso registrada:</strong> Esta orden tiene la autorización <span class="code-mono">{{ $pos['solicitud_reembolso']->codigo_aut }}</span> en estado <strong>{{ $pos['solicitud_reembolso']->estado }}</strong>.
        </div>
    @endif

    <div class="pos-grid">
        <!-- COLUMNA IZQUIERDA: Detalle de la orden -->
        <section class="pos-card">
            <div class="pos-card-head">
                <div style="display: inline-flex; align-items: center; gap: 10px;">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#172B38" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                        <polyline points="14 2 14 8 20 8"></polyline>
                        <line x1="16" y1="13" x2="8" y2="13"></line>
                        <line x1="16" y1="17" x2="8" y2="17"></line>
                    </svg>
                    <h2 style="font-size: 18px; font-weight: 600; color: #172B38;">Detalle de la orden</h2>
                </div>
                <span class="pos-code-pill">{{ $pos['codigo'] }}</span>
            </div>

            <!-- Caja de Cliente -->
            <div class="pos-client-box">
                <div style="display: flex; align-items: center; gap: 12px; min-width: 0;">
                    <div style="width: 36px; height: 36px; border-radius: 99px; background: #E2E8ED; color: #172B38; display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
                            <circle cx="12" cy="7" r="4"></circle>
                        </svg>
                    </div>
                    <div style="min-width: 0;">
                        <div style="font-size: 14px; font-weight: 700; color: #172B38;">{{ $pos['cliente']['nombre'] }}</div>
                        <div style="font-size: 12px; color: #6C7C88; margin-top: 2px;">
                            {{ $pos['cliente']['tipo_doc'] }}: {{ $pos['cliente']['ci_nit'] }} · {{ $pos['cliente']['direccion'] }}
                        </div>
                    </div>
                </div>

                <button
                    type="button"
                    onclick="document.getElementById('modalDatosClientePos').classList.add('open')"
                    style="background: transparent; border: none; color: #2264E5; font-family: var(--font-sans); font-size: 12px; font-weight: 600; cursor: pointer; padding: 0; white-space: nowrap;"
                >
                    Ver datos del Cliente
                </button>
            </div>

            <!-- Tabla de Productos / Detalle Técnico -->
            <div class="table-responsive">
                <table class="pos-table">
                    <thead>
                        <tr>
                            <th>PRODUCTO</th>
                            <th style="text-align: center;">CANT.</th>
                            <th style="text-align: right;">PRECIO (Bs.)</th>
                            <th style="text-align: right;">IMPORTE (Bs.)</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($pos['items'] as $it)
                            <tr>
                                <td>
                                    <div style="display: flex; align-items: center; gap: 12px;">
                                        <div class="pos-thumb">
                                            <span class="code-mono" style="font-size: 10px; font-weight: 700;">{{ $it['prefijo'] }}</span>
                                        </div>
                                        <div style="min-width: 0;">
                                            <div style="font-size: 14px; font-weight: 600; color: #172B38; line-height: 1.3;">{{ $it['nombre'] }}</div>
                                            @if (! empty($it['especificaciones']))
                                                <div style="font-size: 11px; color: #6C7C88; margin-top: 2px;">{{ \Illuminate\Support\Str::limit($it['especificaciones'], 75) }}</div>
                                            @endif
                                            <div class="code-mono" style="font-size: 10px; color: #6C7C88; margin-top: 2px;">{{ $it['sku'] }}</div>
                                        </div>
                                    </div>
                                </td>
                                <td style="text-align: center; font-size: 13.5px; font-weight: 600; color: #172B38;">{{ $it['cantidad'] }}</td>
                                <td style="text-align: right; font-size: 13px; color: #475569; white-space: nowrap;">
                                    Bs. {{ number_format($it['precio_unit_bs'], 2, ',', '.') }}
                                </td>
                                <td style="text-align: right; font-size: 13.5px; font-weight: 600; color: #172B38; white-space: nowrap;">
                                    Bs. {{ number_format($it['subtotal_bs'], 2, ',', '.') }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div style="font-size: 12px; color: #6C7C88;">
                {{ count($pos['items']) }} {{ count($pos['items']) === 1 ? 'producto' : 'productos' }} · {{ $pos['total_unidades'] }} {{ $pos['total_unidades'] === 1 ? 'unidad' : 'unidades' }}
            </div>

            <div class="pos-divider"></div>

            <!-- Resumen de montos -->
            <div style="display: flex; flex-direction: column; gap: 8px; font-size: 13px; color: #475569;">
                <div style="display: flex; justify-content: space-between;">
                    <span>Subtotal</span>
                    <strong style="color: #172B38;">Bs. {{ number_format($pos['subtotal_bs'], 2, ',', '.') }}</strong>
                </div>

                @if ($pos['descuento_bs'] > 0)
                    <div style="display: flex; justify-content: space-between; color: #167647;">
                        <span>Descuento comercial</span>
                        <strong>- Bs. {{ number_format($pos['descuento_bs'], 2, ',', '.') }}</strong>
                    </div>
                @endif

                @if ($pos['abonado_bs'] > 0)
                    <div style="display: flex; justify-content: space-between; color: #167647;">
                        <span>Abonos previos</span>
                        <strong>- Bs. {{ number_format($pos['abonado_bs'], 2, ',', '.') }}</strong>
                    </div>
                @endif

                <div class="pos-divider" style="margin: 4px 0;"></div>

                <div style="display: flex; justify-content: space-between; align-items: baseline;">
                    <span style="font-size: 16px; font-weight: 700; color: #172B38;">Total de la orden</span>
                    <span style="font-size: 19px; font-weight: 700; color: #172B38;">Bs. {{ number_format($pos['total_orden_bs'], 2, ',', '.') }}</span>
                </div>

                <div style="font-size: 11px; color: #6C7C88;">
                    Recibo de Control Interno (No válido para crédito fiscal)
                </div>
            </div>

            <!-- Franja inferior -->
            <div style="display: flex; align-items: center; gap: 12px; flex-wrap: wrap;">
                <div class="pos-banner-blue">
                    <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="flex-shrink: 0;" aria-hidden="true">
                        <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path>
                        <path d="M9 12l2 2 4-4"></path>
                    </svg>
                    <span>Reserva de inventario verificada. Los productos se encuentran asignados a esta orden.</span>
                </div>

                @if ($pos['puede_anular'])
                    <button
                        type="button"
                        onclick="document.getElementById('modalAnularCaja').classList.add('open')"
                        style="background: #FEF2F2; color: #B91C1C; border: none; border-radius: 8px; padding: 12px 16px; font-family: var(--font-sans); font-size: 12px; font-weight: 700; cursor: pointer; white-space: nowrap;"
                    >
                        Anular Orden
                    </button>
                @endif
            </div>
        </section>

        <!-- COLUMNA DERECHA: Tarjeta de Cobro Bimonetario -->
        <aside class="pos-card">
            <!-- Tarjeta azul de Total -->
            <div class="pos-total-hero">
                <div style="display: flex; justify-content: space-between; align-items: center; font-size: 12.5px; opacity: 0.92;">
                    <span>{{ $pos['estado_financiero'] === 'Anticipo Recibido' ? 'Saldo a cobrar' : 'Total de la orden' }}</span>
                    <span>BOB · Bolivianos</span>
                </div>
                <div style="font-size: 42px; font-weight: 700; line-height: 1.08; letter-spacing: -0.02em;">
                    Bs. {{ number_format($pos['saldo_exigible_bs'], 2, ',', '.') }}
                </div>
            </div>

            <!-- Barra de Tasa de Cambio -->
            <div class="pos-tc-bar">
                <span>Tasa de Cambio del Día: {{ $tasaUsdFmt }} Bs/USD</span>
                <span style="font-size: 11px; color: #6C7C88; font-weight: 500;">Solo lectura</span>
            </div>

            @if ($pos['saldo_exigible_bs'] > 0 && in_array($pos['estado_financiero'], ['Pendiente de Cobro', 'Anticipo Recibido'], true))
                <form id="formPosCobro" method="POST" action="{{ $pos['action_cobro'] }}" style="display: flex; flex-direction: column; gap: 16px;" onsubmit="return bloquearDobleEnvioPos()">
                    @csrf
                    <input type="hidden" id="inp_tipo_operacion" name="tipo_operacion" value="{{ $posTipoDefault }}" />

                    <!-- Selector Tipo de Operación -->
                    <div class="form-group">
                        <label class="form-label">Tipo de Operación:</label>
                        <div class="pos-op-radios">
                            @php
                                $soloSaldo = $pos['estado_financiero'] === 'Anticipo Recibido';
                            @endphp
                            <button
                                type="button"
                                class="pos-op-radio {{ $posTipoDefault === 'Pago Total' ? 'active' : '' }} {{ $soloSaldo ? 'disabled' : '' }}"
                                data-op="Pago Total"
                                onclick="seleccionarTipoOpPos('Pago Total')"
                            >
                                Pago Total
                            </button>
                            <button
                                type="button"
                                class="pos-op-radio {{ $posTipoDefault === 'Anticipo' ? 'active' : '' }} {{ $soloSaldo ? 'disabled' : '' }}"
                                data-op="Anticipo"
                                onclick="seleccionarTipoOpPos('Anticipo')"
                            >
                                Registrar Anticipo
                            </button>
                            <button
                                type="button"
                                class="pos-op-radio {{ $posTipoDefault === 'Cobro de Saldo' ? 'active' : '' }} {{ ! $soloSaldo ? 'disabled' : '' }}"
                                data-op="Cobro de Saldo"
                                onclick="seleccionarTipoOpPos('Cobro de Saldo')"
                            >
                                Cobrar Saldo
                            </button>
                        </div>
                    </div>

                    <!-- Tarjetas de Método de Pago (F1, F2, F3) -->
                    <div class="form-group">
                        <label class="form-label">Métodos de Pago (combinables para pago mixto)</label>
                        <div class="pos-methods-grid">
                            <button type="button" id="btnMetEfectivo" class="pos-method-btn active" onclick="toggleMetodoPos('efectivo')">
                                <span style="display: inline-flex; align-items: center; gap: 5px;">
                                    <span class="pos-method-check">✓</span>
                                    <span>Efectivo</span>
                                </span>
                                <span class="pos-method-kbd">F1</span>
                            </button>

                            <button type="button" id="btnMetQr" class="pos-method-btn" onclick="toggleMetodoPos('qr')">
                                <span style="display: inline-flex; align-items: center; gap: 5px;">
                                    <span class="pos-method-check">✓</span>
                                    <span>Pago con QR</span>
                                </span>
                                <span class="pos-method-kbd">F2</span>
                            </button>

                            <button type="button" id="btnMetTransf" class="pos-method-btn" onclick="toggleMetodoPos('transf')">
                                <span style="display: inline-flex; align-items: center; gap: 5px;">
                                    <span class="pos-method-check">✓</span>
                                    <span>Transferencia</span>
                                </span>
                                <span class="pos-method-kbd">F3</span>
                            </button>
                        </div>
                    </div>

                    <!-- Sección Efectivo -->
                    <div id="secEfectivoPos" style="display: flex; flex-direction: column; gap: 12px;">
                        <div class="form-group">
                            <label for="inp_usd" class="form-label">Recibido en USD</label>
                            <div class="pos-money-input-wrap">
                                <span style="font-size: 14px; font-weight: 600; color: #6C7C88;">$us</span>
                                <input
                                    id="inp_usd"
                                    type="number"
                                    name="monto_usd_fisico"
                                    step="0.01"
                                    min="0"
                                    value="{{ old('monto_usd_fisico', '0.00') }}"
                                    oninput="recalcularPos()"
                                    @disabled(! $pos['tasa_hoy'])
                                />
                            </div>
                            <div id="lblEquivUsdBs" style="text-align: right; font-size: 12px; font-style: italic; color: #087F74; font-weight: 600;">
                                Equivalente en Bs: 0,00
                            </div>
                        </div>

                        <div class="form-group">
                            <div style="display: flex; justify-content: space-between; align-items: center;">
                                <label for="inp_bob" class="form-label">Recibido en BOB</label>
                                <button type="button" onclick="rellenarExactoBobPos()" style="background: transparent; border: none; color: #2264E5; font-size: 11.5px; font-weight: 600; cursor: pointer; padding: 0;">
                                    Monto exacto
                                </button>
                            </div>
                            <div class="pos-money-input-wrap">
                                <span style="font-size: 14px; font-weight: 600; color: #6C7C88;">Bs.</span>
                                <input
                                    id="inp_bob"
                                    type="number"
                                    name="monto_bs_efectivo"
                                    step="0.01"
                                    min="0"
                                    value="{{ old('monto_bs_efectivo', '0.00') }}"
                                    oninput="recalcularPos()"
                                />
                            </div>
                        </div>
                    </div>

                    <!-- Sección QR / Transferencia -->
                    <div id="secElectronicoPos" style="display: none; flex-direction: column; gap: 12px;">
                        <div id="wrapQrPos" class="form-group" style="display: none;">
                            <label for="inp_qr" class="form-label">Monto QR (Bs.)</label>
                            <div class="pos-money-input-wrap">
                                <span style="font-size: 14px; font-weight: 600; color: #6C7C88;">Bs.</span>
                                <input id="inp_qr" type="number" name="monto_qr_bs" step="0.01" min="0" value="{{ old('monto_qr_bs', '0.00') }}" oninput="recalcularPos()" />
                            </div>
                        </div>

                        <div id="wrapTransfPos" class="form-group" style="display: none;">
                            <label for="inp_transf" class="form-label">Monto Transferencia (Bs.)</label>
                            <div class="pos-money-input-wrap">
                                <span style="font-size: 14px; font-weight: 600; color: #6C7C88;">Bs.</span>
                                <input id="inp_transf" type="number" name="monto_transferencia_bs" step="0.01" min="0" value="{{ old('monto_transferencia_bs', '0.00') }}" oninput="recalcularPos()" />
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="inp_ref" class="form-label">Referencia electrónica *</label>
                            <input
                                id="inp_ref"
                                type="text"
                                name="referencia_electronica"
                                value="{{ old('referencia_electronica') }}"
                                class="input-control code-mono"
                                placeholder="Ej. QR-8941203 / TRF-BNB-5521"
                            />
                        </div>
                    </div>

                    <div class="pos-divider"></div>

                    <!-- Indicadores en vivo -->
                    <div style="display: flex; flex-direction: column; gap: 10px;">
                        <div style="display: flex; justify-content: space-between; align-items: center;">
                            <span style="font-size: 13px; color: #475569; font-weight: 500;">Saldo Pendiente a Pagar:</span>
                            <span id="lblSaldoPendPos" style="font-size: 16px; font-weight: 700; color: #1A3459;">
                                Bs. {{ number_format($pos['saldo_exigible_bs'], 2, ',', '.') }}
                            </span>
                        </div>

                        <div style="display: flex; justify-content: space-between; align-items: center;">
                            <span style="font-size: 14px; color: #172B38; font-weight: 600;">Cambio a entregar</span>
                            <span id="lblCambioPos" style="font-size: 22px; font-weight: 700; color: #1A3459;">Bs. 0,00</span>
                        </div>
                    </div>

                    <!-- Botón Principal + F9 -->
                    <button
                        id="btnConfirmarPagoPos"
                        type="submit"
                        class="pos-confirm-btn"
                        @disabled(! $pos['tasa_hoy'] && $pos['requiere_tasa_hoy'])
                        style="{{ (! $pos['tasa_hoy'] && $pos['requiere_tasa_hoy']) ? 'opacity: 0.5; cursor: not-allowed;' : '' }}"
                    >
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <polyline points="20 6 9 17 4 12"></polyline>
                        </svg>
                        <span>Confirmar Pago</span>
                        <span style="padding: 2px 7px; border-radius: 5px; background: rgba(255, 255, 255, 0.15); font-family: var(--font-mono); font-size: 11px;">F9</span>
                    </button>

                    <p style="text-align: center; font-size: 11px; color: #6C7C88; line-height: 1.4;">
                        {{ $pos['nota_siguiente_paso'] }}
                    </p>
                </form>
            @else
                <div class="banner-success" style="font-size: 13px;">
                    Esta orden ya se encuentra liquidada al 100% en Caja.
                </div>
            @endif
        </aside>
    </div>
</div>

<!-- MODAL DATOS DEL CLIENTE -->
<div id="modalDatosClientePos" class="modal-backdrop" onclick="if (event.target === this) this.classList.remove('open')">
    <div class="modal-card" style="max-width: 460px;">
        <div class="modal-header">
            <h2 class="modal-title">Datos del Cliente</h2>
            <button type="button" class="modal-close" onclick="document.getElementById('modalDatosClientePos').classList.remove('open')">×</button>
        </div>
        <div style="display: flex; flex-direction: column; gap: 12px; font-size: 13.5px;">
            <div>
                <div style="font-size: 11px; color: #6C7C88;">Nombre / Razón social</div>
                <div style="font-weight: 600; color: #172B38;">{{ $pos['cliente']['nombre'] }}</div>
            </div>
            <div class="form-grid-2">
                <div>
                    <div style="font-size: 11px; color: #6C7C88;">{{ $pos['cliente']['tipo_doc'] }}</div>
                    <div class="code-mono" style="font-weight: 600; color: #172B38;">{{ $pos['cliente']['ci_nit'] }}</div>
                </div>
                <div>
                    <div style="font-size: 11px; color: #6C7C88;">Teléfono</div>
                    <div style="font-weight: 600; color: #172B38;">{{ $pos['cliente']['telefono'] }}</div>
                </div>
            </div>
            <div>
                <div style="font-size: 11px; color: #6C7C88;">Correo electrónico</div>
                <div style="color: #172B38;">{{ $pos['cliente']['correo'] }}</div>
            </div>
            <div>
                <div style="font-size: 11px; color: #6C7C88;">Dirección</div>
                <div style="color: #172B38;">{{ $pos['cliente']['direccion'] }}</div>
            </div>
        </div>
        <div class="modal-footer">
            <button type="button" class="btn btn-secondary" onclick="document.getElementById('modalDatosClientePos').classList.remove('open')">Cerrar</button>
        </div>
    </div>
</div>

@if ($pos['puede_anular'])
    <!-- MODAL ANULAR ORDEN SIN PAGOS -->
    <div id="modalAnularCaja" class="modal-backdrop" onclick="if (event.target === this) this.classList.remove('open')">
        <div class="modal-card">
            <div class="modal-header">
                <div>
                    <h2 class="modal-title">Anular Orden {{ $pos['codigo'] }}</h2>
                    <p class="cell-sub">Liberará inmediatamente el stock reservado en inventario.</p>
                </div>
                <button type="button" class="modal-close" onclick="document.getElementById('modalAnularCaja').classList.remove('open')">×</button>
            </div>
            <form method="POST" action="{{ $pos['action_anular'] }}" style="display: flex; flex-direction: column; gap: 14px;">
                @csrf
                @method('PATCH')
                <div class="form-group">
                    <label class="form-label">Motivo de Anulación *</label>
                    <textarea name="motivo" rows="3" class="input-control" style="height: auto; padding: 10px 12px;" placeholder="Ej. Cliente desistió de la compra en ventanilla de Caja..." required></textarea>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" onclick="document.getElementById('modalAnularCaja').classList.remove('open')">Cancelar</button>
                    <button type="submit" class="btn btn-danger-outline">Confirmar Anulación</button>
                </div>
            </form>
        </div>
    </div>
@endif

@push('scripts')
<script>
    const saldoExigibleBsPos = {{ $pos['saldo_exigible_bs'] }};
    const tasaUsdPos = {{ $pos['tasa_usd'] }};
    const metodosActivos = { efectivo: true, qr: false, transf: false };
    let enviandoPos = false;

    function fmtPosBo(n) {
        return (Number(n) || 0).toLocaleString('es-BO', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    }

    function seleccionarTipoOpPos(op) {
        const inp = document.getElementById('inp_tipo_operacion');
        if (!inp) return;
        inp.value = op;
        document.querySelectorAll('.pos-op-radio').forEach(btn => {
            btn.classList.toggle('active', btn.dataset.op === op);
        });
        recalcularPos();
    }

    function toggleMetodoPos(metodo) {
        const totalActivos = Object.values(metodosActivos).filter(Boolean).length;
        if (metodosActivos[metodo] && totalActivos === 1) {
            return;
        }
        metodosActivos[metodo] = !metodosActivos[metodo];

        if (!metodosActivos.efectivo) {
            const b = document.getElementById('inp_bob');
            const u = document.getElementById('inp_usd');
            if (b) b.value = '0.00';
            if (u) u.value = '0.00';
        }
        if (!metodosActivos.qr) {
            const q = document.getElementById('inp_qr');
            if (q) q.value = '0.00';
        }
        if (!metodosActivos.transf) {
            const t = document.getElementById('inp_transf');
            if (t) t.value = '0.00';
        }

        sincronizarMetodosUI();
        recalcularPos();
    }

    function sincronizarMetodosUI() {
        document.getElementById('btnMetEfectivo')?.classList.toggle('active', metodosActivos.efectivo);
        document.getElementById('btnMetQr')?.classList.toggle('active', metodosActivos.qr);
        document.getElementById('btnMetTransf')?.classList.toggle('active', metodosActivos.transf);

        const secEf = document.getElementById('secEfectivoPos');
        const secEl = document.getElementById('secElectronicoPos');
        const wQr = document.getElementById('wrapQrPos');
        const wTr = document.getElementById('wrapTransfPos');

        if (secEf) secEf.style.display = metodosActivos.efectivo ? 'flex' : 'none';
        if (secEl) secEl.style.display = (metodosActivos.qr || metodosActivos.transf) ? 'flex' : 'none';
        if (wQr) wQr.style.display = metodosActivos.qr ? 'flex' : 'none';
        if (wTr) wTr.style.display = metodosActivos.transf ? 'flex' : 'none';
    }

    function rellenarExactoBobPos() {
        const b = document.getElementById('inp_bob');
        const u = document.getElementById('inp_usd');
        if (b) b.value = saldoExigibleBsPos.toFixed(2);
        if (u) u.value = '0.00';
        recalcularPos();
    }

    function recalcularPos() {
        const bob = Math.max(0, parseFloat(document.getElementById('inp_bob')?.value) || 0);
        const usd = Math.max(0, parseFloat(document.getElementById('inp_usd')?.value) || 0);
        const qr = Math.max(0, parseFloat(document.getElementById('inp_qr')?.value) || 0);
        const transf = Math.max(0, parseFloat(document.getElementById('inp_transf')?.value) || 0);

        const equivUsdBs = usd * tasaUsdPos;
        const lblEquiv = document.getElementById('lblEquivUsdBs');
        if (lblEquiv) lblEquiv.textContent = `Equivalente en Bs: ${fmtPosBo(equivUsdBs)}`;

        const inpRef = document.getElementById('inp_ref');
        if (inpRef) inpRef.required = (qr > 0 || transf > 0);

        const recibidoBs = bob + equivUsdBs + qr + transf;
        const pendienteBs = Math.max(0, saldoExigibleBsPos - recibidoBs);
        const cambioBs = Math.max(0, recibidoBs - saldoExigibleBsPos);

        const lblPend = document.getElementById('lblSaldoPendPos');
        const lblCam = document.getElementById('lblCambioPos');
        if (lblPend) lblPend.textContent = `Bs. ${fmtPosBo(pendienteBs)}`;
        if (lblCam) lblCam.textContent = `Bs. ${fmtPosBo(cambioBs)}`;
    }

    function bloquearDobleEnvioPos() {
        if (enviandoPos) return false;
        enviandoPos = true;
        const btn = document.getElementById('btnConfirmarPagoPos');
        if (btn) {
            btn.disabled = true;
            btn.style.opacity = '0.7';
        }
        return true;
    }

    document.addEventListener('keydown', function (e) {
        if (e.key === 'F1') {
            e.preventDefault();
            toggleMetodoPos('efectivo');
        } else if (e.key === 'F2') {
            e.preventDefault();
            toggleMetodoPos('qr');
        } else if (e.key === 'F3') {
            e.preventDefault();
            toggleMetodoPos('transf');
        } else if (e.key === 'F9') {
            e.preventDefault();
            const form = document.getElementById('formPosCobro');
            const btn = document.getElementById('btnConfirmarPagoPos');
            if (form && btn && !btn.disabled && !enviandoPos) {
                form.requestSubmit();
            }
        }
    });

    sincronizarMetodosUI();
    recalcularPos();
</script>
@endpush
