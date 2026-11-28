@extends('layouts.app')

@section('title', 'Panel Preventa — Asesor de Ventas | InfoMeta')
@section('breadcrumb-parent', 'Panel de Preventa')
@section('breadcrumb-current', 'Panel Preventa')

@section('content')
    <div class="page-header">
        <div class="page-title-group">
            <span class="page-eyebrow">Ventas, Cotizaciones y Recepción Técnica</span>
            <h1 class="page-title">Panel de Asesor de Ventas</h1>
            <p class="page-subtitle">
                Gestión comercial de cotizaciones, órdenes maestras, recepción de servicio técnico y aprobación de presupuestos REP.
            </p>
        </div>
        <div class="header-actions">
            <a href="{{ route('preventa.reparaciones') }}" class="btn btn-secondary">Recepción REP (CU-18)</a>
            <a href="{{ route('preventa.cotizaciones.create') }}" class="btn btn-primary">+ Nueva Cotización</a>
        </div>
    </div>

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
                <span class="kpi-label">Presupuestos REP por autorizar</span>
                <span class="kpi-value" style="color: {{ $presupuestosPendientesRep > 0 ? 'var(--warning-accent)' : 'var(--text-primary)' }};">
                    {{ $presupuestosPendientesRep }}
                </span>
                <span class="kpi-meta {{ $presupuestosPendientesRep > 0 ? 'warning' : 'positive' }}">
                    Pendientes de respuesta del cliente (CU-22)
                </span>
            </div>
            <div class="kpi-icon amber">REP</div>
        </div>
    </section>

    <section class="kpi-grid">
        <div class="kpi-card">
            <div class="kpi-info">
                <span class="kpi-label">Clientes registrados</span>
                <span class="kpi-value">{{ $clientesRegistrados }}</span>
                <span class="kpi-meta positive">Directorio comercial activo (CU-17)</span>
            </div>
            <div class="kpi-icon green">CLI</div>
        </div>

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
    </section>

    <div class="banner-info">
        <strong>Reglas de Preventa y Taller (RN-04, RN-13 y RF-13):</strong> Las reparaciones <span class="code-mono">REP</span> ingresan directo a diagnóstico sin pago previo, y los repuestos con costo se reservan automáticamente una sola vez cuando registras la aprobación del presupuesto en <a href="{{ route('preventa.presupuestos') }}" style="color: inherit; font-weight: 700; text-decoration: underline;">Presupuestos REP (CU-22)</a>.
    </div>
@endsection
