@extends('layouts.app')

@section('title', 'Detalle de Movimiento · ID ' . $idFormateado . ' — InfoMeta')
@section('breadcrumb-parent', 'Panel de Administrador / Reportes y Auditoría')
@section('breadcrumb-current', 'Detalle ID ' . $idFormateado)

@section('content')
    @php
        $mesesCortos = ['ene', 'feb', 'mar', 'abr', 'may', 'jun', 'jul', 'ago', 'sep', 'oct', 'nov', 'dic'];
        $fechaExacta = $movimiento->fecha_hora
            ? $movimiento->fecha_hora->format('d') . ' ' . $mesesCortos[(int) $movimiento->fecha_hora->format('n') - 1] . ' ' . $movimiento->fecha_hora->format('Y') . ', ' . $movimiento->fecha_hora->format('H:i:s') . ' BOT'
            : '—';
        $ubicacionUsuario = $movimiento->usuario?->ubicacion ?: 'Alto San Pedro · Santa Cruz';
    @endphp

    <style>
        .det-page {
            display: flex;
            flex-direction: column;
            gap: 20px;
        }

        .det-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 16px;
            flex-wrap: wrap;
        }

        .det-title-row {
            display: flex;
            align-items: center;
            gap: 12px;
            flex-wrap: wrap;
        }

        .det-title {
            font-size: 26px;
            font-weight: 700;
            color: #172333;
            letter-spacing: -0.02em;
            line-height: 1.2;
        }

        .det-action-pill {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 5px 12px;
            border-radius: 999px;
            font-size: 12px;
            font-weight: 600;
        }

        .det-subtitle {
            margin-top: 4px;
            font-size: 13px;
            color: #697586;
            line-height: 1.5;
        }

        .det-actions {
            display: flex;
            align-items: center;
            gap: 10px;
            flex-wrap: wrap;
        }

        .det-btn-back {
            height: 40px;
            padding: 0 14px;
            border-radius: 8px;
            border: 1px solid #D1D5DB;
            background-color: #FFFFFF;
            color: #374151;
            font-size: 13px;
            font-weight: 600;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }

        .det-btn-back:hover {
            background-color: #F8FAFC;
        }

        .det-btn-print {
            height: 40px;
            padding: 0 16px;
            border-radius: 8px;
            border: none;
            background-color: #2563EB;
            color: #FFFFFF;
            font-size: 13px;
            font-weight: 600;
            font-family: inherit;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            cursor: pointer;
        }

        .det-btn-print:hover {
            background-color: #1D4ED8;
        }

        .det-top-grid {
            display: grid;
            grid-template-columns: 1.25fr 1fr;
            gap: 20px;
            align-items: stretch;
        }

        .det-card {
            background-color: #FFFFFF;
            border: 1px solid #E5E9EF;
            border-radius: 12px;
            overflow: hidden;
            display: flex;
            flex-direction: column;
        }

        .det-card-head {
            padding: 16px 20px;
            border-bottom: 1px solid #E5E9EF;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 10px;
            flex-wrap: wrap;
        }

        .det-card-title {
            font-size: 15px;
            font-weight: 600;
            color: #172333;
        }

        .det-pill-green {
            padding: 4px 10px;
            border-radius: 999px;
            background-color: #ECFDF3;
            color: #167647;
            font-size: 11.5px;
            font-weight: 600;
        }

        .det-pill-blue {
            padding: 4px 10px;
            border-radius: 999px;
            background-color: #EFF6FF;
            color: #1D4ED8;
            font-size: 11.5px;
            font-weight: 600;
        }

        .det-card-body {
            padding: 20px;
            display: flex;
            flex-direction: column;
            gap: 16px;
            flex: 1;
        }

        .det-meta-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 16px;
        }

        .det-meta-item {
            display: flex;
            flex-direction: column;
            gap: 4px;
        }

        .det-meta-kicker {
            font-size: 10.5px;
            font-weight: 700;
            letter-spacing: 0.05em;
            color: #697586;
            text-transform: uppercase;
        }

        .det-meta-val {
            font-size: 13.5px;
            font-weight: 600;
            color: #172333;
            line-height: 1.35;
        }

        .det-just-box {
            background-color: #F8FAFC;
            border: 1px solid #E5E9EF;
            border-radius: 10px;
            padding: 14px 16px;
            display: flex;
            flex-direction: column;
            gap: 6px;
        }

        .det-just-text {
            font-size: 13px;
            color: #334155;
            line-height: 1.55;
        }

        /* Respaldo comercial clave-valor */
        .det-kv-list {
            display: flex;
            flex-direction: column;
        }

        .det-kv-row {
            padding: 11px 0;
            border-bottom: 1px solid #EEF2F6;
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 14px;
        }

        .det-kv-row:first-child {
            padding-top: 0;
        }

        .det-kv-row:last-child {
            border-bottom: none;
            padding-bottom: 0;
        }

        .det-kv-key {
            font-size: 12.5px;
            color: #697586;
            flex-shrink: 0;
        }

        .det-kv-val {
            font-size: 12.5px;
            font-weight: 600;
            color: #172333;
            text-align: right;
            line-height: 1.4;
        }

        .det-kv-val.green {
            color: #157448;
        }

        /* Tabla de productos afectados */
        .det-table-wrap {
            width: 100%;
            overflow-x: auto;
        }

        .det-table {
            width: 100%;
            border-collapse: collapse;
            min-width: 720px;
        }

        .det-table thead th {
            background-color: #F8FAFC;
            color: #697586;
            font-size: 11px;
            font-weight: 600;
            padding: 12px 18px;
            border-bottom: 1px solid #E5E9EF;
            text-align: left;
        }

        .det-table tbody td {
            padding: 14px 18px;
            border-bottom: 1px solid #EEF2F6;
            vertical-align: middle;
        }

        .det-table tbody tr:last-child td {
            border-bottom: none;
        }

        .det-table tbody tr.current-row {
            background-color: #FAFCFF;
        }

        .det-prod-name {
            display: block;
            font-size: 13px;
            font-weight: 600;
            color: #172333;
        }

        .det-prod-sku {
            display: block;
            font-size: 11.5px;
            color: #697586;
            font-family: var(--font-mono);
            margin-top: 2px;
        }

        .det-flow-val {
            font-family: var(--font-mono);
            font-size: 13px;
            font-weight: 600;
            color: #172333;
        }

        .det-flow-arrow {
            color: #94A3B8;
            margin: 0 5px;
        }

        /* Recorrido documental */
        .det-trail-grid {
            padding: 20px;
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 14px;
        }

        .det-trail-step {
            background-color: #F8FAFC;
            border: 1px solid #E5E9EF;
            border-radius: 10px;
            padding: 14px 16px;
            display: flex;
            flex-direction: column;
            gap: 6px;
        }

        .det-trail-step.active {
            background-color: #EFF6FF;
            border-color: #2563EB;
        }

        .det-step-top {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 8px;
        }

        .det-step-kicker {
            font-size: 10.5px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            color: #697586;
        }

        .det-trail-step.active .det-step-kicker {
            color: #1D4ED8;
        }

        .det-step-now {
            font-size: 10px;
            font-weight: 700;
            padding: 2px 7px;
            border-radius: 999px;
            background-color: #2563EB;
            color: #FFFFFF;
        }

        .det-step-title {
            font-size: 13px;
            font-weight: 600;
            color: #172333;
        }

        .det-step-code {
            font-size: 12.5px;
            font-weight: 700;
            font-family: var(--font-mono);
            color: #2563EB;
        }

        .det-step-detail {
            font-size: 12px;
            color: #475569;
            line-height: 1.4;
        }

        .det-step-date {
            font-size: 11px;
            color: #697586;
            margin-top: auto;
            padding-top: 4px;
        }

        /* Banner inferior amarillo */
        .det-integrity-banner {
            background-color: #FFFBEB;
            border: 1px solid #FDE68A;
            border-radius: 10px;
            padding: 13px 17px;
            color: #92400E;
            font-size: 12.5px;
            line-height: 1.5;
            display: flex;
            align-items: flex-start;
            gap: 10px;
        }

        @media (max-width: 960px) {
            .det-top-grid {
                grid-template-columns: 1fr;
            }
        }

        @media (max-width: 600px) {
            .det-meta-grid {
                grid-template-columns: 1fr;
            }
        }

        @media print {
            .sidebar,
            .topbar,
            .det-actions,
            .sidebar-overlay {
                display: none !important;
            }
            body,
            .app-shell,
            .main-wrapper,
            .content-area {
                background: #FFFFFF !important;
                padding: 0 !important;
                margin: 0 !important;
            }
            .det-card,
            .det-integrity-banner {
                break-inside: avoid;
                box-shadow: none !important;
            }
        }
    </style>

    <div class="det-page">
        <!-- Encabezado -->
        <header class="det-header">
            <div>
                <div class="det-title-row">
                    <h1 class="det-title">Detalle de Movimiento · ID {{ $idFormateado }}</h1>
                    <span
                        class="det-action-pill"
                        style="background-color: {{ $metaAccion['bg'] }}; color: {{ $metaAccion['color'] }};"
                    >
                        {{ $metaAccion['icono'] }} {{ $metaAccion['etiqueta'] }}
                    </span>
                </div>
                <p class="det-subtitle">
                    Trazabilidad completa del registro, impacto en existencias y cadena documental asociada.
                </p>
            </div>

            <div class="det-actions">
                <a href="{{ route('admin.auditoria') }}" class="det-btn-back">
                    <span>← Volver a bitácora</span>
                </a>
                <button type="button" class="det-btn-print" onclick="window.print()">
                    <span>↓ Exportar detalle</span>
                </button>
            </div>
        </header>

        <!-- Fila superior en 2 columnas -->
        <section class="det-top-grid">
            <!-- Izquierda: Responsable y origen -->
            <article class="det-card">
                <div class="det-card-head">
                    <h2 class="det-card-title">Responsable y origen del movimiento</h2>
                    <span class="det-pill-green">Inalterable · Solo lectura</span>
                </div>

                <div class="det-card-body">
                    <div class="det-meta-grid">
                        <div class="det-meta-item">
                            <span class="det-meta-kicker">Usuario Responsable</span>
                            <span class="det-meta-val">{{ $movimiento->usuario?->nombre_completo ?? 'Sistema' }}</span>
                        </div>
                        <div class="det-meta-item">
                            <span class="det-meta-kicker">Rol Activo</span>
                            <span class="det-meta-val">{{ $movimiento->rol_activo }}</span>
                        </div>
                        <div class="det-meta-item">
                            <span class="det-meta-kicker">Fecha y Hora Exacta</span>
                            <span class="det-meta-val">{{ $fechaExacta }}</span>
                        </div>
                        <div class="det-meta-item">
                            <span class="det-meta-kicker">Ubicación</span>
                            <span class="det-meta-val">{{ $ubicacionUsuario }}</span>
                        </div>
                    </div>

                    <div class="det-just-box">
                        <span class="det-meta-kicker">Justificación Registrada</span>
                        <x-texto-estructurado :texto="$movimiento->justificacion" class="det-just-text" />
                    </div>
                </div>
            </article>

            <!-- Derecha: Respaldo comercial y cambiario -->
            <article class="det-card">
                <div class="det-card-head">
                    <h2 class="det-card-title">Respaldo comercial y cambiario</h2>
                </div>

                <div class="det-card-body">
                    <div class="det-kv-list">
                        @foreach ($respaldo as $fila)
                            <div class="det-kv-row">
                                <span class="det-kv-key">{{ $fila['label'] }}</span>
                                <span class="det-kv-val {{ ($fila['destacado'] ?? '') === 'green' ? 'green' : '' }}">
                                    {{ $fila['valor'] }}
                                </span>
                            </div>
                        @endforeach
                    </div>
                </div>
            </article>
        </section>

        <!-- Tarjeta central: Productos afectados -->
        <section class="det-card">
            <div class="det-card-head">
                <h2 class="det-card-title">Productos afectados y variación de existencias</h2>
                <span style="font-size: 12px; color: #697586;">
                    Documento vinculado: <strong style="font-family: var(--font-mono); color: #172333;">{{ $movimiento->documento_origen }}</strong>
                </span>
            </div>

            <div class="det-table-wrap">
                <table class="det-table">
                    <thead>
                        <tr>
                            <th>Producto / SKU</th>
                            <th style="text-align: center;">Movimiento</th>
                            <th style="text-align: center;">Stock Físico</th>
                            <th style="text-align: center;">Reservadas</th>
                            <th style="text-align: center;">Stock Disponible</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($productosAfectados as $fila)
                            @php
                                $v = $fila['variacion'];
                                $vColor = $v > 0 ? '#157448' : ($v < 0 ? '#B91C1C' : '#475569');
                                $vTexto = $v > 0 ? '+' . $v : (string) $v;
                                if ($fila['tipo'] === 'Reserva de Stock') {
                                    $vColor = '#96651D';
                                    $vTexto = abs($v) . ' uds.';
                                } elseif ($fila['tipo'] === 'Cuarentena RMA') {
                                    $vColor = '#7E22CE';
                                    $vTexto = abs($v) . ' uds.';
                                }
                            @endphp
                            <tr class="{{ $fila['es_actual'] ? 'current-row' : '' }}">
                                <td>
                                    <span class="det-prod-name">{{ $fila['nombre'] }}</span>
                                    <span class="det-prod-sku">{{ $fila['sku'] }}</span>
                                    @if (! empty($fila['impacto_cuarentena']))
                                        <span style="display: inline-flex; align-items: center; gap: 5px; margin-top: 5px; padding: 3px 9px; border-radius: 999px; background-color: #F3E8FF; color: #7E22CE; font-size: 11px; font-weight: 600;">
                                            ⊘ {{ $fila['impacto_cuarentena'] }}
                                        </span>
                                    @endif
                                </td>
                                <td style="text-align: center;">
                                    <span style="font-family: var(--font-mono); font-size: 13.5px; font-weight: 700; color: {{ $vColor }};">
                                        {{ $vTexto }}
                                    </span>
                                </td>
                                <td style="text-align: center;">
                                    <span class="det-flow-val">
                                        {{ $fila['fisico_antes'] }}<span class="det-flow-arrow">→</span>{{ $fila['fisico_despues'] }}
                                    </span>
                                </td>
                                <td style="text-align: center;">
                                    <span class="det-flow-val" style="color: #697586;">
                                        {{ $fila['reservadas_antes'] }}<span class="det-flow-arrow">→</span>{{ $fila['reservadas_despues'] }}
                                    </span>
                                </td>
                                <td style="text-align: center;">
                                    <span class="det-flow-val">
                                        {{ $fila['disponible_antes'] }}<span class="det-flow-arrow">→</span>{{ $fila['disponible_despues'] }}
                                    </span>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>

        <!-- Tarjeta inferior: Recorrido documental relacionado -->
        <section class="det-card">
            <div class="det-card-head">
                <h2 class="det-card-title">Recorrido documental relacionado</h2>
                <span class="det-pill-blue">Trazabilidad Documental</span>
            </div>

            <div class="det-trail-grid">
                @foreach ($recorrido as $hito)
                    <div class="det-trail-step {{ $hito['activo'] ? 'active' : '' }}">
                        <div class="det-step-top">
                            <span class="det-step-kicker">{{ $hito['paso'] }}</span>
                            @if ($hito['activo'])
                                <span class="det-step-now">Registro actual</span>
                            @endif
                        </div>
                        <div class="det-step-title">{{ $hito['titulo'] }}</div>
                        <div class="det-step-code">{{ $hito['codigo'] }}</div>
                        <div class="det-step-detail">{{ $hito['detalle'] }}</div>
                        <div class="det-step-date">{{ $hito['fecha'] }}</div>
                    </div>
                @endforeach
            </div>
        </section>

        <!-- Banner inferior amarillo -->
        <aside class="det-integrity-banner" role="note">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" style="flex-shrink: 0; margin-top: 1px;">
                <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path>
                <line x1="12" y1="8" x2="12" y2="12"></line>
                <line x1="12" y1="16" x2="12.01" y2="16"></line>
            </svg>
            <div>
                <strong>Integridad de auditoría:</strong> Los registros originales no se editan ni eliminan. Toda anulación o devolución posterior se registra como un movimiento compensatorio vinculado al documento original.
            </div>
        </aside>
    </div>
@endsection
