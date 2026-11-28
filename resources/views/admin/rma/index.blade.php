@extends('layouts.app')

@section('title', 'Garantías y RMA — InfoMeta')
@section('breadcrumb-parent', 'Panel de Administrador')
@section('breadcrumb-current', 'Garantías y RMA')

@section('content')
    @php
        use Illuminate\Support\Str;

        $hayFiltrosRma = ($termino ?? '') !== '' || ($estadoFiltro ?? '') !== '';
        $rmaConfig = [
            'baseUrl' => url('/admin/rma'),
            'reabrirRegistro' => $errors->any() && old('_modal') === 'registrar_rma',
            'origenPrevio' => old('origen_producto', 'cliente'),
        ];
    @endphp

    <style>
        .rma-page {
            display: flex;
            flex-direction: column;
            gap: 20px;
        }

        .rma-eyebrow {
            font-size: 10px;
            font-weight: 600;
            letter-spacing: 0.08em;
            color: #687384;
            text-transform: uppercase;
            margin-bottom: 4px;
        }

        .rma-header-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 16px;
            flex-wrap: wrap;
        }

        .rma-title {
            font-size: 30px;
            font-weight: 700;
            color: #202938;
            letter-spacing: -0.02em;
            line-height: 1.18;
        }

        .rma-subtitle {
            margin-top: 6px;
            font-size: 13px;
            color: #687384;
            line-height: 1.45;
        }

        .rma-btn-primary {
            height: 40px;
            padding: 0 16px;
            border-radius: 6px;
            border: none;
            background-color: #2264E5;
            color: #FFFFFF;
            font-size: 13px;
            font-weight: 600;
            font-family: inherit;
            display: inline-flex;
            align-items: center;
            gap: 7px;
            cursor: pointer;
            transition: background-color 0.15s ease;
        }

        .rma-btn-primary:hover {
            background-color: #1B54C5;
        }

        /* 2 Tarjetas KPI */
        .rma-kpi-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 400px));
            gap: 20px;
        }

        .rma-kpi-card {
            min-height: 140px;
            background-color: #FFFFFF;
            border: 1px solid #E4E7EC;
            border-radius: 10px;
            padding: 24px;
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 16px;
        }

        .rma-kpi-copy {
            display: flex;
            flex-direction: column;
            gap: 4px;
        }

        .rma-kpi-title {
            font-size: 14px;
            font-weight: 600;
            color: #202938;
        }

        .rma-kpi-sub {
            font-size: 12px;
            color: #687384;
        }

        .rma-kpi-num {
            margin-top: 10px;
            font-size: 40px;
            font-weight: 700;
            color: #202938;
            line-height: 1.05;
            letter-spacing: -0.02em;
        }

        .rma-kpi-icon {
            width: 44px;
            height: 44px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }

        .rma-kpi-icon.red {
            background-color: #FEF0F0;
            color: #A62E34;
        }

        .rma-kpi-icon.amber {
            background-color: #FFF6D8;
            color: #79530B;
        }

        /* Bandeja compacta de escalados desde Taller */
        .rma-esc-card {
            background-color: #FFFDF5;
            border: 1px solid #FDE68A;
            border-radius: 10px;
            padding: 14px 18px;
            display: flex;
            flex-direction: column;
            gap: 10px;
        }

        .rma-esc-head {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 10px;
            flex-wrap: wrap;
        }

        .rma-esc-title {
            font-size: 13px;
            font-weight: 600;
            color: #92400E;
        }

        .rma-esc-list {
            display: flex;
            flex-direction: column;
            gap: 8px;
        }

        .rma-esc-item {
            background-color: #FFFFFF;
            border: 1px solid #FDE68A;
            border-radius: 8px;
            padding: 10px 14px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
            flex-wrap: wrap;
        }

        /* Tarjeta de Tabla */
        .rma-card {
            background-color: #FFFFFF;
            border: 1px solid #E4E7EC;
            border-radius: 10px;
            overflow: hidden;
        }

        .rma-card-header {
            padding: 20px;
            display: flex;
            flex-direction: column;
            gap: 14px;
        }

        .rma-card-top {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
            flex-wrap: wrap;
        }

        .rma-card-title {
            font-size: 17px;
            font-weight: 600;
            color: #202938;
        }

        .rma-card-sub {
            font-size: 12px;
            color: #687384;
            margin-top: 2px;
        }

        .rma-btn-export {
            height: 40px;
            padding: 0 14px;
            border-radius: 6px;
            border: 1px solid #E4E7EC;
            background-color: #FFFFFF;
            color: #202938;
            font-size: 13px;
            font-weight: 600;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 7px;
            transition: background-color 0.15s ease;
        }

        .rma-btn-export:hover {
            background-color: #F8F9FB;
        }

        .rma-filter-row {
            display: flex;
            align-items: center;
            gap: 12px;
            flex-wrap: wrap;
        }

        .rma-search-box {
            flex: 1;
            min-width: 240px;
            height: 40px;
            border: 1px solid #E4E7EC;
            border-radius: 6px;
            padding: 0 12px;
            display: flex;
            align-items: center;
            gap: 8px;
            background-color: #FFFFFF;
        }

        .rma-search-box:focus-within {
            border-color: #2264E5;
        }

        .rma-search-box input {
            border: none;
            outline: none;
            width: 100%;
            font-size: 13px;
            color: #202938;
            font-family: inherit;
            background: transparent;
        }

        .rma-search-box input::placeholder {
            color: #98A2B3;
        }

        .rma-filter-select {
            height: 40px;
            min-width: 200px;
            padding: 0 12px;
            border: 1px solid #E4E7EC;
            border-radius: 6px;
            background-color: #FFFFFF;
            color: #202938;
            font-size: 13px;
            font-weight: 500;
            font-family: inherit;
            cursor: pointer;
        }

        .rma-filter-select:focus {
            outline: none;
            border-color: #2264E5;
        }

        .rma-table-wrap {
            width: 100%;
            overflow-x: auto;
        }

        .rma-table {
            width: 100%;
            border-collapse: collapse;
            min-width: 960px;
        }

        .rma-table thead th {
            background-color: #F8F9FB;
            color: #687384;
            font-size: 11px;
            font-weight: 600;
            text-align: left;
            padding: 12px 16px;
            border-top: 1px solid #E4E7EC;
            border-bottom: 1px solid #E4E7EC;
            white-space: nowrap;
        }

        .rma-table tbody td {
            padding: 14px 16px;
            border-bottom: 1px solid #EEF2F6;
            vertical-align: middle;
        }

        .rma-table tbody tr:last-child td {
            border-bottom: none;
        }

        .rma-table tbody tr:hover {
            background-color: #FAFBFC;
        }

        .rma-date-main {
            display: block;
            font-size: 12px;
            font-weight: 600;
            color: #202938;
        }

        .rma-code-sub {
            display: block;
            font-size: 10.5px;
            color: #687384;
            font-family: var(--font-mono);
            margin-top: 2px;
        }

        .rma-prod-name {
            display: block;
            font-size: 13px;
            font-weight: 600;
            color: #202938;
            line-height: 1.35;
        }

        .rma-prod-spec {
            display: block;
            font-size: 11.5px;
            color: #687384;
            margin-top: 2px;
        }

        .rma-sn {
            font-family: var(--font-mono);
            font-size: 11.5px;
            color: #687384;
            white-space: nowrap;
        }

        .rma-client-main {
            display: block;
            font-size: 12.5px;
            font-weight: 500;
            color: #202938;
        }

        .rma-falla {
            font-size: 12px;
            color: #687384;
            line-height: 1.4;
            max-width: 240px;
        }

        .rma-status-box {
            display: inline-flex;
            align-items: center;
            border-radius: 6px;
            padding: 6px 10px;
            font-size: 12px;
            font-weight: 600;
            border: 1px solid transparent;
            white-space: nowrap;
        }

        .rma-status-box.cuarentena {
            background-color: #FEF0F0;
            border-color: #F3D4D6;
            color: #A62E34;
        }

        .rma-status-box.proveedor {
            background-color: #FFF6D8;
            border-color: #EEDD9E;
            color: #79530B;
        }

        .rma-status-box.resuelto {
            background-color: #ECFDF3;
            border-color: #BBF7D0;
            color: #167647;
        }

        .rma-action-icon-btn {
            width: 32px;
            height: 32px;
            border-radius: 6px;
            border: 1px solid #E4E7EC;
            background-color: #FFFFFF;
            color: #475467;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: background-color 0.15s ease, border-color 0.15s ease, color 0.15s ease;
        }

        .rma-action-icon-btn:hover {
            background-color: #EFF6FF;
            border-color: #BFDBFE;
            color: #2264E5;
        }

        /* Footer & Pagination */
        .rma-table-footer {
            padding: 16px 20px;
            border-top: 1px solid #E4E7EC;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
            flex-wrap: wrap;
        }

        .rma-page-text {
            font-size: 12.5px;
            color: #687384;
        }

        .rma-pagination {
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }

        .rma-page-link {
            min-width: 32px;
            height: 32px;
            padding: 0 10px;
            border-radius: 6px;
            border: 1px solid #E4E7EC;
            background-color: #FFFFFF;
            color: #344054;
            font-size: 12.5px;
            font-weight: 500;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }

        .rma-page-link:hover {
            background-color: #F8F9FB;
        }

        .rma-page-link.active {
            background-color: #34445D;
            border-color: #34445D;
            color: #FFFFFF;
            font-weight: 600;
        }

        .rma-page-link.disabled {
            opacity: 0.45;
            pointer-events: none;
        }

        .rma-bottom-note {
            background-color: #F8F9FB;
            border-top: 1px solid #E4E7EC;
            padding: 13px 20px;
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 11px;
            color: #687384;
        }

        /* Modals */
        .rma-modal-backdrop {
            position: fixed;
            inset: 0;
            background-color: rgba(15, 23, 42, 0.5);
            display: none;
            align-items: center;
            justify-content: center;
            padding: 16px;
            z-index: 90;
        }

        .rma-modal-backdrop.open {
            display: flex;
        }

        /* Modal 1: Registrar Producto en Cuarentena */
        .rma-reg-card {
            width: 100%;
            max-width: 600px;
            background-color: #FFFFFF;
            border: 1px solid #E5E7EB;
            border-radius: 16px;
            box-shadow: 0 22px 50px rgba(15, 23, 42, 0.18);
            display: flex;
            flex-direction: column;
            overflow: hidden;
        }

        .rma-reg-header {
            padding: 22px 28px;
            border-bottom: 1px solid #E5E7EB;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
        }

        .rma-reg-title {
            font-size: 21px;
            font-weight: 600;
            color: #111827;
        }

        .rma-close-btn {
            width: 34px;
            height: 34px;
            border-radius: 8px;
            border: none;
            background: transparent;
            color: #6B7280;
            font-size: 22px;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }

        .rma-close-btn:hover {
            background-color: #F3F4F6;
            color: #111827;
        }

        .rma-reg-body {
            padding: 24px 28px;
            max-height: 74vh;
            overflow-y: auto;
            display: flex;
            flex-direction: column;
            gap: 16px;
        }

        .rma-field {
            display: flex;
            flex-direction: column;
            gap: 6px;
        }

        .rma-label {
            font-size: 13px;
            font-weight: 500;
            color: #111827;
        }

        .rma-req {
            color: #DC2626;
        }

        .rma-origin-box {
            border: 1px solid #DEE4EC;
            border-radius: 8px;
            padding: 12px 14px;
            display: flex;
            flex-direction: column;
            gap: 10px;
            background-color: #FFFFFF;
        }

        .rma-radio-row {
            display: flex;
            align-items: center;
            gap: 10px;
            font-size: 13px;
            color: #111827;
            cursor: pointer;
        }

        .rma-radio-row input[type="radio"] {
            width: 16px;
            height: 16px;
            accent-color: #2563EB;
            cursor: pointer;
        }

        .rma-grid-2 {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 16px;
        }

        .rma-input,
        .rma-select,
        .rma-textarea {
            width: 100%;
            border: 1px solid #D1D5DB;
            border-radius: 8px;
            font-size: 13px;
            color: #111827;
            font-family: inherit;
            background-color: #FFFFFF;
        }

        .rma-input,
        .rma-select {
            height: 40px;
            padding: 0 12px;
        }

        .rma-textarea {
            padding: 10px 12px;
            min-height: 96px;
            resize: vertical;
        }

        .rma-input:focus,
        .rma-select:focus,
        .rma-textarea:focus {
            outline: none;
            border-color: #2563EB;
        }

        .rma-upload-btn {
            width: 100%;
            height: 44px;
            border-radius: 9px;
            border: 1px solid #A8C5EF;
            background-color: #FFFFFF;
            color: #2563EB;
            font-size: 13px;
            font-weight: 600;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            cursor: pointer;
            transition: background-color 0.15s ease;
        }

        .rma-upload-btn:hover {
            background-color: #EFF6FF;
        }

        .rma-files-hint {
            font-size: 11.5px;
            color: #475467;
        }

        .rma-check-row {
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 13px;
            color: #374151;
            cursor: pointer;
        }

        .rma-check-row input[type="checkbox"] {
            width: 16px;
            height: 16px;
            accent-color: #2563EB;
            cursor: pointer;
        }

        .rma-divider {
            height: 1px;
            background-color: #E5E7EB;
            border: none;
        }

        .rma-initial-state-box {
            background-color: #F9FAFB;
            border: 1px solid #E5E7EB;
            border-radius: 10px;
            padding: 12px 14px;
            display: flex;
            flex-direction: column;
            gap: 6px;
        }

        .rma-initial-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 10px;
        }

        .rma-initial-pill {
            padding: 4px 10px;
            border-radius: 6px;
            background-color: #FEF2F2;
            border: 1px solid #FECACA;
            color: #B91C1C;
            font-size: 12px;
            font-weight: 600;
        }

        .rma-initial-note {
            font-size: 11px;
            color: #716E6E;
            line-height: 1.45;
        }

        .rma-reg-footer {
            padding: 16px 28px;
            border-top: 1px solid #E5E7EB;
            display: flex;
            justify-content: flex-end;
            align-items: center;
            gap: 10px;
        }

        .rma-btn-cancel {
            height: 40px;
            padding: 0 16px;
            border-radius: 8px;
            border: none;
            background-color: #F3F4F6;
            color: #374151;
            font-size: 13px;
            font-weight: 600;
            font-family: inherit;
            cursor: pointer;
        }

        .rma-btn-cancel:hover {
            background-color: #E5E7EB;
        }

        .rma-btn-submit {
            height: 40px;
            padding: 0 18px;
            border-radius: 8px;
            border: none;
            background-color: #2563EB;
            color: #FFFFFF;
            font-size: 13px;
            font-weight: 600;
            font-family: inherit;
            cursor: pointer;
        }

        .rma-btn-submit:hover {
            background-color: #1D4ED8;
        }

        /* Modal 2: Gestionar Caso RMA */
        .rma-mng-card {
            width: 100%;
            max-width: 520px;
            max-height: 90vh;
            overflow-y: auto;
            background-color: #FFFFFF;
            border: 1px solid #E4E7EC;
            border-radius: 16px;
            padding: 24px;
            box-shadow: 0 22px 50px rgba(15, 23, 42, 0.18);
            display: flex;
            flex-direction: column;
            gap: 16px;
        }

        .rma-mng-summary {
            background-color: #F8FAFC;
            border: 1px solid #E4E7EC;
            border-radius: 10px;
            padding: 14px;
            display: flex;
            flex-direction: column;
            gap: 8px;
        }

        .rma-mng-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 8px 12px;
            font-size: 12px;
        }

        .rma-mng-k {
            display: block;
            font-size: 10.5px;
            color: #687384;
            text-transform: uppercase;
            font-weight: 600;
        }

        .rma-mng-v {
            display: block;
            font-size: 12.5px;
            font-weight: 600;
            color: #202938;
        }

        .rma-evid-grid {
            display: flex;
            gap: 8px;
            flex-wrap: wrap;
            margin-top: 4px;
        }

        .rma-evid-thumb {
            width: 60px;
            height: 60px;
            border-radius: 8px;
            border: 1px solid #E4E7EC;
            overflow: hidden;
            display: block;
        }

        .rma-evid-thumb img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .rma-mng-tabs {
            display: flex;
            gap: 8px;
        }

        .rma-mng-tab {
            flex: 1;
            height: 36px;
            border-radius: 8px;
            border: 1px solid #E4E7EC;
            background-color: #F8F9FB;
            color: #475467;
            font-size: 12px;
            font-weight: 600;
            font-family: inherit;
            cursor: pointer;
        }

        .rma-mng-tab.active {
            background-color: #EFF6FF;
            border-color: #2563EB;
            color: #1D4ED8;
        }

        @media (max-width: 720px) {
            .rma-grid-2,
            .rma-mng-grid {
                grid-template-columns: 1fr;
            }
            .rma-reg-header,
            .rma-reg-body,
            .rma-reg-footer {
                padding-left: 18px;
                padding-right: 18px;
            }
        }
    </style>

    <div class="rma-page">
        <!-- Encabezado -->
        <header>
            <div class="rma-eyebrow">SERVICIO POSVENTA</div>
            <div class="rma-header-row">
                <h1 class="rma-title">Cuarentena y Devoluciones (RMA)</h1>
                <button type="button" class="rma-btn-primary" onclick="abrirModalRegistrarRma()">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <line x1="12" y1="5" x2="12" y2="19"></line>
                        <line x1="5" y1="12" x2="19" y2="12"></line>
                    </svg>
                    <span>Registrar falla</span>
                </button>
            </div>
            <p class="rma-subtitle">Controla los productos con fallas y el seguimiento de sus garantías.</p>
        </header>

        <!-- Fila de 2 Tarjetas KPI -->
        <section class="rma-kpi-grid" aria-label="Indicadores de cuarentena y garantías">
            <article class="rma-kpi-card">
                <div class="rma-kpi-copy">
                    <span class="rma-kpi-title">En Cuarentena</span>
                    <span class="rma-kpi-sub">Separados del inventario disponible</span>
                    <span class="rma-kpi-num">{{ $countCuarentena }}</span>
                </div>
                <div class="rma-kpi-icon red" aria-hidden="true">
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path>
                        <line x1="12" y1="8" x2="12" y2="12"></line>
                        <line x1="12" y1="16" x2="12.01" y2="16"></line>
                    </svg>
                </div>
            </article>

            <article class="rma-kpi-card">
                <div class="rma-kpi-copy">
                    <span class="rma-kpi-title">En Gestión con Proveedor</span>
                    <span class="rma-kpi-sub">En espera de evaluación o reemplazo</span>
                    <span class="rma-kpi-num">{{ $countProveedor }}</span>
                </div>
                <div class="rma-kpi-icon amber" aria-hidden="true">
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <rect x="1" y="3" width="15" height="13" rx="1"></rect>
                        <polygon points="16 8 20 8 23 11 23 16 16 16 16 8"></polygon>
                        <circle cx="5.5" cy="18.5" r="2.5"></circle>
                        <circle cx="18.5" cy="18.5" r="2.5"></circle>
                    </svg>
                </div>
            </article>
        </section>

        <!-- Reparaciones escaladas desde Taller (si existen) -->
        @if ($repEscaladas->isNotEmpty())
            <section class="rma-esc-card">
                <div class="rma-esc-head">
                    <span class="rma-esc-title">Equipos derivados desde Taller pendientes de registro RMA ({{ $repEscaladas->count() }})</span>
                </div>
                <div class="rma-esc-list">
                    @foreach ($repEscaladas as $rep)
                        @php
                            $repPayload = [
                                'codigo_rep' => $rep->codigo_rep,
                                'id_cliente' => $rep->id_cliente,
                                'falla' => trim(($rep->equipo_descripcion ? $rep->equipo_descripcion . ' — ' : '') . ($rep->falla_reportada ?? '')),
                            ];
                        @endphp
                        <div class="rma-esc-item">
                            <div>
                                <strong style="font-size: 12.5px; color: #202938;">{{ $rep->codigo_rep }} · {{ $rep->cliente?->nombre_razon_social ?? 'Cliente' }}</strong>
                                <div style="font-size: 11.5px; color: #687384;">{{ Str::limit((string) ($rep->diagnostico ?: $rep->falla_reportada), 90) }}</div>
                            </div>
                            <button
                                type="button"
                                class="rma-btn-primary"
                                style="height: 32px; font-size: 12px;"
                                data-payload="{{ json_encode($repPayload, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) }}"
                                onclick="precargarRmaDesdeRep(JSON.parse(this.dataset.payload))"
                            >
                                Registrar RMA
                            </button>
                        </div>
                    @endforeach
                </div>
            </section>
        @endif

        <!-- Tarjeta de Tabla: Registro de fallas -->
        <section class="rma-card">
            <div class="rma-card-header">
                <div class="rma-card-top">
                    <div>
                        <h2 class="rma-card-title">Registro de fallas</h2>
                        <p class="rma-card-sub">
                            Mostrando {{ $casosRma->count() }} de {{ $totalRma }} {{ $totalRma === 1 ? 'unidad' : 'unidades' }}
                        </p>
                    </div>
                    <a href="{{ route('admin.rma.exportar', request()->query()) }}" class="rma-btn-export">
                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path>
                            <polyline points="7 10 12 15 17 10"></polyline>
                            <line x1="12" y1="15" x2="12" y2="3"></line>
                        </svg>
                        <span>Exportar registro</span>
                    </a>
                </div>

                <form method="GET" action="{{ route('admin.rma') }}" class="rma-filter-row">
                    <div class="rma-search-box">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#98A2B3" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <circle cx="11" cy="11" r="8"></circle>
                            <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                        </svg>
                        <input
                            type="text"
                            name="q"
                            value="{{ $termino }}"
                            placeholder="Buscar por producto, número de serie o cliente"
                            aria-label="Buscar por producto, número de serie o cliente"
                        />
                    </div>

                    <select
                        name="estado"
                        class="rma-filter-select"
                        aria-label="Filtrar por estado"
                        onchange="this.form.submit()"
                    >
                        <option value="">Todos los estados</option>
                        <option value="En Cuarentena" @selected($estadoFiltro === 'En Cuarentena')>En Cuarentena</option>
                        <option value="En Gestión con Proveedor" @selected($estadoFiltro === 'En Gestión con Proveedor')>En Gestión con Proveedor</option>
                        <option value="Listo para Entrega" @selected($estadoFiltro === 'Listo para Entrega')>Listo para Entrega</option>
                        <option value="Resuelto / Cerrado" @selected($estadoFiltro === 'Resuelto / Cerrado' || $estadoFiltro === 'Resuelto' || $estadoFiltro === 'Cerrado')>Resuelto / Cerrado</option>
                    </select>

                    @if ($hayFiltrosRma)
                        <a href="{{ route('admin.rma') }}" class="rma-btn-export" style="color: #687384;">Limpiar</a>
                    @endif
                </form>
            </div>

            <div class="rma-table-wrap">
                <table class="rma-table">
                    <thead>
                        <tr>
                            <th>Fecha / Nro. RMA</th>
                            <th>Producto</th>
                            <th>Nro. de Serie (S/N)</th>
                            <th>Cliente Origen</th>
                            <th>Falla Reportada</th>
                            <th>Estado</th>
                            <th style="text-align: center;">Acción</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($casosRma as $rma)
                            @php
                                $snLimpio = trim((string) $rma->numero_serie_defectuoso);
                                $snVisible = ($snLimpio === '' || strtoupper($snLimpio) === 'SIN S/N') ? 'Sin S/N' : $snLimpio;

                                $estadoClase = match ($rma->estado) {
                                    'En Cuarentena' => 'cuarentena',
                                    'En Gestión con Proveedor' => 'proveedor',
                                    default => 'resuelto',
                                };
                                $estadoEtiqueta = match ($rma->estado) {
                                    'En Cuarentena' => 'En Cuarentena',
                                    'En Gestión con Proveedor' => 'En Gestión con Proveedor',
                                    'Resuelto' => 'Listo para Entrega',
                                    'Cerrado' => 'Resuelto',
                                    default => $rma->estado,
                                };

                                $evids = ($evidenciasPorRma[$rma->codigo_rma] ?? collect())
                                    ->map(fn ($e) => asset('storage/' . $e->ruta_archivo_webp))
                                    ->values()
                                    ->all();

                                $rmaPayload = [
                                    'codigo_rma' => $rma->codigo_rma,
                                    'fecha' => $rma->created_at?->format('d/m/Y') ?? '—',
                                    'origen' => $rma->origen,
                                    'sku' => $rma->sku,
                                    'producto' => $rma->producto?->nombre ?? $rma->sku,
                                    'sn' => $snVisible,
                                    'cliente' => $rma->cliente?->nombre_razon_social ?? 'Stock Propio InfoMeta',
                                    'orden' => $rma->codigo_ord_origen ?? $rma->codigo_rep_origen ?? 'Almacén InfoMeta',
                                    'proveedor' => $rma->proveedor?->razon_social ?? 'No asignado',
                                    'referencia_reclamo' => $rma->referencia_reclamo ?? '',
                                    'falla' => $rma->descripcion_falla,
                                    'evaluacion' => $rma->evaluacion_tecnica ?? '',
                                    'estado' => $rma->estado,
                                    'estado_etiqueta' => $estadoEtiqueta,
                                    'estado_clase' => $estadoClase,
                                    'dictamen' => $rma->dictamen_proveedor,
                                    'resolucion' => $rma->tipo_resolucion ?? '',
                                    'evidencias' => $evids,
                                    'show_url' => route('admin.rma.show', $rma->codigo_rma),
                                    'enviar_url' => route('admin.rma.enviar-proveedor', $rma->codigo_rma),
                                    'dictamen_url' => route('admin.rma.dictamen', $rma->codigo_rma),
                                    'cerrar_url' => route('admin.rma.cerrar', $rma->codigo_rma),
                                ];
                            @endphp
                            <tr>
                                <td>
                                    <span class="rma-date-main">{{ $rma->created_at?->format('d/m/Y') ?? '—' }}</span>
                                    <a href="{{ route('admin.rma.show', $rma->codigo_rma) }}" class="rma-code-sub" style="color: #2264E5; text-decoration: none; font-weight: 600;">
                                        {{ $rma->codigo_rma }}
                                    </a>
                                </td>
                                <td>
                                    <a href="{{ route('admin.rma.show', $rma->codigo_rma) }}" class="rma-prod-name" style="text-decoration: none;">
                                        {{ $rma->producto?->nombre ?? $rma->sku }}
                                    </a>
                                    <span class="rma-prod-spec">
                                        {{ $rma->sku }}{{ $rma->producto?->marca ? ' · ' . $rma->producto->marca : '' }}{{ $rma->producto?->especificaciones ? ' · ' . Str::limit($rma->producto->especificaciones, 36) : '' }}
                                    </span>
                                </td>
                                <td>
                                    <span class="rma-sn">{{ $snVisible }}</span>
                                </td>
                                <td>
                                    <span class="rma-client-main">{{ $rma->cliente?->nombre_razon_social ?? 'Stock Propio InfoMeta' }}</span>
                                    <span class="rma-code-sub">{{ $rma->codigo_ord_origen ?? $rma->codigo_rep_origen ?? 'Almacén InfoMeta' }}</span>
                                </td>
                                <td>
                                    <div class="rma-falla" title="{{ $rma->descripcion_falla }}">
                                        {{ Str::limit((string) $rma->descripcion_falla, 75) }}
                                    </div>
                                </td>
                                <td>
                                    <span class="rma-status-box {{ $estadoClase }}">{{ $estadoEtiqueta }}</span>
                                </td>
                                <td style="text-align: center;">
                                    <div style="display: inline-flex; align-items: center; gap: 6px;">
                                        <a
                                            href="{{ route('admin.rma.show', $rma->codigo_rma) }}"
                                            class="rma-action-icon-btn"
                                            title="Ver detalle y seguimiento de {{ $rma->codigo_rma }}"
                                            aria-label="Ver detalle de {{ $rma->codigo_rma }}"
                                        >
                                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                                                <circle cx="12" cy="12" r="3"></circle>
                                            </svg>
                                        </a>
                                        <button
                                            type="button"
                                            class="rma-action-icon-btn"
                                            title="Gestión rápida de {{ $rma->codigo_rma }}"
                                            aria-label="Gestionar caso {{ $rma->codigo_rma }}"
                                            data-payload="{{ json_encode($rmaPayload, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) }}"
                                            onclick="abrirModalGestionRma(JSON.parse(this.dataset.payload))"
                                        >
                                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path>
                                                <path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path>
                                            </svg>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" style="text-align: center; padding: 36px 20px; color: #687384; font-size: 13px;">
                                    No se encontraron registros de fallas o garantías con los criterios seleccionados.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <!-- Pie de tabla -->
            <div class="rma-table-footer">
                <span class="rma-page-text">
                    Página {{ $casosRma->currentPage() }} de {{ max(1, $casosRma->lastPage()) }}
                </span>

                <div class="rma-pagination">
                    <a
                        href="{{ $casosRma->previousPageUrl() ?: '#' }}"
                        class="rma-page-link {{ $casosRma->onFirstPage() ? 'disabled' : '' }}"
                    >
                        Anterior
                    </a>

                    @php
                        $pAct = $casosRma->currentPage();
                        $pUlt = max(1, $casosRma->lastPage());
                        $pIni = max(1, $pAct - 2);
                        $pFin = min($pUlt, $pAct + 2);
                    @endphp

                    @for ($p = $pIni; $p <= $pFin; $p++)
                        <a href="{{ $casosRma->url($p) }}" class="rma-page-link {{ $p === $pAct ? 'active' : '' }}">
                            {{ $p }}
                        </a>
                    @endfor

                    <a
                        href="{{ $casosRma->nextPageUrl() ?: '#' }}"
                        class="rma-page-link {{ ! $casosRma->hasMorePages() ? 'disabled' : '' }}"
                    >
                        Siguiente
                    </a>
                </div>
            </div>

            <!-- Nota inferior -->
            <div class="rma-bottom-note">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="#687384" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" style="flex-shrink: 0;">
                    <circle cx="12" cy="12" r="10"></circle>
                    <line x1="12" y1="16" x2="12" y2="12"></line>
                    <line x1="12" y1="8" x2="12.01" y2="8"></line>
                </svg>
                <span>
                    Los indicadores incluyen las {{ $totalRma }} unidades del registro. Los productos en cuarentena no están disponibles para la venta.
                </span>
            </div>
        </section>
    </div>

    <!-- MODAL 1: Registrar Producto en Cuarentena -->
    <div
        id="modalRegistrarRma"
        class="rma-modal-backdrop"
        data-config="{{ json_encode($rmaConfig, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) }}"
        onclick="if (event.target === this) cerrarModalRegistrarRma()"
    >
        <div class="rma-reg-card" role="dialog" aria-modal="true" aria-labelledby="rmaRegTitle">
            <div class="rma-reg-header">
                <h2 id="rmaRegTitle" class="rma-reg-title">Registrar Producto en Cuarentena</h2>
                <button type="button" class="rma-close-btn" onclick="cerrarModalRegistrarRma()" aria-label="Cerrar ventana">×</button>
            </div>

            <form method="POST" action="{{ route('admin.rma.store') }}" enctype="multipart/form-data">
                @csrf
                <input type="hidden" name="_modal" value="registrar_rma" />
                <input type="hidden" id="rma_codigo_rep_hidden" name="codigo_rep_origen" value="{{ old('codigo_rep_origen') }}" />

                <div class="rma-reg-body">
                    <!-- Origen del Producto -->
                    <div class="rma-field">
                        <span class="rma-label">Origen del Producto</span>
                        <div class="rma-origin-box">
                            <label class="rma-radio-row">
                                <input
                                    type="radio"
                                    name="origen_producto"
                                    value="cliente"
                                    @checked(old('origen_producto', 'cliente') !== 'stock_propio')
                                    onchange="actualizarOrigenModalRma()"
                                />
                                <span>Devolución de Cliente (Venta ORD/SAL)</span>
                            </label>
                            <label class="rma-radio-row">
                                <input
                                    type="radio"
                                    name="origen_producto"
                                    value="stock_propio"
                                    @checked(old('origen_producto') === 'stock_propio')
                                    onchange="actualizarOrigenModalRma()"
                                />
                                <span>Stock Propio (Almacén InfoMeta)</span>
                            </label>
                        </div>
                    </div>

                    <!-- Buscar Producto -->
                    <div class="rma-field">
                        <label for="rma_sku" class="rma-label">
                            Buscar Producto <span class="rma-req">*</span>
                        </label>
                        <select id="rma_sku" name="sku" class="rma-select" required>
                            <option value="">Selecciona producto por código SKU o nombre...</option>
                            @foreach ($productos as $prod)
                                <option value="{{ $prod->sku }}" @selected(old('sku') === $prod->sku)>
                                    {{ $prod->sku }} — {{ $prod->nombre }} ({{ $prod->marca }})
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <!-- Nro. de Serie -->
                    <div class="rma-field">
                        <label for="rma_sn" class="rma-label">Nro. de Serie (S/N) (si aplica)</label>
                        <input
                            id="rma_sn"
                            type="text"
                            name="numero_serie"
                            value="{{ old('numero_serie') }}"
                            class="rma-input"
                            style="font-family: var(--font-mono);"
                            placeholder="Ej. LG24M26A0187"
                            maxlength="100"
                        />
                    </div>

                    <!-- Cliente Origen y Orden Original -->
                    <div id="grupoClienteOrdenRma" class="rma-grid-2">
                        <div class="rma-field">
                            <label for="rma_cliente" class="rma-label">
                                Cliente Origen <span class="rma-req">*</span>
                            </label>
                            <select id="rma_cliente" name="id_cliente" class="rma-select">
                                <option value="">Selecciona cliente...</option>
                                @foreach ($clientes as $cli)
                                    <option value="{{ $cli->id_cliente }}" @selected((string) old('id_cliente') === (string) $cli->id_cliente)>
                                        {{ $cli->nombre_razon_social }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="rma-field">
                            <label for="rma_ord" class="rma-label">
                                Orden Original (ORD) <span class="rma-req" id="rmaOrdReq">*</span>
                            </label>
                            <input
                                id="rma_ord"
                                type="text"
                                name="codigo_ord"
                                value="{{ old('codigo_ord') }}"
                                list="listaOrdenesRma"
                                class="rma-input"
                                style="font-family: var(--font-mono);"
                                placeholder="Ej. ORD-000952"
                            />
                            <datalist id="listaOrdenesRma">
                                @foreach ($ordenesRecientes as $ord)
                                    <option value="{{ $ord->codigo_ord }}">{{ $ord->cliente?->nombre_razon_social }}</option>
                                @endforeach
                            </datalist>
                        </div>
                    </div>

                    <!-- Estado físico y accesorios recibidos -->
                    <div class="rma-field">
                        <label for="rma_estado_fisico" class="rma-label">Estado físico y accesorios recibidos</label>
                        <input
                            id="rma_estado_fisico"
                            type="text"
                            name="estado_fisico_accesorios"
                            value="{{ old('estado_fisico_accesorios') }}"
                            class="rma-input"
                            placeholder="Ej. Sin golpes visibles, con empaque original, cables completos..."
                        />
                    </div>

                    <!-- Descripción de la Falla -->
                    <div class="rma-field">
                        <label for="rma_falla" class="rma-label">
                            Descripción de la Falla <span class="rma-req">*</span>
                        </label>
                        <textarea
                            id="rma_falla"
                            name="descripcion_falla"
                            class="rma-textarea"
                            minlength="5"
                            placeholder="Describe los síntomas reportados por el cliente o hallados en inspección..."
                            required
                        >{{ old('descripcion_falla') }}</textarea>
                    </div>

                    <!-- Botón adjuntar evidencias -->
                    <div class="rma-field">
                        <label for="rma_evidencias" class="rma-upload-btn">
                            <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M23 19a2 2 0 0 1-2 2H3a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h4l2-3h6l2 3h4a2 2 0 0 1 2 2z"></path>
                                <circle cx="12" cy="13" r="4"></circle>
                            </svg>
                            <span>+ Adjuntar evidencias (foto producto / etiqueta S/N)</span>
                        </label>
                        <input
                            id="rma_evidencias"
                            type="file"
                            name="evidencias[]"
                            multiple
                            accept="image/*"
                            style="display: none;"
                            onchange="mostrarArchivosRma(this.files)"
                        />
                        <span id="rmaArchivosSeleccionados" class="rma-files-hint"></span>
                    </div>

                    <!-- Checkbox verificación taller -->
                    <label class="rma-check-row">
                        <input type="checkbox" name="solicitar_verificacion_taller" value="1" @checked(old('solicitar_verificacion_taller')) />
                        <span>Solicitar verificación técnica al Taller</span>
                    </label>

                    <hr class="rma-divider" />

                    <!-- Estado Inicial -->
                    <div class="rma-initial-state-box">
                        <div class="rma-initial-row">
                            <span class="rma-label" style="font-weight: 600;">Estado Inicial</span>
                            <span class="rma-initial-pill">En Cuarentena</span>
                        </div>
                        <p class="rma-initial-note">
                            Solo se aislará esta unidad física, las demás unidades del mismo SKU seguirán vendibles.
                        </p>
                    </div>
                </div>

                <div class="rma-reg-footer">
                    <button type="button" class="rma-btn-cancel" onclick="cerrarModalRegistrarRma()">Cancelar</button>
                    <button type="submit" class="rma-btn-submit">Aislar Producto</button>
                </div>
            </form>
        </div>
    </div>

    <!-- MODAL 2: Gestionar Caso RMA -->
    <div
        id="modalGestionRma"
        class="rma-modal-backdrop"
        onclick="if (event.target === this) cerrarModalGestionRma()"
    >
        <div class="rma-mng-card" role="dialog" aria-modal="true" aria-labelledby="mngRmaTitle">
            <div style="display: flex; justify-content: space-between; align-items: flex-start; gap: 12px;">
                <div>
                    <div style="display: flex; align-items: center; gap: 8px; flex-wrap: wrap;">
                        <h2 id="mngRmaTitle" style="font-size: 18px; font-weight: 700; color: #202938;">Gestionar Caso RMA</h2>
                        <span id="mngEstadoPill" class="rma-status-box cuarentena">En Cuarentena</span>
                    </div>
                    <p id="mngRmaSub" style="font-size: 12px; color: #687384; margin-top: 3px;"></p>
                </div>
                <button type="button" class="rma-close-btn" onclick="cerrarModalGestionRma()" aria-label="Cerrar ventana">×</button>
            </div>

            <!-- Resumen del caso -->
            <div class="rma-mng-summary">
                <div class="rma-mng-grid">
                    <div>
                        <span class="rma-mng-k">Producto</span>
                        <span id="mngProducto" class="rma-mng-v"></span>
                    </div>
                    <div>
                        <span class="rma-mng-k">Nro. de Serie (S/N)</span>
                        <span id="mngSn" class="rma-mng-v" style="font-family: var(--font-mono);"></span>
                    </div>
                    <div>
                        <span class="rma-mng-k">Cliente / Origen</span>
                        <span id="mngCliente" class="rma-mng-v"></span>
                    </div>
                    <div>
                        <span class="rma-mng-k">Orden / Proveedor</span>
                        <span id="mngOrdenProv" class="rma-mng-v"></span>
                    </div>
                </div>
                <div style="border-top: 1px solid #E4E7EC; padding-top: 8px;">
                    <span class="rma-mng-k">Falla Reportada</span>
                    <p id="mngFalla" style="font-size: 12px; color: #344054; margin-top: 2px; line-height: 1.45;"></p>
                </div>
                <div id="mngEvidenciasWrap" style="display: none; border-top: 1px solid #E4E7EC; padding-top: 8px;">
                    <span class="rma-mng-k">Evidencias Adjuntas</span>
                    <div id="mngEvidenciasGrid" class="rma-evid-grid"></div>
                </div>
            </div>

            <!-- Pestañas de acción cuando está abierto -->
            <div id="mngTabs" class="rma-mng-tabs" style="display: none;">
                <button type="button" id="tabBtnProveedor" class="rma-mng-tab active" onclick="cambiarTabGestion('proveedor')">
                    Enviar a Proveedor
                </button>
                <button type="button" id="tabBtnResolucion" class="rma-mng-tab" onclick="cambiarTabGestion('resolucion')">
                    Registrar Resolución
                </button>
            </div>

            <!-- Formulario A: Enviar a Proveedor -->
            <form id="formMngProveedor" method="POST" action="" style="display: none; flex-direction: column; gap: 12px;">
                @csrf
                <input type="hidden" name="_from" value="index" />
                <div class="rma-field">
                    <label for="mng_ref_reclamo" class="rma-label">
                        Referencia o Guía de Reclamo al Proveedor <span class="rma-req">*</span>
                    </label>
                    <input
                        id="mng_ref_reclamo"
                        type="text"
                        name="referencia_reclamo"
                        class="rma-input"
                        placeholder="Ej. TICKET-PROV-2026-041"
                        required
                    />
                </div>
                <div style="display: flex; justify-content: flex-end; gap: 8px;">
                    <button type="button" class="rma-btn-cancel" onclick="cerrarModalGestionRma()">Cancelar</button>
                    <button type="submit" class="rma-btn-submit">Pasar a Gestión con Proveedor</button>
                </div>
            </form>

            <!-- Formulario B: Registrar Dictamen / Resolución -->
            <form id="formMngResolucion" method="POST" action="" style="display: none; flex-direction: column; gap: 12px;">
                @csrf
                <input type="hidden" name="_from" value="index" />
                <input type="hidden" name="condicion_apta" value="1" />

                <div class="rma-grid-2">
                    <div class="rma-field">
                        <label for="mng_dictamen" class="rma-label">Dictamen *</label>
                        <select id="mng_dictamen" name="dictamen_proveedor" class="rma-select" required>
                            <option value="Aceptado">Aceptado</option>
                            <option value="Rechazado">Rechazado</option>
                        </select>
                    </div>
                    <div class="rma-field">
                        <label for="mng_resolucion" class="rma-label">Resolución *</label>
                        <select id="mng_resolucion" name="tipo_resolucion" class="rma-select" required>
                            <option value="Reemplazo">Reemplazo</option>
                            <option value="Reparación">Reparación</option>
                            <option value="Nota de Crédito">Nota de Crédito</option>
                            <option value="Devolución sin solución favorable">Devolución sin solución favorable</option>
                        </select>
                    </div>
                </div>

                <div class="rma-field">
                    <label for="mng_sn_reemplazo" class="rma-label">Nuevo S/N de reemplazo (si aplica)</label>
                    <input
                        id="mng_sn_reemplazo"
                        type="text"
                        name="numero_serie_reemplazo"
                        class="rma-input"
                        style="font-family: var(--font-mono);"
                        placeholder="Dejar vacío si conserva el mismo S/N"
                    />
                </div>

                <div class="rma-field">
                    <label for="mng_nota_res" class="rma-label">Nota / Observación de resolución</label>
                    <textarea
                        id="mng_nota_res"
                        name="evaluacion_tecnica"
                        class="rma-textarea"
                        style="min-height: 70px;"
                        placeholder="Detalla el dictamen del proveedor o las condiciones de la reposición..."
                    ></textarea>
                </div>

                <div style="display: flex; justify-content: flex-end; gap: 8px;">
                    <button type="button" class="rma-btn-cancel" onclick="cerrarModalGestionRma()">Cancelar</button>
                    <button type="submit" class="rma-btn-submit">Guardar Resolución</button>
                </div>
            </form>

            <!-- Formulario C: Cerrar expediente (cuando está Resuelto / Listo para Entrega) -->
            <form id="formMngCerrar" method="POST" action="" style="display: none; flex-direction: column; gap: 12px;">
                @csrf
                <input type="hidden" name="_from" value="index" />
                <div style="padding: 12px; border-radius: 8px; background: #ECFDF3; border: 1px solid #BBF7D0; font-size: 12px; color: #167647;">
                    Este expediente ya cuenta con resolución registrada (<strong id="mngResFinal"></strong>). Una vez confirmada la entrega al cliente o el reembolso correspondiente, puedes cerrar el expediente definitivamente.
                </div>
                <div style="display: flex; justify-content: flex-end; gap: 8px;">
                    <button type="button" class="rma-btn-cancel" onclick="cerrarModalGestionRma()">Cerrar ventana</button>
                    <button type="submit" class="rma-btn-submit" style="background-color: #167647;">Cerrar Expediente RMA</button>
                </div>
            </form>

            <!-- Estado Cerrado -->
            <div id="mngCerradoInfo" style="display: none; flex-direction: column; gap: 12px;">
                <div style="padding: 12px; border-radius: 8px; background: #F8F9FB; border: 1px solid #E4E7EC; font-size: 12.5px; color: #475467;">
                    Expediente cerrado definitivamente. El registro permanece disponible para consulta y trazabilidad histórica.
                </div>
                <div style="display: flex; justify-content: flex-end;">
                    <button type="button" class="rma-btn-cancel" onclick="cerrarModalGestionRma()">Cerrar</button>
                </div>
            </div>

            <div style="border-top: 1px solid #E4E7EC; padding-top: 12px; display: flex; justify-content: space-between; align-items: center;">
                <span style="font-size: 11.5px; color: #687384;">¿Reemplazo con stock propio o detalle avanzado?</span>
                <a id="mngFullShowLink" href="#" style="font-size: 12.5px; font-weight: 600; color: #2264E5; text-decoration: none;">
                    Ver expediente completo →
                </a>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
<script>
    (function () {
        const modalReg = document.getElementById('modalRegistrarRma');
        const config = JSON.parse(modalReg.dataset.config);
        const modalMng = document.getElementById('modalGestionRma');

        const grupoClienteOrden = document.getElementById('grupoClienteOrdenRma');
        const selCliente = document.getElementById('rma_cliente');
        const inpOrd = document.getElementById('rma_ord');
        const inpRepHidden = document.getElementById('rma_codigo_rep_hidden');
        const txtFalla = document.getElementById('rma_falla');
        const filesHint = document.getElementById('rmaArchivosSeleccionados');

        window.actualizarOrigenModalRma = function () {
            const seleccionado = document.querySelector('input[name="origen_producto"]:checked')?.value || 'cliente';
            const esCliente = seleccionado === 'cliente';
            grupoClienteOrden.style.display = esCliente ? 'grid' : 'none';
            selCliente.required = esCliente;
            if (!esCliente) {
                selCliente.value = '';
                inpOrd.value = '';
            }
        };

        window.mostrarArchivosRma = function (files) {
            if (!files || files.length === 0) {
                filesHint.textContent = '';
                return;
            }
            const nombres = Array.from(files).map((f) => f.name);
            filesHint.textContent = files.length + (files.length === 1 ? ' archivo seleccionado: ' : ' archivos seleccionados: ') + nombres.join(', ');
        };

        window.abrirModalRegistrarRma = function () {
            actualizarOrigenModalRma();
            modalReg.classList.add('open');
        };

        window.cerrarModalRegistrarRma = function () {
            modalReg.classList.remove('open');
        };

        window.precargarRmaDesdeRep = function (rep) {
            const radioCliente = document.querySelector('input[name="origen_producto"][value="cliente"]');
            if (radioCliente) radioCliente.checked = true;
            actualizarOrigenModalRma();
            inpRepHidden.value = rep.codigo_rep || '';
            if (rep.id_cliente) selCliente.value = String(rep.id_cliente);
            if (rep.falla) txtFalla.value = rep.falla;
            modalReg.classList.add('open');
        };

        // Modal 2: Gestionar Caso RMA
        const mngTitle = document.getElementById('mngRmaTitle');
        const mngSub = document.getElementById('mngRmaSub');
        const mngEstadoPill = document.getElementById('mngEstadoPill');
        const mngProducto = document.getElementById('mngProducto');
        const mngSn = document.getElementById('mngSn');
        const mngCliente = document.getElementById('mngCliente');
        const mngOrdenProv = document.getElementById('mngOrdenProv');
        const mngFalla = document.getElementById('mngFalla');
        const mngEvidWrap = document.getElementById('mngEvidenciasWrap');
        const mngEvidGrid = document.getElementById('mngEvidenciasGrid');
        const mngTabs = document.getElementById('mngTabs');
        const tabBtnProv = document.getElementById('tabBtnProveedor');
        const tabBtnRes = document.getElementById('tabBtnResolucion');
        const formProv = document.getElementById('formMngProveedor');
        const formRes = document.getElementById('formMngResolucion');
        const formCerrar = document.getElementById('formMngCerrar');
        const divCerrado = document.getElementById('mngCerradoInfo');
        const mngResFinal = document.getElementById('mngResFinal');
        const mngShowLink = document.getElementById('mngFullShowLink');

        window.cambiarTabGestion = function (tab) {
            tabBtnProv.classList.toggle('active', tab === 'proveedor');
            tabBtnRes.classList.toggle('active', tab === 'resolucion');
            formProv.style.display = tab === 'proveedor' ? 'flex' : 'none';
            formRes.style.display = tab === 'resolucion' ? 'flex' : 'none';
        };

        window.abrirModalGestionRma = function (caso) {
            mngTitle.textContent = 'Gestionar ' + caso.codigo_rma;
            mngSub.textContent = 'Registrado el ' + caso.fecha + ' · ' + caso.origen;
            mngEstadoPill.textContent = caso.estado_etiqueta;
            mngEstadoPill.className = 'rma-status-box ' + caso.estado_clase;

            mngProducto.textContent = caso.producto + ' (' + caso.sku + ')';
            mngSn.textContent = caso.sn;
            mngCliente.textContent = caso.cliente;
            mngOrdenProv.textContent = caso.orden + ' · ' + caso.proveedor;
            mngFalla.textContent = caso.falla;
            mngShowLink.href = caso.show_url;

            if (caso.evidencias && caso.evidencias.length > 0) {
                mngEvidGrid.innerHTML = caso.evidencias
                    .map((url) => '<a href="' + url + '" target="_blank" rel="noopener" class="rma-evid-thumb"><img src="' + url + '" alt="Evidencia RMA" /></a>')
                    .join('');
                mngEvidWrap.style.display = 'block';
            } else {
                mngEvidWrap.style.display = 'none';
                mngEvidGrid.innerHTML = '';
            }

            formProv.action = caso.enviar_url;
            formRes.action = caso.dictamen_url;
            formCerrar.action = caso.cerrar_url;
            document.getElementById('mng_ref_reclamo').value = caso.referencia_reclamo || '';
            document.getElementById('mng_nota_res').value = caso.evaluacion || '';

            mngTabs.style.display = 'none';
            formProv.style.display = 'none';
            formRes.style.display = 'none';
            formCerrar.style.display = 'none';
            divCerrado.style.display = 'none';

            if (caso.estado === 'En Cuarentena') {
                mngTabs.style.display = 'flex';
                cambiarTabGestion('proveedor');
            } else if (caso.estado === 'En Gestión con Proveedor') {
                formRes.style.display = 'flex';
            } else if (caso.estado === 'Resuelto') {
                mngResFinal.textContent = caso.resolucion || 'Resuelto';
                formCerrar.style.display = 'flex';
            } else {
                divCerrado.style.display = 'flex';
            }

            modalMng.classList.add('open');
        };

        window.cerrarModalGestionRma = function () {
            modalMng.classList.remove('open');
        };

        document.addEventListener('keydown', function (event) {
            if (event.key === 'Escape') {
                if (modalReg.classList.contains('open')) cerrarModalRegistrarRma();
                if (modalMng.classList.contains('open')) cerrarModalGestionRma();
            }
        });

        actualizarOrigenModalRma();
        if (config.reabrirRegistro) {
            modalReg.classList.add('open');
        }
    })();
</script>
@endpush
