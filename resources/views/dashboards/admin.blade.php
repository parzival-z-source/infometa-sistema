@extends('layouts.app')

@section('title', 'Resumen General — Administrador | InfoMeta')
@section('breadcrumb-parent', 'Panel de Administrador')
@section('breadcrumb-current', 'Resumen General')

@section('content')
    @php
        $mesesLargo = [
            1 => 'enero', 2 => 'febrero', 3 => 'marzo', 4 => 'abril',
            5 => 'mayo', 6 => 'junio', 7 => 'julio', 8 => 'agosto',
            9 => 'septiembre', 10 => 'octubre', 11 => 'noviembre', 12 => 'diciembre',
        ];
        $fechaLargaHoy = now()->format('d') . ' de ' . $mesesLargo[(int) now()->format('n')] . ' de ' . now()->format('Y');
        $plazoActual = $tasaVigente?->plazo_reserva_minutos ?? 1440;
        $exportBaseUrl = route('admin.dashboard.exportar');
        $exportBaseUrlJson = json_encode($exportBaseUrl, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT);
    @endphp

    <style>
        .adm-page {
            display: flex;
            flex-direction: column;
            gap: 20px;
        }

        /* Encabezado */
        .adm-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
            flex-wrap: wrap;
        }

        .adm-title {
            font-size: 28px;
            font-weight: 600;
            color: #192D3D;
            line-height: 1.2;
            letter-spacing: -0.02em;
            margin: 0;
        }

        .adm-subtitle {
            font-size: 13px;
            color: #72808E;
            margin: 4px 0 0 0;
        }

        .adm-actions {
            display: flex;
            align-items: center;
            gap: 10px;
            flex-wrap: wrap;
        }

        .adm-btn-sec {
            height: 38px;
            padding: 0 14px;
            border-radius: 7px;
            background-color: #FFFFFF;
            border: 1px solid #E5EBEF;
            color: #192D3D;
            font-family: var(--font-sans);
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            transition: background-color 0.15s ease, border-color 0.15s ease;
        }

        .adm-btn-sec:hover {
            background-color: #F8FAFB;
            border-color: #CBD5E1;
        }

        .adm-btn-pri {
            height: 38px;
            padding: 0 15px;
            border-radius: 7px;
            background-color: #2264E5;
            border: 1px solid #2264E5;
            color: #FFFFFF;
            font-family: var(--font-sans);
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            transition: background-color 0.15s ease;
        }

        .adm-btn-pri:hover {
            background-color: #1A52C4;
        }

        /* Fila de 3 Tarjetas KPI */
        .adm-kpi-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(290px, 1fr));
            gap: 16px;
        }

        .adm-kpi-card {
            background-color: #FFFFFF;
            border: 1px solid #E5E9EF;
            border-radius: 12px;
            padding: 18px 20px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 14px;
            box-shadow: var(--shadow-card);
        }

        .adm-kpi-body {
            display: flex;
            flex-direction: column;
            gap: 4px;
            min-width: 0;
            flex: 1;
        }

        .adm-kpi-label {
            font-size: 13px;
            font-weight: 600;
            color: #172333;
            line-height: 1.3;
        }

        .adm-kpi-sub {
            font-size: 11.5px;
            font-weight: 400;
            color: #697586;
            line-height: 1.35;
        }

        .adm-kpi-sub.positive {
            color: #087F7C;
            font-weight: 600;
        }

        .adm-kpi-sub.negative {
            color: #B91C1C;
            font-weight: 600;
        }

        .adm-kpi-sub.amber {
            color: #A56A14;
            font-weight: 500;
        }

        .adm-kpi-right {
            display: flex;
            align-items: center;
            gap: 12px;
            flex-shrink: 0;
        }

        .adm-kpi-val-money {
            font-size: 22px;
            font-weight: 700;
            color: #172333;
            line-height: 1;
            white-space: nowrap;
            font-variant-numeric: tabular-nums;
            letter-spacing: -0.02em;
        }

        .adm-kpi-val-num {
            font-size: 32px;
            font-weight: 700;
            color: #172333;
            line-height: 1;
            white-space: nowrap;
            font-variant-numeric: tabular-nums;
            letter-spacing: -0.02em;
        }

        .adm-kpi-icon {
            width: 42px;
            height: 42px;
            border-radius: 10px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }

        .adm-kpi-icon.teal { background-color: #E8F5F3; color: #087F7C; }
        .adm-kpi-icon.amber { background-color: #FCF4E6; color: #A56A14; }

        /* Tarjeta Ventas Semanales */
        .adm-chart-card {
            background-color: #FFFFFF;
            border: 1px solid #E5EBEF;
            border-radius: 10px;
            padding: 24px;
            display: flex;
            flex-direction: column;
            gap: 20px;
            box-shadow: var(--shadow-card);
        }

        .adm-chart-head {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 16px;
            flex-wrap: wrap;
        }

        .adm-chart-head-right {
            display: flex;
            align-items: center;
            gap: 18px;
            flex-wrap: wrap;
        }

        .adm-range-select {
            height: 36px;
            border: 1px solid #E5EBEF;
            border-radius: 7px;
            padding: 0 10px;
            background-color: #F8FAFB;
            color: #192D3D;
            font-family: var(--font-sans);
            font-size: 12.5px;
            font-weight: 600;
            cursor: pointer;
            outline: none;
        }

        /* Gráfico de barras CSS/Flexbox puro */
        .adm-chart-wrap {
            display: grid;
            grid-template-columns: 74px minmax(0, 1fr);
            gap: 12px;
            align-items: stretch;
        }

        .adm-yaxis {
            height: 220px;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            text-align: right;
            font-size: 11px;
            color: #72808E;
            padding-right: 4px;
            font-variant-numeric: tabular-nums;
        }

        .adm-plot-area {
            display: flex;
            flex-direction: column;
            gap: 8px;
            min-width: 0;
        }

        .adm-bars-stage {
            height: 220px;
            display: flex;
            align-items: flex-end;
            gap: 10px;
            padding: 0 6px;
            background-image: repeating-linear-gradient(
                to bottom,
                #E5EBEF 0,
                #E5EBEF 1px,
                transparent 1px,
                transparent 55px
            );
            border-bottom: 1px solid #E5EBEF;
        }

        .adm-bar-col {
            flex: 1;
            height: 100%;
            display: flex;
            flex-direction: column;
            justify-content: flex-end;
            align-items: center;
            gap: 4px;
            min-width: 0;
        }

        .adm-bar-val {
            font-size: 10.5px;
            font-weight: 600;
            color: #087F7C;
            white-space: nowrap;
        }

        .adm-bar-rect {
            width: 100%;
            max-width: 44px;
            border-radius: 4px 4px 0 0;
            background-color: #B7DBD7;
            transition: height 0.25s ease, opacity 0.15s ease;
        }

        .adm-bar-rect.peak {
            background-color: #1A3459;
        }

        .adm-bar-labels {
            display: flex;
            gap: 10px;
            padding: 0 6px;
        }

        .adm-bar-lbl {
            flex: 1;
            text-align: center;
            font-size: 11px;
            color: #192D3D;
            font-weight: 600;
            min-width: 0;
        }

        .adm-bar-lbl span {
            display: block;
            font-size: 10px;
            font-weight: 400;
            color: #72808E;
            margin-top: 1px;
        }

        .adm-chart-foot {
            border-top: 1px solid #E5EBEF;
            padding-top: 14px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            flex-wrap: wrap;
            font-size: 12px;
            color: #72808E;
        }

        /* Sección inferior 2 columnas */
        .adm-bottom-grid {
            display: grid;
            grid-template-columns: 1.7fr 1fr;
            gap: 20px;
            align-items: start;
        }

        .adm-panel {
            background-color: #FFFFFF;
            border: 1px solid #E5EBEF;
            border-radius: 10px;
            box-shadow: var(--shadow-card);
            overflow: hidden;
            display: flex;
            flex-direction: column;
        }

        .adm-panel-head {
            padding: 18px 20px;
            border-bottom: 1px solid #E5EBEF;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            flex-wrap: wrap;
        }

        .adm-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 13px;
        }

        .adm-table thead tr {
            background-color: #F8FAFB;
            border-bottom: 1px solid #E5EBEF;
        }

        .adm-table th {
            padding: 11px 18px;
            text-align: left;
            font-size: 11px;
            font-weight: 700;
            color: #72808E;
            letter-spacing: 0.04em;
        }

        .adm-table td {
            padding: 13px 18px;
            border-bottom: 1px solid #F1F5F9;
            color: #192D3D;
            vertical-align: middle;
        }

        .adm-table tbody tr:last-child td {
            border-bottom: none;
        }

        .adm-pill-low {
            padding: 4px 10px;
            border-radius: 9999px;
            background-color: #FCF4E6;
            color: #A56A14;
            font-size: 11.5px;
            font-weight: 600;
            white-space: nowrap;
        }

        .adm-pill-out {
            padding: 4px 10px;
            border-radius: 9999px;
            background-color: #E65D5D;
            color: #FFFFFF;
            font-size: 11.5px;
            font-weight: 600;
            white-space: nowrap;
        }

        /* Feed actividad reciente */
        .adm-feed-list {
            padding: 8px 20px;
            display: flex;
            flex-direction: column;
        }

        .adm-feed-item {
            padding: 12px 0;
            border-bottom: 1px solid #F1F5F9;
            display: flex;
            align-items: flex-start;
            gap: 12px;
        }

        .adm-feed-item:last-child {
            border-bottom: none;
        }

        .adm-feed-icon {
            width: 32px;
            height: 32px;
            border-radius: 8px;
            background-color: #F8FAFB;
            border: 1px solid #E5EBEF;
            color: #1A3459;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }

        .adm-feed-foot {
            padding: 14px 20px;
            border-top: 1px solid #E5EBEF;
            background-color: #FAFBFD;
            text-align: center;
        }

        /* Modales Administrador */
        .mtc-card {
            width: 100%;
            max-width: 480px;
            background-color: #FFFFFF;
            border: 1px solid #DCE1E8;
            border-radius: 16px;
            box-shadow: 0 20px 50px rgba(15, 23, 42, 0.2);
            overflow: hidden;
            display: flex;
            flex-direction: column;
        }

        .mtc-rate-box {
            height: 50px;
            border: 1px solid #DCE1E8;
            border-radius: 8px;
            padding: 0 14px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            background-color: #FFFFFF;
        }

        .mtc-rate-box:focus-within {
            border-color: #2463DE;
            box-shadow: 0 0 0 3px rgba(36, 99, 222, 0.12);
        }

        .mtc-rate-input {
            width: 100%;
            border: none;
            outline: none;
            background: transparent;
            font-family: var(--font-sans);
            font-size: 18px;
            font-weight: 500;
            color: #192433;
        }

        /* Radio cards formato exportación */
        .mexp-fmt-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 12px;
        }

        .mexp-fmt-card {
            height: 48px;
            border-radius: 8px;
            padding: 0 14px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
            cursor: pointer;
            font-size: 13.5px;
            font-weight: 600;
            border: 1px solid #DCE1E8;
            background-color: #FFFFFF;
            color: #374151;
            transition: all 0.15s ease;
        }

        .mexp-fmt-card input {
            display: none;
        }

        .mexp-fmt-card.pdf-active {
            background-color: #FFF5F4;
            color: #B42318;
            border: 2px solid #B42318;
        }

        .mexp-fmt-card.xlsx-active {
            background-color: #F0FDF4;
            color: #15803D;
            border: 2px solid #15803D;
        }

        @media (max-width: 1024px) {
            .adm-bottom-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>

    <div class="adm-page">
        {{-- Encabezado --}}
        <header class="adm-header">
            <div>
                <h1 class="adm-title">Resumen general</h1>
                <p class="adm-subtitle">Una visión clara de tus ventas, inventario y servicio posventa.</p>
            </div>
            <div class="adm-actions">
                <button type="button" class="adm-btn-sec" onclick="abrirModalTasa()">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <line x1="12" y1="1" x2="12" y2="23"></line>
                        <path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"></path>
                    </svg>
                    <span>Configurar tasa de cambio</span>
                </button>
                <button type="button" class="adm-btn-pri" onclick="abrirModalExportar()">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path>
                        <polyline points="7 10 12 15 17 10"></polyline>
                        <line x1="12" y1="15" x2="12" y2="3"></line>
                    </svg>
                    <span>Exportar reporte</span>
                </button>
            </div>
        </header>

        {{-- Fila de 3 Tarjetas KPI --}}
        <section class="adm-kpi-grid" aria-label="Indicadores principales">
            {{-- KPI 1: Ventas de Hoy --}}
            <article class="adm-kpi-card">
                <div class="adm-kpi-body">
                    <span class="adm-kpi-label">Ventas de Hoy</span>
                    <span class="adm-kpi-sub">
                        Bs. {{ number_format($hoyBobBs, 2, ',', '.') }} · $us {{ number_format($hoyUsdFisico, 2, ',', '.') }} (TC {{ number_format($tasaUsdHoy, 2, ',', '.') }})
                    </span>
                    <span class="adm-kpi-sub {{ $variacionAyerPct >= 0 ? 'positive' : 'negative' }}">
                        {{ $variacionAyerPct >= 0 ? '↗' : '↘' }} {{ number_format(abs($variacionAyerPct), 1, ',', '.') }} % vs. ayer
                    </span>
                </div>
                <div class="adm-kpi-right">
                    <span class="adm-kpi-val-money">Bs. {{ number_format($ventasHoyBs, 2, ',', '.') }}</span>
                    <div class="adm-kpi-icon teal" aria-hidden="true">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <rect x="2" y="6" width="20" height="12" rx="2"></rect>
                            <circle cx="12" cy="12" r="2.5"></circle>
                            <path d="M6 12h.01M18 12h.01"></path>
                        </svg>
                    </div>
                </div>
            </article>

            {{-- KPI 2: Productos con Stock Mínimo --}}
            <article class="adm-kpi-card">
                <div class="adm-kpi-body">
                    <span class="adm-kpi-label">Productos con Stock Mínimo</span>
                    <span class="adm-kpi-sub amber">
                        {{ $productosAgotados }} prioritarios requieren reposición
                    </span>
                </div>
                <div class="adm-kpi-right">
                    <span class="adm-kpi-val-num">{{ $productosStockBajo }}</span>
                    <div class="adm-kpi-icon amber" aria-hidden="true">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"></path>
                            <line x1="12" y1="9" x2="12" y2="13"></line>
                            <line x1="12" y1="17" x2="12.01" y2="17"></line>
                        </svg>
                    </div>
                </div>
            </article>

            {{-- KPI 3: Piezas en Garantía/RMA --}}
            <article class="adm-kpi-card">
                <div class="adm-kpi-body">
                    <span class="adm-kpi-label">Piezas en Garantía / RMA</span>
                    <span class="adm-kpi-sub positive">{{ $rmasCuarentena }} en cuarentena</span>
                    <span class="adm-kpi-sub">{{ $rmasProveedor }} en gestión con proveedor</span>
                </div>
                <div class="adm-kpi-right">
                    <span class="adm-kpi-val-num">{{ $rmasActivos }}</span>
                    <div class="adm-kpi-icon teal" aria-hidden="true">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path>
                            <path d="M9 12l2 2 4-4"></path>
                        </svg>
                    </div>
                </div>
            </article>
        </section>

        {{-- Tarjeta Ventas semanales --}}
        <section class="adm-chart-card">
            <div class="adm-chart-head">
                <div>
                    <h2 style="font-size: 17px; font-weight: 600; color: #192D3D; margin: 0;">Ventas semanales</h2>
                    <p style="font-size: 12px; color: #72808E; margin: 3px 0 0 0;">{{ $rangoFechasTexto }}</p>
                </div>

                <div class="adm-chart-head-right">
                    <div style="text-align: right;">
                        <div style="font-size: 11px; color: #72808E;">Total Consolidado (Bs.)</div>
                        <div style="font-size: 21px; font-weight: 600; color: #192D3D; font-variant-numeric: tabular-nums;">
                            Bs. {{ number_format($totalRangoBs, 2, ',', '.') }}
                        </div>
                    </div>

                    <form method="GET" action="{{ route('admin.dashboard') }}">
                        <select name="rango" class="adm-range-select" onchange="this.form.submit()" aria-label="Rango del gráfico">
                            <option value="semana" @selected($rango === 'semana')>Última semana</option>
                            <option value="14dias" @selected($rango === '14dias')>Últimos 14 días</option>
                        </select>
                    </form>
                </div>
            </div>

            {{-- Gráfico de barras CSS/Flexbox puro --}}
            <div class="adm-chart-wrap">
                <div class="adm-yaxis" aria-hidden="true">
                    @foreach ($escalaY as $tick)
                        <span>{{ number_format((float) $tick, 0, ',', '.') }}</span>
                    @endforeach
                </div>

                <div class="adm-plot-area">
                    <div class="adm-bars-stage">
                        @foreach ($serieVentas as $dia)
                            @php
                                $alturaPct = $techo > 0 ? min(100, round(($dia['monto_bs'] / $techo) * 100, 1)) : 0;
                                if ($dia['monto_bs'] > 0 && $alturaPct < 4) {
                                    $alturaPct = 4;
                                }
                            @endphp
                            <div class="adm-bar-col" title="{{ $dia['dia_corto'] }} {{ $dia['fecha_corta'] }}: Bs. {{ number_format($dia['monto_bs'], 2, ',', '.') }}">
                                @if ($dia['es_mayor'] && $dia['monto_bs'] > 0)
                                    <span class="adm-bar-val">Bs. {{ number_format($dia['monto_bs'], 0, ',', '.') }}</span>
                                @endif
                                <div class="adm-bar-rect {{ $dia['es_mayor'] ? 'peak' : '' }}" style="height: {{ $alturaPct }}%;"></div>
                            </div>
                        @endforeach
                    </div>

                    <div class="adm-bar-labels">
                        @foreach ($serieVentas as $dia)
                            <div class="adm-bar-lbl">
                                {{ $dia['dia_corto'] }}
                                <span>{{ $dia['fecha_corta'] }}</span>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>

            <div class="adm-chart-foot">
                <span style="display: inline-flex; align-items: center; gap: 7px;">
                    <span style="width: 8px; height: 8px; border-radius: 50%; background: #1A3459; display: inline-block;"></span>
                    <span>Ventas netas unificadas al T.C. del día</span>
                </span>
                <span>
                    @if ($mayorVentaDia)
                        Mayor venta: <strong style="color: #192D3D;">{{ $mayorVentaDia['dia_corto'] }} {{ $mayorVentaDia['fecha_corta'] }} · Bs. {{ number_format($mayorVentaDia['monto_bs'], 2, ',', '.') }}</strong>
                    @else
                        Sin ventas registradas en este periodo
                    @endif
                </span>
            </div>
        </section>

        {{-- Sección inferior en 2 columnas --}}
        <section class="adm-bottom-grid">
            {{-- Izquierda: Reposición prioritaria --}}
            <div class="adm-panel">
                <div class="adm-panel-head">
                    <div style="display: inline-flex; align-items: center; gap: 10px;">
                        <h2 style="font-size: 16px; font-weight: 700; color: #192D3D; margin: 0;">Reposición prioritaria</h2>
                        <span class="adm-pill-low">{{ $productosStockBajo }} productos</span>
                    </div>
                    <a href="{{ route('admin.catalogo') }}" style="font-size: 12.5px; font-weight: 600; color: #1A3459; text-decoration: none;">
                        Ver inventario →
                    </a>
                </div>

                <div class="table-responsive">
                    <table class="adm-table">
                        <thead>
                            <tr>
                                <th>PRODUCTO / CÓDIGO</th>
                                <th style="text-align: center;">STOCK</th>
                                <th style="text-align: center;">MÍNIMO</th>
                                <th style="text-align: right;">ESTADO</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($reposicionPrioritaria as $prod)
                                <tr>
                                    <td>
                                        <div style="font-weight: 600; color: #192D3D;">{{ $prod->nombre }}</div>
                                        <div class="code-mono" style="font-size: 11px; color: #72808E; margin-top: 2px;">{{ $prod->sku }}</div>
                                    </td>
                                    <td class="code-mono" style="text-align: center; font-weight: 700;">{{ $prod->stock_disponible }}</td>
                                    <td class="code-mono" style="text-align: center; color: #72808E;">{{ $prod->stock_minimo }}</td>
                                    <td style="text-align: right;">
                                        @if ($prod->stock_disponible <= 0)
                                            <span class="adm-pill-out">Agotado</span>
                                        @else
                                            <span class="adm-pill-low">Stock bajo</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" style="text-align: center; padding: 32px 16px; color: #72808E;">
                                        Todo el inventario se encuentra por encima del stock mínimo.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            {{-- Derecha: Actividad reciente --}}
            <div class="adm-panel">
                <div class="adm-panel-head">
                    <h2 style="font-size: 16px; font-weight: 700; color: #192D3D; margin: 0;">Actividad reciente</h2>
                </div>

                <div class="adm-feed-list">
                    @forelse ($actividadReciente as $act)
                        <div class="adm-feed-item">
                            <div class="adm-feed-icon" aria-hidden="true">
                                @if ($act['icono'] === 'venta')
                                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                        <rect x="2" y="5" width="20" height="14" rx="2"></rect>
                                        <line x1="2" y1="10" x2="22" y2="10"></line>
                                    </svg>
                                @elseif ($act['icono'] === 'ingreso')
                                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"></path>
                                    </svg>
                                @elseif ($act['icono'] === 'rma')
                                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path>
                                    </svg>
                                @else
                                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                        <circle cx="12" cy="12" r="10"></circle>
                                        <line x1="12" y1="8" x2="12" y2="12"></line>
                                        <line x1="12" y1="16" x2="12.01" y2="16"></line>
                                    </svg>
                                @endif
                            </div>

                            <div style="min-width: 0; flex: 1;">
                                <div style="font-size: 12px; font-weight: 500; color: #192D3D;">{{ $act['titulo'] }}</div>
                                <div style="font-size: 11px; color: #72808E; margin-top: 2px; line-height: 1.35;">
                                    <span class="code-mono" style="color: #1A3459; font-weight: 600;">{{ $act['referencia'] }}</span> · {{ $act['detalle'] }}
                                </div>
                                <div style="font-size: 10px; color: #72808E; margin-top: 3px;">{{ $act['tiempo'] }}</div>
                            </div>
                        </div>
                    @empty
                        <div style="padding: 28px 0; text-align: center; font-size: 12.5px; color: #72808E;">
                            Sin movimientos recientes registrados.
                        </div>
                    @endforelse
                </div>

                <div class="adm-feed-foot">
                    <a href="{{ route('admin.auditoria') }}" style="font-size: 12.5px; font-weight: 600; color: #1A3459; text-decoration: none;">
                        Ver todos los movimientos →
                    </a>
                </div>
            </div>
        </section>

        {{-- Pie de página con hora de Bolivia --}}
        <footer style="text-align: right; font-size: 12px; color: #72808E;">
            {{ $fechaHoraBot }} · Hora de Bolivia (BOT)
        </footer>
    </div>

    {{-- ===================================================================== --}}
    {{-- MODAL 1: FIJAR TIPO DE CAMBIO DIARIO                                  --}}
    {{-- ===================================================================== --}}
    <div id="modalTasaDiaria" class="modal-backdrop" onclick="if (event.target === this) cerrarModalesAdmin()">
        <div class="mtc-card" role="dialog" aria-modal="true" aria-labelledby="mtcTitle">
            <div style="padding: 20px 28px; display: flex; align-items: flex-start; justify-content: space-between; gap: 12px;">
                <div>
                    <h2 id="mtcTitle" style="font-size: 22px; font-weight: 600; color: #192433; margin: 0; line-height: 1.25;">
                        Fijar Tipo de Cambio Diario
                    </h2>
                    <p style="font-size: 14px; color: #667181; margin: 4px 0 0 0;">{{ $fechaLargaHoy }}</p>
                </div>
                <button
                    type="button"
                    onclick="cerrarModalesAdmin()"
                    aria-label="Cerrar"
                    style="width: 30px; height: 30px; border-radius: 8px; border: none; background: #F1F5F9; color: #475569; font-size: 18px; line-height: 1; cursor: pointer;"
                >×</button>
            </div>

            <form method="POST" action="{{ route('admin.tasa-cambio.store') }}">
                @csrf
                <input type="hidden" name="plazo_reserva_minutos" value="{{ $plazoActual }}" />

                <div style="padding: 0 28px 24px 28px; display: flex; flex-direction: column; gap: 16px;">
                    <p style="font-size: 13px; color: #667181; line-height: 1.5; margin: 0;">
                        Establece la tasa de conversión para las ventas y compras de hoy. Esta tasa se bloqueará para los cajeros.
                    </p>

                    <div style="display: flex; flex-direction: column; gap: 6px;">
                        <label for="inpTasaUsd" style="font-size: 13px; font-weight: 600; color: #192433;">Cotización USD (Dólar físico)</label>
                        <div class="mtc-rate-box">
                            <input
                                id="inpTasaUsd"
                                type="number"
                                name="tasa_usd"
                                step="0.01"
                                min="0.01"
                                value="{{ old('tasa_usd', number_format($tasaUsdHoy, 2, '.', '')) }}"
                                class="mtc-rate-input"
                                required
                            />
                            <span style="font-size: 14px; font-weight: 600; color: #667181;">Bs.</span>
                        </div>
                    </div>

                    <div style="display: flex; flex-direction: column; gap: 6px;">
                        <label for="inpTasaUsdt" style="font-size: 13px; font-weight: 600; color: #192433;">Cotización USDT (Dólar digital)</label>
                        <div class="mtc-rate-box">
                            <input
                                id="inpTasaUsdt"
                                type="number"
                                name="tasa_usdt"
                                step="0.01"
                                min="0.01"
                                value="{{ old('tasa_usdt', number_format($tasaUsdtHoy, 2, '.', '')) }}"
                                class="mtc-rate-input"
                                required
                            />
                            <span style="font-size: 14px; font-weight: 600; color: #667181;">Bs.</span>
                        </div>
                    </div>

                    @if ($tasaHoy !== null)
                        <div style="display: flex; flex-direction: column; gap: 6px; background: #FFFBEB; border: 1px solid #FDE68A; border-radius: 8px; padding: 12px;">
                            <label for="inpMotivoTasa" style="font-size: 12.5px; font-weight: 600; color: #92400E;">
                                Motivo de corrección (tasa ya fijada hoy) *
                            </label>
                            <input
                                id="inpMotivoTasa"
                                type="text"
                                name="motivo_correccion"
                                value="{{ old('motivo_correccion') }}"
                                class="input-control"
                                style="height: 38px; background: #FFFFFF;"
                                placeholder="Ej. Ajuste por variación oficial de cotización de mercado"
                                minlength="5"
                                required
                            />
                        </div>
                    @endif
                </div>

                <div style="padding: 20px 28px; border-top: 1px solid #EDF0F4;">
                    <button
                        type="submit"
                        style="width: 100%; height: 46px; border-radius: 8px; border: none; background: #2463DE; color: #FFFFFF; font-family: var(--font-sans); font-size: 14px; font-weight: 600; cursor: pointer;"
                    >
                        Guardar y Bloquear Tasa
                    </button>
                </div>
            </form>
        </div>
    </div>

    {{-- ===================================================================== --}}
    {{-- MODAL 2: EXPORTAR RESUMEN GENERAL                                     --}}
    {{-- ===================================================================== --}}
    <div id="modalExportarResumen" class="modal-backdrop" onclick="if (event.target === this) cerrarModalesAdmin()">
        <div class="mtc-card" style="padding: 24px; gap: 18px;" role="dialog" aria-modal="true" aria-labelledby="mexpTitle">
            <div style="display: flex; align-items: flex-start; justify-content: space-between; gap: 12px;">
                <div>
                    <h2 id="mexpTitle" style="font-size: 20px; font-weight: 600; color: #182230; margin: 0;">
                        Exportar Resumen General
                    </h2>
                    <p style="font-size: 13px; color: #667181; margin: 4px 0 0 0;">
                        Selecciona el formato y el rango de fechas para descargar el reporte.
                    </p>
                </div>
                <button
                    type="button"
                    onclick="cerrarModalesAdmin()"
                    aria-label="Cerrar"
                    style="width: 30px; height: 30px; border-radius: 8px; border: none; background: #F1F5F9; color: #475569; font-size: 18px; line-height: 1; cursor: pointer;"
                >×</button>
            </div>

            <div style="display: flex; flex-direction: column; gap: 6px;">
                <label for="mexpRango" style="font-size: 13px; font-weight: 600; color: #182230;">Rango de fechas</label>
                <select id="mexpRango" class="input-control" style="height: 42px;">
                    <option value="hoy">Hoy</option>
                    <option value="7dias" selected>Últimos 7 días</option>
                    <option value="30dias">Últimos 30 días</option>
                    <option value="mes">Este mes</option>
                </select>
            </div>

            <div style="display: flex; flex-direction: column; gap: 8px;">
                <span style="font-size: 13px; font-weight: 600; color: #182230;">Formato de archivo</span>
                <div class="mexp-fmt-grid">
                    <label id="lblFmtPdf" class="mexp-fmt-card">
                        <input type="radio" name="mexp_formato" value="pdf" />
                        <span>PDF</span>
                        <span id="chkFmtPdf" style="display: none;">✓</span>
                    </label>

                    <label id="lblFmtXlsx" class="mexp-fmt-card xlsx-active">
                        <input type="radio" name="mexp_formato" value="xlsx" checked />
                        <span>Excel (.xlsx)</span>
                        <span id="chkFmtXlsx">✓</span>
                    </label>
                </div>
            </div>

            <div style="display: flex; align-items: center; justify-content: flex-end; gap: 10px; padding-top: 6px;">
                <button
                    type="button"
                    onclick="cerrarModalesAdmin()"
                    style="height: 40px; padding: 0 16px; border-radius: 8px; border: none; background: #F3F4F6; color: #374151; font-family: var(--font-sans); font-size: 13px; font-weight: 600; cursor: pointer;"
                >
                    Cancelar
                </button>
                <button
                    type="button"
                    onclick="ejecutarExportacionAdmin()"
                    style="height: 40px; padding: 0 18px; border-radius: 8px; border: none; background: #2264E5; color: #FFFFFF; font-family: var(--font-sans); font-size: 13px; font-weight: 600; cursor: pointer;"
                >
                    Descargar Reporte
                </button>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
<script>
    (function () {
        const EXPORT_BASE_URL = {!! $exportBaseUrlJson !!};

        window.abrirModalTasa = function () {
            window.cerrarModalesAdmin();
            document.getElementById('modalTasaDiaria').classList.add('open');
        };

        window.abrirModalExportar = function () {
            window.cerrarModalesAdmin();
            document.getElementById('modalExportarResumen').classList.add('open');
        };

        window.cerrarModalesAdmin = function () {
            document.getElementById('modalTasaDiaria').classList.remove('open');
            document.getElementById('modalExportarResumen').classList.remove('open');
        };

        function actualizarFormatoRadio() {
            const sel = document.querySelector('input[name="mexp_formato"]:checked')?.value || 'xlsx';
            const lblPdf = document.getElementById('lblFmtPdf');
            const lblXlsx = document.getElementById('lblFmtXlsx');
            const chkPdf = document.getElementById('chkFmtPdf');
            const chkXlsx = document.getElementById('chkFmtXlsx');

            lblPdf.classList.toggle('pdf-active', sel === 'pdf');
            lblXlsx.classList.toggle('xlsx-active', sel === 'xlsx');
            chkPdf.style.display = sel === 'pdf' ? 'inline' : 'none';
            chkXlsx.style.display = sel === 'xlsx' ? 'inline' : 'none';
        }

        document.querySelectorAll('input[name="mexp_formato"]').forEach(function (r) {
            r.addEventListener('change', actualizarFormatoRadio);
        });

        window.ejecutarExportacionAdmin = function () {
            const rango = document.getElementById('mexpRango').value || '7dias';
            const formato = document.querySelector('input[name="mexp_formato"]:checked')?.value || 'xlsx';
            const url = EXPORT_BASE_URL + '?rango=' + encodeURIComponent(rango) + '&formato=' + encodeURIComponent(formato);

            if (formato === 'pdf') {
                window.open(url, '_blank', 'noopener');
            } else {
                window.location.href = url;
            }
            window.cerrarModalesAdmin();
        };

        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') window.cerrarModalesAdmin();
        });
    })();
</script>
@endpush
