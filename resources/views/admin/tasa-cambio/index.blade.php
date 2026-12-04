@extends('layouts.app')

@section('title', 'Tasa de Cambio y Parámetros — InfoMeta')
@section('breadcrumb-parent', 'Panel de Administrador')
@section('breadcrumb-current', 'Tasa de Cambio y Parámetros')

@section('content')
    <div class="page-header">
        <div class="page-title-group">
            <span class="page-eyebrow">Parámetros Diarios</span>
            <h1 class="page-title">Tasa de Cambio Diaria y Plazo de Reservas</h1>
            <p class="page-subtitle">
                Fija y bloquea diariamente la tasa USD (solo lectura en Preventa y Caja) y la tasa USDT (exclusiva para Compras).
            </p>
        </div>
    </div>

    <!-- KPIs -->
    <section class="kpi-grid">
        <div class="kpi-card">
            <div class="kpi-info">
                <span class="kpi-label">Tasa USD hoy</span>
                <span class="kpi-value">
                    {{ $tasaHoy ? 'Bs. ' . number_format((float) $tasaHoy->tasa_usd, 2) : 'Sin fijar' }}
                </span>
                <span class="kpi-meta {{ $tasaHoy ? 'positive' : 'warning' }}">
                    {{ $tasaHoy ? 'Solo lectura en Preventa y Caja' : 'Pendiente de registro diario' }}
                </span>
            </div>
            <div class="kpi-icon blue">USD</div>
        </div>

        <div class="kpi-card">
            <div class="kpi-info">
                <span class="kpi-label">Tasa USDT hoy</span>
                <span class="kpi-value">
                    {{ $tasaHoy ? 'Bs. ' . number_format((float) $tasaHoy->tasa_usdt, 2) : 'Sin fijar' }}
                </span>
                <span class="kpi-meta">Uso exclusivo en Compras</span>
            </div>
            <div class="kpi-icon green">USDT</div>
        </div>

        <div class="kpi-card">
            <div class="kpi-info">
                <span class="kpi-label">Plazo de reserva</span>
                <span class="kpi-value">{{ $tasaHoy?->plazo_reserva_minutos ?? ($tasaVigente?->plazo_reserva_minutos ?? 120) }} min</span>
                <span class="kpi-meta">
                    {{ $tasaHoy ? 'Bloqueado a las ' . substr($tasaHoy->hora_registro, 0, 5) : 'Valor por defecto: 120 min' }}
                </span>
            </div>
            <div class="kpi-icon amber">MIN</div>
        </div>
    </section>

    <!-- Formulario de Fijación / Corrección -->
    <section class="card">
        <div class="toolbar">
            <div>
                <span class="cell-main" style="font-size: 15px;">
                    {{ $tasaHoy ? 'Corrección de Tasa y Parámetros — ' . now()->format('d/m/Y') : 'Fijar Tasa Oficial y Parámetros de Hoy — ' . now()->format('d/m/Y') }}
                </span>
                <span class="cell-sub">Los valores configurados rigen las operaciones diarias y se conservan en el historial cambiario.</span>
            </div>
            @if ($tasaHoy)
                <span class="badge badge-success">● {{ $tasaHoy->estado }}</span>
            @else
                <span class="badge badge-warning">⚠ Pendiente hoy</span>
            @endif
        </div>

        <div class="card-body">
            @if ($tasaHoy)
                <div class="banner-warning" style="margin-bottom: 18px;">
                    <strong>Tasa diaria ya bloqueada:</strong> La tasa de cambio para hoy ya fue registrada y bloqueada. Cualquier ajuste posterior exige registrar una <strong>justificación obligatoria</strong> que quedará asentada en el registro de auditoría del sistema.
                </div>
            @endif

            <form method="POST" action="{{ route('admin.tasa-cambio.store') }}" style="display: flex; flex-direction: column; gap: 18px;">
                @csrf

                <div class="form-grid-3">
                    <div class="form-group">
                        <label for="tasa_usd" class="form-label">Tasa USD (Físico) — Bs. por 1 USD *</label>
                        <input
                            id="tasa_usd"
                            type="number"
                            name="tasa_usd"
                            step="0.01"
                            min="0.01"
                            value="{{ old('tasa_usd', $tasaHoy?->tasa_usd ?? $tasaVigente?->tasa_usd ?? '10.50') }}"
                            class="input-control code-mono"
                            required
                        />
                        <span class="cell-sub">Preventa y Caja en solo lectura.</span>
                    </div>

                    <div class="form-group">
                        <label for="tasa_usdt" class="form-label">Tasa USDT (Digital) — Bs. por 1 USDT *</label>
                        <input
                            id="tasa_usdt"
                            type="number"
                            name="tasa_usdt"
                            step="0.01"
                            min="0.01"
                            value="{{ old('tasa_usdt', $tasaHoy?->tasa_usdt ?? $tasaVigente?->tasa_usdt ?? '10.80') }}"
                            class="input-control code-mono"
                            required
                        />
                        <span class="cell-sub">Exclusiva para Compras a Proveedores.</span>
                    </div>

                    <div class="form-group">
                        <label for="plazo_reserva_minutos" class="form-label">Plazo de vigencia de reservas impagas (minutos) *</label>
                        <input
                            id="plazo_reserva_minutos"
                            type="number"
                            name="plazo_reserva_minutos"
                            min="1"
                            max="10080"
                            value="{{ old('plazo_reserva_minutos', $tasaHoy?->plazo_reserva_minutos ?? $tasaVigente?->plazo_reserva_minutos ?? 120) }}"
                            class="input-control code-mono"
                            required
                        />
                        <span class="cell-sub">Ej. 120 minutos. Libera el stock reservado al vencer sin pago.</span>
                    </div>
                </div>

                @if ($tasaHoy)
                    <div class="form-group">
                        <label for="motivo_correccion" class="form-label">Justificación / motivo de corrección *</label>
                        <textarea
                            id="motivo_correccion"
                            name="motivo_correccion"
                            rows="3"
                            class="input-control"
                            placeholder="Describe la justificación operativa para corregir los valores bloqueados de hoy..."
                            required
                        >{{ old('motivo_correccion') }}</textarea>
                    </div>
                @endif

                <div style="display: flex; justify-content: flex-end;">
                    <button type="submit" class="btn btn-primary">
                        {{ $tasaHoy ? 'Actualizar y Bloquear Tasa de Hoy' : 'Fijar y Bloquear Tasa de Hoy' }}
                    </button>
                </div>
            </form>
        </div>
    </section>

    <!-- Historial de Fluctuación Cambiaria -->
    <section class="card">
        <div class="toolbar">
            <div>
                <span class="cell-main" style="font-size: 15px;">Historial de Fluctuación Cambiaria</span>
                <span class="cell-sub">Registro cronológico de tasas históricas y plazos de reserva aplicados en InfoMeta.</span>
            </div>
            <span class="badge badge-neutral">{{ $historial->count() }} registros</span>
        </div>

        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Fecha</th>
                        <th>Hora</th>
                        <th>Tasa USD</th>
                        <th>Tasa USDT</th>
                        <th>Plazo de Reserva</th>
                        <th>Responsable</th>
                        <th>Estado</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($historial as $tasa)
                        <tr>
                            <td><span class="code-mono">{{ $tasa->fecha->format('d/m/Y') }}</span></td>
                            <td><span class="code-mono">{{ substr($tasa->hora_registro, 0, 5) }}</span></td>
                            <td><span class="code-mono">Bs. {{ number_format((float) $tasa->tasa_usd, 2) }}</span></td>
                            <td><span class="code-mono">Bs. {{ number_format((float) $tasa->tasa_usdt, 2) }}</span></td>
                            <td>{{ $tasa->plazo_reserva_minutos }} min</td>
                            <td>
                                <span class="cell-main">{{ $tasa->administrador?->nombre_completo ?? 'Administrador' }}</span>
                                <span class="cell-sub">{{ $tasa->administrador?->correo ?? '' }}</span>
                            </td>
                            <td>
                                @if ($tasa->estado === 'Vigente · Bloqueada')
                                    <span class="badge badge-success">● {{ $tasa->estado }}</span>
                                @else
                                    <span class="badge badge-neutral">{{ $tasa->estado }}</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" style="text-align: center; padding: 28px; color: var(--text-muted);">
                                Aún no existen tasas registradas en el historial.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
@endsection
