@extends('layouts.app')

@section('title', 'Historial de Órdenes — Módulo Técnico | InfoMeta')
@section('breadcrumb-parent', 'Módulo técnico')
@section('breadcrumb-current', 'Historial de Armado')

@section('content')
    <style>
        .his-page {
            display: flex;
            flex-direction: column;
            gap: 20px;
        }

        /* Encabezado */
        .his-header {
            display: flex;
            flex-direction: column;
            gap: 4px;
        }

        .his-title {
            font-size: 28px;
            font-weight: 700;
            color: #17212F;
            line-height: 1.2;
            letter-spacing: -0.02em;
            margin: 0;
        }

        .his-subtitle {
            font-size: 13px;
            color: #667387;
            margin: 0;
        }

        /* Barra de búsqueda global */
        .his-search-bar {
            height: 50px;
            background-color: #FFFFFF;
            border: 1px solid #E4E9EF;
            border-radius: 8px;
            padding: 0 16px;
            display: flex;
            align-items: center;
            gap: 12px;
            box-shadow: var(--shadow-card);
            transition: border-color 0.15s ease, box-shadow 0.15s ease;
        }

        .his-search-bar:focus-within {
            border-color: #0F766E;
            box-shadow: 0 0 0 3px rgba(15, 118, 110, 0.1);
        }

        .his-search-input {
            flex: 1;
            border: none;
            outline: none;
            background: transparent;
            font-family: var(--font-sans);
            font-size: 13.5px;
            color: #17212F;
            min-width: 0;
        }

        .his-search-input::placeholder {
            color: #94A3B8;
        }

        .his-kbd {
            padding: 4px 8px;
            border-radius: 6px;
            background-color: #F8FAFC;
            border: 1px solid #E4E9EF;
            font-family: 'JetBrains Mono', ui-monospace, monospace;
            font-size: 11px;
            font-weight: 600;
            color: #667387;
            white-space: nowrap;
            flex-shrink: 0;
        }

        /* Layout Maestro-Detalle */
        .his-layout {
            display: grid;
            grid-template-columns: 320px minmax(0, 1fr);
            gap: 20px;
            align-items: start;
        }

        /* Panel Izquierdo */
        .his-left-card {
            background-color: #FFFFFF;
            border: 1px solid #E4E9EF;
            border-radius: 12px;
            padding: 16px;
            display: flex;
            flex-direction: column;
            gap: 12px;
            box-shadow: var(--shadow-card);
        }

        .his-left-head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
        }

        .his-left-title {
            font-size: 15px;
            font-weight: 600;
            color: #17212F;
            margin: 0;
        }

        .his-count-badge {
            padding: 3px 9px;
            border-radius: 9999px;
            background-color: #F0F2F5;
            color: #475569;
            font-size: 11.5px;
            font-weight: 700;
        }

        .his-month-wrap {
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .his-month-input {
            width: 100%;
            height: 34px;
            border: 1px solid #E4E9EF;
            border-radius: 8px;
            padding: 0 10px;
            font-family: var(--font-sans);
            font-size: 12px;
            color: #475569;
            background-color: #F8FAFC;
            outline: none;
        }

        .his-month-input:focus {
            border-color: #0F766E;
            background-color: #FFFFFF;
        }

        .his-divider {
            height: 1px;
            background-color: #E4E9EF;
        }

        .his-orders-list {
            display: flex;
            flex-direction: column;
            gap: 10px;
        }

        .his-order-item {
            display: flex;
            flex-direction: column;
            gap: 6px;
            padding: 13px 14px;
            border-radius: 10px;
            border: 1px solid #E4E9EF;
            background-color: #FFFFFF;
            text-decoration: none;
            color: inherit;
            transition: border-color 0.15s ease, background-color 0.15s ease;
        }

        .his-order-item:hover {
            border-color: #CBD5E1;
            background-color: #FAFBFD;
        }

        .his-order-item.selected {
            background-color: #EFF9F6;
            border-color: #A9D9CC;
        }

        .his-item-top {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
        }

        .his-item-code {
            font-family: 'JetBrains Mono', ui-monospace, monospace;
            font-size: 14px;
            font-weight: 700;
            color: #17212F;
        }

        .his-order-item.selected .his-item-code {
            color: #0F766E;
        }

        .his-item-date {
            font-size: 11px;
            color: #667387;
            white-space: nowrap;
        }

        .his-item-client {
            font-size: 13px;
            font-weight: 500;
            color: #17212F;
        }

        .his-item-equip {
            font-size: 10.5px;
            color: #667387;
            line-height: 1.35;
        }

        .his-item-bot {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
            margin-top: 2px;
        }

        .his-green-pill {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            padding: 3px 9px;
            border-radius: 9999px;
            background-color: #EAF6EF;
            color: #187653;
            font-size: 11px;
            font-weight: 600;
            white-space: nowrap;
        }

        .his-left-foot {
            border-top: 1px solid #E4E9EF;
            padding-top: 12px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
            font-size: 11.5px;
            color: #667387;
        }

        .his-pager-btns {
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }

        .his-pager-btn {
            width: 28px;
            height: 28px;
            border-radius: 6px;
            border: 1px solid #E4E9EF;
            background-color: #FFFFFF;
            color: #17212F;
            font-size: 14px;
            font-weight: 700;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }

        .his-pager-btn:hover {
            background-color: #F8FAFC;
        }

        .his-pager-btn.disabled {
            opacity: 0.4;
            pointer-events: none;
        }

        /* Panel Derecho */
        .his-detail-card {
            background-color: #FFFFFF;
            border: 1px solid #E4E9EF;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: var(--shadow-card);
            display: flex;
            flex-direction: column;
        }

        .his-detail-head {
            min-height: 64px;
            padding: 12px 24px;
            border-bottom: 1px solid #E4E9EF;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            flex-wrap: wrap;
        }

        .his-detail-title {
            font-size: 20px;
            font-weight: 700;
            color: #17212F;
            margin: 0;
        }

        .his-meta-strip {
            padding: 20px 24px;
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 18px;
            border-bottom: 1px solid #F1F5F9;
        }

        .his-meta-user {
            display: flex;
            align-items: center;
            gap: 12px;
            min-width: 0;
        }

        .his-user-box {
            width: 40px;
            height: 40px;
            border-radius: 10px;
            background-color: #F8FAFC;
            border: 1px solid #E4E9EF;
            color: #667387;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }

        .his-meta-kicker {
            font-size: 10px;
            font-weight: 700;
            letter-spacing: 0.05em;
            color: #667387;
            text-transform: uppercase;
        }

        .his-meta-val {
            font-size: 14px;
            font-weight: 600;
            color: #17212F;
            margin-top: 3px;
        }

        /* Tabla Componentes utilizados */
        .his-comp-section {
            padding: 18px 24px 0 24px;
            display: flex;
            flex-direction: column;
            gap: 10px;
        }

        .his-comp-head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
        }

        .his-comp-table-wrap {
            border: 1px solid #E4E9EF;
            border-radius: 8px;
            overflow-x: auto;
        }

        .his-comp-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 12.5px;
        }

        .his-comp-table thead tr {
            background-color: #F8FAFC;
            border-bottom: 1px solid #E4E9EF;
        }

        .his-comp-table th {
            padding: 10px 12px;
            text-align: left;
            font-size: 10.5px;
            font-weight: 600;
            color: #667387;
            white-space: nowrap;
        }

        .his-comp-table td {
            padding: 11px 12px;
            border-bottom: 1px solid #F1F5F9;
            color: #17212F;
            vertical-align: top;
        }

        .his-comp-table tbody tr:last-child td {
            border-bottom: none;
        }

        .his-mono {
            font-family: 'JetBrains Mono', ui-monospace, monospace;
            font-size: 12px;
        }

        .his-sn-list {
            display: flex;
            flex-direction: column;
            gap: 5px;
        }

        .his-sn-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
        }

        .his-sn-btn {
            width: 26px;
            height: 26px;
            border-radius: 6px;
            border: 1px solid #D4DBE3;
            background-color: #F8FAFC;
            color: #0F766E;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            flex-shrink: 0;
            transition: background-color 0.15s ease, border-color 0.15s ease;
        }

        .his-sn-btn:hover {
            background-color: #EFF9F6;
            border-color: #0F766E;
        }

        /* Galería fotografías generales */
        .his-gallery-section {
            padding: 18px 24px;
            display: flex;
            flex-direction: column;
            gap: 12px;
        }

        .his-gallery-head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            flex-wrap: wrap;
        }

        .his-gallery-grid {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 12px;
        }

        .his-thumb-card {
            display: flex;
            flex-direction: column;
            gap: 6px;
            text-decoration: none;
            color: inherit;
        }

        .his-thumb-img {
            width: 100%;
            height: 110px;
            object-fit: cover;
            border-radius: 8px;
            border: 1px solid #E4E9EF;
            display: block;
            transition: transform 0.15s ease;
        }

        .his-thumb-card:hover .his-thumb-img {
            transform: scale(1.02);
        }

        /* Footer detalle */
        .his-detail-foot {
            background-color: #F8FAFC;
            border-top: 1px solid #E4E9EF;
            padding: 18px 24px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 14px;
            flex-wrap: wrap;
        }

        .his-btn-export {
            height: 40px;
            padding: 0 16px;
            border-radius: 8px;
            background-color: #F0F2F5;
            border: 1px solid #D4DBE3;
            color: #17212F;
            font-family: var(--font-sans);
            font-size: 12px;
            font-weight: 600;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }

        .his-btn-export:hover {
            background-color: #E2E8F0;
        }

        /* Modal Evidencia por Componente */
        .mev-card {
            width: 100%;
            max-width: 710px;
            background-color: #FFFFFF;
            border-radius: 24px;
            box-shadow: 0 12px 40px rgba(20, 39, 68, 0.13);
            overflow: hidden;
            display: flex;
            flex-direction: column;
            max-height: 92vh;
        }

        .mev-head {
            padding: 18px 24px;
            border-bottom: 1px solid #E8ECF1;
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 12px;
        }

        .mev-body {
            padding: 24px;
            overflow-y: auto;
            display: flex;
            flex-direction: column;
            gap: 20px;
        }

        .mev-photos-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 20px;
        }

        .mev-photo-col {
            display: flex;
            flex-direction: column;
            gap: 10px;
            align-items: center;
        }

        .mev-photo-frame {
            width: 100%;
            aspect-ratio: 4 / 3;
            border-radius: 20px;
            background-color: #F8FAFC;
            border: 1px solid #E4E9EF;
            overflow: hidden;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .mev-photo-frame img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            display: block;
        }

        .mev-spec-box {
            padding: 14px 16px;
            background-color: #F8FAFC;
            border-radius: 10px;
            color: #667387;
            font-size: 14px;
            display: flex;
            flex-direction: column;
            gap: 5px;
        }

        .mev-spec-box strong {
            color: #172337;
        }

        .mev-footer {
            padding: 0 24px 24px 24px;
            display: flex;
            justify-content: center;
        }

        .mev-btn-volver {
            height: 50px;
            max-width: 480px;
            width: 100%;
            border-radius: 12px;
            border: none;
            background-color: #2164DB;
            color: #FFFFFF;
            font-family: var(--font-sans);
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
        }

        .mev-btn-volver:hover {
            background-color: #1A52B8;
        }

        @media (max-width: 1024px) {
            .his-layout {
                grid-template-columns: 1fr;
            }
            .his-meta-strip {
                grid-template-columns: 1fr;
            }
        }

        @media (max-width: 640px) {
            .his-gallery-grid,
            .mev-photos-grid {
                grid-template-columns: 1fr;
            }
        }

        @media print {
            body * {
                visibility: hidden;
            }
            #panelDetalleHistorial,
            #panelDetalleHistorial * {
                visibility: visible;
            }
            #panelDetalleHistorial {
                position: fixed !important;
                inset: 0 !important;
                width: 100% !important;
                border: none !important;
                box-shadow: none !important;
                border-radius: 0 !important;
            }
            #panelDetalleHistorial .no-print-his {
                display: none !important;
            }
        }
    </style>

    <div class="his-page">
        {{-- Encabezado --}}
        <header class="his-header">
            <h1 class="his-title">Historial de Órdenes</h1>
            <p class="his-subtitle">Consulta cada ensamblaje, sus componentes y la evidencia de su proceso técnico.</p>
        </header>

        {{-- Barra de búsqueda global --}}
        <form id="formBuscarHistorial" method="GET" action="{{ route('taller.ensamblajes') }}" class="his-search-bar">
            @if ($mes !== '')
                <input type="hidden" name="mes" value="{{ $mes }}" />
            @endif
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#667387" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <circle cx="11" cy="11" r="8"></circle>
                <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
            </svg>
            <input
                id="inputBuscarHistorial"
                type="text"
                name="q"
                value="{{ $q }}"
                class="his-search-input"
                placeholder="Buscar por Nro. de Orden, Cliente o Número de Serie (S/N)"
                autocomplete="off"
            />
            @if ($q !== '')
                <a href="{{ route('taller.ensamblajes', array_filter(['mes' => $mes])) }}" style="font-size: 12px; font-weight: 600; color: #667387; text-decoration: none;">Limpiar</a>
            @endif
            <span class="his-kbd" aria-hidden="true">Ctrl K</span>
        </form>

        {{-- Layout Maestro-Detalle --}}
        <div class="his-layout">
            {{-- Panel Izquierdo: Órdenes pasadas --}}
            <aside class="his-left-card" aria-label="Listado de órdenes pasadas">
                <div class="his-left-head">
                    <h2 class="his-left-title">Órdenes pasadas</h2>
                    <span class="his-count-badge">{{ $ordenes->total() }}</span>
                </div>

                <form method="GET" action="{{ route('taller.ensamblajes') }}" class="his-month-wrap">
                    @if ($q !== '')
                        <input type="hidden" name="q" value="{{ $q }}" />
                    @endif
                    <input
                        type="month"
                        name="mes"
                        value="{{ $mes }}"
                        class="his-month-input"
                        onchange="this.form.submit()"
                        aria-label="Filtrar por mes"
                    />
                    @if ($mes !== '')
                        <a href="{{ route('taller.ensamblajes', array_filter(['q' => $q])) }}" style="font-size: 11px; color: #0F766E; font-weight: 600; text-decoration: none; white-space: nowrap;">Todos</a>
                    @endif
                </form>

                <div class="his-divider"></div>

                <div class="his-orders-list">
                    @forelse ($ordenes as $ord)
                        @php
                            $esActiva = $ordenActiva && $ordenActiva->codigo_ord === $ord->codigo_ord;
                            $primerComp = $ord->detalles->first()?->producto?->nombre;
                            $resumenEq = $primerComp
                                ? \Illuminate\Support\Str::limit($primerComp, 38)
                                : 'PC ensamblada a medida';
                            $etiquetaEst = $ord->estado_entrega === 'Entregada' ? 'Entregada' : 'Lista para Entrega';
                            $urlItem = route('taller.ensamblajes', array_filter([
                                'q' => $q !== '' ? $q : null,
                                'mes' => $mes !== '' ? $mes : null,
                                'page' => $ordenes->currentPage() > 1 ? $ordenes->currentPage() : null,
                                'orden' => $ord->codigo_ord,
                            ]));
                        @endphp
                        <a href="{{ $urlItem }}" class="his-order-item {{ $esActiva ? 'selected' : '' }}">
                            <div class="his-item-top">
                                <span class="his-item-code">{{ $ord->codigo_ord }}</span>
                                <span class="his-item-date">{{ $ord->fecha_hora?->format('d/m/Y') ?? '—' }}</span>
                            </div>
                            <div class="his-item-client">{{ $ord->cliente?->nombre_razon_social ?? '—' }}</div>
                            <div class="his-item-equip">{{ $resumenEq }}</div>
                            <div class="his-item-bot">
                                <span class="his-green-pill">{{ $etiquetaEst }}</span>
                                @if ($esActiva)
                                    <span style="color: #0F766E; font-weight: 700; font-size: 14px;" aria-hidden="true">→</span>
                                @endif
                            </div>
                        </a>
                    @empty
                        <div style="padding: 28px 12px; text-align: center; font-size: 12.5px; color: #667387;">
                            No se encontraron órdenes finalizadas con los filtros seleccionados.
                        </div>
                    @endforelse
                </div>

                @if ($ordenes->total() > 0)
                    <div class="his-left-foot">
                        <span>{{ $ordenes->firstItem() }}–{{ $ordenes->lastItem() }} de {{ $ordenes->total() }} órdenes</span>
                        <div class="his-pager-btns">
                            <a
                                href="{{ $ordenes->previousPageUrl() ?: '#' }}"
                                class="his-pager-btn {{ $ordenes->onFirstPage() ? 'disabled' : '' }}"
                                aria-label="Página anterior"
                            >‹</a>
                            <a
                                href="{{ $ordenes->nextPageUrl() ?: '#' }}"
                                class="his-pager-btn {{ ! $ordenes->hasMorePages() ? 'disabled' : '' }}"
                                aria-label="Página siguiente"
                            >›</a>
                        </div>
                    </div>
                @endif
            </aside>

            {{-- Panel Derecho: Detalle de orden verificada --}}
            @if ($detalleActivo)
                <section id="panelDetalleHistorial" class="his-detail-card">
                    {{-- Header --}}
                    <div class="his-detail-head">
                        <h2 class="his-detail-title">Detalle de {{ $detalleActivo['codigo_ord'] }} (Verificada)</h2>
                        <span class="his-green-pill" style="padding: 5px 12px; font-size: 12px;">
                            {{ $detalleActivo['estado_etiqueta'] }}
                        </span>
                    </div>

                    {{-- Franja de metadatos (3 bloques) --}}
                    <div class="his-meta-strip">
                        <div class="his-meta-user">
                            <div class="his-user-box" aria-hidden="true">
                                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
                                    <circle cx="12" cy="7" r="4"></circle>
                                </svg>
                            </div>
                            <div style="min-width: 0;">
                                <div class="his-meta-kicker">CLIENTE</div>
                                <div class="his-meta-val" style="font-size: 15px; font-weight: 700;">{{ $detalleActivo['cliente'] }}</div>
                                <div style="font-size: 11.5px; color: #667387;">{{ $detalleActivo['cliente_doc'] }}</div>
                            </div>
                        </div>

                        <div>
                            <div class="his-meta-kicker">SERVICIO</div>
                            <div class="his-meta-val">{{ $detalleActivo['servicio'] }}</div>
                        </div>

                        <div>
                            <div class="his-meta-kicker">FECHA DE CIERRE</div>
                            <div class="his-meta-val his-mono" style="font-size: 13.5px;">{{ $detalleActivo['fecha_cierre'] }}</div>
                        </div>
                    </div>

                    {{-- Tabla Componentes utilizados --}}
                    <div class="his-comp-section">
                        <div class="his-comp-head">
                            <span style="font-size: 13px; font-weight: 600; color: #17212F;">Componentes utilizados</span>
                            <span style="font-size: 10.5px; color: #667387;">{{ $detalleActivo['total_piezas'] }} {{ $detalleActivo['total_piezas'] === 1 ? 'pieza' : 'piezas' }}</span>
                        </div>

                        <div class="his-comp-table-wrap">
                            <table class="his-comp-table">
                                <thead>
                                    <tr>
                                        <th>Componente</th>
                                        <th>Código SKU</th>
                                        <th>Modelo / Especificación</th>
                                        <th style="text-align: center;">Cant.</th>
                                        <th>
                                            <span style="display: inline-flex; align-items: center; gap: 5px;">
                                                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                    <rect x="3" y="3" width="18" height="18" rx="2" ry="2"></rect>
                                                    <circle cx="8.5" cy="8.5" r="1.5"></circle>
                                                    <polyline points="21 15 16 10 5 21"></polyline>
                                                </svg>
                                                <span>Nro. de Serie (S/N)</span>
                                            </span>
                                        </th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($detalleActivo['componentes'] as $comp)
                                        <tr>
                                            <td style="font-weight: 600;">{{ $comp['categoria'] }}</td>
                                            <td class="his-mono" style="color: #475569; white-space: nowrap;">{{ $comp['sku'] }}</td>
                                            <td>{{ $comp['modelo'] }}</td>
                                            <td class="his-mono" style="text-align: center; font-weight: 700;">{{ $comp['cantidad'] }}</td>
                                            <td>
                                                @if (! empty($comp['series']))
                                                    <div class="his-sn-list">
                                                        @foreach ($comp['series'] as $sn)
                                                            @php
                                                                $evPayloadJson = json_encode($sn['payload'], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT);
                                                            @endphp
                                                            <div class="his-sn-row">
                                                                <span class="his-mono" style="color: #17212F;">{{ $sn['numero_serie'] }}</span>
                                                                <button
                                                                    type="button"
                                                                    class="his-sn-btn no-print-his"
                                                                    title="Ver evidencia fotográfica S/N"
                                                                    data-payload="{{ $evPayloadJson }}"
                                                                    onclick="abrirModalEvidenciaComponente(JSON.parse(this.dataset.payload))"
                                                                >
                                                                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                                        <path d="M23 19a2 2 0 0 1-2 2H3a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h4l2-3h6l2 3h4a2 2 0 0 1 2 2z"></path>
                                                                        <circle cx="12" cy="13" r="4"></circle>
                                                                    </svg>
                                                                </button>
                                                            </div>
                                                        @endforeach
                                                    </div>
                                                @else
                                                    <span style="font-size: 11.5px; color: #94A3B8;">
                                                        {{ $comp['requiere_serie'] ? 'Sin registro S/N' : 'No aplica' }}
                                                    </span>
                                                @endif
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>

                    {{-- Galería Fotografías generales de ensamblaje --}}
                    <div class="his-gallery-section">
                        <div class="his-gallery-head">
                            <div style="display: inline-flex; align-items: baseline; gap: 8px;">
                                <span style="font-size: 13px; font-weight: 600; color: #17212F;">Fotografías generales de ensamblaje</span>
                                <span style="font-size: 10.5px; color: #667387;">
                                    {{ $detalleActivo['evidencias']->count() }} {{ $detalleActivo['evidencias']->count() === 1 ? 'fotografía' : 'fotografías' }}
                                </span>
                            </div>
                            <span style="display: inline-flex; align-items: center; gap: 6px; font-size: 11.5px; font-weight: 600; color: #0F766E;">
                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path>
                                    <path d="M9 12l2 2 4-4"></path>
                                </svg>
                                <span>Evidencias de Instalación (Complementarias)</span>
                            </span>
                        </div>

                        @if ($detalleActivo['evidencias']->isNotEmpty())
                            <div class="his-gallery-grid">
                                @foreach ($detalleActivo['evidencias'] as $ev)
                                    <a href="{{ $ev['url'] }}" target="_blank" rel="noopener" class="his-thumb-card">
                                        <img src="{{ $ev['url'] }}" alt="{{ $ev['tipo_foto'] }}" class="his-thumb-img" />
                                        <span class="his-mono" style="font-size: 11px; color: #667387;">{{ $ev['hora'] }}</span>
                                    </a>
                                @endforeach
                            </div>
                        @else
                            <div style="background: #F8FAFC; border: 1px dashed #CBD5E1; border-radius: 10px; padding: 24px 16px; text-align: center; font-size: 12.5px; color: #667387;">
                                No se adjuntaron fotografías generales complementarias en esta orden.
                            </div>
                        @endif
                    </div>

                    {{-- Footer del detalle --}}
                    <div class="his-detail-foot">
                        <div>
                            <div style="font-size: 11.5px; font-weight: 500; color: #17212F;">
                                Registrado por <strong>{{ $detalleActivo['tecnico'] }}</strong>
                            </div>
                            <div style="font-size: 10.5px; color: #667387; margin-top: 2px;">
                                Componentes, trazabilidad y evidencias
                            </div>
                        </div>

                        <button type="button" class="his-btn-export no-print-his" onclick="window.print()">
                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path>
                                <polyline points="7 10 12 15 17 10"></polyline>
                                <line x1="12" y1="15" x2="12" y2="3"></line>
                            </svg>
                            <span>Exportar Reporte Técnico (PDF)</span>
                        </button>
                    </div>
                </section>
            @else
                <section class="his-detail-card" style="padding: 56px 24px; text-align: center; align-items: center; gap: 10px;">
                    <div style="width: 48px; height: 48px; border-radius: 12px; background: #F0F2F5; color: #667387; display: inline-flex; align-items: center; justify-content: center;">
                        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <rect x="4" y="4" width="16" height="16" rx="2"></rect>
                            <rect x="9" y="9" width="6" height="6"></rect>
                        </svg>
                    </div>
                    <h2 style="font-size: 16px; font-weight: 700; color: #17212F; margin: 0;">Sin ensamblajes finalizados para mostrar</h2>
                    <p class="his-subtitle" style="max-width: 380px;">
                        Cuando finalices una orden de ensamblaje en el Tablero de Órdenes, su trazabilidad completa y evidencias aparecerán aquí.
                    </p>
                </section>
            @endif
        </div>
    </div>

    {{-- MODAL DE EVIDENCIA POR COMPONENTE (S/N + MONTAJE) --}}
    <div id="modalEvidenciaComponente" class="modal-backdrop" onclick="if (event.target === this) cerrarModalEvidencia()">
        <div class="mev-card" role="dialog" aria-modal="true" aria-labelledby="mevCodigoOrd">
            <div class="mev-head">
                <div>
                    <div id="mevCodigoOrd" class="his-mono" style="font-size: 20px; font-weight: 700; color: #0F766E; line-height: 1.2;">ORD-000000</div>
                    <div id="mevCategoria" style="font-size: 20px; font-weight: 600; color: #172337; margin-top: 2px;">Componente</div>
                </div>
                <button
                    type="button"
                    onclick="cerrarModalEvidencia()"
                    aria-label="Cerrar"
                    style="width: 32px; height: 32px; border-radius: 8px; border: none; background: #F1F5F9; color: #374151; font-size: 20px; line-height: 1; cursor: pointer; flex-shrink: 0;"
                >×</button>
            </div>

            <div class="mev-body">
                <div class="mev-photos-grid">
                    <div class="mev-photo-col">
                        <div id="mevFotoMontajeFrame" class="mev-photo-frame"></div>
                        <span style="font-size: 14px; font-weight: 700; color: #172337; text-align: center;">Fotografía de montaje</span>
                    </div>
                    <div class="mev-photo-col">
                        <div id="mevFotoSnFrame" class="mev-photo-frame"></div>
                        <span style="font-size: 14px; font-weight: 700; color: #172337; text-align: center;">Etiqueta de Número de Serie (Obligatoria)</span>
                    </div>
                </div>

                <div class="mev-spec-box">
                    <div>SKU: <strong id="mevSpecSku" class="his-mono">—</strong></div>
                    <div>Modelo: <strong id="mevSpecModelo">—</strong></div>
                    <div>S/N: <strong id="mevSpecSn" class="his-mono">—</strong></div>
                </div>
            </div>

            <div class="mev-footer">
                <button type="button" class="mev-btn-volver" onclick="cerrarModalEvidencia()">Volver</button>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
