@extends('layouts.app')

@section('title', 'Ensamblaje ' . $orden->codigo_ord . ' — Taller | InfoMeta')
@section('breadcrumb-parent', 'Módulo técnico › Tablero de Órdenes')
@section('breadcrumb-current', $orden->codigo_ord . ($orden->estado_tecnico === 'Control de Calidad' ? ' › Control de Calidad' : ''))

@section('content')
    @php
        $sal = $orden->salidasComerciales->first();
        $porcentajeSeries = $progresoSeries['total_requeridos'] > 0
            ? (int) round(($progresoSeries['total_registrados'] / $progresoSeries['total_requeridos']) * 100)
            : 100;
        $checklistGuardado = $intervencion?->checklist_calidad_json ?? [];
    @endphp

    <style>
        .eqa-item-row {
            padding: 13px 0;
            border-bottom: 1px solid #EEF2F6;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            flex-wrap: wrap;
        }
        .eqa-item-row:last-child { border-bottom: none; }
        .eqa-toggle-group { display: inline-flex; gap: 6px; flex-shrink: 0; }
        .eqa-toggle-btn {
            height: 32px;
            padding: 0 11px;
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
    </style>

    <div class="page-header">
        <div class="page-title-group">
            <span class="page-eyebrow" style="color: #2563EB;">PANEL DEL TÉCNICO</span>
            <h1 class="page-title">
                Orden <span class="code-mono" style="font-size: 26px; color: var(--primary);">{{ $orden->codigo_ord }}</span>
                — {{ $orden->cliente?->nombre_razon_social }}
            </h1>
            <p class="page-subtitle">
                Estado Técnico: <strong>{{ $orden->estado_tecnico }}</strong> ·
                Estado Financiero: <strong>{{ $orden->estado_financiero }}</strong> {{ $sal ? '(' . $sal->codigo_sal . ')' : '(Stock reservado)' }} ·
                Entrega: <strong>{{ $orden->estado_entrega }}</strong>
            </p>
        </div>
        <div class="header-actions">
            <a href="{{ route('taller.dashboard') }}" class="btn btn-secondary">← Volver al Tablero</a>
        </div>
    </div>

    <!-- KPIs de la Orden en Taller -->
    <section class="kpi-grid">
        <div class="kpi-card">
            <div class="kpi-info">
                <span class="kpi-label">Trazabilidad S/N + Foto WebP</span>
                <span class="kpi-value">{{ $progresoSeries['total_registrados'] }} / {{ $progresoSeries['total_requeridos'] }}</span>
                <span class="kpi-meta {{ $progresoSeries['completo'] ? 'positive' : 'warning' }}">
                    {{ $progresoSeries['completo'] ? '100% de series y fotos completadas' : 'Obligatorio antes de finalizar' }}
                </span>
            </div>
            <div class="kpi-icon {{ $progresoSeries['completo'] ? 'green' : 'amber' }}">{{ $porcentajeSeries }}%</div>
        </div>

        <div class="kpi-card">
            <div class="kpi-info">
                <span class="kpi-label">Técnico Responsable</span>
                <span class="kpi-value" style="font-size: 19px;">
                    {{ $intervencion?->tecnico?->nombre_completo ?? 'Sin asignar aún' }}
                </span>
                <span class="kpi-meta">
                    {{ $intervencion ? 'Inicio: ' . $intervencion->fecha_inicio->format('d/m/Y H:i') : 'En espera de toma de orden' }}
                </span>
            </div>
            <div class="kpi-icon blue">TEC</div>
        </div>

        <div class="kpi-card">
            <div class="kpi-info">
                <span class="kpi-label">Dictamen Control de Calidad</span>
                <span class="kpi-value" style="font-size: 19px; color: {{ $intervencion?->resultado_calidad === 'Control Aprobado' ? 'var(--success-text)' : 'var(--warning-accent)' }};">
                    {{ $intervencion?->resultado_calidad ?? 'Pendiente de evaluación' }}
                </span>
                <span class="kpi-meta">{{ $evidencias->count() }} evidencias WebP almacenadas</span>
            </div>
            <div class="kpi-icon {{ $intervencion?->resultado_calidad === 'Control Aprobado' ? 'green' : 'amber' }}">QA</div>
        </div>
    </section>

    <!-- PASO 1: INICIAR ENSAMBLAJE -->
    @if ($orden->estado_tecnico === 'Pendiente')
        <section class="card">
            <div class="toolbar">
                <div>
                    <span class="cell-main" style="font-size: 15px;">Verificación de Recepción Física en Taller e Inicio</span>
                    <span class="cell-sub">Confirma que recibiste físicamente todos los componentes antes de asignar la orden a tu cuenta.</span>
                </div>
            </div>
            <form method="POST" action="{{ route('taller.ensamblajes.iniciar', $orden->codigo_ord) }}" class="card-body" style="display: flex; flex-direction: column; gap: 16px;">
                @csrf
                <label style="display: flex; align-items: center; gap: 10px; font-size: 13.5px; font-weight: 600; cursor: pointer;">
                    <input type="checkbox" name="recepcion_verificada" value="1" required style="width: 18px; height: 18px;" />
                    <span>Confirmo haber verificado la recepción física de las piezas listadas abajo para iniciar el ensamblaje.</span>
                </label>
                <div>
                    <button type="submit" class="btn btn-primary">Iniciar Ensamblaje y Asignar a Mi Estación</button>
                </div>
            </form>
        </section>
    @endif

    <!-- HANDOFF MÓVIL QR + REGISTRO DE SERIES -->
    @if ($esTecnicoAsignado && $enCurso && $urlHandoff)
        <div class="form-grid-2" style="align-items: start;">
            <!-- Tarjeta QR Handoff Móvil -->
            <section class="card">
                <div class="toolbar">
                    <div>
                        <span class="cell-main" style="font-size: 15px;">Registro Móvil por Código QR</span>
                        <span class="cell-sub">Escanea desde tu celular para fotografiar etiquetas S/N con la cámara trasera (vigencia 30 min).</span>
                    </div>
                </div>
                <div class="card-body" style="display: flex; align-items: center; gap: 20px; flex-wrap: wrap;">
                    <div style="border: 1px solid var(--border-light); border-radius: var(--radius-md); padding: 8px; background: #FFFFFF;">
                        {!! $qrSvg !!}
                    </div>
                    <div style="flex: 1; min-width: 210px; display: flex; flex-direction: column; gap: 10px;">
                        <p style="font-size: 12.5px; color: var(--text-secondary); line-height: 1.5;">
                            El enlace está firmado criptográficamente y vinculado de forma exclusiva a tu usuario. Toda foto se comprimirá automáticamente a <strong>WebP &lt; 500 KB</strong>.
                        </p>
                        <div style="display: flex; gap: 8px; flex-wrap: wrap;">
                            <a href="{{ $urlHandoff }}" target="_blank" class="btn btn-primary btn-sm">
                                Abrir vista móvil
                            </a>
                            <a href="{{ route('taller.ensamblajes.show', $orden->codigo_ord) }}" class="btn btn-secondary btn-sm">
                                Regenerar QR
                            </a>
                        </div>
                    </div>
                </div>
            </section>

            <!-- Registro directo desde Estación (Lector HID + Archivo) -->
            <section class="card">
                <div class="toolbar">
                    <div>
                        <span class="cell-main" style="font-size: 15px;">Registrar S/N y Etiqueta desde Estación</span>
                        <span class="cell-sub">Compatible con pistola lectora de códigos de barras HID.</span>
                    </div>
                </div>
                <form method="POST" action="{{ route('taller.ensamblajes.series.store', $orden->codigo_ord) }}" enctype="multipart/form-data" class="card-body" style="display: flex; flex-direction: column; gap: 14px;">
                    @csrf
                    <div class="form-group">
                        <label class="form-label">Componente Serializado Pendiente *</label>
                        <select id="desk_sku" name="sku" class="input-control" onchange="mostrarSugerenciasSn()" required>
                            @foreach ($progresoSeries['items'] as $it)
                                @if ($it['requiere_serie'] && $it['pendientes'] > 0)
                                    <option value="{{ $it['sku'] }}">
                                        {{ $it['sku'] }} — {{ $it['nombre'] }} (Faltan {{ $it['pendientes'] }} de {{ $it['cantidad_requerida'] }})
                                    </option>
                                @endif
                            @endforeach
                            @if ($progresoSeries['completo'])
                                <option value="">Todos los S/N obligatorios completados</option>
                            @endif
                        </select>
                    </div>

                    <div class="form-grid-2">
                        <div class="form-group">
                            <label class="form-label">Número de Serie (S/N) *</label>
                            <input id="desk_sn" type="text" name="numero_serie" list="listaSeriesDisponibles" class="input-control code-mono" placeholder="Escanear S/N..." required @disabled($progresoSeries['completo']) />
                            <datalist id="listaSeriesDisponibles"></datalist>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Foto Etiqueta S/N (&lt; 500 KB WebP) *</label>
                            <input type="file" name="foto_etiqueta" accept="image/*" class="input-control" style="padding-top: 7px;" required @disabled($progresoSeries['completo']) />
                        </div>
                    </div>

                    <div style="display: flex; justify-content: flex-end;">
                        <button type="submit" class="btn btn-primary btn-sm" @disabled($progresoSeries['completo'])>
                            Registrar S/N y Comprimir WebP
                        </button>
                    </div>
                </form>
            </section>
        </div>
    @endif

    <!-- LISTADO DE COMPONENTES Y SERIES REGISTRADAS -->
    <section class="card">
        <div class="toolbar">
            <span class="cell-main" style="font-size: 15px;">Componentes de la Orden y Trazabilidad S/N</span>
        </div>
        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>SKU</th>
                        <th>Componente</th>
                        <th>Cant.</th>
                        <th>Control Serie</th>
                        <th>Series y Etiquetas Registradas</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($progresoSeries['items'] as $item)
                        <tr>
                            <td><span class="code-mono">{{ $item['sku'] }}</span></td>
                            <td>
                                <span class="cell-main">{{ $item['nombre'] }}</span>
                                <span class="cell-sub">{{ $item['marca'] }}</span>
                            </td>
                            <td><strong>{{ $item['cantidad_requerida'] }}</strong></td>
                            <td>
                                @if (! $item['requiere_serie'])
                                    <span class="badge badge-neutral">No requiere S/N</span>
                                @elseif ($item['pendientes'] === 0)
                                    <span class="badge badge-success">● Completo ({{ $item['cantidad_requerida'] }}/{{ $item['cantidad_requerida'] }})</span>
                                @else
                                    <span class="badge badge-warning">⚠ Faltan {{ $item['pendientes'] }} de {{ $item['cantidad_requerida'] }}</span>
                                @endif
                            </td>
                            <td>
                                @if (! empty($item['unidades_registradas']))
                                    <div style="display: flex; gap: 8px; flex-wrap: wrap;">
                                        @foreach ($item['unidades_registradas'] as $uni)
                                            <a
                                                href="{{ asset('storage/' . $uni->url_foto_etiqueta) }}"
                                                target="_blank"
                                                class="badge badge-info code-mono"
                                                style="text-decoration: none;"
                                                title="Abrir foto WebP de etiqueta"
                                            >
                                                S/N: {{ $uni->numero_serie }} · Ver WebP
                                            </a>
                                        @endforeach
                                    </div>
                                @else
                                    <span class="cell-sub">—</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>

    <!-- AVANCE DE FASES, CHECKLIST QA Y CIERRE -->
    @if ($esTecnicoAsignado && $enCurso)
        <div class="form-grid-2" style="align-items: start;">
            <!-- Panel de Avance y Checklist QA -->
            <section class="card" style="border-color: #DEE4EC;">
                <div class="toolbar" style="border-bottom: 1px solid #DEE4EC;">
                    <div>
                        <span class="cell-main" style="font-size: 15.5px; color: #172235;">Progreso de Fases y Control de Calidad</span>
                        <span class="cell-sub">Pruebas obligatorias antes del cierre técnico</span>
                    </div>
                    <span id="eqaPillCount" style="padding: 4px 10px; border-radius: 9999px; background: #FFF8EB; color: #96651D; font-size: 12px; font-weight: 700;">
                        0/5 aprobadas
                    </span>
                </div>
                <form id="formFaseEnsamblaje" method="POST" action="{{ route('taller.ensamblajes.fase.update', $orden->codigo_ord) }}" class="card-body" style="display: flex; flex-direction: column; gap: 14px;">
                    @csrf
                    @method('PUT')

                    <div class="form-group">
                        <label class="form-label">Fase Actual del Trabajo *</label>
                        <select name="estado_tecnico" class="input-control" required>
                            <option value="En Ensamblaje" @selected($orden->estado_tecnico === 'En Ensamblaje')>1. En Ensamblaje Físico</option>
                            <option value="Instalación de Programas" @selected($orden->estado_tecnico === 'Instalación de Programas')>2. Instalación de Programas y Drivers</option>
                            <option value="Control de Calidad" @selected($orden->estado_tecnico === 'Control de Calidad')>3. Control de Calidad</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label class="form-label">Actividades Realizadas</label>
                        <textarea name="actividades_realizadas" rows="2" class="input-control">{{ old('actividades_realizadas', $intervencion?->actividades_realizadas) }}</textarea>
                    </div>

                    <div class="form-group">
                        <label class="form-label">Programas y Drivers Instalados</label>
                        <textarea name="programas_instalados" rows="2" class="input-control" placeholder="Ej. Windows 11 Pro, BIOS v3205, Drivers Chipset AMD / NVIDIA...">{{ old('programas_instalados', $intervencion?->programas_instalados) }}</textarea>
                    </div>

                    <div class="form-group">
                        <label class="form-label">Incidencias Técnicas (opcional)</label>
                        <textarea name="incidencias" rows="2" class="input-control" placeholder="Registra cualquier observación durante el armado...">{{ old('incidencias', $intervencion?->incidencias) }}</textarea>
                    </div>

                    <div style="padding: 12px 16px; background: #FFFFFF; border: 1px solid #DEE4EC; border-radius: 10px;">
                        <div style="font-size: 13px; font-weight: 700; color: #172235; margin-bottom: 6px;">Lista de verificación de calidad</div>
                        @foreach ($checklistDefinicion as $key => $label)
                            @php
                                $estaOk = ! empty($checklistGuardado[$key]);
                            @endphp
                            <div class="eqa-item-row">
                                <span style="font-size: 13px; font-weight: 500; color: #172235; flex: 1; min-width: 180px;">{{ $label }}</span>
                                <input type="hidden" class="js-eqa-input" data-key="{{ $key }}" name="checklist[{{ $key }}]" value="{{ $estaOk ? '1' : '' }}" @disabled(! $estaOk) />
                                <div class="eqa-toggle-group">
                                    <button type="button" class="eqa-toggle-btn js-eqa-btn {{ $estaOk ? 'ok-active' : '' }}" data-key="{{ $key }}" data-val="ok">✓ Aprobado</button>
                                    <button type="button" class="eqa-toggle-btn js-eqa-btn" data-key="{{ $key }}" data-val="fail">Fallido</button>
                                </div>
                            </div>
                        @endforeach
                    </div>

                    <div class="form-group">
                        <label class="form-label">Dictamen de Control de Calidad</label>
                        <select id="eqaResultadoSelect" name="resultado_calidad" class="input-control">
                            <option value="">En evaluación...</option>
                            <option value="Control Aprobado" @selected($intervencion?->resultado_calidad === 'Control Aprobado')>Control Aprobado</option>
                            <option value="Requiere Correcciones" @selected($intervencion?->resultado_calidad === 'Requiere Correcciones')>Requiere Correcciones</option>
                        </select>
                    </div>

                    <div style="display: flex; justify-content: flex-end;">
                        <button type="submit" class="btn btn-secondary">Guardar Pruebas y Avance</button>
                    </div>
                </form>
            </section>

            <!-- Foto general opcional + Finalizar Ensamblaje -->
            <div style="display: flex; flex-direction: column; gap: 18px;">
                <section class="card" style="border-color: #DEE4EC;">
                    <div class="toolbar">
                        <div>
                            <span class="cell-main" style="font-size: 15px;">Evidencia General de Armado (Opcional)</span>
                            <span class="cell-sub">Foto panorámica del cableado o equipo encendido (no reemplaza las fotos S/N).</span>
                        </div>
                    </div>
                    <form method="POST" action="{{ route('taller.ensamblajes.foto-trabajo.store', $orden->codigo_ord) }}" enctype="multipart/form-data" class="card-body" style="display: flex; gap: 10px; align-items: center; flex-wrap: wrap;">
                        @csrf
                        <input type="file" name="foto_trabajo" accept="image/*" class="input-control" style="flex: 1; padding-top: 7px;" required />
                        <button type="submit" class="btn btn-secondary btn-sm">Subir WebP</button>
                    </form>
                </section>

                <section class="card" style="border-color: #DEE4EC;">
                    <div class="toolbar">
                        <div>
                            <span class="cell-main" style="font-size: 15px;">Finalizar Ensamblaje</span>
                            <span class="cell-sub">Requiere 100% de S/N + fotos WebP y dictamen «Control Aprobado».</span>
                        </div>
                    </div>
                    <form method="POST" action="{{ route('taller.ensamblajes.finalizar', $orden->codigo_ord) }}" class="card-body" style="display: flex; flex-direction: column; gap: 14px;">
                        @csrf
                        @if (! $progresoSeries['completo'])
                            <div class="banner-warning">
                                <strong>Trazabilidad pendiente:</strong> Faltan números de serie y fotografías de etiqueta por registrar ({{ $progresoSeries['total_registrados'] }}/{{ $progresoSeries['total_requeridos'] }}).
                            </div>
                        @elseif ($intervencion?->resultado_calidad !== 'Control Aprobado')
                            <div class="banner-warning">
                                <strong>Control de calidad pendiente:</strong> Aprueba las 5 pruebas del checklist y guarda el dictamen «Control Aprobado» antes de finalizar.
                            </div>
                        @else
                            <div style="background: #EAF8F0; border: 1px solid #BDE3CD; border-radius: 8px; padding: 12px 14px; color: #157448; font-size: 13px; font-weight: 600;">
                                ✓ Control Aprobado · Todas las pruebas y series están completas para finalizar.
                            </div>
                        @endif

                        <div class="form-group">
                            <label class="form-label">Nota técnica de cierre (se incluirá en el reporte)</label>
                            <textarea name="observaciones_cierre" rows="2" class="input-control" placeholder="Equipo probado y embalado listo para recepción de mostrador..."></textarea>
                        </div>

                        <button
                            type="submit"
                            class="btn btn-primary"
                            @disabled(! $progresoSeries['completo'] || $intervencion?->resultado_calidad !== 'Control Aprobado')
                            style="{{ (! $progresoSeries['completo'] || $intervencion?->resultado_calidad !== 'Control Aprobado') ? 'opacity: 0.5; cursor: not-allowed;' : 'background: #2563EB; border-color: #2563EB;' }}"
                        >
                            ✓ Finalizar Trabajo Técnico
                        </button>
                    </form>
                </section>
            </div>
        </div>
    @endif

    <!-- GALERÍA DE EVIDENCIAS WEBP -->
    <section class="card">
        <div class="toolbar">
            <span class="cell-main" style="font-size: 15px;">Galería de Evidencias Fotográficas WebP (&lt; 500 KB)</span>
            <span class="badge badge-neutral">{{ $evidencias->count() }} fotos</span>
        </div>
        <div class="card-body">
            @if ($evidencias->isEmpty())
                <p style="font-size: 13px; color: var(--text-muted); text-align: center;">Aún no se cargaron fotografías en esta orden.</p>
            @else
                <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(190px, 1fr)); gap: 14px;">
                    @foreach ($evidencias as $ev)
                        <a href="{{ asset('storage/' . $ev->ruta_archivo_webp) }}" target="_blank" style="text-decoration: none; border: 1px solid var(--border-light); border-radius: var(--radius-md); overflow: hidden; background: var(--bg-subtle); display: flex; flex-direction: column;">
                            <img src="{{ asset('storage/' . $ev->ruta_archivo_webp) }}" alt="{{ $ev->tipo_foto }}" style="width: 100%; height: 130px; object-fit: cover;" />
                            <div style="padding: 8px 10px;">
                                <span class="cell-main" style="font-size: 12px;">{{ $ev->tipo_foto }}</span>
                                <span class="code-mono" style="font-size: 11px;">{{ $ev->peso_kb }} KB · WebP</span>
                            </div>
                        </a>
                    @endforeach
                </div>
            @endif
        </div>
    </section>
