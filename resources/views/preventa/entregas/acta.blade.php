@extends('layouts.app')

@section('title', 'Acta de Entrega #' . $entrega->id_entrega . ' — InfoMeta')
@section('breadcrumb-parent', 'Entregas')
@section('breadcrumb-current', 'Acta #' . $entrega->id_entrega)

@section('content')
    @php
        $ord = $entrega->ordenMaestra;
        $rep = $entrega->reparacion;
        $rma = $entrega->garantiaRma;
        $docCodigo = $entrega->codigo_ord ?? $entrega->codigo_rep ?? $entrega->codigo_rma;
        $cliente = $ord?->cliente ?? $rep?->cliente ?? $rma?->cliente;
    @endphp

    <style>
        @media print {
            .sidebar, .topbar, .no-print, .banner-success { display: none !important; }
            .content-area { padding: 0 !important; }
            .card { border: none !important; box-shadow: none !important; }
        }
    </style>

    <div class="page-header no-print">
        <div class="page-title-group">
            <span class="page-eyebrow">Comprobante Interno de Entrega · CU-19</span>
            <h1 class="page-title">Acta de Entrega #{{ $entrega->id_entrega }}</h1>
        </div>
        <div class="header-actions">
            <a href="{{ route('preventa.entregas') }}" class="btn btn-secondary">← Volver a Entregas</a>
            <button type="button" class="btn btn-primary" onclick="window.print()">Imprimir Acta de Entrega</button>
        </div>
    </div>

    <section class="card">
        <div class="card-body" style="display: flex; flex-direction: column; gap: 20px;">
            <div style="display: flex; justify-content: space-between; border-bottom: 1px solid var(--border-light); padding-bottom: 14px; flex-wrap: wrap; gap: 12px;">
                <div>
                    <strong style="font-size: 20px;">INFOMETA — ACTA DE CONFORMIDAD DE ENTREGA</strong>
                    <span class="cell-sub">Alto San Pedro · Santa Cruz, Bolivia · {{ $entrega->tipo_acta }}</span>
                </div>
                <div style="text-align: right;">
                    <span class="code-mono" style="font-size: 16px; color: var(--primary);">ACTA #{{ str_pad((string) $entrega->id_entrega, 6, '0', STR_PAD_LEFT) }}</span>
                    <span class="cell-sub">Documento: <strong>{{ $docCodigo }}</strong></span>
                    <span class="cell-sub">Fecha/Hora: {{ $entrega->fecha_hora->format('d/m/Y H:i') }}</span>
                </div>
            </div>

            <div class="form-grid-2" style="background: var(--bg-subtle); padding: 14px 18px; border-radius: var(--radius-md);">
                <div>
                    <span class="cell-sub">Titular Registrado</span>
                    <span class="cell-main">{{ $cliente?->nombre_razon_social }}</span>
                    <span class="cell-sub">CI/NIT: {{ $cliente?->ci_nit }}</span>
                </div>
                <div>
                    <span class="cell-sub">Receptor Físico en Mostrador</span>
                    <span class="cell-main">{{ $entrega->receptor_nombre }}</span>
                    <span class="cell-sub">CI Receptor: <span class="code-mono">{{ $entrega->receptor_ci }}</span></span>
                </div>
            </div>

            @if ($ord)
                <div class="table-responsive">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>SKU</th>
                                <th>Producto Entregado</th>
                                <th>Cantidad</th>
                                <th>Números de Serie (S/N) Respaldados</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($ord->detalles as $det)
                                @php
                                    $seriesSku = $ord->unidadesSerializadas->where('sku', $det->sku);
                                @endphp
                                <tr>
                                    <td><span class="code-mono">{{ $det->sku }}</span></td>
                                    <td>{{ $det->producto?->nombre }}</td>
                                    <td><strong>{{ $det->cantidad }}</strong></td>
                                    <td>
                                        @forelse ($seriesSku as $s)
                                            <span class="code-mono">{{ $s->numero_serie }}</span>{{ ! $loop->last ? ', ' : '' }}
                                        @empty
                                            —
                                        @endforelse
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @elseif ($rep)
                <div style="padding: 12px 16px; border: 1px solid var(--border-light); border-radius: var(--radius-md);">
                    <div><strong>Equipo:</strong> {{ $rep->equipo_descripcion }}</div>
                    <div style="margin-top: 4px;"><strong>Modalidad de Cierre:</strong> {{ $entrega->tipo_acta }}</div>
                    @if ($rep->unidadesSerializadas->isNotEmpty())
                        <div style="margin-top: 6px;">
                            <strong>Repuestos Serializados Instalados:</strong>
                            @foreach ($rep->unidadesSerializadas as $u)
                                <span class="code-mono">{{ $u->sku }} ({{ $u->numero_serie }})</span>{{ ! $loop->last ? ', ' : '' }}
                            @endforeach
                        </div>
                    @endif
                </div>
            @elseif ($rma)
                <div style="padding: 12px 16px; border: 1px solid var(--border-light); border-radius: var(--radius-md);">
                    <div><strong>Producto:</strong> {{ $rma->producto?->nombre }} ({{ $rma->sku }})</div>
                    <div style="margin-top: 4px;"><strong>Resolución RMA:</strong> {{ $rma->tipo_resolucion }}</div>
                    <div style="margin-top: 4px;"><strong>S/N Entregado:</strong> <span class="code-mono">{{ $rma->numero_serie_reemplazo ?? $rma->numero_serie_defectuoso }}</span></div>
                </div>
            @endif

            <div style="display: flex; justify-content: space-around; margin-top: 40px; text-align: center; font-size: 12px;">
                <div style="border-top: 1px solid #374151; width: 220px; padding-top: 6px;">
                    Recibí Conforme<br>{{ $entrega->receptor_nombre }} (CI: {{ $entrega->receptor_ci }})
                </div>
                <div style="border-top: 1px solid #374151; width: 220px; padding-top: 6px;">
                    Entregado por InfoMeta<br>{{ $entrega->asesor?->nombre_completo }}
                </div>
            </div>
        </div>
    </section>
@endsection
