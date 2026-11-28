@extends('layouts.app')

@section('title', 'Gestión de Manuales SOP (CU-15) — InfoMeta')
@section('breadcrumb-parent', 'Panel de Administrador')
@section('breadcrumb-current', 'Manuales SOP')

@section('content')
    <div class="page-header">
        <div class="page-title-group">
            <span class="page-eyebrow">Documentación Técnica · CU-15</span>
            <h1 class="page-title">Repositorio de Manuales y Guías SOP</h1>
            <p class="page-subtitle">Publica manuales internos SOP, hojas técnicas de fabricantes y políticas de garantía en formato PDF (máx. 20 MB).</p>
        </div>
        <div class="header-actions">
            <button type="button" class="btn btn-primary" onclick="abrirModalCrearSop()">+ Subir Documento PDF</button>
        </div>
    </div>

    <section class="kpi-grid">
        <div class="kpi-card">
            <div class="kpi-info">
                <span class="kpi-label">Manuales activos</span>
                <span class="kpi-value">{{ $totalActivos }}</span>
                <span class="kpi-meta positive">Disponibles en Taller Técnico</span>
            </div>
            <div class="kpi-icon blue">PDF</div>
        </div>
        <div class="kpi-card">
            <div class="kpi-info">
                <span class="kpi-label">Procedimientos SOP</span>
                <span class="kpi-value">{{ $totalSop }}</span>
                <span class="kpi-meta">Estándares internos de armado</span>
            </div>
            <div class="kpi-icon green">SOP</div>
        </div>
        <div class="kpi-card">
            <div class="kpi-info">
                <span class="kpi-label">Documentos archivados</span>
                <span class="kpi-value">{{ $totalArchivados }}</span>
                <span class="kpi-meta">Ocultos del visor de Taller</span>
            </div>
            <div class="kpi-icon amber">ARC</div>
        </div>
    </section>

    <section class="card">
        <form method="GET" action="{{ route('admin.sop') }}" class="toolbar">
            <input
                type="text"
                name="buscar"
                value="{{ request('buscar') }}"
                class="input-control search-input"
                placeholder="Buscar manual o guía por título..."
            />
            <div class="toolbar-filters">
                <select name="categoria" class="input-control">
                    <option value="">Todas las categorías</option>
                    <option value="SOP" @selected(request('categoria') === 'SOP')>SOP</option>
                    <option value="Fabricantes" @selected(request('categoria') === 'Fabricantes')>Fabricantes</option>
                    <option value="Garantías" @selected(request('categoria') === 'Garantías')>Garantías</option>
                </select>
                <button type="submit" class="btn btn-secondary">Filtrar</button>
                @if (request()->hasAny(['buscar', 'categoria']))
                    <a href="{{ route('admin.sop') }}" class="btn btn-secondary">Limpiar</a>
                @endif
            </div>
        </form>

        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Título del Documento</th>
                        <th>Categoría</th>
                        <th>Última Actualización</th>
                        <th>Estado</th>
                        <th style="text-align: right;">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($documentos as $doc)
                        @php
                            $archivado = str_starts_with($doc->titulo, '[ARCHIVADO] ');
                            $tituloLimpio = preg_replace('/^\[ARCHIVADO\]\s*/i', '', $doc->titulo);
                            $pdfUrl = asset('storage/' . $doc->ruta_pdf);
                        @endphp
                        <tr style="{{ $archivado ? 'opacity: 0.65;' : '' }}">
                            <td><span class="code-mono">#{{ $doc->id_doc }}</span></td>
                            <td>
                                <span class="cell-main">{{ $tituloLimpio }}</span>
                                <span class="cell-sub">Subido por: {{ $doc->administrador?->nombre_completo }}</span>
                            </td>
                            <td><span class="badge badge-info">{{ $doc->categoria }}</span></td>
                            <td><span class="code-mono">{{ $doc->fecha_actualizacion->format('d/m/Y H:i') }}</span></td>
                            <td>
                                @if ($archivado)
                                    <span class="badge badge-neutral">Archivado</span>
                                @else
                                    <span class="badge badge-success">● Publicado</span>
                                @endif
                            </td>
                            <td style="text-align: right; white-space: nowrap;">
                                <div style="display: inline-flex; gap: 6px;">
                                    <button type="button" class="btn btn-secondary btn-sm" onclick="previsualizarPdf('{{ $pdfUrl }}', '{{ addslashes($tituloLimpio) }}')">
                                        Ver PDF
                                    </button>
                                    @php
                                        $sopPayload = [
                                            'id_doc' => $doc->id_doc,
                                            'titulo' => $tituloLimpio,
                                            'categoria' => $doc->categoria,
                                        ];
                                    @endphp
                                    <button
                                        type="button"
                                        class="btn btn-secondary btn-sm"
                                        data-payload="{{ json_encode($sopPayload, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) }}"
                                        onclick="abrirModalEditarSop(JSON.parse(this.dataset.payload))"
                                    >
                                        Reemplazar / Editar
                                    </button>
                                    <form method="POST" action="{{ route('admin.sop.toggle-archivo', $doc->id_doc) }}" style="display: inline;">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="btn {{ $archivado ? 'btn-success-outline' : 'btn-danger-outline' }} btn-sm">
                                            {{ $archivado ? 'Restaurar' : 'Archivar' }}
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" style="text-align: center; padding: 28px; color: var(--text-muted);">
                                Aún no se han publicado manuales PDF en el repositorio.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <!-- MODAL SUBIR NUEVO SOP -->
    <div id="modalCrearSop" class="modal-backdrop">
        <div class="modal-card">
            <div class="modal-header">
                <div>
                    <h2 class="modal-title">Publicar Nuevo Manual PDF</h2>
                    <p class="cell-sub">Formato permitido: PDF hasta 20 MB.</p>
                </div>
                <button type="button" class="modal-close" onclick="cerrarModalesSop()">×</button>
            </div>
            <form method="POST" action="{{ route('admin.sop.store') }}" enctype="multipart/form-data" style="display: flex; flex-direction: column; gap: 14px;">
                @csrf
                <div class="form-group">
                    <label class="form-label">Título del Manual *</label>
                    <input type="text" name="titulo" class="input-control" placeholder="Ej. SOP-01 Protocolo de Aplicación Térmica y Torque AM5" required />
                </div>
                <div class="form-group">
                    <label class="form-label">Categoría *</label>
                    <select name="categoria" class="input-control" required>
                        <option value="SOP">SOP (Procedimiento Operativo Estándar)</option>
                        <option value="Fabricantes">Fabricantes (Manuales de Placas / Fuentes)</option>
                        <option value="Garantías">Garantías (Políticas RMA y Cobertura)</option>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">Archivo PDF (máx. 20 MB) *</label>
                    <input type="file" name="archivo_pdf" accept="application/pdf" class="input-control" style="padding-top: 7px;" required />
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" onclick="cerrarModalesSop()">Cancelar</button>
                    <button type="submit" class="btn btn-primary">Subir y Publicar</button>
                </div>
            </form>
        </div>
    </div>

    <!-- MODAL EDITAR / REEMPLAZAR SOP -->
    <div id="modalEditarSop" class="modal-backdrop">
        <div class="modal-card">
            <div class="modal-header">
                <div>
                    <h2 class="modal-title">Editar o Reemplazar PDF</h2>
                    <p class="cell-sub">Si seleccionas un nuevo PDF reemplazará la versión actual.</p>
                </div>
                <button type="button" class="modal-close" onclick="cerrarModalesSop()">×</button>
            </div>
            <form id="formEditarSop" method="POST" action="" enctype="multipart/form-data" style="display: flex; flex-direction: column; gap: 14px;">
                @csrf
                @method('PUT')
                <div class="form-group">
                    <label class="form-label">Título del Manual *</label>
                    <input id="es_titulo" type="text" name="titulo" class="input-control" required />
                </div>
                <div class="form-group">
                    <label class="form-label">Categoría *</label>
                    <select id="es_categoria" name="categoria" class="input-control" required>
                        <option value="SOP">SOP</option>
                        <option value="Fabricantes">Fabricantes</option>
                        <option value="Garantías">Garantías</option>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">Reemplazar Archivo PDF (opcional, máx. 20 MB)</label>
                    <input type="file" name="archivo_pdf" accept="application/pdf" class="input-control" style="padding-top: 7px;" />
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" onclick="cerrarModalesSop()">Cancelar</button>
                    <button type="submit" class="btn btn-primary">Guardar Cambios</button>
                </div>
            </form>
        </div>
    </div>

    <!-- MODAL VISOR PDF -->
    <div id="modalVisorPdfAdmin" class="modal-backdrop">
        <div class="modal-card" style="max-width: 920px; width: 95%;">
            <div class="modal-header">
                <h2 id="visorTituloAdmin" class="modal-title"></h2>
                <button type="button" class="modal-close" onclick="cerrarModalesSop()">×</button>
            </div>
            <iframe id="iframePdfAdmin" src="" style="width: 100%; height: 72vh; border: 1px solid var(--border-light); border-radius: var(--radius-md);"></iframe>
        </div>
    </div>
@endsection

@push('scripts')
<script>
    const sopAdminBaseUrl = "{{ url('/admin/sop') }}";

    function abrirModalCrearSop() {
        cerrarModalesSop();
        document.getElementById('modalCrearSop').classList.add('open');
    }

    function abrirModalEditarSop(doc) {
        cerrarModalesSop();
        document.getElementById('formEditarSop').action = `${sopAdminBaseUrl}/${doc.id_doc}`;
        document.getElementById('es_titulo').value = doc.titulo;
        document.getElementById('es_categoria').value = doc.categoria;
        document.getElementById('modalEditarSop').classList.add('open');
    }

    function previsualizarPdf(url, titulo) {
        cerrarModalesSop();
        document.getElementById('visorTituloAdmin').textContent = titulo;
        document.getElementById('iframePdfAdmin').src = url;
        document.getElementById('modalVisorPdfAdmin').classList.add('open');
    }

    function cerrarModalesSop() {
        document.getElementById('modalCrearSop').classList.remove('open');
        document.getElementById('modalEditarSop').classList.remove('open');
        document.getElementById('modalVisorPdfAdmin').classList.remove('open');
        document.getElementById('iframePdfAdmin').src = '';
    }
</script>
@endpush
