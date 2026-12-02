@extends('layouts.app')

@section('title', 'Catálogo e Inventario — InfoMeta')
@section('breadcrumb-parent', 'Panel de Administrador')
@section('breadcrumb-current', 'Catálogo e Inventario')

@section('content')
    @php
        use Illuminate\Support\Str;

        $tasaUsd = $tasaVigente ? (float) $tasaVigente->tasa_usd : 0.0;
        $tasaUsdt = $tasaVigente ? (float) $tasaVigente->tasa_usdt : 0.0;
        $mesesCortos = ['ene', 'feb', 'mar', 'abr', 'may', 'jun', 'jul', 'ago', 'sep', 'oct', 'nov', 'dic'];
        $ahora = now();
        $fechaHoraBanner = $ahora->format('d') . ' ' . $mesesCortos[(int) $ahora->format('n') - 1] . ' ' . $ahora->format('Y') . ', ' . $ahora->format('H:i');

        $hayFiltros = ($termino ?? '') !== '' || ($categoriaFiltro ?? '') !== '' || (($stockFiltro ?? 'todos') !== 'todos' && ($stockFiltro ?? '') !== '');

        $marcasUnicas = $productosActivosSelect->pluck('marca')->filter()->unique()->sort()->values()->all();

        $catalogoAjuste = [];
        foreach ($productosActivosSelect as $item) {
            $catalogoAjuste[$item->sku] = [
                'sku' => $item->sku,
                'nombre' => $item->nombre,
                'marca' => $item->marca,
                'especificaciones' => Str::limit((string) ($item->especificaciones ?? ''), 70),
                'stock_fisico' => (int) $item->stock_fisico,
                'stock_reservado' => (int) $item->stock_reservado,
                'stock_disponible' => (int) $item->stock_disponible,
            ];
        }

        $estadoModalPrevio = null;
        if ($errors->any()) {
            $modoPrevio = old('_modal');
            if (in_array($modoPrevio, ['crear_producto', 'editar_producto'], true)) {
                $estadoModalPrevio = [
                    'modal' => 'producto',
                    'modo' => $modoPrevio,
                    'sku' => old('_edit_sku', old('sku_manual', '')),
                    'id_categoria' => old('id_categoria', ''),
                    'marca' => old('marca', ''),
                    'nombre' => old('nombre', ''),
                    'especificaciones' => old('especificaciones', ''),
                    'requiere_serie' => (bool) old('requiere_serie', false),
                    'moneda_compra' => old('moneda_compra', 'USD'),
                    'precio_compra' => old('precio_compra', '0.00'),
                    'moneda_venta' => old('moneda_venta', 'USD'),
                    'precio_venta' => old('precio_venta', ''),
                    'stock_minimo' => old('stock_minimo', 5),
                ];
            } elseif ($modoPrevio === 'solicitar_ajuste') {
                $estadoModalPrevio = [
                    'modal' => 'ajuste',
                    'sku' => old('sku', ''),
                    'tipo_movimiento' => old('tipo_movimiento', 'disminucion'),
                    'cantidad_abs' => old('cantidad_abs', 1),
                    'justificacion_solicitud' => old('justificacion_solicitud', ''),
                ];
            }
        }

        $catConfig = [
            'storeUrl' => route('admin.catalogo.store'),
            'baseUrl' => url('/admin/catalogo'),
            'storageBase' => asset('storage'),
            'csrfToken' => csrf_token(),
            'productosAjuste' => $catalogoAjuste,
            'estadoPrevio' => $estadoModalPrevio,
        ];
    @endphp

    <style>
        .cat-page {
            display: flex;
            flex-direction: column;
            gap: 20px;
        }

        .cat-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 16px;
            flex-wrap: wrap;
        }

        .cat-title {
            font-size: 28px;
            font-weight: 700;
            color: #17233B;
            letter-spacing: -0.02em;
            line-height: 1.2;
        }

        .cat-subtitle {
            margin-top: 4px;
            font-size: 14px;
            color: #68758B;
            line-height: 1.45;
        }

        .cat-header-actions {
            display: flex;
            align-items: center;
            gap: 10px;
            flex-wrap: wrap;
        }

        .cat-btn-primary {
            height: 42px;
            padding: 0 16px;
            border-radius: 6px;
            border: none;
            background-color: #2563EB;
            color: #FFFFFF;
            font-size: 14px;
            font-weight: 600;
            font-family: inherit;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            cursor: pointer;
            transition: background-color 0.15s ease;
        }

        .cat-btn-primary:hover {
            background-color: #1D4ED8;
        }

        .cat-btn-slate {
            height: 42px;
            padding: 0 16px;
            border-radius: 6px;
            border: none;
            background-color: #4C556A;
            color: #FFFFFF;
            font-size: 14px;
            font-weight: 600;
            font-family: inherit;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            cursor: pointer;
            transition: background-color 0.15s ease;
        }

        .cat-btn-slate:hover {
            background-color: #3D4659;
        }

        /* KPIs */
        .cat-kpi-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(260px, 1fr));
            gap: 16px;
        }

        .cat-kpi-card {
            background-color: #FFFFFF;
            border: 1px solid #E5E9EF;
            border-radius: 12px;
            padding: 18px 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 14px;
        }

        .cat-kpi-copy {
            display: flex;
            flex-direction: column;
            gap: 4px;
            min-width: 0;
            flex: 1;
        }

        .cat-kpi-title {
            font-size: 13px;
            font-weight: 600;
            color: #172333;
            line-height: 1.3;
        }

        .cat-kpi-meta {
            font-size: 11.5px;
            font-weight: 400;
            color: #697586;
            line-height: 1.35;
        }

        .cat-kpi-meta.warn {
            color: #B66A09;
            font-weight: 500;
        }

        .cat-kpi-right {
            display: flex;
            align-items: center;
            gap: 12px;
            flex-shrink: 0;
        }

        .cat-kpi-num {
            font-size: 32px;
            font-weight: 700;
            color: #172333;
            line-height: 1;
            white-space: nowrap;
            font-variant-numeric: tabular-nums;
            letter-spacing: -0.02em;
        }

        .cat-kpi-num.warn {
            color: #B45309;
        }

        .cat-kpi-icon {
            width: 42px;
            height: 42px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }

        .cat-kpi-icon.blue {
            background-color: #EFF5FF;
            color: #2563EB;
        }

        .cat-kpi-icon.amber {
            background-color: #FFF7E8;
            color: #B66A09;
        }

        /* Table Card */
        .cat-card {
            background-color: #FFFFFF;
            border: 1px solid #E5EAF1;
            border-radius: 10px;
            overflow: hidden;
        }

        .cat-toolbar {
            padding: 16px 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
            flex-wrap: wrap;
        }

        .cat-search-box {
            width: 340px;
            max-width: 100%;
            height: 38px;
            border: 1px solid #E5EAF1;
            border-radius: 6px;
            padding: 0 12px;
            display: flex;
            align-items: center;
            gap: 8px;
            background-color: #FFFFFF;
            transition: border-color 0.15s ease;
        }

        .cat-search-box:focus-within {
            border-color: #2563EB;
        }

        .cat-search-box input {
            border: none;
            outline: none;
            width: 100%;
            font-size: 13px;
            color: #17233B;
            font-family: inherit;
            background: transparent;
        }

        .cat-search-box input::placeholder {
            color: #94A0B2;
        }

        .cat-toolbar-right {
            display: flex;
            align-items: center;
            gap: 10px;
            flex-wrap: wrap;
        }

        .cat-select {
            height: 38px;
            padding: 0 12px;
            border: 1px solid #E5EAF1;
            border-radius: 6px;
            background-color: #FFFFFF;
            color: #344054;
            font-size: 13px;
            font-weight: 500;
            font-family: inherit;
            cursor: pointer;
        }

        .cat-select:focus {
            outline: none;
            border-color: #2563EB;
        }

        .cat-btn-export {
            height: 38px;
            padding: 0 14px;
            border: 1px solid #E5EAF1;
            border-radius: 6px;
            background-color: #FFFFFF;
            color: #17233B;
            font-size: 13px;
            font-weight: 600;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            transition: background-color 0.15s ease;
        }

        .cat-btn-export:hover {
            background-color: #F5F7FB;
        }

        .cat-btn-clear {
            height: 38px;
            padding: 0 12px;
            border: 1px solid #E5EAF1;
            border-radius: 6px;
            background-color: #F9FAFB;
            color: #68758B;
            font-size: 12.5px;
            font-weight: 500;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
        }

        .cat-table-wrap {
            width: 100%;
            overflow-x: auto;
        }

        .cat-table {
            width: 100%;
            border-collapse: collapse;
            min-width: 1060px;
        }

        .cat-table thead th {
            background-color: #F5F7FB;
            color: #68758B;
            font-size: 11px;
            font-weight: 600;
            padding: 12px 14px;
            border-top: 1px solid #E5EAF1;
            border-bottom: 1px solid #E5EAF1;
            text-align: left;
            white-space: nowrap;
        }

        .cat-table tbody td {
            padding: 12px 14px;
            border-bottom: 1px solid #EEF2F6;
            vertical-align: middle;
        }

        .cat-table tbody tr:last-child td {
            border-bottom: none;
        }

        .cat-table tbody tr:hover {
            background-color: #FAFBFD;
        }

        .cat-sku {
            font-size: 12px;
            color: #68758B;
            font-family: var(--font-mono);
            white-space: nowrap;
        }

        .cat-prod-cell {
            display: flex;
            align-items: center;
            gap: 10px;
            min-width: 220px;
        }

        .cat-thumb {
            width: 32px;
            height: 32px;
            border-radius: 6px;
            background-color: #F5F7FB;
            border: 1px solid #E5EAF1;
            color: #68758B;
            display: flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
            flex-shrink: 0;
        }

        .cat-thumb img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .cat-prod-name {
            display: block;
            font-size: 12px;
            font-weight: 600;
            color: #17233B;
            line-height: 1.35;
        }

        .cat-prod-specs {
            display: block;
            font-size: 10px;
            color: #68758B;
            margin-top: 2px;
            line-height: 1.3;
        }

        .cat-cat-text {
            font-size: 12px;
            color: #68758B;
            white-space: nowrap;
        }

        .cat-price-cell {
            text-align: right;
            white-space: nowrap;
        }

        .cat-price-main {
            display: block;
            font-size: 12px;
            color: #17233B;
        }

        .cat-price-main.bold {
            font-weight: 600;
        }

        .cat-price-sub {
            display: block;
            font-size: 10px;
            color: #94A0B2;
            margin-top: 2px;
        }

        .cat-num-cell {
            text-align: center;
            font-size: 14px;
            font-weight: 700;
            color: #17233B;
        }

        .cat-num-cell.muted {
            color: #94A0B2;
        }

        .cat-disp-wrap {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 4px;
            font-size: 14px;
            font-weight: 700;
            color: #17233B;
        }

        .cat-disp-wrap.low {
            color: #B66A09;
        }

        .cat-disp-wrap.zero {
            color: #DC2626;
        }

        .cat-min-form {
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }

        .cat-min-box {
            width: 88px;
            height: 34px;
            border: 1px solid #CBD4E1;
            border-radius: 6px;
            padding: 0 8px;
            background-color: #FFFFFF;
            display: inline-flex;
            align-items: center;
            justify-content: space-between;
            gap: 4px;
            transition: border-color 0.15s ease, background-color 0.15s ease;
        }

        .cat-min-box:focus-within {
            border-color: #2563EB;
        }

        .cat-min-box.saved {
            border-color: #16A34A;
            background-color: #F0FDF4;
        }

        .cat-min-box input {
            width: 46px;
            border: none;
            outline: none;
            font-size: 12.5px;
            font-weight: 600;
            color: #17233B;
            font-family: inherit;
            background: transparent;
            text-align: left;
        }

        .cat-min-suffix {
            font-size: 11px;
            color: #94A0B2;
            flex-shrink: 0;
        }

        .cat-row-actions {
            display: inline-flex;
            align-items: center;
            justify-content: flex-end;
            gap: 6px;
            white-space: nowrap;
        }

        .cat-action-btn {
            height: 30px;
            padding: 0 10px;
            border-radius: 6px;
            border: 1px solid #E5EAF1;
            background-color: #FFFFFF;
            color: #344054;
            font-size: 12px;
            font-weight: 500;
            font-family: inherit;
            cursor: pointer;
            transition: background-color 0.15s ease, border-color 0.15s ease, color 0.15s ease;
        }

        .cat-action-btn:hover {
            background-color: #F5F7FB;
            border-color: #CBD4E1;
            color: #17233B;
        }

        .cat-action-btn.adjust {
            border-color: #DBEAFE;
            background-color: #EFF6FF;
            color: #1D4ED8;
        }

        .cat-action-btn.adjust:hover {
            background-color: #DBEAFE;
        }

        /* Footer & Pagination */
        .cat-table-footer {
            padding: 16px 20px;
            border-top: 1px solid #E5EAF1;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
            flex-wrap: wrap;
        }

        .cat-footer-summary {
            font-size: 12.5px;
            color: #68758B;
        }

        .cat-pagination {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            flex-wrap: wrap;
        }

        .cat-page-link {
            min-width: 32px;
            height: 32px;
            padding: 0 10px;
            border-radius: 6px;
            border: 1px solid #E5EAF1;
            background-color: #FFFFFF;
            color: #344054;
            font-size: 12.5px;
            font-weight: 500;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }

        .cat-page-link:hover {
            background-color: #F5F7FB;
        }

        .cat-page-link.active {
            background-color: #172333;
            border-color: #172333;
            color: #FFFFFF;
            font-weight: 600;
        }

        .cat-page-link.disabled {
            opacity: 0.45;
            pointer-events: none;
        }

        .cat-footnote {
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 11px;
            color: #68758B;
            line-height: 1.45;
        }

        /* Shared Modal Backdrop */
        .cat-modal-backdrop {
            position: fixed;
            inset: 0;
            background-color: rgba(15, 23, 42, 0.5);
            display: none;
            align-items: center;
            justify-content: center;
            padding: 16px;
            z-index: 90;
        }

        .cat-modal-backdrop.open {
            display: flex;
        }

        /* Modal 1: Registrar / Editar Producto */
        .prod-modal-card {
            width: 100%;
            max-width: 720px;
            background-color: #FFFFFF;
            border: 1px solid #E5E7EB;
            border-radius: 16px;
            box-shadow: 0 22px 50px rgba(15, 23, 42, 0.18);
            display: flex;
            flex-direction: column;
            overflow: hidden;
        }

        .prod-modal-header {
            padding: 22px 32px;
            border-bottom: 1px solid #E5E7EB;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
        }

        .prod-modal-title {
            font-size: 22px;
            font-weight: 600;
            color: #111827;
            line-height: 1.25;
        }

        .prod-modal-close {
            width: 34px;
            height: 34px;
            border-radius: 8px;
            border: none;
            background: transparent;
            color: #6B7280;
            font-size: 22px;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }

        .prod-modal-close:hover {
            background-color: #F3F4F6;
            color: #111827;
        }

        .prod-modal-body {
            padding: 22px 32px;
            max-height: 74vh;
            overflow-y: auto;
            display: flex;
            flex-direction: column;
            gap: 18px;
        }

        .prod-sec-title {
            font-size: 13px;
            font-weight: 600;
            color: #111827;
            text-transform: uppercase;
            letter-spacing: 0.04em;
        }

        .prod-upload-zone {
            background-color: #F9FAFB;
            border: 1.5px dashed #D1D5DB;
            border-radius: 12px;
            padding: 18px;
            display: flex;
            align-items: center;
            gap: 14px;
            cursor: pointer;
            transition: border-color 0.15s ease, background-color 0.15s ease;
        }

        .prod-upload-zone:hover,
        .prod-upload-zone.dragover {
            border-color: #2563EB;
            background-color: #EFF6FF;
        }

        .prod-upload-preview {
            width: 56px;
            height: 56px;
            border-radius: 10px;
            background-color: #FFFFFF;
            border: 1px solid #E5E7EB;
            color: #6B7280;
            display: flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
            flex-shrink: 0;
        }

        .prod-upload-preview img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .prod-upload-copy {
            display: flex;
            flex-direction: column;
            gap: 3px;
        }

        .prod-upload-main {
            font-size: 13px;
            font-weight: 600;
            color: #111827;
        }

        .prod-upload-sub {
            font-size: 11.5px;
            color: #6B7280;
        }

        .prod-switch-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 14px;
            padding: 12px 14px;
            border-radius: 10px;
            background-color: #F9FAFB;
            border: 1px solid #E5E7EB;
            cursor: pointer;
        }

        .prod-switch-title {
            display: block;
            font-size: 13px;
            font-weight: 600;
            color: #111827;
        }

        .prod-switch-sub {
            display: block;
            font-size: 11.5px;
            color: #6B7280;
            margin-top: 2px;
        }

        .prod-toggle-track {
            width: 42px;
            height: 24px;
            border-radius: 999px;
            padding: 3px;
            background-color: #CBD5E1;
            display: inline-flex;
            align-items: center;
            justify-content: flex-start;
            transition: background-color 0.15s ease;
            flex-shrink: 0;
        }

        .prod-toggle-track.on {
            background-color: #0F766E;
            justify-content: flex-end;
        }

        .prod-toggle-knob {
            width: 18px;
            height: 18px;
            border-radius: 999px;
            background-color: #FFFFFF;
            box-shadow: 0 1px 2px rgba(15, 23, 42, 0.25);
        }

        .prod-grid-2 {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 16px;
        }

        .prod-field {
            display: flex;
            flex-direction: column;
            gap: 6px;
        }

        .prod-label {
            font-size: 13px;
            font-weight: 500;
            color: #111827;
        }

        .prod-req {
            color: #DC2626;
        }

        .prod-input,
        .prod-select,
        .prod-textarea {
            width: 100%;
            border: 1px solid #D1D5DB;
            border-radius: 8px;
            font-size: 13.5px;
            color: #111827;
            font-family: inherit;
            background-color: #FFFFFF;
            transition: border-color 0.15s ease;
        }

        .prod-input,
        .prod-select {
            height: 40px;
            padding: 0 12px;
        }

        .prod-textarea {
            padding: 10px 12px;
            height: 100px;
            resize: vertical;
        }

        .prod-input:focus,
        .prod-select:focus,
        .prod-textarea:focus {
            outline: none;
            border-color: #2563EB;
        }

        .prod-input.locked {
            background-color: #E5E7EB;
            color: #4B5563;
            cursor: not-allowed;
        }

        .prod-money-group {
            display: flex;
            align-items: stretch;
            border: 1px solid #D1D5DB;
            border-radius: 8px;
            overflow: hidden;
            background-color: #FFFFFF;
        }

        .prod-money-group:focus-within {
            border-color: #2563EB;
        }

        .prod-money-group input {
            flex: 1;
            min-width: 0;
            height: 38px;
            border: none;
            outline: none;
            padding: 0 12px;
            font-size: 13.5px;
            color: #111827;
            font-family: inherit;
        }

        .prod-money-group select {
            width: 88px;
            border: none;
            border-left: 1px solid #E5E7EB;
            background-color: #F9FAFB;
            color: #374151;
            font-size: 12.5px;
            font-weight: 600;
            padding: 0 8px;
            font-family: inherit;
            cursor: pointer;
        }

        .prod-money-group select:focus {
            outline: none;
        }

        .prod-helper {
            font-size: 11px;
            color: #6B7280;
            line-height: 1.4;
        }

        .prod-divider {
            height: 1px;
            background-color: #E5E7EB;
            border: none;
            margin: 2px 0;
        }

        .prod-modal-footer {
            padding: 18px 32px;
            border-top: 1px solid #E5E7EB;
            display: flex;
            justify-content: flex-end;
            align-items: center;
            gap: 10px;
        }

        .prod-btn-cancel {
            height: 40px;
            padding: 0 18px;
            border-radius: 8px;
            border: none;
            background-color: #F3F4F6;
            color: #374151;
            font-size: 13px;
            font-weight: 600;
            font-family: inherit;
            cursor: pointer;
        }

        .prod-btn-cancel:hover {
            background-color: #E5E7EB;
        }

        .prod-btn-save {
            height: 40px;
            padding: 0 20px;
            border-radius: 8px;
            border: none;
            background-color: #2563EB;
            color: #FFFFFF;
            font-size: 13px;
            font-weight: 600;
            font-family: inherit;
            cursor: pointer;
        }

        .prod-btn-save:hover {
            background-color: #1D4ED8;
        }

        /* Modal 2: Solicitar Ajuste de Inventario */
        .adj-modal-card {
            width: 100%;
            max-width: 550px;
            max-height: 92vh;
            overflow-y: auto;
            background-color: #FFFFFF;
            border: 1px solid #E5E9EF;
            border-radius: 16px;
            padding: 28px;
            box-shadow: 0 22px 50px rgba(15, 23, 42, 0.18);
            display: flex;
            flex-direction: column;
            gap: 16px;
        }

        .adj-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 12px;
        }

        .adj-title-row {
            display: flex;
            align-items: center;
            gap: 8px;
            flex-wrap: wrap;
        }

        .adj-title {
            font-size: 18px;
            font-weight: 700;
            color: #172333;
        }

        .adj-badge {
            padding: 3px 9px;
            border-radius: 999px;
            background-color: #FFF8EB;
            color: #96651D;
            font-size: 11px;
            font-weight: 600;
        }

        .adj-subtitle {
            margin-top: 4px;
            font-size: 12.5px;
            color: #68758B;
            line-height: 1.45;
        }

        .adj-selected-card {
            background-color: #F8FAFC;
            border: 1px solid #E5E9EF;
            border-radius: 10px;
            padding: 12px 14px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 10px;
        }

        .adj-selected-name {
            font-size: 13px;
            font-weight: 600;
            color: #172333;
        }

        .adj-selected-meta {
            font-size: 11.5px;
            color: #68758B;
            margin-top: 2px;
        }

        .adj-change-btn {
            padding: 5px 10px;
            border-radius: 6px;
            border: 1px solid #D1D5DB;
            background-color: #FFFFFF;
            color: #374151;
            font-size: 12px;
            font-weight: 600;
            font-family: inherit;
            cursor: pointer;
            flex-shrink: 0;
        }

        .adj-change-btn:hover {
            background-color: #F3F4F6;
        }

        .adj-label-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 8px;
        }

        .adj-max-tag {
            font-size: 11px;
            font-weight: 600;
            color: #68758B;
        }

        .adj-sim-card {
            background-color: #F8FAFC;
            border: 1px solid #E5E9EF;
            border-radius: 10px;
            padding: 14px 16px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
        }

        .adj-sim-col {
            display: flex;
            flex-direction: column;
            gap: 3px;
            flex: 1;
        }

        .adj-sim-col.right {
            text-align: right;
        }

        .adj-sim-kicker {
            font-size: 10px;
            font-weight: 700;
            letter-spacing: 0.05em;
            color: #68758B;
            text-transform: uppercase;
        }

        .adj-sim-val {
            font-size: 17px;
            font-weight: 700;
            color: #172333;
        }

        .adj-sim-val.dec {
            color: #B45309;
        }

        .adj-sim-val.inc {
            color: #157448;
        }

        .adj-sim-val.err {
            color: #DC2626;
        }

        .adj-sim-sub {
            font-size: 11px;
            color: #68758B;
        }

        .adj-sim-arrow {
            font-size: 20px;
            font-weight: 700;
            color: #94A0B2;
            flex-shrink: 0;
        }

        .adj-warn-banner {
            background-color: #FFFBEB;
            border: 1px solid #FDE68A;
            border-radius: 8px;
            padding: 14px;
            color: #92400E;
            font-size: 12px;
            line-height: 1.5;
            display: flex;
            flex-direction: column;
            gap: 6px;
        }

        .adj-warn-meta {
            font-size: 11px;
            color: #B45309;
            border-top: 1px solid #FDE68A;
            padding-top: 6px;
        }

        .adj-footer {
            display: flex;
            justify-content: flex-end;
            align-items: center;
            gap: 10px;
            padding-top: 4px;
        }

        .adj-btn-cancel {
            height: 40px;
            padding: 0 16px;
            border-radius: 8px;
            border: none;
            background-color: #F1F5F9;
            color: #374151;
            font-size: 13px;
            font-weight: 600;
            font-family: inherit;
            cursor: pointer;
        }

        .adj-btn-cancel:hover {
            background-color: #E2E8F0;
        }

        @media (max-width: 720px) {
            .prod-grid-2 {
                grid-template-columns: 1fr;
            }
            .prod-modal-header,
            .prod-modal-body,
            .prod-modal-footer {
                padding-left: 20px;
                padding-right: 20px;
            }
            .adj-modal-card {
                padding: 20px;
            }
            .cat-search-box {
                width: 100%;
            }
            .adj-sim-card {
                flex-direction: column;
                align-items: stretch;
            }
            .adj-sim-col.right {
                text-align: left;
            }
            .adj-sim-arrow {
                text-align: center;
            }
        }
    </style>

    <div class="cat-page">
        <!-- Encabezado -->
        <header class="cat-header">
            <div>
                <h1 class="cat-title">Gestión de Catálogo e Inventario</h1>
                <p class="cat-subtitle">Administra tus componentes, precios y niveles de stock en un solo lugar.</p>
            </div>
            <div class="cat-header-actions">
                <button type="button" class="cat-btn-primary" onclick="abrirModalCrearProducto()">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <line x1="12" y1="5" x2="12" y2="19"></line>
                        <line x1="5" y1="12" x2="19" y2="12"></line>
                    </svg>
                    <span>Nuevo Producto</span>
                </button>
                <button type="button" class="cat-btn-slate" onclick="abrirModalAjuste()">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <line x1="4" y1="21" x2="4" y2="14"></line>
                        <line x1="4" y1="10" x2="4" y2="3"></line>
                        <line x1="12" y1="21" x2="12" y2="12"></line>
                        <line x1="12" y1="8" x2="12" y2="3"></line>
                        <line x1="20" y1="21" x2="20" y2="16"></line>
                        <line x1="20" y1="12" x2="20" y2="3"></line>
                    </svg>
                    <span>Solicitar Ajuste</span>
                </button>
            </div>
        </header>

        <!-- 3 Tarjetas KPI -->
        <section class="cat-kpi-grid" aria-label="Indicadores de catálogo e inventario">
            <article class="cat-kpi-card">
                <div class="cat-kpi-copy">
                    <span class="cat-kpi-title">Productos en catálogo</span>
                    <span class="cat-kpi-meta">{{ $totalCategorias }} categorías de componentes</span>
                </div>
                <div class="cat-kpi-right">
                    <span class="cat-kpi-num">{{ $totalProductos }}</span>
                    <div class="cat-kpi-icon blue" aria-hidden="true">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"></path>
                            <polyline points="3.27 6.96 12 12.01 20.73 6.96"></polyline>
                            <line x1="12" y1="22.08" x2="12" y2="12"></line>
                        </svg>
                    </div>
                </div>
            </article>

            <article class="cat-kpi-card">
                <div class="cat-kpi-copy">
                    <span class="cat-kpi-title">Unidades disponibles</span>
                    <span class="cat-kpi-meta">{{ $unidadesFisicas }} físicas / {{ $unidadesReservadas }} reservadas</span>
                </div>
                <div class="cat-kpi-right">
                    <span class="cat-kpi-num">{{ $unidadesDisponibles }}</span>
                    <div class="cat-kpi-icon blue" aria-hidden="true">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">
                            <polyline points="20 6 9 17 4 12"></polyline>
                        </svg>
                    </div>
                </div>
            </article>

            <article class="cat-kpi-card">
                <div class="cat-kpi-copy">
                    <span class="cat-kpi-title">Productos con stock bajo</span>
                    <span class="cat-kpi-meta warn">Por debajo de la alerta mínima</span>
                </div>
                <div class="cat-kpi-right">
                    <span class="cat-kpi-num warn">{{ $productosStockBajo }}</span>
                    <div class="cat-kpi-icon amber" aria-hidden="true">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"></path>
                            <line x1="12" y1="9" x2="12" y2="13"></line>
                            <line x1="12" y1="17" x2="12.01" y2="17"></line>
                        </svg>
                    </div>
                </div>
            </article>
        </section>

        <!-- Tarjeta Contenedora de Tabla -->
        <section class="cat-card">
            <form method="GET" action="{{ route('admin.catalogo') }}" class="cat-toolbar">
                <div class="cat-search-box">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#94A0B2" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <circle cx="11" cy="11" r="8"></circle>
                        <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                    </svg>
                    <input
                        type="text"
                        name="q"
                        value="{{ $termino }}"
                        placeholder="Buscar por código o nombre del producto..."
                        aria-label="Buscar producto por código o nombre"
                    />
                </div>

                <div class="cat-toolbar-right">
                    <select name="categoria" class="cat-select" aria-label="Filtrar por categoría" onchange="this.form.submit()">
                        <option value="">Todas las categorías</option>
                        @foreach ($categorias as $cat)
                            <option value="{{ $cat->id_categoria }}" @selected((string) $categoriaFiltro === (string) $cat->id_categoria)>
                                {{ $cat->nombre }}
                            </option>
                        @endforeach
                    </select>

                    <select name="stock" class="cat-select" aria-label="Filtrar por nivel de stock" onchange="this.form.submit()">
                        <option value="todos" @selected($stockFiltro === 'todos' || $stockFiltro === '')>Stock: todos</option>
                        <option value="disponibles" @selected($stockFiltro === 'disponibles')>Disponibles</option>
                        <option value="bajo" @selected($stockFiltro === 'bajo')>Stock bajo</option>
                        <option value="agotado" @selected($stockFiltro === 'agotado')>Agotado</option>
                    </select>

                    @if ($hayFiltros)
                        <a href="{{ route('admin.catalogo') }}" class="cat-btn-clear">Limpiar</a>
                    @endif

                    <a href="{{ route('admin.catalogo.exportar', request()->query()) }}" class="cat-btn-export">
                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path>
                            <polyline points="7 10 12 15 17 10"></polyline>
                            <line x1="12" y1="15" x2="12" y2="3"></line>
                        </svg>
                        <span>Exportar</span>
                    </a>
                </div>
            </form>

            <div class="cat-table-wrap">
                <table class="cat-table">
                    <thead>
                        <tr>
                            <th>Código</th>
                            <th>Nombre del Producto</th>
                            <th>Categoría</th>
                            <th style="text-align: right;">Precio Compra</th>
                            <th style="text-align: right;">Precio Venta</th>
                            <th style="text-align: center;">Stock Físico</th>
                            <th style="text-align: center;">Reservadas</th>
                            <th style="text-align: center;">Disponibles</th>
                            <th style="text-align: center;">Alerta Mínima</th>
                            <th style="text-align: right;">Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($productos as $prod)
                            @php
                                $pCompra = (float) $prod->precio_compra;
                                $simboloCompra = match ($prod->moneda_compra) {
                                    'USD' => '$us',
                                    'USDT' => 'USDT',
                                    default => 'Bs.',
                                };
                                $equivCompraBs = match ($prod->moneda_compra) {
                                    'USD' => $tasaUsd > 0 ? $pCompra * $tasaUsd : null,
                                    'USDT' => $tasaUsdt > 0 ? $pCompra * $tasaUsdt : null,
                                    default => $pCompra,
                                };

                                $pVenta = (float) $prod->precio_venta;
                                $simboloVenta = $prod->moneda_venta === 'USD' ? '$us' : 'Bs.';
                                $equivVentaBs = $prod->moneda_venta === 'USD'
                                    ? ($tasaUsd > 0 ? $pVenta * $tasaUsd : null)
                                    : $pVenta;

                                $disp = (int) $prod->stock_disponible;
                                $min = (int) $prod->stock_minimo;
                                $dispClase = $disp <= 0 ? 'zero' : ($disp <= $min ? 'low' : '');

                                $prodPayload = [
                                    'sku' => $prod->sku,
                                    'id_categoria' => $prod->id_categoria,
                                    'marca' => $prod->marca,
                                    'nombre' => $prod->nombre,
                                    'especificaciones' => $prod->especificaciones ?? '',
                                    'imagen_url' => $prod->imagen_url ? asset('storage/' . $prod->imagen_url) : '',
                                    'requiere_serie' => (bool) $prod->requiere_serie,
                                    'moneda_compra' => $prod->moneda_compra,
                                    'precio_compra' => number_format($pCompra, 2, '.', ''),
                                    'moneda_venta' => $prod->moneda_venta,
                                    'precio_venta' => number_format($pVenta, 2, '.', ''),
                                    'stock_fisico' => (int) $prod->stock_fisico,
                                    'stock_reservado' => (int) $prod->stock_reservado,
                                    'stock_disponible' => $disp,
                                    'stock_minimo' => $min,
                                ];
                            @endphp
                            <tr style="{{ $prod->estado === 'Inactivo' ? 'opacity: 0.62;' : '' }}">
                                <td>
                                    <span class="cat-sku">{{ $prod->sku }}</span>
                                </td>
                                <td>
                                    <div class="cat-prod-cell">
                                        <div class="cat-thumb">
                                            @if ($prod->imagen_url)
                                                <img src="{{ asset('storage/' . $prod->imagen_url) }}" alt="{{ $prod->nombre }}" />
                                            @else
                                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                    <rect x="4" y="4" width="16" height="16" rx="2"></rect>
                                                    <rect x="9" y="9" width="6" height="6"></rect>
                                                    <line x1="9" y1="1" x2="9" y2="4"></line>
                                                    <line x1="15" y1="1" x2="15" y2="4"></line>
                                                    <line x1="9" y1="20" x2="9" y2="23"></line>
                                                    <line x1="15" y1="20" x2="15" y2="23"></line>
                                                </svg>
                                            @endif
                                        </div>
                                        <div>
                                            <span class="cat-prod-name">{{ $prod->nombre }}</span>
                                            <span class="cat-prod-specs">
                                                {{ $prod->marca }}{{ $prod->especificaciones ? ' · ' . Str::limit($prod->especificaciones, 48) : ($prod->requiere_serie ? ' · Requiere S/N' : '') }}
                                            </span>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <span class="cat-cat-text">{{ $prod->categoria?->nombre ?? 'Sin categoría' }}</span>
                                </td>
                                <td class="cat-price-cell">
                                    <span class="cat-price-main">
                                        {{ $simboloCompra }} {{ number_format($pCompra, 2, ',', '.') }}
                                    </span>
                                    <span class="cat-price-sub">
                                        @if ($equivCompraBs !== null)
                                            (Bs. {{ number_format($equivCompraBs, 2, ',', '.') }})
                                        @else
                                            Sin tasa del día
                                        @endif
                                    </span>
                                </td>
                                <td class="cat-price-cell">
                                    <span class="cat-price-main bold">
                                        {{ $simboloVenta }} {{ number_format($pVenta, 2, ',', '.') }}
                                    </span>
                                    <span class="cat-price-sub">
                                        @if ($equivVentaBs !== null)
                                            (Bs. {{ number_format($equivVentaBs, 2, ',', '.') }})
                                        @else
                                            Sin tasa del día
                                        @endif
                                    </span>
                                </td>
                                <td class="cat-num-cell">{{ $prod->stock_fisico }}</td>
                                <td class="cat-num-cell muted">{{ $prod->stock_reservado }}</td>
                                <td style="text-align: center;">
                                    <span class="cat-disp-wrap {{ $dispClase }}" data-disp-sku="{{ $prod->sku }}" data-disp-val="{{ $disp }}">
                                        <span>{{ $disp }}</span>
                                        @if ($disp <= $min)
                                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                <path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"></path>
                                                <line x1="12" y1="9" x2="12" y2="13"></line>
                                                <line x1="12" y1="17" x2="12.01" y2="17"></line>
                                            </svg>
                                        @endif
                                    </span>
                                </td>
                                <td style="text-align: center;">
                                    <form
                                        method="POST"
                                        action="{{ route('admin.catalogo.stock-minimo', $prod->sku) }}"
                                        class="cat-min-form"
                                    >
                                        @csrf
                                        @method('PATCH')
                                        <div class="cat-min-box">
                                            <input
                                                type="number"
                                                name="stock_minimo"
                                                value="{{ $min }}"
                                                min="0"
                                                max="100000"
                                                aria-label="Alerta mínima de stock para {{ $prod->nombre }}"
                                                data-sku="{{ $prod->sku }}"
                                                data-url="{{ route('admin.catalogo.stock-minimo', $prod->sku) }}"
                                                onchange="guardarAlertaMinima(this)"
                                            />
                                            <span class="cat-min-suffix">uds</span>
                                        </div>
                                    </form>
                                </td>
                                <td style="text-align: right;">
                                    <div class="cat-row-actions">
                                        <button
                                            type="button"
                                            class="cat-action-btn"
                                            data-payload="{{ json_encode($prodPayload, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) }}"
                                            onclick="abrirModalEditarProducto(JSON.parse(this.dataset.payload))"
                                        >
                                            Editar
                                        </button>
                                        <button
                                            type="button"
                                            class="cat-action-btn adjust"
                                            data-payload="{{ json_encode($prodPayload, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) }}"
                                            onclick="abrirModalAjuste(JSON.parse(this.dataset.payload))"
                                        >
                                            Ajustar Stock
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="10" style="text-align: center; padding: 36px 20px; color: #68758B; font-size: 13px;">
                                    No se encontraron productos con los filtros seleccionados.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <!-- Pie de tabla y paginación -->
            <div class="cat-table-footer">
                <span class="cat-footer-summary">
                    Mostrando {{ $productos->firstItem() ?? 0 }}–{{ $productos->lastItem() ?? 0 }} de {{ $productos->total() }} productos
                </span>

                <div class="cat-pagination">
                    <a
                        href="{{ $productos->previousPageUrl() ?: '#' }}"
                        class="cat-page-link {{ $productos->onFirstPage() ? 'disabled' : '' }}"
                    >
                        Anterior
                    </a>

                    @php
                        $paginaActual = $productos->currentPage();
                        $ultimaPagina = max(1, $productos->lastPage());
                        $inicioRango = max(1, $paginaActual - 2);
                        $finRango = min($ultimaPagina, $paginaActual + 2);
                    @endphp

                    @for ($p = $inicioRango; $p <= $finRango; $p++)
                        <a
                            href="{{ $productos->url($p) }}"
                            class="cat-page-link {{ $p === $paginaActual ? 'active' : '' }}"
                        >
                            {{ $p }}
                        </a>
                    @endfor

                    <a
                        href="{{ $productos->nextPageUrl() ?: '#' }}"
                        class="cat-page-link {{ ! $productos->hasMorePages() ? 'disabled' : '' }}"
                    >
                        Siguiente
                    </a>
                </div>
            </div>
        </section>

        <!-- Nota informativa al pie -->
        <p class="cat-footnote">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="#68758B" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" style="flex-shrink: 0;">
                <circle cx="12" cy="12" r="10"></circle>
                <line x1="12" y1="16" x2="12" y2="12"></line>
                <line x1="12" y1="8" x2="12.01" y2="8"></line>
            </svg>
            <span>
                Stock físico: existencias vendibles registradas. Stock disponible: existencias físicas vendibles menos unidades reservadas. Los productos en cuarentena no forman parte del inventario vendible.
            </span>
        </p>
    </div>

    <!-- MODAL 1: Registrar Nuevo Producto / Editar Producto -->
    <div
        id="modalProducto"
        class="cat-modal-backdrop"
        data-config="{{ json_encode($catConfig, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) }}"
        onclick="if (event.target === this) cerrarModalProducto()"
    >
        <div class="prod-modal-card" role="dialog" aria-modal="true" aria-labelledby="prodModalTitle">
            <div class="prod-modal-header">
                <h2 id="prodModalTitle" class="prod-modal-title">Registrar Nuevo Producto</h2>
                <button type="button" class="prod-modal-close" onclick="cerrarModalProducto()" aria-label="Cerrar ventana">×</button>
            </div>

            <form id="formProducto" method="POST" action="{{ route('admin.catalogo.store') }}" enctype="multipart/form-data">
                @csrf
                <input type="hidden" id="prodMethodInput" name="_method" value="POST" disabled />
                <input type="hidden" id="prodModalModo" name="_modal" value="crear_producto" />
                <input type="hidden" id="prodEditSku" name="_edit_sku" value="" />

                <div class="prod-modal-body">
                    <div class="prod-sec-title">Información Básica</div>

                    <!-- Zona de carga de imagen -->
                    <label id="prodUploadZone" class="prod-upload-zone" for="prod_imagen">
                        <div class="prod-upload-preview" id="prodImagePreview">
                            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M23 19a2 2 0 0 1-2 2H3a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h4l2-3h6l2 3h4a2 2 0 0 1 2 2z"></path>
                                <circle cx="12" cy="13" r="4"></circle>
                            </svg>
                        </div>
                        <div class="prod-upload-copy">
                            <span class="prod-upload-main" id="prodUploadText">Haz clic o arrastra la imagen del producto</span>
                            <span class="prod-upload-sub">PNG, JPG o WebP · Máximo 2 MB</span>
                        </div>
                        <input
                            id="prod_imagen"
                            type="file"
                            name="imagen"
                            accept="image/png,image/jpeg,image/webp"
                            style="display: none;"
                            onchange="previsualizarImagenProducto(this.files[0])"
                        />
                    </label>

                    <!-- Switch Requiere S/N -->
                    <label class="prod-switch-row" for="prod_requiere_serie">
                        <div>
                            <span class="prod-switch-title">Requiere Número de Serie (S/N)</span>
                            <span class="prod-switch-sub">Obligatorio para garantías y ensamblaje.</span>
                        </div>
                        <input
                            id="prod_requiere_serie"
                            type="checkbox"
                            name="requiere_serie"
                            value="1"
                            style="display: none;"
                            onchange="actualizarSwitchSerie()"
                        />
                        <span id="prodSerieTrack" class="prod-toggle-track">
                            <span class="prod-toggle-knob"></span>
                        </span>
                    </label>

                    <!-- SKU y Nombre -->
                    <div class="prod-grid-2">
                        <div class="prod-field">
                            <label for="prod_sku_manual" class="prod-label">
                                Código SKU <span class="prod-req" id="prodSkuReq">*</span>
                            </label>
                            <input
                                id="prod_sku_manual"
                                type="text"
                                name="sku_manual"
                                class="prod-input"
                                style="font-family: var(--font-mono);"
                                placeholder="CPU-AMD-000004 (o vacío para generar)"
                                maxlength="50"
                            />
                        </div>
                        <div class="prod-field">
                            <label for="prod_nombre" class="prod-label">
                                Nombre del Producto <span class="prod-req">*</span>
                            </label>
                            <input
                                id="prod_nombre"
                                type="text"
                                name="nombre"
                                class="prod-input"
                                placeholder="Ej. Procesador AMD Ryzen 9 7900X"
                                required
                            />
                        </div>
                    </div>

                    <!-- Categoría y Marca -->
                    <div class="prod-grid-2">
                        <div class="prod-field">
                            <label for="prod_categoria" class="prod-label">
                                Categoría <span class="prod-req">*</span>
                            </label>
                            <select id="prod_categoria" name="id_categoria" class="prod-select" required>
                                <option value="">Selecciona una categoría</option>
                                @foreach ($categorias as $cat)
                                    <option value="{{ $cat->id_categoria }}">{{ $cat->nombre }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="prod-field">
                            <label for="prod_marca" class="prod-label">
                                Marca <span class="prod-req">*</span>
                            </label>
                            <input
                                id="prod_marca"
                                type="text"
                                name="marca"
                                list="listaMarcasCatalogo"
                                class="prod-input"
                                placeholder="Ej. AMD, NVIDIA, Kingston, MSI"
                                required
                            />
                            <datalist id="listaMarcasCatalogo">
                                @foreach ($marcasUnicas as $marcaItem)
                                    <option value="{{ $marcaItem }}"></option>
                                @endforeach
                            </datalist>
                        </div>
                    </div>

                    <!-- Descripción y Especificaciones -->
                    <div class="prod-field">
                        <label for="prod_especificaciones" class="prod-label">Descripción y Especificaciones</label>
                        <textarea
                            id="prod_especificaciones"
                            name="especificaciones"
                            class="prod-textarea"
                            placeholder="Ej. 12 núcleos, 24 hilos, Socket AM5, 5.6 GHz Boost, caché 76 MB..."
                        ></textarea>
                    </div>

                    <hr class="prod-divider" />

                    <div class="prod-sec-title">Precios y Stock</div>

                    <!-- Precio Compra y Precio Venta -->
                    <div class="prod-grid-2">
                        <div class="prod-field">
                            <label for="prod_precio_compra" class="prod-label">
                                Precio de Compra <span class="prod-req">*</span>
                            </label>
                            <div class="prod-money-group">
                                <input
                                    id="prod_precio_compra"
                                    type="number"
                                    name="precio_compra"
                                    step="0.01"
                                    min="0"
                                    value="0.00"
                                    required
                                />
                                <select id="prod_moneda_compra" name="moneda_compra" aria-label="Moneda de compra" required>
                                    <option value="USD">$us</option>
                                    <option value="USDT">USDT</option>
                                    <option value="BOB">Bs.</option>
                                </select>
                            </div>
                        </div>

                        <div class="prod-field">
                            <label for="prod_precio_venta" class="prod-label">
                                Precio de Venta <span class="prod-req">*</span>
                            </label>
                            <div class="prod-money-group">
                                <input
                                    id="prod_precio_venta"
                                    type="number"
                                    name="precio_venta"
                                    step="0.01"
                                    min="0.01"
                                    placeholder="0.00"
                                    required
                                />
                                <select id="prod_moneda_venta" name="moneda_venta" aria-label="Moneda de venta" required>
                                    <option value="USD">$us</option>
                                    <option value="BOB">Bs.</option>
                                </select>
                            </div>
                        </div>
                    </div>

                    <!-- Stock Físico Inicial y Alerta Mínima -->
                    <div class="prod-grid-2">
                        <div class="prod-field">
                            <label for="prod_stock_inicial" class="prod-label" id="prodStockLabel">Stock Físico Inicial</label>
                            <input
                                id="prod_stock_inicial"
                                type="text"
                                value="0"
                                class="prod-input locked"
                                readonly
                            />
                            <span class="prod-helper" id="prodStockHelper">
                                Inicia en 0. Las existencias se suman mediante Compras (ING).
                            </span>
                        </div>

                        <div class="prod-field">
                            <label for="prod_stock_minimo" class="prod-label">Alerta Mínima de Stock</label>
                            <input
                                id="prod_stock_minimo"
                                type="number"
                                name="stock_minimo"
                                min="0"
                                max="100000"
                                value="5"
                                class="prod-input"
                                required
                            />
                            <span class="prod-helper">Se marcará alerta visual al igualar o bajar de este umbral.</span>
                        </div>
                    </div>
                </div>

                <div class="prod-modal-footer">
                    <button type="button" class="prod-btn-cancel" onclick="cerrarModalProducto()">Cancelar</button>
                    <button type="submit" id="prodSubmitBtn" class="prod-btn-save">Guardar Producto</button>
                </div>
            </form>
        </div>
    </div>

    <!-- MODAL 2: Solicitar Ajuste de Inventario (AUT · Inventario) -->
    <div
        id="modalAjusteInventario"
        class="cat-modal-backdrop"
        onclick="if (event.target === this) cerrarModalAjuste()"
    >
        <div class="adj-modal-card" role="dialog" aria-modal="true" aria-labelledby="adjModalTitle">
            <div class="adj-header">
                <div>
                    <div class="adj-title-row">
                        <h2 id="adjModalTitle" class="adj-title">Solicitar Ajuste de Inventario</h2>
                        <span class="adj-badge">AUT · Inventario</span>
                    </div>
                    <p class="adj-subtitle">
                        Registra una corrección excepcional de existencias físicas con respaldo auditado.
                    </p>
                </div>
                <button type="button" class="prod-modal-close" onclick="cerrarModalAjuste()" aria-label="Cerrar ventana">×</button>
            </div>

            <form id="formAjusteInventario" method="POST" action="{{ route('admin.catalogo.solicitar-ajuste') }}" style="display: flex; flex-direction: column; gap: 16px;">
                @csrf
                <input type="hidden" name="_modal" value="solicitar_ajuste" />

                <!-- Producto afectado -->
                <div class="prod-field">
                    <label for="adj_sku_select" class="prod-label">
                        Producto afectado <span class="prod-req">*</span>
                    </label>

                    <div id="adjSelectedCard" class="adj-selected-card" style="display: none;">
                        <div>
                            <div id="adjSelectedName" class="adj-selected-name"></div>
                            <div id="adjSelectedMeta" class="adj-selected-meta"></div>
                        </div>
                        <button type="button" class="adj-change-btn" onclick="mostrarSelectorProductoAjuste()">Cambiar</button>
                    </div>

                    <select
                        id="adj_sku_select"
                        name="sku"
                        class="prod-select"
                        required
                        onchange="actualizarSimulacionAjuste(true)"
                    >
                        <option value="">Selecciona un producto del catálogo...</option>
                        @foreach ($productosActivosSelect as $item)
                            <option value="{{ $item->sku }}">
                                {{ $item->sku }} — {{ $item->nombre }} (Físico: {{ $item->stock_fisico }} · Disp: {{ $item->stock_disponible }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <!-- Tipo de movimiento y Cantidad -->
                <div class="prod-grid-2">
                    <div class="prod-field">
                        <label for="adj_tipo_movimiento" class="prod-label">
                            Tipo de movimiento <span class="prod-req">*</span>
                        </label>
                        <select
                            id="adj_tipo_movimiento"
                            name="tipo_movimiento"
                            class="prod-select"
                            required
                            onchange="actualizarSimulacionAjuste()"
                        >
                            <option value="disminucion">Disminución (Merma / Conteo)</option>
                            <option value="incremento">Incremento (Sobrante / Conteo)</option>
                        </select>
                    </div>

                    <div class="prod-field">
                        <div class="adj-label-row">
                            <label for="adj_cantidad" class="prod-label">
                                Cantidad <span class="prod-req">*</span>
                            </label>
                            <span id="adjMaxTag" class="adj-max-tag"></span>
                        </div>
                        <input
                            id="adj_cantidad"
                            type="number"
                            name="cantidad_abs"
                            min="1"
                            max="100000"
                            value="1"
                            class="prod-input"
                            required
                            oninput="actualizarSimulacionAjuste()"
                        />
                    </div>
                </div>

                <!-- Tarjeta de simulación en vivo -->
                <div class="adj-sim-card">
                    <div class="adj-sim-col">
                        <span class="adj-sim-kicker">Stock Físico Actual</span>
                        <span id="adjSimActual" class="adj-sim-val">— unidades</span>
                        <span id="adjSimDetalle" class="adj-sim-sub">Selecciona un producto</span>
                    </div>
                    <div class="adj-sim-arrow" aria-hidden="true">→</div>
                    <div class="adj-sim-col right">
                        <span class="adj-sim-kicker">Stock Tras Aprobación</span>
                        <span id="adjSimNuevo" class="adj-sim-val">— unidades</span>
                        <span class="adj-sim-sub">Ubicación: Alto San Pedro</span>
                    </div>
                </div>

                <!-- Motivo y justificación -->
                <div class="prod-field">
                    <label for="adj_justificacion" class="prod-label">
                        Motivo y justificación del ajuste <span class="prod-req">*</span>
                    </label>
                    <textarea
                        id="adj_justificacion"
                        name="justificacion_solicitud"
                        class="prod-textarea"
                        style="height: 82px; min-height: 70px;"
                        minlength="10"
                        maxlength="1000"
                        placeholder="Describe el hallazgo de inventario físico, daño o sobrante verificado (mínimo 10 caracteres)..."
                        required
                    ></textarea>
                </div>

                <!-- Banner amarillo de control excepcional -->
                <div class="adj-warn-banner">
                    <div>
                        <strong>Control excepcional:</strong> El inventario físico no se modificará hasta aprobar la solicitud AUT. La ejecución dejará traza inalterable en la bitácora sin generar compra (ING) ni venta (SAL).
                    </div>
                    <div class="adj-warn-meta">
                        Solicitante: {{ auth()->user()->nombre_completo }} (Administrador) · {{ $fechaHoraBanner }}
                    </div>
                </div>

                <div class="adj-footer">
                    <button type="button" class="adj-btn-cancel" onclick="cerrarModalAjuste()">Cancelar</button>
                    <button type="submit" id="adjSubmitBtn" class="prod-btn-save">Enviar Solicitud de Ajuste</button>
                </div>
            </form>
        </div>
    </div>
@endsection

@push('scripts')
<script>
    (function () {
        const modalProducto = document.getElementById('modalProducto');
        const config = JSON.parse(modalProducto.dataset.config);
        const modalAjuste = document.getElementById('modalAjusteInventario');

        // Referencias Modal 1 (Producto)
        const formProd = document.getElementById('formProducto');
        const prodMethod = document.getElementById('prodMethodInput');
        const prodModo = document.getElementById('prodModalModo');
        const prodEditSku = document.getElementById('prodEditSku');
        const prodTitle = document.getElementById('prodModalTitle');
        const prodSubmitBtn = document.getElementById('prodSubmitBtn');
        const prodImagenInput = document.getElementById('prod_imagen');
        const prodImagePreview = document.getElementById('prodImagePreview');
        const prodUploadText = document.getElementById('prodUploadText');
        const prodUploadZone = document.getElementById('prodUploadZone');
        const prodSerieCheck = document.getElementById('prod_requiere_serie');
        const prodSerieTrack = document.getElementById('prodSerieTrack');
        const prodSkuInput = document.getElementById('prod_sku_manual');
        const prodNombreInput = document.getElementById('prod_nombre');
        const prodCatSelect = document.getElementById('prod_categoria');
        const prodMarcaInput = document.getElementById('prod_marca');
        const prodEspInput = document.getElementById('prod_especificaciones');
        const prodPCompra = document.getElementById('prod_precio_compra');
        const prodMCompra = document.getElementById('prod_moneda_compra');
        const prodPVenta = document.getElementById('prod_precio_venta');
        const prodMVenta = document.getElementById('prod_moneda_venta');
        const prodStockLabel = document.getElementById('prodStockLabel');
        const prodStockInicial = document.getElementById('prod_stock_inicial');
        const prodStockHelper = document.getElementById('prodStockHelper');
        const prodStockMin = document.getElementById('prod_stock_minimo');

        const cameraIconHtml = '<svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M23 19a2 2 0 0 1-2 2H3a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h4l2-3h6l2 3h4a2 2 0 0 1 2 2z"></path><circle cx="12" cy="13" r="4"></circle></svg>';

        window.actualizarSwitchSerie = function () {
            prodSerieTrack.classList.toggle('on', prodSerieCheck.checked);
        };

        window.previsualizarImagenProducto = function (file) {
            if (!file) {
                return;
            }
            const reader = new FileReader();
            reader.onload = function (ev) {
                prodImagePreview.innerHTML = '<img src="' + ev.target.result + '" alt="Vista previa" />';
                prodUploadText.textContent = file.name;
            };
            reader.readAsDataURL(file);
        };

        // Drag & Drop para zona de imagen
        ['dragenter', 'dragover'].forEach((evt) => {
            prodUploadZone.addEventListener(evt, function (e) {
                e.preventDefault();
                prodUploadZone.classList.add('dragover');
            });
        });
        ['dragleave', 'drop'].forEach((evt) => {
            prodUploadZone.addEventListener(evt, function (e) {
                e.preventDefault();
                prodUploadZone.classList.remove('dragover');
            });
        });
        prodUploadZone.addEventListener('drop', function (e) {
            if (e.dataTransfer && e.dataTransfer.files && e.dataTransfer.files[0]) {
                prodImagenInput.files = e.dataTransfer.files;
                previsualizarImagenProducto(e.dataTransfer.files[0]);
            }
        });

        window.abrirModalCrearProducto = function (inicial) {
            formProd.action = config.storeUrl;
            prodMethod.disabled = true;
            prodMethod.value = 'POST';
            prodModo.value = 'crear_producto';
            prodEditSku.value = '';
            prodTitle.textContent = 'Registrar Nuevo Producto';
            prodSubmitBtn.textContent = 'Guardar Producto';

            prodImagenInput.value = '';
            prodImagePreview.innerHTML = cameraIconHtml;
            prodUploadText.textContent = 'Haz clic o arrastra la imagen del producto';

            prodSkuInput.readOnly = false;
            prodSkuInput.classList.remove('locked');
            prodSkuInput.value = inicial ? (inicial.sku || '') : '';
            prodNombreInput.value = inicial ? (inicial.nombre || '') : '';
            prodCatSelect.value = inicial ? (inicial.id_categoria || '') : '';
            prodMarcaInput.value = inicial ? (inicial.marca || '') : '';
            prodEspInput.value = inicial ? (inicial.especificaciones || '') : '';

            prodSerieCheck.checked = inicial ? Boolean(inicial.requiere_serie) : false;
            actualizarSwitchSerie();

            prodPCompra.value = inicial ? (inicial.precio_compra || '0.00') : '0.00';
            prodMCompra.value = inicial ? (inicial.moneda_compra || 'USD') : 'USD';
            prodPVenta.value = inicial ? (inicial.precio_venta || '') : '';
            prodMVenta.value = inicial ? (inicial.moneda_venta || 'USD') : 'USD';

            prodStockLabel.textContent = 'Stock Físico Inicial';
            prodStockInicial.value = '0';
            prodStockHelper.textContent = 'Inicia en 0. Las existencias se suman mediante Compras (ING).';
            prodStockMin.value = inicial ? (inicial.stock_minimo ?? 5) : 5;

            modalProducto.classList.add('open');
            setTimeout(() => prodNombreInput.focus(), 60);
        };

        window.abrirModalEditarProducto = function (prod) {
            formProd.action = config.baseUrl + '/' + encodeURIComponent(prod.sku);
            prodMethod.disabled = false;
            prodMethod.value = 'PUT';
            prodModo.value = 'editar_producto';
            prodEditSku.value = prod.sku;
            prodTitle.textContent = 'Editar Producto';
            prodSubmitBtn.textContent = 'Guardar Cambios';

            prodImagenInput.value = '';
            if (prod.imagen_url) {
                prodImagePreview.innerHTML = '<img src="' + prod.imagen_url + '" alt="' + (prod.nombre || '') + '" />';
                prodUploadText.textContent = 'Haz clic o arrastra para reemplazar la imagen actual';
            } else {
                prodImagePreview.innerHTML = cameraIconHtml;
                prodUploadText.textContent = 'Haz clic o arrastra la imagen del producto';
            }

            prodSkuInput.value = prod.sku || '';
            prodSkuInput.readOnly = true;
            prodSkuInput.classList.add('locked');

            prodNombreInput.value = prod.nombre || '';
            prodCatSelect.value = prod.id_categoria || '';
            prodMarcaInput.value = prod.marca || '';
            prodEspInput.value = prod.especificaciones || '';

            prodSerieCheck.checked = Boolean(prod.requiere_serie);
            actualizarSwitchSerie();

            prodPCompra.value = prod.precio_compra ?? '0.00';
            prodMCompra.value = prod.moneda_compra || 'USD';
            prodPVenta.value = prod.precio_venta ?? '';
            prodMVenta.value = prod.moneda_venta || 'USD';

            prodStockLabel.textContent = 'Stock Físico Actual (Solo lectura)';
            prodStockInicial.value = String(prod.stock_fisico ?? 0);
            prodStockHelper.textContent = 'El stock físico no se edita aquí; usa Compras (ING) o Solicitar Ajuste (AUT).';
            prodStockMin.value = prod.stock_minimo ?? 5;

            modalProducto.classList.add('open');
            setTimeout(() => prodNombreInput.focus(), 60);
        };

        window.cerrarModalProducto = function () {
            modalProducto.classList.remove('open');
        };

        // Guardado rápido de Alerta Mínima (stock_minimo)
        window.guardarAlertaMinima = async function (inputEl) {
            const valor = parseInt(inputEl.value, 10);
            if (isNaN(valor) || valor < 0) {
                inputEl.value = 0;
            }
            const box = inputEl.closest('.cat-min-box');
            const url = inputEl.dataset.url;
            const sku = inputEl.dataset.sku;

            try {
                const resp = await fetch(url, {
                    method: 'PATCH',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': config.csrfToken,
                    },
                    body: JSON.stringify({ stock_minimo: Math.max(0, parseInt(inputEl.value, 10) || 0) }),
                });

                if (resp.ok) {
                    const data = await resp.json();
                    box.classList.add('saved');
                    setTimeout(() => box.classList.remove('saved'), 1200);

                    const dispEl = document.querySelector('[data-disp-sku="' + CSS.escape(sku) + '"]');
                    if (dispEl) {
                        const dispVal = parseInt(dispEl.dataset.dispVal, 10) || 0;
                        dispEl.classList.remove('low', 'zero');
                        if (dispVal <= 0) {
                            dispEl.classList.add('zero');
                        } else if (dispVal <= data.stock_minimo) {
                            dispEl.classList.add('low');
                        }
                    }
                } else {
                    inputEl.form.submit();
                }
            } catch (err) {
                inputEl.form.submit();
            }
        };

        // Referencias Modal 2 (Ajuste de Inventario)
        const adjSkuSelect = document.getElementById('adj_sku_select');
        const adjSelectedCard = document.getElementById('adjSelectedCard');
        const adjSelectedName = document.getElementById('adjSelectedName');
        const adjSelectedMeta = document.getElementById('adjSelectedMeta');
        const adjTipo = document.getElementById('adj_tipo_movimiento');
        const adjCantidad = document.getElementById('adj_cantidad');
        const adjMaxTag = document.getElementById('adjMaxTag');
        const adjSimActual = document.getElementById('adjSimActual');
        const adjSimDetalle = document.getElementById('adjSimDetalle');
        const adjSimNuevo = document.getElementById('adjSimNuevo');
        const adjJustificacion = document.getElementById('adj_justificacion');
        const adjSubmitBtn = document.getElementById('adjSubmitBtn');

        function actualizarEstiloTipo() {
            adjTipo.style.color = adjTipo.value === 'disminucion' ? '#B91C1C' : '#157448';
            adjTipo.style.fontWeight = '600';
        }

        window.mostrarSelectorProductoAjuste = function () {
            adjSelectedCard.style.display = 'none';
            adjSkuSelect.style.display = 'block';
            adjSkuSelect.focus();
        };

        window.actualizarSimulacionAjuste = function (fijarTarjeta) {
            actualizarEstiloTipo();
            const sku = adjSkuSelect.value;
            const info = config.productosAjuste[sku];

            if (!info) {
                adjMaxTag.textContent = '';
                adjSimActual.textContent = '— unidades';
                adjSimDetalle.textContent = 'Selecciona un producto';
                adjSimNuevo.textContent = '— unidades';
                adjSimNuevo.className = 'adj-sim-val';
                adjSubmitBtn.disabled = false;
                return;
            }

            if (fijarTarjeta) {
                adjSelectedName.textContent = info.nombre;
                adjSelectedMeta.textContent = info.sku + (info.especificaciones ? ' · ' + info.especificaciones : (info.marca ? ' · ' + info.marca : ''));
                adjSelectedCard.style.display = 'flex';
                adjSkuSelect.style.display = 'none';
            }

            const qty = Math.max(0, parseInt(adjCantidad.value, 10) || 0);
            const esDisminucion = adjTipo.value === 'disminucion';

            adjSimActual.textContent = info.stock_fisico + ' unidades';
            adjSimDetalle.textContent = info.stock_reservado + ' reservadas · ' + info.stock_disponible + ' disponibles';

            if (esDisminucion) {
                adjMaxTag.textContent = 'máx. ' + info.stock_disponible;
                const nuevoStock = info.stock_fisico - qty;
                const excede = qty > info.stock_disponible;

                adjSimNuevo.textContent = nuevoStock + ' unidades';
                adjSimNuevo.className = 'adj-sim-val ' + (excede ? 'err' : 'dec');
                adjSubmitBtn.disabled = excede || qty < 1;
                adjSubmitBtn.style.opacity = adjSubmitBtn.disabled ? '0.55' : '1';
                adjSubmitBtn.style.cursor = adjSubmitBtn.disabled ? 'not-allowed' : 'pointer';
            } else {
                adjMaxTag.textContent = '';
                const nuevoStock = info.stock_fisico + qty;
                adjSimNuevo.textContent = nuevoStock + ' unidades';
                adjSimNuevo.className = 'adj-sim-val inc';
                adjSubmitBtn.disabled = qty < 1;
                adjSubmitBtn.style.opacity = adjSubmitBtn.disabled ? '0.55' : '1';
                adjSubmitBtn.style.cursor = adjSubmitBtn.disabled ? 'not-allowed' : 'pointer';
            }
        };

        window.abrirModalAjuste = function (prod) {
            adjTipo.value = 'disminucion';
            adjCantidad.value = 1;
            adjJustificacion.value = '';

            if (prod && prod.sku) {
                adjSkuSelect.value = prod.sku;
                actualizarSimulacionAjuste(true);
            } else {
                adjSkuSelect.value = '';
                adjSelectedCard.style.display = 'none';
                adjSkuSelect.style.display = 'block';
                actualizarSimulacionAjuste(false);
            }

            modalAjuste.classList.add('open');
        };

        window.cerrarModalAjuste = function () {
            modalAjuste.classList.remove('open');
        };

        document.addEventListener('keydown', function (event) {
            if (event.key === 'Escape') {
                if (modalProducto.classList.contains('open')) cerrarModalProducto();
                if (modalAjuste.classList.contains('open')) cerrarModalAjuste();
            }
        });

        // Restaurar modal si hubo error de validación
        if (config.estadoPrevio) {
            if (config.estadoPrevio.modal === 'producto') {
                if (config.estadoPrevio.modo === 'editar_producto' && config.estadoPrevio.sku) {
                    abrirModalEditarProducto(config.estadoPrevio);
                } else {
                    abrirModalCrearProducto(config.estadoPrevio);
                }
            } else if (config.estadoPrevio.modal === 'ajuste') {
                adjSkuSelect.value = config.estadoPrevio.sku || '';
                adjTipo.value = config.estadoPrevio.tipo_movimiento || 'disminucion';
                adjCantidad.value = config.estadoPrevio.cantidad_abs || 1;
                adjJustificacion.value = config.estadoPrevio.justificacion_solicitud || '';
                actualizarSimulacionAjuste(Boolean(config.estadoPrevio.sku));
                modalAjuste.classList.add('open');
            }
        }
    })();
</script>
@endpush
