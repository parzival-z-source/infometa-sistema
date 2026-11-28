@extends('layouts.app')

@section('title', 'Apertura y Turno de Caja (CU-16) — InfoMeta')
@section('breadcrumb-parent', 'Panel de Caja')
@section('breadcrumb-current', 'Apertura y Turno de Caja')

@section('content')
    <div class="page-header">
        <div class="page-title-group">
            <span class="page-eyebrow">Control de Turno · CU-16 · RF-16.2</span>
            <h1 class="page-title">Apertura y Turno de Caja</h1>
            <p class="page-subtitle">Registra tu fondo fijo inicial en BOB y USD para habilitar la recepción de cobros.</p>
        </div>
        @if ($turnoAbierto)
            <div class="header-actions">
                <a href="{{ route('caja.arqueo') }}" class="btn btn-secondary">Cerrar Turno / Arqueo</a>
                <a href="{{ route('caja.cobros') }}" class="btn btn-primary">Ir a Cobros</a>
            </div>
        @endif
    </div>

    @if ($turnoAbierto)
        <section class="card">
            <div class="toolbar">
                <div>
                    <span class="cell-main" style="font-size: 15px;">Turno Activo #{{ $turnoAbierto->id_sesion }}</span>
                    <span class="cell-sub">Abierto el {{ $turnoAbierto->fecha->format('d/m/Y') }} a las {{ substr($turnoAbierto->hora_apertura, 0, 5) }}</span>
                </div>
                <span class="badge badge-success">● Turno Abierto</span>
            </div>
            <div class="card-body">
                <div class="form-grid-3">
                    <div>
                        <span class="cell-sub">Fondo Inicial BOB</span>
                        <span class="code-mono" style="font-size: 18px; color: var(--text-primary);">Bs. {{ number_format((float) $turnoAbierto->monto_inicial_bob, 2) }}</span>
                    </div>
                    <div>
                        <span class="cell-sub">Fondo Inicial USD</span>
                        <span class="code-mono" style="font-size: 18px; color: var(--text-primary);">$us {{ number_format((float) $turnoAbierto->monto_inicial_usd, 2) }}</span>
                    </div>
                    <div>
                        <span class="cell-sub">Ingresos Acumulados del Turno</span>
                        <span class="code-mono" style="font-size: 18px; color: var(--success-text);">Bs. {{ number_format((float) $turnoAbierto->total_ingresos_bs, 2) }}</span>
                    </div>
                </div>
            </div>
        </section>
    @else
        <section class="card">
            <div class="toolbar">
                <div>
                    <span class="cell-main" style="font-size: 15px;">Registrar Apertura de Turno ({{ now()->format('d/m/Y') }})</span>
                    <span class="cell-sub">Verifica el efectivo físico recibido en gaveta antes de abrir la sesión.</span>
                </div>
                <span class="badge badge-warning">● Sin Turno Activo</span>
            </div>

            <div class="card-body">
                <form method="POST" action="{{ route('caja.turno.abrir') }}" style="display: flex; flex-direction: column; gap: 18px;">
                    @csrf
                    <div class="form-grid-2">
                        <div class="form-group">
                            <label for="monto_inicial_bob" class="form-label">Monto Inicial en Efectivo BOB (Bs.) *</label>
                            <input
                                id="monto_inicial_bob"
                                type="number"
                                name="monto_inicial_bob"
                                step="0.01"
                                min="0"
                                value="{{ old('monto_inicial_bob', '0.00') }}"
                                class="input-control code-mono"
                                required
                            />
                        </div>

                        <div class="form-group">
                            <label for="monto_inicial_usd" class="form-label">Monto Inicial en Efectivo USD ($us) *</label>
                            <input
                                id="monto_inicial_usd"
                                type="number"
                                name="monto_inicial_usd"
                                step="0.01"
                                min="0"
                                value="{{ old('monto_inicial_usd', '0.00') }}"
                                class="input-control code-mono"
                                required
                            />
                        </div>
                    </div>

                    <div style="display: flex; justify-content: flex-end;">
                        <button type="submit" class="btn btn-primary">Confirmar Apertura de Caja</button>
                    </div>
                </form>
            </div>
        </section>
    @endif

    <!-- Historial de turnos cerrados -->
    <section class="card">
        <div class="toolbar">
            <div>
                <span class="cell-main" style="font-size: 15px;">Historial de Mis Turnos Cerrados</span>
                <span class="cell-sub">Registro inmutable de aperturas, arqueos y diferencias declaradas.</span>
            </div>
        </div>
        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Sesión</th>
                        <th>Fecha</th>
                        <th>Horario</th>
                        <th>Inicial BOB / USD</th>
                        <th>Ingresos Bs.</th>
                        <th>Diferencias</th>
                        <th style="text-align: right;">Acta Cierre</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($historialTurnos as $hist)
                        @php
                            $conDif = abs((float) $hist->diferencia_bob) >= 0.01 || abs((float) $hist->diferencia_usd) >= 0.01;
                        @endphp
                        <tr>
                            <td><span class="code-mono">#{{ $hist->id_sesion }}</span></td>
                            <td><span class="code-mono">{{ $hist->fecha->format('d/m/Y') }}</span></td>
                            <td><span class="code-mono">{{ substr($hist->hora_apertura, 0, 5) }} - {{ substr((string) $hist->hora_cierre, 0, 5) }}</span></td>
                            <td>
                                Bs. {{ number_format((float) $hist->monto_inicial_bob, 2) }} /
                                $us {{ number_format((float) $hist->monto_inicial_usd, 2) }}
                            </td>
                            <td><span class="code-mono">Bs. {{ number_format((float) $hist->total_ingresos_bs, 2) }}</span></td>
                            <td>
                                @if ($conDif)
                                    <span class="badge badge-warning">
                                        BOB {{ number_format((float) $hist->diferencia_bob, 2) }} / USD {{ number_format((float) $hist->diferencia_usd, 2) }}
                                    </span>
                                @else
                                    <span class="badge badge-success">● Cuadrado</span>
                                @endif
                            </td>
                            <td style="text-align: right;">
                                <a href="{{ route('caja.arqueo.reporte', $hist->id_sesion) }}" class="btn btn-secondary btn-sm">Ver Reporte</a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" style="text-align: center; padding: 24px; color: var(--text-muted);">
                                Aún no tienes turnos cerrados registrados.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
@endsection
