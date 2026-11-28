@extends('layouts.app')

@section('title', 'Buscador de Catálogo y Sustitutos (CU-01) — InfoMeta')
@section('breadcrumb-parent', 'Panel de Preventa')
@section('breadcrumb-current', 'Catálogo / Búsqueda')

@section('content')
    @php
        $tasaUsd = $tasaVigente ? (float) $tasaVigente->tasa_usd : 0.0;
    @endphp

    <div class="page-header">
        <div class="page-title-group">
            <span class="page-eyebrow">Consulta Comercial · CU-01 · RF-03</span>
            <h1 class="page-title">Buscador Indexado de Catálogo y Sustitutos</h1>
            <p class="page-subtitle">
                Consulta stock disponible en tiempo real y precios en USD / Bs. (TC en solo lectura:
                {{ $tasaVigente ? 'Bs. ' . number_format($tasaUsd, 2) : 'No fijada' }}).
            </p>
        </div>
        <div class="header-actions">
            <a href="{{ route('preventa.cotizaciones.create') }}" class="btn btn-primary">Ir al Cotizador / Armado</a>
        </div>
    </div>

    <section class="card">
        <form method="GET" action="{{ route('preventa.catalogo') }}" class="toolbar">
            <input
                type="text"
                name="buscar"
                value="{{ request('buscar') }}"
                class="input-control search-input"
                placeholder="Buscar por SKU, nombre, marca, categoría o especificación (ej. AM4, DDR4, NVMe)..."
            />
            <div class="toolbar-filters">
                <select name="id_categoria" class="input-control">
                    <option value="">Todas las categorías</option>
                    @foreach ($categorias as $cat)
                        <option value="{{ $cat->id_categoria }}" @selected((string) request('id_categoria') === (string) $cat->id_categoria)>
                            {{ $cat->prefijo_sku }} · {{ $cat->nombre }}
                        </option>
                    @endforeach
                </select>

                <select name="disponibilidad" class="input-control">
                    <option value="">Disponibilidad: Todos</option>
                    <option value="disponible" @selected(request('disponibilidad') === 'disponible')>Con stock disponible</option>
                    <option value="agotado" @selected(request('disponibilidad') === 'agotado')>Agotados</option>
                </select>

                <button type="submit" class="btn btn-secondary">Buscar</button>
                @if (request()->hasAny(['buscar', 'id_categoria', 'disponibilidad']))
                    <a href="{{ route('preventa.catalogo') }}" class="btn btn-secondary">Limpiar</a>
                @endif
            </div>
        </form>

        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>SKU</th>
                        <th>Producto y Especificaciones</th>
                        <th>Precio USD / Bs.</th>
                        <th>Stock Disponible</th>
                        <th>Estado</th>
                        <th style="text-align: right;">Acción en Mostrador</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($productos as $prod)
                        @php
                            $disp = (int) $prod->stock_disponible;
                            $precioUsd = $prod->moneda_venta === 'BOB'
                                ? ($tasaUsd > 0 ? round((float) $prod->precio_venta / $tasaUsd, 2) : (float) $prod->precio_venta)
                                : (float) $prod->precio_venta;
                            $precioBs = $prod->moneda_venta === 'BOB'
                                ? (float) $prod->precio_venta
                                : ($tasaUsd > 0 ? round($precioUsd * $tasaUsd, 2) : 0);
                        @endphp
                        <tr>
                            <td><span class="code-mono">{{ $prod->sku }}</span></td>
                            <td>
                                <span class="cell-main">{{ $prod->nombre }}</span>
                                <span class="cell-sub">
                                    {{ $prod->categoria?->nombre }} · {{ $prod->marca }}
                                    @if ($prod->especificaciones)
                                        — {{ $prod->especificaciones }}
                                    @endif
                                </span>
                            </td>
                            <td>
                                <span class="cell-main">$us {{ number_format($precioUsd, 2) }}</span>
                                <span class="cell-sub">Bs. {{ number_format($precioBs, 2) }}</span>
                            </td>
                            <td>
                                <strong style="font-size: 15px; color: {{ $disp > 0 ? 'var(--text-primary)' : 'var(--danger-text)' }};">
                                    {{ $disp }}
                                </strong>
                            </td>
                            <td>
                                @if ($disp > 0)
                                    <span class="badge badge-success">● Disponible</span>
                                @else
                                    <span class="badge badge-danger">● Agotado</span>
                                @endif
                            </td>
                            <td style="text-align: right; white-space: nowrap;">
                                @if ($disp > 0)
                                    <a href="{{ route('preventa.cotizaciones.create', ['sku' => $prod->sku]) }}" class="btn btn-primary btn-sm">
                                        + Agregar a Cotización
                                    </a>
                                @else
                                    <div style="display: inline-flex; gap: 6px;">
                                        <button type="button" class="btn btn-secondary btn-sm" disabled style="opacity: 0.5; cursor: not-allowed;">
                                            Sin Stock
                                        </button>
                                        <button
                                            type="button"
                                            class="btn btn-secondary btn-sm"
                                            style="border-color: var(--primary); color: var(--primary);"
                                            onclick="mostrarSustitutos({{ $prod->id_categoria }}, '{{ addslashes($prod->nombre) }}', '{{ addslashes($prod->categoria?->nombre ?? 'Categoría') }}')"
                                        >
                                            Ver alternativas similares
                                        </button>
                                    </div>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" style="text-align: center; padding: 28px; color: var(--text-muted);">
                                No se encontraron productos con esos términos de búsqueda.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <!-- MODAL DE SUSTITUTOS DISPONIBLES (RF-03) -->
    <div id="modalSustitutos" class="modal-backdrop">
        <div class="modal-card" style="max-width: 680px;">
            <div class="modal-header">
                <div>
                    <h2 class="modal-title">Alternativas Similares Disponibles</h2>
                    <p id="subtituloSustitutos" class="cell-sub"></p>
                </div>
                <button type="button" class="modal-close" onclick="cerrarModalSustitutos()">×</button>
            </div>

            <div id="contenidoSustitutos" style="display: flex; flex-direction: column; gap: 10px;"></div>

            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="cerrarModalSustitutos()">Cerrar</button>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
