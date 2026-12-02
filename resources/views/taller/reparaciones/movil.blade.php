<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover" />
    <meta name="csrf-token" content="{{ csrf_token() }}" />
    <title>Intervención {{ $reparacion->codigo_rep }} — Taller Móvil | InfoMeta</title>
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

        .rm-shell {
            max-width: 480px;
            width: 100%;
            margin: 0 auto;
            min-height: 100dvh;
            background-color: #F5F6F8;
            display: flex;
            flex-direction: column;
            padding-bottom: 136px;
        }

        .rm-header {
            position: sticky;
            top: 0;
            z-index: 30;
            background-color: #FFFFFF;
            border-bottom: 1px solid #E2E7ED;
        }

        .rm-header-top {
            padding: 14px 18px;
            display: flex;
            align-items: flex-start;
            gap: 12px;
        }

        .rm-back-btn {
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

        .rm-subbar {
            background-color: #FAFBFC;
            border-top: 1px solid #EEF2F6;
            padding: 9px 18px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            font-size: 11.5px;
            color: #667384;
            font-weight: 600;
        }

        .rm-body {
            padding: 16px 18px;
            display: flex;
            flex-direction: column;
            gap: 14px;
            flex: 1;
        }

        .rm-card {
            background-color: #FFFFFF;
            border: 1px solid #E2E7ED;
            border-radius: 14px;
            padding: 16px;
            display: flex;
            flex-direction: column;
            gap: 12px;
        }

        .rm-flash {
            padding: 12px 14px;
            border-radius: 12px;
            font-size: 12.5px;
            font-weight: 600;
        }
        .rm-flash.success { background: #E9F6EE; border: 1px solid #BDE3CD; color: #168552; }
        .rm-flash.error { background: #FEF2F2; border: 1px solid #FECACA; color: #B91C1C; }

        .rm-seg-bar {
            display: flex;
            gap: 5px;
            width: 100%;
        }

        .rm-seg-item {
            flex: 1;
            height: 5px;
            border-radius: 3px;
            background-color: #E2E9E5;
        }

        .rm-seg-item.done {
            background-color: #2264E5;
        }

        .rm-part-box {
            border: 1px solid #E2E7ED;
            border-radius: 12px;
            padding: 13px;
            background-color: #FFFFFF;
            display: flex;
            flex-direction: column;
            gap: 9px;
        }

        .rm-part-box.ready {
            border-color: #BDE3CD;
            background-color: #FAFDFB;
        }

        .rm-btn-scan-full {
            width: 100%;
            height: 42px;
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

        .rm-input {
            width: 100%;
            height: 42px;
            border-radius: 9px;
            border: 1px solid #E2E7ED;
            background-color: #F9FAFB;
            padding: 0 12px;
            font-family: 'JetBrains Mono', ui-monospace, monospace;
            font-size: 13px;
            color: #17212F;
            outline: none;
        }

        .rm-input:focus {
            border-color: #2264E5;
            background-color: #FFFFFF;
        }

        .rm-btn-cam {
            width: 100%;
            height: 42px;
            border-radius: 9px;
            border: 1px solid #A8C5EF;
            background-color: #FFFFFF;
            color: #2867CA;
            font-family: inherit;
            font-size: 12.5px;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            cursor: pointer;
        }

        .rm-act-row {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 10px 12px;
            border-radius: 10px;
            background-color: #F9FAFB;
            border: 1px solid #EEF2F6;
            font-size: 13px;
            cursor: pointer;
        }

        .rm-act-row input {
            width: 17px;
            height: 17px;
            accent-color: #2264E5;
            flex-shrink: 0;
        }

        .rm-textarea {
            width: 100%;
            border: 1px solid #D1D5DB;
            border-radius: 9px;
            padding: 10px 12px;
            font-family: inherit;
            font-size: 13px;
            color: #17212F;
            resize: vertical;
            outline: none;
        }

        .rm-textarea:focus {
            border-color: #2264E5;
        }

        .rm-footer {
            position: fixed;
            bottom: 0;
            left: 50%;
            transform: translateX(-50%);
            width: 100%;
            max-width: 480px;
            background-color: #FFFFFF;
            border-top: 1px solid #E2E7ED;
            padding: 12px 18px;
            padding-bottom: calc(12px + env(safe-area-inset-bottom, 0px));
            display: flex;
            flex-direction: column;
            gap: 8px;
            z-index: 35;
        }

        .rm-footer-btns {
            display: grid;
            grid-template-columns: 1fr 1.35fr;
            gap: 8px;
        }

        .rm-btn-save {
            height: 46px;
            border-radius: 9px;
            border: none;
            background-color: #2264E5;
            color: #FFFFFF;
            font-family: inherit;
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
        }

        .rm-btn-qa {
            height: 46px;
            border-radius: 9px;
            border: none;
            font-family: inherit;
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
        }

        .rm-btn-qa.locked {
            background-color: #D7EFE0;
            color: #5D8B71;
            cursor: not-allowed;
        }

        .rm-btn-qa.ready {
            background-color: #168552;
            color: #FFFFFF;
        }
    </style>
</head>
<body>
@php
    $presAprob = $reparacion->presupuestos->where('estado', 'Aprobado')->sortByDesc('id_presupuesto')->first();
    $verAprob = $presAprob
        ? (str_starts_with(strtolower((string) $presAprob->version), 'v') ? $presAprob->version : ('v' . $presAprob->version))
        : 'v1';
    $totalAutorizadoBs = (float) ($resumenFinRep['total_bs'] ?? 0);
    $urlActualMovil = route('taller.reparaciones.movil', $reparacion->codigo_rep);

    $repTotal = $detallesAprobados->count();
    $repListos = $detallesAprobados->filter(fn ($d) => ! ($d->producto?->requiere_serie) || ! empty($d->numero_serie_asignado))->count();
    $faltanSeriesRep = $detallesAprobados->contains(fn ($d) => (bool) $d->producto?->requiere_serie && empty($d->numero_serie_asignado));

    $actividadesAprobadas = [
        'Desarmado e inspección de componentes internos',
        'Instalación / reemplazo de repuestos autorizados',
        'Limpieza interna y verificación de conexiones',
        'Prueba inicial de encendido y estabilidad',
    ];
    $textoActGuardado = (string) ($intervencion?->actividades_realizadas ?? '');

    $rmCfg = [
        'repListos' => $repListos,
        'repTotal' => $repTotal,
        'faltanSeries' => $faltanSeriesRep,
        'totalActs' => count($actividadesAprobadas),
    ];
    $rmCfgJson = json_encode($rmCfg, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT);
@endphp

<div class="rm-shell">
    {{-- Header fijo superior --}}
    <header class="rm-header">
        <div class="rm-header-top">
            <a href="{{ route('taller.movil.index') }}" class="rm-back-btn" aria-label="Volver a Órdenes">
                <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <line x1="19" y1="12" x2="5" y2="12"></line>
                    <polyline points="12 19 5 12 12 5"></polyline>
                </svg>
            </a>
            <div style="min-width: 0; flex: 1;">
                <div style="display: flex; align-items: center; gap: 8px; flex-wrap: wrap;">
                    <h1 style="font-family: 'JetBrains Mono', ui-monospace, monospace; font-size: 20px; font-weight: 700; color: #17212F; margin: 0;">
                        {{ $reparacion->codigo_rep }}
                    </h1>
                    <span style="display: inline-flex; align-items: center; gap: 5px; padding: 3px 9px; border-radius: 9999px; background: #EFF6FF; color: #1D4ED8; font-size: 11px; font-weight: 700;">
                        <span>●</span>
                        <span>{{ $reparacion->estado_tecnico }}</span>
                    </span>
                </div>
                <div style="font-size: 13.5px; font-weight: 600; color: #17212F; margin-top: 3px;">
                    {{ $reparacion->equipo_descripcion }}
                </div>
                <div style="font-size: 12px; color: #667384; margin-top: 1px;">
                    {{ $reparacion->cliente?->nombre_razon_social ?? '—' }} · {{ $reparacion->equipo_descripcion }}
                </div>
            </div>
        </div>

        <div class="rm-subbar">
            <span>Registro de Intervención Técnica</span>
            <span>{{ ($reparacion->fecha_ingreso ?? now())->format('d/m/Y') }}</span>
        </div>
    </header>

    <main class="rm-body">
        @if (session('success'))
            <div class="rm-flash success">{{ session('success') }}</div>
        @endif
        @if (session('error'))
            <div class="rm-flash error">{{ session('error') }}</div>
        @endif
        @if ($errors->any())
            <div class="rm-flash error">{{ $errors->first() }}</div>
        @endif

        {{-- Tarjeta 1: Presupuesto y Progreso --}}
        <section class="rm-card">
            <div style="display: flex; align-items: center; justify-content: space-between; gap: 8px; flex-wrap: wrap;">
                <div style="font-size: 14px; font-weight: 700; color: #17212F;">
                    @if ($reparacion->es_sin_cargo)
                        Servicio Técnico · Sin Cargo
                    @else
                        Presupuesto {{ $verAprob }} · Bs. {{ number_format($totalAutorizadoBs, 2, ',', '.') }}
                    @endif
                </div>
                <span style="padding: 3px 9px; border-radius: 9999px; background: #E9F6EE; color: #168552; font-size: 11px; font-weight: 700;">
                    {{ $reparacion->es_sin_cargo ? 'Sin Cargo' : ($presAprob ? 'Aprobado' : $reparacion->estado_tecnico) }}
                </span>
            </div>

            <div style="font-size: 12px; color: #667384; display: flex; flex-direction: column; gap: 3px;">
                <strong style="color: #17212F;">Alcance:</strong>
                <x-texto-estructurado :texto="\Illuminate\Support\Str::limit($reparacion->diagnostico ?: $reparacion->falla_reportada, 180)" :compacto="true" />
            </div>

            <div style="display: flex; flex-direction: column; gap: 6px;">
                <div style="display: flex; justify-content: space-between; align-items: center; font-size: 12px;">
                    <strong style="color: #17212F;">Progreso general</strong>
                    <span id="rmProgresoTexto" style="font-weight: 700; color: #2264E5;">0 de 0 · 0%</span>
                </div>
                <div id="rmProgresoBar" class="rm-seg-bar"></div>
                <div id="rmProgresoDetalle" style="font-size: 11px; color: #667384;">
                    Repuestos: {{ $repListos }}/{{ $repTotal }} listos · Actividades: 0/{{ count($actividadesAprobadas) }}
                </div>
            </div>
        </section>

        {{-- Tarjeta 2: Repuestos autorizados --}}
        <section class="rm-card">
            <div style="display: flex; align-items: center; justify-content: space-between; gap: 8px;">
                <h2 style="font-size: 15px; font-weight: 700; color: #17212F; margin: 0;">Repuestos autorizados ({{ $repTotal }})</h2>
                <span style="padding: 3px 8px; border-radius: 6px; background: #EFF5FF; color: #2264E5; font-size: 11px; font-weight: 600;">Reservados</span>
            </div>

            @forelse ($detallesAprobados as $det)
                @php
                    $reqSn = (bool) $det->producto?->requiere_serie;
                    $snAsignado = $det->numero_serie_asignado;
                @endphp

                @if (! $reqSn)
                    <div class="rm-part-box ready">
                        <div style="display: flex; align-items: flex-start; justify-content: space-between; gap: 8px;">
                            <div>
                                <div style="font-size: 13px; font-weight: 700; color: #17212F;">{{ $det->cantidad }}× {{ $det->producto?->nombre ?? $det->sku }}</div>
                                <div style="font-family: 'JetBrains Mono', ui-monospace, monospace; font-size: 11px; color: #667384; margin-top: 2px;">SKU: {{ $det->sku }}</div>
                            </div>
                            <span style="padding: 3px 8px; border-radius: 9999px; background: #E9F6EE; color: #168552; font-size: 11px; font-weight: 700;">✓ Listo</span>
                        </div>
                        <div style="font-size: 11px; color: #157448;">
                            Producto sin S/N individual · Trazabilidad registrada por SKU y cantidad.
                        </div>
                    </div>
                @elseif ($snAsignado)
                    <div class="rm-part-box ready">
                        <div style="display: flex; align-items: flex-start; justify-content: space-between; gap: 8px;">
                            <div>
                                <div style="font-size: 13px; font-weight: 700; color: #17212F;">{{ $det->cantidad }}× {{ $det->producto?->nombre ?? $det->sku }}</div>
                                <div style="font-family: 'JetBrains Mono', ui-monospace, monospace; font-size: 11px; color: #667384; margin-top: 2px;">SKU: {{ $det->sku }}</div>
                            </div>
                            <span style="padding: 3px 8px; border-radius: 9999px; background: #E9F6EE; color: #168552; font-size: 11px; font-weight: 700;">✓ Listo</span>
                        </div>
                        <div style="background: #FFFFFF; border: 1px solid #CDE5D6; border-radius: 8px; padding: 9px 11px; font-family: 'JetBrains Mono', ui-monospace, monospace; font-size: 12.5px; font-weight: 600; color: #17212F;">
                            S/N: {{ $snAsignado }}
                        </div>
                    </div>
                @else
                    @php
                        $rInpId = 'sn_rep_' . $det->id_detalle;
                        $rFileId = 'foto_rep_' . $det->id_detalle;
                        $rFormId = 'form_sn_rep_' . $det->id_detalle;
                        $rScan = [
                            'inputId' => $rInpId,
                            'nombre' => $det->producto?->nombre ?? $det->sku,
                            'sku' => $det->sku,
                        ];
                        $rScanJson = json_encode($rScan, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT);
                    @endphp
                    <div class="rm-part-box">
                        <div style="display: flex; align-items: flex-start; justify-content: space-between; gap: 8px;">
                            <div>
                                <div style="font-size: 13px; font-weight: 700; color: #17212F;">{{ $det->cantidad }}× {{ $det->producto?->nombre ?? $det->sku }}</div>
                                <div style="font-family: 'JetBrains Mono', ui-monospace, monospace; font-size: 11px; color: #667384; margin-top: 2px;">SKU: {{ $det->sku }}</div>
                            </div>
                            <span style="padding: 3px 8px; border-radius: 9999px; background: #F1F3F6; color: #677181; font-size: 11px; font-weight: 700;">Pendiente</span>
                        </div>

                        <form id="{{ $rFormId }}" method="POST" action="{{ route('taller.reparaciones.repuestos.serie', [$reparacion->codigo_rep, $det->id_detalle]) }}" enctype="multipart/form-data" style="display: flex; flex-direction: column; gap: 8px;">
                            @csrf
                            <input type="hidden" name="return_url" value="{{ $urlActualMovil }}" />

                            <button
                                type="button"
                                class="rm-btn-scan-full"
                                data-payload="{{ $rScanJson }}"
                                onclick="const p = JSON.parse(this.dataset.payload); abrirEscanerSn(p.inputId, p.nombre, p.sku);"
                            >
                                <span>[ ||| ] Escanear código de barras (S/N)</span>
                            </button>

                            <input
                                id="{{ $rInpId }}"
                                type="text"
                                name="numero_serie"
                                list="dl_rm_{{ $det->id_detalle }}"
                                class="rm-input"
                                placeholder="O ingresar S/N manualmente..."
                                required
                            />
                            <datalist id="dl_rm_{{ $det->id_detalle }}">
                                @foreach ($seriesPorSku->get($det->sku, collect()) as $u)
                                    <option value="{{ $u->numero_serie }}"></option>
                                @endforeach
                            </datalist>

                            <label for="{{ $rFileId }}" class="rm-btn-cam">
                                <span>Subir foto de etiqueta S/N (0/1)</span>
                                <input
                                    id="{{ $rFileId }}"
                                    type="file"
                                    name="foto_etiqueta"
                                    accept="image/*"
                                    capture="environment"
                                    style="display: none;"
                                    onchange="enviarSerieRepMovil('{{ $rFormId }}', '{{ $rInpId }}', this)"
                                />
                            </label>
                        </form>
                    </div>
                @endif
            @empty
                <div style="font-size: 12.5px; color: #667384; text-align: center; padding: 12px; background: #F9FAFB; border-radius: 10px;">
                    Sin repuestos físicos aprobados en esta orden.
                </div>
            @endforelse
        </section>

        {{-- Tarjeta 3: Actividades aprobadas --}}
        <section class="rm-card">
            <div style="display: flex; align-items: center; justify-content: space-between; gap: 8px;">
                <h2 style="font-size: 15px; font-weight: 700; color: #17212F; margin: 0;">Actividades aprobadas</h2>
                <span id="rmActCount" style="font-size: 12px; font-weight: 600; color: #2264E5;">0 de {{ count($actividadesAprobadas) }}</span>
            </div>

            <div style="display: flex; flex-direction: column; gap: 8px;">
                @foreach ($actividadesAprobadas as $act)
                    <label class="rm-act-row">
                        <input type="checkbox" class="js-rm-act" value="{{ $act }}" @checked(str_contains($textoActGuardado, $act)) />
                        <span>{{ $act }}</span>
                    </label>
                @endforeach
            </div>
        </section>

        {{-- Tarjeta 4: Evidencias y notas --}}
        <section class="rm-card">
            <h2 style="font-size: 15px; font-weight: 700; color: #17212F; margin: 0;">Evidencias y notas</h2>

            @if ($evidencias->isNotEmpty())
                <div style="display: flex; flex-direction: column; gap: 8px;">
                    @foreach ($evidencias as $ev)
                        @php
                            $evPrev = [
                                'titulo' => 'Foto general de montaje (Complementaria)',
                                'url' => asset('storage/' . $ev->ruta_archivo_webp),
                                'peso_kb' => (int) $ev->peso_kb,
                                'descripcion' => $reparacion->codigo_rep . ' · ' . $ev->tipo_foto,
                            ];
                            $evPrevJson = json_encode($evPrev, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT);
                        @endphp
                        <button
                            type="button"
                            data-payload="{{ $evPrevJson }}"
                            onclick="abrirPreviewFoto(JSON.parse(this.dataset.payload))"
                            style="display: flex; align-items: center; gap: 10px; padding: 8px; border: 1px solid #E2E7ED; border-radius: 10px; background: #F9FAFB; cursor: pointer; text-align: left; width: 100%; font-family: inherit;"
                        >
                            <img src="{{ asset('storage/' . $ev->ruta_archivo_webp) }}" alt="{{ $ev->tipo_foto }}" style="width: 44px; height: 44px; border-radius: 7px; object-fit: cover; flex-shrink: 0;" />
                            <div style="min-width: 0; flex: 1;">
                                <div style="font-size: 12px; font-weight: 600; color: #17212F; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;">
                                    {{ basename($ev->ruta_archivo_webp) }}
                                </div>
                                <div style="font-size: 11px; color: #168552; font-weight: 600;">
                                    {{ $ev->peso_kb }} KB · Comprimida (&lt; 500 KB)
                                </div>
                            </div>
                        </button>
                    @endforeach
                </div>
            @endif

            <form id="formFotoRepMovil" method="POST" action="{{ route('taller.reparaciones.foto-trabajo', $reparacion->codigo_rep) }}" enctype="multipart/form-data">
                @csrf
                <input type="hidden" name="return_url" value="{{ $urlActualMovil }}" />
                <label for="inputFotoRepMovil" class="rm-btn-cam">
                    <span>+ Añadir foto del trabajo (complementaria)</span>
                    <input id="inputFotoRepMovil" type="file" name="foto_trabajo" accept="image/*" capture="environment" style="display: none;" />
                </label>
            </form>

            <form id="formAvanceRepMovil" method="POST" action="{{ route('taller.reparaciones.avance', $reparacion->codigo_rep) }}" style="display: flex; flex-direction: column; gap: 12px;">
                @csrf
                @method('PUT')
                <input type="hidden" name="return_url" value="{{ $urlActualMovil }}" />
                <input type="hidden" id="rmEstadoTecnicoInput" name="estado_tecnico" value="En Reparación" />

                <div style="display: flex; flex-direction: column; gap: 5px;">
                    <label for="rmActividadesTxt" style="font-size: 12.5px; font-weight: 600; color: #17212F;">Actividades realizadas *</label>
                    <textarea id="rmActividadesTxt" name="actividades_realizadas" rows="3" class="rm-textarea" placeholder="Describe el trabajo técnico ejecutado sobre el equipo..." required>{{ old('actividades_realizadas', $intervencion?->actividades_realizadas) }}</textarea>
                </div>

                <div style="display: flex; flex-direction: column; gap: 5px;">
                    <label for="rmIncidenciasTxt" style="font-size: 12.5px; font-weight: 600; color: #17212F;">Observaciones o incidencias (opcional)</label>
                    <textarea id="rmIncidenciasTxt" name="incidencias" rows="2" class="rm-textarea" placeholder="Anota cualquier hallazgo adicional durante la intervención...">{{ old('incidencias', $intervencion?->incidencias) }}</textarea>
                </div>
            </form>
        </section>

        {{-- Banner azul inferior: Costo real vs Autorizado + Solicitar ampliación --}}
        <section style="background: #EFF6FF; border: 1px solid #D6E4FF; border-radius: 12px; padding: 14px 16px; display: flex; align-items: center; justify-content: space-between; gap: 12px; flex-wrap: wrap;">
            <div style="font-size: 12px; color: #1E40AF; line-height: 1.4;">
                <div style="font-weight: 700;">Costo real vs. Autorizado {{ $verAprob }}</div>
                <div>Bs. {{ number_format($totalAutorizadoBs, 2, ',', '.') }} / Bs. {{ number_format($totalAutorizadoBs, 2, ',', '.') }}</div>
            </div>
            <a
                href="{{ route('taller.reparaciones.show', $reparacion->codigo_rep) }}"
                style="height: 36px; padding: 0 12px; border-radius: 8px; background: #FFFFFF; border: 1px solid #BFDBFE; color: #1D4ED8; font-size: 12px; font-weight: 600; text-decoration: none; display: inline-flex; align-items: center; white-space: nowrap;"
            >
                + Solicitar ampliación
            </a>
        </section>
    </main>

    {{-- Footer fijo inferior --}}
    <footer class="rm-footer">
        <div style="font-size: 11.5px; color: #667384; text-align: center;">
            {{ $faltanSeriesRep ? 'Completa los S/N obligatorios de los repuestos antes de pasar a Calidad' : 'Guarda tu avance o continúa a Control de Calidad' }}
        </div>
        <div class="rm-footer-btns">
            <button type="button" class="rm-btn-save" onclick="enviarAvanceRepMovil('En Reparación')">
                Guardar Avance
            </button>
            <button
                type="button"
                id="btnIrQaRepMovil"
                class="rm-btn-qa {{ $faltanSeriesRep ? 'locked' : 'ready' }}"
                @disabled($faltanSeriesRep)
                onclick="enviarAvanceRepMovil('Control de Calidad')"
            >
                Continuar a Control de Calidad
            </button>
        </div>
    </footer>
</div>

@include('taller.movil._scanner-y-preview')

<script>
    const RM_CFG = {!! $rmCfgJson !!};

    function mostrarErrorInlineRepMovil(el, mensaje, contenedorAfter) {
        if (!el) return;
        el.style.borderColor = '#EF4444';
        el.style.boxShadow = '0 0 0 2px rgba(239, 68, 68, 0.2)';
        const errId = 'err_rm_' + (el.id || 'campo');
        let errEl = document.getElementById(errId);
        if (!errEl) {
            errEl = document.createElement('p');
            errEl.id = errId;
            errEl.style.cssText = 'margin: 4px 0 0 0; font-size: 12px; font-weight: 600; color: #DC2626;';
            (contenedorAfter || el).insertAdjacentElement('afterend', errEl);
        }
        errEl.textContent = mensaje;
        errEl.style.display = 'block';
        el.scrollIntoView({ behavior: 'smooth', block: 'center' });
        el.focus();

        if (!el.dataset.errBound) {
            el.dataset.errBound = '1';
            el.addEventListener('input', function () {
                el.style.borderColor = '';
                el.style.boxShadow = '';
                const e = document.getElementById(errId);
                if (e) e.style.display = 'none';
            });
        }
    }

    function enviarSerieRepMovil(formId, inputId, fileEl) {
        if (!fileEl.files || fileEl.files.length === 0) return;
        const snEl = document.getElementById(inputId);
        if (!snEl || !snEl.value.trim()) {
            mostrarErrorInlineRepMovil(snEl, 'Primero escanea o ingresa el Número de Serie (S/N) del repuesto.', snEl?.closest('.rm-sn-row') || snEl);
            fileEl.value = '';
            return;
        }
        document.getElementById(formId).submit();
    }

    document.getElementById('inputFotoRepMovil')?.addEventListener('change', function () {
        if (this.files && this.files.length > 0) {
            document.getElementById('formFotoRepMovil').submit();
        }
    });

    function actualizarProgresoRepMovil() {
        const checks = Array.from(document.querySelectorAll('.js-rm-act'));
        const actOk = checks.filter(function (c) { return c.checked; }).length;
        const tot = RM_CFG.repTotal + RM_CFG.totalActs;
        const done = RM_CFG.repListos + actOk;
        const pct = tot > 0 ? Math.round((done / tot) * 100) : 100;

        document.getElementById('rmActCount').textContent = actOk + ' de ' + RM_CFG.totalActs;
        document.getElementById('rmProgresoTexto').textContent = done + ' de ' + tot + ' · ' + pct + '%';
        document.getElementById('rmProgresoDetalle').textContent =
            'Repuestos: ' + RM_CFG.repListos + '/' + RM_CFG.repTotal + ' listos · Actividades: ' + actOk + '/' + RM_CFG.totalActs;

        const bar = document.getElementById('rmProgresoBar');
        bar.innerHTML = '';
        const segs = Math.max(1, tot);
        for (let i = 1; i <= segs; i++) {
            const d = document.createElement('div');
            d.className = 'rm-seg-item' + (i <= done ? ' done' : '');
            bar.appendChild(d);
        }
    }

    document.querySelectorAll('.js-rm-act').forEach(function (c) {
        c.addEventListener('change', actualizarProgresoRepMovil);
    });

    function enviarAvanceRepMovil(faseDestino) {
        const txtAct = document.getElementById('rmActividadesTxt');
        const marcadas = Array.from(document.querySelectorAll('.js-rm-act'))
            .filter(function (c) { return c.checked; })
            .map(function (c) { return c.value; });

        if (!txtAct.value.trim()) {
            if (marcadas.length > 0) {
                txtAct.value = marcadas.join('. ') + '.';
            } else {
                mostrarErrorInlineRepMovil(txtAct, 'Describe las actividades realizadas antes de guardar.', txtAct);
                return;
            }
        }

        document.getElementById('rmEstadoTecnicoInput').value = faseDestino;
        document.getElementById('formAvanceRepMovil').submit();
    }

    actualizarProgresoRepMovil();
</script>
</body>
</html>
