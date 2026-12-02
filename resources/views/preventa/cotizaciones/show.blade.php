@extends('layouts.app')

@section('title', 'Proforma ' . $cotizacion->codigo_cot . ' — InfoMeta')
@section('breadcrumb-parent', 'Cotizaciones y Armado')
@section('breadcrumb-current', $cotizacion->codigo_cot)

@section('content')
    <style>
        @media print {
            @page {
                margin: 14mm;
            }
            .sidebar,
            .sidebar-overlay,
            .topbar,
            .breadcrumbs,
            .no-print,
            .banner-success,
            .banner-warning,
            .banner-danger,
            .banner-info {
                display: none !important;
            }
            .app-shell,
            .main-wrapper {
                display: block !important;
                margin: 0 !important;
                padding: 0 !important;
                width: 100% !important;
                min-height: auto !important;
                background: #FFFFFF !important;
            }
            .content-area {
                padding: 0 !important;
                margin: 0 !important;
                max-width: 100% !important;
            }
            .card {
                border: none !important;
                box-shadow: none !important;
            }
        }
    </style>

    <div class="page-header no-print">
        <div class="page-title-group">
            <span class="page-eyebrow">Proforma Comercial</span>
            <h1 class="page-title">Cotización <span class="code-mono" style="font-size: 26px; color: var(--primary);">{{ $cotizacion->codigo_cot }}</span></h1>
            <p class="page-subtitle">Modalidad sugerida: <strong>{{ $modalidad }}</strong> · Estado: <strong>{{ $cotizacion->estado }}</strong></p>
        </div>
        <div class="header-actions">
            <a href="{{ route('preventa.cotizaciones') }}" class="btn btn-secondary">← Volver</a>
            <button type="button" class="btn btn-secondary" onclick="window.print()">Imprimir Proforma</button>
            @if ($cotizacion->estado === 'Borrador')
                <a href="{{ route('preventa.cotizaciones.edit', $cotizacion->codigo_cot) }}" class="btn btn-secondary">Editar</a>
                <form method="POST" action="{{ route('preventa.cotizaciones.confirmar', $cotizacion->codigo_cot) }}" style="display: inline;">
                    @csrf
                    <input type="hidden" name="tipo_orden" value="{{ $modalidad }}" />
                    <button type="submit" class="btn btn-primary">Confirmar y Enviar a Caja (ORD)</button>
                </form>
            @endif
        </div>
    </div>

    <section class="card">
        <div class="card-body" style="display: flex; flex-direction: column; gap: 22px;">
            <div style="display: flex; justify-content: space-between; align-items: flex-start; border-bottom: 1px solid var(--border-light); padding-bottom: 18px; flex-wrap: wrap; gap: 16px;">
                <div>
                    <div style="display: flex; align-items: center; gap: 10px;">
                        <div class="brand-icon" style="background: #121D30;">IM</div>
                        <span style="font-family: var(--font-brand); font-size: 30px; color: #121D30;">InfoMeta</span>
                    </div>
                    <span class="cell-sub">Alto San Pedro · Santa Cruz de la Sierra, Bolivia</span>
                    <span class="cell-sub">Proforma comercial de uso interno (no constituye factura fiscal)</span>
                </div>

                <div style="text-align: right;">
                    <span class="code-mono" style="font-size: 16px; color: var(--primary);">{{ $cotizacion->codigo_cot }}</span>
                    <span class="cell-sub">Fecha: {{ $cotizacion->fecha_hora->format('d/m/Y H:i') }}</span>
                    <span class="cell-sub">Asesor: {{ $cotizacion->asesor?->nombre_completo }}</span>
                </div>
            </div>

            <div class="form-grid-2" style="background: var(--bg-subtle); padding: 14px 18px; border-radius: var(--radius-md);">
                <div>
                    <span class="cell-sub">Cliente / Razón Social</span>
                    <span class="cell-main">{{ $cotizacion->cliente?->nombre_razon_social }}</span>
                    <span class="cell-sub">CI / NIT: {{ $cotizacion->cliente?->ci_nit }}</span>
                </div>
                <div>
                    <span class="cell-sub">Contacto y Modalidad</span>
                    <span class="cell-main">Modalidad: {{ $modalidad }}</span>
                    <span class="cell-sub">Tel: {{ $cotizacion->cliente?->telefono ?? '—' }} · Tasa USD ref.: Bs. {{ number_format((float) $cotizacion->tasa_usd_ref, 2) }}</span>
                </div>
            </div>

            <div class="table-responsive">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>SKU</th>
                            <th>Descripción del Componente</th>
                            <th>Cant.</th>
                            <th>P. Unitario ($us)</th>
                            <th style="text-align: right;">Subtotal ($us)</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($cotizacion->detalles as $det)
                            <tr>
                                <td><span class="code-mono">{{ $det->sku }}</span></td>
                                <td>
                                    <span class="cell-main">{{ $det->producto?->nombre }}</span>
                                    <span class="cell-sub">{{ $det->producto?->marca }} · {{ $det->producto?->categoria?->nombre }}</span>
                                </td>
                                <td><strong>{{ $det->cantidad }}</strong></td>
                                <td><span class="code-mono">$us {{ number_format((float) $det->precio_unitario_usd, 2) }}</span></td>
                                <td style="text-align: right;"><span class="code-mono">$us {{ number_format((float) $det->subtotal_usd, 2) }}</span></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div style="display: flex; flex-direction: column; align-items: flex-end; gap: 6px; padding-top: 8px;">
                <div style="font-size: 13px; color: var(--text-secondary);">
                    Subtotal: <span class="code-mono">$us {{ number_format((float) $cotizacion->subtotal_usd, 2) }}</span>
                </div>
                @if ((float) $cotizacion->descuento_usd > 0)
                    <div style="font-size: 13px; color: var(--success-text);">
                        Descuento: <span class="code-mono">- $us {{ number_format((float) $cotizacion->descuento_usd, 2) }}</span>
                    </div>
                @endif
                <div style="font-size: 20px; font-weight: 700;">
                    Total USD: <span class="code-mono" style="font-size: 20px; color: var(--primary);">$us {{ number_format((float) $cotizacion->total_usd, 2) }}</span>
                </div>
                <div style="font-size: 13.5px; font-weight: 600; color: var(--text-secondary);">
                    Equivalente referencial: <span class="code-mono">Bs. {{ number_format((float) $cotizacion->total_bs_ref, 2) }}</span>
                </div>
            </div>
        </div>
    </section>
@endsection

@if (request()->boolean('print'))
@push('scripts')
<script>
    window.addEventListener('load', () => window.print());
</script>
@endpush
@endif
