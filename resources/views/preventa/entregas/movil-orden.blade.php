<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0" />
    <title>Entrega Móvil {{ $orden->codigo_ord }} — InfoMeta</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=JetBrains+Mono:wght@500;600;700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        * {
            box-sizing: border-box;
        }

        body.ent-mob-body {
            margin: 0;
            background: #F1F5F9;
            color: #0F172A;
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
            min-height: 100vh;
            -webkit-font-smoothing: antialiased;
        }

        .ent-mob-header {
            background: #0F172A;
            color: #FFFFFF;
            padding: 14px 16px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            border-bottom: 1px solid rgba(255, 255, 255, 0.08);
        }

        .ent-mob-header-left {
            min-width: 0;
            flex: 1;
            display: flex;
            flex-direction: column;
            gap: 2px;
        }

        .ent-mob-brand {
            font-size: 16px;
            font-weight: 700;
            color: #FFFFFF;
            letter-spacing: -0.01em;
            line-height: 1.25;
        }

        .ent-mob-sub {
            font-family: 'JetBrains Mono', monospace;
            font-size: 11.5px;
            font-weight: 600;
            color: #93C5FD;
        }

        .ent-mob-client {
            font-size: 12px;
            color: #CBD5E1;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }

        .ent-mob-mostrador {
            padding: 6px 12px;
            border-radius: 9999px;
            background: rgba(255, 255, 255, 0.12);
            border: 1px solid rgba(255, 255, 255, 0.18);
            color: #F8FAFC;
            font-size: 12px;
            font-weight: 600;
            text-decoration: none;
            white-space: nowrap;
            flex-shrink: 0;
        }

        .ent-mob-main {
            max-width: 540px;
            margin: 0 auto;
            padding: 16px 14px 28px;
            display: flex;
            flex-direction: column;
            gap: 14px;
        }

        .ent-mob-card {
            background: #FFFFFF;
            border: 1px solid #E2E8F0;
            border-radius: 14px;
            padding: 16px;
            box-shadow: 0 1px 3px rgba(15, 23, 42, 0.05);
            display: flex;
            flex-direction: column;
            gap: 14px;
        }

        .ent-mob-progress-head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
        }

        .ent-mob-progress-track {
            width: 100%;
            height: 8px;
            border-radius: 9999px;
            background: #E2E8F0;
            overflow: hidden;
        }

        .ent-mob-progress-bar {
            height: 100%;
            border-radius: 9999px;
            background: #2264E5;
            transition: width 0.25s ease;
        }

        .ent-mob-progress-bar.done {
            background: #16A34A;
        }

        .ent-mob-comp-list {
            display: flex;
            flex-direction: column;
            gap: 8px;
        }

        .ent-mob-comp-item {
            width: 100%;
            border: 1px solid #E2E8F0;
            border-radius: 11px;
            padding: 11px 12px;
            background: #F8FAFC;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            text-align: left;
            font-family: inherit;
        }

        .ent-mob-comp-item.selectable {
            cursor: pointer;
            transition: border-color 0.15s ease, background-color 0.15s ease;
        }

        .ent-mob-comp-item.selectable.active {
            border-color: #2264E5;
            background: #EFF6FF;
        }

        .ent-mob-comp-item.done {
            border-color: #BBF7D0;
            background: #F0FDF4;
        }

        .ent-mob-pill {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            padding: 4px 9px;
            border-radius: 9999px;
            font-size: 11px;
            font-weight: 700;
            white-space: nowrap;
            flex-shrink: 0;
        }

        .ent-mob-pill-warn {
            background: #FEF3C7;
            color: #92400E;
        }

        .ent-mob-pill-ok {
            background: #DCFCE7;
            color: #166534;
        }

        .ent-mob-thumb {
            width: 44px;
            height: 44px;
            border-radius: 8px;
            object-fit: cover;
            border: 1px solid #BBF7D0;
            flex-shrink: 0;
            background: #FFFFFF;
        }

        .ent-mob-field {
            display: flex;
            flex-direction: column;
            gap: 6px;
        }

        .ent-mob-label {
            font-size: 12px;
            font-weight: 600;
            color: #334155;
        }

        .ent-mob-input {
            width: 100%;
            height: 48px;
            padding: 0 12px;
            border: 1px solid #CBD5E1;
            border-radius: 10px;
            background: #FFFFFF;
            color: #0F172A;
            font-size: 14px;
            font-family: inherit;
        }

        .ent-mob-input:focus {
            outline: none;
            border-color: #2264E5;
            box-shadow: 0 0 0 3px rgba(34, 100, 229, 0.12);
        }

        .ent-mob-mono {
            font-family: 'JetBrains Mono', monospace;
        }

        /* Área táctil nativa de cámara */
        .ent-mob-camera-zone {
            border: 2px dashed #94A3B8;
            border-radius: 14px;
            background: #F8FAFC;
            padding: 20px 16px;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            gap: 10px;
            text-align: center;
            cursor: pointer;
            transition: border-color 0.15s ease, background-color 0.15s ease;
        }

        .ent-mob-camera-zone.has-photo {
            border-style: solid;
            border-color: #4ADE80;
            background: #F0FDF4;
            padding: 12px;
        }

        .ent-mob-cam-circle {
            width: 52px;
            height: 52px;
            border-radius: 9999px;
            background: #EFF6FF;
            border: 1px solid #BFDBFE;
            color: #2264E5;
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }

        .ent-mob-preview-wrap {
            display: none;
            flex-direction: column;
            gap: 10px;
            width: 100%;
        }

        .ent-mob-preview-wrap.visible {
            display: flex;
        }

        .ent-mob-preview-img {
            width: 100%;
            max-height: 220px;
            border-radius: 10px;
            object-fit: cover;
            border: 1px solid #CBD5E1;
            display: block;
        }

        .ent-mob-preview-bar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
        }

        .ent-mob-change-btn {
            padding: 6px 12px;
            border-radius: 8px;
            background: #FFFFFF;
            border: 1px solid #CBD5E1;
            color: #1D4ED8;
            font-size: 12px;
            font-weight: 600;
            white-space: nowrap;
            flex-shrink: 0;
        }

        .ent-mob-submit {
            width: 100%;
            height: 48px;
            border: none;
            border-radius: 11px;
            background: #2264E5;
            color: #FFFFFF;
            font-family: inherit;
            font-size: 15px;
            font-weight: 700;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            transition: background-color 0.15s ease, opacity 0.15s ease;
        }

        .ent-mob-submit:hover:not(:disabled) {
            background: #1B52C0;
        }

        .ent-mob-submit:disabled {
            opacity: 0.7;
            cursor: wait;
        }

        .ent-mob-done-card {
            background: #F0FDF4;
            border: 1px solid #86EFAC;
            border-radius: 14px;
            padding: 20px 16px;
            display: flex;
            flex-direction: column;
            gap: 14px;
        }
    </style>
