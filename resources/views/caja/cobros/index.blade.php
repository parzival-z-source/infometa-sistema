@extends('layouts.app')

@section('title', ($tab === 'historial' ? 'Historial de Cobros del Turno' : 'Órdenes Listas para Cobro') . ' — InfoMeta')
@section('breadcrumb-parent', 'Caja')
@section('breadcrumb-current', $tab === 'historial' ? 'Órdenes y Cobros › Historial del Turno' : 'Órdenes y Cobros')

@section('content')
    <style>
        .cob-page {
            display: flex;
            flex-direction: column;
            gap: 20px;
        }

        /* Encabezado + Switch Segmentado */
        .cob-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
            flex-wrap: wrap;
        }

        .cob-title {
            font-size: 28px;
            font-weight: 700;
            color: #111827;
            line-height: 1.2;
            letter-spacing: -0.02em;
        }

        .cob-subtitle {
            font-size: 15px;
            color: #6B7280;
            margin-top: 4px;
        }

        .cob-segmented {
            background-color: #E5E7EB;
            padding: 4px;
            border-radius: 9px;
            display: inline-flex;
            align-items: center;
            gap: 4px;
        }

        .cob-seg-link {
            padding: 8px 14px;
            border-radius: 7px;
            font-size: 13px;
            font-weight: 600;
            color: #4B5563;
            text-decoration: none;
            transition: all 0.15s ease;
            white-space: nowrap;
        }

        .cob-seg-link.active {
            background-color: #FFFFFF;
            color: #1E3A5F;
            box-shadow: 0 1px 2px rgba(0, 0, 0, 0.06);
        }

        /* Tarjeta Reembolsos Autorizados (banner verde acceso rápido) */
        .cob-reem-card {
            background-color: #ECFDF3;
            border: 1px solid #A7F3D0;
            border-radius: 12px;
            overflow: hidden;
        }

        .cob-reem-header {
            padding: 13px 20px;
            border-bottom: 1px solid #A7F3D0;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            flex-wrap: wrap;
        }

        .cob-reem-row {
            padding: 13px 20px;
            border-bottom: 1px solid #D1FAE5;
            background-color: #F7FEF9;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 14px;
            flex-wrap: wrap;
        }

        .cob-reem-row:last-child {
            border-bottom: none;
        }

        /* Tarjeta principal de tabla */
        .cob-table-card {
            background-color: #FFFFFF;
            border: 1px solid #E5E7EB;
            border-radius: 12px;
            box-shadow: 0 3px 12px rgba(17, 24, 39, 0.03);
            overflow: hidden;
        }

        .cob-table {
            width: 100%;
            border-collapse: collapse;
        }

        .cob-table thead tr {
            background-color: #F9FAFB;
            border-bottom: 1px solid #E5E7EB;
        }

        .cob-table th {
            padding: 13px 20px;
            text-align: left;
            font-size: 12px;
            font-weight: 600;
            color: #6B7280;
            white-space: nowrap;
        }

        .cob-table td {
            padding: 16px 20px;
            border-bottom: 1px solid #F3F4F6;
            vertical-align: middle;
        }

        .cob-table tbody tr:last-child td {
            border-bottom: none;
        }

        .cob-table tbody tr:hover {
            background-color: #FAFBFD;
        }

        /* Píldoras */
        .cob-pill {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 5px 11px;
            border-radius: 100px;
            font-size: 12px;
            font-weight: 600;
            white-space: nowrap;
        }

        .cob-dot {
            width: 7px;
            height: 7px;
            border-radius: 99px;
            flex-shrink: 0;
        }

        .cob-pill-pending {
            background-color: rgba(254, 249, 195, 0.45);
            color: #854D0E;
        }

        .cob-pill-pending .cob-dot {
            background-color: #CA8A04;
        }

        .cob-pill-anticipo {
            background-color: #FFF4E5;
            color: #B65D12;
        }

        .cob-pill-anticipo .cob-dot {
            background-color: #B65D12;
        }

        .cob-pill-ok {
            background-color: #ECFDF3;
            color: #167647;
        }

        .cob-pill-ok .cob-dot {
            background-color: #167647;
        }

        .cob-pill-danger {
            background-color: #FEF2F2;
            color: #B91C1C;
        }

        .cob-pill-danger .cob-dot {
            background-color: #B91C1C;
        }

        /* Botón Procesar Cobro */
        .cob-btn-pos {
            height: 40px;
            padding: 0 16px;
            border-radius: 7px;
            background-color: #1E3A5F;
            color: #FFFFFF;
            font-size: 13px;
            font-weight: 600;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            white-space: nowrap;
            transition: background-color 0.15s ease;
        }

        .cob-btn-pos:hover {
            background-color: #152B47;
        }

        .cob-btn-ticket {
            padding: 8px 14px;
            border-radius: 7px;
            border: none;
            background-color: #EFF4FA;
            color: #1E3A5F;
            font-family: var(--font-sans);
            font-size: 12px;
            font-weight: 600;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            cursor: pointer;
            white-space: nowrap;
            transition: background-color 0.15s ease;
        }

        .cob-btn-ticket:hover {
            background-color: #DCE8F6;
        }

        /* Estilos Modal Solicitar Anulación o Reembolso */
        .reem-modal-card {
            width: 100%;
            max-width: 520px;
            background: #FFFFFF;
            border: 1px solid #E5E7EB;
            border-radius: 16px;
            padding: 28px;
            box-shadow: 0 12px 32px rgba(17, 24, 39, 0.12);
            display: flex;
            flex-direction: column;
            gap: 18px;
            max-height: 92vh;
            overflow-y: auto;
        }

        .reem-head {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 12px;
        }

        .reem-title-row {
            display: flex;
            align-items: center;
            gap: 8px;
            flex-wrap: wrap;
        }

        .reem-title {
            font-size: 18px;
            font-weight: 700;
            color: #111827;
            margin: 0;
            line-height: 1.25;
        }

        .reem-doc-badge {
            padding: 3px 9px;
            border-radius: 6px;
            background-color: #EFF4FA;
            color: #1E3A5F;
            font-family: var(--font-mono);
            font-size: 12px;
            font-weight: 700;
        }

        .reem-sub {
            font-size: 13px;
            color: #6B7280;
            margin: 5px 0 0 0;
            line-height: 1.4;
        }

        .reem-close-btn {
            width: 28px;
            height: 28px;
            border-radius: 8px;
            border: none;
            background-color: #F3F4F6;
            color: #374151;
            font-size: 18px;
            line-height: 1;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            flex-shrink: 0;
        }

        .reem-close-btn:hover {
            background-color: #E5E7EB;
        }

        .reem-summary-box {
            background-color: #F9FAFB;
            border: 1px solid #E5E7EB;
            border-radius: 10px;
            padding: 16px;
            display: flex;
            flex-direction: column;
            gap: 12px;
        }

        .reem-summary-top {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 14px;
            flex-wrap: wrap;
        }

        .reem-sum-kicker {
            font-size: 10.5px;
            font-weight: 700;
            letter-spacing: 0.04em;
            color: #6B7280;
            text-transform: uppercase;
        }

        .reem-sum-name {
            font-size: 14px;
            font-weight: 700;
            color: #111827;
            margin-top: 3px;
        }

        .reem-sum-doc {
            font-size: 12px;
            color: #6B7280;
            margin-top: 2px;
        }

        .reem-sum-amount {
            font-size: 14px;
            font-weight: 700;
            color: #111827;
            margin-top: 3px;
            text-align: right;
            font-variant-numeric: tabular-nums;
        }

        .reem-summary-divider {
            height: 1px;
            background-color: #E5E7EB;
        }

        .reem-states-row {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
        }

        .reem-state-pill {
            display: inline-flex;
            align-items: center;
            padding: 4px 10px;
            border-radius: 9999px;
            font-size: 11.5px;
            font-weight: 600;
        }

        .reem-textarea {
            width: 100%;
            min-height: 105px;
            border: 1px solid #D1D5DB;
            border-radius: 8px;
            padding: 10px 12px;
            font-family: var(--font-sans);
            font-size: 13.5px;
            color: #111827;
            resize: vertical;
            outline: none;
        }

        .reem-textarea:focus {
            border-color: #1E3A5F;
            box-shadow: 0 0 0 3px rgba(30, 58, 95, 0.12);
        }

        .reem-aut-banner {
            background-color: #FFFBEB;
            border: 1px solid #FDE68A;
            border-radius: 8px;
            padding: 13px 15px;
            color: #92400E;
            font-size: 12.5px;
            line-height: 1.45;
            display: flex;
            align-items: flex-start;
            gap: 9px;
        }

        .reem-aut-icon {
            width: 18px;
            height: 18px;
            border-radius: 9999px;
            background-color: #FDE68A;
            color: #92400E;
            font-weight: 800;
            font-size: 12px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
            margin-top: 1px;
        }

        .reem-footer {
            display: flex;
            align-items: center;
            justify-content: flex-end;
            gap: 10px;
            flex-wrap: wrap;
        }

        .reem-btn-cancel {
            height: 40px;
            padding: 0 16px;
            border-radius: 8px;
            border: none;
            background-color: #F3F4F6;
            color: #374151;
            font-family: var(--font-sans);
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
        }

        .reem-btn-cancel:hover {
            background-color: #E5E7EB;
        }

        .reem-btn-submit {
            height: 40px;
            padding: 0 18px;
            border-radius: 8px;
            border: none;
            background-color: #B91C1C;
            color: #FFFFFF;
            font-family: var(--font-sans);
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
        }

        .reem-btn-submit:hover {
            background-color: #991B1B;
        }

        /* Estilos Modal Vista Previa de Ticket (80mm) */
        .tk-modal-card {
            width: 100%;
            max-width: 420px;
            background: #FFFFFF;
            border: 1px solid #E5E7EB;
            border-radius: 16px;
            padding: 24px;
            box-shadow: 0 16px 40px rgba(17, 24, 39, 0.16);
            display: flex;
            flex-direction: column;
            gap: 18px;
            max-height: 92vh;
            overflow-y: auto;
        }

        .tk-modal-head {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 12px;
            border-bottom: 1px solid #E5E7EB;
            padding-bottom: 14px;
        }

        .tk-paper {
            width: 100%;
            max-width: 302px;
            margin: 0 auto;
            background-color: #FAFAFA;
            border: 1px solid #D1D5DB;
            border-radius: 4px;
            padding: 20px 18px;
            font-family: var(--font-mono);
            font-size: 11px;
            color: #111827;
            line-height: 1.45;
        }

        .tk-brand {
            font-family: var(--font-display, var(--font-sans));
            font-size: 22px;
            font-weight: 700;
            color: #172B38;
            letter-spacing: 0.04em;
            line-height: 1.1;
        }

        .tk-sep {
            border-top: 1px dashed #9CA3AF;
            margin: 10px 0;
        }

        .tk-row {
            display: flex;
            justify-content: space-between;
            align-items: baseline;
            gap: 8px;
        }

        .tk-modal-footer {
            display: flex;
            align-items: center;
            justify-content: flex-end;
            gap: 10px;
        }

        .tk-btn-print {
            height: 40px;
            padding: 0 16px;
            border-radius: 8px;
            border: none;
            background-color: #1E3A5F;
            color: #FFFFFF;
            font-family: var(--font-sans);
            font-size: 13px;
            font-weight: 600;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 7px;
            cursor: pointer;
        }

        .tk-btn-print:hover {
            background-color: #152B47;
        }

        .cob-btn-refund {
            padding: 7px 12px;
            border-radius: 7px;
            border: 1px solid #FECACA;
            background-color: #FFFFFF;
            color: #B91C1C;
            font-family: var(--font-sans);
            font-size: 12px;
            font-weight: 600;
            cursor: pointer;
            white-space: nowrap;
            transition: background-color 0.15s ease, border-color 0.15s ease;
        }

        .cob-btn-refund:hover {
            background-color: #FEF2F2;
            border-color: #F87171;
        }

        .cob-btn-aut-pending {
            padding: 7px 12px;
            border-radius: 7px;
            border: 1px solid #FDE68A;
            background-color: #FFFBEB;
            color: #92400E;
            font-family: var(--font-sans);
            font-size: 12px;
            font-weight: 600;
            cursor: pointer;
            white-space: nowrap;
        }

        .cob-btn-aut-pending:hover {
            background-color: #FEF3C7;
        }

        .cob-btn-aut-exec {
            padding: 7px 13px;
            border-radius: 7px;
            border: none;
            background-color: #16A34A;
            color: #FFFFFF;
            font-family: var(--font-sans);
            font-size: 12px;
            font-weight: 600;
            cursor: pointer;
            white-space: nowrap;
        }

        .cob-btn-aut-exec:hover {
            background-color: #15803D;
        }

        .cob-btn-aut-done {
            padding: 7px 12px;
            border-radius: 7px;
            border: 1px solid #BBF7D0;
            background-color: #F0FDF4;
            color: #166534;
            font-family: var(--font-sans);
            font-size: 12px;
            font-weight: 600;
            cursor: pointer;
            white-space: nowrap;
        }

        .cob-btn-aut-done:hover {
            background-color: #DCFCE7;
        }

        .cob-btn-aut-rejected {
            padding: 7px 12px;
            border-radius: 7px;
            border: 1px solid #FECACA;
            background-color: #FEF2F2;
            color: #991B1B;
            font-family: var(--font-sans);
            font-size: 12px;
            font-weight: 600;
            cursor: pointer;
            white-space: nowrap;
        }

        .cob-btn-aut-rejected:hover {
            background-color: #FEE2E2;
        }
    </style>

    <div class="cob-page">
        <!-- Encabezado con Switch de Pestañas -->
        <div class="cob-header">
            <div>
                <h1 class="cob-title">
                    {{ $tab === 'historial' ? 'Historial de Cobros del Turno' : 'Órdenes Listas para Cobro' }}
                </h1>
                <p class="cob-subtitle">
                    {{ $tab === 'historial'
                        ? 'Consulta comprobantes emitidos, reimprime tickets o gestiona solicitudes de reembolso.'
                        : 'Selecciona una orden para procesar el pago en caja' }}
                </p>
            </div>

            <nav class="cob-segmented" aria-label="Vistas de cobros">
                <a href="{{ route('caja.cobros', ['tab' => 'pendientes']) }}" class="cob-seg-link {{ $tab === 'pendientes' ? 'active' : '' }}">
                    Pendientes de Cobro ({{ $countPendientes }})
                </a>
                <a href="{{ route('caja.cobros', ['tab' => 'historial']) }}" class="cob-seg-link {{ $tab === 'historial' ? 'active' : '' }}">
                    Historial del Turno ({{ $countHistorial }})
                </a>
            </nav>
        </div>

        @if (! $tasaHoy)
            <div class="banner-warning">
                <strong>Tasa USD diaria pendiente:</strong> El Administrador aún no ha registrado la tasa del día. Contacta a Administración antes de recibir pagos en dólares o cobrar órdenes en USD.
            </div>
        @endif

        <!-- Banner verde discreto de Reembolsos Aprobados listos para ejecutar -->
        @if ($reembolsosAprobadosPayloads->isNotEmpty())
            @php $cntReemAprob = $reembolsosAprobadosPayloads->count(); @endphp
            <section class="cob-reem-card">
                <div class="cob-reem-header">
                    <div style="display: flex; align-items: center; gap: 10px; min-width: 0;">
                        <span style="width: 28px; height: 28px; border-radius: 9999px; background: #16A34A; color: #FFFFFF; font-size: 14px; font-weight: 700; display: inline-flex; align-items: center; justify-content: center; flex-shrink: 0;">✓</span>
                        <div>
                            <div style="font-size: 13.5px; font-weight: 700; color: #14532D;">
                                Tienes {{ $cntReemAprob }} {{ $cntReemAprob === 1 ? 'reembolso aprobado' : 'reembolsos aprobados' }} por Administración {{ $cntReemAprob === 1 ? 'listo' : 'listos' }} para ejecutar en Caja
                            </div>
                            <div style="font-size: 12px; color: #166534;">
                                Selecciona «Ejecutar Reembolso» para registrar la devolución de dinero y descontarla en el arqueo del turno.
                            </div>
                        </div>
                    </div>
                    <span class="cob-pill cob-pill-ok">{{ $cntReemAprob }} {{ $cntReemAprob === 1 ? 'listo' : 'listos' }}</span>
                </div>

                <div>
                    @foreach ($reembolsosAprobadosPayloads as $reemPayload)
                        <div class="cob-reem-row">
                            <div style="min-width: 0; flex: 1;">
                                <div style="display: flex; align-items: center; gap: 8px; flex-wrap: wrap;">
                                    <span class="code-mono" style="font-size: 12.5px; font-weight: 700; color: #166534;">{{ $reemPayload['codigo_aut'] }}</span>
                                    <span style="color: #86EFAC;">·</span>
                                    <span class="code-mono" style="font-size: 12.5px; font-weight: 700; color: #111827;">{{ $reemPayload['documento_origen'] }}</span>
                                    <span style="color: #9CA3AF;">·</span>
                                    <span style="font-size: 12.5px; font-weight: 600; color: #1F2937;">{{ $reemPayload['cliente_nombre'] }}</span>
                                    @if ($reemPayload['importe_devolver_bs'] > 0)
                                        <span class="code-mono" style="font-size: 12px; font-weight: 700; color: #166534; background: #DCFCE7; padding: 2px 8px; border-radius: 999px;">
                                            Bs. {{ number_format($reemPayload['importe_devolver_bs'], 2, ',', '.') }}
                                        </span>
                                    @endif
                                </div>
                                @if ($reemPayload['justificacion_decision'] !== '')
                                    <div style="font-size: 12px; color: #166534; margin-top: 4px;">
                                        <strong>Aprobación ({{ $reemPayload['administrador'] }}):</strong> {{ $reemPayload['justificacion_decision'] }}
                                    </div>
                                @endif
                            </div>
                            <button
                                type="button"
                                class="cob-btn-aut-exec"
                                style="height: 36px; padding: 0 15px;"
                                data-payload="{{ json_encode($reemPayload, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) }}"
                                onclick="abrirModalEjecutarReembolso(JSON.parse(this.dataset.payload))"
                            >
                                Ejecutar Reembolso
                            </button>
                        </div>
                    @endforeach
                </div>
            </section>
        @endif

        @if ($tab === 'pendientes')
            <!-- PESTAÑA 1: PENDIENTES DE COBRO -->
            <section class="cob-table-card">
                <div class="table-responsive">
                    <table class="cob-table">
                        <thead>
                            <tr>
                                <th>Nro. Orden</th>
                                <th>Cliente / NIT</th>
                                <th>Tipo de Trabajo</th>
                                <th>Monto Total</th>
                                <th>Estado Financiero</th>
                                <th style="text-align: right;">Acción</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($ordenesParaCobro as $ord)
                                <tr>
                                    <td>
                                        <span class="code-mono" style="font-size: 14px; font-weight: 600; color: #111827;">
                                            {{ $ord['codigo'] }}
                                        </span>
                                    </td>
                                    <td>
                                        <div style="font-size: 14px; font-weight: 500; color: #111827;">{{ $ord['cliente_nombre'] }}</div>
                                        <div style="font-size: 13px; color: #6B7280; margin-top: 2px;">
                                            ({{ $ord['cliente_doc_tipo'] }}: {{ $ord['cliente_doc_num'] }})
                                        </div>
                                    </td>
                                    <td>
                                        <div style="font-size: 14px; color: #6B7280;">{{ $ord['tipo_trabajo'] }}</div>
                                        @if ($ord['tipo_ruta'] === 'rep' && $ord['estado_tecnico'] === 'Lista para Entrega')
                                            <span class="cob-pill cob-pill-ok" style="margin-top: 4px; padding: 3px 9px; font-size: 11px;">
                                                <span class="cob-dot"></span>
                                                <span>Lista para Entrega</span>
                                            </span>
                                        @endif
                                    </td>
                                    <td style="font-size: 14px; font-weight: 600; color: #111827; white-space: nowrap;">
                                        Bs. {{ number_format($ord['monto_total_bs'], 2, ',', '.') }}
                                    </td>
                                    <td>
                                        @if ($ord['estado_financiero'] === 'Anticipo Recibido')
                                            <span class="cob-pill cob-pill-anticipo">
                                                <span class="cob-dot"></span>
                                                <span>Anticipo Recibido</span>
                                            </span>
                                            <div style="font-size: 11px; font-weight: 600; color: #B65D12; margin-top: 4px;">
                                                Saldo: Bs. {{ number_format($ord['saldo_pendiente_bs'], 2, ',', '.') }}
                                            </div>
                                        @else
                                            <span class="cob-pill cob-pill-pending">
                                                <span class="cob-dot"></span>
                                                <span>Pendiente de Cobro</span>
                                            </span>
                                        @endif
                                    </td>
                                    <td style="text-align: right;">
                                        <a href="{{ $ord['url_pos'] }}" class="cob-btn-pos">
                                            <span>{{ $ord['estado_financiero'] === 'Anticipo Recibido' ? 'Cobrar Saldo' : 'Procesar Cobro' }}</span>
                                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                <line x1="5" y1="12" x2="19" y2="12"></line>
                                                <polyline points="12 5 19 12 12 19"></polyline>
                                            </svg>
                                        </a>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" style="text-align: center; padding: 42px 20px; color: #6B7280;">
                                        <div style="font-size: 15px; font-weight: 600; color: #111827;">Sin órdenes pendientes de cobro</div>
                                        <div style="font-size: 13px; margin-top: 4px;">Cuando Preventa confirme una nueva orden o Taller concluya una reparación con costo, aparecerá aquí automáticamente.</div>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>
        @else
            <!-- PESTAÑA 2: HISTORIAL DEL TURNO -->
            <section class="cob-table-card">
                <div class="table-responsive">
                    <table class="cob-table">
                        <thead>
                            <tr>
                                <th>Orden / Salida</th>
                                <th>Cliente / CI</th>
                                <th>Método de Pago</th>
                                <th>Monto Cobrado</th>
                                <th>Estado Financiero</th>
                                <th style="text-align: right;">Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($cobrosTurno as $c)
                                @php
                                    $solReemPayload = [
                                        'documento_origen' => $c['codigo_orden'],
                                        'cliente_nombre' => $c['cliente_nombre'],
                                        'cliente_doc' => $c['cliente_doc_tipo'] . ': ' . $c['cliente_doc_num'],
                                        'monto_bs' => number_format($c['monto_bs'], 2, ',', '.'),
                                        'estado_financiero' => $c['estado_financiero'],
                                        'estado_tecnico' => $c['estado_tecnico'],
                                        'estado_entrega' => $c['estado_entrega'],
                                    ];
                                    $ticketPayloadJson = json_encode($c['ticket_payload'], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT);
                                    $solReemPayloadJson = json_encode($solReemPayload, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT);
                                @endphp
                                <tr>
                                    <td>
                                        <div class="code-mono" style="font-size: 14px; font-weight: 700; color: #111827;">
                                            {{ $c['codigo_orden'] }}
                                        </div>
                                        <div style="font-size: 11px; color: #6B7280; margin-top: 2px;">
                                            @if ($c['codigo_sal'])
                                                <span class="code-mono">{{ $c['codigo_sal'] }}</span> · {{ $c['hora'] }}
                                            @else
                                                Cobro #{{ $c['id_cobro'] }} · {{ $c['hora'] }}
                                            @endif
                                        </div>
                                    </td>
                                    <td>
                                        <div style="font-size: 14px; color: #111827;">{{ $c['cliente_nombre'] }}</div>
                                        <div style="font-size: 12px; color: #6B7280; margin-top: 2px;">
                                            {{ $c['cliente_doc_tipo'] }}: {{ $c['cliente_doc_num'] }}
                                        </div>
                                    </td>
                                    <td style="font-size: 13px; color: #4B5563;">{{ $c['metodo_pago'] }}</td>
                                    <td style="font-size: 14px; font-weight: 700; color: {{ $c['es_reembolso'] ? '#B91C1C' : '#111827' }}; white-space: nowrap;">
                                        {{ $c['es_reembolso'] ? '-' : '' }}Bs. {{ number_format($c['monto_bs'], 2, ',', '.') }}
                                    </td>
                                    <td>
                                        @if ($c['estado_financiero'] === 'Reembolso' || $c['estado_financiero'] === 'Anulada')
                                            <span class="cob-pill cob-pill-danger">
                                                <span class="cob-dot"></span>
                                                <span>{{ $c['estado_financiero'] }}</span>
                                            </span>
                                        @elseif ($c['estado_financiero'] === 'Anticipo Recibido')
                                            <span class="cob-pill cob-pill-anticipo">
                                                <span class="cob-dot"></span>
                                                <span>Anticipo Recibido</span>
                                            </span>
                                        @else
                                            <span class="cob-pill cob-pill-ok">
                                                <span class="cob-dot"></span>
                                                <span>{{ $c['estado_financiero'] }}</span>
                                            </span>
                                        @endif
                                    </td>
                                    <td style="text-align: right;">
                                        <div style="display: inline-flex; align-items: center; gap: 8px; justify-content: flex-end; flex-wrap: wrap;">
                                            <button
                                                type="button"
                                                class="cob-btn-ticket"
                                                data-payload="{{ $ticketPayloadJson }}"
                                                onclick="abrirModalTicket(JSON.parse(this.dataset.payload))"
                                            >
                                                Ver Ticket
                                            </button>

                                            @if ($c['puede_solicitar_reembolso'])
                                                @php
                                                    $autRel = $c['aut_reembolso'] ?? null;
                                                    $autRelJson = $autRel
                                                        ? json_encode($autRel, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT)
                                                        : '';
                                                @endphp

                                                @if (! $autRel)
                                                    <button
                                                        type="button"
                                                        class="cob-btn-refund"
                                                        data-payload="{{ $solReemPayloadJson }}"
                                                        onclick="abrirModalSolicitarReembolso(JSON.parse(this.dataset.payload))"
                                                    >
                                                        Solicitar Reembolso
                                                    </button>
                                                @elseif ($autRel['estado'] === 'Pendiente')
                                                    <button
                                                        type="button"
                                                        class="cob-btn-aut-pending"
                                                        data-payload="{{ $autRelJson }}"
                                                        onclick="abrirModalEstadoAutReembolso(JSON.parse(this.dataset.payload))"
                                                    >
                                                        Ver estado · Pendiente
                                                    </button>
                                                @elseif ($autRel['estado'] === 'Aprobada Pendiente')
                                                    <button
                                                        type="button"
                                                        class="cob-btn-aut-exec"
                                                        data-payload="{{ $autRelJson }}"
                                                        onclick="abrirModalEjecutarReembolso(JSON.parse(this.dataset.payload))"
                                                    >
                                                        Ejecutar Reembolso
                                                    </button>
                                                @elseif ($autRel['estado'] === 'Ejecutada')
                                                    <button
                                                        type="button"
                                                        class="cob-btn-aut-done"
                                                        data-payload="{{ $autRelJson }}"
                                                        onclick="abrirModalEstadoAutReembolso(JSON.parse(this.dataset.payload))"
                                                    >
                                                        Reembolso Ejecutado
                                                    </button>
                                                @else
                                                    <button
                                                        type="button"
                                                        class="cob-btn-aut-rejected"
                                                        data-payload="{{ $autRelJson }}"
                                                        onclick="abrirModalEstadoAutReembolso(JSON.parse(this.dataset.payload))"
                                                    >
                                                        Rechazado · Ver motivo
                                                    </button>
                                                @endif
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" style="text-align: center; padding: 42px 20px; color: #6B7280;">
                                        <div style="font-size: 15px; font-weight: 600; color: #111827;">Aún no se registran cobros en este turno</div>
                                        <div style="font-size: 13px; margin-top: 4px;">Los comprobantes emitidos durante la sesión #{{ $turnoAbierto->id_sesion }} se listarán aquí.</div>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>
        @endif
    </div>

    <!-- MODAL EJECUTAR REEMBOLSO AUTORIZADO -->
    <div id="modalEjecutarReembolso" class="modal-backdrop" onclick="if (event.target === this) cerrarModalesCobro()">
        <div class="reem-modal-card" role="dialog" aria-modal="true" aria-labelledby="tituloEjecutarReem">
            <div class="reem-head">
                <div>
                    <div class="reem-title-row">
                        <h2 id="tituloEjecutarReem" class="reem-title">Ejecutar Reembolso</h2>
                        <span id="reem_codigo_aut" class="reem-doc-badge" style="background: #ECFDF3; color: #166534;">AUT-000000</span>
                    </div>
                    <p id="reem_sub" class="reem-sub">Autorización aprobada lista para desembolso único en este turno.</p>
                </div>
                <button type="button" class="reem-close-btn" onclick="cerrarModalesCobro()" aria-label="Cerrar">×</button>
            </div>

            <div class="reem-summary-box">
                <div class="reem-summary-top">
                    <div>
                        <div class="reem-sum-kicker">ORDEN / DOCUMENTO</div>
                        <div id="reem_doc_origen" class="reem-sum-name code-mono">—</div>
                        <div id="reem_cliente" class="reem-sum-doc">—</div>
                    </div>
                    <div style="text-align: right;">
                        <div class="reem-sum-kicker">IMPORTE A DEVOLVER</div>
                        <div id="reem_importe_label" class="reem-sum-amount" style="color: #166534;">Bs. 0,00</div>
                    </div>
                </div>
                <div class="reem-summary-divider"></div>
                <div style="font-size: 12px; color: #166534; line-height: 1.45;">
                    <strong>Aprobación administrativa (<span id="reem_aprobado_por">Administrador</span>):</strong>
                    <div id="reem_just_aprobacion" style="margin-top: 2px; color: #374151;">—</div>
                </div>
            </div>

            <form id="formEjecutarReembolso" method="POST" action="" novalidate style="display: flex; flex-direction: column; gap: 14px;">
                @csrf

                <div class="form-grid-2">
                    <div class="form-group">
                        <span class="form-label">Importe exacto a devolver (solo lectura)</span>
                        <div
                            id="reem_monto_readonly"
                            class="input-control code-mono"
                            style="background: #F8FAFC; color: #166534; font-weight: 700; display: flex; align-items: center; justify-content: space-between;"
                        >
                            Bs. 0,00
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="reem_metodo" class="form-label">Método de devolución *</label>
                        <select id="reem_metodo" name="metodo_devolucion" class="input-control" onchange="actualizarCamposMetodoReembolso()" required>
                            <option value="Efectivo BOB">Efectivo BOB</option>
                            <option value="Efectivo USD" @disabled(! $tasaHoy && $tasaUsd <= 0)>Efectivo USD</option>
                            <option value="QR">QR</option>
                            <option value="Transferencia">Transferencia</option>
                        </select>
                    </div>
                </div>

                <div id="reem_usd_info" style="display: none; padding: 11px 13px; border-radius: 9px; background: #EFF6FF; border: 1px solid #BFDBFE; color: #1E40AF; font-size: 12.5px; font-weight: 600;">
                    Monto exacto a entregar en efectivo USD (solo lectura): <strong id="reem_usd_val" class="code-mono">$us 0,00</strong>
                    <div style="font-size: 11px; font-weight: 500; color: #3B82F6; margin-top: 2px;">
                        Calculado automáticamente con la tasa USD vigente (Bs. {{ number_format($tasaUsd, 2, ',', '.') }}).
                    </div>
                </div>

                <div id="reem_ref_group" class="form-group" style="display: none;">
                    <label for="reem_referencia" class="form-label">Referencia electrónica (QR / Transferencia) *</label>
                    <input
                        id="reem_referencia"
                        type="text"
                        name="referencia_electronica"
                        class="input-control code-mono"
                        placeholder="Nro. de comprobante o transacción bancaria"
                        oninput="limpiarErrorRefReembolso()"
                    />
                    <p id="reem_ref_err" style="display: none; margin: 4px 0 0 0; font-size: 11.5px; font-weight: 600; color: #DC2626;"></p>
                </div>

                <div class="reem-footer" style="border-top: 1px solid #EEF2F6; padding-top: 14px;">
                    <button type="button" class="reem-btn-cancel" onclick="cerrarModalesCobro()">Cancelar</button>
                    <button type="submit" class="reem-btn-submit" style="background: #16A34A;">
                        Confirmar Devolución de Dinero
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- MODAL SOLO LECTURA: ESTADO DE SOLICITUD DE REEMBOLSO (PENDIENTE / EJECUTADA / RECHAZADA) -->
    <div id="modalEstadoAutReembolso" class="modal-backdrop" onclick="if (event.target === this) cerrarModalesCobro()">
        <div class="reem-modal-card" role="dialog" aria-modal="true" aria-labelledby="estAutTitulo">
            <div class="reem-head">
                <div>
                    <div class="reem-title-row">
                        <h2 id="estAutTitulo" class="reem-title">Estado de Solicitud de Reembolso</h2>
                        <span id="est_aut_codigo" class="reem-doc-badge">AUT-000000</span>
                    </div>
                    <p id="est_aut_sub" class="reem-sub">—</p>
                </div>
                <button type="button" class="reem-close-btn" onclick="cerrarModalesCobro()" aria-label="Cerrar">×</button>
            </div>

            <div id="est_aut_banner" style="padding: 12px 14px; border-radius: 10px; font-size: 12.5px; font-weight: 600; line-height: 1.45;"></div>

            <div class="reem-summary-box" style="gap: 10px;">
                <div class="reem-summary-top">
                    <div>
                        <div class="reem-sum-kicker">DOCUMENTO / CLIENTE</div>
                        <div id="est_aut_doc" class="reem-sum-name code-mono">—</div>
                        <div id="est_aut_cliente" class="reem-sum-doc">—</div>
                    </div>
                    <div style="text-align: right;">
                        <div class="reem-sum-kicker">FECHA SOLICITUD</div>
                        <div id="est_aut_fecha_sol" class="reem-sum-amount" style="font-size: 12.5px;">—</div>
                    </div>
                </div>
                <div class="reem-summary-divider"></div>
                <div>
                    <div class="reem-sum-kicker">MOTIVO ENVIADO POR CAJA (<span id="est_aut_solicitante">Cajero</span>)</div>
                    <div id="est_aut_just_sol" style="font-size: 12.5px; color: #374151; margin-top: 3px; line-height: 1.45;">—</div>
                </div>
            </div>

            <div id="est_aut_decision_box" class="reem-summary-box" style="display: none; gap: 6px;">
                <div class="reem-sum-kicker" id="est_aut_dec_kicker">DECISIÓN ADMINISTRATIVA</div>
                <div style="font-size: 12.5px; font-weight: 600; color: #111827;">
                    <span id="est_aut_admin">—</span> · <span id="est_aut_fecha_res" style="font-weight: 500; color: #6B7280;">—</span>
                </div>
                <div id="est_aut_just_dec" style="font-size: 12.5px; color: #374151; line-height: 1.45;">—</div>
            </div>

            <div id="est_aut_egreso_box" class="reem-summary-box" style="display: none; background: #F0FDF4; border-color: #BBF7D0; gap: 6px;">
                <div class="reem-sum-kicker" style="color: #166534;">DETALLE DEL DESEMBOLSO EN CAJA</div>
                <div style="display: flex; justify-content: space-between; align-items: baseline; gap: 8px; flex-wrap: wrap;">
                    <span id="est_aut_egr_metodo" style="font-size: 13px; font-weight: 700; color: #111827;">—</span>
                    <span id="est_aut_egr_monto" class="code-mono" style="font-size: 14px; font-weight: 700; color: #166534;">Bs. 0,00</span>
                </div>
                <div id="est_aut_egr_meta" style="font-size: 12px; color: #374151;">—</div>
            </div>

            <div class="reem-footer">
                <a id="est_aut_btn_comprobante" href="#" class="tk-btn-print" style="display: none;">
                    Ver Comprobante de Reembolso
                </a>
                <button type="button" class="reem-btn-cancel" onclick="cerrarModalesCobro()">Cerrar</button>
            </div>
        </div>
    </div>

    <!-- MODAL 1: SOLICITAR ANULACIÓN O REEMBOLSO -->
    <div id="modalSolicitarReembolso" class="modal-backdrop" onclick="if (event.target === this) cerrarModalesCobro()">
        <div class="reem-modal-card" role="dialog" aria-modal="true" aria-labelledby="solReemTitulo">
            <div class="reem-head">
                <div>
                    <div class="reem-title-row">
                        <h2 id="solReemTitulo" class="reem-title">Solicitar Anulación o Reembolso</h2>
                        <span id="sol_reem_doc" class="reem-doc-badge">ORD-000000</span>
                    </div>
                    <p class="reem-sub">Registra el motivo para evaluación administrativa sin alterar el historial original.</p>
                </div>
                <button type="button" class="reem-close-btn" onclick="cerrarModalesCobro()" aria-label="Cerrar">×</button>
            </div>

            <div class="reem-summary-box">
                <div class="reem-summary-top">
                    <div>
                        <div class="reem-sum-kicker">CLIENTE TITULAR</div>
                        <div id="sol_reem_cliente" class="reem-sum-name">—</div>
                        <div id="sol_reem_cliente_doc" class="reem-sum-doc">—</div>
                    </div>
                    <div style="text-align: right;">
                        <div class="reem-sum-kicker">IMPORTE COBRADO</div>
                        <div id="sol_reem_monto" class="reem-sum-amount">Bs. 0,00</div>
                    </div>
                </div>

                <div class="reem-summary-divider"></div>

                <div class="reem-states-row">
                    <span id="sol_reem_est_fin" class="reem-state-pill" style="background: #ECFDF3; color: #167647;">Financiero: Pagada</span>
                    <span id="sol_reem_est_tec" class="reem-state-pill" style="background: #F3F4F6; color: #374151;">Técnico: —</span>
                    <span id="sol_reem_est_ent" class="reem-state-pill" style="background: #FFF4E5; color: #B65D12;">Entrega: Pendiente</span>
                </div>
            </div>

            <form method="POST" action="{{ route('caja.cobros.solicitar-reembolso') }}" style="display: flex; flex-direction: column; gap: 16px;">
                @csrf
                <input type="hidden" id="sol_reem_input_doc" name="documento_origen" value="" />

                <div class="form-group" style="margin: 0;">
                    <label for="sol_reem_just" class="form-label" style="color: #111827; font-weight: 600; margin-bottom: 6px;">Motivo de la solicitud *</label>
                    <textarea
                        id="sol_reem_just"
                        name="justificacion_solicitud"
                        class="reem-textarea"
                        placeholder="Describe el motivo de la anulación o devolución solicitada por el cliente..."
                        minlength="10"
                        required
                    ></textarea>
                </div>

                <div class="reem-aut-banner">
                    <span class="reem-aut-icon" aria-hidden="true">!</span>
                    <div>
                        <strong>Requiere Autorización Administrativa (AUT):</strong> El reembolso no se ejecutará ni descontará del arqueo hasta que el Administrador apruebe esta solicitud.
                    </div>
                </div>

                <div class="reem-footer">
                    <button type="button" class="reem-btn-cancel" onclick="cerrarModalesCobro()">Cancelar</button>
                    <button type="submit" class="reem-btn-submit">Enviar Solicitud de Reembolso</button>
                </div>
            </form>
        </div>
    </div>

    <!-- MODAL 2: VISTA PREVIA DE TICKET (80mm) -->
    <div id="modalVistaPreviaTicket" class="modal-backdrop" onclick="if (event.target === this) cerrarModalesCobro()">
        <div class="tk-modal-card" role="dialog" aria-modal="true" aria-labelledby="tkModalTitulo">
            <div class="tk-modal-head">
                <div>
                    <h2 id="tkModalTitulo" style="font-size: 16px; font-weight: 700; color: #111827; margin: 0;">Vista Previa de Ticket (80mm)</h2>
                    <p id="tkModalSub" style="font-size: 12px; color: #6B7280; margin: 3px 0 0 0;">Comprobante de control interno</p>
                </div>
                <button type="button" class="reem-close-btn" onclick="cerrarModalesCobro()" aria-label="Cerrar">×</button>
            </div>

            <div class="tk-paper">
                <div style="text-align: center;">
                    <div class="tk-brand">INFOMETA</div>
                    <div style="font-size: 11px; font-weight: 600; color: #172B38; margin-top: 2px;">Tecnología, Hardware y Ensamblaje</div>
                    <div style="font-size: 10px; color: #6B7280; margin-top: 2px;">Av. Alto San Pedro · Santa Cruz, Bolivia</div>
                </div>

                <div class="tk-sep"></div>

                <div style="display: flex; flex-direction: column; gap: 3px;">
                    <div class="tk-row">
                        <span id="tkDocLabel" style="color: #6B7280;">Orden Maestra:</span>
                        <strong id="tkDocCodigo">—</strong>
                    </div>
                    <div id="tkSalRow" class="tk-row" style="display: none;">
                        <span style="color: #6B7280;">Salida Almacén:</span>
                        <strong id="tkCodigoSal">—</strong>
                    </div>
                    <div class="tk-row">
                        <span style="color: #6B7280;">Fecha y Hora:</span>
                        <span id="tkFechaHora">—</span>
                    </div>
                    <div class="tk-row">
                        <span style="color: #6B7280;">Cajera / Cajero:</span>
                        <span id="tkCajero" style="text-align: right;">—</span>
                    </div>
                    <div class="tk-row">
                        <span style="color: #6B7280;">Cliente:</span>
                        <strong id="tkCliente" style="text-align: right;">—</strong>
                    </div>
                    <div class="tk-row">
                        <span style="color: #6B7280;">CI / NIT:</span>
                        <span id="tkClienteDoc">—</span>
                    </div>
                </div>

                <div class="tk-sep"></div>

                <div class="tk-row" style="font-size: 9.5px; font-weight: 700; color: #6B7280; margin-bottom: 6px;">
                    <span>CANT. / DESCRIPCIÓN</span>
                    <span>IMPORTE</span>
                </div>

                <div id="tkItemsList" style="display: flex; flex-direction: column; gap: 6px;"></div>

                <div class="tk-sep"></div>

                <div style="display: flex; flex-direction: column; gap: 3px;">
                    <div class="tk-row">
                        <span style="color: #4B5563;">Subtotal</span>
                        <span id="tkSubtotal">Bs. 0,00</span>
                    </div>
                    <div id="tkDescuentoRow" class="tk-row" style="display: none;">
                        <span style="color: #4B5563;">Descuento comercial</span>
                        <span id="tkDescuento">-Bs. 0,00</span>
                    </div>
                    <div class="tk-row" style="font-size: 13px; font-weight: 700; margin-top: 3px;">
                        <span>TOTAL A PAGAR</span>
                        <span id="tkTotalPagar">Bs. 0,00</span>
                    </div>
                </div>

                <div class="tk-sep"></div>

                <div id="tkOperacion" style="font-size: 10px; font-weight: 700; color: #374151; margin-bottom: 5px;">OPERACIÓN: PAGO TOTAL</div>
                <div id="tkMetodosList" style="display: flex; flex-direction: column; gap: 3px;"></div>

                <div class="tk-sep"></div>

                <div style="text-align: center; font-size: 9.5px; color: #6B7280; line-height: 1.45;">
                    <strong style="color: #374151;">COMPROBANTE DE CONTROL INTERNO</strong><br>
                    No válido para crédito fiscal (SIN).<br>
                    Presente este ticket en mostrador para el retiro y verificación de garantía (S/N).
                </div>
            </div>

            <div class="tk-modal-footer">
                <button type="button" class="reem-btn-cancel" onclick="cerrarModalesCobro()">Cerrar</button>
                <a id="tkBtnImprimir" href="#" class="tk-btn-print">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <polyline points="6 9 6 2 18 2 18 9"></polyline>
                        <path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"></path>
                        <rect x="6" y="14" width="12" height="8"></rect>
                    </svg>
                    <span>Imprimir Ticket (80mm)</span>
                </a>
            </div>
        </div>
    </div>

    <!-- MODAL ¡PAGO REGISTRADO EXITOSAMENTE! -->
    @if (session('pago_registrado'))
        @php
            $pagoReg = session('pago_registrado');
        @endphp
        <div id="modalPagoRegistrado" class="modal-backdrop open" onclick="if (event.target === this) this.classList.remove('open')">
            <div style="background: #FFFFFF; border-radius: 28px; width: 100%; max-width: 580px; padding: 32px; box-shadow: 0 24px 60px rgba(15, 23, 42, 0.24); text-align: center;">
                <div style="width: 80px; height: 80px; border-radius: 9999px; background: #22A66A; color: #FFFFFF; display: inline-flex; align-items: center; justify-content: center; margin-bottom: 18px;">
                    <svg width="38" height="38" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <polyline points="20 6 9 17 4 12"></polyline>
                    </svg>
                </div>

                <h2 style="font-size: 28px; font-weight: 700; color: #182230; line-height: 1.2; margin-bottom: 10px;">
                    ¡Pago Registrado Exitosamente!
                </h2>

                <p style="font-size: 15px; color: #687383; line-height: 1.5; margin-bottom: 22px;">
                    El comprobante ha sido generado.
                    @if (! empty($pagoReg['codigo_sal']))
                        Se descontaron {{ $pagoReg['unidades_descontadas'] }} {{ $pagoReg['unidades_descontadas'] === 1 ? 'unidad' : 'unidades' }} del inventario.
                    @else
                        Anticipo registrado; el stock permanece reservado.
                    @endif
                    @if (! empty($pagoReg['tiene_serializados']))
                        Producto serializado: verificar número de serie antes de la entrega.
                    @endif
                </p>

                <div style="background: #F8FAFC; border: 1px solid #E5E7EB; border-radius: 14px; padding: 16px 20px; text-align: left; margin-bottom: 24px;">
                    <table style="width: 100%; border-collapse: collapse; font-size: 13.5px;">
                        <tbody>
                            <tr>
                                <td style="padding: 7px 0; color: #687383;">Documento</td>
                                <td style="padding: 7px 0; text-align: right; font-weight: 700; color: #182230;" class="code-mono">{{ $pagoReg['documento'] }}</td>
                            </tr>
                            <tr>
                                <td style="padding: 7px 0; color: #687383; border-top: 1px solid #EEF2F6;">Importe cobrado</td>
                                <td style="padding: 7px 0; text-align: right; font-weight: 700; color: #182230; border-top: 1px solid #EEF2F6;">Bs. {{ $pagoReg['importe_bs'] }}</td>
                            </tr>
                            <tr>
                                <td style="padding: 7px 0; color: #687383; border-top: 1px solid #EEF2F6;">Estado financiero</td>
                                <td style="padding: 7px 0; text-align: right; font-weight: 600; color: #167647; border-top: 1px solid #EEF2F6;">{{ $pagoReg['estado_financiero'] }}</td>
                            </tr>
                            <tr>
                                <td style="padding: 7px 0; color: #687383; border-top: 1px solid #EEF2F6;">Saldo pendiente</td>
                                <td style="padding: 7px 0; text-align: right; font-weight: 600; color: #182230; border-top: 1px solid #EEF2F6;">Bs. {{ $pagoReg['saldo_pendiente_bs'] }}</td>
                            </tr>
                            <tr>
                                <td style="padding: 7px 0; color: #687383; border-top: 1px solid #EEF2F6;">Movimiento de inventario</td>
                                <td style="padding: 7px 0; text-align: right; font-weight: 600; color: #1E3A5F; border-top: 1px solid #EEF2F6;" class="code-mono">
                                    {{ ! empty($pagoReg['codigo_sal']) ? $pagoReg['codigo_sal'] : 'Reserva vigente' }}
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px;">
                    <button
                        type="button"
                        onclick="document.getElementById('modalPagoRegistrado').classList.remove('open')"
                        style="height: 52px; border-radius: 12px; border: none; background: #F1F3F6; color: #465162; font-family: var(--font-sans); font-size: 14px; font-weight: 600; cursor: pointer;"
                    >
                        Volver a Órdenes Pendientes
                    </button>
                    <a
                        href="{{ route('caja.comprobantes.show', ['cobro' => $pagoReg['id_cobro'], 'auto_print' => 1]) }}"
                        style="height: 52px; border-radius: 12px; background: #1E3A5F; color: #FFFFFF; font-size: 14px; font-weight: 600; text-decoration: none; display: inline-flex; align-items: center; justify-content: center;"
                    >
                        Imprimir Ticket
                    </a>
                </div>
            </div>
        </div>
    @endif
