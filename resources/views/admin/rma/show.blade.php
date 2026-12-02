@extends('layouts.app')

@section('title', 'Detalle ' . $rma->codigo_rma . ' — Garantías y RMA | InfoMeta')
@section('breadcrumb-parent', 'Panel de Administrador / Garantías y RMA')
@section('breadcrumb-current', $rma->codigo_rma)

@section('content')
    @php
        $mesesCortos = ['ene', 'feb', 'mar', 'abr', 'may', 'jun', 'jul', 'ago', 'sep', 'oct', 'nov', 'dic'];
        $formatearFecha = function ($dt) use ($mesesCortos): string {
            if (! $dt) {
                return '—';
            }

            return $dt->format('d') . ' ' . $mesesCortos[(int) $dt->format('n') - 1] . ' ' . $dt->format('Y') . ', ' . $dt->format('H:i');
        };

        $snLimpio = trim((string) $rma->numero_serie_defectuoso);
        $snVisible = ($snLimpio === '' || strtoupper($snLimpio) === 'SIN S/N') ? 'Sin S/N' : $snLimpio;
        $snReemplazoVisible = trim((string) ($rma->numero_serie_reemplazo ?? ''));

        $estadoEstilo = match ($rma->estado) {
            'En Cuarentena' => ['bg' => '#FEF2F2', 'border' => '#FECACA', 'color' => '#B91C1C', 'texto' => 'En Cuarentena'],
            'En Gestión con Proveedor' => ['bg' => '#FFF8EB', 'border' => '#FDE68A', 'color' => '#96651D', 'texto' => 'En Gestión con Proveedor'],
            'Resuelto' => ['bg' => '#EFF6FF', 'border' => '#BFDBFE', 'color' => '#1D4ED8', 'texto' => 'Resuelto'],
            'Cerrado' => ['bg' => '#ECFDF3', 'border' => '#BBF7D0', 'color' => '#157448', 'texto' => 'Cerrado'],
            default => ['bg' => '#F1F5F9', 'border' => '#E2E8F0', 'color' => '#475569', 'texto' => $rma->estado],
        };

        $custodiaActual = match ($rma->estado) {
            'En Cuarentena' => ['texto' => 'Almacén de Cuarentena', 'color' => '#B91C1C'],
            'En Gestión con Proveedor' => ['texto' => 'Proveedor Mayorista', 'color' => '#96651D'],
            'Resuelto' => [
                'texto' => $rma->origen === 'Stock Propio'
                    ? 'Almacén · Pendiente de cierre'
                    : ($rma->tipo_resolucion === 'Nota de Crédito' ? 'Caja · Pendiente de reembolso' : 'Mostrador · Listo para Entrega'),
                'color' => '#1D4ED8',
            ],
            'Cerrado' => ['texto' => 'Entregado / Finalizado', 'color' => '#157448'],
            default => ['texto' => 'Almacén de Cuarentena', 'color' => '#B91C1C'],
        };

        $pasoActualNum = match ($rma->estado) {
            'En Cuarentena' => 1,
            'En Gestión con Proveedor' => 2,
            'Resuelto' => 3,
            'Cerrado' => 4,
            default => 1,
        };

        $pasosStepper = [
            1 => ['titulo' => 'En Cuarentena', 'desc' => 'Unidad aislada del stock vendible'],
            2 => ['titulo' => 'En Gestión con Proveedor', 'desc' => 'Reclamo enviado al distribuidor'],
            3 => ['titulo' => 'Resuelto', 'desc' => 'Dictamen registrado · Pendiente de entrega o reembolso'],
            4 => ['titulo' => 'Cerrado', 'desc' => 'Garantía finalizada y entregada'],
        ];

        $autReemplazoPendiente = $autorizaciones
            ->where('tipo_operacion', 'Reemplazo RMA')
            ->where('estado', 'Pendiente')
            ->first();

        $autReemplazoAprobada = $autorizaciones
            ->where('tipo_operacion', 'Reemplazo RMA')
            ->where('estado', 'Aprobada Pendiente')
            ->first();

        $autReembolso = $autorizaciones
            ->where('tipo_operacion', 'Reembolso')
            ->first();

        $entregaActa = $rma->entregasActas->sortByDesc('id_entrega')->first();
        $reembolsoCaja = $rma->cobrosPagos->where('tipo_operacion', 'Reembolso')->sortByDesc('id_pago')->first();
        $entregaCumplida = $entregaActa !== null;
        $reembolsoCumplido = $reembolsoCaja !== null;
        $esCliente = $rma->origen === 'Devolución de Cliente';

        $guiaEstado = match ($rma->estado) {
            'En Cuarentena' => [
                'inventario' => $esCliente
                    ? 'Stock vendible intacto · Unidad bloqueada en Cuarentena.'
                    : 'Unidad descontada de stock vendible y aislada en Cuarentena.',
                'responsable' => 'Administrador',
                'rol_bg' => '#EFF6FF',
                'rol_color' => '#1D4ED8',
                'accion' => 'Enviar reclamo al proveedor o gestionar reemplazo autorizado.',
            ],
            'En Gestión con Proveedor' => [
                'inventario' => 'Unidad en custodia del proveedor · No disponible para venta.',
                'responsable' => 'Administrador',
                'rol_bg' => '#FFF8EB',
                'rol_color' => '#96651D',
                'accion' => 'Registrar el dictamen oficial del proveedor cuando responda.',
            ],
            'Resuelto' => $rma->origen === 'Stock Propio'
                ? [
                    'inventario' => 'Stock de almacén actualizado según resolución del proveedor.',
                    'responsable' => 'Administrador',
                    'rol_bg' => '#EFF6FF',
                    'rol_color' => '#1D4ED8',
                    'accion' => 'Confirmar el destino final y cerrar el expediente RMA.',
                ]
                : ($rma->tipo_resolucion === 'Nota de Crédito'
                    ? [
                        'inventario' => 'Unidad defectuosa dada de baja de Cuarentena · Stock vendible intacto.',
                        'responsable' => $reembolsoCumplido ? 'Administrador' : 'Cajero',
                        'rol_bg' => $reembolsoCumplido ? '#ECFDF3' : '#FFF8EB',
                        'rol_color' => $reembolsoCumplido ? '#157448' : '#96651D',
                        'accion' => $reembolsoCumplido
                            ? 'Reembolso completado. Puedes cerrar definitivamente el expediente.'
                            : 'Ejecutar el reembolso autorizado en el módulo de Caja.',
                    ]
                    : [
                        'inventario' => 'Unidad lista en mostrador para entrega al cliente · Sin alterar stock vendible.',
                        'responsable' => $entregaCumplida ? 'Administrador' : 'Asesor de Ventas',
                        'rol_bg' => $entregaCumplida ? '#ECFDF3' : '#EFF6FF',
                        'rol_color' => $entregaCumplida ? '#157448' : '#1D4ED8',
                        'accion' => $entregaCumplida
                            ? 'Acta de entrega firmada. Puedes confirmar el cierre del expediente.'
                            : 'Registrar el Acta de Entrega física en el módulo de Entregas.',
                    ]),
            'Cerrado' => [
                'inventario' => 'Trazabilidad concluida · Sin unidades pendientes en Cuarentena.',
                'responsable' => 'Expediente finalizado',
                'rol_bg' => '#ECFDF3',
                'rol_color' => '#157448',
                'accion' => 'No quedan acciones pendientes en este expediente.',
            ],
            default => [
                'inventario' => 'Unidad bajo seguimiento administrativo.',
                'responsable' => 'Administrador',
                'rol_bg' => '#F1F5F9',
                'rol_color' => '#475569',
                'accion' => 'Revisar estado del expediente.',
            ],
        };

        $productosModalData = [];
        foreach ($productosDisponibles as $p) {
            $productosModalData[$p->sku] = [
                'sku' => $p->sku,
                'nombre' => $p->nombre,
                'marca' => $p->marca,
                'stock_disponible' => (int) $p->stock_disponible,
                'requiere_serie' => (bool) $p->requiere_serie,
                'series' => $seriesPorSku[$p->sku] ?? [],
            ];
        }

        $skuInicialModal = array_key_exists($rma->sku, $productosModalData)
            ? $rma->sku
            : (count($productosModalData) > 0 ? array_key_first($productosModalData) : '');

        $snAutSugerido = '';
        if ($autReemplazoAprobada && preg_match('/\[S\/N sustituto:\s*([^\]]+)\]/i', (string) $autReemplazoAprobada->justificacion_solicitud, $mSn)) {
            $snAutSugerido = trim($mSn[1]);
        }

        $dictamenOld = old('dictamen_proveedor', 'Aceptado');
        $resolucionOld = old('tipo_resolucion', 'Reemplazo');
        $condicionOld = old('condicion_recibida', 'apta');
        $requiereSerieProd = (bool) ($rma->producto?->requiere_serie ?? false);
        $accesoriosRep = trim((string) ($rma->reparacionOrigen?->accesorios_recibidos ?? ''));
        $diagnosticoRep = trim((string) ($rma->reparacionOrigen?->diagnostico ?? ''));
        $evaluacionRma = trim((string) ($rma->evaluacion_tecnica ?? ''));
    @endphp

    <style>
        .rmas-page {
            display: flex;
            flex-direction: column;
            gap: 20px;
        }

        .rmas-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 16px;
            flex-wrap: wrap;
        }

        .rmas-eyebrow {
            font-size: 11px;
            font-weight: 700;
            letter-spacing: 0.08em;
            color: #2563EB;
            text-transform: uppercase;
            margin-bottom: 3px;
        }

        .rmas-title {
            font-size: 25px;
            font-weight: 700;
            color: #172333;
            letter-spacing: -0.02em;
            line-height: 1.2;
            margin: 0;
        }

        .rmas-subtitle {
            margin: 4px 0 0 0;
            font-size: 13px;
            color: #697586;
        }

        .rmas-btn-back,
        .rmas-btn-white {
            height: 40px;
            padding: 0 15px;
            border-radius: 9px;
            border: 1px solid #D1D5DB;
            background-color: #FFFFFF;
            color: #1F2937;
            font-size: 13px;
            font-weight: 600;
            font-family: inherit;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            cursor: pointer;
            white-space: nowrap;
            transition: background-color 0.15s ease, border-color 0.15s ease;
        }

        .rmas-btn-back:hover,
        .rmas-btn-white:hover {
            background-color: #F8FAFC;
            border-color: #9CA3AF;
        }

        .rmas-btn-blue {
            height: 40px;
            padding: 0 18px;
            border-radius: 9px;
            border: none;
            background-color: #2264E5;
            color: #FFFFFF;
            font-size: 13px;
            font-weight: 600;
            font-family: inherit;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            cursor: pointer;
            white-space: nowrap;
            transition: background-color 0.15s ease;
        }

        .rmas-btn-blue:hover {
            background-color: #1B52C0;
        }

        .rmas-btn-green {
            height: 40px;
            padding: 0 18px;
            border-radius: 9px;
            border: none;
            background-color: #15803D;
            color: #FFFFFF;
            font-size: 13px;
            font-weight: 600;
            font-family: inherit;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            cursor: pointer;
            white-space: nowrap;
        }

        .rmas-btn-green:hover {
            background-color: #166534;
        }

        .rmas-card {
            background-color: #FFFFFF;
            border: 1px solid #E5E9EF;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: var(--shadow-card);
        }

        .rmas-card-head {
            padding: 15px 22px;
            border-bottom: 1px solid #E5E9EF;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
            flex-wrap: wrap;
        }

        .rmas-card-body {
            padding: 20px 22px;
            display: flex;
            flex-direction: column;
            gap: 16px;
        }

        .rmas-pill {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 4px 10px;
            border-radius: 9999px;
            font-size: 11.5px;
            font-weight: 600;
            border: 1px solid transparent;
            white-space: nowrap;
        }

        .rmas-meta-grid {
            padding: 16px 22px;
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 16px 22px;
        }

        .rmas-meta-cell {
            display: flex;
            flex-direction: column;
            gap: 3px;
            min-width: 0;
        }

        .rmas-meta-k {
            font-size: 10.5px;
            font-weight: 700;
            letter-spacing: 0.05em;
            color: #697586;
            text-transform: uppercase;
        }

        .rmas-meta-v {
            font-size: 13px;
            font-weight: 600;
            color: #172333;
            line-height: 1.35;
            word-break: break-word;
        }

        .rmas-mono {
            font-family: var(--font-mono);
        }

        /* Stepper horizontal de 4 etapas */
        .rmas-stepper {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 12px;
        }

        .rmas-step {
            border-radius: 11px;
            border: 1px solid #E2E8F0;
            background: #F8FAFC;
            padding: 13px 14px;
            display: flex;
            align-items: flex-start;
            gap: 11px;
            min-width: 0;
        }

        .rmas-step.active {
            border-color: #93C5FD;
            background: #EFF6FF;
        }

        .rmas-step.done {
            border-color: #BBF7D0;
            background: #F0FDF4;
        }

        .rmas-step-num {
            width: 26px;
            height: 26px;
            border-radius: 9999px;
            background: #E2E8F0;
            color: #475569;
            font-size: 12px;
            font-weight: 700;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
            margin-top: 1px;
        }

        .rmas-step.active .rmas-step-num {
            background: #2264E5;
            color: #FFFFFF;
        }

        .rmas-step.done .rmas-step-num {
            background: #16A34A;
            color: #FFFFFF;
        }

        .rmas-step-title {
            font-size: 12.5px;
            font-weight: 700;
            color: #334155;
            line-height: 1.3;
        }

        .rmas-step.active .rmas-step-title {
            color: #1E40AF;
        }

        .rmas-step.done .rmas-step-title {
            color: #166534;
        }

        .rmas-step-desc {
            font-size: 11px;
            color: #64748B;
            margin-top: 2px;
            line-height: 1.35;
        }

        /* Layout 12 columnas (7 izquierda / 5 derecha) */
        .rmas-grid-12 {
            display: grid;
            grid-template-columns: repeat(12, minmax(0, 1fr));
            gap: 24px;
            align-items: start;
        }

        .rmas-col-7 {
            grid-column: span 7;
            display: flex;
            flex-direction: column;
            gap: 20px;
            min-width: 0;
        }

        .rmas-col-5 {
            grid-column: span 5;
            display: flex;
            flex-direction: column;
            gap: 20px;
            min-width: 0;
        }

        .rmas-section-title {
            font-size: 15px;
            font-weight: 700;
            color: #172333;
            margin: 0;
        }

        .rmas-step-hint {
            font-size: 12.5px;
            color: #64748B;
            margin: 0;
            line-height: 1.5;
        }

        .rmas-field {
            display: flex;
            flex-direction: column;
            gap: 6px;
        }

        .rmas-label {
            font-size: 12.5px;
            font-weight: 600;
            color: #172333;
        }

        .rmas-readonly {
            min-height: 40px;
            padding: 8px 12px;
            border: 1px solid #E5E9EF;
            border-radius: 8px;
            background: #F8FAFC;
            color: #334155;
            font-size: 13px;
            font-weight: 600;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            flex-wrap: wrap;
        }

        .rmas-input,
        .rmas-select,
        .rmas-textarea {
            width: 100%;
            border: 1px solid #CBD5E1;
            border-radius: 8px;
            font-size: 13px;
            color: #172333;
            font-family: inherit;
            background-color: #FFFFFF;
        }

        .rmas-input,
        .rmas-select {
            height: 40px;
            padding: 0 12px;
        }

        .rmas-textarea {
            padding: 10px 12px;
            min-height: 82px;
            resize: vertical;
        }

        .rmas-input:focus,
        .rmas-select:focus,
        .rmas-textarea:focus {
            outline: none;
            border-color: #2264E5;
            box-shadow: 0 0 0 3px rgba(34, 100, 229, 0.1);
        }

        .rmas-radio-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 10px;
        }

        .rmas-radio-card {
            border: 1px solid #CBD5E1;
            border-radius: 10px;
            padding: 11px 13px;
            display: flex;
            align-items: flex-start;
            gap: 9px;
            cursor: pointer;
            background: #FFFFFF;
            transition: border-color 0.15s ease, background-color 0.15s ease;
        }

        .rmas-radio-card:has(input:checked) {
            border-color: #2264E5;
            background: #EFF6FF;
        }

        .rmas-box-subtle {
            background: #F8FAFC;
            border: 1px solid #E5E9EF;
            border-radius: 10px;
            padding: 14px 16px;
            display: flex;
            flex-direction: column;
            gap: 6px;
        }

        .rmas-banner-blue {
            background: #EFF6FF;
            border: 1px solid #BFDBFE;
            border-radius: 10px;
            padding: 13px 15px;
            color: #1E3A8A;
            font-size: 12.5px;
            line-height: 1.5;
        }

        .rmas-banner-amber {
            background: #FFFBEB;
            border: 1px solid #FDE68A;
            border-radius: 10px;
            padding: 13px 15px;
            color: #92400E;
            font-size: 12.5px;
            line-height: 1.5;
        }

        .rmas-banner-green {
            background: #ECFDF3;
            border: 1px solid #BBF7D0;
            border-radius: 10px;
            padding: 14px 16px;
            color: #166534;
            font-size: 12.5px;
            line-height: 1.5;
        }

        .rmas-actions-bar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            flex-wrap: wrap;
            padding-top: 6px;
            border-top: 1px solid #EEF2F6;
        }

        .rmas-alt-details {
            border: 1px dashed #CBD5E1;
            border-radius: 10px;
            background: #F8FAFC;
            padding: 12px 14px;
        }

        .rmas-alt-details summary {
            font-size: 12.5px;
            font-weight: 600;
            color: #334155;
            cursor: pointer;
            list-style: none;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
        }

        .rmas-alt-details summary::-webkit-details-marker {
            display: none;
        }

        /* Resumen en 2 columnas */
        .rmas-resumen-2 {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 12px;
        }

        /* Evidencias fotográficas */
        .rmas-evid-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(175px, 1fr));
            gap: 10px;
        }

        .rmas-evid-card {
            border: 1px solid #E5E9EF;
            border-radius: 9px;
            background: #F8FAFC;
            padding: 8px;
            display: flex;
            align-items: center;
            gap: 10px;
            cursor: pointer;
            text-align: left;
            transition: border-color 0.15s ease, background-color 0.15s ease;
        }

        .rmas-evid-card:hover {
            border-color: #2264E5;
            background: #EFF6FF;
        }

        .rmas-evid-thumb {
            width: 44px;
            height: 44px;
            border-radius: 7px;
            object-fit: cover;
            border: 1px solid #CBD5E1;
            flex-shrink: 0;
        }

        /* Timeline vertical */
        .rmas-timeline {
            display: flex;
            flex-direction: column;
            gap: 14px;
        }

        .rmas-tl-item {
            display: flex;
            align-items: flex-start;
            gap: 11px;
        }

        .rmas-tl-dot {
            width: 24px;
            height: 24px;
            border-radius: 9999px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 11px;
            font-weight: 700;
            flex-shrink: 0;
            margin-top: 2px;
        }

        .rmas-tl-dot.done {
            background: #DCFCE7;
            color: #166534;
        }

        .rmas-tl-dot.pending {
            background: #FEF3C7;
            color: #92400E;
        }

        .rmas-tl-title {
            font-size: 12.5px;
            font-weight: 600;
            color: #172333;
            line-height: 1.35;
        }

        .rmas-tl-desc {
            font-size: 11.5px;
            color: #475569;
            margin-top: 2px;
            line-height: 1.4;
        }

        .rmas-tl-meta {
            font-size: 11px;
            color: #64748B;
            margin-top: 3px;
        }

        @media (max-width: 1024px) {
            .rmas-col-7,
            .rmas-col-5 {
                grid-column: span 12;
            }

            .rmas-meta-grid,
            .rmas-stepper {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
        }

        @media (max-width: 640px) {
            .rmas-meta-grid,
            .rmas-stepper,
            .rmas-radio-grid,
            .rmas-resumen-2 {
                grid-template-columns: 1fr;
            }
        }
    </style>

    <div class="rmas-page">
        {{-- Encabezado superior --}}
        <div class="rmas-header">
            <div>
                <div class="rmas-eyebrow">Seguimiento de Garantía RMA</div>
                <h1 class="rmas-title">Expediente <span class="rmas-mono">{{ $rma->codigo_rma }}</span></h1>
                <p class="rmas-subtitle">Flujo guiado de cuarentena, gestión con proveedor y cierre trazable.</p>
            </div>
            <a href="{{ route('admin.rma') }}" class="rmas-btn-back">← Volver a Garantías y RMA</a>
        </div>

        @if ($errors->any())
            <div class="banner-danger" style="font-size: 13px;">
                {{ $errors->first() }}
            </div>
        @endif

        {{-- Tarjeta superior de resumen del expediente --}}
        <section class="rmas-card">
            <div class="rmas-card-head">
                <div style="display: flex; align-items: center; gap: 10px; flex-wrap: wrap;">
                    <span class="rmas-mono" style="font-size: 17px; font-weight: 700; color: #172333;">{{ $rma->codigo_rma }}</span>
                    <span
                        class="rmas-pill"
                        style="background: {{ $estadoEstilo['bg'] }}; border-color: {{ $estadoEstilo['border'] }}; color: {{ $estadoEstilo['color'] }};"
                    >
                        {{ $estadoEstilo['texto'] }}
                    </span>
                    <span class="rmas-pill" style="background: #F1F5F9; color: #475569;">
                        {{ $rma->origen }}
                    </span>
                </div>
                <span style="font-size: 12px; color: #697586;">
                    Última actualización: {{ $formatearFecha($rma->updated_at ?? $rma->created_at) }}
                </span>
            </div>

            <div class="rmas-meta-grid">
                <div class="rmas-meta-cell">
                    <span class="rmas-meta-k">Cliente / Origen</span>
                    <span class="rmas-meta-v">{{ $rma->cliente?->nombre_razon_social ?? 'Stock Propio InfoMeta' }}</span>
                </div>
                <div class="rmas-meta-cell">
                    <span class="rmas-meta-k">Documentos de origen</span>
                    <span class="rmas-meta-v rmas-mono">
                        {{ $rma->codigo_ord_origen ?: 'Sin ORD' }}
                        @if ($rma->codigo_rep_origen)
                            <span style="color: #2264E5;"> · {{ $rma->codigo_rep_origen }}</span>
                        @endif
                    </span>
                </div>
                <div class="rmas-meta-cell">
                    <span class="rmas-meta-k">Producto</span>
                    <span class="rmas-meta-v">{{ $rma->producto?->nombre ?? $rma->sku }}</span>
                </div>
                <div class="rmas-meta-cell">
                    <span class="rmas-meta-k">S/N Defectuoso · SKU</span>
                    <span class="rmas-meta-v rmas-mono">{{ $snVisible }} · <span style="color: #697586; font-weight: 500;">{{ $rma->sku }}</span></span>
                </div>
                <div class="rmas-meta-cell">
                    <span class="rmas-meta-k">Proveedor</span>
                    <span class="rmas-meta-v">{{ $rma->proveedor?->razon_social ?? '—' }}</span>
                </div>
                <div class="rmas-meta-cell">
                    <span class="rmas-meta-k">Fecha de ingreso</span>
                    <span class="rmas-meta-v">{{ $formatearFecha($rma->created_at) }}</span>
                </div>
                <div class="rmas-meta-cell">
                    <span class="rmas-meta-k">Custodia actual</span>
                    <span class="rmas-meta-v" style="color: {{ $custodiaActual['color'] }};">{{ $custodiaActual['texto'] }}</span>
                </div>
                <div class="rmas-meta-cell">
                    <span class="rmas-meta-k">Referencia de reclamo</span>
                    <span class="rmas-meta-v rmas-mono">{{ $rma->referencia_reclamo ?: 'Pendiente de envío' }}</span>
                </div>
            </div>
        </section>

        {{-- Stepper horizontal de 4 etapas --}}
        <nav class="rmas-stepper" aria-label="Progreso del expediente RMA">
            @foreach ($pasosStepper as $num => $paso)
                @php
                    $estadoPaso = $num < $pasoActualNum
                        ? 'done'
                        : ($num === $pasoActualNum ? ($rma->estado === 'Cerrado' ? 'done' : 'active') : 'future');
                @endphp
                <div class="rmas-step {{ $estadoPaso }}">
                    <span class="rmas-step-num">
                        {{ $estadoPaso === 'done' ? '✓' : $num }}
                    </span>
                    <div style="min-width: 0; flex: 1;">
                        <div class="rmas-step-title">{{ $num }}. {{ $paso['titulo'] }}</div>
                        <div class="rmas-step-desc">{{ $paso['desc'] }}</div>
                    </div>
                </div>
            @endforeach
        </nav>

        {{-- Cuerpo principal en 2 columnas (7 izquierda / 5 derecha) --}}
        <div class="rmas-grid-12">
            {{-- =============================================================== --}}
            {{-- COLUMNA IZQUIERDA (7 cols)                                      --}}
            {{-- =============================================================== --}}
            <div class="rmas-col-7">
                {{-- TARJETA 1: ACCIÓN ACTUAL CONTEXTUAL AL ESTADO --}}
                <section class="rmas-card">
                    @if ($rma->estado === 'En Cuarentena')
                        <div class="rmas-card-head">
                            <h2 class="rmas-section-title">Paso 1: Enviar reclamo al proveedor</h2>
                            <span class="rmas-pill" style="background: #EFF6FF; color: #1D4ED8;">Etapa activa</span>
                        </div>

                        <div class="rmas-card-body">
                            <p class="rmas-step-hint">
                                La unidad defectuosa está aislada en Cuarentena. Registra la referencia de reclamo para despacharla al distribuidor.
                            </p>

                            @if ($autReemplazoAprobada)
                                <div class="rmas-banner-green" style="display: flex; flex-direction: column; gap: 10px;">
                                    <div>
                                        <strong>Autorización {{ $autReemplazoAprobada->codigo_aut }} aprobada:</strong>
                                        ya puedes ejecutar el reemplazo inmediato desde stock propio sin esperar al proveedor.
                                    </div>
                                    <form method="POST" action="{{ route('admin.rma.reemplazo-aut', [$rma->codigo_rma, $autReemplazoAprobada->codigo_aut]) }}" style="display: flex; gap: 8px; flex-wrap: wrap; align-items: center;">
                                        @csrf
                                        <input
                                            type="text"
                                            name="numero_serie_reemplazo"
                                            value="{{ old('numero_serie_reemplazo', $snAutSugerido) }}"
                                            class="rmas-input rmas-mono"
                                            style="flex: 1; min-width: 200px;"
                                            placeholder="S/N disponible en almacén..."
                                            required
                                        />
                                        <button type="submit" class="rmas-btn-green">Ejecutar Reemplazo Autorizado</button>
                                    </form>
                                </div>
                            @endif

                            <form method="POST" action="{{ route('admin.rma.enviar-proveedor', $rma->codigo_rma) }}" style="display: flex; flex-direction: column; gap: 14px;">
                                @csrf
                                <input type="hidden" name="id_proveedor" value="{{ $rma->id_proveedor }}" />

                                <div class="rmas-field">
                                    <span class="rmas-label">Proveedor mayorista</span>
                                    <div class="rmas-readonly">
                                        <span>{{ $rma->proveedor?->razon_social ?? 'Proveedor no asignado' }}</span>
                                        <span style="font-size: 11.5px; color: #64748B; font-weight: 500;">Solo lectura</span>
                                    </div>
                                </div>

                                <div class="rmas-field">
                                    <label for="referencia_reclamo" class="rmas-label">Referencia de reclamación *</label>
                                    <input
                                        id="referencia_reclamo"
                                        type="text"
                                        name="referencia_reclamo"
                                        value="{{ old('referencia_reclamo') }}"
                                        class="rmas-input rmas-mono"
                                        placeholder="Ej. RMA-PROV-2026-089 o número de guía"
                                        required
                                    />
                                </div>

                                <div class="rmas-field">
                                    <label for="observaciones_envio" class="rmas-label">Notas de despacho al proveedor</label>
                                    <textarea
                                        id="observaciones_envio"
                                        name="observaciones_envio"
                                        class="rmas-textarea"
                                        placeholder="Detalla guía de envío, fecha de entrega al distribuidor o persona que recibe..."
                                    >{{ old('observaciones_envio') }}</textarea>
                                </div>

                                <div class="rmas-actions-bar">
                                    <a href="{{ route('admin.rma.reporte-pdf', $rma->codigo_rma) }}" class="rmas-btn-white">
                                        Ver reporte de reclamo
                                    </a>
                                    <button type="submit" class="rmas-btn-blue">
                                        Registrar Envío a Proveedor →
                                    </button>
                                </div>
                            </form>

                            @if ($esCliente && ! $autReemplazoAprobada)
                                @if ($autReemplazoPendiente)
                                    <div class="rmas-banner-amber" style="display: flex; justify-content: space-between; align-items: center; gap: 10px; flex-wrap: wrap;">
                                        <span>
                                            <strong>Solicitud {{ $autReemplazoPendiente->codigo_aut }} pendiente:</strong> reemplazo inmediato desde stock propio aguardando aprobación.
                                        </span>
                                        <a href="{{ route('admin.autorizaciones') }}" class="rmas-btn-white" style="height: 34px; font-size: 12px;">
                                            Ir a Autorizaciones
                                        </a>
                                    </div>
                                @else
                                    <details class="rmas-alt-details">
                                        <summary>
                                            <span>¿Solución inmediata sin esperar al proveedor?</span>
                                            <span style="font-size: 11.5px; color: #2264E5;">Ver opción ▾</span>
                                        </summary>
                                        <div style="margin-top: 10px; display: flex; flex-direction: column; gap: 10px;">
                                            <p style="margin: 0; font-size: 12px; color: #475569; line-height: 1.45;">
                                                Si el cliente requiere reposición urgente antes de recibir respuesta del proveedor, puedes generar una solicitud excepcional de reemplazo con una unidad sana de stock propio. No modificará el inventario hasta que sea aprobada en Autorizaciones.
                                            </p>
                                            <div>
                                                <button type="button" class="rmas-btn-white" onclick="abrirModalAutReemplazo()">
                                                    Solicitar reemplazo desde stock propio (AUT)
                                                </button>
                                            </div>
                                        </div>
                                    </details>
                                @endif
                            @endif
                        </div>

                    @elseif ($rma->estado === 'En Gestión con Proveedor')
                        <div class="rmas-card-head">
                            <h2 class="rmas-section-title">Paso 2: Registrar dictamen y resolución del proveedor</h2>
                            <span class="rmas-pill" style="background: #EFF6FF; color: #1D4ED8;">Etapa activa</span>
                        </div>

                        <div class="rmas-card-body">
                            <p class="rmas-step-hint">
                                Registra la respuesta oficial del distribuidor y la condición de la unidad recibida para habilitar el cierre o la entrega al cliente.
                            </p>

                            {{-- Referencia enviada en solo lectura --}}
                            <div class="rmas-readonly">
                                <div style="display: flex; flex-direction: column; gap: 2px;">
                                    <span style="font-size: 10.5px; font-weight: 700; color: #64748B; text-transform: uppercase;">Referencia de reclamo enviada</span>
                                    <span class="rmas-mono" style="font-size: 13px; color: #172333;">
                                        {{ $rma->referencia_reclamo ?: 'Sin referencia registrada' }}
                                        <span style="font-family: var(--font-sans); font-weight: 500; color: #64748B;">· {{ $rma->proveedor?->razon_social ?? 'Proveedor' }}</span>
                                    </span>
                                </div>
                                <a href="{{ route('admin.rma.reporte-pdf', $rma->codigo_rma) }}" class="rmas-btn-white" style="height: 34px; font-size: 12px;">
                                    Ver reporte de reclamo
                                </a>
                            </div>

                            @if ($autReemplazoAprobada)
                                <div class="rmas-banner-green" style="display: flex; flex-direction: column; gap: 10px;">
                                    <div>
                                        <strong>Autorización {{ $autReemplazoAprobada->codigo_aut }} aprobada:</strong>
                                        puedes ejecutar el reemplazo inmediato desde stock propio.
                                    </div>
                                    <form method="POST" action="{{ route('admin.rma.reemplazo-aut', [$rma->codigo_rma, $autReemplazoAprobada->codigo_aut]) }}" style="display: flex; gap: 8px; flex-wrap: wrap; align-items: center;">
                                        @csrf
                                        <input
                                            type="text"
                                            name="numero_serie_reemplazo"
                                            value="{{ old('numero_serie_reemplazo', $snAutSugerido) }}"
                                            class="rmas-input rmas-mono"
                                            style="flex: 1; min-width: 200px;"
                                            placeholder="S/N disponible en almacén..."
                                            required
                                        />
                                        <button type="submit" class="rmas-btn-green">Ejecutar Reemplazo Autorizado</button>
                                    </form>
                                </div>
                            @endif

                            <form id="formDictamenRma" method="POST" action="{{ route('admin.rma.dictamen', $rma->codigo_rma) }}" style="display: flex; flex-direction: column; gap: 15px;">
                                @csrf

                                {{-- Dictamen del proveedor --}}
                                <div class="rmas-field">
                                    <span class="rmas-label">Dictamen del proveedor *</span>
                                    <div class="rmas-radio-grid">
                                        <label class="rmas-radio-card">
                                            <input type="radio" name="dictamen_proveedor" value="Aceptado" @checked($dictamenOld === 'Aceptado') onchange="actualizarFormDictamen()" style="margin-top: 2px; accent-color: #2264E5;" />
                                            <div>
                                                <div style="font-size: 13px; font-weight: 700; color: #172333;">Aceptado</div>
                                                <div style="font-size: 11.5px; color: #64748B;">Garantía cubierta por el distribuidor</div>
                                            </div>
                                        </label>
                                        <label class="rmas-radio-card">
                                            <input type="radio" name="dictamen_proveedor" value="Rechazado" @checked($dictamenOld === 'Rechazado') onchange="actualizarFormDictamen()" style="margin-top: 2px; accent-color: #2264E5;" />
                                            <div>
                                                <div style="font-size: 13px; font-weight: 700; color: #172333;">Rechazado</div>
                                                <div style="font-size: 11.5px; color: #64748B;">Sin cobertura de garantía</div>
                                            </div>
                                        </label>
                                    </div>
                                </div>

                                {{-- Tipo de resolución (Aceptado) --}}
                                <div id="bloqueResolucionAceptado" class="rmas-field">
                                    <label for="tipo_resolucion_select" class="rmas-label">Tipo de resolución *</label>
                                    <select id="tipo_resolucion_select" name="tipo_resolucion" class="rmas-select" onchange="actualizarFormDictamen()">
                                        <option value="Reemplazo" @selected($resolucionOld === 'Reemplazo')>Reemplazo (unidad nueva o sustituta)</option>
                                        <option value="Reparación" @selected($resolucionOld === 'Reparación')>Reparación (unidad original reparada)</option>
                                        <option value="Nota de Crédito" @selected($resolucionOld === 'Nota de Crédito')>Nota de Crédito comercial</option>
                                    </select>
                                </div>

                                {{-- Nota automática si es Rechazado --}}
                                <div id="bloqueResolucionRechazado" style="display: none; flex-direction: column; gap: 10px;">
                                    <div class="rmas-field">
                                        <span class="rmas-label">Tipo de resolución</span>
                                        <div class="rmas-readonly">Devolución sin solución favorable</div>
                                    </div>
                                    <div class="rmas-banner-amber">
                                        Se habilitará al Asesor de Ventas para devolver la unidad original al cliente y registrar su salida de custodia de cuarentena.
                                    </div>
                                </div>

                                {{-- Condicional: S/N de reemplazo (solo Reemplazo) --}}
                                <div id="bloqueSnReemplazo" class="rmas-field">
                                    <label for="numero_serie_reemplazo" class="rmas-label">
                                        N.º de Serie de Reemplazo (S/N) {{ $requiereSerieProd ? '*' : '(opcional)' }}
                                    </label>
                                    <input
                                        id="numero_serie_reemplazo"
                                        type="text"
                                        name="numero_serie_reemplazo"
                                        value="{{ old('numero_serie_reemplazo') }}"
                                        class="rmas-input rmas-mono"
                                        placeholder="Ingresa el S/N de la unidad sustituta enviada por el proveedor"
                                    />
                                </div>

                                {{-- Condicional: Condición física (Reemplazo o Reparación) --}}
                                <div id="bloqueCondicionUnidad" class="rmas-field">
                                    <span id="lblCondicionUnidad" class="rmas-label">Condición física de la unidad recibida *</span>
                                    <div class="rmas-radio-grid">
                                        <label class="rmas-radio-card">
                                            <input type="radio" name="condicion_recibida" value="apta" @checked($condicionOld === 'apta') onchange="actualizarFormDictamen()" style="margin-top: 2px; accent-color: #16A34A;" />
                                            <div>
                                                <div style="font-size: 12.5px; font-weight: 700; color: #166534;">Apta para entrega</div>
                                                <div style="font-size: 11px; color: #64748B;">Pasa el expediente a Resuelto</div>
                                            </div>
                                        </label>
                                        <label class="rmas-radio-card">
                                            <input type="radio" name="condicion_recibida" value="no_apta" @checked($condicionOld === 'no_apta') onchange="actualizarFormDictamen()" style="margin-top: 2px; accent-color: #D97706;" />
                                            <div>
                                                <div style="font-size: 12.5px; font-weight: 700; color: #92400E;">No apta — mantener RMA abierto</div>
                                                <div style="font-size: 11px; color: #64748B;">Registra incidencia y sigue en gestión</div>
                                            </div>
                                        </label>
                                    </div>
                                </div>

                                {{-- Condicional: Nota de Crédito --}}
                                <div id="bloqueNotaCredito" style="display: none; flex-direction: column; gap: 10px;">
                                    <div class="rmas-banner-blue">
                                        La nota de crédito resuelve el reclamo comercial con el proveedor, pero no equivale automáticamente a un reembolso al cliente.
                                    </div>
                                    @if ($esCliente)
                                        <label style="display: flex; align-items: flex-start; gap: 10px; padding: 11px 13px; border: 1px solid #CBD5E1; border-radius: 10px; background: #F8FAFC; cursor: pointer;">
                                            <input
                                                type="checkbox"
                                                name="generar_aut_reembolso"
                                                value="1"
                                                @checked(old('generar_aut_reembolso', true))
                                                style="margin-top: 2px; width: 16px; height: 16px; accent-color: #2264E5; flex-shrink: 0;"
                                            />
                                            <span style="font-size: 12.5px; color: #1E293B; line-height: 1.45;">
                                                <strong>¿Corresponde reembolso económico al cliente?</strong><br>
                                                <span style="font-size: 11.5px; color: #64748B;">Si se marca, se generará automáticamente una solicitud de autorización AUT de reembolso para ejecutar en Caja.</span>
                                            </span>
                                        </label>
                                    @endif
                                </div>

                                {{-- Observaciones de resolución (siempre inicia vacío) --}}
                                <div class="rmas-field">
                                    <label for="observaciones_resolucion" class="rmas-label">Observaciones de resolución</label>
                                    <textarea
                                        id="observaciones_resolucion"
                                        name="observaciones_resolucion"
                                        class="rmas-textarea"
                                        placeholder="Detalle final de la respuesta del proveedor, número de nota de crédito o estado físico verificado..."
                                    >{{ old('observaciones_resolucion') }}</textarea>
                                </div>

                                <div class="rmas-actions-bar">
                                    <span style="font-size: 11.5px; color: #64748B;">
                                        Si la unidad se marca como no apta, el expediente permanecerá abierto.
                                    </span>
                                    <button type="submit" class="rmas-btn-blue">Guardar Resolución</button>
                                </div>
                            </form>

                            @if ($esCliente && ! $autReemplazoAprobada)
                                @if ($autReemplazoPendiente)
                                    <div class="rmas-banner-amber" style="display: flex; justify-content: space-between; align-items: center; gap: 10px; flex-wrap: wrap;">
                                        <span>
                                            <strong>Solicitud {{ $autReemplazoPendiente->codigo_aut }} pendiente:</strong> reemplazo desde stock propio aguardando aprobación.
                                        </span>
                                        <a href="{{ route('admin.autorizaciones') }}" class="rmas-btn-white" style="height: 34px; font-size: 12px;">
                                            Ir a Autorizaciones
                                        </a>
                                    </div>
                                @else
                                    <details class="rmas-alt-details">
                                        <summary>
                                            <span>¿Necesitas entregar reemplazo inmediato desde stock propio?</span>
                                            <span style="font-size: 11.5px; color: #2264E5;">Ver opción ▾</span>
                                        </summary>
                                        <div style="margin-top: 10px; display: flex; flex-direction: column; gap: 10px;">
                                            <p style="margin: 0; font-size: 12px; color: #475569; line-height: 1.45;">
                                                Genera una solicitud excepcional (AUT) para reponer al cliente con una unidad disponible de almacén mientras continúa el reclamo.
                                            </p>
                                            <div>
                                                <button type="button" class="rmas-btn-white" onclick="abrirModalAutReemplazo()">
                                                    Solicitar reemplazo desde stock propio (AUT)
                                                </button>
                                            </div>
                                        </div>
                                    </details>
                                @endif
                            @endif
                        </div>

                    @elseif ($rma->estado === 'Resuelto')
                        <div class="rmas-card-head">
                            <h2 class="rmas-section-title">Paso 3: Pendiente de entrega o liquidación final</h2>
                            <span class="rmas-pill" style="background: #EFF6FF; color: #1D4ED8;">Etapa activa</span>
                        </div>

                        <div class="rmas-card-body">
                            <div class="rmas-resumen-2">
                                <div class="rmas-box-subtle">
                                    <span class="rmas-meta-k">Dictamen del proveedor</span>
                                    <span class="rmas-meta-v">{{ $rma->dictamen_proveedor }}</span>
                                </div>
                                <div class="rmas-box-subtle">
                                    <span class="rmas-meta-k">Tipo de resolución</span>
                                    <span class="rmas-meta-v">{{ $rma->tipo_resolucion ?: '—' }}</span>
                                </div>
                                <div class="rmas-box-subtle">
                                    <span class="rmas-meta-k">S/N Defectuoso</span>
                                    <span class="rmas-meta-v rmas-mono">{{ $snVisible }}</span>
                                </div>
                                <div class="rmas-box-subtle">
                                    <span class="rmas-meta-k">S/N de Reemplazo / Entrega</span>
                                    <span class="rmas-meta-v rmas-mono" style="color: #15803D;">
                                        {{ $snReemplazoVisible !== '' ? $snReemplazoVisible : ($rma->tipo_resolucion === 'Nota de Crédito' ? 'No aplica' : $snVisible) }}
                                    </span>
                                </div>
                            </div>

                            @if (! $esCliente)
                                {{-- Stock Propio --}}
                                <div class="rmas-banner-blue">
                                    <strong>Origen Stock Propio (sin cliente):</strong> el destino de la unidad quedó registrado con trazabilidad en bitácora (el reingreso a stock vendible requiere verificación administrativa). Confirma el destino para cerrar el expediente.
                                </div>
                                <div class="rmas-actions-bar">
                                    <a href="{{ route('admin.rma.reporte-pdf', $rma->codigo_rma) }}" class="rmas-btn-white">
                                        Ver reporte de reclamo
                                    </a>
                                    <form method="POST" action="{{ route('admin.rma.cerrar', $rma->codigo_rma) }}">
                                        @csrf
                                        <button type="submit" class="rmas-btn-green">
                                            Confirmar destino y Cerrar Expediente RMA
                                        </button>
                                    </form>
                                </div>

                            @elseif ($rma->tipo_resolucion === 'Nota de Crédito')
                                {{-- Cliente con Nota de Crédito -> Reembolso en Caja --}}
                                @if ($reembolsoCumplido)
                                    <div class="rmas-banner-green">
                                        <strong>Reembolso ejecutado en Caja:</strong> Bs. {{ number_format((float) $reembolsoCaja->total_consolidado_bs, 2, ',', '.') }} ({{ $formatearFecha($reembolsoCaja->fecha_hora) }}). Ya puedes cerrar definitivamente este expediente.
                                    </div>
                                    <div class="rmas-actions-bar">
                                        <a href="{{ route('admin.rma.reporte-pdf', $rma->codigo_rma) }}" class="rmas-btn-white">
                                            Ver reporte de reclamo
                                        </a>
                                        <form method="POST" action="{{ route('admin.rma.cerrar', $rma->codigo_rma) }}">
                                            @csrf
                                            <button type="submit" class="rmas-btn-green">Cerrar Expediente RMA</button>
                                        </form>
                                    </div>
                                @else
                                    <div class="rmas-banner-amber" style="display: flex; flex-direction: column; gap: 8px;">
                                        <div>
                                            <strong>Pendiente de reembolso al cliente en Caja:</strong>
                                            El Cajero debe ejecutar el reembolso autorizado en Caja para habilitar el cierre del expediente.
                                        </div>
                                        @if ($autReembolso)
                                            <div style="font-size: 12px;">
                                                Autorización vinculada: <strong class="rmas-mono">{{ $autReembolso->codigo_aut }}</strong> · Estado: <strong>{{ $autReembolso->estado }}</strong>.
                                            </div>
                                        @endif
                                    </div>
                                    <div class="rmas-actions-bar">
                                        <a href="{{ route('admin.rma.reporte-pdf', $rma->codigo_rma) }}" class="rmas-btn-white">
                                            Ver reporte de reclamo
                                        </a>
                                        @if ($autReembolso)
                                            <a href="{{ route('admin.autorizaciones') }}" class="rmas-btn-blue">
                                                Ver autorización en Autorizaciones
                                            </a>
                                        @else
                                            <form method="POST" action="{{ route('admin.rma.solicitar-aut', $rma->codigo_rma) }}">
                                                @csrf
                                                <input type="hidden" name="tipo_operacion" value="Reembolso" />
                                                <input type="hidden" name="justificacion_solicitud" value="Solicitud de reembolso económico al cliente derivada de Nota de Crédito del proveedor en {{ $rma->codigo_rma }}." />
                                                <button type="submit" class="rmas-btn-blue">Solicitar AUT de Reembolso</button>
                                            </form>
                                        @endif
                                    </div>
                                @endif

                            @else
                                {{-- Cliente con entrega física en Mostrador --}}
                                @if ($entregaCumplida)
                                    <div class="rmas-banner-green">
                                        <strong>Acta de Entrega #{{ $entregaActa->id_entrega }} registrada:</strong> recibido por {{ $entregaActa->receptor_nombre }} el {{ $formatearFecha($entregaActa->fecha_hora) }}. Ya puedes cerrar el expediente.
                                    </div>
                                    <div class="rmas-actions-bar">
                                        <a href="{{ route('admin.rma.reporte-pdf', $rma->codigo_rma) }}" class="rmas-btn-white">
                                            Ver reporte de reclamo
                                        </a>
                                        <form method="POST" action="{{ route('admin.rma.cerrar', $rma->codigo_rma) }}">
                                            @csrf
                                            <button type="submit" class="rmas-btn-green">Cerrar Expediente RMA</button>
                                        </form>
                                    </div>
                                @else
                                    <div class="rmas-banner-blue">
                                        <strong>Habilitado para Entrega en Mostrador:</strong>
                                        El Asesor de Ventas debe registrar el Acta de Entrega en el módulo Entregas (mostrando S/N original y S/N sustituto si aplica). Al confirmarse la entrega, este expediente pasará a Cerrado.
                                    </div>
                                    <div class="rmas-actions-bar">
                                        <a href="{{ route('admin.rma.reporte-pdf', $rma->codigo_rma) }}" class="rmas-btn-white">
                                            Ver reporte de reclamo
                                        </a>
                                        <span class="rmas-pill" style="background: #EFF6FF; color: #1D4ED8;">
                                            Esperando entrega por Asesor de Ventas
                                        </span>
                                    </div>
                                @endif
                            @endif
                        </div>

                    @else
                        {{-- CERRADO (solo lectura) --}}
                        <div class="rmas-card-head">
                            <h2 class="rmas-section-title">Expediente RMA Cerrado</h2>
                            <span class="rmas-pill" style="background: #ECFDF3; border-color: #BBF7D0; color: #157448;">✓ Finalizado</span>
                        </div>

                        <div class="rmas-card-body">
                            <div class="rmas-banner-green">
                                <strong>Garantía finalizada correctamente.</strong> Toda la trazabilidad técnica, comercial y de custodia quedó cerrada de forma inmutable.
                            </div>

                            <div class="rmas-resumen-2">
                                <div class="rmas-box-subtle">
                                    <span class="rmas-meta-k">Dictamen</span>
                                    <span class="rmas-meta-v">{{ $rma->dictamen_proveedor }}</span>
                                </div>
                                <div class="rmas-box-subtle">
                                    <span class="rmas-meta-k">Resolución aplicada</span>
                                    <span class="rmas-meta-v">{{ $rma->tipo_resolucion ?: '—' }}</span>
                                </div>
                                <div class="rmas-box-subtle">
                                    <span class="rmas-meta-k">S/N Defectuoso</span>
                                    <span class="rmas-meta-v rmas-mono">{{ $snVisible }}</span>
                                </div>
                                <div class="rmas-box-subtle">
                                    <span class="rmas-meta-k">S/N de Reemplazo</span>
                                    <span class="rmas-meta-v rmas-mono" style="color: #15803D;">
                                        {{ $snReemplazoVisible !== '' ? $snReemplazoVisible : 'Misma unidad / No aplica' }}
                                    </span>
                                </div>
                            </div>

                            @if ($entregaActa)
                                <div class="rmas-box-subtle">
                                    <span class="rmas-meta-k">Acta de Entrega registrada</span>
                                    <span class="rmas-meta-v">
                                        Acta #{{ $entregaActa->id_entrega }} · Recibió {{ $entregaActa->receptor_nombre }} (CI: {{ $entregaActa->receptor_ci }})
                                    </span>
                                    <span style="font-size: 11.5px; color: #64748B;">
                                        Entregado por {{ $entregaActa->asesor?->nombre_completo ?? 'Asesor de Ventas' }} · {{ $formatearFecha($entregaActa->fecha_hora) }}
                                    </span>
                                </div>
                            @elseif ($reembolsoCaja)
                                <div class="rmas-box-subtle">
                                    <span class="rmas-meta-k">Reembolso ejecutado en Caja</span>
                                    <span class="rmas-meta-v rmas-mono">
                                        Bs. {{ number_format((float) $reembolsoCaja->total_consolidado_bs, 2, ',', '.') }}
                                    </span>
                                    <span style="font-size: 11.5px; color: #64748B;">
                                        Registrado el {{ $formatearFecha($reembolsoCaja->fecha_hora) }}
                                    </span>
                                </div>
                            @endif

                            <div class="rmas-actions-bar">
                                <span style="font-size: 12px; color: #64748B;">Expediente en modo de solo lectura.</span>
                                <a href="{{ route('admin.rma.reporte-pdf', $rma->codigo_rma) }}" class="rmas-btn-white">
                                    Ver reporte de reclamo
                                </a>
                            </div>
                        </div>
                    @endif
                </section>

                {{-- TARJETA 2: PRODUCTO, FALLA REPORTADA Y EVALUACIÓN TÉCNICA (SOLO LECTURA) --}}
                <section class="rmas-card">
                    <div class="rmas-card-head">
                        <h2 class="rmas-section-title">Producto, falla reportada y evaluación técnica</h2>
                        <span class="rmas-pill" style="background: {{ in_array($rma->estado, ['En Cuarentena', 'En Gestión con Proveedor'], true) ? '#FEF2F2' : '#F1F5F9' }}; color: {{ in_array($rma->estado, ['En Cuarentena', 'En Gestión con Proveedor'], true) ? '#B91C1C' : '#475569' }};">
                            {{ in_array($rma->estado, ['En Cuarentena', 'En Gestión con Proveedor'], true) ? 'Unidad no vendible' : 'Trazabilidad registrada' }}
                        </span>
                    </div>

                    <div class="rmas-card-body">
                        <div class="rmas-resumen-2">
                            <div class="rmas-box-subtle">
                                <span class="rmas-meta-k">Origen del expediente</span>
                                <span class="rmas-meta-v">{{ $rma->origen }}</span>
                            </div>
                            <div class="rmas-box-subtle">
                                <span class="rmas-meta-k">Estado en inventario</span>
                                <span class="rmas-meta-v">
                                    {{ in_array($rma->estado, ['En Cuarentena', 'En Gestión con Proveedor'], true) ? 'Aislada en Cuarentena (no vendible)' : 'Resuelta / Fuera de Cuarentena' }}
                                </span>
                            </div>
                        </div>

                        <div class="rmas-box-subtle">
                            <span class="rmas-meta-k">Descripción de la falla reportada</span>
                            <div style="font-size: 13px; color: #1E293B; line-height: 1.5; margin-top: 2px;">
                                <x-texto-estructurado :texto="$rma->descripcion_falla" />
                            </div>
                        </div>

                        @if ($accesoriosRep !== '')
                            <div class="rmas-box-subtle">
                                <span class="rmas-meta-k">Estado físico inicial y accesorios recibidos</span>
                                <div style="font-size: 12.5px; color: #334155; line-height: 1.5; margin-top: 2px;">
                                    <x-texto-estructurado :texto="$accesoriosRep" />
                                </div>
                            </div>
                        @endif

                        @if ($evaluacionRma !== '' || $diagnosticoRep !== '')
                            <div class="rmas-banner-blue" style="display: flex; flex-direction: column; gap: 6px;">
                                <span style="font-size: 10.5px; font-weight: 700; letter-spacing: 0.05em; text-transform: uppercase; color: #1D4ED8;">
                                    Evaluación técnica y seguimiento registrado
                                </span>
                                @if ($diagnosticoRep !== '' && $diagnosticoRep !== $evaluacionRma)
                                    <div style="font-size: 12.5px; color: #1E3A8A;">
                                        <x-texto-estructurado :texto="$diagnosticoRep" />
                                    </div>
                                @endif
                                @if ($evaluacionRma !== '')
                                    <div style="font-size: 12.5px; color: #1E3A8A;">
                                        <x-texto-estructurado :texto="$evaluacionRma" />
                                    </div>
                                @endif
                            </div>
                        @endif

                        @if ($evidencias->isNotEmpty())
                            <div style="display: flex; flex-direction: column; gap: 8px;">
                                <span class="rmas-meta-k">Evidencias fotográficas adjuntas ({{ $evidencias->count() }})</span>
                                <div class="rmas-evid-grid">
                                    @foreach ($evidencias as $ev)
                                        <button
                                            type="button"
                                            class="rmas-evid-card"
                                            data-url="{{ asset('storage/' . $ev->ruta_archivo_webp) }}"
                                            data-titulo="{{ $ev->tipo_foto ?: 'Evidencia fotográfica RMA' }}"
                                            data-meta="{{ (int) $ev->peso_kb }} KB WebP · {{ $ev->fecha_hora?->format('d/m/Y H:i') ?? '' }}"
                                            onclick="abrirVisorEvidenciaRma(this)"
                                        >
                                            <img src="{{ asset('storage/' . $ev->ruta_archivo_webp) }}" alt="Evidencia RMA" class="rmas-evid-thumb" />
                                            <div style="min-width: 0; flex: 1;">
                                                <div style="font-size: 12px; font-weight: 600; color: #172333; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;">
                                                    {{ $ev->tipo_foto ?: 'Evidencia' }}
                                                </div>
                                                <div style="font-size: 11px; color: #64748B; margin-top: 2px;">
                                                    {{ (int) $ev->peso_kb }} KB · Ver foto
                                                </div>
                                            </div>
                                        </button>
                                    @endforeach
                                </div>
                            </div>
                        @endif
                    </div>
                </section>
            </div>

            {{-- =============================================================== --}}
            {{-- COLUMNA DERECHA (5 cols)                                        --}}
            {{-- =============================================================== --}}
            <div class="rmas-col-5">
                {{-- TARJETA 1: GUÍA RÁPIDA DEL ESTADO ACTUAL --}}
                <section class="rmas-card">
                    <div class="rmas-card-head">
                        <h2 class="rmas-section-title">Guía rápida del estado actual</h2>
                    </div>
                    <div class="rmas-card-body" style="gap: 12px;">
                        <div class="rmas-box-subtle">
                            <span class="rmas-meta-k">Estado del inventario</span>
                            <span style="font-size: 12.5px; font-weight: 600; color: #172333; line-height: 1.4;">
                                {{ $guiaEstado['inventario'] }}
                            </span>
                        </div>
                        <div class="rmas-box-subtle" style="gap: 6px;">
                            <span class="rmas-meta-k">Responsable del siguiente paso</span>
                            <div style="display: flex; align-items: center; gap: 8px; flex-wrap: wrap;">
                                <span class="rmas-pill" style="background: {{ $guiaEstado['rol_bg'] }}; color: {{ $guiaEstado['rol_color'] }};">
                                    {{ $guiaEstado['responsable'] }}
                                </span>
                            </div>
                            <span style="font-size: 12px; color: #475569; line-height: 1.4;">
                                {{ $guiaEstado['accion'] }}
                            </span>
                        </div>
                    </div>
                </section>

                {{-- TARJETA 2: AUTORIZACIONES EXCEPCIONALES VINCULADAS (SOLO SI EXISTEN) --}}
                @if ($autorizaciones->isNotEmpty())
                    <section class="rmas-card">
                        <div class="rmas-card-head">
                            <h2 class="rmas-section-title">Autorizaciones excepcionales (AUT)</h2>
                            <a href="{{ route('admin.autorizaciones') }}" style="font-size: 12px; font-weight: 600; color: #2264E5; text-decoration: none;">
                                Ver todas →
                            </a>
                        </div>
                        <div class="rmas-card-body" style="gap: 10px;">
                            @foreach ($autorizaciones as $aut)
                                @php
                                    $autBadge = match ($aut->estado) {
                                        'Pendiente' => ['bg' => '#FFF8EB', 'color' => '#96651D'],
                                        'Aprobada Pendiente' => ['bg' => '#EFF6FF', 'color' => '#1D4ED8'],
                                        'Ejecutada' => ['bg' => '#ECFDF3', 'color' => '#157448'],
                                        default => ['bg' => '#FEF2F2', 'color' => '#B91C1C'],
                                    };
                                @endphp
                                <div class="rmas-box-subtle" style="gap: 6px;">
                                    <div style="display: flex; align-items: center; justify-content: space-between; gap: 8px; flex-wrap: wrap;">
                                        <span class="rmas-mono" style="font-size: 12.5px; font-weight: 700; color: #172333;">
                                            {{ $aut->codigo_aut }}
                                        </span>
                                        <span class="rmas-pill" style="background: {{ $autBadge['bg'] }}; color: {{ $autBadge['color'] }};">
                                            {{ $aut->estado }}
                                        </span>
                                    </div>
                                    <div style="font-size: 12px; font-weight: 600; color: #334155;">
                                        {{ $aut->tipo_operacion }}
                                    </div>
                                    <div style="font-size: 11.5px; color: #64748B; line-height: 1.4;">
                                        {{ \Illuminate\Support\Str::limit($aut->justificacion_solicitud, 120) }}
                                    </div>
                                    <div style="font-size: 11px; color: #64748B;">
                                        Solicitada: {{ $formatearFecha($aut->fecha_solicitud) }}
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </section>
                @endif

                {{-- TARJETA 3: HISTORIAL DEL EXPEDIENTE (LÍNEA DE TIEMPO) --}}
                <section class="rmas-card">
                    <div class="rmas-card-head">
                        <h2 class="rmas-section-title">Historial del expediente</h2>
                        <span style="font-size: 11.5px; color: #64748B;">{{ count($timeline) }} eventos</span>
                    </div>
                    <div class="rmas-card-body">
                        <div class="rmas-timeline">
                            @foreach ($timeline as $ev)
                                <div class="rmas-tl-item">
                                    <span class="rmas-tl-dot {{ $ev['completado'] ? 'done' : 'pending' }}">
                                        {{ $ev['completado'] ? '✓' : '•' }}
                                    </span>
                                    <div style="min-width: 0; flex: 1;">
                                        <div class="rmas-tl-title">{{ $ev['titulo'] }}</div>
                                        <div class="rmas-tl-desc">{{ $ev['detalle'] }}</div>
                                        <div class="rmas-tl-meta">
                                            {{ $ev['fecha_hora'] }} · {{ $ev['usuario'] }}
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </section>
            </div>
        </div>
    </div>

    {{-- ===================================================================== --}}
    {{-- MODAL: SOLICITAR REEMPLAZO DESDE STOCK PROPIO (AUT)                   --}}
    {{-- ===================================================================== --}}
    @if ($esCliente && in_array($rma->estado, ['En Cuarentena', 'En Gestión con Proveedor'], true) && ! $autReemplazoPendiente && ! $autReemplazoAprobada)
        <div id="modalSolicitarAutReemplazo" class="modal-backdrop" onclick="if (event.target === this) cerrarModalAutReemplazo()">
            <div class="modal-card" style="max-width: 520px; display: flex; flex-direction: column; gap: 16px;">
                <div class="modal-header">
                    <div>
                        <h2 class="modal-title">Solicitar reemplazo desde stock propio (AUT)</h2>
                        <p class="cell-sub">Se creará una solicitud pendiente en Autorizaciones para {{ $rma->codigo_rma }}.</p>
                    </div>
                    <button type="button" class="modal-close" onclick="cerrarModalAutReemplazo()" aria-label="Cerrar">×</button>
                </div>

                @if (count($productosModalData) === 0)
                    <div class="rmas-banner-amber">
                        No hay productos con stock disponible en almacén para proponer un reemplazo inmediato.
                    </div>
                    <div style="display: flex; justify-content: flex-end;">
                        <button type="button" class="rmas-btn-white" onclick="cerrarModalAutReemplazo()">Cerrar</button>
                    </div>
                @else
                    <form method="POST" action="{{ route('admin.rma.solicitar-reemplazo', $rma->codigo_rma) }}" style="display: flex; flex-direction: column; gap: 14px;">
                        @csrf
                        <input type="hidden" name="_modal" value="aut_reemplazo" />

                        <div class="rmas-field">
                            <label for="aut_sku_sustituto" class="rmas-label">Producto sustituto (stock vendible) *</label>
                            <select id="aut_sku_sustituto" name="sku_sustituto" class="rmas-select" onchange="cargarSeriesModalAut()" required>
                                @foreach ($productosModalData as $skuKey => $pInfo)
                                    <option value="{{ $skuKey }}" @selected(old('sku_sustituto', $skuInicialModal) === $skuKey)>
                                        {{ $pInfo['nombre'] }} ({{ $skuKey }} · Disp: {{ $pInfo['stock_disponible'] }})
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="rmas-field">
                            <label for="aut_sn_select" class="rmas-label">S/N disponibles en almacén</label>
                            <select id="aut_sn_select" class="rmas-select rmas-mono" onchange="copiarSnModalAut(this.value)">
                                <option value="">Selecciona un S/N disponible...</option>
                            </select>
                        </div>

                        <div class="rmas-field">
                            <label for="aut_sn_sustituto" class="rmas-label">Número de serie (S/N) sustituto *</label>
                            <input
                                id="aut_sn_sustituto"
                                type="text"
                                name="numero_serie_sustituto"
                                value="{{ old('numero_serie_sustituto') }}"
                                class="rmas-input rmas-mono"
                                placeholder="S/N de la unidad sana a entregar..."
                                required
                            />
                        </div>

                        <div class="rmas-field">
                            <label for="aut_justificacion" class="rmas-label">Justificación de la solicitud *</label>
                            <textarea
                                id="aut_justificacion"
                                name="justificacion_solicitud"
                                class="rmas-textarea"
                                placeholder="Explica el motivo del reemplazo inmediato desde stock propio (mín. 10 caracteres)..."
                                required
                            >{{ old('justificacion_solicitud') }}</textarea>
                        </div>

                        <div style="display: flex; justify-content: flex-end; gap: 10px; border-top: 1px solid #EEF2F6; padding-top: 14px;">
                            <button type="button" class="rmas-btn-white" onclick="cerrarModalAutReemplazo()">Cancelar</button>
                            <button type="submit" class="rmas-btn-blue">Crear Solicitud AUT</button>
                        </div>
                    </form>
                @endif
            </div>
        </div>
    @endif

    {{-- ===================================================================== --}}
    {{-- MODAL: VISOR AMPLIADO DE EVIDENCIAS FOTOGRÁFICAS                      --}}
    {{-- ===================================================================== --}}
    <div id="modalVisorEvidenciaRma" class="modal-backdrop" onclick="if (event.target === this) cerrarVisorEvidenciaRma()">
        <div class="modal-card" style="max-width: 560px; display: flex; flex-direction: column; gap: 14px;">
            <div class="modal-header">
                <div>
                    <h2 class="modal-title" id="visorRmaTitulo">Evidencia fotográfica</h2>
                    <p class="cell-sub" id="visorRmaMeta">—</p>
                </div>
                <button type="button" class="modal-close" onclick="cerrarVisorEvidenciaRma()" aria-label="Cerrar">×</button>
            </div>
            <div style="background: #F8FAFC; border: 1px solid #E5E9EF; border-radius: 10px; padding: 10px; display: flex; justify-content: center; align-items: center;">
                <img id="visorRmaImg" src="" alt="Evidencia RMA" style="max-width: 100%; max-height: 65vh; border-radius: 8px; object-fit: contain;" />
            </div>
            <div style="display: flex; justify-content: flex-end;">
                <button type="button" class="rmas-btn-white" onclick="cerrarVisorEvidenciaRma()">Cerrar</button>
            </div>
        </div>
    </div>

    <script>
        (function () {
            const PRODUCTOS_AUT = {!! json_encode($productosModalData, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!};
            const REQUIERE_SERIE_RMA = {{ $requiereSerieProd ? 'true' : 'false' }};

            window.actualizarFormDictamen = function () {
                const form = document.getElementById('formDictamenRma');
                if (!form) return;

                const dictamen = form.querySelector('input[name="dictamen_proveedor"]:checked')?.value || 'Aceptado';
                const selRes = document.getElementById('tipo_resolucion_select');
                const resolucion = selRes ? selRes.value : 'Reemplazo';
                const condicion = form.querySelector('input[name="condicion_recibida"]:checked')?.value || 'apta';

                const bAcep = document.getElementById('bloqueResolucionAceptado');
                const bRech = document.getElementById('bloqueResolucionRechazado');
                const bSn = document.getElementById('bloqueSnReemplazo');
                const bCond = document.getElementById('bloqueCondicionUnidad');
                const lblCond = document.getElementById('lblCondicionUnidad');
                const bNc = document.getElementById('bloqueNotaCredito');
                const inpSn = document.getElementById('numero_serie_reemplazo');

                if (dictamen === 'Rechazado') {
                    if (bAcep) bAcep.style.display = 'none';
                    if (bRech) bRech.style.display = 'flex';
                    if (bSn) bSn.style.display = 'none';
                    if (bCond) bCond.style.display = 'none';
                    if (bNc) bNc.style.display = 'none';
                    if (inpSn) inpSn.required = false;
                    return;
                }

                if (bAcep) bAcep.style.display = 'flex';
                if (bRech) bRech.style.display = 'none';

                if (resolucion === 'Reemplazo') {
                    if (bSn) bSn.style.display = 'flex';
                    if (bCond) bCond.style.display = 'flex';
                    if (lblCond) lblCond.textContent = 'Condición física de la unidad recibida *';
                    if (bNc) bNc.style.display = 'none';
                    if (inpSn) inpSn.required = REQUIERE_SERIE_RMA && condicion === 'apta';
                } else if (resolucion === 'Reparación') {
                    if (bSn) bSn.style.display = 'none';
                    if (bCond) bCond.style.display = 'flex';
                    if (lblCond) lblCond.textContent = 'Condición física de la unidad reparada *';
                    if (bNc) bNc.style.display = 'none';
                    if (inpSn) inpSn.required = false;
                } else {
                    if (bSn) bSn.style.display = 'none';
                    if (bCond) bCond.style.display = 'none';
                    if (bNc) bNc.style.display = 'flex';
                    if (inpSn) inpSn.required = false;
                }
            };

            window.abrirModalAutReemplazo = function () {
                const modal = document.getElementById('modalSolicitarAutReemplazo');
                if (!modal) return;
                cargarSeriesModalAut();
                modal.classList.add('open');
            };

            window.cerrarModalAutReemplazo = function () {
                document.getElementById('modalSolicitarAutReemplazo')?.classList.remove('open');
            };

            window.cargarSeriesModalAut = function () {
                const sku = document.getElementById('aut_sku_sustituto')?.value;
                const sel = document.getElementById('aut_sn_select');
                if (!sel) return;

                const info = sku ? PRODUCTOS_AUT[sku] : null;
                const lista = (info && Array.isArray(info.series)) ? info.series : [];
                sel.innerHTML = '';

                if (lista.length > 0) {
                    const ph = document.createElement('option');
                    ph.value = '';
                    ph.textContent = 'Seleccionar S/N disponible (' + lista.length + ')...';
                    sel.appendChild(ph);
                    lista.forEach(function (sn) {
                        const opt = document.createElement('option');
                        opt.value = sn;
                        opt.textContent = sn;
                        sel.appendChild(opt);
                    });
                    sel.disabled = false;
                } else {
                    const emptyOpt = document.createElement('option');
                    emptyOpt.value = '';
                    emptyOpt.textContent = 'Sin unidades serializadas disponibles en almacén';
                    emptyOpt.disabled = true;
                    emptyOpt.selected = true;
                    sel.appendChild(emptyOpt);
                    sel.disabled = true;
                }
            };

            window.copiarSnModalAut = function (val) {
                const inp = document.getElementById('aut_sn_sustituto');
                if (inp && val) {
                    inp.value = val;
                }
            };

            window.abrirVisorEvidenciaRma = function (btn) {
                const modal = document.getElementById('modalVisorEvidenciaRma');
                const img = document.getElementById('visorRmaImg');
                const tit = document.getElementById('visorRmaTitulo');
                const meta = document.getElementById('visorRmaMeta');
                if (!modal || !img || !btn) return;
                img.src = btn.dataset.url || '';
                if (tit) tit.textContent = btn.dataset.titulo || 'Evidencia fotográfica';
                if (meta) meta.textContent = btn.dataset.meta || '';
                modal.classList.add('open');
            };

            window.cerrarVisorEvidenciaRma = function () {
                document.getElementById('modalVisorEvidenciaRma')?.classList.remove('open');
            };

            document.addEventListener('keydown', function (ev) {
                if (ev.key === 'Escape') {
                    cerrarModalAutReemplazo();
                    cerrarVisorEvidenciaRma();
                }
            });

            actualizarFormDictamen();

            @if ($errors->any() && old('_modal') === 'aut_reemplazo')
                abrirModalAutReemplazo();
            @endif
        })();
    </script>
@endsection
