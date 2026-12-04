@extends('layouts.app')

@section('title', 'Ingreso de Mercadería y Compras — InfoMeta')
@section('breadcrumb-parent', 'Panel de Administrador / Compras a Proveedores')
@section('breadcrumb-current', 'Nuevo Ingreso')

@section('content')
    @php
        use Illuminate\Support\Str;

        $proveedoresJs = [];
        foreach ($proveedores as $prov) {
            $proveedoresJs[(string) $prov->id_proveedor] = [
                'id' => $prov->id_proveedor,
                'razon_social' => $prov->razon_social,
                'nit' => $prov->nit ?: 'Sin NIT',
            ];
        }

        $productosJs = $productos->map(fn ($p) => [
            'sku' => $p->sku,
            'nombre' => $p->nombre,
            'marca' => $p->marca ?? '',
            'especificaciones' => Str::limit((string) ($p->especificaciones ?? ''), 54),
            'requiere_sn' => (bool) $p->requiere_serie,
            'precio_compra' => (float) $p->precio_compra,
            'moneda_compra' => in_array($p->moneda_compra, ['BOB', 'USD', 'USDT'], true) ? $p->moneda_compra : 'USD',
        ])->values()->all();

        $comprasPendientesJs = [];
        foreach ($comprasPendientes as $cp) {
            $itemsPend = [];
            foreach ($cp->detalles as $det) {
                $pend = max(0, (int) $det->cantidad_adquirida - (int) $det->cantidad_recibida);
                if ($pend <= 0) {
                    continue;
                }
                $itemsPend[] = [
                    'sku' => $det->sku,
                    'nombre' => $det->producto?->nombre ?? $det->sku,
                    'especificaciones' => Str::limit((string) ($det->producto?->especificaciones ?? $det->producto?->marca ?? ''), 54),
                    'requiere_sn' => (bool) ($det->producto?->requiere_serie ?? false),
                    'pendiente' => $pend,
                    'costo_unitario' => (float) $det->costo_unitario,
                    'moneda' => in_array($det->moneda, ['BOB', 'USD', 'USDT'], true) ? $det->moneda : 'USD',
                ];
            }

            $comprasPendientesJs[$cp->codigo_com] = [
                'codigo_com' => $cp->codigo_com,
                'proveedor' => $cp->proveedor?->razon_social ?? 'Proveedor',
                'nit' => $cp->proveedor?->nit ?? '—',
                'nro_factura_recibo' => $cp->nro_factura_recibo,
                'fecha' => $cp->fecha?->format('d/m/Y') ?? '—',
                'estado' => $cp->estado,
                'tasa_usd_hist' => (float) $cp->tasa_usd_hist,
                'tasa_usdt_hist' => (float) $cp->tasa_usdt_hist,
                'items' => $itemsPend,
            ];
        }

        $createConfig = [
            'proximoCom' => $proximoCom,
            'proximoIng' => $proximoIng,
            'tasaUsd' => $tasaUsd,
            'tasaUsdt' => $tasaUsdt,
            'tieneTasaHoy' => $tasaHoy !== null,
            'proveedores' => $proveedoresJs,
            'productos' => $productosJs,
            'comprasPendientes' => $comprasPendientesJs,
            'compraPreseleccionada' => $compraPreseleccionada,
        ];
    @endphp

    <style>
        .ing-page {
            display: flex;
            flex-direction: column;
            gap: 20px;
        }

        .ing-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 16px;
            flex-wrap: wrap;
        }

        .ing-title-row {
            display: flex;
            align-items: center;
            gap: 12px;
            flex-wrap: wrap;
        }

        .ing-title {
            font-size: 27px;
            font-weight: 700;
            color: #172333;
            letter-spacing: -0.02em;
            line-height: 1.2;
        }

        .ing-code-pill {
            padding: 5px 12px;
            border-radius: 999px;
            background-color: #EFF6FF;
            border: 1px solid #BFDBFE;
            color: #1D4ED8;
            font-size: 12px;
            font-weight: 700;
            font-family: var(--font-mono);
            white-space: nowrap;
        }

        .ing-subtitle {
            margin-top: 4px;
            font-size: 12.5px;
            color: #697586;
            line-height: 1.5;
        }

        .ing-btn-back {
            height: 40px;
            padding: 0 15px;
            border-radius: 8px;
            border: 1px solid #D1D5DB;
            background-color: #FFFFFF;
            color: #374151;
            font-size: 13px;
            font-weight: 600;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }

        .ing-btn-back:hover {
            background-color: #F8FAFC;
        }

        /* Selector de modo */
        .ing-mode-card {
            background-color: #FFFFFF;
            border: 1px solid #E5E9EF;
            border-radius: 12px;
            padding: 15px 19px;
        }

        .ing-mode-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 14px;
        }

        .ing-mode-opt {
            border: 1.5px solid #E5E9EF;
            background-color: #F8FAFC;
            border-radius: 10px;
            padding: 13px 16px;
            display: flex;
            align-items: flex-start;
            gap: 11px;
            cursor: pointer;
            transition: background-color 0.15s ease, border-color 0.15s ease;
        }

        .ing-mode-opt.active {
            background-color: #EFF6FF;
            border-color: #2563EB;
        }

        .ing-mode-opt input[type="radio"] {
            margin-top: 3px;
            width: 16px;
            height: 16px;
            accent-color: #2563EB;
            flex-shrink: 0;
            cursor: pointer;
        }

        .ing-mode-title {
            display: block;
            font-size: 13.5px;
            font-weight: 700;
            color: #172333;
        }

        .ing-mode-opt.active .ing-mode-title {
            color: #1D4ED8;
        }

        .ing-mode-desc {
            display: block;
            font-size: 11.5px;
            color: #697586;
            margin-top: 2px;
            line-height: 1.4;
        }

        /* Layout 2 columnas: 440px / 1fr */
        .ing-layout {
            display: grid;
            grid-template-columns: 440px minmax(0, 1fr);
            gap: 20px;
            align-items: start;
        }

        .ing-card {
            background-color: #FFFFFF;
            border: 1px solid #E5E9EF;
            border-radius: 12px;
            overflow: hidden;
        }

        .ing-card-head {
            padding: 16px 22px;
            border-bottom: 1px solid #E5E9EF;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
            flex-wrap: wrap;
        }

        .ing-head-left {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .ing-step-badge {
            width: 32px;
            height: 32px;
            border-radius: 8px;
            background-color: #EFF6FF;
            color: #2563EB;
            font-size: 13px;
            font-weight: 700;
            font-family: var(--font-mono);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }

        .ing-card-title {
            font-size: 15.5px;
            font-weight: 600;
            color: #172333;
            line-height: 1.25;
        }

        .ing-card-sub {
            font-size: 11.5px;
            color: #697586;
            margin-top: 2px;
        }

        .ing-count-pill {
            padding: 5px 11px;
            border-radius: 999px;
            background-color: #F1F5F9;
            color: #334155;
            font-size: 12px;
            font-weight: 600;
            white-space: nowrap;
        }

        .ing-card-body {
            padding: 20px 22px;
            display: flex;
            flex-direction: column;
            gap: 18px;
        }

        .ing-field {
            display: flex;
            flex-direction: column;
            gap: 6px;
        }

        .ing-label {
            font-size: 12.5px;
            font-weight: 600;
            color: #172333;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
        }

        .ing-req {
            color: #DC2626;
        }

        .ing-input,
        .ing-select {
            width: 100%;
            height: 40px;
            padding: 0 12px;
            border: 1px solid #D1D5DB;
            border-radius: 8px;
            background-color: #FFFFFF;
            color: #172333;
            font-size: 13px;
            font-family: inherit;
        }

        .ing-input:focus,
        .ing-select:focus {
            outline: none;
            border-color: #2563EB;
        }

        .ing-grid-2 {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 14px;
        }

        .ing-nit-meta {
            font-size: 11.5px;
            color: #157448;
            font-weight: 500;
        }

        .ing-warehouse-box {
            background-color: #F8FAFC;
            border: 1px solid #E5E9EF;
            border-radius: 8px;
            padding: 11px 14px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 10px;
        }

        .ing-divider {
            height: 1px;
            background-color: #E5E9EF;
            border: none;
        }

        /* Buscador de productos */
        .ing-search-wrap {
            height: 40px;
            border: 1px solid #D1D5DB;
            border-radius: 8px;
            padding: 0 10px;
            display: flex;
            align-items: center;
            gap: 8px;
            background-color: #FFFFFF;
        }

        .ing-search-wrap:focus-within {
            border-color: #2563EB;
        }

        .ing-search-wrap input {
            border: none;
            outline: none;
            width: 100%;
            font-size: 13px;
            color: #172333;
            font-family: inherit;
            background: transparent;
        }

        .ing-kbd {
            padding: 2px 6px;
            border-radius: 5px;
            border: 1px solid #CBD5E1;
            background-color: #F8FAFC;
            color: #64748B;
            font-size: 11px;
            font-family: var(--font-mono);
            font-weight: 600;
        }

        .ing-dropdown {
            margin-top: 6px;
            border: 1px solid #E5E9EF;
            border-radius: 8px;
            background-color: #FFFFFF;
            max-height: 220px;
            overflow-y: auto;
            display: none;
            flex-direction: column;
        }

        .ing-dropdown.open {
            display: flex;
        }

        .ing-drop-item {
            border: none;
            border-bottom: 1px solid #EEF2F6;
            background: transparent;
            text-align: left;
            padding: 10px 12px;
            cursor: pointer;
            font-family: inherit;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 10px;
        }

        .ing-drop-item:last-child {
            border-bottom: none;
        }

        .ing-drop-item:hover {
            background-color: #EFF6FF;
        }

        /* Tabla 02: Productos a Ingresar */
        .ing-table-wrap {
            width: 100%;
            overflow-x: auto;
        }

        .ing-table {
            width: 100%;
            border-collapse: collapse;
            min-width: 720px;
        }

        .ing-table thead th {
            background-color: #F8FAFC;
            color: #697586;
            font-size: 11px;
            font-weight: 600;
            padding: 11px 12px;
            border-bottom: 1px solid #E5E9EF;
            text-align: left;
            white-space: nowrap;
        }

        .ing-table tbody td {
            padding: 12px;
            border-bottom: 1px solid #EEF2F6;
            vertical-align: middle;
        }

        .ing-table tbody tr:last-child td {
            border-bottom: none;
        }

        .ing-qty-input {
            width: 64px;
            height: 34px;
            border: 1px solid #D1D5DB;
            border-radius: 6px;
            text-align: center;
            font-size: 13px;
            font-weight: 600;
            font-family: var(--font-mono);
            color: #172333;
        }

        .ing-qty-input:focus {
            outline: none;
            border-color: #2563EB;
        }

        .ing-pend-pill {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-width: 44px;
            height: 30px;
            padding: 0 10px;
            border-radius: 6px;
            background-color: #F1F5F9;
            color: #334155;
            font-size: 12.5px;
            font-weight: 700;
            font-family: var(--font-mono);
        }

        .ing-cost-box {
            display: inline-flex;
            align-items: stretch;
            border: 1px solid #D1D5DB;
            border-radius: 6px;
            overflow: hidden;
            background-color: #FFFFFF;
            height: 36px;
        }

        .ing-cost-box:focus-within {
            border-color: #2563EB;
        }

        .ing-cost-box select {
            border: none;
            border-right: 1px solid #E5E9EF;
            background-color: #F8FAFC;
            color: #334155;
            font-size: 11.5px;
            font-weight: 700;
            padding: 0 7px;
            font-family: inherit;
            cursor: pointer;
        }

        .ing-cost-box select:focus {
            outline: none;
        }

        .ing-cost-box input {
            width: 88px;
            border: none;
            outline: none;
            padding: 0 8px;
            font-size: 12.5px;
            font-family: var(--font-mono);
            color: #172333;
            text-align: right;
        }

        .ing-sn-btn {
            height: 32px;
            padding: 0 11px;
            border-radius: 7px;
            font-size: 11.5px;
            font-weight: 600;
            font-family: inherit;
            cursor: pointer;
            white-space: nowrap;
            display: inline-flex;
            align-items: center;
            gap: 5px;
        }

        .ing-sn-btn.pending {
            background-color: #EFF6FF;
            border: 1px solid #BFDBFE;
            color: #1D4ED8;
        }

        .ing-sn-btn.deferred {
            background-color: #FFF8EB;
            border: 1px solid #FDE68A;
            color: #96651D;
        }

        .ing-sn-btn.ready {
            background-color: #ECFDF3;
            border: 1px solid #BBF7D0;
            color: #157448;
        }

        .ing-sn-none {
            display: inline-flex;
            padding: 5px 10px;
            border-radius: 999px;
            background-color: #F1F5F9;
            color: #64748B;
            font-size: 11px;
            font-weight: 600;
            white-space: nowrap;
        }

        .ing-rm-btn {
            width: 28px;
            height: 28px;
            border-radius: 6px;
            border: none;
            background: transparent;
            color: #9CA3AF;
            font-size: 18px;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }

        .ing-rm-btn:hover {
            background-color: #FEE2E2;
            color: #B91C1C;
        }

        /* Resumen Financiero */
        .ing-fin-box {
            background-color: #F8FAFC;
            border-top: 1px solid #E5E9EF;
            padding: 20px 22px;
            display: flex;
            flex-direction: column;
            gap: 13px;
        }

        .ing-tc-strip {
            background-color: #FFFFFF;
            border: 1px solid #E5E9EF;
            border-radius: 8px;
            padding: 12px 15px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
            flex-wrap: wrap;
            font-size: 12px;
        }

        .ing-tc-inputs {
            display: flex;
            align-items: center;
            gap: 10px;
            flex-wrap: wrap;
        }

        .ing-tc-field {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 4px 8px 4px 10px;
            border: 1px solid #D1D5DB;
            border-radius: 7px;
            background-color: #F8FAFC;
            color: #334155;
            font-size: 11.5px;
            font-weight: 600;
        }

        .ing-tc-field:focus-within {
            border-color: #2563EB;
            background-color: #FFFFFF;
        }

        .ing-tc-field input {
            width: 74px;
            height: 26px;
            border: none;
            outline: none;
            background: transparent;
            color: #157448;
            font-family: var(--font-mono);
            font-size: 12.5px;
            font-weight: 700;
            text-align: right;
        }

        .ing-tc-field input:disabled {
            color: #475569;
            cursor: default;
        }

        .ing-fin-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
            flex-wrap: wrap;
        }

        /* Tarjeta inferior de confirmación */
        .ing-confirm-card {
            background-color: #FFFFFF;
            border: 1px solid #E5E9EF;
            border-radius: 12px;
            padding: 19px 23px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 16px;
            flex-wrap: wrap;
        }

        .ing-confirm-actions {
            display: flex;
            align-items: center;
            gap: 12px;
            flex-wrap: wrap;
        }

        .ing-btn-cancel {
            height: 42px;
            padding: 0 18px;
            border-radius: 8px;
            border: none;
            background-color: #F1F5F9;
            color: #374151;
            font-size: 13px;
            font-weight: 600;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            cursor: pointer;
        }

        .ing-btn-cancel:hover {
            background-color: #E2E8F0;
        }

        .ing-btn-confirm {
            height: 42px;
            padding: 0 20px;
            border-radius: 8px;
            border: none;
            background-color: #2563EB;
            color: #FFFFFF;
            font-size: 13px;
            font-weight: 600;
            font-family: inherit;
            display: inline-flex;
            align-items: center;
            gap: 7px;
            cursor: pointer;
        }

        .ing-btn-confirm:hover {
            background-color: #1D4ED8;
        }

        .ing-btn-confirm:disabled {
            background-color: #CBD5E1;
            color: #64748B;
            cursor: not-allowed;
        }

        /* Modal S/N */
        .sn-modal-backdrop {
            position: fixed;
            inset: 0;
            background-color: rgba(15, 23, 42, 0.52);
            display: none;
            align-items: center;
            justify-content: center;
            padding: 16px;
            z-index: 95;
        }

        .sn-modal-backdrop.open {
            display: flex;
        }

        .sn-modal-card {
            width: 100%;
            max-width: 560px;
            max-height: 92vh;
            overflow-y: auto;
            background-color: #FFFFFF;
            border: 1px solid #E5E9EF;
            border-radius: 16px;
            padding: 28px;
            box-shadow: 0 14px 36px rgba(23, 35, 51, 0.14);
            display: flex;
            flex-direction: column;
            gap: 14px;
        }

        .sn-list-box {
            border: 1px solid #E5E9EF;
            border-radius: 8px;
            overflow: hidden;
        }

        .sn-list-head {
            background-color: #F8FAFC;
            padding: 9px 14px;
            border-bottom: 1px solid #E5E9EF;
            display: flex;
            justify-content: space-between;
            font-size: 10.5px;
            font-weight: 700;
            color: #697586;
            letter-spacing: 0.04em;
            text-transform: uppercase;
        }

        .sn-list-body {
            max-height: 200px;
            overflow-y: auto;
        }

        .sn-list-row {
            padding: 9px 14px;
            border-bottom: 1px solid #EEF2F6;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 10px;
        }

        .sn-list-row:last-child {
            border-bottom: none;
        }

        .sn-yellow-box {
            background-color: #FFFBEB;
            border: 1px solid #FDE68A;
            border-radius: 10px;
            padding: 14px 16px;
            color: #92400E;
            font-size: 12px;
            line-height: 1.5;
            display: flex;
            flex-direction: column;
            gap: 6px;
        }

        @media (max-width: 1080px) {
            .ing-layout {
                grid-template-columns: 1fr;
            }
        }

        @media (max-width: 680px) {
            .ing-mode-grid,
            .ing-grid-2 {
                grid-template-columns: 1fr;
            }
            .sn-modal-card {
                padding: 20px;
            }
        }
    </style>

    <form
        id="formIngresoCompras"
        method="POST"
        action="{{ route('admin.compras.store') }}"
        class="ing-page"
        data-config="{{ json_encode($createConfig, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) }}"
    >
        @csrf
        <input type="hidden" id="inpModoIngreso" name="modo" value="nuevo_ingreso" />
        <div id="hiddenItemsContainer"></div>

        <!-- Encabezado -->
        <header class="ing-header">
            <div>
                <div class="ing-title-row">
                    <h1 class="ing-title">Ingreso de Mercadería y Compras</h1>
                    <span id="badgeFlujoCodigos" class="ing-code-pill">{{ $proximoCom }} → {{ $proximoIng }}</span>
                </div>
                <p class="ing-subtitle">
                    Registra una nueva compra o recepción parcial y actualiza el stock físico vendible del almacén.
                </p>
            </div>
            <a href="{{ route('admin.compras') }}" class="ing-btn-back">
                <span>← Volver al historial</span>
            </a>
        </header>

        @if (! $tasaHoy)
            <div class="banner-warning">
                <strong>Tipo de cambio diario pendiente:</strong> Hoy ({{ now()->format('d/m/Y') }}) aún no existe una tasa diaria bloqueada. Puedes fijarla desde
                <a href="{{ route('admin.tasa-cambio.index') }}" style="color: inherit; font-weight: 700; text-decoration: underline;">Tasa de Cambio y Parámetros</a>
                o ajustar directamente el tipo de cambio aplicado a esta compra en el panel derecho.
            </div>
        @endif

        <!-- Selector de Modo -->
        <section class="ing-mode-card">
            <div class="ing-mode-grid">
                <label id="cardModoNuevo" class="ing-mode-opt active">
                    <input type="radio" name="modo_ui" value="nuevo_ingreso" checked onchange="cambiarModoIngreso('nuevo_ingreso')" />
                    <div>
                        <span class="ing-mode-title">Nueva Compra + Ingreso Físico</span>
                        <span class="ing-mode-desc">Crea la compra {{ $proximoCom }} y registra su recepción inicial {{ $proximoIng }}.</span>
                    </div>
                </label>

                <label id="cardModoExistente" class="ing-mode-opt">
                    <input type="radio" name="modo_ui" value="existente" onchange="cambiarModoIngreso('existente')" />
                    <div>
                        <span class="ing-mode-title">Ingreso a Compra Existente</span>
                        <span class="ing-mode-desc">Registra mercadería pendiente sobre una compra en estado Pendiente o Recepción Parcial.</span>
                    </div>
                </label>
            </div>
        </section>

        <!-- Layout en 2 Columnas -->
        <div class="ing-layout">
            <!-- COLUMNA IZQUIERDA: 01 Datos de la compra -->
            <section class="ing-card">
                <div class="ing-card-head">
                    <div class="ing-head-left">
                        <span class="ing-step-badge">01</span>
                        <div>
                            <h2 class="ing-card-title">Datos de la compra</h2>
                            <p class="ing-card-sub">Proveedor y documento de respaldo</p>
                        </div>
                    </div>
                </div>

                <div class="ing-card-body">
                    <!-- Bloque Modo Existente -->
                    <div id="panelModoExistente" style="display: none; flex-direction: column; gap: 14px;">
                        <div class="ing-field">
                            <label for="selCompraExistente" class="ing-label">
                                <span>Seleccionar Compra Pendiente <span class="ing-req">*</span></span>
                            </label>
                            <select
                                id="selCompraExistente"
                                name="codigo_com_existente"
                                class="ing-select"
                                onchange="cargarCompraExistente(this.value)"
                            >
                                <option value="">Selecciona una compra pendiente...</option>
                                @foreach ($comprasPendientes as $cp)
                                    <option value="{{ $cp->codigo_com }}" @selected($compraPreseleccionada === $cp->codigo_com)>
                                        {{ $cp->codigo_com }} — {{ $cp->proveedor?->razon_social }} ({{ $cp->estado }})
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div id="resumenCompraExistente" style="display: none; padding: 12px 14px; background: #F8FAFC; border: 1px solid #E5E9EF; border-radius: 8px; font-size: 12px; color: #334155; line-height: 1.55;"></div>
                    </div>

                    <!-- Bloque Modo Nuevo -->
                    <div id="panelModoNuevo" style="display: flex; flex-direction: column; gap: 16px;">
                        <div class="ing-field">
                            <label for="selProveedorNuevo" class="ing-label">
                                <span>Seleccionar Proveedor <span class="ing-req">*</span></span>
                            </label>
                            <select
                                id="selProveedorNuevo"
                                name="id_proveedor"
                                class="ing-select"
                                onchange="actualizarNitProveedor()"
                                required
                            >
                                <option value="">Selecciona un proveedor activo...</option>
                                @foreach ($proveedores as $prov)
                                    <option value="{{ $prov->id_proveedor }}" @selected((string) old('id_proveedor') === (string) $prov->id_proveedor)>
                                        {{ $prov->razon_social }}
                                    </option>
                                @endforeach
                            </select>
                            <span id="lblNitProveedor" class="ing-nit-meta" style="display: none;"></span>
                        </div>

                        <div class="ing-grid-2">
                            <div class="ing-field">
                                <label for="inpFacturaNueva" class="ing-label">
                                    <span>Nro. Factura / Recibo <span class="ing-req">*</span></span>
                                </label>
                                <input
                                    id="inpFacturaNueva"
                                    type="text"
                                    name="nro_factura_recibo"
                                    value="{{ old('nro_factura_recibo') }}"
                                    class="ing-input"
                                    style="font-family: var(--font-mono);"
                                    placeholder="Ej. FAC-2026-0412"
                                    required
                                />
                            </div>

                            <div class="ing-field">
                                <label for="inpFechaNueva" class="ing-label">
                                    <span>Fecha de Ingreso <span class="ing-req">*</span></span>
                                    <span style="font-size: 10.5px; color: #697586; font-weight: 600;">BOT</span>
                                </label>
                                <input
                                    id="inpFechaNueva"
                                    type="date"
                                    name="fecha"
                                    value="{{ old('fecha', now()->toDateString()) }}"
                                    class="ing-input"
                                    required
                                />
                            </div>
                        </div>
                    </div>

                    <!-- Almacén de destino -->
                    <div class="ing-field">
                        <span class="ing-label">Almacén de destino</span>
                        <div class="ing-warehouse-box">
                            <span style="font-size: 13px; font-weight: 600; color: #172333;">Almacén Principal · Alto San Pedro</span>
                            <span style="padding: 3px 9px; border-radius: 999px; background: #EFF6FF; color: #1D4ED8; font-size: 11px; font-weight: 600;">Sede única</span>
                        </div>
                    </div>

                    <!-- Buscador de productos (solo en modo nuevo) -->
                    <div id="bloqueBuscadorProductos" style="display: flex; flex-direction: column; gap: 10px;">
                        <hr class="ing-divider" />

                        <div class="ing-field">
                            <label for="inpBuscarProducto" class="ing-label">
                                <span>Agregar productos al ingreso</span>
                            </label>
                            <div class="ing-search-wrap">
                                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="#94A3B8" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <circle cx="11" cy="11" r="8"></circle>
                                    <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                                </svg>
                                <input
                                    id="inpBuscarProducto"
                                    type="text"
                                    placeholder="Buscar por nombre, modelo o SKU..."
                                    autocomplete="off"
                                    oninput="filtrarProductosBuscador()"
                                    onfocus="filtrarProductosBuscador()"
                                />
                                <span class="ing-kbd">/</span>
                            </div>
                            <div id="dropdownProductos" class="ing-dropdown"></div>
                            <span style="font-size: 11.5px; color: #697586;">
                                Puedes ingresar productos en Bs., USD o USDT dentro de la misma compra.
                            </span>
                        </div>
                    </div>
                </div>
            </section>

            <!-- COLUMNA DERECHA: 02 Productos a Ingresar -->
            <section class="ing-card">
                <div class="ing-card-head">
                    <div class="ing-head-left">
                        <span class="ing-step-badge">02</span>
                        <div>
                            <h2 class="ing-card-title">Productos a Ingresar</h2>
                            <p class="ing-card-sub">Verifica cantidades, costos unitarios y números de serie</p>
                        </div>
                    </div>
                    <span id="badgeConteoProductos" class="ing-count-pill">0 productos · 0 uds.</span>
                </div>

                <div class="ing-table-wrap">
                    <table class="ing-table">
                        <thead>
                            <tr>
                                <th>Producto / SKU</th>
                                <th id="thColAdquirida" style="text-align: center;">Adquirida</th>
                                <th id="thColRecibir" style="text-align: center;">Recibir hoy</th>
                                <th>Costo Unitario</th>
                                <th>Trazabilidad S/N</th>
                                <th style="width: 42px;"></th>
                            </tr>
                        </thead>
                        <tbody id="tbodyProductosIngreso"></tbody>
                    </table>
                </div>

                <!-- Resumen Financiero -->
                <div class="ing-fin-box">
                    <div class="ing-tc-strip">
                        <span id="lblTcTitulo" style="color: #475569; font-weight: 600;">
                            Tipo de cambio aplicado a esta compra — precargado con tasa del día:
                        </span>
                        <div class="ing-tc-inputs">
                            <label class="ing-tc-field" for="inpTasaUsdCompra">
                                <span>USD · Bs.</span>
                                <input
                                    id="inpTasaUsdCompra"
                                    type="number"
                                    name="tasa_usd_compra"
                                    step="0.01"
                                    min="0.01"
                                    value="{{ old('tasa_usd_compra', $tasaUsd > 0 ? number_format($tasaUsd, 2, '.', '') : '') }}"
                                    oninput="actualizarTasaCompra()"
                                    onchange="actualizarTasaCompra()"
                                />
                            </label>
                            <label class="ing-tc-field" for="inpTasaUsdtCompra">
                                <span>USDT · Bs.</span>
                                <input
                                    id="inpTasaUsdtCompra"
                                    type="number"
                                    name="tasa_usdt_compra"
                                    step="0.01"
                                    min="0.01"
                                    value="{{ old('tasa_usdt_compra', $tasaUsdt > 0 ? number_format($tasaUsdt, 2, '.', '') : '') }}"
                                    oninput="actualizarTasaCompra()"
                                    onchange="actualizarTasaCompra()"
                                />
                            </label>
                        </div>
                    </div>

                    <div class="ing-fin-row">
                        <span style="font-size: 12.5px; color: #475569;">Subtotales por moneda de origen</span>
                        <span id="lblSubtotalesMoneda" style="font-size: 12px; font-weight: 600; color: #172333; font-family: var(--font-mono);">
                            $us 0,00 + USDT 0,00 + Bs. 0,00
                        </span>
                    </div>

                    <hr class="ing-divider" />

                    <div class="ing-fin-row">
                        <span style="font-size: 15px; font-weight: 700; color: #172333;">Total Consolidado de la Compra</span>
                        <span id="lblTotalConsolidado" style="font-size: 21px; font-weight: 700; color: #1D4ED8; font-family: var(--font-mono);">
                            Bs. 0,00
                        </span>
                    </div>
                </div>
            </section>
        </div>

        <!-- Tarjeta Inferior de Confirmación -->
        <section class="ing-confirm-card">
            <div>
                <div id="lblTituloConfirmacion" style="font-size: 13px; font-weight: 600; color: #172333;">
                    El inventario físico vendible se actualizará al confirmar
                </div>
                <div id="lblResumenConfirmacion" style="font-size: 12px; color: #697586; margin-top: 2px;">
                    Se sumarán 0 unidades en Almacén Principal · Alto San Pedro con registro inalterable en bitácora ({{ $proximoIng }}).
                </div>
            </div>

            <div class="ing-confirm-actions">
                <a href="{{ route('admin.compras') }}" class="ing-btn-cancel">Cancelar</a>
                <button type="submit" id="btnConfirmarIngreso" class="ing-btn-confirm" disabled>
                    <span id="txtBtnConfirmar">✓ Confirmar Ingreso al Almacén</span>
                </button>
            </div>
        </section>
    </form>

    <!-- MODAL REUTILIZABLE: Registro de Números de Serie (S/N) -->
    <div
        id="modalSnCreate"
        class="sn-modal-backdrop"
    >
        <div class="sn-modal-card" role="dialog" aria-modal="true" aria-labelledby="snCreateTitle">
            <div style="display: flex; justify-content: space-between; align-items: flex-start; gap: 12px;">
                <div>
                    <div style="display: flex; align-items: center; gap: 10px; flex-wrap: wrap;">
                        <h2 id="snCreateTitle" style="font-size: 18px; font-weight: 700; color: #172333;">Registro de Números de Serie (S/N)</h2>
                        <span class="ing-code-pill" style="padding: 3px 10px; font-size: 11px;">{{ $proximoIng }}</span>
                    </div>
                    <p style="font-size: 12.5px; color: #697586; margin-top: 3px;">
                        Vincula cada unidad serializada al ingreso y proveedor de origen. Tus S/N se conservan como borrador al cerrar.
                    </p>
                </div>
                <button type="button" class="ing-rm-btn" style="font-size: 22px;" onclick="cerrarModalSnCreate()" aria-label="Cerrar">×</button>
            </div>

            <!-- Tarjeta resumen -->
            <div style="background: #F8FAFC; border: 1px solid #E5E9EF; border-radius: 10px; padding: 14px 17px; display: flex; justify-content: space-between; align-items: center; gap: 12px; flex-wrap: wrap;">
                <div>
                    <div id="snCreateProdNombre" style="font-size: 13.5px; font-weight: 700; color: #172333;"></div>
                    <div id="snCreateProdMeta" style="font-size: 11px; color: #697586; font-family: var(--font-mono); margin-top: 2px;"></div>
                </div>
                <span id="snCreateProgresoPill" style="padding: 4px 10px; border-radius: 999px; background: #EFF6FF; color: #1D4ED8; font-size: 11.5px; font-weight: 700;">
                    0 de 0 cargados
                </span>
            </div>

            <!-- Input S/N -->
            <div>
                <label for="inpSnCreate" style="display: block; font-size: 12.5px; font-weight: 600; color: #172333; margin-bottom: 6px;">
                    Escanear o ingresar número de serie
                </label>
                <div style="display: flex; gap: 8px;">
                    <input
                        id="inpSnCreate"
                        type="text"
                        class="ing-input"
                        style="font-family: var(--font-mono);"
                        placeholder="Ej. GIGB450-261022-004"
                        oninput="guardarBorradorInputSn(this.value)"
                        onkeydown="if (event.key === 'Enter') { event.preventDefault(); agregarSnCreate(); }"
                    />
                    <button type="button" class="ing-btn-confirm" style="height: 40px; white-space: nowrap;" onclick="agregarSnCreate()">
                        + Agregar S/N
                    </button>
                </div>
                <div id="snCreateError" style="font-size: 11.5px; color: #B91C1C; margin-top: 5px; display: none;"></div>
            </div>

            <!-- Lista UNIDADES IDENTIFICADAS -->
            <div class="sn-list-box">
                <div class="sn-list-head">
                    <span>Unidades Identificadas</span>
                    <span>Validación de Unicidad</span>
                </div>
                <div id="snCreateListBody" class="sn-list-body"></div>
            </div>

            <!-- Banner amarillo diferir -->
            <div id="snCreateDiferirBox" class="sn-yellow-box">
                <label style="display: flex; align-items: flex-start; gap: 8px; font-weight: 600; cursor: pointer;">
                    <input
                        id="chkSnCreateDiferir"
                        type="checkbox"
                        style="margin-top: 2px; accent-color: #B45309; width: 15px; height: 15px;"
                        onchange="actualizarBotonGuardarSnCreate()"
                    />
                    <span id="lblSnCreateDiferir">Diferir los 0 S/N restantes para identificación previa a la primera salida</span>
                </label>
                <span style="font-size: 11.5px; color: #92400E;">
                    Las unidades pendientes quedarán bajo control de lote y exigirán registro obligatorio de S/N antes de salir por venta o ensamblaje.
                </span>
            </div>

            <div style="display: flex; justify-content: flex-end; gap: 10px; padding-top: 4px;">
                <button type="button" class="ing-btn-cancel" style="height: 40px;" onclick="cerrarModalSnCreate()">Cerrar</button>
                <button type="button" id="btnAplicarSnCreate" class="ing-btn-confirm" style="height: 40px;" onclick="aplicarSnCreate()" disabled>
                    Guardar S/N (0/0)
                </button>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
