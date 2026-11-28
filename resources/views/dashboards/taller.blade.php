@extends('layouts.app')

@section('title', 'Panel de Taller — Técnico de Ensamblaje | InfoMeta')
@section('breadcrumb-parent', 'Panel de Taller')
@section('breadcrumb-current', 'Resumen de Taller')

@section('content')
    <div class="page-header">
        <div class="page-title-group">
            <span class="page-eyebrow">Ensamblaje, Trazabilidad S/N y SOP</span>
            <h1 class="page-title">Panel de Taller Técnico</h1>
            <p class="page-subtitle">
                Tablero Kanban de órdenes confirmadas por Caja, captura móvil QR de series en WebP y guías técnicas SOP.
            </p>
        </div>
        <div class="header-actions">
            <a href="{{ route('taller.sop') }}" class="btn btn-secondary">Manuales SOP ({{ $manualesDisponibles }})</a>
            <a href="{{ route('taller.ensamblajes') }}" class="btn btn-primary">Abrir Tablero Kanban</a>
        </div>
    </div>

    <section class="kpi-grid">
        <div class="kpi-card">
            <div class="kpi-info">
                <span class="kpi-label">Ensamblajes pendientes</span>
                <span class="kpi-value" style="color: {{ $ensamblajesPendientes > 0 ? 'var(--warning-accent)' : 'var(--text-primary)' }};">
                    {{ $ensamblajesPendientes }}
                </span>
                <span class="kpi-meta">Con pago o anticipo confirmado (RN-04)</span>
            </div>
            <div class="kpi-icon amber">PEN</div>
        </div>

        <div class="kpi-card">
            <div class="kpi-info">
                <span class="kpi-label">En proceso por mí</span>
                <span class="kpi-value" style="color: var(--primary);">{{ $enProcesoPorMi }}</span>
                <span class="kpi-meta">Órdenes asignadas a tu estación</span>
            </div>
            <div class="kpi-icon blue">PRO</div>
        </div>

        <div class="kpi-card">
            <div class="kpi-info">
                <span class="kpi-label">Listos para entrega</span>
                <span class="kpi-value" style="color: var(--success-text);">{{ $listosEntrega }}</span>
                <span class="kpi-meta positive">Esperando acta de entrega (CU-19)</span>
            </div>
            <div class="kpi-icon green">OK</div>
        </div>
    </section>

    <div class="banner-info">
        <strong>Reglas de Taller (RN-01, RN-04, RN-12 y RNF-11):</strong> Solo ingresan al tablero órdenes con pago o anticipo confirmado. Todo componente serializado exige escanear su <span class="code-mono">S/N</span> y subir foto legible en WebP (&lt; 500 KB) antes de marcar <span class="code-mono">Lista para Entrega</span>.
    </div>
@endsection
