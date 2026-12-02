@extends('layouts.app')

@section('title', 'Gestión y Registro de Entregas — InfoMeta')
@section('breadcrumb-parent', 'Ventas')
@section('breadcrumb-current', 'Entregas')

@section('content')
    @php
        $qActual = request('q', '');
        $tipoActual = request('tipo', '');
        $estadoValActual = request('estado_validacion', '');
    @endphp

    <style>
        .ent-page {
            display: flex;
            flex-direction: column;
            gap: 20px;
        }

        .ent-title {
            font-size: 28px;
            font-weight: 700;
            color: #172333;
            line-height: 1.2;
            letter-spacing: -0.02em;
        }

        .ent-subtitle {
            font-size: 13px;
            color: #697586;
            margin-top: 4px;
        }

        /* 3 KPIs */
        .ent-kpi-grid {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 20px;
        }

        .ent-kpi-card {
            background-color: #FFFFFF;
            border: 1px solid #E5E9EF;
            border-radius: 11px;
            padding: 20px 22px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 14px;
            box-shadow: var(--shadow-card);
        }

        .ent-kpi-title {
            font-size: 13px;
            font-weight: 600;
            color: #172333;
        }

        .ent-kpi-sub {
            font-size: 11.5px;
            color: #697586;
            margin-top: 3px;
        }

        .ent-kpi-right {
            display: flex;
            align-items: center;
            gap: 14px;
            flex-shrink: 0;
        }

        .ent-kpi-num {
            font-size: 40px;
            font-weight: 700;
            color: #172333;
            line-height: 1;
        }

        .ent-kpi-icon {
            width: 44px;
            height: 44px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }

        /* Tarjetas y Tabla */
        .ent-card {
            background-color: #FFFFFF;
            border: 1px solid #E5E9EF;
            border-radius: 11px;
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
            gap: 16px;
        }

        .ent-toolbar {
            padding: 14px 22px;
            border-bottom: 1px solid #E5E9EF;
            display: flex;
            align-items: center;
            gap: 10px;
            flex-wrap: wrap;
        }

        .ent-table,
        .ent-subtable {
            width: 100%;
            border-collapse: collapse;
        }

        .ent-table thead tr,
        .ent-subtable thead tr {
            background-color: #F7F9FB;
            border-bottom: 1px solid #E5E9EF;
        }

        .ent-table th,
        .ent-subtable th {
            padding: 11px 16px;
            text-align: left;
            font-size: 11.5px;
            font-weight: 600;
            color: #697586;
            white-space: nowrap;
        }

        .ent-table td,
        .ent-subtable td {
            padding: 13px 16px;
            border-bottom: 1px solid #EEF2F6;
            font-size: 12.5px;
            vertical-align: middle;
        }

        .ent-table tbody tr:last-child td,
        .ent-subtable tbody tr:last-child td {
            border-bottom: none;
        }

        .ent-row-active {
            background-color: #F4F8FF !important;
        }

        /* Píldoras */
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

        .ent-pill-info {
            background-color: #EFF6FF;
            color: #2264E5;
        }

        /* Panel inferior detalle */
        .ent-divider {
            height: 1px;
            background-color: #E5E9EF;
            margin: 4px 0;
        }

        .ent-detail-section {
            display: flex;
            flex-direction: column;
            gap: 16px;
        }

        .ent-detail-top {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            flex-wrap: wrap;
        }

        .ent-selected-pill {
            padding: 6px 14px;
            border-radius: 9999px;
            background-color: #EFF6FF;
            border: 1px solid #D8E7FD;
            color: #2264E5;
            font-size: 12.5px;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }

        .ent-detail-grid {
            display: grid;
            grid-template-columns: minmax(0, 1.6fr) minmax(360px, 1fr);
            gap: 24px;
            align-items: start;
        }

        .ent-meta-3 {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 14px;
            padding: 14px 16px;
            background-color: #F8FAFC;
            border: 1px solid #E5E9EF;
            border-radius: 8px;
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
        }

        .ent-meta-sub {
            font-size: 11.5px;
            color: #697586;
            margin-top: 2px;
        }

        .ent-info-blue {
            background-color: #F4F8FF;
            border: 1px solid #DAE8FF;
            border-radius: 8px;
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
            border-radius: 8px;
            padding: 12px 14px;
            color: #247457;
            font-size: 12.5px;
            font-weight: 600;
            line-height: 1.45;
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
            height: 43px;
            border-radius: 8px;
            border: none;
            background-color: #2264E5;
            color: #FFFFFF;
            font-family: var(--font-sans);
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            transition: background-color 0.15s ease;
        }

        .ent-confirm-btn:hover:not(:disabled) {
            background-color: #1B52C0;
        }

        @media (max-width: 1024px) {
            .ent-kpi-grid {
                grid-template-columns: 1fr;
            }

            .ent-detail-grid {
                grid-template-columns: 1fr;
            }

            .ent-meta-3 {
                grid-template-columns: 1fr;
            }
        }
    </style>

    <div class="ent-page">
        <!-- Encabezado -->
        <div>
            <h1 class="ent-title">Gestión y Registro de Entregas</h1>
            <p class="ent-subtitle">Verifica y registra la entrega física de productos, equipos ensamblados y servicios finalizados.</p>
        </div>

        <!-- 3 Tarjetas KPI -->
        <section class="ent-kpi-grid">
            <div class="ent-kpi-card">
                <div>
                    <div class="ent-kpi-title">Pendientes de entrega</div>
                    <div class="ent-kpi-sub">Operaciones por revisar</div>
                </div>
                <div class="ent-kpi-right">
                    <span class="ent-kpi-num">{{ $totalPendientes }}</span>
                    <div class="ent-kpi-icon" style="background: #EDF3FF; color: #2264E5;" aria-hidden="true">
                        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"></path>
                            <polyline points="3.27 6.96 12 12.01 20.73 6.96"></polyline>
                            <line x1="12" y1="22.08" x2="12" y2="12"></line>
                        </svg>
                    </div>
                </div>
            </div>

            <div class="ent-kpi-card">
                <div>
                    <div class="ent-kpi-title">Habilitadas</div>
                    <div class="ent-kpi-sub">Listas para la entrega</div>
                </div>
                <div class="ent-kpi-right">
                    <span class="ent-kpi-num">{{ $totalHabilitadas }}</span>
                    <div class="ent-kpi-icon" style="background: #E8F6EF; color: #25815F;" aria-hidden="true">
                        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                            <polyline points="20 6 9 17 4 12"></polyline>
                        </svg>
                    </div>
                </div>
            </div>

            <div class="ent-kpi-card">
                <div>
                    <div class="ent-kpi-title">Bloqueadas</div>
                    <div class="ent-kpi-sub">Requieren validación</div>
                </div>
                <div class="ent-kpi-right">
                    <span class="ent-kpi-num">{{ $totalBloqueadas }}</span>
                    <div class="ent-kpi-icon" style="background: #FFF4E5; color: #96651D;" aria-hidden="true">
                        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                            <circle cx="12" cy="12" r="10"></circle>
                            <line x1="12" y1="8" x2="12" y2="12"></line>
                            <line x1="12" y1="16" x2="12.01" y2="16"></line>
                        </svg>
                    </div>
                </div>
            </div>
        </section>

        <!-- Tarjeta 1: Tabla Órdenes pendientes de entrega -->
        <section class="ent-card">
            <div class="ent-card-header">
                <span style="font-size: 15px; font-weight: 600; color: #172333;">
                    Órdenes pendientes de entrega · <span style="color: #697586; font-weight: 500;">{{ $operacionesPaginadas->total() }} registros</span>
                </span>
            </div>

            <form method="GET" action="{{ route('preventa.entregas') }}" class="ent-toolbar">
                <input
                    type="text"
                    name="q"
                    value="{{ $qActual }}"
                    class="input-control"
                    style="flex: 1; min-width: 240px;"
                    placeholder="Buscar por ORD, REP, RMA, cliente o número de serie..."
                />

                <select name="tipo" class="input-control" style="width: auto;" onchange="this.form.submit()">
                    <option value="">Todos los tipos</option>
                    <option value="Venta directa" @selected($tipoActual === 'Venta directa')>Venta directa</option>
                    <option value="Ensamblaje" @selected($tipoActual === 'Ensamblaje')>Ensamblaje</option>
                    <option value="Reparación" @selected($tipoActual === 'Reparación')>Reparación</option>
                    <option value="Garantía RMA" @selected($tipoActual === 'Garantía RMA')>Garantía RMA</option>
                </select>

                <select name="estado_validacion" class="input-control" style="width: auto;" onchange="this.form.submit()">
                    <option value="">Todos los estados</option>
                    <option value="Habilitada" @selected($estadoValActual === 'Habilitada')>Habilitada</option>
                    <option value="Bloqueada" @selected($estadoValActual === 'Bloqueada')>Bloqueada</option>
                </select>

                <button type="submit" class="btn btn-secondary btn-sm">Buscar</button>
                @if ($qActual !== '' || $tipoActual !== '' || $estadoValActual !== '')
                    <a href="{{ route('preventa.entregas') }}" class="btn btn-secondary btn-sm">Limpiar</a>
                @endif
            </form>

            <div class="table-responsive">
                <table class="ent-table">
                    <thead>
                        <tr>
                            <th>Código</th>
                            <th>Cliente</th>
                            <th>Tipo de operación</th>
                            <th>Estado técnico</th>
                            <th>Estado financiero</th>
                            <th>Validación</th>
                            <th style="text-align: right;">Acción</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($operacionesPaginadas as $op)
                            @php
                                $urlShow = route('preventa.entregas.show', [$op['tipo_clave'], $op['codigo']]);
                            @endphp
                            <tr>
                                <td>
                                    <span class="code-mono" style="color: #2264E5; font-weight: 700;">{{ $op['codigo'] }}</span>
                                </td>
                                <td>
                                    <div style="font-weight: 600; color: #172333;">{{ $op['cliente'] }}</div>
                                    <div style="font-size: 11px; color: #697586;">{{ $op['fecha_hora'] }}</div>
                                </td>
                                <td style="color: #334155; font-weight: 500;">{{ $op['tipo_operacion'] }}</td>
                                <td>
                                    <span class="ent-pill {{ $op['condicion_tecnica_ok'] ? 'ent-pill-ok' : 'ent-pill-warn' }}">
                                        <span class="ent-dot" style="background: {{ $op['condicion_tecnica_ok'] ? '#16805E' : '#A46B11' }};"></span>
                                        <span>{{ $op['estado_tecnico'] }}</span>
                                    </span>
                                </td>
                                <td>
                                    <span class="ent-pill {{ $op['condicion_financiera_ok'] ? 'ent-pill-ok' : 'ent-pill-warn' }}">
                                        <span class="ent-dot" style="background: {{ $op['condicion_financiera_ok'] ? '#16805E' : '#A46B11' }};"></span>
                                        <span>{{ $op['estado_financiero'] }}</span>
                                    </span>
                                </td>
                                <td>
                                    @if ($op['habilitada'])
                                        <span class="ent-pill ent-pill-ok">
                                            <span class="ent-dot" style="background: #16805E;"></span>
                                            <span>Habilitada</span>
                                        </span>
                                    @else
                                        <span class="ent-pill ent-pill-warn">
                                            <span class="ent-dot" style="background: #A46B11;"></span>
                                            <span>Bloqueada</span>
                                        </span>
                                    @endif
                                </td>
                                <td style="text-align: right; white-space: nowrap;">
                                    @if ($op['habilitada'])
                                        <a
                                            href="{{ $urlShow }}"
                                            class="btn btn-sm"
                                            style="background-color: #2264E5; color: #FFFFFF; border: none;"
                                        >
                                            Registrar entrega
                                        </a>
                                    @else
                                        <a
                                            href="{{ $urlShow }}"
                                            class="btn btn-sm"
                                            style="background-color: #FFFFFF; color: #334155; border: 1px solid #D1D5DB;"
                                        >
                                            Ver estado
                                        </a>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" style="text-align: center; padding: 30px; color: #697586;">
                                    No existen operaciones pendientes de entrega con los filtros aplicados.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="ent-card-header" style="border-top: 1px solid #E5E9EF; border-bottom: none;">
                <span style="font-size: 12.5px; color: #697586;">
                    Mostrando {{ $operacionesPaginadas->firstItem() ?? 0 }}–{{ $operacionesPaginadas->lastItem() ?? 0 }} de {{ $operacionesPaginadas->total() }} operaciones
                </span>

                @if ($operacionesPaginadas->hasPages())
                    <div style="display: inline-flex; gap: 6px; flex-wrap: wrap;">
                        @for ($p = 1; $p <= $operacionesPaginadas->lastPage(); $p++)
                            <a
                                href="{{ $operacionesPaginadas->url($p) }}"
                                style="min-width: 30px; height: 30px; border-radius: 6px; border: 1px solid #E5E9EF; display: inline-flex; align-items: center; justify-content: center; text-decoration: none; font-size: 12px; font-weight: 600; {{ $p === $operacionesPaginadas->currentPage() ? 'background: #172333; color: #FFFFFF; border-color: #172333;' : 'background: #FFFFFF; color: #475569;' }}"
                            >
                                {{ $p }}
                            </a>
                        @endfor
                    </div>
                @endif
            </div>
        </section>

        <!-- Sección inferior discreta: Historial de Actas de Entrega Recientes -->
        <details class="ent-card">
            <summary class="ent-card-header" style="cursor: pointer; list-style: none;">
                <span style="font-size: 14.5px; font-weight: 600; color: #172333;">
                    Historial de Actas de Entrega Recientes ({{ $ultimasActas->count() }})
                </span>
                <span style="font-size: 12px; color: #2264E5; font-weight: 600;">Desplegar / ocultar</span>
            </summary>
            <div class="table-responsive">
                <table class="ent-table">
                    <thead>
                        <tr>
                            <th>Acta</th>
                            <th>Fecha y Hora</th>
                            <th>Documento</th>
                            <th>Tipo de Acta</th>
                            <th>Receptor (CI)</th>
                            <th style="text-align: right;">Comprobante</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($ultimasActas as $acta)
                            <tr>
                                <td><span class="code-mono">#{{ $acta->id_entrega }}</span></td>
                                <td><span class="code-mono" style="font-size: 12px;">{{ $acta->fecha_hora->format('d/m/Y H:i') }}</span></td>
                                <td><span class="code-mono" style="font-weight: 600;">{{ $acta->codigo_ord ?? $acta->codigo_rep ?? $acta->codigo_rma }}</span></td>
                                <td><span class="ent-pill ent-pill-ok">{{ $acta->tipo_acta }}</span></td>
                                <td>
                                    {{ $acta->receptor_nombre }}
                                    (<span class="code-mono">{{ $acta->receptor_ci }}</span>)
                                    @if ($acta->tipo_receptor)
                                        <span style="font-size: 11px; color: #697586;">· {{ $acta->tipo_receptor }}</span>
                                    @endif
                                </td>
                                <td style="text-align: right;">
                                    <a href="{{ route('preventa.entregas.acta', $acta->id_entrega) }}" class="btn btn-secondary btn-sm">
                                        Ver / Imprimir Acta
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" style="text-align: center; padding: 22px; color: #697586;">Sin actas emitidas todavía.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </details>
    </div>

    <!-- MODAL: ¡ENTREGA REGISTRADA EXITOSAMENTE! -->
    @if (session('entrega_registrada'))
        @php
            $entReg = session('entrega_registrada');
        @endphp
        <div id="modalEntregaRegistrada" class="modal-backdrop open" onclick="if (event.target === this) this.classList.remove('open')">
            <div style="background: #FFFFFF; border-radius: 16px; width: 100%; max-width: 520px; padding: 32px 28px; box-shadow: 0 24px 60px rgba(15, 23, 42, 0.24); text-align: center;">
                <div style="width: 52px; height: 52px; border-radius: 9999px; background: #ECFDF3; color: #167647; display: inline-flex; align-items: center; justify-content: center; margin-bottom: 14px;">
                    <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <polyline points="20 6 9 17 4 12"></polyline>
                    </svg>
                </div>

                <h2 style="font-size: 22px; font-weight: 700; color: #172333; margin-bottom: 6px;">
                    ¡Entrega Registrada Exitosamente!
                </h2>
                <p style="font-size: 13.5px; color: #697586; line-height: 1.5; margin-bottom: 18px;">
                    El acta de conformidad <strong class="code-mono">#{{ $entReg['id_entrega'] }}</strong> para <strong class="code-mono">{{ $entReg['codigo'] }}</strong> quedó registrada en el sistema.
                </p>

                <div style="background: #F8FAFC; border: 1px solid #E5E9EF; border-radius: 12px; padding: 18px; text-align: left; margin-bottom: 20px;">
                    <div style="display: flex; align-items: center; justify-content: space-between; gap: 10px; flex-wrap: wrap;">
                        <div>
                            <div style="font-size: 11px; color: #697586; font-weight: 600;">{{ $entReg['tipo_label'] }}</div>
                            <div class="code-mono" style="font-size: 18px; font-weight: 700; color: #172333;">{{ $entReg['codigo'] }}</div>
                        </div>
                        <span style="padding: 4px 11px; border-radius: 9999px; background: #ECFDF3; color: #167647; font-size: 12px; font-weight: 600;">
                            ● Entregada
                        </span>
                    </div>

                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px; margin-top: 14px;">
                        <div>
                            <div class="ent-meta-kicker">Receptor</div>
                            <div style="font-size: 12.5px; font-weight: 600; color: #172333; margin-top: 2px;">{{ $entReg['receptor_nombre'] }}</div>
                            <div style="font-size: 11px; color: #697586;">CI: {{ $entReg['receptor_ci'] }} · {{ $entReg['tipo_receptor'] }}</div>
                        </div>
                        <div>
                            <div class="ent-meta-kicker">Fecha y Asesor</div>
                            <div class="code-mono" style="font-size: 12px; font-weight: 600; color: #172333; margin-top: 2px;">{{ $entReg['fecha_hora'] }}</div>
                            <div style="font-size: 11px; color: #697586;">{{ $entReg['asesor'] }}</div>
                        </div>
                    </div>

                    <div style="height: 1px; background: #E5E9EF; margin: 14px 0;"></div>

                    <div class="ent-meta-kicker" style="margin-bottom: 8px;">PRODUCTOS Y S/N REGISTRADOS</div>
                    <div style="display: flex; flex-direction: column; gap: 6px; font-size: 12px; color: #334155;">
                        @foreach ($entReg['items_serializados'] as $itSn)
                            <div style="display: flex; justify-content: space-between; gap: 8px;">
                                <span>{{ $itSn['nombre'] }}</span>
                                <span class="code-mono" style="font-weight: 600; color: #1E3A5F;">{{ $itSn['numero_serie'] }}</span>
                            </div>
                        @endforeach
                        @foreach ($entReg['resumen_sin_serie'] as $itNoSn)
                            <div style="display: flex; justify-content: space-between; gap: 8px;">
                                <span>{{ $itNoSn['nombre'] }}</span>
                                <span style="color: #697586;">× {{ $itNoSn['cantidad'] }} (sin S/N)</span>
                            </div>
                        @endforeach
                    </div>
                </div>

                <div style="display: flex; flex-direction: column; gap: 10px;">
                    <a
                        href="{{ route('preventa.entregas.acta', $entReg['id_entrega']) }}"
                        style="width: 100%; height: 44px; border-radius: 8px; background: #2563EB; color: #FFFFFF; font-size: 14px; font-weight: 600; text-decoration: none; display: inline-flex; align-items: center; justify-content: center;"
                    >
                        Imprimir Comprobante de Entrega (PDF)
                    </a>
                    <button
                        type="button"
                        style="width: 100%; height: 44px; border-radius: 8px; background: #FFFFFF; border: 1px solid #D1D5DB; color: #374151; font-family: var(--font-sans); font-size: 14px; font-weight: 600; cursor: pointer;"
                        onclick="document.getElementById('modalEntregaRegistrada').classList.remove('open')"
                    >
                        Volver a Entregas
                    </button>
                </div>
            </div>
        </div>
    @endif
@endsection
