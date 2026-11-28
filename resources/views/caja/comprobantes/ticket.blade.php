@extends('layouts.app')

@section('title', 'Ticket Térmico #' . $cobro->id_cobro . ' — InfoMeta')
@section('breadcrumb-parent', 'Cobros y Comprobantes')
@section('breadcrumb-current', 'Ticket #' . $cobro->id_cobro)

@section('content')
    @php
        $orden = $cobro->ordenMaestra;
        $rep = $cobro->reparacion;
        $cliente = $orden?->cliente ?? $rep?->cliente;
        $salida = $cobro->salidasComerciales->first();
        $docCodigo = $cobro->codigo_ord ?? $cobro->codigo_rep ?? $cobro->codigo_rma ?? $cobro->codigo_aut;
    @endphp

    <style>
        .ticket-wrapper {
            display: flex;
            justify-content: center;
        }
        .ticket-80mm {
            width: 315px;
            background: #FFFFFF;
            border: 1px solid var(--border-light);
            border-radius: var(--radius-md);
            box-shadow: var(--shadow-card);
            padding: 18px 16px;
            font-family: var(--font-mono);
            font-size: 11.5px;
            color: #111827;
            line-height: 1.45;
        }
        .ticket-sep {
            border-top: 1px dashed #9CA3AF;
            margin: 10px 0;
        }
        .ticket-row {
            display: flex;
            justify-content: space-between;
            gap: 8px;
        }
        @media print {
            @page {
                size: 80mm auto;
                margin: 2mm;
            }
            body {
                background: #FFFFFF !important;
            }
            .sidebar, .topbar, .no-print, .banner-success, .banner-danger, .banner-warning {
                display: none !important;
            }
            .content-area {
                padding: 0 !important;
            }
            .ticket-80mm {
                width: 100% !important;
                border: none !important;
                box-shadow: none !important;
                padding: 4px !important;
            }
        }
    </style>

    <div class="page-header no-print">
        <div class="page-title-group">
            <span class="page-eyebrow">Comprobante Térmico 80 mm · RF-16.1 · RN-08</span>
            <h1 class="page-title">Recibo de Caja #{{ $cobro->id_cobro }}</h1>
            <p class="page-subtitle">Formato optimizado para impresora térmica POS de 80 mm.</p>
        </div>
        <div class="header-actions">
            <a href="{{ route('caja.cobros') }}" class="btn btn-secondary">← Volver a Cobros</a>
            <button type="button" class="btn btn-primary" onclick="window.print()">Imprimir Ticket 80 mm</button>
        </div>
    </div>

    <div class="ticket-wrapper">
        <div class="ticket-80mm">
            <div style="text-align: center;">
                <div style="font-size: 16px; font-weight: 700; letter-spacing: 0.5px;">INFOMETA</div>
                <div>Alto San Pedro · Santa Cruz, Bolivia</div>
                <div style="font-size: 10px; margin-top: 2px;">RECIBO INTERNO DE TESORERÍA</div>
                <div style="font-size: 9.5px; color: #4B5563;">(Sin valor fiscal — Control Interno V1.0)</div>
            </div>

            <div class="ticket-sep"></div>

            <div class="ticket-row"><span>RECIBO NRO:</span><strong>#{{ str_pad((string) $cobro->id_cobro, 6, '0', STR_PAD_LEFT) }}</strong></div>
            <div class="ticket-row"><span>OPERACIÓN:</span><strong>{{ strtoupper($cobro->tipo_operacion) }}</strong></div>
            <div class="ticket-row"><span>DOCUMENTO:</span><strong>{{ $docCodigo }}</strong></div>
            @if ($salida)
                <div class="ticket-row"><span>SALIDA STOCK:</span><strong>{{ $salida->codigo_sal }}</strong></div>
            @endif
            <div class="ticket-row"><span>FECHA/HORA:</span><span>{{ $cobro->fecha_hora->format('d/m/Y H:i') }}</span></div>
            <div class="ticket-row"><span>CAJERO:</span><span>{{ $cobro->cajaSesion?->cajero?->nombre_completo }}</span></div>

            @if ($cliente)
                <div class="ticket-sep"></div>
                <div><strong>CLIENTE:</strong> {{ $cliente->nombre_razon_social }}</div>
                <div><strong>CI/NIT:</strong> {{ $cliente->ci_nit }}</div>
            @endif

            @if ($orden && $orden->detalles->isNotEmpty())
                <div class="ticket-sep"></div>
                <div style="font-weight: 700; margin-bottom: 4px;">DETALLE DE ORDEN</div>
                @foreach ($orden->detalles as $det)
                    <div style="margin-bottom: 4px;">
                        <div>{{ $det->cantidad }}x {{ $det->producto?->nombre }}</div>
                        <div class="ticket-row" style="color: #4B5563;">
                            <span>{{ $det->sku }}</span>
                            <span>$us {{ number_format((float) $det->subtotal_usd, 2) }}</span>
                        </div>
                    </div>
                @endforeach
            @elseif ($rep)
                <div class="ticket-sep"></div>
                <div><strong>EQUIPO:</strong> {{ $rep->equipo_descripcion }}</div>
            @endif

            <div class="ticket-sep"></div>
            <div style="font-weight: 700; margin-bottom: 4px;">DESGLOSE BIMONETARIO</div>
            @if ((float) $cobro->monto_bs_efectivo > 0)
                <div class="ticket-row"><span>Efectivo BOB:</span><span>Bs. {{ number_format((float) $cobro->monto_bs_efectivo, 2) }}</span></div>
            @endif
            @if ((float) $cobro->monto_usd_fisico > 0)
                <div class="ticket-row"><span>Efectivo USD:</span><span>$us {{ number_format((float) $cobro->monto_usd_fisico, 2) }}</span></div>
            @endif
            @if ((float) $cobro->monto_qr_bs > 0)
                <div class="ticket-row"><span>Pago QR:</span><span>Bs. {{ number_format((float) $cobro->monto_qr_bs, 2) }}</span></div>
            @endif
            @if ((float) $cobro->monto_transferencia_bs > 0)
                <div class="ticket-row"><span>Transferencia:</span><span>Bs. {{ number_format((float) $cobro->monto_transferencia_bs, 2) }}</span></div>
            @endif
            @if ($cobro->referencia_electronica)
                <div class="ticket-row"><span>Ref. Elec.:</span><span>{{ $cobro->referencia_electronica }}</span></div>
            @endif
            <div class="ticket-row"><span>TC USD Aplicada:</span><span>Bs. {{ number_format((float) $cobro->tasa_usd_aplicada, 2) }}</span></div>

            <div class="ticket-sep"></div>
            <div class="ticket-row" style="font-size: 13px; font-weight: 700;">
                <span>TOTAL CONSOLIDADO:</span>
                <span>Bs. {{ number_format((float) $cobro->total_consolidado_bs, 2) }}</span>
            </div>
            @if ((float) $cobro->cambio_entregado_bs > 0)
                <div class="ticket-row">
                    <span>CAMBIO ENTREGADO:</span>
                    <span>Bs. {{ number_format((float) $cobro->cambio_entregado_bs, 2) }}</span>
                </div>
            @endif

            @if ($orden)
                <div class="ticket-row" style="margin-top: 4px;">
                    <span>SALDO RESTANTE:</span>
                    <strong>$us {{ number_format((float) $orden->saldo_pendiente_usd, 2) }}</strong>
                </div>
                <div class="ticket-row">
                    <span>EST. ENTREGA:</span>
                    <span>{{ $orden->estado_entrega }} (CU-19)</span>
                </div>
            @elseif ($resumenRep)
                <div class="ticket-row" style="margin-top: 4px;">
                    <span>SALDO RESTANTE:</span>
                    <strong>Bs. {{ number_format($resumenRep['saldo_bs'], 2) }}</strong>
                </div>
            @endif

            <div class="ticket-sep"></div>
            <div style="text-align: center; font-size: 10px;">
                Conserve este comprobante para recepción en mostrador.<br>
                ¡Gracias por su preferencia!
            </div>
        </div>
    </div>
@endsection