</head>
<body class="ent-mob-body">
@php
    $totalReq = (int) ($progresoSeries['total_requeridos'] ?? 0);
    $totalReg = (int) ($progresoSeries['total_registrados'] ?? 0);
    $pct = $totalReq > 0 ? (int) round(($totalReg / $totalReq) * 100) : 100;
    $completo = (bool) ($progresoSeries['completo'] ?? false);

    $itemsSerializados = collect($progresoSeries['items'] ?? [])
        ->filter(fn ($it) => ! empty($it['requiere_serie']))
        ->values();

    $itemsPendientes = $itemsSerializados
        ->filter(fn ($it) => (int) ($it['pendientes'] ?? 0) > 0)
        ->values();

    $seriesMovilJs = ($seriesDisponiblesPorSku ?? collect())
        ->map(fn ($col) => $col->pluck('numero_serie')->values());
@endphp

<header class="ent-mob-header">
    <div class="ent-mob-header-left">
        <div class="ent-mob-brand">InfoMeta · Entrega</div>
        <div class="ent-mob-sub">{{ $orden->codigo_ord }} · Venta Directa</div>
        <div class="ent-mob-client">{{ $orden->cliente?->nombre_razon_social ?? 'Cliente' }}</div>
    </div>
    <a href="{{ route('preventa.entregas.show', ['ord', $orden->codigo_ord]) }}" class="ent-mob-mostrador">
        Mostrador
    </a>
</header>

