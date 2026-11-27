@extends('layouts.app')

@section('title', 'Cotizaciones y Armado (CU-02) — InfoMeta')
@section('breadcrumb-parent', 'Panel de Preventa')
@section('breadcrumb-current', 'Cotizaciones y Armado')

@section('content')
    <div class="page-header">
        <div class="page-title-group">
            <span class="page-eyebrow">Preventa Comercial · CU-02</span>
            <h1 class="page-title">Cotizaciones y Proformas</h1>
            <p class="page-subtitle">Gestiona proformas en borrador, edición de armados de PC y conversión a Órdenes Maestras con reserva.</p>
        </div>
        <div class="header-actions">
            <a href="{{ route('preventa.cotizaciones.create') }}" class="btn btn-primary">+ Nueva Cotización</a>
        </div>
    </div>

    <section class="card">
        <form method="GET" action="{{ route('preventa.cotizaciones') }}" class="toolbar">
            <input
                type="text"
                name="buscar"
                value="{{ request('buscar') }}"
                class="input-control search-input"
                placeholder="Buscar por código COT, nombre de cliente o CI/NIT..."
            />
            <div class="toolbar-filters">
                <select name="estado" class="input-control">
                    <option value="">Estado: Todos</option>
                    <option value="Borrador" @selected(request('estado') === 'Borrador')>Borrador</option>
                    <option value="Confirmada" @selected(request('estado') === 'Confirmada')>Confirmada</option>
                    <option value="Anulada" @selected(request('estado') === 'Anulada')>Anulada</option>
                </select>
                <button type="submit" class="btn btn-secondary">Filtrar</button>
                @if (request()->hasAny(['buscar', 'estado']))
                    <a href="{{ route('preventa.cotizaciones') }}" class="btn btn-secondary">Limpiar</a>
                @endif
            </div>
        </form>

        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Código COT</th>
                        <th>Cliente</th>
                        <th>Fecha</th>
                        <th>Total USD / Bs. Ref.</th>
                        <th>Estado</th>
                        <th>Orden Vinculada</th>
                        <th style="text-align: right;">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($cotizaciones as $cot)
                        @php
                            $ordenGen = $cot->ordenesMaestras->first();
                        @endphp
                        <tr>
                            <td><span class="code-mono">{{ $cot->codigo_cot }}</span></td>
                            <td>
                                <span class="cell-main">{{ $cot->cliente?->nombre_razon_social }}</span>
                                <span class="cell-sub">CI/NIT: {{ $cot->cliente?->ci_nit }}</span>
                            </td>
                            <td><span class="code-mono">{{ $cot->fecha_hora->format('d/m/Y H:i') }}</span></td>
                            <td>
                                <span class="cell-main">$us {{ number_format((float) $cot->total_usd, 2) }}</span>
                                <span class="cell-sub">Bs. {{ number_format((float) $cot->total_bs_ref, 2) }} (TC {{ number_format((float) $cot->tasa_usd_ref, 2) }})</span>
                            </td>
                            <td>
                                @if ($cot->estado === 'Confirmada')
                                    <span class="badge badge-success">● Confirmada</span>
                                @elseif ($cot->estado === 'Anulada')
                                    <span class="badge badge-danger">● Anulada</span>
                                @else
                                    <span class="badge badge-warning">● Borrador</span>
                                @endif
                            </td>
                            <td>
                                @if ($ordenGen)
                                    <span class="code-mono">{{ $ordenGen->codigo_ord }}</span>
                                @else
                                    <span class="cell-sub">—</span>
                                @endif
                            </td>
                            <td style="text-align: right; white-space: nowrap;">
                                <div style="display: inline-flex; gap: 6px;">
                                    <a href="{{ route('preventa.cotizaciones.show', $cot->codigo_cot) }}" class="btn btn-secondary btn-sm">
                                        Proforma
                                    </a>
                                    @if ($cot->estado === 'Borrador')
                                        <a href="{{ route('preventa.cotizaciones.edit', $cot->codigo_cot) }}" class="btn btn-primary btn-sm">
                                            Editar / Confirmar
                                        </a>
                                        <form
                                            method="POST"
                                            action="{{ route('preventa.cotizaciones.anular', $cot->codigo_cot) }}"
                                            style="display: inline;"
                                            onsubmit="return confirm('¿Confirmas anular el borrador {{ $cot->codigo_cot }}?');"
                                        >
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" class="btn btn-danger-outline btn-sm">Anular</button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" style="text-align: center; padding: 28px; color: var(--text-muted);">
                                No existen cotizaciones registradas con los filtros actuales.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
@endsection
