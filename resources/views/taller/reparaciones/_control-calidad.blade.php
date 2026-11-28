@php
    $presAprobados = $reparacion->presupuestos->where('estado', 'Aprobado');
    $ultimoAprobado = $presAprobados->sortByDesc('id_presupuesto')->first();
    $totalAprobadoBs = (float) ($resumenFinRep['total_bs'] ?? 0);
    $saldoPendienteBs = (float) ($resumenFinRep['saldo_bs'] ?? 0);
    $abonadoBs = (float) ($resumenFinRep['abonado_bs'] ?? 0);

    $verAprobStr = $ultimoAprobado
        ? (str_starts_with(strtolower((string) $ultimoAprobado->version), 'v') ? $ultimoAprobado->version : ('v' . $ultimoAprobado->version))
        : 'v1';

    $estadoFinResultante = $reparacion->es_sin_cargo
        ? 'Sin Cargo'
        : ($abonadoBs >= ($totalAprobadoBs - 0.05) && $totalAprobadoBs > 0
            ? 'Pagada'
            : ($abonadoBs > 0 ? 'Anticipo Recibido' : 'Pendiente de Cobro'));

    $repuestosReqSerie = $detallesAprobados->filter(fn ($d) => (bool) $d->producto?->requiere_serie);
    $totalSeriesReq = $repuestosReqSerie->count();
    $totalSeriesOk = $repuestosReqSerie->filter(fn ($d) => ! empty($d->numero_serie_asignado))->count();
    $seriesCompletas = $totalSeriesOk >= $totalSeriesReq;

    $qaPreAprobado = ($intervencion?->resultado_calidad === 'Control Aprobado');
    $qaPreFallido = ($intervencion?->resultado_calidad === 'Requiere Correcciones');

    $pruebasQa = [
        [
            'id' => 'p1',
            'titulo' => '1. Encendido y estabilidad de voltajes / alimentación',
            'desc' => 'Verificación de encendido limpio, rails de voltaje estables y ausencia de reinicios inesperados.',
        ],
        [
            'id' => 'p2',
            'titulo' => '2. Componentes reconocidos en BIOS / UEFI',
            'desc' => 'Detección íntegra de procesador, módulos de memoria RAM, unidades de almacenamiento y repuestos instalados.',
        ],
        [
            'id' => 'p3',
            'titulo' => '3. Temperaturas dentro de parámetros bajo carga',
            'desc' => 'Monitoreo térmico en reposo y prueba de estrés sostenido sin thermal throttling.',
        ],
        [
            'id' => 'p4',
            'titulo' => '4. Flujo de aire y ventiladores / refrigeración',
            'desc' => 'Rotación correcta de ventiladores, limpieza interna y verificación de pasta/disipación térmica.',
        ],
        [
            'id' => 'p5',
            'titulo' => '5. Puertos USB, video y cableado interno',
            'desc' => 'Prueba funcional de salidas de video, puertos USB, red, audio y orden seguro del cableado.',
        ],
        [
            'id' => 'p6',
            'titulo' => '6. Arranque del sistema operativo y estabilidad general',
            'desc' => 'Inicio estable del sistema operativo, controladores operativos y validación de la falla original resuelta.',
        ],
    ];

    $qaConfig = [
        'codigo' => $reparacion->codigo_rep,
        'seriesCompletas' => $seriesCompletas,
        'preAprobado' => $qaPreAprobado,
        'preFallido' => $qaPreFallido,
        'totalPruebas' => count($pruebasQa),
    ];
    $qaConfigJson = json_encode($qaConfig, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT);
@endphp