<script>
    (function () {
        function pintarImagenEnFrame(frameEl, url, altText, vacioText) {
            frameEl.innerHTML = '';
            if (url) {
                const a = document.createElement('a');
                a.href = url;
                a.target = '_blank';
                a.rel = 'noopener';
                a.style.cssText = 'width: 100%; height: 100%; display: block;';
                const img = document.createElement('img');
                img.src = url;
                img.alt = altText;
                a.appendChild(img);
                frameEl.appendChild(a);
            } else {
                const empty = document.createElement('div');
                empty.style.cssText = 'padding: 16px; text-align: center; font-size: 12.5px; color: #94A3B8;';
                empty.textContent = vacioText;
                frameEl.appendChild(empty);
            }
        }

        window.abrirModalEvidenciaComponente = function (data) {
            document.getElementById('mevCodigoOrd').textContent = data.codigo_ord || 'ORD';
            document.getElementById('mevCategoria').textContent = data.categoria || 'Componente';
            document.getElementById('mevSpecSku').textContent = data.sku || '—';
            document.getElementById('mevSpecModelo').textContent = data.modelo || '—';
            document.getElementById('mevSpecSn').textContent = data.numero_serie || '—';

            pintarImagenEnFrame(
                document.getElementById('mevFotoMontajeFrame'),
                data.foto_montaje,
                'Fotografía de montaje',
                'Sin fotografía general de montaje adjunta'
            );

            pintarImagenEnFrame(
                document.getElementById('mevFotoSnFrame'),
                data.foto_sn,
                'Etiqueta de Número de Serie',
                'Sin fotografía de etiqueta S/N registrada'
            );

            document.getElementById('modalEvidenciaComponente').classList.add('open');
        };

        window.cerrarModalEvidencia = function () {
            document.getElementById('modalEvidenciaComponente').classList.remove('open');
        };

        // Atajo Ctrl+K / Cmd+K para enfocar la búsqueda global
        document.addEventListener('keydown', function (e) {
            if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'k') {
                e.preventDefault();
                const inp = document.getElementById('inputBuscarHistorial');
                if (inp) {
                    inp.focus();
                    inp.select();
                }
            } else if (e.key === 'Escape') {
                window.cerrarModalEvidencia();
            }
        });
    })();
</script>
@endpush
