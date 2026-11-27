@extends('layouts.app')

@section('title', 'Historial de ' . $cliente->nombre_razon_social . ' — InfoMeta')
@section('breadcrumb-parent', 'Clientes')
@section('breadcrumb-current', $cliente->nombre_razon_social)

@section('content')
    <div class="page-header">
        <div class="page-title-group">
            <span class="page-eyebrow">Historial Consolidado (Solo Lectura) · CU-17</span>
            <h1 class="page-title">{{ $cliente->nombre_razon_social }}</h1>
            <p class="page-subtitle">
                CI/NIT: <span class="code-mono">{{ $cliente->ci_nit }}</span> ·
                Teléfono: {{ $cliente->telefono ?? 'No registrado' }} ·
                Correo: {{ $cliente->correo ?? 'No registrado' }}
            </p>
        </div>
        <div class="header-actions">
            <a href="{{ route('preventa.clientes') }}" class="btn btn-secondary">← Volver a Clientes</a>
            <a href="{{ route('preventa.cotizaciones.create') }}" class="btn btn-primary">+ Nueva Cotización</a>
        </div>
    </div>

    <section class="kpi-grid">
        <div class="kpi-card">
            <div class="kpi-info">
                <span class="kpi-label">Cotizaciones (COT)</span>
                <span class="kpi-value">{{ $cliente->cotizaciones->count() }}</span>
                <span class="kpi-meta">Proformas registradas</span>
            </div>
            <div class="kpi-icon blue">COT</div>
        </div>
        <div class="kpi-card">
            <div class="kpi-info">
                <span class="kpi-label">Órdenes Maestras (ORD)</span>
                <span class="kpi-value">{{ $cliente->ordenesMaestras->count() }}</span>
                <span class="kpi-meta">Ventas directas y ensamblajes</span>
            </div>
            <div class="kpi-icon green">ORD</div>
        </div>
        <div class="kpi-card">
            <div class="kpi-info">
                <span class="kpi-label">Servicio Técnico (REP)</span>
                <span class="kpi-value">{{ $cliente->reparaciones->count() }}</span>
                <span class="kpi-meta">Ingresos a taller</span>
            </div>
            <div class="kpi-icon amber">REP</div>
        </div>
    </section>

    <!-- Órdenes Maestras -->
    <section class="card">
        <div class="toolbar">
            <span class="cell-main" style="font-size: 15px;">Órdenes Maestras (ORD)</span>
        </div>
        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Código ORD</th>
                        <th>Fecha</th>
                        <th>Modalidad</th>
                        <th>Total USD</th>
                        <th>Estado Financiero</th>
                        <th>Estado Técnico</th>
                        <th>Estado Entrega</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($cliente->ordenesMaestras as $ord)
                        <tr>
                            <td><span class="code-mono">{{ $ord->codigo_ord }}</span></td>
                            <td><span class="code-mono">{{ $ord->fecha_hora->format('d/m/Y H:i') }}</span></td>
                            <td>{{ $ord->tipo_orden }}</td>
                            <td><span class="code-mono">$us {{ number_format((float) $ord->total_usd, 2) }}</span></td>
                            <td><span class="badge badge-info">{{ $ord->estado_financiero }}</span></td>
                            <td><span class="badge badge-neutral">{{ $ord->estado_tecnico }}</span></td>
                            <td><span class="badge {{ $ord->estado_entrega === 'Entregada' ? 'badge-success' : 'badge-warning' }}">{{ $ord->estado_entrega }}</span></td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" style="text-align: center; padding: 20px; color: var(--text-muted);">Sin órdenes registradas.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <!-- Cotizaciones -->
    <section class="card">
        <div class="toolbar">
            <span class="cell-main" style="font-size: 15px;">Cotizaciones (COT)</span>
        </div>
        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Código COT</th>
                        <th>Fecha</th>
                        <th>Total USD</th>
                        <th>Equivalente Bs.</th>
                        <th>Estado</th>
                        <th style="text-align: right;">Acción</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($cliente->cotizaciones as $cot)
                        <tr>
                            <td><span class="code-mono">{{ $cot->codigo_cot }}</span></td>
                            <td><span class="code-mono">{{ $cot->fecha_hora->format('d/m/Y H:i') }}</span></td>
                            <td><span class="code-mono">$us {{ number_format((float) $cot->total_usd, 2) }}</span></td>
                            <td>Bs. {{ number_format((float) $cot->total_bs_ref, 2) }}</td>
                            <td>
                                <span class="badge {{ $cot->estado === 'Confirmada' ? 'badge-success' : ($cot->estado === 'Anulada' ? 'badge-danger' : 'badge-warning') }}">
                                    {{ $cot->estado }}
                                </span>
                            </td>
                            <td style="text-align: right;">
                                <a href="{{ route('preventa.cotizaciones.show', $cot->codigo_cot) }}" class="btn btn-secondary btn-sm">Ver Proforma</a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" style="text-align: center; padding: 20px; color: var(--text-muted);">Sin cotizaciones registradas.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <!-- Reparaciones -->
    <section class="card">
        <div class="toolbar">
            <span class="cell-main" style="font-size: 15px;">Reparaciones y Diagnósticos (REP)</span>
        </div>
        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Código REP</th>
                        <th>Fecha Ingreso</th>
                        <th>Equipo</th>
                        <th>Estado Financiero</th>
                        <th>Estado Técnico</th>
                        <th>Estado Entrega</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($cliente->reparaciones as $rep)
                        <tr>
                            <td><span class="code-mono">{{ $rep->codigo_rep }}</span></td>
                            <td><span class="code-mono">{{ $rep->fecha_ingreso->format('d/m/Y H:i') }}</span></td>
                            <td>{{ $rep->equipo_descripcion }}</td>
                            <td><span class="badge badge-info">{{ $rep->estado_financiero }}</span></td>
                            <td><span class="badge badge-neutral">{{ $rep->estado_tecnico }}</span></td>
                            <td><span class="badge {{ $rep->estado_entrega === 'Entregada' ? 'badge-success' : 'badge-warning' }}">{{ $rep->estado_entrega }}</span></td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" style="text-align: center; padding: 20px; color: var(--text-muted);">Sin reparaciones registradas.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
@endsection
