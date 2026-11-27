@extends('layouts.app')

@section('title', 'Panel de Taller — Técnico de Ensamblaje | InfoMeta')
@section('breadcrumb-parent', 'Panel de Taller')
@section('breadcrumb-current', 'Resumen de Taller')

@section('content')
    <div class="page-header">
        <div class="page-title-group">
            <span class="page-eyebrow">Ensamblaje y Servicio Técnico</span>
            <h1 class="page-title">Panel de Taller Técnico</h1>
            <p class="page-subtitle">
                Tablero Kanban de órdenes de ensamblaje confirmadas por Caja, diagnóstico de reparaciones (REP) y trazabilidad S/N.
            </p>
        </div>
    </div>

    <section class="kpi-grid">
        <div class="kpi-card">
            <div class="kpi-info">
                <span class="kpi-label">Ensamblajes en cola (ORD)</span>
                <span class="kpi-value">0</span>
                <span class="kpi-meta">Solo órdenes con pago o anticipo (RN-04)</span>
            </div>
            <div class="kpi-icon blue">ORD</div>
        </div>

        <div class="kpi-card">
            <div class="kpi-info">
                <span class="kpi-label">Reparaciones en diagnóstico (REP)</span>
                <span class="kpi-value">0</span>
                <span class="kpi-meta positive">Ingreso directo sin pago previo</span>
            </div>
            <div class="kpi-icon amber">REP</div>
        </div>

        <div class="kpi-card">
            <div class="kpi-info">
                <span class="kpi-label">Trazabilidad S/N</span>
                <span class="kpi-value" style="font-size: 20px;">Obligatoria</span>
                <span class="kpi-meta">Escaneo + foto WebP &lt; 500 KB (RNF-11)</span>
            </div>
            <div class="kpi-icon green">S/N</div>
        </div>
    </section>

    <div class="banner-info">
        <strong>Regla técnica (RN-01 y RN-04):</strong> Las órdenes <span class="code-mono">ORD</span> aparecen solo tras confirmación de Caja; las reparaciones <span class="code-mono">REP</span> ingresan directo a diagnóstico.
    </div>
@endsection
