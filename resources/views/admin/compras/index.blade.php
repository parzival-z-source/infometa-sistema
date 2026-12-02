@extends('layouts.app')

@section('title', 'Compras a Proveedores — InfoMeta')
@section('breadcrumb-parent', 'Panel de Administrador')
@section('breadcrumb-current', 'Compras a Proveedores')

@section('content')
    @php
        $mesesCortos = ['ene', 'feb', 'mar', 'abr', 'may', 'jun', 'jul', 'ago', 'sep', 'oct', 'nov', 'dic'];
        $ahora = now();
        $ultimaActualizacion = $ahora->format('d') . ' ' . $mesesCortos[(int) $ahora->format('n') - 1] . ' ' . $ahora->format('Y') . ', ' . $ahora->format('H:i');
        $hayFiltros = ($termino ?? '') !== '' || ($estadoFiltro ?? '') !== '' || ($mesFiltro ?? '') !== '';

        $productosCatalogoJs = $productosActivos->map(fn ($p) => [
            'sku' => $p->sku,
            'nombre' => $p->nombre,
            'precio_compra' => (float) $p->precio_compra,
        ])->values()->all();

        $comprasConfig = [
            'tasaUsdHoy' => $tasaHoy ? (float) $tasaHoy->tasa_usd : 0.0,
            'tasaUsdtHoy' => $tasaHoy ? (float) $tasaHoy->tasa_usdt : 0.0,
            'tieneTasaHoy' => $tasaHoy !== null,
            'productosCatalogo' => $productosCatalogoJs,
            'seriesActionBase' => url('/admin/compras/ingresos'),
        ];
    @endphp

    <style>
        .com-page {
            display: flex;
            flex-direction: column;
            gap: 20px;
        }

        .com-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 16px;
            flex-wrap: wrap;
        }

        .com-title {
            font-size: 28px;
            font-weight: 700;
            color: #172333;
            letter-spacing: -0.02em;
            line-height: 1.2;
        }

        .com-subtitle {
            margin-top: 4px;
            font-size: 13px;
            color: #697586;
            line-height: 1.5;
        }

        .com-btn-primary {
            padding: 12px 20px;
            border-radius: 8px;
            border: none;
            background-color: #2563EB;
            color: #FFFFFF;
            font-size: 13px;
            font-weight: 600;
            font-family: inherit;
            display: inline-flex;
            align-items: center;
            gap: 7px;
            cursor: pointer;
            text-decoration: none;
            transition: background-color 0.15s ease;
        }

        .com-btn-primary:hover {
            background-color: #1D4ED8;
        }

        /* 3 Tarjetas KPI */
        .com-kpi-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 16px;
        }

        .com-kpi-card {
            background-color: #FFFFFF;
            border: 1px solid #E5E9EF;
            border-radius: 12px;
            padding: 18px 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 14px;
        }

        .com-kpi-copy {
            display: flex;
            flex-direction: column;
            gap: 4px;
            min-width: 0;
            flex: 1;
        }

        .com-kpi-label {
            font-size: 13px;
            font-weight: 600;
            color: #172333;
            line-height: 1.3;
        }

        .com-kpi-right {
            display: flex;
            align-items: center;
            gap: 12px;
            flex-shrink: 0;
        }

        .com-kpi-val {
            font-size: 32px;
            font-weight: 700;
            color: #172333;
            line-height: 1;
            white-space: nowrap;
            font-variant-numeric: tabular-nums;
            letter-spacing: -0.02em;
        }

        .com-kpi-val.money {
            font-size: 22px;
        }

        .com-kpi-val.amber {
            color: #B45309;
        }

        .com-kpi-sub {
            font-size: 11.5px;
            font-weight: 400;
            color: #697586;
            line-height: 1.35;
        }

        .com-kpi-sub.green {
            color: #157448;
            font-weight: 500;
        }

        .com-kpi-badge {
            width: 42px;
            height: 42px;
            border-radius: 10px;
            font-size: 11px;
            font-weight: 700;
            font-family: var(--font-mono);
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }

        .com-kpi-badge.blue {
            background-color: #EFF6FF;
            color: #2563EB;
        }

        .com-kpi-badge.green {
            background-color: #ECFDF3;
            color: #157448;
        }

        .com-kpi-badge.amber {
            background-color: #FFF8EB;
            color: #B45309;
        }

        /* Tarjeta Registro de Compras */
        .com-card {
            background-color: #FFFFFF;
            border: 1px solid #E5E9EF;
            border-radius: 12px;
            overflow: hidden;
        }

        .com-toolbar {
            padding: 18px 24px;
            border-bottom: 1px solid #E5E9EF;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 14px;
            flex-wrap: wrap;
        }

        .com-toolbar-title {
            font-size: 16px;
            font-weight: 600;
            color: #172333;
        }

        .com-toolbar-sub {
            font-size: 11.5px;
            color: #697586;
            margin-top: 2px;
        }

        .com-filters {
            display: flex;
            align-items: center;
            gap: 10px;
            flex-wrap: wrap;
        }

        .com-search-box {
            width: 260px;
            max-width: 100%;
            height: 38px;
            border: 1px solid #D1D5DB;
            border-radius: 8px;
            padding: 0 11px;
            display: flex;
            align-items: center;
            gap: 7px;
            background-color: #FFFFFF;
        }

        .com-search-box:focus-within {
            border-color: #2563EB;
        }

        .com-search-box input {
            border: none;
            outline: none;
            width: 100%;
            font-size: 12.5px;
            color: #172333;
            font-family: inherit;
            background: transparent;
        }

        .com-select {
            height: 38px;
            padding: 0 11px;
            border: 1px solid #D1D5DB;
            border-radius: 8px;
            background-color: #FFFFFF;
            color: #374151;
            font-size: 12.5px;
            font-weight: 500;
            font-family: inherit;
            cursor: pointer;
        }

        .com-select:focus {
            outline: none;
            border-color: #2563EB;
        }

        .com-table-wrap {
            width: 100%;
            overflow-x: auto;
        }

        .com-table {
            width: 100%;
            border-collapse: collapse;
            min-width: 980px;
        }

        .com-table thead th {
            background-color: #F8FAFC;
            color: #697586;
            font-size: 11px;
            font-weight: 600;
            padding: 12px 16px;
            border-bottom: 1px solid #E5E9EF;
            text-align: left;
            white-space: nowrap;
        }

        .com-table tbody td {
            padding: 14px 16px;
            border-bottom: 1px solid #EEF2F6;
            vertical-align: middle;
        }

        .com-table tbody tr:last-child td {
            border-bottom: none;
        }

        .com-table tbody tr.row-parcial {
            background-color: #F8FBFF;
        }

        .com-table tbody tr:hover {
            background-color: #F4F8FF;
        }

        .com-mono {
            font-family: var(--font-mono);
        }

        .com-code {
            display: block;
            font-size: 12px;
            font-weight: 700;
            color: #172333;
            font-family: var(--font-mono);
        }

        .com-doc-sub {
            display: block;
            font-size: 10.5px;
            color: #697586;
            margin-top: 2px;
        }

        .com-date {
            font-size: 11.5px;
            color: #475569;
            white-space: nowrap;
        }

        .com-prov {
            font-size: 13px;
            font-weight: 500;
            color: #172333;
        }

        .com-qty-main {
            display: block;
            font-size: 12.5px;
            font-weight: 600;
            color: #172333;
            white-space: nowrap;
        }

        .com-qty-main.done {
            color: #157448;
        }

        .com-qty-main.pend {
            color: #475569;
        }

        .com-qty-sub {
            display: block;
            font-size: 10.5px;
            margin-top: 2px;
            font-weight: 600;
        }

        .com-qty-sub.amber {
            color: #B45309;
        }

        .com-qty-sub.muted {
            color: #697586;
            font-weight: 500;
        }

        .com-inv-main {
            display: block;
            font-size: 12px;
            font-weight: 700;
            color: #172333;
            font-family: var(--font-mono);
            white-space: nowrap;
        }

        .com-inv-sub {
            display: block;
            font-size: 10.5px;
            color: #697586;
            margin-top: 2px;
            white-space: nowrap;
        }

        .com-pill {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            padding: 4px 10px;
            border-radius: 100px;
            font-size: 11.5px;
            font-weight: 600;
            white-space: nowrap;
        }

        .com-pill.completada {
            background-color: #ECFDF3;
            color: #157448;
        }

        .com-pill.parcial {
            background-color: #FFF8EB;
            color: #96651D;
        }

        .com-pill.pendiente {
            background-color: #F1F5F9;
            color: #475569;
        }

        .com-ing-list {
            display: flex;
            flex-direction: column;
            gap: 3px;
        }

        .com-ing-item {
            font-size: 11px;
            font-family: var(--font-mono);
            color: #334155;
            white-space: nowrap;
        }

        .com-ing-empty {
            font-size: 11.5px;
            color: #697586;
        }

        .com-btn-ver {
            height: 32px;
            padding: 0 13px;
            border-radius: 7px;
            border: none;
            background-color: #F1F5F9;
            color: #374151;
            font-size: 12px;
            font-weight: 600;
            font-family: inherit;
            cursor: pointer;
            transition: background-color 0.15s ease, color 0.15s ease;
        }

        .com-btn-ver:hover {
            background-color: #E2E8F0;
        }

        .com-btn-ver.primary {
            background-color: #2563EB;
            color: #FFFFFF;
        }

        .com-btn-ver.primary:hover {
            background-color: #1D4ED8;
        }

        .com-table-footer {
            padding: 15px 24px;
            border-top: 1px solid #E5E9EF;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
            flex-wrap: wrap;
        }

        .com-pagination {
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }

        .com-page-link {
            min-width: 32px;
            height: 32px;
            padding: 0 10px;
            border-radius: 6px;
            border: 1px solid #E5E9EF;
            background-color: #FFFFFF;
            color: #374151;
            font-size: 12.5px;
            font-weight: 500;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }

        .com-page-link.active {
            background-color: #172333;
            border-color: #172333;
            color: #FFFFFF;
            font-weight: 600;
        }

        .com-page-link.disabled {
            opacity: 0.45;
            pointer-events: none;
        }

        .com-page-footer {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
            flex-wrap: wrap;
            font-size: 12px;
            color: #697586;
        }

        /* Modals */
        .com-modal-backdrop {
            position: fixed;
            inset: 0;
            background-color: rgba(15, 23, 42, 0.52);
            display: none;
            align-items: center;
            justify-content: center;
            padding: 16px;
            z-index: 95;
        }

        .com-modal-backdrop.open {
            display: flex;
        }

        .com-modal-card {
            width: 100%;
            max-height: 92vh;
            overflow-y: auto;
            background-color: #FFFFFF;
            border: 1px solid #E5E9EF;
            border-radius: 16px;
            padding: 28px;
            box-shadow: 0 14px 36px rgba(23, 35, 51, 0.14);
            display: flex;
            flex-direction: column;
            gap: 16px;
        }

        .com-m-head {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 12px;
        }

        .com-m-title-row {
            display: flex;
            align-items: center;
            gap: 10px;
            flex-wrap: wrap;
        }

        .com-m-title {
            font-size: 18px;
            font-weight: 700;
            color: #172333;
        }

        .com-m-sub {
            font-size: 12.5px;
            color: #697586;
            margin-top: 3px;
        }

        .com-m-close {
            width: 32px;
            height: 32px;
            border-radius: 8px;
            border: none;
            background: transparent;
            color: #697586;
            font-size: 22px;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }

        .com-m-close:hover {
            background-color: #F1F5F9;
            color: #172333;
        }

        .com-m-summary {
            background-color: #F8FAFC;
            border: 1px solid #E5E9EF;
            border-radius: 10px;
            padding: 16px;
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 14px;
        }

        .com-kicker {
            display: block;
            font-size: 10px;
            font-weight: 700;
            letter-spacing: 0.05em;
            color: #697586;
            text-transform: uppercase;
        }

        .com-mini-table-wrap {
            border: 1px solid #E5E9EF;
            border-radius: 8px;
            overflow: hidden;
        }

        .com-mini-table {
            width: 100%;
            border-collapse: collapse;
        }

        .com-mini-table th {
            background-color: #F8FAFC;
            color: #697586;
            font-size: 10.5px;
            font-weight: 600;
            padding: 9px 12px;
            border-bottom: 1px solid #E5E9EF;
            text-align: left;
        }

        .com-mini-table td {
            padding: 10px 12px;
            border-bottom: 1px solid #EEF2F6;
            font-size: 12px;
            color: #172333;
            vertical-align: middle;
        }

        .com-mini-table tr:last-child td {
            border-bottom: none;
        }

        .com-ing-card {
            background-color: #F8FAFC;
            border: 1px solid #E5E9EF;
            border-radius: 8px;
            padding: 11px 14px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
            flex-wrap: wrap;
        }

        .com-sn-pill-btn {
            border: none;
            padding: 5px 10px;
            border-radius: 999px;
            font-size: 11.5px;
            font-weight: 600;
            font-family: inherit;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 5px;
            transition: opacity 0.15s ease;
        }

        .com-sn-pill-btn:hover {
            opacity: 0.85;
        }

        .com-sn-pill-btn.ok {
            background-color: #ECFDF3;
            color: #157448;
        }

        .com-sn-pill-btn.pending {
            background-color: #FFF8EB;
            color: #96651D;
        }

        .com-blue-banner {
            background-color: #EFF6FF;
            border: 1px solid #DBEAFE;
            border-radius: 8px;
            padding: 11px 15px;
            color: #1E40AF;
            font-size: 11.5px;
            line-height: 1.5;
        }

        .com-yellow-banner {
            background-color: #FFFBEB;
            border: 1px solid #FDE68A;
            border-radius: 10px;
            padding: 14px 16px;
            color: #92400E;
            font-size: 12px;
            line-height: 1.5;
            display: flex;
            flex-direction: column;
            gap: 6px;
        }

        .com-m-footer {
            display: flex;
            justify-content: flex-end;
            align-items: center;
            gap: 10px;
            flex-wrap: wrap;
            padding-top: 4px;
        }

        .com-btn-cancel {
            height: 40px;
            padding: 0 16px;
            border-radius: 8px;
            border: none;
            background-color: #F1F5F9;
            color: #374151;
            font-size: 13px;
            font-weight: 600;
            font-family: inherit;
            cursor: pointer;
        }

        .com-btn-cancel:hover {
            background-color: #E2E8F0;
        }

        .com-btn-blue {
            height: 40px;
            padding: 0 16px;
            border-radius: 8px;
            border: none;
            background-color: #2563EB;
            color: #FFFFFF;
            font-size: 13px;
            font-weight: 600;
            font-family: inherit;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            cursor: pointer;
        }

        .com-btn-blue:hover {
            background-color: #1D4ED8;
        }

        .com-btn-blue:disabled {
            background-color: #CBD5E1;
            color: #64748B;
            cursor: not-allowed;
        }

        .sn-input-row {
            display: flex;
            gap: 8px;
            align-items: center;
        }

        .sn-input {
            flex: 1;
            height: 40px;
            padding: 0 12px;
            border: 1px solid #D1D5DB;
            border-radius: 8px;
            font-family: var(--font-mono);
            font-size: 13px;
            color: #172333;
        }

        .sn-input:focus {
            outline: none;
            border-color: #2563EB;
        }

        .sn-list-box {
            border: 1px solid #E5E9EF;
            border-radius: 8px;
            overflow: hidden;
        }

        .sn-list-head {
            background-color: #F8FAFC;
            padding: 9px 14px;
            border-bottom: 1px solid #E5E9EF;
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-size: 10.5px;
            font-weight: 700;
            color: #697586;
            letter-spacing: 0.04em;
            text-transform: uppercase;
        }

        .sn-list-body {
            max-height: 200px;
            overflow-y: auto;
        }

        .sn-list-row {
            padding: 9px 14px;
            border-bottom: 1px solid #EEF2F6;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 10px;
        }

        .sn-list-row:last-child {
            border-bottom: none;
        }

        .sn-rm-btn {
            width: 24px;
            height: 24px;
            border-radius: 6px;
            border: none;
            background: transparent;
            color: #697586;
            font-size: 16px;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }

        .sn-rm-btn:hover {
            background-color: #FEE2E2;
            color: #B91C1C;
        }

        @media (max-width: 720px) {
            .com-m-summary {
                grid-template-columns: 1fr;
            }
            .com-modal-card {
                padding: 20px;
            }
            .com-search-box {
                width: 100%;
            }
            .sn-input-row {
                flex-direction: column;
                align-items: stretch;
            }
        }
    </style>

    <div class="com-page">
        <!-- Encabezado -->
        <header class="com-header">
            <div>
                <h1 class="com-title">Historial de Compras e Ingresos</h1>
                <p class="com-subtitle">
                    Consulta las compras a proveedores, controla recepciones parciales y registra ingresos físicos al almacén.
                </p>
            </div>
            <a href="{{ route('admin.compras.create') }}" class="com-btn-primary">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <line x1="12" y1="5" x2="12" y2="19"></line>
                    <line x1="5" y1="12" x2="19" y2="12"></line>
                </svg>
                <span>Nueva Compra / Ingreso</span>
            </a>
        </header>

        @if (! $tasaHoy)
            <div class="banner-warning">
                <strong>Tipo de cambio diario pendiente:</strong> Hoy ({{ now()->format('d/m/Y') }}) aún no existe una tasa bloqueada. Para registrar compras en <strong>USD</strong> o <strong>USDT</strong>, fíjala primero en
                <a href="{{ route('admin.dashboard') }}" style="color: inherit; font-weight: 700; text-decoration: underline;">Resumen General</a>.
            </div>
        @endif

        <!-- Fila de 3 Tarjetas KPI -->
        <section class="com-kpi-grid" aria-label="Indicadores de compras e ingresos">
            <article class="com-kpi-card">
                <div class="com-kpi-copy">
                    <span class="com-kpi-label">Compras del Mes</span>
                    <span class="com-kpi-sub">{{ $periodoLabel }}</span>
                </div>
                <div class="com-kpi-right">
                    <span class="com-kpi-val">{{ $comprasMes }}</span>
                    <div class="com-kpi-badge blue">COM</div>
                </div>
            </article>

            <article class="com-kpi-card">
                <div class="com-kpi-copy">
                    <span class="com-kpi-label">Total Invertido (Mes)</span>
                    <span class="com-kpi-sub green">
                        @if ($tasaUsdRef > 0)
                            Ref.: $us {{ number_format($equivalenteUsdRef, 2, ',', '.') }} (TC {{ number_format($tasaUsdRef, 2, ',', '.') }})
                        @else
                            Consolidado en moneda nacional
                        @endif
                    </span>
                </div>
                <div class="com-kpi-right">
                    <span class="com-kpi-val money">Bs. {{ number_format($totalInvertidoBs, 2, ',', '.') }}</span>
                    <div class="com-kpi-badge green">Bs.</div>
                </div>
            </article>

            <article class="com-kpi-card">
                <div class="com-kpi-copy">
                    <span class="com-kpi-label">Recepciones Pendientes</span>
                    <span class="com-kpi-sub">
                        {{ $recepcionesParcialesCount }} recepción parcial · {{ $pendientesIngresoCount }} pendiente de ingreso
                    </span>
                </div>
                <div class="com-kpi-right">
                    <span class="com-kpi-val amber">{{ $recepcionesPendientes }}</span>
                    <div class="com-kpi-badge amber">ING</div>
                </div>
            </article>
        </section>

        <!-- Tarjeta Registro de Compras -->
        <section class="com-card">
            <form method="GET" action="{{ route('admin.compras') }}" class="com-toolbar">
                <div>
                    <h2 class="com-toolbar-title">Registro de compras</h2>
                    <p class="com-toolbar-sub">
                        Mostrando {{ $compras->count() }} de {{ $compras->total() }} compras del período
                    </p>
                </div>

                <div class="com-filters">
                    <div class="com-search-box">
                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="#94A3B8" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <circle cx="11" cy="11" r="8"></circle>
                            <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                        </svg>
                        <input
                            type="text"
                            name="q"
                            value="{{ $termino }}"
                            placeholder="Buscar por COM, ING o proveedor..."
                            aria-label="Buscar compra por código o proveedor"
                        />
                    </div>

                    <select name="estado" class="com-select" aria-label="Filtrar por estado" onchange="this.form.submit()">
                        <option value="">Todos los estados</option>
                        <option value="Completada" @selected($estadoFiltro === 'Completada')>Completada</option>
                        <option value="Recepción Parcial" @selected($estadoFiltro === 'Recepción Parcial')>Recepción Parcial</option>
                        <option value="Pendiente" @selected($estadoFiltro === 'Pendiente')>Pendiente</option>
                    </select>

                    <select name="mes" class="com-select" aria-label="Filtrar por mes" onchange="this.form.submit()">
                        <option value="">Todos los meses</option>
                        @foreach ($opcionesMes as $opt)
                            <option value="{{ $opt['valor'] }}" @selected($mesFiltro === $opt['valor'])>
                                {{ $opt['etiqueta'] }}
                            </option>
                        @endforeach
                    </select>

                    @if ($hayFiltros)
                        <a href="{{ route('admin.compras') }}" class="com-page-link" style="height: 38px;">Limpiar</a>
                    @endif
                </div>
            </form>

            <div class="com-table-wrap">
                <table class="com-table">
                    <thead>
                        <tr>
                            <th>Código / Respaldo</th>
                            <th>Fecha</th>
                            <th>Proveedor</th>
                            <th>Recib. / Adq.</th>
                            <th style="text-align: right;">Total Inversión</th>
                            <th>Estado</th>
                            <th>Ingresos (ING)</th>
                            <th style="text-align: right;">Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($compras as $compra)
                            @php
                                $adqTotal = (int) $compra->detalles->sum('cantidad_adquirida');
                                $recTotal = (int) $compra->detalles->sum('cantidad_recibida');
                                $pendTotal = max(0, $adqTotal - $recTotal);
                                $esParcial = $compra->estado === 'Recepción Parcial';
                                $esCompleta = $compra->estado === 'Completada';

                                $fechaTxt = $compra->fecha
                                    ? $compra->fecha->format('d') . ' ' . $mesesCortos[(int) $compra->fecha->format('n') - 1] . ' ' . $compra->fecha->format('Y')
                                    : '—';

                                $simboloMoneda = match ($compra->moneda_origen) {
                                    'USD' => '$us',
                                    'USDT' => 'USDT',
                                    default => 'Bs.',
                                };
                                $tcAplicada = match ($compra->moneda_origen) {
                                    'USD' => (float) $compra->tasa_usd_hist,
                                    'USDT' => (float) $compra->tasa_usdt_hist,
                                    default => 1.0,
                                };

                                $detallesPayload = $compra->detalles->map(fn ($d) => [
                                    'sku' => $d->sku,
                                    'nombre' => $d->producto?->nombre ?? $d->sku,
                                    'adq' => (int) $d->cantidad_adquirida,
                                    'recib' => (int) $d->cantidad_recibida,
                                    'pend' => max(0, (int) $d->cantidad_adquirida - (int) $d->cantidad_recibida),
                                    'costo' => $simboloMoneda . ' ' . number_format((float) $d->costo_unitario, 2, ',', '.'),
                                ])->values()->all();

                                $ingresosPayload = $compra->ingresos->map(function ($ing) use ($compra) {
                                    $itemsSerializados = [];
                                    $snCargadosTotal = 0;
                                    $snRequeridosTotal = 0;

                                    foreach ($ing->detalles as $di) {
                                        $reqSerie = (bool) ($di->producto?->requiere_serie ?? false);
                                        $seriesItem = $ing->unidadesSerializadas
                                            ->where('sku', $di->sku)
                                            ->pluck('numero_serie')
                                            ->values()
                                            ->all();

                                        if ($reqSerie) {
                                            $snRequeridosTotal += (int) $di->cantidad_recibida;
                                            $snCargadosTotal += count($seriesItem);
                                        }

                                        $itemsSerializados[] = [
                                            'sku' => $di->sku,
                                            'nombre' => $di->producto?->nombre ?? $di->sku,
                                            'cantidad' => (int) $di->cantidad_recibida,
                                            'requiere_serie' => $reqSerie,
                                            'series' => $seriesItem,
                                        ];
                                    }

                                    return [
                                        'codigo_ing' => $ing->codigo_ing,
                                        'codigo_com' => $compra->codigo_com,
                                        'proveedor' => $compra->proveedor?->razon_social ?? 'Proveedor',
                                        'total_unidades' => (int) $ing->total_unidades,
                                        'fecha' => $ing->fecha_hora?->format('d/m/Y H:i') ?? '—',
                                        'responsable' => $ing->administrador?->nombre_completo ?? 'Administrador',
                                        'sn_cargados' => $snCargadosTotal,
                                        'sn_requeridos' => $snRequeridosTotal,
                                        'items' => $itemsSerializados,
                                    ];
                                })->values()->all();

                                $compraPayload = [
                                    'codigo_com' => $compra->codigo_com,
                                    'nro_factura_recibo' => $compra->nro_factura_recibo,
                                    'fecha' => $fechaTxt,
                                    'proveedor' => $compra->proveedor?->razon_social ?? 'Proveedor',
                                    'estado' => $compra->estado,
                                    'estado_clase' => $esCompleta ? 'completada' : ($esParcial ? 'parcial' : 'pendiente'),
                                    'moneda_origen' => $compra->moneda_origen,
                                    'total_origen' => $simboloMoneda . ' ' . number_format((float) $compra->total_moneda_origen, 2, ',', '.'),
                                    'total_bs' => 'Bs. ' . number_format((float) $compra->total_consolidado_bs, 2, ',', '.'),
                                    'tc_texto' => $compra->moneda_origen === 'BOB'
                                        ? 'Moneda nacional'
                                        : 'Ref.: Bs. ' . number_format((float) $compra->total_consolidado_bs, 2, ',', '.') . ' (TC hist.: ' . number_format($tcAplicada, 2, ',', '.') . ')',
                                    'recibidas_total' => $recTotal,
                                    'pendientes_total' => $pendTotal,
                                    'show_url' => route('admin.compras.create', ['compra' => $compra->codigo_com]),
                                    'detalles' => $detallesPayload,
                                    'ingresos' => $ingresosPayload,
                                ];
                            @endphp
                            <tr class="{{ $esParcial ? 'row-parcial' : '' }}">
                                <td>
                                    <span class="com-code">{{ $compra->codigo_com }}</span>
                                    <span class="com-doc-sub">Factura/Recibo: {{ $compra->nro_factura_recibo }}</span>
                                </td>
                                <td>
                                    <span class="com-date">{{ $fechaTxt }}</span>
                                </td>
                                <td>
                                    <span class="com-prov">{{ $compra->proveedor?->razon_social ?? '—' }}</span>
                                </td>
                                <td>
                                    @if ($esCompleta)
                                        <span class="com-qty-main done">{{ $recTotal }} / {{ $adqTotal }} uds.</span>
                                    @elseif ($esParcial)
                                        <span class="com-qty-main">{{ $recTotal }} / {{ $adqTotal }} uds.</span>
                                        <span class="com-qty-sub amber">{{ $pendTotal }} {{ $pendTotal === 1 ? 'pendiente' : 'pendientes' }}</span>
                                    @else
                                        <span class="com-qty-main pend">{{ $recTotal }} / {{ $adqTotal }} uds.</span>
                                        <span class="com-qty-sub muted">{{ $pendTotal }} {{ $pendTotal === 1 ? 'pendiente' : 'pendientes' }}</span>
                                    @endif
                                </td>
                                <td style="text-align: right;">
                                    <span class="com-inv-main">
                                        {{ $simboloMoneda }} {{ number_format((float) $compra->total_moneda_origen, 2, ',', '.') }}
                                    </span>
                                    <span class="com-inv-sub">
                                        @if ($compra->moneda_origen === 'BOB')
                                            Moneda nacional
                                        @else
                                            (Bs. {{ number_format((float) $compra->total_consolidado_bs, 2, ',', '.') }})
                                        @endif
                                    </span>
                                </td>
                                <td>
                                    @if ($esCompleta)
                                        <span class="com-pill completada">● Completada</span>
                                    @elseif ($esParcial)
                                        <span class="com-pill parcial">● Recepción Parcial</span>
                                    @else
                                        <span class="com-pill pendiente">● Pendiente</span>
                                    @endif
                                </td>
                                <td>
                                    @if ($compra->ingresos->isNotEmpty())
                                        <div class="com-ing-list">
                                            @foreach ($compra->ingresos->take(2) as $ing)
                                                <span class="com-ing-item">{{ $ing->codigo_ing }} (+{{ $ing->total_unidades }})</span>
                                            @endforeach
                                            @if ($compra->ingresos->count() > 2)
                                                <span class="com-ing-empty">+{{ $compra->ingresos->count() - 2 }} más</span>
                                            @endif
                                        </div>
                                    @else
                                        <span class="com-ing-empty">Sin ingresos registrados</span>
                                    @endif
                                </td>
                                <td style="text-align: right;">
                                    <button
                                        type="button"
                                        class="com-btn-ver {{ $esParcial ? 'primary' : '' }}"
                                        data-payload="{{ json_encode($compraPayload, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) }}"
                                        onclick="abrirModalDetalleCompra(JSON.parse(this.dataset.payload))"
                                    >
                                        Ver
                                    </button>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" style="text-align: center; padding: 36px 20px; color: #697586; font-size: 13px;">
                                    No se encontraron compras con los filtros seleccionados.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <!-- Pie de tabla -->
            <div class="com-table-footer">
                <span style="font-size: 12px; color: #697586;">
                    Mostrando {{ $compras->firstItem() ?? 0 }}–{{ $compras->lastItem() ?? 0 }} de {{ $compras->total() }} compras
                </span>

                <div class="com-pagination">
                    <a
                        href="{{ $compras->previousPageUrl() ?: '#' }}"
                        class="com-page-link {{ $compras->onFirstPage() ? 'disabled' : '' }}"
                    >
                        Anterior
                    </a>

                    @php
                        $pAct = $compras->currentPage();
                        $pUlt = max(1, $compras->lastPage());
                        $pIni = max(1, $pAct - 2);
                        $pFin = min($pUlt, $pAct + 2);
                    @endphp

                    @for ($p = $pIni; $p <= $pFin; $p++)
                        <a href="{{ $compras->url($p) }}" class="com-page-link {{ $p === $pAct ? 'active' : '' }}">
                            {{ $p }}
                        </a>
                    @endfor

                    <a
                        href="{{ $compras->nextPageUrl() ?: '#' }}"
                        class="com-page-link {{ ! $compras->hasMorePages() ? 'disabled' : '' }}"
                    >
                        Siguiente
                    </a>
                </div>
            </div>
        </section>

        <!-- Pie de página -->
        <footer class="com-page-footer">
            <span>Importes expresados en su moneda de origen con referencia a la tasa histórica de cada compra.</span>
            <span>Última actualización: {{ $ultimaActualizacion }} · Hora de Bolivia (BOT)</span>
        </footer>
    </div>

    <!-- MODAL 1: Detalle de Compra · COM-XXXXXX -->
    <div
        id="modalDetalleCompra"
        class="com-modal-backdrop"
        data-config="{{ json_encode($comprasConfig, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) }}"
        onclick="if (event.target === this) cerrarModalDetalleCompra()"
    >
        <div class="com-modal-card" style="max-width: 620px;" role="dialog" aria-modal="true" aria-labelledby="detComTitle">
            <div class="com-m-head">
                <div>
                    <div class="com-m-title-row">
                        <h2 id="detComTitle" class="com-m-title">Detalle de Compra</h2>
                        <span id="detComEstadoPill" class="com-pill completada">● Completada</span>
                    </div>
                    <p class="com-m-sub">Seguimiento de cantidades adquiridas, ingresos físicos y saldo pendiente.</p>
                </div>
                <button type="button" class="com-m-close" onclick="cerrarModalDetalleCompra()" aria-label="Cerrar ventana">×</button>
            </div>

            <!-- Tarjeta resumen -->
            <div class="com-m-summary">
                <div>
                    <span class="com-kicker">Proveedor y Respaldo</span>
                    <div id="detComProveedor" style="font-size: 13.5px; font-weight: 700; color: #172333; margin-top: 4px;"></div>
                    <div id="detComRespaldo" style="font-size: 11.5px; color: #697586; margin-top: 2px;"></div>
                </div>
                <div style="text-align: right;">
                    <span class="com-kicker">Total Compra (Moneda Origen)</span>
                    <div id="detComTotalOrigen" class="com-mono" style="font-size: 14px; font-weight: 700; color: #172333; margin-top: 4px;"></div>
                    <div id="detComRefBs" style="font-size: 11.5px; font-weight: 600; color: #157448; margin-top: 2px;"></div>
                </div>
            </div>

            <!-- Tabla detalle de productos -->
            <div>
                <div style="font-size: 12.5px; font-weight: 600; color: #172333; margin-bottom: 8px;">
                    Detalle de productos y avance de recepción
                </div>
                <div class="com-mini-table-wrap">
                    <table class="com-mini-table">
                        <thead>
                            <tr>
                                <th>Producto / SKU</th>
                                <th style="text-align: center;">Adq.</th>
                                <th style="text-align: center;">Recib.</th>
                                <th style="text-align: center;">Pend.</th>
                                <th style="text-align: right;">Costo Unit.</th>
                            </tr>
                        </thead>
                        <tbody id="detComProductosBody"></tbody>
                    </table>
                </div>
            </div>

            <!-- Bloque ingresos físicos asociados -->
            <div>
                <div id="detComIngTitle" style="font-size: 12.5px; font-weight: 600; color: #172333; margin-bottom: 8px;">
                    Ingresos físicos asociados (0)
                </div>
                <div id="detComIngList" style="display: flex; flex-direction: column; gap: 8px;"></div>
            </div>

            <!-- Banner azul informativo -->
            <div id="detComBanner" class="com-blue-banner"></div>

            <!-- Footer -->
            <div class="com-m-footer">
                <button type="button" class="com-btn-cancel" onclick="cerrarModalDetalleCompra()">Cerrar</button>
                <a id="detComBtnRecepcion" href="#" class="com-btn-blue" style="display: none;">
                    + Registrar Recepción Pendiente
                </a>
            </div>
        </div>
    </div>

    <!-- MODAL 2: Registro de Números de Serie (S/N) · ING-XXXXXX -->
    <div
        id="modalRegistroSeries"
        class="com-modal-backdrop"
        onclick="if (event.target === this) cerrarModalSeries()"
    >
        <div class="com-modal-card" style="max-width: 560px;" role="dialog" aria-modal="true" aria-labelledby="snModalTitle">
            <div class="com-m-head">
                <div>
                    <div class="com-m-title-row">
                        <h2 id="snModalTitle" class="com-m-title">Registro de Números de Serie (S/N)</h2>
                        <span id="snIngBadge" class="com-pill com-mono" style="background-color: #EFF6FF; color: #1D4ED8;">ING-000000</span>
                    </div>
                    <p class="com-m-sub">Vincula cada unidad serializada al ingreso y proveedor de origen.</p>
                </div>
                <button type="button" class="com-m-close" onclick="cerrarModalSeries()" aria-label="Cerrar ventana">×</button>
            </div>

            <form id="formGuardarSeries" method="POST" action="" style="display: flex; flex-direction: column; gap: 14px;">
                @csrf
                <input type="hidden" id="snSkuHidden" name="sku" value="" />
                <div id="snHiddenInputs"></div>

                <!-- Selector de producto si el ingreso tiene más de 1 artículo -->
                <div id="snSelectorWrap" style="display: none;">
                    <label for="snItemSelector" class="com-kicker" style="margin-bottom: 5px;">Producto del ingreso</label>
                    <select id="snItemSelector" class="com-select" style="width: 100%;" onchange="cambiarProductoSeriesModal(this.value)"></select>
                </div>

                <!-- Tarjeta resumen -->
                <div class="com-m-summary" style="grid-template-columns: 1fr auto; align-items: center; padding: 14px 17px;">
                    <div>
                        <div id="snProdNombre" style="font-size: 13.5px; font-weight: 700; color: #172333;"></div>
                        <div id="snProdMeta" class="com-mono" style="font-size: 11px; color: #697586; margin-top: 3px;"></div>
                    </div>
                    <span id="snProgresoPill" class="com-pill" style="background-color: #EFF6FF; color: #1D4ED8;">0 de 0 cargados</span>
                </div>

                <!-- Input escanear/agregar S/N -->
                <div>
                    <label for="inpNuevoSn" style="display: block; font-size: 12.5px; font-weight: 600; color: #172333; margin-bottom: 6px;">
                        Escanear o ingresar número de serie
                    </label>
                    <div class="sn-input-row">
                        <input
                            id="inpNuevoSn"
                            type="text"
                            class="sn-input"
                            placeholder="Ej. GIGB450-261022-004"
                            onkeydown="if (event.key === 'Enter') { event.preventDefault(); agregarSnALista(); }"
                        />
                        <button type="button" class="com-btn-blue" onclick="agregarSnALista()">+ Agregar S/N</button>
                    </div>
                    <div id="snErrorInline" style="font-size: 11.5px; color: #B91C1C; margin-top: 5px; display: none;"></div>
                </div>

                <!-- Lista UNIDADES IDENTIFICADAS -->
                <div class="sn-list-box">
                    <div class="sn-list-head">
                        <span>Unidades Identificadas</span>
                        <span>Validación de Unicidad</span>
                    </div>
                    <div id="snListBody" class="sn-list-body"></div>
                </div>

                <!-- Banner amarillo interactivo (diferir) -->
                <div id="snDiferirBox" class="com-yellow-banner">
                    <label style="display: flex; align-items: flex-start; gap: 8px; font-weight: 600; cursor: pointer;">
                        <input
                            id="chkDiferirSn"
                            type="checkbox"
                            name="diferir_restantes"
                            value="1"
                            style="margin-top: 2px; accent-color: #B45309; width: 15px; height: 15px;"
                            onchange="actualizarEstadoGuardarSeries()"
                        />
                        <span id="lblDiferirSn">Diferir los 0 S/N restantes para identificación previa a la primera salida</span>
                    </label>
                    <span style="font-size: 11.5px; color: #92400E;">
                        Las unidades pendientes quedarán bajo control de lote y exigirán registro obligatorio de S/N antes de salir por venta o ensamblaje.
                    </span>
                </div>

                <!-- Footer -->
                <div class="com-m-footer">
                    <button type="button" class="com-btn-cancel" onclick="cerrarModalSeries()">Cancelar</button>
                    <button type="submit" id="btnGuardarSeries" class="com-btn-blue" disabled>
                        Guardar Números de Serie (0/0)
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- MODAL 3: Nueva Compra / Ingreso -->
    <div
        id="modalNuevaCompra"
        class="com-modal-backdrop"
        onclick="if (event.target === this) cerrarModalNuevaCompra()"
    >
        <div class="com-modal-card" style="max-width: 740px;" role="dialog" aria-modal="true" aria-labelledby="nuevaCompraTitle">
            <div class="com-m-head">
                <div>
                    <h2 id="nuevaCompraTitle" class="com-m-title">Registrar Nueva Compra a Proveedor</h2>
                    <p class="com-m-sub">Se creará en estado Pendiente conservando la moneda de origen y tasa histórica del día.</p>
                </div>
                <button type="button" class="com-m-close" onclick="cerrarModalNuevaCompra()" aria-label="Cerrar ventana">×</button>
            </div>

            <form method="POST" action="{{ route('admin.compras.store') }}" style="display: flex; flex-direction: column; gap: 14px;">
                @csrf

                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 14px;">
                    <div class="form-group">
                        <label for="com_id_proveedor" class="form-label">Proveedor *</label>
                        <select id="com_id_proveedor" name="id_proveedor" class="input-control" required>
                            <option value="">Selecciona proveedor...</option>
                            @foreach ($proveedoresActivos as $prov)
                                <option value="{{ $prov->id_proveedor }}">{{ $prov->razon_social }} (NIT: {{ $prov->nit }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="com_nro_factura" class="form-label">Nro. Factura o Recibo *</label>
                        <input id="com_nro_factura" type="text" name="nro_factura_recibo" class="input-control code-mono" placeholder="Ej. FAC-2026-00412" required />
                    </div>
                </div>

                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 14px;">
                    <div class="form-group">
                        <label for="com_fecha" class="form-label">Fecha de Compra *</label>
                        <input id="com_fecha" type="date" name="fecha" value="{{ now()->toDateString() }}" class="input-control" required />
                    </div>
                    <div class="form-group">
                        <label for="com_moneda" class="form-label">Moneda de Origen *</label>
                        <select id="com_moneda" name="moneda_origen" class="input-control" onchange="recalcularTotalesCompra()" required>
                            <option value="USD" @disabled(! $tasaHoy)>USD ($us) {{ $tasaHoy ? '· TC Bs. ' . number_format((float) $tasaHoy->tasa_usd, 2) : '· Requiere TC hoy' }}</option>
                            <option value="USDT" @disabled(! $tasaHoy)>USDT {{ $tasaHoy ? '· TC Bs. ' . number_format((float) $tasaHoy->tasa_usdt, 2) : '· Requiere TC hoy' }}</option>
                            <option value="BOB">BOB (Bs.)</option>
                        </select>
                    </div>
                </div>

                <div style="border: 1px solid #E5E9EF; border-radius: 10px; overflow: hidden;">
                    <div style="padding: 10px 14px; background: #F8FAFC; border-bottom: 1px solid #E5E9EF; display: flex; justify-content: space-between; align-items: center;">
                        <span style="font-size: 12.5px; font-weight: 600; color: #172333;">Productos de la Compra</span>
                        <button type="button" class="com-btn-cancel" style="height: 30px; font-size: 12px;" onclick="agregarLineaCompra()">+ Añadir Producto</button>
                    </div>
                    <div id="lineasCompraContainer" style="padding: 12px; display: flex; flex-direction: column; gap: 10px;"></div>
                </div>

                <div style="display: flex; justify-content: space-between; align-items: center; padding: 12px 16px; background: #F8FAFC; border: 1px solid #E5E9EF; border-radius: 10px; flex-wrap: wrap; gap: 12px;">
                    <div>
                        <span class="com-kicker">Total Moneda Origen</span>
                        <span id="lblTotalOrigen" class="com-mono" style="font-size: 15px; font-weight: 700; color: #172333;">USD 0.00</span>
                    </div>
                    <div style="text-align: right;">
                        <span class="com-kicker">Total Consolidado (Bs.)</span>
                        <span id="lblTotalBs" class="com-mono" style="font-size: 15px; font-weight: 700; color: #2563EB;">Bs. 0.00</span>
                    </div>
                </div>

                <div class="com-m-footer">
                    <button type="button" class="com-btn-cancel" onclick="cerrarModalNuevaCompra()">Cancelar</button>
                    <button type="submit" class="com-btn-blue">Confirmar Compra</button>
                </div>
            </form>
        </div>
    </div>
@endsection

@push('scripts')
<script>
    (function () {
        const modalDetalle = document.getElementById('modalDetalleCompra');
        const config = JSON.parse(modalDetalle.dataset.config);
        const modalSeries = document.getElementById('modalRegistroSeries');
        const modalNueva = document.getElementById('modalNuevaCompra');

        // Estado actual de modales
        let compraActual = null;
        let ingresoActual = null;
        let itemSeriesActual = null;
        let seriesActuales = [];

        function escapeHtml(str) {
            return String(str ?? '')
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;');
        }

        // MODAL 1: Detalle de Compra
        window.abrirModalDetalleCompra = function (compra) {
            compraActual = compra;

            document.getElementById('detComTitle').textContent = 'Detalle de Compra · ' + compra.codigo_com;
            const estadoPill = document.getElementById('detComEstadoPill');
            estadoPill.className = 'com-pill ' + compra.estado_clase;
            estadoPill.textContent = '● ' + compra.estado;

            document.getElementById('detComProveedor').textContent = compra.proveedor;
            document.getElementById('detComRespaldo').textContent = 'Factura/Recibo: ' + compra.nro_factura_recibo + ' · ' + compra.fecha;
            document.getElementById('detComTotalOrigen').textContent = compra.total_origen;
            document.getElementById('detComRefBs').textContent = compra.tc_texto;

            const tbody = document.getElementById('detComProductosBody');
            tbody.innerHTML = compra.detalles.map((d) => {
                const pendBadge = d.pend > 0
                    ? '<span class="com-pill parcial" style="padding: 2px 8px; font-size: 11px;">' + d.pend + '</span>'
                    : '<span style="color: #94A3B8;">0</span>';

                return '<tr>'
                    + '<td><div style="font-weight: 600;">' + escapeHtml(d.nombre) + '</div><div class="com-mono" style="font-size: 10.5px; color: #697586;">' + escapeHtml(d.sku) + '</div></td>'
                    + '<td style="text-align: center; font-weight: 600;">' + d.adq + '</td>'
                    + '<td style="text-align: center; font-weight: 700; color: #157448;">' + d.recib + '</td>'
                    + '<td style="text-align: center;">' + pendBadge + '</td>'
                    + '<td style="text-align: right;" class="com-mono">' + escapeHtml(d.costo) + '</td>'
                    + '</tr>';
            }).join('');

            const ingTitle = document.getElementById('detComIngTitle');
            const ingList = document.getElementById('detComIngList');
            ingTitle.textContent = 'Ingresos físicos asociados (' + compra.ingresos.length + ')';

            if (compra.ingresos.length === 0) {
                ingList.innerHTML = '<div style="font-size: 12px; color: #697586; padding: 12px; background: #F8FAFC; border: 1px dashed #CBD5E1; border-radius: 8px;">Aún no se registraron ingresos físicos para esta compra.</div>';
            } else {
                ingList.innerHTML = compra.ingresos.map((ing, idx) => {
                    const tieneSeriales = ing.sn_requeridos > 0;
                    const snCompleto = ing.sn_cargados >= ing.sn_requeridos;
                    const snPillHtml = tieneSeriales
                        ? '<button type="button" class="com-sn-pill-btn ' + (snCompleto ? 'ok' : 'pending') + '" onclick="abrirModalSeriesDesdeDetalle(' + idx + ')">'
                            + (snCompleto ? '✓ ' : '◷ ') + 'S/N: ' + ing.sn_cargados + '/' + ing.sn_requeridos
                            + '</button>'
                        : '<span class="com-pill pendiente" style="font-size: 11px;">Sin control S/N</span>';

                    return '<div class="com-ing-card">'
                        + '<div>'
                        + '<div style="font-size: 12.5px; font-weight: 700; color: #172333;"><span class="com-mono">' + escapeHtml(ing.codigo_ing) + '</span> · Recepción (+' + ing.total_unidades + ' uds.)</div>'
                        + '<div style="font-size: 11px; color: #697586; margin-top: 2px;">' + escapeHtml(ing.fecha) + ' · ' + escapeHtml(ing.responsable) + ' · Registrado en bitácora</div>'
                        + '</div>'
                        + snPillHtml
                        + '</div>';
                }).join('');
            }

            const banner = document.getElementById('detComBanner');
            if (compra.pendientes_total > 0) {
                banner.textContent = 'Solo las ' + compra.recibidas_total + ' unidades recibidas se encuentran sumadas al stock físico vendible. Las ' + compra.pendientes_total + ' unidades pendientes no podrán venderse hasta registrar su ingreso físico.';
            } else {
                banner.textContent = 'Las ' + compra.recibidas_total + ' unidades adquiridas fueron recibidas físicamente y se encuentran incorporadas al stock físico vendible.';
            }

            const btnRec = document.getElementById('detComBtnRecepcion');
            if (compra.pendientes_total > 0) {
                btnRec.href = compra.show_url;
                btnRec.textContent = '+ Registrar Recepción Pendiente (' + compra.pendientes_total + ' uds.)';
                btnRec.style.display = 'inline-flex';
            } else {
                btnRec.style.display = 'none';
            }

            modalDetalle.classList.add('open');
        };

        window.cerrarModalDetalleCompra = function () {
            modalDetalle.classList.remove('open');
        };

        // MODAL 2: Registro de Números de Serie (S/N)
        const formSeries = document.getElementById('formGuardarSeries');
        const snSkuHidden = document.getElementById('snSkuHidden');
        const snHiddenInputs = document.getElementById('snHiddenInputs');
        const snSelectorWrap = document.getElementById('snSelectorWrap');
        const snItemSelector = document.getElementById('snItemSelector');
        const inpNuevoSn = document.getElementById('inpNuevoSn');
        const snErrorInline = document.getElementById('snErrorInline');
        const snListBody = document.getElementById('snListBody');
        const chkDiferir = document.getElementById('chkDiferirSn');
        const lblDiferir = document.getElementById('lblDiferirSn');
        const snDiferirBox = document.getElementById('snDiferirBox');
        const btnGuardarSeries = document.getElementById('btnGuardarSeries');

        window.abrirModalSeriesDesdeDetalle = function (ingIndex) {
            if (!compraActual || !compraActual.ingresos[ingIndex]) return;
            ingresoActual = compraActual.ingresos[ingIndex];

            const itemsSerial = ingresoActual.items.filter((i) => i.requiere_serie);
            if (itemsSerial.length === 0) return;

            document.getElementById('snIngBadge').textContent = ingresoActual.codigo_ing;
            formSeries.action = config.seriesActionBase + '/' + encodeURIComponent(ingresoActual.codigo_ing) + '/series';

            if (itemsSerial.length > 1) {
                snSelectorWrap.style.display = 'block';
                snItemSelector.innerHTML = itemsSerial.map((it) => '<option value="' + escapeHtml(it.sku) + '">' + escapeHtml(it.sku + ' — ' + it.nombre + ' (' + it.cantidad + ' uds.)') + '</option>').join('');
            } else {
                snSelectorWrap.style.display = 'none';
            }

            cargarItemSeries(itemsSerial[0]);
            cerrarModalDetalleCompra();
            modalSeries.classList.add('open');
            setTimeout(() => inpNuevoSn.focus(), 60);
        };

        window.cambiarProductoSeriesModal = function (sku) {
            if (!ingresoActual) return;
            const found = ingresoActual.items.find((i) => i.sku === sku);
            if (found) cargarItemSeries(found);
        };

        function cargarItemSeries(item) {
            itemSeriesActual = item;
            seriesActuales = Array.isArray(item.series) ? [...item.series] : [];
            snSkuHidden.value = item.sku;
            inpNuevoSn.value = '';
            snErrorInline.style.display = 'none';
            chkDiferir.checked = false;

            document.getElementById('snProdNombre').textContent = item.nombre;
            document.getElementById('snProdMeta').textContent = item.sku + ' · ' + ingresoActual.codigo_com + ' · ' + ingresoActual.proveedor;
            renderizarListaSeries();
        }

        function renderizarListaSeries() {
            const totalReq = itemSeriesActual ? itemSeriesActual.cantidad : 0;
            const cargados = seriesActuales.length;
            const restantes = Math.max(0, totalReq - cargados);

            document.getElementById('snProgresoPill').textContent = cargados + ' de ' + totalReq + ' cargados';

            if (cargados === 0) {
                snListBody.innerHTML = '<div style="padding: 16px; text-align: center; font-size: 12px; color: #697586;">Aún no se cargaron números de serie. Escanea o ingresa el primero arriba.</div>';
            } else {
                snListBody.innerHTML = seriesActuales.map((sn, i) => '<div class="sn-list-row">'
                    + '<div class="com-mono" style="font-size: 12.5px; font-weight: 700; color: #172333;">' + (i + 1) + '. ' + escapeHtml(sn) + '</div>'
                    + '<div style="display: inline-flex; align-items: center; gap: 8px;">'
                    + '<span class="com-pill completada" style="padding: 3px 9px; font-size: 11px;">✓ S/N Único</span>'
                    + '<button type="button" class="sn-rm-btn" title="Quitar S/N" onclick="quitarSnDeLista(' + i + ')">×</button>'
                    + '</div>'
                    + '</div>'
                ).join('');
            }

            snHiddenInputs.innerHTML = seriesActuales
                .map((sn) => '<input type="hidden" name="series[]" value="' + escapeHtml(sn) + '" />')
                .join('');

            if (restantes > 0) {
                snDiferirBox.style.display = 'flex';
                lblDiferir.textContent = 'Diferir los ' + restantes + ' S/N restantes para identificación previa a la primera salida';
            } else {
                snDiferirBox.style.display = 'none';
                chkDiferir.checked = false;
            }

            actualizarEstadoGuardarSeries();
        }

        window.actualizarEstadoGuardarSeries = function () {
            const totalReq = itemSeriesActual ? itemSeriesActual.cantidad : 0;
            const cargados = seriesActuales.length;
            const habilitado = cargados === totalReq || chkDiferir.checked;

            btnGuardarSeries.disabled = !habilitado;
            btnGuardarSeries.textContent = 'Guardar Números de Serie (' + cargados + '/' + totalReq + ')';
        };

        window.agregarSnALista = function () {
            const val = (inpNuevoSn.value || '').trim().toUpperCase();
            snErrorInline.style.display = 'none';

            if (!val) {
                snErrorInline.textContent = 'Ingresa o escanea un número de serie válido.';
                snErrorInline.style.display = 'block';
                return;
            }

            const totalReq = itemSeriesActual ? itemSeriesActual.cantidad : 0;
            if (seriesActuales.length >= totalReq) {
                snErrorInline.textContent = 'Ya completaste las ' + totalReq + ' unidades recibidas en este ingreso.';
                snErrorInline.style.display = 'block';
                return;
            }

            if (seriesActuales.some((s) => s.toUpperCase() === val)) {
                snErrorInline.textContent = 'El número de serie ' + val + ' ya está cargado en la lista actual.';
                snErrorInline.style.display = 'block';
                return;
            }

            seriesActuales.push(val);
            inpNuevoSn.value = '';
            renderizarListaSeries();
            inpNuevoSn.focus();
        };

        window.quitarSnDeLista = function (idx) {
            seriesActuales.splice(idx, 1);
            renderizarListaSeries();
        };

        window.cerrarModalSeries = function () {
            modalSeries.classList.remove('open');
        };

        // MODAL 3: Nueva Compra
        let indiceLinea = 0;

        window.abrirModalNuevaCompra = function () {
            const container = document.getElementById('lineasCompraContainer');
            if (container.children.length === 0) {
                agregarLineaCompra();
            }
            if (!config.tieneTasaHoy) {
                document.getElementById('com_moneda').value = 'BOB';
            }
            recalcularTotalesCompra();
            modalNueva.classList.add('open');
        };

        window.cerrarModalNuevaCompra = function () {
            modalNueva.classList.remove('open');
        };

        window.agregarLineaCompra = function () {
            const container = document.getElementById('lineasCompraContainer');
            const idx = indiceLinea++;

            const opciones = config.productosCatalogo.map((p) =>
                '<option value="' + escapeHtml(p.sku) + '" data-costo="' + p.precio_compra + '">' + escapeHtml(p.sku + ' — ' + p.nombre) + '</option>'
            ).join('');

            const row = document.createElement('div');
            row.style.cssText = 'display: grid; grid-template-columns: 2fr 90px 120px 36px; gap: 8px; align-items: center;';
            row.innerHTML = ''
                + '<select name="items[' + idx + '][sku]" class="input-control" onchange="autocompletarCostoLinea(this)" required>'
                + '<option value="">Selecciona producto...</option>' + opciones
                + '</select>'
                + '<input type="number" name="items[' + idx + '][cantidad_adquirida]" min="1" value="1" class="input-control code-mono" oninput="recalcularTotalesCompra()" required />'
                + '<input type="number" name="items[' + idx + '][costo_unitario]" step="0.01" min="0.01" value="1.00" class="input-control code-mono" oninput="recalcularTotalesCompra()" required />'
                + '<button type="button" class="sn-rm-btn" title="Quitar fila" onclick="this.parentElement.remove(); recalcularTotalesCompra();">×</button>';

            container.appendChild(row);
            recalcularTotalesCompra();
        };

        window.autocompletarCostoLinea = function (selectEl) {
            const opt = selectEl.options[selectEl.selectedIndex];
            const costo = parseFloat(opt?.dataset?.costo || '0');
            const costoInput = selectEl.parentElement.querySelector('input[name$="[costo_unitario]"]');
            if (costo > 0 && costoInput) {
                costoInput.value = costo.toFixed(2);
            }
            recalcularTotalesCompra();
        };

        window.recalcularTotalesCompra = function () {
            const moneda = document.getElementById('com_moneda').value;
            const rows = document.getElementById('lineasCompraContainer').children;
            let total = 0;

            Array.from(rows).forEach((row) => {
                const cant = parseFloat(row.querySelector('input[name$="[cantidad_adquirida]"]')?.value || '0');
                const costo = parseFloat(row.querySelector('input[name$="[costo_unitario]"]')?.value || '0');
                if (cant > 0 && costo > 0) total += cant * costo;
            });

            const factor = moneda === 'USD' ? config.tasaUsdHoy : (moneda === 'USDT' ? config.tasaUsdtHoy : 1);
            const totalBs = total * (factor || 1);

            document.getElementById('lblTotalOrigen').textContent = moneda + ' ' + total.toFixed(2);
            document.getElementById('lblTotalBs').textContent = 'Bs. ' + totalBs.toFixed(2);
        };

        document.addEventListener('keydown', function (event) {
            if (event.key === 'Escape') {
                if (modalSeries.classList.contains('open')) cerrarModalSeries();
                if (modalDetalle.classList.contains('open')) cerrarModalDetalleCompra();
                if (modalNueva.classList.contains('open')) cerrarModalNuevaCompra();
            }
        });
    })();
</script>
@endpush
