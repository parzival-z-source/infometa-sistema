@extends('layouts.app')

@section('title', 'Reportes y Auditoría — InfoMeta')
@section('breadcrumb-parent', 'Panel de Administrador')
@section('breadcrumb-current', 'Reportes y Auditoría')

@section('content')
    @php
        use Illuminate\Support\Str;

        $mesesCortos = ['ene', 'feb', 'mar', 'abr', 'may', 'jun', 'jul', 'ago', 'sep', 'oct', 'nov', 'dic'];
        $ahora = now();
        $ultimaActualizacion = $ahora->format('d') . ' ' . $mesesCortos[(int) $ahora->format('n') - 1] . ' ' . $ahora->format('Y') . ', ' . $ahora->format('H:i');
        $fechaHoyIso = now()->toDateString();
    @endphp

    <style>
        .aud-page {
            display: flex;
            flex-direction: column;
            gap: 20px;
        }

        .aud-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 16px;
            flex-wrap: wrap;
        }

        .aud-title {
            font-size: 28px;
            font-weight: 700;
            color: #172333;
            letter-spacing: -0.02em;
            line-height: 1.2;
        }

        .aud-subtitle {
            margin-top: 4px;
            font-size: 13px;
            color: #697586;
            line-height: 1.5;
        }

        .aud-header-actions {
            display: flex;
            align-items: center;
            gap: 10px;
            flex-wrap: wrap;
        }

        .aud-btn-white {
            height: 40px;
            padding: 0 14px;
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
            transition: background-color 0.15s ease;
        }

        .aud-btn-white:hover {
            background-color: #F8FAFC;
        }

        .aud-btn-blue {
            height: 40px;
            padding: 0 16px;
            border-radius: 8px;
            border: none;
            background-color: #2563EB;
            color: #FFFFFF;
            font-size: 13px;
            font-weight: 600;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            cursor: pointer;
            font-family: inherit;
            transition: background-color 0.15s ease;
        }

        .aud-btn-blue:hover {
            background-color: #1D4ED8;
        }

        /* Filtros de consulta */
        .aud-filter-card {
            background-color: #FFFFFF;
            border: 1px solid #E5E9EF;
            border-radius: 12px;
            padding: 14px 18px;
        }

        .aud-filter-head {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 10px;
            margin-bottom: 10px;
        }

        .aud-filter-title {
            font-size: 13px;
            font-weight: 600;
            color: #172333;
        }

        .aud-reset-link {
            font-size: 12px;
            font-weight: 600;
            color: #2563EB;
            text-decoration: none;
            white-space: nowrap;
        }

        .aud-reset-link:hover {
            text-decoration: underline;
        }

        .aud-filter-grid {
            display: grid;
            grid-template-columns: 150px 150px 1fr 1fr auto;
            gap: 10px;
            align-items: end;
        }

        .aud-field {
            display: flex;
            flex-direction: column;
            gap: 4px;
            min-width: 0;
        }

        .aud-field-label {
            font-size: 11.5px;
            font-weight: 500;
            color: #475569;
            white-space: nowrap;
        }

        .aud-input,
        .aud-select {
            width: 100%;
            height: 38px;
            padding: 0 10px;
            border: 1px solid #D1D5DB;
            border-radius: 8px;
            background-color: #FFFFFF;
            color: #172333;
            font-size: 12.5px;
            font-family: inherit;
        }

        .aud-input:focus,
        .aud-select:focus {
            outline: none;
            border-color: #2563EB;
        }

        .aud-filter-submit {
            display: flex;
            align-items: flex-end;
        }

        .aud-btn-apply {
            height: 38px;
            padding: 0 18px;
            border-radius: 8px;
            border: none;
            background-color: #2563EB;
            color: #FFFFFF;
            font-size: 12.5px;
            font-weight: 600;
            font-family: inherit;
            cursor: pointer;
            white-space: nowrap;
        }

        .aud-btn-apply:hover {
            background-color: #1D4ED8;
        }

        /* Tarjetas de tablas */
        .aud-card {
            background-color: #FFFFFF;
            border: 1px solid #E5E9EF;
            border-radius: 12px;
            overflow: hidden;
        }

        .aud-card-header {
            padding: 16px 20px;
            border-bottom: 1px solid #E5E9EF;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
            flex-wrap: wrap;
        }

        .aud-card-head-left {
            display: flex;
            align-items: center;
            gap: 10px;
            flex-wrap: wrap;
        }

        .aud-card-title {
            font-size: 15px;
            font-weight: 600;
            color: #172333;
        }

        .aud-card-sub {
            font-size: 11.5px;
            color: #697586;
            margin-top: 2px;
        }

        .aud-total-pill {
            padding: 3px 10px;
            border-radius: 999px;
            background-color: #EFF6FF;
            color: #1D4ED8;
            font-size: 12px;
            font-weight: 700;
        }

        .aud-summary-line {
            font-size: 12px;
            color: #697586;
        }

        .aud-readonly-pill {
            padding: 5px 11px;
            border-radius: 999px;
            background-color: #ECFDF3;
            color: #167647;
            font-size: 11.5px;
            font-weight: 600;
            white-space: nowrap;
        }

        .aud-table-wrap {
            width: 100%;
            overflow-x: auto;
        }

        .aud-table {
            width: 100%;
            border-collapse: collapse;
            min-width: 960px;
        }

        .aud-table.tc-table {
            min-width: 720px;
        }

        .aud-table thead th {
            background-color: #F8FAFC;
            color: #697586;
            font-size: 11px;
            font-weight: 600;
            padding: 12px 16px;
            border-bottom: 1px solid #E5E9EF;
            text-align: left;
            white-space: nowrap;
        }

        .aud-table tbody td {
            padding: 13px 16px;
            border-bottom: 1px solid #EEF2F6;
            vertical-align: middle;
        }

        .aud-table tbody tr:last-child td {
            border-bottom: none;
        }

        .aud-table tbody tr:hover {
            background-color: #FAFBFD;
        }

        .aud-cell-main {
            display: block;
            font-size: 12.5px;
            font-weight: 600;
            color: #172333;
            line-height: 1.35;
        }

        .aud-cell-user {
            display: block;
            font-size: 12.5px;
            font-weight: 500;
            color: #172333;
            line-height: 1.35;
        }

        .aud-cell-sub {
            display: block;
            font-size: 11px;
            color: #697586;
            margin-top: 2px;
        }

        .aud-mono {
            font-family: var(--font-mono);
        }

        .aud-action-pill {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            padding: 4px 10px;
            border-radius: 999px;
            font-size: 11.5px;
            font-weight: 600;
            white-space: nowrap;
        }

        .aud-action-pill.salida {
            background-color: #FEF2F2;
            color: #B91C1C;
        }

        .aud-action-pill.entrada {
            background-color: #ECFDF3;
            color: #157448;
        }

        .aud-action-pill.reserva {
            background-color: #FFF8EB;
            color: #96651D;
        }

        .aud-action-pill.rma {
            background-color: #F3E8FF;
            color: #7E22CE;
        }

        .aud-action-pill.ajuste {
            background-color: #F1F5F9;
            color: #475569;
        }

        .aud-qty {
            font-size: 13px;
            font-weight: 700;
            font-family: var(--font-mono);
            white-space: nowrap;
        }

        .aud-qty.neg {
            color: #B91C1C;
        }

        .aud-qty.pos {
            color: #157448;
        }

        .aud-qty.res {
            color: #96651D;
        }

        .aud-qty.rma {
            color: #7E22CE;
        }

        .aud-just-text {
            display: block;
            font-size: 12px;
            color: #334155;
            line-height: 1.4;
            max-width: 280px;
        }

        .aud-doc-code {
            display: inline-block;
            margin-top: 3px;
            font-size: 11px;
            font-weight: 600;
            font-family: var(--font-mono);
            color: #2563EB;
        }

        .aud-doc-code.neutral {
            color: #475569;
        }

        .aud-ver-btn {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            height: 30px;
            padding: 0 11px;
            border-radius: 6px;
            background-color: #F1F5F9;
            color: #374151;
            font-size: 12px;
            font-weight: 600;
            text-decoration: none;
            transition: background-color 0.15s ease, color 0.15s ease;
            white-space: nowrap;
        }

        .aud-ver-btn:hover {
            background-color: #2563EB;
            color: #FFFFFF;
        }

        /* Pie de tabla y paginación */
        .aud-table-footer {
            padding: 15px 20px;
            border-top: 1px solid #E5E9EF;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
            flex-wrap: wrap;
        }

        .aud-footer-info {
            font-size: 12.5px;
            color: #697586;
        }

        .aud-pagination {
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }

        .aud-page-btn {
            min-width: 32px;
            height: 32px;
            padding: 0 10px;
            border-radius: 6px;
            border: 1px solid #E5E9EF;
            background-color: #FFFFFF;
            color: #374151;
            font-size: 12.5px;
            font-weight: 500;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }

        .aud-page-btn:hover {
            background-color: #F8FAFC;
        }

        .aud-page-btn.active {
            background-color: #172333;
            border-color: #172333;
            color: #FFFFFF;
            font-weight: 600;
        }

        .aud-page-btn.disabled {
            opacity: 0.45;
            pointer-events: none;
        }

        /* Tasa de cambio pills */
        .tc-badge {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 4px 10px;
            border-radius: 999px;
            font-size: 11.5px;
            font-weight: 600;
            white-space: nowrap;
        }

        .tc-badge.vigente {
            background-color: #ECFDF3;
            color: #157448;
        }

        .tc-badge.historico {
            background-color: #F1F5F9;
            color: #475569;
        }

        .aud-timestamp {
            text-align: right;
            font-size: 12.5px;
            color: #697586;
        }

        @media (max-width: 1024px) {
            .aud-filter-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
            .aud-filter-submit {
                grid-column: 1 / -1;
            }
            .aud-btn-apply {
                width: 100%;
            }
        }

        @media (max-width: 600px) {
            .aud-filter-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>

    <div class="aud-page">
        <!-- Encabezado -->
        <header class="aud-header">
            <div>
                <h1 class="aud-title">Bitácora de Auditoría de Inventario</h1>
                <p class="aud-subtitle">
                    Registro inalterable de movimientos, responsables y documentos de origen (solo lectura).
                </p>
            </div>
            <div class="aud-header-actions">
                <a href="{{ route('admin.auditoria.exportar-bitacora', request()->query()) }}" class="aud-btn-white">
                    <span>↓ Exportar CSV</span>
                </a>
                <a href="{{ route('admin.auditoria.exportar-pdf', request()->query()) }}" target="_blank" rel="noopener" class="aud-btn-blue">
                    <span>↓ Exportar Reporte PDF</span>
                </a>
            </div>
        </header>

        <!-- Tarjeta Filtros de consulta -->
        <section class="aud-filter-card">
            <div class="aud-filter-head">
                <span class="aud-filter-title">Filtros de consulta</span>
                <a href="{{ route('admin.auditoria') }}" class="aud-reset-link">Restablecer</a>
            </div>

            <form method="GET" action="{{ route('admin.auditoria') }}" class="aud-filter-grid">
                <div class="aud-field">
                    <label for="filtro_desde" class="aud-field-label">Desde</label>
                    <input
                        id="filtro_desde"
                        type="date"
                        name="fecha_desde"
                        value="{{ $fechaDesde }}"
                        class="aud-input"
                        aria-label="Fecha desde"
                    />
                </div>

                <div class="aud-field">
                    <label for="filtro_hasta" class="aud-field-label">Hasta</label>
                    <input
                        id="filtro_hasta"
                        type="date"
                        name="fecha_hasta"
                        value="{{ $fechaHasta }}"
                        class="aud-input"
                        aria-label="Fecha hasta"
                    />
                </div>

                <div class="aud-field">
                    <label for="filtro_usuario" class="aud-field-label">Usuario responsable</label>
                    <select id="filtro_usuario" name="id_usuario" class="aud-select">
                        <option value="">Todos los usuarios</option>
                        @foreach ($usuarios as $u)
                            <option value="{{ $u->id_usuario }}" @selected((string) $usuarioFiltro === (string) $u->id_usuario)>
                                {{ $u->nombre_completo }} ({{ $u->rol?->nombre ?? 'Sin rol' }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="aud-field">
                    <label for="filtro_tipo" class="aud-field-label">Tipo de movimiento</label>
                    <select id="filtro_tipo" name="tipo_movimiento" class="aud-select">
                        <option value="">Todos los movimientos</option>
                        <option value="Entrada de Stock" @selected($tipoFiltro === 'Entrada de Stock')>Entrada de Stock</option>
                        <option value="Salida de Stock" @selected($tipoFiltro === 'Salida de Stock')>Salida de Stock</option>
                        <option value="Reserva de Stock" @selected($tipoFiltro === 'Reserva de Stock')>Reserva de Stock</option>
                        <option value="Cuarentena RMA" @selected($tipoFiltro === 'Cuarentena RMA')>Cuarentena RMA</option>
                        <option value="Ajuste de Inventario" @selected($tipoFiltro === 'Ajuste de Inventario' || $tipoFiltro === 'Ajuste / Consumo Interno')>Ajuste de Inventario</option>
                        <option value="Reembolso" @selected($tipoFiltro === 'Reembolso')>Reembolso</option>
                    </select>
                </div>

                <div class="aud-filter-submit">
                    <button type="submit" class="aud-btn-apply">Aplicar filtros</button>
                </div>
            </form>
        </section>

        <!-- Tarjeta 1: Movimientos registrados -->
        <section class="aud-card">
            <div class="aud-card-header">
                <div class="aud-card-head-left">
                    <h2 class="aud-card-title">Movimientos registrados</h2>
                    <span class="aud-total-pill">{{ $movimientos->total() }}</span>
                    <span class="aud-summary-line">
                        {{ $resumenFiltros['entradas'] }} entradas · {{ $resumenFiltros['reservas'] }} reservas · {{ $resumenFiltros['salidas'] }} salidas · {{ $resumenFiltros['cuarentena'] }} cuarentena RMA
                    </span>
                </div>
                <span class="aud-readonly-pill">Solo lectura · Inalterable</span>
            </div>

            <div class="aud-table-wrap">
                <table class="aud-table">
                    <thead>
                        <tr>
                            <th>Fecha / ID</th>
                            <th>Responsable / Rol</th>
                            <th>Acción Realizada</th>
                            <th>Producto Afectado</th>
                            <th style="text-align: center;">Cant.</th>
                            <th>Justificación / Documento</th>
                            <th style="text-align: right;">Detalle</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($movimientos as $mov)
                            @php
                                $idTexto = str_pad((string) $mov->id_movimiento, 5, '0', STR_PAD_LEFT);
                                $esHoy = $mov->fecha_hora && $mov->fecha_hora->toDateString() === $fechaHoyIso;
                                $fechaTexto = $mov->fecha_hora
                                    ? ($esHoy
                                        ? 'Hoy ' . $mov->fecha_hora->format('H:i')
                                        : $mov->fecha_hora->format('d') . ' ' . $mesesCortos[(int) $mov->fecha_hora->format('n') - 1] . ' ' . $mov->fecha_hora->format('Y') . ' · ' . $mov->fecha_hora->format('H:i'))
                                    : '—';

                                $accionClase = match ($mov->tipo_movimiento) {
                                    'Salida de Stock' => 'salida',
                                    'Entrada de Stock' => 'entrada',
                                    'Reserva de Stock' => 'reserva',
                                    'Cuarentena RMA' => 'rma',
                                    default => 'ajuste',
                                };

                                $accionTexto = match ($mov->tipo_movimiento) {
                                    'Salida de Stock' => '↗ Salida de Stock',
                                    'Entrada de Stock' => '↙ Entrada de Stock',
                                    'Reserva de Stock' => '◷ Reserva de Stock',
                                    'Cuarentena RMA' => '⊘ Cuarentena RMA',
                                    default => '⇄ Ajuste de Inventario',
                                };

                                $var = (int) $mov->cantidad_variacion;
                                if ($mov->tipo_movimiento === 'Reserva de Stock') {
                                    $cantTexto = abs($var) . ' uds.';
                                    $cantClase = 'res';
                                } elseif ($mov->tipo_movimiento === 'Cuarentena RMA') {
                                    $cantTexto = abs($var) . ' uds.';
                                    $cantClase = 'rma';
                                } elseif ($var > 0) {
                                    $cantTexto = '+' . $var;
                                    $cantClase = 'pos';
                                } else {
                                    $cantTexto = (string) $var;
                                    $cantClase = 'neg';
                                }

                                $docEsOficial = preg_match('/^(ORD|SAL|COM|ING|REP|RMA|AUT)-/i', (string) $mov->documento_origen) === 1;
                            @endphp
                            <tr>
                                <td>
                                    <span class="aud-cell-main">{{ $fechaTexto }}</span>
                                    <span class="aud-cell-sub aud-mono">ID {{ $idTexto }}</span>
                                </td>
                                <td>
                                    <span class="aud-cell-user">{{ $mov->usuario?->nombre_completo ?? 'Sistema' }}</span>
                                    <span class="aud-cell-sub">{{ $mov->rol_activo }}</span>
                                </td>
                                <td>
                                    <span class="aud-action-pill {{ $accionClase }}">{{ $accionTexto }}</span>
                                </td>
                                <td>
                                    <span class="aud-cell-main">{{ $mov->producto?->nombre ?? $mov->sku }}</span>
                                    <span class="aud-cell-sub aud-mono">{{ $mov->sku }}</span>
                                </td>
                                <td style="text-align: center;">
                                    <span class="aud-qty {{ $cantClase }}">{{ $cantTexto }}</span>
                                </td>
                                <td>
                                    <div class="aud-just-text">
                                        <x-texto-estructurado :texto="Str::limit((string) $mov->justificacion, 120)" :compacto="true" />
                                    </div>
                                    <span class="aud-doc-code {{ $docEsOficial ? '' : 'neutral' }}">{{ $mov->documento_origen }}</span>
                                </td>
                                <td style="text-align: right;">
                                    <a href="{{ route('admin.auditoria.show', $mov->id_movimiento) }}" class="aud-ver-btn">
                                        Ver ›
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" style="text-align: center; padding: 36px 20px; color: #697586; font-size: 13px;">
                                    No se encontraron movimientos registrados con los filtros aplicados.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="aud-table-footer">
                <span class="aud-footer-info">
                    Mostrando {{ $movimientos->firstItem() ?? 0 }}–{{ $movimientos->lastItem() ?? 0 }} de {{ $movimientos->total() }} movimientos
                </span>

                <div class="aud-pagination">
                    <a
                        href="{{ $movimientos->previousPageUrl() ?: '#' }}"
                        class="aud-page-btn {{ $movimientos->onFirstPage() ? 'disabled' : '' }}"
                    >
                        Anterior
                    </a>

                    @php
                        $pagAct = $movimientos->currentPage();
                        $pagUlt = max(1, $movimientos->lastPage());
                        $pagIni = max(1, $pagAct - 2);
                        $pagFin = min($pagUlt, $pagAct + 2);
                    @endphp

                    @for ($p = $pagIni; $p <= $pagFin; $p++)
                        <a href="{{ $movimientos->url($p) }}" class="aud-page-btn {{ $p === $pagAct ? 'active' : '' }}">
                            {{ $p }}
                        </a>
                    @endfor

                    <a
                        href="{{ $movimientos->nextPageUrl() ?: '#' }}"
                        class="aud-page-btn {{ ! $movimientos->hasMorePages() ? 'disabled' : '' }}"
                    >
                        Siguiente
                    </a>
                </div>
            </div>
        </section>

        <!-- Tarjeta 2: Historial de Fluctuación Cambiaria -->
        <section class="aud-card">
            <div class="aud-card-header">
                <div>
                    <h2 class="aud-card-title">Historial de Fluctuación Cambiaria</h2>
                    <p class="aud-card-sub">
                        Tasas fijadas diariamente por Administración. Cada transacción conserva su tasa histórica.
                    </p>
                </div>
            </div>

            <div class="aud-table-wrap">
                <table class="aud-table tc-table">
                    <thead>
                        <tr>
                            <th>Fecha y Hora</th>
                            <th>Tasa USD (Físico)</th>
                            <th>Tasa USDT (Digital)</th>
                            <th>Usuario Responsable</th>
                            <th style="text-align: right;">Estado</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($tasasCambio as $tasa)
                            @php
                                $esVigenteHoy = $tasa->fecha && $tasa->fecha->toDateString() === $fechaHoyIso && $tasa->estado === 'Vigente · Bloqueada';
                                $fechaTc = $tasa->fecha
                                    ? $tasa->fecha->format('d') . ' ' . $mesesCortos[(int) $tasa->fecha->format('n') - 1] . ' ' . $tasa->fecha->format('Y')
                                    : '—';
                                $horaTc = $tasa->hora_registro ? substr((string) $tasa->hora_registro, 0, 5) : '—';
                            @endphp
                            <tr>
                                <td>
                                    <span class="aud-cell-main">{{ $fechaTc }}</span>
                                    <span class="aud-cell-sub">{{ $horaTc }} · BOT</span>
                                </td>
                                <td>
                                    <span class="aud-cell-main aud-mono">Bs. {{ number_format((float) $tasa->tasa_usd, 2, ',', '.') }}</span>
                                </td>
                                <td>
                                    <span class="aud-cell-main aud-mono">Bs. {{ number_format((float) $tasa->tasa_usdt, 2, ',', '.') }}</span>
                                </td>
                                <td>
                                    <span class="aud-cell-user">{{ $tasa->administrador?->nombre_completo ?? 'Administrador' }}</span>
                                </td>
                                <td style="text-align: right;">
                                    @if ($esVigenteHoy)
                                        <span class="tc-badge vigente">● Vigente · Bloqueada</span>
                                    @else
                                        <span class="tc-badge historico">Histórico</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" style="text-align: center; padding: 28px 20px; color: #697586; font-size: 13px;">
                                    Aún no existen tasas de cambio registradas en el historial.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        <!-- Pie de página -->
        <div class="aud-timestamp">
            Última actualización: {{ $ultimaActualizacion }} · Hora de Bolivia (BOT)
        </div>
    </div>
@endsection
