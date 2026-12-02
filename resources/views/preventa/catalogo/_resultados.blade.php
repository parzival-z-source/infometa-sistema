<div
    class="cat-resultados-fragment"
    data-count-text="{{ $totalEncontrados }} {{ $totalEncontrados === 1 ? 'producto encontrado' : 'productos encontrados' }}"
    data-hay-filtros="{{ ($hayFiltros ?? false) ? '1' : '0' }}"
>
    <div class="table-responsive">
        <table class="cat-table">
            <thead>
                <tr>
                    <th style="width: 84px;">Imagen</th>
                    <th>Nombre del Producto</th>
                    <th>Marca</th>
                    <th>Stock Disponible</th>
                    <th style="text-align: right;">Precio</th>
                    <th style="text-align: right;">Acciones</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($productos as $prod)
                    @php
                        $disp = (int) $prod->stock_disponible;
                        $min = (int) $prod->stock_minimo;
                        $prefijoCat = $prod->categoria?->prefijo_sku ?? 'PRD';
                        $precioUsd = $prod->moneda_venta === 'BOB'
                            ? ($tasaUsd > 0 ? round((float) $prod->precio_venta / $tasaUsd, 2) : (float) $prod->precio_venta)
                            : (float) $prod->precio_venta;
                        $precioBs = $prod->moneda_venta === 'BOB'
                            ? (float) $prod->precio_venta
                            : ($tasaUsd > 0 ? round($precioUsd * $tasaUsd, 2) : 0.0);

                        $prodPayload = [
                            'sku' => $prod->sku,
                            'nombre' => $prod->nombre,
                            'marca' => $prod->marca,
                            'categoria_prefijo' => $prefijoCat,
                            'categoria_nombre' => $prod->categoria?->nombre ?? 'Catálogo',
                            'especificaciones' => (string) ($prod->especificaciones ?? ''),
                            'requiere_serie' => (bool) $prod->requiere_serie,
                            'stock_disponible' => $disp,
                            'stock_minimo' => $min,
                            'precio_bs_fmt' => number_format($precioBs, 2, ',', '.'),
                            'precio_usd_fmt' => number_format($precioUsd, 2, ',', '.'),
                        ];

                        $altPayload = [
                            'id_categoria' => $prod->id_categoria,
                            'sku' => $prod->sku,
                            'nombre' => $prod->nombre,
                            'categoria_nombre' => $prod->categoria?->nombre ?? 'Categoría',
                        ];
                    @endphp
                    <tr>
                        <td>
                            <div class="cat-thumb" title="{{ $prod->categoria?->nombre ?? 'Producto' }}">
                                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <rect x="4" y="4" width="16" height="16" rx="2"></rect>
                                    <rect x="9" y="9" width="6" height="6"></rect>
                                    <line x1="9" y1="1" x2="9" y2="4"></line>
                                    <line x1="15" y1="1" x2="15" y2="4"></line>
                                    <line x1="9" y1="20" x2="9" y2="23"></line>
                                    <line x1="15" y1="20" x2="15" y2="23"></line>
                                </svg>
                                <span class="cat-thumb-code">{{ $prefijoCat }}</span>
                            </div>
                        </td>

                        <td>
                            <div class="cat-prod-name">{{ $prod->nombre }}</div>
                            @if ($prod->especificaciones)
                                <div class="cat-prod-specs">{{ \Illuminate\Support\Str::limit($prod->especificaciones, 95) }}</div>
                            @endif
                            <div class="cat-prod-sku">{{ $prod->sku }}</div>
                        </td>

                        <td class="cat-brand-cell">{{ $prod->marca }}</td>

                        <td>
                            @if ($disp <= 0)
                                <div class="cat-stock-main">
                                    <span class="cat-stock-dot" style="background-color: #FF383C;"></span>
                                    <span>0 unidades</span>
                                </div>
                                <div class="cat-stock-sub">
                                    <span style="color: #FF383C;">Agotado</span>
                                    <button
                                        type="button"
                                        class="cat-alt-link"
                                        data-payload="{{ json_encode($altPayload, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) }}"
                                        onclick="abrirModalAlternativas(JSON.parse(this.dataset.payload))"
                                    >
                                        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                            <polyline points="17 1 21 5 17 9"></polyline>
                                            <path d="M3 11V9a4 4 0 0 1 4-4h14"></path>
                                            <polyline points="7 23 3 19 7 15"></polyline>
                                            <path d="M21 13v2a4 4 0 0 1-4 4H3"></path>
                                        </svg>
                                        <span>Ver alternativas similares</span>
                                    </button>
                                </div>
                            @elseif ($disp <= $min)
                                <div class="cat-stock-main">
                                    <span class="cat-stock-dot" style="background-color: #9C6B13;"></span>
                                    <span>{{ $disp }} {{ $disp === 1 ? 'unidad' : 'unidades' }}</span>
                                </div>
                                <div class="cat-stock-sub">
                                    <span style="color: #9C6B13;">Stock bajo</span>
                                </div>
                            @else
                                <div class="cat-stock-main">
                                    <span class="cat-stock-dot" style="background-color: #25815F;"></span>
                                    <span>{{ $disp }} {{ $disp === 1 ? 'unidad' : 'unidades' }}</span>
                                </div>
                            @endif
                        </td>

                        <td style="text-align: right;">
                            <div class="cat-price-bs">Bs. {{ number_format($precioBs, 2, ',', '.') }}</div>
                            <div class="cat-price-usd">aprox. $us {{ number_format($precioUsd, 2, ',', '.') }}</div>
                        </td>

                        <td style="text-align: right;">
                            <div class="cat-actions-wrap">
                                <button
                                    type="button"
                                    class="btn-add-proforma"
                                    data-payload="{{ json_encode($prodPayload, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) }}"
                                    onclick="agregarAProforma(JSON.parse(this.dataset.payload))"
                                    @disabled($disp <= 0)
                                >
                                    + Agregar a Proforma
                                </button>
                                <button
                                    type="button"
                                    class="btn-eye-detail"
                                    title="Ver detalles del producto"
                                    aria-label="Ver detalles de {{ $prod->nombre }}"
                                    data-payload="{{ json_encode($prodPayload, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) }}"
                                    onclick="abrirModalDetalle(JSON.parse(this.dataset.payload))"
                                >
                                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                                        <circle cx="12" cy="12" r="3"></circle>
                                    </svg>
                                </button>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" style="text-align: center; padding: 36px 20px; color: #697586;">
                            No se encontraron productos con los filtros seleccionados.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <!-- Pie de tabla con paginación limpia -->
    <div class="cat-card-footer">
        <span class="cat-showing-text">
            Mostrando {{ $productos->firstItem() ?? 0 }}–{{ $productos->lastItem() ?? 0 }} de {{ $productos->total() }} productos
        </span>

        @if ($productos->hasPages())
            <nav class="cat-pagination" aria-label="Paginación de catálogo">
                <a
                    href="{{ $productos->previousPageUrl() ?? '#' }}"
                    data-page="{{ max(1, $productos->currentPage() - 1) }}"
                    class="cat-page-btn {{ $productos->onFirstPage() ? 'disabled' : '' }}"
                    aria-label="Anterior"
                >
                    ‹
                </a>

                @for ($page = 1; $page <= $productos->lastPage(); $page++)
                    <a
                        href="{{ $productos->url($page) }}"
                        data-page="{{ $page }}"
                        class="cat-page-btn {{ $page === $productos->currentPage() ? 'active' : '' }}"
                    >
                        {{ $page }}
                    </a>
                @endfor

                <a
                    href="{{ $productos->nextPageUrl() ?? '#' }}"
                    data-page="{{ min($productos->lastPage(), $productos->currentPage() + 1) }}"
                    class="cat-page-btn {{ $productos->hasMorePages() ? '' : 'disabled' }}"
                    aria-label="Siguiente"
                >
                    ›
                </a>
            </nav>
        @endif
    </div>
</div>
