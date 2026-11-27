@extends('layouts.app')

@section('title', 'Panel Preventa — Asesor de Ventas | InfoMeta')
@section('breadcrumb-parent', 'Panel de Preventa')
@section('breadcrumb-current', 'Panel Preventa')

@section('content')
    <div class="page-header">
        <div class="page-title-group">
            <span class="page-eyebrow">Ventas, Cotizaciones y Recepción</span>
            <h1 class="page-title">Panel de Asesor de Ventas</h1>
            <p class="page-subtitle">
                Gestión comercial de cotizaciones, órdenes maestras, clientes, recepción técnica y actas de entrega.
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
                <span class="kpi-meta positive">Fijada por Administración (RN-09)</span>
            </div>
            <div class="kpi-icon blue">USD</div>
        </div>

        <div class="kpi-card">
            <div class="kpi-info">
                <span class="kpi-label">Plazo máximo de reserva</span>
                <span class="kpi-value">{{ $tasaVigente?->plazo_reserva_minutos ?? 120 }} min</span>
                <span class="kpi-meta">Vigencia para confirmación en Caja</span>
            </div>
            <div class="kpi-icon amber">RES</div>
        </div>

        <div class="kpi-card">
            <div class="kpi-info">
                <span class="kpi-label">Estado de Preventa</span>
                <span class="kpi-value" style="font-size: 20px;">Listo</span>
                <span class="kpi-meta">Módulos comerciales en próxima fase</span>
            </div>
            <div class="kpi-icon green">OK</div>
        </div>
    </section>

    <div class="banner-info">
        <strong>Regla de negocio (RN-09 y RN-12):</strong> En Preventa la tasa USD es de solo lectura (nunca se opera en USDT) y toda entrega al cliente se registra únicamente mediante acta en CU-19.
    </div>
@endsection
