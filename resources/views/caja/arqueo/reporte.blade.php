@extends('layouts.app')

@section('title', 'Reporte de Arqueo #' . $sesion->id_sesion . ' — InfoMeta')
@section('breadcrumb-parent', 'Arqueo Diario')
@section('breadcrumb-current', 'Sesión #' . $sesion->id_sesion)

@section('content')
    @php
        $prevUrl = url()->previous();
        $currentUrl = url()->current();
        $volverUrl = ($prevUrl && strtok($prevUrl, '?') !== strtok($currentUrl, '?') && str_starts_with($prevUrl, url('/')))
            ? $prevUrl
            : route('caja.arqueo');
    @endphp

    <style>
        @media print {
            @page {
                margin: 14mm;
            }
            html, body {
                background: #FFFFFF !important;
                color: #111827 !important;
            }
            .sidebar,
            .sidebar-overlay,
            .topbar,
            .breadcrumbs,
            .no-print,
            .content-area > .banner-success,
            .content-area > .banner-warning,
            .content-area > .banner-danger,
            .content-area > .banner-info {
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
            <span class="page-eyebrow">Acta Interna de Cierre de Turno</span>
            <h1 class="page-title">Reporte de Arqueo — Sesión #{{ $sesion->id_sesion }}</h1>
            <p class="page-subtitle">Cajero: {{ $sesion->cajero?->nombre_completo }} · Estado: {{ $sesion->estado }}</p>
        </div>
        <div class="header-actions">
            <a href="{{ $volverUrl }}" class="btn btn-secondary">← Volver</a>
            <button type="button" class="btn btn-primary" onclick="window.print()">Imprimir Cierre</button>
        </div>
    </div>

    <section class="card">
        <div class="card-body" style="display: flex; flex-direction: column; gap: 20px;">
            <div style="display: flex; justify-content: space-between; border-bottom: 1px solid var(--border-light); padding-bottom: 14px; flex-wrap: wrap; gap: 12px;">
                <div>
                    <strong style="font-size: 18px;">INFOMETA — ACTA DE ARQUEO DIARIO DE CAJA</strong>
                    <span class="cell-sub">Alto San Pedro · Santa Cruz, Bolivia</span>
                </div>
                <div style="text-align: right;">
                    <span class="code-mono">Sesión #{{ $sesion->id_sesion }}</span>
                    <span class="cell-sub">Fecha: {{ $sesion->fecha->format('d/m/Y') }} ({{ substr($sesion->hora_apertura, 0, 5) }} - {{ substr((string) $sesion->hora_cierre, 0, 5) }})</span>
                </div>
            </div>

            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 12px;">
                <div style="padding: 12px 14px; background: var(--bg-subtle); border: 1px solid var(--border-light); border-radius: var(--radius-md);">
                    <div class="cell-sub">Cobros Brutos del Turno</div>
                    <div class="code-mono" style="font-size: 16px; font-weight: 700; margin-top: 4px; color: #192D3D;">
                        Bs. {{ number_format((float) ($resumen['cobros_brutos_bs'] ?? $resumen['total_ingresos_bs']), 2, ',', '.') }}
                    </div>
                </div>
                <div style="padding: 12px 14px; background: {{ (float) $resumen['total_reembolsos_bs'] > 0 ? '#FEF2F2' : 'var(--bg-subtle)' }}; border: 1px solid {{ (float) $resumen['total_reembolsos_bs'] > 0 ? '#FECACA' : 'var(--border-light)' }}; border-radius: var(--radius-md);">
                    <div class="cell-sub" style="color: {{ (float) $resumen['total_reembolsos_bs'] > 0 ? '#991B1B' : '' }};">Reembolsos Autorizados</div>
                    <div class="code-mono" style="font-size: 16px; font-weight: 700; margin-top: 4px; color: {{ (float) $resumen['total_reembolsos_bs'] > 0 ? '#B91C1C' : '#192D3D' }};">
                        {{ (float) $resumen['total_reembolsos_bs'] > 0 ? '- ' : '' }}Bs. {{ number_format((float) $resumen['total_reembolsos_bs'], 2, ',', '.') }}
                    </div>
                </div>
                <div style="padding: 12px 14px; background: #EDF2F8; border: 1px solid #D5E2F2; border-radius: var(--radius-md);">
                    <div class="cell-sub" style="color: #1A3459; font-weight: 600;">Ingresos Netos del Turno</div>
                    <div class="code-mono" style="font-size: 16px; font-weight: 700; margin-top: 4px; color: #1A3459;">
                        Bs. {{ number_format((float) ($resumen['ingresos_netos_bs'] ?? ((float) $resumen['total_ingresos_bs'] - (float) $resumen['total_reembolsos_bs'])), 2, ',', '.') }}
                    </div>
                </div>
            </div>

            <div class="form-grid-2">
                <div style="padding: 14px; background: var(--bg-subtle); border-radius: var(--radius-md);">
                    <span class="form-label">Conciliación Efectivo BOB</span>
                    <div class="cell-sub" style="margin-top: 6px;">Inicial: Bs. {{ number_format((float) $sesion->monto_inicial_bob, 2, ',', '.') }}</div>
                    @if ((float) $resumen['reembolsos_efectivo_bob'] > 0)
                        <div class="cell-sub" style="color: #B91C1C;">Reembolsos en efectivo BOB: - Bs. {{ number_format((float) $resumen['reembolsos_efectivo_bob'], 2, ',', '.') }}</div>
                    @endif
                    <div class="cell-sub">Esperado en gaveta: Bs. {{ number_format((float) $resumen['efectivo_esperado_bob'], 2, ',', '.') }}</div>
                    <div class="cell-main" style="margin-top: 4px;">Declarado físico: Bs. {{ number_format((float) $sesion->efectivo_declarado_bob, 2, ',', '.') }}</div>
                    <div class="code-mono" style="margin-top: 4px;">Diferencia: Bs. {{ number_format((float) $sesion->diferencia_bob, 2, ',', '.') }}</div>
                </div>

                <div style="padding: 14px; background: var(--bg-subtle); border-radius: var(--radius-md);">
                    <span class="form-label">Conciliación Efectivo USD y Bancos</span>
                    <div class="cell-sub" style="margin-top: 6px;">Inicial USD: $us {{ number_format((float) $sesion->monto_inicial_usd, 2, ',', '.') }}</div>
                    @if ((float) $resumen['reembolsos_efectivo_usd'] > 0)
                        <div class="cell-sub" style="color: #B91C1C;">Reembolsos en efectivo USD: - $us {{ number_format((float) $resumen['reembolsos_efectivo_usd'], 2, ',', '.') }}</div>
                    @endif
                    <div class="cell-sub">Esperado USD: $us {{ number_format((float) $resumen['efectivo_esperado_usd'], 2, ',', '.') }}</div>
                    <div class="cell-main">Declarado físico USD: $us {{ number_format((float) $sesion->efectivo_declarado_usd, 2, ',', '.') }}</div>
                    <div class="code-mono" style="margin-top: 4px;">Diferencia USD: $us {{ number_format((float) $sesion->diferencia_usd, 2, ',', '.') }}</div>
                    <div class="cell-sub" style="margin-top: 4px;">
                        QR neto: Bs. {{ number_format((float) ($resumen['qr_bs_neto'] ?? $resumen['qr_bs_cobrado']), 2, ',', '.') }}
                        · Transf. neta: Bs. {{ number_format((float) ($resumen['transferencia_bs_neto'] ?? $resumen['transferencia_bs_cobrado']), 2, ',', '.') }}
                    </div>
                </div>
            </div>

            @if ($sesion->justificacion_descuadre)
                <div class="banner-warning" style="display: flex; flex-direction: column; gap: 4px;">
                    <strong>Justificación de Descuadre Declarada:</strong>
                    <x-texto-estructurado :texto="$sesion->justificacion_descuadre" />
                </div>
            @endif

            <div class="table-responsive">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Recibo</th>
                            <th>Hora</th>
                            <th>Documento</th>
                            <th>Operación</th>
                            <th style="text-align: right;">Consolidado Bs.</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($movimientos as $m)
                            <tr>
                                <td><span class="code-mono">#{{ $m->id_cobro }}</span></td>
                                <td><span class="code-mono">{{ $m->fecha_hora->format('H:i') }}</span></td>
                                <td><span class="code-mono">{{ $m->codigo_ord ?? $m->codigo_rep ?? $m->codigo_rma ?? $m->codigo_aut }}</span></td>
                                <td>{{ $m->tipo_operacion }}</td>
                                <td style="text-align: right;"><span class="code-mono">{{ $m->tipo_operacion === 'Reembolso' ? '-' : '' }}Bs. {{ number_format((float) $m->total_consolidado_bs, 2) }}</span></td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" style="text-align: center; padding: 16px;">Sin movimientos en la sesión.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div style="display: flex; justify-content: space-around; margin-top: 36px; text-align: center; font-size: 12px;">
                <div style="border-top: 1px solid #374151; width: 200px; padding-top: 6px;">
                    Firma Cajero<br>{{ $sesion->cajero?->nombre_completo }}
                </div>
                <div style="border-top: 1px solid #374151; width: 200px; padding-top: 6px;">
                    Firma Conformidad Administración
                </div>
            </div>
        </div>
    </section>
@endsection
