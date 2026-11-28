@extends('layouts.app')

@section('title', 'Estación REP ' . $reparacion->codigo_rep . ' — Taller | InfoMeta')
@section('breadcrumb-parent', 'Diagnóstico y Reparaciones (REP)')
@section('breadcrumb-current', $reparacion->codigo_rep)

@section('content')
    @php
        $tienePresupuestoPendiente = $reparacion->presupuestos->contains('estado', 'Pendiente de Autorización');
        $tieneRechazo = $reparacion->presupuestos->contains('estado', 'Rechazado');
        $tieneAprobado = $reparacion->presupuestos->contains('estado', 'Aprobado');
        $checklistGuardado = $intervencion?->checklist_calidad_json ?? [];
        $siguienteVersion = 'v' . ($reparacion->presupuestos->count() + 1);
    @endphp

    <div class="page-header">
        <div class="page-title-group">
            <span class="page-eyebrow">Estación de Diagnóstico y Reparación · CU-06</span>
            <h1 class="page-title">
                Orden <span class="code-mono" style="font-size: 26px; color: var(--primary);">{{ $reparacion->codigo_rep }}</span>
                — {{ $reparacion->equipo_descripcion }}
            </h1>
            <p class="page-subtitle">
                Cliente: <strong>{{ $reparacion->cliente?->nombre_razon_social }}</strong> ·
                Técnico: <strong>{{ $reparacion->tecnico?->nombre_completo ?? 'Sin asignar' }}</strong> ·
                Est. Financiero: <strong>{{ $reparacion->estado_financiero }}</strong> ·
                Entrega: <strong>{{ $reparacion->estado_entrega }}</strong>
            </p>
        </div>
        <div class="header-actions">
            <a href="{{ route('taller.reparaciones') }}" class="btn btn-secondary">← Volver al Tablero REP</a>
        </div>
    </div>

    <!-- Ficha de Recepción -->
    <section class="card">
        <div class="toolbar">
            <span class="cell-main" style="font-size: 15px;">Datos de Recepción (CU-18)</span>
            <span class="badge badge-info">{{ $reparacion->estado_tecnico }}</span>
        </div>
        <div class="card-body">
            <div class="form-grid-2">
                <div>
                    <span class="form-label">Falla Reportada por el Cliente</span>
                    <p style="font-size: 13.5px; margin-top: 4px;">{{ $reparacion->falla_reportada }}</p>
                </div>
                <div>
                    <span class="form-label">Accesorios Recibidos</span>
                    <p style="font-size: 13.5px; color: var(--text-secondary); margin-top: 4px;">{{ $reparacion->accesorios_recibidos ?? 'Ninguno declarado.' }}</p>
                </div>
            </div>
            @if ($reparacion->diagnostico)
                <div style="margin-top: 14px; padding: 12px 14px; background: var(--bg-subtle); border-radius: var(--radius-md); font-size: 13px; white-space: pre-line;">
                    <strong>Diagnóstico Técnico Registrado:</strong> {{ $reparacion->diagnostico }}
                </div>
            @endif
        </div>
    </section>

    <!-- PASO 1: ACEPTAR DIAGNÓSTICO -->
    @if ($reparacion->estado_tecnico === 'Pendiente de Diagnóstico')
        <section class="card">
            <div class="card-body" style="display: flex; justify-content: space-between; align-items: center; gap: 16px; flex-wrap: wrap;">
                <div>
                    <span class="cell-main" style="font-size: 15px;">Equipo en espera de evaluación técnica</span>
                    <span class="cell-sub">Acepta la orden para asignarla a tu estación e iniciar el diagnóstico.</span>
                </div>
                <form method="POST" action="{{ route('taller.reparaciones.aceptar', $reparacion->codigo_rep) }}">
                    @csrf
                    <button type="submit" class="btn btn-primary">Aceptar e Iniciar Diagnóstico</button>
                </form>
            </div>
        </section>
    @endif

    <!-- PASO 2: OPCIONES DE DIAGNÓSTICO (CU-06) -->
    @if ($esMiOrden && $reparacion->estado_tecnico === 'En Diagnóstico')
        @if ($tieneRechazo && ! $tieneAprobado)
            <!-- Flujo 7a: Presupuesto rechazado -> Preparar Devolución sin Reparación -->
            <section class="card" style="border-color: var(--warning-border);">
                <div class="toolbar" style="background: var(--warning-bg);">
                    <div>
                        <span class="cell-main" style="color: var(--warning-text);">Presupuesto Rechazado por el Cliente (CU-06 flujo 7a)</span>
                        <span class="cell-sub" style="color: var(--warning-text);">Puedes preparar el equipo para devolución sin reparación o emitir una nueva versión ajustada ({{ $siguienteVersion }}).</span>
                    </div>
                </div>
                <form method="POST" action="{{ route('taller.reparaciones.preparar-devolucion', $reparacion->codigo_rep) }}" class="card-body" style="display: flex; flex-direction: column; gap: 14px;">
                    @csrf
                    <div class="form-grid-2">
                        <div class="form-group">
                            <label class="form-label">Cargo por Diagnóstico / Revisión (Bs. — 0 = Sin Cargo) *</label>
                            <input type="number" name="cargo_diagnostico_bs" step="0.01" min="0" value="0.00" class="input-control code-mono" required />
                        </div>
                        <div class="form-group">
                            <label class="form-label">Verificación Física de Reensamble para Devolución *</label>
                            <input type="text" name="observaciones_devolucion" class="input-control" placeholder="Equipo cerrado íntegro con sus accesorios originales..." required />
                        </div>
                    </div>
                    <div style="display: flex; justify-content: flex-end;">
                        <button type="submit" class="btn btn-primary">Marcar «Preparada para Devolución»</button>
                    </div>
                </form>
            </section>
        @endif

        <section class="card">
            <div class="toolbar">
                <div>
                    <span class="cell-main" style="font-size: 15px;">Resolución del Diagnóstico Técnico</span>
                    <span class="cell-sub">Elige la ruta operativa tras evaluar el equipo: Presupuesto con Costo, Servicio Gratuito o Garantía RMA.</span>
                </div>
                <div style="display: flex; gap: 6px; flex-wrap: wrap;">
                    <button type="button" class="btn btn-primary btn-sm" onclick="cambiarTabDiag('costo')">Opción B: Presupuesto ({{ $siguienteVersion }})</button>
                    <button type="button" class="btn btn-secondary btn-sm" onclick="cambiarTabDiag('sincargo')">Opción C: Servicio Gratuito</button>
                    <button type="button" class="btn btn-secondary btn-sm" onclick="cambiarTabDiag('rma')">Opción A: Escalar a RMA</button>
                </div>
            </div>

            <!-- OPCIÓN B: PRESUPUESTO CON COSTO -->
            <div id="tabDiag_costo" class="card-body">
                <form method="POST" action="{{ route('taller.reparaciones.presupuesto', $reparacion->codigo_rep) }}" style="display: flex; flex-direction: column; gap: 14px;">
                    @csrf
                    <div class="banner-info">
                        <strong>Regla RF-13:</strong> Emitir este presupuesto ({{ $siguienteVersion }}) no reserva stock todavía. Los repuestos se reservarán automáticamente cuando el Asesor registre la aprobación del cliente en CU-22.
                    </div>
                    <div class="form-grid-2">
                        <div class="form-group">
                            <label class="form-label">Informe de Diagnóstico Técnico *</label>
                            <textarea name="diagnostico" rows="3" class="input-control" placeholder="Detalla la causa raíz identificada y la solución propuesta..." required>{{ old('diagnostico', $reparacion->diagnostico) }}</textarea>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Costo de Mano de Obra (Bs.) *</label>
                            <input id="mo_bs" type="number" name="costo_mano_obra_bs" step="0.01" min="0" value="80.00" class="input-control code-mono" oninput="recalcularTotalPres()" required />
                            <div style="margin-top: 10px; padding: 10px 12px; background: var(--bg-subtle); border-radius: var(--radius-md);">
                                <span class="cell-sub">Total Estimado ({{ $siguienteVersion }}):</span>
                                <strong id="lblTotalPresBs" class="code-mono" style="font-size: 18px; color: var(--primary);">Bs. 80.00</strong>
                            </div>
                        </div>
                    </div>

                    <div style="border: 1px solid var(--border-light); border-radius: var(--radius-md); padding: 12px;">
                        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px;">
                            <span class="form-label">Repuestos del Catálogo (opcional)</span>
                            <button type="button" class="btn btn-secondary btn-sm" onclick="agregarFilaRepuesto('lineasPresContainer', 'repuestos')">+ Añadir Repuesto</button>
                        </div>
                        <div id="lineasPresContainer" style="display: flex; flex-direction: column; gap: 8px;"></div>
                    </div>

                    <div style="display: flex; justify-content: flex-end;">
                        <button type="submit" class="btn btn-primary">Emitir Presupuesto {{ $siguienteVersion }} a Preventa</button>
                    </div>
                </form>
            </div>

            <!-- OPCIÓN C: SERVICIO GRATUITO (SIN CARGO) -->
            <div id="tabDiag_sincargo" class="card-body" style="display: none;">
                <form method="POST" action="{{ route('taller.reparaciones.sin-cargo', $reparacion->codigo_rep) }}" style="display: flex; flex-direction: column; gap: 14px;">
                    @csrf
                    <div class="banner-warning">
                        <strong>Regla RN-03:</strong> Si no requiere repuestos pasará directo a «En Reparación» como Sin Cargo. Si añades repuestos internos, se generarán solicitudes <span class="code-mono">AUT-000000</span> para aprobación del Administrador (CU-21).
                    </div>
                    <div class="form-grid-2">
                        <div class="form-group">
                            <label class="form-label">Diagnóstico Técnico *</label>
                            <textarea name="diagnostico" rows="2" class="input-control" required placeholder="Ej. Ajuste de conector interno / revisión post-venta..."></textarea>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Justificación de Servicio Sin Cargo *</label>
                            <textarea name="justificacion_sin_cargo" rows="2" class="input-control" required placeholder="Ej. Garantía comercial de mano de obra dentro de los 30 días..."></textarea>
                        </div>
                    </div>

                    <div style="border: 1px solid var(--border-light); border-radius: var(--radius-md); padding: 12px;">
                        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px;">
                            <span class="form-label">Repuestos por Consumo Interno (Genera AUT — opcional)</span>
                            <button type="button" class="btn btn-secondary btn-sm" onclick="agregarFilaRepuesto('lineasAutContainer', 'repuestos_internos')">+ Solicitar Repuesto Interno</button>
                        </div>
                        <div id="lineasAutContainer" style="display: flex; flex-direction: column; gap: 8px;"></div>
                    </div>

                    <div style="display: flex; justify-content: flex-end;">
                        <button type="submit" class="btn btn-primary">Confirmar Servicio Gratuito (Sin Cargo)</button>
                    </div>
                </form>
            </div>

            <!-- OPCIÓN A: ESCALAR A GARANTÍA RMA -->
            <div id="tabDiag_rma" class="card-body" style="display: none;">
                <form method="POST" action="{{ route('taller.reparaciones.escalar-rma', $reparacion->codigo_rep) }}" style="display: flex; flex-direction: column; gap: 14px;">
                    @csrf
                    <div class="banner-info">
                        <strong>Derivación RMA (flujo 4a):</strong> Marca la orden como «Derivada a RMA» y «Sin Cargo» sin emitir presupuesto ni reservar repuestos comerciales.
                    </div>
                    <div class="form-group">
                        <label class="form-label">Informe Técnico de Falla de Fábrica para RMA *</label>
                        <textarea name="diagnostico" rows="3" class="input-control" required placeholder="Detalla las pruebas realizadas que confirman defecto cubierto por garantía RMA..."></textarea>
                    </div>
                    <div style="display: flex; justify-content: flex-end;">
                        <button type="submit" class="btn btn-danger-outline">Escalar Orden a Garantía RMA</button>
                    </div>
                </form>
            </div>
        </section>
    @endif

    <!-- PENDIENTE DE AUTORIZACIÓN (CON AUT CONSUMO INTERNO EN SIN CARGO) -->
    @if ($esMiOrden && $reparacion->estado_tecnico === 'Pendiente de Autorización' && $reparacion->es_sin_cargo)
        <section class="card">
            <div class="card-body" style="display: flex; justify-content: space-between; align-items: center; gap: 12px; flex-wrap: wrap;">
                <div>
                    <span class="cell-main">En espera de Autorización Excepcional (AUT — Consumo Interno)</span>
                    <span class="cell-sub">Una vez que Administración apruebe las solicitudes AUT abajo listadas, haz clic para iniciar la reparación.</span>
                </div>
                <form method="POST" action="{{ route('taller.reparaciones.reanudar-sin-cargo', $reparacion->codigo_rep) }}">
                    @csrf
                    <button type="submit" class="btn btn-primary btn-sm">Verificar AUT e Iniciar Reparación</button>
                </form>
            </div>
        </section>
    @endif

    <!-- EJECUCIÓN DE REPARACIÓN, AMPLIACIÓN v2, SERIES, QA Y CIERRE -->
    @if ($esMiOrden && in_array($reparacion->estado_tecnico, ['En Reparación', 'Control de Calidad'], true))
        <!-- Repuestos serializados aprobados que requieren S/N -->
        @php
            $repuestosSerializados = $detallesAprobados->filter(fn ($d) => $d->producto?->requiere_serie);
        @endphp
        @if ($repuestosSerializados->isNotEmpty())
            <section class="card">
                <div class="toolbar">
                    <span class="cell-main" style="font-size: 15px;">Trazabilidad S/N + Etiqueta WebP de Repuestos Instalados</span>
                </div>
                <div class="table-responsive">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>SKU</th>
                                <th>Repuesto</th>
                                <th>S/N Asignado</th>
                                <th>Vincular S/N y Etiqueta WebP</th>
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
                                                <input type="text" name="numero_serie" list="dl_{{ $detRep->id_detalle }}" class="input-control code-mono" style="width: 170px; height: 34px;" placeholder="S/N..." required />
                                                <datalist id="dl_{{ $detRep->id_detalle }}">
                                                    @foreach ($seriesPorSku->get($detRep->sku, collect()) as $u)
                                                        <option value="{{ $u->numero_serie }}"></option>
                                                    @endforeach
                                                </datalist>
                                                <input type="file" name="foto_etiqueta" accept="image/*" class="input-control" style="width: 210px; height: 34px; padding-top: 4px;" required />
                                                <button type="submit" class="btn btn-primary btn-sm">Asignar</button>
                                            </form>
                                        @else
                                            <span class="cell-sub">Completado</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </section>
        @endif

        <div class="form-grid-2" style="align-items: start;">
            <!-- Avance y Checklist QA -->
            <section class="card">
                <div class="toolbar">
                    <span class="cell-main" style="font-size: 15px;">Registro de Actividades y Control de Calidad</span>
                </div>
                <form method="POST" action="{{ route('taller.reparaciones.avance', $reparacion->codigo_rep) }}" class="card-body" style="display: flex; flex-direction: column; gap: 14px;">
                    @csrf
                    @method('PUT')

                    <div class="form-group">
                        <label class="form-label">Fase Actual *</label>
                        <select name="estado_tecnico" class="input-control" required>
                            <option value="En Reparación" @selected($reparacion->estado_tecnico === 'En Reparación')>En Reparación</option>
                            <option value="Control de Calidad" @selected($reparacion->estado_tecnico === 'Control de Calidad')>Control de Calidad (QA)</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label class="form-label">Actividades Realizadas</label>
                        <textarea name="actividades_realizadas" rows="2" class="input-control">{{ $intervencion?->actividades_realizadas }}</textarea>
                    </div>

                    <div class="form-group">
                        <label class="form-label">Incidencias / Observaciones</label>
                        <textarea name="incidencias" rows="2" class="input-control">{{ $intervencion?->incidencias }}</textarea>
                    </div>

                    <div style="padding: 12px 14px; background: var(--bg-subtle); border: 1px solid var(--border-light); border-radius: var(--radius-md); display: flex; flex-direction: column; gap: 8px;">
                        <span class="form-label">Checklist de Calidad de Servicio Técnico</span>
                        @foreach ($checklistDefinicion as $k => $lbl)
                            <label style="display: flex; align-items: center; gap: 8px; font-size: 13px; cursor: pointer;">
                                <input type="checkbox" name="checklist[{{ $k }}]" value="1" @checked(! empty($checklistGuardado[$k])) />
                                <span>{{ $lbl }}</span>
                            </label>
                        @endforeach
                    </div>

                    <div class="form-group">
                        <label class="form-label">Resultado de Control de Calidad</label>
                        <select name="resultado_calidad" class="input-control">
                            <option value="">En evaluación...</option>
                            <option value="Control Aprobado" @selected($intervencion?->resultado_calidad === 'Control Aprobado')>Control Aprobado</option>
                            <option value="Requiere Correcciones" @selected($intervencion?->resultado_calidad === 'Requiere Correcciones')>Requiere Correcciones</option>
                        </select>
                    </div>

                    <div style="display: flex; justify-content: flex-end;">
                        <button type="submit" class="btn btn-secondary">Guardar Avance y QA</button>
                    </div>
                </form>
            </section>

            <!-- Fotos, Ampliación v2 y Finalizar -->
            <div style="display: flex; flex-direction: column; gap: 16px;">
                <!-- Subir foto WebP -->
                <section class="card">
                    <div class="toolbar">
                        <span class="cell-main" style="font-size: 14.5px;">Subir Evidencia Fotográfica WebP</span>
                    </div>
                    <form method="POST" action="{{ route('taller.reparaciones.foto-trabajo', $reparacion->codigo_rep) }}" enctype="multipart/form-data" class="card-body" style="display: flex; gap: 8px; align-items: center;">
                        @csrf
                        <input type="file" name="foto_trabajo" accept="image/*" class="input-control" style="flex: 1; padding-top: 7px;" required />
                        <button type="submit" class="btn btn-secondary btn-sm">Subir</button>
                    </form>
                </section>

                <!-- Emitir Ampliación v2 si surge costo adicional (RN-13) -->
                @if (! $reparacion->es_sin_cargo && ! $tienePresupuestoPendiente)
                    <section class="card">
                        <div class="toolbar">
                            <div>
                                <span class="cell-main" style="font-size: 14.5px;">¿Surgió un costo o repuesto adicional? ({{ $siguienteVersion }})</span>
                                <span class="cell-sub">Emite una ampliación incremental para aprobación en CU-22 sin duplicar reservas previas.</span>
                            </div>
                            <button type="button" class="btn btn-secondary btn-sm" onclick="document.getElementById('modalAmpliacionV2').classList.add('open')">
                                + Emitir {{ $siguienteVersion }}
                            </button>
                        </div>
                    </section>
                @endif

                <!-- Finalizar Trabajo -->
                <section class="card">
                    <div class="toolbar">
                        <span class="cell-main" style="font-size: 14.5px;">Finalizar Reparación (RN-12)</span>
                    </div>
                    <form method="POST" action="{{ route('taller.reparaciones.finalizar', $reparacion->codigo_rep) }}" class="card-body" style="display: flex; flex-direction: column; gap: 12px;">
                        @csrf
                        <textarea name="observaciones_cierre" rows="2" class="input-control" placeholder="Informe final de cierre técnico..."></textarea>
                        <button
                            type="submit"
                            class="btn btn-primary"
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

    <!-- HISTORIAL DE VERSIONES DE PRESUPUESTO Y SOLICITUDES AUT -->
    @if ($reparacion->presupuestos->isNotEmpty() || $autorizacionesConsumo->isNotEmpty())
        <section class="card">
            <div class="toolbar">
                <span class="cell-main" style="font-size: 15px;">Historial de Presupuestos Versionados y Solicitudes AUT</span>
            </div>
            <div class="table-responsive">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Versión / AUT</th>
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
                                <td><span class="code-mono">{{ $p->version }}</span></td>
                                <td>Bs. {{ number_format((float) $p->costo_mano_obra_bs, 2) }}</td>
                                <td>Bs. {{ number_format((float) $p->costo_repuestos_bs, 2) }}</td>
                                <td><strong class="code-mono">Bs. {{ number_format((float) $p->total_bs, 2) }}</strong></td>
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
                                <td><span class="code-mono">{{ $aut->codigo_aut }}</span></td>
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

    <!-- GALERÍA WEBP -->
    @if ($evidencias->isNotEmpty())
        <section class="card">
            <div class="toolbar">
                <span class="cell-main" style="font-size: 15px;">Evidencias Fotográficas WebP ({{ $evidencias->count() }})</span>
            </div>
            <div class="card-body" style="display: grid; grid-template-columns: repeat(auto-fill, minmax(180px, 1fr)); gap: 12px;">
                @foreach ($evidencias as $ev)
                    <a href="{{ asset('storage/' . $ev->ruta_archivo_webp) }}" target="_blank" style="text-decoration: none; border: 1px solid var(--border-light); border-radius: var(--radius-md); overflow: hidden;">
                        <img src="{{ asset('storage/' . $ev->ruta_archivo_webp) }}" alt="{{ $ev->tipo_foto }}" style="width: 100%; height: 120px; object-fit: cover;" />
                        <div style="padding: 8px;">
                            <span class="cell-main" style="font-size: 12px;">{{ $ev->tipo_foto }}</span>
                            <span class="code-mono" style="font-size: 11px;">{{ $ev->peso_kb }} KB</span>
                        </div>
                    </a>
                @endforeach
            </div>
        </section>
    @endif

    <!-- MODAL AMPLIACIÓN DE PRESUPUESTO (v2, v3...) -->
    <div id="modalAmpliacionV2" class="modal-backdrop">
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
                <div class="form-group">
                    <label class="form-label">Diagnóstico Ampliado *</label>
                    <textarea name="diagnostico" rows="2" class="input-control" required>{{ $reparacion->diagnostico }}</textarea>
                </div>
                <div class="form-group">
                    <label class="form-label">Mano de Obra Adicional (Bs.) *</label>
                    <input type="number" name="costo_mano_obra_bs" step="0.01" min="0" value="0.00" class="input-control code-mono" required />
                </div>
                <div style="border: 1px solid var(--border-light); border-radius: var(--radius-md); padding: 10px;">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 8px;">
                        <span class="form-label">Repuestos Adicionales</span>
                        <button type="button" class="btn btn-secondary btn-sm" onclick="agregarFilaRepuesto('lineasAmpContainer', 'repuestos')">+ Añadir</button>
                    </div>
                    <div id="lineasAmpContainer" style="display: flex; flex-direction: column; gap: 8px;"></div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" onclick="document.getElementById('modalAmpliacionV2').classList.remove('open')">Cancelar</button>
                    <button type="submit" class="btn btn-primary">Enviar {{ $siguienteVersion }} a Preventa</button>
                </div>
            </form>
        </div>
    </div>
