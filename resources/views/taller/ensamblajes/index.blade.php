@extends('layouts.app')

@section('title', 'Tablero Kanban de Ensamblajes (CU-04) — InfoMeta')
@section('breadcrumb-parent', 'Panel de Taller')
@section('breadcrumb-current', 'Tablero Kanban Ensamblajes')

@section('content')
    <div class="page-header">
        <div class="page-title-group">
            <span class="page-eyebrow">Producción de PCs · CU-04 · RN-04</span>
            <h1 class="page-title">Tablero Kanban de Ensamblajes</h1>
            <p class="page-subtitle">
                Muestra exclusivamente órdenes de Ensamblaje con pago total o anticipo confirmado por Caja.
            </p>
        </div>
        <div class="header-actions">
            <a href="{{ route('taller.sop') }}" class="btn btn-secondary">Consultar Manuales SOP</a>
        </div>
    </div>

    <div class="form-grid-3" style="align-items: start;">
        <!-- COLUMNA 1: PENDIENTES -->
        <section class="card" style="background: var(--bg-subtle);">
            <div class="toolbar" style="background: var(--bg-surface);">
                <span class="cell-main" style="font-size: 14px;">1. Pendientes</span>
                <span class="badge badge-warning">{{ $pendientes->count() }}</span>
            </div>
            <div style="padding: 14px; display: flex; flex-direction: column; gap: 12px;">
                @forelse ($pendientes as $ord)
                    @php
                        $sal = $ord->salidasComerciales->first();
                    @endphp
                    <div class="card" style="padding: 16px; display: flex; flex-direction: column; gap: 10px;">
                        <div style="display: flex; justify-content: space-between; align-items: center;">
                            <span class="code-mono" style="font-size: 14px; color: var(--primary);">{{ $ord->codigo_ord }}</span>
                            @if ($ord->estado_financiero === 'Pagada')
                                <span class="badge badge-success">Pagada · {{ $sal ? $sal->codigo_sal : 'SAL emitida' }}</span>
                            @else
                                <span class="badge badge-info">Anticipo · Stock reservado</span>
                            @endif
                        </div>

                        <div>
                            <span class="cell-main">{{ $ord->cliente?->nombre_razon_social }}</span>
                            <span class="cell-sub">Confirmada: {{ $ord->fecha_hora->format('d/m/Y H:i') }}</span>
                        </div>

                        <a href="{{ route('taller.ensamblajes.show', $ord->codigo_ord) }}" class="btn btn-primary btn-sm" style="width: 100%;">
                            Ver / Iniciar Ensamblaje
                        </a>
                    </div>
                @empty
                    <div style="padding: 22px; text-align: center; font-size: 12.5px; color: var(--text-muted);">
                        Sin órdenes pendientes en cola.
                    </div>
                @endforelse
            </div>
        </section>

        <!-- COLUMNA 2: EN PROCESO -->
        <section class="card" style="background: var(--bg-subtle);">
            <div class="toolbar" style="background: var(--bg-surface);">
                <span class="cell-main" style="font-size: 14px;">2. En Proceso</span>
                <span class="badge badge-info">{{ $enProceso->count() }}</span>
            </div>
            <div style="padding: 14px; display: flex; flex-direction: column; gap: 12px;">
                @forelse ($enProceso as $ord)
                    @php
                        $interv = $ord->intervencionesTecnicas->first();
                        $sal = $ord->salidasComerciales->first();
                    @endphp
                    <div class="card" style="padding: 16px; display: flex; flex-direction: column; gap: 10px; border-left: 3px solid var(--primary);">
                        <div style="display: flex; justify-content: space-between; align-items: center; gap: 6px; flex-wrap: wrap;">
                            <span class="code-mono" style="font-size: 14px; color: var(--primary);">{{ $ord->codigo_ord }}</span>
                            <span class="badge badge-info">{{ $ord->estado_tecnico }}</span>
                        </div>

                        <div>
                            <span class="cell-main">{{ $ord->cliente?->nombre_razon_social }}</span>
                            <span class="cell-sub">
                                Técnico: <strong>{{ $interv?->tecnico?->nombre_completo ?? 'Asignado' }}</strong>
                            </span>
                            <span class="cell-sub">
                                {{ $ord->estado_financiero === 'Pagada' ? 'Pagada · ' . ($sal?->codigo_sal ?? 'SAL') : 'Anticipo · Stock reservado' }}
                            </span>
                        </div>

                        <a href="{{ route('taller.ensamblajes.show', $ord->codigo_ord) }}" class="btn btn-primary btn-sm" style="width: 100%;">
                            Continuar Registro
                        </a>
                    </div>
                @empty
                    <div style="padding: 22px; text-align: center; font-size: 12.5px; color: var(--text-muted);">
                        Ningún ensamblaje en curso actualmente.
                    </div>
                @endforelse
            </div>
        </section>

        <!-- COLUMNA 3: LISTAS PARA ENTREGA -->
        <section class="card" style="background: var(--bg-subtle);">
            <div class="toolbar" style="background: var(--bg-surface);">
                <span class="cell-main" style="font-size: 14px;">3. Listas para Entrega</span>
                <span class="badge badge-success">{{ $listasEntrega->count() }}</span>
            </div>
            <div style="padding: 14px; display: flex; flex-direction: column; gap: 12px;">
                @forelse ($listasEntrega as $ord)
                    @php
                        $interv = $ord->intervencionesTecnicas->first();
                    @endphp
                    <div class="card" style="padding: 16px; display: flex; flex-direction: column; gap: 10px; border-left: 3px solid var(--success-dot);">
                        <div style="display: flex; justify-content: space-between; align-items: center;">
                            <span class="code-mono" style="font-size: 14px;">{{ $ord->codigo_ord }}</span>
                            <span class="badge badge-success">● Lista para Entrega</span>
                        </div>

                        <div>
                            <span class="cell-main">{{ $ord->cliente?->nombre_razon_social }}</span>
                            <span class="cell-sub">Armado por: {{ $interv?->tecnico?->nombre_completo ?? 'Técnico' }}</span>
                            <span class="cell-sub">Entrega mostrador: <strong>{{ $ord->estado_entrega }}</strong></span>
                        </div>

                        <a href="{{ route('taller.ensamblajes.show', $ord->codigo_ord) }}" class="btn btn-secondary btn-sm" style="width: 100%;">
                            Ver Ficha y Evidencias
                        </a>
                    </div>
                @empty
                    <div style="padding: 22px; text-align: center; font-size: 12.5px; color: var(--text-muted);">
                        Sin equipos finalizados aún.
                    </div>
                @endforelse
            </div>
        </section>
    </div>
@endsection
