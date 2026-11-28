@extends('layouts.app')

@section('title', 'Panel de Taller — Técnico de Ensamblaje | InfoMeta')
@section('breadcrumb-parent', 'Panel de Taller')
@section('breadcrumb-current', 'Resumen de Taller')

@section('content')
    <div class="page-header">
        <div class="page-title-group">
            <span class="page-eyebrow">Ensamblaje, Diagnóstico REP y Trazabilidad S/N</span>
            <h1 class="page-title">Panel de Taller Técnico</h1>
            <p class="page-subtitle">
                Tablero Kanban de órdenes ORD confirmadas, estación de diagnóstico y reparación de equipos REP y manuales SOP.
            </p>
        </div>
        <div class="header-actions">
            <a href="{{ route('taller.reparaciones') }}" class="btn btn-secondary">Reparaciones REP</a>
            <a href="{{ route('taller.ensamblajes') }}" class="btn btn-primary">Kanban Ensamblajes</a>
        </div>
    </div>

    <section class="kpi-grid">
        <div class="kpi-card">
            <div class="kpi-info">
                <span class="kpi-label">Ensamblajes pendientes (ORD)</span>
                <span class="kpi-value" style="color: {{ $ensamblajesPendientes > 0 ? 'var(--warning-accent)' : 'var(--text-primary)' }};">
                    {{ $ensamblajesPendientes }}
                </span>
                <span class="kpi-meta">{{ $enProcesoPorMi }} en curso por mí · {{ $listosEntrega }} listos</span>
            </div>
            <div class="kpi-icon blue">ORD</div>
        </div>

        <div class="kpi-card">
            <div class="kpi-info">
                <span class="kpi-label">REP pendientes de diagnóstico</span>
                <span class="kpi-value" style="color: {{ $repPendientesDiagnostico > 0 ? 'var(--warning-accent)' : 'var(--text-primary)' }};">
                    {{ $repPendientesDiagnostico }}
                </span>
                <span class="kpi-meta positive">Ingreso directo sin pago previo (RN-04)</span>
            </div>
            <div class="kpi-icon amber">DIA</div>
        </div>

        <div class="kpi-card">
            <div class="kpi-info">
                <span class="kpi-label">REP en diagnóstico / reparación</span>
                <span class="kpi-value">{{ $repEnReparacion }}</span>
                <span class="kpi-meta">{{ $manualesDisponibles }} manuales SOP disponibles</span>
            </div>
            <div class="kpi-icon green">REP</div>
        </div>
    </section>

    <div class="banner-info">
        <strong>Reglas de Taller (RN-04, RN-12 y RN-13):</strong> Las órdenes <span class="code-mono">ORD</span> exigen confirmación previa de Caja; las reparaciones <span class="code-mono">REP</span> ingresan directo a diagnóstico pero requieren presupuesto aprobado en CU-22 antes de ejecutar cualquier trabajo con costo.
    </div>
@endsection
