@extends('layouts.app')

@section('title', 'Catálogo de Productos — InfoMeta')
@section('breadcrumb-parent', 'Ventas')
@section('breadcrumb-current', 'Catálogo')

@section('content')
    @php
        $ordenActual = request('orden', 'recomendados');
        $qActual = request('q', request('buscar', ''));
        $catActual = request('categoria', request('id_categoria', ''));
        $marcaActual = request('marca', '');
        $soloDispActual = request()->boolean('solo_disponibles') || request('disponibilidad') === 'disponible';
        $hayFiltros = $qActual !== '' || $catActual !== '' || $marcaActual !== '' || $soloDispActual || $ordenActual !== 'recomendados';
    @endphp

    <style>
        .cat-page {
            display: flex;
            flex-direction: column;
            gap: 18px;
        }

        /* Encabezado */
        .cat-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
            flex-wrap: wrap;
        }

        .cat-title {
            font-size: 28px;
            font-weight: 700;
            color: #172333;
            line-height: 1.2;
            letter-spacing: -0.02em;
        }

        .cat-subtitle {
            font-size: 13px;
            color: #697586;
            margin-top: 4px;
        }

        .btn-ver-proforma {
            height: 42px;
            padding: 0 14px;
            background-color: #FFFFFF;
            border: 1px solid #E5E9EF;
            border-radius: 8px;
            display: inline-flex;
            align-items: center;
            gap: 10px;
            text-decoration: none;
            color: #172333;
            font-size: 13.5px;
            font-weight: 600;
            transition: border-color 0.15s ease, background-color 0.15s ease;
            box-shadow: 0 1px 2px rgba(23, 35, 51, 0.03);
        }

        .btn-ver-proforma:hover {
            border-color: #CBD5E1;
            background-color: #F8FAFC;
        }

        .proforma-badge {
            min-width: 24px;
            height: 24px;
            padding: 0 7px;
            border-radius: 6px;
            background-color: #F5F7FA;
            border: 1px solid #E5E9EF;
            color: #172333;
            font-size: 12px;
            font-weight: 700;
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }

        /* Buscador grande 60px */
        .cat-search-form {
            display: flex;
            flex-direction: column;
            gap: 12px;
        }

        .cat-search-bar {
            height: 60px;
            background-color: #FFFFFF;
            border: 1px solid #E5E9EF;
            border-radius: 8px;
            padding: 0 18px;
            display: flex;
            align-items: center;
            gap: 12px;
            transition: border-color 0.15s ease, box-shadow 0.15s ease;
        }

        .cat-search-bar:focus-within {
            border-color: #2264E5;
            box-shadow: 0 0 0 3px rgba(34, 100, 229, 0.12);
        }

        .cat-search-input {
            flex: 1;
            min-width: 0;
            border: none;
            outline: none;
            background: transparent;
            font-family: var(--font-sans);
            font-size: 15px;
            color: #172333;
        }

        .cat-search-input::placeholder {
            color: #8A95A4;
        }

        .cat-kbd {
            padding: 4px 8px;
            border-radius: 6px;
            border: 1px solid #E5E9EF;
            background-color: #F8FAFC;
            color: #697586;
            font-family: var(--font-mono);
            font-size: 11px;
            font-weight: 600;
            white-space: nowrap;
            flex-shrink: 0;
        }

        /* Fila de filtros */
        .cat-filters-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            flex-wrap: wrap;
        }

        .cat-filters-left {
            display: flex;
            align-items: center;
            gap: 10px;
            flex-wrap: wrap;
        }

        .cat-filter-select {
            height: 36px;
            padding: 0 12px;
            border: 1px solid #E5E9EF;
            border-radius: 8px;
            background-color: #FFFFFF;
            color: #172333;
            font-family: var(--font-sans);
            font-size: 13px;
            outline: none;
            cursor: pointer;
        }

        .cat-filter-select:focus {
            border-color: #2264E5;
        }

        .cat-check-label {
            height: 36px;
            padding: 0 12px;
            border: 1px solid #E5E9EF;
            border-radius: 8px;
            background-color: #FFFFFF;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            font-size: 13px;
            color: #172333;
            cursor: pointer;
            user-select: none;
        }

        .cat-check-label input {
            width: 15px;
            height: 15px;
            accent-color: #2264E5;
            cursor: pointer;
        }

        .cat-found-count {
            font-size: 12px;
            color: #697586;
            font-weight: 500;
        }

        /* Tarjeta de tabla */
        .cat-table-card {
            background-color: #FFFFFF;
            border: 1px solid #E5E9EF;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: var(--shadow-card);
        }

        .cat-card-header {
            min-height: 58px;
            padding: 12px 20px;
            border-bottom: 1px solid #E5E9EF;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            flex-wrap: wrap;
        }

        .cat-units-wrap {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            font-size: 13.5px;
            font-weight: 600;
            color: #172333;
        }

        .cat-units-badge {
            padding: 3px 10px;
            border-radius: 6px;
            background-color: #F5F7FA;
            border: 1px solid #E5E9EF;
            color: #172333;
            font-family: var(--font-mono);
            font-size: 12px;
            font-weight: 600;
        }

        .cat-table {
            width: 100%;
            border-collapse: collapse;
        }

        .cat-table thead tr {
            background-color: #F8FAFC;
            border-bottom: 1px solid #E5E9EF;
        }

        .cat-table th {
            padding: 12px 16px;
            text-align: left;
            font-size: 11.5px;
            font-weight: 600;
            color: #697586;
            white-space: nowrap;
        }

        .cat-table td {
            padding: 14px 16px;
            border-bottom: 1px solid #EEF2F6;
            vertical-align: middle;
        }

        .cat-table tbody tr:last-child td {
            border-bottom: none;
        }

        .cat-table tbody tr:hover {
            background-color: #FAFBFD;
        }

        /* Miniatura de producto */
        .cat-thumb {
            width: 60px;
            height: 56px;
            border-radius: 6px;
            background-color: #F1F5F9;
            border: 1px solid #E5E9EF;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            gap: 2px;
            color: #475569;
            flex-shrink: 0;
        }

        .cat-thumb-code {
            font-family: var(--font-mono);
            font-size: 10px;
            font-weight: 700;
            letter-spacing: 0.4px;
            color: #475569;
        }

        .cat-prod-name {
            font-size: 13px;
            font-weight: 600;
            color: #172333;
            line-height: 1.35;
        }

        .cat-prod-specs {
            font-size: 11px;
            color: #697586;
            margin-top: 2px;
            line-height: 1.35;
            max-width: 340px;
        }

        .cat-prod-sku {
            font-family: var(--font-mono);
            font-size: 9.5px;
            color: #8A95A4;
            margin-top: 3px;
            letter-spacing: 0.2px;
        }

        .cat-brand-cell {
            font-size: 12px;
            color: #697586;
            white-space: nowrap;
        }

        /* Stock */
        .cat-stock-main {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            font-size: 12.5px;
            font-weight: 600;
            color: #172333;
            white-space: nowrap;
        }

        .cat-stock-dot {
            width: 8px;
            height: 8px;
            border-radius: 9999px;
            flex-shrink: 0;
        }

        .cat-stock-sub {
            margin-top: 4px;
            display: flex;
            align-items: center;
            gap: 8px;
            flex-wrap: wrap;
            font-size: 11px;
            font-weight: 600;
        }

        .cat-alt-link {
            background: transparent;
            border: none;
            padding: 0;
            color: #0088FF;
            font-family: var(--font-sans);
            font-size: 11px;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 4px;
            cursor: pointer;
            text-decoration: none;
        }

        .cat-alt-link:hover {
            text-decoration: underline;
        }

        /* Precio */
        .cat-price-bs {
            font-size: 13px;
            font-weight: 600;
            color: #172333;
            white-space: nowrap;
        }

        .cat-price-usd {
            font-size: 10px;
            color: #8E8E93;
            margin-top: 2px;
            white-space: nowrap;
        }

        /* Botones de acción en tabla */
        .cat-actions-wrap {
            display: inline-flex;
            align-items: center;
            justify-content: flex-end;
            gap: 6px;
            white-space: nowrap;
        }

        .btn-add-proforma {
            height: 30px;
            padding: 0 11px;
            border-radius: 6px;
            border: none;
            background-color: #2264E5;
            color: #FFFFFF;
            font-family: var(--font-sans);
            font-size: 12px;
            font-weight: 500;
            display: inline-flex;
            align-items: center;
            gap: 5px;
            cursor: pointer;
            transition: background-color 0.15s ease;
        }

        .btn-add-proforma:hover:not(:disabled) {
            background-color: #1B52C0;
        }

        .btn-add-proforma:disabled {
            background-color: #8E8E93;
            opacity: 0.72;
            cursor: not-allowed;
        }

        .btn-eye-detail {
            width: 30px;
            height: 30px;
            border-radius: 6px;
            border: 1px solid #E5E9EF;
            background-color: #FFFFFF;
            color: #475569;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: background-color 0.15s ease, color 0.15s ease, border-color 0.15s ease;
        }

        .btn-eye-detail:hover {
            background-color: #F8FAFC;
            border-color: #CBD5E1;
            color: #172333;
        }

        /* Pie de tabla y paginación */
        .cat-card-footer {
            min-height: 60px;
            padding: 12px 20px;
            border-top: 1px solid #E5E9EF;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            flex-wrap: wrap;
        }

        .cat-showing-text {
            font-size: 12.5px;
            color: #697586;
        }

        .cat-pagination {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            flex-wrap: wrap;
        }

        .cat-page-btn {
            min-width: 30px;
            height: 30px;
            padding: 0 8px;
            border-radius: 6px;
            border: 1px solid #E5E9EF;
            background-color: #FFFFFF;
            color: #475569;
            font-size: 12.5px;
            font-weight: 500;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            transition: background-color 0.15s ease, color 0.15s ease;
        }

        .cat-page-btn:hover:not(.disabled):not(.active) {
            background-color: #F8FAFC;
            color: #172333;
        }

        .cat-page-btn.active {
            background-color: #172333;
            border-color: #172333;
            color: #FFFFFF;
            font-weight: 600;
        }

        .cat-page-btn.disabled {
            opacity: 0.45;
            pointer-events: none;
        }

        /* Modal Detalles del Producto */
        .modal-detalle-card {
            background-color: #FFFFFF;
            border-radius: 20px;
            width: 100%;
            max-width: 820px;
            box-shadow: 0 24px 60px rgba(15, 23, 42, 0.22);
            overflow: hidden;
            display: flex;
            flex-direction: column;
            max-height: 90vh;
        }

        .modal-detalle-header {
            padding: 20px 26px;
            border-bottom: 1px solid #E8EBEF;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
        }

        .modal-detalle-body {
            padding: 26px;
            overflow-y: auto;
            display: grid;
            grid-template-columns: minmax(220px, 320px) 1fr;
            gap: 28px;
            align-items: start;
        }

        .modal-detalle-visual {
            width: 100%;
            max-width: 320px;
            aspect-ratio: 1 / 1;
            border-radius: 12px;
            background-color: #F1F5F9;
            border: 1px solid #E5E9EF;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            gap: 10px;
            color: #475569;
        }

        .modal-detalle-name {
            font-size: 24px;
            font-weight: 600;
            color: #172333;
            line-height: 1.25;
        }

        .modal-detalle-sku {
            font-family: var(--font-mono);
            font-size: 12px;
            color: #8A95A4;
            margin-top: 4px;
        }

        .modal-detalle-price {
            font-size: 32px;
            font-weight: 700;
            color: #172333;
            line-height: 1.15;
            margin-top: 14px;
        }

        .modal-detalle-usd {
            font-size: 13px;
            color: #8E8E93;
            margin-top: 4px;
        }

        .modal-stock-pill {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 6px 12px;
            border-radius: 9999px;
            font-size: 12.5px;
            font-weight: 600;
            margin-top: 14px;
        }

        .modal-stock-pill.ok {
            background-color: #EAF6EE;
            color: #237448;
        }

        .modal-stock-pill.out {
            background-color: #FEF2F2;
            color: #B91C1C;
        }

        .modal-detalle-divider {
            height: 1px;
            background-color: #E8EBEF;
            margin: 18px 0;
        }

        .modal-specs-list {
            margin: 0;
            padding-left: 18px;
            display: flex;
            flex-direction: column;
            gap: 6px;
            font-size: 13.5px;
            color: #334155;
            line-height: 1.45;
        }

        .modal-detalle-footer {
            padding: 16px 26px;
            border-top: 1px solid #E8EBEF;
            display: flex;
            align-items: center;
            justify-content: flex-end;
            gap: 10px;
            background-color: #FFFFFF;
        }

        /* Modal Alternativas en Stock */
        .modal-alt-card {
            background-color: #FFFFFF;
            border-radius: 16px;
            width: 100%;
            max-width: 600px;
            box-shadow: 0 24px 60px rgba(15, 23, 42, 0.22);
            overflow: hidden;
            display: flex;
            flex-direction: column;
            max-height: 88vh;
        }

        .modal-alt-header {
            padding: 20px 24px 16px 24px;
            border-bottom: 1px solid #EAECF0;
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 12px;
        }

        .modal-alt-body {
            padding: 6px 24px;
            overflow-y: auto;
        }

        .alt-item-row {
            padding: 16px 0;
            border-bottom: 1px solid #EAECF0;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 14px;
        }

        .alt-item-row:last-child {
            border-bottom: none;
        }

        .alt-thumb {
            width: 72px;
            height: 72px;
            border-radius: 8px;
            background-color: #F1F5F9;
            border: 1px solid #E5E9EF;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            gap: 3px;
            color: #475569;
            flex-shrink: 0;
        }

        .alt-stock-badge {
            display: inline-flex;
            align-items: center;
            padding: 3px 9px;
            border-radius: 9999px;
            background-color: #EDF8F1;
            color: #237448;
            font-size: 11.5px;
            font-weight: 600;
        }

        .modal-alt-footer {
            padding: 14px 24px;
            border-top: 1px solid #EAECF0;
            display: flex;
            justify-content: center;
        }

        /* Toast de confirmación */
        .cat-toast {
            position: fixed;
            right: 24px;
            bottom: 24px;
            z-index: 90;
            background-color: #172333;
            color: #FFFFFF;
            padding: 12px 16px;
            border-radius: 10px;
            font-size: 13px;
            font-weight: 500;
            box-shadow: 0 12px 28px rgba(15, 23, 42, 0.28);
            display: flex;
            align-items: center;
            gap: 10px;
            opacity: 0;
            transform: translateY(12px);
            pointer-events: none;
            transition: opacity 0.2s ease, transform 0.2s ease;
        }

        .cat-toast.show {
            opacity: 1;
            transform: translateY(0);
        }

        .cat-toast.warn {
            background-color: #96651D;
        }

        @media (max-width: 768px) {
            .modal-detalle-body {
                grid-template-columns: 1fr;
            }

            .modal-detalle-visual {
                max-width: 100%;
                aspect-ratio: 16 / 9;
            }

            .alt-item-row {
                flex-wrap: wrap;
            }
        }
    </style>

    <div class="cat-page">
        <!-- Encabezado -->
        <div class="cat-header">
            <div>
                <h1 class="cat-title">Catálogo de productos</h1>
                <p class="cat-subtitle">Consulta disponibilidad y arma la próxima proforma de tu cliente.</p>
            </div>
            <a href="{{ route('preventa.cotizaciones.create') }}" class="btn-ver-proforma">
                <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                    <polyline points="14 2 14 8 20 8"></polyline>
                    <line x1="16" y1="13" x2="8" y2="13"></line>
                    <line x1="16" y1="17" x2="8" y2="17"></line>
                </svg>
                <span>Ver proforma</span>
                <span id="proformaDraftCount" class="proforma-badge">0</span>
            </a>
        </div>

        <!-- Buscador principal y filtros -->
        <form id="formFiltroCatalogo" method="GET" action="{{ route('preventa.catalogo') }}" class="cat-search-form">
            <div class="cat-search-bar">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#697586" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <circle cx="11" cy="11" r="8"></circle>
                    <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                </svg>
                <input
                    id="catalogoSearchInput"
                    type="text"
                    name="q"
                    value="{{ $qActual }}"
                    class="cat-search-input"
                    placeholder="Buscar por nombre del producto, marca o código SKU..."
                    autocomplete="off"
                />
                <kbd class="cat-kbd">Ctrl K</kbd>
            </div>

            <div class="cat-filters-row">
                <div class="cat-filters-left">
                    <select name="categoria" class="cat-filter-select" onchange="enviarFiltrosCatalogo()">
                        <option value="">Todas las categorías</option>
                        @foreach ($categorias as $cat)
                            <option value="{{ $cat->id_categoria }}" @selected((string) $catActual === (string) $cat->id_categoria)>
                                {{ $cat->nombre }}
                            </option>
                        @endforeach
                    </select>

                    <select name="marca" class="cat-filter-select" onchange="enviarFiltrosCatalogo()">
                        <option value="">Todas las marcas</option>
                        @foreach ($marcas as $marca)
                            <option value="{{ $marca }}" @selected((string) $marcaActual === (string) $marca)>
                                {{ $marca }}
                            </option>
                        @endforeach
                    </select>

                    <label class="cat-check-label">
                        <input
                            type="checkbox"
                            name="solo_disponibles"
                            value="1"
                            @checked($soloDispActual)
                            onchange="enviarFiltrosCatalogo()"
                        />
                        <span>Solo disponibles</span>
                    </label>

                    @if ($hayFiltros)
                        <a href="{{ route('preventa.catalogo') }}" class="btn btn-secondary btn-sm" style="height: 36px;">
                            Limpiar filtros
                        </a>
                    @endif
                </div>

                <span class="cat-found-count">
                    {{ $totalEncontrados }} {{ $totalEncontrados === 1 ? 'producto encontrado' : 'productos encontrados' }}
                </span>
            </div>
        </form>

        <!-- Tarjeta de tabla -->
        <section class="cat-table-card">
            <div class="cat-card-header">
                <div class="cat-units-wrap">
                    <span>Unidades disponibles</span>
                    <span class="cat-units-badge">{{ number_format($totalUnidadesDisponibles, 0, ',', '.') }}</span>
                </div>

                <div>
                    <select name="orden" form="formFiltroCatalogo" class="cat-filter-select" onchange="enviarFiltrosCatalogo()">
                        <option value="recomendados" @selected($ordenActual === 'recomendados')>Ordenar: Recomendados</option>
                        <option value="precio_asc" @selected($ordenActual === 'precio_asc')>Ordenar: Precio menor a mayor</option>
                        <option value="precio_desc" @selected($ordenActual === 'precio_desc')>Ordenar: Precio mayor a menor</option>
                        <option value="stock_desc" @selected($ordenActual === 'stock_desc')>Ordenar: Mayor stock disponible</option>
                    </select>
                </div>
            </div>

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
                            class="cat-page-btn {{ $productos->onFirstPage() ? 'disabled' : '' }}"
                            aria-label="Anterior"
                        >
                            ‹
                        </a>

                        @for ($page = 1; $page <= $productos->lastPage(); $page++)
                            <a
                                href="{{ $productos->url($page) }}"
                                class="cat-page-btn {{ $page === $productos->currentPage() ? 'active' : '' }}"
                            >
                                {{ $page }}
                            </a>
                        @endfor

                        <a
                            href="{{ $productos->nextPageUrl() ?? '#' }}"
                            class="cat-page-btn {{ $productos->hasMorePages() ? '' : 'disabled' }}"
                            aria-label="Siguiente"
                        >
                            ›
                        </a>
                    </nav>
                @endif
            </div>
        </section>
    </div>

    <!-- MODAL 1: DETALLES DEL PRODUCTO -->
    <div id="modalDetalleProducto" class="modal-backdrop" onclick="if (event.target === this) cerrarModalDetalle()">
        <div class="modal-detalle-card">
            <div class="modal-detalle-header">
                <h2 class="modal-title" style="font-size: 18px;">Detalles del Producto</h2>
                <button type="button" class="modal-close" onclick="cerrarModalDetalle()" aria-label="Cerrar">×</button>
            </div>

            <div class="modal-detalle-body">
                <div class="modal-detalle-visual">
                    <svg width="56" height="56" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <rect x="4" y="4" width="16" height="16" rx="2"></rect>
                        <rect x="9" y="9" width="6" height="6"></rect>
                        <line x1="9" y1="1" x2="9" y2="4"></line>
                        <line x1="15" y1="1" x2="15" y2="4"></line>
                        <line x1="9" y1="20" x2="9" y2="23"></line>
                        <line x1="15" y1="20" x2="15" y2="23"></line>
                        <line x1="20" y1="9" x2="23" y2="9"></line>
                        <line x1="20" y1="14" x2="23" y2="14"></line>
                        <line x1="1" y1="9" x2="4" y2="9"></line>
                        <line x1="1" y1="14" x2="4" y2="14"></line>
                    </svg>
                    <span id="det_prefijo" class="code-mono" style="font-size: 15px; font-weight: 700; color: #334155;">PRD</span>
                    <span id="det_marca_cat" style="font-size: 12px; color: #697586;"></span>
                </div>

                <div>
                    <h3 id="det_nombre" class="modal-detalle-name"></h3>
                    <div id="det_sku" class="modal-detalle-sku"></div>

                    <div id="det_precio_bs" class="modal-detalle-price"></div>
                    <div id="det_precio_usd" class="modal-detalle-usd"></div>

                    <div id="det_stock_pill" class="modal-stock-pill ok"></div>

                    <div class="modal-detalle-divider"></div>

                    <ul id="det_specs_list" class="modal-specs-list"></ul>
                </div>
            </div>

            <div class="modal-detalle-footer">
                <button
                    type="button"
                    class="btn"
                    style="background-color: #F1F3F5; color: #172333; border: none;"
                    onclick="cerrarModalDetalle()"
                >
                    Cerrar
                </button>
                <button
                    id="btnDetalleAgregarProforma"
                    type="button"
                    class="btn"
                    style="background-color: #2563EB; color: #FFFFFF; border: none;"
                    onclick="agregarDesdeDetalle()"
                >
                    + Agregar a Proforma
                </button>
            </div>
        </div>
    </div>

    <!-- MODAL 2: ALTERNATIVAS EN STOCK -->
    <div id="modalAlternativas" class="modal-backdrop" onclick="if (event.target === this) cerrarModalAlternativas()">
        <div class="modal-alt-card">
            <div class="modal-alt-header">
                <div>
                    <h2 class="modal-title" style="font-size: 18px;">Alternativas en Stock</h2>
                    <p id="subtituloAlternativas" class="cell-sub" style="margin-top: 4px;"></p>
                </div>
                <button type="button" class="modal-close" onclick="cerrarModalAlternativas()" aria-label="Cerrar">×</button>
            </div>

            <div id="contenidoAlternativas" class="modal-alt-body"></div>

            <div class="modal-alt-footer">
                <button
                    type="button"
                    class="btn"
                    style="background-color: #F2F4F7; color: #172333; border: none; min-width: 120px;"
                    onclick="cerrarModalAlternativas()"
                >
                    Cerrar
                </button>
            </div>
        </div>
    </div>

    <!-- Toast de confirmación -->
    <div id="catalogoToast" class="cat-toast" role="status" aria-live="polite"></div>
