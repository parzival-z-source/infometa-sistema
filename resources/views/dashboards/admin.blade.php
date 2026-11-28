@extends('layouts.app')

@section('title', 'Resumen General — Administrador | InfoMeta')
@section('breadcrumb-parent', 'Panel de Administrador')
@section('breadcrumb-current', 'Resumen general')

@section('content')
    <div class="page-header">
        <div class="page-title-group">
            <span class="page-eyebrow">Administración y Control Interno V1.0</span>
            <h1 class="page-title">Resumen General del Sistema</h1>
            <p class="page-subtitle">
                Indicadores operativos en tiempo real: recaudación del mes, alertas de inventario, garantías RMA y autorizaciones excepcionales.
            </p>
        </div>
        <div class="header-actions">
            <a href="{{ route('admin.auditoria') }}" class="btn btn-secondary">Reportes y Bitácora (CU-20)</a>
            <a href="{{ route('admin.autorizaciones') }}" class="btn btn-primary">
                Autorizaciones ({{ $autorizacionesPendientes }})
            </a>
        </div>
    </div>

    <section class="kpi-grid">
        <div class="kpi-card">
            <div class="kpi-info">
                <span class="kpi-label">Recaudación neta del mes</span>
                <span class="kpi-value">Bs. {{ number_format($ventasMesBs, 2) }}</span>
                <span class="kpi-meta positive">Cobros menos reembolsos ({{ now()->format('m/Y') }})</span>
            </div>
            <div class="kpi-icon green">BS</div>
        </div>

        <div class="kpi-card">
            <div class="kpi-info">
                <span class="kpi-label">Alertas de stock bajo</span>
                <span class="kpi-value" style="color: {{ $productosStockBajo > 0 ? 'var(--warning-accent)' : 'var(--text-primary)' }};">
                    {{ $productosStockBajo }}
                </span>
                <span class="kpi-meta {{ $productosStockBajo > 0 ? 'warning' : 'positive' }}">
                    De {{ $totalProductosActivos }} productos activos ({{ $unidadesDisponibles }} u. disp.)
                </span>
            </div>
            <div class="kpi-icon amber">MIN</div>
        </div>

        <div class="kpi-card">
            <div class="kpi-info">
                <span class="kpi-label">Autorizaciones pendientes</span>
                <span class="kpi-value" style="color: {{ $autorizacionesPendientes > 0 ? 'var(--warning-accent)' : 'var(--text-primary)' }};">
                    {{ $autorizacionesPendientes }}
                </span>
                <span class="kpi-meta {{ $autorizacionesPendientes > 0 ? 'warning' : '' }}">
                    Ajustes, consumos internos, reembolsos y RMA
                </span>
            </div>
            <div class="kpi-icon blue">AUT</div>
        </div>
    </section>

    <section class="kpi-grid">
        <div class="kpi-card">
            <div class="kpi-info">
                <span class="kpi-label">Expedientes RMA activos</span>
                <span class="kpi-value">{{ $rmasActivos }}</span>
                <span class="kpi-meta">En cuarentena, proveedor o resueltos</span>
            </div>
            <div class="kpi-icon amber">RMA</div>
        </div>

        <div class="kpi-card">
            <div class="kpi-info">
                <span class="kpi-label">Tasa USD / USDT de hoy</span>
                @if ($tasaHoy)
                    <span class="kpi-value" style="font-size: 22px;">
                        Bs. {{ number_format((float) $tasaHoy->tasa_usd, 2) }}
                        <span style="font-size: 14px; color: var(--text-muted); font-weight: 600;">
                            / {{ number_format((float) $tasaHoy->tasa_usdt, 2) }}
                        </span>
                    </span>
                    <span class="kpi-meta positive">Plazo reserva: {{ $tasaHoy->plazo_reserva_minutos }} min</span>
                @else
                    <span class="kpi-value" style="font-size: 20px; color: var(--warning-accent);">Sin fijar hoy</span>
                    <span class="kpi-meta warning">Requiere registro diario en CU-14</span>
                @endif
            </div>
            <div class="kpi-icon green">TC</div>
        </div>

        <div class="kpi-card">
            <div class="kpi-info">
                <span class="kpi-label">Usuarios activos</span>
                <span class="kpi-value">{{ $usuariosActivos }}</span>
                <span class="kpi-meta">{{ $totalUsuarios }} cuentas · {{ $totalCategorias }} categorías</span>
            </div>
            <div class="kpi-icon blue">USR</div>
        </div>
    </section>

    @if (! $tasaHoy)
        <div class="banner-warning">
            <strong>Tasa diaria pendiente (RN-09):</strong> Aún no se ha fijado la tasa de cambio oficial para hoy ({{ now()->format('d/m/Y') }}).
            <a href="{{ route('admin.tasa-cambio.index') }}" style="color: inherit; font-weight: 700; text-decoration: underline;">Configurar ahora</a>.
        </div>
    @else
        <div class="banner-info">
            <strong>Control interno V1.0 operativo:</strong> Todos los módulos transaccionales (Catálogo, Compras/Ingresos, RMA, Autorizaciones, SOP y Bitácora Inmutable) se encuentran activos sin privilegios cruzados.
        </div>
    @endif
@endsection
