@extends('layouts.app')

@php
    $estadoTec = $orden->estado_tecnico;
    $sal = $orden->salidasComerciales->first();
    $porcentajeSeries = $progresoSeries['total_requeridos'] > 0
        ? (int) round(($progresoSeries['total_registrados'] / $progresoSeries['total_requeridos']) * 100)
        : 100;
    $faltantesSeries = max(0, (int) $progresoSeries['total_requeridos'] - (int) $progresoSeries['total_registrados']);
    $checklistGuardado = is_array($intervencion?->checklist_calidad_json) ? $intervencion->checklist_calidad_json : [];

    $pasoActivo = match ($estadoTec) {
        'Pendiente' => 0,
        'En Ensamblaje' => 1,
        'Instalación de Programas' => 2,
        'Control de Calidad' => 3,
        'Lista para Entrega' => 4,
        default => 1,
    };

    $etapasStepper = [
        1 => 'En Ensamblaje (S/N y Fotos)',
        2 => 'Instalación de Programas',
        3 => 'Control de Calidad',
        4 => 'Lista para Entrega',
    ];

    $breadcrumbEtapa = match ($estadoTec) {
        'Pendiente' => 'Recepción Física en Taller',
        'En Ensamblaje' => 'En Ensamblaje (S/N y Fotos)',
        'Instalación de Programas' => 'Instalación de Programas',
        'Control de Calidad' => 'Control de Calidad',
        'Lista para Entrega' => 'Lista para Entrega',
        default => $estadoTec,
    };

    $qaEstadoTexto = $intervencion?->resultado_calidad ?: 'Pendiente';
    $qaTone = match ($qaEstadoTexto) {
        'Control Aprobado' => ['color' => '#157448', 'iconBg' => '#EAF8F0', 'iconFg' => '#157448'],
        'Requiere Correcciones' => ['color' => '#B91C1C', 'iconBg' => '#FEF2F2', 'iconFg' => '#DC2626'],
        default => ['color' => '#B45309', 'iconBg' => '#FFF8EB', 'iconFg' => '#B45309'],
    };

    $seriesDispPorSkuJs = $seriesDisponiblesPorSku->map(fn ($col) => $col->pluck('numero_serie')->values());
@endphp

@section('title', 'Ensamblaje ' . $orden->codigo_ord . ' — Taller | InfoMeta')
@section('breadcrumb-parent', 'Módulo técnico › Tablero de Órdenes')
@section('breadcrumb-current', $orden->codigo_ord . ' › ' . $breadcrumbEtapa)

