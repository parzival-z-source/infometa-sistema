@extends('layouts.app')

@section('title', 'Panel de Preventa — InfoMeta')
@section('breadcrumb-parent', 'Ventas')
@section('breadcrumb-current', 'Panel de Preventa')

@section('content')
    <style>
        .prv-page {
            display: flex;
            flex-direction: column;
            gap: 22px;
        }

        .prv-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
            flex-wrap: wrap;
        }

        .prv-title {
            font-size: 28px;
            font-weight: 700;
            color: #172333;
            line-height: 1.2;
            letter-spacing: -0.02em;
        }

        .prv-subtitle {
            font-size: 13px;
            color: #697586;
            margin-top: 4px;
        }

        .prv-actions {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            flex-wrap: wrap;
        }

        /* 4 Tarjetas KPI clicables */
        .prv-kpi-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 18px;
        }

        .prv-kpi-card {
            background-color: #FFFFFF;
            border: 1px solid #E5E9EF;
            border-radius: 12px;
            padding: 20px;
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 14px;
            text-decoration: none;
            box-shadow: var(--shadow-card);
            transition: border-color 0.15s ease, transform 0.15s ease, box-shadow 0.15s ease;
        }

        .prv-kpi-card:hover {
            border-color: #CBD5E1;
            transform: translateY(-1px);
            box-shadow: 0 6px 18px rgba(23, 35, 51, 0.06);
        }

        .prv-kpi-label {
            font-size: 13px;
            font-weight: 600;
            color: #475569;
        }

        .prv-kpi-val {
            font-size: 34px;
            font-weight: 700;
            color: #172333;
            line-height: 1.1;
            margin-top: 8px;
        }

        .prv-kpi-sub {
            font-size: 11.5px;
            color: #697586;
            margin-top: 6px;
        }

        .prv-kpi-icon {
            width: 44px;
            height: 44px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }

        /* Sección inferior 2 columnas */
        .prv-lower-grid {
            display: grid;
            grid-template-columns: minmax(0, 1.6fr) minmax(0, 1fr);
            gap: 20px;
            align-items: start;
        }

        .prv-card {
            background-color: #FFFFFF;
            border: 1px solid #E5E9EF;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: var(--shadow-card);
        }

        .prv-card-header {
            padding: 16px 20px;
            border-bottom: 1px solid #E5E9EF;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
        }

        .prv-card-title {
            font-size: 15px;
            font-weight: 600;
            color: #172333;
        }

        .prv-act-row {
            padding: 13px 20px;
            border-bottom: 1px solid #EEF2F6;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            text-decoration: none;
            transition: background-color 0.15s ease;
        }

        .prv-act-row:last-child {
            border-bottom: none;
        }

        .prv-act-row:hover {
            background-color: #FAFBFD;
        }

        .prv-pill {
            display: inline-flex;
            align-items: center;
            padding: 3px 9px;
            border-radius: 9999px;
            font-size: 11px;
            font-weight: 600;
            white-space: nowrap;
        }

        .prv-quick-grid {
            padding: 16px 20px;
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 10px;
        }

        .prv-quick-btn {
            padding: 14px 12px;
            border-radius: 10px;
            border: 1px solid #E5E9EF;
            background-color: #F8FAFC;
            text-decoration: none;
            color: #172333;
            display: flex;
            flex-direction: column;
            gap: 6px;
            transition: border-color 0.15s ease, background-color 0.15s ease;
        }

        .prv-quick-btn:hover {
            background-color: #EFF6FF;
            border-color: #BFDBFE;
        }

        @media (max-width: 1024px) {
            .prv-lower-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>

    <div class="prv-page">
        <!-- Encabezado -->
        <div class="prv-header">
            <div>
                <h1 class="prv-title">Panel de Preventa</h1>
                <p class="prv-subtitle">Resumen operativo de cotizaciones, órdenes, clientes y servicio técnico.</p>
            </div>
            <div class="prv-actions">
                <a
                    href="{{ route('preventa.reparaciones') }}"
                    class="btn"
                    style="background: #FFFFFF; border: 1px solid #D1D5DB; color: #172333; height: 42px; border-radius: 8px;"
                >
                    Recepción Técnica
                </a>
                <a
                    href="{{ route('preventa.cotizaciones.create') }}"
                    class="btn"
                    style="background: #2264E5; border: none; color: #FFFFFF; height: 42px; border-radius: 8px; font-weight: 600;"
                >
                    + Nueva Cotización
                </a>
            </div>
        </div>

        <!-- 4 Tarjetas KPI clicables -->
        <section class="prv-kpi-grid">
            <a href="{{ route('preventa.cotizaciones') }}" class="prv-kpi-card">
                <div>
                    <div class="prv-kpi-label">Cotizaciones en borrador</div>
                    <div class="prv-kpi-val">{{ $cotizacionesBorrador }}</div>
                    <div class="prv-kpi-sub">Listas para editar o confirmar</div>
                </div>
                <div class="prv-kpi-icon" style="background: #EFF5FF; color: #2563EB;" aria-hidden="true">
                    <svg width="21" height="21" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                        <polyline points="14 2 14 8 20 8"></polyline>
                        <line x1="16" y1="13" x2="8" y2="13"></line>
                        <line x1="16" y1="17" x2="8" y2="17"></line>
                    </svg>
                </div>
            </a>

            <a href="{{ route('preventa.ordenes') }}" class="prv-kpi-card">
                <div>
                    <div class="prv-kpi-label">Órdenes pendientes de cobro</div>
                    <div class="prv-kpi-val">{{ $ordenesPendientesCobro }}</div>
                    <div class="prv-kpi-sub">Con stock reservado en Caja</div>
                </div>
                <div class="prv-kpi-icon" style="background: #FFF4E5; color: #96651D;" aria-hidden="true">
                    <svg width="21" height="21" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                        <circle cx="12" cy="12" r="10"></circle>
                        <polyline points="12 6 12 12 16 14"></polyline>
                    </svg>
                </div>
            </a>

            <a href="{{ route('preventa.presupuestos') }}" class="prv-kpi-card">
                <div>
                    <div class="prv-kpi-label">Presupuestos por autorizar</div>
                    <div class="prv-kpi-val">{{ $presupuestosPendientesRep }}</div>
                    <div class="prv-kpi-sub">Esperando respuesta del cliente</div>
                </div>
                <div class="prv-kpi-icon" style="background: #EEF2FF; color: #4F46E5;" aria-hidden="true">
                    <svg width="21" height="21" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path>
                        <polyline points="22 4 12 14.01 9 11.01"></polyline>
                    </svg>
                </div>
            </a>

            <a href="{{ route('preventa.catalogo') }}" class="prv-kpi-card">
                <div>
                    <div class="prv-kpi-label">Productos agotados</div>
                    <div class="prv-kpi-val" style="color: {{ $productosAgotados > 0 ? '#DC2626' : '#172333' }};">
                        {{ $productosAgotados }}
                    </div>
                    <div class="prv-kpi-sub">Ver alternativas en catálogo</div>
                </div>
                <div class="prv-kpi-icon" style="background: #FEF2F2; color: #DC2626;" aria-hidden="true">
                    <svg width="21" height="21" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"></path>
                        <line x1="12" y1="9" x2="12" y2="13"></line>
                        <line x1="12" y1="17" x2="12.01" y2="17"></line>
                    </svg>
                </div>
            </a>
        </section>

        <!-- Sección inferior en 2 columnas -->
        <div class="prv-lower-grid">
            <!-- Izquierda: Actividad comercial reciente -->
            <section class="prv-card">
                <div class="prv-card-header">
                    <h2 class="prv-card-title">Actividad comercial reciente</h2>
                    <a href="{{ route('preventa.cotizaciones') }}" style="font-size: 12.5px; font-weight: 600; color: #2264E5; text-decoration: none;">
                        Ver todas →
                    </a>
                </div>

                @if ($actividadReciente->isEmpty())
                    <div style="padding: 40px 20px; text-align: center; color: #697586;">
                        <p style="font-size: 13.5px; margin-bottom: 14px;">Aún no se registran cotizaciones ni órdenes recientes.</p>
                        <a href="{{ route('preventa.cotizaciones.create') }}" class="btn btn-primary btn-sm">
                            Crear primera cotización
                        </a>
                    </div>
                @else
                    <div>
                        @foreach ($actividadReciente as $act)
                            @php
                                $pillStyle = match ($act['estado']) {
                                    'Pagada', 'Confirmada' => 'background: #ECFDF3; color: #167647;',
                                    'Pendiente de Cobro', 'Anticipo Recibido' => 'background: #FFF4E5; color: #96651D;',
                                    'Anulada' => 'background: #FEF2F2; color: #B91C1C;',
                                    default => 'background: #F1F5F9; color: #475569;',
                                };
                            @endphp
                            <a href="{{ $act['url'] }}" class="prv-act-row">
                                <div style="display: flex; align-items: center; gap: 12px; min-width: 0;">
                                    <span
                                        class="code-mono"
                                        style="padding: 4px 8px; border-radius: 6px; font-size: 11px; font-weight: 700; {{ $act['tipo'] === 'ORD' ? 'background: #EFF5FF; color: #2563EB;' : 'background: #F1F5F9; color: #334155;' }}"
                                    >
                                        {{ $act['tipo'] }}
                                    </span>
                                    <div style="min-width: 0;">
                                        <div style="font-size: 13.5px; font-weight: 600; color: #172333;">
                                            <span class="code-mono" style="color: #2264E5;">{{ $act['codigo'] }}</span> · {{ $act['cliente'] }}
                                        </div>
                                        <div style="font-size: 11.5px; color: #697586; margin-top: 2px;">{{ $act['fecha'] }}</div>
                                    </div>
                                </div>

                                <div style="display: flex; align-items: center; gap: 12px; flex-shrink: 0;">
                                    <span style="font-size: 13.5px; font-weight: 700; color: #172333;">Bs. {{ $act['monto_bs'] }}</span>
                                    <span class="prv-pill" style="{{ $pillStyle }}">{{ $act['estado'] }}</span>
                                </div>
                            </a>
                        @endforeach
                    </div>
                @endif
            </section>

            <!-- Derecha: 2 tarjetas compactas -->
            <div style="display: flex; flex-direction: column; gap: 16px;">
                <!-- Accesos rápidos -->
                <section class="prv-card">
                    <div class="prv-card-header">
                        <h2 class="prv-card-title">Accesos rápidos</h2>
                    </div>

                    <div class="prv-quick-grid">
                        <a href="{{ route('preventa.catalogo') }}" class="prv-quick-btn">
                            <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="#2264E5" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"></path>
                            </svg>
                            <span style="font-size: 13px; font-weight: 600;">Catálogo</span>
                            <span style="font-size: 11px; color: #697586;">Consultar stock</span>
                        </a>

                        <a href="{{ route('preventa.clientes') }}" class="prv-quick-btn">
                            <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="#2264E5" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>
                                <circle cx="9" cy="7" r="4"></circle>
                            </svg>
                            <span style="font-size: 13px; font-weight: 600;">Clientes</span>
                            <span style="font-size: 11px; color: #697586;">{{ $clientesRegistrados }} registrados</span>
                        </a>

                        <a href="{{ route('preventa.entregas') }}" class="prv-quick-btn">
                            <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="#2264E5" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <rect x="1" y="3" width="15" height="13" rx="1"></rect>
                                <polygon points="16 8 20 8 23 11 23 16 16 16 16 8"></polygon>
                                <circle cx="5.5" cy="18.5" r="2.5"></circle>
                                <circle cx="18.5" cy="18.5" r="2.5"></circle>
                            </svg>
                            <span style="font-size: 13px; font-weight: 600;">Entregas</span>
                            <span style="font-size: 11px; color: #697586;">Registrar retiros</span>
                        </a>

                        <a href="{{ route('preventa.reparaciones') }}" class="prv-quick-btn">
                            <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="#2264E5" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.77-3.77a6 6 0 0 1-7.94 7.94l-6.91 6.91a2.12 2.12 0 0 1-3-3l6.91-6.91a6 6 0 0 1 7.94-7.94l-3.76 3.76z"></path>
                            </svg>
                            <span style="font-size: 13px; font-weight: 600;">Recepción Técnica</span>
                            <span style="font-size: 11px; color: #697586;">Ingresar equipo</span>
                        </a>
                    </div>
                </section>

                <!-- Información operativa del día -->
                <section class="prv-card">
                    <div class="prv-card-header">
                        <h2 class="prv-card-title">Información operativa del día</h2>
                    </div>

                    <div style="padding: 16px 20px; display: flex; flex-direction: column; gap: 12px; font-size: 13px;">
                        <div style="display: flex; justify-content: space-between; align-items: center;">
                            <span style="color: #697586;">Tasa USD vigente (solo lectura)</span>
                            <strong class="code-mono" style="color: #172333;">
                                {{ $tasaVigente ? 'Bs. ' . number_format((float) $tasaVigente->tasa_usd, 2, ',', '.') : 'No fijada' }}
                            </strong>
                        </div>
                        <div style="height: 1px; background: #EEF2F6;"></div>
                        <div style="display: flex; justify-content: space-between; align-items: center;">
                            <span style="color: #697586;">Plazo de reserva</span>
                            <strong class="code-mono" style="color: #172333;">
                                {{ $tasaVigente?->plazo_reserva_minutos ?? 120 }} min
                            </strong>
                        </div>
                        <div style="height: 1px; background: #EEF2F6;"></div>
                        <div style="display: flex; justify-content: space-between; align-items: center;">
                            <span style="color: #697586;">Estado de stock</span>
                            <span style="display: inline-flex; align-items: center; gap: 6px; font-size: 12.5px; font-weight: 600; color: #167647;">
                                <span style="width: 7px; height: 7px; border-radius: 99px; background: #25815F;"></span>
                                <span>Inventario sincronizado</span>
                            </span>
                        </div>
                    </div>
                </section>
            </div>
        </div>
    </div>
@endsection
