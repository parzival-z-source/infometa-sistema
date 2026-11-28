@extends('layouts.app')

@section('title', 'Manuales y Guías SOP (CU-15) — Taller | InfoMeta')
@section('breadcrumb-parent', 'Panel de Taller')
@section('breadcrumb-current', 'Manuales y Guías (SOP)')

@section('content')
    <div class="page-header">
        <div class="page-title-group">
            <span class="page-eyebrow">Consulta Técnica en Solo Lectura · CU-15</span>
            <h1 class="page-title">Manuales y Guías Operativas (SOP)</h1>
            <p class="page-subtitle">Consulta procedimientos estándar de ensamblaje, manuales de fabricantes y lineamientos de garantía.</p>
        </div>
    </div>

    <section class="card">
        <form method="GET" action="{{ route('taller.sop') }}" class="toolbar">
            <input
                type="text"
                name="buscar"
                value="{{ request('buscar') }}"
                class="input-control search-input"
                placeholder="Buscar manual por título o palabra clave..."
            />
            <div class="toolbar-filters">
                <select name="categoria" class="input-control">
                    <option value="">Todas las categorías</option>
                    <option value="SOP" @selected(request('categoria') === 'SOP')>SOP</option>
                    <option value="Fabricantes" @selected(request('categoria') === 'Fabricantes')>Fabricantes</option>
                    <option value="Garantías" @selected(request('categoria') === 'Garantías')>Garantías</option>
                </select>
                <button type="submit" class="btn btn-secondary">Buscar</button>
                @if (request()->hasAny(['buscar', 'categoria']))
                    <a href="{{ route('taller.sop') }}" class="btn btn-secondary">Limpiar</a>
                @endif
            </div>
        </form>

        <div class="card-body">
            @if ($documentos->isEmpty())
                <div style="text-align: center; padding: 32px; color: var(--text-muted);">
                    No hay manuales publicados que coincidan con tu búsqueda.
                </div>
            @else
                <div class="form-grid-3">
                    @foreach ($documentos as $doc)
                        @php
                            $urlPdf = asset('storage/' . $doc->ruta_pdf);
                        @endphp
                        <div class="card" style="padding: 18px; display: flex; flex-direction: column; justify-content: space-between; gap: 14px;">
                            <div>
                                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 8px;">
                                    <span class="badge badge-info">{{ $doc->categoria }}</span>
                                    <span class="code-mono" style="font-size: 11px;">{{ $doc->fecha_actualizacion->format('d/m/Y') }}</span>
                                </div>
                                <span class="cell-main" style="font-size: 14.5px; line-height: 1.4;">{{ $doc->titulo }}</span>
                            </div>

                            <div style="display: flex; gap: 8px;">
                                <button
                                    type="button"
                                    class="btn btn-primary btn-sm"
                                    style="flex: 1;"
                                    onclick="abrirVisorTaller('{{ $urlPdf }}', '{{ addslashes($doc->titulo) }}')"
                                >
                                    Leer en Pantalla
                                </button>
                                <a href="{{ $urlPdf }}" download class="btn btn-secondary btn-sm">
                                    Descargar PDF
                                </a>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </section>

    <!-- MODAL VISOR PDF EMBEBIDO -->
    <div id="modalVisorTaller" class="modal-backdrop">
        <div class="modal-card" style="max-width: 960px; width: 96%;">
            <div class="modal-header">
                <h2 id="tituloVisorTaller" class="modal-title"></h2>
                <button type="button" class="modal-close" onclick="cerrarVisorTaller()">×</button>
            </div>
            <iframe id="iframeVisorTaller" src="" style="width: 100%; height: 75vh; border: 1px solid var(--border-light); border-radius: var(--radius-md);"></iframe>
            <div class="modal-footer">
                <a id="linkDescargaModal" href="#" download class="btn btn-secondary">Descargar PDF</a>
                <button type="button" class="btn btn-primary" onclick="cerrarVisorTaller()">Cerrar Visor</button>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
<script>
    function abrirVisorTaller(url, titulo) {
        document.getElementById('tituloVisorTaller').textContent = titulo;
        document.getElementById('iframeVisorTaller').src = url;
        document.getElementById('linkDescargaModal').href = url;
        document.getElementById('modalVisorTaller').classList.add('open');
    }

    function cerrarVisorTaller() {
        document.getElementById('modalVisorTaller').classList.remove('open');
        document.getElementById('iframeVisorTaller').src = '';
    }
</script>
@endpush
