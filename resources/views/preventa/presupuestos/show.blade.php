@extends('layouts.app')

@section('title', 'Revisión de Presupuesto ' . $reparacion->codigo_rep . ' — InfoMeta')
@section('breadcrumb-parent', 'Ventas / Autorización de Presupuestos')
@section('breadcrumb-current', $reparacion->codigo_rep)

@section('content')
    @php
        $cli = $reparacion->cliente;
        $esPendiente = $presupuestoActual->estado === 'Pendiente de Autorización';
        $urlAprobar = route('preventa.presupuestos.aprobar', $presupuestoActual->id_presupuesto);
        $urlRechazar = route('preventa.presupuestos.rechazar', $presupuestoActual->id_presupuesto);
        $tieneMultiplesVersiones = $reparacion->presupuestos->count() > 1;
    @endphp

    <style>
        .pshow-page {
            display: flex;
            flex-direction: column;
            gap: 20px;
        }

        .pshow-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
            flex-wrap: wrap;
        }

        .pshow-title-row {
            display: flex;
            align-items: center;
            gap: 10px;
            flex-wrap: wrap;
        }

        .pshow-title {
            font-size: 26px;
            font-weight: 700;
            color: #172333;
            line-height: 1.2;
            letter-spacing: -0.02em;
        }

        .pshow-sub {
            font-size: 13px;
            color: #697586;
            margin-top: 4px;
        }

        .pshow-back-btn {
            height: 40px;
            padding: 0 16px;
            border-radius: 8px;
            background-color: #FFFFFF;
            border: 1px solid #D1D5DB;
            color: #172333;
            font-family: var(--font-sans);
            font-size: 13px;
            font-weight: 600;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            white-space: nowrap;
            transition: background-color 0.15s ease, border-color 0.15s ease;
        }

        .pshow-back-btn:hover {
            background-color: #F8FAFC;
            border-color: #9CA3AF;
        }

        .pshow-grid {
            display: grid;
            grid-template-columns: minmax(0, 1.35fr) minmax(320px, 1fr);
            gap: 20px;
            align-items: start;
        }

        .pshow-col-stack {
            display: flex;
            flex-direction: column;
            gap: 18px;
            min-width: 0;
        }

        .pshow-card {
            background-color: #FFFFFF;
            border: 1px solid #E5E9EF;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: var(--shadow-card);
        }

        .pshow-card-header {
            padding: 16px 22px;
            border-bottom: 1px solid #E5E9EF;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            flex-wrap: wrap;
        }

        .pshow-card-body {
            padding: 20px 22px;
            display: flex;
            flex-direction: column;
            gap: 16px;
        }

        .pshow-meta-2 {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 14px;
        }

        .pshow-kicker {
            font-size: 10.5px;
            font-weight: 700;
            color: #697586;
            letter-spacing: 0.5px;
            text-transform: uppercase;
        }

        .pshow-diag-box {
            background-color: #F8FAFC;
            border: 1px solid #E5E9EF;
            border-radius: 8px;
            padding: 13px 15px;
            font-size: 13px;
            color: #334155;
            line-height: 1.5;
            white-space: pre-line;
        }

        .pshow-table {
            width: 100%;
            border-collapse: collapse;
        }

        .pshow-table thead tr {
            background-color: #F8FAFC;
            border-bottom: 1px solid #E5E9EF;
        }

        .pshow-table th {
            padding: 11px 16px;
            text-align: left;
            font-size: 11.5px;
            font-weight: 600;
            color: #697586;
            white-space: nowrap;
        }

        .pshow-table td {
            padding: 12px 16px;
            border-bottom: 1px solid #EEF2F6;
            font-size: 12.5px;
            vertical-align: middle;
        }

        .pshow-table tbody tr:last-child td {
            border-bottom: none;
        }

        .pshow-pill {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 4px 10px;
            border-radius: 9999px;
            font-size: 11.5px;
            font-weight: 600;
            white-space: nowrap;
        }

        .pshow-pill-amber { background: #FFF4E5; color: #96651D; }
        .pshow-pill-ok { background: #ECFDF3; color: #167647; }
        .pshow-pill-danger { background: #FEF2F2; color: #B91C1C; }
        .pshow-pill-blue { background: #DBEAFE; color: #1D4ED8; }
        .pshow-pill-neutral { background: #F1F5F9; color: #475569; }

        .pshow-info-blue {
            background-color: #EFF6FF;
            border: 1px solid #D8E7FD;
            border-radius: 8px;
            padding: 12px 14px;
            color: #2457AC;
            font-size: 12px;
            line-height: 1.45;
        }

        .pshow-ver-list {
            display: flex;
            flex-direction: column;
            gap: 10px;
        }

        .pshow-ver-item {
            border-radius: 9px;
            padding: 12px 14px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            flex-wrap: wrap;
            text-decoration: none;
            border: 1px solid #E5E9EF;
            background-color: #F8FAFC;
            transition: border-color 0.15s ease;
        }

        .pshow-ver-item.active {
            border-color: #2563EB;
            background-color: #EFF6FF;
        }

        .pshow-btn-approve {
            width: 100%;
            height: 44px;
            border-radius: 8px;
            border: none;
            background-color: #16A34A;
            color: #FFFFFF;
            font-family: var(--font-sans);
            font-size: 13.5px;
            font-weight: 600;
            cursor: pointer;
            transition: background-color 0.15s ease;
        }

        .pshow-btn-approve:hover {
            background-color: #15803D;
        }

        .pshow-btn-reject {
            width: 100%;
            height: 42px;
            border-radius: 8px;
            border: 1px solid #FECACA;
            background-color: #FEF2F2;
            color: #B91C1C;
            font-family: var(--font-sans);
            font-size: 13.5px;
            font-weight: 600;
            cursor: pointer;
            transition: background-color 0.15s ease, color 0.15s ease;
        }

        .pshow-btn-reject:hover {
            background-color: #DC2626;
            color: #FFFFFF;
            border-color: #DC2626;
        }

        @media (max-width: 1024px) {
            .pshow-grid,
            .pshow-meta-2 {
                grid-template-columns: 1fr;
            }
        }
    </style>

    <div class="pshow-page">
        <!-- Encabezado superior -->
        <div class="pshow-header">
            <div>
                <div class="pshow-title-row">
                    <h1 class="pshow-title">Revisión de Presupuesto</h1>
                    <span class="pshow-pill pshow-pill-blue code-mono">
                        {{ $reparacion->codigo_rep }} · {{ $presupuestoActual->version }}
                    </span>
                    @if ($esPendiente)
                        <span class="pshow-pill pshow-pill-amber">● Pendiente de Autorización</span>
                    @elseif ($presupuestoActual->estado === 'Aprobado')
                        <span class="pshow-pill pshow-pill-ok">● Aprobado</span>
                    @else
                        <span class="pshow-pill pshow-pill-danger">● Rechazado</span>
                    @endif
                </div>
                <p class="pshow-sub">
                    Consulta el diagnóstico emitido por Taller, el detalle de repuestos y registra la respuesta del cliente.
                </p>
            </div>

            <a href="{{ route('preventa.presupuestos') }}" class="pshow-back-btn">
                ← Volver a Presupuestos
            </a>
        </div>

        <!-- Layout de 2 columnas (1.35fr 1fr, gap 20px) -->
        <div class="pshow-grid">
            <!-- Columna Izquierda -->
            <div class="pshow-col-stack">
                <!-- Tarjeta 1: Datos del cliente, equipo y diagnóstico -->
                <section class="pshow-card">
                    <div class="pshow-card-header">
                        <h2 style="font-size: 15.5px; font-weight: 600; color: #172333;">Diagnóstico del Técnico y Datos del Equipo</h2>
                        <span class="pshow-pill pshow-pill-neutral">Solo lectura</span>
                    </div>

                    <div class="pshow-card-body">
                        <div class="pshow-meta-2">
                            <div>
                                <div class="pshow-kicker">CLIENTE</div>
                                <div style="font-size: 14px; font-weight: 600; color: #172333; margin-top: 3px;">{{ $cli?->nombre_razon_social }}</div>
                                <div style="font-size: 12px; color: #697586; margin-top: 2px;">
                                    CI/NIT: <span class="code-mono">{{ $cli?->ci_nit }}</span> · Tel: {{ $cli?->telefono ?: '—' }}
                                    @if ($cli?->correo)
                                        · {{ $cli->correo }}
                                    @endif
                                </div>
                            </div>
                            <div>
                                <div class="pshow-kicker">EQUIPO RECIBIDO</div>
                                <div style="font-size: 14px; font-weight: 600; color: #172333; margin-top: 3px;">{{ $reparacion->equipo_descripcion }}</div>
                                <div style="font-size: 12px; color: #697586; margin-top: 2px;">
                                    Ingreso: {{ $reparacion->fecha_ingreso?->format('d/m/Y H:i') }} · Técnico: {{ $reparacion->tecnico?->nombre_completo ?? 'Taller Técnico' }}
                                </div>
                            </div>
                        </div>

                        <div>
                            <div class="pshow-kicker" style="margin-bottom: 6px;">FALLA REPORTADA POR EL CLIENTE</div>
                            <div class="pshow-diag-box">
                                <x-texto-estructurado :texto="$reparacion->falla_reportada" />
                            </div>
                        </div>

                        <div>
                            <div class="pshow-kicker" style="margin-bottom: 6px;">DIAGNÓSTICO TÉCNICO Y TRABAJO PROPUESTO</div>
                            <div class="pshow-diag-box">
                                <x-texto-estructurado :texto="$reparacion->diagnostico" vacio="Sin detalle técnico registrado." />
                            </div>
                        </div>
                    </div>
                </section>

                <!-- Tarjeta 2: Tabla detallada de repuestos, mano de obra y total -->
                <section class="pshow-card">
                    <div class="pshow-card-header">
                        <h2 style="font-size: 15.5px; font-weight: 600; color: #172333;">Detalle Económico y Repuestos ({{ $presupuestoActual->version }})</h2>
                        <span style="font-size: 12px; color: #697586; font-weight: 600;">
                            Emitido: {{ $presupuestoActual->fecha_hora->format('d/m/Y H:i') }}
                        </span>
                    </div>

                    <div class="table-responsive">
                        <table class="pshow-table">
                            <thead>
                                <tr>
                                    <th>Repuesto / SKU</th>
                                    <th style="text-align: center;">Cant.</th>
                                    <th style="text-align: center;">Stock disponible</th>
                                    <th style="text-align: right;">Precio Unit.</th>
                                    <th style="text-align: right;">Subtotal</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($presupuestoActual->detallesRepuestos as $det)
                                    @php
                                        $subDet = (float) $det->precio_unitario_bs * (int) $det->cantidad;
                                        $dispDet = (int) ($det->producto?->stock_disponible ?? 0);
                                        $stockOk = $dispDet >= (int) $det->cantidad;
                                    @endphp
                                    <tr>
                                        <td>
                                            <div style="font-weight: 600; color: #172333;">{{ $det->producto?->nombre ?? $det->sku }}</div>
                                            <div class="code-mono" style="font-size: 11px; color: #697586;">{{ $det->sku }}</div>
                                        </td>
                                        <td style="text-align: center; font-weight: 600;">{{ $det->cantidad }}</td>
                                        <td style="text-align: center;">
                                            <span class="pshow-pill {{ $stockOk ? 'pshow-pill-ok' : 'pshow-pill-danger' }}">
                                                {{ $dispDet }} disp.
                                            </span>
                                        </td>
                                        <td style="text-align: right;">Bs. {{ number_format((float) $det->precio_unitario_bs, 2, ',', '.') }}</td>
                                        <td style="text-align: right; font-weight: 600; color: #172333;">Bs. {{ number_format($subDet, 2, ',', '.') }}</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="5" style="text-align: center; padding: 20px; color: #697586;">
                                            Este presupuesto contempla únicamente mano de obra técnica (sin repuestos).
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    <div class="pshow-card-body" style="border-top: 1px solid #EEF2F6; background-color: #FAFBFD;">
                        <div style="display: flex; flex-direction: column; gap: 8px; font-size: 13px; color: #475569;">
                            <div style="display: flex; justify-content: space-between;">
                                <span>Subtotal repuestos</span>
                                <strong style="color: #172333;">Bs. {{ number_format((float) $presupuestoActual->costo_repuestos_bs, 2, ',', '.') }}</strong>
                            </div>
                            <div style="display: flex; justify-content: space-between;">
                                <span>Mano de obra técnica</span>
                                <strong style="color: #172333;">Bs. {{ number_format((float) $presupuestoActual->costo_mano_obra_bs, 2, ',', '.') }}</strong>
                            </div>
                            <div style="height: 1px; background: #E5E9EF; margin: 4px 0;"></div>
                            <div style="display: flex; justify-content: space-between; align-items: baseline;">
                                <span style="font-size: 14px; font-weight: 700; color: #172333;">Total Presupuesto</span>
                                <span style="font-size: 22px; font-weight: 700; color: #2563EB;">
                                    Bs. {{ number_format((float) $presupuestoActual->total_bs, 2, ',', '.') }}
                                </span>
                            </div>
                        </div>

                        @if ($esPendiente)
                            <div class="pshow-info-blue">
                                <strong>Reserva de inventario:</strong> Los repuestos aún no están reservados ni descontados; se reservarán automáticamente al registrar la aprobación del cliente.
                            </div>
                        @endif
                    </div>
                </section>

                <!-- Tarjeta 3: Historial de versiones (si existe más de una) -->
                @if ($tieneMultiplesVersiones)
                    <section class="pshow-card">
                        <div class="pshow-card-header">
                            <h2 style="font-size: 15px; font-weight: 600; color: #172333;">Historial de Versiones ({{ $reparacion->presupuestos->count() }})</h2>
                            <span style="font-size: 12px; color: #697586;">Haz clic para consultar otra versión</span>
                        </div>

                        <div class="pshow-card-body">
                            <div class="pshow-ver-list">
                                @foreach ($reparacion->presupuestos as $ver)
                                    @php
                                        $esActualVer = $ver->id_presupuesto === $presupuestoActual->id_presupuesto;
                                    @endphp
                                    <a
                                        href="{{ route('preventa.presupuestos.show', [$reparacion->codigo_rep, 'presupuesto' => $ver->id_presupuesto]) }}"
                                        class="pshow-ver-item {{ $esActualVer ? 'active' : '' }}"
                                    >
                                        <div>
                                            <div style="display: flex; align-items: center; gap: 8px; flex-wrap: wrap;">
                                                <span class="code-mono" style="font-weight: 700; color: #172333;">Versión {{ $ver->version }}</span>
                                                <span class="pshow-pill {{ $ver->estado === 'Aprobado' ? 'pshow-pill-ok' : ($ver->estado === 'Rechazado' ? 'pshow-pill-danger' : 'pshow-pill-amber') }}">
                                                    ● {{ $ver->estado }}
                                                </span>
                                            </div>
                                            <div style="font-size: 11.5px; color: #697586; margin-top: 3px;">
                                                Emitido: {{ $ver->fecha_hora->format('d/m/Y H:i') }}
                                                @if ($ver->fecha_decision)
                                                    · Decisión: {{ $ver->fecha_decision->format('d/m/Y H:i') }}
                                                @endif
                                                @if ($ver->observacion_cliente)
                                                    · "{{ \Illuminate\Support\Str::limit($ver->observacion_cliente, 70) }}"
                                                @endif
                                            </div>
                                        </div>
                                        <span style="font-size: 14px; font-weight: 700; color: #172333; white-space: nowrap;">
                                            Bs. {{ number_format((float) $ver->total_bs, 2, ',', '.') }}
                                        </span>
                                    </a>
                                @endforeach
                            </div>
                        </div>
                    </section>
                @endif
            </div>

            <!-- Columna Derecha: Tarjeta de Decisión del Cliente (o resumen solo lectura) -->
            <aside class="pshow-col-stack">
                <section class="pshow-card">
                    <div class="pshow-card-header">
                        <h2 style="font-size: 15.5px; font-weight: 600; color: #172333;">
                            {{ $esPendiente ? 'Decisión del Cliente' : 'Resolución Registrada' }}
                        </h2>
                        <span class="pshow-pill pshow-pill-blue code-mono">{{ $presupuestoActual->version }}</span>
                    </div>

                    @if ($esPendiente)
                        <form id="formDecisionPresupuesto" method="POST" action="{{ $urlAprobar }}" class="pshow-card-body">
                            @csrf

                            <div style="background: #F8FAFC; border: 1px solid #E5E9EF; border-radius: 10px; padding: 14px 16px; display: flex; align-items: center; justify-content: space-between; gap: 10px;">
                                <span style="font-size: 13px; font-weight: 600; color: #475569;">Importe a autorizar</span>
                                <span style="font-size: 22px; font-weight: 700; color: #172333;">
                                    Bs. {{ number_format((float) $presupuestoActual->total_bs, 2, ',', '.') }}
                                </span>
                            </div>

                            <div class="form-group">
                                <label for="dec_medio" class="form-label">Medio de comunicación *</label>
                                <select id="dec_medio" name="medio_comunicacion" class="input-control" required>
                                    <option value="WhatsApp" @selected(old('medio_comunicacion', 'WhatsApp') === 'WhatsApp')>WhatsApp</option>
                                    <option value="Llamada telefónica" @selected(old('medio_comunicacion') === 'Llamada telefónica')>Llamada telefónica</option>
                                    <option value="Presencial" @selected(old('medio_comunicacion') === 'Presencial')>Presencial</option>
                                    <option value="Correo electrónico" @selected(old('medio_comunicacion') === 'Correo electrónico')>Correo electrónico</option>
                                </select>
                            </div>

                            <div class="form-group">
                                <label for="dec_obs" class="form-label">Observación / Motivo del cliente</label>
                                <textarea
                                    id="dec_obs"
                                    name="observacion_cliente"
                                    class="input-control"
                                    style="min-height: 96px; height: auto; padding: 10px 12px;"
                                    placeholder="Registra la confirmación del cliente o el motivo detallado en caso de rechazo (obligatorio si rechaza)..."
                                >{{ old('observacion_cliente') }}</textarea>
                                <div id="errObsRechazo" style="display: none; margin-top: 6px; font-size: 12px; color: #B91C1C; font-weight: 600;"></div>
                            </div>

                            <div style="display: flex; flex-direction: column; gap: 10px;">
                                <button
                                    type="button"
                                    class="pshow-btn-approve"
                                    onclick="enviarDecisionPresupuesto('aprobar')"
                                >
                                    ✓ Registrar Aprobación del Cliente
                                </button>

                                <button
                                    type="button"
                                    class="pshow-btn-reject"
                                    onclick="enviarDecisionPresupuesto('rechazar')"
                                >
                                    ✕ Registrar Rechazo
                                </button>
                            </div>

                            <div style="font-size: 11.5px; color: #697586; line-height: 1.45;">
                                Al aprobar se reservan los repuestos y Taller pasa a <strong>En Reparación</strong>. Al rechazar no se reserva stock y el equipo vuelve a Taller para devolución sin reparación.
                            </div>
                        </form>
                    @else
                        <div class="pshow-card-body">
                            @if ($presupuestoActual->estado === 'Aprobado')
                                <div style="background: #ECFDF3; border: 1px solid #BBF7D0; border-radius: 9px; padding: 13px 15px; color: #166534; font-size: 13px; font-weight: 600;">
                                    ✓ Presupuesto aprobado por el cliente
                                </div>
                            @else
                                <div style="background: #FEF2F2; border: 1px solid #FECACA; border-radius: 9px; padding: 13px 15px; color: #991B1B; font-size: 13px; font-weight: 600;">
                                    ✕ Presupuesto rechazado por el cliente
                                </div>
                            @endif

                            <div style="display: flex; flex-direction: column; gap: 12px; font-size: 13px;">
                                <div>
                                    <div class="pshow-kicker">IMPORTE {{ $presupuestoActual->estado === 'Aprobado' ? 'AUTORIZADO' : 'PRESUPUESTADO' }}</div>
                                    <div style="font-size: 20px; font-weight: 700; color: #172333; margin-top: 2px;">
                                        Bs. {{ number_format((float) $presupuestoActual->total_bs, 2, ',', '.') }}
                                    </div>
                                </div>

                                <div>
                                    <div class="pshow-kicker">FECHA Y HORA DE DECISIÓN</div>
                                    <div class="code-mono" style="color: #172333; margin-top: 2px;">
                                        {{ $presupuestoActual->fecha_decision?->format('d/m/Y H:i') ?? '—' }}
                                    </div>
                                </div>

                                <div>
                                    <div class="pshow-kicker">ASESOR RESPONSABLE</div>
                                    <div style="color: #172333; margin-top: 2px;">
                                        {{ $presupuestoActual->asesorDecision?->nombre_completo ?? '—' }}
                                    </div>
                                </div>

                                <div>
                                    <div class="pshow-kicker">MEDIO DE COMUNICACIÓN</div>
                                    <div style="color: #172333; font-weight: 600; margin-top: 2px;">
                                        {{ $presupuestoActual->medio_comunicacion ?: '—' }}
                                    </div>
                                </div>

                                <div>
                                    <div class="pshow-kicker">OBSERVACIÓN REGISTRADA</div>
                                    <div class="pshow-diag-box" style="margin-top: 4px;">
                                        <x-texto-estructurado :texto="$presupuestoActual->observacion_cliente" vacio="Sin observaciones adicionales." />
                                    </div>
                                </div>
                            </div>
                        </div>
                    @endif
                </section>
            </aside>
        </div>
    </div>
    @if ($esPendiente)
        <!-- MODAL DE CONFIRMACIÓN (APROBAR / RECHAZAR PRESUPUESTO) -->
        <div
            id="modalConfirmarDecisionPresupuesto"
            class="modal-backdrop"
            onclick="if (event.target === this) cerrarModalConfirmarDecision()"
        >
            <div style="background-color: #FFFFFF; border: 1px solid #E5E9EF; border-radius: 16px; width: 100%; max-width: 480px; padding: 26px 24px; box-shadow: 0 24px 60px rgba(15, 23, 42, 0.22); display: flex; flex-direction: column; gap: 18px;">
                <div style="display: flex; align-items: flex-start; justify-content: space-between; gap: 12px;">
                    <h2 id="mcdTitulo" style="font-size: 18px; font-weight: 700; color: #172333; line-height: 1.3; margin: 0;"></h2>
                    <button
                        type="button"
                        class="modal-close"
                        onclick="cerrarModalConfirmarDecision()"
                        aria-label="Cerrar"
                    >
                        ×
                    </button>
                </div>

                <!-- Resumen en caja #F8FAFC -->
                <div style="background-color: #F8FAFC; border: 1px solid #E5E9EF; border-radius: 10px; padding: 14px 16px; display: grid; grid-template-columns: 1fr 1fr; gap: 12px;">
                    <div>
                        <div class="pshow-kicker">CÓDIGO REP</div>
                        <div class="code-mono" style="font-size: 13.5px; font-weight: 700; color: #2563EB; margin-top: 2px;">{{ $reparacion->codigo_rep }}</div>
                    </div>
                    <div>
                        <div class="pshow-kicker">VERSIÓN</div>
                        <div class="code-mono" style="font-size: 13.5px; font-weight: 700; color: #172333; margin-top: 2px;">{{ $presupuestoActual->version }}</div>
                    </div>
                    <div>
                        <div class="pshow-kicker">CLIENTE</div>
                        <div style="font-size: 13px; font-weight: 600; color: #172333; margin-top: 2px;">{{ $cli?->nombre_razon_social ?? '—' }}</div>
                    </div>
                    <div>
                        <div class="pshow-kicker">IMPORTE TOTAL</div>
                        <div style="font-size: 14px; font-weight: 700; color: #172333; margin-top: 2px;">
                            Bs. {{ number_format((float) $presupuestoActual->total_bs, 2, ',', '.') }}
                        </div>
                    </div>
                </div>

                <!-- Aviso dinámico (azul para aprobación / rojo para rechazo) -->
                <div id="mcdAviso" style="border-radius: 10px; padding: 13px 15px; font-size: 13px; line-height: 1.5;"></div>

                <!-- Acciones -->
                <div style="display: flex; align-items: center; justify-content: flex-end; gap: 10px; flex-wrap: wrap;">
                    <button
                        type="button"
                        onclick="cerrarModalConfirmarDecision()"
                        style="height: 40px; padding: 0 18px; border-radius: 8px; border: none; background-color: #F1F5F9; color: #374151; font-family: var(--font-sans); font-size: 13.5px; font-weight: 600; cursor: pointer;"
                    >
                        Cancelar
                    </button>
                    <button
                        id="mcdBtnConfirmar"
                        type="button"
                        onclick="confirmarEnvioDecisionPresupuesto()"
                        style="height: 40px; padding: 0 18px; border-radius: 8px; border: none; color: #FFFFFF; font-family: var(--font-sans); font-size: 13.5px; font-weight: 600; cursor: pointer;"
                    >
                    </button>
                </div>
            </div>
        </div>
    @endif
@endsection

@if ($esPendiente)
@push('scripts')
<script>
    const urlAprobarPresupuesto = "{{ $urlAprobar }}";
    const urlRechazarPresupuesto = "{{ $urlRechazar }}";
    let accionPendientePresupuesto = null;

    function enviarDecisionPresupuesto(tipo) {
        const obs = document.getElementById('dec_obs');
        const err = document.getElementById('errObsRechazo');
        if (!obs) return;

        if (err) {
            err.style.display = 'none';
            err.textContent = '';
        }

        if (tipo === 'rechazar' && obs.value.trim().length < 5) {
            if (err) {
                err.textContent = 'Ingresa el motivo de rechazo comunicado por el cliente (mínimo 5 caracteres).';
                err.style.display = 'block';
            }
            obs.focus();
            return;
        }

        accionPendientePresupuesto = tipo;

        const titulo = document.getElementById('mcdTitulo');
        const aviso = document.getElementById('mcdAviso');
        const btnConfirm = document.getElementById('mcdBtnConfirmar');

        if (tipo === 'aprobar') {
            titulo.textContent = '¿Confirmar aprobación del presupuesto?';
            aviso.style.backgroundColor = '#EFF6FF';
            aviso.style.border = '1px solid #BFDBFE';
            aviso.style.color = '#1E40AF';
            aviso.textContent = 'Al confirmar, se reservarán automáticamente los repuestos presupuestados en el inventario y la orden pasará a estado «En Reparación» en el Taller.';
            btnConfirm.style.backgroundColor = '#2563EB';
            btnConfirm.textContent = '✓ Sí, confirmar aprobación';
        } else {
            titulo.textContent = '¿Confirmar rechazo del presupuesto?';
            aviso.style.backgroundColor = '#FEF2F2';
            aviso.style.border = '1px solid #FECACA';
            aviso.style.color = '#B91C1C';
            aviso.textContent = 'No se reservarán repuestos y la orden volverá al Taller para preparar la devolución del equipo sin reparación.';
            btnConfirm.style.backgroundColor = '#DC2626';
            btnConfirm.textContent = 'Sí, confirmar rechazo';
        }

        document.getElementById('modalConfirmarDecisionPresupuesto').classList.add('open');
    }

    function cerrarModalConfirmarDecision() {
        document.getElementById('modalConfirmarDecisionPresupuesto')?.classList.remove('open');
        accionPendientePresupuesto = null;
    }

    function confirmarEnvioDecisionPresupuesto() {
        const form = document.getElementById('formDecisionPresupuesto');
        if (!form || !accionPendientePresupuesto) return;

        const btnConfirm = document.getElementById('mcdBtnConfirmar');
        if (btnConfirm) {
            btnConfirm.disabled = true;
            btnConfirm.style.opacity = '0.65';
            btnConfirm.style.cursor = 'not-allowed';
        }

        form.action = accionPendientePresupuesto === 'rechazar'
            ? urlRechazarPresupuesto
            : urlAprobarPresupuesto;
        form.submit();
    }

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') {
            cerrarModalConfirmarDecision();
        }
    });
</script>
@endpush
@endif
