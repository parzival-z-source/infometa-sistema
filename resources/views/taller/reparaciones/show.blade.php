@extends('layouts.app')

@section('title', 'Orden ' . $reparacion->codigo_rep . ' — Servicio Técnico | InfoMeta')
@section('breadcrumb-parent', 'Módulo técnico › Tablero de Órdenes')
@section('breadcrumb-current', ($esMiOrden && $reparacion->estado_tecnico === 'Control de Calidad')
    ? ($reparacion->codigo_rep . ' › Control de Calidad')
    : (($esMiOrden && $reparacion->estado_tecnico === 'En Diagnóstico' && $paso === 'presupuesto')
        ? 'Diagnóstico › Presupuesto de Reparación'
        : 'Diagnóstico de Servicio Técnico'))

@section('content')
    @php
        $tienePresupuestoPendiente = $reparacion->presupuestos->contains('estado', 'Pendiente de Autorización');
        $tieneRechazo = $reparacion->presupuestos->contains('estado', 'Rechazado');
        $tieneAprobado = $reparacion->presupuestos->contains('estado', 'Aprobado');
        $checklistGuardado = $intervencion?->checklist_calidad_json ?? [];
        $siguienteVersion = 'v' . ($reparacion->presupuestos->count() + 1);
        $enFlujoDiagnostico = $esMiOrden && $reparacion->estado_tecnico === 'En Diagnóstico';
        $pasoInicial = ($enFlujoDiagnostico && $paso === 'presupuesto') ? 'presupuesto' : 'diagnostico';

        $estadoTone = match ($reparacion->estado_tecnico) {
            'En Diagnóstico', 'En Reparación', 'Control de Calidad' => ['bg' => '#EFF6FF', 'fg' => '#1D4ED8', 'dot' => '#2563EB'],
            'Pendiente de Autorización' => ['bg' => '#FFF8EB', 'fg' => '#96651D', 'dot' => '#D97706'],
            'Lista para Entrega', 'Preparada para Devolución' => ['bg' => '#EAF8F0', 'fg' => '#157448', 'dot' => '#15945C'],
            'Derivada a RMA' => ['bg' => '#FEF2F2', 'fg' => '#B91C1C', 'dot' => '#DC2626'],
            default => ['bg' => '#F1F5F9', 'fg' => '#475569', 'dot' => '#64748B'],
        };

        $clienteNombre = $reparacion->cliente?->nombre_razon_social ?? '—';
        $clienteDocTipo = $reparacion->cliente?->tipo_documento ?: 'CI';
        $clienteDocNum = $reparacion->cliente?->ci_nit ?? '—';
        $fechaIngresoFmt = $reparacion->fecha_ingreso?->format('d/m/Y · H:i') ?? '—';
        $asesorRecepcion = $reparacion->asesor?->nombre_completo ?? 'Mostrador';
        $estadoFisicoInicial = trim((string) ($reparacion->diagnostico ? '' : '')) ?: ($reparacion->accesorios_recibidos ? 'Equipo ingresado en recepción con accesorios declarados y sin observaciones críticas adicionales.' : 'Equipo ingresado en mostrador pendiente de verificación física detallada.');

        $presRechazado = $reparacion->presupuestos->sortByDesc('id_presupuesto')->firstWhere('estado', 'Rechazado');
        $verRechStr = $presRechazado
            ? (str_starts_with(strtolower((string) $presRechazado->version), 'v') ? (string) $presRechazado->version : ('v' . $presRechazado->version))
            : null;

        $devolucionPayload = [
            'codigo_rep' => $reparacion->codigo_rep,
            'cliente' => $clienteNombre,
            'cliente_doc' => $clienteDocTipo . ': ' . $clienteDocNum,
            'equipo' => $reparacion->equipo_descripcion,
            'accesorios' => $reparacion->accesorios_recibidos ?: 'Sin accesorios declarados',
            'tiene_presupuesto' => $presRechazado !== null,
            'version' => $verRechStr,
            'fecha_contexto' => ($presRechazado?->fecha_decision ?? $reparacion->fecha_ingreso ?? now())->format('d/m/Y · H:i'),
            'monto_ref_bs' => $presRechazado ? number_format((float) $presRechazado->total_bs, 2, ',', '.') : null,
            'url_post' => route('taller.reparaciones.preparar-devolucion', $reparacion->codigo_rep),
        ];
        $devolucionPayloadJson = json_encode($devolucionPayload, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT);

        $repuestosCatJson = json_encode($repuestosCatalogo, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT);
        $repConfig = [
            'codigo' => $reparacion->codigo_rep,
            'siguienteVersion' => $siguienteVersion,
            'tasaUsd' => (float) $tasaUsd,
            'enFlujoDiagnostico' => $enFlujoDiagnostico,
            'pasoInicial' => $pasoInicial,
            'diagnosticoExistente' => (string) ($reparacion->diagnostico ?? ''),
            'urlPresupuesto' => route('taller.reparaciones.presupuesto', $reparacion->codigo_rep),
            'urlSinCargo' => route('taller.reparaciones.sin-cargo', $reparacion->codigo_rep),
            'urlRma' => route('taller.reparaciones.escalar-rma', $reparacion->codigo_rep),
            'urlDevolucion' => route('taller.reparaciones.preparar-devolucion', $reparacion->codigo_rep),
            'urlTablero' => route('taller.dashboard'),
            'devolucionBase' => $devolucionPayload,
        ];
        $repConfigJson = json_encode($repConfig, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT);
    @endphp

    <style>
        .rep-page {
            display: flex;
            flex-direction: column;
            gap: 20px;
        }

        /* Encabezado dinámico */
        .rep-header {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 16px;
            flex-wrap: wrap;
        }

        .rep-eyebrow {
            font-size: 11px;
            font-weight: 600;
            letter-spacing: 1.2px;
            color: #2563EB;
            text-transform: uppercase;
            display: block;
            margin-bottom: 4px;
        }

        .rep-title-row {
            display: flex;
            align-items: center;
            gap: 10px;
            flex-wrap: wrap;
        }

        .rep-title {
            font-size: 28px;
            font-weight: 700;
            color: #172235;
            line-height: 1.2;
            letter-spacing: -0.02em;
            margin: 0;
        }

        .rep-ver-badge {
            padding: 4px 10px;
            border-radius: 9999px;
            background-color: #EFF6FF;
            border: 1px solid #BFDBFE;
            color: #1D4ED8;
            font-size: 12px;
            font-weight: 700;
        }

        .rep-subtitle {
            font-size: 13px;
            color: #637085;
            margin: 5px 0 0 0;
        }

        .rep-btn-back {
            height: 40px;
            padding: 0 16px;
            border-radius: 8px;
            background-color: #FFFFFF;
            border: 1px solid #DEE4EC;
            color: #172235;
            font-family: var(--font-sans);
            font-size: 13px;
            font-weight: 600;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 7px;
            cursor: pointer;
            white-space: nowrap;
        }

        .rep-btn-back:hover {
            background-color: #F8FAFC;
        }

        /* Tarjeta de Resumen de la Orden REP */
        .rep-summary-card {
            background-color: #FFFFFF;
            border: 1px solid #DEE4EC;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: var(--shadow-card);
        }

        .rep-sum-top {
            padding: 18px 22px;
            border-bottom: 1px solid #EEF2F6;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
            flex-wrap: wrap;
        }

        .rep-sum-top-left {
            display: flex;
            align-items: center;
            gap: 16px;
            flex-wrap: wrap;
            min-width: 0;
        }

        .rep-sum-kicker {
            font-size: 10.5px;
            font-weight: 700;
            letter-spacing: 0.05em;
            color: #637085;
            text-transform: uppercase;
        }

        .rep-sum-code {
            font-family: var(--font-mono);
            font-size: 16px;
            font-weight: 700;
            color: #172235;
            margin-top: 2px;
        }

        .rep-vdiv {
            width: 1px;
            height: 32px;
            background-color: #DEE4EC;
        }

        .rep-status-pill {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            padding: 6px 12px;
            border-radius: 9999px;
            font-size: 12.5px;
            font-weight: 600;
            white-space: nowrap;
        }

        .rep-sum-grid {
            padding: 18px 22px;
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 18px;
        }

        .rep-sum-val {
            font-size: 13.5px;
            font-weight: 600;
            color: #172235;
            margin-top: 4px;
            line-height: 1.4;
        }

        .rep-sum-meta {
            font-size: 12px;
            color: #637085;
            margin-top: 2px;
        }

        .rep-sum-strip {
            background-color: #F8FAFC;
            border-top: 1px solid #EEF2F6;
            padding: 12px 22px;
            font-size: 12.5px;
            color: #475569;
        }

        /* Layouts 2 columnas Pasos 1 y 2 */
        .rep-grid-p1 {
            display: grid;
            grid-template-columns: minmax(0, 1fr) 420px;
            gap: 20px;
            align-items: start;
        }

        .rep-grid-p2 {
            display: grid;
            grid-template-columns: minmax(0, 1fr) 400px;
            gap: 20px;
            align-items: start;
        }

        .rep-col-stack {
            display: flex;
            flex-direction: column;
            gap: 20px;
            min-width: 0;
        }

        .rep-card {
            background-color: #FFFFFF;
            border: 1px solid #DEE4EC;
            border-radius: 12px;
            padding: 23px;
            display: flex;
            flex-direction: column;
            gap: 16px;
            box-shadow: var(--shadow-card);
        }

        .rep-card-head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            flex-wrap: wrap;
        }

        .rep-card-title {
            font-size: 16px;
            font-weight: 700;
            color: #172235;
            margin: 0;
        }

        .rep-field {
            display: flex;
            flex-direction: column;
            gap: 6px;
        }

        .rep-label {
            font-size: 12.5px;
            font-weight: 600;
            color: #172235;
        }

        .rep-textarea {
            width: 100%;
            border: 1px solid #D1D5DB;
            border-radius: 8px;
            padding: 10px 12px;
            font-family: var(--font-sans);
            font-size: 13px;
            color: #172235;
            background-color: #FFFFFF;
            resize: vertical;
            outline: none;
            line-height: 1.5;
        }

        .rep-textarea:focus {
            border-color: #2563EB;
            box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.12);
        }

        .rep-input {
            width: 100%;
            height: 40px;
            border: 1px solid #D1D5DB;
            border-radius: 8px;
            padding: 0 12px;
            font-family: var(--font-sans);
            font-size: 13px;
            color: #172235;
            background-color: #FFFFFF;
            outline: none;
        }

        .rep-input:focus {
            border-color: #2563EB;
            box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.12);
        }

        /* Bloque fotos WebP */
        .rep-photos-list {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(190px, 1fr));
            gap: 10px;
        }

        .rep-photo-item {
            background-color: #F8FAFC;
            border: 1px solid #E2E8F0;
            border-radius: 8px;
            padding: 8px;
            display: flex;
            align-items: center;
            gap: 10px;
            text-decoration: none;
            color: inherit;
        }

        .rep-photo-thumb {
            width: 44px;
            height: 44px;
            border-radius: 6px;
            object-fit: cover;
            flex-shrink: 0;
            border: 1px solid #CBD5E1;
        }

        .rep-dropzone {
            border: 1.5px dashed #CBD5E1;
            border-radius: 10px;
            padding: 16px;
            background-color: #FAFBFD;
            text-align: center;
            cursor: pointer;
            transition: border-color 0.15s ease, background-color 0.15s ease;
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 4px;
        }

        .rep-dropzone:hover {
            border-color: #2563EB;
            background-color: #F4F8FF;
        }

        /* Tarjetas radio conclusión */
        .rep-radio-list {
            display: flex;
            flex-direction: column;
            gap: 8px;
        }

        .rep-radio-card {
            border: 1px solid #DEE4EC;
            border-radius: 10px;
            padding: 12px 14px;
            display: flex;
            align-items: center;
            gap: 10px;
            cursor: pointer;
            background-color: #FFFFFF;
            transition: all 0.15s ease;
            font-size: 13.5px;
            font-weight: 600;
            color: #172235;
        }

        .rep-radio-card input {
            accent-color: #2563EB;
            width: 16px;
            height: 16px;
            flex-shrink: 0;
        }

        .rep-radio-card.active {
            background-color: #EFF6FF;
            border-color: #2563EB;
            color: #1D4ED8;
        }

        /* Buscador de repuestos */
        .rep-search-results {
            max-height: 190px;
            overflow-y: auto;
            border: 1px solid #E2E8F0;
            border-radius: 8px;
            background-color: #FFFFFF;
            display: none;
            flex-direction: column;
        }

        .rep-search-results.open {
            display: flex;
        }

        .rep-search-row {
            padding: 9px 12px;
            border-bottom: 1px solid #F1F5F9;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            font-size: 12.5px;
            cursor: pointer;
            background: transparent;
            border-left: none;
            border-right: none;
            border-top: none;
            text-align: left;
            width: 100%;
            font-family: var(--font-sans);
        }

        .rep-search-row:hover {
            background-color: #F8FAFC;
        }

        .rep-rec-item {
            background-color: #F8FAFC;
            border: 1px solid #E2E8F0;
            border-radius: 10px;
            padding: 12px;
            display: flex;
            flex-direction: column;
            gap: 8px;
        }

        /* Banners azules Figma */
        .rep-blue-banner {
            background-color: #EFF5FF;
            border: 1px solid #D6E4FF;
            border-radius: 10px;
            padding: 13px 16px;
            color: #1E40AF;
            font-size: 12.5px;
            line-height: 1.45;
        }

        .rep-footer-bar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
            flex-wrap: wrap;
        }

        .rep-btn-primary {
            height: 44px;
            padding: 0 20px;
            border-radius: 8px;
            border: none;
            background-color: #2563EB;
            color: #FFFFFF;
            font-family: var(--font-sans);
            font-size: 13.5px;
            font-weight: 600;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
        }

        .rep-btn-primary:hover {
            background-color: #1D4ED8;
        }

        .rep-btn-secondary {
            height: 44px;
            padding: 0 18px;
            border-radius: 8px;
            border: 1px solid #DEE4EC;
            background-color: #FFFFFF;
            color: #172235;
            font-family: var(--font-sans);
            font-size: 13.5px;
            font-weight: 600;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            text-decoration: none;
        }

        .rep-btn-secondary:hover {
            background-color: #F8FAFC;
        }

        /* Tabla Repuestos Paso 2 */
        .rep-parts-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 13px;
        }

        .rep-parts-table thead tr {
            background-color: #F8FAFC;
            border-bottom: 1px solid #DEE4EC;
        }

        .rep-parts-table th {
            padding: 10px 12px;
            text-align: left;
            font-size: 11px;
            font-weight: 700;
            color: #637085;
            text-transform: uppercase;
            white-space: nowrap;
        }

        .rep-parts-table td {
            padding: 12px;
            border-bottom: 1px solid #F1F5F9;
            vertical-align: middle;
        }

        /* Prefijo Bs. en input mano de obra */
        .rep-money-wrap {
            display: flex;
            align-items: center;
            height: 40px;
            border: 1px solid #D1D5DB;
            border-radius: 8px;
            background-color: #FFFFFF;
            overflow: hidden;
        }

        .rep-money-wrap:focus-within {
            border-color: #2563EB;
            box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.12);
        }

        .rep-money-pre {
            padding: 0 12px;
            height: 100%;
            display: inline-flex;
            align-items: center;
            background-color: #F8FAFC;
            border-right: 1px solid #E5E7EB;
            font-size: 13px;
            font-weight: 600;
            color: #637085;
        }

        .rep-money-field {
            width: 100%;
            height: 100%;
            border: none;
            outline: none;
            padding: 0 12px;
            font-family: var(--font-mono);
            font-size: 14px;
            font-weight: 600;
            color: #172235;
        }

        /* Caja azul total presupuesto */
        .rep-total-box {
            background-color: #EFF6FF;
            border: 1px solid #DBEAFE;
            border-radius: 10px;
            padding: 17px;
            display: flex;
            flex-direction: column;
            gap: 4px;
        }

        .rep-toast-draft {
            display: none;
            background-color: #ECFDF3;
            border: 1px solid #A7F3D0;
            color: #167647;
            border-radius: 8px;
            padding: 10px 14px;
            font-size: 12.5px;
            font-weight: 600;
        }

        .rep-toast-draft.visible {
            display: block;
        }

        @media (max-width: 1120px) {
            .rep-grid-p1,
            .rep-grid-p2 {
                grid-template-columns: 1fr;
            }
            .rep-sum-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
        }

        @media (max-width: 640px) {
            .rep-sum-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>

    <div class="rep-page">
        @if ($esMiOrden && $reparacion->estado_tecnico === 'Control de Calidad')
            @include('taller.reparaciones._control-calidad')
        @else
        {{-- 1. Cabecera dinámica --}}
        <header class="rep-header">
            <div>
                <span class="rep-eyebrow">PANEL DEL TÉCNICO</span>
                <div class="rep-title-row">
                    <h1 id="repPageTitle" class="rep-title">
                        {{ $pasoInicial === 'presupuesto' ? 'Presupuesto de Reparación' : 'Diagnóstico de Servicio Técnico' }}
                    </h1>
                    <span id="repVersionBadge" class="rep-ver-badge" style="display: {{ $pasoInicial === 'presupuesto' ? 'inline-flex' : 'none' }};">
                        Versión {{ $siguienteVersion }}
                    </span>
                </div>
                <p id="repPageSubtitle" class="rep-subtitle">
                    {{ $pasoInicial === 'presupuesto'
                        ? 'Define los repuestos, mano de obra y condiciones para autorización del cliente.'
                        : 'Evalúa el equipo recibido, adjunta evidencia inicial y define el siguiente paso técnico.' }}
                </p>
            </div>

            <div>
                <a id="btnVolverTablero" href="{{ route('taller.dashboard') }}" class="rep-btn-back" style="display: {{ $pasoInicial === 'presupuesto' ? 'none' : 'inline-flex' }};">
                    <span>← Volver al tablero</span>
                </a>
                <button type="button" id="btnVolverDiagnostico" class="rep-btn-back" style="display: {{ $pasoInicial === 'presupuesto' ? 'inline-flex' : 'none' }};" onclick="irAPaso('diagnostico')">
                    <span>← Volver al diagnóstico</span>
                </button>
            </div>
        </header>

        {{-- Tarjeta de Resumen de la Orden REP --}}
        <section class="rep-summary-card">
            <div class="rep-sum-top">
                <div class="rep-sum-top-left">
                    <div>
                        <div class="rep-sum-kicker">ORDEN REP</div>
                        <div class="rep-sum-code">{{ $reparacion->codigo_rep }}</div>
                    </div>
                    <div class="rep-vdiv" aria-hidden="true"></div>
                    <div>
                        <div style="font-size: 15px; font-weight: 700; color: #172235;">{{ $reparacion->equipo_descripcion }}</div>
                        <div style="font-size: 12px; color: #637085; margin-top: 2px;">
                            Recibido el {{ $fechaIngresoFmt }} · Asesor: {{ $asesorRecepcion }}
                        </div>
                    </div>
                </div>

                <span class="rep-status-pill" style="background-color: {{ $estadoTone['bg'] }}; color: {{ $estadoTone['fg'] }};">
                    <span style="width: 7px; height: 7px; border-radius: 50%; background-color: {{ $estadoTone['dot'] }};"></span>
                    <span>{{ $reparacion->estado_tecnico }}</span>
                </span>
            </div>

            <div class="rep-sum-grid">
                <div>
                    <div class="rep-sum-kicker">CLIENTE</div>
                    <div class="rep-sum-val">{{ $clienteNombre }}</div>
                    <div class="rep-sum-meta">{{ $clienteDocTipo }}: {{ $clienteDocNum }}</div>
                </div>
                <div>
                    <div class="rep-sum-kicker">EQUIPO RECIBIDO</div>
                    <div class="rep-sum-val">{{ $reparacion->equipo_descripcion }}</div>
                    <div class="rep-sum-meta">Técnico: {{ $reparacion->tecnico?->nombre_completo ?? 'Sin asignar' }}</div>
                </div>
                <div>
                    <div class="rep-sum-kicker">FALLA REPORTADA</div>
                    <div class="rep-sum-val" style="font-weight: 500; font-style: italic;">“{{ $reparacion->falla_reportada }}”</div>
                </div>
                <div>
                    <div class="rep-sum-kicker">ACCESORIOS ENTREGADOS</div>
                    <div class="rep-sum-val" style="font-weight: 500;">{{ $reparacion->accesorios_recibidos ?: 'Ninguno declarado.' }}</div>
                </div>
            </div>

            <div class="rep-sum-strip">
                <strong>Estado físico inicial:</strong> {{ $estadoFisicoInicial }}
            </div>
        </section>

        <div id="repDraftToast" class="rep-toast-draft" role="status"></div>

        {{-- ================================================================= --}}
        {{-- ESTADO: PENDIENTE DE DIAGNÓSTICO                                  --}}
        {{-- ================================================================= --}}
        @if ($reparacion->estado_tecnico === 'Pendiente de Diagnóstico')
            <section class="rep-card">
                <div style="display: flex; align-items: center; justify-content: space-between; gap: 16px; flex-wrap: wrap;">
                    <div>
                        <h2 class="rep-card-title">Equipo en espera de evaluación técnica</h2>
                        <p class="rep-subtitle">Acepta esta orden para asignarla a tu estación e iniciar el diagnóstico sin pago previo.</p>
                    </div>
                    <form method="POST" action="{{ route('taller.reparaciones.aceptar', $reparacion->codigo_rep) }}">
                        @csrf
                        <button type="submit" class="rep-btn-primary">Aceptar e Iniciar Diagnóstico →</button>
                    </form>
                </div>
            </section>
        @endif

        {{-- ================================================================= --}}
        {{-- ESTADO: EN DIAGNÓSTICO (PASO 1 + PASO 2 FIGMA)                    --}}
        {{-- ================================================================= --}}
        @if ($enFlujoDiagnostico)
            @if ($tieneRechazo && ! $tieneAprobado)
                <section class="rep-card" style="border-color: #FECACA; background-color: #FEF2F2;">
                    <div class="rep-card-head">
                        <div>
                            <h2 class="rep-card-title" style="color: #991B1B;">Presupuesto {{ $verRechStr }} rechazado por el cliente</h2>
                            <p class="rep-subtitle" style="color: #7F1D1D;">
                                Puedes preparar el equipo para devolución sin reparación o emitir una versión ajustada ({{ $siguienteVersion }}).
                            </p>
                        </div>
                        <button
                            type="button"
                            class="rep-btn-primary"
                            style="background-color: #B91C1C;"
                            data-payload="{{ $devolucionPayloadJson }}"
                            onclick="abrirModalPrepararDevolucion(JSON.parse(this.dataset.payload))"
                        >
                            Preparar Devolución sin Reparación →
                        </button>
                    </div>
                </section>
            @endif

            {{-- ===================== PASO 1: DIAGNÓSTICO ===================== --}}
            <div id="vistaPasoDiagnostico" style="display: {{ $pasoInicial === 'diagnostico' ? 'flex' : 'none' }}; flex-direction: column; gap: 20px;">
                <div class="rep-grid-p1">
                    {{-- Columna Izquierda — Evaluación técnica --}}
                    <section class="rep-card">
                        <div class="rep-card-head">
                            <h2 class="rep-card-title">Evaluación técnica</h2>
                            <span style="font-size: 12px; color: #637085;">Registro de banco de pruebas</span>
                        </div>

                        <div class="rep-field">
                            <label for="diagSintomas" class="rep-label">Síntomas observados</label>
                            <textarea id="diagSintomas" class="rep-textarea" style="min-height: 80px;" placeholder="Describe el comportamiento verificado al encender o probar el equipo..."></textarea>
                        </div>

                        <div class="rep-field">
                            <label for="diagPruebas" class="rep-label">Pruebas realizadas</label>
                            <textarea id="diagPruebas" class="rep-textarea" style="min-height: 80px;" placeholder="Detalla mediciones, pruebas de estrés, sustitución de prueba o limpieza inicial..."></textarea>
                        </div>

                        <div class="rep-field">
                            <label for="diagHallazgo" class="rep-label">Diagnóstico encontrado y recomendación *</label>
                            <textarea id="diagHallazgo" class="rep-textarea" style="min-height: 86px;" placeholder="Indica la causa raíz identificada y el procedimiento técnico recomendado...">{{ old('diagnostico', $reparacion->diagnostico) }}</textarea>
                        </div>

                        {{-- Bloque Fotografías del estado inicial del equipo --}}
                        <div style="border-top: 1px solid #EEF2F6; padding-top: 16px; display: flex; flex-direction: column; gap: 12px;">
                            <div class="rep-card-head">
                                <span class="rep-label" style="font-size: 13.5px;">Fotografías del estado inicial del equipo</span>
                                <span style="padding: 4px 10px; border-radius: 9999px; background: #ECFDF3; color: #167647; font-size: 11.5px; font-weight: 600;">
                                    {{ $evidencias->count() }} {{ $evidencias->count() === 1 ? 'fotografía adjunta' : 'fotografías adjuntas' }}
                                </span>
                            </div>

                            @if ($evidencias->isNotEmpty())
                                <div class="rep-photos-list">
                                    @foreach ($evidencias as $ev)
                                        <a href="{{ asset('storage/' . $ev->ruta_archivo_webp) }}" target="_blank" rel="noopener" class="rep-photo-item">
                                            <img src="{{ asset('storage/' . $ev->ruta_archivo_webp) }}" alt="{{ $ev->tipo_foto }}" class="rep-photo-thumb" />
                                            <div style="min-width: 0;">
                                                <div style="font-size: 12px; font-weight: 600; color: #172235; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;">
                                                    {{ basename($ev->ruta_archivo_webp) }}
                                                </div>
                                                <div style="font-size: 11px; color: #167647; font-weight: 600; margin-top: 2px;">
                                                    {{ $ev->peso_kb }} KB · Comprimida
                                                </div>
                                            </div>
                                        </a>
                                    @endforeach
                                </div>
                            @endif

                            <form id="formSubirFotosDiag" method="POST" action="{{ route('taller.reparaciones.foto-trabajo', $reparacion->codigo_rep) }}" enctype="multipart/form-data">
                                @csrf
                                <label for="inputFotosDiag" class="rep-dropzone">
                                    <span style="font-size: 13px; font-weight: 600; color: #2563EB;">+ Añadir más fotografías</span>
                                    <span style="font-size: 11.5px; color: #637085;">JPG, PNG o WebP · Compresión automática (&lt; 500 KB)</span>
                                    <input id="inputFotosDiag" type="file" name="fotos_diagnostico[]" multiple accept="image/*" style="display: none;" />
                                </label>
                            </form>
                        </div>
                    </section>

                    {{-- Columna Derecha Paso 1 --}}
                    <div class="rep-col-stack">
                        {{-- Conclusión del diagnóstico --}}
                        <section class="rep-card">
                            <h2 class="rep-card-title">Conclusión del diagnóstico</h2>

                            <div class="rep-radio-list" id="grupoConclusion">
                                <label class="rep-radio-card active">
                                    <input type="radio" name="conclusion_diag" value="reparacion" checked />
                                    <span>Requiere reparación</span>
                                </label>
                                <label class="rep-radio-card">
                                    <input type="radio" name="conclusion_diag" value="sin_intervencion" />
                                    <span>No requiere intervención</span>
                                </label>
                                <label class="rep-radio-card">
                                    <input type="radio" name="conclusion_diag" value="no_reparable" />
                                    <span>Equipo no reparable</span>
                                </label>
                                <label class="rep-radio-card">
                                    <input type="radio" name="conclusion_diag" value="rma" />
                                    <span>Derivar a Garantía RMA</span>
                                </label>
                            </div>
                        </section>

                        {{-- Repuestos recomendados --}}
                        <section class="rep-card">
                            <div class="rep-card-head">
                                <h2 class="rep-card-title">Repuestos recomendados</h2>
                                <span id="p1CountRepuestos" style="font-size: 11.5px; font-weight: 600; color: #637085;">0 seleccionados</span>
                            </div>

                            <div style="display: flex; flex-direction: column; gap: 6px;">
                                <input
                                    id="buscadorRepuestosP1"
                                    type="text"
                                    class="rep-input"
                                    placeholder="Buscar por nombre o SKU en catálogo..."
                                    autocomplete="off"
                                />
                                <div id="resultadosRepuestosP1" class="rep-search-results"></div>
                            </div>

                            <div id="listaRepuestosP1" style="display: flex; flex-direction: column; gap: 10px;"></div>

                            <div style="font-size: 11.5px; color: #637085; border-top: 1px solid #EEF2F6; padding-top: 10px;">
                                Sin reserva de stock hasta la aprobación del presupuesto.
                            </div>
                        </section>
                    </div>
                </div>

                {{-- Pie del Paso 1 --}}
                <div class="rep-blue-banner">
                    <strong>El diagnóstico no requiere pago previo.</strong> Si la reparación tiene costo, la ejecución del trabajo permanecerá bloqueada hasta que el Asesor registre la autorización del cliente.
                </div>

                <div class="rep-footer-bar">
                    <div></div>
                    <div style="display: inline-flex; align-items: center; gap: 10px; flex-wrap: wrap;">
                        <button type="button" class="rep-btn-secondary" onclick="guardarBorradorLocal('Diagnóstico guardado en borrador local.')">
                            Guardar Diagnóstico
                        </button>
                        <button type="button" id="btnAccionPaso1" class="rep-btn-primary" onclick="ejecutarAccionPaso1()">
                            Generar Presupuesto →
                        </button>
                    </div>
                </div>
            </div>

            {{-- ===================== PASO 2: PRESUPUESTO ===================== --}}
            <form id="formPresupuestoPaso2" method="POST" action="{{ route('taller.reparaciones.presupuesto', $reparacion->codigo_rep) }}" style="display: {{ $pasoInicial === 'presupuesto' ? 'flex' : 'none' }}; flex-direction: column; gap: 20px;">
                @csrf
                <input type="hidden" id="p2DiagnosticoHidden" name="diagnostico" value="{{ old('diagnostico', $reparacion->diagnostico) }}" />

                <div class="rep-grid-p2">
                    {{-- Columna Izquierda Paso 2 --}}
                    <div class="rep-col-stack">
                        {{-- Diagnóstico técnico registrado --}}
                        <section class="rep-card">
                            <div class="rep-card-head">
                                <div style="display: flex; align-items: center; gap: 10px; flex-wrap: wrap;">
                                    <h2 class="rep-card-title">Diagnóstico técnico registrado</h2>
                                    <span style="padding: 4px 10px; border-radius: 9999px; background: #ECFDF3; color: #167647; font-size: 11.5px; font-weight: 600;">
                                        ✓ Completado · {{ $evidencias->count() }} fotos
                                    </span>
                                </div>
                                <button type="button" onclick="irAPaso('diagnostico')" style="border: none; background: none; color: #2563EB; font-family: var(--font-sans); font-size: 12.5px; font-weight: 600; cursor: pointer;">
                                    Editar diagnóstico
                                </button>
                            </div>

                            <div id="p2ResumenDiagnostico" style="background: #F8FAFC; border: 1px solid #E2E8F0; border-radius: 8px; padding: 14px; font-size: 13px; color: #334155; line-height: 1.5; white-space: pre-line;">
                                {{ $reparacion->diagnostico ?: 'Pendiente de completar evaluación técnica en el Paso 1.' }}
                            </div>
                        </section>

                        {{-- Repuestos propuestos --}}
                        <section class="rep-card">
                            <div class="rep-card-head">
                                <div>
                                    <h2 class="rep-card-title">Repuestos propuestos</h2>
                                    <span id="p2CountRepuestos" style="font-size: 12px; color: #637085;">0 ítems en propuesta</span>
                                </div>
                                <button
                                    type="button"
                                    onclick="abrirModalAgregarRepuesto()"
                                    style="height: 36px; padding: 0 14px; border-radius: 8px; border: none; background: #EFF6FF; color: #2563EB; font-family: var(--font-sans); font-size: 12.5px; font-weight: 600; cursor: pointer;"
                                >
                                    + Agregar repuesto
                                </button>
                            </div>

                            <div class="table-responsive" style="border: 1px solid #DEE4EC; border-radius: 8px;">
                                <table class="rep-parts-table">
                                    <thead>
                                        <tr>
                                            <th>Producto</th>
                                            <th>SKU</th>
                                            <th style="width: 82px;">Cant.</th>
                                            <th style="text-align: right;">Precio Unit.</th>
                                            <th style="text-align: right;">Subtotal</th>
                                            <th style="width: 44px;"></th>
                                        </tr>
                                    </thead>
                                    <tbody id="p2TablaRepuestosBody"></tbody>
                                </table>
                            </div>

                            <div style="font-size: 11.5px; color: #637085;">
                                Sin reserva ni descuento de inventario hasta la aceptación del cliente.
                            </div>
                        </section>

                        {{-- Mano de obra y condiciones del servicio --}}
                        <section class="rep-card">
                            <div class="rep-card-head">
                                <h2 class="rep-card-title">Mano de obra y condiciones del servicio</h2>
                                <label style="display: inline-flex; align-items: center; gap: 8px; font-size: 12.5px; font-weight: 600; color: #172235; cursor: pointer;">
                                    <input id="chkSinCargoP2" type="checkbox" style="width: 16px; height: 16px; accent-color: #2563EB;" />
                                    <span>Servicio sin cargo (Bs. 0,00)</span>
                                </label>
                            </div>

                            <div class="form-grid-2">
                                <div class="rep-field">
                                    <label for="p2ManoObra" class="rep-label">Costo de mano de obra *</label>
                                    <div class="rep-money-wrap">
                                        <span class="rep-money-pre">Bs.</span>
                                        <input id="p2ManoObra" type="number" name="costo_mano_obra_bs" step="0.01" min="0" value="{{ old('costo_mano_obra_bs', '80.00') }}" class="rep-money-field" required />
                                    </div>
                                </div>

                                <div class="rep-field">
                                    <label for="p2TiempoEstimado" class="rep-label">Tiempo estimado de reparación *</label>
                                    <input id="p2TiempoEstimado" type="text" class="rep-input" value="1 día hábil desde la aceptación del cliente" placeholder="Ej. 1 día hábil desde la aceptación del cliente" />
                                </div>
                            </div>

                            {{-- Campo justificación visible solo cuando Servicio sin cargo está activo --}}
                            <div id="bloqueJustifSinCargoP2" class="rep-field" style="display: none; background: #FFFBEB; border: 1px solid #FDE68A; border-radius: 10px; padding: 14px;">
                                <label for="p2JustifSinCargo" class="rep-label" style="color: #92400E;">Justificación de servicio sin cargo *</label>
                                <textarea id="p2JustifSinCargo" name="justificacion_sin_cargo" class="rep-textarea" style="min-height: 70px;" placeholder="Ej. Garantía de mano de obra o ajuste sin costo autorizado por política de servicio..."></textarea>
                                <span style="font-size: 11.5px; color: #92400E;">
                                    Si incluyes repuestos en un servicio sin cargo, el sistema enviará una solicitud de consumo interno (AUT) a Administración.
                                </span>
                            </div>

                            <div class="rep-field">
                                <label for="p2TrabajoPropuesto" class="rep-label">Trabajo propuesto</label>
                                <textarea id="p2TrabajoPropuesto" class="rep-textarea" style="min-height: 74px;" placeholder="Detalla las acciones técnicas a realizar tras la aprobación del cliente..."></textarea>
                            </div>

                            <div class="rep-field">
                                <label for="p2Condiciones" class="rep-label">Condiciones del servicio</label>
                                <textarea id="p2Condiciones" class="rep-textarea" style="min-height: 70px;" placeholder="Garantía sobre el trabajo realizado, validez del presupuesto, respaldo de datos..."></textarea>
                            </div>
                        </section>
                    </div>

                    {{-- Columna Derecha Paso 2 (400px) --}}
                    <div class="rep-col-stack" style="gap: 16px;">
                        <section class="rep-card">
                            <div class="rep-card-head">
                                <h2 class="rep-card-title">Resumen del presupuesto</h2>
                                <span style="padding: 4px 10px; border-radius: 9999px; background: #F1F5F9; color: #475569; font-size: 11.5px; font-weight: 700;">
                                    Borrador · {{ $siguienteVersion }}
                                </span>
                            </div>

                            <div style="display: flex; flex-direction: column; gap: 10px; font-size: 13px;">
                                <div style="display: flex; justify-content: space-between; align-items: center;">
                                    <span id="p2LblCantRep" style="color: #637085;">Total de repuestos (0)</span>
                                    <strong id="p2SubtotalRep" style="color: #172235;">Bs. 0,00</strong>
                                </div>
                                <div style="display: flex; justify-content: space-between; align-items: center;">
                                    <span style="color: #637085;">Mano de obra técnica</span>
                                    <strong id="p2SubtotalMo" style="color: #172235;">Bs. 80,00</strong>
                                </div>
                            </div>

                            <div class="rep-total-box">
                                <span style="font-size: 12px; font-weight: 600; color: #1E40AF;">Importe total estimado</span>
                                <span id="p2TotalEstimadoBs" style="font-size: 26px; font-weight: 700; color: #1D4ED8; line-height: 1.2;">Bs. 80,00</span>
                                <span id="p2EquivUsd" style="font-size: 11px; font-weight: 600; color: #157448;">
                                    Equivalente referencial: $us 0,00 (TC: {{ number_format((float) $tasaUsd, 2, ',', '.') }})
                                </span>
                            </div>

                            <div style="height: 1px; background-color: #DEE4EC;"></div>

                            <div style="display: flex; flex-direction: column; gap: 6px;">
                                <span class="rep-sum-kicker">ESTADO AL ENVIAR</span>
                                <div>
                                    <span id="p2EstadoEnviarPill" style="display: inline-flex; align-items: center; gap: 6px; padding: 5px 11px; border-radius: 9999px; background: #FFF8EB; border: 1px solid #FDE68A; color: #96651D; font-size: 12px; font-weight: 600;">
                                        <span>●</span>
                                        <span>Pendiente de Autorización</span>
                                    </span>
                                </div>
                            </div>

                            <div class="rep-field">
                                <label for="p2AsesorSelect" class="rep-label">Asesor asignado *</label>
                                <select id="p2AsesorSelect" name="id_asesor_asignado" class="rep-input" required>
                                    @foreach ($asesoresVentas as $as)
                                        <option value="{{ $as->id_usuario }}" @selected((int) $reparacion->id_asesor === (int) $as->id_usuario)>
                                            {{ $as->nombre_completo }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <div style="display: flex; flex-direction: column; gap: 10px; margin-top: 4px;">
                                <button type="submit" id="btnEnviarPresupuestoP2" class="rep-btn-primary" style="width: 100%;">
                                    Enviar Presupuesto al Asesor →
                                </button>
                                <button type="button" class="rep-btn-secondary" style="width: 100%;" onclick="guardarBorradorLocal('Borrador de presupuesto guardado localmente.')">
                                    Guardar Borrador
                                </button>
                            </div>
                        </section>

                        <div class="rep-blue-banner">
                            El envío remite la propuesta {{ $siguienteVersion }} al Asesor. No reserva repuestos ni habilita la reparación hasta que el cliente registre su aceptación.
                        </div>
                    </div>
                </div>
            </form>

            {{-- Formularios ocultos / Modales para RMA y Devolución desde Paso 1 --}}
            <form id="formEscalarRmaDirecto" method="POST" action="{{ route('taller.reparaciones.escalar-rma', $reparacion->codigo_rep) }}" style="display: none;">
                @csrf
                <input type="hidden" id="rmaDiagHidden" name="diagnostico" value="" />
            </form>
        @endif

        {{-- ================================================================= --}}
        {{-- ESTADO: PENDIENTE DE AUTORIZACIÓN (SIN CARGO CON AUT INTERNA)     --}}
        {{-- ================================================================= --}}
        @if ($esMiOrden && $reparacion->estado_tecnico === 'Pendiente de Autorización' && $reparacion->es_sin_cargo)
            <section class="rep-card">
                <div style="display: flex; justify-content: space-between; align-items: center; gap: 14px; flex-wrap: wrap;">
                    <div>
                        <h2 class="rep-card-title">En espera de Autorización de Consumo Interno (AUT)</h2>
                        <p class="rep-subtitle">Cuando Administración apruebe las solicitudes listadas abajo, haz clic para iniciar la reparación.</p>
                    </div>
                    <form method="POST" action="{{ route('taller.reparaciones.reanudar-sin-cargo', $reparacion->codigo_rep) }}">
                        @csrf
                        <button type="submit" class="rep-btn-primary">Verificar Autorización e Iniciar Reparación</button>
                    </form>
                </div>
            </section>
        @elseif ($reparacion->estado_tecnico === 'Pendiente de Autorización')
            <div class="rep-blue-banner">
                <strong>Esperando respuesta del cliente:</strong> El presupuesto fue remitido al Asesor de Ventas. La ejecución técnica y reserva de repuestos se habilitarán automáticamente cuando se registre la autorización.
            </div>
        @endif

        {{-- ================================================================= --}}
        {{-- ESTADO: EN REPARACIÓN                                             --}}
        {{-- ================================================================= --}}
        @if ($esMiOrden && $reparacion->estado_tecnico === 'En Reparación')
            @php
                $repuestosSerializados = $detallesAprobados->filter(fn ($d) => $d->producto?->requiere_serie);
            @endphp

            @if ($repuestosSerializados->isNotEmpty())
                <section class="rep-card">
                    <h2 class="rep-card-title">Trazabilidad S/N y Etiqueta WebP de Repuestos Instalados</h2>
                    <div class="table-responsive" style="border: 1px solid #DEE4EC; border-radius: 8px;">
                        <table class="rep-parts-table">
                            <thead>
                                <tr>
                                    <th>SKU</th>
                                    <th>Repuesto</th>
                                    <th>S/N Asignado</th>
                                    <th>Vincular S/N y Foto Etiqueta</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($repuestosSerializados as $detRep)
                                    <tr>
                                        <td><span class="code-mono">{{ $detRep->sku }}</span></td>
                                        <td>{{ $detRep->producto?->nombre }}</td>
                                        <td>
                                            @if ($detRep->numero_serie_asignado)
                                                <span class="badge badge-success code-mono">S/N: {{ $detRep->numero_serie_asignado }}</span>
                                            @else
                                                <span class="badge badge-warning">Pendiente</span>
                                            @endif
                                        </td>
                                        <td>
                                            @if (! $detRep->numero_serie_asignado)
                                                <form method="POST" action="{{ route('taller.reparaciones.repuestos.serie', [$reparacion->codigo_rep, $detRep->id_detalle]) }}" enctype="multipart/form-data" style="display: flex; gap: 8px; align-items: center; flex-wrap: wrap;">
                                                    @csrf
                                                    <input type="text" name="numero_serie" list="dl_{{ $detRep->id_detalle }}" class="rep-input code-mono" style="width: 170px; height: 34px;" placeholder="S/N..." required />
                                                    <datalist id="dl_{{ $detRep->id_detalle }}">
                                                        @foreach ($seriesPorSku->get($detRep->sku, collect()) as $u)
                                                            <option value="{{ $u->numero_serie }}"></option>
                                                        @endforeach
                                                    </datalist>
                                                    <input type="file" name="foto_etiqueta" accept="image/*" class="rep-input" style="width: 210px; height: 34px; padding-top: 4px;" required />
                                                    <button type="submit" class="rep-btn-primary" style="height: 34px; padding: 0 14px; font-size: 12px;">Asignar</button>
                                                </form>
                                            @else
                                                <span style="font-size: 12px; color: #167647; font-weight: 600;">Completado</span>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </section>
            @endif

            <div class="rep-grid-p2">
                <section class="rep-card">
                    <h2 class="rep-card-title">Registro de Actividades y Control de Calidad</h2>
                    <form method="POST" action="{{ route('taller.reparaciones.avance', $reparacion->codigo_rep) }}" style="display: flex; flex-direction: column; gap: 14px;">
                        @csrf
                        @method('PUT')

                        <div class="rep-field">
                            <label class="rep-label">Fase Actual *</label>
                            <select name="estado_tecnico" class="rep-input" required>
                                <option value="En Reparación" @selected($reparacion->estado_tecnico === 'En Reparación')>En Reparación</option>
                                <option value="Control de Calidad" @selected($reparacion->estado_tecnico === 'Control de Calidad')>Control de Calidad</option>
                            </select>
                        </div>

                        <div class="rep-field">
                            <label class="rep-label">Actividades Realizadas</label>
                            <textarea name="actividades_realizadas" rows="3" class="rep-textarea">{{ $intervencion?->actividades_realizadas }}</textarea>
                        </div>

                        <div class="rep-field">
                            <label class="rep-label">Incidencias / Observaciones</label>
                            <textarea name="incidencias" rows="2" class="rep-textarea">{{ $intervencion?->incidencias }}</textarea>
                        </div>

                        <div style="padding: 14px; background: #F8FAFC; border: 1px solid #DEE4EC; border-radius: 10px; display: flex; flex-direction: column; gap: 8px;">
                            <span class="rep-label">Checklist de Calidad de Servicio Técnico</span>
                            @foreach ($checklistDefinicion as $k => $lbl)
                                <label style="display: flex; align-items: center; gap: 8px; font-size: 13px; cursor: pointer; color: #172235;">
                                    <input type="checkbox" name="checklist[{{ $k }}]" value="1" @checked(! empty($checklistGuardado[$k])) style="accent-color: #2563EB;" />
                                    <span>{{ $lbl }}</span>
                                </label>
                            @endforeach
                        </div>

                        <div class="rep-field">
                            <label class="rep-label">Resultado de Control de Calidad</label>
                            <select name="resultado_calidad" class="rep-input">
                                <option value="">En evaluación...</option>
                                <option value="Control Aprobado" @selected($intervencion?->resultado_calidad === 'Control Aprobado')>Control Aprobado</option>
                                <option value="Requiere Correcciones" @selected($intervencion?->resultado_calidad === 'Requiere Correcciones')>Requiere Correcciones</option>
                            </select>
                        </div>

                        <div style="display: flex; justify-content: flex-end;">
                            <button type="submit" class="rep-btn-secondary">Guardar Avance y Calidad</button>
                        </div>
                    </form>
                </section>

                <div class="rep-col-stack" style="gap: 16px;">
                    <section class="rep-card">
                        <h2 class="rep-card-title">Subir Evidencia Fotográfica WebP</h2>
                        <form method="POST" action="{{ route('taller.reparaciones.foto-trabajo', $reparacion->codigo_rep) }}" enctype="multipart/form-data" style="display: flex; gap: 8px; align-items: center;">
                            @csrf
                            <input type="file" name="foto_trabajo" accept="image/*" class="rep-input" style="flex: 1; padding-top: 7px;" required />
                            <button type="submit" class="rep-btn-secondary" style="height: 40px;">Subir</button>
                        </form>
                    </section>

                    @if (! $reparacion->es_sin_cargo && ! $tienePresupuestoPendiente)
                        <section class="rep-card">
                            <div>
                                <h2 class="rep-card-title">¿Surgió un repuesto o trabajo adicional? ({{ $siguienteVersion }})</h2>
                                <p class="rep-subtitle">Emite una ampliación incremental para autorización del cliente sin duplicar reservas previas.</p>
                            </div>
                            <button type="button" class="rep-btn-secondary" onclick="document.getElementById('modalAmpliacionV2').classList.add('open')">
                                + Emitir Ampliación {{ $siguienteVersion }}
                            </button>
                        </section>
                    @endif

                    <section class="rep-card">
                        <h2 class="rep-card-title">Finalizar Reparación</h2>
                        <form method="POST" action="{{ route('taller.reparaciones.finalizar', $reparacion->codigo_rep) }}" style="display: flex; flex-direction: column; gap: 12px;">
                            @csrf
                            <textarea name="observaciones_cierre" rows="3" class="rep-textarea" placeholder="Nota técnica final para el cliente y mostrador..."></textarea>
                            <button
                                type="submit"
                                class="rep-btn-primary"
                                @disabled($intervencion?->resultado_calidad !== 'Control Aprobado')
                                style="{{ $intervencion?->resultado_calidad !== 'Control Aprobado' ? 'opacity: 0.5; cursor: not-allowed;' : '' }}"
                            >
                                Marcar «Lista para Entrega»
                            </button>
                        </form>
                    </section>
                </div>
            </div>
        @endif

        {{-- ================================================================= --}}
        {{-- HISTORIAL DE VERSIONES Y AUTORIZACIONES AUT                       --}}
        {{-- ================================================================= --}}
        @if ($reparacion->presupuestos->isNotEmpty() || $autorizacionesConsumo->isNotEmpty())
            <section class="rep-card">
                <h2 class="rep-card-title">Historial de Presupuestos y Solicitudes de Consumo Interno</h2>
                <div class="table-responsive" style="border: 1px solid #DEE4EC; border-radius: 8px;">
                    <table class="rep-parts-table">
                        <thead>
                            <tr>
                                <th>Versión / Código</th>
                                <th>Mano de Obra</th>
                                <th>Repuestos</th>
                                <th>Total Bs.</th>
                                <th>Estado</th>
                                <th>Observación</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($reparacion->presupuestos as $p)
                                <tr>
                                    <td><span class="code-mono" style="font-weight: 700;">{{ $p->version }}</span></td>
                                    <td>Bs. {{ number_format((float) $p->costo_mano_obra_bs, 2, ',', '.') }}</td>
                                    <td>Bs. {{ number_format((float) $p->costo_repuestos_bs, 2, ',', '.') }}</td>
                                    <td><strong class="code-mono">Bs. {{ number_format((float) $p->total_bs, 2, ',', '.') }}</strong></td>
                                    <td>
                                        <span class="badge {{ $p->estado === 'Aprobado' ? 'badge-success' : ($p->estado === 'Rechazado' ? 'badge-danger' : 'badge-warning') }}">
                                            {{ $p->estado }}
                                        </span>
                                    </td>
                                    <td>{{ $p->observacion_cliente ?? '—' }}</td>
                                </tr>
                            @endforeach
                            @foreach ($autorizacionesConsumo as $aut)
                                <tr>
                                    <td><span class="code-mono" style="font-weight: 700;">{{ $aut->codigo_aut }}</span></td>
                                    <td colspan="2">Consumo interno: {{ $aut->cantidad }}x {{ $aut->sku }}</td>
                                    <td>Sin Cargo</td>
                                    <td><span class="badge badge-info">{{ $aut->estado }}</span></td>
                                    <td>{{ $aut->justificacion_solicitud }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </section>
        @endif
        @endif
    </div>

    {{-- MODAL RÁPIDO: AGREGAR REPUESTO EN PASO 2 --}}
    <div id="modalAgregarRepuestoP2" class="modal-backdrop" onclick="if (event.target === this) this.classList.remove('open')">
        <div class="modal-card" style="max-width: 560px;">
            <div class="modal-header">
                <div>
                    <h2 class="modal-title">Agregar Repuesto al Presupuesto</h2>
                    <p class="cell-sub">Selecciona un repuesto con stock disponible del catálogo.</p>
                </div>
                <button type="button" class="modal-close" onclick="document.getElementById('modalAgregarRepuestoP2').classList.remove('open')">×</button>
            </div>
            <div style="display: flex; flex-direction: column; gap: 12px;">
                <input id="buscadorRepuestosModal" type="text" class="rep-input" placeholder="Filtrar por nombre o SKU..." autocomplete="off" />
                <div id="listaRepuestosModal" style="max-height: 320px; overflow-y: auto; display: flex; flex-direction: column; gap: 8px;"></div>
            </div>
        </div>
    </div>

    {{-- MODAL 2: SOLICITAR CONSUMO INTERNO (SIN CARGO CON INSUMOS) --}}
    <div id="modalConsumoInterno" class="modal-backdrop" onclick="if (event.target === this) this.classList.remove('open')">
        <div style="width: 100%; max-width: 520px; background: #FFFFFF; border: 1px solid #DEE4EC; border-radius: 16px; padding: 28px; box-shadow: 0 20px 50px rgba(15, 23, 42, 0.22); display: flex; flex-direction: column; gap: 16px; max-height: 92vh; overflow-y: auto;" role="dialog" aria-modal="true" aria-labelledby="mciTitulo">
            <div style="display: flex; align-items: flex-start; justify-content: space-between; gap: 12px;">
                <div>
                    <div style="display: flex; align-items: center; gap: 8px; flex-wrap: wrap;">
                        <h2 id="mciTitulo" style="font-size: 18px; font-weight: 700; color: #172235; margin: 0;">Solicitar Consumo Interno</h2>
                        <span class="code-mono" style="padding: 3px 8px; border-radius: 6px; background: #EFF6FF; color: #1D4ED8; font-size: 11.5px; font-weight: 700;">{{ $reparacion->codigo_rep }}</span>
                    </div>
                    <p style="font-size: 12.5px; color: #637085; margin: 4px 0 0 0;">Reparación gratuita con uso de insumos del almacén.</p>
                </div>
                <button
                    type="button"
                    onclick="document.getElementById('modalConsumoInterno').classList.remove('open')"
                    aria-label="Cerrar"
                    style="width: 28px; height: 28px; border-radius: 8px; border: none; background: #F1F5F9; color: #374151; font-size: 18px; line-height: 1; cursor: pointer; flex-shrink: 0;"
                >×</button>
            </div>

            <div style="background: #F8FAFC; border: 1px solid #DEE4EC; border-radius: 10px; padding: 14px 16px; display: flex; align-items: flex-start; justify-content: space-between; gap: 12px; flex-wrap: wrap;">
                <div style="min-width: 0; flex: 1;">
                    <div style="font-size: 10px; font-weight: 700; letter-spacing: 0.05em; color: #637085; text-transform: uppercase;">CLIENTE Y EQUIPO</div>
                    <div style="font-size: 13px; font-weight: 700; color: #172235; margin-top: 3px;">
                        {{ $clienteNombre }} · {{ $reparacion->equipo_descripcion }}
                    </div>
                    <div style="font-size: 11.5px; color: #637085; margin-top: 2px;">
                        {{ $clienteDocTipo }}: {{ $clienteDocNum }} · Solicitante: {{ Auth::user()->nombre_completo ?? 'Técnico' }}
                    </div>
                </div>
                <div style="text-align: right; flex-shrink: 0;">
                    <span style="display: inline-flex; padding: 3px 9px; border-radius: 9999px; background: #EAF8F0; color: #157448; font-size: 11.5px; font-weight: 600;">Sin Cargo</span>
                    <div style="font-size: 12px; font-weight: 700; color: #172235; margin-top: 5px;">Cobro cliente: Bs. 0,00</div>
                </div>
            </div>

            <div style="display: flex; flex-direction: column; gap: 6px;">
                <span style="font-size: 12.5px; font-weight: 700; color: #172235;">Repuestos o insumos a consumir del inventario</span>
                <div style="border: 1px solid #DEE4EC; border-radius: 8px; overflow: hidden;">
                    <table style="width: 100%; border-collapse: collapse; font-size: 12.5px;">
                        <thead>
                            <tr style="background: #F8FAFC; border-bottom: 1px solid #DEE4EC;">
                                <th style="padding: 9px 12px; text-align: left; font-size: 10.5px; font-weight: 700; color: #637085;">PRODUCTO / SKU</th>
                                <th style="padding: 9px 12px; text-align: left; font-size: 10.5px; font-weight: 700; color: #637085;">S/N</th>
                                <th style="padding: 9px 12px; text-align: right; font-size: 10.5px; font-weight: 700; color: #637085;">CANT.</th>
                            </tr>
                        </thead>
                        <tbody id="mciTablaBody"></tbody>
                    </table>
                </div>
            </div>

            <form id="formConsumoInternoModal" method="POST" action="{{ route('taller.reparaciones.sin-cargo', $reparacion->codigo_rep) }}" style="display: flex; flex-direction: column; gap: 14px;">
                @csrf
                <input type="hidden" id="mciDiagHidden" name="diagnostico" value="" />
                <div id="mciRepuestosHidden"></div>

                <div class="rep-field">
                    <label for="mciJustificacion" class="rep-label">Justificación de gratuidad y consumo *</label>
                    <textarea
                        id="mciJustificacion"
                        name="justificacion_sin_cargo"
                        class="rep-textarea"
                        style="min-height: 78px; border-color: #DEE4EC;"
                        placeholder="Describe el motivo de la reparación gratuita y el uso de los insumos del almacén..."
                        minlength="10"
                        required
                    ></textarea>
                </div>

                <div style="background: #FFFBEB; border: 1px solid #FDE68A; border-radius: 8px; padding: 12px 14px; color: #92400E; font-size: 12px; line-height: 1.45; display: flex; align-items: flex-start; gap: 8px;">
                    <span style="width: 18px; height: 18px; border-radius: 9999px; background: #FDE68A; color: #92400E; font-weight: 800; font-size: 12px; display: inline-flex; align-items: center; justify-content: center; flex-shrink: 0; margin-top: 1px;">!</span>
                    <div>
                        <strong>Requiere Autorización Administrativa (AUT):</strong> La salida se registrará como consumo interno autorizado sin generar venta, cobro en Caja ni salida comercial SAL.
                    </div>
                </div>

                <div style="display: flex; align-items: center; justify-content: flex-end; gap: 10px; flex-wrap: wrap;">
                    <button
                        type="button"
                        onclick="document.getElementById('modalConsumoInterno').classList.remove('open')"
                        style="height: 40px; padding: 0 16px; border-radius: 8px; border: none; background: #F1F5F9; color: #374151; font-family: var(--font-sans); font-size: 13px; font-weight: 600; cursor: pointer;"
                    >
                        Cancelar
                    </button>
                    <button
                        type="submit"
                        id="btnEnviarConsumoInterno"
                        style="height: 40px; padding: 0 18px; border-radius: 8px; border: none; background: #2563EB; color: #FFFFFF; font-family: var(--font-sans); font-size: 13px; font-weight: 600; cursor: pointer;"
                    >
                        Enviar Solicitud al Administrador
                    </button>
                </div>
            </form>
        </div>
    </div>

    {{-- MODAL 1 (Presupuesto Enviado) y MODAL 3 (Preparar Devolución sin Reparación) --}}
    @include('taller.reparaciones._modales-servicio')

    {{-- MODAL: AMPLIACIÓN DE PRESUPUESTO (v2, v3...) DESDE EN REPARACIÓN --}}
    <div id="modalAmpliacionV2" class="modal-backdrop" onclick="if (event.target === this) this.classList.remove('open')">
        <div class="modal-card" style="max-width: 640px;">
            <div class="modal-header">
                <div>
                    <h2 class="modal-title">Emitir Ampliación {{ $siguienteVersion }} ({{ $reparacion->codigo_rep }})</h2>
                    <p class="cell-sub">Ingresa únicamente la mano de obra y repuestos adicionales encontrados.</p>
                </div>
                <button type="button" class="modal-close" onclick="document.getElementById('modalAmpliacionV2').classList.remove('open')">×</button>
            </div>
            <form method="POST" action="{{ route('taller.reparaciones.presupuesto', $reparacion->codigo_rep) }}" style="display: flex; flex-direction: column; gap: 14px;">
                @csrf
                <div class="rep-field">
                    <label class="rep-label">Diagnóstico Ampliado *</label>
                    <textarea name="diagnostico" rows="2" class="rep-textarea" required>{{ $reparacion->diagnostico }}</textarea>
                </div>
                <div class="rep-field">
                    <label class="rep-label">Mano de Obra Adicional (Bs.) *</label>
                    <input type="number" name="costo_mano_obra_bs" step="0.01" min="0" value="0.00" class="rep-input code-mono" required />
                </div>
                <div style="border: 1px solid #DEE4EC; border-radius: 8px; padding: 12px;">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 8px;">
                        <span class="rep-label">Repuestos Adicionales</span>
                        <button type="button" class="btn btn-secondary btn-sm" onclick="agregarFilaAmp()">+ Añadir</button>
                    </div>
                    <div id="lineasAmpContainer" style="display: flex; flex-direction: column; gap: 8px;"></div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="rep-btn-secondary" style="height: 40px;" onclick="document.getElementById('modalAmpliacionV2').classList.remove('open')">Cancelar</button>
                    <button type="submit" class="rep-btn-primary" style="height: 40px;">Enviar {{ $siguienteVersion }} al Asesor</button>
                </div>
            </form>
        </div>
    </div>
@endsection

@push('scripts')
<script>
    (function () {
        const CAT_REP = {!! $repuestosCatJson !!};
        const CFG = {!! $repConfigJson !!};
        const DRAFT_KEY = 'infometa_rep_draft_' + CFG.codigo;

        let repuestosSel = [];
        let idxAmp = 0;

        function fmtBs(val) {
            const num = Number.isFinite(Number(val)) ? Number(val) : 0;
            const parts = Math.abs(num).toFixed(2).split('.');
            parts[0] = parts[0].replace(/\B(?=(\d{3})+(?!\d))/g, '.');
            return 'Bs. ' + parts[0] + ',' + parts[1];
        }

        function fmtNum(val) {
            const num = Number.isFinite(Number(val)) ? Number(val) : 0;
            const parts = Math.abs(num).toFixed(2).split('.');
            parts[0] = parts[0].replace(/\B(?=(\d{3})+(?!\d))/g, '.');
            return parts[0] + ',' + parts[1];
        }

        function mostrarToast(msg) {
            const el = document.getElementById('repDraftToast');
            if (!el) return;
            el.textContent = msg;
            el.classList.add('visible');
            setTimeout(function () { el.classList.remove('visible'); }, 3500);
        }

        function obtenerConclusion() {
            const checked = document.querySelector('input[name="conclusion_diag"]:checked');
            return checked ? checked.value : 'reparacion';
        }

        function construirTextoDiagnostico() {
            const sint = (document.getElementById('diagSintomas')?.value || '').trim();
            const prub = (document.getElementById('diagPruebas')?.value || '').trim();
            const hall = (document.getElementById('diagHallazgo')?.value || '').trim();
            const partes = [];
            if (sint) partes.push('Síntomas observados: ' + sint);
            if (prub) partes.push('Pruebas realizadas: ' + prub);
            if (hall) partes.push('Diagnóstico y recomendación: ' + hall);
            return partes.join('\n') || CFG.diagnosticoExistente || '';
        }

        function etiquetaConclusion(val) {
            if (val === 'sin_intervencion') return 'No requiere intervención';
            if (val === 'no_reparable') return 'Equipo no reparable';
            if (val === 'rma') return 'Derivar a Garantía RMA';
            return 'Requiere reparación';
        }

        window.guardarBorradorLocal = function (mensaje) {
            if (!CFG.enFlujoDiagnostico) return;
            const payload = {
                sintomas: document.getElementById('diagSintomas')?.value || '',
                pruebas: document.getElementById('diagPruebas')?.value || '',
                hallazgo: document.getElementById('diagHallazgo')?.value || '',
                conclusion: obtenerConclusion(),
                repuestos: repuestosSel,
                manoObra: document.getElementById('p2ManoObra')?.value || '80.00',
                tiempoEst: document.getElementById('p2TiempoEstimado')?.value || '',
                trabajoProp: document.getElementById('p2TrabajoPropuesto')?.value || '',
                condiciones: document.getElementById('p2Condiciones')?.value || '',
                sinCargo: !!document.getElementById('chkSinCargoP2')?.checked,
                justifSinCargo: document.getElementById('p2JustifSinCargo')?.value || '',
            };
            try {
                localStorage.setItem(DRAFT_KEY, JSON.stringify(payload));
            } catch (e) {}
            if (mensaje) mostrarToast(mensaje);
        };

        function restaurarBorradorLocal() {
            if (!CFG.enFlujoDiagnostico) return;
            try {
                const raw = localStorage.getItem(DRAFT_KEY);
                if (!raw) return;
                const d = JSON.parse(raw);
                if (d.sintomas && document.getElementById('diagSintomas')) document.getElementById('diagSintomas').value = d.sintomas;
                if (d.pruebas && document.getElementById('diagPruebas')) document.getElementById('diagPruebas').value = d.pruebas;
                if (d.hallazgo && document.getElementById('diagHallazgo')) document.getElementById('diagHallazgo').value = d.hallazgo;
                if (d.conclusion) {
                    const r = document.querySelector('input[name="conclusion_diag"][value="' + d.conclusion + '"]');
                    if (r) r.checked = true;
                }
                if (Array.isArray(d.repuestos)) repuestosSel = d.repuestos;
                if (d.manoObra && document.getElementById('p2ManoObra')) document.getElementById('p2ManoObra').value = d.manoObra;
                if (d.tiempoEst && document.getElementById('p2TiempoEstimado')) document.getElementById('p2TiempoEstimado').value = d.tiempoEst;
                if (d.trabajoProp && document.getElementById('p2TrabajoPropuesto')) document.getElementById('p2TrabajoPropuesto').value = d.trabajoProp;
                if (d.condiciones && document.getElementById('p2Condiciones')) document.getElementById('p2Condiciones').value = d.condiciones;
                if (d.justifSinCargo && document.getElementById('p2JustifSinCargo')) document.getElementById('p2JustifSinCargo').value = d.justifSinCargo;
                if (d.sinCargo && document.getElementById('chkSinCargoP2')) {
                    document.getElementById('chkSinCargoP2').checked = true;
                }
            } catch (e) {}
        }

        function actualizarEstilosConclusion() {
            const val = obtenerConclusion();
            document.querySelectorAll('#grupoConclusion .rep-radio-card').forEach(function (lbl) {
                const inp = lbl.querySelector('input');
                lbl.classList.toggle('active', inp && inp.value === val);
            });

            const btn = document.getElementById('btnAccionPaso1');
            if (!btn) return;
            if (val === 'rma') {
                btn.textContent = 'Derivar a Garantía RMA →';
                btn.style.backgroundColor = '#B91C1C';
            } else if (val === 'sin_intervencion' || val === 'no_reparable') {
                btn.textContent = 'Preparar Devolución →';
                btn.style.backgroundColor = '#1E3A5F';
            } else {
                btn.textContent = 'Generar Presupuesto →';
                btn.style.backgroundColor = '#2563EB';
            }
        }

        function agregarRepuestoPorSku(sku) {
            const prod = CAT_REP.find(function (p) { return p.sku === sku; });
            if (!prod) return;
            const existente = repuestosSel.find(function (r) { return r.sku === sku; });
            if (existente) {
                if (existente.cantidad < prod.stock_disponible) {
                    existente.cantidad += 1;
                }
            } else {
                repuestosSel.push({
                    sku: prod.sku,
                    nombre: prod.nombre,
                    precio_bs: parseFloat(prod.precio_bs) || 0,
                    stock_disponible: prod.stock_disponible,
                    requiere_serie: !!prod.requiere_serie,
                    cantidad: 1,
                });
            }
            renderRepuestosP1();
            renderRepuestosP2();
            window.guardarBorradorLocal();
        }

        function renderRepuestosP1() {
            const cont = document.getElementById('listaRepuestosP1');
            const cnt = document.getElementById('p1CountRepuestos');
            if (!cont) return;
            cont.innerHTML = '';
            if (cnt) cnt.textContent = repuestosSel.length + (repuestosSel.length === 1 ? ' seleccionado' : ' seleccionados');

            if (repuestosSel.length === 0) {
                const emp = document.createElement('div');
                emp.style.cssText = 'font-size: 12.5px; color: #637085; text-align: center; padding: 14px; background: #F8FAFC; border-radius: 8px;';
                emp.textContent = 'Busca y agrega repuestos recomendados si la reparación requiere cambio de piezas.';
                cont.appendChild(emp);
                return;
            }

            repuestosSel.forEach(function (item, idx) {
                const card = document.createElement('div');
                card.className = 'rep-rec-item';

                const top = document.createElement('div');
                top.style.cssText = 'display: flex; justify-content: space-between; align-items: flex-start; gap: 8px;';

                const info = document.createElement('div');
                info.style.minWidth = '0';
                const nm = document.createElement('div');
                nm.style.cssText = 'font-size: 13px; font-weight: 600; color: #172235;';
                nm.textContent = item.nombre;
                const sub = document.createElement('div');
                sub.style.cssText = 'font-size: 11.5px; color: #637085; margin-top: 2px;';
                sub.textContent = item.sku + ' · ' + fmtBs(item.precio_bs);
                info.appendChild(nm);
                info.appendChild(sub);

                const btnDel = document.createElement('button');
                btnDel.type = 'button';
                btnDel.textContent = '×';
                btnDel.style.cssText = 'border: none; background: transparent; color: #94A3B8; font-size: 18px; line-height: 1; cursor: pointer;';
                btnDel.addEventListener('click', function () {
                    repuestosSel.splice(idx, 1);
                    renderRepuestosP1();
                    renderRepuestosP2();
                    window.guardarBorradorLocal();
                });

                top.appendChild(info);
                top.appendChild(btnDel);

                const bot = document.createElement('div');
                bot.style.cssText = 'display: flex; align-items: center; justify-content: space-between; gap: 8px; flex-wrap: wrap;';

                const badgeStock = document.createElement('span');
                badgeStock.style.cssText = 'padding: 3px 8px; border-radius: 6px; background: #EAF8F0; color: #157448; font-size: 11px; font-weight: 600;';
                badgeStock.textContent = item.stock_disponible + ' disponibles';

                const rightControls = document.createElement('div');
                rightControls.style.cssText = 'display: inline-flex; align-items: center; gap: 8px;';

                const inpCant = document.createElement('input');
                inpCant.type = 'number';
                inpCant.min = '1';
                inpCant.max = String(item.stock_disponible);
                inpCant.value = String(item.cantidad);
                inpCant.style.cssText = 'width: 50px; height: 30px; border: 1px solid #CBD5E1; border-radius: 6px; text-align: center; font-size: 12.5px; font-weight: 600;';
                inpCant.addEventListener('input', function () {
                    const v = Math.max(1, Math.min(item.stock_disponible, parseInt(this.value, 10) || 1));
                    repuestosSel[idx].cantidad = v;
                    renderRepuestosP2();
                    window.guardarBorradorLocal();
                });

                const badgeProp = document.createElement('span');
                badgeProp.style.cssText = 'padding: 3px 8px; border-radius: 6px; background: #EFF6FF; color: #2563EB; font-size: 11px; font-weight: 600;';
                badgeProp.textContent = '✓ En propuesta';

                rightControls.appendChild(inpCant);
                rightControls.appendChild(badgeProp);

                bot.appendChild(badgeStock);
                bot.appendChild(rightControls);

                card.appendChild(top);
                card.appendChild(bot);
                cont.appendChild(card);
            });
        }

        function renderRepuestosP2() {
            const tbody = document.getElementById('p2TablaRepuestosBody');
            const cnt = document.getElementById('p2CountRepuestos');
            if (!tbody) return;
            tbody.innerHTML = '';

            const esSinCargo = !!document.getElementById('chkSinCargoP2')?.checked;
            const fieldPrefix = esSinCargo ? 'repuestos_internos' : 'repuestos';

            if (cnt) cnt.textContent = repuestosSel.length + (repuestosSel.length === 1 ? ' ítem en propuesta' : ' ítems en propuesta');

            if (repuestosSel.length === 0) {
                const tr = document.createElement('tr');
                const td = document.createElement('td');
                td.colSpan = 6;
                td.style.cssText = 'text-align: center; padding: 24px; color: #637085; font-size: 12.5px;';
                td.textContent = 'Sin repuestos agregados. Puedes enviar un presupuesto de solo mano de obra o pulsar «+ Agregar repuesto».';
                tr.appendChild(td);
                tbody.appendChild(tr);
            } else {
                repuestosSel.forEach(function (item, idx) {
                    const tr = document.createElement('tr');
                    const sub = item.precio_bs * item.cantidad;

                    const tdProd = document.createElement('td');
                    const nm = document.createElement('div');
                    nm.style.cssText = 'font-weight: 600; color: #172235;';
                    nm.textContent = item.nombre;
                    const st = document.createElement('div');
                    st.style.cssText = 'font-size: 11px; color: #157448; font-weight: 600; margin-top: 2px;';
                    st.textContent = item.stock_disponible + ' disponibles';
                    tdProd.appendChild(nm);
                    tdProd.appendChild(st);

                    const hiddenSku = document.createElement('input');
                    hiddenSku.type = 'hidden';
                    hiddenSku.name = fieldPrefix + '[' + idx + '][sku]';
                    hiddenSku.value = item.sku;
                    tdProd.appendChild(hiddenSku);

                    const tdSku = document.createElement('td');
                    tdSku.className = 'code-mono';
                    tdSku.style.fontSize = '12px';
                    tdSku.textContent = item.sku;

                    const tdCant = document.createElement('td');
                    const inp = document.createElement('input');
                    inp.type = 'number';
                    inp.name = fieldPrefix + '[' + idx + '][cantidad]';
                    inp.min = '1';
                    inp.max = String(item.stock_disponible);
                    inp.value = String(item.cantidad);
                    inp.style.cssText = 'width: 60px; height: 32px; border: 1px solid #CBD5E1; border-radius: 6px; text-align: center; font-weight: 600;';
                    inp.addEventListener('input', function () {
                        const v = Math.max(1, Math.min(item.stock_disponible, parseInt(this.value, 10) || 1));
                        repuestosSel[idx].cantidad = v;
                        renderRepuestosP1();
                        recalcularResumenP2();
                        tdSub.textContent = fmtBs(item.precio_bs * v);
                        window.guardarBorradorLocal();
                    });
                    tdCant.appendChild(inp);

                    const tdUnit = document.createElement('td');
                    tdUnit.style.cssText = 'text-align: right; white-space: nowrap;';
                    tdUnit.textContent = fmtBs(item.precio_bs);

                    const tdSub = document.createElement('td');
                    tdSub.style.cssText = 'text-align: right; font-weight: 700; white-space: nowrap;';
                    tdSub.textContent = fmtBs(sub);

                    const tdDel = document.createElement('td');
                    tdDel.style.textAlign = 'center';
                    const bDel = document.createElement('button');
                    bDel.type = 'button';
                    bDel.textContent = '×';
                    bDel.style.cssText = 'border: none; background: #FEF2F2; color: #B91C1C; width: 28px; height: 28px; border-radius: 6px; cursor: pointer; font-weight: 700;';
                    bDel.addEventListener('click', function () {
                        repuestosSel.splice(idx, 1);
                        renderRepuestosP1();
                        renderRepuestosP2();
                        window.guardarBorradorLocal();
                    });
                    tdDel.appendChild(bDel);

                    tr.appendChild(tdProd);
                    tr.appendChild(tdSku);
                    tr.appendChild(tdCant);
                    tr.appendChild(tdUnit);
                    tr.appendChild(tdSub);
                    tr.appendChild(tdDel);
                    tbody.appendChild(tr);
                });
            }

            recalcularResumenP2();
        }

        function recalcularResumenP2() {
            const esSinCargo = !!document.getElementById('chkSinCargoP2')?.checked;
            const conInsumos = repuestosSel.length > 0;
            const justifBox = document.getElementById('bloqueJustifSinCargoP2');
            const justifTxt = document.getElementById('p2JustifSinCargo');
            const btnEnv = document.getElementById('btnEnviarPresupuestoP2');
            if (esSinCargo && justifBox && justifTxt && btnEnv) {
                justifBox.style.display = conInsumos ? 'none' : 'flex';
                justifTxt.required = !conInsumos;
                btnEnv.textContent = conInsumos
                    ? 'Solicitar Consumo Interno →'
                    : 'Confirmar Servicio Sin Cargo →';
            }

            const moInput = document.getElementById('p2ManoObra');
            const moVal = esSinCargo ? 0 : (parseFloat(moInput?.value) || 0);

            let totalRep = 0;
            let totalUnids = 0;
            repuestosSel.forEach(function (r) {
                totalRep += r.precio_bs * r.cantidad;
                totalUnids += r.cantidad;
            });

            const totalBs = esSinCargo ? 0 : (totalRep + moVal);
            const equivUsd = CFG.tasaUsd > 0 ? (totalBs / CFG.tasaUsd) : 0;

            const lblRep = document.getElementById('p2LblCantRep');
            const subRep = document.getElementById('p2SubtotalRep');
            const subMo = document.getElementById('p2SubtotalMo');
            const totEl = document.getElementById('p2TotalEstimadoBs');
            const usdEl = document.getElementById('p2EquivUsd');

            if (lblRep) lblRep.textContent = 'Total de repuestos (' + totalUnids + ')';
            if (subRep) subRep.textContent = fmtBs(esSinCargo ? 0 : totalRep);
            if (subMo) subMo.textContent = fmtBs(moVal);
            if (totEl) totEl.textContent = fmtBs(totalBs);
            if (usdEl) usdEl.textContent = 'Equivalente referencial: $us ' + fmtNum(equivUsd) + ' (TC: ' + fmtNum(CFG.tasaUsd) + ')';
        }

        function aplicarModoSinCargoP2() {
            const chk = document.getElementById('chkSinCargoP2');
            const form = document.getElementById('formPresupuestoPaso2');
            const moInput = document.getElementById('p2ManoObra');
            const justifBox = document.getElementById('bloqueJustifSinCargoP2');
            const justifTxt = document.getElementById('p2JustifSinCargo');
            const pill = document.getElementById('p2EstadoEnviarPill');
            const btnEnv = document.getElementById('btnEnviarPresupuestoP2');
            if (!chk || !form) return;

            const activo = chk.checked;
            const conInsumos = repuestosSel.length > 0;
            if (activo) {
                form.action = CFG.urlSinCargo;
                moInput.value = '0.00';
                moInput.readOnly = true;
                justifBox.style.display = conInsumos ? 'none' : 'flex';
                justifTxt.required = !conInsumos;
                pill.style.background = '#EAF8F0';
                pill.style.borderColor = '#A7F3D0';
                pill.style.color = '#157448';
                pill.innerHTML = '<span>●</span><span>Sin Cargo</span>';
                btnEnv.textContent = conInsumos
                    ? 'Solicitar Consumo Interno →'
                    : 'Confirmar Servicio Sin Cargo →';
            } else {
                form.action = CFG.urlPresupuesto;
                moInput.readOnly = false;
                justifBox.style.display = 'none';
                justifTxt.required = false;
                pill.style.background = '#FFF8EB';
                pill.style.borderColor = '#FDE68A';
                pill.style.color = '#96651D';
                pill.innerHTML = '<span>●</span><span>Pendiente de Autorización</span>';
                btnEnv.textContent = 'Enviar Presupuesto al Asesor →';
            }

            renderRepuestosP2();
        }

        window.irAPaso = function (paso) {
            if (!CFG.enFlujoDiagnostico) return;
            const v1 = document.getElementById('vistaPasoDiagnostico');
            const v2 = document.getElementById('formPresupuestoPaso2');
            const title = document.getElementById('repPageTitle');
            const badge = document.getElementById('repVersionBadge');
            const sub = document.getElementById('repPageSubtitle');
            const bTab = document.getElementById('btnVolverTablero');
            const bDiag = document.getElementById('btnVolverDiagnostico');
            const bcCur = document.querySelector('.breadcrumb-current');

            if (paso === 'presupuesto') {
                const textoDiag = construirTextoDiagnostico();
                if (textoDiag.length < 8) {
                    alert('Completa el diagnóstico encontrado (mínimo 8 caracteres) antes de generar el presupuesto.');
                    document.getElementById('diagHallazgo')?.focus();
                    return;
                }
                document.getElementById('p2ResumenDiagnostico').textContent =
                    textoDiag + '\nConclusión: ' + etiquetaConclusion(obtenerConclusion());

                v1.style.display = 'none';
                v2.style.display = 'flex';
                title.textContent = 'Presupuesto de Reparación';
                badge.style.display = 'inline-flex';
                sub.textContent = 'Define los repuestos, mano de obra y condiciones para autorización del cliente.';
                bTab.style.display = 'none';
                bDiag.style.display = 'inline-flex';
                if (bcCur) bcCur.textContent = 'Diagnóstico › Presupuesto de Reparación';
                renderRepuestosP2();
                window.scrollTo({ top: 0, behavior: 'smooth' });
            } else {
                v2.style.display = 'none';
                v1.style.display = 'flex';
                title.textContent = 'Diagnóstico de Servicio Técnico';
                badge.style.display = 'none';
                sub.textContent = 'Evalúa el equipo recibido, adjunta evidencia inicial y define el siguiente paso técnico.';
                bTab.style.display = 'inline-flex';
                bDiag.style.display = 'none';
                if (bcCur) bcCur.textContent = 'Diagnóstico de Servicio Técnico';
                window.scrollTo({ top: 0, behavior: 'smooth' });
            }
        };

        window.ejecutarAccionPaso1 = function () {
            const conc = obtenerConclusion();
            const textoDiag = construirTextoDiagnostico();
            window.guardarBorradorLocal();

            if (conc === 'reparacion') {
                window.irAPaso('presupuesto');
                return;
            }

            if (conc === 'rma') {
                if (textoDiag.length < 10) {
                    alert('Detalla el informe técnico de falla de fábrica (mínimo 10 caracteres) para derivar a Garantía RMA.');
                    document.getElementById('diagHallazgo')?.focus();
                    return;
                }
                if (!confirm('¿Confirmas derivar esta orden a Garantía RMA como Sin Cargo?')) return;
                document.getElementById('rmaDiagHidden').value = textoDiag;
                try { localStorage.removeItem(DRAFT_KEY); } catch (e) {}
                document.getElementById('formEscalarRmaDirecto').submit();
                return;
            }

            const devPayload = Object.assign({}, CFG.devolucionBase || {}, {
                tiene_presupuesto: false,
                motivo_titulo: conc === 'no_reparable'
                    ? 'Equipo no reparable — Devolución al cliente'
                    : 'Equipo sin intervención técnica',
                nota_extra: textoDiag ? ('Diagnóstico: ' + textoDiag) : '',
            });
            window.abrirModalPrepararDevolucion(devPayload);
        };

        /* Buscador en vivo Paso 1 */
        const inpBuscP1 = document.getElementById('buscadorRepuestosP1');
        const resBuscP1 = document.getElementById('resultadosRepuestosP1');
        if (inpBuscP1 && resBuscP1) {
            inpBuscP1.addEventListener('input', function () {
                const q = this.value.trim().toLowerCase();
                resBuscP1.innerHTML = '';
                if (!q) {
                    resBuscP1.classList.remove('open');
                    return;
                }
                const matches = CAT_REP.filter(function (p) {
                    return p.nombre.toLowerCase().includes(q) || p.sku.toLowerCase().includes(q);
                }).slice(0, 8);

                if (matches.length === 0) {
                    const empty = document.createElement('div');
                    empty.style.cssText = 'padding: 10px 12px; font-size: 12px; color: #637085;';
                    empty.textContent = 'Sin repuestos disponibles con ese criterio.';
                    resBuscP1.appendChild(empty);
                } else {
                    matches.forEach(function (p) {
                        const btn = document.createElement('button');
                        btn.type = 'button';
                        btn.className = 'rep-search-row';
                        const l = document.createElement('div');
                        const t = document.createElement('div');
                        t.style.cssText = 'font-weight: 600; color: #172235;';
                        t.textContent = p.nombre;
                        const s = document.createElement('div');
                        s.style.cssText = 'font-size: 11px; color: #637085;';
                        s.textContent = p.sku + ' · ' + p.stock_disponible + ' disp.';
                        l.appendChild(t);
                        l.appendChild(s);

                        const r = document.createElement('strong');
                        r.style.cssText = 'color: #2563EB; white-space: nowrap;';
                        r.textContent = fmtBs(p.precio_bs);

                        btn.appendChild(l);
                        btn.appendChild(r);
                        btn.addEventListener('click', function () {
                            agregarRepuestoPorSku(p.sku);
                            inpBuscP1.value = '';
                            resBuscP1.classList.remove('open');
                        });
                        resBuscP1.appendChild(btn);
                    });
                }
                resBuscP1.classList.add('open');
            });
        }

        /* Modal Agregar Repuesto Paso 2 */
        window.abrirModalAgregarRepuesto = function () {
            document.getElementById('buscadorRepuestosModal').value = '';
            pintarListaModalRepuestos('');
            document.getElementById('modalAgregarRepuestoP2').classList.add('open');
        };

        function pintarListaModalRepuestos(q) {
            const cont = document.getElementById('listaRepuestosModal');
            if (!cont) return;
            cont.innerHTML = '';
            const filtro = (q || '').trim().toLowerCase();
            const items = CAT_REP.filter(function (p) {
                return !filtro || p.nombre.toLowerCase().includes(filtro) || p.sku.toLowerCase().includes(filtro);
            }).slice(0, 25);

            items.forEach(function (p) {
                const row = document.createElement('div');
                row.style.cssText = 'border: 1px solid #E2E8F0; border-radius: 8px; padding: 10px 12px; display: flex; justify-content: space-between; align-items: center; gap: 10px;';
                const l = document.createElement('div');
                const nm = document.createElement('div');
                nm.style.cssText = 'font-size: 13px; font-weight: 600; color: #172235;';
                nm.textContent = p.nombre;
                const sb = document.createElement('div');
                sb.style.cssText = 'font-size: 11.5px; color: #637085;';
                sb.textContent = p.sku + ' · ' + fmtBs(p.precio_bs) + ' · ' + p.stock_disponible + ' disponibles';
                l.appendChild(nm);
                l.appendChild(sb);

                const btn = document.createElement('button');
                btn.type = 'button';
                btn.textContent = '+ Agregar';
                btn.style.cssText = 'height: 32px; padding: 0 12px; border-radius: 6px; border: none; background: #EFF6FF; color: #2563EB; font-weight: 600; font-size: 12px; cursor: pointer; flex-shrink: 0;';
                btn.addEventListener('click', function () {
                    agregarRepuestoPorSku(p.sku);
                    document.getElementById('modalAgregarRepuestoP2').classList.remove('open');
                });

                row.appendChild(l);
                row.appendChild(btn);
                cont.appendChild(row);
            });
        }

        document.getElementById('buscadorRepuestosModal')?.addEventListener('input', function () {
            pintarListaModalRepuestos(this.value);
        });

        /* Auto-subir fotos WebP preservando borrador */
        document.getElementById('inputFotosDiag')?.addEventListener('change', function () {
            if (this.files && this.files.length > 0) {
                window.guardarBorradorLocal();
                document.getElementById('formSubirFotosDiag').submit();
            }
        });

        function abrirModalConsumoInterno(diagnosticoCompleto) {
            const tbody = document.getElementById('mciTablaBody');
            const hiddenCont = document.getElementById('mciRepuestosHidden');
            tbody.innerHTML = '';
            hiddenCont.innerHTML = '';

            repuestosSel.forEach(function (item, idx) {
                const tr = document.createElement('tr');
                tr.style.borderBottom = '1px solid #EEF2F6';

                const tdProd = document.createElement('td');
                tdProd.style.padding = '10px 12px';
                const nm = document.createElement('div');
                nm.style.cssText = 'font-weight: 700; color: #172235;';
                nm.textContent = item.nombre;
                const sk = document.createElement('div');
                sk.className = 'code-mono';
                sk.style.cssText = 'font-size: 11px; color: #637085; margin-top: 2px;';
                sk.textContent = item.sku;
                tdProd.appendChild(nm);
                tdProd.appendChild(sk);

                const tdSn = document.createElement('td');
                tdSn.style.cssText = 'padding: 10px 12px; color: #637085; font-size: 12px;';
                tdSn.textContent = item.requiere_serie ? 'Se asigna al instalar' : 'No aplica';

                const tdCant = document.createElement('td');
                tdCant.style.cssText = 'padding: 10px 12px; text-align: right; font-weight: 700; color: #172235;';
                tdCant.textContent = String(item.cantidad);

                tr.appendChild(tdProd);
                tr.appendChild(tdSn);
                tr.appendChild(tdCant);
                tbody.appendChild(tr);

                const hSku = document.createElement('input');
                hSku.type = 'hidden';
                hSku.name = 'repuestos_internos[' + idx + '][sku]';
                hSku.value = item.sku;

                const hCant = document.createElement('input');
                hCant.type = 'hidden';
                hCant.name = 'repuestos_internos[' + idx + '][cantidad]';
                hCant.value = String(item.cantidad);

                hiddenCont.appendChild(hSku);
                hiddenCont.appendChild(hCant);
            });

            if (tbody.lastElementChild) {
                tbody.lastElementChild.style.borderBottom = 'none';
            }

            document.getElementById('mciDiagHidden').value = diagnosticoCompleto;
            const justP2 = (document.getElementById('p2JustifSinCargo')?.value || '').trim();
            if (justP2 && !document.getElementById('mciJustificacion').value.trim()) {
                document.getElementById('mciJustificacion').value = justP2;
            }
            document.getElementById('modalConsumoInterno').classList.add('open');
        }

        /* Al enviar Paso 2: si es Sin Cargo con repuestos, abrir Modal 2 (Solicitar Consumo Interno) */
        document.getElementById('formPresupuestoPaso2')?.addEventListener('submit', function (ev) {
            const base = construirTextoDiagnostico();
            const tiempo = (document.getElementById('p2TiempoEstimado')?.value || '').trim();
            const trabajo = (document.getElementById('p2TrabajoPropuesto')?.value || '').trim();
            const cond = (document.getElementById('p2Condiciones')?.value || '').trim();

            const extras = [];
            if (base) extras.push(base);
            if (trabajo) extras.push('Trabajo propuesto: ' + trabajo);
            if (tiempo) extras.push('Tiempo estimado: ' + tiempo);
            if (cond) extras.push('Condiciones: ' + cond);

            const diagFinal = extras.join('\n') || 'Diagnóstico técnico completado en taller.';
            document.getElementById('p2DiagnosticoHidden').value = diagFinal;

            const esSinCargo = !!document.getElementById('chkSinCargoP2')?.checked;
            if (esSinCargo && repuestosSel.length > 0) {
                ev.preventDefault();
                abrirModalConsumoInterno(diagFinal);
                return;
            }

            try { localStorage.removeItem(DRAFT_KEY); } catch (e) {}
        });

        document.getElementById('formConsumoInternoModal')?.addEventListener('submit', function () {
            try { localStorage.removeItem(DRAFT_KEY); } catch (e) {}
            const btn = document.getElementById('btnEnviarConsumoInterno');
            if (btn) {
                btn.disabled = true;
                btn.textContent = 'Enviando solicitud...';
            }
        });

        /* Eventos radio conclusión, mano de obra y sin cargo */
        document.querySelectorAll('input[name="conclusion_diag"]').forEach(function (r) {
            r.addEventListener('change', function () {
                actualizarEstilosConclusion();
                window.guardarBorradorLocal();
            });
        });

        document.getElementById('p2ManoObra')?.addEventListener('input', function () {
            recalcularResumenP2();
            window.guardarBorradorLocal();
        });

        document.getElementById('chkSinCargoP2')?.addEventListener('change', function () {
            aplicarModoSinCargoP2();
            window.guardarBorradorLocal();
        });

        /* Ampliación v2/v3 modal helper */
        window.agregarFilaAmp = function () {
            const cont = document.getElementById('lineasAmpContainer');
            if (!cont) return;
            const idx = idxAmp++;
            const row = document.createElement('div');
            row.style.cssText = 'display: grid; grid-template-columns: 1fr 86px 36px; gap: 8px; align-items: center;';

            const sel = document.createElement('select');
            sel.name = 'repuestos[' + idx + '][sku]';
            sel.className = 'rep-input';
            sel.required = true;
            const defOpt = document.createElement('option');
            defOpt.value = '';
            defOpt.textContent = 'Selecciona repuesto disponible...';
            sel.appendChild(defOpt);
            CAT_REP.forEach(function (r) {
                const o = document.createElement('option');
                o.value = r.sku;
                o.textContent = r.sku + ' — ' + r.nombre + ' (' + fmtBs(r.precio_bs) + ' · Disp: ' + r.stock_disponible + ')';
                sel.appendChild(o);
            });

            const inp = document.createElement('input');
            inp.type = 'number';
            inp.name = 'repuestos[' + idx + '][cantidad]';
            inp.min = '1';
            inp.value = '1';
            inp.className = 'rep-input code-mono';
            inp.required = true;

            const del = document.createElement('button');
            del.type = 'button';
            del.textContent = '×';
            del.style.cssText = 'height: 40px; border-radius: 8px; border: 1px solid #FECACA; background: #FEF2F2; color: #B91C1C; cursor: pointer; font-weight: 700;';
            del.addEventListener('click', function () { row.remove(); });

            row.appendChild(sel);
            row.appendChild(inp);
            row.appendChild(del);
            cont.appendChild(row);
        };

        if (CFG.enFlujoDiagnostico) {
            restaurarBorradorLocal();
            actualizarEstilosConclusion();
            renderRepuestosP1();
            aplicarModoSinCargoP2();
        }
    })();
</script>
@endpush
