@extends('layouts.app')

@section('title', 'Acta de Entrega #' . $entrega->id_entrega . ' — InfoMeta')
@section('breadcrumb-parent', 'Entregas')
@section('breadcrumb-current', 'Acta #' . $entrega->id_entrega)

@section('content')
    @php
        $ord = $entrega->ordenMaestra;
        $rep = $entrega->reparacion;
        $rma = $entrega->garantiaRma;
        $docCodigo = $entrega->codigo_ord ?? $entrega->codigo_rep ?? $entrega->codigo_rma;
        $cliente = $ord?->cliente ?? $rep?->cliente ?? $rma?->cliente;
        $actaNumero = str_pad((string) $entrega->id_entrega, 6, '0', STR_PAD_LEFT);

        // Variables auxiliares para Reparación (REP)
        $esDevolucionSinRep = false;
        $estadoFisicoRep = null;
        $accesoriosRep = 'Ninguno declarado';
        $presAprobados = collect();
        $presRechazado = null;
        $filasRepuestosRep = collect();
        $totalMoRep = 0.0;
        $totalRepuestosRep = 0.0;
        $totalRepBs = 0.0;

        if ($rep) {
            $esDevolucionSinRep = $rep->estado_tecnico === 'Preparada para Devolución'
                || str_contains(mb_strtolower((string) $entrega->tipo_acta), 'devolución');

            $rawAcc = trim((string) ($rep->accesorios_recibidos ?? ''));
            if ($rawAcc !== '') {
                if (preg_match('/^Estado\s+f[íi]sico\s+inicial\s*:\s*(.*?)\s*\|\s*Accesorios\s*:\s*(.*)$/isu', $rawAcc, $mAcc)) {
                    $estadoFisicoRep = trim($mAcc[1]) !== '' ? trim($mAcc[1]) : null;
                    $accesoriosRep = trim($mAcc[2]) !== '' ? trim($mAcc[2]) : 'Ninguno declarado';
                } elseif (preg_match('/^Estado\s+f[íi]sico\s+inicial\s*:\s*(.*)$/isu', $rawAcc, $mEst)) {
                    $estadoFisicoRep = trim($mEst[1]) !== '' ? trim($mEst[1]) : null;
                    $accesoriosRep = 'Ninguno declarado';
                } else {
                    $limpioAcc = preg_replace('/^Accesorios\s*:\s*/iu', '', $rawAcc);
                    $accesoriosRep = trim((string) $limpioAcc) !== '' ? trim((string) $limpioAcc) : 'Ninguno declarado';
                }
            }

            $presAprobados = $rep->presupuestos->where('estado', 'Aprobado');
            $presRechazado = $rep->presupuestos->sortByDesc('id_presupuesto')->firstWhere('estado', 'Rechazado');

            $totalMoRep = (float) $presAprobados->sum('costo_mano_obra_bs');
            $totalRepuestosRep = (float) $presAprobados->sum('costo_repuestos_bs');
            $totalRepBs = $rep->es_sin_cargo ? 0.0 : (float) $presAprobados->sum('total_bs');

            foreach ($presAprobados as $pres) {
                foreach ($pres->detallesRepuestos as $detRep) {
                    $snAsignado = trim((string) ($detRep->numero_serie_asignado ?? ''));
                    if ($snAsignado === '') {
                        $snLista = $rep->unidadesSerializadas
                            ->where('sku', $detRep->sku)
                            ->pluck('numero_serie')
                            ->filter()
                            ->unique()
                            ->values();
                        $snAsignado = $snLista->isNotEmpty() ? $snLista->implode(', ') : '';
                    }

                    $filasRepuestosRep->push([
                        'sku' => $detRep->sku,
                        'nombre' => $detRep->producto?->nombre ?? $detRep->sku,
                        'origen' => null,
                        'cantidad' => (int) $detRep->cantidad,
                        'sn' => $snAsignado !== '' ? $snAsignado : '—',
                        'subtotal_texto' => 'Bs. ' . number_format((float) $detRep->precio_unitario_bs * (int) $detRep->cantidad, 2, ',', '.'),
                    ]);
                }
            }

            foreach ($autorizacionesConsumo as $aut) {
                $snAut = $rep->unidadesSerializadas
                    ->where('sku', $aut->sku)
                    ->pluck('numero_serie')
                    ->filter()
                    ->unique()
                    ->values()
                    ->implode(', ');

                $filasRepuestosRep->push([
                    'sku' => $aut->sku ?? '—',
                    'nombre' => $aut->producto?->nombre ?? ($aut->sku ?? 'Repuesto de consumo interno'),
                    'origen' => 'Consumo interno autorizado (' . $aut->codigo_aut . ')',
                    'cantidad' => (int) ($aut->cantidad ?? 1),
                    'sn' => $snAut !== '' ? $snAut : '—',
                    'subtotal_texto' => 'Bs. 0,00 (Sin Cargo)',
                ]);
            }
        }
    @endphp

    <style>
        .acta-sheet {
            background-color: #FFFFFF;
            border: 1px solid #DEE4EC;
            border-radius: 12px;
            padding: 28px 30px;
            display: flex;
            flex-direction: column;
            gap: 20px;
            box-shadow: var(--shadow-card);
        }

        .acta-head {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 16px;
            flex-wrap: wrap;
            padding-bottom: 16px;
            border-bottom: 2px solid #172333;
        }

        .acta-brand-title {
            font-size: 19px;
            font-weight: 700;
            color: #172333;
            letter-spacing: -0.01em;
            line-height: 1.25;
        }

        .acta-brand-sub {
            font-size: 12.5px;
            color: #637085;
            margin-top: 4px;
        }

        .acta-meta-right {
            text-align: right;
            display: flex;
            flex-direction: column;
            gap: 3px;
        }

        .acta-number {
            font-family: var(--font-mono);
            font-size: 16px;
            font-weight: 700;
            color: #1D4ED8;
        }

        .acta-parties {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 16px;
            background-color: #F8FAFC;
            border: 1px solid #E5E9EF;
            border-radius: 10px;
            padding: 14px 18px;
        }

        .acta-kicker {
            font-size: 10.5px;
            font-weight: 700;
            letter-spacing: 0.05em;
            color: #637085;
            text-transform: uppercase;
            display: block;
            margin-bottom: 3px;
        }

        .acta-party-name {
            font-size: 14px;
            font-weight: 700;
            color: #172333;
            line-height: 1.35;
        }

        .acta-party-sub {
            font-size: 12px;
            color: #475569;
            margin-top: 3px;
            display: flex;
            align-items: center;
            gap: 8px;
            flex-wrap: wrap;
        }

        .acta-pill {
            display: inline-flex;
            align-items: center;
            padding: 2px 9px;
            border-radius: 9999px;
            font-size: 11px;
            font-weight: 600;
            background-color: #EFF6FF;
            color: #1D4ED8;
            border: 1px solid #BFDBFE;
        }

        .acta-pill.success {
            background-color: #ECFDF3;
            color: #157448;
            border-color: #BDE3CD;
        }

        .acta-pill.danger {
            background-color: #FEF2F2;
            color: #B91C1C;
            border-color: #FECACA;
        }

        .acta-pill.neutral {
            background-color: #F1F5F9;
            color: #334155;
            border-color: #CBD5E1;
        }

        .acta-section {
            display: flex;
            flex-direction: column;
            gap: 10px;
        }

        .acta-section-head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            flex-wrap: wrap;
            padding-bottom: 6px;
            border-bottom: 1px solid #E5E9EF;
        }

        .acta-section-title {
            font-size: 13px;
            font-weight: 700;
            color: #172333;
            text-transform: uppercase;
            letter-spacing: 0.04em;
            margin: 0;
        }

        .acta-info-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 12px 18px;
            background-color: #FFFFFF;
            border: 1px solid #E5E9EF;
            border-radius: 10px;
            padding: 14px 16px;
        }

        .acta-info-grid-3 {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 12px 18px;
            background-color: #FFFFFF;
            border: 1px solid #E5E9EF;
            border-radius: 10px;
            padding: 14px 16px;
        }

        .acta-val {
            font-size: 13px;
            font-weight: 600;
            color: #172333;
            line-height: 1.45;
        }

        .acta-val-text {
            font-size: 12.5px;
            font-weight: 400;
            color: #334155;
            line-height: 1.5;
            white-space: pre-line;
        }

        .acta-report-box {
            background-color: #F8FAFC;
            border: 1px solid #E5E9EF;
            border-radius: 10px;
            padding: 14px 16px;
            display: flex;
            flex-direction: column;
            gap: 10px;
        }

        .acta-report-box.devolucion {
            background-color: #FEF2F2;
            border-color: #FECACA;
        }

        .acta-table-wrap {
            border: 1px solid #E5E9EF;
            border-radius: 10px;
            overflow-x: auto;
        }

        .acta-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 12.5px;
        }

        .acta-table thead tr {
            background-color: #F8FAFC;
            border-bottom: 1px solid #E5E9EF;
        }

        .acta-table th {
            padding: 9px 12px;
            text-align: left;
            font-size: 10.5px;
            font-weight: 700;
            color: #475569;
            text-transform: uppercase;
            letter-spacing: 0.04em;
            white-space: nowrap;
        }

        .acta-table td {
            padding: 10px 12px;
            border-bottom: 1px solid #F1F5F9;
            color: #172333;
            vertical-align: top;
        }

        .acta-table tbody tr:last-child td {
            border-bottom: none;
        }

        .acta-summary-bar {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 12px;
            background-color: #F8FAFC;
            border: 1px solid #E5E9EF;
            border-radius: 10px;
            padding: 13px 16px;
        }

        .acta-summary-item {
            display: flex;
            flex-direction: column;
            gap: 2px;
        }

        .acta-summary-val {
            font-size: 14.5px;
            font-weight: 700;
            color: #172333;
            font-variant-numeric: tabular-nums;
        }

        .acta-obs-box {
            background-color: #FAFBFD;
            border: 1px solid #E5E9EF;
            border-radius: 8px;
            padding: 11px 14px;
            font-size: 12.5px;
            color: #334155;
            line-height: 1.5;
            white-space: pre-line;
        }

        .acta-clause {
            font-size: 11.5px;
            color: #475569;
            line-height: 1.5;
            padding-top: 8px;
            border-top: 1px dashed #CBD5E1;
        }

        .acta-signatures {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 40px;
            margin-top: 34px;
            padding: 0 24px;
        }

        .acta-sig-block {
            border-top: 1px solid #374151;
            padding-top: 8px;
            text-align: center;
            font-size: 12px;
            color: #172333;
            line-height: 1.45;
        }

        .acta-sig-sub {
            font-size: 11px;
            color: #637085;
        }

        @media screen and (max-width: 720px) {
            .acta-sheet {
                padding: 18px;
            }
            .acta-parties,
            .acta-info-grid,
            .acta-info-grid-3,
            .acta-signatures {
                grid-template-columns: 1fr;
            }
            .acta-meta-right {
                text-align: left;
            }
            .acta-signatures {
                gap: 28px;
                padding: 0;
            }
        }

        @media print {
            @page {
                margin: 10mm 12mm;
            }

            html,
            body {
                background-color: #FFFFFF !important;
                color: #111827 !important;
                font-size: 11px !important;
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }

            .sidebar,
            .sidebar-overlay,
            .topbar,
            .breadcrumbs,
            .no-print,
            .banner-success,
            .banner-warning,
            .banner-danger {
                display: none !important;
            }

            .app-shell,
            .main-wrapper {
                display: block !important;
                margin: 0 !important;
                padding: 0 !important;
                width: 100% !important;
                min-height: auto !important;
                background-color: #FFFFFF !important;
            }

            .content-area {
                padding: 0 !important;
                margin: 0 !important;
                max-width: 100% !important;
            }

            .acta-sheet {
                border: none !important;
                box-shadow: none !important;
                border-radius: 0 !important;
                padding: 0 !important;
                gap: 10px !important;
            }

            .acta-head {
                border-bottom: 1.5px solid #111827 !important;
                padding-bottom: 8px !important;
                gap: 10px !important;
            }

            .acta-brand-title {
                font-size: 16px !important;
            }

            .acta-brand-sub {
                font-size: 11px !important;
                margin-top: 2px !important;
            }

            .acta-meta-right {
                text-align: right !important;
            }

            .acta-number {
                font-size: 14px !important;
                color: #111827 !important;
            }

            .acta-section {
                gap: 6px !important;
            }

            .acta-section-head {
                padding-bottom: 4px !important;
            }

            .acta-section-title {
                font-size: 11.5px !important;
            }

            .acta-parties,
            .acta-info-grid {
                display: grid !important;
                grid-template-columns: 1fr 1fr !important;
                gap: 8px 14px !important;
                padding: 9px 12px !important;
            }

            .acta-info-grid-3,
            .acta-summary-bar {
                display: grid !important;
                grid-template-columns: repeat(3, minmax(0, 1fr)) !important;
                gap: 8px 12px !important;
                padding: 9px 12px !important;
            }

            .acta-report-box,
            .acta-obs-box {
                padding: 9px 12px !important;
                gap: 6px !important;
            }

            .acta-parties,
            .acta-report-box,
            .acta-report-box.devolucion,
            .acta-summary-bar,
            .acta-obs-box {
                background-color: #F9FAFB !important;
                border-color: #D1D5DB !important;
                color: #111827 !important;
            }

            .acta-info-grid,
            .acta-info-grid-3,
            .acta-table-wrap {
                border-color: #D1D5DB !important;
            }

            .acta-table thead tr {
                background-color: #F3F4F6 !important;
                border-bottom: 1px solid #9CA3AF !important;
            }

            .acta-table th {
                padding: 6px 8px !important;
                font-size: 9.5px !important;
            }

            .acta-table td {
                padding: 6px 8px !important;
                font-size: 11px !important;
            }

            .acta-summary-val {
                font-size: 12.5px !important;
            }

            .acta-clause {
                padding-top: 6px !important;
                font-size: 10.5px !important;
                line-height: 1.35 !important;
            }

            .acta-signatures {
                display: grid !important;
                grid-template-columns: 1fr 1fr !important;
                gap: 36px !important;
                margin-top: 24px !important;
                padding: 0 12px !important;
            }

            .acta-sig-block {
                padding-top: 6px !important;
                font-size: 11px !important;
            }

            .acta-table th,
            .acta-table td,
            .acta-brand-title,
            .acta-section-title,
            .acta-party-name,
            .acta-val,
            .acta-val-text,
            .acta-summary-val,
            .acta-sig-block {
                color: #111827 !important;
            }

            .acta-pill,
            .acta-pill.success,
            .acta-pill.danger,
            .acta-pill.neutral {
                background-color: #F3F4F6 !important;
                color: #111827 !important;
                border-color: #9CA3AF !important;
            }

            .acta-section,
            .acta-info-grid,
            .acta-info-grid-3,
            .acta-report-box,
            .acta-summary-bar,
            .acta-signatures {
                break-inside: avoid;
                page-break-inside: avoid;
            }
        }
    </style>

    <div class="page-header no-print">
        <div class="page-title-group">
            <span class="page-eyebrow">Comprobante Interno de Entrega</span>
            <h1 class="page-title">Acta de Entrega #{{ $entrega->id_entrega }}</h1>
        </div>
        <div class="header-actions">
            <a href="{{ route('preventa.entregas') }}" class="btn btn-secondary">← Volver a Entregas</a>
            <button type="button" class="btn btn-primary" onclick="window.print()">Imprimir Acta de Entrega</button>
        </div>
    </div>

    <section class="acta-sheet">
        {{-- ENCABEZADO DEL DOCUMENTO --}}
        <header class="acta-head">
            <div>
                <div class="acta-brand-title">INFOMETA — ACTA DE CONFORMIDAD DE ENTREGA</div>
                <div class="acta-brand-sub">Alto San Pedro · Santa Cruz, Bolivia · {{ $entrega->tipo_acta }}</div>
            </div>
            <div class="acta-meta-right">
                <span class="acta-number">ACTA #{{ $actaNumero }}</span>
                <span style="font-size: 12.5px; color: #334155;">
                    Documento: <strong class="code-mono">{{ $docCodigo }}</strong>
                </span>
                <span style="font-size: 12px; color: #637085;">
                    Fecha/Hora: <span class="code-mono">{{ $entrega->fecha_hora->format('d/m/Y H:i') }}</span>
                </span>
            </div>
        </header>

        {{-- TITULAR REGISTRADO VS. RECEPTOR FÍSICO --}}
        <div class="acta-parties">
            <div>
                <span class="acta-kicker">Titular Registrado</span>
                <div class="acta-party-name">{{ $cliente?->nombre_razon_social ?? '—' }}</div>
                <div class="acta-party-sub">
                    <span>{{ $cliente?->tipo_documento ?: 'CI/NIT' }}: <strong class="code-mono">{{ $cliente?->ci_nit ?? '—' }}</strong></span>
                </div>
            </div>
            <div>
                <span class="acta-kicker">Receptor Físico en Mostrador</span>
                <div class="acta-party-name">{{ $entrega->receptor_nombre }}</div>
                <div class="acta-party-sub">
                    <span>CI Receptor: <strong class="code-mono">{{ $entrega->receptor_ci }}</strong></span>
                    @if ($entrega->tipo_receptor)
                        <span class="acta-pill neutral">{{ $entrega->tipo_receptor }}</span>
                    @endif
                </div>
            </div>
        </div>

        {{-- ================================================================= --}}
        {{-- CASO A: REPARACIÓN / DEVOLUCIÓN DE SERVICIO TÉCNICO (REP)         --}}
        {{-- ================================================================= --}}
        @if ($rep)
            {{-- 1. Datos del Equipo y Recepción --}}
            <div class="acta-section">
                <div class="acta-section-head">
                    <h2 class="acta-section-title">Datos del Equipo y Recepción</h2>
                    <span class="acta-pill {{ $esDevolucionSinRep ? 'danger' : 'success' }}">
                        {{ $esDevolucionSinRep ? 'Devolución sin Reparación' : $rep->estado_tecnico }}
                    </span>
                </div>

                <div class="acta-info-grid">
                    <div>
                        <span class="acta-kicker">Equipo</span>
                        <div class="acta-val">{{ $rep->equipo_descripcion }}</div>
                    </div>
                    <div>
                        <span class="acta-kicker">Técnico Responsable</span>
                        <div class="acta-val">{{ $rep->tecnico?->nombre_completo ?? $ultimaIntervencion?->tecnico?->nombre_completo ?? '—' }}</div>
                    </div>
                    <div>
                        <span class="acta-kicker">Falla Reportada en Recepción</span>
                        <x-texto-estructurado :texto="$rep->falla_reportada" class="acta-val-text" />
                    </div>
                    <div>
                        <span class="acta-kicker">Accesorios Recibidos / Devueltos</span>
                        <x-texto-estructurado :texto="$accesoriosRep" class="acta-val-text" />
                        @if ($estadoFisicoRep)
                            <div style="font-size: 11.5px; color: #637085; margin-top: 4px;">
                                <strong>Estado físico inicial:</strong> {{ $estadoFisicoRep }}
                            </div>
                        @endif
                    </div>
                </div>
            </div>

            {{-- 2. Informe Técnico del Trabajo Realizado --}}
            <div class="acta-section">
                <div class="acta-section-head">
                    <h2 class="acta-section-title">
                        {{ $esDevolucionSinRep ? 'Informe de Devolución sin Reparación' : 'Informe Técnico del Trabajo Realizado' }}
                    </h2>
                    @if (! $esDevolucionSinRep && ($ultimaIntervencion?->resultado_calidad === 'Aprobado' || $rep->estado_tecnico === 'Lista para Entrega'))
                        <span class="acta-pill success">✓ Control de Calidad Aprobado</span>
                    @elseif ($ultimaIntervencion?->resultado_calidad)
                        <span class="acta-pill neutral">Control de Calidad: {{ $ultimaIntervencion->resultado_calidad }}</span>
                    @endif
                </div>

                @if ($esDevolucionSinRep)
                    <div class="acta-report-box devolucion">
                        <div style="font-size: 13px; font-weight: 700; color: #991B1B;">
                            Equipo devuelto sin intervención técnica por presupuesto rechazado
                        </div>
                        @if ($rep->diagnostico)
                            <div>
                                <span class="acta-kicker">Diagnóstico Técnico Registrado</span>
                                <x-texto-estructurado :texto="$rep->diagnostico" class="acta-val-text" />
                            </div>
                        @endif
                        <div>
                            <span class="acta-kicker">Motivo / Observación del Rechazo</span>
                            <x-texto-estructurado
                                :texto="$presRechazado?->observacion_cliente"
                                vacio="El cliente decidió no autorizar la reparación y solicitó el retiro del equipo."
                                class="acta-val-text"
                            />
                        </div>
                        @if ($ultimaIntervencion?->observaciones_cierre)
                            <div>
                                <span class="acta-kicker">Nota Técnica de Devolución</span>
                                <x-texto-estructurado :texto="$ultimaIntervencion->observaciones_cierre" class="acta-val-text" />
                            </div>
                        @endif
                    </div>
                @else
                    <div class="acta-report-box">
                        <div>
                            <span class="acta-kicker">Diagnóstico Técnico</span>
                            <x-texto-estructurado :texto="$rep->diagnostico" vacio="Diagnóstico registrado en Taller." class="acta-val-text" />
                        </div>
                        <div>
                            <span class="acta-kicker">Actividades Realizadas</span>
                            <x-texto-estructurado :texto="$ultimaIntervencion?->actividades_realizadas" vacio="Intervención técnica completada conforme al diagnóstico aprobado." class="acta-val-text" />
                        </div>
                        @if ($ultimaIntervencion?->observaciones_cierre)
                            <div>
                                <span class="acta-kicker">Observación Final de Cierre</span>
                                <x-texto-estructurado :texto="$ultimaIntervencion->observaciones_cierre" class="acta-val-text" />
                            </div>
                        @endif
                    </div>
                @endif
            </div>

            {{-- 3. Repuestos / Piezas Cambiadas o Utilizadas --}}
            <div class="acta-section">
                <div class="acta-section-head">
                    <h2 class="acta-section-title">Repuestos / Piezas Cambiadas o Utilizadas</h2>
                    <span style="font-size: 11.5px; color: #637085;">
                        {{ $filasRepuestosRep->count() }} {{ $filasRepuestosRep->count() === 1 ? 'ítem' : 'ítems' }}
                    </span>
                </div>

                <div class="acta-table-wrap">
                    <table class="acta-table">
                        <thead>
                            <tr>
                                <th>SKU</th>
                                <th>Repuesto / Componente</th>
                                <th style="text-align: center;">Cant.</th>
                                <th>N.º de Serie (S/N)</th>
                                <th style="text-align: right;">Subtotal Bs.</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($filasRepuestosRep as $itemRep)
                                <tr>
                                    <td><span class="code-mono">{{ $itemRep['sku'] }}</span></td>
                                    <td>
                                        <div style="font-weight: 600;">{{ $itemRep['nombre'] }}</div>
                                        @if ($itemRep['origen'])
                                            <div style="font-size: 11px; color: #637085; margin-top: 2px;">{{ $itemRep['origen'] }}</div>
                                        @endif
                                    </td>
                                    <td style="text-align: center; font-weight: 600;">{{ $itemRep['cantidad'] }}</td>
                                    <td><span class="code-mono">{{ $itemRep['sn'] }}</span></td>
                                    <td style="text-align: right; font-weight: 600; white-space: nowrap; font-variant-numeric: tabular-nums;">
                                        {{ $itemRep['subtotal_texto'] }}
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" style="text-align: center; padding: 14px; color: #475569;">
                                        @if ($esDevolucionSinRep)
                                            No se instalaron ni consumieron repuestos (devolución sin reparación).
                                        @else
                                            No se requirió reemplazo de piezas ni repuestos (solo mantenimiento / mano de obra).
                                        @endif
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            {{-- 4. Resumen Financiero de la Orden --}}
            <div class="acta-section">
                <div class="acta-section-head">
                    <h2 class="acta-section-title">Resumen Financiero de la Orden</h2>
                </div>
                <div class="acta-summary-bar">
                    <div class="acta-summary-item">
                        <span class="acta-kicker">Mano de Obra</span>
                        <span class="acta-summary-val">Bs. {{ number_format($rep->es_sin_cargo ? 0 : $totalMoRep, 2, ',', '.') }}</span>
                    </div>
                    <div class="acta-summary-item">
                        <span class="acta-kicker">Repuestos</span>
                        <span class="acta-summary-val">Bs. {{ number_format($rep->es_sin_cargo ? 0 : $totalRepuestosRep, 2, ',', '.') }}</span>
                    </div>
                    <div class="acta-summary-item">
                        <span class="acta-kicker">Total</span>
                        <span class="acta-summary-val">Bs. {{ number_format($totalRepBs, 2, ',', '.') }}</span>
                    </div>
                    <div class="acta-summary-item">
                        <span class="acta-kicker">Estado Financiero</span>
                        <div>
                            <span class="acta-pill {{ in_array($rep->estado_financiero, ['Pagada', 'Sin Cargo'], true) ? 'success' : 'neutral' }}">
                                {{ $rep->estado_financiero }}
                            </span>
                        </div>
                    </div>
                </div>
            </div>

        {{-- ================================================================= --}}
        {{-- CASO B: VENTA DIRECTA O ENSAMBLAJE (ORD)                          --}}
        {{-- ================================================================= --}}
        @elseif ($ord)
            {{-- 1. Detalle de Productos y Componentes Entregados --}}
            <div class="acta-section">
                <div class="acta-section-head">
                    <h2 class="acta-section-title">Detalle de Productos y Componentes Entregados</h2>
                    <span class="acta-pill">{{ $ord->tipo_orden }}</span>
                </div>

                <div class="acta-table-wrap">
                    <table class="acta-table">
                        <thead>
                            <tr>
                                <th>SKU</th>
                                <th>Producto / Componente</th>
                                <th style="text-align: center;">Cant.</th>
                                <th>N.º de Serie (S/N) Verificado</th>
                                <th style="text-align: right;">Subtotal USD</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($ord->detalles as $det)
                                @php
                                    $unidadesSku = $ord->unidadesSerializadas
                                        ->where('sku', $det->sku)
                                        ->values();
                                    $reqSerie = (bool) $det->producto?->requiere_serie;
                                @endphp
                                <tr>
                                    <td><span class="code-mono">{{ $det->sku }}</span></td>
                                    <td style="font-weight: 600;">{{ $det->producto?->nombre ?? $det->sku }}</td>
                                    <td style="text-align: center; font-weight: 600;">{{ $det->cantidad }}</td>
                                    <td>
                                        @if ($unidadesSku->isNotEmpty())
                                            <div style="display: flex; flex-direction: column; gap: 6px;">
                                                @foreach ($unidadesSku as $u)
                                                    <div style="display: inline-flex; align-items: center; gap: 7px; flex-wrap: wrap;">
                                                        <span
                                                            class="code-mono"
                                                            style="display: inline-flex; align-items: center; padding: 2px 8px; border-radius: 6px; background: #F1F5F9; border: 1px solid #CBD5E1; font-size: 11.5px; font-weight: 700; color: #0F172A;"
                                                        >
                                                            {{ $u->numero_serie }}
                                                        </span>
                                                        @if (! empty($u->url_foto_etiqueta))
                                                            @php $uFotoUrl = asset('storage/' . $u->url_foto_etiqueta); @endphp
                                                            <button
                                                                type="button"
                                                                class="no-print"
                                                                data-url="{{ $uFotoUrl }}"
                                                                data-sn="{{ $u->numero_serie }}"
                                                                data-titulo="{{ $det->producto?->nombre ?? $det->sku }}"
                                                                data-meta="SKU {{ $det->sku }}"
                                                                onclick="abrirActaFotoModal(this)"
                                                                style="padding: 2px 7px; border-radius: 6px; border: 1px solid #BFDBFE; background: #EFF6FF; color: #1D4ED8; font-family: inherit; font-size: 11px; font-weight: 600; cursor: pointer;"
                                                            >
                                                                Ver foto
                                                            </button>
                                                        @endif
                                                    </div>
                                                @endforeach
                                            </div>
                                        @elseif (! $reqSerie)
                                            <span style="color: #637085;">No aplica</span>
                                        @else
                                            <span style="color: #637085;">—</span>
                                        @endif
                                    </td>
                                    <td style="text-align: right; font-weight: 600; white-space: nowrap; font-variant-numeric: tabular-nums;">
                                        $us {{ number_format((float) $det->subtotal_usd, 2, ',', '.') }}
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

            {{-- 2. Bloque técnico si es Ensamblaje --}}
            @if ($ord->tipo_orden === 'Ensamblaje')
                <div class="acta-section">
                    <div class="acta-section-head">
                        <h2 class="acta-section-title">Verificación Técnica de Ensamblaje</h2>
                        <span class="acta-pill success">
                            ✓ {{ $ultimaIntervencion?->resultado_calidad === 'Aprobado' || $ord->estado_tecnico === 'Lista para Entrega' ? 'Control de Calidad Aprobado' : ($ultimaIntervencion?->resultado_calidad ?? $ord->estado_tecnico) }}
                        </span>
                    </div>

                    <div class="acta-info-grid">
                        <div>
                            <span class="acta-kicker">Técnico Ensamblador</span>
                            <div class="acta-val">{{ $ultimaIntervencion?->tecnico?->nombre_completo ?? 'Equipo de Taller InfoMeta' }}</div>
                        </div>
                        <div>
                            <span class="acta-kicker">Programas Instalados</span>
                            <x-texto-estructurado :texto="$ultimaIntervencion?->programas_instalados" vacio="Configuración base / sistema verificado." class="acta-val-text" />
                        </div>
                        @if ($ultimaIntervencion?->observaciones_cierre)
                            <div style="grid-column: 1 / -1;">
                                <span class="acta-kicker">Observaciones de Cierre Técnico</span>
                                <x-texto-estructurado :texto="$ultimaIntervencion->observaciones_cierre" class="acta-val-text" />
                            </div>
                        @endif
                    </div>
                </div>
            @endif

            {{-- 3. Resumen de la Orden --}}
            <div class="acta-section">
                <div class="acta-section-head">
                    <h2 class="acta-section-title">Resumen de la Orden</h2>
                </div>
                <div class="acta-summary-bar">
                    <div class="acta-summary-item">
                        <span class="acta-kicker">Tipo de Orden</span>
                        <span class="acta-summary-val">{{ $ord->tipo_orden }}</span>
                    </div>
                    <div class="acta-summary-item">
                        <span class="acta-kicker">Total (USD)</span>
                        <span class="acta-summary-val">$us {{ number_format((float) $ord->total_usd, 2, ',', '.') }}</span>
                    </div>
                    <div class="acta-summary-item">
                        <span class="acta-kicker">Estado Financiero</span>
                        <div>
                            <span class="acta-pill success">{{ $ord->estado_financiero }}</span>
                        </div>
                    </div>
                </div>
            </div>

        {{-- ================================================================= --}}
        {{-- CASO C: GARANTÍA (RMA)                                            --}}
        {{-- ================================================================= --}}
        @elseif ($rma)
            <div class="acta-section">
                <div class="acta-section-head">
                    <h2 class="acta-section-title">Detalle de Resolución de Garantía</h2>
                    <span class="acta-pill success">{{ $rma->tipo_resolucion ?? $rma->estado }}</span>
                </div>

                <div class="acta-info-grid">
                    <div>
                        <span class="acta-kicker">Producto (SKU y Nombre)</span>
                        <div class="acta-val">
                            <span class="code-mono">{{ $rma->sku }}</span> — {{ $rma->producto?->nombre ?? $rma->sku }}
                        </div>
                    </div>
                    <div>
                        <span class="acta-kicker">Documento de Origen</span>
                        <div class="acta-val">
                            <span class="code-mono">{{ $rma->codigo_ord_origen ?? $rma->codigo_rep_origen ?? '—' }}</span>
                            @if ($rma->proveedor)
                                <span style="font-size: 12px; font-weight: 400; color: #637085;"> · Proveedor: {{ $rma->proveedor->razon_social }}</span>
                            @endif
                        </div>
                    </div>
                    <div>
                        <span class="acta-kicker">Tipo de Resolución</span>
                        <div class="acta-val">{{ $rma->tipo_resolucion ?: $rma->estado }}</div>
                    </div>
                    <div>
                        <span class="acta-kicker">Falla Reportada</span>
                        <x-texto-estructurado :texto="$rma->descripcion_falla" class="acta-val-text" />
                    </div>
                    <div>
                        <span class="acta-kicker">N.º de Serie Defectuoso</span>
                        <div class="acta-val code-mono">{{ $rma->numero_serie_defectuoso ?: '—' }}</div>
                    </div>
                    <div>
                        <span class="acta-kicker">N.º de Serie de Reemplazo</span>
                        <div class="acta-val code-mono">{{ $rma->numero_serie_reemplazo ?: 'No aplica' }}</div>
                    </div>
                </div>
            </div>
        @endif

        {{-- ================================================================= --}}
        {{-- EVIDENCIAS FOTOGRÁFICAS REGISTRADAS (AUDITORÍA Y GARANTÍA)        --}}
        {{-- ================================================================= --}}
        @if (isset($evidenciasFotos) && $evidenciasFotos->isNotEmpty())
            <div class="acta-section no-print print:hidden">
                <div class="acta-section-head">
                    <h2 class="acta-section-title">Evidencias Fotográficas Registradas</h2>
                    <span class="acta-pill neutral">{{ $evidenciasFotos->count() }} {{ $evidenciasFotos->count() === 1 ? 'evidencia' : 'evidencias' }}</span>
                </div>

                <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(220px, 1fr)); gap: 10px;">
                    @foreach ($evidenciasFotos as $ev)
                        <button
                            type="button"
                            data-url="{{ $ev['url'] }}"
                            data-sn="{{ $ev['numero_serie'] ?? '' }}"
                            data-titulo="{{ $ev['nombre'] }}"
                            data-meta="{{ trim(($ev['sku'] ? 'SKU ' . $ev['sku'] : $ev['tipo_foto']) . (! empty($ev['peso_kb']) ? ' · ' . $ev['peso_kb'] . ' KB WebP' : '') . (! empty($ev['fecha_hora']) ? ' · ' . $ev['fecha_hora'] : '')) }}"
                            onclick="abrirActaFotoModal(this)"
                            style="display: flex; align-items: center; gap: 10px; padding: 9px 11px; border: 1px solid #E5E9EF; border-radius: 10px; background: #F8FAFC; text-align: left; cursor: pointer; font-family: inherit;"
                        >
                            <img
                                src="{{ $ev['url'] }}"
                                alt="{{ $ev['numero_serie'] ? 'Etiqueta ' . $ev['numero_serie'] : $ev['tipo_foto'] }}"
                                style="width: 56px; height: 56px; border-radius: 8px; object-fit: cover; border: 1px solid #CBD5E1; flex-shrink: 0; background: #FFFFFF;"
                            />
                            <div style="min-width: 0; flex: 1;">
                                @if (! empty($ev['numero_serie']))
                                    <div class="code-mono" style="font-size: 11.5px; font-weight: 700; color: #0F172A; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;">
                                        {{ $ev['numero_serie'] }}
                                    </div>
                                @endif
                                <div style="font-size: 11.5px; font-weight: 600; color: #334155; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; margin-top: 2px;">
                                    {{ $ev['nombre'] }}
                                </div>
                                <div style="font-size: 10.5px; color: #64748B; margin-top: 2px;">
                                    {{ ! empty($ev['peso_kb']) ? $ev['peso_kb'] . ' KB WebP · ' : '' }}<span class="no-print" style="color: #1D4ED8; font-weight: 600;">Ver ampliada</span>
                                </div>
                            </div>
                        </button>
                    @endforeach
                </div>
            </div>
        @endif

        {{-- ================================================================= --}}
        {{-- BLOQUE COMÚN INFERIOR                                             --}}
        {{-- ================================================================= --}}
        @if (filled($entrega->observaciones))
            <div class="acta-section">
                <div class="acta-section-head">
                    <h2 class="acta-section-title">Observaciones de Entrega</h2>
                </div>
                <div class="acta-obs-box">
                    <x-texto-estructurado :texto="$entrega->observaciones" />
                </div>
            </div>
        @endif

        <p class="acta-clause">
            El receptor declara recibir conforme los productos, equipo, accesorios y números de serie detallados en el presente documento, verificando su estado físico al momento de la entrega en mostrador.
        </p>

        <div class="acta-signatures">
            <div class="acta-sig-block">
                <strong>Recibí Conforme</strong><br>
                {{ $entrega->receptor_nombre }}<br>
                <span class="acta-sig-sub">CI: <span class="code-mono">{{ $entrega->receptor_ci }}</span>@if ($entrega->tipo_receptor) · {{ $entrega->tipo_receptor }}@endif</span>
            </div>
            <div class="acta-sig-block">
                <strong>Entregado por InfoMeta</strong><br>
                {{ $entrega->asesor?->nombre_completo ?? 'Asesor de Ventas' }}<br>
                <span class="acta-sig-sub">Asesor de Ventas · InfoMeta</span>
            </div>
        </div>
    </section>

    {{-- Modal visor ampliado de evidencias fotográficas --}}
    <div id="modalActaFotoLightbox" class="modal-backdrop no-print" onclick="if (event.target === this) cerrarActaFotoModal()" role="dialog" aria-modal="true" aria-labelledby="actaFotoModalTitulo">
        <div class="modal-card" style="max-width: 580px; display: flex; flex-direction: column; gap: 14px;">
            <div class="modal-header">
                <div style="min-width: 0;">
                    <h2 id="actaFotoModalTitulo" class="modal-title">Evidencia fotográfica</h2>
                    <p id="actaFotoModalMeta" class="cell-sub">—</p>
                </div>
                <button type="button" class="modal-close" onclick="cerrarActaFotoModal()" aria-label="Cerrar">×</button>
            </div>
            <div style="background: #F8FAFC; border: 1px solid #E5E9EF; border-radius: 10px; padding: 10px; display: flex; justify-content: center; align-items: center;">
                <img id="actaFotoModalImg" src="" alt="Evidencia fotográfica" style="max-width: 100%; max-height: 68vh; border-radius: 8px; object-fit: contain;" />
            </div>
            <div style="display: flex; justify-content: flex-end;">
                <button type="button" class="btn btn-secondary btn-sm" onclick="cerrarActaFotoModal()">Cerrar</button>
            </div>
        </div>
    </div>

    <script>
        function abrirActaFotoModal(btn) {
            const modal = document.getElementById('modalActaFotoLightbox');
            const img = document.getElementById('actaFotoModalImg');
            const tit = document.getElementById('actaFotoModalTitulo');
            const meta = document.getElementById('actaFotoModalMeta');
            if (!modal || !img || !btn) return;
            img.src = btn.dataset.url || '';
            if (tit) {
                tit.textContent = btn.dataset.sn ? ('S/N: ' + btn.dataset.sn) : (btn.dataset.titulo || 'Evidencia fotográfica');
            }
            if (meta) {
                const extra = btn.dataset.meta ? (' · ' + btn.dataset.meta) : '';
                meta.textContent = (btn.dataset.titulo || '') + extra;
            }
            modal.classList.add('open');
        }

        function cerrarActaFotoModal() {
            document.getElementById('modalActaFotoLightbox')?.classList.remove('open');
        }

        document.addEventListener('keydown', function (ev) {
            if (ev.key === 'Escape') {
                cerrarActaFotoModal();
            }
        });
    </script>
@endsection
