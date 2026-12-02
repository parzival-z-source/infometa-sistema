@extends('layouts.app')

@section('title', 'Directorio de Clientes — InfoMeta')
@section('breadcrumb-parent', 'Ventas')
@section('breadcrumb-current', 'Clientes')

@section('content')
    @php
        $qActual = request('q', request('buscar', ''));
    @endphp

    <style>
        .cli-page {
            display: flex;
            flex-direction: column;
            gap: 18px;
        }

        /* Encabezado */
        .cli-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
            flex-wrap: wrap;
        }

        .cli-title {
            font-size: 28px;
            font-weight: 700;
            color: #192D3D;
            line-height: 1.2;
            letter-spacing: -0.02em;
        }

        .cli-subtitle {
            font-size: 13px;
            color: #72808E;
            margin-top: 4px;
        }

        .btn-new-client {
            height: 44px;
            padding: 0 18px;
            border-radius: 7px;
            border: none;
            background-color: #2264E5;
            color: #FFFFFF;
            font-family: var(--font-sans);
            font-size: 13px;
            font-weight: 500;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            transition: background-color 0.15s ease;
            white-space: nowrap;
        }

        .btn-new-client:hover {
            background-color: #1B52C0;
        }

        /* Barra de búsqueda */
        .cli-search-bar {
            width: 100%;
            height: 46px;
            background-color: #FFFFFF;
            border: 1px solid #E5EBEF;
            border-radius: 7px;
            padding: 0 14px;
            display: flex;
            align-items: center;
            gap: 10px;
            transition: border-color 0.15s ease, box-shadow 0.15s ease;
        }

        .cli-search-bar:focus-within {
            border-color: #2264E5;
            box-shadow: 0 0 0 3px rgba(34, 100, 229, 0.12);
        }

        .cli-search-input {
            flex: 1;
            min-width: 0;
            border: none;
            outline: none;
            background: transparent;
            font-family: var(--font-sans);
            font-size: 13.5px;
            color: #192D3D;
        }

        .cli-search-input::placeholder {
            color: #72808E;
        }

        /* Tarjeta de tabla */
        .cli-table-card {
            background-color: #FFFFFF;
            border: 1px solid #E5EBEF;
            border-radius: 10px;
            overflow: hidden;
            box-shadow: var(--shadow-card);
        }

        .cli-card-header {
            min-height: 64px;
            padding: 0 24px;
            border-bottom: 1px solid #E5EBEF;
            display: flex;
            align-items: center;
            gap: 12px;
            flex-wrap: wrap;
        }

        .cli-card-title {
            font-size: 15px;
            font-weight: 600;
            color: #192D3D;
        }

        .cli-count-pill {
            padding: 4px 10px;
            border-radius: 9999px;
            background-color: #EDF3FF;
            color: #2264E5;
            font-size: 11px;
            font-weight: 500;
        }

        /* Tabla */
        .cli-table {
            width: 100%;
            border-collapse: collapse;
        }

        .cli-table thead tr {
            background-color: #F8FAFB;
            border-bottom: 1px solid #E5EBEF;
        }

        .cli-table th {
            padding: 12px 20px;
            text-align: left;
            font-size: 12px;
            font-weight: 600;
            color: #72808E;
            white-space: nowrap;
        }

        .cli-table td {
            padding: 14px 20px;
            border-bottom: 1px solid #EEF2F6;
            vertical-align: middle;
        }

        .cli-table tbody tr:last-child td {
            border-bottom: none;
        }

        .cli-table tbody tr:hover {
            background-color: #FAFBFD;
        }

        .cli-identity {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .cli-avatar {
            width: 38px;
            height: 38px;
            border-radius: 7px;
            background-color: #F8FAFB;
            border: 1px solid #E5EBEF;
            color: #1A3459;
            font-size: 11px;
            font-weight: 600;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }

        .cli-name {
            font-size: 13px;
            font-weight: 600;
            color: #192D3D;
            line-height: 1.3;
        }

        .cli-sub {
            font-size: 11px;
            color: #72808E;
            margin-top: 2px;
        }

        .cli-val {
            font-size: 13px;
            color: #192D3D;
            white-space: nowrap;
        }

        .cli-actions {
            display: inline-flex;
            align-items: center;
            justify-content: flex-end;
            gap: 6px;
        }

        .cli-icon-btn {
            width: 34px;
            height: 34px;
            border-radius: 7px;
            border: 1px solid #E5EBEF;
            background-color: #FFFFFF;
            color: #72808E;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: background-color 0.15s ease, color 0.15s ease;
        }

        .cli-icon-btn:hover {
            background-color: #F8FAFB;
            color: #192D3D;
        }

        /* Pie de tabla */
        .cli-card-footer {
            min-height: 64px;
            padding: 12px 24px;
            border-top: 1px solid #E5EBEF;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            flex-wrap: wrap;
        }

        .cli-showing {
            font-size: 12.5px;
            color: #72808E;
        }

        .cli-pagination {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            flex-wrap: wrap;
        }

        .cli-page-btn {
            min-width: 30px;
            height: 30px;
            padding: 0 8px;
            border-radius: 7px;
            border: 1px solid #E5EBEF;
            background-color: #FFFFFF;
            color: #72808E;
            font-size: 12.5px;
            font-weight: 500;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }

        .cli-page-btn.active {
            background-color: #EDF3FF;
            border-color: #EDF3FF;
            color: #2264E5;
            font-weight: 600;
        }

        .cli-page-btn.disabled {
            opacity: 0.45;
            pointer-events: none;
        }

        /* Modal 1: Registrar / Editar Cliente */
        .cli-modal-card {
            background-color: #FFFFFF;
            border-radius: 16px;
            width: 100%;
            max-width: 640px;
            box-shadow: 0 24px 60px rgba(15, 23, 42, 0.22);
            overflow: hidden;
            display: flex;
            flex-direction: column;
            max-height: 92vh;
        }

        .cli-modal-header {
            padding: 24px 32px;
            border-bottom: 1px solid #E5E7EB;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
        }

        .cli-modal-title {
            font-size: 22px;
            font-weight: 600;
            color: #111827;
        }

        .cli-modal-body {
            padding: 32px;
            overflow-y: auto;
            display: flex;
            flex-direction: column;
            gap: 24px;
        }

        .cli-doc-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 12px;
        }

        .cli-doc-option {
            height: 48px;
            padding: 0 16px;
            border-radius: 8px;
            border: 1px solid #D1D5DB;
            background-color: #FFFFFF;
            color: #374151;
            font-family: var(--font-sans);
            font-size: 13.5px;
            font-weight: 500;
            display: flex;
            align-items: center;
            gap: 10px;
            cursor: pointer;
            transition: all 0.15s ease;
        }

        .cli-doc-option.active {
            background-color: #EFF6FF;
            border: 1.5px solid #2563EB;
            color: #2563EB;
            font-weight: 600;
        }

        .cli-doc-radio {
            width: 16px;
            height: 16px;
            border-radius: 9999px;
            border: 1.5px solid #D1D5DB;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }

        .cli-doc-option.active .cli-doc-radio {
            border-color: #2563EB;
        }

        .cli-doc-option.active .cli-doc-radio::after {
            content: '';
            width: 8px;
            height: 8px;
            border-radius: 9999px;
            background-color: #2563EB;
        }

        .cli-form-grid-2 {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 24px;
        }

        .cli-modal-footer {
            padding: 20px 32px;
            border-top: 1px solid #E5E7EB;
            display: flex;
            align-items: center;
            justify-content: flex-end;
            gap: 12px;
        }

        /* Modal 2: Historial de Operaciones */
        .hist-modal-card {
            background-color: #FFFFFF;
            border: 1px solid #ECEDEF;
            border-radius: 16px;
            width: 100%;
            max-width: 620px;
            box-shadow: 0 24px 60px rgba(15, 23, 42, 0.22);
            overflow: hidden;
            display: flex;
            flex-direction: column;
            max-height: 90vh;
        }

        .hist-modal-header {
            padding: 22px 24px;
            border-bottom: 1px solid #ECEDEF;
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 12px;
        }

        .hist-close-btn {
            width: 28px;
            height: 28px;
            border-radius: 8px;
            border: none;
            background-color: #F3F4F6;
            color: #4B5563;
            font-size: 18px;
            line-height: 1;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            flex-shrink: 0;
        }

        .hist-close-btn:hover {
            background-color: #E5E7EB;
        }

        .hist-list {
            max-height: 420px;
            overflow-y: auto;
            padding: 0 24px;
        }

        .hist-row {
            padding: 16px 0;
            border-bottom: 1px solid #ECEDEF;
            display: flex;
            flex-direction: column;
            gap: 8px;
        }

        .hist-row:last-child {
            border-bottom: none;
        }

        .hist-row-top,
        .hist-row-bottom {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            flex-wrap: wrap;
        }

        .hist-type-badge {
            padding: 2px 8px;
            border-radius: 6px;
            font-family: var(--font-mono);
            font-size: 11px;
            font-weight: 700;
        }

        .hist-status-pill {
            padding: 3px 10px;
            border-radius: 9999px;
            font-size: 11.5px;
            font-weight: 600;
            white-space: nowrap;
        }

        .hist-modal-footer {
            padding: 18px 24px;
            border-top: 1px solid #ECEDEF;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
        }

        .ci-dup-alert {
            display: none;
            margin-top: 8px;
            padding: 10px 12px;
            border-radius: 8px;
            background-color: #FEF2F2;
            border: 1px solid #FECACA;
            color: #B91C1C;
            font-size: 12.5px;
            line-height: 1.45;
        }

        .ci-dup-alert a {
            color: #991B1B;
            font-weight: 700;
            text-decoration: underline;
            margin-left: 4px;
            white-space: nowrap;
        }

        .cli-modal-errors {
            padding: 12px 14px;
            border-radius: 8px;
            background-color: #FEF2F2;
            border: 1px solid #FECACA;
            color: #B91C1C;
            font-size: 12.5px;
            line-height: 1.45;
        }

        .cli-modal-errors ul {
            margin: 4px 0 0 18px;
        }

        @media (max-width: 640px) {
            .cli-doc-grid,
            .cli-form-grid-2 {
                grid-template-columns: 1fr;
                gap: 14px;
            }

            .cli-modal-body {
                padding: 20px;
                gap: 16px;
            }

            .cli-modal-header,
            .cli-modal-footer {
                padding: 16px 20px;
            }
        }
    </style>

    <div class="cli-page">
        <!-- Encabezado -->
        <div class="cli-header">
            <div>
                <h1 class="cli-title">Directorio de Clientes</h1>
                <p class="cli-subtitle">Consulta los datos de tus clientes y su historial de compras.</p>
            </div>
            <button type="button" class="btn-new-client" onclick="abrirModalCrearCliente()">
                + Registrar Nuevo Cliente
            </button>
        </div>

        <!-- Barra de búsqueda -->
        <form method="GET" action="{{ route('preventa.clientes') }}" class="cli-search-bar">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#72808E" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <circle cx="11" cy="11" r="8"></circle>
                <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
            </svg>
            <input
                type="text"
                name="q"
                value="{{ $qActual }}"
                class="cli-search-input"
                placeholder="Buscar por Nombre, NIT o CI..."
                autocomplete="off"
            />
            @if ($qActual !== '')
                <a href="{{ route('preventa.clientes') }}" class="btn btn-secondary btn-sm" style="height: 30px;">Limpiar</a>
            @endif
            <button type="submit" class="btn btn-secondary btn-sm" style="height: 30px;">Buscar</button>
        </form>

        <!-- Tarjeta de tabla -->
        <section class="cli-table-card">
            <div class="cli-card-header">
                <h2 class="cli-card-title">Todos los clientes</h2>
                <span class="cli-count-pill">{{ $totalClientes }} clientes</span>
            </div>

            <div class="table-responsive">
                <table class="cli-table">
                    <thead>
                        <tr>
                            <th>Nombre / Razón Social</th>
                            <th>CI / NIT</th>
                            <th>Teléfono</th>
                            <th>Última Compra</th>
                            <th style="text-align: right;">Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($clientes as $cli)
                            @php
                                $meta = $clientesMeta[$cli->id_cliente] ?? [
                                    'ultima_compra_fecha' => 'Sin compras',
                                    'ultima_compra_bs' => '0,00',
                                    'historial' => [],
                                ];
                                $partes = preg_split('/\s+/', trim($cli->nombre_razon_social));
                                $ini = strtoupper(
                                    mb_substr($partes[0] ?? 'C', 0, 1) .
                                    mb_substr($partes[1] ?? ($partes[0] ?? 'L'), 0, 1)
                                );
                                $tipoDoc = $cli->tipo_documento ?: 'CI';

                                $editPayload = [
                                    'id_cliente' => $cli->id_cliente,
                                    'tipo_documento' => $tipoDoc,
                                    'nombre_razon_social' => $cli->nombre_razon_social,
                                    'ci_nit' => $cli->ci_nit,
                                    'telefono' => $cli->telefono,
                                    'correo' => $cli->correo,
                                ];

                                $histPayload = [
                                    'id_cliente' => $cli->id_cliente,
                                    'nombre' => $cli->nombre_razon_social,
                                    'tipo_documento' => $tipoDoc,
                                    'ci_nit' => $cli->ci_nit,
                                    'url_completa' => route('preventa.clientes.show', $cli->id_cliente),
                                    'operaciones' => $meta['historial'],
                                ];
                            @endphp
                            <tr>
                                <td>
                                    <div class="cli-identity">
                                        <div class="cli-avatar">{{ $ini }}</div>
                                        <div>
                                            <div class="cli-name">{{ $cli->nombre_razon_social }}</div>
                                            <div class="cli-sub">{{ $cli->correo ?: 'Sin correo registrado' }}</div>
                                        </div>
                                    </div>
                                </td>

                                <td>
                                    <div class="cli-val code-mono" style="font-size: 13px;">{{ $cli->ci_nit }}</div>
                                    <div class="cli-sub">{{ $tipoDoc }}</div>
                                </td>

                                <td class="cli-val">{{ $cli->telefono ?: '—' }}</td>

                                <td>
                                    <div class="cli-val">{{ $meta['ultima_compra_fecha'] }}</div>
                                    <div class="cli-sub">Bs. {{ $meta['ultima_compra_bs'] }}</div>
                                </td>

                                <td style="text-align: right;">
                                    <div class="cli-actions">
                                        <button
                                            type="button"
                                            class="cli-icon-btn"
                                            title="Ver Historial"
                                            aria-label="Ver historial de {{ $cli->nombre_razon_social }}"
                                            data-payload="{{ json_encode($histPayload, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) }}"
                                            onclick="abrirModalHistorial(JSON.parse(this.dataset.payload))"
                                        >
                                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                <circle cx="12" cy="12" r="10"></circle>
                                                <polyline points="12 6 12 12 16 14"></polyline>
                                            </svg>
                                        </button>

                                        <button
                                            type="button"
                                            class="cli-icon-btn"
                                            title="Editar Cliente"
                                            aria-label="Editar {{ $cli->nombre_razon_social }}"
                                            data-payload="{{ json_encode($editPayload, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) }}"
                                            onclick="abrirModalEditarCliente(JSON.parse(this.dataset.payload))"
                                        >
                                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path>
                                                <path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path>
                                            </svg>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" style="text-align: center; padding: 36px 20px; color: #72808E;">
                                    No se encontraron clientes registrados.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <!-- Pie de tabla -->
            <div class="cli-card-footer">
                <span class="cli-showing">
                    Mostrando {{ $clientes->firstItem() ?? 0 }} a {{ $clientes->lastItem() ?? 0 }} de {{ $clientes->total() }} clientes
                </span>

                @if ($clientes->hasPages())
                    <nav class="cli-pagination" aria-label="Paginación de clientes">
                        <a
                            href="{{ $clientes->previousPageUrl() ?? '#' }}"
                            class="cli-page-btn {{ $clientes->onFirstPage() ? 'disabled' : '' }}"
                            aria-label="Anterior"
                        >
                            ‹
                        </a>

                        @for ($page = 1; $page <= $clientes->lastPage(); $page++)
                            <a
                                href="{{ $clientes->url($page) }}"
                                class="cli-page-btn {{ $page === $clientes->currentPage() ? 'active' : '' }}"
                            >
                                {{ $page }}
                            </a>
                        @endfor

                        <a
                            href="{{ $clientes->nextPageUrl() ?? '#' }}"
                            class="cli-page-btn {{ $clientes->hasMorePages() ? '' : 'disabled' }}"
                            aria-label="Siguiente"
                        >
                            ›
                        </a>
                    </nav>
                @endif
            </div>
        </section>
    </div>

    <!-- MODAL 1A: REGISTRAR NUEVO CLIENTE -->
    <div id="modalCrearCliente" class="modal-backdrop" onclick="if (event.target === this) cerrarModalesCliente()">
        <div class="cli-modal-card">
            <div class="cli-modal-header">
                <h2 class="cli-modal-title">Registrar Nuevo Cliente</h2>
                <button type="button" class="modal-close" onclick="cerrarModalesCliente()" aria-label="Cerrar">×</button>
            </div>

            <form method="POST" action="{{ route('preventa.clientes.store') }}">
                @csrf
                <input type="hidden" name="_modal" value="crear_cliente" />
                <input type="hidden" id="cc_tipo_doc" name="tipo_documento" value="{{ old('_modal') === 'crear_cliente' ? old('tipo_documento', 'CI') : 'CI' }}" />

                <div class="cli-modal-body">
                    @if ($errors->any() && old('_modal') === 'crear_cliente')
                        <div class="cli-modal-errors" role="alert">
                            <strong>No se pudo registrar el cliente:</strong>
                            <ul>
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <div class="form-group">
                        <label class="form-label">Tipo de Documento</label>
                        <div class="cli-doc-grid">
                            <button type="button" id="cc_btn_CI" class="cli-doc-option active" onclick="seleccionarTipoDoc('cc', 'CI')">
                                <span class="cli-doc-radio"></span>
                                <span>CI - Persona Natural</span>
                            </button>
                            <button type="button" id="cc_btn_NIT" class="cli-doc-option" onclick="seleccionarTipoDoc('cc', 'NIT')">
                                <span class="cli-doc-radio"></span>
                                <span>NIT - Empresa</span>
                            </button>
                        </div>
                    </div>

                    <div class="cli-form-grid-2">
                        <div class="form-group">
                            <label class="form-label">Nombre o Razón Social *</label>
                            <input
                                type="text"
                                name="nombre_razon_social"
                                value="{{ old('_modal') === 'crear_cliente' ? old('nombre_razon_social') : '' }}"
                                class="input-control"
                                placeholder="Ej. Luis Morales"
                                required
                            />
                        </div>
                        <div class="form-group">
                            <label class="form-label">Número de CI / NIT *</label>
                            <input
                                id="cc_ci_nit"
                                type="text"
                                name="ci_nit"
                                value="{{ old('_modal') === 'crear_cliente' ? old('ci_nit') : '' }}"
                                class="input-control code-mono"
                                placeholder="Ej. 1234567"
                                autocomplete="off"
                                required
                            />
                            <div id="cc_ci_dup_alert" class="ci-dup-alert" role="alert"></div>
                        </div>
                    </div>

                    <div class="cli-form-grid-2">
                        <div class="form-group">
                            <label class="form-label">Teléfono / Celular *</label>
                            <input
                                type="text"
                                name="telefono"
                                value="{{ old('_modal') === 'crear_cliente' ? old('telefono') : '' }}"
                                class="input-control"
                                placeholder="Ej. +591 7..."
                                required
                            />
                        </div>
                        <div class="form-group">
                            <label class="form-label">Correo Electrónico (opcional)</label>
                            <input
                                type="email"
                                name="correo"
                                value="{{ old('_modal') === 'crear_cliente' ? old('correo') : '' }}"
                                class="input-control"
                                placeholder="cliente@correo.com"
                            />
                        </div>
                    </div>
                </div>

                <div class="cli-modal-footer">
                    <button
                        type="button"
                        class="btn"
                        style="background-color: #F3F4F6; color: #374151; border: none;"
                        onclick="cerrarModalesCliente()"
                    >
                        Cancelar
                    </button>
                    <button
                        id="cc_btn_guardar"
                        type="submit"
                        class="btn"
                        style="background-color: #2563EB; color: #FFFFFF; border: none;"
                    >
                        Guardar Cliente
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- MODAL 1B: EDITAR CLIENTE -->
    <div id="modalEditarCliente" class="modal-backdrop" onclick="if (event.target === this) cerrarModalesCliente()">
        <div class="cli-modal-card">
            <div class="cli-modal-header">
                <h2 class="cli-modal-title">Editar Cliente</h2>
                <button type="button" class="modal-close" onclick="cerrarModalesCliente()" aria-label="Cerrar">×</button>
            </div>

            <form
                id="formEditarCliente"
                method="POST"
                action="{{ old('_modal') === 'editar_cliente' && old('_edit_id') ? url('/preventa/clientes/' . old('_edit_id')) : '' }}"
            >
                @csrf
                @method('PUT')
                <input type="hidden" name="_modal" value="editar_cliente" />
                <input type="hidden" id="ec_cliente_id" name="_edit_id" value="{{ old('_modal') === 'editar_cliente' ? old('_edit_id') : '' }}" />
                <input type="hidden" id="ec_tipo_doc" name="tipo_documento" value="{{ old('_modal') === 'editar_cliente' ? old('tipo_documento', 'CI') : 'CI' }}" />

                <div class="cli-modal-body">
                    @if ($errors->any() && old('_modal') === 'editar_cliente')
                        <div class="cli-modal-errors" role="alert">
                            <strong>No se pudo actualizar el cliente:</strong>
                            <ul>
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <div class="form-group">
                        <label class="form-label">Tipo de Documento</label>
                        <div class="cli-doc-grid">
                            <button type="button" id="ec_btn_CI" class="cli-doc-option active" onclick="seleccionarTipoDoc('ec', 'CI')">
                                <span class="cli-doc-radio"></span>
                                <span>CI - Persona Natural</span>
                            </button>
                            <button type="button" id="ec_btn_NIT" class="cli-doc-option" onclick="seleccionarTipoDoc('ec', 'NIT')">
                                <span class="cli-doc-radio"></span>
                                <span>NIT - Empresa</span>
                            </button>
                        </div>
                    </div>

                    <div class="cli-form-grid-2">
                        <div class="form-group">
                            <label class="form-label">Nombre o Razón Social *</label>
                            <input
                                id="ec_nombre"
                                type="text"
                                name="nombre_razon_social"
                                value="{{ old('_modal') === 'editar_cliente' ? old('nombre_razon_social') : '' }}"
                                class="input-control"
                                placeholder="Ej. Luis Morales"
                                required
                            />
                        </div>
                        <div class="form-group">
                            <label class="form-label">Número de CI / NIT *</label>
                            <input
                                id="ec_ci_nit"
                                type="text"
                                name="ci_nit"
                                value="{{ old('_modal') === 'editar_cliente' ? old('ci_nit') : '' }}"
                                class="input-control code-mono"
                                placeholder="Ej. 1234567"
                                autocomplete="off"
                                required
                            />
                            <div id="ec_ci_dup_alert" class="ci-dup-alert" role="alert"></div>
                        </div>
                    </div>

                    <div class="cli-form-grid-2">
                        <div class="form-group">
                            <label class="form-label">Teléfono / Celular *</label>
                            <input
                                id="ec_telefono"
                                type="text"
                                name="telefono"
                                value="{{ old('_modal') === 'editar_cliente' ? old('telefono') : '' }}"
                                class="input-control"
                                placeholder="Ej. +591 7..."
                                required
                            />
                        </div>
                        <div class="form-group">
                            <label class="form-label">Correo Electrónico (opcional)</label>
                            <input
                                id="ec_correo"
                                type="email"
                                name="correo"
                                value="{{ old('_modal') === 'editar_cliente' ? old('correo') : '' }}"
                                class="input-control"
                                placeholder="cliente@correo.com"
                            />
                        </div>
                    </div>
                </div>

                <div class="cli-modal-footer">
                    <button
                        type="button"
                        class="btn"
                        style="background-color: #F3F4F6; color: #374151; border: none;"
                        onclick="cerrarModalesCliente()"
                    >
                        Cancelar
                    </button>
                    <button
                        id="ec_btn_guardar"
                        type="submit"
                        class="btn"
                        style="background-color: #2563EB; color: #FFFFFF; border: none;"
                    >
                        Guardar Cliente
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- MODAL 2: HISTORIAL DE OPERACIONES -->
    <div id="modalHistorialCliente" class="modal-backdrop" onclick="if (event.target === this) cerrarModalesCliente()">
        <div class="hist-modal-card">
            <div class="hist-modal-header">
                <div>
                    <h2 style="font-size: 20px; font-weight: 700; color: #24282F; line-height: 1.2;">Historial de Operaciones</h2>
                    <p id="histSubtitulo" style="font-size: 13px; color: #747981; margin-top: 4px;"></p>
                </div>
                <button type="button" class="hist-close-btn" onclick="cerrarModalesCliente()" aria-label="Cerrar">×</button>
            </div>

            <div id="histListaOperaciones" class="hist-list">
                <!-- Renderizado por JS -->
            </div>

            <div class="hist-modal-footer">
                <a id="histLinkCompleta" href="#" style="font-size: 13px; font-weight: 600; color: #2264E5; text-decoration: none;">
                    Ver página completa →
                </a>
                <button
                    type="button"
                    class="btn"
                    style="background-color: #F0F1F3; color: #4A4F57; border: none;"
                    onclick="cerrarModalesCliente()"
                >
                    Cerrar
                </button>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
<script>
    const clienteBaseUrl = "{{ url('/preventa/clientes') }}";
    const urlVerificarCi = "{{ route('preventa.clientes.verificar-ci') }}";
    const ciTimers = {};
    const ciAbortControllers = {};

    function escaparHtml(str) {
        return String(str ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    function seleccionarTipoDoc(prefijo, tipo) {
        const val = tipo === 'NIT' ? 'NIT' : 'CI';
        document.getElementById(`${prefijo}_tipo_doc`).value = val;
        document.getElementById(`${prefijo}_btn_CI`).classList.toggle('active', val === 'CI');
        document.getElementById(`${prefijo}_btn_NIT`).classList.toggle('active', val === 'NIT');
    }

    function actualizarEstadoDuplicadoCi(prefijo, clienteExistente) {
        const alertEl = document.getElementById(`${prefijo}_ci_dup_alert`);
        const btnEl = document.getElementById(`${prefijo}_btn_guardar`);
        if (!alertEl || !btnEl) return;

        if (clienteExistente) {
            const nombreEsc = escaparHtml(clienteExistente.nombre_razon_social);
            const urlEsc = escaparHtml(clienteExistente.url_historial || '#');
            alertEl.innerHTML = `El cliente ya se encuentra registrado (<strong>${nombreEsc}</strong>). <a href="${urlEsc}">Ver ficha existente</a>`;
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

    async function ejecutarVerificacionCi(prefijo) {
        const inputEl = document.getElementById(`${prefijo}_ci_nit`);
        if (!inputEl) return;
        const ci = inputEl.value.trim();

        if (ciAbortControllers[prefijo]) {
            ciAbortControllers[prefijo].abort();
        }

        if (!ci) {
            actualizarEstadoDuplicadoCi(prefijo, null);
            return;
        }

        const params = new URLSearchParams({ ci });
        if (prefijo === 'ec') {
            const idEdit = document.getElementById('ec_cliente_id')?.value || '';
            if (idEdit) params.set('ignorar_id', idEdit);
        }

        const controller = new AbortController();
        ciAbortControllers[prefijo] = controller;

        try {
            const resp = await fetch(`${urlVerificarCi}?${params.toString()}`, {
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
                signal: controller.signal,
            });
            if (!resp.ok) return;
            const data = await resp.json();
            actualizarEstadoDuplicadoCi(prefijo, data.existe ? data.cliente : null);
        } catch (e) {
            if (e.name !== 'AbortError') {
                actualizarEstadoDuplicadoCi(prefijo, null);
            }
        }
    }

    function programarVerificacionCi(prefijo, inmediato = false) {
        clearTimeout(ciTimers[prefijo]);
        if (inmediato) {
            ejecutarVerificacionCi(prefijo);
            return;
        }
        ciTimers[prefijo] = setTimeout(() => ejecutarVerificacionCi(prefijo), 250);
    }

    function abrirModalCrearCliente() {
        cerrarModalesCliente();
        const actual = document.getElementById('cc_tipo_doc').value || 'CI';
        seleccionarTipoDoc('cc', actual);
        actualizarEstadoDuplicadoCi('cc', null);
        document.getElementById('modalCrearCliente').classList.add('open');
        const ciVal = (document.getElementById('cc_ci_nit')?.value || '').trim();
        if (ciVal) {
            ejecutarVerificacionCi('cc');
        }
    }

    function abrirModalEditarCliente(cli) {
        cerrarModalesCliente();
        document.getElementById('formEditarCliente').action = `${clienteBaseUrl}/${cli.id_cliente}`;
        document.getElementById('ec_cliente_id').value = cli.id_cliente || '';
        seleccionarTipoDoc('ec', cli.tipo_documento || 'CI');
        document.getElementById('ec_nombre').value = cli.nombre_razon_social || '';
        document.getElementById('ec_ci_nit').value = cli.ci_nit || '';
        document.getElementById('ec_telefono').value = cli.telefono || '';
        document.getElementById('ec_correo').value = cli.correo || '';
        actualizarEstadoDuplicadoCi('ec', null);
        document.getElementById('modalEditarCliente').classList.add('open');
    }

    function estiloTipoBadge(tipo) {
        if (tipo === 'ORD') return 'background-color: #EFF4FA; color: #1E3A5F;';
        if (tipo === 'REP') return 'background-color: #EEF2FF; color: #3730A3;';
        return 'background-color: #F3F4F6; color: #4B5563;';
    }

    function estiloEstadoPill(estado) {
        if (['Pagada', 'Entregada', 'Confirmada', 'Finalizado', 'Lista para Entrega'].includes(estado)) {
            return 'background-color: #ECFDF3; color: #167647;';
        }
        if (['Pendiente de Cobro', 'Anticipo Recibido', 'En Diagnóstico', 'Esperando Aprobación', 'En Reparación'].includes(estado)) {
            return 'background-color: #FEF9C3; color: #854D0E;';
        }
        if (['Anulada', 'Rechazada'].includes(estado)) {
            return 'background-color: #FEF2F2; color: #B91C1C;';
        }
        return 'background-color: #F3F4F6; color: #4B5563;';
    }

    function abrirModalHistorial(data) {
        cerrarModalesCliente();
        document.getElementById('histSubtitulo').textContent =
            `Cliente: ${data.nombre} · ${data.tipo_documento || 'CI'}: ${data.ci_nit}`;
        document.getElementById('histLinkCompleta').href = data.url_completa || '#';

        const cont = document.getElementById('histListaOperaciones');
        const ops = Array.isArray(data.operaciones) ? data.operaciones : [];

        if (ops.length === 0) {
            cont.innerHTML = `
                <div style="padding: 36px 12px; text-align: center; color: #747981; font-size: 13.5px;">
                    Este cliente aún no registra cotizaciones, órdenes de compra ni reparaciones.
                </div>
            `;
        } else {
            cont.innerHTML = ops.map(op => `
                <div class="hist-row">
                    <div class="hist-row-top">
                        <div style="display: inline-flex; align-items: center; gap: 8px; flex-wrap: wrap;">
                            <span class="hist-type-badge" style="${estiloTipoBadge(op.tipo)}">${escaparHtml(op.tipo)}</span>
                            <span class="code-mono" style="font-size: 12.5px; font-weight: 600; color: #24282F;">${escaparHtml(op.codigo)}</span>
                            <span style="color: #9CA3AF;">·</span>
                            <span style="font-size: 12px; color: #747981;">${escaparHtml(op.fecha)}</span>
                        </div>
                        <span class="hist-status-pill" style="${estiloEstadoPill(op.estado)}">${escaparHtml(op.estado)}</span>
                    </div>
                    <div class="hist-row-bottom">
                        <span style="font-size: 14px; font-weight: 600; color: #24282F;">${escaparHtml(op.descripcion)}</span>
                        <span style="font-size: 14px; font-weight: 700; color: #24282F; white-space: nowrap;">Bs. ${escaparHtml(op.monto_bs)}</span>
                    </div>
                </div>
            `).join('');
        }

        document.getElementById('modalHistorialCliente').classList.add('open');
    }

    function cerrarModalesCliente() {
        document.getElementById('modalCrearCliente').classList.remove('open');
        document.getElementById('modalEditarCliente').classList.remove('open');
        document.getElementById('modalHistorialCliente').classList.remove('open');
    }

    ['cc', 'ec'].forEach(prefijo => {
        const inputEl = document.getElementById(`${prefijo}_ci_nit`);
        if (inputEl) {
            inputEl.addEventListener('input', () => programarVerificacionCi(prefijo, false));
            inputEl.addEventListener('blur', () => programarVerificacionCi(prefijo, true));
        }
    });

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') {
            cerrarModalesCliente();
        }
    });

    @if ($errors->any() && old('_modal') === 'crear_cliente')
        abrirModalCrearCliente();
    @elseif ($errors->any() && old('_modal') === 'editar_cliente')
        seleccionarTipoDoc('ec', document.getElementById('ec_tipo_doc').value || 'CI');
        document.getElementById('modalEditarCliente').classList.add('open');
        if ((document.getElementById('ec_ci_nit')?.value || '').trim()) {
            ejecutarVerificacionCi('ec');
        }
    @endif
</script>
@endpush