@section('content')
    <style>
        .ens-page {
            display: flex;
            flex-direction: column;
            gap: 20px;
        }

        /* Encabezado */
        .ens-header {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 16px;
            flex-wrap: wrap;
        }

        .ens-eyebrow {
            font-size: 11px;
            font-weight: 700;
            letter-spacing: 0.08em;
            color: #2563EB;
            text-transform: uppercase;
            display: block;
            margin-bottom: 4px;
        }

        .ens-title {
            font-size: 27px;
            font-weight: 700;
            color: #172333;
            line-height: 1.2;
            letter-spacing: -0.02em;
            margin: 0;
        }

        .ens-badges-row {
            display: flex;
            align-items: center;
            gap: 8px;
            flex-wrap: wrap;
            margin-top: 8px;
        }

        .ens-state-pill {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 4px 10px;
            border-radius: 9999px;
            font-size: 12px;
            font-weight: 600;
            border: 1px solid #DEE4EC;
            background-color: #F8FAFC;
            color: #334155;
            white-space: nowrap;
        }

        .ens-state-pill.blue {
            background-color: #EFF6FF;
            border-color: #BFDBFE;
            color: #1D4ED8;
        }

        .ens-state-pill.green {
            background-color: #EAF8F0;
            border-color: #BDE3CD;
            color: #157448;
        }

        .ens-state-pill.amber {
            background-color: #FFF8EB;
            border-color: #FDE68A;
            color: #96651D;
        }

        .ens-header-actions {
            display: flex;
            align-items: center;
            gap: 10px;
            flex-wrap: wrap;
        }

        .ens-btn-sec {
            height: 40px;
            padding: 0 15px;
            border-radius: 8px;
            border: 1px solid #D1D5DB;
            background-color: #FFFFFF;
            color: #172333;
            font-family: var(--font-sans);
            font-size: 13px;
            font-weight: 600;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 7px;
            cursor: pointer;
            white-space: nowrap;
            transition: background-color 0.15s ease, border-color 0.15s ease;
        }

        .ens-btn-sec:hover {
            background-color: #F8FAFC;
            border-color: #9CA3AF;
        }

        .ens-btn-pri {
            height: 42px;
            padding: 0 18px;
            border-radius: 8px;
            border: none;
            background-color: #2563EB;
            color: #FFFFFF;
            font-family: var(--font-sans);
            font-size: 13.5px;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 7px;
            cursor: pointer;
            white-space: nowrap;
            transition: background-color 0.15s ease, opacity 0.15s ease;
        }

        .ens-btn-pri:hover:not(:disabled) {
            background-color: #1D4ED8;
        }

        .ens-btn-pri:disabled {
            opacity: 0.45;
            cursor: not-allowed;
        }

        .ens-btn-green {
            height: 42px;
            padding: 0 20px;
            border-radius: 8px;
            border: none;
            background-color: #157448;
            color: #FFFFFF;
            font-family: var(--font-sans);
            font-size: 13.5px;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 7px;
            cursor: pointer;
            white-space: nowrap;
            transition: background-color 0.15s ease, opacity 0.15s ease;
        }

        .ens-btn-green:hover:not(:disabled) {
            background-color: #115E3A;
        }

        .ens-btn-green:disabled {
            opacity: 0.45;
            cursor: not-allowed;
        }

        /* 3 Tarjetas KPI Horizontales Unificadas */
        .ens-kpi-grid {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 16px;
        }

        .ens-kpi-card {
            background-color: #FFFFFF;
            border: 1px solid #E5E9EF;
            border-radius: 12px;
            padding: 20px;
            height: 100%;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 14px;
            box-shadow: var(--shadow-card);
        }

        .ens-kpi-copy {
            display: flex;
            flex-direction: column;
            gap: 4px;
            min-width: 0;
            flex: 1;
        }

        .ens-kpi-title {
            font-size: 13px;
            font-weight: 600;
            color: #172333;
            line-height: 1.3;
        }

        .ens-kpi-sub {
            font-size: 11.5px;
            color: #697586;
            line-height: 1.35;
        }

        .ens-kpi-right {
            display: flex;
            align-items: center;
            gap: 12px;
            flex-shrink: 0;
        }

        .ens-kpi-val {
            font-size: 28px;
            font-weight: 700;
            color: #172333;
            line-height: 1;
            white-space: nowrap;
            font-variant-numeric: tabular-nums;
            letter-spacing: -0.02em;
        }

        .ens-kpi-val.text {
            font-size: 15.5px;
            letter-spacing: -0.01em;
        }

        .ens-kpi-icon {
            width: 42px;
            height: 42px;
            border-radius: 10px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 12px;
            font-weight: 700;
            font-family: var(--font-mono);
            flex-shrink: 0;
        }

        /* Stepper Horizontal de 4 Pasos */
        .ens-stepper {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            padding: 14px 20px;
            background-color: #FFFFFF;
            border: 1px solid #DEE4EC;
            border-radius: 12px;
            box-shadow: var(--shadow-card);
            flex-wrap: wrap;
        }

        .ens-step-item {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            font-size: 12.5px;
            font-weight: 500;
            color: #64748B;
            white-space: nowrap;
        }

        .ens-step-dot {
            width: 24px;
            height: 24px;
            border-radius: 9999px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 11.5px;
            font-weight: 700;
            background-color: #F1F5F9;
            color: #64748B;
            flex-shrink: 0;
        }

        .ens-step-item.done {
            color: #157448;
            font-weight: 600;
        }

        .ens-step-item.done .ens-step-dot {
            background-color: #EAF8F0;
            color: #157448;
            border: 1px solid #BDE3CD;
        }

        .ens-step-item.active {
            color: #2563EB;
            font-weight: 700;
        }

        .ens-step-item.active .ens-step-dot {
            background-color: #2563EB;
            color: #FFFFFF;
        }

        .ens-step-line {
            flex: 1;
            min-width: 18px;
            height: 2px;
            background-color: #E2E8F0;
            border-radius: 2px;
        }

        .ens-step-line.done {
            background-color: #86EFAC;
        }

        /* Tarjetas de Etapa */
        .ens-card {
            background-color: #FFFFFF;
            border: 1px solid #DEE4EC;
            border-radius: 12px;
            box-shadow: var(--shadow-card);
            overflow: hidden;
        }

        .ens-card-head {
            padding: 18px 22px;
            border-bottom: 1px solid #EEF2F6;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            flex-wrap: wrap;
        }

        .ens-card-title {
            font-size: 16px;
            font-weight: 700;
            color: #172333;
            margin: 0;
        }

        .ens-card-sub {
            font-size: 12.5px;
            color: #637085;
            margin: 3px 0 0 0;
        }

        .ens-card-body {
            padding: 20px 22px;
            display: flex;
            flex-direction: column;
            gap: 16px;
        }

        .ens-card-footer {
            padding: 16px 22px;
            background-color: #F8FAFC;
            border-top: 1px solid #EEF2F6;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 14px;
            flex-wrap: wrap;
        }

        /* Tabla de componentes */
        .ens-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 13px;
        }

        .ens-table thead tr {
            background-color: #F8FAFC;
            border-bottom: 1px solid #E5E9EF;
        }

        .ens-table th {
            padding: 11px 16px;
            text-align: left;
            font-size: 11px;
            font-weight: 700;
            color: #637085;
            text-transform: uppercase;
            letter-spacing: 0.04em;
            white-space: nowrap;
        }

        .ens-table td {
            padding: 13px 16px;
            border-bottom: 1px solid #F1F5F9;
            vertical-align: middle;
        }

        .ens-table tbody tr:last-child td {
            border-bottom: none;
        }

        .ens-sn-chip {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 4px 10px 4px 5px;
            border-radius: 8px;
            border: 1px solid #DBEAFE;
            background-color: #F8FAFF;
            text-decoration: none;
            color: #1E3A8A;
            font-size: 12px;
            font-weight: 600;
            transition: border-color 0.15s ease, background-color 0.15s ease;
        }

        .ens-sn-chip:hover {
            border-color: #93C5FD;
            background-color: #EFF6FF;
        }

        .ens-sn-thumb {
            width: 30px;
            height: 30px;
            border-radius: 6px;
            object-fit: cover;
            border: 1px solid #CBD5E1;
            flex-shrink: 0;
        }

        .ens-btn-row-sn {
            height: 34px;
            padding: 0 13px;
            border-radius: 7px;
            border: none;
            background-color: #2563EB;
            color: #FFFFFF;
            font-family: var(--font-sans);
            font-size: 12px;
            font-weight: 600;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            white-space: nowrap;
        }

        .ens-btn-row-sn:hover {
            background-color: #1D4ED8;
        }

        /* Checklist QA */
        .eqa-list {
            border: 1px solid #DEE4EC;
            border-radius: 10px;
            padding: 4px 16px;
            background-color: #FFFFFF;
        }

        .eqa-item-row {
            padding: 13px 0;
            border-bottom: 1px solid #EEF2F6;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            flex-wrap: wrap;
        }

        .eqa-item-row:last-child {
            border-bottom: none;
        }

        .eqa-toggle-group {
            display: inline-flex;
            gap: 6px;
            flex-shrink: 0;
        }

        .eqa-toggle-btn {
            height: 34px;
            padding: 0 12px;
            border-radius: 7px;
            border: 1px solid #DEE4EC;
            background: #FFFFFF;
            color: #637085;
            font-family: var(--font-sans);
            font-size: 12px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.15s ease;
        }

        .eqa-toggle-btn.ok-active {
            background: #EAF8F0;
            border-color: #BDE3CD;
            color: #157448;
        }

        .eqa-toggle-btn.fail-active {
            background: #FEF2F2;
            border-color: #FECACA;
            color: #B91C1C;
        }

        /* Bloque opcional de foto general en Etapa 2 */
        .ens-soft-box {
            background-color: #F8FAFC;
            border: 1px solid #E5E9EF;
            border-radius: 10px;
            padding: 15px 18px;
            display: flex;
            flex-direction: column;
            gap: 10px;
        }

        /* Acordeones inferiores (Resumen + Galería) */
        .ens-details {
            background-color: #FFFFFF;
            border: 1px solid #DEE4EC;
            border-radius: 12px;
            box-shadow: var(--shadow-card);
            overflow: hidden;
        }

        .ens-details summary {
            padding: 16px 22px;
            cursor: pointer;
            list-style: none;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            font-size: 15px;
            font-weight: 700;
            color: #172333;
            user-select: none;
        }

        .ens-details summary::-webkit-details-marker {
            display: none;
        }

        .ens-details[open] summary {
            border-bottom: 1px solid #EEF2F6;
        }

        .ens-gallery-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(185px, 1fr));
            gap: 14px;
        }

        .ens-photo-card {
            border: 1px solid #E2E8F0;
            border-radius: 10px;
            overflow: hidden;
            background-color: #FAFBFD;
            text-decoration: none;
            color: inherit;
            display: flex;
            flex-direction: column;
            transition: border-color 0.15s ease, transform 0.15s ease;
        }

        .ens-photo-card:hover {
            border-color: #93C5FD;
            transform: translateY(-1px);
        }

        .ens-photo-card img {
            width: 100%;
            height: 128px;
            object-fit: cover;
            display: block;
            background-color: #F1F5F9;
        }

        .ens-photo-meta {
            padding: 9px 11px;
            display: flex;
            flex-direction: column;
            gap: 2px;
        }

        /* Vista previa en modal S/N */
        .ens-preview-wrap {
            display: none;
            border: 1px solid #DEE4EC;
            border-radius: 10px;
            padding: 10px;
            background-color: #F8FAFC;
            align-items: center;
            gap: 12px;
        }

        .ens-preview-wrap.visible {
            display: flex;
        }

        .ens-preview-img {
            width: 68px;
            height: 68px;
            border-radius: 8px;
            object-fit: cover;
            border: 1px solid #CBD5E1;
            flex-shrink: 0;
        }

        @media (max-width: 1040px) {
            .ens-kpi-grid {
                grid-template-columns: 1fr;
            }
        }

        @media (max-width: 680px) {
            .ens-step-line {
                display: none;
            }
        }
    </style>

    <div class="ens-page">
        {{-- 1. ENCABEZADO LIMPIO CON ESTADOS INDEPENDIENTES Y HANDOFF QR --}}
        <header class="ens-header">
            <div>
                <span class="ens-eyebrow">PANEL DEL TÉCNICO · ENSAMBLAJE DE PC</span>
                <h1 class="ens-title">
                    Orden <span class="code-mono text-2xl font-bold text-blue-600 whitespace-nowrap" style="font-size: inherit; font-weight: 700; color: #2563EB; white-space: nowrap;">{{ $orden->codigo_ord }}</span>
                    — {{ $orden->cliente?->nombre_razon_social ?? 'Cliente' }}
                </h1>
                <div class="ens-badges-row">
                    <span class="ens-state-pill {{ $estadoTec === 'Lista para Entrega' ? 'green' : ($estadoTec === 'Pendiente' ? 'amber' : 'blue') }}">
                        Técnico: <strong>{{ $estadoTec }}</strong>
                    </span>
                    <span class="ens-state-pill {{ $orden->estado_financiero === 'Pagada' ? 'green' : 'amber' }}">
                        Financiero: <strong>{{ $orden->estado_financiero }}</strong>{{ $sal ? ' · ' . $sal->codigo_sal : '' }}
                    </span>
                    <span class="ens-state-pill {{ $orden->estado_entrega === 'Entregada' ? 'green' : '' }}">
                        Entrega: <strong>{{ $orden->estado_entrega }}</strong>
                    </span>
                </div>
            </div>

            <div class="ens-header-actions">
                @if ($esTecnicoAsignado && $enCurso && $urlHandoff)
                    <button type="button" class="ens-btn-sec" onclick="abrirModalQrHandoff()">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <rect x="3" y="3" width="7" height="7"></rect>
                            <rect x="14" y="3" width="7" height="7"></rect>
                            <rect x="3" y="14" width="7" height="7"></rect>
                            <path d="M14 14h3v3h-3zM20 14v3h-3M14 20h6"></path>
                        </svg>
                        <span>Continuar en Móvil (QR)</span>
                    </button>
                @endif
                <a href="{{ route('taller.dashboard') }}" class="ens-btn-sec">← Volver al Tablero</a>
            </div>
        </header>

        {{-- 2. TRES TARJETAS KPI HORIZONTALES UNIFICADAS --}}
        <section class="ens-kpi-grid" aria-label="Indicadores del ensamblaje">
            <article class="ens-kpi-card">
                <div class="ens-kpi-copy">
                    <span class="ens-kpi-title">Trazabilidad S/N + Foto</span>
                    <span class="ens-kpi-sub" style="color: {{ $progresoSeries['completo'] ? '#157448' : '#B45309' }}; font-weight: 500;">
                        {{ $progresoSeries['completo'] ? '100% de series y etiquetas completas' : 'Obligatorio antes de avanzar' }}
                    </span>
                </div>
                <div class="ens-kpi-right">
                    <span class="ens-kpi-val">{{ $progresoSeries['total_registrados'] }} / {{ $progresoSeries['total_requeridos'] }}</span>
                    <div
                        class="ens-kpi-icon"
                        style="background-color: {{ $progresoSeries['completo'] ? '#EAF8F0' : '#FFF8EB' }}; color: {{ $progresoSeries['completo'] ? '#157448' : '#B45309' }};"
                        aria-hidden="true"
                    >
                        {{ $porcentajeSeries }}%
                    </div>
                </div>
            </article>

            <article class="ens-kpi-card">
                <div class="ens-kpi-copy" style="gap: 3px;">
                    <span style="font-size: 12px; font-weight: 600; color: #697586; line-height: 1.25;">Técnico Responsable</span>
                    <span
                        style="font-size: 16px; font-weight: 700; color: #0F172A; line-height: 1.25; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;"
                        title="{{ $intervencion?->tecnico?->nombre_completo ?? 'Sin asignar' }}"
                    >
                        {{ $intervencion?->tecnico?->nombre_completo ?? 'Sin asignar' }}
                    </span>
                    <span class="ens-kpi-sub" style="white-space: nowrap;">
                        {{ $intervencion ? 'Inicio: ' . $intervencion->fecha_inicio->format('d/m/Y · H:i') : 'En espera de toma de orden' }}
                    </span>
                </div>
                <div class="ens-kpi-icon" style="background-color: #EFF6FF; color: #2563EB;" aria-hidden="true">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
                        <circle cx="12" cy="7" r="4"></circle>
                    </svg>
                </div>
            </article>

            <article class="ens-kpi-card">
                <div class="ens-kpi-copy">
                    <span class="ens-kpi-title">Control de Calidad</span>
                    <span class="ens-kpi-sub">{{ $evidencias->count() }} {{ $evidencias->count() === 1 ? 'evidencia WebP' : 'evidencias WebP' }}</span>
                </div>
                <div class="ens-kpi-right">
                    <span class="ens-kpi-val text" style="color: {{ $qaTone['color'] }};">{{ $qaEstadoTexto }}</span>
                    <div
                        class="ens-kpi-icon"
                        style="background-color: {{ $qaTone['iconBg'] }}; color: {{ $qaTone['iconFg'] }};"
                        aria-hidden="true"
                    >
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path>
                            <path d="M9 12l2 2 4-4"></path>
                        </svg>
                    </div>
                </div>
            </article>
        </section>

        {{-- 3. STEPPER VISUAL DE 4 PASOS --}}
        <nav class="ens-stepper" aria-label="Etapas del ensamblaje">
            @foreach ($etapasStepper as $numPaso => $nombrePaso)
                @php
                    $esDone = $pasoActivo > $numPaso || ($pasoActivo === 4 && $numPaso === 4);
                    $esActive = $pasoActivo === $numPaso && $pasoActivo < 4;
                @endphp
                <div class="ens-step-item {{ $esDone ? 'done' : ($esActive ? 'active' : '') }}">
                    <span class="ens-step-dot">{{ $esDone ? '✓' : $numPaso }}</span>
                    <span>{{ $numPaso }}. {{ $nombrePaso }}</span>
                </div>
                @if ($numPaso < count($etapasStepper))
                    <div class="ens-step-line {{ $pasoActivo > $numPaso ? 'done' : '' }}" aria-hidden="true"></div>
                @endif
            @endforeach
        </nav>

        {{-- ================================================================= --}}
        {{-- ESTADO: PENDIENTE (VERIFICACIÓN FÍSICA E INICIO)                  --}}
        {{-- ================================================================= --}}
        @if ($estadoTec === 'Pendiente')
            <section class="ens-card">
                <div class="ens-card-head">
                    <div>
                        <h2 class="ens-card-title">Verificación de Recepción Física en Taller</h2>
                        <p class="ens-card-sub">Confirma que recibiste todos los componentes antes de asignar la orden a tu estación de armado.</p>
                    </div>
                </div>
                <form method="POST" action="{{ route('taller.ensamblajes.iniciar', $orden->codigo_ord) }}">
                    @csrf
                    <div class="ens-card-body">
                        <div class="table-responsive" style="border: 1px solid #E5E9EF; border-radius: 10px;">
                            <table class="ens-table">
                                <thead>
                                    <tr>
                                        <th>SKU</th>
                                        <th>Componente</th>
                                        <th style="text-align: center;">Cant.</th>
                                        <th>Control Serie</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($progresoSeries['items'] as $item)
                                        <tr>
                                            <td><span class="code-mono">{{ $item['sku'] }}</span></td>
                                            <td>
                                                <div style="font-weight: 600; color: #172333;">{{ $item['nombre'] }}</div>
                                                @if ($item['marca'])
                                                    <div style="font-size: 11.5px; color: #697586;">{{ $item['marca'] }}</div>
                                                @endif
                                            </td>
                                            <td style="text-align: center; font-weight: 700;">{{ $item['cantidad_requerida'] }}</td>
                                            <td>
                                                @if ($item['requiere_serie'])
                                                    <span class="badge badge-info">Requiere S/N + Foto WebP</span>
                                                @else
                                                    <span class="badge badge-neutral">No requiere S/N</span>
                                                @endif
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>

                        <label style="display: flex; align-items: center; gap: 10px; font-size: 13.5px; font-weight: 600; color: #172333; cursor: pointer; background: #F8FAFC; border: 1px solid #DEE4EC; border-radius: 10px; padding: 13px 16px;">
                            <input type="checkbox" name="recepcion_verificada" value="1" required style="width: 18px; height: 18px; accent-color: #2563EB;" />
                            <span>Confirmo haber verificado físicamente la recepción completa de los componentes listados.</span>
                        </label>
                    </div>
                    <div class="ens-card-footer">
                        <span style="font-size: 12px; color: #697586;">Al iniciar, la orden quedará asignada a tu usuario en fase «En Ensamblaje».</span>
                        <button type="submit" class="ens-btn-pri">Iniciar Ensamblaje →</button>
                    </div>
                </form>
            </section>

        {{-- ================================================================= --}}
        {{-- ETAPA 1: EN ENSAMBLAJE (TRAZABILIDAD OBLIGATORIA S/N Y FOTOS)     --}}
        {{-- ================================================================= --}}
        @elseif ($estadoTec === 'En Ensamblaje')
            <section class="ens-card">
                <div class="ens-card-head">
                    <div>
                        <h2 class="ens-card-title">Etapa 1 · Componentes de la Orden y Trazabilidad S/N</h2>
                        <p class="ens-card-sub">Registra el número de serie y la fotografía WebP de cada componente serializado para habilitar la instalación de programas.</p>
                    </div>
                    <span class="ens-state-pill {{ $progresoSeries['completo'] ? 'green' : 'amber' }}">
                        {{ $progresoSeries['total_registrados'] }} de {{ $progresoSeries['total_requeridos'] }} registrados
                    </span>
                </div>

                <div class="table-responsive">
                    <table class="ens-table">
                        <thead>
                            <tr>
                                <th>SKU</th>
                                <th>Componente</th>
                                <th style="text-align: center;">Cant.</th>
                                <th>Estado S/N</th>
                                <th>Series y Etiquetas Registradas</th>
                                <th style="text-align: right;">Acción</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($progresoSeries['items'] as $item)
                                @php
                                    $itemModalPayload = [
                                        'sku' => $item['sku'],
                                        'nombre' => $item['nombre'],
                                        'marca' => $item['marca'],
                                        'pendientes' => $item['pendientes'],
                                        'requerida' => $item['cantidad_requerida'],
                                    ];
                                @endphp
                                <tr>
                                    <td><span class="code-mono">{{ $item['sku'] }}</span></td>
                                    <td>
                                        <div style="font-weight: 600; color: #172333;">{{ $item['nombre'] }}</div>
                                        @if ($item['marca'])
                                            <div style="font-size: 11.5px; color: #697586;">{{ $item['marca'] }}</div>
                                        @endif
                                    </td>
                                    <td style="text-align: center; font-weight: 700;">{{ $item['cantidad_requerida'] }}</td>
                                    <td>
                                        @if (! $item['requiere_serie'])
                                            <span class="badge badge-neutral">No requiere S/N</span>
                                        @elseif ($item['pendientes'] === 0)
                                            <span class="badge badge-success">✓ Completo ({{ $item['cantidad_requerida'] }}/{{ $item['cantidad_requerida'] }})</span>
                                        @else
                                            <span class="badge badge-warning">Faltan {{ $item['pendientes'] }} de {{ $item['cantidad_requerida'] }}</span>
                                        @endif
                                    </td>
                                    <td>
                                        @if (! empty($item['unidades_registradas']))
                                            <div style="display: flex; gap: 8px; flex-wrap: wrap;">
                                                @foreach ($item['unidades_registradas'] as $uni)
                                                    <a
                                                        href="{{ asset('storage/' . $uni->url_foto_etiqueta) }}"
                                                        target="_blank"
                                                        rel="noopener"
                                                        class="ens-sn-chip"
                                                        title="Ver etiqueta WebP en tamaño completo"
                                                    >
                                                        <img src="{{ asset('storage/' . $uni->url_foto_etiqueta) }}" alt="Etiqueta {{ $uni->numero_serie }}" class="ens-sn-thumb" />
                                                        <span class="code-mono">{{ $uni->numero_serie }}</span>
                                                    </a>
                                                @endforeach
                                            </div>
                                        @else
                                            <span style="font-size: 12px; color: #94A3B8;">Sin registros todavía</span>
                                        @endif
                                    </td>
                                    <td style="text-align: right; white-space: nowrap;">
                                        @if ($esTecnicoAsignado && $item['requiere_serie'] && $item['pendientes'] > 0)
                                            <button
                                                type="button"
                                                class="ens-btn-row-sn"
                                                data-componente="{{ json_encode($itemModalPayload, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) }}"
                                                onclick="abrirModalRegistrarSn(JSON.parse(this.dataset.componente))"
                                            >
                                                + Registrar S/N y Foto
                                            </button>
                                        @elseif ($item['requiere_serie'])
                                            <span style="font-size: 12px; font-weight: 600; color: #157448;">✓ Listo</span>
                                        @else
                                            <span style="font-size: 12px; color: #94A3B8;">—</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                @if ($esTecnicoAsignado)
                    <div class="ens-card-footer">
                        @if (! $progresoSeries['completo'])
                            <div style="font-size: 13px; color: #96651D; background: #FFF8EB; border: 1px solid #FDE68A; padding: 9px 14px; border-radius: 8px; font-weight: 500;">
                                Faltan <strong>{{ $faltantesSeries }} de {{ $progresoSeries['total_requeridos'] }}</strong> componentes por registrar S/N y fotografía obligatoria.
                            </div>
                        @else
                            <div style="font-size: 13px; color: #157448; background: #EAF8F0; border: 1px solid #BDE3CD; padding: 9px 14px; border-radius: 8px; font-weight: 600;">
                                ✓ Trazabilidad completa al 100%. Puedes pasar a Instalación de Programas.
                            </div>
                        @endif

                        <form method="POST" action="{{ route('taller.ensamblajes.fase.update', $orden->codigo_ord) }}">
                            @csrf
                            @method('PUT')
                            <input type="hidden" name="estado_tecnico" value="Instalación de Programas" />
                            <button type="submit" class="ens-btn-pri" @disabled(! $progresoSeries['completo'])>
                                Continuar a Instalación de Programas →
                            </button>
                        </form>
                    </div>
                @endif
            </section>

        {{-- ================================================================= --}}
        {{-- ETAPA 2: INSTALACIÓN DE PROGRAMAS                                 --}}
        {{-- ================================================================= --}}
        @elseif ($estadoTec === 'Instalación de Programas')
            <section class="ens-card">
                <div class="ens-card-head">
                    <div>
                        <h2 class="ens-card-title">Etapa 2 · Instalación de Programas y Configuración</h2>
                        <p class="ens-card-sub">Documenta el sistema operativo, drivers, software instalado y el avance técnico del equipo.</p>
                    </div>
                    <span class="ens-state-pill blue">En curso · Etapa 2 de 4</span>
                </div>

                @if ($esTecnicoAsignado)
                    <form id="formEtapa2Programas" method="POST" action="{{ route('taller.ensamblajes.fase.update', $orden->codigo_ord) }}">
                        @csrf
                        @method('PUT')
                        <input type="hidden" id="etapa2DestinoInput" name="estado_tecnico" value="Instalación de Programas" />

                        <div class="ens-card-body">
                            <div class="form-group">
                                <label for="ens_programas" class="form-label">Programas, Sistema Operativo y Drivers Instalados</label>
                                <textarea
                                    id="ens_programas"
                                    name="programas_instalados"
                                    rows="3"
                                    class="input-control"
                                    placeholder="Ej. Windows 11 Pro 24H2, BIOS actualizada, perfil XMP/EXPO activo, Drivers Chipset y GPU oficiales..."
                                >{{ old('programas_instalados', $intervencion?->programas_instalados) }}</textarea>
                            </div>

                            <div class="form-group">
                                <label for="ens_actividades" class="form-label">Actividades Realizadas</label>
                                <textarea
                                    id="ens_actividades"
                                    name="actividades_realizadas"
                                    rows="3"
                                    class="input-control"
                                    placeholder="Detalla montaje, gestión de cableado, configuración de BIOS, particionado y pruebas iniciales..."
                                >{{ old('actividades_realizadas', $intervencion?->actividades_realizadas) }}</textarea>
                            </div>

                            <div class="form-group">
                                <label for="ens_incidencias" class="form-label">Incidencias Técnicas (opcional)</label>
                                <textarea
                                    id="ens_incidencias"
                                    name="incidencias"
                                    rows="2"
                                    class="input-control"
                                    placeholder="Registra cualquier observación o ajuste realizado durante el armado..."
                                >{{ old('incidencias', $intervencion?->incidencias) }}</textarea>
                            </div>
                        </div>
                    </form>

                    {{-- Bloque compacto de Fotografías Generales del Armado (Opcional) --}}
                    <div style="padding: 0 22px 20px 22px;">
                        <div class="ens-soft-box">
                            <div style="display: flex; align-items: center; justify-content: space-between; gap: 10px; flex-wrap: wrap;">
                                <div>
                                    <div style="font-size: 13.5px; font-weight: 700; color: #172333;">Fotografías Generales del Armado (Opcional)</div>
                                    <div style="font-size: 12px; color: #637085;">
                                        Evidencia complementaria del cableado interno o equipo encendido (distinta a las etiquetas S/N obligatorias). Se comprime a WebP &lt; 500 KB.
                                    </div>
                                </div>
                                <span class="badge badge-neutral">{{ $evidenciasGenerales->count() }} {{ $evidenciasGenerales->count() === 1 ? 'foto' : 'fotos' }}</span>
                            </div>

                            <form method="POST" action="{{ route('taller.ensamblajes.foto-trabajo.store', $orden->codigo_ord) }}" enctype="multipart/form-data" style="display: flex; align-items: center; gap: 10px; flex-wrap: wrap;">
                                @csrf
                                <input type="file" name="foto_trabajo" accept="image/*" class="input-control" style="flex: 1; min-width: 220px; padding-top: 7px;" required />
                                <button type="submit" class="ens-btn-sec" style="height: 38px;">Subir Foto WebP</button>
                            </form>
                        </div>
                    </div>

                    <div class="ens-card-footer">
                        <a href="#seccionComponentesResumen" onclick="abrirResumenComponentes()" style="font-size: 13px; font-weight: 600; color: #2563EB; text-decoration: none;">
                            ← Ver componentes y S/N
                        </a>
                        <div style="display: inline-flex; align-items: center; gap: 10px; flex-wrap: wrap;">
                            <button type="button" class="ens-btn-sec" onclick="enviarEtapa2('Instalación de Programas')">
                                Guardar Avance
                            </button>
                            <button type="button" class="ens-btn-pri" onclick="enviarEtapa2('Control de Calidad')">
                                Continuar a Control de Calidad →
                            </button>
                        </div>
                    </div>
                @else
                    <div class="ens-card-body">
                        <p style="font-size: 13px; color: #637085; margin: 0;">
                            Esta orden está asignada a <strong>{{ $intervencion?->tecnico?->nombre_completo ?? 'otro técnico' }}</strong>.
                        </p>
                    </div>
                @endif
            </section>

        {{-- ================================================================= --}}
        {{-- ETAPA 3: CONTROL DE CALIDAD Y CIERRE TÉCNICO                      --}}
        {{-- ================================================================= --}}
        @elseif ($estadoTec === 'Control de Calidad')
            <section class="ens-card">
                <div class="ens-card-head">
                    <div>
                        <h2 class="ens-card-title">Etapa 3 · Control de Calidad y Finalización</h2>
                        <p class="ens-card-sub">Verifica las 5 pruebas obligatorias, emite el dictamen y finaliza el ensamblaje.</p>
                    </div>
                    <span id="eqaPillCount" style="padding: 5px 12px; border-radius: 9999px; background: #FFF8EB; color: #96651D; font-size: 12px; font-weight: 700;">
                        0/5 aprobadas
                    </span>
                </div>

                @if ($esTecnicoAsignado)
                    <form
                        id="formEtapa3Calidad"
                        method="POST"
                        action="{{ route('taller.ensamblajes.fase.update', $orden->codigo_ord) }}"
                        data-url-guardar="{{ route('taller.ensamblajes.fase.update', $orden->codigo_ord) }}"
                        data-url-finalizar="{{ route('taller.ensamblajes.finalizar', $orden->codigo_ord) }}"
                        data-series-completas="{{ $progresoSeries['completo'] ? '1' : '0' }}"
                    >
                        @csrf
                        <input type="hidden" id="etapa3MethodSpoof" name="_method" value="PUT" />
                        <input type="hidden" name="estado_tecnico" value="Control de Calidad" />
                        <input type="hidden" name="actualizar_checklist" value="1" />

                        <div class="ens-card-body">
                            @if (! $progresoSeries['completo'])
                                <div class="banner-warning">
                                    <strong>Trazabilidad pendiente:</strong> Faltan {{ $faltantesSeries }} de {{ $progresoSeries['total_requeridos'] }} componentes por registrar S/N y foto WebP. No se podrá finalizar hasta completar el 100%.
                                </div>
                            @endif

                            {{-- 5 pruebas obligatorias --}}
                            <div>
                                <span class="form-label" style="display: block; margin-bottom: 8px;">Verificaciones Obligatorias de Calidad (5 pruebas)</span>
                                <div class="eqa-list">
                                    @foreach ($checklistDefinicion as $key => $label)
                                        @php
                                            $estaOk = ! empty($checklistGuardado[$key]);
                                        @endphp
                                        <div class="eqa-item-row">
                                            <span style="font-size: 13px; font-weight: 500; color: #172333; flex: 1; min-width: 200px;">{{ $label }}</span>
                                            <input type="hidden" class="js-eqa-input" data-key="{{ $key }}" name="checklist[{{ $key }}]" value="{{ $estaOk ? '1' : '' }}" @disabled(! $estaOk) />
                                            <div class="eqa-toggle-group">
                                                <button type="button" class="eqa-toggle-btn js-eqa-btn {{ $estaOk ? 'ok-active' : '' }}" data-key="{{ $key }}" data-val="ok">✓ Aprobado</button>
                                                <button type="button" class="eqa-toggle-btn js-eqa-btn" data-key="{{ $key }}" data-val="fail">Fallido</button>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            </div>

                            <div class="form-grid-2" style="align-items: start;">
                                <div class="form-group">
                                    <label for="eqaResultadoSelect" class="form-label">Dictamen de Control de Calidad *</label>
                                    <select id="eqaResultadoSelect" name="resultado_calidad" class="input-control">
                                        <option value="">En evaluación...</option>
                                        <option value="Control Aprobado" @selected(old('resultado_calidad', $intervencion?->resultado_calidad) === 'Control Aprobado')>Control Aprobado</option>
                                        <option value="Requiere Correcciones" @selected(old('resultado_calidad', $intervencion?->resultado_calidad) === 'Requiere Correcciones')>Requiere Correcciones</option>
                                    </select>
                                </div>

                                <div class="form-group">
                                    <label for="ens_nota_cierre" class="form-label">Nota técnica de cierre (se incluirá en el acta de entrega)</label>
                                    <textarea
                                        id="ens_nota_cierre"
                                        name="observaciones_cierre"
                                        rows="2"
                                        class="input-control"
                                        placeholder="Ej. Equipo probado bajo carga, embalado con accesorios y listo para retiro en mostrador..."
                                    >{{ old('observaciones_cierre', $intervencion?->observaciones_cierre) }}</textarea>
                                </div>
                            </div>

                            <div id="eqaAvisoEstado" style="font-size: 12.5px; color: #96651D; background: #FFF8EB; border: 1px solid #FDE68A; border-radius: 8px; padding: 10px 14px;">
                                Aprueba las 5 pruebas obligatorias y selecciona el dictamen «Control Aprobado» para habilitar la finalización.
                            </div>
                        </div>

                        <div class="ens-card-footer">
                            <button type="button" class="ens-btn-sec" onclick="enviarEtapa3('guardar')">
                                Guardar Pruebas
                            </button>
                            <button type="button" id="btnFinalizarEnsamblaje" class="ens-btn-green" onclick="enviarEtapa3('finalizar')" disabled>
                                ✓ Finalizar Ensamblaje
                            </button>
                        </div>
                    </form>
                @else
                    <div class="ens-card-body">
                        <p style="font-size: 13px; color: #637085; margin: 0;">
                            Esta orden está asignada a <strong>{{ $intervencion?->tecnico?->nombre_completo ?? 'otro técnico' }}</strong>.
                        </p>
                    </div>
                @endif
            </section>

        {{-- ================================================================= --}}
        {{-- ETAPA 4: LISTA PARA ENTREGA (SOLO LECTURA)                        --}}
        {{-- ================================================================= --}}
        @elseif ($estadoTec === 'Lista para Entrega')
            <section class="ens-card" style="border-color: #BDE3CD;">
                <div style="background-color: #EAF8F0; border-bottom: 1px solid #BDE3CD; padding: 18px 22px; display: flex; align-items: center; justify-content: space-between; gap: 14px; flex-wrap: wrap;">
                    <div>
                        <div style="font-size: 16px; font-weight: 700; color: #157448;">
                            ✓ Ensamblaje Completado — Lista para Entrega
                        </div>
                        <div style="font-size: 13px; color: #166534; margin-top: 4px;">
                            @if ($orden->estado_financiero === 'Pagada')
                                Orden <strong>Pagada al 100%</strong> y habilitada para entrega inmediata en mostrador (módulo Entregas del Asesor).
                            @else
                                Estado financiero actual: <strong>{{ $orden->estado_financiero }}</strong> (saldo pendiente: <strong class="code-mono">$us {{ number_format((float) $orden->saldo_pendiente_usd, 2, ',', '.') }}</strong> en Caja antes del retiro en mostrador).
                            @endif
                        </div>
                    </div>
                    <span class="ens-state-pill green">Control Aprobado</span>
                </div>

                <div class="ens-card-body">
                    <div class="form-grid-2" style="align-items: start;">
                        <div class="ens-soft-box">
                            <span class="form-label" style="margin: 0;">Programas, Sistema Operativo y Drivers</span>
                            <x-texto-estructurado :texto="$intervencion?->programas_instalados" vacio="Configuración base instalada y verificada." />
                        </div>

                        <div class="ens-soft-box">
                            <span class="form-label" style="margin: 0;">Actividades Realizadas</span>
                            <x-texto-estructurado :texto="$intervencion?->actividades_realizadas" vacio="Armado y pruebas de estabilidad completadas." />
                        </div>
                    </div>

                    @if ($intervencion?->incidencias)
                        <div class="ens-soft-box">
                            <span class="form-label" style="margin: 0;">Incidencias Registradas</span>
                            <x-texto-estructurado :texto="$intervencion->incidencias" />
                        </div>
                    @endif

                    <div class="ens-soft-box">
                        <div style="display: flex; align-items: center; justify-content: space-between; gap: 10px; flex-wrap: wrap;">
                            <span class="form-label" style="margin: 0;">Nota Técnica de Cierre</span>
                            @if ($intervencion?->fecha_fin)
                                <span style="font-size: 11.5px; color: #637085;">Finalizado: {{ $intervencion->fecha_fin->format('d/m/Y · H:i') }}</span>
                            @endif
                        </div>
                        <x-texto-estructurado :texto="$intervencion?->observaciones_cierre" vacio="Equipo probado y listo para entrega en mostrador." />
                    </div>
                </div>
            </section>
        @endif

        {{-- ================================================================= --}}
        {{-- SECCIÓN INFERIOR COLAPSABLE: RESUMEN DE COMPONENTES (ETAPAS 2-4)  --}}
        {{-- ================================================================= --}}
        @if (in_array($estadoTec, ['Instalación de Programas', 'Control de Calidad', 'Lista para Entrega'], true))
            <details id="seccionComponentesResumen" class="ens-details" @if ($estadoTec === 'Lista para Entrega') open @endif>
                <summary>
                    <span>Resumen de Componentes y S/N Registrados ({{ $progresoSeries['total_registrados'] }}/{{ $progresoSeries['total_requeridos'] }})</span>
                    <span style="font-size: 12px; font-weight: 600; color: #2563EB;">Mostrar / Ocultar</span>
                </summary>
                <div class="table-responsive">
                    <table class="ens-table">
                        <thead>
                            <tr>
                                <th>SKU</th>
                                <th>Componente</th>
                                <th style="text-align: center;">Cant.</th>
                                <th>Estado S/N</th>
                                <th>Series y Etiquetas Registradas</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($progresoSeries['items'] as $item)
                                <tr>
                                    <td><span class="code-mono">{{ $item['sku'] }}</span></td>
                                    <td>
                                        <div style="font-weight: 600; color: #172333;">{{ $item['nombre'] }}</div>
                                        @if ($item['marca'])
                                            <div style="font-size: 11.5px; color: #697586;">{{ $item['marca'] }}</div>
                                        @endif
                                    </td>
                                    <td style="text-align: center; font-weight: 700;">{{ $item['cantidad_requerida'] }}</td>
                                    <td>
                                        @if (! $item['requiere_serie'])
                                            <span class="badge badge-neutral">No requiere S/N</span>
                                        @elseif ($item['pendientes'] === 0)
                                            <span class="badge badge-success">✓ Completo ({{ $item['cantidad_requerida'] }}/{{ $item['cantidad_requerida'] }})</span>
                                        @else
                                            <span class="badge badge-warning">Faltan {{ $item['pendientes'] }} de {{ $item['cantidad_requerida'] }}</span>
                                        @endif
                                    </td>
                                    <td>
                                        @if (! empty($item['unidades_registradas']))
                                            <div style="display: flex; gap: 8px; flex-wrap: wrap;">
                                                @foreach ($item['unidades_registradas'] as $uni)
                                                    <a href="{{ asset('storage/' . $uni->url_foto_etiqueta) }}" target="_blank" rel="noopener" class="ens-sn-chip">
                                                        <img src="{{ asset('storage/' . $uni->url_foto_etiqueta) }}" alt="S/N {{ $uni->numero_serie }}" class="ens-sn-thumb" />
                                                        <span class="code-mono">{{ $uni->numero_serie }}</span>
                                                    </a>
                                                @endforeach
                                            </div>
                                        @else
                                            <span style="font-size: 12px; color: #94A3B8;">—</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </details>
        @endif

        {{-- ================================================================= --}}
        {{-- GALERÍA DE EVIDENCIAS WEBP DIVIDIDA EN 2 GRUPOS                   --}}
        {{-- ================================================================= --}}
        @if ($estadoTec !== 'Pendiente')
            <details class="ens-details" @if ($estadoTec === 'Lista para Entrega') open @endif>
                <summary>
                    <span>Galería de Evidencias Fotográficas WebP ({{ $evidencias->count() }} {{ $evidencias->count() === 1 ? 'foto' : 'fotos' }})</span>
                    <span style="font-size: 12px; font-weight: 600; color: #2563EB;">Mostrar / Ocultar</span>
                </summary>

                <div class="ens-card-body" style="gap: 20px;">
                    {{-- Grupo 1: Etiquetas de Número de Serie (Obligatorias) --}}
                    <div style="display: flex; flex-direction: column; gap: 10px;">
                        <div style="display: flex; align-items: center; justify-content: space-between; gap: 10px;">
                            <strong style="font-size: 13.5px; color: #172333;">Etiquetas de Número de Serie (Obligatorias)</strong>
                            <span class="badge badge-info">{{ $evidenciasEtiquetas->count() }}</span>
                        </div>

                        @if ($evidenciasEtiquetas->isEmpty())
                            <div style="font-size: 12.5px; color: #697586; background: #F8FAFC; border: 1px solid #EEF2F6; border-radius: 8px; padding: 14px; text-align: center;">
                                Aún no se registraron fotografías de etiquetas S/N.
                            </div>
                        @else
                            <div class="ens-gallery-grid">
                                @foreach ($evidenciasEtiquetas as $ev)
                                    <a href="{{ $ev['url'] }}" target="_blank" rel="noopener" class="ens-photo-card">
                                        <img src="{{ $ev['url'] }}" alt="Etiqueta {{ $ev['numero_serie'] ?? $ev['sku'] }}" />
                                        <div class="ens-photo-meta">
                                            <span class="code-mono" style="font-size: 12px; font-weight: 700; color: #172333;">
                                                {{ $ev['numero_serie'] ? 'S/N: ' . $ev['numero_serie'] : 'Etiqueta S/N' }}
                                            </span>
                                            <span style="font-size: 11px; color: #637085;">
                                                {{ $ev['sku'] ? $ev['sku'] . ' · ' : '' }}{{ $ev['peso_kb'] }} KB · WebP
                                            </span>
                                        </div>
                                    </a>
                                @endforeach
                            </div>
                        @endif
                    </div>

                    {{-- Grupo 2: Evidencias Generales de Armado (Opcionales) --}}
                    <div style="display: flex; flex-direction: column; gap: 10px; border-top: 1px solid #EEF2F6; padding-top: 16px;">
                        <div style="display: flex; align-items: center; justify-content: space-between; gap: 10px;">
                            <strong style="font-size: 13.5px; color: #172333;">Evidencias Generales de Armado (Opcionales)</strong>
                            <span class="badge badge-neutral">{{ $evidenciasGenerales->count() }}</span>
                        </div>

                        @if ($evidenciasGenerales->isEmpty())
                            <div style="font-size: 12.5px; color: #697586; background: #F8FAFC; border: 1px solid #EEF2F6; border-radius: 8px; padding: 14px; text-align: center;">
                                Sin fotografías generales de armado cargadas.
                            </div>
                        @else
                            <div class="ens-gallery-grid">
                                @foreach ($evidenciasGenerales as $ev)
                                    <a href="{{ $ev['url'] }}" target="_blank" rel="noopener" class="ens-photo-card">
                                        <img src="{{ $ev['url'] }}" alt="{{ $ev['tipo_foto'] }}" />
                                        <div class="ens-photo-meta">
                                            <span style="font-size: 12px; font-weight: 600; color: #172333;">{{ $ev['tipo_foto'] }}</span>
                                            <span style="font-size: 11px; color: #637085;">
                                                {{ $ev['peso_kb'] }} KB · WebP{{ $ev['fecha_hora'] ? ' · ' . $ev['fecha_hora'] : '' }}
                                            </span>
                                        </div>
                                    </a>
                                @endforeach
                            </div>
                        @endif
                    </div>
                </div>
            </details>
        @endif
    </div>

    {{-- ================================================================= --}}
    {{-- MODAL 1: CONTINUAR EN MÓVIL (QR HANDOFF)                          --}}
    {{-- ================================================================= --}}
    @if ($esTecnicoAsignado && $enCurso && $urlHandoff)
        <div id="modalQrHandoff" class="modal-backdrop" onclick="if (event.target === this) cerrarModalQrHandoff()">
            <div class="modal-card" style="max-width: 460px; display: flex; flex-direction: column; gap: 16px;">
                <div class="modal-header">
                    <div style="display: flex; flex-direction: column; gap: 6px;">
                        <h2 class="modal-title" style="margin: 0;">Iniciar Registro en Dispositivo Móvil</h2>
                        <div>
                            <span class="code-mono whitespace-nowrap" style="display: inline-flex; align-items: center; padding: 3px 10px; border-radius: 9999px; background: #EFF6FF; border: 1px solid #BFDBFE; color: #1D4ED8; font-size: 12px; font-weight: 700; white-space: nowrap;">
                                {{ $orden->codigo_ord }}
                            </span>
                        </div>
                        <p class="cell-sub" style="margin: 0;">Escanea desde tu celular para fotografiar etiquetas S/N con la cámara trasera (vigencia 30 min).</p>
                    </div>
                    <button type="button" class="modal-close" onclick="cerrarModalQrHandoff()" aria-label="Cerrar">×</button>
                </div>

                <div style="display: flex; flex-direction: column; align-items: center; gap: 14px; text-align: center;">
                    <div style="border: 1px solid #DEE4EC; border-radius: 12px; padding: 12px; background: #FFFFFF;">
                        {!! $qrSvg !!}
                    </div>
                    <p style="font-size: 12.5px; color: #637085; line-height: 1.5; margin: 0;">
                        Enlace firmado de forma exclusiva para tu usuario en <strong class="code-mono">{{ $orden->codigo_ord }}</strong>. Cada foto se comprime automáticamente a <strong>WebP &lt; 500 KB</strong>.
                    </p>
                </div>

                <div style="display: flex; align-items: center; justify-content: space-between; gap: 10px; flex-wrap: wrap; border-top: 1px solid #EEF2F6; padding-top: 14px;">
                    <a href="{{ route('taller.ensamblajes.show', ['orden' => $orden->codigo_ord, 'abrir_qr' => 1]) }}" class="ens-btn-sec">
                        Regenerar QR
                    </a>
                    <a href="{{ $urlHandoff }}" target="_blank" rel="noopener" class="ens-btn-pri" style="height: 40px; text-decoration: none;">
                        Abrir vista móvil →
                    </a>
                </div>
            </div>
        </div>
    @endif

    {{-- ================================================================= --}}
    {{-- MODAL 2: REGISTRAR S/N Y FOTO DE ETIQUETA (PRE-SELECCIONADO)      --}}
    {{-- ================================================================= --}}
    @if ($esTecnicoAsignado && $estadoTec === 'En Ensamblaje')
        <div id="modalRegistrarSnFoto" class="modal-backdrop" onclick="if (event.target === this) cerrarModalRegistrarSn()">
            <div class="modal-card" style="max-width: 500px; display: flex; flex-direction: column; gap: 16px;">
                <div class="modal-header">
                    <div>
                        <h2 class="modal-title">Registrar S/N y Foto de Etiqueta</h2>
                        <p id="msnSubtitulo" class="cell-sub">Escanea el código de barras o ingresa el S/N del componente.</p>
                    </div>
                    <button type="button" class="modal-close" onclick="cerrarModalRegistrarSn()" aria-label="Cerrar">×</button>
                </div>

                <div style="background: #F8FAFC; border: 1px solid #E5E9EF; border-radius: 10px; padding: 12px 14px; display: flex; align-items: center; justify-content: space-between; gap: 10px; flex-wrap: wrap;">
                    <div>
                        <div id="msnNombreComp" style="font-size: 13.5px; font-weight: 700; color: #172333;">—</div>
                        <div id="msnSkuMarca" class="code-mono" style="font-size: 11.5px; color: #637085; margin-top: 2px;">—</div>
                    </div>
                    <span id="msnBadgePend" class="badge badge-warning">Pendiente</span>
                </div>

                <form id="formModalSnFoto" method="POST" action="{{ route('taller.ensamblajes.series.store', $orden->codigo_ord) }}" enctype="multipart/form-data" style="display: flex; flex-direction: column; gap: 14px;">
                    @csrf
                    <input type="hidden" id="msnSkuInput" name="sku" value="" />

                    <div class="form-group">
                        <label for="msnSnSelect" class="form-label">S/N disponibles en almacén</label>
                        <select
                            id="msnSnSelect"
                            class="input-control code-mono"
                            onchange="seleccionarSnDisponibleModal(this.value)"
                        >
                            <option value="">Selecciona un S/N disponible...</option>
                        </select>
                        <p id="msnSnSelectHint" style="font-size: 11.5px; color: #637085; margin: 4px 0 0 0;">
                            Elige de la lista o escanea/escribe el código manualmente abajo.
                        </p>
                    </div>

                    <div class="form-group">
                        <label for="msnSnInput" class="form-label">Número de Serie (S/N) *</label>
                        <input
                            id="msnSnInput"
                            type="text"
                            name="numero_serie"
                            list="listaSeriesModalSn"
                            class="input-control code-mono"
                            placeholder="Escanea con lector HID o escribe el S/N..."
                            autocomplete="off"
                            oninput="sincronizarSelectModalSn(this.value)"
                            required
                        />
                        <datalist id="listaSeriesModalSn"></datalist>
                    </div>

                    <div class="form-group">
                        <label for="msnFotoInput" class="form-label">Foto de Etiqueta S/N (WebP &lt; 500 KB) *</label>
                        <input
                            id="msnFotoInput"
                            type="file"
                            name="foto_etiqueta"
                            accept="image/*"
                            class="input-control"
                            style="padding-top: 7px;"
                            onchange="mostrarPreviewFotoSn(this)"
                            required
                        />
                    </div>

                    <div id="msnPreviewWrap" class="ens-preview-wrap">
                        <img id="msnPreviewImg" src="" alt="Vista previa de etiqueta S/N" class="ens-preview-img" />
                        <div style="min-width: 0; flex: 1;">
                            <div id="msnPreviewName" style="font-size: 12.5px; font-weight: 600; color: #172333; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;"></div>
                            <div id="msnPreviewSize" style="font-size: 11.5px; color: #637085; margin-top: 2px;"></div>
                        </div>
                    </div>

                    <div style="display: flex; align-items: center; justify-content: flex-end; gap: 10px; border-top: 1px solid #EEF2F6; padding-top: 14px;">
                        <button type="button" class="ens-btn-sec" onclick="cerrarModalRegistrarSn()">Cancelar</button>
                        <button type="submit" id="btnGuardarSnModal" class="ens-btn-pri" style="height: 40px;">
                            Guardar S/N y Foto
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif
@endsection

