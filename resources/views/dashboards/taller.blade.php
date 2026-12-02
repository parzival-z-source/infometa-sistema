@extends('layouts.app')

@section('title', 'Tablero de Órdenes — Módulo Técnico | InfoMeta')
@section('breadcrumb-parent', 'Módulo técnico')
@section('breadcrumb-current', 'Tablero de Órdenes')

@section('content')
    @php
        $openQrConfigJson = json_encode($openQrCodigo, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT);
    @endphp

    <style>
        .tlr-page {
            display: flex;
            flex-direction: column;
            gap: 22px;
        }

        /* Encabezado */
        .tlr-header {
            display: flex;
            flex-direction: column;
            gap: 4px;
        }

        .tlr-eyebrow {
            font-size: 11px;
            font-weight: 600;
            letter-spacing: 0.06em;
            color: #2563EB;
            text-transform: uppercase;
        }

        .tlr-title {
            font-size: 30px;
            font-weight: 700;
            color: #172235;
            line-height: 1.2;
            letter-spacing: -0.02em;
            margin: 0;
        }

        .tlr-subtitle {
            font-size: 13px;
            color: #637085;
            margin: 0;
        }

        /* Fila de 3 KPIs */
        .tlr-kpi-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(260px, 1fr));
            gap: 20px;
        }

        .tlr-kpi-card {
            min-height: 108px;
            background-color: #FFFFFF;
            border: 1px solid #DEE4EC;
            border-radius: 12px;
            padding: 20px 22px;
            box-shadow: 0 2px 8px rgba(15, 23, 42, 0.04);
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
        }

        .tlr-kpi-left {
            display: flex;
            align-items: center;
            gap: 14px;
            min-width: 0;
        }

        .tlr-kpi-icon {
            width: 42px;
            height: 42px;
            border-radius: 10px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }

        .tlr-kpi-icon.slate { background-color: #F5F7FA; color: #637085; }
        .tlr-kpi-icon.blue { background-color: #EFF5FF; color: #2563EB; }
        .tlr-kpi-icon.green { background-color: #EAF8F0; color: #15945C; }

        .tlr-kpi-name {
            font-size: 15px;
            font-weight: 600;
            color: #172235;
            line-height: 1.25;
        }

        .tlr-kpi-desc {
            font-size: 12px;
            color: #637085;
            margin-top: 3px;
            line-height: 1.3;
        }

        .tlr-kpi-num {
            font-size: 40px;
            font-weight: 700;
            line-height: 1;
            font-variant-numeric: tabular-nums;
            flex-shrink: 0;
        }

        /* Cabecera Tablero de Órdenes */
        .tlr-board-head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
            flex-wrap: wrap;
        }

        .tlr-board-title {
            font-size: 18px;
            font-weight: 500;
            color: #172235;
            margin: 0;
        }

        .tlr-board-sub {
            font-size: 12px;
            color: #637085;
            margin: 3px 0 0 0;
        }

        .tlr-filter-bar {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            background-color: #FFFFFF;
            border: 1px solid #DEE4EC;
            border-radius: 9999px;
            padding: 4px 6px 4px 12px;
            flex-wrap: wrap;
        }

        .tlr-filter-label {
            font-size: 11.5px;
            font-weight: 600;
            color: #637085;
            display: inline-flex;
            align-items: center;
            gap: 5px;
        }

        .tlr-filter-pills {
            display: inline-flex;
            align-items: center;
            gap: 3px;
        }

        .tlr-filter-pill {
            padding: 5px 11px;
            border-radius: 9999px;
            font-size: 12px;
            font-weight: 600;
            color: #637085;
            text-decoration: none;
            transition: all 0.15s ease;
        }

        .tlr-filter-pill:hover {
            color: #172235;
            background-color: #F3F5F8;
        }

        .tlr-filter-pill.active {
            background-color: #172235;
            color: #FFFFFF;
        }

        /* Tablero Kanban 3 Columnas */
        .tlr-kanban {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 16px;
            align-items: start;
        }

        .tlr-col {
            background-color: #EEF1F5;
            border: 1px solid #DEE4EC;
            border-radius: 14px;
            padding: 12px;
            min-height: 520px;
            display: flex;
            flex-direction: column;
            gap: 12px;
        }

        .tlr-col-head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 4px 4px 2px 4px;
        }

        .tlr-col-title-wrap {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            font-size: 14px;
            font-weight: 600;
            color: #172235;
        }

        .tlr-col-dot {
            width: 9px;
            height: 9px;
            border-radius: 50%;
            flex-shrink: 0;
        }

        .tlr-col-count {
            width: 24px;
            height: 24px;
            border-radius: 6px;
            background-color: #FFFFFF;
            border: 1px solid #DEE4EC;
            color: #172235;
            font-size: 12px;
            font-weight: 700;
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }

        .tlr-col-cards {
            display: flex;
            flex-direction: column;
            gap: 12px;
            flex: 1;
        }

        /* Tarjetas Kanban */
        .tlr-card {
            background-color: #FFFFFF;
            border: 1px solid #DEE4EC;
            border-radius: 12px;
            padding: 20px;
            display: flex;
            flex-direction: column;
            gap: 12px;
            box-shadow: 0 2px 6px rgba(15, 23, 42, 0.03);
        }

        .tlr-card.in-progress-ord {
            border-color: #B7CDFB;
            box-shadow: 0 3px 10px rgba(37, 99, 235, 0.06);
        }

        .tlr-card-top {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
            flex-wrap: wrap;
        }

        .tlr-code {
            font-family: var(--font-mono);
            font-size: 13px;
            font-weight: 600;
            color: #111827;
        }

        .tlr-badges-row {
            display: flex;
            align-items: center;
            gap: 6px;
            flex-wrap: wrap;
        }

        .tlr-badge {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            padding: 3px 8px;
            border-radius: 6px;
            font-size: 11px;
            font-weight: 600;
            white-space: nowrap;
        }

        .tlr-badge.green { background-color: #EAF8F0; color: #157448; }
        .tlr-badge.gray { background-color: #F3F4F6; color: #4B5563; }
        .tlr-badge.blue { background-color: #EFF5FF; color: #2563EB; }
        .tlr-badge.amber { background-color: #FEF9C3; color: #854D0E; }
        .tlr-badge.red { background-color: #FEF2F2; color: #B91C1C; }

        .tlr-card-heading {
            display: flex;
            flex-direction: column;
            align-items: flex-start;
            gap: 8px;
        }

        .tlr-card-title {
            font-size: 18px;
            font-weight: 600;
            color: #172235;
            line-height: 1.25;
            margin: 0;
        }

        .tlr-state-pill {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 4px 10px;
            border-radius: 9999px;
            font-size: 11.5px;
            font-weight: 600;
        }

        .tlr-state-pill.gray { background-color: #F1F5F9; color: #475569; }
        .tlr-state-pill.blue { background-color: #EFF5FF; color: #2563EB; }
        .tlr-state-pill.green { background-color: #EAF8F0; color: #157448; }

        .tlr-divider {
            height: 1px;
            background-color: #DEE4EC;
        }

        /* Barra de progreso ORD en proceso */
        .tlr-progress-box {
            display: flex;
            flex-direction: column;
            gap: 6px;
        }

        .tlr-progress-top {
            display: flex;
            align-items: center;
            justify-content: space-between;
            font-size: 12px;
        }

        .tlr-progress-track {
            width: 100%;
            height: 7px;
            border-radius: 9999px;
            background-color: #DEE4EC;
            overflow: hidden;
        }

        .tlr-progress-fill {
            height: 100%;
            border-radius: 9999px;
            background-color: #15945C;
            transition: width 0.25s ease;
        }

        .tlr-progress-note {
            font-size: 11.5px;
            color: #637085;
        }

        /* Metadatos de tarjeta */
        .tlr-meta-list {
            display: flex;
            flex-direction: column;
            gap: 7px;
        }

        .tlr-meta-item {
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 12.5px;
            color: #4B5563;
        }

        .tlr-meta-item svg {
            color: #8994A5;
            flex-shrink: 0;
        }

        .tlr-meta-item strong {
            color: #172235;
            font-weight: 600;
        }

        .tlr-qa-check {
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 12.5px;
            font-weight: 600;
            color: #157448;
            background-color: #F4FBF7;
            border: 1px solid #D1F0DE;
            border-radius: 8px;
            padding: 8px 10px;
        }

        .tlr-pieces-link {
            border: none;
            background: none;
            padding: 0;
            color: #2563EB;
            font-family: var(--font-sans);
            font-size: 12.5px;
            font-weight: 600;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 5px;
            align-self: flex-start;
        }

        .tlr-pieces-link:hover {
            text-decoration: underline;
        }

        /* Técnico asignado */
        .tlr-tech-row {
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 12.5px;
            color: #637085;
        }

        .tlr-tech-avatar {
            width: 26px;
            height: 26px;
            border-radius: 9999px;
            background-color: #1E3A5F;
            color: #FFFFFF;
            font-size: 10.5px;
            font-weight: 700;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }

        .tlr-tech-row strong {
            color: #172235;
            font-weight: 600;
        }

        /* Botones de tarjeta */
        .tlr-btn-outline {
            width: 100%;
            height: 44px;
            border-radius: 8px;
            background-color: #FFFFFF;
            border: 1px solid #DEE4EC;
            color: #172235;
            font-family: var(--font-sans);
            font-size: 13.5px;
            font-weight: 600;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            cursor: pointer;
            transition: background-color 0.15s ease, border-color 0.15s ease;
        }

        .tlr-btn-outline:hover {
            background-color: #F8FAFC;
            border-color: #CBD5E1;
        }

        .tlr-btn-primary {
            width: 100%;
            height: 44px;
            border-radius: 8px;
            background-color: #2563EB;
            border: 1px solid #2563EB;
            color: #FFFFFF;
            font-family: var(--font-sans);
            font-size: 13.5px;
            font-weight: 600;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            cursor: pointer;
            transition: background-color 0.15s ease;
        }

        .tlr-btn-primary:hover {
            background-color: #1D4ED8;
        }

        .tlr-col-empty {
            background-color: rgba(255, 255, 255, 0.72);
            border: 1px dashed #CBD5E1;
            border-radius: 12px;
            padding: 32px 16px;
            text-align: center;
            font-size: 12.5px;
            color: #637085;
        }

        /* === MODAL 1: DETALLE DE RESERVA === */
        .mres-card {
            width: 100%;
            max-width: 960px;
            background-color: #FFFFFF;
            border-radius: 16px;
            box-shadow: 0 24px 60px rgba(15, 23, 42, 0.24);
            display: flex;
            flex-direction: column;
            max-height: 90vh;
            overflow: hidden;
        }

        .mres-head {
            padding: 24px 28px 18px 28px;
            border-bottom: 1px solid #DEE4EC;
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 16px;
        }

        .mres-title {
            font-size: 22px;
            font-weight: 700;
            color: #172235;
            margin: 0;
            line-height: 1.25;
        }

        .mres-sub {
            font-size: 14px;
            color: #637085;
            margin: 6px 0 0 0;
        }

        .mres-body {
            padding: 22px 28px;
            overflow-y: auto;
            display: flex;
            flex-direction: column;
            gap: 12px;
        }

        .mres-table-wrap {
            border: 1px solid #DEE4EC;
            border-radius: 8px;
            overflow-x: auto;
        }

        .mres-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 13px;
        }

        .mres-table thead tr {
            background-color: #F5F7FA;
            border-bottom: 1px solid #DEE4EC;
        }

        .mres-table th {
            padding: 11px 14px;
            text-align: left;
            font-size: 11.5px;
            font-weight: 600;
            color: #637085;
            white-space: nowrap;
        }

        .mres-table td {
            padding: 12px 14px;
            border-bottom: 1px solid #EEF2F6;
            color: #172235;
            vertical-align: middle;
        }

        .mres-table tbody tr:last-child td {
            border-bottom: none;
        }

        .mres-counter {
            font-size: 11px;
            font-weight: 600;
            color: #475569;
        }

        .mres-footer {
            padding: 18px 28px;
            border-top: 1px solid #DEE4EC;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 14px;
            flex-wrap: wrap;
        }

        .mres-btn-start {
            height: 40px;
            padding: 0 18px;
            border-radius: 8px;
            border: none;
            background-color: #637085;
            color: #FFFFFF;
            font-family: var(--font-sans);
            font-size: 13.5px;
            font-weight: 600;
            cursor: not-allowed;
            transition: background-color 0.15s ease;
        }

        .mres-btn-start.ready {
            background-color: #2563EB;
            cursor: pointer;
        }

        .mres-btn-start.ready:hover {
            background-color: #1D4ED8;
        }

        /* === MODAL 2: CONFIRMAR INICIO DE TRABAJO === */
        .minit-card {
            width: 100%;
            max-width: 480px;
            background-color: #FFFFFF;
            border: 1px solid #E5E8ED;
            border-radius: 12px;
            padding: 24px;
            box-shadow: 0 20px 48px rgba(15, 23, 42, 0.22);
            display: flex;
            flex-direction: column;
            gap: 16px;
        }

        /* === MODAL 3: ORDEN NO DISPONIBLE (CONCURRENCIA) === */
        .mcol-card {
            width: 100%;
            max-width: 470px;
            background-color: #FFFFFF;
            border: 1px solid #DEE4EC;
            border-radius: 16px;
            padding: 28px;
            box-shadow: 0 22px 54px rgba(15, 23, 42, 0.24);
            display: flex;
            flex-direction: column;
            gap: 16px;
        }

        .mcol-head {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 12px;
        }

        .mcol-icon {
            width: 42px;
            height: 42px;
            border-radius: 9999px;
            background-color: #FEE2E2;
            color: #DC2626;
            font-size: 22px;
            font-weight: 700;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }

        .mcol-alert {
            background-color: #FEF2F2;
            border: 1px solid #FECACA;
            border-radius: 10px;
            padding: 14px 16px;
            display: flex;
            flex-direction: column;
            gap: 5px;
        }

        .mcol-detail {
            background-color: #F8FAFC;
            border: 1px solid #DEE4EC;
            border-radius: 10px;
            padding: 14px 16px;
            display: flex;
            flex-direction: column;
            gap: 10px;
            font-size: 12.5px;
        }

        .mcol-detail-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            flex-wrap: wrap;
        }

        /* === MODAL 4: REGISTRO MÓVIL (QR) === */
        .mqr-card {
            width: 100%;
            max-width: 620px;
            background-color: #FFFFFF;
            border: 1px solid #EAECF0;
            border-radius: 16px;
            box-shadow: 0 24px 60px rgba(15, 23, 42, 0.24);
            overflow: hidden;
            display: flex;
            flex-direction: column;
        }

        .mqr-body {
            padding: 32px 32px 24px 32px;
            display: flex;
            flex-direction: column;
            align-items: center;
            text-align: center;
            gap: 14px;
        }

        .mqr-box {
            width: 250px;
            height: 250px;
            border: 1px solid #E5E7EB;
            border-radius: 12px;
            background-color: #FFFFFF;
            padding: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            box-shadow: 0 4px 16px rgba(15, 23, 42, 0.05);
        }

        .mqr-box svg {
            width: 224px;
            height: 224px;
            display: block;
        }

        .mqr-footer {
            border-top: 1px solid #EAECF0;
            padding: 20px 32px;
            display: flex;
            align-items: center;
            justify-content: flex-end;
            gap: 12px;
            flex-wrap: wrap;
        }

        /* === MODAL 5: REPORTE TÉCNICO Y DE CALIDAD === */
        .mrep-card {
            width: 100%;
            max-width: 680px;
            background-color: #FFFFFF;
            border: 1px solid #E4E8ED;
            border-radius: 12px;
            box-shadow: 0 24px 60px rgba(15, 23, 42, 0.24);
            display: flex;
            flex-direction: column;
            overflow: hidden;
            max-height: 92vh;
        }

        .mrep-head {
            padding: 24px 28px;
            border-bottom: 1px solid #E4E8ED;
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 14px;
        }

        .mrep-body {
            padding: 24px 28px;
            overflow-y: auto;
            max-height: 75vh;
            display: flex;
            flex-direction: column;
            gap: 20px;
        }

        .mrep-section-title {
            font-size: 13px;
            font-weight: 700;
            color: #202A38;
            text-transform: uppercase;
            letter-spacing: 0.04em;
            margin: 0 0 8px 0;
        }

        .mrep-soft-box {
            background-color: #F7F8FA;
            border: 1px solid #E4E8ED;
            border-radius: 10px;
            padding: 14px 16px;
            font-size: 13px;
            color: #334155;
            line-height: 1.5;
        }

        .mrep-footer {
            padding: 20px 28px;
            border-top: 1px solid #E4E8ED;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 14px;
            flex-wrap: wrap;
        }

        .tlr-close-x {
            width: 30px;
            height: 30px;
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

        .tlr-close-x:hover {
            background-color: #E5E7EB;
        }

        @media (max-width: 1100px) {
            .tlr-kanban {
                grid-template-columns: 1fr;
            }
            .tlr-col {
                min-height: auto;
            }
        }

        @media print {
            body * {
                visibility: hidden;
            }
            #modalReporteCalidad,
            #modalReporteCalidad * {
                visibility: visible;
            }
            #modalReporteCalidad {
                position: fixed !important;
                inset: 0 !important;
                background: #FFFFFF !important;
                padding: 0 !important;
                display: block !important;
            }
            #modalReporteCalidad .mrep-card {
                max-width: 100% !important;
                max-height: none !important;
                border: none !important;
                box-shadow: none !important;
            }
            #modalReporteCalidad .mrep-body {
                max-height: none !important;
                overflow: visible !important;
            }
            #modalReporteCalidad .no-print-modal {
                display: none !important;
            }
        }
    </style>

    <div class="tlr-page">
        {{-- Encabezado --}}
        <header class="tlr-header">
            <span class="tlr-eyebrow">PANEL DEL TÉCNICO</span>
            <h1 class="tlr-title">Control de Taller y Ensamblaje</h1>
            <p class="tlr-subtitle">Organiza tus órdenes y continúa el trabajo del día.</p>
        </header>

        {{-- Fila de 3 Tarjetas KPI --}}
        <section class="tlr-kpi-grid" aria-label="Indicadores del día en taller">
            <div class="tlr-kpi-card">
                <div class="tlr-kpi-left">
                    <div class="tlr-kpi-icon slate" aria-hidden="true">
                        <svg width="21" height="21" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M9 5H7a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2h-2"></path>
                            <rect x="9" y="3" width="6" height="4" rx="1"></rect>
                            <line x1="9" y1="12" x2="15" y2="12"></line>
                            <line x1="9" y1="16" x2="13" y2="16"></line>
                        </svg>
                    </div>
                    <div>
                        <div class="tlr-kpi-name">Órdenes Hoy</div>
                        <div class="tlr-kpi-desc">Total registrado en el día</div>
                    </div>
                </div>
                <div class="tlr-kpi-num" style="color: #637085;">{{ $ordenesHoy }}</div>
            </div>

            <div class="tlr-kpi-card">
                <div class="tlr-kpi-left">
                    <div class="tlr-kpi-icon blue" aria-hidden="true">
                        <svg width="21" height="21" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.77-3.77a6 6 0 0 1-7.94 7.94l-6.91 6.91a2.12 2.12 0 0 1-3-3l6.91-6.91a6 6 0 0 1 7.94-7.94l-3.76 3.76z"></path>
                        </svg>
                    </div>
                    <div>
                        <div class="tlr-kpi-name">En Proceso</div>
                        <div class="tlr-kpi-desc">Trabajo en curso (ensamblaje y reparación)</div>
                    </div>
                </div>
                <div class="tlr-kpi-num" style="color: #2563EB;">{{ $enProceso }}</div>
            </div>

            <div class="tlr-kpi-card">
                <div class="tlr-kpi-left">
                    <div class="tlr-kpi-icon green" aria-hidden="true">
                        <svg width="21" height="21" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path>
                            <polyline points="22 4 12 14.01 9 11.01"></polyline>
                        </svg>
                    </div>
                    <div>
                        <div class="tlr-kpi-name">Completadas</div>
                        <div class="tlr-kpi-desc">Trabajo finalizado hoy</div>
                    </div>
                </div>
                <div class="tlr-kpi-num" style="color: #15945C;">{{ $completadasHoy }}</div>
            </div>
        </section>

        {{-- Cabecera de sección Tablero de Órdenes --}}
        <section class="tlr-board-head">
            <div>
                <h2 class="tlr-board-title">Tablero de Órdenes</h2>
                <p class="tlr-board-sub">Órdenes destacadas · El resumen incluye toda la actividad del día.</p>
            </div>

            <div class="tlr-filter-bar" role="navigation" aria-label="Filtrar vista de taller">
                <span class="tlr-filter-label">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <rect x="3" y="3" width="7" height="7"></rect>
                        <rect x="14" y="3" width="7" height="7"></rect>
                        <rect x="14" y="14" width="7" height="7"></rect>
                        <rect x="3" y="14" width="7" height="7"></rect>
                    </svg>
                    <span>Vista de taller</span>
                </span>
                <div class="tlr-filter-pills">
                    <a href="{{ route('taller.dashboard') }}" class="tlr-filter-pill {{ $tipoFiltro === 'todos' ? 'active' : '' }}">Todas</a>
                    <a href="{{ route('taller.dashboard', ['tipo' => 'ord']) }}" class="tlr-filter-pill {{ $tipoFiltro === 'ord' ? 'active' : '' }}">Ensamblajes</a>
                    <a href="{{ route('taller.dashboard', ['tipo' => 'rep']) }}" class="tlr-filter-pill {{ $tipoFiltro === 'rep' ? 'active' : '' }}">Reparaciones</a>
                </div>
            </div>
        </section>

        {{-- Tablero Kanban de 3 Columnas --}}
        <section class="tlr-kanban" aria-label="Tablero Kanban de taller">
            {{-- COLUMNA 1: PENDIENTES --}}
            <div class="tlr-col">
                <div class="tlr-col-head">
                    <span class="tlr-col-title-wrap">
                        <span class="tlr-col-dot" style="background-color: #8994A5;"></span>
                        <span>Pendientes</span>
                    </span>
                    <span class="tlr-col-count">{{ $pendientes->count() }}</span>
                </div>

                <div class="tlr-col-cards">
                    @forelse ($pendientes as $item)
                        @if ($item['tipo'] === 'ord')
                            @php
                                $piezasJson = json_encode($item['piezas_payload'], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT);
                                $iniciarJson = json_encode($item['iniciar_payload'], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT);
                            @endphp
                            <article class="tlr-card">
                                <div class="tlr-card-top">
                                    <span class="tlr-code">{{ $item['codigo'] }}</span>
                                    <div class="tlr-badges-row">
                                        <span class="tlr-badge green">Habilitada por Caja</span>
                                        <span class="tlr-badge green">{{ $item['estado_financiero'] }}</span>
                                    </div>
                                </div>

                                <div class="tlr-card-heading">
                                    <h3 class="tlr-card-title">{{ $item['titulo'] }}</h3>
                                    <span class="tlr-state-pill gray">Pendiente</span>
                                </div>

                                <div class="tlr-divider"></div>

                                <div class="tlr-meta-list">
                                    <div class="tlr-meta-item">
                                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                            <circle cx="12" cy="12" r="10"></circle>
                                            <polyline points="12 6 12 12 16 14"></polyline>
                                        </svg>
                                        <span>Ingreso: <strong>{{ $item['ingreso_hora'] }}</strong></span>
                                    </div>
                                    <div class="tlr-meta-item">
                                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                            <path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"></path>
                                        </svg>
                                        <span>Componentes reservados: <strong>{{ $item['total_unidades'] }} {{ $item['total_unidades'] === 1 ? 'unidad' : 'unidades' }}</strong></span>
                                    </div>
                                    <div class="tlr-meta-item">
                                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                            <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
                                            <circle cx="12" cy="7" r="4"></circle>
                                        </svg>
                                        <span>Cliente: <strong>{{ $item['cliente'] }}</strong></span>
                                    </div>
                                </div>

                                <button
                                    type="button"
                                    class="tlr-pieces-link"
                                    data-payload="{{ $piezasJson }}"
                                    onclick="abrirModalReserva(JSON.parse(this.dataset.payload))"
                                >
                                    <span>Ver detalle de piezas</span>
                                </button>

                                <button
                                    type="button"
                                    class="tlr-btn-outline"
                                    data-payload="{{ $iniciarJson }}"
                                    onclick="abrirModalConfirmarInicio(JSON.parse(this.dataset.payload))"
                                >
                                    <span>Iniciar Ensamblaje</span>
                                    <span aria-hidden="true">→</span>
                                </button>
                            </article>
                        @else
                            @php
                                $iniciarRepJson = json_encode($item['iniciar_payload'], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT);
                            @endphp
                            <article class="tlr-card">
                                <div class="tlr-card-top">
                                    <span class="tlr-code">{{ $item['codigo'] }}</span>
                                    <span class="tlr-badge gray">Ingreso por Mostrador</span>
                                </div>

                                <div class="tlr-card-heading">
                                    <h3 class="tlr-card-title">{{ $item['titulo'] }}</h3>
                                    <span class="tlr-state-pill gray">Pendiente de Diagnóstico</span>
                                </div>

                                <div class="tlr-divider"></div>

                                <div class="tlr-meta-list">
                                    <div class="tlr-meta-item">
                                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                            <circle cx="12" cy="12" r="10"></circle>
                                            <polyline points="12 6 12 12 16 14"></polyline>
                                        </svg>
                                        <span>Ingreso: <strong>{{ $item['ingreso_hora'] }}</strong></span>
                                    </div>
                                    <div class="tlr-meta-item">
                                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                            <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
                                            <circle cx="12" cy="7" r="4"></circle>
                                        </svg>
                                        <span>Cliente: <strong>{{ $item['cliente'] }}</strong></span>
                                    </div>
                                </div>

                                <button
                                    type="button"
                                    class="tlr-btn-outline"
                                    data-payload="{{ $iniciarRepJson }}"
                                    onclick="abrirModalConfirmarInicio(JSON.parse(this.dataset.payload))"
                                >
                                    <span>Iniciar Diagnóstico</span>
                                    <span aria-hidden="true">→</span>
                                </button>
                            </article>
                        @endif
                    @empty
                        <div class="tlr-col-empty">No hay órdenes pendientes en esta columna.</div>
                    @endforelse
                </div>
            </div>

            {{-- COLUMNA 2: EN PROCESO --}}
            <div class="tlr-col">
                <div class="tlr-col-head">
                    <span class="tlr-col-title-wrap">
                        <span class="tlr-col-dot" style="background-color: #2563EB;"></span>
                        <span>En Proceso</span>
                    </span>
                    <span class="tlr-col-count">{{ $enProcesoLista->count() }}</span>
                </div>

                <div class="tlr-col-cards">
                    @forelse ($enProcesoLista as $item)
                        @if ($item['tipo'] === 'ord')
                            @php
                                $piezasJson = json_encode($item['piezas_payload'], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT);
                                $qrPayloadJson = json_encode($item['qr_payload'], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT);
                            @endphp
                            <article class="tlr-card in-progress-ord">
                                <div class="tlr-card-top">
                                    <span class="tlr-code">{{ $item['codigo'] }}</span>
                                    <div class="tlr-badges-row">
                                        <span class="tlr-badge green">Habilitada por Caja</span>
                                        <span class="tlr-badge green">{{ $item['estado_financiero'] }}</span>
                                    </div>
                                </div>

                                <div class="tlr-card-heading">
                                    <h3 class="tlr-card-title">{{ $item['titulo'] }}</h3>
                                    <span class="tlr-state-pill blue">{{ $item['estado_tecnico'] }}</span>
                                </div>

                                <div class="tlr-progress-box">
                                    <div class="tlr-progress-top">
                                        <span style="color: #4B5563; font-weight: 500;">Avance general del ensamblaje</span>
                                        <strong style="color: #157448;">{{ $item['porcentaje_avance'] }}%</strong>
                                    </div>
                                    <div class="tlr-progress-track">
                                        <div class="tlr-progress-fill" style="width: {{ $item['porcentaje_avance'] }}%;"></div>
                                    </div>
                                    <span class="tlr-progress-note">Continúa desde tu último registro.</span>
                                </div>

                                <div class="tlr-divider"></div>

                                <div class="tlr-meta-list">
                                    <div class="tlr-meta-item">
                                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                            <circle cx="12" cy="12" r="10"></circle>
                                            <polyline points="12 6 12 12 16 14"></polyline>
                                        </svg>
                                        <span>Ingreso: <strong>{{ $item['ingreso_hora'] }}</strong></span>
                                    </div>
                                    <div class="tlr-meta-item">
                                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                            <path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"></path>
                                        </svg>
                                        <span>Componentes asignados: <strong>{{ $item['total_unidades'] }} {{ $item['total_unidades'] === 1 ? 'unidad' : 'unidades' }}</strong></span>
                                    </div>
                                    <div class="tlr-meta-item">
                                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                            <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
                                            <circle cx="12" cy="7" r="4"></circle>
                                        </svg>
                                        <span>Cliente: <strong>{{ $item['cliente'] }}</strong></span>
                                    </div>
                                </div>

                                <button
                                    type="button"
                                    class="tlr-pieces-link"
                                    data-payload="{{ $piezasJson }}"
                                    onclick="abrirModalReserva(JSON.parse(this.dataset.payload))"
                                >
                                    <span>Ver detalle de piezas</span>
                                </button>

                                <div class="tlr-tech-row">
                                    <span class="tlr-tech-avatar">{{ $item['tecnico_iniciales'] }}</span>
                                    <span>A cargo de: <strong>{{ $item['tecnico_nombre'] }}</strong></span>
                                </div>

                                @if (! empty($item['qr_svg']))
                                    <template id="qr-svg-{{ $item['codigo'] }}">{!! $item['qr_svg'] !!}</template>
                                @endif

                                <button
                                    type="button"
                                    class="tlr-btn-primary js-open-qr"
                                    data-codigo="{{ $item['codigo'] }}"
                                    data-payload="{{ $qrPayloadJson }}"
                                    onclick="abrirModalQr(JSON.parse(this.dataset.payload))"
                                >
                                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <rect x="3" y="3" width="7" height="7" rx="1"></rect>
                                        <rect x="14" y="3" width="7" height="7" rx="1"></rect>
                                        <rect x="3" y="14" width="7" height="7" rx="1"></rect>
                                        <path d="M14 14h3v3h-3zM19 14h2v2h-2zM14 19h2v2h-2zM18 18h3v3h-3z"></path>
                                    </svg>
                                    <span>Continuar Registro</span>
                                    <span aria-hidden="true">→</span>
                                </button>
                            </article>
                        @else
                            @php
                                $presColor = match ($item['pres_badge_tipo']) {
                                    'success' => 'green',
                                    'warning' => 'amber',
                                    'danger' => 'red',
                                    'info' => 'blue',
                                    default => 'gray',
                                };
                            @endphp
                            <article class="tlr-card">
                                <div class="tlr-card-top">
                                    <span class="tlr-code">{{ $item['codigo'] }}</span>
                                    <span class="tlr-badge {{ $presColor }}">{{ $item['pres_badge_texto'] }}</span>
                                </div>

                                <div class="tlr-card-heading">
                                    <h3 class="tlr-card-title">{{ $item['titulo'] }}</h3>
                                    <span class="tlr-state-pill blue">{{ $item['estado_tecnico'] }}</span>
                                </div>

                                <div class="tlr-divider"></div>

                                <div class="tlr-meta-list">
                                    <div class="tlr-meta-item">
                                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                            <circle cx="12" cy="12" r="10"></circle>
                                            <polyline points="12 6 12 12 16 14"></polyline>
                                        </svg>
                                        <span>Ingreso: <strong>{{ $item['ingreso_hora'] }}</strong></span>
                                    </div>
                                    <div class="tlr-meta-item">
                                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                            <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
                                            <circle cx="12" cy="7" r="4"></circle>
                                        </svg>
                                        <span>Cliente: <strong>{{ $item['cliente'] }}</strong></span>
                                    </div>
                                </div>

                                @if ($item['tecnico_nombre'] !== 'Sin asignar')
                                    <div class="tlr-tech-row">
                                        <span class="tlr-tech-avatar">{{ $item['tecnico_iniciales'] }}</span>
                                        <span>A cargo de: <strong>{{ $item['tecnico_nombre'] }}</strong></span>
                                    </div>
                                @endif

                                <a href="{{ $item['url_show'] }}" class="tlr-btn-primary">
                                    <span>Continuar Reparación</span>
                                    <span aria-hidden="true">→</span>
                                </a>

                                @if (! empty($item['tiene_rechazo_sin_aprobar']))
                                    @php
                                        $devCardJson = json_encode($item['devolucion_payload'], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT);
                                    @endphp
                                    <button
                                        type="button"
                                        class="tlr-btn-outline"
                                        style="border-color: #FECACA; color: #B91C1C;"
                                        data-payload="{{ $devCardJson }}"
                                        onclick="abrirModalPrepararDevolucion(JSON.parse(this.dataset.payload))"
                                    >
                                        <span>Preparar Devolución</span>
                                    </button>
                                @endif
                            </article>
                        @endif
                    @empty
                        <div class="tlr-col-empty">No hay órdenes en proceso actualmente.</div>
                    @endforelse
                </div>
            </div>

            {{-- COLUMNA 3: LISTAS PARA ENTREGA --}}
            <div class="tlr-col">
                <div class="tlr-col-head">
                    <span class="tlr-col-title-wrap">
                        <span class="tlr-col-dot" style="background-color: #15945C;"></span>
                        <span>Listas para Entrega</span>
                    </span>
                    <span class="tlr-col-count">{{ $listasEntrega->count() }}</span>
                </div>

                <div class="tlr-col-cards">
                    @forelse ($listasEntrega as $item)
                        @php
                            $finEsPendiente = in_array($item['estado_financiero'], ['Pendiente de Cobro', 'Anticipo Recibido'], true);
                            $reporteJson = json_encode($item['reporte_payload'], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT);
                        @endphp
                        <article class="tlr-card">
                            <div class="tlr-card-top">
                                <span class="tlr-code">{{ $item['codigo'] }}</span>
                                <span class="tlr-badge {{ $finEsPendiente ? 'amber' : 'green' }}">
                                    {{ $item['estado_financiero'] }}
                                </span>
                            </div>

                            <div class="tlr-card-heading">
                                <h3 class="tlr-card-title">{{ $item['titulo'] }}</h3>
                                <span class="tlr-state-pill green">{{ $item['estado_tecnico'] }}</span>
                            </div>

                            <div class="tlr-divider"></div>

                            <div class="tlr-qa-check">
                                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <polyline points="20 6 9 17 4 12"></polyline>
                                </svg>
                                <span>Control de calidad completado / Reporte de servicio disponible.</span>
                            </div>

                            <div class="tlr-meta-list">
                                <div class="tlr-meta-item">
                                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <circle cx="12" cy="12" r="10"></circle>
                                        <polyline points="12 6 12 12 16 14"></polyline>
                                    </svg>
                                    <span>Ingreso: <strong>{{ $item['ingreso_hora'] }}</strong> · Egreso: <strong>{{ $item['egreso_hora'] }}</strong></span>
                                </div>
                                <div class="tlr-meta-item">
                                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
                                        <circle cx="12" cy="7" r="4"></circle>
                                    </svg>
                                    <span>Cliente: <strong>{{ $item['cliente'] }}</strong></span>
                                </div>
                            </div>

                            <div class="tlr-tech-row">
                                <span class="tlr-tech-avatar">{{ $item['tecnico_iniciales'] }}</span>
                                <span>Realizado por: <strong>{{ $item['tecnico_nombre'] }}</strong></span>
                            </div>

                            <button
                                type="button"
                                class="tlr-btn-outline"
                                data-payload="{{ $reporteJson }}"
                                onclick="abrirModalReporte(JSON.parse(this.dataset.payload))"
                            >
                                <span>Ver reporte</span>
                                <span aria-hidden="true">→</span>
                            </button>
                        </article>
                    @empty
                        <div class="tlr-col-empty">Aún no hay órdenes listas para entrega.</div>
                    @endforelse
                </div>
            </div>
        </section>
    </div>

    {{-- ===================================================================== --}}
    {{-- MODAL 1: DETALLE DE RESERVA (ORD)                                     --}}
    {{-- ===================================================================== --}}
    <div id="modalDetalleReserva" class="modal-backdrop" onclick="if (event.target === this) cerrarModalesTaller()">
        <div class="mres-card" role="dialog" aria-modal="true" aria-labelledby="mresTitulo">
            <div class="mres-head">
                <div>
                    <div style="display: flex; align-items: center; gap: 10px; flex-wrap: wrap;">
                        <h2 id="mresTitulo" class="mres-title">Detalle de Reserva - ORD-000000</h2>
                        <span id="mresBadgeFin" class="tlr-badge green">Habilitada por Caja - Pagada</span>
                    </div>
                    <p id="mresSub" class="mres-sub">Cliente: — | Producto: —</p>
                </div>
                <button type="button" class="tlr-close-x" onclick="cerrarModalesTaller()" aria-label="Cerrar">×</button>
            </div>

            <div class="mres-body">
                <div class="mres-table-wrap">
                    <table class="mres-table">
                        <thead>
                            <tr>
                                <th style="width: 84px; text-align: center;">Recepción</th>
                                <th>Componente</th>
                                <th>SKU</th>
                                <th>Modelo / Especificación</th>
                                <th>Estado</th>
                                <th style="text-align: center;">Cant.</th>
                            </tr>
                        </thead>
                        <tbody id="mresTablaBody"></tbody>
                    </table>
                </div>

                <div id="mresContador" class="mres-counter">Componentes recibidos: 0 de 0</div>
            </div>

            <div class="mres-footer">
                <span style="font-size: 12px; color: #637085;">
                    Verifica físicamente estos componentes en almacén antes de iniciar.
                </span>
                <div style="display: inline-flex; align-items: center; gap: 10px;">
                    <button type="button" class="btn btn-secondary" style="border-color: #DEE4EC;" onclick="cerrarModalesTaller()">Cerrar</button>
                    <button type="button" id="mresBtnIniciar" class="mres-btn-start" disabled>Iniciar Ensamblaje</button>
                </div>
            </div>
        </div>
    </div>

    {{-- ===================================================================== --}}
    {{-- MODAL 2: CONFIRMAR INICIO DE TRABAJO (ORD / REP)                      --}}
    {{-- ===================================================================== --}}
    <div id="modalConfirmarInicio" class="modal-backdrop" onclick="if (event.target === this) cerrarModalesTaller()">
        <div class="minit-card" role="dialog" aria-modal="true" aria-labelledby="minitTitulo">
            <div style="display: flex; align-items: flex-start; justify-content: space-between; gap: 12px;">
                <h2 id="minitTitulo" style="font-size: 19px; font-weight: 700; color: #172235; margin: 0;">¿Iniciar orden?</h2>
                <button type="button" class="tlr-close-x" onclick="cerrarModalesTaller()" aria-label="Cerrar">×</button>
            </div>

            <p id="minitDesc" style="font-size: 13.5px; color: #475569; line-height: 1.55; margin: 0;">—</p>

            <form id="formConfirmarInicio" method="POST" action="" style="display: flex; flex-direction: column; gap: 16px;">
                @csrf
                <input type="hidden" id="minitRecepcionInput" name="recepcion_verificada" value="1" />

                <div style="display: flex; align-items: center; justify-content: flex-end; gap: 10px; margin-top: 4px;">
                    <button
                        type="button"
                        onclick="cerrarModalesTaller()"
                        style="height: 40px; padding: 0 16px; border-radius: 8px; border: none; background: #F2F4F7; color: #344054; font-family: var(--font-sans); font-size: 13.5px; font-weight: 600; cursor: pointer;"
                    >
                        Cancelar
                    </button>
                    <button
                        type="submit"
                        id="minitBtnSubmit"
                        style="height: 40px; padding: 0 18px; border-radius: 8px; border: none; background: #2563EB; color: #FFFFFF; font-family: var(--font-sans); font-size: 13.5px; font-weight: 600; cursor: pointer;"
                    >
                        Sí, Iniciar Trabajo
                    </button>
                </div>
            </form>
        </div>
    </div>

    {{-- ===================================================================== --}}
    {{-- MODAL 3: ORDEN NO DISPONIBLE (COLISIÓN DE CONCURRENCIA)               --}}
    {{-- ===================================================================== --}}
    @if (session('orden_no_disponible'))
        @php
            $colision = session('orden_no_disponible');
        @endphp
        <div id="modalOrdenNoDisponible" class="modal-backdrop open" onclick="if (event.target === this) this.classList.remove('open')">
            <div class="mcol-card" role="dialog" aria-modal="true" aria-labelledby="mcolTitulo">
                <div class="mcol-head">
                    <div style="display: flex; align-items: flex-start; gap: 12px;">
                        <span class="mcol-icon" aria-hidden="true">!</span>
                        <div>
                            <div style="display: flex; align-items: center; gap: 8px; flex-wrap: wrap;">
                                <h2 id="mcolTitulo" style="font-size: 17px; font-weight: 700; color: #172235; margin: 0;">Orden No Disponible</h2>
                                <span style="padding: 3px 8px; border-radius: 6px; background: #F1F5F9; color: #334155; font-family: var(--font-mono); font-size: 11.5px; font-weight: 700;">
                                    {{ $colision['codigo_ord'] ?? 'ORD' }}
                                </span>
                            </div>
                            <p style="font-size: 12px; color: #637085; margin: 3px 0 0 0;">Control de concurrencia en tiempo real</p>
                        </div>
                    </div>
                    <button type="button" class="tlr-close-x" onclick="document.getElementById('modalOrdenNoDisponible').classList.remove('open')" aria-label="Cerrar">×</button>
                </div>

                <div class="mcol-alert">
                    <div style="font-size: 13px; font-weight: 700; color: #991B1B;">
                        Error: Esta orden acaba de ser tomada por otro técnico
                    </div>
                    <div style="font-size: 12px; color: #7F1D1D; line-height: 1.45;">
                        El sistema bloqueó la asignación duplicada para evitar conflictos de ensamblaje sobre el mismo equipo.
                    </div>
                </div>

                <div class="mcol-detail">
                    <div class="mcol-detail-row">
                        <span style="color: #637085;">Orden y Cliente</span>
                        <strong style="color: #172235; text-align: right;">
                            {{ $colision['equipo'] ?? '' }} · {{ $colision['cliente'] ?? '—' }}
                        </strong>
                    </div>
                    <div class="mcol-detail-row">
                        <span style="color: #637085;">Asignada a</span>
                        <strong style="color: #172235;">{{ $colision['tecnico_asignado'] ?? 'Otro técnico' }}</strong>
                    </div>
                    <div class="mcol-detail-row">
                        <span style="color: #637085;">Estado actual</span>
                        <span style="display: inline-flex; align-items: center; gap: 6px; padding: 4px 10px; border-radius: 9999px; background: #EFF6FF; color: #1D4ED8; font-size: 11.5px; font-weight: 600;">
                            <span style="width: 6px; height: 6px; border-radius: 50%; background: #1D4ED8;"></span>
                            <span>{{ $colision['estado_actual'] ?? 'En Ensamblaje' }} · {{ $colision['hora_inicio'] ?? now()->format('H:i') }}</span>
                        </span>
                    </div>
                </div>

                <div style="display: flex; justify-content: flex-end;">
                    <button
                        type="button"
                        onclick="window.location.reload()"
                        style="height: 40px; padding: 0 18px; border-radius: 8px; border: none; background: #2563EB; color: #FFFFFF; font-family: var(--font-sans); font-size: 13.5px; font-weight: 600; cursor: pointer;"
                    >
                        Actualizar Tablero
                    </button>
                </div>
            </div>
        </div>
    @endif

    {{-- ===================================================================== --}}
    {{-- MODAL 4: INICIAR REGISTRO EN DISPOSITIVO MÓVIL (QR)                   --}}
    {{-- ===================================================================== --}}
    <div id="modalQrMovil" class="modal-backdrop" onclick="if (event.target === this) cerrarModalesTaller()">
        <div class="mqr-card" role="dialog" aria-modal="true" aria-labelledby="mqrTitulo">
            <div class="mqr-body">
                <div style="width: 100%; display: flex; justify-content: flex-end; margin-bottom: -10px;">
                    <button type="button" class="tlr-close-x" onclick="cerrarModalesTaller()" aria-label="Cerrar">×</button>
                </div>

                <h2 id="mqrTitulo" style="font-size: 21px; font-weight: 700; color: #182230; margin: 0;">
                    Iniciar Registro en Dispositivo Móvil
                </h2>

                <div>
                    <span id="mqrCodigoBadge" class="code-mono whitespace-nowrap" style="display: inline-flex; align-items: center; padding: 4px 12px; border-radius: 9999px; background: #EFF6FF; border: 1px solid #BFDBFE; color: #1D4ED8; font-size: 13px; font-weight: 700; white-space: nowrap;">
                        ORD-000000
                    </span>
                </div>

                <p id="mqrSub" style="font-size: 15px; color: #667085; line-height: 1.5; margin: 0; max-width: 480px;">
                    Escanea este código QR con tu celular o tablet para abrir el escáner de componentes.
                </p>

                <div id="mqrSvgContainer" class="mqr-box"></div>

                <div id="mqrNotaAzul" style="font-size: 14px; font-weight: 500; color: #1764D9;">
                    Código temporal. Acceso exclusivo para el técnico autorizado.
                </div>

                <div id="mqrCountdown" style="font-size: 14px; font-weight: 500; color: #182230;">
                    Expira en 30:00 · Técnico: —
                </div>
            </div>

            <div class="mqr-footer">
                <button
                    type="button"
                    onclick="cerrarModalesTaller()"
                    style="height: 42px; padding: 0 18px; border-radius: 8px; border: none; background: #F2F4F7; color: #182230; font-family: var(--font-sans); font-size: 13.5px; font-weight: 600; cursor: pointer;"
                >
                    Cerrar
                </button>
                <a
                    id="mqrBtnAbrirEquipo"
                    href="#"
                    style="height: 42px; padding: 0 18px; border-radius: 8px; border: 1px solid #D1D5DB; background: #FFFFFF; color: #182230; font-size: 13.5px; font-weight: 600; text-decoration: none; display: inline-flex; align-items: center;"
                >
                    Abrir en este equipo
                </a>
                <a
                    id="mqrBtnRenovar"
                    href="#"
                    style="height: 42px; padding: 0 18px; border-radius: 8px; border: none; background: #2563EB; color: #FFFFFF; font-size: 13.5px; font-weight: 600; text-decoration: none; display: inline-flex; align-items: center;"
                >
                    Renovar QR
                </a>
            </div>
        </div>
    </div>

    {{-- ===================================================================== --}}
    {{-- MODAL 5: REPORTE TÉCNICO Y DE CALIDAD                                 --}}
    {{-- ===================================================================== --}}
    <div id="modalReporteCalidad" class="modal-backdrop" onclick="if (event.target === this) cerrarModalesTaller()">
        <div class="mrep-card" role="dialog" aria-modal="true" aria-labelledby="mrepTitulo">
            <div class="mrep-head">
                <div>
                    <h2 id="mrepTitulo" style="font-size: 20px; font-weight: 700; color: #202A38; margin: 0;">
                        Reporte Técnico y de Calidad
                    </h2>
                    <p id="mrepSub" style="font-size: 13.5px; color: #596575; margin: 5px 0 0 0;">
                        Cliente: — | Ingreso: — | Finalización Técnica: —
                    </p>
                </div>
                <button type="button" class="tlr-close-x no-print-modal" onclick="cerrarModalesTaller()" aria-label="Cerrar">×</button>
            </div>

            <div class="mrep-body">
                {{-- 1. Resumen de Intervención --}}
                <div>
                    <h3 class="mrep-section-title">Resumen de Intervención</h3>
                    <div id="mrepActividades" class="mrep-soft-box">—</div>
                </div>

                {{-- 2. Autorización del Presupuesto / Situación Financiera --}}
                <div>
                    <h3 id="mrepFinTitulo" class="mrep-section-title">Autorización del Presupuesto</h3>
                    <div id="mrepFinBox" class="mrep-soft-box"></div>
                </div>

                {{-- 3. Repuestos Utilizados / Componentes Instalados --}}
                <div>
                    <h3 id="mrepCompTitulo" class="mrep-section-title">Componentes Instalados</h3>
                    <div id="mrepCompBox" class="mrep-soft-box" style="display: flex; flex-direction: column; gap: 8px;"></div>
                </div>

                {{-- 4. Pruebas de Control de Calidad --}}
                <div>
                    <h3 class="mrep-section-title">Pruebas de Control de Calidad</h3>
                    <div class="mrep-soft-box" style="display: flex; flex-direction: column; gap: 10px;">
                        <div id="mrepQaEstado" style="font-weight: 700; color: #25804A;">
                            Estado: Lista para entrega (Pruebas superadas)
                        </div>
                        <div id="mrepQaLista" style="display: flex; flex-direction: column; gap: 6px;"></div>
                    </div>
                </div>

                {{-- 5. Nota del técnico --}}
                <div>
                    <h3 class="mrep-section-title">Nota del técnico</h3>
                    <div id="mrepNotaTecnico" class="mrep-soft-box">—</div>
                </div>
            </div>

            <div class="mrep-footer">
                <div id="mrepEstadosBar" style="display: flex; flex-wrap: wrap; gap: 6px;"></div>

                <div class="no-print-modal" style="display: inline-flex; align-items: center; gap: 10px;">
                    <button
                        type="button"
                        onclick="cerrarModalesTaller()"
                        style="height: 40px; padding: 0 16px; border-radius: 8px; border: none; background: #F3F4F6; color: #374151; font-family: var(--font-sans); font-size: 13.5px; font-weight: 600; cursor: pointer;"
                    >
                        Cerrar
                    </button>
                    <button
                        type="button"
                        onclick="window.print()"
                        style="height: 40px; padding: 0 18px; border-radius: 8px; border: none; background: #2463D4; color: #FFFFFF; font-family: var(--font-sans); font-size: 13.5px; font-weight: 600; cursor: pointer;"
                    >
                        Exportar PDF
                    </button>
                </div>
            </div>
        </div>
    </div>

    {{-- Modales compartidos de Servicio Técnico (Presupuesto Enviado y Preparar Devolución) --}}
    @include('taller.reparaciones._modales-servicio')
@endsection

@push('scripts')
<script>
    (function () {
        const AUTO_OPEN_QR = {!! $openQrConfigJson !!};
        const TECNICO_ACTUAL = @php echo json_encode(Auth::user()->nombre_completo ?? 'Técnico', JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT); @endphp;

        let reservaActual = null;
        let qrTimerId = null;

        function detenerTimerQr() {
            if (qrTimerId !== null) {
                clearInterval(qrTimerId);
                qrTimerId = null;
            }
        }

        window.cerrarModalesTaller = function () {
            detenerTimerQr();
            document.getElementById('modalDetalleReserva').classList.remove('open');
            document.getElementById('modalConfirmarInicio').classList.remove('open');
            document.getElementById('modalQrMovil').classList.remove('open');
            document.getElementById('modalReporteCalidad').classList.remove('open');
        };

        /* === MODAL 1: DETALLE DE RESERVA === */
        window.abrirModalReserva = function (data) {
            window.cerrarModalesTaller();
            reservaActual = data;

            document.getElementById('mresTitulo').textContent = 'Detalle de Reserva - ' + data.codigo;
            document.getElementById('mresBadgeFin').textContent = 'Habilitada por Caja - ' + data.estado_financiero;
            document.getElementById('mresSub').textContent = 'Cliente: ' + data.cliente + ' | Producto: ' + data.titulo;

            const tbody = document.getElementById('mresTablaBody');
            tbody.innerHTML = '';

            const piezas = data.piezas || [];
            const esPendiente = !!data.es_pendiente;

            piezas.forEach(function (pz, idx) {
                const tr = document.createElement('tr');

                const tdChk = document.createElement('td');
                tdChk.style.textAlign = 'center';
                const chk = document.createElement('input');
                chk.type = 'checkbox';
                chk.className = 'mres-chk-item';
                chk.style.cssText = 'width: 17px; height: 17px; accent-color: #2563EB; cursor: pointer;';
                chk.checked = !esPendiente;
                chk.disabled = !esPendiente;
                chk.setAttribute('aria-label', 'Verificar ' + pz.nombre);
                chk.addEventListener('change', actualizarContadorReserva);
                tdChk.appendChild(chk);

                const tdCat = document.createElement('td');
                tdCat.style.fontWeight = '600';
                tdCat.textContent = pz.categoria || 'Componente';

                const tdSku = document.createElement('td');
                tdSku.className = 'code-mono';
                tdSku.style.fontSize = '12px';
                tdSku.textContent = pz.sku;

                const tdEsp = document.createElement('td');
                tdEsp.textContent = pz.especificaciones || pz.nombre;

                const tdEst = document.createElement('td');
                const badge = document.createElement('span');
                badge.className = 'tlr-badge green';
                badge.textContent = pz.estado_stock || (esPendiente ? 'Reservado' : 'Asignado');
                tdEst.appendChild(badge);

                const tdCant = document.createElement('td');
                tdCant.style.cssText = 'text-align: center; font-weight: 700;';
                tdCant.textContent = String(pz.cantidad);

                tr.appendChild(tdChk);
                tr.appendChild(tdCat);
                tr.appendChild(tdSku);
                tr.appendChild(tdEsp);
                tr.appendChild(tdEst);
                tr.appendChild(tdCant);
                tbody.appendChild(tr);
            });

            const btnIniciar = document.getElementById('mresBtnIniciar');
            if (esPendiente) {
                btnIniciar.style.display = 'inline-flex';
                btnIniciar.style.alignItems = 'center';
            } else {
                btnIniciar.style.display = 'none';
            }

            actualizarContadorReserva();
            document.getElementById('modalDetalleReserva').classList.add('open');
        };

        function actualizarContadorReserva() {
            const checks = Array.from(document.querySelectorAll('#mresTablaBody .mres-chk-item'));
            const total = checks.length;
            const marcados = checks.filter(function (c) { return c.checked; }).length;
            document.getElementById('mresContador').textContent = 'Componentes recibidos: ' + marcados + ' de ' + total;

            const btnIniciar = document.getElementById('mresBtnIniciar');
            const todosMarcados = total > 0 && marcados === total;
            btnIniciar.disabled = !todosMarcados;
            btnIniciar.classList.toggle('ready', todosMarcados);
        }

        document.getElementById('mresBtnIniciar').addEventListener('click', function () {
            if (!reservaActual || this.disabled) return;
            const payload = {
                tipo: 'ord',
                codigo: reservaActual.codigo,
                tecnico: TECNICO_ACTUAL,
                url_post: reservaActual.url_iniciar,
            };
            window.abrirModalConfirmarInicio(payload);
        });

        /* === MODAL 2: CONFIRMAR INICIO DE TRABAJO === */
        window.abrirModalConfirmarInicio = function (data) {
            window.cerrarModalesTaller();

            const titulo = document.getElementById('minitTitulo');
            const desc = document.getElementById('minitDesc');
            const form = document.getElementById('formConfirmarInicio');
            const inpRec = document.getElementById('minitRecepcionInput');
            const btnSub = document.getElementById('minitBtnSubmit');

            btnSub.disabled = false;
            btnSub.textContent = 'Sí, Iniciar Trabajo';
            form.action = data.url_post;

            if (data.tipo === 'ord') {
                titulo.textContent = '¿Iniciar ' + data.codigo + '?';
                desc.textContent =
                    'Al iniciar, esta orden pasará al estado En Ensamblaje, quedará asignada a ' +
                    data.tecnico +
                    ' y se generará el código QR para el registro móvil.';
                inpRec.disabled = false;
                inpRec.value = '1';
            } else {
                titulo.textContent = '¿Iniciar diagnóstico de ' + data.codigo + '?';
                desc.textContent =
                    'Al iniciar, esta orden pasará al estado En Diagnóstico y quedará asignada a ' +
                    data.tecnico + '.';
                inpRec.disabled = true;
            }

            document.getElementById('modalConfirmarInicio').classList.add('open');
        };

        document.getElementById('formConfirmarInicio').addEventListener('submit', function () {
            const btnSub = document.getElementById('minitBtnSubmit');
            btnSub.disabled = true;
            btnSub.textContent = 'Iniciando...';
        });

        /* === MODAL 4: REGISTRO EN DISPOSITIVO MÓVIL (QR) === */
        window.abrirModalQr = function (data) {
            window.cerrarModalesTaller();

            document.getElementById('mqrTitulo').textContent = 'Iniciar Registro en Dispositivo Móvil';
            const badgeCod = document.getElementById('mqrCodigoBadge');
            if (badgeCod) badgeCod.textContent = data.codigo;
            document.getElementById('mqrSub').textContent =
                'Escanea este código QR con tu celular o tablet para abrir el escáner de componentes de la ' + data.codigo + '.';

            const svgCont = document.getElementById('mqrSvgContainer');
            svgCont.innerHTML = '';

            const tpl = document.getElementById('qr-svg-' + data.codigo);
            const countdownEl = document.getElementById('mqrCountdown');
            const btnRenovar = document.getElementById('mqrBtnRenovar');

            if (data.es_mi_orden && tpl) {
                svgCont.appendChild(tpl.content.cloneNode(true));
                btnRenovar.style.display = 'inline-flex';
                btnRenovar.href = data.url_renovar;

                let segundos = Number(data.expires_in_seconds || 1800);
                function pintarTiempo() {
                    const m = String(Math.floor(segundos / 60)).padStart(2, '0');
                    const s = String(segundos % 60).padStart(2, '0');
                    countdownEl.textContent = segundos > 0
                        ? ('Expira en ' + m + ':' + s + ' · Técnico: ' + data.tecnico)
                        : ('Código expirado · Pulsa Renovar QR · Técnico: ' + data.tecnico);
                }
                pintarTiempo();
                qrTimerId = setInterval(function () {
                    if (segundos > 0) {
                        segundos--;
                        pintarTiempo();
                    } else {
                        detenerTimerQr();
                    }
                }, 1000);
            } else {
                const msg = document.createElement('div');
                msg.style.cssText = 'font-size: 12.5px; color: #637085; padding: 12px; line-height: 1.5;';
                msg.textContent = 'El código QR móvil está habilitado exclusivamente para el técnico asignado (' + data.tecnico + '). Puedes consultar la orden en este equipo.';
                svgCont.appendChild(msg);
                btnRenovar.style.display = 'none';
                countdownEl.textContent = 'Técnico asignado: ' + data.tecnico;
            }

            document.getElementById('mqrBtnAbrirEquipo').href = data.url_show;
            document.getElementById('modalQrMovil').classList.add('open');
        };

        /* === MODAL 5: REPORTE TÉCNICO Y DE CALIDAD === */
        window.abrirModalReporte = function (data) {
            window.cerrarModalesTaller();

            document.getElementById('mrepTitulo').textContent = 'Reporte Técnico y de Calidad - ' + data.codigo;
            document.getElementById('mrepSub').textContent =
                'Cliente: ' + data.cliente + ' | Ingreso: ' + data.ingreso + ' | Finalización Técnica: ' + data.egreso;

            const actEl = document.getElementById('mrepActividades');
            actEl.textContent = data.actividades + (data.programas ? (' — Programas instalados: ' + data.programas) : '');

            // Bloque financiero / presupuesto
            const fin = data.financiero || {};
            document.getElementById('mrepFinTitulo').textContent = fin.es_rep
                ? 'Autorización del Presupuesto'
                : 'Resumen Financiero de la Orden';

            const finBox = document.getElementById('mrepFinBox');
            finBox.innerHTML = '';

            function addFinRow(label, val, strong) {
                const r = document.createElement('div');
                r.style.cssText = 'display: flex; justify-content: space-between; gap: 12px; padding: 3px 0;';
                const l = document.createElement('span');
                l.style.color = '#637085';
                l.textContent = label;
                const v = document.createElement('span');
                v.style.fontWeight = strong ? '700' : '600';
                v.style.color = '#172235';
                v.textContent = val;
                r.appendChild(l);
                r.appendChild(v);
                finBox.appendChild(r);
            }

            if (fin.es_rep) {
                addFinRow('Estado del presupuesto', fin.presupuesto_estado || '—', true);
                addFinRow('Fecha de autorización', fin.fecha_autorizacion || '—', false);
                addFinRow('Asesor responsable', fin.asesor_responsable || '—', false);
                addFinRow('Importe total', 'Bs. ' + (fin.total_bs || '0,00'), true);
                addFinRow('Abonos registrados', 'Bs. ' + (fin.abonado_bs || '0,00'), false);
                addFinRow('Saldo pendiente', 'Bs. ' + (fin.saldo_bs || '0,00'), true);
            } else {
                addFinRow('Estado financiero', fin.estado || '—', true);
                addFinRow('Importe total', 'Bs. ' + (fin.total_bs || '0,00'), true);
                addFinRow('Abonos registrados', 'Bs. ' + (fin.abonado_bs || '0,00'), false);
                addFinRow('Saldo pendiente', 'Bs. ' + (fin.saldo_bs || '0,00'), true);
            }

            // Repuestos / Componentes
            document.getElementById('mrepCompTitulo').textContent = data.tipo === 'rep'
                ? 'Repuestos Utilizados'
                : 'Componentes Instalados';

            const compBox = document.getElementById('mrepCompBox');
            compBox.innerHTML = '';
            const comps = data.componentes || [];

            if (comps.length === 0) {
                const empty = document.createElement('div');
                empty.style.color = '#637085';
                empty.textContent = 'No se utilizaron repuestos físicos adicionales en esta intervención.';
                compBox.appendChild(empty);
            } else {
                comps.forEach(function (c) {
                    const row = document.createElement('div');
                    row.style.cssText = 'display: flex; justify-content: space-between; align-items: flex-start; gap: 10px; padding-bottom: 6px; border-bottom: 1px solid #E5E9EF;';

                    const left = document.createElement('div');
                    const n = document.createElement('div');
                    n.style.cssText = 'font-weight: 600; color: #172235;';
                    n.textContent = c.cantidad + 'x ' + c.nombre;
                    const s = document.createElement('div');
                    s.className = 'code-mono';
                    s.style.cssText = 'font-size: 11px; color: #637085;';
                    s.textContent = 'SKU: ' + c.sku + (c.series && c.series.length ? (' · S/N: ' + c.series.join(', ')) : '');
                    left.appendChild(n);
                    left.appendChild(s);

                    row.appendChild(left);
                    compBox.appendChild(row);
                });
                if (compBox.lastElementChild) {
                    compBox.lastElementChild.style.borderBottom = 'none';
                    compBox.lastElementChild.style.paddingBottom = '0';
                }
            }

            // Control de calidad
            document.getElementById('mrepQaEstado').textContent = 'Estado: ' + (data.qa_estado || 'Lista para entrega (Pruebas superadas)');
            const qaLista = document.getElementById('mrepQaLista');
            qaLista.innerHTML = '';
            (data.qa_items || []).forEach(function (qi) {
                const line = document.createElement('div');
                line.style.cssText = 'display: flex; align-items: center; gap: 8px; font-size: 12.5px; color: #1F2937;';
                const ic = document.createElement('span');
                ic.style.cssText = 'font-weight: 700; color: ' + (qi.aprobado ? '#25804A' : '#9CA3AF') + ';';
                ic.textContent = qi.aprobado ? '✓' : '○';
                const tx = document.createElement('span');
                tx.textContent = qi.etiqueta;
                line.appendChild(ic);
                line.appendChild(tx);
                qaLista.appendChild(line);
            });

            // Nota del técnico
            document.getElementById('mrepNotaTecnico').textContent = data.observaciones || '—';

            // 3 Estados independientes en el footer
            const estadosBar = document.getElementById('mrepEstadosBar');
            estadosBar.innerHTML = '';
            const est = data.estados || {};

            function addEstadoPill(texto, clase) {
                const sp = document.createElement('span');
                sp.className = 'tlr-badge ' + clase;
                sp.textContent = texto;
                estadosBar.appendChild(sp);
            }

            addEstadoPill('Técnico: ' + (est.tecnico || '—'), 'green');
            addEstadoPill(
                'Financiero: ' + (est.financiero || '—'),
                (est.financiero === 'Pagada' || est.financiero === 'Sin Cargo') ? 'green' : 'amber'
            );
            addEstadoPill(
                'Entrega: ' + (est.entrega || 'Pendiente'),
                est.entrega === 'Entregada' ? 'green' : 'gray'
            );

            document.getElementById('modalReporteCalidad').classList.add('open');
        };

        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') {
                window.cerrarModalesTaller();
                const mcol = document.getElementById('modalOrdenNoDisponible');
                if (mcol) mcol.classList.remove('open');
            }
        });

        // Si el técnico pulsó "Renovar QR", reabrir automáticamente el Modal 4 con el QR recién firmado
        if (AUTO_OPEN_QR) {
            const btnQr = document.querySelector('.js-open-qr[data-codigo="' + AUTO_OPEN_QR + '"]');
            if (btnQr && btnQr.dataset.payload) {
                window.abrirModalQr(JSON.parse(btnQr.dataset.payload));
            }
        }
    })();
</script>
@endpush