<style>
    .qa-header {
        display: flex;
        align-items: flex-start;
        justify-content: space-between;
        gap: 16px;
        flex-wrap: wrap;
    }

    .qa-sum-card {
        background-color: #FFFFFF;
        border: 1px solid #DEE4EC;
        border-radius: 12px;
        overflow: hidden;
        box-shadow: var(--shadow-card);
    }

    .qa-sum-top {
        padding: 18px 22px;
        border-bottom: 1px solid #EEF2F6;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 14px;
        flex-wrap: wrap;
    }

    .qa-sum-mid {
        padding: 18px 22px;
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        gap: 16px;
    }

    .qa-sum-strip {
        background-color: #F8FAFC;
        border-top: 1px solid #EEF2F6;
        padding: 13px 22px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 14px;
        flex-wrap: wrap;
        font-size: 12.5px;
        color: #475569;
    }

    .qa-grid {
        display: grid;
        grid-template-columns: minmax(0, 1fr) 390px;
        gap: 20px;
        align-items: start;
    }

    .qa-card {
        background-color: #FFFFFF;
        border: 1px solid #DEE4EC;
        border-radius: 12px;
        padding: 23px;
        display: flex;
        flex-direction: column;
        gap: 16px;
        box-shadow: var(--shadow-card);
    }

    .qa-list-head {
        padding-bottom: 14px;
        border-bottom: 1px solid #DEE4EC;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        flex-wrap: wrap;
    }

    .qa-test-row {
        padding: 14px 0;
        border-bottom: 1px solid #EEF2F6;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 14px;
        flex-wrap: wrap;
    }

    .qa-test-row:last-child {
        border-bottom: none;
        padding-bottom: 4px;
    }

    .qa-test-title {
        font-size: 13.5px;
        font-weight: 600;
        color: #172235;
    }

    .qa-test-desc {
        font-size: 11.5px;
        color: #637085;
        margin-top: 2px;
        line-height: 1.4;
    }

    .qa-toggle-group {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        flex-shrink: 0;
    }

    .qa-toggle-btn {
        height: 32px;
        padding: 0 12px;
        border-radius: 7px;
        border: 1px solid #DEE4EC;
        background-color: #FFFFFF;
        color: #637085;
        font-family: var(--font-sans);
        font-size: 12px;
        font-weight: 600;
        cursor: pointer;
        transition: all 0.15s ease;
    }

    .qa-toggle-btn:hover {
        background-color: #F8FAFC;
    }

    .qa-toggle-btn.aprobado-active {
        background-color: #EAF8F0;
        border-color: #BDE3CD;
        color: #157448;
    }

    .qa-toggle-btn.fallido-active {
        background-color: #FEF2F2;
        border-color: #FECACA;
        color: #B91C1C;
    }

    .qa-result-box {
        border-radius: 10px;
        padding: 15px 16px;
        display: flex;
        flex-direction: column;
        gap: 4px;
        border: 1px solid #FDE68A;
        background-color: #FFF8EB;
        color: #96651D;
    }

    .qa-result-box.ok {
        background-color: #EAF8F0;
        border-color: #BDE3CD;
        color: #157448;
    }

    .qa-result-box.fail {
        background-color: #FEF2F2;
        border-color: #FECACA;
        color: #B91C1C;
    }

    .qa-footer-bar {
        border-top: 1px solid #DEE4EC;
        padding-top: 15px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 14px;
        flex-wrap: wrap;
    }

    .qa-btn-finish {
        height: 42px;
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
        gap: 7px;
        transition: opacity 0.15s ease, background-color 0.15s ease;
    }

    .qa-btn-finish:hover:not(:disabled) {
        background-color: #1D4ED8;
    }

    .qa-btn-finish:disabled {
        opacity: 0.45;
        cursor: not-allowed;
    }

    @media (max-width: 1100px) {
        .qa-grid {
            grid-template-columns: 1fr;
        }
        .qa-sum-mid {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
    }

    @media (max-width: 640px) {
        .qa-sum-mid {
            grid-template-columns: 1fr;
        }
    }
</style>

{{-- 1. Cabecera Control de Calidad --}}
<header class="qa-header">
    <div>
        <span style="font-size: 11px; font-weight: 600; letter-spacing: 1.2px; color: #2563EB; text-transform: uppercase; display: block; margin-bottom: 4px;">
            PANEL DEL TÉCNICO
        </span>
        <h1 style="font-size: 28px; font-weight: 700; color: #172235; line-height: 1.2; margin: 0;">
            Control de Calidad y Finalización Técnica
        </h1>
        <p style="font-size: 13px; color: #637085; margin: 5px 0 0 0;">
            Valida las pruebas obligatorias y registra el cierre técnico de la reparación.
        </p>
    </div>

    <a href="{{ route('taller.dashboard') }}" class="rep-btn-back">
        <span>← Volver al tablero</span>
    </a>
</header>

{{-- Tarjeta Resumen Superior --}}
<section class="qa-sum-card">
    <div class="qa-sum-top">
        <div style="display: flex; align-items: center; gap: 14px; flex-wrap: wrap;">
            <span class="code-mono" style="font-size: 17px; font-weight: 700; color: #172235;">{{ $reparacion->codigo_rep }}</span>
            <span style="width: 1px; height: 24px; background: #DEE4EC;" aria-hidden="true"></span>
            <span style="font-size: 15px; font-weight: 600; color: #172235;">Servicio Técnico · {{ $reparacion->equipo_descripcion }}</span>
        </div>

        <div style="display: inline-flex; align-items: center; gap: 8px; flex-wrap: wrap;">
            <span style="padding: 5px 11px; border-radius: 9999px; background: #EAF8F0; color: #157448; font-size: 12px; font-weight: 600;">
                @if ($reparacion->es_sin_cargo)
                    Sin Cargo
                @else
                    Presupuesto aprobado ({{ $verAprobStr }} · Bs. {{ number_format($totalAprobadoBs, 2, ',', '.') }})
                @endif
            </span>
            <span style="display: inline-flex; align-items: center; gap: 6px; padding: 5px 11px; border-radius: 9999px; background: #EFF6FF; border: 1px solid #BFDBFE; color: #1D4ED8; font-size: 12px; font-weight: 600;">
                <span>●</span>
                <span>Control de Calidad</span>
            </span>
        </div>
    </div>

    <div class="qa-sum-mid">
        <div>
            <div class="rep-sum-kicker">CLIENTE</div>
            <div class="rep-sum-val">{{ $reparacion->cliente?->nombre_razon_social ?? '—' }}</div>
            <div class="rep-sum-meta">{{ ($reparacion->cliente?->tipo_documento ?: 'CI') . ': ' . ($reparacion->cliente?->ci_nit ?? '—') }}</div>
        </div>
        <div>
            <div class="rep-sum-kicker">EQUIPO</div>
            <div class="rep-sum-val">{{ $reparacion->equipo_descripcion }}</div>
        </div>
        <div>
            <div class="rep-sum-kicker">TÉCNICO RESPONSABLE</div>
            <div class="rep-sum-val">{{ $reparacion->tecnico?->nombre_completo ?? Auth::user()->nombre_completo }}</div>
        </div>
        <div>
            <div class="rep-sum-kicker">INICIO DE INTERVENCIÓN</div>
            <div class="rep-sum-val code-mono" style="font-size: 13px;">{{ ($intervencion?->fecha_inicio ?? $reparacion->fecha_ingreso)?->format('d/m/Y · H:i') ?? '—' }}</div>
        </div>
    </div>

    <div class="qa-sum-strip">
        <div style="min-width: 0; flex: 1;">
            <strong>Trabajo realizado:</strong>
            {{ \Illuminate\Support\Str::limit($intervencion?->actividades_realizadas ?: ($reparacion->diagnostico ?: 'Intervención técnica registrada en taller.'), 140) }}
        </div>
        @if ($detallesAprobados->isNotEmpty())
            <div style="display: inline-flex; align-items: center; gap: 6px; flex-wrap: wrap;">
                @foreach ($detallesAprobados as $det)
                    <span class="code-mono" style="padding: 4px 9px; border-radius: 9999px; background: #FFFFFF; border: 1px solid #DEE4EC; font-size: 11px; font-weight: 600; color: #172235;">
                        {{ $det->cantidad }}× {{ $det->sku }} · {{ $det->numero_serie_asignado ? ('S/N: ' . $det->numero_serie_asignado) : 'Sin S/N' }}
                    </span>
                @endforeach
            </div>
        @endif
    </div>
</section>

{{-- Alerta si faltan S/N en repuestos serializados --}}
@if (! $seriesCompletas)
    <section class="qa-card" style="border-color: #FDE68A; background: #FFFBEB;">
        <div style="font-size: 13.5px; font-weight: 700; color: #92400E;">
            Faltan números de serie por vincular ({{ $totalSeriesOk }}/{{ $totalSeriesReq }} completos)
        </div>
        <div style="display: flex; flex-direction: column; gap: 10px;">
            @foreach ($repuestosReqSerie as $detRep)
                @if (! $detRep->numero_serie_asignado)
                    <form method="POST" action="{{ route('taller.reparaciones.repuestos.serie', [$reparacion->codigo_rep, $detRep->id_detalle]) }}" enctype="multipart/form-data" style="display: flex; gap: 8px; align-items: center; flex-wrap: wrap;">
                        @csrf
                        <span class="code-mono" style="font-size: 12px; font-weight: 700; color: #172235;">{{ $detRep->sku }} — {{ $detRep->producto?->nombre }}</span>
                        <input type="text" name="numero_serie" list="dl_qa_{{ $detRep->id_detalle }}" class="rep-input code-mono" style="width: 170px; height: 34px;" placeholder="S/N..." required />
                        <datalist id="dl_qa_{{ $detRep->id_detalle }}">
                            @foreach ($seriesPorSku->get($detRep->sku, collect()) as $u)
                                <option value="{{ $u->numero_serie }}"></option>
                            @endforeach
                        </datalist>
                        <input type="file" name="foto_etiqueta" accept="image/*" class="rep-input" style="width: 210px; height: 34px; padding-top: 4px;" required />
                        <button type="submit" class="rep-btn-primary" style="height: 34px; padding: 0 14px; font-size: 12px;">Asignar S/N</button>
                    </form>
                @endif
            @endforeach
        </div>
    </section>
@endif

{{-- 2. Layout en 2 Columnas (1fr / 390px) --}}
<div class="qa-grid">
    {{-- Columna Izquierda: Lista de verificación de calidad --}}
    <section class="qa-card">
        <div class="qa-list-head">
            <div>
                <h2 style="font-size: 16px; font-weight: 600; color: #172235; margin: 0;">Lista de verificación de calidad</h2>
                <p style="font-size: 12px; color: #637085; margin: 3px 0 0 0;">Pruebas obligatorias antes del cierre técnico</p>
            </div>
            <span id="qaCounterPill" style="padding: 5px 11px; border-radius: 9999px; background: #FFF8EB; color: #96651D; font-size: 12px; font-weight: 700;">
                0/6 aprobadas
            </span>
        </div>

        <div id="qaTestsList">
            @foreach ($pruebasQa as $pr)
                <div class="qa-test-row" data-test-id="{{ $pr['id'] }}">
                    <div style="min-width: 0; flex: 1;">
                        <div class="qa-test-title">{{ $pr['titulo'] }}</div>
                        <div class="qa-test-desc">{{ $pr['desc'] }}</div>
                    </div>
                    <div class="qa-toggle-group">
                        <button type="button" class="qa-toggle-btn js-qa-toggle" data-test="{{ $pr['id'] }}" data-val="aprobado">
                            ✓ Aprobado
                        </button>
                        <button type="button" class="qa-toggle-btn js-qa-toggle" data-test="{{ $pr['id'] }}" data-val="fallido">
                            Fallido
                        </button>
                    </div>
                </div>
            @endforeach
        </div>

        <div class="rep-field" style="border-top: 1px solid #EEF2F6; padding-top: 14px;">
            <label for="qaObservacionesCierre" class="rep-label">Nota técnica del cierre (se incluirá en el reporte)</label>
            <textarea
                id="qaObservacionesCierre"
                class="rep-textarea"
                style="background: #F8FAFC; border-color: #DEE4EC; min-height: 82px;"
                placeholder="Registra observaciones finales, recomendaciones de uso o notas de prueba para el reporte del cliente..."
            >{{ old('observaciones_cierre', $intervencion?->observaciones_cierre) }}</textarea>
        </div>
    </section>

    {{-- Columna Derecha (390px, 3 tarjetas apiladas) --}}
    <div class="rep-col-stack" style="gap: 16px;">
        {{-- Tarjeta 1: Resultado de validación --}}
        <section class="qa-card">
            <h2 style="font-size: 15.5px; font-weight: 700; color: #172235; margin: 0;">Resultado de validación</h2>

            <div id="qaResultBox" class="qa-result-box">
                <div id="qaResultTitle" style="font-size: 14px; font-weight: 700;">! Validación incompleta</div>
                <div id="qaResultSub" style="font-size: 12px;">Faltan 6 pruebas obligatorias por aprobar.</div>
            </div>

            <div style="background: #F8FAFC; border: 1px solid #EEF2F6; border-radius: 8px; padding: 11px 13px; display: flex; align-items: center; justify-content: space-between; gap: 10px; font-size: 12.5px;">
                <span style="color: #637085;">Repuestos y S/N vinculados</span>
                <strong style="color: {{ $seriesCompletas ? '#157448' : '#B65D12' }};">
                    {{ $seriesCompletas ? ('✓ ' . $totalSeriesOk . '/' . $totalSeriesReq . ' completos') : ('! ' . $totalSeriesOk . '/' . $totalSeriesReq . ' pendientes') }}
                </strong>
            </div>
        </section>

        {{-- Tarjeta 2: Evidencias --}}
        <section class="qa-card">
            <div style="display: flex; align-items: center; justify-content: space-between; gap: 10px;">
                <h2 style="font-size: 15.5px; font-weight: 700; color: #172235; margin: 0;">Evidencias</h2>
                <button
                    type="button"
                    onclick="document.getElementById('modalGaleriaIntervencion').classList.add('open')"
                    style="border: none; background: none; color: #2563EB; font-family: var(--font-sans); font-size: 12px; font-weight: 600; cursor: pointer;"
                >
                    Ver intervención ({{ $evidencias->count() }}) ›
                </button>
            </div>

            @if ($evidencias->isNotEmpty())
                <div style="display: flex; flex-direction: column; gap: 8px;">
                    @foreach ($evidencias->take(3) as $ev)
                        <a href="{{ asset('storage/' . $ev->ruta_archivo_webp) }}" target="_blank" rel="noopener" class="rep-photo-item">
                            <img src="{{ asset('storage/' . $ev->ruta_archivo_webp) }}" alt="{{ $ev->tipo_foto }}" class="rep-photo-thumb" />
                            <div style="min-width: 0;">
                                <div style="font-size: 12px; font-weight: 600; color: #172235; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;">
                                    {{ basename($ev->ruta_archivo_webp) }}
                                </div>
                                <div style="font-size: 11px; color: #167647; font-weight: 600;">
                                    {{ $ev->peso_kb }} KB · Comprimida automáticamente
                                </div>
                            </div>
                        </a>
                    @endforeach
                </div>
            @endif

            <form id="formSubirFotosQa" method="POST" action="{{ route('taller.reparaciones.foto-trabajo', $reparacion->codigo_rep) }}" enctype="multipart/form-data">
                @csrf
                <label for="inputFotosQa" class="rep-dropzone" style="padding: 13px;">
                    <span style="font-size: 12.5px; font-weight: 600; color: #2563EB;">+ Adjuntar foto de prueba (opcional)</span>
                    <span style="font-size: 11px; color: #637085;">JPG, PNG o WebP · Máx. 500 KB</span>
                    <input id="inputFotosQa" type="file" name="fotos_qa[]" multiple accept="image/*" style="display: none;" />
                </label>
            </form>
        </section>

        {{-- Tarjeta 3: Estados resultantes --}}
        <section class="qa-card">
            <div style="display: flex; align-items: center; justify-content: space-between; gap: 10px;">
                <h2 style="font-size: 15.5px; font-weight: 700; color: #172235; margin: 0;">Estados resultantes</h2>
                <span style="font-size: 10.5px; font-weight: 700; letter-spacing: 0.05em; color: #2563EB; text-transform: uppercase;">AL FINALIZAR</span>
            </div>

            <div style="display: flex; flex-direction: column; gap: 10px; font-size: 12.5px;">
                <div style="display: flex; align-items: center; justify-content: space-between;">
                    <span style="color: #637085;">Estado técnico</span>
                    <span style="padding: 4px 10px; border-radius: 9999px; background: #EAF8F0; color: #157448; font-weight: 600; font-size: 11.5px;">Lista para Entrega</span>
                </div>
                <div style="display: flex; align-items: center; justify-content: space-between;">
                    <span style="color: #637085;">Estado financiero</span>
                    @php
                        $finEsVerde = in_array($estadoFinResultante, ['Pagada', 'Sin Cargo'], true);
                    @endphp
                    <span style="padding: 4px 10px; border-radius: 9999px; background: {{ $finEsVerde ? '#EAF8F0' : '#FFF8EB' }}; color: {{ $finEsVerde ? '#157448' : '#96651D' }}; font-weight: 600; font-size: 11.5px;">
                        {{ $estadoFinResultante }}
                    </span>
                </div>
                <div style="display: flex; align-items: center; justify-content: space-between;">
                    <span style="color: #637085;">Estado de entrega</span>
                    <span style="padding: 4px 10px; border-radius: 9999px; background: #F1F5F9; color: #475569; font-weight: 600; font-size: 11.5px;">
                        {{ $reparacion->estado_entrega }}
                    </span>
                </div>
            </div>

            @if (! $reparacion->es_sin_cargo && $saldoPendienteBs > 0.01)
                <div style="background: #FFFBEB; border: 1px solid #FDE68A; border-radius: 8px; padding: 12px 14px; color: #92400E; font-size: 12px; line-height: 1.45;">
                    Al finalizar, se remite <strong>Bs. {{ number_format($saldoPendienteBs, 2, ',', '.') }}</strong> a Caja para su liquidación. El Asesor registrará la entrega tras confirmarse el pago.
                </div>
            @endif
        </section>
    </div>
</div>

{{-- 3. Barra Inferior de Acciones --}}
<div class="qa-footer-bar">
    <span style="font-size: 12.5px; color: #637085;">
        Se generará el Reporte Técnico y de Calidad de <strong class="code-mono" style="color: #172235;">{{ $reparacion->codigo_rep }}</strong> y se notificará a Caja y Ventas.
    </span>

    <div style="display: inline-flex; align-items: center; gap: 10px; flex-wrap: wrap;">
        {{-- Volver a Intervención --}}
        <form method="POST" action="{{ route('taller.reparaciones.avance', $reparacion->codigo_rep) }}">
            @csrf
            @method('PUT')
            <input type="hidden" name="estado_tecnico" value="En Reparación" />
            <button type="submit" class="rep-btn-secondary" style="height: 42px;">
                ← Volver a Intervención
            </button>
        </form>

        {{-- Guardar Pruebas --}}
        <form id="formGuardarPruebasQa" method="POST" action="{{ route('taller.reparaciones.avance', $reparacion->codigo_rep) }}">
            @csrf
            @method('PUT')
            <input type="hidden" name="estado_tecnico" value="Control de Calidad" />
            <input type="hidden" id="qaSaveObs" name="observaciones_cierre" value="" />
            <input type="hidden" id="qaSaveRes" name="resultado_calidad" value="" />
            <div id="qaSaveChecklistHidden"></div>
            <button type="submit" class="rep-btn-secondary" style="height: 42px;">
                Guardar Pruebas
            </button>
        </form>

        {{-- Finalizar Trabajo Técnico --}}
        <form id="formFinalizarQa" method="POST" action="{{ route('taller.reparaciones.finalizar', $reparacion->codigo_rep) }}">
            @csrf
            <input type="hidden" id="qaFinObs" name="observaciones_cierre" value="" />
            <input type="hidden" name="resultado_calidad" value="Control Aprobado" />
            <div id="qaFinChecklistHidden"></div>
            <button type="submit" id="btnFinalizarQa" class="qa-btn-finish" disabled>
                <span>✓ Finalizar Trabajo Técnico</span>
            </button>
        </form>
    </div>
</div>

{{-- Modal rápido galería completa de intervención --}}
<div id="modalGaleriaIntervencion" class="modal-backdrop" onclick="if (event.target === this) this.classList.remove('open')">
    <div class="modal-card" style="max-width: 680px;">
        <div class="modal-header">
            <div>
                <h2 class="modal-title">Evidencias de Intervención ({{ $evidencias->count() }})</h2>
                <p class="cell-sub">{{ $reparacion->codigo_rep }} · Imágenes comprimidas en formato WebP</p>
            </div>
            <button type="button" class="modal-close" onclick="document.getElementById('modalGaleriaIntervencion').classList.remove('open')">×</button>
        </div>
        @if ($evidencias->isEmpty())
            <p style="text-align: center; color: #637085; padding: 20px;">Aún no hay evidencias fotográficas cargadas.</p>
        @else
            <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(180px, 1fr)); gap: 12px; max-height: 60vh; overflow-y: auto;">
                @foreach ($evidencias as $ev)
                    <a href="{{ asset('storage/' . $ev->ruta_archivo_webp) }}" target="_blank" rel="noopener" style="text-decoration: none; border: 1px solid #DEE4EC; border-radius: 8px; overflow: hidden;">
                        <img src="{{ asset('storage/' . $ev->ruta_archivo_webp) }}" alt="{{ $ev->tipo_foto }}" style="width: 100%; height: 120px; object-fit: cover; display: block;" />
                        <div style="padding: 8px; font-size: 11.5px; color: #172235; font-weight: 600;">
                            {{ $ev->tipo_foto }} · {{ $ev->peso_kb }} KB
                        </div>
                    </a>
                @endforeach
            </div>
        @endif
    </div>
