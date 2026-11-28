@extends('layouts.app')

@section('title', 'Recepción de Servicio Técnico — InfoMeta')
@section('breadcrumb-parent', 'Ventas')
@section('breadcrumb-current', 'Recepción de Servicio Técnico')

@section('content')
    @php
        $tipoEquipoOld = old('tipo_equipo', 'PC de escritorio');
        $fechaRecepcionActual = now()->format('d/m/Y H:i');
        $clientesJsMap = $clientes->mapWithKeys(fn ($c) => [
            (string) $c->id_cliente => [
                'id_cliente' => $c->id_cliente,
                'nombre' => $c->nombre_razon_social,
                'tipo_documento' => $c->tipo_documento ?: 'CI',
                'ci_nit' => $c->ci_nit,
                'telefono' => $c->telefono ?: '—',
                'correo' => $c->correo ?: '—',
            ],
        ]);
    @endphp

    <style>
        .rep-page {
            display: flex;
            flex-direction: column;
            gap: 22px;
        }

        /* Encabezado */
        .rep-title {
            font-size: 28px;
            font-weight: 700;
            color: #172333;
            line-height: 1.2;
            letter-spacing: -0.02em;
        }

        .rep-subtitle {
            font-size: 13.5px;
            color: #697586;
            margin-top: 5px;
        }

        .rep-req {
            color: #2264E5;
            font-weight: 700;
        }

        /* Grid 2 columnas */
        .rep-grid {
            display: grid;
            grid-template-columns: minmax(0, 1fr) 340px;
            gap: 24px;
            align-items: start;
        }

        .rep-col-left {
            display: flex;
            flex-direction: column;
            gap: 20px;
            min-width: 0;
        }

        .rep-col-right {
            display: flex;
            flex-direction: column;
            gap: 16px;
            position: sticky;
            top: 20px;
        }

        /* Tarjetas */
        .rep-card {
            background-color: #FFFFFF;
            border: 1px solid #E5E9EF;
            border-radius: 12px;
            padding: 22px 24px;
            display: flex;
            flex-direction: column;
            gap: 18px;
            box-shadow: var(--shadow-card);
        }

        .rep-card-heading {
            font-size: 16px;
            font-weight: 700;
            color: #172333;
            padding-bottom: 12px;
            border-bottom: 1px solid #EEF2F6;
        }

        .rep-client-top {
            display: flex;
            align-items: flex-end;
            gap: 12px;
            flex-wrap: wrap;
        }

        .rep-select-lg {
            width: 100%;
            height: 44px;
            padding: 0 12px;
            border: 1px solid #D1D5DB;
            border-radius: 8px;
            background-color: #FFFFFF;
            color: #172333;
            font-family: var(--font-sans);
            font-size: 13.5px;
            outline: none;
        }

        .rep-select-lg:focus {
            border-color: #2264E5;
            box-shadow: 0 0 0 3px rgba(34, 100, 229, 0.12);
        }

        .rep-btn-new-cli {
            height: 44px;
            padding: 0 16px;
            border-radius: 8px;
            border: 1px solid #D1D5DB;
            background-color: #FFFFFF;
            color: #172333;
            font-family: var(--font-sans);
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
            white-space: nowrap;
            transition: background-color 0.15s ease, border-color 0.15s ease;
        }

        .rep-btn-new-cli:hover {
            background-color: #F8FAFC;
            border-color: #9CA3AF;
        }

        /* Caja resumen cliente 4 columnas */
        .rep-client-summary {
            background-color: #F8FAFC;
            border: 1px solid #E5E9EF;
            border-radius: 8px;
            padding: 14px 16px;
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 14px;
        }

        .rep-cs-label {
            font-size: 11px;
            font-weight: 600;
            color: #697586;
            text-transform: uppercase;
            letter-spacing: 0.4px;
        }

        .rep-cs-val {
            font-size: 13px;
            font-weight: 600;
            color: #172333;
            margin-top: 4px;
            word-break: break-word;
        }

        /* 3 tarjetas radio tipo de equipo */
        .rep-type-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 12px;
        }

        .rep-type-card {
            height: 46px;
            padding: 0 14px;
            border-radius: 8px;
            border: 1px solid #D1D5DB;
            background-color: #FFFFFF;
            color: #374151;
            font-family: var(--font-sans);
            font-size: 13px;
            font-weight: 500;
            display: flex;
            align-items: center;
            gap: 10px;
            cursor: pointer;
            transition: all 0.15s ease;
        }

        .rep-type-card.active {
            background-color: #EFF6FF;
            border: 1.5px solid #2264E5;
            color: #2264E5;
            font-weight: 600;
        }

        .rep-radio-ring {
            width: 16px;
            height: 16px;
            border-radius: 9999px;
            border: 1.5px solid #D1D5DB;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }

        .rep-type-card.active .rep-radio-ring {
            border-color: #2264E5;
        }

        .rep-type-card.active .rep-radio-ring::after {
            content: '';
            width: 8px;
            height: 8px;
            border-radius: 9999px;
            background-color: #2264E5;
        }

        .rep-grid-3 {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 14px;
        }

        .rep-grid-2 {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 14px;
        }

        .rep-textarea {
            width: 100%;
            min-height: 80px;
            padding: 10px 12px;
            border: 1px solid #D1D5DB;
            border-radius: 8px;
            font-family: var(--font-sans);
            font-size: 13.5px;
            color: #172333;
            background-color: #FFFFFF;
            resize: vertical;
            outline: none;
        }

        .rep-textarea:focus {
            border-color: #2264E5;
            box-shadow: 0 0 0 3px rgba(34, 100, 229, 0.12);
        }

        .rep-readonly-box {
            height: 40px;
            padding: 0 12px;
            border: 1px solid #E5E9EF;
            border-radius: 8px;
            background-color: #F8FAFC;
            color: #475569;
            font-family: var(--font-mono);
            font-size: 13px;
            display: flex;
            align-items: center;
        }

        /* Columna derecha: Resumen en vivo */
        .rep-summary-block {
            display: flex;
            flex-direction: column;
            gap: 4px;
            padding-bottom: 12px;
            border-bottom: 1px solid #EEF2F6;
        }

        .rep-summary-block:last-child {
            padding-bottom: 0;
            border-bottom: none;
        }

        .rep-sum-kicker {
            font-size: 10.5px;
            font-weight: 700;
            color: #697586;
            letter-spacing: 0.6px;
            text-transform: uppercase;
        }

        .rep-sum-main {
            font-size: 13.5px;
            font-weight: 600;
            color: #172333;
            line-height: 1.35;
        }

        .rep-sum-sub {
            font-size: 12px;
            color: #697586;
            line-height: 1.4;
        }

        .rep-amber-pill {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            width: fit-content;
            padding: 5px 12px;
            border-radius: 100px;
            background-color: #FFF4E5;
            color: #96651D;
            font-size: 12px;
            font-weight: 600;
            margin-top: 2px;
        }

        .rep-info-box {
            background-color: #EFF6FF;
            border: 1px solid #D8E7FD;
            border-radius: 10px;
            padding: 14px 16px;
            color: #2457AC;
            font-size: 12px;
            line-height: 1.5;
            display: flex;
            align-items: flex-start;
            gap: 10px;
        }

        /* Barra inferior de acciones */
        .rep-actions-bar {
            border-top: 1px solid #E5E9EF;
            padding-top: 17px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
            flex-wrap: wrap;
        }

        .rep-actions-right {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            flex-wrap: wrap;
        }

        @media (max-width: 1024px) {
            .rep-grid {
                grid-template-columns: 1fr;
            }

            .rep-col-right {
                position: static;
            }

            .rep-client-summary {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
        }

        @media (max-width: 640px) {
            .rep-type-grid,
            .rep-grid-3,
            .rep-grid-2,
            .rep-client-summary {
                grid-template-columns: 1fr;
            }
        }
    </style>

    <div class="rep-page">
        <!-- Encabezado -->
        <div>
            <h1 class="rep-title">Recepción de Servicio Técnico</h1>
            <p class="rep-subtitle">
                Registra el ingreso del equipo para su evaluación técnica en Taller. Los campos con <span class="rep-req">*</span> son obligatorios.
            </p>
        </div>

        <!-- Formulario Principal en 2 Columnas -->
        <form
            id="formRecepcionRep"
            method="POST"
            action="{{ route('preventa.reparaciones.store') }}"
            enctype="multipart/form-data"
            style="display: flex; flex-direction: column; gap: 20px;"
        >
            @csrf
            <input type="hidden" id="rep_tipo_equipo" name="tipo_equipo" value="{{ $tipoEquipoOld }}" />

            <div class="rep-grid">
                <!-- Columna Izquierda -->
                <div class="rep-col-left">
                    <!-- Tarjeta 1: Información del Cliente -->
                    <section class="rep-card">
                        <h2 class="rep-card-heading">1. Información del Cliente</h2>

                        <div class="rep-client-top">
                            <div class="form-group" style="flex: 1; min-width: 240px;">
                                <label for="rep_id_cliente" class="form-label">
                                    Cliente registrado <span class="rep-req">*</span>
                                </label>
                                <select
                                    id="rep_id_cliente"
                                    name="id_cliente"
                                    class="rep-select-lg"
                                    onchange="actualizarResumenEnVivo()"
                                    required
                                >
                                    <option value="">Selecciona un cliente registrado...</option>
                                    @foreach ($clientes as $cli)
                                        <option value="{{ $cli->id_cliente }}" @selected((string) old('id_cliente') === (string) $cli->id_cliente)>
                                            {{ $cli->nombre_razon_social }} · {{ $cli->tipo_documento ?: 'CI' }}: {{ $cli->ci_nit }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <button
                                type="button"
                                class="rep-btn-new-cli"
                                onclick="abrirModalCliRapRep()"
                            >
                                + Registrar Nuevo Cliente
                            </button>
                        </div>

                        <!-- Caja resumen del cliente seleccionado -->
                        <div class="rep-client-summary">
                            <div>
                                <div class="rep-cs-label">Nombre / Razón social</div>
                                <div id="cs_nombre" class="rep-cs-val">—</div>
                            </div>
                            <div>
                                <div class="rep-cs-label">CI / NIT</div>
                                <div id="cs_ci" class="rep-cs-val code-mono">—</div>
                            </div>
                            <div>
                                <div class="rep-cs-label">Teléfono</div>
                                <div id="cs_tel" class="rep-cs-val">—</div>
                            </div>
                            <div>
                                <div class="rep-cs-label">Correo electrónico</div>
                                <div id="cs_correo" class="rep-cs-val">—</div>
                            </div>
                        </div>
                    </section>

                    <!-- Tarjeta 2: Datos del Equipo y Recepción -->
                    <section class="rep-card">
                        <h2 class="rep-card-heading">2. Datos del Equipo y Recepción</h2>

                        <div class="form-group">
                            <label class="form-label">
                                Tipo de equipo <span class="rep-req">*</span>
                            </label>
                            <div class="rep-type-grid">
                                @foreach (['PC de escritorio', 'Laptop', 'Otro'] as $tipoOpt)
                                    <button
                                        type="button"
                                        class="rep-type-card {{ $tipoEquipoOld === $tipoOpt ? 'active' : '' }}"
                                        data-tipo="{{ $tipoOpt }}"
                                        onclick="seleccionarTipoEquipo(this.dataset.tipo)"
                                    >
                                        <span class="rep-radio-ring"></span>
                                        <span>{{ $tipoOpt }}</span>
                                    </button>
                                @endforeach
                            </div>
                        </div>

                        <div class="rep-grid-3">
                            <div class="form-group">
                                <label for="rep_marca" class="form-label">Marca <span class="rep-req">*</span></label>
                                <input
                                    id="rep_marca"
                                    type="text"
                                    name="marca"
                                    value="{{ old('marca') }}"
                                    class="input-control"
                                    placeholder="Ej. ASUS, HP, Lenovo"
                                    oninput="actualizarResumenEnVivo()"
                                    required
                                />
                            </div>
                            <div class="form-group">
                                <label for="rep_modelo" class="form-label">Modelo <span class="rep-req">*</span></label>
                                <input
                                    id="rep_modelo"
                                    type="text"
                                    name="modelo"
                                    value="{{ old('modelo') }}"
                                    class="input-control"
                                    placeholder="Ej. TUF Gaming F15"
                                    oninput="actualizarResumenEnVivo()"
                                    required
                                />
                            </div>
                            <div class="form-group">
                                <label for="rep_sn" class="form-label">Número de serie (opcional)</label>
                                <input
                                    id="rep_sn"
                                    type="text"
                                    name="numero_serie_equipo"
                                    value="{{ old('numero_serie_equipo') }}"
                                    class="input-control code-mono"
                                    placeholder="No disponible"
                                    oninput="actualizarResumenEnVivo()"
                                />
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="rep_falla" class="form-label">
                                Falla reportada por el cliente <span class="rep-req">*</span>
                            </label>
                            <textarea
                                id="rep_falla"
                                name="falla_reportada"
                                class="rep-textarea"
                                placeholder="Describe los síntomas reportados por el cliente (ej. no enciende, pantalla azul, sobrecalentamiento)..."
                                oninput="actualizarResumenEnVivo()"
                                required
                            >{{ old('falla_reportada') }}</textarea>
                        </div>

                        <div class="form-group">
                            <label for="rep_estado_fisico" class="form-label">
                                Estado físico inicial <span class="rep-req">*</span>
                            </label>
                            <textarea
                                id="rep_estado_fisico"
                                name="estado_fisico_inicial"
                                class="rep-textarea"
                                placeholder="Describe golpes, rayones, tornillos faltantes, pantalla íntegra o marcas visibles al recibir el equipo..."
                                required
                            >{{ old('estado_fisico_inicial') }}</textarea>
                        </div>

                        <div class="rep-grid-2">
                            <div class="form-group">
                                <label for="rep_accesorios" class="form-label">
                                    Accesorios entregados <span class="rep-req">*</span>
                                </label>
                                <input
                                    id="rep_accesorios"
                                    type="text"
                                    name="accesorios_recibidos"
                                    value="{{ old('accesorios_recibidos') }}"
                                    class="input-control"
                                    placeholder="Ej. Cargador original, maletín, cable de poder (o Ninguno)"
                                    required
                                />
                            </div>
                            <div class="form-group">
                                <label class="form-label">Fecha y hora de recepción</label>
                                <div class="rep-readonly-box">{{ $fechaRecepcionActual }}</div>
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="rep_fotos" class="form-label" style="color: #697586; font-weight: 500;">
                                Fotografías de estado inicial (opcional, WebP &lt; 500 KB)
                            </label>
                            <input
                                id="rep_fotos"
                                type="file"
                                name="fotos[]"
                                multiple
                                accept="image/*"
                                class="input-control"
                                style="padding-top: 7px;"
                            />
                        </div>
                    </section>
                </div>

                <!-- Columna Derecha: Resumen en vivo -->
                <aside class="rep-col-right">
                    <section class="rep-card" style="gap: 14px;">
                        <h2 class="rep-card-heading" style="font-size: 15px;">Resumen de recepción</h2>

                        <div class="rep-summary-block">
                            <span class="rep-sum-kicker">CLIENTE</span>
                            <span id="sum_cliente_nombre" class="rep-sum-main">Sin seleccionar</span>
                            <span id="sum_cliente_meta" class="rep-sum-sub">Selecciona un cliente registrado</span>
                        </div>

                        <div class="rep-summary-block">
                            <span class="rep-sum-kicker">EQUIPO</span>
                            <span id="sum_equipo" class="rep-sum-main">{{ $tipoEquipoOld }} · Sin especificar</span>
                            <span id="sum_sn" class="rep-sum-sub">S/N: No disponible</span>
                        </div>

                        <div class="rep-summary-block">
                            <span class="rep-sum-kicker">FALLA REPORTADA</span>
                            <span id="sum_falla" class="rep-sum-sub" style="font-style: italic; color: #334155;">"Sin descripción registrada todavía."</span>
                        </div>

                        <div class="rep-summary-block">
                            <span class="rep-sum-kicker">ESTADO INICIAL</span>
                            <span class="rep-amber-pill">● Pendiente de Diagnóstico</span>
                        </div>

                        <div class="rep-summary-block">
                            <span class="rep-sum-kicker">DESTINO</span>
                            <span class="rep-sum-main">Taller de Servicio Técnico</span>
                        </div>
                    </section>

                    <div class="rep-info-box">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="flex-shrink: 0; margin-top: 1px;" aria-hidden="true">
                            <circle cx="12" cy="12" r="10"></circle>
                            <line x1="12" y1="16" x2="12" y2="12"></line>
                            <line x1="12" y1="8" x2="12.01" y2="8"></line>
                        </svg>
                        <span>El diagnóstico inicial no requiere pago previo y genera una orden REP independiente (sin crear COT ni ORD).</span>
                    </div>
                </aside>
            </div>

            <!-- Barra inferior de acciones -->
            <div class="rep-actions-bar">
                <span style="font-size: 12px; color: #697586;">
                    Al confirmar se generará el código correlativo REP y se notificará al Taller.
                </span>

                <div class="rep-actions-right">
                    <button
                        type="button"
                        class="btn"
                        style="background-color: #FFFFFF; border: 1px solid #D1D5DB; color: #374151; height: 42px; padding: 0 18px; border-radius: 8px;"
                        onclick="limpiarFormularioRecepcion()"
                    >
                        Cancelar
                    </button>
                    <button
                        type="submit"
                        class="btn"
                        style="background-color: #2264E5; border: none; color: #FFFFFF; height: 42px; padding: 0 20px; border-radius: 8px; font-weight: 600;"
                    >
                        Confirmar Recepción y Enviar al Taller
                    </button>
                </div>
            </div>
        </form>

        <!-- Sección inferior discreta: Recepciones recientes (REP) -->
        <section class="card" style="margin-top: 8px;">
            <form method="GET" action="{{ route('preventa.reparaciones') }}" class="toolbar">
                <div>
                    <div style="font-size: 15px; font-weight: 600; color: #172333;">Recepciones recientes (REP)</div>
                    <div style="font-size: 12px; color: #697586;">Consulta órdenes ingresadas a Taller y reimprime su comprobante.</div>
                </div>
                <div class="toolbar-filters">
                    <input
                        type="text"
                        name="buscar"
                        value="{{ request('buscar') }}"
                        class="input-control"
                        style="width: 240px;"
                        placeholder="Buscar REP, cliente o equipo..."
                    />
                    <select name="estado_tecnico" class="input-control" onchange="this.form.submit()">
                        <option value="">Estado Técnico: Todos</option>
                        @foreach ([
                            'Pendiente de Diagnóstico',
                            'En Diagnóstico',
                            'Pendiente de Autorización',
                            'En Reparación',
                            'Control de Calidad',
                            'Lista para Entrega',
                            'Preparada para Devolución',
                            'Derivada a RMA',
                        ] as $est)
                            <option value="{{ $est }}" @selected(request('estado_tecnico') === $est)>{{ $est }}</option>
                        @endforeach
                    </select>
                    <button type="submit" class="btn btn-secondary btn-sm">Filtrar</button>
                    @if (request()->hasAny(['buscar', 'estado_tecnico']))
                        <a href="{{ route('preventa.reparaciones') }}" class="btn btn-secondary btn-sm">Limpiar</a>
                    @endif
                </div>
            </form>

            <div class="table-responsive">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Código REP</th>
                            <th>Fecha</th>
                            <th>Cliente</th>
                            <th>Equipo</th>
                            <th>Est. Financiero</th>
                            <th>Est. Técnico</th>
                            <th>Est. Entrega</th>
                            <th style="text-align: right;">Comprobante</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($reparaciones as $rep)
                            <tr>
                                <td><span class="code-mono">{{ $rep->codigo_rep }}</span></td>
                                <td><span class="code-mono" style="font-size: 12px;">{{ $rep->fecha_ingreso->format('d/m/Y H:i') }}</span></td>
                                <td>
                                    <span class="cell-main">{{ $rep->cliente?->nombre_razon_social }}</span>
                                    <span class="cell-sub">CI/NIT: {{ $rep->cliente?->ci_nit }}</span>
                                </td>
                                <td style="max-width: 280px;">
                                    <span class="cell-main">{{ $rep->equipo_descripcion }}</span>
                                    <span class="cell-sub">{{ \Illuminate\Support\Str::limit($rep->falla_reportada, 65) }}</span>
                                </td>
                                <td>
                                    <span class="badge {{ in_array($rep->estado_financiero, ['Pagada', 'Sin Cargo'], true) ? 'badge-success' : 'badge-warning' }}">
                                        {{ $rep->estado_financiero }}
                                    </span>
                                </td>
                                <td>
                                    <span class="badge {{ $rep->estado_tecnico === 'Lista para Entrega' ? 'badge-success' : ($rep->estado_tecnico === 'Pendiente de Autorización' ? 'badge-warning' : 'badge-info') }}">
                                        {{ $rep->estado_tecnico }}
                                    </span>
                                </td>
                                <td>
                                    <span class="badge {{ $rep->estado_entrega === 'Pendiente' ? 'badge-neutral' : 'badge-success' }}">
                                        {{ $rep->estado_entrega }}
                                    </span>
                                </td>
                                <td style="text-align: right;">
                                    <a href="{{ route('preventa.reparaciones.comprobante', $rep->codigo_rep) }}" target="_blank" rel="noopener" class="btn btn-secondary btn-sm">
                                        Comprobante
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" style="text-align: center; padding: 28px; color: var(--text-muted);">
                                    No existen órdenes de reparación registradas todavía.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>

    <!-- MODAL CLIENTE RÁPIDO INLINE -->
    <div id="modalCliRapRep" class="modal-backdrop" onclick="if (event.target === this) this.classList.remove('open')">
        <div class="modal-card">
            <div class="modal-header">
                <div>
                    <h2 class="modal-title">Registrar Nuevo Cliente</h2>
                    <p class="cell-sub">Se guardará y quedará seleccionado automáticamente en esta recepción.</p>
                </div>
                <button type="button" class="modal-close" onclick="document.getElementById('modalCliRapRep').classList.remove('open')">×</button>
            </div>
            <div id="errCliRapRep" class="banner-danger" style="display: none; margin-bottom: 12px;"></div>
            <div style="display: flex; flex-direction: column; gap: 12px;">
                <div class="form-group">
                    <label class="form-label">Nombre completo o razón social *</label>
                    <input id="crr_nombre" type="text" class="input-control" placeholder="Ej. Luis Morales" />
                </div>
                <div class="form-grid-2">
                    <div class="form-group">
                        <label class="form-label">CI / NIT *</label>
                        <input id="crr_ci" type="text" class="input-control code-mono" placeholder="Ej. 1234567" />
                    </div>
                    <div class="form-group">
                        <label class="form-label">Teléfono / Celular</label>
                        <input id="crr_tel" type="text" class="input-control" placeholder="Ej. 77001122" />
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label">Correo electrónico (opcional)</label>
                    <input id="crr_correo" type="email" class="input-control" placeholder="cliente@correo.com" />
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" onclick="document.getElementById('modalCliRapRep').classList.remove('open')">Cancelar</button>
                    <button type="button" class="btn btn-primary" onclick="crearClienteRapidoRep()">Guardar y Seleccionar</button>
                </div>
            </div>
        </div>
    </div>

    <!-- MODAL ¡EQUIPO RECIBIDO CORRECTAMENTE! -->
    @if (session('rep_creada'))
        @php
            $repCreada = session('rep_creada');
        @endphp
        <div id="modalRepCreada" class="modal-backdrop open" onclick="if (event.target === this) this.classList.remove('open')">
            <div style="background-color: #FFFFFF; border: 1px solid #E5E9EF; border-radius: 16px; width: 100%; max-width: 520px; padding: 32px; box-shadow: 0 24px 60px rgba(15, 23, 42, 0.24); text-align: center;">
                <div style="width: 64px; height: 64px; border-radius: 9999px; background-color: #ECF8F1; color: #25815F; display: inline-flex; align-items: center; justify-content: center; margin-bottom: 18px;">
                    <svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <polyline points="20 6 9 17 4 12"></polyline>
                    </svg>
                </div>

                <h2 style="font-size: 24px; font-weight: 600; color: #172333; line-height: 1.25; margin-bottom: 10px;">
                    ¡Equipo Recibido Correctamente!
                </h2>

                <p style="font-size: 14px; color: #697586; line-height: 1.55; margin-bottom: 20px;">
                    Se generó la orden <strong class="code-mono" style="color: #172333;">{{ $repCreada['codigo_rep'] }}</strong>, vinculada al cliente seleccionado. El equipo quedó pendiente de diagnóstico y ya se encuentra disponible en el módulo del Técnico.
                </p>

                <!-- Caja resumen #F8FAFC -->
                <div style="background-color: #F8FAFC; border: 1px solid #E5E9EF; border-radius: 8px; padding: 20px; text-align: left; margin-bottom: 14px;">
                    <div style="display: flex; align-items: center; justify-content: space-between; gap: 12px; flex-wrap: wrap;">
                        <div>
                            <div style="font-size: 10.5px; font-weight: 700; color: #697586; letter-spacing: 0.6px; text-transform: uppercase;">
                                ORDEN DE SERVICIO TÉCNICO
                            </div>
                            <div class="code-mono" style="font-size: 20px; font-weight: 600; color: #172333; margin-top: 2px;">
                                {{ $repCreada['codigo_rep'] }}
                            </div>
                        </div>
                        <span style="padding: 5px 11px; border-radius: 9999px; background-color: #FFF8E8; color: #96651D; font-size: 11.5px; font-weight: 600;">
                            Pendiente de Diagnóstico
                        </span>
                    </div>

                    <div style="height: 1px; background-color: #E5E9EF; margin: 14px 0;"></div>

                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px;">
                        <div>
                            <div style="font-size: 11px; color: #697586;">Cliente</div>
                            <div style="font-size: 13px; font-weight: 600; color: #172333; margin-top: 2px;">{{ $repCreada['cliente'] }}</div>
                        </div>
                        <div>
                            <div style="font-size: 11px; color: #697586;">Equipo recibido</div>
                            <div style="font-size: 13px; font-weight: 600; color: #172333; margin-top: 2px;">{{ $repCreada['equipo'] }}</div>
                        </div>
                    </div>
                </div>

                <div style="display: inline-flex; align-items: center; justify-content: center; gap: 6px; font-size: 12px; color: #697586; margin-bottom: 22px;">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.77-3.77a6 6 0 0 1-7.94 7.94l-6.91 6.91a2.12 2.12 0 0 1-3-3l6.91-6.91a6 6 0 0 1 7.94-7.94l-3.76 3.76z"></path>
                    </svg>
                    <span>Destino: Taller de Servicio Técnico</span>
                </div>

                <div style="display: flex; flex-direction: column; gap: 10px;">
                    <a
                        href="{{ route('preventa.reparaciones.comprobante', $repCreada['codigo_rep']) }}"
                        target="_blank"
                        rel="noopener"
                        style="width: 100%; height: 44px; border-radius: 8px; background-color: #2264E5; color: #FFFFFF; font-size: 14px; font-weight: 600; text-decoration: none; display: inline-flex; align-items: center; justify-content: center; gap: 8px;"
                    >
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <polyline points="6 9 6 2 18 2 18 9"></polyline>
                            <path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"></path>
                            <rect x="6" y="14" width="12" height="8"></rect>
                        </svg>
                        <span>Imprimir Comprobante de Recepción (PDF)</span>
                    </a>

                    <button
                        type="button"
                        style="width: 100%; height: 44px; border-radius: 8px; background-color: #FFFFFF; border: 1px solid #D1D5DB; color: #374151; font-family: var(--font-sans); font-size: 14px; font-weight: 600; cursor: pointer;"
                        onclick="document.getElementById('modalRepCreada').classList.remove('open')"
                    >
                        Volver a Recepciones
                    </button>
                </div>
            </div>
        </div>
    @endif
@endsection

@push('scripts')
<script>
    const clientesMap = {!! json_encode($clientesJsMap, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!};

    function seleccionarTipoEquipo(tipo) {
        document.getElementById('rep_tipo_equipo').value = tipo;
        document.querySelectorAll('.rep-type-card').forEach(btn => {
            btn.classList.toggle('active', btn.dataset.tipo === tipo);
        });
        actualizarResumenEnVivo();
    }

    function actualizarResumenEnVivo() {
        const idCli = document.getElementById('rep_id_cliente')?.value || '';
        const cli = clientesMap[idCli] || null;

        document.getElementById('cs_nombre').textContent = cli ? cli.nombre : '—';
        document.getElementById('cs_ci').textContent = cli ? `${cli.tipo_documento}: ${cli.ci_nit}` : '—';
        document.getElementById('cs_tel').textContent = cli ? cli.telefono : '—';
        document.getElementById('cs_correo').textContent = cli ? cli.correo : '—';

        document.getElementById('sum_cliente_nombre').textContent = cli ? cli.nombre : 'Sin seleccionar';
        document.getElementById('sum_cliente_meta').textContent = cli
            ? `${cli.ci_nit} · ${cli.telefono}`
            : 'Selecciona un cliente registrado';

        const tipo = document.getElementById('rep_tipo_equipo')?.value || 'PC de escritorio';
        const marca = (document.getElementById('rep_marca')?.value || '').trim();
        const modelo = (document.getElementById('rep_modelo')?.value || '').trim();
        const sn = (document.getElementById('rep_sn')?.value || '').trim();
        const falla = (document.getElementById('rep_falla')?.value || '').trim();

        const equipoTexto = (marca || modelo)
            ? `${tipo} · ${[marca, modelo].filter(Boolean).join(' ')}`
            : `${tipo} · Sin especificar`;
        document.getElementById('sum_equipo').textContent = equipoTexto;
        document.getElementById('sum_sn').textContent = `S/N: ${sn || 'No disponible'}`;
        document.getElementById('sum_falla').textContent = falla
            ? `"${falla}"`
            : '"Sin descripción registrada todavía."';
    }

    function limpiarFormularioRecepcion() {
        const form = document.getElementById('formRecepcionRep');
        if (form) form.reset();
        seleccionarTipoEquipo('PC de escritorio');
        actualizarResumenEnVivo();
    }

    function abrirModalCliRapRep() {
        document.getElementById('errCliRapRep').style.display = 'none';
        document.getElementById('modalCliRapRep').classList.add('open');
    }

    async function crearClienteRapidoRep() {
        const err = document.getElementById('errCliRapRep');
        err.style.display = 'none';

        try {
            const resp = await fetch("{{ route('preventa.clientes.rapido') }}", {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                },
                body: JSON.stringify({
                    nombre_razon_social: document.getElementById('crr_nombre').value,
                    ci_nit: document.getElementById('crr_ci').value,
                    telefono: document.getElementById('crr_tel').value,
                    correo: document.getElementById('crr_correo').value,
                }),
            });

            const data = await resp.json();
            if (!resp.ok) {
                err.textContent = data?.errors ? Object.values(data.errors)[0][0] : 'Error al registrar cliente.';
                err.style.display = 'block';
                return;
            }

            const c = data.cliente;
            clientesMap[String(c.id_cliente)] = {
                id_cliente: c.id_cliente,
                nombre: c.nombre_razon_social,
                tipo_documento: c.tipo_documento || 'CI',
                ci_nit: c.ci_nit,
                telefono: c.telefono || '—',
                correo: c.correo || '—',
            };

            const sel = document.getElementById('rep_id_cliente');
            const opt = document.createElement('option');
            opt.value = c.id_cliente;
            opt.textContent = `${c.nombre_razon_social} · ${c.tipo_documento || 'CI'}: ${c.ci_nit}`;
            opt.selected = true;
            sel.appendChild(opt);

            document.getElementById('crr_nombre').value = '';
            document.getElementById('crr_ci').value = '';
            document.getElementById('crr_tel').value = '';
            document.getElementById('crr_correo').value = '';
            document.getElementById('modalCliRapRep').classList.remove('open');
            actualizarResumenEnVivo();
        } catch (e) {
            err.textContent = 'No se pudo conectar con el servidor.';
            err.style.display = 'block';
        }
    }

    // Inicializar estado en vivo
    actualizarResumenEnVivo();
</script>
@endpush
