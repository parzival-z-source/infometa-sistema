@extends('layouts.app')

@section('title', 'Tablero de Órdenes — Módulo Técnico | InfoMeta')
@section('breadcrumb-parent', 'Módulo técnico')
@section('breadcrumb-current', 'Tablero de Órdenes')

@section('content')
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

        .tlr-kpi-icon.slate {
            background-color: #F5F7FA;
            color: #637085;
        }

        .tlr-kpi-icon.blue {
            background-color: #EFF5FF;
            color: #2563EB;
        }

        .tlr-kpi-icon.green {
            background-color: #EAF8F0;
            color: #15945C;
        }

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

        .tlr-badge.green {
            background-color: #EAF8F0;
            color: #157448;
        }

        .tlr-badge.gray {
            background-color: #F3F4F6;
            color: #4B5563;
        }

        .tlr-badge.blue {
            background-color: #EFF5FF;
            color: #2563EB;
        }

        .tlr-badge.amber {
            background-color: #FEF9C3;
            color: #854D0E;
        }

        .tlr-badge.red {
            background-color: #FEF2F2;
            color: #B91C1C;
        }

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

        .tlr-state-pill.gray {
            background-color: #F1F5F9;
            color: #475569;
        }

        .tlr-state-pill.blue {
            background-color: #EFF5FF;
            color: #2563EB;
        }

        .tlr-state-pill.green {
            background-color: #EAF8F0;
            color: #157448;
        }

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
            font-size: 13.5px;
            font-weight: 600;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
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
            font-size: 13.5px;
            font-weight: 600;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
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

        /* Modal Detalle de Piezas */
        .tlr-modal-card {
            width: 100%;
            max-width: 560px;
            background-color: #FFFFFF;
            border: 1px solid #E5E7EB;
            border-radius: 16px;
            padding: 24px;
            box-shadow: 0 20px 48px rgba(15, 23, 42, 0.22);
            display: flex;
            flex-direction: column;
            gap: 16px;
            max-height: 90vh;
            overflow-y: auto;
        }

        @media (max-width: 1100px) {
            .tlr-kanban {
                grid-template-columns: 1fr;
            }

            .tlr-col {
                min-height: auto;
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
                                    onclick="abrirModalPiezas(JSON.parse(this.dataset.payload))"
                                >
                                    <span>Ver detalle de piezas</span>
                                </button>

                                <a href="{{ $item['url_show'] }}" class="tlr-btn-outline">
                                    <span>Iniciar Ensamblaje</span>
                                    <span aria-hidden="true">→</span>
                                </a>
                            </article>
                        @else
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

                                <a href="{{ $item['url_show'] }}" class="tlr-btn-outline">
                                    <span>Iniciar Diagnóstico</span>
                                    <span aria-hidden="true">→</span>
                                </a>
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
                                    onclick="abrirModalPiezas(JSON.parse(this.dataset.payload))"
                                >
                                    <span>Ver detalle de piezas</span>
                                </button>

                                <div class="tlr-tech-row">
                                    <span class="tlr-tech-avatar">{{ $item['tecnico_iniciales'] }}</span>
                                    <span>A cargo de: <strong>{{ $item['tecnico_nombre'] }}</strong></span>
                                </div>

                                <a href="{{ $item['url_show'] }}" class="tlr-btn-primary">
                                    <span>Continuar Registro</span>
                                    <span aria-hidden="true">→</span>
                                </a>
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

                            <a href="{{ $item['url_show'] }}" class="tlr-btn-outline">
                                <span>Ver reporte</span>
                                <span aria-hidden="true">→</span>
                            </a>
                        </article>
                    @empty
                        <div class="tlr-col-empty">Aún no hay órdenes listas para entrega.</div>
                    @endforelse
                </div>
            </div>
        </section>
    </div>

    {{-- Modal rápido: Detalle de piezas de orden ORD --}}
    <div id="modalDetallePiezas" class="modal-backdrop" onclick="if (event.target === this) cerrarModalPiezas()">
        <div class="tlr-modal-card" role="dialog" aria-modal="true" aria-labelledby="pzModalTitulo">
            <div style="display: flex; align-items: flex-start; justify-content: space-between; gap: 12px; border-bottom: 1px solid #EEF2F6; padding-bottom: 14px;">
                <div>
                    <div style="display: flex; align-items: center; gap: 8px; flex-wrap: wrap;">
                        <h2 id="pzModalTitulo" style="font-size: 17px; font-weight: 700; color: #172235; margin: 0;">Detalle de Piezas</h2>
                        <span id="pzModalCodigo" class="tlr-badge blue" style="font-family: var(--font-mono);">ORD-000000</span>
                    </div>
                    <p id="pzModalSub" style="font-size: 12.5px; color: #637085; margin: 4px 0 0 0;">—</p>
                </div>
                <button
                    type="button"
                    onclick="cerrarModalPiezas()"
                    aria-label="Cerrar"
                    style="width: 30px; height: 30px; border-radius: 8px; border: none; background: #F3F4F6; color: #374151; font-size: 18px; cursor: pointer;"
                >×</button>
            </div>

            <div id="pzListaContenedor" style="display: flex; flex-direction: column; gap: 8px;"></div>

            <div style="display: flex; align-items: center; justify-content: flex-end; gap: 10px; border-top: 1px solid #EEF2F6; padding-top: 14px;">
                <button type="button" class="btn btn-secondary" onclick="cerrarModalPiezas()">Cerrar</button>
                <a id="pzBtnAbrirOrden" href="#" class="btn btn-primary" style="background: #2563EB; border-color: #2563EB;">Ir a la orden →</a>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
<script>
    function abrirModalPiezas(data) {
        document.getElementById('pzModalCodigo').textContent = data.codigo;
        document.getElementById('pzModalSub').textContent =
            'Cliente: ' + data.cliente + ' · ' + data.total_unidades + ' unidades · ' + data.estado_tecnico;
        document.getElementById('pzBtnAbrirOrden').href = data.url_show;

        const cont = document.getElementById('pzListaContenedor');
        cont.innerHTML = '';

        (data.piezas || []).forEach(function (pz) {
            const row = document.createElement('div');
            row.style.cssText = 'border: 1px solid #E5E9EF; border-radius: 10px; padding: 12px 14px; background: #FAFBFD; display: flex; justify-content: space-between; align-items: flex-start; gap: 12px;';

            const left = document.createElement('div');
            left.style.minWidth = '0';

            const name = document.createElement('div');
            name.style.cssText = 'font-size: 13.5px; font-weight: 600; color: #172235;';
            name.textContent = pz.cantidad + 'x ' + pz.nombre;

            const meta = document.createElement('div');
            meta.style.cssText = 'font-size: 11.5px; color: #637085; margin-top: 2px;';
            meta.textContent = pz.categoria + ' · ' + pz.sku;

            left.appendChild(name);
            left.appendChild(meta);

            if (pz.series && pz.series.length > 0) {
                const sn = document.createElement('div');
                sn.style.cssText = 'font-size: 11px; color: #157448; font-weight: 600; margin-top: 4px; font-family: var(--font-mono);';
                sn.textContent = 'S/N: ' + pz.series.join(', ');
                left.appendChild(sn);
            }

            const badge = document.createElement('span');
            badge.className = 'tlr-badge ' + (pz.requiere_serie ? 'blue' : 'gray');
            badge.textContent = pz.requiere_serie
                ? ('Serializado (' + (pz.series ? pz.series.length : 0) + '/' + pz.cantidad + ')')
                : 'Estándar';

            row.appendChild(left);
            row.appendChild(badge);
            cont.appendChild(row);
        });

        document.getElementById('modalDetallePiezas').classList.add('open');
    }

    function cerrarModalPiezas() {
        document.getElementById('modalDetallePiezas').classList.remove('open');
    }

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') cerrarModalPiezas();
    });
</script>
@endpush
