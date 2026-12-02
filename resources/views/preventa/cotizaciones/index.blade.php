@extends('layouts.app')

@section('title', 'Historial de Cotizaciones y Proformas — InfoMeta')
@section('breadcrumb-parent', 'Ventas')
@section('breadcrumb-current', 'Cotizaciones')

@section('content')
    @php
        $mesesCortoEs = ['ene', 'feb', 'mar', 'abr', 'may', 'jun', 'jul', 'ago', 'sep', 'oct', 'nov', 'dic'];
        $estadoActual = request('estado', '');
    @endphp

    <style>
        .cot-page {
            display: flex;
            flex-direction: column;
            gap: 20px;
        }

        /* Encabezado */
        .cot-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
            flex-wrap: wrap;
        }

        .cot-title {
            font-size: 28px;
            font-weight: 700;
            color: #182230;
            line-height: 1.2;
            letter-spacing: -0.02em;
        }

        .cot-subtitle {
            font-size: 14px;
            color: #667085;
            margin-top: 4px;
        }

        .btn-nueva-cot {
            height: 44px;
            padding: 0 18px;
            border-radius: 8px;
            background-color: #2563EB;
            color: #FFFFFF;
            font-size: 14px;
            font-weight: 600;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            transition: background-color 0.15s ease;
            white-space: nowrap;
        }

        .btn-nueva-cot:hover {
            background-color: #1D4ED8;
        }

        /* Fila de 2 Tarjetas KPI */
        .cot-kpi-row {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(min(100%, 300px), 360px));
            gap: 18px;
        }

        .cot-kpi-card {
            background-color: #FFFFFF;
            border: 1px solid #E5E9F0;
            border-radius: 12px;
            min-height: 115px;
            padding: 20px 24px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
            box-shadow: var(--shadow-card);
        }

        .cot-kpi-title {
            font-size: 13px;
            font-weight: 700;
            color: #667085;
            line-height: 1.3;
        }

        .cot-kpi-sub {
            font-size: 11px;
            color: #667085;
            margin-top: 4px;
        }

        .cot-kpi-right {
            display: flex;
            align-items: center;
            gap: 14px;
            flex-shrink: 0;
        }

        .cot-kpi-num {
            font-size: 40px;
            font-weight: 600;
            color: #182230;
            line-height: 1;
            letter-spacing: -0.02em;
        }

        .cot-kpi-icon {
            width: 44px;
            height: 44px;
            border-radius: 10px;
            background-color: #EFF5FF;
            color: #2563EB;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }

        /* Tarjeta de Tabla */
        .cot-table-card {
            background-color: #FFFFFF;
            border: 1px solid #E5E9F0;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: var(--shadow-card);
        }

        .cot-card-header {
            padding: 20px 24px;
            border-bottom: 1px solid #E5E9F0;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 14px;
            flex-wrap: wrap;
        }

        .cot-card-title {
            font-size: 16px;
            font-weight: 600;
            color: #182230;
        }

        .cot-filters-form {
            display: flex;
            align-items: center;
            gap: 10px;
            flex-wrap: wrap;
        }

        .cot-filter-input {
            height: 38px;
            padding: 0 12px;
            border: 1px solid #E5E9F0;
            border-radius: 8px;
            background-color: #FFFFFF;
            color: #182230;
            font-family: var(--font-sans);
            font-size: 13px;
            outline: none;
            transition: border-color 0.15s ease;
        }

        .cot-filter-input:focus {
            border-color: #2563EB;
        }

        .cot-history-link {
            height: 38px;
            padding: 0 12px;
            border-radius: 8px;
            border: 1px solid #E5E9F0;
            background-color: #F9FAFB;
            color: #475467;
            font-size: 12.5px;
            font-weight: 500;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            transition: background-color 0.15s ease, color 0.15s ease;
        }

        .cot-history-link:hover {
            background-color: #F2F4F7;
            color: #182230;
        }

        /* Tabla */
        .cot-table {
            width: 100%;
            border-collapse: collapse;
        }

        .cot-table thead tr {
            background-color: #F9FAFB;
            border-bottom: 1px solid #E5E9F0;
        }

        .cot-table th {
            padding: 12px 20px;
            text-align: left;
            font-size: 12px;
            font-weight: 600;
            color: #667085;
            white-space: nowrap;
        }

        .cot-table td {
            padding: 14px 20px;
            border-bottom: 1px solid #EEF2F6;
            vertical-align: middle;
        }

        .cot-table tbody tr:last-child td {
            border-bottom: none;
        }

        .cot-table tbody tr:hover {
            background-color: #FAFBFD;
        }

        .cot-code {
            font-family: var(--font-mono);
            font-size: 13px;
            font-weight: 600;
            color: #2563EB;
            text-decoration: none;
        }

        .cot-code:hover {
            text-decoration: underline;
        }

        .cot-ord-sub {
            font-size: 11px;
            color: #667085;
            margin-top: 3px;
        }

        .cot-ord-sub a {
            color: #667085;
            font-family: var(--font-mono);
            font-weight: 600;
            text-decoration: none;
        }

        .cot-ord-sub a:hover {
            color: #2563EB;
            text-decoration: underline;
        }

        .cot-date-cell {
            font-size: 13px;
            color: #475467;
            white-space: nowrap;
        }

        .cot-client-cell {
            font-size: 13.5px;
            font-weight: 500;
            color: #182230;
        }

        .cot-total-bs {
            font-size: 13px;
            font-weight: 600;
            color: #182230;
            white-space: nowrap;
        }

        .cot-total-usd {
            font-size: 11px;
            color: #667085;
            margin-top: 2px;
            white-space: nowrap;
        }

        /* Píldora de estado */
        .cot-status-pill {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 4px 11px;
            border-radius: 99px;
            font-size: 12px;
            font-weight: 600;
            white-space: nowrap;
        }

        .cot-status-dot {
            width: 6px;
            height: 6px;
            border-radius: 99px;
            flex-shrink: 0;
        }

        .cot-status-confirmada {
            background-color: #ECFDF3;
            color: #15803D;
        }

        .cot-status-confirmada .cot-status-dot {
            background-color: #15803D;
        }

        .cot-status-borrador {
            background-color: #F3F4F6;
            color: #4B5563;
        }

        .cot-status-borrador .cot-status-dot {
            background-color: #667085;
        }

        .cot-status-anulada {
            background-color: #FEF2F2;
            color: #B91C1C;
        }

        .cot-status-anulada .cot-status-dot {
            background-color: #B91C1C;
        }

        /* Botones de acción cuadrados 34x34 */
        .cot-actions {
            display: inline-flex;
            align-items: center;
            justify-content: flex-end;
            gap: 6px;
            white-space: nowrap;
        }

        .cot-icon-btn {
            width: 34px;
            height: 34px;
            border-radius: 8px;
            border: 1px solid #E5E9F0;
            background-color: #FFFFFF;
            color: #667085;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            text-decoration: none;
            transition: background-color 0.15s ease, color 0.15s ease, border-color 0.15s ease;
        }

        .cot-icon-btn:hover {
            background-color: #F9FAFB;
            border-color: #CBD5E1;
            color: #182230;
        }

        .cot-icon-btn.danger:hover {
            background-color: #FEF2F2;
            border-color: #FECACA;
            color: #B91C1C;
        }

        /* Pie de tabla */
        .cot-card-footer {
            padding: 16px 24px;
            border-top: 1px solid #E5E9F0;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            flex-wrap: wrap;
        }

        .cot-showing {
            font-size: 12px;
            color: #667085;
        }

        .cot-pagination {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            flex-wrap: wrap;
        }

        .cot-page-btn {
            min-width: 30px;
            height: 30px;
            padding: 0 8px;
            border-radius: 6px;
            border: 1px solid #E5E9F0;
            background-color: #FFFFFF;
            color: #475467;
            font-size: 12.5px;
            font-weight: 500;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            transition: background-color 0.15s ease, color 0.15s ease;
        }

        .cot-page-btn:hover:not(.disabled):not(.active) {
            background-color: #F9FAFB;
            color: #182230;
        }

        .cot-page-btn.active {
            background-color: #182230;
            border-color: #182230;
            color: #FFFFFF;
            font-weight: 600;
        }

        .cot-page-btn.disabled {
            opacity: 0.45;
            pointer-events: none;
        }

        /* Nota informativa inferior */
        .cot-footnote {
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 12px;
            color: #667085;
            line-height: 1.45;
        }

        .cot-footnote svg {
            flex-shrink: 0;
        }
    </style>

    <div class="cot-page">
        <!-- Encabezado -->
        <div class="cot-header">
            <div>
                <h1 class="cot-title">Historial de Cotizaciones y Proformas</h1>
                <p class="cot-subtitle">Consulta y gestiona tus propuestas comerciales en un solo lugar.</p>
            </div>
            <a href="{{ route('preventa.cotizaciones.create') }}" class="btn-nueva-cot">
                + Nueva Cotización
            </a>
        </div>

        <!-- Fila de 2 Tarjetas KPI -->
        <section class="cot-kpi-row">
            <div class="cot-kpi-card">
                <div>
                    <div class="cot-kpi-title">Proformas del mes</div>
                    <div class="cot-kpi-sub">Emitidas en {{ $etiquetaMesKpi }}</div>
                </div>
                <div class="cot-kpi-right">
                    <span class="cot-kpi-num">{{ $proformasDelMes }}</span>
                    <div class="cot-kpi-icon" aria-hidden="true">
                        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                            <polyline points="14 2 14 8 20 8"></polyline>
                            <line x1="16" y1="13" x2="8" y2="13"></line>
                            <line x1="16" y1="17" x2="8" y2="17"></line>
                        </svg>
                    </div>
                </div>
            </div>

            <div class="cot-kpi-card">
                <div>
                    <div class="cot-kpi-title">Cotizaciones confirmadas</div>
                    <div class="cot-kpi-sub">Convertidas a órdenes ORD</div>
                </div>
                <div class="cot-kpi-right">
                    <span class="cot-kpi-num">{{ $confirmadasDelMes }}</span>
                    <div class="cot-kpi-icon" aria-hidden="true">
                        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path>
                            <polyline points="22 4 12 14.01 9 11.01"></polyline>
                        </svg>
                    </div>
                </div>
            </div>
        </section>

        <!-- Tarjeta de Tabla -->
        <section class="cot-table-card">
            <div class="cot-card-header">
                <h2 class="cot-card-title">Cotizaciones recientes</h2>

                <form id="formFiltrosCot" method="GET" action="{{ route('preventa.cotizaciones') }}" class="cot-filters-form">
                    <select name="estado" class="cot-filter-input" onchange="this.form.submit()" aria-label="Filtrar por estado">
                        <option value="">Todos los estados</option>
                        <option value="Borrador" @selected($estadoActual === 'Borrador')>Borrador</option>
                        <option value="Confirmada" @selected($estadoActual === 'Confirmada')>Confirmada</option>
                        <option value="Anulada" @selected($estadoActual === 'Anulada')>Anulada</option>
                    </select>

                    <input
                        type="month"
                        name="mes"
                        value="{{ $viendoTodoHistorial ? '' : $mesSeleccionado }}"
                        class="cot-filter-input"
                        onchange="this.form.submit()"
                        aria-label="Filtrar por mes"
                    />

                    @if ($viendoTodoHistorial)
                        <a href="{{ route('preventa.cotizaciones', array_filter(['estado' => $estadoActual])) }}" class="cot-history-link">
                            Mes actual
                        </a>
                    @else
                        <a href="{{ route('preventa.cotizaciones', array_filter(['mes' => '', 'estado' => $estadoActual], fn ($v) => $v !== null)) }}" class="cot-history-link">
                            Todo el historial
                        </a>
                    @endif
                </form>
            </div>

            <div class="table-responsive">
                <table class="cot-table">
                    <thead>
                        <tr>
                            <th>Nro. Cotización</th>
                            <th>Fecha</th>
                            <th>Cliente</th>
                            <th>Total Cotizado</th>
                            <th>Estado</th>
                            <th style="text-align: right;">Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($cotizaciones as $cot)
                            @php
                                $orden = $cot->ordenMaestra;
                                $fh = $cot->fecha_hora;
                                if ($fh->isToday()) {
                                    $fechaAmigable = 'Hoy, ' . $fh->format('H:i');
                                } elseif ($fh->isYesterday()) {
                                    $fechaAmigable = 'Ayer, ' . $fh->format('H:i');
                                } else {
                                    $fechaAmigable = $fh->format('d') . ' ' . $mesesCortoEs[(int) $fh->format('n') - 1] . ' ' . $fh->format('Y, H:i');
                                }
                            @endphp
                            <tr>
                                <td>
                                    <a href="{{ route('preventa.cotizaciones.show', $cot->codigo_cot) }}" class="cot-code">
                                        {{ $cot->codigo_cot }}
                                    </a>
                                    @if ($orden)
                                        <div class="cot-ord-sub">
                                            Asociada a:
                                            <a href="{{ route('preventa.ordenes', ['buscar' => $orden->codigo_ord]) }}">
                                                {{ $orden->codigo_ord }}
                                            </a>
                                        </div>
                                    @endif
                                </td>

                                <td class="cot-date-cell">{{ $fechaAmigable }}</td>

                                <td class="cot-client-cell">{{ $cot->cliente?->nombre_razon_social }}</td>

                                <td>
                                    <div class="cot-total-bs">Bs. {{ number_format((float) $cot->total_bs_ref, 2, ',', '.') }}</div>
                                    <div class="cot-total-usd">$us {{ number_format((float) $cot->total_usd, 2, ',', '.') }}</div>
                                </td>

                                <td>
                                    @if ($cot->estado === 'Confirmada')
                                        <span class="cot-status-pill cot-status-confirmada">
                                            <span class="cot-status-dot"></span>
                                            <span>Confirmada</span>
                                        </span>
                                    @elseif ($cot->estado === 'Anulada')
                                        <span class="cot-status-pill cot-status-anulada">
                                            <span class="cot-status-dot"></span>
                                            <span>Anulada</span>
                                        </span>
                                    @else
                                        <span class="cot-status-pill cot-status-borrador">
                                            <span class="cot-status-dot"></span>
                                            <span>Borrador</span>
                                        </span>
                                    @endif
                                </td>

                                <td style="text-align: right;">
                                    <div class="cot-actions">
                                        <!-- Ver proforma -->
                                        <a
                                            href="{{ route('preventa.cotizaciones.show', $cot->codigo_cot) }}"
                                            class="cot-icon-btn"
                                            title="Ver proforma"
                                            aria-label="Ver proforma {{ $cot->codigo_cot }}"
                                        >
                                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                                                <circle cx="12" cy="12" r="3"></circle>
                                            </svg>
                                        </a>

                                        @if ($cot->estado === 'Borrador')
                                            <!-- Editar borrador -->
                                            <a
                                                href="{{ route('preventa.cotizaciones.edit', $cot->codigo_cot) }}"
                                                class="cot-icon-btn"
                                                title="Editar borrador"
                                                aria-label="Editar borrador {{ $cot->codigo_cot }}"
                                            >
                                                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                    <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path>
                                                    <path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path>
                                                </svg>
                                            </a>

                                            <!-- Anular borrador -->
                                            <form
                                                method="POST"
                                                action="{{ route('preventa.cotizaciones.anular', $cot->codigo_cot) }}"
                                                style="display: inline;"
                                                data-codigo="{{ $cot->codigo_cot }}"
                                                onsubmit="return abrirModalAnularCotizacion(event, this)"
                                            >
                                                @csrf
                                                @method('PATCH')
                                                <button
                                                    type="submit"
                                                    class="cot-icon-btn danger"
                                                    title="Anular borrador"
                                                    aria-label="Anular borrador {{ $cot->codigo_cot }}"
                                                >
                                                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                        <polyline points="3 6 5 6 21 6"></polyline>
                                                        <path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"></path>
                                                        <path d="M10 11v6"></path>
                                                        <path d="M14 11v6"></path>
                                                        <path d="M9 6V4a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v2"></path>
                                                    </svg>
                                                </button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" style="text-align: center; padding: 36px 20px; color: #667085;">
                                    No existen cotizaciones registradas para los filtros seleccionados.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <!-- Pie de tabla -->
            <div class="cot-card-footer">
                <span class="cot-showing">
                    Mostrando {{ $cotizaciones->firstItem() ?? 0 }}–{{ $cotizaciones->lastItem() ?? 0 }} de {{ $cotizaciones->total() }} registros
                </span>

                @if ($cotizaciones->hasPages())
                    <nav class="cot-pagination" aria-label="Paginación de cotizaciones">
                        <a
                            href="{{ $cotizaciones->previousPageUrl() ?? '#' }}"
                            class="cot-page-btn {{ $cotizaciones->onFirstPage() ? 'disabled' : '' }}"
                            aria-label="Anterior"
                        >
                            ‹
                        </a>

                        @for ($page = 1; $page <= $cotizaciones->lastPage(); $page++)
                            <a
                                href="{{ $cotizaciones->url($page) }}"
                                class="cot-page-btn {{ $page === $cotizaciones->currentPage() ? 'active' : '' }}"
                            >
                                {{ $page }}
                            </a>
                        @endfor

                        <a
                            href="{{ $cotizaciones->nextPageUrl() ?? '#' }}"
                            class="cot-page-btn {{ $cotizaciones->hasMorePages() ? '' : 'disabled' }}"
                            aria-label="Siguiente"
                        >
                            ›
                        </a>
                    </nav>
                @endif
            </div>
        </section>

        <!-- Nota informativa inferior -->
        <div class="cot-footnote">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="#667085" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <circle cx="12" cy="12" r="10"></circle>
                <line x1="12" y1="16" x2="12" y2="12"></line>
                <line x1="12" y1="8" x2="12.01" y2="8"></line>
            </svg>
            <span>Todos los importes están expresados en bolivianos (Bs.). Los montos en USD son referenciales según el tipo de cambio de la fecha de emisión.</span>
        </div>
    </div>

    @if (session('orden_confirmada'))
        @php
            $ordConf = session('orden_confirmada');
            $esEnsConf = ($ordConf['tipo_orden'] ?? '') === 'Ensamblaje';
        @endphp
        <div id="modalOrdenEnviadaCaja" class="modal-backdrop open" onclick="if (event.target === this) this.classList.remove('open')">
            <div style="background: #FFFFFF; border-radius: 20px; padding: 40px; width: 100%; max-width: 600px; text-align: center; box-shadow: 0 24px 60px rgba(15, 23, 42, 0.24);">
                <div style="width: 78px; height: 78px; border-radius: 9999px; background-color: #EAF8F0; display: inline-flex; align-items: center; justify-content: center; margin-bottom: 20px;">
                    <div style="width: 52px; height: 52px; border-radius: 9999px; background-color: #16A36A; color: #FFFFFF; display: inline-flex; align-items: center; justify-content: center;">
                        <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <polyline points="20 6 9 17 4 12"></polyline>
                        </svg>
                    </div>
                </div>

                <h2 style="font-size: 30px; font-weight: 700; color: #182230; line-height: 1.2; margin-bottom: 12px;">
                    ¡Orden Enviada a Caja!
                </h2>

                <p style="font-size: 14.5px; color: #475467; line-height: 1.55; margin-bottom: 18px;">
                    Se generó la Orden Maestra <strong class="code-mono" style="color: #2563EB;">{{ $ordConf['codigo_ord'] }}</strong>
                    a partir de la proforma <strong class="code-mono" style="color: #182230;">{{ $ordConf['codigo_cot'] }}</strong>.
                </p>

                <div style="background-color: #F9FAFB; border: 1px solid #E5E9F0; border-radius: 12px; padding: 14px 18px; margin-bottom: 24px; font-size: 13px; color: #475467; line-height: 1.5;">
                    <div>
                        Estado financiero: <strong style="color: #B45309;">Pendiente de Cobro</strong>
                    </div>
                    <div style="margin-top: 6px;">
                        @if ($esEnsConf)
                            Las piezas quedaron reservadas temporalmente. La orden pasará al <strong>Taller de Ensamblaje</strong> cuando Caja confirme el pago total o anticipo.
                        @else
                            Las piezas quedaron reservadas temporalmente. Al liquidar el pago total en <strong>Caja</strong>, quedará habilitada para entrega directa en mostrador.
                        @endif
                    </div>
                </div>

                <div style="display: flex; align-items: center; justify-content: center; gap: 12px; flex-wrap: wrap;">
                    <button
                        type="button"
                        class="btn"
                        style="background-color: #F2F4F7; color: #182230; border: none; height: 44px; padding: 0 20px; border-radius: 8px; font-weight: 600;"
                        onclick="document.getElementById('modalOrdenEnviadaCaja').classList.remove('open')"
                    >
                        Volver a Cotizaciones
                    </button>
                    <a
                        href="{{ route('preventa.cotizaciones.show', [$ordConf['codigo_cot'], 'print' => 1]) }}"
                        class="btn"
                        style="background-color: #2563EB; color: #FFFFFF; border: none; height: 44px; padding: 0 20px; border-radius: 8px; font-weight: 600;"
                    >
                        Imprimir Proforma (PDF)
                    </a>
                </div>
            </div>
        </div>
    @endif

    {{-- Modal propio de confirmación: Anular borrador de cotización --}}
    <div id="modalConfirmarAnularCot" class="modal-backdrop" onclick="if (event.target === this) cerrarModalAnularCotizacion()" role="dialog" aria-modal="true" aria-labelledby="tituloAnularCot">
        <div style="width: 100%; max-width: 440px; background: #FFFFFF; border: 1px solid #E2E8F0; border-radius: 16px; padding: 24px; box-shadow: 0 20px 50px rgba(15, 23, 42, 0.2); display: flex; flex-direction: column; gap: 16px;">
            <div style="display: flex; align-items: flex-start; justify-content: space-between; gap: 12px;">
                <div style="display: flex; align-items: flex-start; gap: 12px;">
                    <span style="width: 40px; height: 40px; border-radius: 11px; background: #FEF2F2; border: 1px solid #FECACA; color: #DC2626; display: inline-flex; align-items: center; justify-content: center; flex-shrink: 0; font-size: 18px; font-weight: 700;">!</span>
                    <div>
                        <h2 id="tituloAnularCot" style="margin: 0; font-size: 16.5px; font-weight: 700; color: #0F172A;">¿Anular borrador de cotización?</h2>
                        <p id="textoAnularCot" style="margin: 4px 0 0 0; font-size: 12.5px; color: #64748B; line-height: 1.45;">
                            Esta acción marcará el borrador como anulado.
                        </p>
                    </div>
                </div>
                <button type="button" class="modal-close" onclick="cerrarModalAnularCotizacion()" aria-label="Cerrar">×</button>
            </div>
            <div style="display: flex; justify-content: flex-end; gap: 10px; border-top: 1px solid #EEF2F6; padding-top: 14px;">
                <button type="button" class="btn btn-secondary" onclick="cerrarModalAnularCotizacion()">Cancelar</button>
                <button type="button" onclick="confirmarAnularCotizacion()" style="height: 38px; padding: 0 16px; border-radius: 8px; border: none; background: #DC2626; color: #FFFFFF; font-family: inherit; font-size: 13px; font-weight: 600; cursor: pointer;">
                    Confirmar Anulación
                </button>
            </div>
        </div>
    </div>

    <script>
        (function () {
            let formAnularPendiente = null;

            window.abrirModalAnularCotizacion = function (ev, form) {
                ev.preventDefault();
                formAnularPendiente = form;
                const cod = form.dataset.codigo || '';
                const txt = document.getElementById('textoAnularCot');
                if (txt) {
                    txt.innerHTML = 'Se anulará el borrador <strong class="code-mono">' + cod + '</strong>. Podrás consultarlo en el historial como anulado.';
                }
                document.getElementById('modalConfirmarAnularCot')?.classList.add('open');
                return false;
            };

            window.cerrarModalAnularCotizacion = function () {
                formAnularPendiente = null;
                document.getElementById('modalConfirmarAnularCot')?.classList.remove('open');
            };

            window.confirmarAnularCotizacion = function () {
                if (formAnularPendiente) {
                    formAnularPendiente.submit();
                }
            };

            document.addEventListener('keydown', function (ev) {
                if (ev.key === 'Escape') {
                    window.cerrarModalAnularCotizacion();
                }
            });
        })();
    </script>
@endsection
