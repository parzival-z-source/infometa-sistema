@extends('layouts.app')

@section('title', ($tab === 'historial' ? 'Historial y Versiones de Presupuestos' : 'Autorización de Presupuestos') . ' — InfoMeta')
@section('breadcrumb-parent', 'Ventas')
@section('breadcrumb-current', $tab === 'historial' ? 'Autorización de Presupuestos › Historial y Versiones' : 'Autorización de Presupuestos')

@section('content')
    <style>
        .pres-page {
            display: flex;
            flex-direction: column;
            gap: 20px;
        }

        /* Encabezado + Switch Segmentado */
        .pres-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
            flex-wrap: wrap;
        }

        .pres-title {
            font-size: 28px;
            font-weight: 700;
            color: #172333;
            line-height: 1.2;
            letter-spacing: -0.02em;
        }

        .pres-subtitle {
            font-size: 13px;
            color: #697586;
            margin-top: 4px;
        }

        .pres-segmented {
            background-color: #E5E9EF;
            padding: 4px;
            border-radius: 9px;
            display: inline-flex;
            align-items: center;
            gap: 4px;
        }

        .pres-seg-link {
            padding: 8px 14px;
            border-radius: 7px;
            font-size: 13px;
            font-weight: 600;
            color: #475569;
            text-decoration: none;
            transition: all 0.15s ease;
            white-space: nowrap;
        }

        .pres-seg-link.active {
            background-color: #FFFFFF;
            color: #1E3A5F;
            box-shadow: 0 1px 2px rgba(0, 0, 0, 0.06);
        }

        /* Tarjetas y Tabla */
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

        .pres-card-body {
            padding: 20px 22px;
            display: flex;
            flex-direction: column;
            gap: 16px;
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

        .pres-row-selected {
            background-color: #EFF6FF !important;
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
        .pres-pill-neutral { background: #F1F5F9; color: #64748B; }
        .pres-pill-blue { background: #DBEAFE; color: #1D4ED8; }

        /* Grid inferior Pendientes */
        .pres-detail-grid {
            display: grid;
            grid-template-columns: minmax(0, 1fr) 400px;
            gap: 24px;
            align-items: start;
        }

        .pres-col-stack {
            display: flex;
            flex-direction: column;
            gap: 18px;
            min-width: 0;
        }

        .pres-meta-2 {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 14px;
        }

        .pres-kicker {
            font-size: 10.5px;
            font-weight: 700;
            color: #697586;
            letter-spacing: 0.5px;
            text-transform: uppercase;
        }

        .pres-diag-box {
            background-color: #F8FAFC;
            border: 1px solid #E5E9EF;
            border-radius: 8px;
            padding: 13px 15px;
            font-size: 13px;
            color: #334155;
            line-height: 1.5;
        }

        .pres-info-blue {
            background-color: #EFF6FF;
            border: 1px solid #D8E7FD;
            border-radius: 8px;
            padding: 12px 14px;
            color: #2457AC;
            font-size: 12px;
            line-height: 1.45;
        }

        /* Tarjetas radio decisión */
        .pres-dec-card {
            width: 100%;
            padding: 13px 14px;
            border-radius: 9px;
            border: 1px solid #E5E9EF;
            background-color: #FFFFFF;
            display: flex;
            align-items: center;
            gap: 12px;
            cursor: pointer;
            text-align: left;
            font-family: var(--font-sans);
            transition: all 0.15s ease;
        }

        .pres-dec-circle {
            width: 22px;
            height: 22px;
            border-radius: 9999px;
            border: 1.5px solid #CBD5E1;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 12px;
            font-weight: 700;
            color: transparent;
            flex-shrink: 0;
        }

        .pres-dec-card.accept-active {
            background-color: #ECFDF3;
            border: 1.5px solid #16A34A;
        }

        .pres-dec-card.accept-active .pres-dec-circle {
            background-color: #16A34A;
            border-color: #16A34A;
            color: #FFFFFF;
        }

        .pres-dec-card.reject-active {
            background-color: #FEF2F2;
            border: 1.5px solid #DC2626;
        }

        .pres-dec-card.reject-active .pres-dec-circle {
            background-color: #DC2626;
            border-color: #DC2626;
            color: #FFFFFF;
        }

        /* Trazabilidad de versiones */
        .pres-ver-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 20px;
        }

        .pres-ver-card {
            border-radius: 10px;
            padding: 18px 20px;
            display: flex;
            flex-direction: column;
            gap: 12px;
        }

        .pres-ver-card.prev {
            background-color: #F8FAFC;
            border: 1px solid #E5E9EF;
        }

        .pres-ver-card.current {
            background-color: #EFF6FF;
            border: 1px solid #BFDBFE;
        }

        @media (max-width: 1024px) {
            .pres-detail-grid,
            .pres-meta-2 {
                grid-template-columns: 1fr;
            }
        }
    </style>

    <div class="pres-page">
        <!-- Encabezado con Switch de Pestañas -->
        <div class="pres-header">
            <div>
                <h1 class="pres-title">
                    {{ $tab === 'historial' ? 'Historial y Versiones de Presupuestos' : 'Autorización de Presupuestos' }}
                </h1>
                <p class="pres-subtitle">
                    {{ $tab === 'historial'
                        ? 'Consulta las decisiones registradas por los clientes y la trazabilidad completa de versiones (v1, v2, v3...).'
                        : 'Revisa los diagnósticos técnicos emitidos por Taller y registra la aceptación o rechazo del cliente.' }}
                </p>
            </div>

            <nav class="pres-segmented" aria-label="Vistas de presupuestos">
                <a href="{{ route('preventa.presupuestos', ['tab' => 'pendientes']) }}" class="pres-seg-link {{ $tab === 'pendientes' ? 'active' : '' }}">
                    Pendientes ({{ $countPendientes }})
                </a>
                <a href="{{ route('preventa.presupuestos', ['tab' => 'historial']) }}" class="pres-seg-link {{ $tab === 'historial' ? 'active' : '' }}">
                    Historial y Versiones ({{ $countHistorial }})
                </a>
            </nav>
        </div>

        @if ($tab === 'pendientes')
            <!-- PESTAÑA 1: PENDIENTES -->
            <section class="pres-card">
                <div class="pres-card-header">
                    <span style="font-size: 15px; font-weight: 600; color: #172333;">Presupuestos pendientes de respuesta</span>
                    <span style="font-size: 12.5px; color: #697586; font-weight: 500;">{{ $pendientes->count() }} registros activos</span>
                </div>

                <div class="table-responsive">
                    <table class="pres-table">
                        <thead>
                            <tr>
                                <th>Nro. REP</th>
                                <th>Cliente</th>
                                <th>Equipo</th>
                                <th>Emisión</th>
                                <th>Importe Total</th>
                                <th>Estado</th>
                                <th style="text-align: right;">Acción</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($pendientes as $p)
                                @php
                                    $esSel = $presupuestoSeleccionado && $presupuestoSeleccionado->id_presupuesto === $p->id_presupuesto;
                                @endphp
                                <tr class="{{ $esSel ? 'pres-row-selected' : '' }}">
                                    <td>
                                        <div class="code-mono" style="color: #2264E5; font-weight: 700;">{{ $p->codigo_rep }}</div>
                                        <div style="font-size: 11px; color: #697586;">Versión {{ $p->version }}</div>
                                    </td>
                                    <td>
                                        <div style="font-weight: 600; color: #172333;">{{ $p->reparacion?->cliente?->nombre_razon_social }}</div>
                                        <div class="code-mono" style="font-size: 11px; color: #697586;">CI/NIT: {{ $p->reparacion?->cliente?->ci_nit }}</div>
                                    </td>
                                    <td style="max-width: 240px; color: #334155;">{{ \Illuminate\Support\Str::limit($p->reparacion?->equipo_descripcion, 60) }}</td>
                                    <td>
                                        <div style="color: #172333;">{{ $p->fecha_hora->format('d/m/Y') }}</div>
                                        <div style="font-size: 11px; color: #697586;">{{ $p->fecha_hora->format('H:i') }}</div>
                                    </td>
                                    <td style="font-weight: 700; color: #172333; white-space: nowrap;">
                                        Bs. {{ number_format((float) $p->total_bs, 2, ',', '.') }}
                                    </td>
                                    <td>
                                        <span class="pres-pill pres-pill-amber">● Pendiente de Autorización</span>
                                    </td>
                                    <td style="text-align: right;">
                                        @if ($esSel)
                                            <a href="#panel-revision-presupuesto" class="btn btn-sm" style="background: #2264E5; color: #FFFFFF; border: none;">
                                                En revisión
                                            </a>
                                        @else
                                            <a href="{{ route('preventa.presupuestos', ['tab' => 'pendientes', 'presupuesto' => $p->id_presupuesto]) }}#panel-revision-presupuesto" class="btn btn-secondary btn-sm">
                                                Revisar
                                            </a>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" style="text-align: center; padding: 32px; color: #697586;">
                                        No existen presupuestos pendientes de autorización en este momento.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>

            @if ($presupuestoSeleccionado)
                @php
                    $repSel = $presupuestoSeleccionado->reparacion;
                    $cliSel = $repSel?->cliente;
                    $urlAprobarSel = route('preventa.presupuestos.aprobar', $presupuestoSeleccionado->id_presupuesto);
                    $urlRechazarSel = route('preventa.presupuestos.rechazar', $presupuestoSeleccionado->id_presupuesto);
                @endphp

                <div id="panel-revision-presupuesto" class="pres-detail-grid">
                    <!-- Columna Izquierda -->
                    <div class="pres-col-stack">
                        <!-- Tarjeta Diagnóstico Técnico -->
                        <section class="pres-card">
                            <div class="pres-card-header">
                                <h2 style="font-size: 15.5px; font-weight: 600; color: #172333;">Diagnóstico Técnico</h2>
                                <span class="pres-pill pres-pill-neutral">Solo lectura</span>
                            </div>

                            <div class="pres-card-body">
                                <div class="pres-meta-2">
                                    <div>
                                        <div class="pres-kicker">ORDEN / RECEPCIÓN</div>
                                        <div class="code-mono" style="font-size: 14px; font-weight: 700; color: #2264E5; margin-top: 3px;">{{ $presupuestoSeleccionado->codigo_rep }}</div>
                                        <div style="font-size: 12px; color: #697586;">Recibido: {{ $repSel?->fecha_ingreso?->format('d/m/Y H:i') }}</div>
                                    </div>
                                    <div>
                                        <div class="pres-kicker">PRESUPUESTO</div>
                                        <div style="font-size: 14px; font-weight: 600; color: #172333; margin-top: 3px;">Versión {{ $presupuestoSeleccionado->version }} · {{ $presupuestoSeleccionado->fecha_hora->format('d/m/Y H:i') }}</div>
                                        <div style="font-size: 12px; color: #697586;">Técnico: {{ $repSel?->tecnico?->nombre_completo ?? 'Taller Técnico' }}</div>
                                    </div>
                                </div>

                                <div class="pres-meta-2" style="padding-top: 12px; border-top: 1px solid #EEF2F6;">
                                    <div>
                                        <div class="pres-kicker">CLIENTE</div>
                                        <div style="font-size: 13.5px; font-weight: 600; color: #172333; margin-top: 3px;">{{ $cliSel?->nombre_razon_social }}</div>
                                        <div style="font-size: 12px; color: #697586;">
                                            CI/NIT: {{ $cliSel?->ci_nit }} · Tel: {{ $cliSel?->telefono ?: '—' }}
                                            @if ($cliSel?->correo)
                                                · {{ $cliSel->correo }}
                                            @endif
                                        </div>
                                    </div>
                                    <div>
                                        <div class="pres-kicker">EQUIPO Y ACCESORIOS</div>
                                        <div style="font-size: 13.5px; font-weight: 600; color: #172333; margin-top: 3px;">{{ $repSel?->equipo_descripcion }}</div>
                                        <div style="font-size: 12px; color: #697586;">{{ $repSel?->accesorios_recibidos ?: 'Sin accesorios adicionales.' }}</div>
                                    </div>
                                </div>

                                <div>
                                    <div class="pres-kicker" style="margin-bottom: 6px;">FALLA REPORTADA</div>
                                    <div class="pres-diag-box">{{ $repSel?->falla_reportada ?: '—' }}</div>
                                </div>

                                <div>
                                    <div class="pres-kicker" style="margin-bottom: 6px;">DIAGNÓSTICO Y TRABAJO PROPUESTO</div>
                                    <div class="pres-diag-box">{{ $repSel?->diagnostico ?: 'Sin detalle técnico registrado.' }}</div>
                                </div>
                            </div>
                        </section>

                        <!-- Tarjeta Repuestos Propuestos -->
                        <section class="pres-card">
                            <div class="pres-card-header">
                                <h2 style="font-size: 15.5px; font-weight: 600; color: #172333;">Repuestos Propuestos</h2>
                                <span style="font-size: 12.5px; color: #697586; font-weight: 600;">
                                    {{ $presupuestoSeleccionado->detallesRepuestos->count() }} {{ $presupuestoSeleccionado->detallesRepuestos->count() === 1 ? 'repuesto' : 'repuestos' }}
                                </span>
                            </div>

                            <div class="table-responsive">
                                <table class="pres-table">
                                    <thead>
                                        <tr>
                                            <th>Producto / SKU</th>
                                            <th style="text-align: center;">Cant.</th>
                                            <th style="text-align: right;">Precio Unit.</th>
                                            <th style="text-align: right;">Subtotal</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @forelse ($presupuestoSeleccionado->detallesRepuestos as $det)
                                            @php
                                                $subDet = (float) $det->precio_unitario_bs * (int) $det->cantidad;
                                                $dispDet = (int) ($det->producto?->stock_disponible ?? 0);
                                            @endphp
                                            <tr>
                                                <td>
                                                    <div style="font-weight: 600; color: #172333;">{{ $det->producto?->nombre ?? $det->sku }}</div>
                                                    <div style="font-size: 11px; color: #697586;">
                                                        <span class="code-mono">{{ $det->sku }}</span> ·
                                                        <span style="color: {{ $dispDet >= $det->cantidad ? '#167647' : '#B91C1C' }}; font-weight: 600;">
                                                            Disp: {{ $dispDet }}
                                                        </span>
                                                    </div>
                                                </td>
                                                <td style="text-align: center; font-weight: 600;">{{ $det->cantidad }}</td>
                                                <td style="text-align: right;">Bs. {{ number_format((float) $det->precio_unitario_bs, 2, ',', '.') }}</td>
                                                <td style="text-align: right; font-weight: 600; color: #172333;">Bs. {{ number_format($subDet, 2, ',', '.') }}</td>
                                            </tr>
                                        @empty
                                            <tr>
                                                <td colspan="4" style="text-align: center; padding: 20px; color: #697586;">
                                                    Este presupuesto contempla únicamente mano de obra técnica (sin repuestos).
                                                </td>
                                            </tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>

                            <div class="pres-card-body" style="padding-top: 14px;">
                                <div class="pres-info-blue">
                                    <strong>Reserva de inventario:</strong> Los repuestos aún no están reservados ni descontados; se reservarán en inventario al aprobar este presupuesto.
                                </div>
                            </div>
                        </section>
                    </div>

                    <!-- Columna Derecha (400px) -->
                    <aside class="pres-col-stack">
                        <!-- Tarjeta Resumen del Presupuesto -->
                        <section class="pres-card">
                            <div class="pres-card-header">
                                <h2 style="font-size: 15.5px; font-weight: 600; color: #172333;">Resumen del Presupuesto</h2>
                                <span class="pres-pill pres-pill-blue">{{ $presupuestoSeleccionado->version }}</span>
                            </div>

                            <div class="pres-card-body">
                                <div style="display: flex; flex-direction: column; gap: 10px; font-size: 13px; color: #475569;">
                                    <div style="display: flex; justify-content: space-between;">
                                        <span>Repuestos propuestos</span>
                                        <strong style="color: #172333;">Bs. {{ number_format((float) $presupuestoSeleccionado->costo_repuestos_bs, 2, ',', '.') }}</strong>
                                    </div>
                                    <div style="display: flex; justify-content: space-between;">
                                        <span>Mano de obra técnica</span>
                                        <strong style="color: #172333;">Bs. {{ number_format((float) $presupuestoSeleccionado->costo_mano_obra_bs, 2, ',', '.') }}</strong>
                                    </div>
                                </div>

                                <div style="background: #F8FAFC; border: 1px solid #E5E9EF; border-radius: 10px; padding: 14px 16px; display: flex; align-items: center; justify-content: space-between; gap: 10px;">
                                    <span style="font-size: 13px; font-weight: 600; color: #475569;">Importe total estimado</span>
                                    <span style="font-size: 24px; font-weight: 700; color: #172333;">
                                        Bs. {{ number_format((float) $presupuestoSeleccionado->total_bs, 2, ',', '.') }}
                                    </span>
                                </div>

                                <div style="font-size: 11.5px; color: #697586; line-height: 1.45;">
                                    <strong>Condiciones:</strong> Todo costo adicional requiere una nueva versión y autorización del cliente.
                                </div>
                            </div>
                        </section>

                        <!-- Tarjeta Registrar Decisión del Cliente -->
                        <section class="pres-card">
                            <div class="pres-card-header">
                                <h2 style="font-size: 15.5px; font-weight: 600; color: #172333;">Registrar Decisión del Cliente</h2>
                                <span class="code-mono" style="padding: 4px 10px; border-radius: 9999px; background: #EFF6FF; color: #2264E5; font-size: 11px; font-weight: 700;">
                                    {{ $presupuestoSeleccionado->codigo_rep }} · {{ $presupuestoSeleccionado->version }}
                                </span>
                            </div>

                            <form
                                id="formDecisionCliente"
                                method="POST"
                                action="{{ $urlAprobarSel }}"
                                data-url-aprobar="{{ $urlAprobarSel }}"
                                data-url-rechazar="{{ $urlRechazarSel }}"
                                class="pres-card-body"
                            >
                                @csrf
                                <input type="hidden" id="dec_tipo" value="aprobar" />

                                <div class="form-group">
                                    <label class="form-label">Respuesta del cliente *</label>
                                    <div style="display: flex; flex-direction: column; gap: 8px;">
                                        <button type="button" id="btnDecAprobar" class="pres-dec-card accept-active" onclick="seleccionarDecisionCliente('aprobar')">
                                            <span class="pres-dec-circle">✓</span>
                                            <div>
                                                <div id="lblDecAprobar" style="font-size: 13px; font-weight: 700; color: #166534;">Cliente Acepta Presupuesto</div>
                                                <div style="font-size: 11px; color: #15803D;">Reserva repuestos en inventario y habilita reparación.</div>
                                            </div>
                                        </button>

                                        <button type="button" id="btnDecRechazar" class="pres-dec-card" onclick="seleccionarDecisionCliente('rechazar')">
                                            <span class="pres-dec-circle">✕</span>
                                            <div>
                                                <div id="lblDecRechazar" style="font-size: 13px; font-weight: 600; color: #334155;">Cliente Rechaza Presupuesto</div>
                                                <div style="font-size: 11px; color: #697586;">Sin reserva de stock; retorna a Taller para devolución.</div>
                                            </div>
                                        </button>
                                    </div>
                                </div>

                                <div class="form-group">
                                    <label for="dec_medio" class="form-label">Medio de comunicación *</label>
                                    <select id="dec_medio" name="medio_comunicacion" class="input-control" required>
                                        <option value="Llamada telefónica" @selected(old('medio_comunicacion') === 'Llamada telefónica')>Llamada telefónica</option>
                                        <option value="WhatsApp" @selected(old('medio_comunicacion') === 'WhatsApp')>WhatsApp</option>
                                        <option value="Presencial" @selected(old('medio_comunicacion') === 'Presencial')>Presencial</option>
                                        <option value="Correo electrónico" @selected(old('medio_comunicacion') === 'Correo electrónico')>Correo electrónico</option>
                                    </select>
                                </div>

                                <div class="form-group">
                                    <label for="dec_obs" class="form-label">
                                        Observaciones <span id="lblObsReq" style="color: #697586; font-weight: 400;">(opcional)</span>
                                    </label>
                                    <textarea
                                        id="dec_obs"
                                        name="observacion_cliente"
                                        class="input-control"
                                        style="min-height: 86px; height: auto; padding: 10px 12px;"
                                        placeholder="Registra la confirmación o motivo informado por el cliente..."
                                    >{{ old('observacion_cliente') }}</textarea>
                                </div>

                                <div style="display: grid; grid-template-columns: 1fr 1.4fr; gap: 10px;">
                                    <button
                                        type="button"
                                        class="btn"
                                        style="background: #F3F4F6; color: #374151; border: none; height: 42px;"
                                        onclick="resetDecisionForm()"
                                    >
                                        Cancelar
                                    </button>
                                    <button
                                        id="btnSubmitDecision"
                                        type="submit"
                                        class="btn"
                                        style="background: #2264E5; color: #FFFFFF; border: none; height: 42px; font-weight: 600;"
                                    >
                                        Registrar Decisión
                                    </button>
                                </div>
                            </form>
                        </section>
                    </aside>
                </div>
            @endif
        @else
            <!-- PESTAÑA 2: HISTORIAL Y VERSIONES -->
            <section class="pres-card">
                <form method="GET" action="{{ route('preventa.presupuestos') }}" style="padding: 16px 22px; border-bottom: 1px solid #E5E9EF; display: flex; align-items: center; gap: 10px; flex-wrap: wrap;">
                    <input type="hidden" name="tab" value="historial" />
                    <input
                        type="text"
                        name="q"
                        value="{{ request('q') }}"
                        class="input-control"
                        style="flex: 1; min-width: 240px;"
                        placeholder="Buscar por código REP, cliente o CI/NIT..."
                    />
                    <select name="decision" class="input-control" style="width: auto;" onchange="this.form.submit()">
                        <option value="">Todas las decisiones</option>
                        <option value="Aprobado" @selected(request('decision') === 'Aprobado')>Aprobado</option>
                        <option value="Rechazado" @selected(request('decision') === 'Rechazado')>Rechazado</option>
                    </select>
                    <input
                        type="month"
                        name="mes"
                        value="{{ request('mes') }}"
                        class="input-control"
                        style="width: auto;"
                        onchange="this.form.submit()"
                    />
                    <button type="submit" class="btn btn-secondary btn-sm">Filtrar</button>
                    @if (request()->hasAny(['q', 'decision', 'mes']))
                        <a href="{{ route('preventa.presupuestos', ['tab' => 'historial']) }}" class="btn btn-secondary btn-sm">Limpiar</a>
                    @endif
                </form>

                <div class="table-responsive">
                    <table class="pres-table">
                        <thead>
                            <tr>
                                <th>Orden / Versión</th>
                                <th>Cliente</th>
                                <th>Equipo / Motivo</th>
                                <th>Fecha Decisión</th>
                                <th>Importe</th>
                                <th>Medio</th>
                                <th>Estado</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($historialDecisiones as $h)
                                @php
                                    $esVigente = ($ultimaVersionPorRep[$h->codigo_rep] ?? 0) === (int) $h->id_presupuesto;
                                    $esTrazaActiva = $trazaCodigoActivo === $h->codigo_rep;
                                    $urlTraza = route('preventa.presupuestos', array_merge(request()->query(), ['tab' => 'historial', 'traza' => $h->codigo_rep])) . '#panel-traza-versiones';
                                @endphp
                                <tr
                                    class="{{ $esTrazaActiva ? 'pres-row-selected' : '' }}"
                                    style="cursor: pointer;"
                                    data-href="{{ $urlTraza }}"
                                    onclick="window.location.href = this.dataset.href"
                                >
                                    <td>
                                        <div class="code-mono" style="color: #2264E5; font-weight: 700;">{{ $h->codigo_rep }}</div>
                                        <span class="pres-pill {{ $esVigente ? 'pres-pill-blue' : 'pres-pill-neutral' }}" style="margin-top: 3px; padding: 2px 8px; font-size: 10.5px;">
                                            {{ $h->version }} · {{ $esVigente ? 'Vigente' : 'Anterior' }}
                                        </span>
                                    </td>
                                    <td>
                                        <div style="font-weight: 600; color: #172333;">{{ $h->reparacion?->cliente?->nombre_razon_social }}</div>
                                        <div class="code-mono" style="font-size: 11px; color: #697586;">{{ $h->reparacion?->cliente?->ci_nit }}</div>
                                    </td>
                                    <td style="max-width: 240px;">
                                        <div style="font-weight: 600; color: #172333;">{{ \Illuminate\Support\Str::limit($h->reparacion?->equipo_descripcion, 48) }}</div>
                                        <div style="font-size: 11px; color: #697586;">{{ \Illuminate\Support\Str::limit($h->observacion_cliente, 55) }}</div>
                                    </td>
                                    <td>
                                        <div style="color: #172333;">{{ $h->fecha_decision?->format('d/m/Y H:i') ?? '—' }}</div>
                                        <div style="font-size: 11px; color: #697586;">{{ $h->asesorDecision?->nombre_completo ?? '—' }}</div>
                                    </td>
                                    <td style="font-weight: 700; color: #172333; white-space: nowrap;">
                                        Bs. {{ number_format((float) $h->total_bs, 2, ',', '.') }}
                                    </td>
                                    <td style="color: #475569;">{{ $h->medio_comunicacion ?: '—' }}</td>
                                    <td>
                                        @if ($h->estado === 'Aprobado')
                                            <span class="pres-pill pres-pill-ok">● Aprobado</span>
                                        @else
                                            <span class="pres-pill pres-pill-danger">● Rechazado</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" style="text-align: center; padding: 32px; color: #697586;">
                                        No se encontraron decisiones registradas con los filtros aplicados.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>

            <!-- Tarjeta Inferior: Trazabilidad de Versiones -->
            @if ($trazaRep)
                <section id="panel-traza-versiones" class="pres-card">
                    <div class="pres-card-header">
                        <div style="display: flex; align-items: center; gap: 10px; flex-wrap: wrap;">
                            <h2 style="font-size: 16px; font-weight: 600; color: #172333;">Trazabilidad de Versiones</h2>
                            <span style="padding: 4px 12px; border-radius: 9999px; background: #EFF6FF; color: #2264E5; font-size: 12px; font-weight: 600;">
                                <span class="code-mono">{{ $trazaRep->codigo_rep }}</span> · {{ $trazaRep->cliente?->nombre_razon_social }}
                            </span>
                        </div>
                        <span style="font-size: 12px; color: #697586; font-weight: 500;">
                            {{ $trazaRep->presupuestos->count() }} {{ $trazaRep->presupuestos->count() === 1 ? 'versión registrada' : 'versiones registradas' }} · Solo lectura
                        </span>
                    </div>

                    <div class="pres-card-body">
                        <div class="pres-ver-grid">
                            @php
                                $totalPrevio = null;
                                $ultimaIdTraza = $trazaRep->presupuestos->last()?->id_presupuesto;
                            @endphp
                            @foreach ($trazaRep->presupuestos as $idx => $ver)
                                @php
                                    $esUltima = $ver->id_presupuesto === $ultimaIdTraza;
                                    $totalActual = (float) $ver->total_bs;
                                    $diferencia = $totalPrevio !== null ? round($totalActual - $totalPrevio, 2) : null;
                                    $totalPrevio = $totalActual;
                                @endphp
                                <div class="pres-ver-card {{ $esUltima ? 'current' : 'prev' }}">
                                    <div style="display: flex; align-items: center; justify-content: space-between; gap: 8px; flex-wrap: wrap;">
                                        <span style="font-size: 14.5px; font-weight: 700; color: {{ $esUltima ? '#1D4ED8' : '#172333' }};">
                                            Versión {{ $ver->version }} ({{ $idx === 0 ? 'Inicial' : ($esUltima ? 'Actualización vigente' : 'Revisión') }})
                                        </span>
                                        <span class="pres-pill {{ $ver->estado === 'Aprobado' ? 'pres-pill-ok' : ($ver->estado === 'Rechazado' ? 'pres-pill-danger' : 'pres-pill-amber') }}">
                                            ● {{ $ver->estado }}
                                        </span>
                                    </div>

                                    <div style="font-size: 12px; color: #697586;">
                                        Emisión: {{ $ver->fecha_hora->format('d/m/Y H:i') }}
                                        @if ($ver->fecha_decision)
                                            · Decisión: {{ $ver->fecha_decision->format('d/m/Y H:i') }}
                                        @endif
                                        @if ($ver->medio_comunicacion)
                                            · {{ $ver->medio_comunicacion }}
                                        @endif
                                    </div>

                                    <div style="display: flex; flex-direction: column; gap: 4px; font-size: 12.5px; color: #334155;">
                                        @foreach ($ver->detallesRepuestos as $dr)
                                            <div style="display: flex; justify-content: space-between; gap: 8px;">
                                                <span>{{ $dr->producto?->nombre ?? $dr->sku }} (×{{ $dr->cantidad }})</span>
                                                <span class="code-mono">Bs. {{ number_format((float) $dr->precio_unitario_bs * $dr->cantidad, 2, ',', '.') }}</span>
                                            </div>
                                        @endforeach
                                        <div style="display: flex; justify-content: space-between; gap: 8px; color: #475569;">
                                            <span>Mano de obra técnica</span>
                                            <span class="code-mono">Bs. {{ number_format((float) $ver->costo_mano_obra_bs, 2, ',', '.') }}</span>
                                        </div>
                                    </div>

                                    @if ($ver->observacion_cliente)
                                        <div style="font-size: 11.5px; color: #475569; font-style: italic;">
                                            "{{ $ver->observacion_cliente }}"
                                        </div>
                                    @endif

                                    <div style="margin-top: auto; padding-top: 10px; border-top: 1px solid {{ $esUltima ? '#BFDBFE' : '#E5E9EF' }}; display: flex; justify-content: space-between; align-items: baseline; gap: 8px; flex-wrap: wrap;">
                                        <span style="font-size: 12.5px; font-weight: 600; color: {{ $esUltima ? '#1D4ED8' : '#475569' }};">
                                            {{ $esUltima && $ver->estado === 'Aprobado' ? "Total autorizado {$ver->version}:" : "Total {$ver->version}:" }}
                                        </span>
                                        <div style="text-align: right;">
                                            <div style="font-size: 16px; font-weight: 700; color: {{ $esUltima ? '#1D4ED8' : '#172333' }};">
                                                Bs. {{ number_format($totalActual, 2, ',', '.') }}
                                            </div>
                                            @if ($diferencia !== null)
                                                <div style="font-size: 11px; font-weight: 600; color: {{ $diferencia >= 0 ? '#1D4ED8' : '#167647' }};">
                                                    {{ $diferencia >= 0 ? '+' : '' }}Bs. {{ number_format($diferencia, 2, ',', '.') }} respecto a la versión anterior
                                                </div>
                                            @endif
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </section>
            @endif
        @endif
    </div>

    <!-- MODALES DE RESULTADO (APROBADO / RECHAZADO) -->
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

                    <!-- Caja resumen #F8FAFC -->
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
                            <div class="pres-kicker">DECISIÓN CONSERVADA</div>
                            <div style="font-weight: 600; color: {{ $esAprobado ? '#25815F' : '#C23D3D' }}; margin-top: 2px;">
                                {{ $esAprobado ? 'Aceptación del cliente' : 'Rechazo del cliente' }}
                            </div>
                        </div>
                        <div>
                            <div class="pres-kicker">FECHA Y HORA DEL REGISTRO</div>
                            <div class="code-mono" style="color: #334155; margin-top: 2px;">{{ $decRes['fecha_hora'] }}</div>
                        </div>
                        <div>
                            <div class="pres-kicker">ASESOR RESPONSABLE</div>
                            <div style="color: #334155; margin-top: 2px;">{{ $decRes['asesor'] }}</div>
                        </div>
                        <div style="grid-column: 1 / -1;">
                            <div class="pres-kicker">MEDIO DE COMUNICACIÓN</div>
                            <div style="font-weight: 600; color: #334155; margin-top: 2px;">{{ $decRes['medio_comunicacion'] }}</div>
                        </div>
                    </div>

                    @if ($esAprobado)
                        <div style="background: #EFF6FF; border: 1px solid #D8E7FD; border-radius: 8px; padding: 12px 14px; color: #2457AC; font-size: 12px; text-align: left; line-height: 1.45;">
                            La aprobación reserva los repuestos en inventario, pero no equivale a un pago ni genera descuento definitivo (SAL).
                        </div>
                    @else
                        <div style="background: #FFF3F3; border: 1px solid #FECACA; border-radius: 8px; padding: 12px 14px; color: #B91C1C; font-size: 12px; text-align: left; line-height: 1.45;">
                            No se autoriza importe alguno. La intervención con costo queda bloqueada y no se reservaron repuestos en inventario.
                        </div>
                    @endif

                    <button
                        type="button"
                        class="btn"
                        style="width: 100%; height: 42px; background: #2264E5; color: #FFFFFF; border: none; border-radius: 8px; font-weight: 600;"
                        onclick="document.getElementById('modalResultadoPresupuesto').classList.remove('open')"
                    >
                        Volver a Presupuestos
                    </button>
                </div>
            </div>
        </div>
    @endif
@endsection

@push('scripts')
<script>
    function seleccionarDecisionCliente(tipo) {
        const form = document.getElementById('formDecisionCliente');
        if (!form) return;

        const esRechazo = tipo === 'rechazar';
        document.getElementById('dec_tipo').value = tipo;
        form.action = esRechazo ? form.dataset.urlRechazar : form.dataset.urlAprobar;

        const btnAp = document.getElementById('btnDecAprobar');
        const btnRec = document.getElementById('btnDecRechazar');
        const lblAp = document.getElementById('lblDecAprobar');
        const lblRec = document.getElementById('lblDecRechazar');
        const obs = document.getElementById('dec_obs');
        const lblObsReq = document.getElementById('lblObsReq');
        const btnSubmit = document.getElementById('btnSubmitDecision');

        btnAp.classList.toggle('accept-active', !esRechazo);
        btnRec.classList.toggle('reject-active', esRechazo);

        lblAp.style.color = !esRechazo ? '#166534' : '#334155';
        lblRec.style.color = esRechazo ? '#B91C1C' : '#334155';

        obs.required = esRechazo;
        lblObsReq.textContent = esRechazo ? '* (obligatorio al rechazar)' : '(opcional)';
        lblObsReq.style.color = esRechazo ? '#DC2626' : '#697586';

        btnSubmit.style.backgroundColor = esRechazo ? '#DC2626' : '#2264E5';
        btnSubmit.textContent = esRechazo ? 'Registrar Rechazo' : 'Registrar Decisión';
    }

    function resetDecisionForm() {
        const form = document.getElementById('formDecisionCliente');
        if (!form) return;
        form.reset();
        seleccionarDecisionCliente('aprobar');
    }
</script>
@endpush
