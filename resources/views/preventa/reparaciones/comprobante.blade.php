@extends('layouts.app')

@section('title', 'Comprobante de Recepción ' . $reparacion->codigo_rep . ' — InfoMeta')
@section('breadcrumb-parent', 'Recepción Servicio Técnico')
@section('breadcrumb-current', $reparacion->codigo_rep)

@section('content')
    <style>
        @media print {
            .sidebar, .topbar, .no-print, .banner-success { display: none !important; }
            .content-area { padding: 0 !important; }
            .card { border: none !important; box-shadow: none !important; }
        }
    </style>

    <div class="page-header no-print">
        <div class="page-title-group">
            <span class="page-eyebrow">Constancia de Ingreso a Servicio Técnico</span>
            <h1 class="page-title">Orden <span class="code-mono" style="font-size: 26px; color: var(--primary);">{{ $reparacion->codigo_rep }}</span></h1>
        </div>
        <div class="header-actions">
            <a href="{{ route('preventa.reparaciones') }}" class="btn btn-secondary">← Volver al Listado</a>
            <button type="button" class="btn btn-primary" onclick="window.print()">Imprimir Comprobante</button>
        </div>
    </div>

    <section class="card">
        <div class="card-body" style="display: flex; flex-direction: column; gap: 20px;">
            <div style="display: flex; justify-content: space-between; border-bottom: 1px solid var(--border-light); padding-bottom: 14px; flex-wrap: wrap; gap: 12px;">
                <div>
                    <strong style="font-size: 20px;">INFOMETA — ORDEN DE RECEPCIÓN DE SERVICIO TÉCNICO</strong>
                    <span class="cell-sub">Alto San Pedro · Santa Cruz, Bolivia · Documento de uso interno</span>
                </div>
                <div style="text-align: right;">
                    <span class="code-mono" style="font-size: 16px; color: var(--primary);">{{ $reparacion->codigo_rep }}</span>
                    <span class="cell-sub">Ingreso: {{ $reparacion->fecha_ingreso->format('d/m/Y H:i') }}</span>
                    <span class="cell-sub">Recibido por: {{ $reparacion->asesor?->nombre_completo }}</span>
                </div>
            </div>

            <div class="form-grid-2" style="background: var(--bg-subtle); padding: 14px 18px; border-radius: var(--radius-md);">
                <div>
                    <span class="cell-sub">Cliente / Propietario</span>
                    <span class="cell-main">{{ $reparacion->cliente?->nombre_razon_social }}</span>
                    <span class="cell-sub">CI/NIT: {{ $reparacion->cliente?->ci_nit }} · Tel: {{ $reparacion->cliente?->telefono ?? '—' }}</span>
                </div>
                <div>
                    <span class="cell-sub">Estado Inicial</span>
                    <span class="cell-main">Técnico: {{ $reparacion->estado_tecnico }}</span>
                    <span class="cell-sub">Todo trabajo con costo requerirá aprobación previa del presupuesto por parte del cliente.</span>
                </div>
            </div>

            <div style="display: flex; flex-direction: column; gap: 12px;">
                <div>
                    <span class="form-label">Equipo Recibido</span>
                    <p style="font-size: 14px; margin-top: 4px;">{{ $reparacion->equipo_descripcion }}</p>
                </div>
                <div>
                    <span class="form-label">Accesorios y Condición Física Externa</span>
                    <p style="font-size: 13.5px; color: var(--text-secondary); margin-top: 4px;">{{ $reparacion->accesorios_recibidos ?? 'Sin accesorios adicionales declarados.' }}</p>
                </div>
                <div>
                    <span class="form-label">Falla Reportada por el Cliente</span>
                    <p style="font-size: 13.5px; color: var(--text-primary); margin-top: 4px;">{{ $reparacion->falla_reportada }}</p>
                </div>
            </div>

            @if ($fotos->isNotEmpty())
                <div>
                    <span class="form-label">Evidencias Fotográficas de Recepción ({{ $fotos->count() }})</span>
                    <div style="display: flex; gap: 10px; margin-top: 8px; flex-wrap: wrap;">
                        @foreach ($fotos as $f)
                            <img src="{{ asset('storage/' . $f->ruta_archivo_webp) }}" alt="Recepción" style="width: 140px; height: 95px; object-fit: cover; border-radius: var(--radius-sm); border: 1px solid var(--border-light);" />
                        @endforeach
                    </div>
                </div>
            @endif

            <div style="display: flex; justify-content: space-around; margin-top: 34px; text-align: center; font-size: 12px;">
                <div style="border-top: 1px solid #374151; width: 210px; padding-top: 6px;">
                    Firma Conformidad Cliente<br>{{ $reparacion->cliente?->nombre_razon_social }}
                </div>
                <div style="border-top: 1px solid #374151; width: 210px; padding-top: 6px;">
                    Recepción InfoMeta<br>{{ $reparacion->asesor?->nombre_completo }}
                </div>
            </div>
        </div>
    </section>
@endsection
