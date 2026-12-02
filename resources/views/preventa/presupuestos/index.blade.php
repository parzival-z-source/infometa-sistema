@extends('layouts.app')

@section('title', 'Autorización de Presupuestos — InfoMeta')
@section('breadcrumb-parent', 'Ventas')
@section('breadcrumb-current', 'Autorización de Presupuestos')

@section('content')
    @php
        $qActual = request('q', '');
        $estadoActual = request('estado', '');
        $mesActual = request('mes', '');
    @endphp

    <style>
        .pres-page {
            display: flex;
            flex-direction: column;
            gap: 20px;
        }

        .pres-title {
            font-size: 28px;
            font-weight: 700;
            color: #172333;
            line-height: 1.2;
            letter-spacing: -0.02em;
        }

        .pres-subtitle {
            font-size: 13.5px;
            color: #697586;
            margin-top: 4px;
        }

        /* 3 KPIs */
        .pres-kpi-grid {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 18px;
        }

        .pres-kpi-card {
            background-color: #FFFFFF;
            border: 1px solid #E5E9EF;
            border-radius: 11px;
            padding: 18px 20px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 14px;
            box-shadow: var(--shadow-card);
            text-decoration: none;
            transition: border-color 0.15s ease, transform 0.12s ease;
        }

        .pres-kpi-card:hover {
            border-color: #CBD5E1;
            transform: translateY(-1px);
        }

        .pres-kpi-title {
            font-size: 13px;
            font-weight: 600;
            color: #172333;
        }

        .pres-kpi-sub {
            font-size: 11.5px;
            color: #697586;
            margin-top: 3px;
        }

        .pres-kpi-right {
            display: flex;
            align-items: center;
            gap: 12px;
            flex-shrink: 0;
        }

        .pres-kpi-num {
            font-size: 36px;
            font-weight: 700;
            color: #172333;
            line-height: 1;
        }

        .pres-kpi-icon {
            width: 42px;
            height: 42px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }

        /* Tarjeta y tabla */
        .pres-card {
            background-color: #FFFFFF;
            border: 1px solid #E5E9EF;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: var(--shadow-card);
        }

        .pres-card-header {
            padding: 16px 22px;
            border-bottom: 1px solid #E5E9EF;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            flex-wrap: wrap;
        }

        .pres-toolbar {
            padding: 14px 22px;
            border-bottom: 1px solid #E5E9EF;
            display: flex;
            align-items: center;
            gap: 10px;
            flex-wrap: wrap;
        }

        .pres-table {
            width: 100%;
            border-collapse: collapse;
        }

        .pres-table thead tr {
            background-color: #F8FAFC;
            border-bottom: 1px solid #E5E9EF;
        }

        .pres-table th {
            padding: 11px 16px;
            text-align: left;
            font-size: 11.5px;
            font-weight: 600;
            color: #697586;
            white-space: nowrap;
        }

        .pres-table td {
            padding: 13px 16px;
            border-bottom: 1px solid #EEF2F6;
            font-size: 12.5px;
            vertical-align: middle;
        }

        .pres-table tbody tr:last-child td {
            border-bottom: none;
        }

        .pres-pill {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 4px 10px;
            border-radius: 9999px;
            font-size: 11.5px;
            font-weight: 600;
            white-space: nowrap;
        }

        .pres-pill-amber { background: #FFF4E5; color: #96651D; }
        .pres-pill-ok { background: #ECFDF3; color: #167647; }
        .pres-pill-danger { background: #FEF2F2; color: #B91C1C; }
        .pres-pill-blue { background: #DBEAFE; color: #1D4ED8; }

        .pres-kicker {
            font-size: 10.5px;
            font-weight: 700;
            color: #697586;
            letter-spacing: 0.5px;
            text-transform: uppercase;
        }

        @media (max-width: 960px) {
            .pres-kpi-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>

    <div class="pres-page">
        <!-- Encabezado -->
        <div>
            <h1 class="pres-title">Autorización de Presupuestos</h1>
            <p class="pres-subtitle">Revisa los diagnósticos y presupuestos emitidos por Taller para registrar la decisión del cliente.</p>
        </div>

        <!-- 3 Tarjetas KPI -->
        <section class="pres-kpi-grid">
            <a href="{{ route('preventa.presupuestos', ['estado' => 'Pendiente de Autorización']) }}" class="pres-kpi-card">
                <div>
                    <div class="pres-kpi-title">Pendientes de autorización</div>
                    <div class="pres-kpi-sub">Esperando respuesta del cliente</div>
                </div>
                <div class="pres-kpi-right">
                    <span class="pres-kpi-num">{{ $countPendientes }}</span>
                    <div class="pres-kpi-icon" style="background: #FFF4E5; color: #96651D;" aria-hidden="true">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <circle cx="12" cy="12" r="10"></circle>
                            <polyline points="12 6 12 12 16 14"></polyline>
                        </svg>
                    </div>
                </div>
            </a>

            <a href="{{ route('preventa.presupuestos', ['estado' => 'Aprobado']) }}" class="pres-kpi-card">
                <div>
                    <div class="pres-kpi-title">Aprobados</div>
                    <div class="pres-kpi-sub">Repuestos reservados en Taller</div>
                </div>
                <div class="pres-kpi-right">
                    <span class="pres-kpi-num">{{ $countAprobados }}</span>
                    <div class="pres-kpi-icon" style="background: #E8F6EF; color: #25815F;" aria-hidden="true">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                            <polyline points="20 6 9 17 4 12"></polyline>
                        </svg>
                    </div>
                </div>
            </a>

            <a href="{{ route('preventa.presupuestos', ['estado' => 'Rechazado']) }}" class="pres-kpi-card">
                <div>
                    <div class="pres-kpi-title">Rechazados</div>
                    <div class="pres-kpi-sub">Devueltos a Taller sin cargo</div>
                </div>
                <div class="pres-kpi-right">
                    <span class="pres-kpi-num">{{ $countRechazados }}</span>
                    <div class="pres-kpi-icon" style="background: #FEF2F2; color: #B91C1C;" aria-hidden="true">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                            <line x1="18" y1="6" x2="6" y2="18"></line>
                            <line x1="6" y1="6" x2="18" y2="18"></line>
                        </svg>
                    </div>
                </div>
            </a>
        </section>

        <!-- Tarjeta de tabla -->
        <section class="pres-card">
            <div class="pres-card-header">
                <span style="font-size: 15px; font-weight: 600; color: #172333;">
                    Presupuestos de Servicio Técnico (REP) · <span style="color: #697586; font-weight: 500;">{{ $presupuestos->total() }} registros</span>
                </span>
            </div>

            <form method="GET" action="{{ route('preventa.presupuestos') }}" class="pres-toolbar">
                <input
                    type="text"
                    name="q"
                    value="{{ $qActual }}"
                    class="input-control"
                    style="flex: 1; min-width: 240px;"
                    placeholder="Buscar por código REP, cliente, CI/NIT o equipo..."
                    autocomplete="off"
                />

                <select name="estado" class="input-control" style="width: auto;" onchange="this.form.submit()">
                    <option value="">Todos los estados</option>
                    <option value="Pendiente de Autorización" @selected($estadoActual === 'Pendiente de Autorización')>Pendiente de Autorización</option>
                    <option value="Aprobado" @selected($estadoActual === 'Aprobado')>Aprobado</option>
                    <option value="Rechazado" @selected($estadoActual === 'Rechazado')>Rechazado</option>
                </select>

                <input
                    type="month"
                    name="mes"
                    value="{{ $mesActual }}"
                    class="input-control"
                    style="width: auto;"
                    onchange="this.form.submit()"
                />

                <button type="submit" class="btn btn-secondary btn-sm">Filtrar</button>
                @if ($qActual !== '' || $estadoActual !== '' || $mesActual !== '')
                    <a href="{{ route('preventa.presupuestos') }}" class="btn btn-secondary btn-sm">Limpiar</a>
                @endif
            </form>

            <div class="table-responsive">
                <table class="pres-table">
                    <thead>
                        <tr>
                            <th>Código REP</th>
                            <th>Cliente</th>
                            <th>Equipo</th>
                            <th>Versión</th>
                            <th>Importe Total</th>
                            <th>Estado</th>
                            <th style="text-align: right;">Acción</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($presupuestos as $p)
                            @php
                                $esPendiente = $p->estado === 'Pendiente de Autorización';
                                $urlShow = route('preventa.presupuestos.show', [$p->codigo_rep, 'presupuesto' => $p->id_presupuesto]);
                            @endphp
                            <tr>
                                <td>
                                    <div class="code-mono" style="color: #2563EB; font-weight: 700;">{{ $p->codigo_rep }}</div>
                                    <div style="font-size: 11px; color: #697586;">{{ $p->fecha_hora->format('d/m/Y H:i') }}</div>
                                </td>
                                <td>
                                    <div style="font-weight: 600; color: #172333;">{{ $p->reparacion?->cliente?->nombre_razon_social }}</div>
                                    <div class="code-mono" style="font-size: 11px; color: #697586;">CI/NIT: {{ $p->reparacion?->cliente?->ci_nit }}</div>
                                </td>
                                <td style="max-width: 260px; color: #334155;">
                                    {{ \Illuminate\Support\Str::limit($p->reparacion?->equipo_descripcion, 64) }}
                                </td>
                                <td>
                                    <span class="pres-pill pres-pill-blue code-mono">{{ $p->version }}</span>
                                </td>
                                <td style="font-weight: 700; color: #172333; white-space: nowrap;">
                                    Bs. {{ number_format((float) $p->total_bs, 2, ',', '.') }}
                                </td>
                                <td>
                                    @if ($esPendiente)
                                        <span class="pres-pill pres-pill-amber">● Pendiente de Autorización</span>
                                    @elseif ($p->estado === 'Aprobado')
                                        <span class="pres-pill pres-pill-ok">● Aprobado</span>
                                    @else
                                        <span class="pres-pill pres-pill-danger">● Rechazado</span>
                                    @endif
                                </td>
                                <td style="text-align: right; white-space: nowrap;">
                                    @if ($esPendiente)
                                        <a
                                            href="{{ $urlShow }}"
                                            class="btn btn-sm"
                                            style="background-color: #2563EB; color: #FFFFFF; border: none;"
                                        >
                                            Revisar presupuesto
                                        </a>
                                    @else
                                        <a
                                            href="{{ $urlShow }}"
                                            class="btn btn-sm"
                                            style="background-color: #FFFFFF; color: #334155; border: 1px solid #D1D5DB;"
                                        >
                                            Ver detalle
                                        </a>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" style="text-align: center; padding: 32px; color: #697586;">
                                    No se encontraron presupuestos con los filtros aplicados.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="pres-card-header" style="border-top: 1px solid #E5E9EF; border-bottom: none;">
                <span style="font-size: 12.5px; color: #697586;">
                    Mostrando {{ $presupuestos->firstItem() ?? 0 }}–{{ $presupuestos->lastItem() ?? 0 }} de {{ $presupuestos->total() }} presupuestos
                </span>

                @if ($presupuestos->hasPages())
                    <div style="display: inline-flex; gap: 6px; flex-wrap: wrap;">
                        @for ($pg = 1; $pg <= $presupuestos->lastPage(); $pg++)
                            <a
                                href="{{ $presupuestos->url($pg) }}"
                                style="min-width: 30px; height: 30px; border-radius: 6px; border: 1px solid #E5E9EF; display: inline-flex; align-items: center; justify-content: center; text-decoration: none; font-size: 12px; font-weight: 600; {{ $pg === $presupuestos->currentPage() ? 'background: #172333; color: #FFFFFF; border-color: #172333;' : 'background: #FFFFFF; color: #475569;' }}"
                            >
                                {{ $pg }}
                            </a>
                        @endfor
                    </div>
                @endif
            </div>
        </section>
    </div>

    <!-- MODAL DE RESULTADO (APROBADO / RECHAZADO) -->
    @if (session('decision_presupuesto'))
        @php
            $decRes = session('decision_presupuesto');
            $esAprobado = ($decRes['estado'] ?? '') === 'Aprobado';
        @endphp
        <div id="modalResultadoPresupuesto" class="modal-backdrop open" onclick="if (event.target === this) this.classList.remove('open')">
            <div style="background: #FFFFFF; border: 1px solid #E5E9EF; border-radius: 12px; width: 100%; max-width: 540px; box-shadow: 0 24px 60px rgba(15, 23, 42, 0.24); overflow: hidden;">
                <div style="padding: 16px 22px; border-bottom: 1px solid #E5E9EF; display: flex; align-items: center; justify-content: space-between;">
                    <span style="font-size: 14px; font-weight: 600; color: #172333;">Autorización de Presupuestos</span>
                    <button type="button" class="modal-close" onclick="document.getElementById('modalResultadoPresupuesto').classList.remove('open')">×</button>
                </div>

                <div style="padding: 26px 24px; text-align: center; display: flex; flex-direction: column; gap: 16px;">
                    @if ($esAprobado)
                        <div style="width: 58px; height: 58px; border-radius: 9999px; background: #EFF9F3; color: #25815F; display: inline-flex; align-items: center; justify-content: center; margin: 0 auto;">
                            <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round">
                                <polyline points="20 6 9 17 4 12"></polyline>
                            </svg>
                        </div>
                        <h2 style="font-size: 26px; font-weight: 700; color: #25815F; line-height: 1.2;">¡Presupuesto Autorizado!</h2>
                        <p style="font-size: 13.5px; color: #697586; line-height: 1.5;">
                            Se registró la aprobación del cliente para <strong class="code-mono">{{ $decRes['codigo_rep'] }} ({{ $decRes['version'] }})</strong> por un importe de <strong>Bs. {{ $decRes['total_bs'] }}</strong>. La orden quedó habilitada en Taller.
                        </p>
                    @else
                        <div style="width: 58px; height: 58px; border-radius: 9999px; background: #FFF3F3; color: #C23D3D; display: inline-flex; align-items: center; justify-content: center; margin: 0 auto; font-size: 26px; font-weight: 700;">
                            ✕
                        </div>
                        <h2 style="font-size: 26px; font-weight: 700; color: #C23D3D; line-height: 1.2;">Presupuesto Rechazado</h2>
                        <p style="font-size: 13.5px; color: #697586; line-height: 1.5;">
                            El presupuesto <strong class="code-mono">{{ $decRes['codigo_rep'] }} ({{ $decRes['version'] }})</strong> fue rechazado por el cliente. La reparación con costo quedó bloqueada y devuelta a Taller para preparar devolución sin reparación.
                        </p>
                    @endif

                    <div style="background: #F8FAFC; border: 1px solid #E5E9EF; border-radius: 10px; padding: 16px 18px; text-align: left; display: grid; grid-template-columns: 1fr 1fr; gap: 12px; font-size: 12.5px;">
                        <div>
                            <div class="pres-kicker">CÓDIGO REP / VERSIÓN</div>
                            <div class="code-mono" style="font-weight: 700; color: #172333; margin-top: 2px;">{{ $decRes['codigo_rep'] }} · {{ $decRes['version'] }}</div>
                        </div>
                        <div>
                            <div class="pres-kicker">CLIENTE</div>
                            <div style="font-weight: 600; color: #172333; margin-top: 2px;">{{ $decRes['cliente'] }}</div>
                        </div>
                        <div>
                            <div class="pres-kicker">{{ $esAprobado ? 'IMPORTE AUTORIZADO' : 'PRESUPUESTO DE REFERENCIA' }}</div>
                            <div style="font-weight: 700; color: #172333; margin-top: 2px;">Bs. {{ $decRes['total_bs'] }}</div>
                        </div>
                        <div>
                            <div class="pres-kicker">DECISIÓN REGISTRADA</div>
                            <div style="font-weight: 600; color: {{ $esAprobado ? '#25815F' : '#C23D3D' }}; margin-top: 2px;">
                                {{ $esAprobado ? 'Aceptación del cliente' : 'Rechazo del cliente' }}
                            </div>
                        </div>
                        <div>
                            <div class="pres-kicker">FECHA Y HORA</div>
                            <div class="code-mono" style="color: #334155; margin-top: 2px;">{{ $decRes['fecha_hora'] }}</div>
                        </div>
                        <div>
                            <div class="pres-kicker">MEDIO DE COMUNICACIÓN</div>
                            <div style="font-weight: 600; color: #334155; margin-top: 2px;">{{ $decRes['medio_comunicacion'] }}</div>
                        </div>
                    </div>

                    <button
                        type="button"
                        class="btn"
                        style="width: 100%; height: 42px; background: #2563EB; color: #FFFFFF; border: none; border-radius: 8px; font-weight: 600;"
                        onclick="document.getElementById('modalResultadoPresupuesto').classList.remove('open')"
                    >
                        Entendido
                    </button>
                </div>
            </div>
        </div>
    @endif
@endsection
