@extends('layouts.app')

@section('title', 'Resumen General — Administrador | InfoMeta')
@section('breadcrumb-parent', 'Panel de Administrador')
@section('breadcrumb-current', 'Resumen general')

@section('content')
    <div class="page-header">
        <div class="page-title-group">
            <span class="page-eyebrow">Administración y Control Interno</span>
            <h1 class="page-title">Resumen General del Sistema</h1>
            <p class="page-subtitle">
                Monitoreo de cuentas institucionales, catálogo e inventario, alertas de stock y tasa de cambio diaria.
            </p>
        </div>
        <div class="header-actions">
            <a href="{{ route('admin.compras') }}" class="btn btn-secondary">Compras (CU-11)</a>
            <a href="{{ route('admin.catalogo') }}" class="btn btn-primary">Catálogo e Inventario (CU-10)</a>
        </div>
    </div>

    <section class="kpi-grid">
        <div class="kpi-card">
            <div class="kpi-info">
                <span class="kpi-label">Productos en catálogo</span>
                <span class="kpi-value">{{ $totalProductosActivos }}</span>
                <span class="kpi-meta positive">
                    {{ $unidadesDisponibles }} unidades disponibles · {{ $totalCategorias }} categorías
                </span>
            </div>
            <div class="kpi-icon blue">CAT</div>
        </div>

        <div class="kpi-card">
            <div class="kpi-info">
                <span class="kpi-label">Alertas de stock bajo</span>
                <span class="kpi-value" style="color: {{ $productosStockBajo > 0 ? 'var(--warning-accent)' : 'var(--text-primary)' }};">
                    {{ $productosStockBajo }}
                </span>
                <span class="kpi-meta {{ $productosStockBajo > 0 ? 'warning' : 'positive' }}">
                    {{ $productosStockBajo > 0 ? 'Productos en o debajo del stock mínimo' : 'Todos los productos en nivel óptimo' }}
                </span>
            </div>
            <div class="kpi-icon amber">MIN</div>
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
    </section>

    <section class="kpi-grid">
        <div class="kpi-card">
            <div class="kpi-info">
                <span class="kpi-label">Usuarios activos</span>
                <span class="kpi-value">{{ $usuariosActivos }}</span>
                <span class="kpi-meta positive">
                    {{ $totalUsuarios }} registrados · {{ $usuariosInactivos }} inactivos
                </span>
            </div>
            <div class="kpi-icon blue">USR</div>
        </div>

        <div class="kpi-card">
            <div class="kpi-info">
                <span class="kpi-label">Plazo de reserva activo</span>
                <span class="kpi-value">{{ $tasaVigente?->plazo_reserva_minutos ?? 120 }} min</span>
                <span class="kpi-meta">Vigencia para confirmación en Caja</span>
            </div>
            <div class="kpi-icon amber">RES</div>
        </div>

        <div class="kpi-card">
            <div class="kpi-info">
                <span class="kpi-label">Accesos rápidos</span>
                <div style="display: flex; gap: 8px; margin-top: 6px; flex-wrap: wrap;">
                    <a href="{{ route('admin.usuarios.index') }}" class="btn btn-secondary btn-sm">Usuarios</a>
                    <a href="{{ route('admin.tasa-cambio.index') }}" class="btn btn-secondary btn-sm">Tasa Cambio</a>
                    <a href="{{ route('admin.proveedores.index') }}" class="btn btn-secondary btn-sm">Proveedores</a>
                </div>
            </div>
            <div class="kpi-icon green">ADM</div>
        </div>
    </section>

    @if (! $tasaHoy)
        <div class="banner-warning">
            <strong>Tasa diaria pendiente (RN-09):</strong> Aún no se ha fijado la tasa de cambio oficial para la fecha de hoy ({{ now()->format('d/m/Y') }}).
            <a href="{{ route('admin.tasa-cambio.index') }}" style="color: inherit; font-weight: 700; text-decoration: underline;">Configurar ahora</a>.
        </div>
    @else
        <div class="banner-info">
            <strong>Parámetros bloqueados para hoy ({{ $tasaHoy->fecha->format('d/m/Y') }}):</strong>
            Tasa USD <span class="code-mono">Bs. {{ number_format((float) $tasaHoy->tasa_usd, 2) }}</span> (Preventa y Caja en solo lectura) ·
            Tasa USDT <span class="code-mono">Bs. {{ number_format((float) $tasaHoy->tasa_usdt, 2) }}</span> (exclusiva para Compras CU-11) ·
            Plazo de reserva <span class="code-mono">{{ $tasaHoy->plazo_reserva_minutos }} min</span>.
        </div>
    @endif
@endsection
