@extends('layouts.app')

@section('title', 'Ticket Térmico #' . $cobro->id_cobro . ' — InfoMeta')
@section('breadcrumb-parent', 'Caja')
@section('breadcrumb-current', 'Ticket #' . $cobro->id_cobro)

@section('content')
    @php
        $fmtBs = static fn (float $v): string => 'Bs. ' . number_format($v, 2, ',', '.');
        $fmtUsd = static fn (float $v): string => '$us ' . number_format($v, 2, ',', '.');
        $saldoPositivo = ($ticket['saldo_pendiente_bs'] ?? 0) >= 0.01;
        $prevUrl = url()->previous();
        $currentUrl = url()->current();
        $volverUrl = ($prevUrl && strtok($prevUrl, '?') !== strtok($currentUrl, '?') && str_starts_with($prevUrl, url('/')))
            ? $prevUrl
            : route('caja.cobros', ['tab' => 'historial']);
    @endphp

    <style>
        .tkp-page {
            display: flex;
            flex-direction: column;
            gap: 20px;
        }

        .tkp-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
            flex-wrap: wrap;
        }

        .tkp-title {
            font-size: 26px;
            font-weight: 700;
            color: #192D3D;
            margin: 0;
        }

        .tkp-subtitle {
            font-size: 13px;
            color: #6B7280;
            margin: 4px 0 0 0;
        }

        .tkp-actions {
            display: flex;
            align-items: center;
            gap: 10px;
            flex-wrap: wrap;
        }

        .tkp-wrapper {
            display: flex;
            justify-content: center;
            padding: 8px 0 24px 0;
        }

        .ticket-80mm {
            width: 100%;
            max-width: 302px;
            background: #FAFAFA;
            border: 1px solid #D1D5DB;
            border-radius: 4px;
            box-shadow: 0 8px 24px rgba(17, 24, 39, 0.06);
            padding: 20px 18px;
            font-family: var(--font-mono);
            font-size: 11px;
            color: #111827;
            line-height: 1.45;
        }

        .ticket-brand {
            font-family: var(--font-display, var(--font-sans));
            font-size: 22px;
            font-weight: 700;
            color: #172B38;
            letter-spacing: 0.04em;
            line-height: 1.1;
        }

        .ticket-sep {
            border-top: 1px dashed #9CA3AF;
            margin: 10px 0;
        }

        .ticket-row {
            display: flex;
            justify-content: space-between;
            align-items: baseline;
            gap: 8px;
        }

        @media print {
            @page {
                size: 80mm auto;
                margin: 2mm;
            }
            html, body {
                background: #FFFFFF !important;
                margin: 0 !important;
                padding: 0 !important;
            }
            .sidebar,
            .sidebar-overlay,
            .topbar,
            .breadcrumbs,
            .no-print,
            .banner-success,
            .banner-danger,
            .banner-warning,
            .banner-info {
                display: none !important;
            }
            .app-shell,
            .main-wrapper {
                display: block !important;
                margin: 0 !important;
                padding: 0 !important;
                width: 100% !important;
                min-height: auto !important;
                background: #FFFFFF !important;
            }
            .content-area {
                padding: 0 !important;
                margin: 0 !important;
                max-width: 100% !important;
            }
            .tkp-wrapper {
                padding: 0 !important;
                display: flex !important;
                justify-content: center !important;
            }
            .ticket-80mm {
                width: 100% !important;
                max-width: 80mm !important;
                margin: 0 auto !important;
                background: #FFFFFF !important;
                border: none !important;
                border-radius: 0 !important;
                box-shadow: none !important;
                padding: 4px !important;
            }
        }
    </style>

    <div class="tkp-page">
        <div class="tkp-header no-print">
            <div>
                <h1 class="tkp-title">Comprobante Térmico {{ $ticket['recibo_nro'] }}</h1>
                <p class="tkp-subtitle">Comprobante de control interno en formato 80 mm · {{ $ticket['doc_codigo'] }}</p>
            </div>
            <div class="tkp-actions">
                <a href="{{ $volverUrl }}" class="btn btn-secondary">← Volver</a>
                <button type="button" class="btn btn-primary" onclick="window.print()">Imprimir Ticket (80mm)</button>
            </div>
        </div>

        <div class="tkp-wrapper">
            <div class="ticket-80mm">
                {{-- Cabecera centrada --}}
                <div style="text-align: center;">
                    <div class="ticket-brand">INFOMETA</div>
                    <div style="font-size: 11px; font-weight: 600; color: #172B38; margin-top: 2px;">Tecnología, Hardware y Ensamblaje</div>
                    <div style="font-size: 10px; color: #6B7280; margin-top: 2px;">Av. Alto San Pedro · Santa Cruz, Bolivia</div>
                </div>

                <div class="ticket-sep"></div>

                {{-- Datos clave (2 columnas) --}}
                <div style="display: flex; flex-direction: column; gap: 3px;">
                    <div class="ticket-row">
                        <span style="color: #6B7280;">{{ $ticket['doc_label'] }}:</span>
                        <strong>{{ $ticket['doc_codigo'] }}</strong>
                    </div>
                    @if (! empty($ticket['codigo_sal']))
                        <div class="ticket-row">
                            <span style="color: #6B7280;">Salida Almacén:</span>
                            <strong>{{ $ticket['codigo_sal'] }}</strong>
                        </div>
                    @endif
                    <div class="ticket-row">
                        <span style="color: #6B7280;">Fecha y Hora:</span>
                        <span>{{ $ticket['fecha_hora'] }}</span>
                    </div>
                    <div class="ticket-row">
                        <span style="color: #6B7280;">Cajera / Cajero:</span>
                        <span style="text-align: right;">{{ $ticket['cajero'] }}</span>
                    </div>
                    <div class="ticket-row">
                        <span style="color: #6B7280;">Cliente:</span>
                        <strong style="text-align: right;">{{ $ticket['cliente_nombre'] }}</strong>
                    </div>
                    <div class="ticket-row">
                        <span style="color: #6B7280;">CI / NIT:</span>
                        <span>{{ $ticket['cliente_ci_nit'] }}</span>
                    </div>
                </div>

                <div class="ticket-sep"></div>

                {{-- Detalle de ítems --}}
                <div class="ticket-row" style="font-size: 9.5px; font-weight: 700; color: #6B7280; margin-bottom: 6px;">
                    <span>CANT. / DESCRIPCIÓN</span>
                    <span>IMPORTE</span>
                </div>

                <div style="display: flex; flex-direction: column; gap: 6px;">
                    @foreach ($ticket['items'] as $item)
                        <div>
                            <div class="ticket-row">
                                <span style="font-weight: 600;">{{ $item['cantidad'] }}x {{ $item['descripcion'] }}</span>
                                <span style="white-space: nowrap; font-weight: 600;">{{ $fmtBs((float) $item['importe_bs']) }}</span>
                            </div>
                            <div style="font-size: 9px; color: #6B7280;">{{ $item['sku'] }}</div>
                        </div>
                    @endforeach
                </div>

                <div class="ticket-sep"></div>

                {{-- Totales --}}
                <div style="display: flex; flex-direction: column; gap: 3px;">
                    <div class="ticket-row">
                        <span style="color: #4B5563;">Subtotal</span>
                        <span>{{ $fmtBs((float) $ticket['subtotal_bs']) }}</span>
                    </div>
                    @if ((float) $ticket['descuento_bs'] > 0)
                        <div class="ticket-row">
                            <span style="color: #4B5563;">Descuento comercial</span>
                            <span>-{{ $fmtBs((float) $ticket['descuento_bs']) }}</span>
                        </div>
                    @endif
                    <div class="ticket-row" style="font-size: 13px; font-weight: 700; margin-top: 3px;">
                        <span>TOTAL A PAGAR</span>
                        <span>{{ $fmtBs((float) $ticket['total_pagar_bs']) }}</span>
                    </div>
                </div>

                <div class="ticket-sep"></div>

                {{-- Desglose de pago --}}
                <div style="font-size: 10px; font-weight: 700; color: #374151; margin-bottom: 5px;">
                    OPERACIÓN: {{ $ticket['tipo_operacion'] }}
                </div>

                <div style="display: flex; flex-direction: column; gap: 3px;">
                    @if ((float) $ticket['monto_usd_fisico'] > 0)
                        <div class="ticket-row">
                            <span>Efectivo USD ({{ $fmtUsd((float) $ticket['monto_usd_fisico']) }} × {{ number_format((float) $ticket['tasa_usd'], 2, ',', '.') }})</span>
                            <span>{{ $fmtBs((float) $ticket['monto_usd_en_bs']) }}</span>
                        </div>
                    @endif
                    @if ((float) $ticket['monto_bs_efectivo'] > 0)
                        <div class="ticket-row">
                            <span>Efectivo BOB</span>
                            <span>{{ $fmtBs((float) $ticket['monto_bs_efectivo']) }}</span>
                        </div>
                    @endif
                    @if ((float) $ticket['monto_qr_bs'] > 0)
                        <div class="ticket-row">
                            <span>Pago QR</span>
                            <span>{{ $fmtBs((float) $ticket['monto_qr_bs']) }}</span>
                        </div>
                    @endif
                    @if ((float) $ticket['monto_transferencia_bs'] > 0)
                        <div class="ticket-row">
                            <span>Transferencia</span>
                            <span>{{ $fmtBs((float) $ticket['monto_transferencia_bs']) }}</span>
                        </div>
                    @endif
                    @if (! empty($ticket['referencia_electronica']))
                        <div class="ticket-row" style="font-size: 9.5px; color: #6B7280;">
                            <span>Ref. Electrónica</span>
                            <span>{{ $ticket['referencia_electronica'] }}</span>
                        </div>
                    @endif
                    @if ((float) $ticket['cambio_entregado_bs'] > 0)
                        <div class="ticket-row">
                            <span>Cambio entregado</span>
                            <span>{{ $fmtBs((float) $ticket['cambio_entregado_bs']) }}</span>
                        </div>
                    @endif
                    <div class="ticket-row" style="font-weight: 700; margin-top: 3px; color: {{ $saldoPositivo ? '#B65D12' : '#167647' }};">
                        <span>Saldo Pendiente</span>
                        <span>{{ $fmtBs((float) $ticket['saldo_pendiente_bs']) }}</span>
                    </div>
                </div>

                <div class="ticket-sep"></div>

                {{-- Pie centrado --}}
                <div style="text-align: center; font-size: 9.5px; color: #6B7280; line-height: 1.45;">
                    <strong style="color: #374151;">COMPROBANTE DE CONTROL INTERNO</strong><br>
                    No válido para crédito fiscal (SIN).<br>
                    Presente este ticket en mostrador para el retiro y verificación de garantía (S/N).
                </div>
            </div>
        </div>
    </div>

    @if (request()->boolean('auto_print'))
        @push('scripts')
            <script>
                window.addEventListener('load', function () {
                    window.print();
                });
            </script>
        @endpush
    @endif
@endsection