<main class="ent-mob-main">
    @if (session('success'))
        <div class="banner-success" style="font-size: 13px; border-radius: 10px;">{{ session('success') }}</div>
    @endif
    @if (session('error'))
        <div class="banner-danger" style="font-size: 13px; border-radius: 10px;">{{ session('error') }}</div>
    @endif
    @if ($errors->any())
        <div class="banner-danger" style="font-size: 13px; border-radius: 10px;">
            {{ $errors->first() }}
        </div>
    @endif

    {{-- Tarjeta de Progreso y Lista de Componentes --}}
    <section class="ent-mob-card">
        <div style="display: flex; flex-direction: column; gap: 8px;">
            <div class="ent-mob-progress-head">
                <span style="font-size: 13px; font-weight: 700; color: #0F172A;">
                    {{ $totalReg }} / {{ $totalReq }} series registradas
                </span>
                <span class="ent-mob-mono" style="font-size: 12.5px; font-weight: 700; color: {{ $completo ? '#166534' : '#2264E5' }};">
                    {{ $pct }}%
                </span>
            </div>
            <div class="ent-mob-progress-track">
                <div class="ent-mob-progress-bar {{ $completo ? 'done' : '' }}" style="width: {{ $pct }}%;"></div>
            </div>
        </div>

        <div class="ent-mob-comp-list">
            @foreach ($itemsSerializados as $it)
                {{-- Unidades ya registradas --}}
                @foreach ($it['unidades_registradas'] as $u)
                    @php
                        $ev = ! empty($u->url_foto_etiqueta) ? ($evidenciasPorRuta ?? collect())->get($u->url_foto_etiqueta) : null;
                        $fotoUrl = ! empty($u->url_foto_etiqueta) ? asset('storage/' . $u->url_foto_etiqueta) : null;
                    @endphp
                    <div class="ent-mob-comp-item done">
                        <div style="display: flex; align-items: center; gap: 10px; min-width: 0; flex: 1;">
                            @if ($fotoUrl)
                                <img src="{{ $fotoUrl }}" alt="Etiqueta {{ $u->numero_serie }}" class="ent-mob-thumb" />
                            @endif
                            <div style="min-width: 0; flex: 1;">
                                <div style="font-size: 13px; font-weight: 600; color: #0F172A; line-height: 1.3;">
                                    {{ $it['nombre'] }}
                                </div>
                                <div class="ent-mob-mono" style="font-size: 11.5px; font-weight: 700; color: #166534; margin-top: 2px;">
                                    {{ $u->numero_serie }}
                                </div>
                                <div style="font-size: 11px; color: #475569; margin-top: 1px;">
                                    {{ $it['sku'] }}{{ $ev?->peso_kb ? ' · ' . (int) $ev->peso_kb . ' KB WebP' : '' }}
                                </div>
                            </div>
                        </div>
                        <span class="ent-mob-pill ent-mob-pill-ok">✓ Listo</span>
                    </div>
                @endforeach

                {{-- Unidades pendientes de este producto --}}
                @if ((int) ($it['pendientes'] ?? 0) > 0)
                    <button
                        type="button"
                        class="ent-mob-comp-item selectable js-mob-pend-item"
                        data-sku="{{ $it['sku'] }}"
                        onclick="seleccionarProductoPendienteMovil('{{ $it['sku'] }}')"
                    >
                        <div style="min-width: 0; flex: 1;">
                            <div style="font-size: 13px; font-weight: 600; color: #0F172A; line-height: 1.3;">
                                {{ $it['nombre'] }}
                            </div>
                            <div class="ent-mob-mono" style="font-size: 11px; color: #64748B; margin-top: 2px;">
                                {{ $it['sku'] }} · Faltan {{ $it['pendientes'] }} de {{ $it['cantidad_requerida'] }}
                            </div>
                        </div>
                        <span class="ent-mob-pill ent-mob-pill-warn">Pendiente</span>
                    </button>
                @endif
            @endforeach
        </div>
    </section>

    {{-- Formulario móvil optimizado para cámara o Estado Finalizado --}}
    @if (! $completo)
        <section class="ent-mob-card" id="seccionFormMovilEntrega">
            <div style="font-size: 14.5px; font-weight: 700; color: #0F172A;">
                Registrar S/N y Foto de Etiqueta
            </div>

            <form
                id="formMovilEntregaSn"
                method="POST"
                action="{{ route('preventa.entregas.ord.series', $orden->codigo_ord) }}"
                enctype="multipart/form-data"
                novalidate
                style="display: flex; flex-direction: column; gap: 14px;"
            >
                @csrf
                <input type="hidden" name="return_url" value="{{ $urlActualFirmada }}" />

                {{-- Producto: tarjeta limpia si solo queda 1 pendiente, o <select> completo si hay varios --}}
                @if ($itemsPendientes->count() === 1)
                    @php $unico = $itemsPendientes->first(); @endphp
                    <input type="hidden" id="movil_sku_select" name="sku" value="{{ $unico['sku'] }}" />
                    <div style="background: #F8FAFC; border: 1px solid #CBD5E1; border-radius: 11px; padding: 12px 14px; display: flex; flex-direction: column; gap: 3px;">
                        <span style="font-size: 10.5px; font-weight: 700; color: #64748B; text-transform: uppercase; letter-spacing: 0.4px;">
                            Producto a registrar
                        </span>
                        <span style="font-size: 14px; font-weight: 700; color: #0F172A; line-height: 1.35;">
                            {{ $unico['nombre'] }}
                        </span>
                        <span class="ent-mob-mono" style="font-size: 11.5px; color: #475569;">
                            {{ $unico['sku'] }} · Pendientes: {{ $unico['pendientes'] }}
                        </span>
                    </div>
                @else
                    <div class="ent-mob-field">
                        <label for="movil_sku_select" class="ent-mob-label">Producto pendiente *</label>
                        <select
                            id="movil_sku_select"
                            name="sku"
                            class="ent-mob-input"
                            style="height: auto; min-height: 48px; padding: 10px 12px;"
                            onchange="cargarSeriesMovilEntrega()"
                            required
                        >
                            @foreach ($itemsPendientes as $it)
                                <option value="{{ $it['sku'] }}" @selected(old('sku') === $it['sku'])>
                                    {{ $it['nombre'] }} ({{ $it['sku'] }} · Faltan {{ $it['pendientes'] }})
                                </option>
                            @endforeach
                        </select>
                    </div>
                @endif

                {{-- Desplegable de S/N disponibles en almacén --}}
                <div class="ent-mob-field">
                    <label for="movil_sn_select" class="ent-mob-label">Elegir S/N disponible en almacén</label>
                    <select
                        id="movil_sn_select"
                        class="ent-mob-input ent-mob-mono"
                        onchange="seleccionarSnMovilEntrega(this.value)"
                    >
                        <option value="">Selecciona un S/N disponible...</option>
                    </select>
                </div>

                {{-- Campo de texto / escáner HID --}}
                <div class="ent-mob-field">
                    <label for="movil_sn_input" class="ent-mob-label">Número de serie (S/N) *</label>
                    <input
                        id="movil_sn_input"
                        type="text"
                        name="numero_serie"
                        value="{{ old('numero_serie') }}"
                        class="ent-mob-input ent-mob-mono"
                        placeholder="Escribir o escanear código S/N..."
                        autocomplete="off"
                        oninput="sincronizarSelectMovilEntrega(this.value)"
                        required
                    />
                    <p id="movilSnError" style="display: none; margin: 2px 0 0 0; font-size: 12px; font-weight: 600; color: #DC2626;"></p>
                </div>

                {{-- Botón de cámara móvil nativo con vista previa --}}
                <div class="ent-mob-field">
                    <span class="ent-mob-label">Fotografía de etiqueta S/N *</span>
                    <label for="movil_foto_input" id="movilCameraZone" class="ent-mob-camera-zone">
                        <input
                            id="movil_foto_input"
                            type="file"
                            name="foto_etiqueta"
                            accept="image/*"
                            capture="environment"
                            style="display: none;"
                            onchange="mostrarPreviewFotoMovil(this)"
                        />

                        <div id="movilCameraPlaceholder" style="display: flex; flex-direction: column; align-items: center; gap: 8px;">
                            <span class="ent-mob-cam-circle">
                                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M23 19a2 2 0 0 1-2 2H3a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h4l2-3h6l2 3h4a2 2 0 0 1 2 2z"></path>
                                    <circle cx="12" cy="13" r="4"></circle>
                                </svg>
                            </span>
                            <span style="font-size: 14.5px; font-weight: 700; color: #0F172A;">
                                Tomar foto de etiqueta S/N
                            </span>
                            <span style="font-size: 12px; color: #64748B; line-height: 1.4;">
                                O elegir desde galería · compresión automática WebP &lt; 500 KB
                            </span>
                        </div>

                        <div id="movilPreviewWrap" class="ent-mob-preview-wrap">
                            <img id="movilPreviewImg" src="" alt="Vista previa de etiqueta S/N" class="ent-mob-preview-img" />
                            <div class="ent-mob-preview-bar">
                                <div style="min-width: 0; text-align: left;">
                                    <div id="movilPreviewName" style="font-size: 12.5px; font-weight: 600; color: #0F172A; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;"></div>
                                    <div id="movilPreviewSize" style="font-size: 11.5px; color: #166534;"></div>
                                </div>
                                <span class="ent-mob-change-btn">Cambiar foto</span>
                            </div>
                        </div>
                    </label>
                    <p id="movilFotoError" style="display: {{ $errors->has('foto_etiqueta') ? 'block' : 'none' }}; margin: 4px 0 0 0; font-size: 12px; font-weight: 600; color: #DC2626; line-height: 1.4;">{{ $errors->first('foto_etiqueta') }}</p>
                </div>

                <button type="submit" id="btnGuardarMovilEntrega" class="ent-mob-submit">
                    Guardar S/N y Foto
                </button>
            </form>
        </section>

        <script>
            const SERIES_MOVIL_ENTREGA = {!! json_encode($seriesMovilJs, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!};

            function resaltarPendienteActivo(sku) {
                document.querySelectorAll('.js-mob-pend-item').forEach(function (el) {
                    el.classList.toggle('active', el.dataset.sku === sku);
                });
            }

            function seleccionarProductoPendienteMovil(sku) {
                const skuEl = document.getElementById('movil_sku_select');
                if (skuEl && skuEl.tagName === 'SELECT') {
                    skuEl.value = sku;
                }
                cargarSeriesMovilEntrega();
                document.getElementById('seccionFormMovilEntrega')?.scrollIntoView({ behavior: 'smooth', block: 'start' });
            }

            function cargarSeriesMovilEntrega() {
                const sku = document.getElementById('movil_sku_select')?.value;
                const sel = document.getElementById('movil_sn_select');
                const inp = document.getElementById('movil_sn_input');
                resaltarPendienteActivo(sku);
                if (!sel) return;

                const lista = (sku && Array.isArray(SERIES_MOVIL_ENTREGA[sku])) ? SERIES_MOVIL_ENTREGA[sku] : [];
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
                } else {
                    const emptyOpt = document.createElement('option');
                    emptyOpt.value = '';
                    emptyOpt.textContent = 'Sin unidades serializadas disponibles en almacén';
                    emptyOpt.disabled = true;
                    emptyOpt.selected = true;
                    sel.appendChild(emptyOpt);
                    sel.disabled = true;
                }

                if (inp) {
                    sincronizarSelectMovilEntrega(inp.value);
                }
            }

            function seleccionarSnMovilEntrega(val) {
                const inp = document.getElementById('movil_sn_input');
                if (inp && val) {
                    inp.value = val;
                    inp.style.borderColor = '';
                    const snErr = document.getElementById('movilSnError');
                    if (snErr) { snErr.textContent = ''; snErr.style.display = 'none'; }
                }
            }

            function sincronizarSelectMovilEntrega(val) {
                const inp = document.getElementById('movil_sn_input');
                const snErr = document.getElementById('movilSnError');
                if (inp) inp.style.borderColor = '';
                if (snErr) { snErr.textContent = ''; snErr.style.display = 'none'; }
                const sel = document.getElementById('movil_sn_select');
                if (!sel || sel.disabled) return;
                const norm = String(val || '').trim().toUpperCase();
                const match = Array.from(sel.options).find(function (opt) { return opt.value.toUpperCase() === norm; });
                sel.value = match ? match.value : '';
            }

            function mostrarPreviewFotoMovil(input) {
                const zone = document.getElementById('movilCameraZone');
                const ph = document.getElementById('movilCameraPlaceholder');
                const wrap = document.getElementById('movilPreviewWrap');
                const img = document.getElementById('movilPreviewImg');
                const nameEl = document.getElementById('movilPreviewName');
                const sizeEl = document.getElementById('movilPreviewSize');
                const fotoErr = document.getElementById('movilFotoError');

                if (!input || !input.files || !input.files[0]) {
                    zone?.classList.remove('has-photo');
                    if (ph) ph.style.display = 'flex';
                    wrap?.classList.remove('visible');
                    return;
                }

                if (zone) {
                    zone.style.borderColor = '';
                    zone.style.background = '';
                }
                if (fotoErr) {
                    fotoErr.textContent = '';
                    fotoErr.style.display = 'none';
                }

                const file = input.files[0];
                if (nameEl) nameEl.textContent = file.name;
                if (sizeEl) sizeEl.textContent = Math.max(1, Math.round(file.size / 1024)) + ' KB · lista para comprimir a WebP';

                const reader = new FileReader();
                reader.onload = function (e) {
                    if (img) img.src = e.target.result;
                    zone?.classList.add('has-photo');
                    if (ph) ph.style.display = 'none';
                    wrap?.classList.add('visible');
                };
                reader.readAsDataURL(file);
            }

            const formMovil = document.getElementById('formMovilEntregaSn');
            if (formMovil) {
                formMovil.addEventListener('submit', function (ev) {
                    const snInp = document.getElementById('movil_sn_input');
                    const snErr = document.getElementById('movilSnError');
                    const fotoInp = document.getElementById('movil_foto_input');
                    const zone = document.getElementById('movilCameraZone');
                    const fotoErr = document.getElementById('movilFotoError');
                    let valido = true;

                    if (!snInp || !snInp.value.trim()) {
                        valido = false;
                        if (snInp) snInp.style.borderColor = '#EF4444';
                        if (snErr) {
                            snErr.textContent = 'Ingresa o selecciona el número de serie (S/N) de la unidad.';
                            snErr.style.display = 'block';
                        }
                    }

                    if (!fotoInp || !fotoInp.files || fotoInp.files.length === 0) {
                        valido = false;
                        if (zone) {
                            zone.style.borderColor = '#EF4444';
                            zone.style.background = '#FEF2F2';
                        }
                        if (fotoErr) {
                            fotoErr.textContent = 'Debes subir una fotografía legible de la etiqueta del número de serie (S/N) para poder confirmar.';
                            fotoErr.style.display = 'block';
                        }
                    }

                    if (!valido) {
                        ev.preventDefault();
                        if (!snInp?.value.trim()) {
                            snInp?.focus();
                        } else {
                            zone?.scrollIntoView({ behavior: 'smooth', block: 'center' });
                        }
                        return;
                    }

                    const btn = document.getElementById('btnGuardarMovilEntrega');
                    if (btn) {
                        btn.disabled = true;
                        btn.textContent = 'Comprimiendo y guardando...';
                    }
                });
            }

            cargarSeriesMovilEntrega();
        </script>
    @else
        {{-- Estado de Finalización en Móvil (100% registrado) --}}
        <section class="ent-mob-done-card">
            <div style="display: flex; align-items: center; gap: 12px;">
                <span style="width: 42px; height: 42px; border-radius: 9999px; background: #16A34A; color: #FFFFFF; font-size: 20px; font-weight: 700; display: inline-flex; align-items: center; justify-content: center; flex-shrink: 0;">
                    ✓
                </span>
                <div>
                    <div style="font-size: 16px; font-weight: 700; color: #14532D;">
                        ¡Trazabilidad S/N completa!
                    </div>
                    <div style="font-size: 12.5px; color: #166534; margin-top: 2px; line-height: 1.4;">
                        Todas las etiquetas y fotografías WebP fueron registradas correctamente.
                    </div>
                </div>
            </div>

            <p style="margin: 0; font-size: 13px; color: #166534; background: #FFFFFF; border: 1px solid #BBF7D0; border-radius: 10px; padding: 12px; line-height: 1.45;">
                Ya puedes volver a la computadora de mostrador, recargar la pantalla y confirmar el Acta de Entrega.
            </p>

            <a
                href="{{ route('preventa.entregas.show', ['ord', $orden->codigo_ord]) }}"
                class="ent-mob-submit"
                style="text-decoration: none; background: #16A34A;"
            >
                Ir a Confirmación de Entrega
            </a>
        </section>
    @endif
</main>
</body>
</html>
