@extends('layouts.app')

@section('title', 'Panel de Caja — Cajero | InfoMeta')
@section('breadcrumb-parent', 'Panel de Caja')
@section('breadcrumb-current', 'Resumen de Caja')

@section('content')
    <div class="page-header">
        <div class="page-title-group">
            <span class="page-eyebrow">Tesorería y Liquidación ACID</span>
            <h1 class="page-title">Panel Operativo de Caja</h1>
            <p class="page-subtitle">
                Control de turno activo, cobros bimonetarios BOB/USD, emisión de tickets de 80 mm y descuento físico automático.
            </p>
        </div>
        <div class="header-actions">
            @if ($turnoAbierto)
                <a href="{{ route('caja.arqueo') }}" class="btn btn-secondary">Ir a Arqueo Diario</a>
                <a href="{{ route('caja.cobros') }}" class="btn btn-primary">Procesar Cobros</a>
            @else
                <a href="{{ route('caja.turno') }}" class="btn btn-primary">Abrir Turno de Caja (CU-16)</a>
            @endif
        </div>
    </div>

    @if (! $turnoAbierto)
        <div class="banner-warning">
            <strong>Turno cerrado (RF-16.2):</strong> Debes registrar la apertura de tu turno de Caja indicando el efectivo inicial en BOB y USD antes de acceder al Punto de Venta de cobros.
        </div>
    @endif

    @if (! $tasaHoy)
        <div class="banner-warning">
            <strong>Tasa USD diaria pendiente (CU-14):</strong> El Administrador aún no fijó la tasa USD de hoy ({{ now()->format('d/m/Y') }}). Los cobros en dólares estarán bloqueados hasta su registro.
        </div>
    @endif

    <section class="kpi-grid">
        <div class="kpi-card">
            <div class="kpi-info">
                <span class="kpi-label">Estado del turno actual</span>
                @if ($turnoAbierto)
                    <span class="kpi-value" style="color: var(--success-text); font-size: 22px;">
                        Turno #{{ $turnoAbierto->id_sesion }} Abierto
                    </span>
                    <span class="kpi-meta positive">Desde las {{ substr($turnoAbierto->hora_apertura, 0, 5) }}</span>
                @else
                    <span class="kpi-value" style="color: var(--warning-accent); font-size: 22px;">Sin turno abierto</span>
                    <span class="kpi-meta warning">Cobros bloqueados hasta apertura</span>
                @endif
            </div>
            <div class="kpi-icon {{ $turnoAbierto ? 'green' : 'amber' }}">CAJ</div>
        </div>

        <div class="kpi-card">
            <div class="kpi-info">
                <span class="kpi-label">Tasa USD vigente (Solo lectura)</span>
                <span class="kpi-value">
                    {{ $tasaVigente ? 'Bs. ' . number_format((float) $tasaVigente->tasa_usd, 2) : 'No fijada' }}
                </span>
                <span class="kpi-meta positive">Solo cobros en BOB, USD, QR o Transf. (RN-09)</span>
            </div>
            <div class="kpi-icon blue">USD</div>
        </div>

        <div class="kpi-card">
            <div class="kpi-info">
                <span class="kpi-label">Órdenes pendientes de cobro</span>
                <span class="kpi-value">{{ $ordenesPorCobrar + $reparacionesPorCobrar }}</span>
                <span class="kpi-meta">
                    {{ $ordenesPorCobrar }} órdenes ORD · {{ $reparacionesPorCobrar }} reparaciones REP
                </span>
            </div>
            <div class="kpi-icon amber">PEN</div>
        </div>
    </section>

    @if ($turnoAbierto)
        <section class="kpi-grid">
            <div class="kpi-card">
                <div class="kpi-info">
                    <span class="kpi-label">Ingresos consolidados del turno</span>
                    <span class="kpi-value">Bs. {{ number_format((float) $turnoAbierto->total_ingresos_bs, 2) }}</span>
                    <span class="kpi-meta positive">Fondo inicial: Bs. {{ number_format((float) $turnoAbierto->monto_inicial_bob, 2) }} / $us {{ number_format((float) $turnoAbierto->monto_inicial_usd, 2) }}</span>
                </div>
                <div class="kpi-icon green">ING</div>
            </div>

            <div class="kpi-card">
                <div class="kpi-info">
                    <span class="kpi-label">Reembolsos ejecutados</span>
                    <span class="kpi-value">Bs. {{ number_format((float) $turnoAbierto->total_egresos_reembolsos_bs, 2) }}</span>
                    <span class="kpi-meta">Respaldados con autorización AUT</span>
                </div>
                <div class="kpi-icon amber">EGR</div>
            </div>

            <div class="kpi-card">
                <div class="kpi-info">
                    <span class="kpi-label">Descuento automático (CU-08)</span>
                    <span class="kpi-value" style="font-size: 20px;">ACID Activo</span>
                    <span class="kpi-meta positive">Genera SAL-000000 al liquidar el 100%</span>
                </div>
                <div class="kpi-icon blue">SAL</div>
            </div>
        </section>
    @endif

    <div class="banner-info">
        <strong>Reglas de Caja (RN-03, RN-09 y RN-12):</strong> Prohibido operar con USDT en Caja. Liquidar una orden genera automáticamente la salida de inventario (<span class="code-mono">SAL-000000</span>) pero mantiene <span class="code-mono">estado_entrega = Pendiente</span> hasta el acta CU-19.
    </div>
@endsection