@endsection

@push('scripts')
<script>
    function fmtBsTicket(valor) {
        const num = Number.isFinite(Number(valor)) ? Number(valor) : 0;
        const neg = num < 0;
        const parts = Math.abs(num).toFixed(2).split('.');
        parts[0] = parts[0].replace(/\B(?=(\d{3})+(?!\d))/g, '.');
        return (neg ? '-' : '') + 'Bs. ' + parts[0] + ',' + parts[1];
    }

    function fmtNumTicket(valor) {
        const num = Number.isFinite(Number(valor)) ? Number(valor) : 0;
        const parts = Math.abs(num).toFixed(2).split('.');
        parts[0] = parts[0].replace(/\B(?=(\d{3})+(?!\d))/g, '.');
        return parts[0] + ',' + parts[1];
    }

    function crearFilaTicket(izquierda, derecha, extraStyle) {
        const row = document.createElement('div');
        row.className = 'tk-row';
        if (extraStyle) row.setAttribute('style', extraStyle);

        const spanL = document.createElement('span');
        spanL.textContent = izquierda;

        const spanR = document.createElement('span');
        spanR.textContent = derecha;
        spanR.style.whiteSpace = 'nowrap';

        row.appendChild(spanL);
        row.appendChild(spanR);
        return row;
    }

    const TASA_USD_CAJA = {{ (float) $tasaUsd }};
    let importeReembolsoActualBs = 0;

    function actualizarEquivalenteUsdReembolso() {
        const metodo = document.getElementById('reem_metodo')?.value || 'Efectivo BOB';
        const usdInfo = document.getElementById('reem_usd_info');
        const usdVal = document.getElementById('reem_usd_val');

        if (usdInfo && usdVal) {
            if (metodo === 'Efectivo USD' && TASA_USD_CAJA > 0) {
                usdVal.textContent = '$us ' + fmtNumTicket(importeReembolsoActualBs / TASA_USD_CAJA);
                usdInfo.style.display = 'block';
            } else {
                usdInfo.style.display = 'none';
            }
        }
    }

    function limpiarErrorRefReembolso() {
        const refInp = document.getElementById('reem_referencia');
        const refErr = document.getElementById('reem_ref_err');
        if (refInp) refInp.style.borderColor = '';
        if (refErr) { refErr.textContent = ''; refErr.style.display = 'none'; }
    }

    function actualizarCamposMetodoReembolso() {
        const metodo = document.getElementById('reem_metodo')?.value || 'Efectivo BOB';
        const refGroup = document.getElementById('reem_ref_group');
        const refInp = document.getElementById('reem_referencia');
        const requiereRef = metodo === 'QR' || metodo === 'Transferencia';

        if (refGroup) refGroup.style.display = requiereRef ? 'flex' : 'none';
        if (refInp) {
            refInp.required = requiereRef;
            if (!requiereRef) {
                refInp.value = '';
                limpiarErrorRefReembolso();
            }
        }
        actualizarEquivalenteUsdReembolso();
    }

    function abrirModalEjecutarReembolso(data) {
        cerrarModalesCobro();
        document.getElementById('reem_codigo_aut').textContent = data.codigo_aut || 'AUT';
        document.getElementById('reem_sub').textContent = 'Desembolso único autorizado · al confirmar la orden pasará a Anulada.';
        document.getElementById('reem_doc_origen').textContent = data.documento_origen || '—';
        document.getElementById('reem_cliente').textContent = data.cliente_nombre || 'Cliente en caja';

        importeReembolsoActualBs = Number(data.importe_devolver_bs || 0);
        document.getElementById('reem_importe_label').textContent = fmtBsTicket(importeReembolsoActualBs);
        const montoReadonly = document.getElementById('reem_monto_readonly');
        if (montoReadonly) {
            montoReadonly.textContent = fmtBsTicket(importeReembolsoActualBs);
        }
        document.getElementById('reem_aprobado_por').textContent = data.administrador || 'Administrador';
        document.getElementById('reem_just_aprobacion').textContent = data.justificacion_decision || 'Autorización aprobada por Administración.';

        const metodoEl = document.getElementById('reem_metodo');
        if (metodoEl) {
            metodoEl.value = 'Efectivo BOB';
        }
        const refEl = document.getElementById('reem_referencia');
        if (refEl) {
            refEl.value = '';
        }
        limpiarErrorRefReembolso();
        actualizarCamposMetodoReembolso();

        const form = document.getElementById('formEjecutarReembolso');
        if (form) {
            form.action = data.url_ejecutar || '';
            delete form.dataset.submitting;
        }
        document.getElementById('modalEjecutarReembolso').classList.add('open');
    }

    document.getElementById('formEjecutarReembolso')?.addEventListener('submit', function (ev) {
        const metodo = document.getElementById('reem_metodo')?.value || 'Efectivo BOB';
        const refEl = document.getElementById('reem_referencia');
        const refErr = document.getElementById('reem_ref_err');

        if ((metodo === 'QR' || metodo === 'Transferencia') && (!refEl || !refEl.value.trim())) {
            ev.preventDefault();
            if (refEl) refEl.style.borderColor = '#EF4444';
            if (refErr) {
                refErr.textContent = 'La referencia electrónica es obligatoria para devoluciones por ' + metodo + '.';
                refErr.style.display = 'block';
            }
            refEl?.focus();
        }
    });

    function abrirModalEstadoAutReembolso(data) {
        cerrarModalesCobro();
        document.getElementById('est_aut_codigo').textContent = data.codigo_aut || 'AUT';
        document.getElementById('est_aut_doc').textContent = data.documento_origen || '—';
        document.getElementById('est_aut_cliente').textContent = data.cliente_nombre || 'Cliente en caja';
        document.getElementById('est_aut_fecha_sol').textContent = data.fecha_solicitud || '—';
        document.getElementById('est_aut_solicitante').textContent = data.solicitante || 'Cajero';
        document.getElementById('est_aut_just_sol').textContent = data.justificacion_solicitud || '—';

        const banner = document.getElementById('est_aut_banner');
        const sub = document.getElementById('est_aut_sub');
        const decBox = document.getElementById('est_aut_decision_box');
        const decKicker = document.getElementById('est_aut_dec_kicker');
        const egrBox = document.getElementById('est_aut_egreso_box');
        const btnComp = document.getElementById('est_aut_btn_comprobante');

        decBox.style.display = 'none';
        egrBox.style.display = 'none';
        btnComp.style.display = 'none';

        if (data.estado === 'Pendiente') {
            sub.textContent = 'Solicitud enviada al Administrador en espera de resolución.';
            banner.style.background = '#FFFBEB';
            banner.style.border = '1px solid #FDE68A';
            banner.style.color = '#92400E';
            banner.textContent = 'Estado: Pendiente de aprobación administrativa. No es necesario volver a enviar otra solicitud.';
        } else if (data.estado === 'Ejecutada') {
            sub.textContent = 'Reembolso aprobado y desembolsado correctamente en Caja.';
            banner.style.background = '#ECFDF3';
            banner.style.border = '1px solid #BBF7D0';
            banner.style.color = '#166534';
            banner.textContent = 'Estado: Reembolso ejecutado. La devolución ya fue registrada y descontada en el arqueo.';

            decBox.style.display = 'flex';
            decKicker.textContent = 'APROBADO POR ADMINISTRACIÓN';
            document.getElementById('est_aut_admin').textContent = data.administrador || 'Administrador';
            document.getElementById('est_aut_fecha_res').textContent = data.fecha_resolucion || '—';
            document.getElementById('est_aut_just_dec').textContent = data.justificacion_decision || 'Aprobado por Administración.';

            if (data.egreso) {
                egrBox.style.display = 'flex';
                document.getElementById('est_aut_egr_metodo').textContent = data.egreso.metodo || 'Reembolso';
                document.getElementById('est_aut_egr_monto').textContent = fmtBsTicket(data.egreso.monto_bs);
                let meta = 'Ejecutado el ' + (data.egreso.fecha_hora || '—') + ' por ' + (data.egreso.cajero || 'Cajero');
                if (data.egreso.referencia) {
                    meta += ' · Ref: ' + data.egreso.referencia;
                }
                document.getElementById('est_aut_egr_meta').textContent = meta;
                if (data.egreso.url_comprobante) {
                    btnComp.href = data.egreso.url_comprobante;
                    btnComp.style.display = 'inline-flex';
                }
            }
        } else {
            sub.textContent = 'La solicitud de reembolso fue rechazada por Administración.';
            banner.style.background = '#FEF2F2';
            banner.style.border = '1px solid #FECACA';
            banner.style.color = '#991B1B';
            banner.textContent = 'Estado: Rechazada. Esta orden ya cuenta con decisión administrativa registrada y no admite nuevas solicitudes.';

            decBox.style.display = 'flex';
            decKicker.textContent = 'MOTIVO DEL RECHAZO';
            document.getElementById('est_aut_admin').textContent = data.administrador || 'Administrador';
            document.getElementById('est_aut_fecha_res').textContent = data.fecha_resolucion || '—';
            document.getElementById('est_aut_just_dec').textContent = data.justificacion_decision || 'Sin detalle registrado.';
        }

        document.getElementById('modalEstadoAutReembolso').classList.add('open');
    }

    function abrirModalSolicitarReembolso(data) {
        cerrarModalesCobro();
        document.getElementById('sol_reem_doc').textContent = data.documento_origen;
        document.getElementById('sol_reem_cliente').textContent = data.cliente_nombre;
        document.getElementById('sol_reem_cliente_doc').textContent = data.cliente_doc || '';
        document.getElementById('sol_reem_monto').textContent = 'Bs. ' + data.monto_bs;

        const pillFin = document.getElementById('sol_reem_est_fin');
        pillFin.textContent = 'Financiero: ' + data.estado_financiero;
        if (data.estado_financiero === 'Anticipo Recibido') {
            pillFin.style.background = '#FFF4E5';
            pillFin.style.color = '#B65D12';
        } else {
            pillFin.style.background = '#ECFDF3';
            pillFin.style.color = '#167647';
        }

        const pillTec = document.getElementById('sol_reem_est_tec');
        pillTec.textContent = 'Técnico: ' + (data.estado_tecnico || 'No aplica');

        const pillEnt = document.getElementById('sol_reem_est_ent');
        pillEnt.textContent = 'Entrega: ' + (data.estado_entrega || 'Pendiente');
        if (data.estado_entrega === 'Entregada') {
            pillEnt.style.background = '#ECFDF3';
            pillEnt.style.color = '#167647';
        } else {
            pillEnt.style.background = '#FFF4E5';
            pillEnt.style.color = '#B65D12';
        }

        document.getElementById('sol_reem_input_doc').value = data.documento_origen;
        document.getElementById('sol_reem_just').value = '';
        document.getElementById('modalSolicitarReembolso').classList.add('open');
    }

    function abrirModalTicket(tk) {
        cerrarModalesCobro();
        document.getElementById('tkModalSub').textContent = 'Comprobante de control interno · ' + tk.doc_codigo;
        document.getElementById('tkDocLabel').textContent = (tk.doc_label || 'Orden Maestra') + ':';
        document.getElementById('tkDocCodigo').textContent = tk.doc_codigo;

        const salRow = document.getElementById('tkSalRow');
        if (tk.codigo_sal) {
            salRow.style.display = 'flex';
            document.getElementById('tkCodigoSal').textContent = tk.codigo_sal;
        } else {
            salRow.style.display = 'none';
        }

        document.getElementById('tkFechaHora').textContent = tk.fecha_hora;
        document.getElementById('tkCajero').textContent = tk.cajero;
        document.getElementById('tkCliente').textContent = tk.cliente_nombre;
        document.getElementById('tkClienteDoc').textContent = tk.cliente_ci_nit;

        const itemsList = document.getElementById('tkItemsList');
        itemsList.innerHTML = '';
        (tk.items || []).forEach(function (item) {
            const wrap = document.createElement('div');
            const top = crearFilaTicket(item.cantidad + 'x ' + item.descripcion, fmtBsTicket(item.importe_bs), 'font-weight: 600;');
            const sku = document.createElement('div');
            sku.style.fontSize = '9px';
            sku.style.color = '#6B7280';
            sku.textContent = item.sku || '';
            wrap.appendChild(top);
            if (item.sku) wrap.appendChild(sku);
            itemsList.appendChild(wrap);
        });

        document.getElementById('tkSubtotal').textContent = fmtBsTicket(tk.subtotal_bs);

        const descRow = document.getElementById('tkDescuentoRow');
        if (Number(tk.descuento_bs) > 0) {
            descRow.style.display = 'flex';
            document.getElementById('tkDescuento').textContent = '-' + fmtBsTicket(tk.descuento_bs);
        } else {
            descRow.style.display = 'none';
        }

        document.getElementById('tkTotalPagar').textContent = fmtBsTicket(tk.total_pagar_bs);
        document.getElementById('tkOperacion').textContent = 'OPERACIÓN: ' + tk.tipo_operacion;

        const metodosList = document.getElementById('tkMetodosList');
        metodosList.innerHTML = '';

        if (Number(tk.monto_usd_fisico) > 0) {
            metodosList.appendChild(crearFilaTicket(
                'Efectivo USD ($us ' + fmtNumTicket(tk.monto_usd_fisico) + ' × ' + fmtNumTicket(tk.tasa_usd) + ')',
                fmtBsTicket(tk.monto_usd_en_bs)
            ));
        }
        if (Number(tk.monto_bs_efectivo) > 0) {
            metodosList.appendChild(crearFilaTicket('Efectivo BOB', fmtBsTicket(tk.monto_bs_efectivo)));
        }
        if (Number(tk.monto_qr_bs) > 0) {
            metodosList.appendChild(crearFilaTicket('Pago QR', fmtBsTicket(tk.monto_qr_bs)));
        }
        if (Number(tk.monto_transferencia_bs) > 0) {
            metodosList.appendChild(crearFilaTicket('Transferencia', fmtBsTicket(tk.monto_transferencia_bs)));
        }
        if (tk.referencia_electronica) {
            metodosList.appendChild(crearFilaTicket('Ref. Electrónica', tk.referencia_electronica, 'font-size: 9.5px; color: #6B7280;'));
        }
        if (Number(tk.cambio_entregado_bs) > 0) {
            metodosList.appendChild(crearFilaTicket('Cambio entregado', fmtBsTicket(tk.cambio_entregado_bs)));
        }

        const saldoPos = Number(tk.saldo_pendiente_bs) >= 0.01;
        metodosList.appendChild(crearFilaTicket(
            'Saldo Pendiente',
            fmtBsTicket(tk.saldo_pendiente_bs),
            'font-weight: 700; margin-top: 3px; color: ' + (saldoPos ? '#B65D12' : '#167647') + ';'
        ));

        document.getElementById('tkBtnImprimir').href = tk.url_imprimir;
        document.getElementById('modalVistaPreviaTicket').classList.add('open');
    }

    function cerrarModalesCobro() {
        document.getElementById('modalEjecutarReembolso').classList.remove('open');
        document.getElementById('modalEstadoAutReembolso').classList.remove('open');
        document.getElementById('modalSolicitarReembolso').classList.remove('open');
        document.getElementById('modalVistaPreviaTicket').classList.remove('open');
    }

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') cerrarModalesCobro();
    });
</script>
@endpush
