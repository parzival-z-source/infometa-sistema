@extends('layouts.app')

@section('title', 'Diagnóstico y Reparaciones REP (CU-06) — Taller | InfoMeta')
@section('breadcrumb-parent', 'Panel de Taller')
@section('breadcrumb-current', 'Diagnóstico y Reparaciones (REP)')

@section('content')
    <div class="page-header">
        <div class="page-title-group">
            <span class="page-eyebrow">Servicio Técnico · CU-06 · RN-04 · RN-13</span>
            <h1 class="page-title">Tablero de Diagnóstico y Reparaciones (REP)</h1>
            <p class="page-subtitle">
                Los equipos ingresan directamente a diagnóstico sin pago previo. Toda reparación con costo exige presupuesto aprobado en CU-22.
            </p>
        </div>
    </div>

    @php
        $columnas = [
            ['titulo' => '1. Pendientes de Diagnóstico', 'badge' => 'badge-warning', 'items' => $grupos['pendientes_diagnostico']],
            ['titulo' => '2. En Diagnóstico', 'badge' => 'badge-info', 'items' => $grupos['en_diagnostico']],
            ['titulo' => '3. Pendientes de Autorización', 'badge' => 'badge-warning', 'items' => $grupos['pendientes_autorizacion']],
            ['titulo' => '4. En Reparación / QA', 'badge' => 'badge-info', 'items' => $grupos['en_reparacion_qa']],
            ['titulo' => '5. Listas / Devolución / RMA', 'badge' => 'badge-success', 'items' => $grupos['finalizadas_salidas']],
        ];
    @endphp

    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(255px, 1fr)); gap: 16px; align-items: start;">
        @foreach ($columnas as $col)
            <section class="card" style="background: var(--bg-subtle);">
                <div class="toolbar" style="background: var(--bg-surface); padding: 12px 16px;">
                    <span class="cell-main" style="font-size: 13px;">{{ $col['titulo'] }}</span>
                    <span class="badge {{ $col['badge'] }}">{{ $col['items']->count() }}</span>
                </div>

                <div style="padding: 12px; display: flex; flex-direction: column; gap: 10px;">
                    @forelse ($col['items'] as $rep)
                        <div class="card" style="padding: 14px; display: flex; flex-direction: column; gap: 8px;">
                            <div style="display: flex; justify-content: space-between; align-items: center; gap: 6px; flex-wrap: wrap;">
                                <span class="code-mono" style="color: var(--primary);">{{ $rep->codigo_rep }}</span>
                                <span class="badge badge-neutral" style="font-size: 10.5px;">{{ $rep->estado_tecnico }}</span>
                            </div>
                            <div>
                                <span class="cell-main" style="font-size: 13px;">{{ $rep->equipo_descripcion }}</span>
                                <span class="cell-sub">{{ $rep->cliente?->nombre_razon_social }}</span>
                                @if ($rep->tecnico)
                                    <span class="cell-sub">Téc: {{ $rep->tecnico->nombre_completo }}</span>
                                @endif
                            </div>
                            <a href="{{ route('taller.reparaciones.show', $rep->codigo_rep) }}" class="btn {{ $rep->estado_tecnico === 'Pendiente de Diagnóstico' ? 'btn-primary' : 'btn-secondary' }} btn-sm" style="width: 100%;">
                                {{ $rep->estado_tecnico === 'Pendiente de Diagnóstico' ? 'Aceptar Diagnóstico' : 'Abrir Estación REP' }}
                            </a>
                        </div>
                    @empty
                        <div style="padding: 18px; text-align: center; font-size: 12px; color: var(--text-muted);">
                            Sin órdenes en esta etapa.
                        </div>
                    @endforelse
                </div>
            </section>
        @endforeach
    </div>
@endsection