@endsection

@push('scripts')
<script>
    const PROFORMA_DRAFT_KEY = 'infometa_proforma_draft';
    const sustitutosPorCategoria = {!! json_encode($sustitutosPorCategoria, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!};
    let productoDetalleActual = null;
    let toastTimer = null;

    function enviarFiltrosCatalogo() {
        const form = document.getElementById('formFiltroCatalogo');
        if (form) form.submit();
    }

    // Atajo Ctrl+K / Cmd+K para enfocar buscador
    document.addEventListener('keydown', function (e) {
        if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'k') {
            e.preventDefault();
            const input = document.getElementById('catalogoSearchInput');
            if (input) {
                input.focus();
                input.select();
            }
        } else if (e.key === 'Escape') {
            cerrarModalDetalle();
            cerrarModalAlternativas();
        }
    });

    function leerBorradorProforma() {
        try {
            const raw = localStorage.getItem(PROFORMA_DRAFT_KEY);
            const parsed = raw ? JSON.parse(raw) : [];
            return Array.isArray(parsed) ? parsed : [];
        } catch (e) {
            return [];
        }
    }

    function guardarBorradorProforma(items) {
        try {
            localStorage.setItem(PROFORMA_DRAFT_KEY, JSON.stringify(items));
        } catch (e) {
            // Ignorar si almacenamiento no está disponible
        }
        actualizarContadorProforma();
    }

    function actualizarContadorProforma() {
        const items = leerBorradorProforma();
        const totalUnidades = items.reduce((acc, it) => acc + (parseInt(it.cantidad, 10) || 0), 0);
        const badge = document.getElementById('proformaDraftCount');
        if (badge) {
            badge.textContent = totalUnidades;
        }
    }

    function mostrarToastCatalogo(mensaje, esAdvertencia = false) {
        const toast = document.getElementById('catalogoToast');
        if (!toast) return;
        toast.textContent = mensaje;
        toast.classList.toggle('warn', esAdvertencia);
        toast.classList.add('show');
        clearTimeout(toastTimer);
        toastTimer = setTimeout(() => {
            toast.classList.remove('show');
        }, 2800);
    }

    function agregarAProforma(prod) {
        if (!prod || !prod.sku) return;
        const maxStock = parseInt(prod.stock_disponible, 10) || 0;
        if (maxStock <= 0) {
            mostrarToastCatalogo('Este producto se encuentra agotado.', true);
            return;
        }

        const items = leerBorradorProforma();
        const existente = items.find(it => it.sku === prod.sku);

        if (existente) {
            if ((parseInt(existente.cantidad, 10) || 0) >= maxStock) {
                mostrarToastCatalogo(`Límite alcanzado: solo hay ${maxStock} unidad(es) disponible(s) de ${prod.sku}.`, true);
                return;
            }
            existente.cantidad = (parseInt(existente.cantidad, 10) || 0) + 1;
        } else {
            items.push({ sku: prod.sku, cantidad: 1 });
        }

        guardarBorradorProforma(items);
        mostrarToastCatalogo(`"${prod.nombre}" agregado a la proforma.`);
    }

    function abrirModalDetalle(prod) {
        productoDetalleActual = prod;

        document.getElementById('det_prefijo').textContent = prod.categoria_prefijo || 'PRD';
        document.getElementById('det_marca_cat').textContent = `${prod.marca || ''} · ${prod.categoria_nombre || ''}`;
        document.getElementById('det_nombre').textContent = prod.nombre;
        document.getElementById('det_sku').textContent = `SKU: ${prod.sku}`;
        document.getElementById('det_precio_bs').textContent = `Bs. ${prod.precio_bs_fmt}`;
        document.getElementById('det_precio_usd').textContent = `aprox. $us ${prod.precio_usd_fmt}`;

        const pill = document.getElementById('det_stock_pill');
        const disp = parseInt(prod.stock_disponible, 10) || 0;
        if (disp > 0) {
            pill.className = 'modal-stock-pill ok';
            pill.textContent = `Stock Disponible: ${disp} ${disp === 1 ? 'unidad' : 'unidades'}`;
        } else {
            pill.className = 'modal-stock-pill out';
            pill.textContent = 'Agotado (0 unidades disponibles)';
        }

        const lista = document.getElementById('det_specs_list');
        const partes = (prod.especificaciones || '')
            .split(/[·,\n]+/)
            .map(s => s.trim())
            .filter(Boolean);

        lista.innerHTML = '';
        if (partes.length === 0) {
            const li = document.createElement('li');
            li.textContent = 'Sin especificaciones técnicas adicionales registradas.';
            lista.appendChild(li);
        } else {
            partes.forEach(texto => {
                const li = document.createElement('li');
                li.textContent = texto;
                lista.appendChild(li);
            });
        }

        const liSn = document.createElement('li');
        liSn.style.fontWeight = '600';
        liSn.style.color = '#172333';
        liSn.textContent = prod.requiere_serie
            ? 'Requiere registro obligatorio de número de serie (S/N) y foto en entrega.'
            : 'Producto sin control individual de número de serie (S/N).';
        lista.appendChild(liSn);

        const btnAgregar = document.getElementById('btnDetalleAgregarProforma');
        btnAgregar.disabled = disp <= 0;
        btnAgregar.style.opacity = disp <= 0 ? '0.55' : '1';
        btnAgregar.style.cursor = disp <= 0 ? 'not-allowed' : 'pointer';

        document.getElementById('modalDetalleProducto').classList.add('open');
    }

    function cerrarModalDetalle() {
        document.getElementById('modalDetalleProducto').classList.remove('open');
    }

    function agregarDesdeDetalle() {
        if (!productoDetalleActual) return;
        agregarAProforma(productoDetalleActual);
    }

    function escaparHtml(str) {
        return String(str ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    function abrirModalAlternativas(info) {
        document.getElementById('subtituloAlternativas').textContent =
            `Para: ${info.sku} - ${info.nombre} (Agotado)`;

        const lista = (sustitutosPorCategoria[info.id_categoria] || []).filter(item => item.sku !== info.sku);
        const contenedor = document.getElementById('contenidoAlternativas');

        if (lista.length === 0) {
            contenedor.innerHTML = `
                <div class="banner-warning" style="margin: 16px 0;">
                    Actualmente no existen otras unidades disponibles con stock mayor a 0 en la categoría <strong>${escaparHtml(info.categoria_nombre)}</strong>.
                </div>
            `;
        } else {
            contenedor.innerHTML = lista.map(item => {
                const payloadEscapado = escaparHtml(JSON.stringify({
                    sku: item.sku,
                    nombre: item.nombre,
                    stock_disponible: item.stock_disponible,
                }));

                return `
                    <div class="alt-item-row">
                        <div style="display: flex; align-items: center; gap: 14px; min-width: 0; flex: 1;">
                            <div class="alt-thumb">
                                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <rect x="4" y="4" width="16" height="16" rx="2"></rect>
                                    <rect x="9" y="9" width="6" height="6"></rect>
                                </svg>
                                <span class="cat-thumb-code">${escaparHtml(item.categoria_prefijo)}</span>
                            </div>
                            <div style="min-width: 0;">
                                <div class="cat-prod-name">${escaparHtml(item.nombre)}</div>
                                <div class="cat-prod-sku" style="margin-top: 2px;">${escaparHtml(item.sku)} · ${escaparHtml(item.marca)}</div>
                                <div style="display: flex; align-items: center; gap: 8px; margin-top: 6px; flex-wrap: wrap;">
                                    <span style="font-size: 13.5px; font-weight: 700; color: #172333;">Bs. ${escaparHtml(item.precio_bs)}</span>
                                    <span class="alt-stock-badge">${item.stock_disponible} en stock</span>
                                </div>
                            </div>
                        </div>

                        <button
                            type="button"
                            class="btn btn-sm"
                            style="background-color: #2463EB; color: #FFFFFF; border: none; height: 34px; padding: 0 14px; flex-shrink: 0;"
                            data-payload="${payloadEscapado}"
                            onclick="agregarAProforma(JSON.parse(this.dataset.payload))"
                        >
                            + Agregar
                        </button>
                    </div>
                `;
            }).join('');
        }

        document.getElementById('modalAlternativas').classList.add('open');
    }

    function cerrarModalAlternativas() {
        document.getElementById('modalAlternativas').classList.remove('open');
    }

    // Inicializar contador desde localStorage
    actualizarContadorProforma();
</script>
@endpush
