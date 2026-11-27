@extends('layouts.app')

@section('title', 'Panel de Caja — Cajero | InfoMeta')
@section('breadcrumb-parent', 'Panel de Caja')
@section('breadcrumb-current', 'Resumen de Caja')

@section('content')
    <div class="page-header">
        <div class="page-title-group">
            <span class="page-eyebrow">Tesorería y Liquidación ACID</span>
            <h1 class="page-title">Panel de Caja</h1>
            <p class="page-subtitle">
                Control de sesiones de caja, cobros en BOB/USD o mixto, emisión de salidas comerciales y arqueo diario.
            </p>
        </div>
    </div>

    <section class="kpi-grid">
        <div class="kpi-card">
            <div class="kpi-info">
                <span class="kpi-label">Tasa USD vigente (Solo lectura)</span>
                <span class="kpi-value">
                    {{ $tasaVigente ? 'Bs. ' . number_format((float) $tasaVigente->tasa_usd, 2) : 'No fijada' }}
                </span>
                <span class="kpi-meta positive">Solo cobros en BOB, USD o mixto BOB+USD</span>
            </div>
            <div class="kpi-icon blue">USD</div>
        </div>

        <div class="kpi-card">
            <div class="kpi-info">
                <span class="kpi-label">Turno de Caja</span>
                <span class="kpi-value" style="font-size: 20px;">Sin turno abierto</span>
                <span class="kpi-meta">Disponible en fase de Tesorería</span>
            </div>
            <div class="kpi-icon amber">CAJ</div>
        </div>

        <div class="kpi-card">
            <div class="kpi-info">
                <span class="kpi-label">Descuento de inventario</span>
                <span class="kpi-value" style="font-size: 20px;">Exclusivo ACID</span>
                <span class="kpi-meta positive">Solo al confirmar liquidación total (CU-08)</span>
            </div>
            <div class="kpi-icon green">SAL</div>
        </div>
    </section>

    <div class="banner-info">
        <strong>Regla de Caja (RN-03 y RN-09):</strong> El inventario físico solo se descuenta al liquidar el total (generando código <span class="code-mono">SAL-000000</span>). Los clientes nunca pagan en USDT.
    </div>
@endsection