@push('scripts')
<script>
    (function () {
        const SERIES_POR_SKU = {!! json_encode($seriesDispPorSkuJs, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!};
        const AUTO_ABRIR_QR = {{ request()->boolean('abrir_qr') ? 'true' : 'false' }};

        /* Modal QR Handoff */
        window.abrirModalQrHandoff = function () {
            document.getElementById('modalQrHandoff')?.classList.add('open');
        };
        window.cerrarModalQrHandoff = function () {
            document.getElementById('modalQrHandoff')?.classList.remove('open');
        };

        /* Modal Registrar S/N y Foto (Etapa 1) */
        window.abrirModalRegistrarSn = function (comp) {
            const modal = document.getElementById('modalRegistrarSnFoto');
            if (!modal || !comp) return;

            document.getElementById('msnSkuInput').value = comp.sku || '';
            document.getElementById('msnNombreComp').textContent = comp.nombre || comp.sku;
            document.getElementById('msnSkuMarca').textContent = comp.sku + (comp.marca ? (' · ' + comp.marca) : '');
            document.getElementById('msnBadgePend').textContent = 'Faltan ' + comp.pendientes + ' de ' + comp.requerida;

            const lista = SERIES_POR_SKU[comp.sku] || [];

            const sel = document.getElementById('msnSnSelect');
            const selHint = document.getElementById('msnSnSelectHint');
            if (sel) {
                sel.innerHTML = '';
                if (lista.length > 0) {
                    const ph = document.createElement('option');
                    ph.value = '';
                    ph.textContent = 'Seleccionar S/N de almacén (' + lista.length + ' disponibles)...';
                    sel.appendChild(ph);
                    lista.forEach(function (sn) {
                        const opt = document.createElement('option');
                        opt.value = sn;
                        opt.textContent = sn;
                        sel.appendChild(opt);
                    });
                    sel.disabled = false;
                    sel.value = '';
                    if (selHint) {
                        selHint.textContent = 'Elige de la lista o escanea con lector HID en el campo inferior.';
                    }
                } else {
                    const emptyOpt = document.createElement('option');
                    emptyOpt.value = '';
                    emptyOpt.textContent = 'Sin unidades serializadas disponibles en almacén';
                    emptyOpt.disabled = true;
                    emptyOpt.selected = true;
                    sel.appendChild(emptyOpt);
                    sel.disabled = true;
                    if (selHint) {
                        selHint.textContent = 'No hay unidades disponibles en inventario para este SKU.';
                    }
                }
            }

            const dl = document.getElementById('listaSeriesModalSn');
            if (dl) {
                dl.innerHTML = '';
                lista.forEach(function (sn) {
                    const opt = document.createElement('option');
                    opt.value = sn;
                    dl.appendChild(opt);
                });
            }

            const snInput = document.getElementById('msnSnInput');
            const fotoInput = document.getElementById('msnFotoInput');
            const prevWrap = document.getElementById('msnPreviewWrap');
            if (snInput) snInput.value = '';
            if (fotoInput) fotoInput.value = '';
            if (prevWrap) prevWrap.classList.remove('visible');

            modal.classList.add('open');
            setTimeout(function () { snInput?.focus(); }, 60);
        };

        window.seleccionarSnDisponibleModal = function (valor) {
            const snInput = document.getElementById('msnSnInput');
            if (!snInput || !valor) return;
            snInput.value = valor;
            snInput.focus();
        };

        window.sincronizarSelectModalSn = function (valor) {
            const sel = document.getElementById('msnSnSelect');
            if (!sel || sel.disabled) return;
            const norm = String(valor || '').trim().toUpperCase();
            const match = Array.from(sel.options).find(function (opt) { return opt.value.toUpperCase() === norm; });
            sel.value = match ? match.value : '';
        };

        window.cerrarModalRegistrarSn = function () {
            document.getElementById('modalRegistrarSnFoto')?.classList.remove('open');
        };

        window.mostrarPreviewFotoSn = function (input) {
            const wrap = document.getElementById('msnPreviewWrap');
            const img = document.getElementById('msnPreviewImg');
            const nameEl = document.getElementById('msnPreviewName');
            const sizeEl = document.getElementById('msnPreviewSize');
            if (!wrap || !input || !input.files || !input.files[0]) {
                if (wrap) wrap.classList.remove('visible');
                return;
            }
            const file = input.files[0];
            nameEl.textContent = file.name;
            sizeEl.textContent = Math.max(1, Math.round(file.size / 1024)) + ' KB (se comprimirá a WebP < 500 KB)';
            const reader = new FileReader();
            reader.onload = function (ev) {
                img.src = ev.target.result;
                wrap.classList.add('visible');
            };
            reader.readAsDataURL(file);
        };

        document.getElementById('formModalSnFoto')?.addEventListener('submit', function () {
            const btn = document.getElementById('btnGuardarSnModal');
            if (btn) {
                btn.disabled = true;
                btn.textContent = 'Guardando...';
            }
        });

        /* Etapa 2: Guardar Avance vs Continuar a Control de Calidad */
        window.enviarEtapa2 = function (destino) {
            const form = document.getElementById('formEtapa2Programas');
            const destInput = document.getElementById('etapa2DestinoInput');
            if (!form || !destInput) return;
            destInput.value = destino;
            form.submit();
        };

        window.abrirResumenComponentes = function () {
            const det = document.getElementById('seccionComponentesResumen');
            if (det) det.open = true;
        };

        /* Etapa 3: Control de Calidad (5 checks + dictamen + Finalizar Ensamblaje) */
        const formQa = document.getElementById('formEtapa3Calidad');
        const selDictamen = document.getElementById('eqaResultadoSelect');
        const btnFin = document.getElementById('btnFinalizarEnsamblaje');
        const avisoQa = document.getElementById('eqaAvisoEstado');

        function actualizarEstadoCalidad() {
            if (!formQa) return;
            const inputs = Array.from(formQa.querySelectorAll('.js-eqa-input'));
            const total = inputs.length;
            const okCount = inputs.filter(function (i) { return !i.disabled && i.value === '1'; }).length;
            const failCount = formQa.querySelectorAll('.js-eqa-btn.fail-active').length;

            const pill = document.getElementById('eqaPillCount');
            if (pill) {
                pill.textContent = okCount + '/' + total + ' aprobadas';
                if (okCount === total) {
                    pill.style.background = '#EAF8F0';
                    pill.style.color = '#157448';
                } else if (failCount > 0) {
                    pill.style.background = '#FEF2F2';
                    pill.style.color = '#B91C1C';
                } else {
                    pill.style.background = '#FFF8EB';
                    pill.style.color = '#96651D';
                }
            }

            const seriesOk = formQa.dataset.seriesCompletas === '1';
            const dictamenVal = selDictamen ? selDictamen.value : '';
            const puedeFinalizar = seriesOk && okCount === total && dictamenVal === 'Control Aprobado';

            if (btnFin) {
                btnFin.disabled = !puedeFinalizar;
            }

            if (avisoQa) {
                if (puedeFinalizar) {
                    avisoQa.style.background = '#EAF8F0';
                    avisoQa.style.borderColor = '#BDE3CD';
                    avisoQa.style.color = '#157448';
                    avisoQa.textContent = '✓ Todas las series, fotografías y las 5 pruebas de calidad están aprobadas. Listo para finalizar el ensamblaje.';
                } else if (!seriesOk) {
                    avisoQa.style.background = '#FFF8EB';
                    avisoQa.style.borderColor = '#FDE68A';
                    avisoQa.style.color = '#96651D';
                    avisoQa.textContent = 'Completa el 100% de S/N y fotos obligatorias para poder finalizar el ensamblaje.';
                } else if (dictamenVal === 'Requiere Correcciones' || failCount > 0) {
                    avisoQa.style.background = '#FEF2F2';
                    avisoQa.style.borderColor = '#FECACA';
                    avisoQa.style.color = '#991B1B';
                    avisoQa.textContent = 'Hay pruebas marcadas como Fallido o dictamen «Requiere Correcciones». Usa «Guardar Pruebas» mientras resuelves las incidencias.';
                } else {
                    avisoQa.style.background = '#FFF8EB';
                    avisoQa.style.borderColor = '#FDE68A';
                    avisoQa.style.color = '#96651D';
                    avisoQa.textContent = 'Aprueba las 5 pruebas obligatorias y selecciona «Control Aprobado» para habilitar «✓ Finalizar Ensamblaje».';
                }
            }
        }

        if (formQa) {
            formQa.querySelectorAll('.js-eqa-btn').forEach(function (btn) {
                btn.addEventListener('click', function () {
                    const key = this.dataset.key;
                    const val = this.dataset.val;
                    const inp = formQa.querySelector('.js-eqa-input[data-key="' + key + '"]');
                    const peers = formQa.querySelectorAll('.js-eqa-btn[data-key="' + key + '"]');
                    peers.forEach(function (p) { p.classList.remove('ok-active', 'fail-active'); });

                    if (val === 'ok') {
                        this.classList.add('ok-active');
                        if (inp) {
                            inp.disabled = false;
                            inp.value = '1';
                        }
                    } else {
                        this.classList.add('fail-active');
                        if (inp) {
                            inp.disabled = true;
                            inp.value = '';
                        }
                    }

                    // Sugerir dictamen automáticamente al completar las 5 o marcar un fallo
                    const total = formQa.querySelectorAll('.js-eqa-input').length;
                    const okCount = Array.from(formQa.querySelectorAll('.js-eqa-input')).filter(function (i) {
                        return !i.disabled && i.value === '1';
                    }).length;
                    const failCount = formQa.querySelectorAll('.js-eqa-btn.fail-active').length;

                    if (selDictamen) {
                        if (okCount === total && failCount === 0) {
                            selDictamen.value = 'Control Aprobado';
                        } else if (failCount > 0) {
                            selDictamen.value = 'Requiere Correcciones';
                        }
                    }

                    actualizarEstadoCalidad();
                });
            });

            selDictamen?.addEventListener('change', actualizarEstadoCalidad);
            actualizarEstadoCalidad();
        }

        window.enviarEtapa3 = function (modo) {
            if (!formQa) return;
            const spoof = document.getElementById('etapa3MethodSpoof');
            if (modo === 'finalizar') {
                formQa.action = formQa.dataset.urlFinalizar;
                if (spoof) spoof.disabled = true;
            } else {
                formQa.action = formQa.dataset.urlGuardar;
                if (spoof) {
                    spoof.value = 'PUT';
                    spoof.disabled = false;
                }
            }
            formQa.submit();
        };

        document.addEventListener('keydown', function (ev) {
            if (ev.key === 'Escape') {
                cerrarModalQrHandoff();
                cerrarModalRegistrarSn();
            }
        });

        if (AUTO_ABRIR_QR) {
            abrirModalQrHandoff();
        }
    })();
</script>
@endpush
