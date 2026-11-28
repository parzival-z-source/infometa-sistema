@extends('layouts.app')

@section('title', 'Centro de Conocimiento y Guías Técnicas — Módulo Técnico | InfoMeta')
@section('breadcrumb-parent', 'Módulo técnico')
@section('breadcrumb-current', 'Manuales y guías')

@section('content')
    @php
        $procedimientosInternos = collect();
        $manualesFabricantes = collect();

        foreach ($documentos as $doc) {
            $catNorm = strtolower(trim((string) $doc->categoria));
            $esFabricante = str_contains($catNorm, 'fabricante')
                || str_contains($catNorm, 'placa')
                || str_contains($catNorm, 'hardware')
                || str_contains($catNorm, 'manual')
                || str_contains($catNorm, 'componente');

            $tieneArchivo = ! empty($doc->ruta_pdf) && \Illuminate\Support\Facades\Storage::disk('public')->exists($doc->ruta_pdf);
            $urlPdf = ! empty($doc->ruta_pdf) ? asset('storage/' . $doc->ruta_pdf) : null;
            $seccionNombre = $esFabricante ? 'Manuales de Fabricantes' : 'Procedimientos Internos (SOP)';
            $catDisplay = strtoupper($doc->categoria ?: ($esFabricante ? 'FABRICANTES' : 'PROCEDIMIENTO'));
            $descripcion = $esFabricante
                ? 'Manual oficial de consulta para instalación, conectores, pines y especificaciones técnicas del fabricante.'
                : 'Procedimiento estándar operativo del taller InfoMeta para garantizar calidad y trazabilidad técnica.';

            $item = [
                'id_doc' => $doc->id_doc,
                'titulo' => $doc->titulo,
                'descripcion' => $descripcion,
                'categoria' => $catDisplay,
                'seccion' => $seccionNombre,
                'fecha_act' => $doc->fecha_actualizacion?->format('d/m/Y') ?? '—',
                'admin' => $doc->administrador?->nombre_completo ?? 'Administración',
                'url_pdf' => $urlPdf,
                'tiene_archivo' => $tieneArchivo,
                'search_blob' => strtolower($doc->titulo . ' ' . $descripcion . ' ' . $catDisplay . ' ' . $seccionNombre),
            ];

            if ($esFabricante) {
                $manualesFabricantes->push($item);
            } else {
                $procedimientosInternos->push($item);
            }
        }
    @endphp

    <style>
        .sop-page {
            display: flex;
            flex-direction: column;
            gap: 24px;
        }

        /* Encabezado */
        .sop-header {
            display: flex;
            flex-direction: column;
            gap: 5px;
        }

        .sop-title {
            font-size: 28px;
            font-weight: 700;
            color: #182230;
            line-height: 1.2;
            letter-spacing: -0.02em;
            margin: 0;
        }

        .sop-subtitle {
            font-size: 14px;
            color: #687384;
            margin: 0;
        }

        /* Buscador en vivo */
        .sop-search-bar {
            height: 52px;
            background-color: #FFFFFF;
            border: 1px solid #E3E7ED;
            border-radius: 8px;
            padding: 0 17px;
            display: flex;
            align-items: center;
            gap: 12px;
            box-shadow: var(--shadow-card);
            transition: border-color 0.15s ease, box-shadow 0.15s ease;
        }

        .sop-search-bar:focus-within {
            border-color: #2563EB;
            box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.12);
        }

        .sop-search-input {
            flex: 1;
            border: none;
            outline: none;
            background: transparent;
            font-family: var(--font-sans);
            font-size: 14px;
            color: #182230;
            min-width: 0;
        }

        .sop-search-input::placeholder {
            color: #929BA8;
        }

        /* Secciones */
        .sop-section {
            display: flex;
            flex-direction: column;
            gap: 16px;
        }

        .sop-sec-head {
            display: flex;
            align-items: flex-end;
            justify-content: space-between;
            gap: 12px;
            flex-wrap: wrap;
        }

        .sop-sec-title {
            font-size: 17px;
            font-weight: 700;
            color: #182230;
            margin: 0;
        }

        .sop-sec-sub {
            font-size: 12.5px;
            color: #687384;
            margin: 3px 0 0 0;
        }

        .sop-sec-count {
            font-size: 12px;
            font-weight: 600;
            color: #687384;
            white-space: nowrap;
        }

        .sop-divider {
            height: 1px;
            background-color: #E3E7ED;
        }

        /* Grids de tarjetas */
        .sop-grid-3 {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 20px;
        }

        .sop-grid-2 {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(420px, 1fr));
            gap: 20px;
        }

        /* Tarjeta de documento */
        .sop-doc-card {
            min-height: 245px;
            background-color: #FFFFFF;
            border: 1px solid #E3E7ED;
            border-radius: 10px;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            overflow: hidden;
            box-shadow: 0 2px 6px rgba(15, 23, 42, 0.03);
            transition: border-color 0.15s ease, transform 0.15s ease, box-shadow 0.15s ease;
        }

        .sop-doc-card:hover {
            border-color: #CBD5E1;
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(15, 23, 42, 0.06);
        }

        .sop-doc-body {
            padding: 22px;
            display: flex;
            flex-direction: column;
            gap: 14px;
            flex: 1;
        }

        .sop-doc-top {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 10px;
        }

        .sop-doc-icon {
            width: 36px;
            height: 40px;
            border-radius: 8px;
            background-color: #EFF5FF;
            color: #2563EB;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }

        .sop-pdf-tag {
            font-size: 10px;
            font-weight: 600;
            letter-spacing: 0.06em;
            color: #687384;
            padding: 3px 7px;
            border-radius: 5px;
            background-color: #F8FAFC;
            border: 1px solid #E3E7ED;
        }

        .sop-doc-title {
            font-size: 15px;
            font-weight: 600;
            color: #182230;
            line-height: 1.35;
            margin: 0;
        }

        .sop-doc-desc {
            font-size: 12px;
            color: #687384;
            line-height: 1.5;
            margin: 0;
        }

        .sop-doc-foot {
            height: 55px;
            border-top: 1px solid #E3E7ED;
            padding: 0 22px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
        }

        .sop-cat-label {
            font-size: 9.5px;
            font-weight: 600;
            letter-spacing: 0.05em;
            color: #687384;
            text-transform: uppercase;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }

        .sop-doc-actions {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            flex-shrink: 0;
        }

        .sop-btn-dl {
            height: 32px;
            padding: 0 11px;
            border-radius: 6px;
            background-color: #EFF5FF;
            color: #2563EB;
            font-size: 11px;
            font-weight: 600;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 5px;
            white-space: nowrap;
            transition: background-color 0.15s ease;
        }

        .sop-btn-dl:hover {
            background-color: #DBEAFE;
        }

        .sop-btn-ver {
            height: 32px;
            padding: 0 11px;
            border-radius: 6px;
            border: none;
            background-color: #EFF5FF;
            color: #182230;
            font-family: var(--font-sans);
            font-size: 11px;
            font-weight: 600;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 5px;
            white-space: nowrap;
            transition: background-color 0.15s ease;
        }

        .sop-btn-ver:hover {
            background-color: #DBEAFE;
        }

        .sop-empty-sec {
            background-color: #F8FAFC;
            border: 1px dashed #CBD5E1;
            border-radius: 10px;
            padding: 28px 18px;
            text-align: center;
            font-size: 12.5px;
            color: #687384;
        }

        .sop-footer-note {
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 11px;
            color: #687384;
            padding-top: 4px;
        }

        /* Modal Visor PDF */
        .spdf-card {
            width: 95%;
            max-width: 820px;
            background-color: #FFFFFF;
            border: 1px solid #DEE4EC;
            border-radius: 16px;
            box-shadow: 0 16px 40px rgba(23, 34, 53, 0.16);
            display: flex;
            flex-direction: column;
            overflow: hidden;
            max-height: 92vh;
        }

        .spdf-head {
            padding: 16px 24px;
            border-bottom: 1px solid #DEE4EC;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 14px;
            flex-wrap: wrap;
        }

        .spdf-toolbar {
            background-color: #F8FAFC;
            border-bottom: 1px solid #DEE4EC;
            padding: 10px 24px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            flex-wrap: wrap;
            font-size: 12px;
            color: #637085;
        }

        .spdf-zoom-group {
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }

        .spdf-zoom-btn {
            width: 28px;
            height: 28px;
            border-radius: 6px;
            border: 1px solid #DEE4EC;
            background-color: #FFFFFF;
            color: #182230;
            font-weight: 700;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }

        .spdf-zoom-btn:hover {
            background-color: #F1F5F9;
        }

        .spdf-stage {
            background-color: #E2E8F0;
            padding: 20px;
            height: 62vh;
            overflow: auto;
            display: flex;
            justify-content: center;
        }

        .spdf-foot {
            padding: 14px 24px;
            border-top: 1px solid #DEE4EC;
            display: flex;
            justify-content: flex-end;
        }

        @media (max-width: 640px) {
            .sop-grid-2,
            .sop-grid-3 {
                grid-template-columns: 1fr;
            }
        }
    </style>

    <div class="sop-page">
        {{-- Encabezado --}}
        <header class="sop-header">
            <h1 class="sop-title">Centro de Conocimiento y Guías Técnicas</h1>
            <p class="sop-subtitle">Repositorio oficial de manuales, diagramas y procedimientos del taller.</p>
        </header>

        {{-- Buscador en vivo --}}
        <div class="sop-search-bar">
            <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="#929BA8" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <circle cx="11" cy="11" r="8"></circle>
                <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
            </svg>
            <input
                id="sopLiveSearch"
                type="text"
                class="sop-search-input"
                placeholder="Buscar manual, componente o procedimiento..."
                autocomplete="off"
            />
            <button
                type="button"
                id="sopClearBtn"
                style="display: none; border: none; background: transparent; color: #687384; font-size: 12px; font-weight: 600; cursor: pointer;"
            >
                Limpiar
            </button>
        </div>

        {{-- Sección 1: Procedimientos Internos (SOP) --}}
        <section class="sop-section" id="secSopInternos">
            <div class="sop-sec-head">
                <div>
                    <h2 class="sop-sec-title">Procedimientos Internos (SOP)</h2>
                    <p class="sop-sec-sub">Estándares y procesos de trabajo del taller InfoMeta.</p>
                </div>
                <span id="countSopInternos" class="sop-sec-count">
                    {{ $procedimientosInternos->count() }} {{ $procedimientosInternos->count() === 1 ? 'documento' : 'documentos' }}
                </span>
            </div>

            @if ($procedimientosInternos->isNotEmpty())
                <div class="sop-grid-3" id="gridSopInternos">
                    @foreach ($procedimientosInternos as $doc)
                        @php
                            $docPayloadJson = json_encode($doc, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT);
                        @endphp
                        <article class="sop-doc-card js-sop-card" data-sec="internos" data-search="{{ $doc['search_blob'] }}">
                            <div class="sop-doc-body">
                                <div class="sop-doc-top">
                                    <div class="sop-doc-icon" aria-hidden="true">
                                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                            <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                                            <polyline points="14 2 14 8 20 8"></polyline>
                                            <line x1="16" y1="13" x2="8" y2="13"></line>
                                            <line x1="16" y1="17" x2="8" y2="17"></line>
                                        </svg>
                                    </div>
                                    <span class="sop-pdf-tag">PDF</span>
                                </div>
                                <h3 class="sop-doc-title">{{ $doc['titulo'] }}</h3>
                                <p class="sop-doc-desc">{{ $doc['descripcion'] }}</p>
                            </div>
                            <div class="sop-doc-foot">
                                <span class="sop-cat-label">{{ $doc['categoria'] }}</span>
                                <div class="sop-doc-actions">
                                    @if ($doc['url_pdf'])
                                        <a href="{{ $doc['url_pdf'] }}" download class="sop-btn-dl">
                                            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path>
                                                <polyline points="7 10 12 15 17 10"></polyline>
                                                <line x1="12" y1="15" x2="12" y2="3"></line>
                                            </svg>
                                            <span>Descargar</span>
                                        </a>
                                    @endif
                                    <button
                                        type="button"
                                        class="sop-btn-ver"
                                        data-payload="{{ $docPayloadJson }}"
                                        onclick="abrirVisorPdf(JSON.parse(this.dataset.payload))"
                                    >
                                        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                            <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                                            <circle cx="12" cy="12" r="3"></circle>
                                        </svg>
                                        <span>Ver</span>
                                    </button>
                                </div>
                            </div>
                        </article>
                    @endforeach
                </div>
                <div id="emptySopInternos" class="sop-empty-sec" style="display: none;">
                    No se encontraron procedimientos internos que coincidan con tu búsqueda.
                </div>
            @else
                <div class="sop-empty-sec">
                    Aún no hay procedimientos internos publicados por Administración.
                </div>
            @endif
        </section>

        <div class="sop-divider"></div>

        {{-- Sección 2: Manuales de Fabricantes --}}
        <section class="sop-section" id="secSopFabricantes">
            <div class="sop-sec-head">
                <div>
                    <h2 class="sop-sec-title">Manuales de Fabricantes</h2>
                    <p class="sop-sec-sub">Documentación de consulta para instalación y conexiones.</p>
                </div>
                <span id="countSopFabricantes" class="sop-sec-count">
                    {{ $manualesFabricantes->count() }} {{ $manualesFabricantes->count() === 1 ? 'documento' : 'documentos' }}
                </span>
            </div>

            @if ($manualesFabricantes->isNotEmpty())
                <div class="sop-grid-2" id="gridSopFabricantes">
                    @foreach ($manualesFabricantes as $doc)
                        @php
                            $docPayloadJson = json_encode($doc, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT);
                        @endphp
                        <article class="sop-doc-card js-sop-card" data-sec="fabricantes" data-search="{{ $doc['search_blob'] }}">
                            <div class="sop-doc-body">
                                <div class="sop-doc-top">
                                    <div class="sop-doc-icon" aria-hidden="true">
                                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                            <path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"></path>
                                            <path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"></path>
                                        </svg>
                                    </div>
                                    <span class="sop-pdf-tag">PDF</span>
                                </div>
                                <h3 class="sop-doc-title">{{ $doc['titulo'] }}</h3>
                                <p class="sop-doc-desc">{{ $doc['descripcion'] }}</p>
                            </div>
                            <div class="sop-doc-foot">
                                <span class="sop-cat-label">{{ $doc['categoria'] }}</span>
                                <div class="sop-doc-actions">
                                    @if ($doc['url_pdf'])
                                        <a href="{{ $doc['url_pdf'] }}" download class="sop-btn-dl">
                                            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path>
                                                <polyline points="7 10 12 15 17 10"></polyline>
                                                <line x1="12" y1="15" x2="12" y2="3"></line>
                                            </svg>
                                            <span>Descargar</span>
                                        </a>
                                    @endif
                                    <button
                                        type="button"
                                        class="sop-btn-ver"
                                        data-payload="{{ $docPayloadJson }}"
                                        onclick="abrirVisorPdf(JSON.parse(this.dataset.payload))"
                                    >
                                        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                            <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                                            <circle cx="12" cy="12" r="3"></circle>
                                        </svg>
                                        <span>Ver</span>
                                    </button>
                                </div>
                            </div>
                        </article>
                    @endforeach
                </div>
                <div id="emptySopFabricantes" class="sop-empty-sec" style="display: none;">
                    No se encontraron manuales de fabricantes que coincidan con tu búsqueda.
                </div>
            @else
                <div class="sop-empty-sec">
                    Aún no hay manuales de fabricantes publicados por Administración.
                </div>
            @endif
        </section>

        {{-- Nota al pie --}}
        <footer class="sop-footer-note">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="#929BA8" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <circle cx="12" cy="12" r="10"></circle>
                <line x1="12" y1="16" x2="12" y2="12"></line>
                <line x1="12" y1="8" x2="12.01" y2="8"></line>
            </svg>
            <span>Documentación de consulta técnica. Verifica el modelo del componente antes de aplicar un procedimiento.</span>
        </footer>
    </div>

    {{-- MODAL VISOR PDF --}}
    <div id="modalVisorPdf" class="modal-backdrop" onclick="if (event.target === this) cerrarVisorPdf()">
        <div class="spdf-card" role="dialog" aria-modal="true" aria-labelledby="spdfTitulo">
            <div class="spdf-head">
                <div style="display: flex; align-items: flex-start; gap: 10px; min-width: 0; flex: 1;">
                    <span style="padding: 4px 8px; border-radius: 6px; background: #EFF6FF; color: #1D4ED8; font-size: 11px; font-weight: 700; flex-shrink: 0; margin-top: 2px;">PDF</span>
                    <div style="min-width: 0;">
                        <h2 id="spdfTitulo" style="font-size: 16px; font-weight: 700; color: #182230; margin: 0; line-height: 1.3;">Documento</h2>
                        <p id="spdfSub" style="font-size: 11.5px; color: #637085; margin: 3px 0 0 0;">Archivo original (solo lectura)</p>
                    </div>
                </div>
                <div style="display: inline-flex; align-items: center; gap: 10px; flex-shrink: 0;">
                    <a
                        id="spdfBtnDescargar"
                        href="#"
                        download
                        style="height: 36px; padding: 0 14px; border-radius: 8px; background: #2563EB; color: #FFFFFF; font-size: 12.5px; font-weight: 600; text-decoration: none; display: inline-flex; align-items: center; gap: 6px;"
                    >
                        <span>↓ Descargar PDF</span>
                    </a>
                    <button
                        type="button"
                        onclick="cerrarVisorPdf()"
                        aria-label="Cerrar"
                        style="width: 32px; height: 32px; border-radius: 8px; border: none; background: #F1F5F9; color: #374151; font-size: 20px; line-height: 1; cursor: pointer;"
                    >×</button>
                </div>
            </div>

            <div class="spdf-toolbar">
                <div class="spdf-zoom-group">
                    <button type="button" class="spdf-zoom-btn" onclick="cambiarZoomPdf(-10)" aria-label="Reducir zoom">−</button>
                    <span id="spdfZoomLbl" style="min-width: 44px; text-align: center; font-weight: 600; color: #182230;">100%</span>
                    <button type="button" class="spdf-zoom-btn" onclick="cambiarZoomPdf(10)" aria-label="Aumentar zoom">+</button>
                    <a id="spdfLinkNuevaPestana" href="#" target="_blank" rel="noopener" style="margin-left: 10px; color: #2563EB; font-weight: 600; text-decoration: none;">
                        Abrir en nueva pestaña ↗
                    </a>
                </div>
                <span id="spdfMetaFecha">Actualizado: — · Cargado por Administración</span>
            </div>

            <div class="spdf-stage">
                <div id="spdfZoomCanvas" style="width: 100%; height: 100%; transform-origin: top center; transition: transform 0.15s ease;">
                    <iframe
                        id="spdfIframe"
                        src=""
                        style="width: 100%; height: 100%; border: none; border-radius: 4px; background: #FFFFFF; display: none;"
                    ></iframe>

                    <div id="spdfFallbackSheet" style="display: none; max-width: 560px; margin: 12px auto; background: #FFFFFF; border-radius: 8px; padding: 36px 32px; box-shadow: 0 4px 16px rgba(15, 23, 42, 0.08); text-align: left;">
                        <span id="spdfFallbackCat" style="padding: 4px 9px; border-radius: 6px; background: #EFF6FF; color: #1D4ED8; font-size: 11px; font-weight: 700;">SOP</span>
                        <h3 id="spdfFallbackTitle" style="font-size: 20px; font-weight: 700; color: #182230; margin: 12px 0 8px 0;">—</h3>
                        <p id="spdfFallbackDesc" style="font-size: 13.5px; color: #475569; line-height: 1.6; margin: 0 0 18px 0;">—</p>
                        <div style="background: #F8FAFC; border: 1px solid #DEE4EC; border-radius: 8px; padding: 14px; font-size: 12px; color: #637085;">
                            El archivo PDF físico aún no se encuentra cargado en el almacenamiento local. Solicita a Administración la reposición del documento en el repositorio técnico.
                        </div>
                    </div>
                </div>
            </div>

            <div class="spdf-foot">
                <button
                    type="button"
                    onclick="cerrarVisorPdf()"
                    style="height: 38px; padding: 0 18px; border-radius: 8px; border: none; background: #F1F5F9; color: #374151; font-family: var(--font-sans); font-size: 13px; font-weight: 600; cursor: pointer;"
                >
                    Cerrar
                </button>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
<script>
    (function () {
        let zoomActual = 100;

        /* Búsqueda en tiempo real en ambas secciones */
        const searchInput = document.getElementById('sopLiveSearch');
        const clearBtn = document.getElementById('sopClearBtn');

        function filtrarTarjetas() {
            const q = (searchInput.value || '').trim().toLowerCase();
            clearBtn.style.display = q ? 'inline-block' : 'none';

            let visInt = 0;
            let visFab = 0;

            document.querySelectorAll('.js-sop-card').forEach(function (card) {
                const hay = (card.dataset.search || '').includes(q);
                card.style.display = hay ? 'flex' : 'none';
                if (hay) {
                    if (card.dataset.sec === 'internos') visInt++;
                    if (card.dataset.sec === 'fabricantes') visFab++;
                }
            });

            const cInt = document.getElementById('countSopInternos');
            const cFab = document.getElementById('countSopFabricantes');
            if (cInt) cInt.textContent = visInt + (visInt === 1 ? ' documento' : ' documentos');
            if (cFab) cFab.textContent = visFab + (visFab === 1 ? ' documento' : ' documentos');

            const empInt = document.getElementById('emptySopInternos');
            const empFab = document.getElementById('emptySopFabricantes');
            if (empInt) empInt.style.display = visInt === 0 ? 'block' : 'none';
            if (empFab) empFab.style.display = visFab === 0 ? 'block' : 'none';
        }

        searchInput.addEventListener('input', filtrarTarjetas);
        clearBtn.addEventListener('click', function () {
            searchInput.value = '';
            filtrarTarjetas();
            searchInput.focus();
        });

        /* Visor PDF */
        function aplicarZoom() {
            document.getElementById('spdfZoomLbl').textContent = zoomActual + '%';
            const canvas = document.getElementById('spdfZoomCanvas');
            canvas.style.transform = zoomActual === 100 ? 'none' : ('scale(' + (zoomActual / 100) + ')');
        }

        window.cambiarZoomPdf = function (delta) {
            zoomActual = Math.max(60, Math.min(160, zoomActual + delta));
            aplicarZoom();
        };

        window.abrirVisorPdf = function (doc) {
            zoomActual = 100;
            aplicarZoom();

            document.getElementById('spdfTitulo').textContent = doc.titulo;
            document.getElementById('spdfSub').textContent =
                doc.seccion + ' · ' + doc.categoria + ' · Archivo original (solo lectura)';
            document.getElementById('spdfMetaFecha').textContent =
                'Actualizado: ' + doc.fecha_act + ' · Cargado por ' + (doc.admin || 'Administración');

            const btnDl = document.getElementById('spdfBtnDescargar');
            const lnkTab = document.getElementById('spdfLinkNuevaPestana');
            const iframe = document.getElementById('spdfIframe');
            const fallback = document.getElementById('spdfFallbackSheet');

            if (doc.tiene_archivo && doc.url_pdf) {
                btnDl.href = doc.url_pdf;
                btnDl.style.display = 'inline-flex';
                lnkTab.href = doc.url_pdf;
                lnkTab.style.display = 'inline-block';
                iframe.src = doc.url_pdf;
                iframe.style.display = 'block';
                fallback.style.display = 'none';
            } else {
                btnDl.style.display = 'none';
                lnkTab.style.display = 'none';
                iframe.src = '';
                iframe.style.display = 'none';
                document.getElementById('spdfFallbackCat').textContent = doc.categoria;
                document.getElementById('spdfFallbackTitle').textContent = doc.titulo;
                document.getElementById('spdfFallbackDesc').textContent = doc.descripcion;
                fallback.style.display = 'block';
            }

            document.getElementById('modalVisorPdf').classList.add('open');
        };

        window.cerrarVisorPdf = function () {
            document.getElementById('modalVisorPdf').classList.remove('open');
            document.getElementById('spdfIframe').src = '';
        };

        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') window.cerrarVisorPdf();
        });
    })();
</script>
@endpush