<script>
    (function () {
        const form = document.getElementById('formIngresoCompras');
        const config = JSON.parse(form.dataset.config);

        let modoActual = 'nuevo_ingreso';
        let lineas = [];
        let tasaUsdActiva = config.tasaUsd;
        let tasaUsdtActiva = config.tasaUsdt;

        // Estado temporal del Modal S/N
        let snLineIdx = -1;
        let snTempList = [];

        const inpModo = document.getElementById('inpModoIngreso');
        const badgeFlujo = document.getElementById('badgeFlujoCodigos');
        const panelNuevo = document.getElementById('panelModoNuevo');
        const panelExist = document.getElementById('panelModoExistente');
        const bloqueBuscador = document.getElementById('bloqueBuscadorProductos');
        const selProveedor = document.getElementById('selProveedorNuevo');
        const inpFactura = document.getElementById('inpFacturaNueva');
        const inpFecha = document.getElementById('inpFechaNueva');
        const selCompraExist = document.getElementById('selCompraExistente');
        const resumenExist = document.getElementById('resumenCompraExistente');
        const lblNit = document.getElementById('lblNitProveedor');

        const thColAdquirida = document.getElementById('thColAdquirida');
        const lblTcTitulo = document.getElementById('lblTcTitulo');
        const inpTasaUsd = document.getElementById('inpTasaUsdCompra');
        const inpTasaUsdt = document.getElementById('inpTasaUsdtCompra');
        const lblTituloConfirmacion = document.getElementById('lblTituloConfirmacion');
        const txtBtnConfirmar = document.getElementById('txtBtnConfirmar');

        const inpBuscar = document.getElementById('inpBuscarProducto');
        const dropdown = document.getElementById('dropdownProductos');
        const tbody = document.getElementById('tbodyProductosIngreso');
        const hiddenItems = document.getElementById('hiddenItemsContainer');
        const btnConfirmar = document.getElementById('btnConfirmarIngreso');

        let tasaUsdPersonalizada = parseFloat(inpTasaUsd.value) > 0 ? parseFloat(inpTasaUsd.value) : config.tasaUsd;
        let tasaUsdtPersonalizada = parseFloat(inpTasaUsdt.value) > 0 ? parseFloat(inpTasaUsdt.value) : config.tasaUsdt;
        tasaUsdActiva = tasaUsdPersonalizada;
        tasaUsdtActiva = tasaUsdtPersonalizada;

        function escapeHtml(str) {
            return String(str ?? '')
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;');
        }

        function fmtMoney(val) {
            return Number(val || 0).toLocaleString('es-BO', {
                minimumFractionDigits: 2,
                maximumFractionDigits: 2,
            });
        }

        window.actualizarTasaCompra = function () {
            if (modoActual !== 'nuevo_ingreso') return;
            const u = parseFloat(inpTasaUsd.value);
            const ut = parseFloat(inpTasaUsdt.value);
            tasaUsdActiva = !isNaN(u) && u > 0 ? u : 0;
            tasaUsdtActiva = !isNaN(ut) && ut > 0 ? ut : 0;
            tasaUsdPersonalizada = tasaUsdActiva;
            tasaUsdtPersonalizada = tasaUsdtActiva;
            actualizarResumenFinanciero();
        };

        window.actualizarNitProveedor = function () {
            const prov = config.proveedores[selProveedor.value];
            if (prov) {
                lblNit.textContent = 'NIT: ' + prov.nit + ' · Proveedor activo';
                lblNit.style.display = 'block';
            } else {
                lblNit.style.display = 'none';
            }
        };

        window.cambiarModoIngreso = function (modo) {
            modoActual = modo;
            inpModo.value = modo;

            const esNuevo = modo === 'nuevo_ingreso';
            document.getElementById('cardModoNuevo').classList.toggle('active', esNuevo);
            document.getElementById('cardModoExistente').classList.toggle('active', !esNuevo);
            document.querySelector('input[name="modo_ui"][value="' + modo + '"]').checked = true;

            panelNuevo.style.display = esNuevo ? 'flex' : 'none';
            bloqueBuscador.style.display = esNuevo ? 'flex' : 'none';
            panelExist.style.display = esNuevo ? 'none' : 'flex';

            selProveedor.required = esNuevo;
            inpFactura.required = esNuevo;
            inpFecha.required = esNuevo;
            selCompraExist.required = !esNuevo;
            inpTasaUsd.disabled = !esNuevo;
            inpTasaUsdt.disabled = !esNuevo;
            inpTasaUsd.required = esNuevo;
            inpTasaUsdt.required = esNuevo;

            thColAdquirida.textContent = esNuevo ? 'Adquirida' : 'Pendiente';

            if (esNuevo) {
                lblTcTitulo.textContent = 'Tipo de cambio aplicado a esta compra — precargado con tasa del día:';
                tasaUsdActiva = tasaUsdPersonalizada > 0 ? tasaUsdPersonalizada : config.tasaUsd;
                tasaUsdtActiva = tasaUsdtPersonalizada > 0 ? tasaUsdtPersonalizada : config.tasaUsdt;
                inpTasaUsd.value = tasaUsdActiva > 0 ? Number(tasaUsdActiva).toFixed(2) : '';
                inpTasaUsdt.value = tasaUsdtActiva > 0 ? Number(tasaUsdtActiva).toFixed(2) : '';
                lineas = [];
                renderTabla();
            } else {
                lblTcTitulo.textContent = 'Tipo de cambio histórico de esta compra (solo lectura):';
                if (selCompraExist.value) {
                    cargarCompraExistente(selCompraExist.value);
                } else {
                    badgeFlujo.textContent = 'COM pendiente → ' + config.proximoIng;
                    resumenExist.style.display = 'none';
                    tasaUsdActiva = config.tasaUsd;
                    tasaUsdtActiva = config.tasaUsdt;
                    inpTasaUsd.value = tasaUsdActiva > 0 ? Number(tasaUsdActiva).toFixed(2) : '';
                    inpTasaUsdt.value = tasaUsdtActiva > 0 ? Number(tasaUsdtActiva).toFixed(2) : '';
                    lineas = [];
                    renderTabla();
                }
            }
        };

        window.cargarCompraExistente = function (codigoCom) {
            const comp = config.comprasPendientes[codigoCom];
            if (!comp) {
                resumenExist.style.display = 'none';
                lineas = [];
                renderTabla();
                return;
            }

            badgeFlujo.textContent = comp.codigo_com + ' → ' + config.proximoIng;
            tasaUsdActiva = comp.tasa_usd_hist > 0 ? comp.tasa_usd_hist : config.tasaUsd;
            tasaUsdtActiva = comp.tasa_usdt_hist > 0 ? comp.tasa_usdt_hist : config.tasaUsdt;
            inpTasaUsd.value = tasaUsdActiva > 0 ? Number(tasaUsdActiva).toFixed(2) : '';
            inpTasaUsdt.value = tasaUsdtActiva > 0 ? Number(tasaUsdtActiva).toFixed(2) : '';

            resumenExist.innerHTML = '<div><strong>' + escapeHtml(comp.proveedor) + '</strong> (NIT: ' + escapeHtml(comp.nit) + ')</div>'
                + '<div>Respaldo: <span style="font-family: var(--font-mono);">' + escapeHtml(comp.nro_factura_recibo) + '</span> · Fecha: ' + escapeHtml(comp.fecha) + ' · Estado: <strong>' + escapeHtml(comp.estado) + '</strong></div>';
            resumenExist.style.display = 'block';

            lineas = comp.items.map((it) => ({
                sku: it.sku,
                nombre: it.nombre,
                especificaciones: it.especificaciones,
                requiere_sn: it.requiere_sn,
                cantidad_adquirida: it.pendiente,
                cantidad_recibida: it.pendiente,
                max_cantidad: it.pendiente,
                costo: it.costo_unitario,
                moneda: it.moneda,
                series: [],
                sn_borrador_input: '',
                diferir_series: false,
            }));

            renderTabla();
        };

        // Buscador de productos con atajo "/"
        window.filtrarProductosBuscador = function () {
            const q = (inpBuscar.value || '').trim().toLowerCase();
            const filtrados = config.productos.filter((p) => {
                if (!q) return true;
                return p.nombre.toLowerCase().includes(q)
                    || p.sku.toLowerCase().includes(q)
                    || p.marca.toLowerCase().includes(q)
                    || p.especificaciones.toLowerCase().includes(q);
            }).slice(0, 8);

            if (filtrados.length === 0) {
                dropdown.innerHTML = '<div style="padding: 12px; font-size: 12px; color: #697586; text-align: center;">No se encontraron productos coincidentes.</div>';
            } else {
                dropdown.innerHTML = filtrados.map((p) => ''
                    + '<button type="button" class="ing-drop-item" onclick="agregarProductoATabla(\'' + escapeHtml(p.sku) + '\')">'
                    + '<div>'
                    + '<div style="font-size: 12.5px; font-weight: 600; color: #172333;">' + escapeHtml(p.nombre) + '</div>'
                    + '<div style="font-size: 11px; color: #697586; font-family: var(--font-mono);">' + escapeHtml(p.sku) + (p.marca ? ' · ' + escapeHtml(p.marca) : '') + '</div>'
                    + '</div>'
                    + '<span style="font-size: 11px; font-weight: 600; color: #2563EB;">+ Agregar</span>'
                    + '</button>'
                ).join('');
            }

            dropdown.classList.add('open');
        };

        window.agregarProductoATabla = function (sku) {
            const prod = config.productos.find((p) => p.sku === sku);
            if (!prod) return;

            const existente = lineas.find((l) => l.sku === sku);
            if (existente) {
                const sincronizada = existente.cantidad_recibida === existente.cantidad_adquirida;
                existente.cantidad_adquirida += 1;
                if (sincronizada) {
                    existente.cantidad_recibida = existente.cantidad_adquirida;
                }
            } else {
                const tieneTasas = tasaUsdActiva > 0 && tasaUsdtActiva > 0;
                const monedaDef = !tieneTasas ? 'BOB' : prod.moneda_compra;
                lineas.push({
                    sku: prod.sku,
                    nombre: prod.nombre,
                    especificaciones: prod.especificaciones || prod.marca,
                    requiere_sn: prod.requiere_sn,
                    cantidad_adquirida: 1,
                    cantidad_recibida: 1,
                    max_cantidad: 100000,
                    costo: prod.precio_compra > 0 ? prod.precio_compra : 1.00,
                    moneda: monedaDef,
                    series: [],
                    sn_borrador_input: '',
                    diferir_series: false,
                });
            }

            inpBuscar.value = '';
            dropdown.classList.remove('open');
            renderTabla();
        };

        function renderSnCellHtml(l, idx) {
            if (!l.requiere_sn) {
                return '<span class="ing-sn-none">Sin S/N individual</span>';
            }
            if (l.cantidad_recibida <= 0) {
                return '<span class="ing-sn-none">Sin ingreso hoy (0 S/N)</span>';
            }
            const cargados = Math.min(l.series.length, l.cantidad_recibida);
            if (cargados >= l.cantidad_recibida) {
                return '<button type="button" class="ing-sn-btn ready" onclick="abrirModalSnCreate(' + idx + ')">✓ S/N: ' + cargados + '/' + l.cantidad_recibida + ' listos</button>';
            }
            if (l.diferir_series) {
                return '<button type="button" class="ing-sn-btn deferred" onclick="abrirModalSnCreate(' + idx + ')">◷ S/N: ' + cargados + '/' + l.cantidad_recibida + ' (diferido)</button>';
            }
            return '<button type="button" class="ing-sn-btn pending" onclick="abrirModalSnCreate(' + idx + ')">Registrar S/N (' + cargados + '/' + l.cantidad_recibida + ')</button>';
        }

        window.previsualizarCantidadAdquirida = function (idx, inputEl) {
            const l = lineas[idx];
            if (!l || modoActual !== 'nuevo_ingreso' || inputEl.value === '') return;
            const prevAdquirida = l.cantidad_adquirida;
            let n = parseInt(inputEl.value, 10);
            if (isNaN(n) || n < 1) return;
            if (n > l.max_cantidad) {
                n = l.max_cantidad;
                inputEl.value = n;
            }
            const estabaSincronizada = l.cantidad_recibida === prevAdquirida;
            l.cantidad_adquirida = n;

            const inpRec = document.getElementById('inpRecibir_' + idx);
            if (inpRec) inpRec.max = String(n);

            if (estabaSincronizada || l.cantidad_recibida > n) {
                l.cantidad_recibida = n;
                if (inpRec) inpRec.value = String(n);
            }

            const snCell = document.getElementById('snCell_' + idx);
            if (snCell) snCell.innerHTML = renderSnCellHtml(l, idx);

            actualizarResumenFinanciero();
            sincronizarHiddenInputs();
        };

        window.actualizarCantidadAdquirida = function (idx, valor) {
            const l = lineas[idx];
            if (!l || modoActual !== 'nuevo_ingreso') return;
            const prevAdquirida = l.cantidad_adquirida;
            let n = parseInt(valor, 10);
            if (isNaN(n) || n < 1) n = 1;
            if (n > l.max_cantidad) n = l.max_cantidad;

            const estabaSincronizada = l.cantidad_recibida === prevAdquirida;
            l.cantidad_adquirida = n;

            if (estabaSincronizada || l.cantidad_recibida > n) {
                l.cantidad_recibida = n;
            }

            if (l.series.length > l.cantidad_recibida) {
                l.series = l.series.slice(0, l.cantidad_recibida);
            }
            if (l.cantidad_recibida === 0 || l.series.length >= l.cantidad_recibida) {
                l.diferir_series = false;
            }
            renderTabla();
        };

        window.previsualizarCantidadRecibida = function (idx, inputEl) {
            const l = lineas[idx];
            if (!l || inputEl.value === '') return;
            const maxPermitido = modoActual === 'existente' ? l.max_cantidad : l.cantidad_adquirida;
            let r = parseInt(inputEl.value, 10);
            if (isNaN(r)) return;
            if (r < 0) {
                r = 0;
                inputEl.value = '0';
            }
            if (r > maxPermitido) {
                r = maxPermitido;
                inputEl.value = String(maxPermitido);
            }
            l.cantidad_recibida = r;
            if (r === 0) {
                l.diferir_series = false;
            }

            const snCell = document.getElementById('snCell_' + idx);
            if (snCell) snCell.innerHTML = renderSnCellHtml(l, idx);

            actualizarResumenFinanciero();
            sincronizarHiddenInputs();
        };

        window.actualizarCantidadRecibida = function (idx, valor) {
            const l = lineas[idx];
            if (!l) return;
            const maxPermitido = modoActual === 'existente' ? l.max_cantidad : l.cantidad_adquirida;
            let r = parseInt(valor, 10);
            if (isNaN(r) || r < 0) r = 0;
            if (r > maxPermitido) r = maxPermitido;

            l.cantidad_recibida = r;
            if (l.series.length > r) {
                l.series = l.series.slice(0, r);
            }
            if (r === 0 || l.series.length >= r) {
                l.diferir_series = false;
            }
            renderTabla();
        };

        window.actualizarMonedaLinea = function (idx, moneda) {
            if (!lineas[idx]) return;
            lineas[idx].moneda = moneda;
            actualizarResumenFinanciero();
            sincronizarHiddenInputs();
        };

        window.actualizarCostoLinea = function (idx, costo) {
            if (!lineas[idx]) return;
            const c = parseFloat(costo);
            lineas[idx].costo = isNaN(c) || c < 0 ? 0 : c;
            actualizarResumenFinanciero();
            sincronizarHiddenInputs();
        };

        window.quitarLineaIngreso = function (idx) {
            lineas.splice(idx, 1);
            renderTabla();
        };

        function renderTabla() {
            if (lineas.length === 0) {
                tbody.innerHTML = '<tr><td colspan="6" style="text-align: center; padding: 34px 20px; color: #697586; font-size: 13px;">'
                    + (modoActual === 'nuevo_ingreso'
                        ? 'Usa el buscador de la izquierda (o presiona <kbd style="padding: 1px 5px; border: 1px solid #CBD5E1; border-radius: 4px;">/</kbd>) para agregar productos al ingreso.'
                        : 'Selecciona una compra pendiente en el panel izquierdo para cargar sus productos por recibir.')
                    + '</td></tr>';
            } else {
                const esExistente = modoActual === 'existente';

                tbody.innerHTML = lineas.map((l, idx) => {
                    const maxRecibir = esExistente ? l.max_cantidad : l.cantidad_adquirida;
                    const snControl = renderSnCellHtml(l, idx);

                    const costReadonly = esExistente ? 'readonly style="background:#F8FAFC; color:#475569;"' : '';
                    const selectDisabled = esExistente ? 'disabled' : '';

                    const colAdquirida = esExistente
                        ? '<span class="ing-pend-pill" title="Saldo pendiente por recibir">' + l.max_cantidad + '</span>'
                        : '<input type="number" class="ing-qty-input" min="1" max="' + l.max_cantidad + '" value="' + l.cantidad_adquirida + '" oninput="previsualizarCantidadAdquirida(' + idx + ', this)" onchange="actualizarCantidadAdquirida(' + idx + ', this.value)" aria-label="Cantidad adquirida" />';

                    const colRecibir = '<input id="inpRecibir_' + idx + '" type="number" class="ing-qty-input" min="0" max="' + maxRecibir + '" value="' + l.cantidad_recibida + '" oninput="previsualizarCantidadRecibida(' + idx + ', this)" onchange="actualizarCantidadRecibida(' + idx + ', this.value)" aria-label="Cantidad a recibir hoy" />';

                    return '<tr>'
                        + '<td>'
                        + '<div style="font-size: 13px; font-weight: 600; color: #172333;">' + escapeHtml(l.nombre) + '</div>'
                        + '<div style="font-size: 11px; color: #697586; font-family: var(--font-mono); margin-top: 2px;">'
                        + escapeHtml(l.sku) + (l.especificaciones ? ' · ' + escapeHtml(l.especificaciones) : '')
                        + '</div>'
                        + '</td>'
                        + '<td style="text-align: center;">' + colAdquirida + '</td>'
                        + '<td style="text-align: center;">' + colRecibir + '</td>'
                        + '<td>'
                        + '<div class="ing-cost-box">'
                        + '<select ' + selectDisabled + ' onchange="actualizarMonedaLinea(' + idx + ', this.value)">'
                        + '<option value="USD"' + (l.moneda === 'USD' ? ' selected' : '') + '>USD</option>'
                        + '<option value="USDT"' + (l.moneda === 'USDT' ? ' selected' : '') + '>USDT</option>'
                        + '<option value="BOB"' + (l.moneda === 'BOB' ? ' selected' : '') + '>BOB</option>'
                        + '</select>'
                        + '<input type="number" step="0.01" min="0.01" value="' + Number(l.costo).toFixed(2) + '" ' + costReadonly + ' oninput="actualizarCostoLinea(' + idx + ', this.value)" />'
                        + '</div>'
                        + '</td>'
                        + '<td id="snCell_' + idx + '">' + snControl + '</td>'
                        + '<td style="text-align: center;">'
                        + '<button type="button" class="ing-rm-btn" title="Quitar producto" onclick="quitarLineaIngreso(' + idx + ')">×</button>'
                        + '</td>'
                        + '</tr>';
                }).join('');
            }

            actualizarResumenFinanciero();
            sincronizarHiddenInputs();
        }

        function actualizarResumenFinanciero() {
            const esNuevo = modoActual === 'nuevo_ingreso';
            let subUsd = 0;
            let subUsdt = 0;
            let subBob = 0;
            let totalAdquiridas = 0;
            let totalRecibidasHoy = 0;

            lineas.forEach((l) => {
                const cantAdq = Number(l.cantidad_adquirida) || 0;
                const cantRec = Number(l.cantidad_recibida) || 0;
                const cantFinanciera = esNuevo ? cantAdq : cantRec;
                const sub = cantFinanciera * (Number(l.costo) || 0);

                totalAdquiridas += cantAdq;
                totalRecibidasHoy += cantRec;

                if (l.moneda === 'USD') subUsd += sub;
                else if (l.moneda === 'USDT') subUsdt += sub;
                else subBob += sub;
            });

            const totalBs = subBob + (subUsd * tasaUsdActiva) + (subUsdt * tasaUsdtActiva);
            const pendientesLuego = Math.max(0, totalAdquiridas - totalRecibidasHoy);

            if (esNuevo) {
                document.getElementById('badgeConteoProductos').textContent = lineas.length
                    + (lineas.length === 1 ? ' producto' : ' productos')
                    + ' · ' + totalAdquiridas + ' adq. / ' + totalRecibidasHoy + ' hoy';

                if (lineas.length > 0 && totalRecibidasHoy === 0) {
                    badgeFlujo.textContent = config.proximoCom + ' (Pendiente · Sin ING)';
                    lblTituloConfirmacion.textContent = 'La compra quedará en estado Pendiente (sin ingreso físico hoy)';
                    document.getElementById('lblResumenConfirmacion').textContent = 'Se registrará ' + config.proximoCom + ' con ' + totalAdquiridas + (totalAdquiridas === 1 ? ' unidad pendiente' : ' unidades pendientes') + '. No se sumará stock físico ni se creará comprobante de ingreso hasta recibir la mercadería.';
                    txtBtnConfirmar.textContent = '✓ Registrar Compra Pendiente';
                } else if (lineas.length > 0 && totalRecibidasHoy < totalAdquiridas) {
                    badgeFlujo.textContent = config.proximoCom + ' → ' + config.proximoIng + ' (Parcial)';
                    lblTituloConfirmacion.textContent = 'Se registrará Recepción Parcial y actualización de stock físico';
                    document.getElementById('lblResumenConfirmacion').textContent = 'Se sumarán ' + totalRecibidasHoy + (totalRecibidasHoy === 1 ? ' unidad' : ' unidades') + ' en Almacén Principal (' + config.proximoIng + ') y quedarán ' + pendientesLuego + (pendientesLuego === 1 ? ' unidad pendiente' : ' unidades pendientes') + ' en «Ingreso a Compra Existente».';
                    txtBtnConfirmar.textContent = '✓ Confirmar Compra y Recepción Parcial';
                } else {
                    badgeFlujo.textContent = config.proximoCom + ' → ' + config.proximoIng;
                    lblTituloConfirmacion.textContent = 'El inventario físico vendible se actualizará al confirmar';
                    document.getElementById('lblResumenConfirmacion').textContent = 'Se sumarán ' + totalRecibidasHoy + (totalRecibidasHoy === 1 ? ' unidad' : ' unidades') + ' en Almacén Principal · Alto San Pedro con registro inalterable en bitácora (' + config.proximoIng + ').';
                    txtBtnConfirmar.textContent = '✓ Confirmar Ingreso al Almacén';
                }
            } else {
                document.getElementById('badgeConteoProductos').textContent = lineas.length
                    + (lineas.length === 1 ? ' producto' : ' productos')
                    + ' · ' + totalRecibidasHoy + ' uds. hoy';
                lblTituloConfirmacion.textContent = 'El inventario físico vendible se actualizará al confirmar';
                document.getElementById('lblResumenConfirmacion').textContent = 'Se sumarán ' + totalRecibidasHoy + (totalRecibidasHoy === 1 ? ' unidad' : ' unidades') + ' en Almacén Principal · Alto San Pedro con registro inalterable en bitácora (' + config.proximoIng + ').';
                txtBtnConfirmar.textContent = '✓ Confirmar Ingreso al Almacén';
            }

            document.getElementById('lblSubtotalesMoneda').textContent = '$us ' + fmtMoney(subUsd) + ' + USDT ' + fmtMoney(subUsdt) + ' + Bs. ' + fmtMoney(subBob);
            document.getElementById('lblTotalConsolidado').textContent = 'Bs. ' + fmtMoney(totalBs);

            const faltanSn = lineas.some((l) => l.requiere_sn && l.cantidad_recibida > 0 && l.series.length < l.cantidad_recibida && !l.diferir_series);
            const excedeLimite = lineas.some((l) => {
                const maxPermitido = esNuevo ? l.cantidad_adquirida : l.max_cantidad;
                return l.cantidad_recibida > maxPermitido || l.cantidad_recibida < 0;
            });
            const tasasInvalidas = esNuevo && (!(tasaUsdActiva > 0) || !(tasaUsdtActiva > 0));

            if (esNuevo) {
                btnConfirmar.disabled = lineas.length === 0 || totalAdquiridas <= 0 || faltanSn || excedeLimite || tasasInvalidas;
            } else {
                btnConfirmar.disabled = lineas.length === 0 || totalRecibidasHoy <= 0 || faltanSn || excedeLimite;
            }
        }

        function sincronizarHiddenInputs() {
            let html = '';
            lineas.forEach((l, idx) => {
                html += '<input type="hidden" name="items[' + idx + '][sku]" value="' + escapeHtml(l.sku) + '" />';
                html += '<input type="hidden" name="items[' + idx + '][cantidad_adquirida]" value="' + l.cantidad_adquirida + '" />';
                html += '<input type="hidden" name="items[' + idx + '][cantidad_recibida]" value="' + l.cantidad_recibida + '" />';
                html += '<input type="hidden" name="items[' + idx + '][costo_unitario]" value="' + Number(l.costo).toFixed(2) + '" />';
                html += '<input type="hidden" name="items[' + idx + '][moneda]" value="' + escapeHtml(l.moneda) + '" />';
                if (l.cantidad_recibida > 0 && l.diferir_series) {
                    html += '<input type="hidden" name="items[' + idx + '][diferir_series]" value="1" />';
                }
                if (l.cantidad_recibida > 0) {
                    l.series.slice(0, l.cantidad_recibida).forEach((sn) => {
                        html += '<input type="hidden" name="items[' + idx + '][series][]" value="' + escapeHtml(sn) + '" />';
                    });
                }
            });
            hiddenItems.innerHTML = html;
        }

        // Modal Registro de S/N (con persistencia de borrador en memoria por fila)
        const modalSn = document.getElementById('modalSnCreate');
        const inpSn = document.getElementById('inpSnCreate');
        const snErr = document.getElementById('snCreateError');
        const snBody = document.getElementById('snCreateListBody');
        const snDifBox = document.getElementById('snCreateDiferirBox');
        const chkSnDif = document.getElementById('chkSnCreateDiferir');
        const lblSnDif = document.getElementById('lblSnCreateDiferir');
        const btnAplicarSn = document.getElementById('btnAplicarSnCreate');

        function persistirBorradorSnFila() {
            const l = lineas[snLineIdx];
            if (!l) return;
            l.series = [...snTempList];
            l.sn_borrador_input = inpSn.value || '';
        }

        window.guardarBorradorInputSn = function (valor) {
            const l = lineas[snLineIdx];
            if (!l) return;
            l.sn_borrador_input = valor || '';
        };

        window.abrirModalSnCreate = function (idx) {
            const l = lineas[idx];
            if (!l || l.cantidad_recibida <= 0) return;
            snLineIdx = idx;
            snTempList = [...l.series];
            chkSnDif.checked = Boolean(l.diferir_series);
            inpSn.value = l.sn_borrador_input || '';
            snErr.style.display = 'none';

            const provNombre = modoActual === 'existente'
                ? (config.comprasPendientes[selCompraExist.value]?.proveedor || 'Proveedor')
                : (config.proveedores[selProveedor.value]?.razon_social || 'Proveedor por seleccionar');
            const comRef = modoActual === 'existente' ? (selCompraExist.value || config.proximoCom) : config.proximoCom;

            document.getElementById('snCreateProdNombre').textContent = l.nombre;
            document.getElementById('snCreateProdMeta').textContent = l.sku + ' · ' + comRef + ' · ' + provNombre + ' · Recibir hoy: ' + l.cantidad_recibida;

            renderListaSnCreate();
            modalSn.classList.add('open');
            setTimeout(() => inpSn.focus(), 60);
        };

        function renderListaSnCreate() {
            const l = lineas[snLineIdx];
            if (!l) return;
            const total = l.cantidad_recibida;
            const cargados = snTempList.length;
            const restantes = Math.max(0, total - cargados);

            document.getElementById('snCreateProgresoPill').textContent = cargados + ' de ' + total + ' cargados';

            if (cargados === 0) {
                snBody.innerHTML = '<div style="padding: 16px; text-align: center; font-size: 12px; color: #697586;">Aún no se cargaron números de serie. Escanea o ingresa el primero arriba.</div>';
            } else {
                snBody.innerHTML = snTempList.map((sn, i) => '<div class="sn-list-row">'
                    + '<div style="font-family: var(--font-mono); font-size: 12.5px; font-weight: 700; color: #172333;">' + (i + 1) + '. ' + escapeHtml(sn) + '</div>'
                    + '<div style="display: inline-flex; align-items: center; gap: 8px;">'
                    + '<span style="padding: 3px 9px; border-radius: 999px; background: #ECFDF3; color: #157448; font-size: 11px; font-weight: 600;">✓ S/N Único</span>'
                    + '<button type="button" class="ing-rm-btn" style="width: 24px; height: 24px;" onclick="quitarSnCreate(' + i + ')">×</button>'
                    + '</div>'
                    + '</div>'
                ).join('');
            }

            if (restantes > 0) {
                snDifBox.style.display = 'flex';
                lblSnDif.textContent = 'Diferir los ' + restantes + ' S/N restantes para identificación previa a la primera salida';
            } else {
                snDifBox.style.display = 'none';
                chkSnDif.checked = false;
            }

            actualizarBotonGuardarSnCreate();
        }

        window.actualizarBotonGuardarSnCreate = function () {
            const l = lineas[snLineIdx];
            if (!l) return;
            const total = l.cantidad_recibida;
            const habilitado = snTempList.length === total || chkSnDif.checked;
            btnAplicarSn.disabled = !habilitado;
            btnAplicarSn.textContent = 'Guardar S/N (' + snTempList.length + '/' + total + ')';
        };

        window.agregarSnCreate = function () {
            const l = lineas[snLineIdx];
            if (!l) return;
            const total = l.cantidad_recibida;
            const val = (inpSn.value || '').trim().toUpperCase();
            snErr.style.display = 'none';

            if (!val) {
                snErr.textContent = 'Ingresa o escanea un número de serie válido.';
                snErr.style.display = 'block';
                return;
            }
            if (snTempList.length >= total) {
                snErr.textContent = 'Ya completaste las ' + total + ' unidades a recibir hoy de esta fila.';
                snErr.style.display = 'block';
                return;
            }
            if (snTempList.some((s) => s.toUpperCase() === val)) {
                snErr.textContent = 'El número de serie ' + val + ' ya está en esta lista.';
                snErr.style.display = 'block';
                return;
            }
            const duplicadoOtraLinea = lineas.some((otra, i) => i !== snLineIdx && otra.series.some((s) => s.toUpperCase() === val));
            if (duplicadoOtraLinea) {
                snErr.textContent = 'El número de serie ' + val + ' ya fue asignado a otro producto en este mismo ingreso.';
                snErr.style.display = 'block';
                return;
            }

            snTempList.push(val);
            inpSn.value = '';
            persistirBorradorSnFila();
            renderListaSnCreate();
            renderTabla();
            inpSn.focus();
        };

        window.quitarSnCreate = function (i) {
            snTempList.splice(i, 1);
            persistirBorradorSnFila();
            renderListaSnCreate();
            renderTabla();
        };

        window.aplicarSnCreate = function () {
            const l = lineas[snLineIdx];
            if (!l) return;
            l.series = [...snTempList];
            l.sn_borrador_input = inpSn.value || '';
            l.diferir_series = snTempList.length < l.cantidad_recibida && chkSnDif.checked;
            modalSn.classList.remove('open');
            renderTabla();
        };

        window.cerrarModalSnCreate = function () {
            persistirBorradorSnFila();
            modalSn.classList.remove('open');
            renderTabla();
        };

        // Atajo "/" para enfocar buscador de productos y "Escape" solo para cerrar dropdown (nunca el modal S/N)
        document.addEventListener('keydown', function (event) {
            if (event.key === '/' && !['INPUT', 'TEXTAREA', 'SELECT'].includes(document.activeElement?.tagName)) {
                if (modoActual === 'nuevo_ingreso' && !modalSn.classList.contains('open')) {
                    event.preventDefault();
                    inpBuscar.focus();
                }
            } else if (event.key === 'Escape') {
                dropdown.classList.remove('open');
            }
        });

        document.addEventListener('click', function (event) {
            if (!bloqueBuscador.contains(event.target)) {
                dropdown.classList.remove('open');
            }
        });

        form.addEventListener('submit', function (event) {
            const esNuevo = modoActual === 'nuevo_ingreso';
            for (let i = 0; i < lineas.length; i++) {
                const l = lineas[i];
                const maxPermitido = esNuevo ? l.cantidad_adquirida : l.max_cantidad;
                if (l.cantidad_recibida < 0 || l.cantidad_recibida > maxPermitido) {
                    event.preventDefault();
                    l.cantidad_recibida = Math.max(0, Math.min(l.cantidad_recibida, maxPermitido));
                    renderTabla();
                    return;
                }
            }
            sincronizarHiddenInputs();
        });

        // Inicialización (preselecciona compra pendiente si llegó ?compra=COM-XXXXXX)
        actualizarNitProveedor();
        if (config.compraPreseleccionada) {
            selCompraExist.value = config.compraPreseleccionada;
            cambiarModoIngreso('existente');
        } else {
            cambiarModoIngreso('nuevo_ingreso');
        }
    })();
</script>
@endpush
