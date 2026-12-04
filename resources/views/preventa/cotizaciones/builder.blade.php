@extends('layouts.app')

@section('title', ($cotizacion ? 'Editar ' . $cotizacion->codigo_cot : 'Nueva Cotización / Armado de PC') . ' — InfoMeta')
@section('breadcrumb-parent', 'Cotizaciones')
@section('breadcrumb-current', old('tipo_orden', $modalidadInicial) === 'Ensamblaje' ? 'Armado de PC Completa' : 'Nueva cotización')

@section('content')
    @php
        $modoInicialActual = old('tipo_orden', $modalidadInicial);
    @endphp

    <style>
        .bld-page {
            display: flex;
            flex-direction: column;
            gap: 20px;
        }

        /* Cabecera + Stepper */
        .bld-header-row {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 20px;
            flex-wrap: wrap;
        }

        .bld-title {
            font-size: 28px;
            font-weight: 700;
            color: #17243B;
            line-height: 1.2;
            letter-spacing: -0.02em;
        }

        .bld-code-row {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-top: 4px;
            flex-wrap: wrap;
        }

        .bld-code-text {
            font-size: 22px;
            font-weight: 600;
            color: #6C788C;
            line-height: 1.2;
        }

        .bld-draft-pill {
            padding: 3px 10px;
            border-radius: 9999px;
            background-color: #F1F5F9;
            color: #475569;
            font-size: 11px;
            font-weight: 600;
        }

        .bld-subtitle {
            font-size: 13.5px;
            color: #6C788C;
            margin-top: 6px;
        }

        /* Stepper horizontal de 3 pasos */
        .bld-stepper {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            flex-wrap: wrap;
            background-color: #FFFFFF;
            border: 1px solid #E5EAF1;
            border-radius: 10px;
            padding: 10px 16px;
        }

        .bld-step {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            font-size: 12.5px;
            font-weight: 500;
            color: #6C788C;
        }

        .bld-step-circle {
            width: 24px;
            height: 24px;
            border-radius: 9999px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 12px;
            font-weight: 700;
            background-color: #E2E8F0;
            color: #475569;
            flex-shrink: 0;
        }

        .bld-step.done .bld-step-circle {
            background-color: #16A34A;
            color: #FFFFFF;
        }

        .bld-step.done {
            color: #17243B;
            font-weight: 600;
        }

        .bld-step.active .bld-step-circle {
            background-color: #2563EB;
            color: #FFFFFF;
        }

        .bld-step.active {
            color: #2563EB;
            font-weight: 700;
        }

        .bld-step-sep {
            width: 22px;
            height: 1px;
            background-color: #CBD5E1;
        }

        /* Selector Tipo de Cotización */
        .bld-mode-bar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
            flex-wrap: wrap;
            padding: 12px 18px;
            background-color: #FFFFFF;
            border: 1px solid #E5EAF1;
            border-radius: 10px;
        }

        .bld-mode-left {
            display: flex;
            align-items: center;
            gap: 18px;
            flex-wrap: wrap;
        }

        .bld-mode-label {
            font-size: 13px;
            font-weight: 600;
            color: #17243B;
        }

        .bld-radio-btn {
            background: transparent;
            border: none;
            padding: 4px 2px;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            cursor: pointer;
            font-family: var(--font-sans);
            font-size: 13px;
            font-weight: 500;
            color: #6C788C;
            transition: color 0.15s ease;
        }

        .bld-radio-btn.active {
            color: #17243B;
            font-weight: 700;
        }

        .bld-radio-dot {
            width: 20px;
            height: 20px;
            border-radius: 9999px;
            border: 1.5px solid #CBD5E1;
            background-color: #FFFFFF;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            color: transparent;
            font-size: 11px;
            font-weight: 700;
            flex-shrink: 0;
        }

        .bld-radio-btn.active .bld-radio-dot {
            background-color: #DCFCE7;
            border-color: #16A34A;
            color: #16A34A;
        }

        /* Grid principal 2 columnas */
        .bld-grid {
            display: grid;
            grid-template-columns: minmax(0, 1fr) 400px;
            gap: 22px;
            align-items: start;
        }

        .bld-col-left {
            display: flex;
            flex-direction: column;
            gap: 16px;
            min-width: 0;
        }

        /* Banners de validación */
        .bld-compat-banner {
            border-radius: 10px;
            padding: 15px 19px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 14px;
            flex-wrap: wrap;
        }

        .bld-compat-banner.ok {
            background-color: #ECFDF3;
            border: 1px solid #BBF7D0;
        }

        .bld-compat-banner.warn {
            background-color: #FFF8EB;
            border: 1px solid #FDE68A;
        }

        .bld-compat-banner.danger {
            background-color: #FEF2F2;
            border: 1px solid #FECACA;
            flex-direction: column;
            align-items: stretch;
        }

        .bld-esenciales-pill {
            padding: 5px 12px;
            border-radius: 100px;
            background-color: #FFFFFF;
            font-size: 11px;
            font-weight: 700;
            white-space: nowrap;
            flex-shrink: 0;
        }

        .bld-esenciales-pill.ok {
            border: 1px solid #86EFAC;
            color: #166534;
        }

        .bld-esenciales-pill.warn {
            border: 1px solid #FCD34D;
            color: #92400E;
        }

        /* Tarjeta de Componentes */
        .bld-card {
            background-color: #FFFFFF;
            border: 1px solid #E5EAF1;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: var(--shadow-card);
        }

        .bld-card-header {
            padding: 18px 20px;
            border-bottom: 1px solid #E5EAF1;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
        }

        .bld-card-title {
            font-size: 16px;
            font-weight: 600;
            color: #17243B;
        }

        .bld-card-sub {
            font-size: 12px;
            color: #6C788C;
            margin-top: 2px;
        }

        .bld-count-badge {
            width: 28px;
            height: 28px;
            border-radius: 8px;
            background-color: #EDF3FF;
            color: #2563EB;
            font-size: 13px;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }

        .bld-table {
            width: 100%;
            border-collapse: collapse;
        }

        .bld-table thead tr {
            background-color: #F8FAFC;
            border-bottom: 1px solid #E5EAF1;
        }

        .bld-table th {
            padding: 11px 16px;
            text-align: left;
            font-size: 11px;
            font-weight: 600;
            color: #6C788C;
            text-transform: uppercase;
            letter-spacing: 0.4px;
            white-space: nowrap;
        }

        .bld-table td {
            padding: 14px 16px;
            border-bottom: 1px solid #EEF2F6;
            vertical-align: middle;
        }

        .bld-table tbody tr:last-child td {
            border-bottom: none;
        }

        .bld-cat-badge {
            display: inline-flex;
            align-items: center;
            padding: 4px 9px;
            border-radius: 6px;
            background-color: #F1F5F9;
            color: #334155;
            font-family: var(--font-mono);
            font-size: 11px;
            font-weight: 600;
            white-space: nowrap;
        }

        .bld-qty-input {
            width: 52px;
            height: 34px;
            text-align: center;
            border: 1px solid #DCE3EC;
            border-radius: 6px;
            font-family: var(--font-mono);
            font-size: 13px;
            font-weight: 600;
            color: #17243B;
            background-color: #FFFFFF;
            outline: none;
        }

        .bld-qty-input:focus {
            border-color: #2563EB;
        }

        .bld-trash-btn {
            width: 32px;
            height: 32px;
            border-radius: 6px;
            border: 1px solid transparent;
            background: transparent;
            color: #8292AA;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: background-color 0.15s ease, color 0.15s ease;
        }

        .bld-trash-btn:hover {
            background-color: #FEF2F2;
            color: #B91C1C;
        }

        .bld-card-footer {
            padding: 16px 20px;
            border-top: 1px solid #E5EAF1;
            display: flex;
            flex-direction: column;
            gap: 12px;
        }

        .bld-add-comp-btn {
            width: 100%;
            height: 42px;
            background-color: #FFFFFF;
            border: 1px solid #E5EAF1;
            border-radius: 8px;
            color: #2563EB;
            font-family: var(--font-sans);
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            transition: background-color 0.15s ease, border-color 0.15s ease;
        }

        .bld-add-comp-btn:hover {
            background-color: #F8FBFF;
            border-color: #BFDBFE;
        }

        .bld-stock-note {
            display: flex;
            align-items: center;
            gap: 7px;
            font-size: 11px;
            color: #6C788C;
        }

        /* Columna Derecha — Resumen */
        .bld-summary-header {
            padding: 18px 20px;
            border-bottom: 1px solid #E5EAF1;
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .bld-summary-icon {
            width: 36px;
            height: 36px;
            border-radius: 8px;
            background-color: #EDF3FF;
            color: #2563EB;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }

        .bld-summary-body {
            padding: 18px 20px;
            display: flex;
            flex-direction: column;
            gap: 16px;
        }

        .bld-client-select {
            width: 100%;
            border: 1px solid #E5EAF1;
            border-radius: 8px;
            padding: 12px;
            font-family: var(--font-sans);
            font-size: 13.5px;
            color: #17243B;
            background-color: #FFFFFF;
            outline: none;
        }

        .bld-client-select:focus {
            border-color: #2563EB;
        }

        .bld-divider {
            height: 1px;
            background-color: #E5EAF1;
        }

        .bld-fin-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            font-size: 13px;
            color: #475569;
        }

        .bld-total-box {
            background-color: #EDF3FF;
            border-radius: 8px;
            padding: 16px;
            display: flex;
            flex-direction: column;
            gap: 6px;
        }

        .bld-total-top {
            display: flex;
            align-items: baseline;
            justify-content: space-between;
            gap: 10px;
        }

        .bld-total-bs {
            font-size: 23px;
            font-weight: 700;
            color: #2563EB;
            line-height: 1.15;
        }

        .bld-total-usd-ref {
            text-align: right;
            font-size: 11px;
            font-weight: 600;
            color: #23734B;
        }

        /* Tarjeta Ensamblaje sincronizada */
        .bld-ens-card {
            border-radius: 8px;
            padding: 13px 15px;
            display: flex;
            align-items: center;
            gap: 12px;
            cursor: pointer;
            transition: background-color 0.15s ease, border-color 0.15s ease;
            user-select: none;
        }

        .bld-ens-card.active {
            background-color: #F0FDF4;
            border: 1px solid #BBF7D0;
        }

        .bld-ens-card.inactive {
            background-color: #F8FAFC;
            border: 1px solid #E5EAF1;
        }

        .bld-ens-check-circle {
            width: 22px;
            height: 22px;
            border-radius: 9999px;
            background-color: #16A34A;
            color: #FFFFFF;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 12px;
            font-weight: 700;
            flex-shrink: 0;
        }

        .bld-btn-confirm {
            width: 100%;
            height: 46px;
            border-radius: 8px;
            border: none;
            background-color: #2563EB;
            color: #FFFFFF;
            font-family: var(--font-sans);
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            transition: background-color 0.15s ease;
        }

        .bld-btn-confirm:hover:not(:disabled) {
            background-color: #1D4ED8;
        }

        .bld-btn-draft {
            width: 100%;
            height: 42px;
            border-radius: 8px;
            border: none;
            background-color: #E5E7EB;
            color: #374151;
            font-family: var(--font-sans);
            font-size: 13.5px;
            font-weight: 600;
            cursor: pointer;
            transition: background-color 0.15s ease;
        }

        .bld-btn-draft:hover {
            background-color: #D1D5DB;
        }

        .bld-next-step {
            padding: 14px 20px;
            border-top: 1px solid #E5EAF1;
            background-color: #FAFBFD;
            font-size: 12px;
            color: #6C788C;
            line-height: 1.45;
        }

        /* Modal Agregar Componente */
        .modal-add-comp {
            background-color: #FFFFFF;
            border: 1px solid #E6E9EE;
            border-radius: 16px;
            width: 100%;
            max-width: 600px;
            box-shadow: 0 24px 60px rgba(15, 23, 42, 0.22);
            overflow: hidden;
            display: flex;
            flex-direction: column;
            max-height: 86vh;
        }

        .modal-add-header {
            padding: 18px 22px;
            border-bottom: 1px solid #E6E9EE;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        .modal-add-search {
            padding: 14px 22px;
            border-bottom: 1px solid #EEF2F6;
        }

        .modal-add-list {
            overflow-y: auto;
            max-height: 380px;
            padding: 4px 22px;
        }

        .modal-add-row {
            padding: 13px 0;
            border-bottom: 1px solid #EEF2F6;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
        }

        .modal-add-row:last-child {
            border-bottom: none;
        }

        .modal-add-footer {
            padding: 14px 22px;
            border-top: 1px solid #E6E9EE;
            display: flex;
            justify-content: flex-end;
        }

        @media (max-width: 1024px) {
            .bld-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>

    <div class="bld-page">
        <!-- Cabecera + Stepper -->
        <div class="bld-header-row">
            <div>
                <h1 class="bld-title">Nueva Cotización / Armado de PC</h1>
                <div class="bld-code-row">
                    <span class="bld-code-text {{ $cotizacion ? 'code-mono' : '' }}">
                        {{ $cotizacion ? $cotizacion->codigo_cot : 'Nueva Proforma' }}
                    </span>
                    <span class="bld-draft-pill">Borrador</span>
                </div>
                <p id="subtituloModo" class="bld-subtitle">
                    {{ $modoInicialActual === 'Ensamblaje'
                        ? 'Configura el equipo completo, verifica compatibilidad técnica y envía la orden a Caja para el cobro.'
                        : 'Configura el equipo, valida stock y envía la orden a Caja para el cobro.' }}
                </p>
            </div>

            <div style="display: flex; flex-direction: column; align-items: flex-end; gap: 10px;">
                <div class="bld-stepper" aria-label="Progreso de cotización">
                    <div id="stepComponentes" class="bld-step">
                        <span id="stepCompCircle" class="bld-step-circle">1</span>
                        <span>Componentes</span>
                    </div>
                    <span class="bld-step-sep"></span>
                    <div id="stepCliente" class="bld-step">
                        <span id="stepCliCircle" class="bld-step-circle">2</span>
                        <span>Cliente</span>
                    </div>
                    <span class="bld-step-sep"></span>
                    <div id="stepConfirmacion" class="bld-step active">
                        <span class="bld-step-circle">3</span>
                        <span>Confirmación</span>
                    </div>
                </div>

                <div style="display: inline-flex; gap: 8px; flex-wrap: wrap;">
                    @if (! $cotizacion)
                        <button type="button" id="btnVaciarProformaDraft" class="btn btn-secondary btn-sm" style="display: none;" onclick="vaciarBorradorProforma()">
                            Vaciar borrador
                        </button>
                    @endif
                    <a href="{{ route('preventa.cotizaciones') }}" class="btn btn-secondary btn-sm">← Volver</a>
                </div>
            </div>
        </div>

        @if (! $tasaHoy)
            <div class="banner-warning">
                <strong>Aviso de tasa diaria:</strong> El Administrador aún no ha fijado la tasa USD de hoy. Puedes guardar borradores con la tasa vigente de referencia, pero <strong>Confirmar y Enviar a Caja</strong> requerirá que la tasa de hoy esté registrada.
            </div>
        @endif

        <form
            id="formCotizador"
            method="POST"
            action="{{ $cotizacion ? route('preventa.cotizaciones.update', $cotizacion->codigo_cot) : route('preventa.cotizaciones.store') }}"
            style="display: flex; flex-direction: column; gap: 18px;"
        >
            @csrf
            @if ($cotizacion)
                @method('PUT')
            @endif
            <input type="hidden" id="inputAccion" name="accion" value="borrador" />
            <input type="hidden" id="selTipoOrden" name="tipo_orden" value="{{ $modoInicialActual }}" />

            <!-- Selector Tipo de Cotización -->
            <div class="bld-mode-bar">
                <div class="bld-mode-left">
                    <span class="bld-mode-label">Tipo de Cotización:</span>

                    <button
                        type="button"
                        id="btnModoIndividual"
                        class="bld-radio-btn {{ $modoInicialActual !== 'Ensamblaje' ? 'active' : '' }}"
                        onclick="seleccionarTipoOrden('Venta Directa')"
                    >
                        <span class="bld-radio-dot">✓</span>
                        <span>Componentes Individuales</span>
                    </button>

                    <button
                        type="button"
                        id="btnModoEnsamblaje"
                        class="bld-radio-btn {{ $modoInicialActual === 'Ensamblaje' ? 'active' : '' }}"
                        onclick="seleccionarTipoOrden('Ensamblaje')"
                    >
                        <span class="bld-radio-dot">✓</span>
                        <span>PC completa con ensamblaje</span>
                    </button>
                </div>

                <span style="font-size: 12px; color: #6C788C;">
                    TC USD: <strong class="code-mono" style="color: #17243B;">Bs. {{ number_format($tasaUsd, 2, ',', '.') }}</strong> ·
                    Reserva: <strong class="code-mono" style="color: #17243B;">{{ $tasaVigente?->plazo_reserva_minutos ?? 120 }} min</strong>
                </span>
            </div>

            <!-- Grid Principal 2 Columnas -->
            <div class="bld-grid">
                <!-- Columna Izquierda -->
                <div class="bld-col-left">
                    <!-- Banner dinámico de Compatibilidad y Completitud -->
                    <div id="contenedorBannerValidacion" style="display: none;"></div>

                    <!-- Tarjeta de Componentes -->
                    <section class="bld-card">
                        <div class="bld-card-header">
                            <div>
                                <h2 id="tituloTarjetaComponentes" class="bld-card-title">Componentes agregados</h2>
                                <p id="subtituloTarjetaComponentes" class="bld-card-sub">0 productos seleccionados</p>
                            </div>
                            <span id="badgeCantidadItems" class="bld-count-badge">0</span>
                        </div>

                        <div class="table-responsive">
                            <table class="bld-table">
                                <thead>
                                    <tr>
                                        <th>Categoría</th>
                                        <th>Producto</th>
                                        <th style="text-align: center; width: 84px;">Cant.</th>
                                        <th style="text-align: right;">Precio</th>
                                        <th style="width: 48px;"></th>
                                    </tr>
                                </thead>
                                <tbody id="tbodyCarrito">
                                    <!-- Renderizado por JS -->
                                </tbody>
                            </table>
                        </div>

                        <div class="bld-card-footer">
                            <button type="button" class="bld-add-comp-btn" onclick="abrirModalAgregarComponente()">
                                + Agregar componente opcional
                            </button>

                            <div class="bld-stock-note">
                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="#6C788C" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path>
                                    <path d="M9 12l2 2 4-4"></path>
                                </svg>
                                <span id="notaReservaPie">Disponibilidad verificada. Las 0 piezas se reservarán temporalmente al confirmar la orden.</span>
                            </div>
                        </div>
                    </section>
                </div>

                <!-- Columna Derecha: Resumen de cotización -->
                <aside class="bld-card">
                    <div class="bld-summary-header">
                        <div class="bld-summary-icon" aria-hidden="true">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                                <polyline points="14 2 14 8 20 8"></polyline>
                                <line x1="16" y1="13" x2="8" y2="13"></line>
                                <line x1="16" y1="17" x2="8" y2="17"></line>
                            </svg>
                        </div>
                        <div>
                            <h2 class="bld-card-title" style="font-size: 17px;">Resumen de cotización</h2>
                            <p id="subtituloResumen" class="bld-card-sub">Revisa y confirma tu orden</p>
                        </div>
                    </div>

                    <div class="bld-summary-body">
                        <!-- Selector Cliente -->
                        <div style="display: flex; flex-direction: column; gap: 8px;">
                            <div style="display: flex; align-items: center; justify-content: space-between;">
                                <label for="selCliente" style="font-size: 13px; font-weight: 600; color: #17243B;">Seleccionar Cliente:</label>
                                <button
                                    type="button"
                                    onclick="abrirModalClienteRapido()"
                                    style="background: transparent; border: none; color: #2563EB; font-size: 12.5px; font-weight: 600; cursor: pointer; padding: 0;"
                                >
                                    + Nuevo
                                </button>
                            </div>
                            <select id="selCliente" name="id_cliente" class="bld-client-select" onchange="limpiarErrorCliente(); actualizarStepper()" required>
                                <option value="">Selecciona un cliente registrado...</option>
                                @foreach ($clientes as $cli)
                                    <option
                                        value="{{ $cli->id_cliente }}"
                                        @selected((string) old('id_cliente', $cotizacion?->id_cliente) === (string) $cli->id_cliente)
                                    >
                                        {{ $cli->nombre_razon_social }} - CI: {{ $cli->ci_nit }}
                                    </option>
                                @endforeach
                            </select>
                            <p id="errorClienteSelect" style="display: none; margin: 2px 0 0 0; font-size: 12px; font-weight: 500; color: #DC2626;"></p>
                        </div>

                        <div id="avisoCarritoBuilder" style="display: none; padding: 10px 12px; border-radius: 9px; background: #FEF2F2; border: 1px solid #FECACA; color: #B91C1C; font-size: 12px; font-weight: 600; line-height: 1.4;"></div>

                        <div class="bld-divider"></div>

                        <!-- Desglose financiero -->
                        <div style="display: flex; flex-direction: column; gap: 10px;">
                            <div class="bld-fin-row">
                                <span id="lblSubtotalPiezas">Subtotal (0 piezas)</span>
                                <strong id="lblSubtotalBs" style="color: #17243B;">Bs. 0,00</strong>
                            </div>

                            @php
                                $tasaParaDescuento = $cotizacion && (float) $cotizacion->tasa_usd_ref > 0
                                    ? (float) $cotizacion->tasa_usd_ref
                                    : (float) $tasaUsd;
                                $descuentoBsInicial = $cotizacion
                                    ? number_format(round((float) $cotizacion->descuento_usd * $tasaParaDescuento, 2), 2, '.', '')
                                    : '0.00';
                            @endphp
                            <div class="bld-fin-row">
                                <label for="inputDescuentoBs">Descuento (Bs.)</label>
                                <input
                                    id="inputDescuentoBs"
                                    type="number"
                                    name="descuento_bs"
                                    step="0.01"
                                    min="0"
                                    value="{{ old('descuento_bs', $descuentoBsInicial) }}"
                                    class="input-control code-mono"
                                    style="width: 118px; height: 34px; text-align: right; padding: 0 10px;"
                                    oninput="recalcularTotalesCarrito()"
                                />
                            </div>
                            <p id="errorDescuentoBs" style="display: none; margin: -4px 0 0 0; font-size: 11.5px; font-weight: 500; color: #DC2626; text-align: right;"></p>
                        </div>

                        <!-- Caja destacada Total Final -->
                        <div class="bld-total-box">
                            <div class="bld-total-top">
                                <span style="font-size: 14px; font-weight: 600; color: #17243B;">Total Final</span>
                                <span id="lblTotalBs" class="bld-total-bs">Bs. 0,00</span>
                            </div>
                            <div id="lblEquivalenteUsd" class="bld-total-usd-ref">
                                Equivalente: $us 0,00 (TC: {{ number_format($tasaUsd, 2, ',', '.') }})
                            </div>
                        </div>

                        <!-- Tarjeta de Ensamblaje sincronizada -->
                        <div
                            id="cardEnsamblajeSync"
                            class="bld-ens-card {{ $modoInicialActual === 'Ensamblaje' ? 'active' : 'inactive' }}"
                            onclick="alternarModoDesdeTarjeta()"
                            role="button"
                            tabindex="0"
                        >
                            <div id="ensCardIconActive" class="bld-ens-check-circle" style="{{ $modoInicialActual === 'Ensamblaje' ? '' : 'display: none;' }}">✓</div>
                            <input
                                type="checkbox"
                                id="chkEnsamblajeVisual"
                                style="width: 18px; height: 18px; accent-color: #2563EB; pointer-events: none; {{ $modoInicialActual === 'Ensamblaje' ? 'display: none;' : '' }}"
                                @checked($modoInicialActual === 'Ensamblaje')
                            />
                            <div>
                                <div id="ensCardTitle" style="font-size: 12px; font-weight: 600; color: {{ $modoInicialActual === 'Ensamblaje' ? '#166534' : '#334155' }};">
                                    Requiere Ensamblaje en Taller
                                </div>
                                <div id="ensCardSub" style="font-size: 10.5px; color: {{ $modoInicialActual === 'Ensamblaje' ? '#15803D' : '#6C788C' }}; margin-top: 2px;">
                                    Incluirá registro obligatorio de S/N y fotos.
                                </div>
                            </div>
                        </div>

                        <!-- Botones principales -->
                        <div style="display: flex; flex-direction: column; gap: 10px;">
                            <button
                                id="btnConfirmarCaja"
                                type="button"
                                class="bld-btn-confirm"
                                onclick="enviarFormulario('confirmar')"
                            >
                                Confirmar y Enviar a Caja
                            </button>
                            <p id="leyendaReservaBtn" style="text-align: center; font-size: 11px; color: #6C788C; margin-top: -4px;">
                                Al confirmar, las 0 piezas quedarán reservadas temporalmente
                            </p>

                            <button
                                type="button"
                                class="bld-btn-draft"
                                onclick="enviarFormulario('borrador')"
                            >
                                Guardar como Borrador
                            </button>
                        </div>
                    </div>

                    <div id="pieSiguientePaso" class="bld-next-step">
                        <!-- Renderizado dinámicamente por JS -->
                    </div>
                </aside>
            </div>
        </form>
    </div>

    <!-- MODAL AGREGAR COMPONENTE -->
    <div id="modalAgregarComponente" class="modal-backdrop" onclick="if (event.target === this) cerrarModalAgregarComponente()">
        <div class="modal-add-comp">
            <div class="modal-add-header">
                <h2 class="modal-title" style="font-size: 18px;">Agregar Componente</h2>
                <button type="button" class="modal-close" onclick="cerrarModalAgregarComponente()" aria-label="Cerrar">×</button>
            </div>

            <div class="modal-add-search">
                <input
                    id="inputBuscarComponenteModal"
                    type="text"
                    class="input-control"
                    placeholder="Buscar por nombre, marca, categoría o código SKU..."
                    oninput="renderizarListaModalComponentes()"
                    onkeydown="if (event.key === 'Enter') { event.preventDefault(); renderizarListaModalComponentes(); }"
                    autocomplete="off"
                />
                <div id="contadorComponentesModal" style="font-size: 11.5px; color: #6C788C; margin-top: 6px;"></div>
            </div>

            <div id="listaComponentesModal" class="modal-add-list">
                <!-- Renderizado por JS -->
            </div>

            <div class="modal-add-footer">
                <button
                    type="button"
                    class="btn"
                    style="background-color: #F1F3F5; color: #17243B; border: none;"
                    onclick="cerrarModalAgregarComponente()"
                >
                    Cerrar
                </button>
            </div>
        </div>
    </div>

    <!-- MODAL CREAR CLIENTE INLINE (AJAX) -->
    <div id="modalClienteRapido" class="modal-backdrop" onclick="if (event.target === this) cerrarModalClienteRapido()">
        <div class="modal-card">
            <div class="modal-header">
                <div>
                    <h2 class="modal-title">Registrar Nuevo Cliente</h2>
                    <p class="cell-sub">Se guardará y quedará seleccionado automáticamente en esta cotización.</p>
                </div>
                <button type="button" class="modal-close" onclick="cerrarModalClienteRapido()">×</button>
            </div>

            <div id="errorClienteRapido" class="banner-danger" style="display: none; margin-bottom: 12px;"></div>

            <div style="display: flex; flex-direction: column; gap: 14px;">
                <div class="form-group">
                    <label class="form-label">Nombre o Razón Social *</label>
                    <input id="cr_nombre" type="text" class="input-control" placeholder="Ej. Carlos Mendoza" />
                </div>
                <div class="form-grid-2">
                    <div class="form-group">
                        <label class="form-label">CI / NIT *</label>
                        <input id="cr_ci_nit" type="text" class="input-control code-mono" placeholder="Ej. 8899112 SC" autocomplete="off" />
                        <div id="cr_ci_dup_alert" class="ci-dup-alert" role="alert"></div>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Teléfono / WhatsApp *</label>
                        <input id="cr_telefono" type="text" class="input-control" placeholder="Ej. 77001122" />
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label">Correo electrónico (Opcional)</label>
                    <input id="cr_correo" type="email" class="input-control" placeholder="cliente@correo.com" />
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" onclick="cerrarModalClienteRapido()">Cancelar</button>
                    <button id="btnGuardarClienteRapido" type="button" class="btn btn-primary" onclick="guardarClienteRapido()">Guardar y Seleccionar</button>
                </div>
            </div>
        </div>
    </div>

    <!-- MODAL CONFIRMAR VACIAR PROFORMA -->
    <div id="modalConfirmarVaciarProforma" class="modal-backdrop" onclick="if (event.target === this) cerrarModalVaciarProforma()" role="dialog" aria-modal="true" aria-labelledby="tituloVaciarProforma">
        <div style="background: #FFFFFF; border: 1px solid #E2E8F0; border-radius: 16px; width: 100%; max-width: 440px; padding: 24px; box-shadow: 0 20px 50px rgba(15, 23, 42, 0.2); display: flex; flex-direction: column; gap: 16px;">
            <div style="display: flex; align-items: flex-start; justify-content: space-between; gap: 12px;">
                <div style="display: flex; align-items: flex-start; gap: 12px;">
                    <span style="width: 40px; height: 40px; border-radius: 11px; background: #FEF2F2; border: 1px solid #FECACA; color: #DC2626; display: inline-flex; align-items: center; justify-content: center; flex-shrink: 0; font-size: 18px; font-weight: 700;">
                        !
                    </span>
                    <div>
                        <h2 id="tituloVaciarProforma" style="margin: 0; font-size: 16.5px; font-weight: 700; color: #0F172A;">¿Vaciar productos de la proforma?</h2>
                        <p style="margin: 4px 0 0 0; font-size: 12.5px; color: #64748B; line-height: 1.45;">
                            Se quitarán todos los productos cargados y se limpiará el borrador guardado en este equipo.
                        </p>
                    </div>
                </div>
                <button type="button" class="modal-close" onclick="cerrarModalVaciarProforma()" aria-label="Cerrar">×</button>
            </div>
            <div style="display: flex; justify-content: flex-end; gap: 10px; border-top: 1px solid #EEF2F6; padding-top: 14px;">
                <button type="button" class="btn btn-secondary" onclick="cerrarModalVaciarProforma()">Cancelar</button>
                <button type="button" onclick="confirmarVaciarProforma()" style="height: 38px; padding: 0 16px; border-radius: 8px; border: none; background: #DC2626; color: #FFFFFF; font-family: inherit; font-size: 13px; font-weight: 600; cursor: pointer;">
                    Vaciar Proforma
                </button>
            </div>
        </div>
    </div>

    <!-- MODAL INCOMPATIBILIDAD DE HARDWARE DETECTADA -->
    <div id="modalIncompatibilidadHardware" class="modal-backdrop" onclick="if (event.target === this) cerrarModalIncompatibilidad()">
        <div style="background: #FFFFFF; border: 1px solid #E5E7EB; border-radius: 16px; width: 100%; max-width: 560px; padding: 28px; box-shadow: 0 12px 32px rgba(17, 24, 39, 0.12); display: flex; flex-direction: column; gap: 18px;">
            <div style="display: flex; align-items: flex-start; justify-content: space-between; gap: 12px;">
                <div style="display: flex; align-items: flex-start; gap: 12px;">
                    <div style="width: 40px; height: 40px; border-radius: 9999px; background: #FEE2E2; color: #DC2626; font-size: 20px; font-weight: 700; display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                        !
                    </div>
                    <div>
                        <h2 style="font-size: 17px; font-weight: 700; color: #111827; line-height: 1.25;">Incompatibilidad de Hardware Detectada</h2>
                        <p style="font-size: 12px; color: #6B7280; margin-top: 2px;">
                            Validación automática de armado · {{ $cotizacion ? $cotizacion->codigo_cot : 'Nueva Proforma' }}
                        </p>
                    </div>
                </div>
                <button
                    type="button"
                    onclick="cerrarModalIncompatibilidad()"
                    aria-label="Cerrar"
                    style="width: 28px; height: 28px; border-radius: 8px; border: none; background: #F3F4F6; color: #4B5563; font-size: 18px; line-height: 1; display: inline-flex; align-items: center; justify-content: center; cursor: pointer; flex-shrink: 0;"
                >
                    ×
                </button>
            </div>

            <div id="incAlertBox" style="background: #FEF2F2; border: 1px solid #FECACA; border-radius: 10px; padding: 15px 17px; display: flex; flex-direction: column; gap: 6px;"></div>

            <div style="display: flex; flex-direction: column; gap: 10px;">
                <div style="font-size: 12px; font-weight: 600; color: #374151;">
                    Alternativa compatible disponible en stock:
                </div>
                <div id="incAlternativasBox" style="display: flex; flex-direction: column; gap: 10px;"></div>
            </div>

            <div style="display: flex; justify-content: flex-end;">
                <button
                    type="button"
                    onclick="cancelarSeleccionIncompatible()"
                    style="background: #F3F4F6; color: #374151; border: none; border-radius: 8px; height: 40px; padding: 0 18px; font-family: var(--font-sans); font-size: 13px; font-weight: 600; cursor: pointer;"
                >
                    Cancelar selección
                </button>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
<script>
    const catalogo = {!! json_encode($catalogoJs, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!};
    const tasaUsdActual = {{ $tasaUsd }};
    const tieneTasaHoy = {{ $tasaHoy ? 'true' : 'false' }};
    const csrfToken = document.querySelector('meta[name="csrf-token"]').content;
    const urlValidarCompat = "{{ route('preventa.cotizaciones.validar-compatibilidad') }}";
    const urlClienteRapido = "{{ route('preventa.clientes.rapido') }}";
    const urlVerificarCi = "{{ route('preventa.clientes.verificar-ci') }}";
    let crCiTimer = null;
    let crCiAbort = null;
    let crCiDuplicado = false;

    const mapaCatalogo = {};
    catalogo.forEach(p => { mapaCatalogo[p.sku] = p; });

    const PROFORMA_DRAFT_KEY = 'infometa_proforma_draft';
    const esNuevaCotizacion = {{ $cotizacion ? 'false' : 'true' }};

    // Estado del carrito: [{ sku, cantidad }]
    let carrito = {!! json_encode($itemsIniciales, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!};

    let estadoCompatibilidad = {
        compatible: true,
        alertas: [],
        checklist: {
            CPU: { codigo: 'CPU', nombre: 'Procesador (CPU)', presente: false },
            MBD: { codigo: 'MBD', nombre: 'Placa Madre (MBD)', presente: false },
            RAM: { codigo: 'RAM', nombre: 'Memoria RAM (RAM)', presente: false },
            SSD: { codigo: 'SSD', nombre: 'Almacenamiento (SSD)', presente: false },
            PSU: { codigo: 'PSU', nombre: 'Fuente de Poder (PSU)', presente: false },
            CAS: { codigo: 'CAS', nombre: 'Gabinete / Case (CAS)', presente: false },
        },
        faltantes: ['CPU', 'MBD', 'RAM', 'SSD', 'PSU', 'CAS'],
        ensamblaje_completo: false,
    };

    function fmtNumBo(num) {
        return (Number(num) || 0).toLocaleString('es-BO', {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2,
        });
    }

    function escaparHtml(str) {
        return String(str ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    function cargarBorradorDesdeLocalStorage() {
        if (!esNuevaCotizacion) return;
        try {
            const raw = localStorage.getItem(PROFORMA_DRAFT_KEY);
            if (!raw) return;
            const draft = JSON.parse(raw);
            if (!Array.isArray(draft) || draft.length === 0) return;

            draft.forEach(item => {
                if (!item || !item.sku) return;
                const prod = mapaCatalogo[item.sku];
                if (!prod || prod.stock_disponible <= 0) return;

                const cantSolicitada = Math.max(1, parseInt(item.cantidad, 10) || 1);
                const existente = carrito.find(c => c.sku === item.sku);
                if (existente) {
                    existente.cantidad = Math.min(prod.stock_disponible, existente.cantidad + cantSolicitada);
                } else {
                    carrito.push({
                        sku: item.sku,
                        cantidad: Math.min(prod.stock_disponible, cantSolicitada),
                    });
                }
            });
        } catch (e) {}
        actualizarBotonVaciarDraft();
    }

    function actualizarBotonVaciarDraft() {
        const btn = document.getElementById('btnVaciarProformaDraft');
        if (!btn || !esNuevaCotizacion) return;
        let tieneDraft = false;
        try {
            const raw = localStorage.getItem(PROFORMA_DRAFT_KEY);
            const parsed = raw ? JSON.parse(raw) : [];
            tieneDraft = Array.isArray(parsed) && parsed.length > 0;
        } catch (e) {
            tieneDraft = false;
        }
        btn.style.display = (tieneDraft || carrito.length > 0) ? 'inline-flex' : 'none';
    }

    function vaciarBorradorProforma() {
        document.getElementById('modalConfirmarVaciarProforma')?.classList.add('open');
    }

    function cerrarModalVaciarProforma() {
        document.getElementById('modalConfirmarVaciarProforma')?.classList.remove('open');
    }

    function confirmarVaciarProforma() {
        carrito = [];
        try {
            localStorage.removeItem(PROFORMA_DRAFT_KEY);
        } catch (e) {}
        limpiarAvisoCarrito();
        renderizarCarrito();
        ejecutarValidacionCompatibilidad();
        actualizarBotonVaciarDraft();
        cerrarModalVaciarProforma();
    }

    function mostrarAvisoCarrito(mensaje) {
        const box = document.getElementById('avisoCarritoBuilder');
        if (!box) return;
        box.textContent = mensaje;
        box.style.display = 'block';
        box.scrollIntoView({ behavior: 'smooth', block: 'center' });
    }

    function limpiarAvisoCarrito() {
        const box = document.getElementById('avisoCarritoBuilder');
        if (!box) return;
        box.textContent = '';
        box.style.display = 'none';
    }

    function mostrarErrorCliente(mensaje) {
        const sel = document.getElementById('selCliente');
        const err = document.getElementById('errorClienteSelect');
        if (sel) {
            sel.style.borderColor = '#EF4444';
            sel.style.boxShadow = '0 0 0 2px rgba(239, 68, 68, 0.25)';
            sel.scrollIntoView({ behavior: 'smooth', block: 'center' });
            sel.focus();
        }
        if (err) {
            err.textContent = mensaje;
            err.style.display = 'block';
        }
    }

    function limpiarErrorCliente() {
        const sel = document.getElementById('selCliente');
        const err = document.getElementById('errorClienteSelect');
        if (sel) {
            sel.style.borderColor = '';
            sel.style.boxShadow = '';
        }
        if (err) {
            err.textContent = '';
            err.style.display = 'none';
        }
    }

    function obtenerTipoOrden() {
        return document.getElementById('selTipoOrden').value || 'Venta Directa';
    }

    function seleccionarTipoOrden(modo) {
        document.getElementById('selTipoOrden').value = modo;
        actualizarInterfazCotizador();
    }

    function alternarModoDesdeTarjeta() {
        const actual = obtenerTipoOrden();
        seleccionarTipoOrden(actual === 'Ensamblaje' ? 'Venta Directa' : 'Ensamblaje');
    }

    function actualizarStepper() {
        const tieneItems = carrito.length >= 1;
        const tieneCliente = Boolean(document.getElementById('selCliente')?.value);

        const stepComp = document.getElementById('stepComponentes');
        const circleComp = document.getElementById('stepCompCircle');
        if (stepComp && circleComp) {
            stepComp.classList.toggle('done', tieneItems);
            circleComp.textContent = tieneItems ? '✓' : '1';
        }

        const stepCli = document.getElementById('stepCliente');
        const circleCli = document.getElementById('stepCliCircle');
        if (stepCli && circleCli) {
            stepCli.classList.toggle('done', tieneCliente);
            circleCli.textContent = tieneCliente ? '✓' : '2';
        }
    }

    function abrirModalAgregarComponente() {
        const input = document.getElementById('inputBuscarComponenteModal');
        if (input) input.value = '';
        renderizarListaModalComponentes();
        document.getElementById('modalAgregarComponente').classList.add('open');
        setTimeout(() => input && input.focus(), 60);
    }

    function cerrarModalAgregarComponente() {
        document.getElementById('modalAgregarComponente').classList.remove('open');
    }

    function normalizarTextoBusqueda(str) {
        return String(str ?? '')
            .toLowerCase()
            .normalize('NFD')
            .replace(/[\u0300-\u036f]/g, '');
    }

    function renderizarListaModalComponentes() {
        const qRaw = (document.getElementById('inputBuscarComponenteModal')?.value || '').trim();
        const q = normalizarTextoBusqueda(qRaw);
        const cont = document.getElementById('listaComponentesModal');
        const contador = document.getElementById('contadorComponentesModal');
        if (!cont) return;

        const coincidencias = catalogo.filter(p => {
            if (!q) return true;
            return (
                normalizarTextoBusqueda(p.sku).includes(q) ||
                normalizarTextoBusqueda(p.nombre).includes(q) ||
                normalizarTextoBusqueda(p.marca).includes(q) ||
                normalizarTextoBusqueda(p.especificaciones).includes(q) ||
                normalizarTextoBusqueda(p.categoria_nombre).includes(q) ||
                normalizarTextoBusqueda(p.prefijo_cat).includes(q)
            );
        });
        const filtrados = coincidencias.slice(0, 30);

        if (contador) {
            contador.textContent = coincidencias.length === 1
                ? '1 producto coincide'
                : `${coincidencias.length} productos coinciden${coincidencias.length > 30 ? ' (mostrando 30)' : ''}`;
        }

        if (filtrados.length === 0) {
            cont.innerHTML = `<div style="padding: 24px 0; text-align: center; font-size: 13px; color: #7B8493;">No se encontraron productos para "${escaparHtml(qRaw)}".</div>`;
            return;
        }

        cont.innerHTML = filtrados.map(p => {
            const agotado = p.stock_disponible <= 0;
            const precioBs = p.precio_usd * tasaUsdActual;
            const skuEsc = escaparHtml(p.sku);
            return `
                <div class="modal-add-row">
                    <div style="min-width: 0; flex: 1;">
                        <div style="font-size: 13px; font-weight: 600; color: #17243B; line-height: 1.35;">
                            <span class="code-mono" style="font-size: 12px; color: #2563EB;">${skuEsc}</span>
                            - ${escaparHtml(p.nombre)} - <strong>Bs. ${fmtNumBo(precioBs)}</strong>
                        </div>
                        <div style="font-size: 12px; color: #7B8493; margin-top: 3px;">
                            Unidades Disponibles: <strong style="color: ${agotado ? '#B91C1C' : '#166534'};">${p.stock_disponible}</strong>
                            · ${escaparHtml(p.prefijo_cat)} · ${escaparHtml(p.marca)}
                        </div>
                    </div>
                    <button
                        type="button"
                        class="btn btn-sm"
                        style="background-color: ${agotado ? '#CBD5E1' : '#2563EB'}; color: #FFFFFF; border: none; height: 34px; padding: 0 14px; flex-shrink: 0; ${agotado ? 'cursor: not-allowed;' : ''}"
                        data-sku="${skuEsc}"
                        onclick="agregarDesdeModal(this.dataset.sku)"
                        ${agotado ? 'disabled' : ''}
                    >
                        Agregar
                    </button>
                </div>
            `;
        }).join('');
    }

    let ultimoSkuAgregado = null;
    let abrirModalSiConflicto = false;

    function agregarDesdeModal(sku) {
        ultimoSkuAgregado = sku;
        abrirModalSiConflicto = true;
        agregarAlCarrito(sku);
        cerrarModalAgregarComponente();
    }

    function tituloConflictoHardware(tipo) {
        if (tipo === 'memoria') return 'Generación de memoria RAM incompatible';
        if (tipo === 'socket') return 'Socket de procesador incompatible';
        return 'Incompatibilidad de hardware detectada';
    }

    function abrirModalIncompatibilidad() {
        const alertas = estadoCompatibilidad.alertas || [];
        if (alertas.length === 0) return;

        const alertBox = document.getElementById('incAlertBox');
        const altBox = document.getElementById('incAlternativasBox');

        alertBox.innerHTML = alertas.map(al => `
            <div>
                <div style="font-size: 13px; font-weight: 600; color: #991B1B;">
                    ${escaparHtml(tituloConflictoHardware(al.tipo))}
                </div>
                <div style="font-size: 12px; color: #7F1D1D; margin-top: 3px; line-height: 1.45;">
                    ${escaparHtml(al.mensaje)}
                </div>
            </div>
        `).join('<div style="height: 1px; background: #FECACA; margin: 4px 0;"></div>');

        const sugerenciasUnicas = [];
        const skusVistos = new Set();
        alertas.forEach(al => {
            if (al.sugerencia && al.sugerencia.sku && !skusVistos.has(al.sugerencia.sku)) {
                skusVistos.add(al.sugerencia.sku);
                sugerenciasUnicas.push(al.sugerencia);
            }
        });

        if (sugerenciasUnicas.length === 0) {
            altBox.innerHTML = `
                <div style="background: #F9FAFB; border: 1px solid #E5E7EB; border-radius: 10px; padding: 14px 16px; font-size: 12.5px; color: #6B7280;">
                    No hay alternativas compatibles con stock disponible en este momento para reemplazar el componente en conflicto.
                </div>
            `;
        } else {
            altBox.innerHTML = sugerenciasUnicas.map(sug => {
                const prodCat = mapaCatalogo[sug.sku];
                const specs = prodCat?.especificaciones ? `${escaparHtml(prodCat.especificaciones)} · ` : '';
                const precioBs = prodCat
                    ? (prodCat.precio_usd * tasaUsdActual)
                    : (sug.moneda_venta === 'BOB' ? parseFloat(sug.precio_venta || 0) : parseFloat(sug.precio_venta || 0) * tasaUsdActual);
                const stock = prodCat ? prodCat.stock_disponible : (sug.stock_disponible || 0);
                const skuEsc = escaparHtml(sug.sku);

                return `
                    <div style="background: #F9FAFB; border: 1px solid #E5E7EB; border-radius: 10px; padding: 15px 17px; display: flex; align-items: center; justify-content: space-between; gap: 14px; flex-wrap: wrap;">
                        <div style="min-width: 0; flex: 1;">
                            <div style="font-size: 13px; font-weight: 600; color: #111827; line-height: 1.35;">${escaparHtml(sug.nombre)}</div>
                            <div style="font-size: 11px; color: #6B7280; margin-top: 2px;">
                                ${specs}<span class="code-mono" style="font-size: 10.5px;">${skuEsc}</span>
                            </div>
                            <div style="display: flex; align-items: center; gap: 8px; margin-top: 8px; flex-wrap: wrap;">
                                <span style="font-size: 13px; font-weight: 700; color: #111827;">Bs. ${fmtNumBo(precioBs)}</span>
                                <span style="padding: 3px 9px; border-radius: 9999px; background: #ECFDF3; color: #167647; font-size: 11px; font-weight: 600;">
                                    ${stock} disponibles
                                </span>
                            </div>
                        </div>

                        <button
                            type="button"
                            data-sku="${skuEsc}"
                            onclick="usarAlternativaCompatible(this.dataset.sku)"
                            style="background: #2563EB; color: #FFFFFF; border: none; border-radius: 7px; height: 34px; padding: 0 14px; font-family: var(--font-sans); font-size: 12px; font-weight: 600; cursor: pointer; flex-shrink: 0;"
                        >
                            Usar compatible
                        </button>
                    </div>
                `;
            }).join('');
        }

        document.getElementById('modalIncompatibilidadHardware').classList.add('open');
    }

    function cerrarModalIncompatibilidad() {
        document.getElementById('modalIncompatibilidadHardware').classList.remove('open');
    }

    function usarAlternativaCompatible(skuSugerido) {
        cerrarModalIncompatibilidad();
        ultimoSkuAgregado = null;
        reemplazarPorSugerencia(skuSugerido);
    }

    function cancelarSeleccionIncompatible() {
        cerrarModalIncompatibilidad();
        if (ultimoSkuAgregado) {
            const idx = carrito.findIndex(item => item.sku === ultimoSkuAgregado);
            if (idx !== -1) {
                if (carrito[idx].cantidad > 1) {
                    carrito[idx].cantidad -= 1;
                } else {
                    carrito.splice(idx, 1);
                }
            }
            ultimoSkuAgregado = null;
            renderizarCarrito();
            ejecutarValidacionCompatibilidad();
            actualizarBotonVaciarDraft();
        }
    }

    function agregarAlCarrito(sku) {
        const prod = mapaCatalogo[sku];
        if (!prod || prod.stock_disponible <= 0) return;

        const existente = carrito.find(item => item.sku === sku);
        if (existente) {
            if (existente.cantidad < prod.stock_disponible) {
                existente.cantidad += 1;
                limpiarAvisoCarrito();
            } else {
                mostrarAvisoCarrito(`Solo existen ${prod.stock_disponible} unidades disponibles de ${prod.nombre}.`);
            }
        } else {
            carrito.push({ sku, cantidad: 1 });
            limpiarAvisoCarrito();
        }

        renderizarCarrito();
        ejecutarValidacionCompatibilidad();
        actualizarBotonVaciarDraft();
    }

    function reemplazarPorSugerencia(skuSugerido) {
        const prodSugerido = mapaCatalogo[skuSugerido];
        if (!prodSugerido) return;

        carrito = carrito.filter(item => {
            const p = mapaCatalogo[item.sku];
            return p && p.prefijo_cat !== prodSugerido.prefijo_cat;
        });
        carrito.push({ sku: skuSugerido, cantidad: 1 });
        renderizarCarrito();
        ejecutarValidacionCompatibilidad();
    }

    function cambiarCantidad(idx, valor) {
        const item = carrito[idx];
        if (!item) return;
        const prod = mapaCatalogo[item.sku];
        let cant = parseInt(valor, 10) || 1;
        if (cant < 1) cant = 1;
        if (prod && cant > prod.stock_disponible) {
            cant = prod.stock_disponible;
            mostrarAvisoCarrito(`Máximo disponible para ${prod.nombre}: ${prod.stock_disponible} unidades.`);
        } else {
            limpiarAvisoCarrito();
        }
        item.cantidad = cant;
        renderizarCarrito();
    }

    function quitarDelCarrito(idx) {
        carrito.splice(idx, 1);
        renderizarCarrito();
        ejecutarValidacionCompatibilidad();
        actualizarBotonVaciarDraft();
    }

    function renderizarCarrito() {
        const tbody = document.getElementById('tbodyCarrito');
        const totalPiezas = carrito.reduce((acc, it) => acc + (parseInt(it.cantidad, 10) || 0), 0);
        const esEns = obtenerTipoOrden() === 'Ensamblaje';

        document.getElementById('badgeCantidadItems').textContent = carrito.length;
        document.getElementById('subtituloTarjetaComponentes').textContent = esEns
            ? `${carrito.length} ${carrito.length === 1 ? 'producto incluido' : 'productos incluidos'} en el ensamblaje`
            : `${carrito.length} ${carrito.length === 1 ? 'producto seleccionado' : 'productos seleccionados'}`;

        document.getElementById('notaReservaPie').textContent =
            `Disponibilidad verificada. Las ${totalPiezas} ${totalPiezas === 1 ? 'pieza se reservará' : 'piezas se reservarán'} temporalmente al confirmar la orden.`;
        document.getElementById('leyendaReservaBtn').textContent =
            `Al confirmar, las ${totalPiezas} ${totalPiezas === 1 ? 'pieza quedará reservada' : 'piezas quedarán reservadas'} temporalmente`;
        document.getElementById('lblSubtotalPiezas').textContent =
            `Subtotal (${totalPiezas} ${totalPiezas === 1 ? 'pieza' : 'piezas'})`;

        if (carrito.length === 0) {
            tbody.innerHTML = `
                <tr>
                    <td colspan="5" style="text-align: center; padding: 34px 18px; color: #6C788C; font-size: 13px;">
                        Aún no has añadido componentes. Haz clic en <strong>+ Agregar componente opcional</strong> para armar la proforma.
                    </td>
                </tr>
            `;
            recalcularTotalesCarrito();
            actualizarStepper();
            actualizarBotonConfirmar();
            return;
        }

        tbody.innerHTML = carrito.map((item, idx) => {
            const p = mapaCatalogo[item.sku];
            if (!p) return '';
            const subBs = p.precio_usd * tasaUsdActual * item.cantidad;
            return `
                <tr>
                    <td>
                        <span class="bld-cat-badge">${escaparHtml(p.prefijo_cat)}</span>
                        <input type="hidden" name="items[${idx}][sku]" value="${escaparHtml(p.sku)}" />
                    </td>
                    <td>
                        <div style="font-size: 13px; font-weight: 600; color: #17243B; line-height: 1.35;">${escaparHtml(p.nombre)}</div>
                        <div style="font-size: 11px; color: #8292AA; margin-top: 2px;">
                            ${p.especificaciones ? escaparHtml(p.especificaciones) + ' · ' : ''}<span class="code-mono" style="font-size: 10.5px; color: #8292AA;">${escaparHtml(p.sku)}</span>
                        </div>
                    </td>
                    <td style="text-align: center;">
                        <input
                            type="number"
                            name="items[${idx}][cantidad]"
                            min="1"
                            max="${p.stock_disponible}"
                            value="${item.cantidad}"
                            class="bld-qty-input"
                            onchange="cambiarCantidad(${idx}, this.value)"
                        />
                    </td>
                    <td style="text-align: right; font-size: 13px; font-weight: 600; color: #17243B; white-space: nowrap;">
                        Bs. ${fmtNumBo(subBs)}
                    </td>
                    <td style="text-align: right;">
                        <button type="button" class="bld-trash-btn" onclick="quitarDelCarrito(${idx})" title="Eliminar componente" aria-label="Eliminar">
                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <polyline points="3 6 5 6 21 6"></polyline>
                                <path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"></path>
                                <path d="M10 11v6"></path>
                                <path d="M14 11v6"></path>
                                <path d="M9 6V4a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v2"></path>
                            </svg>
                        </button>
                    </td>
                </tr>
            `;
        }).join('');

        recalcularTotalesCarrito();
        actualizarStepper();
        actualizarBotonConfirmar();
    }

    function mostrarErrorDescuento(mensaje) {
        const inp = document.getElementById('inputDescuentoBs');
        const err = document.getElementById('errorDescuentoBs');
        if (inp) {
            inp.style.borderColor = '#EF4444';
            inp.style.boxShadow = '0 0 0 2px rgba(239, 68, 68, 0.22)';
        }
        if (err) {
            err.textContent = mensaje;
            err.style.display = 'block';
        }
    }

    function limpiarErrorDescuento() {
        const inp = document.getElementById('inputDescuentoBs');
        const err = document.getElementById('errorDescuentoBs');
        if (inp) {
            inp.style.borderColor = '';
            inp.style.boxShadow = '';
        }
        if (err) {
            err.textContent = '';
            err.style.display = 'none';
        }
    }

    function validarDescuentoBs(subtotalBs) {
        const inp = document.getElementById('inputDescuentoBs');
        const raw = parseFloat(inp?.value);
        if (isNaN(raw) || raw === 0) {
            limpiarErrorDescuento();
            return { valido: true, valor: 0 };
        }
        if (raw < 0) {
            mostrarErrorDescuento('El descuento en Bs. no puede ser negativo.');
            return { valido: false, valor: 0 };
        }
        if (raw > subtotalBs) {
            mostrarErrorDescuento(`El descuento no puede superar el subtotal (Bs. ${fmtNumBo(subtotalBs)}).`);
            return { valido: false, valor: subtotalBs };
        }
        limpiarErrorDescuento();
        return { valido: true, valor: raw };
    }

    function recalcularTotalesCarrito() {
        let subtotalUsd = 0;
        carrito.forEach(item => {
            const p = mapaCatalogo[item.sku];
            if (p) subtotalUsd += p.precio_usd * item.cantidad;
        });

        const subtotalBs = Math.round(subtotalUsd * tasaUsdActual * 100) / 100;
        const { valor: descBs } = validarDescuentoBs(subtotalBs);
        const totalBs = Math.max(0, Math.round((subtotalBs - descBs) * 100) / 100);
        const totalUsd = tasaUsdActual > 0 ? (totalBs / tasaUsdActual) : 0;

        document.getElementById('lblSubtotalBs').textContent = `Bs. ${fmtNumBo(subtotalBs)}`;
        document.getElementById('lblTotalBs').textContent = `Bs. ${fmtNumBo(totalBs)}`;
        document.getElementById('lblEquivalenteUsd').textContent =
            `Equivalente: $us ${fmtNumBo(totalUsd)} (TC: ${fmtNumBo(tasaUsdActual)})`;
    }

    async function ejecutarValidacionCompatibilidad() {
        const skus = carrito.map(i => i.sku);
        try {
            const resp = await fetch(urlValidarCompat, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                },
                body: JSON.stringify({ skus }),
            });
            if (resp.ok) {
                estadoCompatibilidad = await resp.json();
            }
        } catch (e) {}
        actualizarInterfazCotizador();

        if (abrirModalSiConflicto) {
            abrirModalSiConflicto = false;
            if (!estadoCompatibilidad.compatible && (estadoCompatibilidad.alertas || []).length > 0) {
                abrirModalIncompatibilidad();
            }
        }
    }

    function actualizarInterfazCotizador() {
        const modalidad = obtenerTipoOrden();
        const esEns = modalidad === 'Ensamblaje';

        // Breadcrumb dinámico
        const bc = document.querySelector('.breadcrumb-current');
        if (bc) bc.textContent = esEns ? 'Armado de PC Completa' : 'Nueva cotización';

        // Radio buttons
        document.getElementById('btnModoIndividual').classList.toggle('active', !esEns);
        document.getElementById('btnModoEnsamblaje').classList.toggle('active', esEns);

        // Textos dinámicos
        document.getElementById('subtituloModo').textContent = esEns
            ? 'Configura el equipo completo, verifica compatibilidad técnica y envía la orden a Caja para el cobro.'
            : 'Configura el equipo, valida stock y envía la orden a Caja para el cobro.';
        document.getElementById('tituloTarjetaComponentes').textContent = esEns
            ? 'Componentes del armado'
            : 'Componentes agregados';
        document.getElementById('subtituloTarjetaComponentes').textContent = esEns
            ? `${carrito.length} ${carrito.length === 1 ? 'producto incluido' : 'productos incluidos'} en el ensamblaje`
            : `${carrito.length} ${carrito.length === 1 ? 'producto seleccionado' : 'productos seleccionados'}`;
        document.getElementById('subtituloResumen').textContent = esEns
            ? 'Revisa y confirma tu armado'
            : 'Revisa y confirma tu orden';

        // Tarjeta de ensamblaje sincronizada
        const ensCard = document.getElementById('cardEnsamblajeSync');
        const ensIcon = document.getElementById('ensCardIconActive');
        const ensChk = document.getElementById('chkEnsamblajeVisual');
        const ensTitle = document.getElementById('ensCardTitle');
        const ensSub = document.getElementById('ensCardSub');

        ensCard.className = `bld-ens-card ${esEns ? 'active' : 'inactive'}`;
        ensIcon.style.display = esEns ? 'inline-flex' : 'none';
        ensChk.style.display = esEns ? 'none' : 'inline-block';
        ensChk.checked = esEns;
        ensTitle.style.color = esEns ? '#166534' : '#334155';
        ensSub.style.color = esEns ? '#15803D' : '#6C788C';

        // Pie informativo de siguiente paso
        const pie = document.getElementById('pieSiguientePaso');
        if (esEns) {
            pie.innerHTML = `<strong style="color: #17243B;">Siguiente paso: Caja (Cobro) → Taller</strong><br>La orden se habilitará en Taller cuando Caja confirme un pago total o anticipo válido.`;
        } else {
            pie.innerHTML = `<strong style="color: #17243B;">Siguiente paso: Caja (Cobro)</strong><br>Al liquidar el pago, quedará habilitada para entrega directa.`;
        }

        // Banner de validación (Incompatibilidad / Incompleto / 6/6 Completo)
        const bannerCont = document.getElementById('contenedorBannerValidacion');
        const alertas = estadoCompatibilidad.alertas || [];
        const checklist = estadoCompatibilidad.checklist || {};
        const presentes = Object.values(checklist).filter(c => c.presente).length;
        const faltantes = estadoCompatibilidad.faltantes || [];

        if (!estadoCompatibilidad.compatible && alertas.length > 0) {
            bannerCont.style.display = 'block';
            bannerCont.innerHTML = `
                <div class="bld-compat-banner danger">
                    <div style="display: flex; align-items: center; justify-content: space-between; gap: 12px; flex-wrap: wrap;">
                        <div style="font-size: 13px; font-weight: 700; color: #B91C1C;">
                            ✕ Incompatibilidad de hardware detectada
                        </div>
                        <button type="button" class="btn btn-secondary btn-sm" onclick="abrirModalIncompatibilidad()">
                            Ver detalle / compatible
                        </button>
                    </div>
                    <div style="display: flex; flex-direction: column; gap: 10px;">
                        ${alertas.map(al => `
                            <div style="display: flex; justify-content: space-between; align-items: center; gap: 12px; flex-wrap: wrap; font-size: 12px; color: #991B1B;">
                                <div>
                                    <strong>${escaparHtml(tituloConflictoHardware(al.tipo))}:</strong> ${escaparHtml(al.mensaje)}
                                    ${al.sugerencia ? `<div style="margin-top: 3px; color: #7F1D1D;">Alternativa sugerida: <span class="code-mono">${escaparHtml(al.sugerencia.sku)}</span> — ${escaparHtml(al.sugerencia.nombre)}</div>` : ''}
                                </div>
                                ${al.sugerencia ? `<button type="button" class="btn btn-secondary btn-sm" data-sku="${escaparHtml(al.sugerencia.sku)}" onclick="reemplazarPorSugerencia(this.dataset.sku)">Usar compatible</button>` : ''}
                            </div>
                        `).join('')}
                    </div>
                </div>
            `;
        } else if (esEns && !estadoCompatibilidad.ensamblaje_completo) {
            bannerCont.style.display = 'block';
            bannerCont.innerHTML = `
                <div class="bld-compat-banner warn">
                    <div>
                        <div style="font-size: 13px; font-weight: 700; color: #92400E;">
                            ⚠ Faltan componentes esenciales para el ensamblaje completo
                        </div>
                        <div style="font-size: 11.5px; color: #92400E; margin-top: 3px;">
                            Categorías pendientes: <strong>${escaparHtml(faltantes.join(', '))}</strong>. Puedes guardar como borrador o completar las 6 piezas para enviar a Caja.
                        </div>
                    </div>
                    <span class="bld-esenciales-pill warn">${presentes}/6 Esenciales</span>
                </div>
            `;
        } else if (esEns && estadoCompatibilidad.ensamblaje_completo) {
            bannerCont.style.display = 'block';
            bannerCont.innerHTML = `
                <div class="bld-compat-banner ok">
                    <div>
                        <div style="font-size: 13px; font-weight: 700; color: #166534;">
                            ✓ Compatibilidad y completitud verificadas
                        </div>
                        <div style="font-size: 11.5px; color: #15803D; margin-top: 3px;">
                            Socket y memoria compatibles · 6 de 6 componentes esenciales incluidos (CPU, Placa, RAM, SSD, Fuente, Gabinete).
                        </div>
                    </div>
                    <span class="bld-esenciales-pill ok">6/6 Esenciales</span>
                </div>
            `;
        } else {
            bannerCont.style.display = 'none';
            bannerCont.innerHTML = '';
        }

        actualizarBotonConfirmar();
    }

    function actualizarBotonConfirmar() {
        const btn = document.getElementById('btnConfirmarCaja');
        const modalidad = obtenerTipoOrden();
        const sinItems = carrito.length === 0;
        const incompletoEnsamblaje = modalidad === 'Ensamblaje' && !estadoCompatibilidad.ensamblaje_completo;
        const incompatible = modalidad === 'Ensamblaje' && !estadoCompatibilidad.compatible;

        const bloqueado = sinItems || incompletoEnsamblaje || incompatible || !tieneTasaHoy;
        btn.disabled = bloqueado;
        btn.style.opacity = bloqueado ? '0.5' : '1';
        btn.style.cursor = bloqueado ? 'not-allowed' : 'pointer';
    }

    function enviarFormulario(accion) {
        if (carrito.length === 0) {
            mostrarAvisoCarrito('Debes añadir al menos un producto a la cotización.');
            return;
        }
        limpiarAvisoCarrito();
        if (!document.getElementById('selCliente').value) {
            mostrarErrorCliente('Selecciona o registra un cliente para continuar.');
            return;
        }
        limpiarErrorCliente();

        let subtotalUsd = 0;
        carrito.forEach(item => {
            const p = mapaCatalogo[item.sku];
            if (p) subtotalUsd += p.precio_usd * item.cantidad;
        });
        const subtotalBs = Math.round(subtotalUsd * tasaUsdActual * 100) / 100;
        if (!validarDescuentoBs(subtotalBs).valido) {
            const inpDesc = document.getElementById('inputDescuentoBs');
            inpDesc?.scrollIntoView({ behavior: 'smooth', block: 'center' });
            inpDesc?.focus();
            return;
        }

        const formCot = document.getElementById('formCotizador');
        if (formCot?.dataset.submitting === 'true') {
            return;
        }
        if (formCot) {
            formCot.dataset.submitting = 'true';
        }
        const btnConf = document.getElementById('btnConfirmarCaja');
        if (btnConf) {
            btnConf.disabled = true;
            btnConf.style.opacity = '0.6';
            btnConf.style.cursor = 'not-allowed';
            if (accion === 'confirmar') {
                btnConf.textContent = 'Procesando...';
            }
        }

        document.getElementById('inputAccion').value = accion;
        if (esNuevaCotizacion) {
            try {
                localStorage.removeItem(PROFORMA_DRAFT_KEY);
            } catch (e) {}
        }
        formCot.submit();
    }

    // Modal Cliente Rápido AJAX
    function actualizarAlertaCiClienteRapido(clienteExistente) {
        const alertEl = document.getElementById('cr_ci_dup_alert');
        const btnEl = document.getElementById('btnGuardarClienteRapido');
        crCiDuplicado = Boolean(clienteExistente);
        if (!alertEl || !btnEl) return;

        if (clienteExistente) {
            const nombreEsc = escaparHtml(clienteExistente.nombre_razon_social);
            const urlEsc = escaparHtml(clienteExistente.url_historial || '#');
            alertEl.innerHTML = `El cliente ya se encuentra registrado (<strong>${nombreEsc}</strong>). <a href="${urlEsc}" target="_blank" rel="noopener">Ver ficha existente</a>`;
            alertEl.style.display = 'block';
            btnEl.disabled = true;
            btnEl.style.opacity = '0.55';
            btnEl.style.cursor = 'not-allowed';
        } else {
            alertEl.innerHTML = '';
            alertEl.style.display = 'none';
            btnEl.disabled = false;
            btnEl.style.opacity = '1';
            btnEl.style.cursor = 'pointer';
        }
    }

    async function verificarCiClienteRapido() {
        const inputEl = document.getElementById('cr_ci_nit');
        if (!inputEl) return;
        const ci = inputEl.value.trim();

        if (crCiAbort) crCiAbort.abort();
        if (!ci) {
            actualizarAlertaCiClienteRapido(null);
            return;
        }

        crCiAbort = new AbortController();
        try {
            const resp = await fetch(`${urlVerificarCi}?${new URLSearchParams({ ci }).toString()}`, {
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
                signal: crCiAbort.signal,
            });
            if (!resp.ok) return;
            const data = await resp.json();
            actualizarAlertaCiClienteRapido(data.existe ? data.cliente : null);
        } catch (e) {
            if (e.name !== 'AbortError') actualizarAlertaCiClienteRapido(null);
        }
    }

    function abrirModalClienteRapido() {
        document.getElementById('errorClienteRapido').style.display = 'none';
        actualizarAlertaCiClienteRapido(null);
        document.getElementById('modalClienteRapido').classList.add('open');
        const ciVal = (document.getElementById('cr_ci_nit')?.value || '').trim();
        if (ciVal) verificarCiClienteRapido();
    }

    function cerrarModalClienteRapido() {
        document.getElementById('modalClienteRapido').classList.remove('open');
    }

    const inputCrCi = document.getElementById('cr_ci_nit');
    if (inputCrCi) {
        inputCrCi.addEventListener('input', () => {
            clearTimeout(crCiTimer);
            crCiTimer = setTimeout(verificarCiClienteRapido, 250);
        });
        inputCrCi.addEventListener('blur', () => {
            clearTimeout(crCiTimer);
            verificarCiClienteRapido();
        });
    }

    async function guardarClienteRapido() {
        if (crCiDuplicado) return;
        const errBox = document.getElementById('errorClienteRapido');
        errBox.style.display = 'none';

        const payload = {
            nombre_razon_social: document.getElementById('cr_nombre').value,
            ci_nit: document.getElementById('cr_ci_nit').value,
            telefono: document.getElementById('cr_telefono').value,
            correo: document.getElementById('cr_correo').value,
        };

        try {
            const resp = await fetch(urlClienteRapido, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                },
                body: JSON.stringify(payload),
            });

            const data = await resp.json();

            if (!resp.ok) {
                const primerError = data?.errors
                    ? Object.values(data.errors)[0][0]
                    : (data?.message || 'Error al registrar el cliente.');
                errBox.textContent = primerError;
                errBox.style.display = 'block';
                return;
            }

            const sel = document.getElementById('selCliente');
            const opt = document.createElement('option');
            opt.value = data.cliente.id_cliente;
            opt.textContent = `${data.cliente.nombre_razon_social} - CI: ${data.cliente.ci_nit}`;
            opt.selected = true;
            sel.appendChild(opt);

            document.getElementById('cr_nombre').value = '';
            document.getElementById('cr_ci_nit').value = '';
            document.getElementById('cr_telefono').value = '';
            document.getElementById('cr_correo').value = '';
            cerrarModalClienteRapido();
            limpiarErrorCliente();
            actualizarStepper();
        } catch (e) {
            errBox.textContent = 'No se pudo conectar con el servidor.';
            errBox.style.display = 'block';
        }
    }

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') {
            cerrarModalAgregarComponente();
            cerrarModalClienteRapido();
            cerrarModalVaciarProforma();
        }
    });

    // Inicializar vista
    cargarBorradorDesdeLocalStorage();
    renderizarCarrito();
    ejecutarValidacionCompatibilidad();
    actualizarBotonVaciarDraft();
</script>
@endpush
