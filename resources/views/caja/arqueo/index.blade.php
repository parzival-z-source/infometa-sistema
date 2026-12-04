@extends('layouts.app')

@section('title', 'Arqueo y Cierre de Caja Diario — InfoMeta')
@section('breadcrumb-parent', 'Caja')
@section('breadcrumb-current', 'Arqueo de Caja')

@section('content')
    @php
        $tasaService = app(\App\Services\TasaCambioService::class);
        $tasaHoy = $tasaService->obtenerTasaHoy();
        $tasaVigente = $tasaHoy ?? $tasaService->obtenerTasaVigente();
        $tasaUsd = $tasaVigente ? (float) $tasaVigente->tasa_usd : 0.0;

        $mesesCortos = [
            1 => 'ene', 2 => 'feb', 3 => 'mar', 4 => 'abr',
            5 => 'may', 6 => 'jun', 7 => 'jul', 8 => 'ago',
            9 => 'sep', 10 => 'oct', 11 => 'nov', 12 => 'dic',
        ];
        $ahora = now();
        $fechaHoraActual = $ahora->format('d') . ' ' . $mesesCortos[(int) $ahora->format('n')] . ' ' . $ahora->format('Y') . ' · ' . $ahora->format('H:i');

        $cajeroNombre = Auth::user()->nombre_completo ?? 'Cajero';

        $fondoInicialBob = $turnoAbierto ? (float) $turnoAbierto->monto_inicial_bob : 0.0;
        $fondoInicialUsd = $turnoAbierto ? (float) $turnoAbierto->monto_inicial_usd : 0.0;

        $efectivoBobCobrado = $resumen ? (float) $resumen['efectivo_bob_cobrado'] : 0.0;
        $cambioEntregadoBob = $resumen ? (float) $resumen['cambio_entregado_bob'] : 0.0;
        $reembolsosEfectivoBob = $resumen ? (float) $resumen['reembolsos_efectivo_bob'] : 0.0;
        $efectivoBobNeto = $resumen
            ? (float) ($resumen['efectivo_bob_neto'] ?? round($efectivoBobCobrado - $cambioEntregadoBob - $reembolsosEfectivoBob, 2))
            : 0.0;

        $efectivoUsdCobrado = $resumen ? (float) $resumen['efectivo_usd_cobrado'] : 0.0;
        $reembolsosEfectivoUsd = $resumen ? (float) $resumen['reembolsos_efectivo_usd'] : 0.0;
        $efectivoUsdNeto = $resumen
            ? (float) ($resumen['efectivo_usd_neto'] ?? round($efectivoUsdCobrado - $reembolsosEfectivoUsd, 2))
            : 0.0;
        $efectivoUsdNetoEnBs = round($efectivoUsdNeto * $tasaUsd, 2);

        $qrBsCobrado = $resumen ? (float) $resumen['qr_bs_cobrado'] : 0.0;
        $reembolsosQrBs = $resumen ? (float) $resumen['reembolsos_qr_bs'] : 0.0;
        $qrBsNeto = $resumen
            ? (float) ($resumen['qr_bs_neto'] ?? round($qrBsCobrado - $reembolsosQrBs, 2))
            : 0.0;

        $transferenciaBsCobrado = $resumen ? (float) $resumen['transferencia_bs_cobrado'] : 0.0;
        $reembolsosTransferenciaBs = $resumen ? (float) $resumen['reembolsos_transferencia_bs'] : 0.0;
        $transferenciaBsNeto = $resumen
            ? (float) ($resumen['transferencia_bs_neto'] ?? round($transferenciaBsCobrado - $reembolsosTransferenciaBs, 2))
            : 0.0;

        $cobrosBrutosBs = $resumen ? (float) ($resumen['cobros_brutos_bs'] ?? $resumen['total_ingresos_bs']) : 0.0;
        $totalReembolsosBs = $resumen ? (float) $resumen['total_reembolsos_bs'] : 0.0;
        $ingresosNetosBs = $resumen
            ? (float) ($resumen['ingresos_netos_bs'] ?? round($cobrosBrutosBs - $totalReembolsosBs, 2))
            : 0.0;

        $efectivoEsperadoBob = $resumen ? (float) $resumen['efectivo_esperado_bob'] : 0.0;
        $efectivoEsperadoUsd = $resumen ? (float) $resumen['efectivo_esperado_usd'] : 0.0;

        $arqueoConfig = [
            'esperadoBob' => $efectivoEsperadoBob,
            'esperadoUsd' => $efectivoEsperadoUsd,
            'tasaUsd' => $tasaUsd,
        ];
        $arqueoConfigJson = json_encode($arqueoConfig, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT);
    @endphp

    <style>
        .arq-page {
            display: flex;
            flex-direction: column;
            gap: 20px;
        }

        /* Encabezado */
        .arq-header {
            display: flex;
            flex-direction: column;
            gap: 4px;
        }

        .arq-title {
            font-size: 30px;
            font-weight: 700;
            color: #192D3D;
            line-height: 1.2;
            letter-spacing: -0.02em;
            margin: 0;
        }

        .arq-subtitle {
            font-size: 13px;
            color: #72808E;
            margin: 0;
        }

        /* Barra de contexto del turno */
        .arq-context-bar {
            background-color: #FFFFFF;
            border: 1px solid #E2E8EE;
            border-radius: 8px;
            padding: 16px 20px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
            flex-wrap: wrap;
            box-shadow: var(--shadow-card);
        }

        .arq-ctx-items {
            display: flex;
            align-items: center;
            gap: 28px;
            flex-wrap: wrap;
        }

        .arq-ctx-item {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            font-size: 13.5px;
            font-weight: 500;
            color: #192D3D;
        }

        .arq-ctx-item svg {
            color: #72808E;
            flex-shrink: 0;
        }

        .arq-status-pill {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            font-size: 13px;
            font-weight: 600;
            padding: 5px 12px;
            border-radius: 9999px;
            white-space: nowrap;
        }

        .arq-status-pill.open {
            background-color: #E8F5F0;
            color: #228269;
        }

        .arq-status-pill.closed {
            background-color: #FFF4E5;
            color: #B65D12;
        }

        .arq-status-dot {
            width: 8px;
            height: 8px;
            border-radius: 50%;
            background-color: currentColor;
            display: inline-block;
        }

        /* Grid principal 2 columnas iguales */
        .arq-main-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 24px;
            align-items: stretch;
        }

        .arq-card {
            background-color: #FFFFFF;
            border: 1px solid #E2E8EE;
            border-radius: 12px;
            padding: 28px;
            display: flex;
            flex-direction: column;
            gap: 22px;
            box-shadow: var(--shadow-card);
        }

        .arq-card-head {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .arq-card-icon {
            width: 36px;
            height: 36px;
            border-radius: 8px;
            background-color: #EDF2F8;
            color: #1A3459;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }

        .arq-card-title {
            font-size: 18px;
            font-weight: 600;
            color: #192D3D;
            line-height: 1.25;
            margin: 0;
        }

        .arq-card-subtitle {
            font-size: 12px;
            color: #72808E;
            margin: 2px 0 0 0;
        }

        /* Bloque fondo inicial */
        .arq-fondo-box {
            display: flex;
            flex-direction: column;
            gap: 6px;
            padding-bottom: 16px;
            border-bottom: 1px solid #E2E8EE;
        }

        .arq-fondo-title {
            font-size: 16px;
            font-weight: 600;
            color: #192D3D;
        }

        .arq-fondo-lines {
            display: flex;
            flex-direction: column;
            gap: 3px;
            font-size: 13px;
            color: #72808E;
        }

        .arq-fondo-lines strong {
            color: #192D3D;
            font-weight: 600;
        }

        /* Desglose por método de pago */
        .arq-method-list {
            display: flex;
            flex-direction: column;
        }

        .arq-method-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            padding: 15px 0;
            border-bottom: 1px solid #E2E8EE;
        }

        .arq-method-left {
            display: flex;
            align-items: center;
            gap: 12px;
            color: #192D3D;
            font-size: 14px;
            font-weight: 500;
            min-width: 0;
        }

        .arq-method-left svg {
            color: #72808E;
            flex-shrink: 0;
        }

        .arq-method-right {
            text-align: right;
            flex-shrink: 0;
        }

        .arq-method-amount {
            font-size: 17px;
            font-weight: 600;
            color: #192D3D;
            line-height: 1.2;
            font-variant-numeric: tabular-nums;
        }

        .arq-method-sub {
            font-size: 11px;
            color: rgba(25, 45, 61, 0.68);
            margin-top: 2px;
            font-variant-numeric: tabular-nums;
        }

        /* Caja destacada de Total */
        .arq-total-box {
            background-color: #EDF2F8;
            border-radius: 8px;
            padding: 18px 20px;
            display: flex;
            flex-direction: column;
            gap: 10px;
            margin-top: auto;
        }

        .arq-total-breakdown {
            display: flex;
            flex-direction: column;
            gap: 6px;
            padding-bottom: 10px;
            border-bottom: 1px solid #D5E2F2;
        }

        .arq-total-line {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            font-size: 13px;
            color: #425466;
            font-variant-numeric: tabular-nums;
        }

        .arq-total-line strong {
            font-weight: 600;
            color: #192D3D;
        }

        .arq-total-line.is-refund strong {
            color: #B91C1C;
        }

        .arq-total-net-row {
            display: flex;
            flex-direction: column;
            gap: 4px;
        }

        .arq-total-label {
            font-size: 16px;
            font-weight: 600;
            color: #1A3459;
            text-align: left;
        }

        .arq-total-value {
            font-size: 30px;
            font-weight: 700;
            color: #1A3459;
            text-align: right;
            line-height: 1.15;
            font-variant-numeric: tabular-nums;
        }

        .arq-footnote {
            font-size: 11px;
            color: #72808E;
            line-height: 1.45;
            margin: 0;
        }

        /* Formulario Declaración de Caja */
        .arq-form {
            display: flex;
            flex-direction: column;
            gap: 18px;
            flex: 1;
        }

        .arq-inputs-stack {
            display: flex;
            flex-direction: column;
            gap: 16px;
        }

        .arq-field-group {
            display: flex;
            flex-direction: column;
            gap: 6px;
        }

        .arq-field-label {
            font-size: 13px;
            font-weight: 600;
            color: #192D3D;
        }

        .arq-money-box {
            height: 84px;
            border: 1.5px solid #1A3459;
            border-radius: 8px;
            background-color: #FFFFFF;
            padding: 0 20px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            transition: box-shadow 0.15s ease, border-color 0.15s ease;
        }

        .arq-money-box:focus-within {
            box-shadow: 0 0 0 3px rgba(26, 52, 89, 0.14);
        }

        .arq-money-box.has-error {
            border-color: #B91C1C;
            box-shadow: 0 0 0 3px rgba(185, 28, 28, 0.12);
        }

        .arq-money-prefix {
            font-size: 19px;
            font-weight: 500;
            color: #72808E;
            flex-shrink: 0;
            user-select: none;
        }

        .arq-money-input {
            width: 100%;
            border: none;
            outline: none;
            background: transparent;
            text-align: right;
            font-size: 36px;
            font-weight: 600;
            color: #1A3459;
            font-family: inherit;
            font-variant-numeric: tabular-nums;
            line-height: 1.1;
            -moz-appearance: textfield;
        }

        .arq-money-input::-webkit-outer-spin-button,
        .arq-money-input::-webkit-inner-spin-button {
            -webkit-appearance: none;
            margin: 0;
        }

        .arq-field-help {
            font-size: 11.5px;
            color: #72808E;
        }

        /* Comparativo en vivo */
        .arq-compare-wrap {
            display: flex;
            flex-direction: column;
            gap: 10px;
        }

        .arq-compare-status {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            font-size: 14px;
            font-weight: 600;
        }

        .arq-compare-status.ok {
            color: #228269;
        }

        .arq-compare-status.diff {
            color: #B91C1C;
        }

        .arq-compare-box {
            border-radius: 10px;
            padding: 12px 16px;
            transition: background-color 0.2s ease, color 0.2s ease;
        }

        .arq-compare-box.ok {
            background-color: #CFE6D9;
            color: #228269;
        }

        .arq-compare-box.diff {
            background-color: #FEF2F2;
            color: #B91C1C;
            border: 1px solid #FECACA;
        }

        .arq-compare-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 13px;
        }

        .arq-compare-table th {
            text-align: left;
            font-size: 11.5px;
            font-weight: 600;
            padding: 0 6px 8px 6px;
            border-bottom: 1px solid rgba(0, 0, 0, 0.08);
            opacity: 0.85;
        }

        .arq-compare-table th:not(:first-child),
        .arq-compare-table td:not(:first-child) {
            text-align: right;
            font-variant-numeric: tabular-nums;
        }

        .arq-compare-table td {
            padding: 7px 6px;
            font-weight: 600;
        }

        .arq-compare-table tbody tr:first-child td {
            border-bottom: 1px solid rgba(0, 0, 0, 0.06);
        }

        /* Justificación condicional */
        .arq-justif-wrap {
            display: none;
            flex-direction: column;
            gap: 8px;
            background-color: #FFFBEB;
            border: 1px solid #FDE68A;
            border-radius: 10px;
            padding: 14px 16px;
        }

        .arq-justif-wrap.visible {
            display: flex;
        }

        .arq-justif-label {
            font-size: 13px;
            font-weight: 600;
            color: #92400E;
        }

        .arq-justif-textarea {
            width: 100%;
            border: 1px solid #D97706;
            border-radius: 8px;
            padding: 10px 12px;
            font-size: 13px;
            color: #192D3D;
            background-color: #FFFFFF;
            font-family: inherit;
            resize: vertical;
            min-height: 76px;
            outline: none;
        }

        .arq-justif-textarea:focus {
            box-shadow: 0 0 0 3px rgba(217, 119, 6, 0.16);
        }

        .arq-inline-error {
            display: none;
            font-size: 12px;
            font-weight: 600;
            color: #B91C1C;
            background-color: #FEF2F2;
            border: 1px solid #FECACA;
            border-radius: 8px;
            padding: 9px 12px;
        }

        .arq-inline-error.visible {
            display: block;
        }

        /* Línea de reembolsos */
        .arq-reembolso-line {
            font-size: 14px;
            font-weight: 600;
            color: #228269;
            display: flex;
            align-items: center;
            gap: 6px;
        }

        /* Pie de tarjeta */
        .arq-card-footer {
            border-top: 1px solid #E2E8EE;
            padding-top: 20px;
            margin-top: auto;
            display: flex;
            flex-direction: column;
            gap: 12px;
        }

        .arq-btn-submit {
            width: 100%;
            min-height: 54px;
            background-color: #1A3459;
            color: #FFFFFF;
            font-size: 14px;
            font-weight: 600;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            padding: 12px 20px;
            transition: background-color 0.15s ease, transform 0.1s ease;
        }

        .arq-btn-submit:hover {
            background-color: #142847;
        }

        .arq-btn-submit:active {
            transform: scale(0.995);
        }

        /* Modal Confirmación de Cierre */
        .arq-modal-backdrop {
            position: fixed;
            inset: 0;
            background-color: rgba(18, 29, 48, 0.56);
            backdrop-filter: blur(2px);
            display: none;
            align-items: center;
            justify-content: center;
            padding: 20px;
            z-index: 1050;
        }

        .arq-modal-backdrop.open {
            display: flex;
        }

        .arq-modal-card {
            width: 100%;
            max-width: 560px;
            background-color: #FFFFFF;
            border: 1px solid #E8E9EC;
            border-radius: 20px;
            padding: 36px;
            box-shadow: 0 24px 60px rgba(15, 23, 42, 0.24);
            display: flex;
            flex-direction: column;
            align-items: center;
            text-align: center;
            gap: 16px;
        }

        .arq-modal-badge {
            width: 60px;
            height: 60px;
            border-radius: 9999px;
            background-color: #FFF5E3;
            color: #D58A15;
            font-size: 34px;
            font-weight: 600;
            display: flex;
            align-items: center;
            justify-content: center;
            line-height: 1;
        }

        .arq-modal-title {
            font-size: 26px;
            font-weight: 600;
            color: #202124;
            margin: 0;
            line-height: 1.25;
        }

        .arq-modal-text {
            font-size: 14.5px;
            color: #4B5563;
            line-height: 1.6;
            margin: 0;
            max-width: 440px;
        }

        .arq-modal-text strong {
            color: #192D3D;
            font-weight: 700;
        }

        .arq-modal-diff-note {
            display: none;
            width: 100%;
            background-color: #FEF2F2;
            border: 1px solid #FECACA;
            color: #B91C1C;
            border-radius: 10px;
            padding: 10px 14px;
            font-size: 12.5px;
            font-weight: 600;
            line-height: 1.45;
        }

        .arq-modal-diff-note.visible {
            display: block;
        }

        .arq-modal-meta {
            font-size: 11px;
            color: #72808E;
            margin: 0;
        }

        .arq-modal-actions {
            width: 100%;
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 16px;
            margin-top: 8px;
        }

        .arq-modal-btn-cancel {
            height: 50px;
            border-radius: 9px;
            border: none;
            background-color: #F1F2F4;
            color: #202124;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            transition: background-color 0.15s ease;
        }

        .arq-modal-btn-cancel:hover {
            background-color: #E5E7EB;
        }

        .arq-modal-btn-confirm {
            height: 50px;
            border-radius: 9px;
            border: none;
            background-color: #16325C;
            color: #FFFFFF;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            transition: background-color 0.15s ease;
        }

        .arq-modal-btn-confirm:hover {
            background-color: #102546;
        }

        .arq-modal-btn-confirm:disabled {
            opacity: 0.65;
            cursor: not-allowed;
        }

        /* Sección historial de últimos cierres */
        .arq-history-card {
            background-color: #FFFFFF;
            border: 1px solid #E2E8EE;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: var(--shadow-card);
        }

        .arq-history-head {
            padding: 18px 24px;
            border-bottom: 1px solid #E2E8EE;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
        }

        .arq-history-title {
            font-size: 15px;
            font-weight: 600;
            color: #192D3D;
            margin: 0;
        }

        .arq-empty-card {
            background-color: #FFFFFF;
            border: 1px solid #E2E8EE;
            border-radius: 12px;
            padding: 36px 28px;
            text-align: center;
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 14px;
            box-shadow: var(--shadow-card);
        }

        @media (max-width: 1024px) {
            .arq-main-grid {
                grid-template-columns: 1fr;
            }
        }

        @media (max-width: 640px) {
            .arq-card {
                padding: 20px;
            }

            .arq-money-input {
                font-size: 28px;
            }

            .arq-total-value {
                font-size: 26px;
            }

            .arq-modal-card {
                padding: 24px 20px;
            }

            .arq-modal-actions {
                grid-template-columns: 1fr;
            }
        }
    </style>

    <div class="arq-page">
        {{-- 1. Encabezado --}}
        <header class="arq-header">
            <h1 class="arq-title">Arqueo y Cierre de Caja Diario</h1>
            <p class="arq-subtitle">Revisa los ingresos del día y declara el efectivo para finalizar tu turno.</p>
        </header>

        {{-- Barra de Contexto del Turno --}}
        <section class="arq-context-bar" aria-label="Contexto del turno actual">
            <div class="arq-ctx-items">
                <div class="arq-ctx-item">
                    <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M3 21h18"></path>
                        <path d="M5 21V7l8-4v18"></path>
                        <path d="M19 21V11l-6-4"></path>
                        <path d="M9 9v.01"></path>
                        <path d="M9 12v.01"></path>
                        <path d="M9 15v.01"></path>
                        <path d="M9 18v.01"></path>
                    </svg>
                    <span>Alto San Pedro</span>
                </div>

                <div class="arq-ctx-item">
                    <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect>
                        <line x1="16" y1="2" x2="16" y2="6"></line>
                        <line x1="8" y1="2" x2="8" y2="6"></line>
                        <line x1="3" y1="10" x2="21" y2="10"></line>
                    </svg>
                    <span>{{ $fechaHoraActual }}</span>
                </div>

                <div class="arq-ctx-item">
                    <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <rect x="2" y="4" width="20" height="16" rx="2"></rect>
                        <path d="M6 12h4"></path>
                        <path d="M14 12h4"></path>
                        <path d="M2 8h20"></path>
                    </svg>
                    <span>Caja Principal · Turno del día</span>
                </div>
            </div>

            @if ($turnoAbierto)
                <span class="arq-status-pill open">
                    <span class="arq-status-dot" aria-hidden="true"></span>
                    Turno abierto
                </span>
            @else
                <span class="arq-status-pill closed">
                    <span class="arq-status-dot" aria-hidden="true"></span>
                    Sin turno abierto
                </span>
            @endif
        </section>

        @if (! $turnoAbierto)
            <section class="arq-empty-card">
                <div class="arq-card-icon" style="width: 48px; height: 48px;">
                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">
                        <rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect>
                        <path d="M7 11V7a5 5 0 0 1 10 0v4"></path>
                    </svg>
                </div>
                <h2 class="arq-card-title">No tienes un turno abierto para arquear</h2>
                <p class="arq-subtitle" style="max-width: 460px;">
                    Para realizar el arqueo y cierre diario primero debes iniciar tu jornada en Apertura de Turno.
                </p>
                <a href="{{ route('caja.turno') }}" class="btn btn-primary" style="margin-top: 4px;">
                    Ir a Apertura de Turno
                </a>
            </section>
        @else
            <div class="arq-main-grid">
                {{-- 2. Columna Izquierda — Tarjeta «Resumen del Sistema» --}}
                <section class="arq-card">
                    <div class="arq-card-head">
                        <div class="arq-card-icon" aria-hidden="true">
                            <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <rect x="2" y="3" width="20" height="14" rx="2" ry="2"></rect>
                                <line x1="8" y1="21" x2="16" y2="21"></line>
                                <line x1="12" y1="17" x2="12" y2="21"></line>
                            </svg>
                        </div>
                        <div>
                            <h2 class="arq-card-title">Resumen del Sistema</h2>
                            <p class="arq-card-subtitle">Ingresos registrados por el sistema hoy.</p>
                        </div>
                    </div>

                    {{-- Bloque Fondo inicial del turno --}}
                    <div class="arq-fondo-box">
                        <span class="arq-fondo-title">Fondo inicial del turno</span>
                        <div class="arq-fondo-lines">
                            <span>Fondo inicial BOB: <strong>Bs. {{ number_format($fondoInicialBob, 2, ',', '.') }}</strong></span>
                            <span>Fondo inicial USD: <strong>$us {{ number_format($fondoInicialUsd, 2, ',', '.') }}</strong></span>
                        </div>
                    </div>

                    {{-- Desglose neto por método de pago --}}
                    <div class="arq-method-list">
                        <div class="arq-method-row">
                            <div class="arq-method-left">
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <rect x="2" y="6" width="20" height="12" rx="2"></rect>
                                    <circle cx="12" cy="12" r="2.5"></circle>
                                    <path d="M6 12h.01M18 12h.01"></path>
                                </svg>
                                <span>Efectivo en BOB</span>
                            </div>
                            <div class="arq-method-right">
                                <div class="arq-method-amount">Bs. {{ number_format($efectivoBobNeto, 2, ',', '.') }}</div>
                                @if ($cambioEntregadoBob > 0 || $reembolsosEfectivoBob > 0)
                                    <div class="arq-method-sub">
                                        Cobrado Bs. {{ number_format($efectivoBobCobrado, 2, ',', '.') }}
                                        @if ($cambioEntregadoBob > 0)
                                            · Cambio -Bs. {{ number_format($cambioEntregadoBob, 2, ',', '.') }}
                                        @endif
                                        @if ($reembolsosEfectivoBob > 0)
                                            · <span style="color: #B91C1C; font-weight: 600;">Reembolso -Bs. {{ number_format($reembolsosEfectivoBob, 2, ',', '.') }}</span>
                                        @endif
                                    </div>
                                @endif
                            </div>
                        </div>

                        <div class="arq-method-row">
                            <div class="arq-method-left">
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <line x1="12" y1="2" x2="12" y2="22"></line>
                                    <path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"></path>
                                </svg>
                                <span>Efectivo en USD</span>
                            </div>
                            <div class="arq-method-right">
                                <div class="arq-method-amount">$us {{ number_format($efectivoUsdNeto, 2, ',', '.') }}</div>
                                <div class="arq-method-sub">
                                    Equiv. Bs. {{ number_format($efectivoUsdNetoEnBs, 2, ',', '.') }}
                                    @if ($reembolsosEfectivoUsd > 0)
                                        · <span style="color: #B91C1C; font-weight: 600;">Reembolso -$us {{ number_format($reembolsosEfectivoUsd, 2, ',', '.') }}</span>
                                    @endif
                                </div>
                            </div>
                        </div>

                        <div class="arq-method-row">
                            <div class="arq-method-left">
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <rect x="3" y="3" width="7" height="7" rx="1"></rect>
                                    <rect x="14" y="3" width="7" height="7" rx="1"></rect>
                                    <rect x="3" y="14" width="7" height="7" rx="1"></rect>
                                    <path d="M14 14h3v3h-3zM19 14h2v2h-2zM14 19h2v2h-2zM18 18h3v3h-3z"></path>
                                </svg>
                                <span>Pagos con QR</span>
                            </div>
                            <div class="arq-method-right">
                                <div class="arq-method-amount">Bs. {{ number_format($qrBsNeto, 2, ',', '.') }}</div>
                                @if ($reembolsosQrBs > 0)
                                    <div class="arq-method-sub">
                                        Cobrado Bs. {{ number_format($qrBsCobrado, 2, ',', '.') }} · <span style="color: #B91C1C; font-weight: 600;">Reembolso -Bs. {{ number_format($reembolsosQrBs, 2, ',', '.') }}</span>
                                    </div>
                                @endif
                            </div>
                        </div>

                        <div class="arq-method-row">
                            <div class="arq-method-left">
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M3 21h18"></path>
                                    <path d="M3 10h18"></path>
                                    <path d="M5 6l7-3 7 3"></path>
                                    <path d="M4 10v11"></path>
                                    <path d="M20 10v11"></path>
                                    <path d="M8 14v3"></path>
                                    <path d="M12 14v3"></path>
                                    <path d="M16 14v3"></path>
                                </svg>
                                <span>Transferencias Bancarias</span>
                            </div>
                            <div class="arq-method-right">
                                <div class="arq-method-amount">Bs. {{ number_format($transferenciaBsNeto, 2, ',', '.') }}</div>
                                @if ($reembolsosTransferenciaBs > 0)
                                    <div class="arq-method-sub">
                                        Cobrado Bs. {{ number_format($transferenciaBsCobrado, 2, ',', '.') }} · <span style="color: #B91C1C; font-weight: 600;">Reembolso -Bs. {{ number_format($reembolsosTransferenciaBs, 2, ',', '.') }}</span>
                                    </div>
                                @endif
                            </div>
                        </div>
                    </div>

                    {{-- Caja destacada de Resumen Financiero del Turno --}}
                    <div class="arq-total-box">
                        <div class="arq-total-breakdown">
                            <div class="arq-total-line">
                                <span>Cobros Brutos del Turno</span>
                                <strong>Bs. {{ number_format($cobrosBrutosBs, 2, ',', '.') }}</strong>
                            </div>
                            <div class="arq-total-line {{ $totalReembolsosBs > 0 ? 'is-refund' : '' }}">
                                <span>Reembolsos Autorizados</span>
                                <strong>{{ $totalReembolsosBs > 0 ? '- ' : '' }}Bs. {{ number_format($totalReembolsosBs, 2, ',', '.') }}</strong>
                            </div>
                        </div>
                        <div class="arq-total-net-row">
                            <span class="arq-total-label">Ingresos Netos del Turno</span>
                            <span class="arq-total-value">Bs. {{ number_format($ingresosNetosBs, 2, ',', '.') }}</span>
                        </div>
                    </div>

                    <p class="arq-footnote">El arqueo físico se compara únicamente con el efectivo neto en gaveta (fondo inicial + cobros en efectivo − cambios − reembolsos en efectivo).</p>
                </section>

                {{-- 3. Columna Derecha — Tarjeta «Declaración de Caja» --}}
                <section class="arq-card">
                    <div class="arq-card-head">
                        <div class="arq-card-icon" aria-hidden="true">
                            <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M16 4h2a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h2"></path>
                                <rect x="8" y="2" width="8" height="4" rx="1" ry="1"></rect>
                                <path d="M9 14l2 2 4-4"></path>
                            </svg>
                        </div>
                        <div>
                            <h2 class="arq-card-title">Declaración de Caja</h2>
                            <p class="arq-card-subtitle">Cuenta el dinero físico disponible en gaveta.</p>
                        </div>
                    </div>

                    <form id="formArqueoCierre" method="POST" action="{{ route('caja.arqueo.cerrar') }}" class="arq-form" novalidate>
                        @csrf

                        <div class="arq-inputs-stack">
                            {{-- Efectivo Físico BOB --}}
                            <div class="arq-field-group">
                                <label for="dec_bob" class="arq-field-label">Ingrese Efectivo Físico en BOB (Bolivianos)</label>
                                <div id="boxDecBob" class="arq-money-box">
                                    <span class="arq-money-prefix">Bs.</span>
                                    <input
                                        id="dec_bob"
                                        type="number"
                                        name="efectivo_declarado_bob"
                                        step="0.01"
                                        min="0"
                                        value="{{ old('efectivo_declarado_bob', number_format($efectivoEsperadoBob, 2, '.', '')) }}"
                                        class="arq-money-input"
                                        placeholder="0.00"
                                        required
                                    />
                                </div>
                                <span class="arq-field-help">Ingresa solo el efectivo en BOB. No incluyas QR ni transferencias.</span>
                            </div>

                            {{-- Efectivo Físico USD --}}
                            <div class="arq-field-group">
                                <label for="dec_usd" class="arq-field-label">Ingrese Efectivo Físico en USD (Dólares)</label>
                                <div id="boxDecUsd" class="arq-money-box">
                                    <span class="arq-money-prefix">$us</span>
                                    <input
                                        id="dec_usd"
                                        type="number"
                                        name="efectivo_declarado_usd"
                                        step="0.01"
                                        min="0"
                                        value="{{ old('efectivo_declarado_usd', number_format($efectivoEsperadoUsd, 2, '.', '')) }}"
                                        class="arq-money-input"
                                        placeholder="0.00"
                                        required
                                    />
                                </div>
                                <span class="arq-field-help">Ingresa solo el efectivo en USD. No incluyas QR ni transferencias.</span>
                            </div>
                        </div>

                        {{-- Comparativo en vivo --}}
                        <div class="arq-compare-wrap">
                            <div id="arqEstadoTitulo" class="arq-compare-status ok">
                                <span>✓ Caja Cuadrada</span>
                            </div>

                            <div id="arqCompareBox" class="arq-compare-box ok">
                                <table class="arq-compare-table">
                                    <thead>
                                        <tr>
                                            <th>Moneda</th>
                                            <th>Esperado</th>
                                            <th>Declarado</th>
                                            <th>Diferencia</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <tr>
                                            <td>BOB</td>
                                            <td>Bs. {{ number_format($efectivoEsperadoBob, 2, ',', '.') }}</td>
                                            <td id="tblDecBob">Bs. {{ number_format($efectivoEsperadoBob, 2, ',', '.') }}</td>
                                            <td id="tblDifBob">Bs. 0,00</td>
                                        </tr>
                                        <tr>
                                            <td>USD</td>
                                            <td>$us {{ number_format($efectivoEsperadoUsd, 2, ',', '.') }}</td>
                                            <td id="tblDecUsd">$us {{ number_format($efectivoEsperadoUsd, 2, ',', '.') }}</td>
                                            <td id="tblDifUsd">$us 0,00</td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>

                        {{-- Campo condicional de Justificación --}}
                        <div id="bloqueDescuadre" class="arq-justif-wrap">
                            <label for="justificacion_descuadre" class="arq-justif-label">Justificación del descuadre *</label>
                            <textarea
                                id="justificacion_descuadre"
                                name="justificacion_descuadre"
                                rows="3"
                                class="arq-justif-textarea"
                                placeholder="Explica el motivo de la diferencia detectada entre el efectivo esperado y el contado en gaveta..."
                            >{{ old('justificacion_descuadre') }}</textarea>
                        </div>

                        <div id="arqFormError" class="arq-inline-error" role="alert"></div>

                        {{-- Línea de reembolsos --}}
                        <div class="arq-reembolso-line" style="{{ $totalReembolsosBs > 0 ? 'color: #B91C1C; font-weight: 600;' : '' }}">
                            <span>Reembolsos autorizados del turno: {{ $totalReembolsosBs > 0 ? '- ' : '' }}Bs. {{ number_format($totalReembolsosBs, 2, ',', '.') }}</span>
                        </div>

                        {{-- Pie de tarjeta --}}
                        <div class="arq-card-footer">
                            <p class="arq-footnote">Al finalizar se generará el comprobante de cierre y se cerrará el turno actual.</p>
                            <button type="button" id="btnAbrirModalCierre" class="arq-btn-submit">
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <polyline points="6 9 6 2 18 2 18 9"></polyline>
                                    <path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"></path>
                                    <rect x="6" y="14" width="12" height="8"></rect>
                                </svg>
                                <span>Imprimir Cierre y Finalizar Turno</span>
                            </button>
                        </div>
                    </form>
                </section>
            </div>
        @endif

        {{-- Historial reciente de cierres del cajero --}}
        @if ($ultimosCierres->isNotEmpty())
            <section class="arq-history-card">
                <div class="arq-history-head">
                    <h2 class="arq-history-title">Últimos Cierres de Turno</h2>
                    <span class="badge badge-neutral">{{ $ultimosCierres->count() }} registros</span>
                </div>
                <div class="table-responsive">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Sesión</th>
                                <th>Fecha y Cierre</th>
                                <th>Declarado BOB / USD</th>
                                <th>Diferencia BOB / USD</th>
                                <th style="text-align: right;">Comprobante</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($ultimosCierres as $cie)
                                @php
                                    $hayDifHist = abs((float) $cie->diferencia_bob) >= 0.01 || abs((float) $cie->diferencia_usd) >= 0.01;
                                @endphp
                                <tr>
                                    <td><span class="code-mono">#{{ $cie->id_sesion }}</span></td>
                                    <td><span class="code-mono">{{ $cie->fecha->format('d/m/Y') }} · {{ substr((string) $cie->hora_cierre, 0, 5) }}</span></td>
                                    <td class="code-mono">
                                        Bs. {{ number_format((float) $cie->efectivo_declarado_bob, 2, ',', '.') }}
                                        /
                                        $us {{ number_format((float) $cie->efectivo_declarado_usd, 2, ',', '.') }}
                                    </td>
                                    <td>
                                        <span class="badge {{ $hayDifHist ? 'badge-danger' : 'badge-success' }}">
                                            Bs. {{ number_format((float) $cie->diferencia_bob, 2, ',', '.') }} / $us {{ number_format((float) $cie->diferencia_usd, 2, ',', '.') }}
                                        </span>
                                    </td>
                                    <td style="text-align: right;">
                                        <a href="{{ route('caja.arqueo.reporte', $cie->id_sesion) }}" class="btn btn-secondary btn-sm">
                                            Ver Reporte
                                        </a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </section>
        @endif
    </div>

    {{-- 4. Modal «¿Confirmar Cierre de Caja?» --}}
    @if ($turnoAbierto)
        <div id="modalConfirmarCierre" class="arq-modal-backdrop" role="dialog" aria-modal="true" aria-labelledby="modalCierreTitle">
            <div class="arq-modal-card">
                <div class="arq-modal-badge" aria-hidden="true">!</div>

                <h2 id="modalCierreTitle" class="arq-modal-title">¿Confirmar Cierre de Caja?</h2>

                <p class="arq-modal-text">
                    Estás a punto de cerrar el turno con un total declarado de
                    <strong id="modalTotalDeclaradoBs">Bs. 0,00</strong>
                    en efectivo. Esta acción no se puede deshacer.
                </p>

                <div id="modalDescuadreAviso" class="arq-modal-diff-note"></div>

                <p class="arq-modal-meta">{{ $cajeroNombre }} · Turno del día</p>

                <div class="arq-modal-actions">
                    <button type="button" id="btnCancelarModalCierre" class="arq-modal-btn-cancel">
                        Cancelar y Volver
                    </button>
                    <button type="button" id="btnConfirmarCerrarTurno" class="arq-modal-btn-confirm">
                        Sí, Cerrar Turno e Imprimir
                    </button>
                </div>
            </div>
        </div>
    @endif
