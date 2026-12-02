<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover" />
    <meta name="csrf-token" content="{{ csrf_token() }}" />
    <title>Orden {{ $orden->codigo_ord }} — Taller Móvil | InfoMeta</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=JetBrains+Mono:wght@500;600&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        html, body {
            margin: 0;
            padding: 0;
            background-color: #F5F6F8;
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
            color: #17212F;
            -webkit-font-smoothing: antialiased;
        }

        .em-shell {
            max-width: 480px;
            width: 100%;
            margin: 0 auto;
            min-height: 100dvh;
            background-color: #F5F6F8;
            display: flex;
            flex-direction: column;
            padding-bottom: 120px;
        }

        /* Header fijo superior */
        .em-header {
            position: sticky;
            top: 0;
            z-index: 30;
            background-color: #FFFFFF;
            border-bottom: 1px solid #E2E7ED;
        }

        .em-header-top {
            padding: 14px 18px;
            display: flex;
            align-items: flex-start;
            gap: 12px;
        }

        .em-back-btn {
            width: 32px;
            height: 32px;
            border-radius: 8px;
            background-color: #F4F6F8;
            color: #17212F;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
            margin-top: 2px;
        }

        .em-title {
            font-size: 20px;
            font-weight: 700;
            color: #17212F;
            line-height: 1.2;
            margin: 0;
        }

        .em-dots-row {
            display: flex;
            align-items: center;
            gap: 12px;
            flex-wrap: wrap;
            margin-top: 4px;
            font-size: 12px;
            font-weight: 600;
            color: #168552;
        }

        .em-stepper {
            background-color: #FAFBFC;
            border-top: 1px solid #EEF2F6;
            padding: 10px 18px;
            display: flex;
            align-items: center;
            gap: 6px;
            flex-wrap: wrap;
            font-size: 11.5px;
        }

        .em-body {
            padding: 16px 18px;
            display: flex;
            flex-direction: column;
            gap: 14px;
            flex: 1;
        }

        .em-flash {
            padding: 12px 14px;
            border-radius: 12px;
            font-size: 12.5px;
            font-weight: 600;
            line-height: 1.4;
        }

        .em-flash.success { background: #E9F6EE; border: 1px solid #BDE3CD; color: #168552; }
        .em-flash.error { background: #FEF2F2; border: 1px solid #FECACA; color: #B91C1C; }

        /* Botón fotos generales */
        .em-btn-general-photo {
            width: 100%;
            height: 44px;
            background-color: #FFFFFF;
            border: 1px solid #A8C5EF;
            border-radius: 9px;
            color: #2867CA;
            font-size: 13px;
            font-weight: 600;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            cursor: pointer;
        }

        /* Progreso segmentado */
        .em-seg-bar {
            display: flex;
            gap: 6px;
            width: 100%;
        }

        .em-seg-item {
            flex: 1;
            height: 4px;
            border-radius: 2px;
            background-color: #E2E9E5;
        }

        .em-seg-item.done {
            background-color: #2264E5;
        }

        /* Tarjetas componente */
        .em-comp-card {
            background-color: #FFFFFF;
            border: 1px solid #E2E7ED;
            border-radius: 16px;
            padding: 16px;
            display: flex;
            flex-direction: column;
            gap: 10px;
        }

        .em-comp-card.ready {
            border-color: #CADFD2;
        }

        .em-pill-ready {
            padding: 4px 9px;
            border-radius: 9999px;
            background-color: #E9F6EE;
            color: #168552;
            font-size: 11px;
            font-weight: 700;
            white-space: nowrap;
        }

        .em-pill-pending {
            padding: 4px 9px;
            border-radius: 9999px;
            background-color: #F1F3F6;
            color: #677181;
            font-size: 11px;
            font-weight: 700;
            white-space: nowrap;
        }

        .em-sn-box {
            height: 46px;
            background-color: #F9FAFB;
            border: 1px solid #E2E7ED;
            border-radius: 9px;
            padding: 0 12px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
        }

        .em-sn-input-row {
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .em-sn-input {
            flex: 1;
            height: 46px;
            background-color: #F9FAFB;
            border: 1px solid #E2E7ED;
            border-radius: 9px;
            padding: 0 12px;
            font-family: 'JetBrains Mono', ui-monospace, monospace;
            font-size: 13px;
            color: #17212F;
            outline: none;
            min-width: 0;
        }

        .em-sn-input:focus {
            border-color: #2264E5;
            background-color: #FFFFFF;
        }

        .em-scan-btn {
            width: 46px;
            height: 46px;
            border-radius: 9px;
            background-color: #EFF5FF;
            border: 1px solid #BFDBFE;
            color: #2264E5;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            flex-shrink: 0;
        }

        .em-btn-blue {
            width: 100%;
            height: 44px;
            border-radius: 9px;
            border: none;
            background-color: #2264E5;
            color: #FFFFFF;
            font-family: inherit;
            font-size: 13px;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            cursor: pointer;
        }

        .em-btn-cam-outline {
            width: 100%;
            height: 44px;
            border-radius: 9px;
            border: 1px solid #A8C5EF;
            background-color: #FFFFFF;
            color: #2867CA;
            font-family: inherit;
            font-size: 13px;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            cursor: pointer;
        }

        /* Paso 2/3 tarjetas */
        .em-qa-card {
            background-color: #FFFFFF;
            border: 1px solid #E2E7ED;
            border-radius: 14px;
            padding: 16px;
            display: flex;
            flex-direction: column;
            gap: 12px;
        }

        .em-prog-row {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 10px 12px;
            border-radius: 10px;
            background-color: #F9FAFB;
            border: 1px solid #EEF2F6;
            font-size: 13px;
            font-weight: 500;
            cursor: pointer;
        }

        .em-prog-row input {
            width: 17px;
            height: 17px;
            accent-color: #2264E5;
            flex-shrink: 0;
        }

        .em-qa-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            padding: 10px 0;
            border-bottom: 1px solid #EEF2F6;
        }

        .em-qa-row:last-child {
            border-bottom: none;
            padding-bottom: 0;
        }

        .em-qa-toggle {
            height: 32px;
            padding: 0 11px;
            border-radius: 8px;
            border: 1px solid #E2E7ED;
            background-color: #FFFFFF;
            color: #667384;
            font-family: inherit;
            font-size: 11.5px;
            font-weight: 600;
            cursor: pointer;
            white-space: nowrap;
            flex-shrink: 0;
        }

        .em-qa-toggle.active {
            background-color: #E9F6EE;
            border-color: #BDE3CD;
            color: #157448;
        }

        /* Footer fijo inferior */
        .em-footer {
            position: fixed;
            bottom: 0;
            left: 50%;
            transform: translateX(-50%);
            width: 100%;
            max-width: 480px;
            background-color: #FFFFFF;
            border-top: 1px solid #E2E7ED;
            padding: 14px 20px;
            padding-bottom: calc(14px + env(safe-area-inset-bottom, 0px));
            display: flex;
            flex-direction: column;
            gap: 8px;
            z-index: 35;
        }

        .em-footer-cta {
            width: 100%;
            height: 52px;
            border-radius: 9px;
            border: none;
            font-family: inherit;
            font-size: 15px;
            font-weight: 600;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            cursor: pointer;
        }

        .em-footer-cta.disabled-mint {
            background-color: #C6E7D2;
            color: #6E9980;
            cursor: not-allowed;
        }

        .em-footer-cta.ready-blue {
            background-color: #2264E5;
            color: #FFFFFF;
        }
    </style>
</head>
<body>
@php
    $totalReq = (int) $progresoSeries['total_requeridos'];
    $totalReg = (int) $progresoSeries['total_registrados'];
    $todosSeriesListos = (bool) $progresoSeries['completo'];
    $checklistGuardado = $intervencion?->checklist_calidad_json ?? [];
    $programasTexto = (string) ($intervencion?->programas_instalados ?? '');

    $slots = [];
    foreach ($progresoSeries['items'] as $it) {
        if (! $it['requiere_serie']) {
            continue;
        }
        $cat = $categoriasPorSku->get($it['sku'], 'Componente');
        $registradas = array_values($it['unidades_registradas']);
        for ($i = 0; $i < (int) $it['cantidad_requerida']; $i++) {
            $uni = $registradas[$i] ?? null;
            $evFoto = $uni ? $evidenciasPorRuta->get($uni->url_foto_etiqueta) : null;
            $slots[] = [
                'idx' => count($slots) + 1,
                'categoria' => $cat,
                'nombre' => $it['nombre'],
                'sku' => $it['sku'],
                'listo' => $uni !== null,
                'numero_serie' => $uni?->numero_serie,
                'url_foto' => $uni ? asset('storage/' . $uni->url_foto_etiqueta) : null,
                'peso_kb' => $evFoto?->peso_kb ?? 180,
            ];
        }
    }

    $fotosGenerales = $evidencias
        ->filter(fn ($e) => ! str_contains(strtolower((string) $e->tipo_foto), 'etiqueta'))
        ->values();

    $programasLista = [
        'so' => 'SO instalado',
        'chipset' => 'Drivers chipset/placa',
        'graficos' => 'Controladores gráficos',
        'bios' => 'Actualizaciones BIOS/utilidades',
    ];

    $pruebasCalidadOrd = [
        'post_encendido' => 'Encendido y reconocimiento en BIOS',
        'cableado' => 'Cableado estructurado y flujo de aire',
        'temperaturas' => 'Temperaturas bajo estrés (CPU / GPU)',
        'bios_drivers' => 'Estabilidad de RAM (XMP) y SSD NVMe',
        'estabilidad' => 'Puertos USB, audio y salidas de video',
    ];

    $urlPasoComponentes = route('taller.ensamblajes.movil', ['orden' => $orden->codigo_ord, 'paso' => 'componentes']);
    $urlPasoCalidad = route('taller.ensamblajes.movil', ['orden' => $orden->codigo_ord, 'paso' => 'calidad']);
@endphp

<div class="em-shell">
    {{-- Header fijo superior --}}
    <header class="em-header">
        <div class="em-header-top">
            <a href="{{ route('taller.movil.index') }}" class="em-back-btn" aria-label="Volver a Órdenes">
                <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <line x1="19" y1="12" x2="5" y2="12"></line>
                    <polyline points="12 19 5 12 12 5"></polyline>
                </svg>
            </a>
            <div style="min-width: 0; flex: 1;">
                <h1 class="em-title">Orden de Trabajo {{ $orden->codigo_ord }}</h1>
                <div class="em-dots-row">
                    <span>● {{ $orden->estado_tecnico }}</span>
                    <span>● {{ $orden->estado_financiero }}</span>
                </div>
            </div>
        </div>

        @if ($paso === 'calidad')
            <div class="em-stepper">
                <a href="{{ $urlPasoComponentes }}" style="color: #168552; font-weight: 600; text-decoration: none;">✓ S/N y Fotos</a>
                <span style="color: #94A3B8;">›</span>
                <span style="color: #168552; font-weight: 600;">✓ Programas</span>
                <span style="color: #94A3B8;">›</span>
                <span style="color: #2264E5; font-weight: 700;">3 Calidad</span>
            </div>
        @endif
    </header>

    <main class="em-body">
        @if (session('success'))
            <div class="em-flash success">{{ session('success') }}</div>
        @endif
        @if (session('error'))
            <div class="em-flash error">{{ session('error') }}</div>
        @endif
        @if ($errors->any())
            <div class="em-flash error">{{ $errors->first() }}</div>
        @endif

        @if ($paso === 'componentes')
            {{-- ======================== PARTE 1: S/N Y FOTOS ======================== --}}
            <form id="formFotosGeneralesOrd" method="POST" action="{{ route('taller.ensamblajes.foto-trabajo.store', $orden->codigo_ord) }}" enctype="multipart/form-data">
                @csrf
                <input type="hidden" name="return_url" value="{{ $urlPasoComponentes }}" />
                <label for="inputFotosGenOrd" class="em-btn-general-photo">
                    <span>[+] Añadir fotos generales de instalación (Opcional)</span>
                    <input id="inputFotosGenOrd" type="file" name="fotos_generales[]" accept="image/*" capture="environment" multiple style="display: none;" />
                </label>
            </form>

            @if ($fotosGenerales->isNotEmpty())
                <div style="display: flex; gap: 8px; overflow-x: auto; padding-bottom: 2px;">
                    @foreach ($fotosGenerales as $fg)
                        @php
                            $fgPayload = [
                                'titulo' => 'Foto general de montaje (Complementaria)',
                                'url' => asset('storage/' . $fg->ruta_archivo_webp),
                                'peso_kb' => (int) $fg->peso_kb,
                                'descripcion' => $orden->codigo_ord . ' · Capturada a las ' . ($fg->fecha_hora?->format('H:i') ?? '—'),
                            ];
                            $fgPayloadJson = json_encode($fgPayload, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT);
                        @endphp
                        <button
                            type="button"
                            data-payload="{{ $fgPayloadJson }}"
                            onclick="abrirPreviewFoto(JSON.parse(this.dataset.payload))"
                            style="border: 1px solid #E2E7ED; border-radius: 10px; padding: 0; background: #FFFFFF; overflow: hidden; flex-shrink: 0; width: 78px; height: 64px; cursor: pointer;"
                        >
                            <img src="{{ asset('storage/' . $fg->ruta_archivo_webp) }}" alt="Foto general" style="width: 100%; height: 100%; object-fit: cover; display: block;" />
                        </button>
                    @endforeach
                </div>
            @endif

            {{-- Barra de progreso segmentada --}}
            <section style="display: flex; flex-direction: column; gap: 8px;">
                <div style="display: flex; align-items: center; justify-content: space-between; gap: 10px;">
                    <span style="font-size: 15px; font-weight: 600; color: #17212F;">Registro de componentes</span>
                    <span style="font-size: 12px; color: #667384;">{{ $totalReg }} de {{ $totalReq }} completos</span>
                </div>
                <div class="em-seg-bar">
                    @for ($s = 1; $s <= max(1, $totalReq); $s++)
                        <div class="em-seg-item {{ $s <= $totalReg || $totalReq === 0 ? 'done' : '' }}"></div>
                    @endfor
                </div>
            </section>

            {{-- Tarjetas por cada componente serializable --}}
            @forelse ($slots as $slot)
                @if ($slot['listo'])
                    @php
                        $prevPayload = [
                            'titulo' => 'Foto de etiqueta S/N',
                            'url' => $slot['url_foto'],
                            'peso_kb' => (int) $slot['peso_kb'],
                            'descripcion' => $slot['categoria'] . ' - ' . $slot['nombre'] . ' · SKU: ' . $slot['sku'] . ' · S/N: ' . $slot['numero_serie'],
                        ];
                        $prevPayloadJson = json_encode($prevPayload, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT);
                    @endphp
                    <article class="em-comp-card ready">
                        <div style="display: flex; align-items: flex-start; justify-content: space-between; gap: 8px;">
                            <div style="min-width: 0;">
                                <div style="font-size: 12px; font-weight: 600; color: #17212F;">{{ $slot['categoria'] }} - {{ $slot['nombre'] }}</div>
                                <div style="font-size: 11px; color: #667384; margin-top: 2px;">SKU: {{ $slot['sku'] }}</div>
                            </div>
                            <span class="em-pill-ready">✓ Listo</span>
                        </div>

                        <div class="em-sn-box">
                            <span style="font-family: 'JetBrains Mono', ui-monospace, monospace; font-size: 13px; font-weight: 600; color: #17212F;">
                                {{ $slot['numero_serie'] }}
                            </span>
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#168552" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <polyline points="20 6 9 17 4 12"></polyline>
                            </svg>
                        </div>

                        <button
                            type="button"
                            class="em-btn-blue"
                            data-payload="{{ $prevPayloadJson }}"
                            onclick="abrirPreviewFoto(JSON.parse(this.dataset.payload))"
                        >
                            <span>Ver foto de etiqueta S/N</span>
                        </button>
                    </article>
                @else
                    @php
                        $inpId = 'sn_ord_' . $slot['idx'];
                        $fileId = 'foto_ord_' . $slot['idx'];
                        $formId = 'form_sn_ord_' . $slot['idx'];
                        $scanData = [
                            'inputId' => $inpId,
                            'nombre' => $slot['nombre'],
                            'sku' => $slot['sku'],
                        ];
                        $scanDataJson = json_encode($scanData, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT);
                    @endphp
                    <article class="em-comp-card">
                        <div style="display: flex; align-items: flex-start; justify-content: space-between; gap: 8px;">
                            <div style="min-width: 0;">
                                <div style="font-size: 12px; font-weight: 600; color: #17212F;">{{ $slot['categoria'] }} - {{ $slot['nombre'] }}</div>
                                <div style="font-size: 11px; color: #667384; margin-top: 2px;">SKU: {{ $slot['sku'] }}</div>
                            </div>
                            <span class="em-pill-pending">Pendiente</span>
                        </div>

                        @php
                            $seriesDispSlot = ($seriesDisponiblesPorSku ?? collect())->get($slot['sku'], collect());
                            $selId = 'sel_' . $inpId;
                        @endphp
                        <form id="{{ $formId }}" method="POST" action="{{ route('taller.ensamblajes.series.store', $orden->codigo_ord) }}" enctype="multipart/form-data" style="display: flex; flex-direction: column; gap: 10px;">
                            @csrf
                            <input type="hidden" name="return_url" value="{{ $urlPasoComponentes }}" />
                            <input type="hidden" name="sku" value="{{ $slot['sku'] }}" />

                            <div style="display: flex; flex-direction: column; gap: 4px;">
                                <label for="{{ $selId }}" style="font-size: 11px; font-weight: 600; color: #526173;">
                                    S/N disponibles en almacén
                                </label>
                                <select
                                    id="{{ $selId }}"
                                    class="em-sn-input"
                                    style="background: #F8FAFC; color: {{ $seriesDispSlot->isNotEmpty() ? '#17212F' : '#64748B' }};"
                                    @disabled($seriesDispSlot->isEmpty())
                                    onchange="const inp = document.getElementById('{{ $inpId }}'); if (inp && this.value) { inp.value = this.value; }"
                                >
                                    @if ($seriesDispSlot->isNotEmpty())
                                        <option value="">Seleccionar S/N de almacén ({{ $seriesDispSlot->count() }} disponibles)...</option>
                                        @foreach ($seriesDispSlot as $uDisp)
                                            <option value="{{ $uDisp->numero_serie }}">{{ $uDisp->numero_serie }}</option>
                                        @endforeach
                                    @else
                                        <option value="" disabled selected>Sin unidades serializadas disponibles en almacén</option>
                                    @endif
                                </select>
                            </div>

                            <div class="em-sn-input-row">
                                <input
                                    id="{{ $inpId }}"
                                    type="text"
                                    name="numero_serie"
                                    class="em-sn-input"
                                    placeholder="Ingresar o escanear S/N..."
                                    autocomplete="off"
                                    oninput="const sel = document.getElementById('{{ $selId }}'); if (sel && !sel.disabled) { const v = this.value.trim(); sel.value = Array.from(sel.options).some(o => o.value === v) ? v : ''; }"
                                    required
                                />
                                <button
                                    type="button"
                                    class="em-scan-btn"
                                    aria-label="Escanear código de barras"
                                    data-payload="{{ $scanDataJson }}"
                                    onclick="const p = JSON.parse(this.dataset.payload); abrirEscanerSn(p.inputId, p.nombre, p.sku);"
                                >
                                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <path d="M3 7V5a2 2 0 0 1 2-2h2"></path>
                                        <path d="M17 3h2a2 2 0 0 1 2 2v2"></path>
                                        <path d="M21 17v2a2 2 0 0 1-2 2h-2"></path>
                                        <path d="M7 21H5a2 2 0 0 1-2-2v-2"></path>
                                        <line x1="7" y1="8" x2="7" y2="16"></line>
                                        <line x1="11" y1="8" x2="11" y2="16"></line>
                                        <line x1="15" y1="8" x2="15" y2="16"></line>
                                        <line x1="17" y1="8" x2="17" y2="16"></line>
                                    </svg>
                                </button>
                            </div>

                            <label for="{{ $fileId }}" class="em-btn-cam-outline">
                                <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M23 19a2 2 0 0 1-2 2H3a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h4l2-3h6l2 3h4a2 2 0 0 1 2 2z"></path>
                                    <circle cx="12" cy="13" r="4"></circle>
                                </svg>
                                <span>Subir foto de etiqueta S/N (Obligatoria)</span>
                                <input
                                    id="{{ $fileId }}"
                                    type="file"
                                    name="foto_etiqueta"
                                    accept="image/*"
                                    capture="environment"
                                    style="display: none;"
                                    onchange="enviarSerieConFoto('{{ $formId }}', '{{ $inpId }}', this)"
                                />
                            </label>
                        </form>
                    </article>
                @endif
            @empty
                <div class="em-comp-card ready">
                    <div style="font-size: 13.5px; font-weight: 600; color: #168552;">
                        ✓ Esta orden no requiere captura de números de serie individuales.
                    </div>
                </div>
            @endforelse

            {{-- Footer fijo Paso 1 --}}
            <footer class="em-footer">
                <div style="font-size: 12px; color: #667384; text-align: center;">
                    {{ $todosSeriesListos ? 'Todos los componentes registrados' : ('Completa los ' . $totalReq . ' registros para finalizar') }}
                </div>
                @if ($todosSeriesListos)
                    <a href="{{ $urlPasoCalidad }}" class="em-footer-cta ready-blue">
                        <span>Guardar componentes y continuar →</span>
                    </a>
                @else
                    <button type="button" class="em-footer-cta disabled-mint" disabled>
                        <span>Guardar componentes y continuar</span>
                    </button>
                @endif
            </footer>
        @else
            {{-- =================== PARTE 2: PROGRAMAS Y CALIDAD =================== --}}
            {{-- Banner verde resumen --}}
            <section style="background: #E9F6EE; border: 1px solid #BDE3CD; border-radius: 14px; padding: 15px 16px; display: flex; align-items: center; justify-content: space-between; gap: 12px;">
                <div style="min-width: 0;">
                    <div style="font-size: 13.5px; font-weight: 700; color: #168552;">
                        ✓ {{ $totalReg }} de {{ $totalReq }} componentes registrados
                    </div>
                    <div style="font-size: 11.5px; color: #157448; margin-top: 2px;">
                        S/N, etiquetas obligatorias y fotos verificadas.
                    </div>
                </div>
                <a
                    href="{{ $urlPasoComponentes }}"
                    style="height: 34px; padding: 0 12px; border-radius: 8px; background: #FFFFFF; border: 1px solid #86EFAC; color: #157448; font-size: 12px; font-weight: 600; text-decoration: none; display: inline-flex; align-items: center; white-space: nowrap; flex-shrink: 0;"
                >
                    Ver S/N
                </a>
            </section>

            {{-- Tarjeta Instalación de Programas --}}
            <section class="em-qa-card">
                <div style="display: flex; align-items: center; justify-content: space-between; gap: 10px;">
                    <h2 style="font-size: 15px; font-weight: 700; color: #17212F; margin: 0;">Instalación de Programas</h2>
                    <span id="emProgBadge" class="em-pill-ready">0/4 listo</span>
                </div>

                <div style="display: flex; flex-direction: column; gap: 8px;">
                    @foreach ($programasLista as $pk => $plbl)
                        @php
                            $progChecked = str_contains($programasTexto, $plbl);
                        @endphp
                        <label class="em-prog-row">
                            <input type="checkbox" class="js-em-prog" value="{{ $plbl }}" @checked($progChecked) />
                            <span>{{ $plbl }}</span>
                        </label>
                    @endforeach
                </div>
            </section>

            {{-- Tarjeta Control de Calidad (5 pruebas obligatorias) --}}
            <section class="em-qa-card">
                <div style="display: flex; align-items: center; justify-content: space-between; gap: 10px;">
                    <h2 style="font-size: 15px; font-weight: 700; color: #17212F; margin: 0;">Control de Calidad</h2>
                    <span id="emQaBadge" class="em-pill-pending">0/5 aprobadas</span>
                </div>

                <div>
                    @foreach ($pruebasCalidadOrd as $ck => $clbl)
                        @php
                            $okQa = ! empty($checklistGuardado[$ck]);
                        @endphp
                        <div class="em-qa-row">
                            <span style="font-size: 13px; color: #17212F; font-weight: 500; line-height: 1.35;">{{ $clbl }}</span>
                            <button
                                type="button"
                                class="em-qa-toggle js-em-qa {{ $okQa ? 'active' : '' }}"
                                data-key="{{ $ck }}"
                                data-checked="{{ $okQa ? '1' : '0' }}"
                            >
                                ✓ Aprobado
                            </button>
                        </div>
                    @endforeach
                </div>
            </section>

            {{-- Tarjeta Estados al finalizar el ensamblaje --}}
            <section class="em-qa-card">
                <h2 style="font-size: 14.5px; font-weight: 700; color: #17212F; margin: 0;">Estados al finalizar el ensamblaje</h2>
                <div style="display: flex; flex-direction: column; gap: 9px; font-size: 12.5px;">
                    <div style="display: flex; justify-content: space-between; align-items: center;">
                        <span style="color: #667384;">Estado técnico</span>
                        <span class="em-pill-ready">Lista para Entrega</span>
                    </div>
                    <div style="display: flex; justify-content: space-between; align-items: center;">
                        <span style="color: #667384;">Estado financiero</span>
                        <span class="em-pill-ready">{{ $orden->estado_financiero }}</span>
                    </div>
                    <div style="display: flex; justify-content: space-between; align-items: center;">
                        <span style="color: #667384;">Estado de entrega</span>
                        <span class="em-pill-pending">Pendiente (Asesor)</span>
                    </div>
                </div>
            </section>

            {{-- Footer fijo Paso 2/3 --}}
            <footer class="em-footer">
                <form id="formFinalizarOrdMovil" method="POST" action="{{ route('taller.ensamblajes.finalizar', $orden->codigo_ord) }}">
                    @csrf
                    <input type="hidden" name="origen" value="movil" />
                    <input type="hidden" id="emFinProgramas" name="programas_instalados" value="" />
                    <input type="hidden" name="resultado_calidad" value="Control Aprobado" />
                    <div id="emFinChecklist"></div>
                    <button type="submit" id="btnFinalizarOrdMovil" class="em-footer-cta disabled-mint" disabled>
                        <span>✓ Finalizar Ensamblaje</span>
                    </button>
                </form>

                <form id="formGuardarAvanceOrdMovil" method="POST" action="{{ route('taller.ensamblajes.fase.update', $orden->codigo_ord) }}">
                    @csrf
                    @method('PUT')
                    <input type="hidden" name="return_url" value="{{ $urlPasoCalidad }}" />
                    <input type="hidden" id="emSaveFase" name="estado_tecnico" value="Control de Calidad" />
                    <input type="hidden" id="emSaveProgramas" name="programas_instalados" value="" />
                    <input type="hidden" id="emSaveResultado" name="resultado_calidad" value="" />
                    <div id="emSaveChecklist"></div>
                    <button
                        type="submit"
                        style="width: 100%; height: 44px; border-radius: 9px; background: #F4F6F8; border: 1px solid #E2E7ED; color: #17212F; font-family: inherit; font-size: 13.5px; font-weight: 600; cursor: pointer;"
                    >
                        Guardar Avance
                    </button>
                </form>
            </footer>
        @endif
    </main>
</div>

@include('taller.movil._scanner-y-preview')

<script>
    function mostrarErrorInlineMovilOrd(snEl, mensaje) {
        if (!snEl) return;
        snEl.style.borderColor = '#EF4444';
        snEl.style.boxShadow = '0 0 0 2px rgba(239, 68, 68, 0.2)';
        let errEl = document.getElementById('err_' + snEl.id);
        if (!errEl) {
            errEl = document.createElement('p');
            errEl.id = 'err_' + snEl.id;
            errEl.style.cssText = 'margin: -4px 0 0 0; font-size: 12px; font-weight: 600; color: #DC2626;';
            snEl.closest('.em-sn-input-row')?.insertAdjacentElement('afterend', errEl);
        }
        errEl.textContent = mensaje;
        errEl.style.display = 'block';
        snEl.scrollIntoView({ behavior: 'smooth', block: 'center' });
        snEl.focus();

        if (!snEl.dataset.errBound) {
            snEl.dataset.errBound = '1';
            snEl.addEventListener('input', function () {
                snEl.style.borderColor = '';
                snEl.style.boxShadow = '';
                const e = document.getElementById('err_' + snEl.id);
                if (e) e.style.display = 'none';
            });
        }
    }

    function enviarSerieConFoto(formId, inputId, fileEl) {
        if (!fileEl.files || fileEl.files.length === 0) return;
        const snEl = document.getElementById(inputId);
        if (!snEl || !snEl.value.trim()) {
            mostrarErrorInlineMovilOrd(snEl, 'Primero escanea o ingresa el Número de Serie (S/N) antes de subir la foto de etiqueta.');
            fileEl.value = '';
            return;
        }
        document.getElementById(formId).submit();
    }

    document.getElementById('inputFotosGenOrd')?.addEventListener('change', function () {
        if (this.files && this.files.length > 0) {
            document.getElementById('formFotosGeneralesOrd').submit();
        }
    });

    (function () {
        const progChecks = Array.from(document.querySelectorAll('.js-em-prog'));
        const qaBtns = Array.from(document.querySelectorAll('.js-em-qa'));
        if (!progChecks.length && !qaBtns.length) return;

        function actualizarPasoCalidad() {
            const pOk = progChecks.filter(function (c) { return c.checked; }).length;
            const qOk = qaBtns.filter(function (b) { return b.dataset.checked === '1'; }).length;

            const pBadge = document.getElementById('emProgBadge');
            if (pBadge) {
                pBadge.textContent = pOk + '/4 listo';
                pBadge.className = pOk === 4 ? 'em-pill-ready' : 'em-pill-pending';
            }

            const qBadge = document.getElementById('emQaBadge');
            if (qBadge) {
                qBadge.textContent = qOk + '/5 aprobadas';
                qBadge.className = qOk === 5 ? 'em-pill-ready' : 'em-pill-pending';
            }

            const btnFin = document.getElementById('btnFinalizarOrdMovil');
            if (btnFin) {
                const listo = pOk === 4 && qOk === 5;
                btnFin.disabled = !listo;
                btnFin.className = 'em-footer-cta ' + (listo ? 'ready-blue' : 'disabled-mint');
            }
        }

        function poblarCampos(containerId, progInputId) {
            const seleccionados = progChecks.filter(function (c) { return c.checked; }).map(function (c) { return c.value; });
            const pInp = document.getElementById(progInputId);
            if (pInp) pInp.value = seleccionados.join(', ');

            const cont = document.getElementById(containerId);
            if (!cont) return;
            cont.innerHTML = '';
            qaBtns.forEach(function (b) {
                if (b.dataset.checked === '1') {
                    const h = document.createElement('input');
                    h.type = 'hidden';
                    h.name = 'checklist[' + b.dataset.key + ']';
                    h.value = '1';
                    cont.appendChild(h);
                }
            });
        }

        progChecks.forEach(function (c) {
            c.addEventListener('change', actualizarPasoCalidad);
        });

        qaBtns.forEach(function (b) {
            b.addEventListener('click', function () {
                const nuevo = this.dataset.checked === '1' ? '0' : '1';
                this.dataset.checked = nuevo;
                this.classList.toggle('active', nuevo === '1');
                actualizarPasoCalidad();
            });
        });

        document.getElementById('formGuardarAvanceOrdMovil')?.addEventListener('submit', function () {
            const qOk = qaBtns.filter(function (b) { return b.dataset.checked === '1'; }).length;
            const pOk = progChecks.filter(function (c) { return c.checked; }).length;
            document.getElementById('emSaveFase').value = qOk > 0 ? 'Control de Calidad' : (pOk > 0 ? 'Instalación de Programas' : 'En Ensamblaje');
            document.getElementById('emSaveResultado').value = qOk === 5 ? 'Control Aprobado' : '';
            poblarCampos('emSaveChecklist', 'emSaveProgramas');
        });

        document.getElementById('formFinalizarOrdMovil')?.addEventListener('submit', function () {
            poblarCampos('emFinChecklist', 'emFinProgramas');
            const btn = document.getElementById('btnFinalizarOrdMovil');
            if (btn) {
                btn.disabled = true;
                btn.textContent = 'Finalizando...';
            }
        });

        actualizarPasoCalidad();
    })();
</script>
</body>
</html>