</div>

<script>
    (function () {
        const QA_CFG = {!! $qaConfigJson !!};
        const BACKEND_KEYS = ['diagnostico_verificado', 'ensamble_limpieza', 'puertos_perifericos', 'estabilidad_estres'];
        const TEST_IDS = ['p1', 'p2', 'p3', 'p4', 'p5', 'p6'];

        const estados = {};
        TEST_IDS.forEach(function (id) {
            estados[id] = QA_CFG.preAprobado ? 'aprobado' : null;
        });

        function renderQa() {
            let aprobadas = 0;
            let fallidas = 0;

            TEST_IDS.forEach(function (id) {
                if (estados[id] === 'aprobado') aprobadas++;
                if (estados[id] === 'fallido') fallidas++;
            });

            document.querySelectorAll('.js-qa-toggle').forEach(function (btn) {
                const tid = btn.dataset.test;
                const val = btn.dataset.val;
                btn.classList.remove('aprobado-active', 'fallido-active');
                if (estados[tid] === val) {
                    btn.classList.add(val === 'aprobado' ? 'aprobado-active' : 'fallido-active');
                }
            });

            const pill = document.getElementById('qaCounterPill');
            pill.textContent = aprobadas + '/6 aprobadas';
            if (aprobadas === 6) {
                pill.style.background = '#EAF8F0';
                pill.style.color = '#157448';
            } else if (fallidas > 0) {
                pill.style.background = '#FEF2F2';
                pill.style.color = '#B91C1C';
            } else {
                pill.style.background = '#FFF8EB';
                pill.style.color = '#96651D';
            }

            const resBox = document.getElementById('qaResultBox');
            const resTitle = document.getElementById('qaResultTitle');
            const resSub = document.getElementById('qaResultSub');
            resBox.classList.remove('ok', 'fail');

            if (aprobadas === 6) {
                resBox.classList.add('ok');
                resTitle.textContent = '✓ Control Aprobado';
                resSub.textContent = '6 de 6 pruebas obligatorias superadas.';
            } else if (fallidas > 0) {
                resBox.classList.add('fail');
                resTitle.textContent = '! Validación con fallas';
                resSub.textContent = fallidas + (fallidas === 1 ? ' prueba fallida' : ' pruebas fallidas') + ' · Corrige en Intervención antes de cerrar.';
            } else {
                const faltan = 6 - aprobadas;
                resTitle.textContent = '! Validación incompleta';
                resSub.textContent = 'Faltan ' + faltan + (faltan === 1 ? ' prueba obligatoria' : ' pruebas obligatorias') + ' por aprobar.';
            }

            const btnFin = document.getElementById('btnFinalizarQa');
            btnFin.disabled = !(aprobadas === 6 && QA_CFG.seriesCompletas);
        }

        function poblarChecklistOculto(containerId, todosAprobados) {
            const cont = document.getElementById(containerId);
            if (!cont) return;
            cont.innerHTML = '';

            // Mapear las 6 pruebas a las 4 claves backend de ReparacionService
            const mapBackend = {
                diagnostico_verificado: todosAprobados || (estados.p1 === 'aprobado' && estados.p2 === 'aprobado'),
                ensamble_limpieza: todosAprobados || (estados.p3 === 'aprobado' && estados.p4 === 'aprobado'),
                puertos_perifericos: todosAprobados || (estados.p5 === 'aprobado'),
                estabilidad_estres: todosAprobados || (estados.p6 === 'aprobado'),
            };

            BACKEND_KEYS.forEach(function (k) {
                if (mapBackend[k]) {
                    const inp = document.createElement('input');
                    inp.type = 'hidden';
                    inp.name = 'checklist[' + k + ']';
                    inp.value = '1';
                    cont.appendChild(inp);
                }
            });
        }

        document.querySelectorAll('.js-qa-toggle').forEach(function (btn) {
            btn.addEventListener('click', function () {
                const tid = this.dataset.test;
                const val = this.dataset.val;
                estados[tid] = estados[tid] === val ? null : val;
                renderQa();
            });
        });

        document.getElementById('formGuardarPruebasQa')?.addEventListener('submit', function () {
            const aprobadas = TEST_IDS.filter(function (id) { return estados[id] === 'aprobado'; }).length;
            const fallidas = TEST_IDS.filter(function (id) { return estados[id] === 'fallido'; }).length;

            document.getElementById('qaSaveObs').value = document.getElementById('qaObservacionesCierre')?.value || '';
            document.getElementById('qaSaveRes').value = aprobadas === 6
                ? 'Control Aprobado'
                : (fallidas > 0 ? 'Requiere Correcciones' : '');
            poblarChecklistOculto('qaSaveChecklistHidden', aprobadas === 6);
        });

        document.getElementById('formFinalizarQa')?.addEventListener('submit', function () {
            document.getElementById('qaFinObs').value = document.getElementById('qaObservacionesCierre')?.value || '';
            poblarChecklistOculto('qaFinChecklistHidden', true);
            const btn = document.getElementById('btnFinalizarQa');
            if (btn) {
                btn.disabled = true;
                btn.textContent = 'Finalizando...';
            }
        });

        document.getElementById('inputFotosQa')?.addEventListener('change', function () {
            if (this.files && this.files.length > 0) {
                document.getElementById('formSubirFotosQa').submit();
            }
        });

        renderQa();
    })();
</script>