@endsection

@if ($turnoAbierto)
@push('scripts')
<script>
    (function () {
        const ARQUEO_CFG = {!! $arqueoConfigJson !!};

        const form = document.getElementById('formArqueoCierre');
        const inputBob = document.getElementById('dec_bob');
        const inputUsd = document.getElementById('dec_usd');
        const boxBob = document.getElementById('boxDecBob');
        const boxUsd = document.getElementById('boxDecUsd');

        const estadoTitulo = document.getElementById('arqEstadoTitulo');
        const compareBox = document.getElementById('arqCompareBox');
        const tblDecBob = document.getElementById('tblDecBob');
        const tblDifBob = document.getElementById('tblDifBob');
        const tblDecUsd = document.getElementById('tblDecUsd');
        const tblDifUsd = document.getElementById('tblDifUsd');

        const bloqueDescuadre = document.getElementById('bloqueDescuadre');
        const txtJustificacion = document.getElementById('justificacion_descuadre');
        const errorBox = document.getElementById('arqFormError');

        const btnAbrirModal = document.getElementById('btnAbrirModalCierre');
        const modal = document.getElementById('modalConfirmarCierre');
        const modalTotalBs = document.getElementById('modalTotalDeclaradoBs');
        const modalDescuadreAviso = document.getElementById('modalDescuadreAviso');
        const btnCancelarModal = document.getElementById('btnCancelarModalCierre');
        const btnConfirmarCerrar = document.getElementById('btnConfirmarCerrarTurno');

        let enviando = false;

        function fmtNumero(valor) {
            const num = Number.isFinite(valor) ? valor : 0;
            const negativo = num < 0;
            const partes = Math.abs(num).toFixed(2).split('.');
            partes[0] = partes[0].replace(/\B(?=(\d{3})+(?!\d))/g, '.');
            return (negativo ? '-' : '') + partes[0] + ',' + partes[1];
        }

        function fmtDiferencia(valor, prefijo) {
            if (Math.abs(valor) < 0.01) {
                return prefijo + ' 0,00';
            }
            const signo = valor > 0 ? '+' : '-';
            return signo + prefijo + ' ' + fmtNumero(Math.abs(valor));
        }

        function ocultarError() {
            errorBox.textContent = '';
            errorBox.classList.remove('visible');
            boxBob.classList.remove('has-error');
            boxUsd.classList.remove('has-error');
        }

        function mostrarError(mensaje) {
            errorBox.textContent = mensaje;
            errorBox.classList.add('visible');
        }

        function calcularEstado() {
            const rawBob = inputBob.value.trim();
            const rawUsd = inputUsd.value.trim();
            const decBob = rawBob === '' ? 0 : parseFloat(rawBob);
            const decUsd = rawUsd === '' ? 0 : parseFloat(rawUsd);

            const valBob = Number.isFinite(decBob) && decBob >= 0 ? decBob : 0;
            const valUsd = Number.isFinite(decUsd) && decUsd >= 0 ? decUsd : 0;

            const difBob = Math.round((valBob - ARQUEO_CFG.esperadoBob) * 100) / 100;
            const difUsd = Math.round((valUsd - ARQUEO_CFG.esperadoUsd) * 100) / 100;
            const hayDescuadre = Math.abs(difBob) >= 0.01 || Math.abs(difUsd) >= 0.01;

            tblDecBob.textContent = 'Bs. ' + fmtNumero(valBob);
            tblDifBob.textContent = fmtDiferencia(difBob, 'Bs.');
            tblDecUsd.textContent = '$us ' + fmtNumero(valUsd);
            tblDifUsd.textContent = fmtDiferencia(difUsd, '$us');

            if (hayDescuadre) {
                estadoTitulo.className = 'arq-compare-status diff';
                estadoTitulo.innerHTML = '<span>! Descuadre detectado</span>';
                compareBox.className = 'arq-compare-box diff';
                bloqueDescuadre.classList.add('visible');
                txtJustificacion.required = true;
            } else {
                estadoTitulo.className = 'arq-compare-status ok';
                estadoTitulo.innerHTML = '<span>✓ Caja Cuadrada</span>';
                compareBox.className = 'arq-compare-box ok';
                bloqueDescuadre.classList.remove('visible');
                txtJustificacion.required = false;
            }

            const totalDeclaradoBs = Math.round((valBob + (valUsd * ARQUEO_CFG.tasaUsd)) * 100) / 100;

            return {
                rawBob: rawBob,
                rawUsd: rawUsd,
                valBob: valBob,
                valUsd: valUsd,
                difBob: difBob,
                difUsd: difUsd,
                hayDescuadre: hayDescuadre,
                totalDeclaradoBs: totalDeclaradoBs,
            };
        }

        function abrirModal() {
            ocultarError();
            const estado = calcularEstado();

            const bobInvalido = estado.rawBob === '' || !Number.isFinite(parseFloat(estado.rawBob)) || parseFloat(estado.rawBob) < 0;
            const usdInvalido = estado.rawUsd === '' || !Number.isFinite(parseFloat(estado.rawUsd)) || parseFloat(estado.rawUsd) < 0;

            if (bobInvalido) {
                boxBob.classList.add('has-error');
                mostrarError('Ingresa un monto válido mayor o igual a 0 para el efectivo físico en BOB.');
                inputBob.focus();
                return;
            }

            if (usdInvalido) {
                boxUsd.classList.add('has-error');
                mostrarError('Ingresa un monto válido mayor o igual a 0 para el efectivo físico en USD.');
                inputUsd.focus();
                return;
            }

            if (estado.hayDescuadre && txtJustificacion.value.trim() === '') {
                mostrarError('Existe un descuadre en el arqueo. Debes escribir la justificación obligatoria antes de cerrar el turno.');
                txtJustificacion.focus();
                return;
            }

            modalTotalBs.textContent = 'Bs. ' + fmtNumero(estado.totalDeclaradoBs);

            if (estado.hayDescuadre) {
                modalDescuadreAviso.textContent =
                    'Descuadre registrado — Diferencia BOB: ' + fmtDiferencia(estado.difBob, 'Bs.') +
                    ' · Diferencia USD: ' + fmtDiferencia(estado.difUsd, '$us') + '.';
                modalDescuadreAviso.classList.add('visible');
            } else {
                modalDescuadreAviso.textContent = '';
                modalDescuadreAviso.classList.remove('visible');
            }

            modal.classList.add('open');
        }

        function cerrarModal() {
            if (enviando) return;
            modal.classList.remove('open');
        }

        inputBob.addEventListener('input', function () {
            ocultarError();
            calcularEstado();
        });

        inputUsd.addEventListener('input', function () {
            ocultarError();
            calcularEstado();
        });

        txtJustificacion.addEventListener('input', ocultarError);

        btnAbrirModal.addEventListener('click', abrirModal);
        btnCancelarModal.addEventListener('click', cerrarModal);

        modal.addEventListener('click', function (ev) {
            if (ev.target === modal) {
                cerrarModal();
            }
        });

        document.addEventListener('keydown', function (ev) {
            if (ev.key === 'Escape' && modal.classList.contains('open')) {
                cerrarModal();
            }
        });

        btnConfirmarCerrar.addEventListener('click', function () {
            if (enviando) return;
            enviando = true;
            btnConfirmarCerrar.disabled = true;
            btnConfirmarCerrar.textContent = 'Cerrando turno...';
            form.submit();
        });

        calcularEstado();
    })();
</script>
@endpush
@endif