@endsection

@push('scripts')
<script>
    const repuestosCat = {!! json_encode($repuestosCatalogo, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!};
    let idxRepFila = 0;

    function cambiarTabDiag(tab) {
        ['costo', 'sincargo', 'rma'].forEach(t => {
            const el = document.getElementById(`tabDiag_${t}`);
            if (el) el.style.display = (t === tab) ? 'block' : 'none';
        });
    }

    function agregarFilaRepuesto(containerId, fieldPrefix) {
        const cont = document.getElementById(containerId);
        if (!cont) return;
        const idx = idxRepFila++;
        const opts = repuestosCat.map(r =>
            `<option value="${r.sku}" data-precio="${r.precio_bs}">${r.sku} — ${r.nombre} (Bs. ${r.precio_bs} · Disp: ${r.stock_disponible})</option>`
        ).join('');

        const div = document.createElement('div');
        div.className = 'fila-rep-dyn';
        div.style.cssText = 'display: grid; grid-template-columns: 1fr 90px 38px; gap: 8px; align-items: center;';
        div.innerHTML = `
            <select name="${fieldPrefix}[${idx}][sku]" class="input-control" onchange="recalcularTotalPres()" required>
                <option value="">Selecciona repuesto disponible...</option>
                ${opts}
            </select>
            <input type="number" name="${fieldPrefix}[${idx}][cantidad]" min="1" value="1" class="input-control code-mono" oninput="recalcularTotalPres()" required />
            <button type="button" class="btn btn-danger-outline btn-sm" style="height: 40px; padding: 0;" onclick="this.parentElement.remove(); recalcularTotalPres();">×</button>
        `;
        cont.appendChild(div);
        recalcularTotalPres();
    }

    function recalcularTotalPres() {
        const mo = parseFloat(document.getElementById('mo_bs')?.value) || 0;
        let repTotal = 0;
        document.querySelectorAll('#lineasPresContainer .fila-rep-dyn').forEach(row => {
            const sel = row.querySelector('select');
            const cant = parseInt(row.querySelector('input')?.value, 10) || 0;
            const precio = parseFloat(sel?.options[sel.selectedIndex]?.dataset?.precio || '0');
            repTotal += precio * cant;
        });
        const lbl = document.getElementById('lblTotalPresBs');
        if (lbl) lbl.textContent = `Bs. ${(mo + repTotal).toFixed(2)}`;
    }
</script>
@endpush
