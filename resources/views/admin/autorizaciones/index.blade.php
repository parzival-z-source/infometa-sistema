@extends('layouts.app')

@section('title', 'Autorizaciones Administrativas — InfoMeta')
@section('breadcrumb-parent', 'Panel de Administrador')
@section('breadcrumb-current', 'Autorizaciones')

@section('content')
    @php
        $mesesCortos = ['ene', 'feb', 'mar', 'abr', 'may', 'jun', 'jul', 'ago', 'sep', 'oct', 'nov', 'dic'];
        $formatearFecha = function ($dt) use ($mesesCortos): string {
            if (! $dt) {
                return '—';
            }

            return $dt->format('d') . ' ' . $mesesCortos[(int) $dt->format('n') - 1] . ' ' . $dt->format('Y') . ', ' . $dt->format('H:i');
        };

        $subtituloOperacion = function (string $tipo): string {
            return match ($tipo) {
                'Consumo interno' => 'Repuesto en servicio sin cargo',
                'Ajuste de inventario' => 'Corrección de stock físico',
                'Reembolso' => 'Devolución económica en Caja',
                'Reemplazo RMA' => 'Unidad sustituta de stock propio',
                default => $tipo,
            };
        };

        $estadoBadge = function (string $estado): array {
            return match ($estado) {
                'Pendiente' => ['clase' => 'pendiente', 'texto' => 'Pendiente'],
                'Aprobada Pendiente' => ['clase' => 'aprobada', 'texto' => 'Aprobada · Por ejecutar'],
                'Ejecutada' => ['clase' => 'ejecutada', 'texto' => 'Ejecutada'],
                'Rechazada' => ['clase' => 'rechazada', 'texto' => 'Rechazada'],
                default => ['clase' => 'pendiente', 'texto' => $estado],
            };
        };

        $queryBase = request()->except('aut');
        $hayFiltros = ($termino ?? '') !== '' || ($tipoFiltro ?? '') !== '' || ($estadoFiltro ?? '') !== '';
    @endphp

    <style>
        .autp-page {
            display: flex;
            flex-direction: column;
            gap: 20px;
        }

        .autp-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 16px;
            flex-wrap: wrap;
        }

        .autp-title {
            font-size: 28px;
            font-weight: 700;
            color: #172333;
            letter-spacing: -0.02em;
            line-height: 1.2;
        }

        .autp-subtitle {
            margin-top: 4px;
            font-size: 13px;
            color: #697586;
            line-height: 1.5;
        }

        .autp-pending-pill {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            padding: 8px 14px;
            border-radius: 100px;
            font-size: 12.5px;
            font-weight: 700;
            white-space: nowrap;
        }

        .autp-pending-pill.warn {
            background-color: #FFF8EB;
            border: 1px solid #FDE68A;
            color: #96651D;
        }

        .autp-pending-pill.ok {
            background-color: #ECFDF3;
            border: 1px solid #BBF7D0;
            color: #157448;
        }

        .autp-dot {
            width: 8px;
            height: 8px;
            border-radius: 999px;
            flex-shrink: 0;
        }

        /* 4 Tarjetas KPI */
        .autp-kpi-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(230px, 1fr));
            gap: 16px;
        }

        .autp-kpi-card {
            background-color: #FFFFFF;
            border: 1px solid #E5E9EF;
            border-radius: 12px;
            padding: 18px 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 14px;
        }

        .autp-kpi-copy {
            display: flex;
            flex-direction: column;
            gap: 4px;
            min-width: 0;
            flex: 1;
        }

        .autp-kpi-label {
            font-size: 13px;
            font-weight: 600;
            color: #172333;
            line-height: 1.3;
        }

        .autp-kpi-sub {
            font-size: 11.5px;
            font-weight: 400;
            color: #697586;
            line-height: 1.35;
        }

        .autp-kpi-right {
            display: flex;
            align-items: center;
            gap: 12px;
            flex-shrink: 0;
        }

        .autp-kpi-num {
            font-size: 32px;
            font-weight: 700;
            line-height: 1;
            white-space: nowrap;
            font-variant-numeric: tabular-nums;
            letter-spacing: -0.02em;
            color: #172333;
        }

        .autp-kpi-num.amber { color: #B45309; }
        .autp-kpi-num.blue { color: #1D4ED8; }
        .autp-kpi-num.green { color: #157448; }

        .autp-kpi-icon {
            width: 42px;
            height: 42px;
            border-radius: 10px;
            font-size: 18px;
            font-weight: 700;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }

        .autp-kpi-icon.amber { background-color: #FFF8EB; color: #B45309; }
        .autp-kpi-icon.blue { background-color: #EFF6FF; color: #2563EB; }
        .autp-kpi-icon.green { background-color: #ECFDF3; color: #157448; }
        .autp-kpi-icon.red { background-color: #FEF2F2; color: #B91C1C; }

        /* Barra de filtros */
        .autp-filter-bar {
            background-color: #FFFFFF;
            border: 1px solid #E5E9EF;
            border-radius: 12px;
            padding: 14px 18px;
            display: flex;
            align-items: center;
            gap: 12px;
            flex-wrap: wrap;
        }

        .autp-search-box {
            flex: 1;
            min-width: 240px;
            height: 42px;
            border: 1px solid #D1D5DB;
            border-radius: 8px;
            padding: 0 12px;
            display: flex;
            align-items: center;
            gap: 8px;
            background-color: #FFFFFF;
        }

        .autp-search-box:focus-within {
            border-color: #2563EB;
        }

        .autp-search-box input {
            border: none;
            outline: none;
            width: 100%;
            font-size: 13px;
            color: #172333;
            font-family: inherit;
            background: transparent;
        }

        .autp-select {
            height: 40px;
            padding: 0 12px;
            border: 1px solid #D1D5DB;
            border-radius: 8px;
            background-color: #FFFFFF;
            color: #374151;
            font-size: 13px;
            font-weight: 500;
            font-family: inherit;
            cursor: pointer;
        }

        .autp-select:focus {
            outline: none;
            border-color: #2563EB;
        }

        .autp-btn-apply {
            height: 40px;
            padding: 0 16px;
            border-radius: 8px;
            border: none;
            background-color: #2563EB;
            color: #FFFFFF;
            font-size: 13px;
            font-weight: 600;
            font-family: inherit;
            cursor: pointer;
            white-space: nowrap;
        }

        .autp-btn-apply:hover {
            background-color: #1D4ED8;
        }

        /* Layout Maestro-Detalle */
        .autp-master-detail {
            display: grid;
            grid-template-columns: 1.35fr 460px;
            gap: 20px;
            align-items: start;
        }

        .autp-card {
            background-color: #FFFFFF;
            border: 1px solid #E5E9EF;
            border-radius: 12px;
            overflow: hidden;
        }

        .autp-card-head {
            padding: 16px 20px;
            border-bottom: 1px solid #E5E9EF;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 10px;
            flex-wrap: wrap;
        }

        .autp-card-title {
            font-size: 15px;
            font-weight: 600;
            color: #172333;
        }

        .autp-month-badge {
            padding: 4px 10px;
            border-radius: 999px;
            background-color: #F1F5F9;
            color: #475569;
            font-size: 11.5px;
            font-weight: 600;
        }

        .autp-table-wrap {
            width: 100%;
            overflow-x: auto;
        }

        .autp-table {
            width: 100%;
            border-collapse: collapse;
            min-width: 640px;
        }

        .autp-table thead th {
            background-color: #F8FAFC;
            color: #697586;
            font-size: 10.5px;
            font-weight: 600;
            padding: 11px 14px;
            border-bottom: 1px solid #E5E9EF;
            text-align: left;
            white-space: nowrap;
            text-transform: uppercase;
            letter-spacing: 0.03em;
        }

        .autp-table tbody tr {
            cursor: pointer;
            transition: background-color 0.12s ease;
        }

        .autp-table tbody td {
            padding: 13px 14px;
            border-bottom: 1px solid #EEF2F6;
            vertical-align: middle;
        }

        .autp-table tbody tr:last-child td {
            border-bottom: none;
        }

        .autp-table tbody tr:hover {
            background-color: #F8FAFC;
        }

        .autp-table tbody tr.selected {
            background-color: #EFF6FF;
        }

        .autp-table tbody tr.selected td:first-child {
            border-left: 3px solid #2563EB;
            padding-left: 11px;
        }

        .autp-mono {
            font-family: var(--font-mono);
        }

        .autp-code-link {
            display: block;
            font-size: 12px;
            font-weight: 700;
            color: #172333;
            font-family: var(--font-mono);
            text-decoration: none;
        }

        .autp-table tbody tr.selected .autp-code-link {
            color: #1D4ED8;
        }

        .autp-cell-main {
            display: block;
            font-size: 12.5px;
            font-weight: 600;
            color: #172333;
            line-height: 1.35;
        }

        .autp-cell-sub {
            display: block;
            font-size: 11px;
            color: #697586;
            margin-top: 2px;
        }

        .autp-status-pill {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            padding: 4px 10px;
            border-radius: 999px;
            font-size: 11px;
            font-weight: 600;
            white-space: nowrap;
        }

        .autp-status-pill.pendiente { background-color: #FFF8EB; color: #96651D; }
        .autp-status-pill.aprobada { background-color: #EFF6FF; color: #1D4ED8; }
        .autp-status-pill.ejecutada { background-color: #ECFDF3; color: #157448; }
        .autp-status-pill.rechazada { background-color: #FEF2F2; color: #B91C1C; }

        .autp-table-footer {
            padding: 14px 20px;
            border-top: 1px solid #E5E9EF;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 10px;
            flex-wrap: wrap;
        }

        .autp-page-link {
            min-width: 30px;
            height: 30px;
            padding: 0 9px;
            border-radius: 6px;
            border: 1px solid #E5E9EF;
            background-color: #FFFFFF;
            color: #374151;
            font-size: 12px;
            font-weight: 500;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }

        .autp-page-link.active {
            background-color: #172333;
            border-color: #172333;
            color: #FFFFFF;
            font-weight: 600;
        }

        .autp-page-link.disabled {
            opacity: 0.45;
            pointer-events: none;
        }

        /* Panel Derecho: Detalle */
        .autp-detail-body {
            padding: 18px 20px;
            display: flex;
            flex-direction: column;
            gap: 15px;
        }

        .autp-meta-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 12px 16px;
        }

        .autp-kicker {
            display: block;
            font-size: 10px;
            font-weight: 700;
            letter-spacing: 0.05em;
            color: #697586;
            text-transform: uppercase;
        }

        .autp-val {
            display: block;
            font-size: 12.5px;
            font-weight: 600;
            color: #172333;
            margin-top: 3px;
            line-height: 1.35;
        }

        .autp-divider {
            height: 1px;
            background-color: #E5E9EF;
            border: none;
        }

        .autp-mini-table-wrap {
            border: 1px solid #E5E9EF;
            border-radius: 8px;
            overflow: hidden;
        }

        .autp-mini-table {
            width: 100%;
            border-collapse: collapse;
        }

        .autp-mini-table th {
            background-color: #F8FAFC;
            color: #697586;
            font-size: 10px;
            font-weight: 700;
            padding: 8px 10px;
            border-bottom: 1px solid #E5E9EF;
            text-align: left;
            text-transform: uppercase;
        }

        .autp-mini-table td {
            padding: 10px;
            font-size: 12px;
            color: #172333;
            vertical-align: middle;
        }

        .autp-just-box {
            background-color: #F8FAFC;
            border: 1px solid #E5E9EF;
            border-radius: 8px;
            padding: 10px 12px;
            font-size: 12.5px;
            color: #334155;
            line-height: 1.5;
        }

        .autp-scope-banner {
            background-color: #FFFBEB;
            border: 1px solid #FDE68A;
            border-radius: 8px;
            padding: 10px 14px;
            color: #92400E;
            font-size: 11.5px;
            line-height: 1.5;
        }

        .autp-textarea {
            width: 100%;
            min-height: 82px;
            padding: 10px 12px;
            border: 1px solid #D1D5DB;
            border-radius: 8px;
            font-size: 12.5px;
            color: #172333;
            font-family: inherit;
            resize: vertical;
        }

        .autp-textarea:focus {
            outline: none;
            border-color: #2563EB;
        }

        .autp-decision-row {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 10px;
        }

        .autp-btn-reject {
            height: 40px;
            padding: 0 12px;
            border-radius: 8px;
            border: 1px solid #FCA5A5;
            background-color: #FFFFFF;
            color: #B91C1C;
            font-size: 12.5px;
            font-weight: 600;
            font-family: inherit;
            cursor: pointer;
        }

        .autp-btn-reject:hover {
            background-color: #FEF2F2;
        }

        .autp-btn-approve {
            height: 40px;
            padding: 0 12px;
            border-radius: 8px;
            border: none;
            background-color: #2563EB;
            color: #FFFFFF;
            font-size: 12.5px;
            font-weight: 600;
            font-family: inherit;
            cursor: pointer;
        }

        .autp-btn-approve:hover {
            background-color: #1D4ED8;
        }

        .autp-resolved-box {
            background-color: #F8FAFC;
            border: 1px solid #E5E9EF;
            border-radius: 10px;
            padding: 13px 15px;
            display: flex;
            flex-direction: column;
            gap: 8px;
        }

        /* Banner informativo inferior azul */
        .autp-info-banner {
            background-color: #EFF6FF;
            border: 1px solid #DBEAFE;
            border-radius: 10px;
            padding: 14px 17px;
            color: #1E40AF;
            font-size: 12px;
            line-height: 1.55;
        }

        @media (max-width: 1140px) {
            .autp-master-detail {
                grid-template-columns: 1fr;
            }
        }

        @media (max-width: 600px) {
            .autp-meta-grid,
            .autp-decision-row {
                grid-template-columns: 1fr;
            }
        }
    </style>

    <div class="autp-page">
        <!-- Encabezado -->
        <header class="autp-header">
            <div>
                <h1 class="autp-title">Autorizaciones Administrativas</h1>
                <p class="autp-subtitle">
                    Revisa y resuelve solicitudes excepcionales de consumo interno, ajustes, reembolsos y reemplazos RMA.
                </p>
            </div>

            @if ($pendientes > 0)
                <span class="autp-pending-pill warn">
                    <span class="autp-dot" style="background-color: #B45309;"></span>
                    <span>{{ $pendientes }} {{ $pendientes === 1 ? 'pendiente' : 'pendientes' }} de revisión</span>
                </span>
            @else
                <span class="autp-pending-pill ok">
                    <span class="autp-dot" style="background-color: #157448;"></span>
                    <span>Sin pendientes</span>
                </span>
            @endif
        </header>

        <!-- Fila de 4 Tarjetas KPI -->
        <section class="autp-kpi-grid" aria-label="Indicadores de autorizaciones">
            <article class="autp-kpi-card">
                <div class="autp-kpi-copy">
                    <span class="autp-kpi-label">Solicitudes pendientes</span>
                    <span class="autp-kpi-sub">Requieren decisión administrativa</span>
                </div>
                <div class="autp-kpi-right">
                    <span class="autp-kpi-num amber">{{ $pendientes }}</span>
                    <div class="autp-kpi-icon amber" aria-hidden="true">◷</div>
                </div>
            </article>

            <article class="autp-kpi-card">
                <div class="autp-kpi-copy">
                    <span class="autp-kpi-label">Aprobadas por ejecutar</span>
                    <span class="autp-kpi-sub">Espera confirmación en Caja</span>
                </div>
                <div class="autp-kpi-right">
                    <span class="autp-kpi-num blue">{{ $aprobadasPorEjecutar }}</span>
                    <div class="autp-kpi-icon blue" aria-hidden="true">✓</div>
                </div>
            </article>

            <article class="autp-kpi-card">
                <div class="autp-kpi-copy">
                    <span class="autp-kpi-label">Ejecutadas</span>
                    <span class="autp-kpi-sub">En {{ $mesActualNombre }}</span>
                </div>
                <div class="autp-kpi-right">
                    <span class="autp-kpi-num green">{{ $ejecutadasMes }}</span>
                    <div class="autp-kpi-icon green" aria-hidden="true">▣</div>
                </div>
            </article>

            <article class="autp-kpi-card">
                <div class="autp-kpi-copy">
                    <span class="autp-kpi-label">Rechazadas</span>
                    <span class="autp-kpi-sub">Con justificación registrada</span>
                </div>
                <div class="autp-kpi-right">
                    <span class="autp-kpi-num">{{ $rechazadas }}</span>
                    <div class="autp-kpi-icon red" aria-hidden="true">⊘</div>
                </div>
            </article>
        </section>

        <!-- Barra de Filtros -->
        <form method="GET" action="{{ route('admin.autorizaciones') }}" class="autp-filter-bar">
            <div class="autp-search-box">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#94A3B8" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <circle cx="11" cy="11" r="8"></circle>
                    <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                </svg>
                <input
                    type="text"
                    name="q"
                    value="{{ $termino }}"
                    placeholder="Buscar por código AUT, solicitante o documento (ORD, REP, RMA, SKU)..."
                    aria-label="Buscar autorización"
                />
            </div>

            <select name="tipo" class="autp-select" aria-label="Filtrar por tipo de operación">
                <option value="">Todos los tipos</option>
                <option value="Consumo interno" @selected($tipoFiltro === 'Consumo interno')>Consumo interno</option>
                <option value="Ajuste de inventario" @selected($tipoFiltro === 'Ajuste de inventario')>Ajuste de inventario</option>
                <option value="Reembolso" @selected($tipoFiltro === 'Reembolso')>Reembolso</option>
                <option value="Reemplazo RMA" @selected($tipoFiltro === 'Reemplazo RMA')>Reemplazo RMA</option>
            </select>

            <select name="estado" class="autp-select" aria-label="Filtrar por estado">
                <option value="">Todos los estados</option>
                <option value="Pendiente" @selected($estadoFiltro === 'Pendiente')>Pendiente</option>
                <option value="Aprobada" @selected($estadoFiltro === 'Aprobada' || $estadoFiltro === 'Aprobada Pendiente')>Aprobada · Por ejecutar</option>
                <option value="Ejecutada" @selected($estadoFiltro === 'Ejecutada')>Ejecutada</option>
                <option value="Rechazada" @selected($estadoFiltro === 'Rechazada')>Rechazada</option>
            </select>

            <button type="submit" class="autp-btn-apply">Aplicar filtros</button>

            @if ($hayFiltros)
                <a href="{{ route('admin.autorizaciones') }}" class="autp-page-link" style="height: 40px; padding: 0 12px;">Limpiar</a>
            @endif
        </form>

        <!-- Layout Maestro-Detalle -->
        <div class="autp-master-detail">
            <!-- PANEL IZQUIERDO: Solicitudes registradas -->
            <section class="autp-card">
                <div class="autp-card-head">
                    <h2 class="autp-card-title">Solicitudes registradas</h2>
                    <span class="autp-month-badge">{{ $solicitudesMes }} en el mes</span>
                </div>

                <div class="autp-table-wrap">
                    <table class="autp-table">
                        <thead>
                            <tr>
                                <th>Solicitud</th>
                                <th>Tipo de operación</th>
                                <th>Solicitante</th>
                                <th>Origen</th>
                                <th>Estado</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($autorizaciones as $aut)
                                @php
                                    $esSeleccionada = $autActiva && $autActiva->codigo_aut === $aut->codigo_aut;
                                    $badge = $estadoBadge($aut->estado);
                                    $urlFila = route('admin.autorizaciones', array_merge($queryBase, ['aut' => $aut->codigo_aut]));
                                    $esDocOficial = preg_match('/^(ORD|REP|RMA|COM|ING|SAL)-/i', (string) $aut->documento_origen) === 1;
                                @endphp
                                <tr
                                    class="{{ $esSeleccionada ? 'selected' : '' }}"
                                    data-href="{{ $urlFila }}"
                                    onclick="window.location.href = this.dataset.href"
                                >
                                    <td>
                                        <a href="{{ $urlFila }}" class="autp-code-link" onclick="event.stopPropagation()">
                                            {{ $aut->codigo_aut }}
                                        </a>
                                        <span class="autp-cell-sub">{{ $aut->fecha_solicitud?->format('d/m/Y H:i') ?? '—' }}</span>
                                    </td>
                                    <td>
                                        <span class="autp-cell-main">{{ $aut->tipo_operacion }}</span>
                                        <span class="autp-cell-sub">{{ $subtituloOperacion($aut->tipo_operacion) }}</span>
                                    </td>
                                    <td>
                                        <span class="autp-cell-main" style="font-weight: 500;">{{ $aut->solicitante?->nombre_completo ?? 'Usuario' }}</span>
                                        <span class="autp-cell-sub">{{ $aut->solicitante?->rol?->nombre ?? 'Personal' }}</span>
                                    </td>
                                    <td>
                                        <span
                                            class="autp-mono"
                                            style="font-size: 12px; font-weight: 600; color: {{ $esDocOficial ? '#2563EB' : '#334155' }};"
                                        >
                                            {{ $aut->documento_origen }}
                                        </span>
                                    </td>
                                    <td>
                                        <span class="autp-status-pill {{ $badge['clase'] }}">● {{ $badge['texto'] }}</span>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" style="text-align: center; padding: 36px 20px; color: #697586; font-size: 13px;">
                                        No se encontraron solicitudes de autorización con los filtros aplicados.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <div class="autp-table-footer">
                    <span style="font-size: 12px; color: #697586;">
                        Mostrando {{ $autorizaciones->firstItem() ?? 0 }}–{{ $autorizaciones->lastItem() ?? 0 }} de {{ $autorizaciones->total() }} solicitudes
                    </span>

                    <div style="display: inline-flex; align-items: center; gap: 5px;">
                        <a
                            href="{{ $autorizaciones->previousPageUrl() ?: '#' }}"
                            class="autp-page-link {{ $autorizaciones->onFirstPage() ? 'disabled' : '' }}"
                        >
                            Anterior
                        </a>
                        @php
                            $pAct = $autorizaciones->currentPage();
                            $pUlt = max(1, $autorizaciones->lastPage());
                            $pIni = max(1, $pAct - 1);
                            $pFin = min($pUlt, $pAct + 1);
                        @endphp
                        @for ($p = $pIni; $p <= $pFin; $p++)
                            <a href="{{ $autorizaciones->url($p) }}" class="autp-page-link {{ $p === $pAct ? 'active' : '' }}">
                                {{ $p }}
                            </a>
                        @endfor
                        <a
                            href="{{ $autorizaciones->nextPageUrl() ?: '#' }}"
                            class="autp-page-link {{ ! $autorizaciones->hasMorePages() ? 'disabled' : '' }}"
                        >
                            Siguiente
                        </a>
                    </div>
                </div>
            </section>

            <!-- PANEL DERECHO: Detalle de AUT-XXXXXX -->
            <aside class="autp-card">
                @if ($autActiva && $contextoDetalle)
                    @php
                        $badgeDet = $estadoBadge($autActiva->estado);
                    @endphp
                    <div class="autp-card-head">
                        <div>
                            <h2 style="font-size: 16px; font-weight: 700; color: #172333;">
                                Detalle de <span class="autp-mono">{{ $autActiva->codigo_aut }}</span>
                            </h2>
                            <p style="font-size: 11.5px; color: #697586; margin-top: 2px;">
                                {{ $contextoDetalle['subtitulo_tipo'] }}
                            </p>
                        </div>
                        <span class="autp-status-pill {{ $badgeDet['clase'] }}">● {{ $badgeDet['texto'] }}</span>
                    </div>

                    <div class="autp-detail-body">
                        <!-- Datos de la solicitud (2x2) -->
                        <div class="autp-meta-grid">
                            <div>
                                <span class="autp-kicker">Solicitante</span>
                                <span class="autp-val">{{ $autActiva->solicitante?->nombre_completo ?? 'Usuario' }}</span>
                                <span class="autp-cell-sub">{{ $autActiva->solicitante?->rol?->nombre ?? 'Personal' }}</span>
                            </div>
                            <div>
                                <span class="autp-kicker">Fecha y Hora</span>
                                <span class="autp-val">{{ $formatearFecha($autActiva->fecha_solicitud) }}</span>
                                <span class="autp-cell-sub">Hora de Bolivia (BOT)</span>
                            </div>
                            <div>
                                <span class="autp-kicker">Documento Origen</span>
                                <span class="autp-val autp-mono" style="color: #2563EB;">{{ $autActiva->documento_origen }}</span>
                            </div>
                            <div>
                                <span class="autp-kicker">Cliente / Equipo</span>
                                <span class="autp-val">{{ $contextoDetalle['cliente_equipo'] }}</span>
                            </div>
                        </div>

                        <hr class="autp-divider" />

                        <!-- Bloque dinámico: Producto/Insumo o Reembolso -->
                        @if ($autActiva->tipo_operacion === 'Reembolso' && $contextoDetalle['reembolso'])
                            @php $reemb = $contextoDetalle['reembolso']; @endphp
                            <div>
                                <span class="autp-kicker" style="margin-bottom: 6px;">Resumen financiero del reembolso</span>
                                <div class="autp-just-box" style="display: flex; flex-direction: column; gap: 6px;">
                                    <div style="display: flex; justify-content: space-between; align-items: center;">
                                        <span style="color: #697586;">Importe referencia cobrado:</span>
                                        <strong class="autp-mono" style="font-size: 14px; color: #172333;">
                                            Bs. {{ number_format($reemb['importe_bs'], 2, ',', '.') }}
                                        </strong>
                                    </div>
                                    <div style="display: flex; justify-content: space-between; align-items: center;">
                                        <span style="color: #697586;">Método original:</span>
                                        <strong>{{ $reemb['metodo_original'] }}</strong>
                                    </div>
                                    <div style="font-size: 11.5px; color: #475569; border-top: 1px solid #E5E9EF; padding-top: 6px;">
                                        {{ $reemb['saldo_texto'] }}
                                    </div>
                                </div>
                            </div>
                        @elseif ($autActiva->producto || $autActiva->sku)
                            <div>
                                <span class="autp-kicker" style="margin-bottom: 6px;">Insumo o repuesto solicitado</span>
                                <div class="autp-mini-table-wrap">
                                    <table class="autp-mini-table">
                                        <thead>
                                            <tr>
                                                <th>Producto / SKU</th>
                                                <th style="text-align: center;">Cant.</th>
                                                <th style="text-align: right;">Stock Actual</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <tr>
                                                <td>
                                                    <div style="font-weight: 600;">{{ $autActiva->producto?->nombre ?? $autActiva->sku }}</div>
                                                    <div class="autp-mono" style="font-size: 10.5px; color: #697586;">{{ $autActiva->sku }}</div>
                                                </td>
                                                <td class="autp-mono" style="text-align: center; font-weight: 700;">
                                                    {{ $autActiva->cantidad > 0 && $autActiva->tipo_operacion === 'Ajuste de inventario' ? '+' . $autActiva->cantidad : $autActiva->cantidad }}
                                                </td>
                                                <td style="text-align: right;">
                                                    @if ($contextoDetalle['sn_sustituto'])
                                                        <span class="autp-status-pill ejecutada autp-mono" style="font-size: 10.5px;">
                                                            S/N: {{ $contextoDetalle['sn_sustituto'] }}
                                                        </span>
                                                    @elseif ($autActiva->producto)
                                                        <span class="autp-status-pill {{ $autActiva->producto->stock_disponible > 0 ? 'ejecutada' : 'rechazada' }}">
                                                            {{ $autActiva->producto->stock_disponible }} disponibles
                                                        </span>
                                                    @else
                                                        <span style="color: #697586;">—</span>
                                                    @endif
                                                </td>
                                            </tr>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        @endif

                        <!-- Justificación del Solicitante -->
                        <div>
                            <span class="autp-kicker" style="margin-bottom: 6px;">Justificación del Solicitante</span>
                            <div class="autp-just-box">
                                <x-texto-estructurado :texto="$autActiva->justificacion_solicitud" />
                            </div>
                        </div>

                        <!-- Banner amarillo Alcance -->
                        <div class="autp-scope-banner">
                            <strong>Alcance de la autorización:</strong> {{ $contextoDetalle['alcance'] }}
                        </div>

                        <!-- Sección de Decisión Administrativa -->
                        @if ($autActiva->estado === 'Pendiente')
                            <form
                                method="POST"
                                action="{{ route('admin.autorizaciones.resolver', $autActiva->codigo_aut) }}"
                                style="display: flex; flex-direction: column; gap: 12px;"
                            >
                                @csrf
                                <div>
                                    <label for="justificacion_decision" class="autp-kicker" style="margin-bottom: 6px; color: #172333;">
                                        Justificación administrativa <span style="color: #DC2626;">*</span>
                                    </label>
                                    <textarea
                                        id="justificacion_decision"
                                        name="justificacion_decision"
                                        class="autp-textarea"
                                        minlength="5"
                                        maxlength="1000"
                                        placeholder="Registra el motivo de aprobación o rechazo..."
                                        required
                                    >{{ old('justificacion_decision') }}</textarea>
                                </div>

                                <div class="autp-decision-row">
                                    <button type="submit" name="accion" value="rechazar" class="autp-btn-reject">
                                        Rechazar solicitud
                                    </button>
                                    <button type="submit" name="accion" value="aprobar" class="autp-btn-approve">
                                        ✓ Aprobar solicitud
                                    </button>
                                </div>

                                <p style="font-size: 11px; color: #697586; line-height: 1.45;">
                                    La decisión registrará usuario (<strong>{{ auth()->user()->nombre_completo }}</strong>), rol activo, fecha, hora y vínculo a <strong class="autp-mono">{{ $autActiva->documento_origen }}</strong>.
                                </p>
                            </form>
                        @else
                            <div class="autp-resolved-box">
                                <div style="display: flex; justify-content: space-between; align-items: center; gap: 8px; flex-wrap: wrap;">
                                    <span class="autp-kicker">Decisión Administrativa Registrada</span>
                                    <span style="font-size: 11px; color: #697586;">{{ $formatearFecha($autActiva->fecha_resolucion) }}</span>
                                </div>
                                <div style="font-size: 12.5px; color: #172333;">
                                    Resuelta por <strong>{{ $autActiva->administradorResolutor?->nombre_completo ?? 'Administrador' }}</strong>
                                    ({{ $autActiva->administradorResolutor?->rol?->nombre ?? 'Administrador' }})
                                </div>
                                <div style="font-size: 12.5px; color: #334155; background: #FFFFFF; border: 1px solid #E5E9EF; border-radius: 6px; padding: 9px 11px;">
                                    <x-texto-estructurado :texto="$autActiva->justificacion_decision" vacio="Sin observación adicional registrada." />
                                </div>
                            </div>
                        @endif
                    </div>
                @else
                    <div style="padding: 48px 24px; text-align: center; color: #697586; font-size: 13px;">
                        Selecciona una solicitud de la tabla para revisar su detalle y registrar una decisión administrativa.
                    </div>
                @endif
            </aside>
        </div>

        <!-- Banner informativo inferior azul -->
        <aside class="autp-info-banner" role="note">
            <strong>Autorizar no siempre equivale a ejecutar:</strong> Los consumos internos y ajustes aprobados se ejecutan una sola vez en Inventario; los reembolsos aprobados quedan habilitados para que Caja confirme la devolución económica; y los reemplazos RMA registran el movimiento físico antes de la entrega al cliente.
        </aside>
    </div>
@endsection