@endsection

@push('scripts')
@php
    $seriesDispPorSkuJs = $seriesDisponiblesPorSku->map(fn ($col) => $col->pluck('numero_serie')->values());
@endphp
<script>
    const seriesDispPorSku = {!! json_encode($seriesDispPorSkuJs, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!};

    function mostrarSugerenciasSn() {
        const sku = document.getElementById('desk_sku')?.value;
        const dl = document.getElementById('listaSeriesDisponibles');
        if (!dl) return;
        const lista = (sku && seriesDispPorSku[sku]) ? seriesDispPorSku[sku] : [];
        dl.innerHTML = lista.map(sn => `<option value="${sn}"></option>`).join('');
    }
    mostrarSugerenciasSn();

    (function () {
        const btns = document.querySelectorAll('.js-eqa-btn');
        if (!btns.length) return;

        function actualizarEqa() {
            const inputs = Array.from(document.querySelectorAll('.js-eqa-input'));
            const total = inputs.length;
            const okCount = inputs.filter(i => !i.disabled && i.value === '1').length;
            const failCount = document.querySelectorAll('.js-eqa-btn.fail-active').length;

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

            const sel = document.getElementById('eqaResultadoSelect');
            if (sel) {
                if (okCount === total) sel.value = 'Control Aprobado';
                else if (failCount > 0) sel.value = 'Requiere Correcciones';
            }
        }

        btns.forEach(function (b) {
            b.addEventListener('click', function () {
                const k = this.dataset.key;
                const val = this.dataset.val;
                const inp = document.querySelector('.js-eqa-input[data-key="' + k + '"]');
                const pair = document.querySelectorAll('.js-eqa-btn[data-key="' + k + '"]');

                pair.forEach(p => p.classList.remove('ok-active', 'fail-active'));
                if (val === 'ok') {
                    this.classList.add('ok-active');
                    if (inp) { inp.disabled = false; inp.value = '1'; }
                } else {
                    this.classList.add('fail-active');
                    if (inp) { inp.disabled = true; inp.value = ''; }
                }
                actualizarEqa();
            });
        });

        actualizarEqa();
    })();
</script>
@endpush
