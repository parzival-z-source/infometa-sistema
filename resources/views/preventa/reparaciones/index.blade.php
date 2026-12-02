@extends('layouts.app')

@section('title', 'Recepción de Servicio Técnico — InfoMeta')
@section('breadcrumb-parent', 'Ventas')
@section('breadcrumb-current', 'Recepción de Servicio Técnico')

@section('content')
    <style>
        .rep-list-page {
            display: flex;
            flex-direction: column;
            gap: 20px;
        }

        .rep-list-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
            flex-wrap: wrap;
        }

        .rep-list-title {
            font-size: 28px;
            font-weight: 700;
            color: #172333;
            line-height: 1.2;
            letter-spacing: -0.02em;
        }

        .rep-list-sub {
            font-size: 13.5px;
            color: #697586;
            margin-top: 4px;
        }

        .rep-btn-new {
            height: 42px;
            padding: 0 18px;
            border-radius: 8px;
            background-color: #2563EB;
            color: #FFFFFF;
            font-family: var(--font-sans);
            font-size: 13.5px;
            font-weight: 600;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            transition: background-color 0.15s ease;
            white-space: nowrap;
        }

        .rep-btn-new:hover {
            background-color: #1D4ED8;
        }

        /* 3 KPIs compactos */
        .rep-kpi-grid {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 18px;
        }

        .rep-kpi-card {
            background-color: #FFFFFF;
            border: 1px solid #E5E9EF;
            border-radius: 11px;
            padding: 18px 20px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 14px;
            box-shadow: var(--shadow-card);
        }

        .rep-kpi-title {
            font-size: 13px;
            font-weight: 600;
            color: #172333;
        }

        .rep-kpi-sub {
            font-size: 11.5px;
            color: #697586;
            margin-top: 3px;
        }

        .rep-kpi-right {
            display: flex;
            align-items: center;
            gap: 12px;
            flex-shrink: 0;
        }

        .rep-kpi-num {
            font-size: 36px;
            font-weight: 700;
            color: #172333;
            line-height: 1;
        }

        .rep-kpi-icon {
            width: 42px;
            height: 42px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }

        .rep-pagination-bar {
            padding: 14px 20px;
            border-top: 1px solid #E5E9EF;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            flex-wrap: wrap;
        }

        @media (max-width: 960px) {
            .rep-kpi-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>

    <div class="rep-list-page">
        <!-- Encabezado -->
        <div class="rep-list-header">
            <div>
                <h1 class="rep-list-title">Recepción de Servicio Técnico</h1>
                <p class="rep-list-sub">Consulta las órdenes ingresadas a Taller y registra nuevos equipos para diagnóstico.</p>
            </div>
            <a href="{{ route('preventa.reparaciones.create') }}" class="rep-btn-new">
                + Registrar Nueva Recepción
            </a>
        </div>

        <!-- 3 Tarjetas KPI compactas -->
        <section class="rep-kpi-grid">
            <div class="rep-kpi-card">
                <div>
                    <div class="rep-kpi-title">Total recepciones</div>
                    <div class="rep-kpi-sub">Órdenes REP registradas</div>
                </div>
                <div class="rep-kpi-right">
                    <span class="rep-kpi-num">{{ $totalRecepciones }}</span>
                    <div class="rep-kpi-icon" style="background: #EDF3FF; color: #2563EB;" aria-hidden="true">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.77-3.77a6 6 0 0 1-7.94 7.94l-6.91 6.91a2.12 2.12 0 0 1-3-3l6.91-6.91a6 6 0 0 1 7.94-7.94l-3.76 3.76z"></path>
                        </svg>
                    </div>
                </div>
            </div>

            <div class="rep-kpi-card">
                <div>
                    <div class="rep-kpi-title">Pendientes de diagnóstico / En taller</div>
                    <div class="rep-kpi-sub">Equipos en evaluación o reparación</div>
                </div>
                <div class="rep-kpi-right">
                    <span class="rep-kpi-num">{{ $enTallerCount }}</span>
                    <div class="rep-kpi-icon" style="background: #FFF4E5; color: #96651D;" aria-hidden="true">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <circle cx="12" cy="12" r="10"></circle>
                            <polyline points="12 6 12 12 16 14"></polyline>
                        </svg>
                    </div>
                </div>
            </div>

            <div class="rep-kpi-card">
                <div>
                    <div class="rep-kpi-title">Listas para entrega</div>
                    <div class="rep-kpi-sub">Disponibles para retiro en mostrador</div>
                </div>
                <div class="rep-kpi-right">
                    <span class="rep-kpi-num">{{ $listasEntregaCount }}</span>
                    <div class="rep-kpi-icon" style="background: #E8F6EF; color: #25815F;" aria-hidden="true">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                            <polyline points="20 6 9 17 4 12"></polyline>
                        </svg>
                    </div>
                </div>
            </div>
        </section>

        <!-- Tarjeta de tabla: Recepciones recientes (REP) -->
        <section class="card">
            <form method="GET" action="{{ route('preventa.reparaciones') }}" class="toolbar">
                <div>
                    <div style="font-size: 15px; font-weight: 600; color: #172333;">Recepciones recientes (REP)</div>
                    <div style="font-size: 12px; color: #697586;">Consulta órdenes ingresadas a Taller y reimprime su comprobante.</div>
                </div>
                <div class="toolbar-filters">
                    <input
                        type="text"
                        name="buscar"
                        value="{{ request('buscar') }}"
                        class="input-control"
                        style="width: 260px;"
                        placeholder="Buscar REP, cliente o equipo..."
                        autocomplete="off"
                    />
                    <select name="estado_tecnico" class="input-control" onchange="this.form.submit()">
                        <option value="">Estado Técnico: Todos</option>
                        @foreach ([
                            'Pendiente de Diagnóstico',
                            'En Diagnóstico',
                            'Pendiente de Autorización',
                            'En Reparación',
                            'Control de Calidad',
                            'Lista para Entrega',
                            'Preparada para Devolución',
                            'Derivada a RMA',
                        ] as $est)
                            <option value="{{ $est }}" @selected(request('estado_tecnico') === $est)>{{ $est }}</option>
                        @endforeach
                    </select>
                    <button type="submit" class="btn btn-secondary btn-sm">Filtrar</button>
                    @if (request()->hasAny(['buscar', 'estado_tecnico']))
                        <a href="{{ route('preventa.reparaciones') }}" class="btn btn-secondary btn-sm">Limpiar</a>
                    @endif
                </div>
            </form>

            <div class="table-responsive">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Código REP</th>
                            <th>Fecha</th>
                            <th>Cliente</th>
                            <th>Equipo / Falla</th>
                            <th>Est. Financiero</th>
                            <th>Est. Técnico</th>
                            <th>Est. Entrega</th>
                            <th style="text-align: right;">Comprobante</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($reparaciones as $rep)
                            <tr>
                                <td><span class="code-mono" style="color: #2563EB; font-weight: 700;">{{ $rep->codigo_rep }}</span></td>
                                <td><span class="code-mono" style="font-size: 12px;">{{ $rep->fecha_ingreso->format('d/m/Y H:i') }}</span></td>
                                <td>
                                    <span class="cell-main">{{ $rep->cliente?->nombre_razon_social }}</span>
                                    <span class="cell-sub">CI/NIT: {{ $rep->cliente?->ci_nit }}</span>
                                </td>
                                <td style="max-width: 290px;">
                                    <span class="cell-main">{{ $rep->equipo_descripcion }}</span>
                                    <span class="cell-sub">{{ \Illuminate\Support\Str::limit($rep->falla_reportada, 65) }}</span>
                                </td>
                                <td>
                                    <span class="badge {{ in_array($rep->estado_financiero, ['Pagada', 'Sin Cargo'], true) ? 'badge-success' : 'badge-warning' }}">
                                        {{ $rep->estado_financiero }}
                                    </span>
                                </td>
                                <td>
                                    <span class="badge {{ $rep->estado_tecnico === 'Lista para Entrega' ? 'badge-success' : ($rep->estado_tecnico === 'Pendiente de Autorización' ? 'badge-warning' : 'badge-info') }}">
                                        {{ $rep->estado_tecnico }}
                                    </span>
                                </td>
                                <td>
                                    <span class="badge {{ $rep->estado_entrega === 'Pendiente' ? 'badge-neutral' : 'badge-success' }}">
                                        {{ $rep->estado_entrega }}
                                    </span>
                                </td>
                                <td style="text-align: right;">
                                    <a href="{{ route('preventa.reparaciones.comprobante', $rep->codigo_rep) }}" class="btn btn-secondary btn-sm">
                                        Comprobante
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" style="text-align: center; padding: 32px; color: var(--text-muted);">
                                    No existen órdenes de reparación registradas con los filtros seleccionados.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="rep-pagination-bar">
                <span style="font-size: 12.5px; color: #697586;">
                    Mostrando {{ $reparaciones->firstItem() ?? 0 }}–{{ $reparaciones->lastItem() ?? 0 }} de {{ $reparaciones->total() }} recepciones
                </span>

                @if ($reparaciones->hasPages())
                    <div style="display: inline-flex; gap: 6px; flex-wrap: wrap;">
                        @for ($p = 1; $p <= $reparaciones->lastPage(); $p++)
                            <a
                                href="{{ $reparaciones->url($p) }}"
                                style="min-width: 30px; height: 30px; border-radius: 6px; border: 1px solid #E5E9EF; display: inline-flex; align-items: center; justify-content: center; text-decoration: none; font-size: 12px; font-weight: 600; {{ $p === $reparaciones->currentPage() ? 'background: #172333; color: #FFFFFF; border-color: #172333;' : 'background: #FFFFFF; color: #475569;' }}"
                            >
                                {{ $p }}
                            </a>
                        @endfor
                    </div>
                @endif
            </div>
        </section>
    </div>

    <!-- MODAL ¡EQUIPO RECIBIDO CORRECTAMENTE! -->
    @if (session('rep_creada'))
        @php
            $repCreada = session('rep_creada');
        @endphp
        <div id="modalRepCreada" class="modal-backdrop open" onclick="if (event.target === this) this.classList.remove('open')">
            <div style="background-color: #FFFFFF; border: 1px solid #E5E9EF; border-radius: 16px; width: 100%; max-width: 520px; padding: 32px; box-shadow: 0 24px 60px rgba(15, 23, 42, 0.24); text-align: center;">
                <div style="width: 64px; height: 64px; border-radius: 9999px; background-color: #ECF8F1; color: #25815F; display: inline-flex; align-items: center; justify-content: center; margin-bottom: 18px;">
                    <svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <polyline points="20 6 9 17 4 12"></polyline>
                    </svg>
                </div>

                <h2 style="font-size: 24px; font-weight: 600; color: #172333; line-height: 1.25; margin-bottom: 10px;">
                    ¡Equipo Recibido Correctamente!
                </h2>

                <p style="font-size: 14px; color: #697586; line-height: 1.55; margin-bottom: 20px;">
                    Se generó la orden <strong class="code-mono" style="color: #172333;">{{ $repCreada['codigo_rep'] }}</strong>, vinculada al cliente seleccionado. El equipo quedó pendiente de diagnóstico y ya se encuentra disponible en el módulo del Técnico.
                </p>

                <div style="background-color: #F8FAFC; border: 1px solid #E5E9EF; border-radius: 8px; padding: 20px; text-align: left; margin-bottom: 14px;">
                    <div style="display: flex; align-items: center; justify-content: space-between; gap: 12px; flex-wrap: wrap;">
                        <div>
                            <div style="font-size: 10.5px; font-weight: 700; color: #697586; letter-spacing: 0.6px; text-transform: uppercase;">
                                ORDEN DE SERVICIO TÉCNICO
                            </div>
                            <div class="code-mono" style="font-size: 20px; font-weight: 600; color: #172333; margin-top: 2px;">
                                {{ $repCreada['codigo_rep'] }}
                            </div>
                        </div>
                        <span style="padding: 5px 11px; border-radius: 9999px; background-color: #FFF8E8; color: #96651D; font-size: 11.5px; font-weight: 600;">
                            Pendiente de Diagnóstico
                        </span>
                    </div>

                    <div style="height: 1px; background-color: #E5E9EF; margin: 14px 0;"></div>

                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px;">
                        <div>
                            <div style="font-size: 11px; color: #697586;">Cliente</div>
                            <div style="font-size: 13px; font-weight: 600; color: #172333; margin-top: 2px;">{{ $repCreada['cliente'] }}</div>
                        </div>
                        <div>
                            <div style="font-size: 11px; color: #697586;">Equipo recibido</div>
                            <div style="font-size: 13px; font-weight: 600; color: #172333; margin-top: 2px;">{{ $repCreada['equipo'] }}</div>
                        </div>
                    </div>
                </div>

                <div style="display: flex; flex-direction: column; gap: 10px;">
                    <a
                        href="{{ route('preventa.reparaciones.comprobante', $repCreada['codigo_rep']) }}"
                        style="width: 100%; height: 44px; border-radius: 8px; background-color: #2563EB; color: #FFFFFF; font-size: 14px; font-weight: 600; text-decoration: none; display: inline-flex; align-items: center; justify-content: center; gap: 8px;"
                    >
                        <span>Imprimir Comprobante de Recepción (PDF)</span>
                    </a>

                    <button
                        type="button"
                        style="width: 100%; height: 44px; border-radius: 8px; background-color: #FFFFFF; border: 1px solid #D1D5DB; color: #374151; font-family: var(--font-sans); font-size: 14px; font-weight: 600; cursor: pointer;"
                        onclick="document.getElementById('modalRepCreada').classList.remove('open')"
                    >
                        Volver a Recepciones
                    </button>
                </div>
            </div>
        </div>
    @endif
@endsection
