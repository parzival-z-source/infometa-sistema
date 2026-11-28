@extends('layouts.app')

@section('title', 'Expediente ' . $rma->codigo_rma . ' — Garantías RMA | InfoMeta')
@section('breadcrumb-parent', 'Garantías y RMA')
@section('breadcrumb-current', $rma->codigo_rma)

@section('content')
    @php
        $autReemplazoAprobada = $autorizaciones
            ->where('tipo_operacion', 'Reemplazo RMA')
            ->where('estado', 'Aprobada Pendiente')
            ->first();
        $entregaCumplida = $rma->entregasActas->isNotEmpty();
        $reembolsoCumplido = $rma->cobrosPagos->where('tipo_operacion', 'Reembolso')->isNotEmpty();
    @endphp

    <div class="page-header">
        <div class="page-title-group">
            <span class="page-eyebrow">Ciclo Completo de Garantía · CU-12 · RN-02 · RN-12</span>
            <h1 class="page-title">
                Expediente <span class="code-mono" style="font-size: 26px; color: var(--primary);">{{ $rma->codigo_rma }}</span>
                — {{ $rma->producto?->nombre }}
            </h1>
            <p class="page-subtitle">
                Origen: <strong>{{ $rma->origen }}</strong> ·
                S/N Defectuoso: <span class="code-mono">{{ $rma->numero_serie_defectuoso }}</span> ·
                Proveedor: <strong>{{ $rma->proveedor?->razon_social }}</strong>
            </p>
        </div>
        <div class="header-actions">
            <a href="{{ route('admin.rma') }}" class="btn btn-secondary">← Volver al Listado</a>
            @if ($rma->estado === 'Resuelto')
                <form method="POST" action="{{ route('admin.rma.cerrar', $rma->codigo_rma) }}">
                    @csrf
                    <button type="submit" class="btn btn-primary">Cerrar Expediente RMA</button>
                </form>
            @endif
        </div>
    </div>

    <!-- KPIs del Expediente -->
    <section class="kpi-grid">
        <div class="kpi-card">
            <div class="kpi-info">
                <span class="kpi-label">Estado del Expediente</span>
                <span class="kpi-value" style="font-size: 20px;">{{ $rma->estado }}</span>
                <span class="kpi-meta">Ref. proveedor: {{ $rma->referencia_reclamo ?? 'Pendiente de envío' }}</span>
            </div>
            <div class="kpi-icon blue">EST</div>
        </div>
        <div class="kpi-card">
            <div class="kpi-info">
                <span class="kpi-label">Dictamen y Resolución</span>
                <span class="kpi-value" style="font-size: 20px;">{{ $rma->dictamen_proveedor }}</span>
                <span class="kpi-meta">{{ $rma->tipo_resolucion ?? 'Sin resolución aún' }} {{ $rma->numero_serie_reemplazo ? '(S/N: ' . $rma->numero_serie_reemplazo . ')' : '' }}</span>
            </div>
            <div class="kpi-icon amber">DIC</div>
        </div>
        <div class="kpi-card">
            <div class="kpi-info">
                <span class="kpi-label">Cierre con Cliente (RN-12)</span>
                @if ($rma->origen === 'Stock Propio')
                    <span class="kpi-value" style="font-size: 18px;">Stock Propio</span>
                    <span class="kpi-meta positive">No requiere entrega en mostrador</span>
                @elseif ($entregaCumplida)
                    <span class="kpi-value" style="font-size: 18px; color: var(--success-text);">Entregado (CU-19)</span>
                    <span class="kpi-meta positive">Acta #{{ $rma->entregasActas->first()->id_entrega }}</span>
                @elseif ($reembolsoCumplido)
                    <span class="kpi-value" style="font-size: 18px; color: var(--success-text);">Reembolsado (CU-07)</span>
                    <span class="kpi-meta positive">Recibo #{{ $rma->cobrosPagos->first()->id_cobro }}</span>
                @else
                    <span class="kpi-value" style="font-size: 18px; color: var(--warning-accent);">Pendiente</span>
                    <span class="kpi-meta warning">Exige entrega CU-19 o reembolso CU-07 antes de cerrar</span>
                @endif
            </div>
            <div class="kpi-icon green">CLI</div>
        </div>
    </section>

    <section class="card">
        <div class="card-body">
            <div class="form-grid-2">
                <div>
                    <span class="form-label">Falla Reportada</span>
                    <p style="font-size: 13.5px; margin-top: 4px;">{{ $rma->descripcion_falla }}</p>
                </div>
                <div>
                    <span class="form-label">Evaluación Técnica / Notas</span>
                    <p style="font-size: 13.5px; color: var(--text-secondary); margin-top: 4px;">{{ $rma->evaluacion_tecnica ?? 'Sin notas adicionales.' }}</p>
                </div>
            </div>
        </div>
    </section>

    @if ($rma->estado === 'En Cuarentena')
        <section class="card">
            <div class="toolbar">
                <span class="cell-main" style="font-size: 15px;">Paso 1: Registrar Envío Físico al Proveedor</span>
            </div>
            <form method="POST" action="{{ route('admin.rma.enviar-proveedor', $rma->codigo_rma) }}" class="card-body" style="display: flex; gap: 12px; align-items: flex-end; flex-wrap: wrap;">
                @csrf
                <div class="form-group" style="flex: 1; min-width: 260px;">
                    <label class="form-label">Número de Guía / Caso de Reclamo del Proveedor *</label>
                    <input type="text" name="referencia_reclamo" class="input-control code-mono" placeholder="Ej. RMA-PROV-2026-884" required />
                </div>
                <button type="submit" class="btn btn-primary">Registrar Envío a Proveedor</button>
            </form>
        </section>
    @endif

    @if (in_array($rma->estado, ['En Cuarentena', 'En Gestión con Proveedor'], true))
        <div class="form-grid-2" style="align-items: start;">
            <!-- Dictamen del Proveedor -->
            <section class="card">
                <div class="toolbar">
                    <span class="cell-main" style="font-size: 15px;">Registrar Dictamen y Resolución del Proveedor</span>
                </div>
                <form method="POST" action="{{ route('admin.rma.dictamen', $rma->codigo_rma) }}" class="card-body" style="display: flex; flex-direction: column; gap: 14px;">
                    @csrf
                    <div class="form-grid-2">
                        <div class="form-group">
                            <label class="form-label">Dictamen Proveedor *</label>
                            <select name="dictamen_proveedor" class="input-control" required>
                                <option value="Aceptado">Aceptado (Cubre Garantía)</option>
                                <option value="Rechazado">Rechazado (Daño físico / Fuera de cobertura)</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Tipo de Resolución *</label>
                            <select name="tipo_resolucion" class="input-control" required>
                                <option value="Reemplazo">Reemplazo por Unidad Nueva</option>
                                <option value="Reparación">Reparación de la Unidad Original</option>
                                <option value="Nota de Crédito">Nota de Crédito del Proveedor</option>
                                <option value="Devolución sin solución favorable">Devolución sin solución favorable</option>
                            </select>
                        </div>
                    </div>

                    <div class="form-group">
                        <label class="form-label">Nuevo S/N Recibido del Proveedor (si aplica Reemplazo)</label>
                        <input type="text" name="numero_serie_reemplazo" class="input-control code-mono" placeholder="S/N de la unidad sustituta enviada por proveedor..." />
                    </div>

                    <div class="form-group">
                        <label class="form-label">Evaluación de Recepción / Observaciones</label>
                        <textarea name="evaluacion_tecnica" rows="2" class="input-control" placeholder="Detalle de pruebas de recepción o nota de crédito...">{{ $rma->evaluacion_tecnica }}</textarea>
                    </div>

                    <label style="display: flex; align-items: center; gap: 8px; font-size: 13px; cursor: pointer;">
                        <input type="checkbox" name="condicion_apta" value="1" checked />
                        <span>Confirmo que la unidad recibida del proveedor se encuentra en condición apta (si desmarcas, el reclamo seguirá abierto).</span>
                    </label>

                    @if ($rma->origen === 'Devolución de Cliente')
                        <label style="display: flex; align-items: center; gap: 8px; font-size: 13px; cursor: pointer;">
                            <input type="checkbox" name="generar_aut_reembolso" value="1" checked />
                            <span>Si es Nota de Crédito, generar automáticamente solicitud AUT de Reembolso para el cliente (CU-21 → CU-07).</span>
                        </label>
                    @endif

                    <div style="display: flex; justify-content: flex-end;">
                        <button type="submit" class="btn btn-primary">Guardar Dictamen</button>
                    </div>
                </form>
            </section>

            <!-- Reemplazo inmediato con Stock Propio vía AUT (RN-03 / CU-21) -->
            @if ($rma->origen === 'Devolución de Cliente')
                <section class="card">
                    <div class="toolbar">
                        <div>
                            <span class="cell-main" style="font-size: 15px;">Reemplazo Inmediato desde Stock Propio (AUT)</span>
                            <span class="cell-sub">Entrega una unidad sana de almacén al cliente sin ejecutar CU-08 (RN-03).</span>
                        </div>
                    </div>
                    <div class="card-body" style="display: flex; flex-direction: column; gap: 14px;">
                        @if ($autReemplazoAprobada)
                            <div class="banner-success">
                                <strong>Autorización {{ $autReemplazoAprobada->codigo_aut }} aprobada:</strong> Selecciona la unidad sana de almacén para vincularla y habilitar la entrega en CU-19.
                            </div>
                            <form method="POST" action="{{ route('admin.rma.reemplazo-aut', [$rma->codigo_rma, $autReemplazoAprobada->codigo_aut]) }}" style="display: flex; flex-direction: column; gap: 12px;">
                                @csrf
                                <div class="form-group">
                                    <label class="form-label">S/N Sano Disponible en Almacén ({{ $rma->sku }}) *</label>
                                    <input type="text" name="numero_serie_reemplazo" list="dlSeriesSanas" class="input-control code-mono" placeholder="Selecciona o escanea S/N disponible..." required />
                                    <datalist id="dlSeriesSanas">
                                        @foreach ($seriesSanasDisponibles as $s)
                                            <option value="{{ $s->numero_serie }}"></option>
                                        @endforeach
                                    </datalist>
                                </div>
                                <button type="submit" class="btn btn-primary">Ejecutar Reemplazo con Stock Propio</button>
                            </form>
                        @else
                            <form method="POST" action="{{ route('admin.rma.solicitar-aut', $rma->codigo_rma) }}" style="display: flex; flex-direction: column; gap: 12px;">
                                @csrf
                                <input type="hidden" name="tipo_operacion" value="Reemplazo RMA" />
                                <div class="form-group">
                                    <label class="form-label">Justificación para Solicitar Reemplazo con Stock Propio *</label>
                                    <textarea name="justificacion_solicitud" rows="2" class="input-control" placeholder="Ej. Reposición inmediata por garantía comercial mientras el mayorista procesa el reclamo..." required></textarea>
                                </div>
                                <button type="submit" class="btn btn-secondary">Generar Solicitud AUT (CU-21)</button>
                            </form>
                        @endif
                    </div>
                </section>
            @endif
        </div>
    @endif
@endsection
