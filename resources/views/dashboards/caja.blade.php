@extends('layouts.app')

@section('title', 'Panel Operativo de Caja — InfoMeta')
@section('breadcrumb-parent', 'Caja')
@section('breadcrumb-current', 'Panel de Caja')

@section('content')
    @php
        $tasaUsdVal = $tasaVigente ? (float) $tasaVigente->tasa_usd : 0.0;
        $totalPendientes = $ordenesPorCobrar + $reparacionesPorCobrar;
        $ingresosTurnoBs = $turnoAbierto ? (float) $turnoAbierto->total_ingresos_bs : 0.0;
        $reembolsosTurnoBs = $turnoAbierto ? (float) $turnoAbierto->total_egresos_reembolsos_bs : 0.0;
        $fondoInicialBob = $turnoAbierto ? (float) $turnoAbierto->monto_inicial_bob : 0.0;
        $fondoInicialUsd = $turnoAbierto ? (float) $turnoAbierto->monto_inicial_usd : 0.0;
    @endphp

    <style>
        .cdash-page {
            display: flex;
            flex-direction: column;
            gap: 20px;
        }

        /* Encabezado */
        .cdash-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
            flex-wrap: wrap;
        }

        .cdash-title {
            font-size: 28px;
            font-weight: 700;
            color: #192D3D;
            line-height: 1.2;
            letter-spacing: -0.02em;
            margin: 0;
        }

        .cdash-subtitle {
            font-size: 13px;
            color: #697586;
            margin: 4px 0 0 0;
        }

        .cdash-actions {
            display: flex;
            align-items: center;
            gap: 10px;
            flex-wrap: wrap;
        }

        .cdash-btn-sec {
            height: 40px;
            padding: 0 16px;
            border-radius: 8px;
            background-color: #FFFFFF;
            border: 1px solid #D1D5DB;
            color: #192D3D;
            font-size: 13.5px;
            font-weight: 600;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            transition: background-color 0.15s ease, border-color 0.15s ease;
            white-space: nowrap;
        }

        .cdash-btn-sec:hover {
            background-color: #F9FAFB;
            border-color: #9CA3AF;
        }

        .cdash-btn-pri {
            height: 40px;
            padding: 0 18px;
            border-radius: 8px;
            background-color: #1E3A5F;
            border: 1px solid #1E3A5F;
            color: #FFFFFF;
            font-size: 13.5px;
            font-weight: 600;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            transition: background-color 0.15s ease;
            white-space: nowrap;
        }

        .cdash-btn-pri:hover {
            background-color: #152B47;
        }

        /* Fila de 4 KPIs clicables */
        .cdash-kpi-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 18px;
        }

        .cdash-kpi-card {
            background-color: #FFFFFF;
            border: 1px solid #E5E9EF;
            border-radius: 12px;
            padding: 20px;
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 14px;
            text-decoration: none;
            color: inherit;
            box-shadow: var(--shadow-card);
            transition: transform 0.15s ease, border-color 0.15s ease, box-shadow 0.15s ease;
        }

        .cdash-kpi-card:hover {
            transform: translateY(-2px);
            border-color: #CBD5E1;
            box-shadow: 0 8px 20px rgba(17, 24, 39, 0.06);
        }

        .cdash-kpi-body {
            display: flex;
            flex-direction: column;
            gap: 6px;
            min-width: 0;
        }

        .cdash-kpi-label {
            font-size: 12.5px;
            font-weight: 500;
            color: #697586;
        }

        .cdash-kpi-value {
            font-size: 28px;
            font-weight: 700;
            color: #192D3D;
            line-height: 1.15;
            font-variant-numeric: tabular-nums;
        }

        .cdash-kpi-value.lg {
            font-size: 34px;
        }

        .cdash-kpi-value.status {
            font-size: 22px;
        }

        .cdash-kpi-meta {
            font-size: 12px;
            color: #697586;
            line-height: 1.35;
        }

        .cdash-kpi-icon {
            width: 44px;
            height: 44px;
            border-radius: 10px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }

        .cdash-kpi-icon.green {
            background-color: #ECFDF3;
            color: #167647;
        }

        .cdash-kpi-icon.amber {
            background-color: #FFF4E5;
            color: #B65D12;
        }

        .cdash-kpi-icon.red {
            background-color: #FEF2F2;
            color: #B91C1C;
        }

        /* Sección inferior 2 columnas */
        .cdash-bottom-grid {
            display: grid;
            grid-template-columns: 1.6fr 1fr;
            gap: 20px;
            align-items: start;
        }

        .cdash-card {
            background-color: #FFFFFF;
            border: 1px solid #E5E9EF;
            border-radius: 12px;
            box-shadow: var(--shadow-card);
            overflow: hidden;
        }

        .cdash-card-head {
            padding: 18px 22px;
            border-bottom: 1px solid #EEF2F6;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
        }

        .cdash-card-title {
            font-size: 15.5px;
            font-weight: 700;
            color: #192D3D;
            margin: 0;
        }

        .cdash-link-more {
            font-size: 12.5px;
            font-weight: 600;
            color: #1E3A5F;
            text-decoration: none;
        }

        .cdash-link-more:hover {
            text-decoration: underline;
        }

        .cdash-table {
            width: 100%;
            border-collapse: collapse;
        }

        .cdash-table th {
            padding: 11px 18px;
            text-align: left;
            font-size: 11.5px;
            font-weight: 600;
            color: #697586;
            background-color: #F9FAFB;
            border-bottom: 1px solid #EEF2F6;
            white-space: nowrap;
        }

        .cdash-table td {
            padding: 13px 18px;
            font-size: 13px;
            color: #192D3D;
            border-bottom: 1px solid #F3F4F6;
            vertical-align: middle;
        }

        .cdash-table tbody tr:last-child td {
            border-bottom: none;
        }

        .cdash-ticket-link {
            display: inline-flex;
            align-items: center;
            padding: 6px 11px;
            border-radius: 7px;
            background-color: #EFF4FA;
            color: #1E3A5F;
            font-size: 12px;
            font-weight: 600;
            text-decoration: none;
            white-space: nowrap;
            transition: background-color 0.15s ease;
        }

        .cdash-ticket-link:hover {
            background-color: #DCE8F6;
        }

        .cdash-empty {
            padding: 40px 24px;
            text-align: center;
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 10px;
        }

        .cdash-empty-icon {
            width: 48px;
            height: 48px;
            border-radius: 12px;
            background-color: #EFF4FA;
            color: #1E3A5F;
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }

        /* Columna derecha */
        .cdash-side-col {
            display: flex;
            flex-direction: column;
            gap: 16px;
        }

        .cdash-quick-grid {
            padding: 18px;
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 12px;
        }

        .cdash-quick-item {
            border: 1px solid #E5E9EF;
            border-radius: 10px;
            padding: 14px;
            background-color: #FAFBFD;
            text-decoration: none;
            color: #192D3D;
            display: flex;
            flex-direction: column;
            gap: 8px;
            transition: border-color 0.15s ease, background-color 0.15s ease, transform 0.15s ease;
        }

        .cdash-quick-item:hover {
            border-color: #1E3A5F;
            background-color: #F2F6FB;
            transform: translateY(-1px);
        }

        .cdash-quick-icon {
            width: 34px;
            height: 34px;
            border-radius: 8px;
            background-color: #EFF4FA;
            color: #1E3A5F;
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }

        .cdash-quick-label {
            font-size: 13px;
            font-weight: 600;
            line-height: 1.25;
        }

        /* Información operativa */
        .cdash-info-body {
            padding: 18px 22px;
            display: flex;
            flex-direction: column;
            gap: 14px;
        }

        .cdash-info-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            font-size: 13px;
        }

        .cdash-info-key {
            color: #697586;
            font-weight: 500;
        }

        .cdash-info-val {
            color: #192D3D;
            font-weight: 700;
        }

        .cdash-methods-pills {
            display: flex;
            flex-wrap: wrap;
            gap: 6px;
            margin-top: 4px;
        }

        .cdash-method-chip {
            padding: 4px 10px;
            border-radius: 9999px;
            background-color: #F3F5F8;
            color: #374151;
            font-size: 11.5px;
            font-weight: 600;
        }

        @media (max-width: 1024px) {
            .cdash-bottom-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>

    <div class="cdash-page">
        {{-- Encabezado limpio --}}
        <header class="cdash-header">
            <div>
                <h1 class="cdash-title">Panel Operativo de Caja</h1>
                <p class="cdash-subtitle">Control de turno activo, cobros bimonetarios, emisión de comprobantes y cierre diario.</p>
            </div>
            <div class="cdash-actions">
                <a href="{{ route('caja.arqueo') }}" class="cdash-btn-sec">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M9 5H7a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2h-2"></path>
                        <rect x="9" y="3" width="6" height="4" rx="1"></rect>
                        <path d="M9 14l2 2 4-4"></path>
                    </svg>
                    <span>Ir a Arqueo Diario</span>
                </a>
                <a href="{{ route('caja.cobros') }}" class="cdash-btn-pri">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <rect x="2" y="5" width="20" height="14" rx="2"></rect>
                        <line x1="2" y1="10" x2="22" y2="10"></line>
                    </svg>
                    <span>Procesar Cobros</span>
                </a>
            </div>
        </header>

        @if (! $turnoAbierto)
            <div class="banner-warning">
                <strong>Turno cerrado:</strong> Registra la apertura de tu turno indicando el fondo inicial en BOB y USD para habilitar el Punto de Venta de cobros.
            </div>
        @endif

        @if (! $tasaHoy)
            <div class="banner-warning">
                <strong>Tasa USD diaria pendiente:</strong> Administración aún no ha fijado la tasa USD de hoy ({{ now()->format('d/m/Y') }}). Los pagos en dólares estarán bloqueados hasta su actualización.
            </div>
        @endif

        {{-- Fila de 4 Tarjetas KPI clicables --}}
        <section class="cdash-kpi-grid" aria-label="Indicadores operativos de caja">
            {{-- KPI 1: Estado del turno --}}
            <a href="{{ route('caja.turno') }}" class="cdash-kpi-card">
                <div class="cdash-kpi-body">
                    <span class="cdash-kpi-label">Estado del turno actual</span>
                    @if ($turnoAbierto)
                        <span class="cdash-kpi-value status" style="color: #167647;">Turno #{{ $turnoAbierto->id_sesion }} Abierto</span>
                        <span class="cdash-kpi-meta">Apertura: {{ substr($turnoAbierto->hora_apertura, 0, 5) }} hrs</span>
                    @else
                        <span class="cdash-kpi-value status" style="color: #B65D12;">Turno Cerrado</span>
                        <span class="cdash-kpi-meta">Haz clic para abrir el turno del día</span>
                    @endif
                </div>
                <div class="cdash-kpi-icon {{ $turnoAbierto ? 'green' : 'amber' }}" aria-hidden="true">
                    @if ($turnoAbierto)
                        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect>
                            <path d="M7 11V7a5 5 0 0 1 9.9-1"></path>
                        </svg>
                    @else
                        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect>
                            <path d="M7 11V7a5 5 0 0 1 10 0v4"></path>
                        </svg>
                    @endif
                </div>
            </a>

            {{-- KPI 2: Órdenes pendientes de cobro --}}
            <a href="{{ route('caja.cobros') }}" class="cdash-kpi-card">
                <div class="cdash-kpi-body">
                    <span class="cdash-kpi-label">Órdenes pendientes de cobro</span>
                    <span class="cdash-kpi-value lg">{{ $totalPendientes }}</span>
                    <span class="cdash-kpi-meta">{{ $ordenesPorCobrar }} órdenes · {{ $reparacionesPorCobrar }} reparaciones</span>
                </div>
                <div class="cdash-kpi-icon amber" aria-hidden="true">
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                        <polyline points="14 2 14 8 20 8"></polyline>
                        <line x1="16" y1="13" x2="8" y2="13"></line>
                        <line x1="16" y1="17" x2="8" y2="17"></line>
                    </svg>
                </div>
            </a>

            {{-- KPI 3: Ingresos del turno --}}
            <a href="{{ route('caja.cobros', ['tab' => 'historial']) }}" class="cdash-kpi-card">
                <div class="cdash-kpi-body">
                    <span class="cdash-kpi-label">Ingresos del turno</span>
                    <span class="cdash-kpi-value">Bs. {{ number_format($ingresosTurnoBs, 2, ',', '.') }}</span>
                    <span class="cdash-kpi-meta">
                        Fondo inicial: Bs. {{ number_format($fondoInicialBob, 2, ',', '.') }} / $us {{ number_format($fondoInicialUsd, 2, ',', '.') }}
                    </span>
                </div>
                <div class="cdash-kpi-icon green" aria-hidden="true">
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <rect x="2" y="6" width="20" height="12" rx="2"></rect>
                        <circle cx="12" cy="12" r="2.5"></circle>
                        <path d="M6 12h.01M18 12h.01"></path>
                    </svg>
                </div>
            </a>

            {{-- KPI 4: Reembolsos ejecutados --}}
            <a href="{{ route('caja.arqueo') }}" class="cdash-kpi-card">
                <div class="cdash-kpi-body">
                    <span class="cdash-kpi-label">Reembolsos ejecutados</span>
                    <span class="cdash-kpi-value">Bs. {{ number_format($reembolsosTurnoBs, 2, ',', '.') }}</span>
                    <span class="cdash-kpi-meta">Respaldados con autorización</span>
                </div>
                <div class="cdash-kpi-icon red" aria-hidden="true">
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <polyline points="9 14 4 9 9 4"></polyline>
                        <path d="M20 20v-7a4 4 0 0 0-4-4H4"></path>
                    </svg>
                </div>
            </a>
        </section>

        {{-- Sección inferior en 2 columnas --}}
        <section class="cdash-bottom-grid">
            {{-- Izquierda: Cobros recientes del turno --}}
            <div class="cdash-card">
                <div class="cdash-card-head">
                    <h2 class="cdash-card-title">Cobros recientes del turno</h2>
                    @if ($turnoAbierto)
                        <a href="{{ route('caja.cobros', ['tab' => 'historial']) }}" class="cdash-link-more">
                            Ver historial completo →
                        </a>
                    @endif
                </div>

                @if ($turnoAbierto && $cobrosRecientes->isNotEmpty())
                    <div class="table-responsive">
                        <table class="cdash-table">
                            <thead>
                                <tr>
                                    <th>Orden</th>
                                    <th>Cliente</th>
                                    <th>Método</th>
                                    <th style="text-align: right;">Monto</th>
                                    <th style="text-align: right;">Comprobante</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($cobrosRecientes as $cob)
                                    <tr>
                                        <td>
                                            <div class="code-mono" style="font-weight: 700;">{{ $cob['codigo_orden'] }}</div>
                                            <div style="font-size: 11px; color: #697586;">{{ $cob['hora'] }} hrs</div>
                                        </td>
                                        <td>{{ $cob['cliente_nombre'] }}</td>
                                        <td style="color: #4B5563;">{{ $cob['metodo_pago'] }}</td>
                                        <td style="text-align: right; font-weight: 700; white-space: nowrap; color: {{ $cob['es_reembolso'] ? '#B91C1C' : '#192D3D' }};">
                                            {{ $cob['es_reembolso'] ? '-' : '' }}Bs. {{ number_format($cob['monto_bs'], 2, ',', '.') }}
                                        </td>
                                        <td style="text-align: right;">
                                            <a href="{{ $cob['url_ticket'] }}" target="_blank" rel="noopener" class="cdash-ticket-link">
                                                Ver Ticket
                                            </a>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @else
                    <div class="cdash-empty">
                        <div class="cdash-empty-icon" aria-hidden="true">
                            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M4 2v20l2-1 2 1 2-1 2 1 2-1 2 1 2-1 2 1V2l-2 1-2-1-2 1-2-1-2 1-2-1-2 1-2-1z"></path>
                                <path d="M8 7h8"></path>
                                <path d="M8 11h8"></path>
                                <path d="M8 15h5"></path>
                            </svg>
                        </div>
                        @if ($turnoAbierto)
                            <div style="font-size: 15px; font-weight: 600; color: #192D3D;">Aún no hay cobros registrados en este turno</div>
                            <p class="cdash-subtitle" style="max-width: 360px;">
                                Los últimos 5 cobros emitidos en tu sesión activa aparecerán aquí automáticamente.
                            </p>
                            <a href="{{ route('caja.cobros') }}" class="cdash-btn-pri" style="margin-top: 6px;">
                                Procesar Cobros
                            </a>
                        @else
                            <div style="font-size: 15px; font-weight: 600; color: #192D3D;">Inicia tu turno para comenzar a cobrar</div>
                            <p class="cdash-subtitle" style="max-width: 360px;">
                                Registra el fondo inicial de efectivo en gaveta para habilitar el Punto de Venta y el historial del turno.
                            </p>
                            <a href="{{ route('caja.turno') }}" class="cdash-btn-pri" style="margin-top: 6px;">
                                Abrir Turno
                            </a>
                        @endif
                    </div>
                @endif
            </div>

            {{-- Derecha: 2 tarjetas compactas --}}
            <div class="cdash-side-col">
                {{-- Accesos rápidos --}}
                <div class="cdash-card">
                    <div class="cdash-card-head">
                        <h2 class="cdash-card-title">Accesos rápidos</h2>
                    </div>
                    <div class="cdash-quick-grid">
                        <a href="{{ route('caja.turno') }}" class="cdash-quick-item">
                            <span class="cdash-quick-icon" aria-hidden="true">
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <circle cx="12" cy="12" r="10"></circle>
                                    <polyline points="12 6 12 12 16 14"></polyline>
                                </svg>
                            </span>
                            <span class="cdash-quick-label">Apertura / Turno</span>
                        </a>

                        <a href="{{ route('caja.cobros') }}" class="cdash-quick-item">
                            <span class="cdash-quick-icon" aria-hidden="true">
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <rect x="2" y="5" width="20" height="14" rx="2"></rect>
                                    <line x1="2" y1="10" x2="22" y2="10"></line>
                                </svg>
                            </span>
                            <span class="cdash-quick-label">Órdenes Pendientes</span>
                        </a>

                        <a href="{{ route('caja.cobros', ['tab' => 'historial']) }}" class="cdash-quick-item">
                            <span class="cdash-quick-icon" aria-hidden="true">
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M4 2v20l2-1 2 1 2-1 2 1 2-1 2 1 2-1 2 1V2l-2 1-2-1-2 1-2-1-2 1-2-1-2 1-2-1z"></path>
                                    <line x1="8" y1="8" x2="16" y2="8"></line>
                                    <line x1="8" y1="12" x2="14" y2="12"></line>
                                </svg>
                            </span>
                            <span class="cdash-quick-label">Historial del Turno</span>
                        </a>

                        <a href="{{ route('caja.arqueo') }}" class="cdash-quick-item">
                            <span class="cdash-quick-icon" aria-hidden="true">
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <polyline points="6 9 6 2 18 2 18 9"></polyline>
                                    <path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"></path>
                                    <rect x="6" y="14" width="12" height="8"></rect>
                                </svg>
                            </span>
                            <span class="cdash-quick-label">Arqueo y Cierre</span>
                        </a>
                    </div>
                </div>

                {{-- Información operativa del día --}}
                <div class="cdash-card">
                    <div class="cdash-card-head">
                        <h2 class="cdash-card-title">Información operativa del día</h2>
                    </div>
                    <div class="cdash-info-body">
                        <div class="cdash-info-row">
                            <span class="cdash-info-key">Tasa USD vigente (solo lectura)</span>
                            <span class="cdash-info-val code-mono">
                                {{ $tasaVigente ? 'Bs. ' . number_format($tasaUsdVal, 2, ',', '.') : 'No registrada' }}
                            </span>
                        </div>

                        <div class="cdash-info-row">
                            <span class="cdash-info-key">Estado del turno</span>
                            @if ($turnoAbierto)
                                <span class="badge badge-success">Turno #{{ $turnoAbierto->id_sesion }} Abierto</span>
                            @else
                                <span class="badge badge-warning">Turno Cerrado</span>
                            @endif
                        </div>

                        <div style="border-top: 1px solid #EEF2F6; padding-top: 12px;">
                            <div class="cdash-info-key" style="font-size: 12px; margin-bottom: 6px;">Métodos de pago habilitados</div>
                            <div class="cdash-methods-pills">
                                <span class="cdash-method-chip">Efectivo BOB</span>
                                <span class="cdash-method-chip">Efectivo USD</span>
                                <span class="cdash-method-chip">QR</span>
                                <span class="cdash-method-chip">Transferencia</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>
    </div>
@endsection
