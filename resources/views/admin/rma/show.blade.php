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

        $estadoEstilo = match ($rma->estado) {
            'En Cuarentena' => ['bg' => '#FEF2F2', 'border' => '#FECACA', 'color' => '#B91C1C', 'texto' => 'En Cuarentena'],
            'En Gestión con Proveedor' => ['bg' => '#FFF8EB', 'border' => '#FDE68A', 'color' => '#96651D', 'texto' => 'En Gestión con Proveedor'],
            'Resuelto' => ['bg' => '#ECFDF3', 'border' => '#BBF7D0', 'color' => '#157448', 'texto' => 'Resuelto · Lista para Entrega'],
            'Cerrado' => ['bg' => '#ECFDF3', 'border' => '#BBF7D0', 'color' => '#157448', 'texto' => 'Cerrado'],
            default => ['bg' => '#F1F5F9', 'border' => '#E2E8F0', 'color' => '#475569', 'texto' => $rma->estado],
        };

        $custodiaActual = match ($rma->estado) {
            'En Cuarentena' => ['texto' => 'Almacén de Cuarentena', 'color' => '#B91C1C'],
            'En Gestión con Proveedor' => ['texto' => 'Proveedor Mayorista', 'color' => '#96651D'],
            'Resuelto' => ['texto' => 'Mostrador · Listo para Entrega', 'color' => '#157448'],
            'Cerrado' => ['texto' => 'Entregado / Cerrado', 'color' => '#157448'],
            default => ['texto' => 'Almacén de Cuarentena', 'color' => '#B91C1C'],
        };

        $autReemplazoPendiente = $autorizaciones
            ->where('tipo_operacion', 'Reemplazo RMA')
            ->where('estado', 'Pendiente')
            ->first();

        $autReemplazoAprobada = $autorizaciones
            ->where('tipo_operacion', 'Reemplazo RMA')
            ->where('estado', 'Aprobada Pendiente')
            ->first();

        $entregaCumplida = $rma->entregasActas->isNotEmpty();
        $reembolsoCumplido = $rma->cobrosPagos->where('tipo_operacion', 'Reembolso')->isNotEmpty();
        $puedeCerrar = $rma->estado === 'Resuelto' && ($rma->origen === 'Stock Propio' || $entregaCumplida || $reembolsoCumplido);

        $estadoEntregaInfo = $entregaCumplida
            ? ['texto' => 'Entregada', 'bg' => '#ECFDF3', 'color' => '#157448']
            : ($reembolsoCumplido
                ? ['texto' => 'Reembolsada', 'bg' => '#ECFDF3', 'color' => '#157448']
                : ($rma->estado === 'Resuelto' || $autReemplazoAprobada
                    ? ['texto' => 'Lista para Entrega', 'bg' => '#EFF6FF', 'color' => '#1D4ED8']
                    : ['texto' => 'Pendiente', 'bg' => '#F1F5F9', 'color' => '#475569']));

        $resultadoActual = match ($rma->tipo_resolucion) {
            'Reemplazo' => 'reemplazo',
            'Reparación' => 'reparacion',
            'Nota de Crédito' => 'nota_credito',
            'Devolución sin solución favorable' => 'rechazado',
            default => 'pendiente',
        };

        $puedePrepararInicial = $autReemplazoAprobada !== null || $rma->estado === 'Resuelto';

        $tecnicoDiagnostico = $rma->reparacionOrigen?->tecnico?->nombre_completo ?? $rma->administrador?->nombre_completo ?? 'Equipo Técnico';
        $diagnosticoTexto = trim((string) ($rma->reparacionOrigen?->diagnostico ?: $rma->evaluacion_tecnica ?: ''));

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

        $showConfig = [
            'productos' => $productosModalData,
            'skuInicial' => $skuInicialModal,
            'tieneAutAprobada' => $autReemplazoAprobada !== null,
            'esResuelto' => $rma->estado === 'Resuelto',
            'esCerrado' => $rma->estado === 'Cerrado',
            'snActual' => $rma->numero_serie_reemplazo ?: $snVisible,
            'resolucionActualTexto' => $rma->tipo_resolucion ?: 'Pendiente de resolución',
            'abrirPdfUrl' => session('abrir_reporte_pdf', ''),
            'reabrirModal' => $errors->any() ? (string) old('_modal', '') : '',
        ];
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
            align-items: flex-start;
            gap: 16px;
            flex-wrap: wrap;
        }

        .rmas-eyebrow {
            font-size: 10.5px;
            font-weight: 700;
            letter-spacing: 1px;
            color: #2563EB;
            text-transform: uppercase;
            margin-bottom: 4px;
        }

        .rmas-title {
            font-size: 27px;
            font-weight: 700;
            color: #172333;
            letter-spacing: -0.02em;
            line-height: 1.2;
        }

        .rmas-subtitle {
            margin-top: 4px;
            font-size: 12.5px;
            color: #697586;
            line-height: 1.5;
        }

        .rmas-btn-back {
            padding: 11px 17px;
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
            transition: background-color 0.15s ease;
        }

        .rmas-btn-back:hover {
            background-color: #F8FAFC;
        }

        /* Tarjetas */
        .rmas-card {
            background-color: #FFFFFF;
            border: 1px solid #E5E9EF;
            border-radius: 12px;
            overflow: hidden;
        }

        .rmas-card-head {
            padding: 16px 24px;
            border-bottom: 1px solid #E5E9EF;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
            flex-wrap: wrap;
        }

        .rmas-card-body {
            padding: 20px 24px;
            display: flex;
            flex-direction: column;
            gap: 16px;
        }

        .rmas-exp-kicker {
            display: block;
            font-size: 10px;
            font-weight: 700;
            letter-spacing: 0.08em;
            color: #697586;
            text-transform: uppercase;
        }

        .rmas-exp-row {
            display: flex;
            align-items: center;
            gap: 10px;
            flex-wrap: wrap;
            margin-top: 2px;
        }

        .rmas-exp-code {
            font-size: 18px;
            font-weight: 700;
            color: #172333;
            font-family: var(--font-mono);
        }

        .rmas-pill {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 4px 10px;
            border-radius: 999px;
            font-size: 11.5px;
            font-weight: 600;
            border: 1px solid transparent;
            white-space: nowrap;
        }

        .rmas-updated {
            font-size: 12px;
            color: #697586;
        }

        /* Metadata Grid 4x2 */
        .rmas-meta-grid {
            padding: 16px 24px;
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 16px 24px;
        }

        .rmas-meta-cell {
            display: flex;
            flex-direction: column;
            gap: 4px;
        }

        .rmas-meta-k {
            font-size: 10px;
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
        }

        .rmas-mono {
            font-family: var(--font-mono);
        }

        /* Main 2 Columns */
        .rmas-body-grid {
            display: grid;
            grid-template-columns: 1.45fr 1fr;
            gap: 20px;
            align-items: start;
        }

        .rmas-col {
            display: flex;
            flex-direction: column;
            gap: 20px;
        }

        .rmas-section-title {
            font-size: 15px;
            font-weight: 600;
            color: #172333;
        }

        .rmas-grid-2 {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 14px 20px;
        }

        .rmas-box-subtle {
            background-color: #F8FAFC;
            border: 1px solid #E5E9EF;
            border-radius: 10px;
            padding: 14px 16px;
            display: flex;
            flex-direction: column;
            gap: 6px;
        }

        .rmas-blue-banner {
            background-color: #EFF6FF;
            border: 1px solid #DBEAFE;
            border-radius: 10px;
            padding: 13px 16px;
            color: #1E40AF;
            font-size: 12.5px;
            line-height: 1.5;
        }

        .rmas-evid-list {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(220px, 1fr));
            gap: 10px;
        }

        .rmas-evid-item {
            background-color: #F8FAFC;
            border: 1px solid #E5E9EF;
            border-radius: 8px;
            padding: 10px 12px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 10px;
        }

        .rmas-evid-name {
            font-size: 12px;
            font-weight: 600;
            color: #172333;
            word-break: break-all;
        }

        .rmas-evid-size {
            font-size: 11px;
            color: #697586;
            margin-top: 2px;
        }

        .rmas-evid-view {
            border: none;
            background: transparent;
            color: #2563EB;
            font-size: 12px;
            font-weight: 600;
            cursor: pointer;
            font-family: inherit;
            flex-shrink: 0;
        }

        .rmas-evid-view:hover {
            text-decoration: underline;
        }

        /* Inputs */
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

        .rmas-input,
        .rmas-select,
        .rmas-textarea {
            width: 100%;
            border: 1px solid #D1D5DB;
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
            border-color: #2563EB;
        }

        .rmas-btn-row {
            display: flex;
            justify-content: flex-end;
            align-items: center;
            gap: 10px;
            flex-wrap: wrap;
        }

        .rmas-btn-white {
            height: 40px;
            padding: 0 14px;
            border-radius: 8px;
            border: 1px solid #D1D5DB;
            background-color: #FFFFFF;
            color: #374151;
            font-size: 13px;
            font-weight: 600;
            font-family: inherit;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            cursor: pointer;
        }

        .rmas-btn-white:hover {
            background-color: #F8FAFC;
        }

        .rmas-btn-blue {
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
            justify-content: center;
            gap: 6px;
            cursor: pointer;
        }

        .rmas-btn-blue:hover {
            background-color: #1D4ED8;
        }

        .rmas-btn-full {
            width: 100%;
            height: 42px;
        }

        .rmas-btn-disabled {
            background-color: #E2E8F0;
            color: #64748B;
            cursor: not-allowed;
        }

        .rmas-btn-disabled:hover {
            background-color: #E2E8F0;
        }

        /* Timeline */
        .rmas-timeline {
            display: flex;
            flex-direction: column;
            gap: 14px;
        }

        .rmas-tl-item {
            display: flex;
            align-items: flex-start;
            gap: 12px;
        }

        .rmas-tl-dot {
            width: 26px;
            height: 26px;
            border-radius: 999px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 12px;
            font-weight: 700;
            flex-shrink: 0;
            margin-top: 1px;
        }

        .rmas-tl-dot.done {
            background-color: #EFF6FF;
            color: #2563EB;
        }

        .rmas-tl-dot.pending {
            background-color: #FFF8EB;
            color: #96651D;
        }

        .rmas-tl-title {
            font-size: 12.5px;
            font-weight: 600;
            color: #172333;
            line-height: 1.35;
        }

        .rmas-tl-detail {
            font-size: 11px;
            color: #697586;
            margin-top: 2px;
            line-height: 1.4;
        }

        .rmas-yellow-banner {
            background-color: #FFFBEB;
            border: 1px solid #FDE68A;
            border-radius: 8px;
            padding: 12px 15px;
            color: #92400E;
            font-size: 12px;
            line-height: 1.5;
        }

        .rmas-divider {
            height: 1px;
            background-color: #E5E9EF;
            border: none;
        }

        /* Modal Solicitar Reemplazo de Stock Propio (AUT · Garantía) */
        .aut-modal-backdrop {
            position: fixed;
            inset: 0;
            background-color: rgba(15, 23, 42, 0.52);
            display: none;
            align-items: center;
            justify-content: center;
            padding: 16px;
            z-index: 95;
        }

        .aut-modal-backdrop.open {
            display: flex;
        }

        .aut-modal-card {
            width: 100%;
            max-width: 540px;
            max-height: 92vh;
            overflow-y: auto;
            background-color: #FFFFFF;
            border: 1px solid #E5E9EF;
            border-radius: 16px;
            padding: 28px;
            box-shadow: 0 14px 36px rgba(23, 35, 51, 0.14);
            display: flex;
            flex-direction: column;
            gap: 16px;
        }

        .aut-head {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 12px;
        }

        .aut-title-row {
            display: flex;
            align-items: center;
            gap: 8px;
            flex-wrap: wrap;
        }

        .aut-title {
            font-size: 18px;
            font-weight: 700;
            color: #172333;
        }

        .aut-badge {
            padding: 3px 9px;
            border-radius: 999px;
            background-color: #FFF8EB;
            color: #96651D;
            font-size: 11px;
            font-weight: 600;
        }

        .aut-sub {
            font-size: 12.5px;
            color: #697586;
            margin-top: 4px;
            line-height: 1.45;
        }

        .aut-close {
            width: 32px;
            height: 32px;
            border-radius: 8px;
            border: none;
            background: transparent;
            color: #697586;
            font-size: 22px;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }

        .aut-close:hover {
            background-color: #F1F5F9;
            color: #172333;
        }

        .aut-summary-card {
            background-color: #F8FAFC;
            border: 1px solid #E5E9EF;
            border-radius: 10px;
            padding: 14px 17px;
            display: grid;
            grid-template-columns: 1.1fr 1fr;
            gap: 14px;
        }

        .aut-prod-box {
            background-color: #F8FAFC;
            border: 1px solid #E5E9EF;
            border-radius: 10px;
            padding: 12px 14px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 10px;
        }

        .aut-sn-row {
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .aut-sn-pill {
            padding: 6px 10px;
            border-radius: 999px;
            background-color: #ECFDF3;
            color: #157448;
            font-size: 11.5px;
            font-weight: 600;
            white-space: nowrap;
            flex-shrink: 0;
        }

        .aut-sn-pill.warn {
            background-color: #FFF8EB;
            color: #96651D;
        }

        .aut-footer {
            display: flex;
            justify-content: flex-end;
            align-items: center;
            gap: 10px;
            padding-top: 4px;
        }

        .aut-btn-cancel {
            height: 40px;
            padding: 0 16px;
            border-radius: 8px;
            border: none;
            background-color: #F1F5F9;
            color: #374151;
            font-size: 13px;
            font-weight: 600;
            font-family: inherit;
            cursor: pointer;
        }

        .aut-btn-cancel:hover {
            background-color: #E2E8F0;
        }

        /* Estilos Modales Envío, Respuesta y Entrega */
        .rma-readonly-input {
            background-color: #F8FAFC;
            color: #475569;
            cursor: default;
        }

        .rma-envio-strip {
            background-color: #F8FAFC;
            border: 1px solid #E5E9EF;
            border-radius: 10px;
            padding: 12px 15px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 10px;
            flex-wrap: wrap;
        }

        .rma-dict-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 10px;
        }

        .rma-dict-card {
            border: 1.5px solid #E5E9EF;
            border-radius: 10px;
            padding: 11px 14px;
            background-color: #FFFFFF;
            color: #475569;
            font-size: 13px;
            font-weight: 500;
            display: flex;
            align-items: center;
            gap: 9px;
            cursor: pointer;
            transition: background-color 0.15s ease, border-color 0.15s ease, color 0.15s ease;
        }

        .rma-dict-card input[type="radio"] {
            display: none;
        }

        .rma-dict-card.active-ok {
            background-color: #ECFDF3;
            border-color: #16A34A;
            color: #166534;
            font-weight: 600;
        }

        .rma-dict-card.active-err {
            background-color: #FEF2F2;
            border-color: #DC2626;
            color: #B91C1C;
            font-weight: 600;
        }

        .rma-cond-select.ok {
            background-color: #ECFDF3;
            border-color: #86EFAC;
            color: #166534;
            font-weight: 600;
        }

        .rma-cond-select.warn {
            background-color: #FFF8EB;
            border-color: #FDE68A;
            color: #96651D;
            font-weight: 600;
        }

        .rma-blue-note {
            background-color: #EFF6FF;
            border: 1px solid #DBEAFE;
            border-radius: 8px;
            padding: 11px 15px;
            color: #1E40AF;
            font-size: 11.5px;
            line-height: 1.5;
        }

        @media (max-width: 1040px) {
            .rmas-meta-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
            .rmas-body-grid {
                grid-template-columns: 1fr;
            }
        }

        @media (max-width: 640px) {
            .rmas-meta-grid,
            .rmas-grid-2,
            .aut-summary-card {
                grid-template-columns: 1fr;
            }
            .aut-modal-card {
                padding: 20px;
            }
        }
    </style>

    <div class="rmas-page">
        <!-- Encabezado -->
        <header class="rmas-header">
            <div>
                <div class="rmas-eyebrow">SERVICIO POSVENTA · GARANTÍAS</div>
                <h1 class="rmas-title">Detalle y Seguimiento de Garantía RMA</h1>
                <p class="rmas-subtitle">
                    Administra la cuarentena, reclamación al proveedor y resolución de la unidad defectuosa.
                </p>
            </div>
            <a href="{{ route('admin.rma') }}" class="rmas-btn-back">
                <span>← Volver a RMA</span>
            </a>
        </header>

        <!-- Tarjeta Resumen Superior -->
        <section class="rmas-card">
            <div class="rmas-card-head">
                <div>
                    <span class="rmas-exp-kicker">EXPEDIENTE DE GARANTÍA</span>
                    <div class="rmas-exp-row">
                        <span class="rmas-exp-code">{{ $rma->codigo_rma }}</span>
                        <span
                            class="rmas-pill"
                            style="background-color: {{ $estadoEstilo['bg'] }}; border-color: {{ $estadoEstilo['border'] }}; color: {{ $estadoEstilo['color'] }};"
                        >
                            ● {{ $estadoEstilo['texto'] }}
                        </span>
                    </div>
                </div>
                <span class="rmas-updated">
                    Última actualización · {{ $formatearFecha($rma->updated_at ?? $rma->created_at) }}
                </span>
            </div>

            <div class="rmas-meta-grid">
                <div class="rmas-meta-cell">
                    <span class="rmas-meta-k">Cliente Origen</span>
                    <span class="rmas-meta-v">{{ $rma->cliente?->nombre_razon_social ?? 'Stock Propio InfoMeta' }}</span>
                </div>
                <div class="rmas-meta-cell">
                    <span class="rmas-meta-k">Orden de Venta Original</span>
                    <span class="rmas-meta-v rmas-mono" style="color: #2563EB;">
                        {{ $rma->codigo_ord_origen ?? $rma->codigo_rep_origen ?? 'Almacén InfoMeta' }}
                    </span>
                </div>
                <div class="rmas-meta-cell">
                    <span class="rmas-meta-k">Producto</span>
                    <span class="rmas-meta-v">{{ $rma->producto?->nombre ?? $rma->sku }}</span>
                </div>
                <div class="rmas-meta-cell">
                    <span class="rmas-meta-k">Número de Serie (S/N)</span>
                    <span class="rmas-meta-v rmas-mono">{{ $snVisible }}</span>
                </div>

                <div class="rmas-meta-cell">
                    <span class="rmas-meta-k">Código SKU</span>
                    <span class="rmas-meta-v rmas-mono">{{ $rma->sku }}</span>
                </div>
                <div class="rmas-meta-cell">
                    <span class="rmas-meta-k">Proveedor de Origen</span>
                    <span class="rmas-meta-v">{{ $rma->proveedor?->razon_social ?? 'Sin proveedor asignado' }}</span>
                </div>
                <div class="rmas-meta-cell">
                    <span class="rmas-meta-k">Fecha de Recepción</span>
                    <span class="rmas-meta-v">{{ $formatearFecha($rma->created_at) }}</span>
                </div>
                <div class="rmas-meta-cell">
                    <span class="rmas-meta-k">Custodia Actual</span>
                    <span class="rmas-meta-v" style="color: {{ $custodiaActual['color'] }};">
                        {{ $custodiaActual['texto'] }}
                    </span>
                </div>
            </div>
        </section>

        <!-- Cuerpo en 2 Columnas -->
        <div class="rmas-body-grid">
            <!-- COLUMNA IZQUIERDA -->
            <div class="rmas-col">
                <!-- Tarjeta 1: Producto y falla reportada -->
                <section class="rmas-card">
                    <div class="rmas-card-head">
                        <h2 class="rmas-section-title">Producto y falla reportada</h2>
                        <span class="rmas-pill" style="background-color: #FEF2F2; color: #B91C1C; border-color: #FECACA;">
                            Unidad no vendible
                        </span>
                    </div>

                    <div class="rmas-card-body">
                        <div class="rmas-grid-2">
                            <div class="rmas-meta-cell">
                                <span class="rmas-meta-k">Origen de Unidad</span>
                                <span class="rmas-meta-v">{{ $rma->origen }}</span>
                            </div>
                            <div class="rmas-meta-cell">
                                <span class="rmas-meta-k">Estado de Inventario</span>
                                <span class="rmas-meta-v">Aislada en Cuarentena (sin alterar stock vendible)</span>
                            </div>
                        </div>

                        <div class="rmas-box-subtle">
                            <span class="rmas-meta-k">Descripción de la falla y condición física</span>
                            <p style="font-size: 13px; color: #334155; line-height: 1.55;">
                                {{ $rma->descripcion_falla }}
                            </p>
                        </div>

                        @if ($diagnosticoTexto !== '')
                            <div class="rmas-blue-banner">
                                <strong>Evaluación técnica ({{ $tecnicoDiagnostico }} · {{ $formatearFecha($rma->updated_at ?? $rma->created_at) }}):</strong>
                                {{ $diagnosticoTexto }}
                            </div>
                        @endif

                        <div class="rmas-field">
                            <span class="rmas-meta-k">
                                Evidencias adjuntas ({{ $evidencias->count() }} {{ $evidencias->count() === 1 ? 'archivo verificado' : 'archivos verificados' }})
                            </span>

                            @if ($evidencias->isNotEmpty())
                                <div class="rmas-evid-list">
                                    @foreach ($evidencias as $ev)
                                        @php
                                            $evPayload = [
                                                'url' => asset('storage/' . $ev->ruta_archivo_webp),
                                                'nombre' => basename($ev->ruta_archivo_webp),
                                                'peso' => $ev->peso_kb . ' KB',
                                            ];
                                        @endphp
                                        <div class="rmas-evid-item">
                                            <div>
                                                <div class="rmas-evid-name">{{ basename($ev->ruta_archivo_webp) }}</div>
                                                <div class="rmas-evid-size">{{ $ev->peso_kb }} KB · {{ $ev->tipo_foto }}</div>
                                            </div>
                                            <button
                                                type="button"
                                                class="rmas-evid-view"
                                                data-payload="{{ json_encode($evPayload, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) }}"
                                                onclick="abrirFotoEvidencia(JSON.parse(this.dataset.payload))"
                                            >
                                                Ver
                                            </button>
                                        </div>
                                    @endforeach
                                </div>
                            @else
                                <div style="font-size: 12px; color: #697586; padding: 10px 12px; background: #F8FAFC; border: 1px dashed #CBD5E1; border-radius: 8px;">
                                    No se adjuntaron fotografías al registrar este expediente.
                                </div>
                            @endif
                        </div>
                    </div>
                </section>

                <!-- Tarjeta 2: Seguimiento con el proveedor -->
                <section class="rmas-card">
                    <div class="rmas-card-head">
                        <h2 class="rmas-section-title">Seguimiento con el proveedor</h2>
                        <span
                            class="rmas-pill"
                            style="background-color: {{ $estadoEstilo['bg'] }}; border-color: {{ $estadoEstilo['border'] }}; color: {{ $estadoEstilo['color'] }};"
                        >
                            ● {{ $estadoEstilo['texto'] }}
                        </span>
                    </div>

                    <form method="POST" action="{{ route('admin.rma.seguimiento', $rma->codigo_rma) }}" class="rmas-card-body">
                        @csrf
                        @method('PATCH')

                        <div class="rmas-grid-2">
                            <div class="rmas-meta-cell">
                                <span class="rmas-meta-k">Proveedor</span>
                                <span class="rmas-meta-v">{{ $rma->proveedor?->razon_social ?? 'Sin asignar' }}</span>
                            </div>
                            <div class="rmas-meta-cell">
                                <span class="rmas-meta-k">Referencia de Reclamación</span>
                                @if ($rma->estado === 'En Cuarentena')
                                    <input
                                        type="text"
                                        name="referencia_reclamo"
                                        value="{{ old('referencia_reclamo', $rma->referencia_reclamo) }}"
                                        class="rmas-input rmas-mono"
                                        style="height: 34px; font-size: 12px;"
                                        placeholder="Ej. RMA-PROV-2026-084"
                                    />
                                @else
                                    <span class="rmas-meta-v rmas-mono">{{ $rma->referencia_reclamo ?: 'Pendiente de guía' }}</span>
                                @endif
                            </div>
                            <div class="rmas-meta-cell">
                                <span class="rmas-meta-k">Fecha de Envío</span>
                                <span class="rmas-meta-v">
                                    {{ $rma->referencia_reclamo ? $formatearFecha($rma->updated_at) : 'Pendiente de despacho' }}
                                </span>
                            </div>
                            <div class="rmas-meta-cell">
                                <span class="rmas-meta-k">Responsable</span>
                                <span class="rmas-meta-v">{{ $rma->administrador?->nombre_completo ?? auth()->user()->nombre_completo }}</span>
                            </div>
                        </div>

                        <div class="rmas-field">
                            <label for="rma_notas_seg" class="rmas-label">Notas de seguimiento</label>
                            <textarea
                                id="rma_notas_seg"
                                name="evaluacion_tecnica"
                                class="rmas-textarea"
                                placeholder="Registra llamadas, número de guía, tiempos estimados de respuesta del proveedor..."
                            >{{ old('evaluacion_tecnica', $rma->evaluacion_tecnica) }}</textarea>
                        </div>

                        <div class="rmas-btn-row">
                            <a
                                href="{{ route('admin.rma.reporte-pdf', $rma->codigo_rma) }}"
                                target="_blank"
                                rel="noopener"
                                class="rmas-btn-white"
                            >
                                Ver reporte de reclamo (PDF)
                            </a>

                            @if ($rma->estado === 'En Cuarentena')
                                <button type="submit" class="rmas-btn-white">
                                    Guardar notas
                                </button>
                                <button
                                    type="button"
                                    class="rmas-btn-blue"
                                    onclick="abrirModalEnvioProveedor()"
                                >
                                    Registrar Envío a Proveedor
                                </button>
                            @elseif ($rma->estado === 'En Gestión con Proveedor')
                                <button type="submit" class="rmas-btn-white">
                                    Guardar notas
                                </button>
                                <button
                                    type="button"
                                    id="btn-respuesta-proveedor"
                                    class="rmas-btn-blue"
                                    onclick="abrirModalRespuestaProveedor()"
                                >
                                    Registrar respuesta del proveedor
                                </button>
                            @else
                                <button type="submit" id="btn-respuesta-proveedor" class="rmas-btn-blue">
                                    Guardar notas
                                </button>
                            @endif
                        </div>
                    </form>
                </section>
            </div>

            <!-- COLUMNA DERECHA -->
            <div class="rmas-col">
                <!-- Tarjeta 3: Historial del expediente -->
                <section class="rmas-card">
                    <div class="rmas-card-head">
                        <h2 class="rmas-section-title">Historial del expediente</h2>
                        <span class="rmas-pill" style="background-color: #F1F5F9; color: #475569;">
                            {{ count($timeline) }} {{ count($timeline) === 1 ? 'evento' : 'eventos' }}
                        </span>
                    </div>

                    <div class="rmas-card-body">
                        <div class="rmas-timeline">
                            @foreach ($timeline as $ev)
                                <div class="rmas-tl-item">
                                    <span class="rmas-tl-dot {{ $ev['completado'] ? 'done' : 'pending' }}" aria-hidden="true">
                                        {{ $ev['completado'] ? '✓' : '◷' }}
                                    </span>
                                    <div>
                                        <div class="rmas-tl-title">{{ $ev['titulo'] }}</div>
                                        <div class="rmas-tl-detail">{{ $ev['detalle'] }}</div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </section>

                <!-- Tarjeta 4: Resolución y entrega -->
                <section class="rmas-card">
                    <div class="rmas-card-head">
                        <h2 class="rmas-section-title">Resolución y entrega</h2>
                    </div>

                    <form method="POST" action="{{ route('admin.rma.preparar-entrega', $rma->codigo_rma) }}" class="rmas-card-body">
                        @csrf

                        <div class="rmas-field">
                            <label for="selResultadoProveedor" class="rmas-label">Resultado del proveedor</label>
                            <select
                                id="selResultadoProveedor"
                                name="resultado_proveedor"
                                class="rmas-select"
                                onchange="actualizarBotonPrepararEntrega()"
                                @disabled($rma->estado === 'Cerrado')
                            >
                                <option value="pendiente" @selected($resultadoActual === 'pendiente')>Pendiente de resolución</option>
                                <option value="reemplazo" @selected($resultadoActual === 'reemplazo')>Reemplazo por proveedor</option>
                                <option value="reparacion" @selected($resultadoActual === 'reparacion')>Reparación por proveedor</option>
                                <option value="nota_credito" @selected($resultadoActual === 'nota_credito')>Nota de crédito / Reembolso</option>
                                <option value="rechazado" @selected($resultadoActual === 'rechazado')>Rechazado por proveedor</option>
                            </select>
                        </div>

                        <div class="rmas-field">
                            <label for="txtDetalleResolucion" class="rmas-label">Detalle de la resolución</label>
                            <textarea
                                id="txtDetalleResolucion"
                                name="detalle_resolucion"
                                class="rmas-textarea"
                                style="min-height: 76px;"
                                placeholder="Registra el acuerdo, número de serie sustituto o condiciones de entrega al cliente..."
                                @readonly($rma->estado === 'Cerrado')
                            >{{ $rma->evaluacion_tecnica }}</textarea>
                        </div>

                        <div class="rmas-yellow-banner">
                            <strong>Reemplazo desde inventario propio:</strong> Requiere autorización administrativa previa (AUT) y registro del S/N sustituto sin generar nueva venta.
                        </div>

                        @if ($autReemplazoPendiente)
                            <div style="padding: 10px 12px; border-radius: 8px; background: #FFF8EB; border: 1px solid #FDE68A; font-size: 12px; color: #96651D;">
                                Solicitud <strong class="rmas-mono">{{ $autReemplazoPendiente->codigo_aut }}</strong> pendiente de aprobación en <a href="{{ route('admin.autorizaciones') }}" style="color: #2563EB; font-weight: 600;">Autorizaciones</a>.
                            </div>
                        @elseif ($autReemplazoAprobada)
                            <div style="padding: 10px 12px; border-radius: 8px; background: #ECFDF3; border: 1px solid #BBF7D0; font-size: 12px; color: #157448;">
                                Autorización <strong class="rmas-mono">{{ $autReemplazoAprobada->codigo_aut }}</strong> aprobada. Pulsa <strong>Preparar entrega para Asesor</strong> para confirmar el reemplazo con stock propio.
                            </div>
                        @endif

                        <hr class="rmas-divider" />

                        <div class="rmas-grid-2">
                            <div class="rmas-meta-cell">
                                <span class="rmas-meta-k">Estado de Entrega</span>
                                <div>
                                    <span
                                        class="rmas-pill"
                                        style="background-color: {{ $estadoEntregaInfo['bg'] }}; color: {{ $estadoEntregaInfo['color'] }};"
                                    >
                                        {{ $estadoEntregaInfo['texto'] }}
                                    </span>
                                </div>
                            </div>
                            <div class="rmas-meta-cell">
                                <span class="rmas-meta-k">Responsable de Entrega</span>
                                <span class="rmas-meta-v">Asesor de Ventas (Entregas)</span>
                            </div>
                        </div>

                        <div style="display: flex; flex-direction: column; gap: 8px;">
                            @if ($rma->estado !== 'Cerrado')
                                <button
                                    type="button"
                                    class="rmas-btn-white rmas-btn-full"
                                    onclick="abrirModalReemplazoAut()"
                                >
                                    Solicitar reemplazo de stock (AUT)
                                </button>

                                <button
                                    type="button"
                                    id="btnPrepararEntrega"
                                    class="rmas-btn-blue rmas-btn-full {{ $puedePrepararInicial ? '' : 'rmas-btn-disabled' }}"
                                    onclick="abrirModalConfirmarEntrega()"
                                    @disabled(! $puedePrepararInicial)
                                >
                                    Preparar entrega para Asesor
                                </button>
                            @endif
                        </div>

                        <p style="font-size: 11px; color: #697586; line-height: 1.45;">
                            El expediente RMA solo puede pasar a Cerrado una vez confirmada la entrega física al cliente o el reembolso en Caja.
                        </p>
                    </form>

                    @if ($puedeCerrar)
                        <form method="POST" action="{{ route('admin.rma.cerrar', $rma->codigo_rma) }}" style="padding: 0 24px 20px;">
                            @csrf
                            <button type="submit" class="rmas-btn-blue rmas-btn-full" style="background-color: #157448;">
                                Confirmar cierre definitivo del expediente RMA
                            </button>
                        </form>
                    @endif
                </section>
            </div>
        </div>
    </div>

    <!-- MODAL 1: Solicitar Reemplazo de Stock Propio (AUT · Garantía) -->
    <div
        id="modalReemplazoAut"
        class="aut-modal-backdrop"
        data-config="{{ json_encode($showConfig, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) }}"
        onclick="if (event.target === this) cerrarModalReemplazoAut()"
    >
        <div class="aut-modal-card" role="dialog" aria-modal="true" aria-labelledby="autModalTitle">
            <div class="aut-head">
                <div>
                    <div class="aut-title-row">
                        <h2 id="autModalTitle" class="aut-title">Solicitar Reemplazo de Stock Propio</h2>
                        <span class="aut-badge">AUT · Garantía</span>
                    </div>
                    <p class="aut-sub">
                        Retiro excepcional de inventario vendible para cumplir la garantía {{ $rma->codigo_rma }}.
                    </p>
                </div>
                <button type="button" class="aut-close" onclick="cerrarModalReemplazoAut()" aria-label="Cerrar ventana">×</button>
            </div>

            <!-- Tarjeta resumen -->
            <div class="aut-summary-card">
                <div>
                    <span class="rmas-meta-k">Expediente y Venta Original</span>
                    <div class="rmas-meta-v rmas-mono" style="margin-top: 3px; font-size: 12.5px;">
                        {{ $rma->codigo_rma }} · {{ $rma->codigo_ord_origen ?? $rma->codigo_rep_origen ?? 'Almacén' }}
                    </div>
                    <div style="font-size: 11.5px; color: #697586; margin-top: 2px;">
                        Cliente: {{ $rma->cliente?->nombre_razon_social ?? 'Stock Propio InfoMeta' }}
                    </div>
                </div>
                <div>
                    <span class="rmas-meta-k">Unidad Defectuosa (S/N Anterior)</span>
                    <div class="rmas-meta-v rmas-mono" style="margin-top: 3px; font-size: 12.5px; color: #B91C1C;">
                        {{ $snVisible }}
                    </div>
                    <div style="font-size: 11.5px; color: #697586; margin-top: 2px;">En Cuarentena</div>
                </div>
            </div>

            <form method="POST" action="{{ route('admin.rma.solicitar-reemplazo', $rma->codigo_rma) }}" style="display: flex; flex-direction: column; gap: 14px;">
                @csrf
                <input type="hidden" name="_modal" value="solicitar_reemplazo" />

                <!-- Unidad propuesta del inventario vendible -->
                <div class="rmas-field">
                    <div style="display: flex; justify-content: space-between; align-items: center; gap: 8px;">
                        <label for="aut_sku_sustituto" class="rmas-label">
                            Unidad propuesta del inventario vendible <span style="color: #DC2626;">*</span>
                        </label>
                        <span id="autDispBadge" class="rmas-pill" style="background-color: #ECFDF3; color: #157448; font-size: 11px;">
                            0 disponibles
                        </span>
                    </div>

                    <div id="autProdCard" class="aut-prod-box">
                        <div>
                            <div id="autProdNombre" style="font-size: 13px; font-weight: 600; color: #172333;"></div>
                            <div id="autProdMeta" style="font-size: 11.5px; color: #697586; margin-top: 2px;"></div>
                        </div>
                        <button type="button" class="rmas-btn-white" style="height: 30px; padding: 0 10px; font-size: 12px;" onclick="mostrarSelectProductoAut()">
                            Cambiar
                        </button>
                    </div>

                    <select
                        id="aut_sku_sustituto"
                        name="sku_sustituto"
                        class="rmas-select"
                        style="display: none;"
                        onchange="actualizarProductoSustitutoAut(true)"
                        required
                    >
                        @forelse ($productosDisponibles as $prodDisp)
                            <option value="{{ $prodDisp->sku }}" @selected($prodDisp->sku === $skuInicialModal)>
                                {{ $prodDisp->sku }} — {{ $prodDisp->nombre }} ({{ $prodDisp->stock_disponible }} disp.)
                            </option>
                        @empty
                            <option value="">Sin productos con stock disponible</option>
                        @endforelse
                    </select>
                </div>

                <!-- Número de Serie (S/N) de la unidad sustituta -->
                <div class="rmas-field">
                    <label for="aut_sn_sustituto" class="rmas-label">
                        Número de Serie (S/N) de la unidad sustituta <span style="color: #DC2626;">*</span>
                    </label>
                    <div class="aut-sn-row">
                        <input
                            id="aut_sn_sustituto"
                            type="text"
                            name="numero_serie_sustituto"
                            value="{{ old('numero_serie_sustituto') }}"
                            list="dlSeriesAut"
                            class="rmas-input rmas-mono"
                            placeholder="Ingresa o selecciona un S/N disponible..."
                            oninput="verificarSnSustituto()"
                            required
                        />
                        <span id="autSnStatusPill" class="aut-sn-pill">✓ En stock</span>
                    </div>
                    <datalist id="dlSeriesAut"></datalist>
                </div>

                <!-- Justificación del reemplazo inmediato -->
                <div class="rmas-field">
                    <label for="aut_justificacion" class="rmas-label">
                        Justificación del reemplazo inmediato <span style="color: #DC2626;">*</span>
                    </label>
                    <textarea
                        id="aut_justificacion"
                        name="justificacion_solicitud"
                        class="rmas-textarea"
                        style="min-height: 76px;"
                        minlength="10"
                        maxlength="1000"
                        placeholder="Ej. Reposición inmediata en garantía para evitar paralización del equipo del cliente mientras el proveedor procesa el reclamo..."
                        required
                    >{{ old('justificacion_solicitud') }}</textarea>
                </div>

                <!-- Banner amarillo -->
                <div class="rmas-yellow-banner">
                    <strong>Control excepcional:</strong> Esta solicitud generará una autorización única (AUT). Su aprobación descuenta 1 unidad por reemplazo en garantía sin generar nueva venta ni cobro en Caja.
                </div>

                <!-- Footer -->
                <div class="aut-footer">
                    <button type="button" class="aut-btn-cancel" onclick="cerrarModalReemplazoAut()">Cancelar</button>
                    <button type="submit" class="rmas-btn-blue" @disabled($productosDisponibles->isEmpty())>
                        Generar Solicitud de Autorización
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- MODAL: Registrar Envío a Proveedor -->
    <div
        id="modalEnvioProveedor"
        class="aut-modal-backdrop"
        onclick="if (event.target === this) cerrarModalEnvioProveedor()"
    >
        <div class="aut-modal-card" style="max-width: 530px;" role="dialog" aria-modal="true" aria-labelledby="envioProvTitle">
            <div class="aut-head">
                <div>
                    <div class="aut-title-row">
                        <h2 id="envioProvTitle" class="aut-title">Registrar Envío a Proveedor</h2>
                        <span class="aut-badge" style="background-color: #FEF2F2; color: #B91C1C;">{{ $rma->codigo_rma }}</span>
                    </div>
                    <p class="aut-sub">Formaliza el reclamo de garantía y actualiza el expediente a gestión externa.</p>
                </div>
                <button type="button" class="aut-close" onclick="cerrarModalEnvioProveedor()" aria-label="Cerrar ventana">×</button>
            </div>

            <!-- Tarjeta resumen -->
            <div class="aut-summary-card">
                <div>
                    <span class="rmas-meta-k">Producto en Cuarentena</span>
                    <div class="rmas-meta-v" style="margin-top: 3px; font-size: 12.5px;">{{ $rma->producto?->nombre ?? $rma->sku }}</div>
                    <div class="rmas-mono" style="font-size: 11px; color: #697586; margin-top: 2px;">
                        {{ $rma->sku }} · S/N: {{ $snVisible }}
                    </div>
                </div>
                <div>
                    <span class="rmas-meta-k">Cliente / Orden</span>
                    <div class="rmas-meta-v" style="margin-top: 3px; font-size: 12.5px;">
                        {{ $rma->cliente?->nombre_razon_social ?? 'Stock Propio InfoMeta' }}
                    </div>
                    <div class="rmas-mono" style="font-size: 11px; color: #2563EB; margin-top: 2px;">
                        {{ $rma->codigo_ord_origen ?? $rma->codigo_rep_origen ?? 'Almacén InfoMeta' }}
                    </div>
                </div>
            </div>

            <form method="POST" action="{{ route('admin.rma.enviar-proveedor', $rma->codigo_rma) }}" style="display: flex; flex-direction: column; gap: 14px;">
                @csrf
                <input type="hidden" name="_modal" value="enviar_proveedor" />

                <div class="rmas-grid-2" style="gap: 14px;">
                    <div class="rmas-field">
                        <label for="envio_id_proveedor" class="rmas-label">
                            Proveedor de origen <span style="color: #DC2626;">*</span>
                        </label>
                        <select id="envio_id_proveedor" name="id_proveedor" class="rmas-select" required>
                            @foreach ($proveedores as $prov)
                                <option value="{{ $prov->id_proveedor }}" @selected((int) old('id_proveedor', $rma->id_proveedor) === (int) $prov->id_proveedor)>
                                    {{ $prov->razon_social }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="rmas-field">
                        <label for="envio_referencia" class="rmas-label">
                            Referencia / Ticket RMA <span style="color: #DC2626;">*</span>
                        </label>
                        <input
                            id="envio_referencia"
                            type="text"
                            name="referencia_reclamo"
                            value="{{ old('referencia_reclamo', $rma->referencia_reclamo) }}"
                            class="rmas-input rmas-mono"
                            placeholder="Ej. LG-RMA-2026-030"
                            required
                        />
                    </div>
                </div>

                <div class="rmas-grid-2" style="gap: 14px;">
                    <div class="rmas-field">
                        <label for="envio_fecha" class="rmas-label">Fecha de envío</label>
                        <input
                            id="envio_fecha"
                            type="text"
                            value="{{ $formatearFecha(now()) }} BOT"
                            class="rmas-input rma-readonly-input"
                            readonly
                        />
                    </div>
                    <div class="rmas-field">
                        <label for="envio_responsable" class="rmas-label">Responsable</label>
                        <input
                            id="envio_responsable"
                            type="text"
                            value="{{ auth()->user()->nombre_completo }}"
                            class="rmas-input rma-readonly-input"
                            readonly
                        />
                    </div>
                </div>

                <div class="rmas-field">
                    <label for="envio_observaciones" class="rmas-label">Observaciones y documentos adjuntos</label>
                    <textarea
                        id="envio_observaciones"
                        name="observaciones_envio"
                        class="rmas-textarea"
                        style="min-height: 76px;"
                        placeholder="Ej. Se adjunta copia de factura de compra, guía de courier y accesorios originales..."
                    >{{ old('observaciones_envio') }}</textarea>
                </div>

                <div class="rma-envio-strip">
                    <label style="display: flex; align-items: center; gap: 8px; font-size: 12.5px; color: #172333; font-weight: 500; cursor: pointer;">
                        <input type="checkbox" name="generar_reporte_pdf" value="1" checked style="accent-color: #2563EB; width: 15px; height: 15px;" />
                        <span>Generar reporte de reclamo (PDF)</span>
                    </label>
                    <span class="aut-badge" style="background-color: #FFF8EB; color: #96651D;">→ En Gestión con Proveedor</span>
                </div>

                <div class="aut-footer">
                    <button type="button" class="aut-btn-cancel" onclick="cerrarModalEnvioProveedor()">Cancelar</button>
                    <button type="submit" class="rmas-btn-blue">Confirmar Envío a Proveedor</button>
                </div>
            </form>
        </div>
    </div>

    <!-- MODAL: Registrar Respuesta del Proveedor -->
    <div
        id="modalRespuestaProveedor"
        class="aut-modal-backdrop"
        onclick="if (event.target === this) cerrarModalRespuestaProveedor()"
    >
        <div class="aut-modal-card" style="max-width: 560px;" role="dialog" aria-modal="true" aria-labelledby="respProvTitle">
            <div class="aut-head">
                <div>
                    <div class="aut-title-row">
                        <h2 id="respProvTitle" class="aut-title">Registrar Respuesta del Proveedor</h2>
                        <span class="aut-badge" style="background-color: #EFF6FF; color: #1D4ED8;">{{ $rma->codigo_rma }}</span>
                    </div>
                    <p class="aut-sub">Documenta el dictamen del proveedor y verifica la unidad recibida.</p>
                </div>
                <button type="button" class="aut-close" onclick="cerrarModalRespuestaProveedor()" aria-label="Cerrar ventana">×</button>
            </div>

            <!-- Tarjeta resumen -->
            <div class="aut-summary-card">
                <div>
                    <span class="rmas-meta-k">Producto y S/N Defectuoso</span>
                    <div class="rmas-meta-v" style="margin-top: 3px; font-size: 12.5px;">{{ $rma->producto?->nombre ?? $rma->sku }}</div>
                    <div class="rmas-mono" style="font-size: 11px; color: #697586; margin-top: 2px;">
                        {{ $rma->sku }} · S/N: {{ $snVisible }}
                    </div>
                </div>
                <div>
                    <span class="rmas-meta-k">Proveedor / Ref.</span>
                    <div class="rmas-meta-v" style="margin-top: 3px; font-size: 12.5px;">{{ $rma->proveedor?->razon_social ?? 'Proveedor' }}</div>
                    <div class="rmas-mono" style="font-size: 11px; color: #1D4ED8; margin-top: 2px;">
                        {{ $rma->referencia_reclamo ?: 'Sin referencia' }}
                    </div>
                </div>
            </div>

            <form method="POST" action="{{ route('admin.rma.registrar-respuesta', $rma->codigo_rma) }}" style="display: flex; flex-direction: column; gap: 14px;">
                @csrf
                <input type="hidden" name="_modal" value="registrar_respuesta" />

                <!-- Dictamen del proveedor (2 tarjetas radio) -->
                <div class="rmas-field">
                    <span class="rmas-label">Dictamen del proveedor <span style="color: #DC2626;">*</span></span>
                    <div class="rma-dict-grid">
                        <label id="cardDictAceptado" class="rma-dict-card active-ok">
                            <input
                                type="radio"
                                name="dictamen_proveedor"
                                value="Aceptado"
                                @checked(old('dictamen_proveedor', 'Aceptado') === 'Aceptado')
                                onchange="actualizarFormularioRespuesta()"
                            />
                            <span style="font-size: 14px;">✓</span>
                            <span>Reclamo Aceptado</span>
                        </label>
                        <label id="cardDictRechazado" class="rma-dict-card">
                            <input
                                type="radio"
                                name="dictamen_proveedor"
                                value="Rechazado"
                                @checked(old('dictamen_proveedor') === 'Rechazado')
                                onchange="actualizarFormularioRespuesta()"
                            />
                            <span style="font-size: 14px;">✕</span>
                            <span>Reclamo Rechazado</span>
                        </label>
                    </div>
                </div>

                <!-- Fila 1: Tipo de resolución + Nuevo S/N de reemplazo -->
                <div class="rmas-grid-2" style="gap: 14px;">
                    <div class="rmas-field">
                        <label for="resp_tipo_resolucion" class="rmas-label">
                            Tipo de resolución <span style="color: #DC2626;">*</span>
                        </label>
                        <select
                            id="resp_tipo_resolucion"
                            name="tipo_resolucion"
                            class="rmas-select"
                            onchange="actualizarFormularioRespuesta()"
                            required
                        >
                            <option value="Reemplazo" @selected(old('tipo_resolucion', 'Reemplazo') === 'Reemplazo')>Reemplazo por unidad nueva</option>
                            <option value="Reparación" @selected(old('tipo_resolucion') === 'Reparación')>Reparación por proveedor</option>
                            <option value="Nota de Crédito" @selected(old('tipo_resolucion') === 'Nota de Crédito')>Nota de crédito / Reembolso</option>
                            <option value="Devolución sin solución favorable" @selected(old('tipo_resolucion') === 'Devolución sin solución favorable')>Devolución sin cobertura</option>
                        </select>
                    </div>

                    <div id="grupoSnReemplazoResp" class="rmas-field">
                        <label for="resp_sn_nuevo" class="rmas-label">
                            Nuevo S/N de reemplazo <span id="respSnReq" style="color: #DC2626;">*</span>
                        </label>
                        <input
                            id="resp_sn_nuevo"
                            type="text"
                            name="numero_serie_reemplazo"
                            value="{{ old('numero_serie_reemplazo') }}"
                            class="rmas-input rmas-mono"
                            placeholder="Ej. LG24M26B9941"
                        />
                    </div>
                </div>

                <!-- Fila 2: Condición física recibida + Destino de la unidad -->
                <div class="rmas-grid-2" style="gap: 14px;">
                    <div class="rmas-field">
                        <label for="resp_condicion" class="rmas-label">
                            Condición física recibida <span style="color: #DC2626;">*</span>
                        </label>
                        <select
                            id="resp_condicion"
                            name="condicion_recibida"
                            class="rmas-select rma-cond-select ok"
                            onchange="actualizarEstiloCondicion()"
                            required
                        >
                            <option value="apta" @selected(old('condicion_recibida', 'apta') === 'apta')>✓ Verificada · Unidad apta</option>
                            <option value="no_apta" @selected(old('condicion_recibida') === 'no_apta')>Con observaciones / No apta</option>
                        </select>
                    </div>

                    <div class="rmas-field">
                        <label for="resp_destino" class="rmas-label">
                            Destino de la unidad <span style="color: #DC2626;">*</span>
                        </label>
                        <select id="resp_destino" name="destino_unidad" class="rmas-select" required>
                            <option value="entrega_cliente" @selected(old('destino_unidad', $rma->origen === 'Stock Propio' ? 'reingreso_stock' : 'entrega_cliente') === 'entrega_cliente')>Entrega al cliente (Entregas)</option>
                            <option value="reembolso_caja" @selected(old('destino_unidad') === 'reembolso_caja')>Reembolso en Caja (AUT)</option>
                            <option value="reingreso_stock" @selected(old('destino_unidad', $rma->origen === 'Stock Propio' ? 'reingreso_stock' : '') === 'reingreso_stock')>Reingreso a Stock Propio</option>
                            <option value="baja_definitiva" @selected(old('destino_unidad') === 'baja_definitiva')>Baja definitiva</option>
                        </select>
                    </div>
                </div>

                <!-- Detalle y respaldo del proveedor -->
                <div class="rmas-field">
                    <label for="resp_detalle_prov" class="rmas-label">
                        Detalle y respaldo del proveedor <span style="color: #DC2626;">*</span>
                    </label>
                    <textarea
                        id="resp_detalle_prov"
                        name="detalle_proveedor"
                        class="rmas-textarea"
                        style="min-height: 76px;"
                        minlength="5"
                        placeholder="Describe el dictamen oficial, número de nota de entrega del proveedor y pruebas de recepción..."
                        required
                    >{{ old('detalle_proveedor') }}</textarea>
                </div>

                <!-- Banner azul informativo -->
                <div class="rma-blue-note">
                    La unidad sustituta queda vinculada a <strong>{{ $rma->codigo_rma }}</strong> y <strong>{{ $rma->codigo_ord_origen ?? $rma->codigo_rep_origen ?? 'Almacén InfoMeta' }}</strong> sin incorporarse al stock vendible ni generar una nueva venta. El expediente pasará a Resuelto hasta confirmar la entrega física.
                </div>

                <div class="aut-footer">
                    <button type="button" class="aut-btn-cancel" onclick="cerrarModalRespuestaProveedor()">Cancelar</button>
                    <button type="submit" class="rmas-btn-blue">Guardar Resolución y Habilitar Entrega</button>
                </div>
            </form>
        </div>
    </div>

    <!-- MODAL: Confirmar Habilitación de Entrega al Cliente -->
    <div
        id="modalConfirmarEntrega"
        class="aut-modal-backdrop"
        onclick="if (event.target === this) cerrarModalConfirmarEntrega()"
    >
        <div class="aut-modal-card" style="max-width: 480px; padding: 26px;" role="dialog" aria-modal="true" aria-labelledby="confEntTitle">
            <div class="aut-head">
                <div class="aut-title-row">
                    <h2 id="confEntTitle" class="aut-title">Habilitar Entrega en Mostrador</h2>
                    <span class="aut-badge" style="background-color: #EFF6FF; color: #1D4ED8;">{{ $rma->codigo_rma }}</span>
                </div>
                <button type="button" class="aut-close" onclick="cerrarModalConfirmarEntrega()" aria-label="Cerrar ventana">×</button>
            </div>

            <div class="rmas-box-subtle" style="padding: 14px; gap: 10px;">
                <div class="rmas-grid-2" style="gap: 10px 14px;">
                    <div>
                        <span class="rmas-meta-k">Cliente Titular</span>
                        <div class="rmas-meta-v" style="font-size: 12.5px; margin-top: 2px;">
                            {{ $rma->cliente?->nombre_razon_social ?? 'Stock Propio InfoMeta' }}
                        </div>
                    </div>
                    <div>
                        <span class="rmas-meta-k">Producto</span>
                        <div class="rmas-meta-v" style="font-size: 12.5px; margin-top: 2px;">
                            {{ $rma->producto?->nombre ?? $rma->sku }}
                        </div>
                    </div>
                    <div>
                        <span class="rmas-meta-k">S/N a Entregar</span>
                        <div id="confEntSn" class="rmas-meta-v rmas-mono" style="font-size: 12.5px; margin-top: 2px; color: #157448;">
                            {{ $rma->numero_serie_reemplazo ?: $snVisible }}
                        </div>
                    </div>
                    <div>
                        <span class="rmas-meta-k">Resolución Aplicada</span>
                        <div id="confEntResolucion" class="rmas-meta-v" style="font-size: 12.5px; margin-top: 2px;">
                            {{ $rma->tipo_resolucion ?: 'Pendiente de resolución' }}
                        </div>
                    </div>
                </div>
            </div>

            <p style="font-size: 12.5px; color: #475569; line-height: 1.5;">
                El expediente quedará disponible en el módulo de Entregas del Asesor de Ventas. Pasará a estado <strong>Cerrado</strong> únicamente cuando se firme el acta de entrega física.
            </p>

            <form method="POST" action="{{ route('admin.rma.preparar-entrega', $rma->codigo_rma) }}">
                @csrf
                <input type="hidden" id="confEntResultadoHidden" name="resultado_proveedor" value="" />
                <input type="hidden" id="confEntDetalleHidden" name="detalle_resolucion" value="" />

                <div class="aut-footer">
                    <button type="button" class="aut-btn-cancel" onclick="cerrarModalConfirmarEntrega()">Cancelar</button>
                    <button type="submit" class="rmas-btn-blue">Confirmar y Habilitar Entrega</button>
                </div>
            </form>
        </div>
    </div>

    <!-- MODAL: Vista Previa de Evidencia Fotográfica -->
    <div
        id="modalFotoEvidencia"
        class="aut-modal-backdrop"
        onclick="if (event.target === this) cerrarFotoEvidencia()"
    >
        <div class="aut-modal-card" style="max-width: 640px; padding: 20px;">
            <div class="aut-head">
                <div>
                    <h3 id="fotoEvidNombre" class="aut-title" style="font-size: 15px;"></h3>
                    <p id="fotoEvidPeso" class="aut-sub" style="margin-top: 2px;"></p>
                </div>
                <button type="button" class="aut-close" onclick="cerrarFotoEvidencia()" aria-label="Cerrar">×</button>
            </div>
            <div style="background: #F8FAFC; border: 1px solid #E5E9EF; border-radius: 10px; padding: 10px; display: flex; justify-content: center;">
                <img id="fotoEvidImg" src="" alt="Evidencia RMA" style="max-width: 100%; max-height: 62vh; border-radius: 8px; object-fit: contain;" />
            </div>
        </div>
    </div>
@endsection

@push('scripts')
<script>
    (function () {
        const modalAut = document.getElementById('modalReemplazoAut');
        const config = JSON.parse(modalAut.dataset.config);
        const modalEnvio = document.getElementById('modalEnvioProveedor');
        const modalResp = document.getElementById('modalRespuestaProveedor');
        const modalEntrega = document.getElementById('modalConfirmarEntrega');
        const modalFoto = document.getElementById('modalFotoEvidencia');

        const selResultado = document.getElementById('selResultadoProveedor');
        const txtDetalleRes = document.getElementById('txtDetalleResolucion');
        const btnPreparar = document.getElementById('btnPrepararEntrega');

        window.actualizarBotonPrepararEntrega = function () {
            if (!btnPreparar || config.esCerrado) return;
            const habilitado = config.tieneAutAprobada || config.esResuelto || (selResultado && selResultado.value !== 'pendiente');
            btnPreparar.disabled = !habilitado;
            btnPreparar.classList.toggle('rmas-btn-disabled', !habilitado);
        };

        // Modal AUT: Solicitar Reemplazo de Stock Propio
        const selSkuAut = document.getElementById('aut_sku_sustituto');
        const prodCardAut = document.getElementById('autProdCard');
        const prodNombreAut = document.getElementById('autProdNombre');
        const prodMetaAut = document.getElementById('autProdMeta');
        const dispBadgeAut = document.getElementById('autDispBadge');
        const snInputAut = document.getElementById('aut_sn_sustituto');
        const snPillAut = document.getElementById('autSnStatusPill');
        const dlSeriesAut = document.getElementById('dlSeriesAut');

        window.mostrarSelectProductoAut = function () {
            prodCardAut.style.display = 'none';
            selSkuAut.style.display = 'block';
            selSkuAut.focus();
        };

        window.verificarSnSustituto = function () {
            const sku = selSkuAut.value;
            const prod = config.productos[sku];
            const val = (snInputAut.value || '').trim().toUpperCase();

            if (!prod) {
                snPillAut.textContent = 'Sin stock';
                snPillAut.className = 'aut-sn-pill warn';
                return;
            }

            if (prod.series && prod.series.length > 0 && val !== '') {
                const existe = prod.series.some((s) => s.toUpperCase() === val);
                if (existe) {
                    snPillAut.textContent = '✓ En stock';
                    snPillAut.className = 'aut-sn-pill';
                } else {
                    snPillAut.textContent = 'Verificar S/N';
                    snPillAut.className = 'aut-sn-pill warn';
                }
            } else {
                snPillAut.textContent = '✓ En stock';
                snPillAut.className = 'aut-sn-pill';
            }
        };

        window.actualizarProductoSustitutoAut = function (colapsarSelect) {
            const sku = selSkuAut.value;
            const prod = config.productos[sku];

            if (!prod) {
                dispBadgeAut.textContent = '0 disponibles';
                prodNombreAut.textContent = 'Sin stock disponible';
                prodMetaAut.textContent = 'No hay unidades vendibles para reemplazo inmediato.';
                dlSeriesAut.innerHTML = '';
                verificarSnSustituto();
                return;
            }

            dispBadgeAut.textContent = prod.stock_disponible + (prod.stock_disponible === 1 ? ' disponible' : ' disponibles');
            prodNombreAut.textContent = prod.nombre;
            prodMetaAut.textContent = prod.sku + ' · Cantidad: 1 ud.';

            dlSeriesAut.innerHTML = (prod.series || [])
                .map((s) => '<option value="' + s + '"></option>')
                .join('');

            if (!snInputAut.value && prod.series && prod.series.length > 0) {
                snInputAut.value = prod.series[0];
            }

            if (colapsarSelect) {
                prodCardAut.style.display = 'flex';
                selSkuAut.style.display = 'none';
            }

            verificarSnSustituto();
        };

        window.abrirModalReemplazoAut = function () {
            if (config.skuInicial) {
                selSkuAut.value = config.skuInicial;
            }
            actualizarProductoSustitutoAut(true);
            modalAut.classList.add('open');
        };

        window.cerrarModalReemplazoAut = function () {
            modalAut.classList.remove('open');
        };

        // Modal 1: Envío a Proveedor
        window.abrirModalEnvioProveedor = function () {
            modalEnvio.classList.add('open');
        };

        window.cerrarModalEnvioProveedor = function () {
            modalEnvio.classList.remove('open');
        };

        // Modal 2: Respuesta del Proveedor
        const cardDictOk = document.getElementById('cardDictAceptado');
        const cardDictErr = document.getElementById('cardDictRechazado');
        const selTipoResp = document.getElementById('resp_tipo_resolucion');
        const grupoSnResp = document.getElementById('grupoSnReemplazoResp');
        const inpSnResp = document.getElementById('resp_sn_nuevo');
        const selCondResp = document.getElementById('resp_condicion');
        const selDestinoResp = document.getElementById('resp_destino');

        window.actualizarEstiloCondicion = function () {
            const esApta = selCondResp.value === 'apta';
            selCondResp.classList.toggle('ok', esApta);
            selCondResp.classList.toggle('warn', !esApta);
        };

        window.actualizarFormularioRespuesta = function () {
            const dictamen = document.querySelector('input[name="dictamen_proveedor"]:checked')?.value || 'Aceptado';
            const esAceptado = dictamen === 'Aceptado';

            cardDictOk.className = 'rma-dict-card' + (esAceptado ? ' active-ok' : '');
            cardDictErr.className = 'rma-dict-card' + (!esAceptado ? ' active-err' : '');

            if (!esAceptado && selTipoResp.value !== 'Devolución sin solución favorable') {
                selTipoResp.value = 'Devolución sin solución favorable';
            } else if (esAceptado && selTipoResp.value === 'Devolución sin solución favorable') {
                selTipoResp.value = 'Reemplazo';
            }

            const requiereSn = esAceptado && selTipoResp.value === 'Reemplazo';
            grupoSnResp.style.display = requiereSn ? 'flex' : 'none';
            inpSnResp.disabled = !requiereSn;
            inpSnResp.required = requiereSn;

            if (selTipoResp.value === 'Nota de Crédito') {
                selDestinoResp.value = 'reembolso_caja';
            }
            actualizarEstiloCondicion();
        };

        window.abrirModalRespuestaProveedor = function () {
            actualizarFormularioRespuesta();
            modalResp.classList.add('open');
        };

        window.cerrarModalRespuestaProveedor = function () {
            modalResp.classList.remove('open');
        };

        // Modal 3: Confirmar Habilitación de Entrega
        window.abrirModalConfirmarEntrega = function () {
            const resSelectVal = selResultado ? selResultado.value : '';
            const resSelectText = selResultado && selResultado.selectedIndex >= 0
                ? selResultado.options[selResultado.selectedIndex].text
                : config.resolucionActualTexto;

            document.getElementById('confEntResultadoHidden').value = resSelectVal;
            document.getElementById('confEntDetalleHidden').value = txtDetalleRes ? txtDetalleRes.value : '';
            document.getElementById('confEntResolucion').textContent = resSelectVal && resSelectVal !== 'pendiente'
                ? resSelectText
                : config.resolucionActualTexto;
            document.getElementById('confEntSn').textContent = config.snActual;

            modalEntrega.classList.add('open');
        };

        window.cerrarModalConfirmarEntrega = function () {
            modalEntrega.classList.remove('open');
        };

        window.abrirFotoEvidencia = function (ev) {
            document.getElementById('fotoEvidNombre').textContent = ev.nombre;
            document.getElementById('fotoEvidPeso').textContent = 'Imagen WebP verificada · ' + ev.peso;
            document.getElementById('fotoEvidImg').src = ev.url;
            modalFoto.classList.add('open');
        };

        window.cerrarFotoEvidencia = function () {
            modalFoto.classList.remove('open');
        };

        document.addEventListener('keydown', function (event) {
            if (event.key === 'Escape') {
                if (modalAut.classList.contains('open')) cerrarModalReemplazoAut();
                if (modalEnvio.classList.contains('open')) cerrarModalEnvioProveedor();
                if (modalResp.classList.contains('open')) cerrarModalRespuestaProveedor();
                if (modalEntrega.classList.contains('open')) cerrarModalConfirmarEntrega();
                if (modalFoto.classList.contains('open')) cerrarFotoEvidencia();
            }
        });

        actualizarBotonPrepararEntrega();
        actualizarFormularioRespuesta();

        if (config.abrirPdfUrl) {
            window.open(config.abrirPdfUrl, '_blank', 'noopener');
        }

        if (config.reabrirModal === 'solicitar_reemplazo') {
            abrirModalReemplazoAut();
        } else if (config.reabrirModal === 'enviar_proveedor') {
            abrirModalEnvioProveedor();
        } else if (config.reabrirModal === 'registrar_respuesta') {
            abrirModalRespuestaProveedor();
        }
    })();
</script>
@endpush