<script>
    const sustitutosPorCategoria = {!! json_encode($sustitutosPorCategoria, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!};
    const cotizarBaseUrl = "{{ route('preventa.cotizaciones.create') }}";

    function mostrarSustitutos(idCategoria, nombreAgotado, nombreCategoria) {
        document.getElementById('subtituloSustitutos').textContent =
            `Sustitutos activos en "${nombreCategoria}" con stock disponible para reemplazar: ${nombreAgotado}`;

        const lista = sustitutosPorCategoria[idCategoria] || [];
        const contenedor = document.getElementById('contenidoSustitutos');

        if (lista.length === 0) {
            contenedor.innerHTML = `
                <div class="banner-warning">
                    Actualmente no existen otras unidades disponibles con stock mayor a 0 en la categoría <strong>${nombreCategoria}</strong>.
                </div>
            `;
        } else {
            contenedor.innerHTML = lista.map(item => `
                <div style="padding: 12px 14px; border: 1px solid var(--border-light); border-radius: var(--radius-md); display: flex; justify-content: space-between; align-items: center; gap: 12px; flex-wrap: wrap;">
                    <div style="flex: 1; min-width: 220px;">
                        <span class="code-mono">${item.sku}</span>
                        <span class="cell-main">${item.nombre}</span>
                        <span class="cell-sub">${item.marca} ${item.especificaciones ? '· ' + item.especificaciones : ''}</span>
                    </div>
                    <div style="text-align: right;">
                        <span class="cell-main">$us ${item.precio_usd} <span style="font-weight:400; color:var(--text-muted);">(Bs. ${item.precio_bs})</span></span>
                        <span class="badge badge-success" style="margin-top: 4px;">Disponible: ${item.stock_disponible}</span>
                    </div>
                    <a href="${cotizarBaseUrl}?sku=${encodeURIComponent(item.sku)}" class="btn btn-primary btn-sm">
                        + Cotizar
                    </a>
                </div>
            `).join('');
        }

        document.getElementById('modalSustitutos').classList.add('open');
    }

    function cerrarModalSustitutos() {
        document.getElementById('modalSustitutos').classList.remove('open');
    }
</script>
@endpush
