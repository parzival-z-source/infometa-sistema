@extends('layouts.app')

@section('title', 'Panel Preventa — Asesor de Ventas | InfoMeta')
@section('breadcrumb-parent', 'Panel de Preventa')
@section('breadcrumb-current', 'Panel Preventa')

@section('content')
    <div class="page-header">
        <div class="page-title-group">
            <span class="page-eyebrow">Ventas, Cotizaciones y Mostrador</span>
            <h1 class="page-title">Panel de Asesor de Ventas</h1>
            <p class="page-subtitle">
                Gestión de clientes, buscador de catálogo con sustitutos, armado de PCs y emisión de órdenes con reserva ACID.
            </p>
        </div>
        <div class="header-actions">
            <a href="{{ route('preventa.catalogo') }}" class="btn btn-secondary">Buscar en Catálogo</a>
            <a href="{{ route('preventa.cotizaciones.create') }}" class="btn btn-primary">+ Nueva Cotización</a>
        </div>
    </div>

    <!-- KPIs principales -->
    <section class="kpi-grid">
        <div class="kpi-card">
            <div class="kpi-info">
                <span class="kpi-label">Cotizaciones en borrador</span>
                <span class="kpi-value">{{ $cotizacionesBorrador }}</span>
                <span class="kpi-meta">Listas para editar o confirmar (CU-02)</span>
            </div>
            <div class="kpi-icon blue">COT</div>
        </div>

        <div class="kpi-card">
            <div class="kpi-info">
                <span class="kpi-label">Órdenes pendientes de cobro</span>
                <span class="kpi-value" style="color: {{ $ordenesPendientesCobro > 0 ? 'var(--warning-accent)' : 'var(--text-primary)' }};">
                    {{ $ordenesPendientesCobro }}
                </span>
                <span class="kpi-meta {{ $ordenesPendientesCobro > 0 ? 'warning' : 'positive' }}">
                    Con stock reservado esperando Caja
                </span>
            </div>
            <div class="kpi-icon amber">ORD</div>
        </div>

        <div class="kpi-card">
            <div class="kpi-info">
                <span class="kpi-label">Clientes registrados</span>
                <span class="kpi-value">{{ $clientesRegistrados }}</span>
                <span class="kpi-meta positive">Directorio comercial activo (CU-17)</span>
            </div>
            <div class="kpi-icon green">CLI</div>
        </div>
    </section>

    <section class="kpi-grid">
        <div class="kpi-card">
            <div class="kpi-info">
                <span class="kpi-label">Productos agotados</span>
                <span class="kpi-value" style="color: {{ $productosAgotados > 0 ? 'var(--danger-text)' : 'var(--text-primary)' }};">
                    {{ $productosAgotados }}
                </span>
                <span class="kpi-meta">Con alternativas sugeridas en buscador (RF-03)</span>
            </div>
            <div class="kpi-icon amber">STK</div>
        </div>

        <div class="kpi-card">
            <div class="kpi-info">
                <span class="kpi-label">Tasa USD vigente (Solo lectura)</span>
                <span class="kpi-value">
                    {{ $tasaVigente ? 'Bs. ' . number_format((float) $tasaVigente->tasa_usd, 2) : 'No fijada' }}
                </span>
                <span class="kpi-meta positive">Plazo reserva: {{ $tasaVigente?->plazo_reserva_minutos ?? 120 }} min</span>
            </div>
            <div class="kpi-icon blue">USD</div>
        </div>

        <div class="kpi-card">
            <div class="kpi-info">
                <span class="kpi-label">Accesos rápidos</span>
                <div style="display: flex; gap: 8px; margin-top: 6px; flex-wrap: wrap;">
                    <a href="{{ route('preventa.cotizaciones') }}" class="btn btn-secondary btn-sm">Cotizaciones</a>
                    <a href="{{ route('preventa.ordenes') }}" class="btn btn-secondary btn-sm">Órdenes</a>
                    <a href="{{ route('preventa.clientes') }}" class="btn btn-secondary btn-sm">Clientes</a>
                </div>
            </div>
            <div class="kpi-icon green">PVT</div>
        </div>
    </section>

    <div class="banner-info">
        <strong>Regla de Preventa (RN-03, RN-05 y RN-10):</strong> Confirmar una orden reserva stock disponible sin descontar existencias físicas. Si el cliente no paga dentro del plazo de reserva, el sistema libera automáticamente el stock reservado.
    </div>
@endsection
