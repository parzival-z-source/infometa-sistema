@extends('layouts.app')

@section('title', 'Arqueo Diario de Caja (CU-09) — InfoMeta')
@section('breadcrumb-parent', 'Panel de Caja')
@section('breadcrumb-current', 'Arqueo Diario')

@section('content')
    <div class="page-header">
        <div class="page-title-group">
            <span class="page-eyebrow">Conciliación y Cierre de Turno · CU-09</span>
            <h1 class="page-title">Arqueo Diario de Caja</h1>
            <p class="page-subtitle">Verifica los totales esperados por método de pago y declara el efectivo físico en gaveta.</p>
        </div>
    </div>

    @if (! $turnoAbierto)
        <div class="banner-info">
            Actualmente no tienes un turno abierto para cerrar. Puedes abrir uno nuevo en
            <a href="{{ route('caja.turno') }}" style="color: inherit; font-weight: 700; text-decoration: underline;">Apertura y Turno de Caja</a>.
        </div>
    @else
        <!-- KPIs de Arqueo -->
        <section class="kpi-grid">
            <div class="kpi-card">
                <div class="kpi-info">
                    <span class="kpi-label">Efectivo Esperado en Gaveta (BOB)</span>
                    <span class="kpi-value">Bs. {{ number_format($resumen['efectivo_esperado_bob'], 2) }}</span>
                    <span class="kpi-meta">Inicial + cobros efectivo - cambios - reembolsos</span>
                </div>
                <div class="kpi-icon blue">BOB</div>
            </div>

            <div class="kpi-card">
                <div class="kpi-info">
                    <span class="kpi-label">Efectivo Esperado en Gaveta (USD)</span>
                    <span class="kpi-value">$us {{ number_format($resumen['efectivo_esperado_usd'], 2) }}</span>
                    <span class="kpi-meta">Inicial USD + cobros USD - reembolsos USD</span>
                </div>
                <div class="kpi-icon green">USD</div>
            </div>

            <div class="kpi-card">
                <div class="kpi-info">
                    <span class="kpi-label">Medios Electrónicos (QR + Transf.)</span>
                    <span class="kpi-value">Bs. {{ number_format($resumen['qr_bs_cobrado'] + $resumen['transferencia_bs_cobrado'], 2) }}</span>
                    <span class="kpi-meta">QR: Bs. {{ number_format($resumen['qr_bs_cobrado'], 2) }} · Transf: Bs. {{ number_format($resumen['transferencia_bs_cobrado'], 2) }}</span>
                </div>
                <div class="kpi-icon amber">BAN</div>
            </div>
        </section>

        <div class="form-grid-2" style="align-items: start;">
            <!-- Desglose del Turno -->
            <section class="card">
                <div class="toolbar">
                    <span class="cell-main" style="font-size: 14.5px;">Desglose del Turno #{{ $turnoAbierto->id_sesion }}</span>
                    <span class="badge badge-info">{{ $resumen['cantidad_cobros'] }} cobros · {{ $resumen['cantidad_reembolsos'] }} reembolsos</span>
                </div>
                <div class="table-responsive">
                    <table class="data-table">
                        <tbody>
                            <tr>
                                <td>Fondo Inicial BOB</td>
                                <td style="text-align: right;" class="code-mono">Bs. {{ number_format((float) $turnoAbierto->monto_inicial_bob, 2) }}</td>
                            </tr>
                            <tr>
                                <td>(+) Efectivo BOB recibido</td>
                                <td style="text-align: right;" class="code-mono">Bs. {{ number_format($resumen['efectivo_bob_cobrado'], 2) }}</td>
                            </tr>
                            <tr>
                                <td>(-) Cambio entregado en BOB</td>
                                <td style="text-align: right;" class="code-mono">- Bs. {{ number_format($resumen['cambio_entregado_bob'], 2) }}</td>
                            </tr>
                            <tr>
                                <td>(-) Reembolsos en Efectivo BOB</td>
                                <td style="text-align: right;" class="code-mono">- Bs. {{ number_format($resumen['reembolsos_efectivo_bob'], 2) }}</td>
                            </tr>
                            <tr style="background: var(--bg-subtle); font-weight: 700;">
                                <td>(=) Efectivo Físico Esperado BOB</td>
                                <td style="text-align: right;" class="code-mono">Bs. {{ number_format($resumen['efectivo_esperado_bob'], 2) }}</td>
                            </tr>
                            <tr>
                                <td>Fondo Inicial USD + Cobros USD - Reembolsos USD</td>
                                <td style="text-align: right;" class="code-mono">$us {{ number_format($resumen['efectivo_esperado_usd'], 2) }}</td>
                            </tr>
                            <tr>
                                <td>Total Ingresos Consolidados del Turno</td>
                                <td style="text-align: right; color: var(--success-text);" class="code-mono">Bs. {{ number_format($resumen['total_ingresos_bs'], 2) }}</td>
                            </tr>
                            <tr>
                                <td>Total Egresos por Reembolsos Autorizados</td>
                                <td style="text-align: right; color: var(--danger-text);" class="code-mono">Bs. {{ number_format($resumen['total_reembolsos_bs'], 2) }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </section>

            <!-- Declaración de Efectivo Contado y Cierre -->
            <section class="card">
                <div class="toolbar">
                    <span class="cell-main" style="font-size: 14.5px;">Conteo Físico y Cierre de Caja</span>
                </div>

                <form method="POST" action="{{ route('caja.arqueo.cerrar') }}" class="card-body" style="display: flex; flex-direction: column; gap: 16px;">
                    @csrf

                    <div class="form-grid-2">
                        <div class="form-group">
                            <label for="dec_bob" class="form-label">Efectivo Contado BOB (Bs.) *</label>
                            <input
                                id="dec_bob"
                                type="number"
                                name="efectivo_declarado_bob"
                                step="0.01"
                                min="0"
                                value="{{ old('efectivo_declarado_bob', number_format($resumen['efectivo_esperado_bob'], 2, '.', '')) }}"
                                class="input-control code-mono"
                                oninput="recalcularArqueo()"
                                required
                            />
                        </div>

                        <div class="form-group">
                            <label for="dec_usd" class="form-label">Efectivo Contado USD ($us) *</label>
                            <input
                                id="dec_usd"
                                type="number"
                                name="efectivo_declarado_usd"
                                step="0.01"
                                min="0"
                                value="{{ old('efectivo_declarado_usd', number_format($resumen['efectivo_esperado_usd'], 2, '.', '')) }}"
                                class="input-control code-mono"
                                oninput="recalcularArqueo()"
                                required
                            />
                        </div>
                    </div>

                    <div style="padding: 12px 16px; background: var(--bg-subtle); border: 1px solid var(--border-light); border-radius: var(--radius-md); display: flex; flex-direction: column; gap: 6px;">
                        <div style="display: flex; justify-content: space-between; font-size: 13px;">
                            <span>Diferencia en BOB:</span>
                            <strong id="lblDifBob" class="code-mono">Bs. 0.00</strong>
                        </div>
                        <div style="display: flex; justify-content: space-between; font-size: 13px;">
                            <span>Diferencia en USD:</span>
                            <strong id="lblDifUsd" class="code-mono">$us 0.00</strong>
                        </div>
                    </div>

                    <div id="bloqueDescuadre" style="display: none; flex-direction: column; gap: 10px;">
                        <div class="banner-warning">
                            <strong>Descuadre detectado (CU-09 flujo 6a):</strong> Existe una diferencia entre el efectivo esperado y el contado. Debes detallar obligatoriamente la justificación para cerrar el turno.
                        </div>
                        <div class="form-group">
                            <label for="justificacion_descuadre" class="form-label">Justificación del Descuadre *</label>
                            <textarea
                                id="justificacion_descuadre"
                                name="justificacion_descuadre"
                                rows="3"
                                class="input-control"
                                placeholder="Explica el motivo del sobrante o faltante en caja..."
                            >{{ old('justificacion_descuadre') }}</textarea>
                        </div>
                    </div>

                    <div style="display: flex; justify-content: flex-end;">
                        <button type="submit" class="btn btn-primary" onclick="return confirm('¿Confirmas cerrar formalmente el turno de Caja? No podrás registrar más cobros en esta sesión.');">
                            Confirmar Arqueo y Cerrar Turno
                        </button>
                    </div>
                </form>
            </section>
        </div>
    @endif

    <!-- Últimos cierres -->
    @if ($ultimosCierres->isNotEmpty())
        <section class="card">
            <div class="toolbar">
                <span class="cell-main" style="font-size: 14.5px;">Últimos Cierres de Turno</span>
            </div>
            <div class="table-responsive">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Sesión</th>
                            <th>Fecha / Cierre</th>
                            <th>Declarado BOB / USD</th>
                            <th>Diferencia BOB / USD</th>
                            <th style="text-align: right;">Comprobante</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($ultimosCierres as $cie)
                            <tr>
                                <td><span class="code-mono">#{{ $cie->id_sesion }}</span></td>
                                <td><span class="code-mono">{{ $cie->fecha->format('d/m/Y') }} {{ substr((string) $cie->hora_cierre, 0, 5) }}</span></td>
                                <td>Bs. {{ number_format((float) $cie->efectivo_declarado_bob, 2) }} / $us {{ number_format((float) $cie->efectivo_declarado_usd, 2) }}</td>
                                <td>
                                    <span class="code-mono">
                                        Bs. {{ number_format((float) $cie->diferencia_bob, 2) }} / $us {{ number_format((float) $cie->diferencia_usd, 2) }}
                                    </span>
                                </td>
                                <td style="text-align: right;">
                                    <a href="{{ route('caja.arqueo.reporte', $cie->id_sesion) }}" class="btn btn-secondary btn-sm">Imprimir Reporte</a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>
    @endif
@endsection

@if ($turnoAbierto)
@push('scripts')
<script>
    const espBob = {{ $resumen['efectivo_esperado_bob'] }};
    const espUsd = {{ $resumen['efectivo_esperado_usd'] }};

    function recalcularArqueo() {
        const decBob = parseFloat(document.getElementById('dec_bob').value) || 0;
        const decUsd = parseFloat(document.getElementById('dec_usd').value) || 0;

        const difBob = +(decBob - espBob).toFixed(2);
        const difUsd = +(decUsd - espUsd).toFixed(2);

        const elBob = document.getElementById('lblDifBob');
        const elUsd = document.getElementById('lblDifUsd');

        elBob.textContent = `${difBob >= 0 ? '+' : ''}Bs. ${difBob.toFixed(2)}`;
        elBob.style.color = Math.abs(difBob) >= 0.01 ? 'var(--danger-text)' : 'var(--success-text)';

        elUsd.textContent = `${difUsd >= 0 ? '+' : ''}$us ${difUsd.toFixed(2)}`;
        elUsd.style.color = Math.abs(difUsd) >= 0.01 ? 'var(--danger-text)' : 'var(--success-text)';

        const descuadre = Math.abs(difBob) >= 0.01 || Math.abs(difUsd) >= 0.01;
        const bloque = document.getElementById('bloqueDescuadre');
        const txt = document.getElementById('justificacion_descuadre');
        bloque.style.display = descuadre ? 'flex' : 'none';
        txt.required = descuadre;
    }

    recalcularArqueo();
</script>
@endpush
@endif
