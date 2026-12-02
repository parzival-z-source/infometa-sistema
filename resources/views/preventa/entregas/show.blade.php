@extends('layouts.app')

@section('title', 'Detalle y Confirmación de Entrega ' . $codigo . ' — InfoMeta')
@section('breadcrumb-parent', 'Preventa / Entregas')
@section('breadcrumb-current', $codigo)

@section('content')
    @php
        $mostrarBtnQrHeader = $orden
            && $orden->tipo_orden === 'Venta Directa'
            && $progresoSeries
            && ! $progresoSeries['completo']
            && $diagnostico['habilitado']
            && $qrSvg
            && $urlMovil;
    @endphp

    <style>
        .ent-show-page {
            display: flex;
            flex-direction: column;
            gap: 22px;
        }

        .ent-show-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
            flex-wrap: wrap;
        }

        .ent-show-title-row {
            display: flex;
            align-items: center;
            gap: 12px;
            flex-wrap: wrap;
        }

        .ent-show-title {
            font-size: 26px;
            font-weight: 700;
            color: #172333;
            line-height: 1.2;
            letter-spacing: -0.02em;
            margin: 0;
        }

        .ent-show-sub {
            font-size: 13px;
            color: #697586;
            margin: 4px 0 0 0;
        }

        .ent-header-actions {
            display: flex;
            align-items: center;
            gap: 10px;
            flex-wrap: wrap;
        }

        .ent-back-btn,
        .ent-qr-btn {
            height: 40px;
            padding: 0 15px;
            border-radius: 9px;
            background-color: #FFFFFF;
            border: 1px solid #D1D5DB;
            color: #172333;
            font-family: var(--font-sans);
            font-size: 13px;
            font-weight: 600;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 7px;
            cursor: pointer;
            transition: background-color 0.15s ease, border-color 0.15s ease, color 0.15s ease;
            white-space: nowrap;
        }

        .ent-back-btn:hover {
            background-color: #F8FAFC;
            border-color: #9CA3AF;
        }

        .ent-qr-btn {
            border-color: #BFDBFE;
            background-color: #EFF6FF;
            color: #1D4ED8;
        }

        .ent-qr-btn:hover {
            background-color: #DBEAFE;
            border-color: #93C5FD;
        }

        .ent-selected-pill {
            padding: 5px 12px;
            border-radius: 9999px;
            background-color: #EFF6FF;
            border: 1px solid #D8E7FD;
            color: #2264E5;
            font-size: 12.5px;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            white-space: nowrap;
        }

        /* Grid 12 columnas balanceado (7 izquierda / 5 derecha) */
        .ent-detail-grid {
            display: grid;
            grid-template-columns: repeat(12, minmax(0, 1fr));
            gap: 24px;
            align-items: start;
        }

        .ent-col-left {
            grid-column: span 7;
            display: flex;
            flex-direction: column;
            gap: 20px;
            min-width: 0;
        }

        .ent-col-right {
            grid-column: span 5;
            display: flex;
            flex-direction: column;
            gap: 20px;
            min-width: 0;
        }

        .ent-card {
            background-color: #FFFFFF;
            border: 1px solid #E5E9EF;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: var(--shadow-card);
        }

        .ent-card-header {
            padding: 16px 22px;
            border-bottom: 1px solid #E5E9EF;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            flex-wrap: wrap;
        }

        .ent-card-body {
            padding: 20px 22px;
            display: flex;
            flex-direction: column;
            gap: 18px;
        }

        .ent-meta-3 {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 14px;
            padding: 14px 16px;
            background-color: #F8FAFC;
            border: 1px solid #E5E9EF;
            border-radius: 10px;
        }

        .ent-meta-kicker {
            font-size: 10.5px;
            font-weight: 700;
            color: #697586;
            letter-spacing: 0.5px;
            text-transform: uppercase;
        }

        .ent-meta-val {
            font-size: 13.5px;
            font-weight: 600;
            color: #172333;
            margin-top: 3px;
            word-break: break-word;
        }

        .ent-meta-sub {
            font-size: 11.5px;
            color: #697586;
            margin-top: 2px;
        }

        /* Tabla compacta de 4 columnas sin scroll horizontal en escritorio */
        .ent-table-wrap {
            border: 1px solid #E5E9EF;
            border-radius: 10px;
            overflow: hidden;
        }

        .ent-subtable {
            width: 100%;
            border-collapse: collapse;
            table-layout: auto;
        }

        .ent-subtable thead tr {
            background-color: #F7F9FB;
            border-bottom: 1px solid #E5E9EF;
        }

        .ent-subtable th {
            padding: 10px 14px;
            text-align: left;
            font-size: 11.5px;
            font-weight: 600;
            color: #697586;
            white-space: nowrap;
        }

        .ent-subtable td {
            padding: 12px 14px;
            border-bottom: 1px solid #EEF2F6;
            font-size: 12.5px;
            vertical-align: middle;
        }

        .ent-subtable tbody tr:last-child td {
            border-bottom: none;
        }

        .ent-prod-cell {
            display: flex;
            flex-direction: column;
            gap: 2px;
            min-width: 0;
        }

        .ent-prod-name {
            font-size: 13px;
            font-weight: 600;
            color: #172333;
            line-height: 1.35;
        }

        .ent-prod-sku {
            font-family: var(--font-mono);
            font-size: 11px;
            color: #697586;
        }

        .ent-sn-ready {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            flex-wrap: wrap;
        }

        .ent-thumb-btn {
            padding: 0;
            border: 1px solid #CBD5E1;
            border-radius: 7px;
            overflow: hidden;
            width: 34px;
            height: 34px;
            background: #F8FAFC;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
            transition: transform 0.15s ease, border-color 0.15s ease;
        }

        .ent-thumb-btn:hover {
            border-color: #2264E5;
            transform: scale(1.05);
        }

        .ent-thumb-btn img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            display: block;
        }

        .ent-btn-sn-row {
            height: 32px;
            padding: 0 11px;
            border-radius: 7px;
            border: none;
            background-color: #2264E5;
            color: #FFFFFF;
            font-family: var(--font-sans);
            font-size: 12px;
            font-weight: 600;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 5px;
            white-space: nowrap;
            transition: background-color 0.15s ease;
        }

        .ent-btn-sn-row:hover {
            background-color: #1B52C0;
        }

        .ent-pill {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 4px 10px;
            border-radius: 9999px;
            font-size: 11.5px;
            font-weight: 600;
            white-space: nowrap;
        }

        .ent-dot {
            width: 6px;
            height: 6px;
            border-radius: 9999px;
            flex-shrink: 0;
        }

        .ent-pill-ok {
            background-color: #E9F7EF;
            color: #16805E;
        }

        .ent-pill-warn {
            background-color: #FFF5E4;
            color: #A46B11;
        }

        .ent-pill-neutral {
            background-color: #F1F5F9;
            color: #475569;
        }

        /* Tira compacta de evidencias registradas */
        .ent-evidencias-strip {
            display: flex;
            flex-direction: column;
            gap: 10px;
            padding-top: 2px;
        }

        .ent-evidencias-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(210px, 1fr));
            gap: 10px;
        }

        .ent-ev-item {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 8px 10px;
            border: 1px solid #E5E9EF;
            border-radius: 9px;
            background: #F8FAFC;
            cursor: pointer;
            text-align: left;
            transition: border-color 0.15s ease, background-color 0.15s ease;
        }

        .ent-ev-item:hover {
            border-color: #2264E5;
            background: #EFF6FF;
        }

        .ent-ev-thumb {
            width: 44px;
            height: 44px;
            border-radius: 7px;
            object-fit: cover;
            border: 1px solid #E2E8F0;
            flex-shrink: 0;
            background: #FFFFFF;
        }

        .ent-info-blue {
            background-color: #F4F8FF;
            border: 1px solid #DAE8FF;
            border-radius: 9px;
            padding: 12px 14px;
            color: #275A9A;
            font-size: 12.5px;
            display: flex;
            align-items: flex-start;
            gap: 8px;
            line-height: 1.45;
        }

        .ent-ok-banner {
            background-color: #EDFAF3;
            border: 1px solid #CDEBDC;
            border-radius: 9px;
            padding: 12px 14px;
            color: #166534;
            font-size: 12.5px;
            font-weight: 600;
            line-height: 1.45;
            display: flex;
            align-items: flex-start;
            gap: 8px;
        }

        .ent-warn-banner {
            background-color: #FFFBEB;
            border: 1px solid #FDE68A;
            border-radius: 9px;
            padding: 12px 14px;
            color: #92400E;
            font-size: 12.5px;
            font-weight: 600;
            line-height: 1.45;
            display: flex;
            align-items: flex-start;
            gap: 8px;
        }

        .ent-readonly {
            height: 38px;
            padding: 0 10px;
            border: 1px solid #E5E9EF;
            border-radius: 8px;
            background-color: #F8FAFC;
            color: #475569;
            font-family: var(--font-mono);
            font-size: 12.5px;
            display: flex;
            align-items: center;
        }

        .ent-confirm-btn {
            width: 100%;
            height: 44px;
            border-radius: 9px;
            border: none;
            background-color: #2264E5;
            color: #FFFFFF;
            font-family: var(--font-sans);
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            transition: background-color 0.15s ease, opacity 0.15s ease;
        }

        .ent-confirm-btn:hover:not(:disabled) {
            background-color: #1B52C0;
        }

        .ent-confirm-btn:disabled {
            opacity: 0.48;
            cursor: not-allowed;
        }

        /* Zona de carga de foto punteada en el modal S/N */
        .ent-dropzone {
            border: 2px dashed #CBD5E1;
            border-radius: 12px;
            background: #F8FAFC;
            padding: 18px 16px;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            gap: 8px;
            text-align: center;
            cursor: pointer;
            transition: border-color 0.15s ease, background-color 0.15s ease;
        }

        .ent-dropzone:hover {
            border-color: #2264E5;
            background: #EFF6FF;
        }

        .ent-dropzone.has-file {
            border-style: solid;
            border-color: #86EFAC;
            background: #F0FDF4;
        }

        .ent-dropzone-icon {
            width: 42px;
            height: 42px;
            border-radius: 10px;
            background: #FFFFFF;
            border: 1px solid #E2E8F0;
            color: #2264E5;
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }

        .ent-preview-box {
            display: none;
            align-items: center;
            gap: 12px;
            width: 100%;
            padding: 10px 12px;
            background: #FFFFFF;
            border: 1px solid #D1FAE5;
            border-radius: 10px;
            text-align: left;
        }

        .ent-preview-box.visible {
            display: flex;
        }

        .ent-preview-img {
            width: 60px;
            height: 60px;
            border-radius: 8px;
            object-fit: cover;
            border: 1px solid #CBD5E1;
            flex-shrink: 0;
        }

        .ent-modal-btn-sec {
            height: 40px;
            padding: 0 16px;
            border-radius: 9px;
            border: 1px solid #D1D5DB;
            background: #FFFFFF;
            color: #172333;
            font-family: var(--font-sans);
            font-size: 13px;
            font-weight: 600;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            cursor: pointer;
            white-space: nowrap;
        }

        .ent-modal-btn-sec:hover {
            background: #F8FAFC;
        }

        .ent-modal-btn-pri {
            height: 40px;
            padding: 0 18px;
            border-radius: 9px;
            border: none;
            background: #2264E5;
            color: #FFFFFF;
            font-family: var(--font-sans);
            font-size: 13px;
            font-weight: 600;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            cursor: pointer;
            white-space: nowrap;
        }

        .ent-modal-btn-pri:hover:not(:disabled) {
            background: #1B52C0;
        }

        .ent-modal-btn-pri:disabled {
            opacity: 0.65;
            cursor: wait;
        }

        @media (max-width: 1024px) {
            .ent-col-left,
            .ent-col-right {
                grid-column: span 12;
            }

            .ent-meta-3 {
                grid-template-columns: 1fr;
            }

            .ent-table-wrap {
                overflow-x: auto;
            }
        }
    </style>

    <div class="ent-show-page">
        <div class="ent-show-header">
            <div>
                <div class="ent-show-title-row">
                    <h1 class="ent-show-title">Detalle y confirmación de entrega</h1>
                    <span class="ent-selected-pill">
                        <span class="code-mono" style="font-weight: 700;">{{ $codigo }}</span>
                        <span>·</span>
                        <span>{{ $detalle['tipoOperacionLabel'] }}</span>
                    </span>
                </div>
                <p class="ent-show-sub">
                    Verifica los productos, registra las evidencias S/N requeridas y confirma el acta de entrega física.
                </p>
            </div>

            <div class="ent-header-actions">
                @if ($mostrarBtnQrHeader)
                    <button type="button" class="ent-qr-btn" onclick="abrirModalQrEntrega()">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <rect x="3" y="3" width="7" height="7" rx="1"></rect>
                            <rect x="14" y="3" width="7" height="7" rx="1"></rect>
                            <rect x="3" y="14" width="7" height="7" rx="1"></rect>
                            <path d="M14 14h3v3h-3z"></path>
                            <path d="M20 14h1v3"></path>
                            <path d="M14 20h3v1"></path>
                            <path d="M20 20h1v1"></path>
                        </svg>
                        <span>Capturar S/N en Móvil (QR)</span>
                    </button>
                @endif

                <a href="{{ route('preventa.entregas') }}" class="ent-back-btn">
                    ← Volver a Entregas
                </a>
            </div>
        </div>

        @include('preventa.entregas._detalle-panel', [
            'detalle' => $detalle,
            'returnUrlSeries' => route('preventa.entregas.show', [$tipo, $codigo]),
        ])
    </div>
@endsection
