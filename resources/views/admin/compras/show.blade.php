@extends('layouts.app')

@section('title', 'Compra ' . $compra->codigo_com . ' — Ingreso Físico (CU-11) | InfoMeta')
@section('breadcrumb-parent', 'Compras a Proveedores')
@section('breadcrumb-current', $compra->codigo_com)

@section('content')
    @php
        $totalAdquirido = $compra->detalles->sum('cantidad_adquirida');
        $totalRecibido = $compra->detalles->sum('cantidad_recibida');
        $totalPendiente = $totalAdquirido - $totalRecibido;
    @endphp

    <div class="page-header">
        <div class="page-title-group">
            <span class="page-eyebrow">Detalle de Compra e Ingreso Físico · CU-11</span>
            <h1 class="page-title">
                <span class="code-mono" style="font-size: 26px; color: var(--primary);">{{ $compra->codigo_com }}</span>
                — {{ $compra->proveedor?->razon_social }}
            </h1>
            <p class="page-subtitle">
                Factura/Recibo: <span class="code-mono">{{ $compra->nro_factura_recibo }}</span> ·
                Fecha: <span class="code-mono">{{ $compra->fecha->format('d/m/Y') }}</span> ·
                TC histórica: USD Bs. {{ number_format((float) $compra->tasa_usd_hist, 2) }} · USDT Bs. {{ number_format((float) $compra->tasa_usdt_hist, 2) }}
            </p>
        </div>
        <div class="header-actions">
            <a href="{{ route('admin.compras') }}" class="btn btn-secondary">← Volver a Compras</a>
        </div>
    </div>

    <!-- KPIs de la Compra -->
    <section class="kpi-grid">
        <div class="kpi-card">
            <div class="kpi-info">
                <span class="kpi-label">Total de Compra</span>
                <span class="kpi-value" style="font-size: 22px;">
                    {{ $compra->moneda_origen }} {{ number_format((float) $compra->total_moneda_origen, 2) }}
                </span>
                <span class="kpi-meta">Consolidado: Bs. {{ number_format((float) $compra->total_consolidado_bs, 2) }}</span>
            </div>
            <div class="kpi-icon blue">{{ $compra->moneda_origen }}</div>
        </div>

        <div class="kpi-card">
            <div class="kpi-info">
                <span class="kpi-label">Progreso de Recepción</span>
                <span class="kpi-value">{{ $totalRecibido }} / {{ $totalAdquirido }}</span>
                <span class="kpi-meta {{ $totalPendiente > 0 ? 'warning' : 'positive' }}">
                    {{ $totalPendiente > 0 ? "{$totalPendiente} unidades pendientes de ingreso" : 'Recepción física completada al 100%' }}
                </span>
            </div>
            <div class="kpi-icon green">ING</div>
        </div>

        <div class="kpi-card">
            <div class="kpi-info">
                <span class="kpi-label">Estado del Documento</span>
                <div style="margin-top: 4px;">
                    @if ($compra->estado === 'Completada')
                        <span class="badge badge-success">● Completada</span>
                    @elseif ($compra->estado === 'Recepción Parcial')
                        <span class="badge badge-warning">⚠ Recepción Parcial</span>
                    @else
                        <span class="badge badge-info">● Pendiente</span>
                    @endif
                </div>
                <span class="kpi-meta">{{ $compra->ingresos->count() }} actas ING generadas</span>
            </div>
            <div class="kpi-icon amber">EST</div>
        </div>
    </section>

    <!-- Formulario de Ingreso Físico (ING-000000) -->
    @if ($compra->estado !== 'Completada')
        <section class="card">
            <div class="toolbar">
                <div>
                    <span class="cell-main" style="font-size: 15px;">Registrar Ingreso Físico a Almacén (ING-000000)</span>
                    <span class="cell-sub">
                        Puedes registrar ingresos parciales o totales. Los productos serializados exigen escanear/ingresar un S/N único por cada unidad recibida (RNF-06).
                    </span>
                </div>
                <button type="button" class="btn btn-secondary btn-sm" onclick="rellenarTodoPendiente()">
                    Recibir todo pendiente
                </button>
            </div>

            <form id="formIngresoFisico" method="POST" action="{{ route('admin.compras.ingresos.store', $compra->codigo_com) }}">
                @csrf
                <div class="table-responsive">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Producto</th>
                                <th>Costo Unit.</th>
                                <th>Adquirida</th>
                                <th>Recibida</th>
                                <th>Pendiente</th>
                                <th style="width: 150px;">Cantidad a Recibir</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($compra->detalles as $detalle)
                                @php
                                    $pendiente = $detalle->cantidad_adquirida - $detalle->cantidad_recibida;
                                    $reqSerie = (bool) $detalle->producto?->requiere_serie;
                                    $skuSafe = preg_replace('/[^A-Za-z0-9_-]/', '_', $detalle->sku);
                                    $oldCant = (int) old("recepcion.{$detalle->sku}.cantidad", 0);
                                @endphp
                                <tr>
                                    <td>
                                        <span class="code-mono">{{ $detalle->sku }}</span>
                                        <span class="cell-main">{{ $detalle->producto?->nombre }}</span>
                                        <span class="cell-sub">
                                            {{ $reqSerie ? '● Requiere S/N obligatorio por unidad' : 'Sin control de serie' }}
                                        </span>
                                    </td>
                                    <td>
                                        <span class="code-mono">{{ $detalle->moneda }} {{ number_format((float) $detalle->costo_unitario, 2) }}</span>
                                    </td>
                                    <td>{{ $detalle->cantidad_adquirida }}</td>
                                    <td>{{ $detalle->cantidad_recibida }}</td>
                                    <td>
                                        <strong style="color: {{ $pendiente > 0 ? 'var(--warning-accent)' : 'var(--success-text)' }};">
                                            {{ $pendiente }}
                                        </strong>
                                    </td>
                                    <td>
                                        @if ($pendiente > 0)
                                            <input
                                                type="number"
                                                name="recepcion[{{ $detalle->sku }}][cantidad]"
                                                value="{{ $oldCant }}"
                                                min="0"
                                                max="{{ $pendiente }}"
                                                data-sku="{{ $detalle->sku }}"
                                                data-safe="{{ $skuSafe }}"
                                                data-pendiente="{{ $pendiente }}"
                                                data-requiere-serie="{{ $reqSerie ? '1' : '0' }}"
                                                class="input-control code-mono input-cant-recibir"
                                                oninput="renderizarCamposSerie(this)"
                                            />
                                        @else
                                            <span class="badge badge-success">Completo</span>
                                        @endif
                                    </td>
                                </tr>

                                @if ($reqSerie && $pendiente > 0)
                                    <tr id="row_sn_{{ $skuSafe }}" style="display: {{ $oldCant > 0 ? 'table-row' : 'none' }}; background-color: var(--bg-subtle);">
                                        <td colspan="6" style="padding: 14px 20px;">
                                            <div style="display: flex; flex-direction: column; gap: 10px;">
                                                <div style="display: flex; justify-content: space-between; align-items: center;">
                                                    <span class="form-label" style="color: var(--primary);">
                                                        Números de Serie (S/N) obligatorios para {{ $detalle->sku }} — compatible con lector HID (Enter avanza al siguiente)
                                                    </span>
                                                    <span id="sn_count_{{ $skuSafe }}" class="badge badge-info">{{ $oldCant }} S/N requeridos</span>
                                                </div>
                                                <div id="sn_container_{{ $skuSafe }}" class="form-grid-3">
                                                    @if ($oldCant > 0)
                                                        @for ($i = 0; $i < $oldCant; $i++)
                                                            <input
                                                                type="text"
                                                                name="recepcion[{{ $detalle->sku }}][series][]"
                                                                value="{{ old("recepcion.{$detalle->sku}.series.{$i}") }}"
                                                                class="input-control code-mono sn-hid-input"
                                                                placeholder="Escanear S/N #{{ $i + 1 }}"
                                                                required
                                                            />
                                                        @endfor
                                                    @endif
                                                </div>
                                            </div>
                                        </td>
                                    </tr>
                                @endif
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div style="padding: 16px 22px; border-top: 1px solid var(--border-light); display: flex; justify-content: space-between; align-items: center; gap: 12px; flex-wrap: wrap;">
                    <span class="cell-sub">
                        Al confirmar se generará el código <span class="code-mono">ING-000000</span>, se sumará al stock físico y se registrará en <span class="code-mono">bitacora_auditoria</span> bajo transacción ACID.
                    </span>
                    <button type="submit" class="btn btn-primary">Confirmar Ingreso Físico (ING)</button>
                </div>
            </form>
        </section>
    @endif

    <!-- Historial de Ingresos (ING-000000) asociados a la compra -->
    <section class="card">
        <div class="toolbar">
            <div>
                <span class="cell-main" style="font-size: 15px;">Historial de Ingresos Físicos (ING)</span>
                <span class="cell-sub">Actas de recepción registradas y números de serie trazables en inventario.</span>
            </div>
            <span class="badge badge-neutral">{{ $compra->ingresos->count() }} ingresos</span>
        </div>

        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Código ING</th>
                        <th>Fecha y Hora</th>
                        <th>Responsable</th>
                        <th>Unidades</th>
                        <th>Detalle y Números de Serie (S/N)</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($compra->ingresos as $ingreso)
                        @php
                            $seriesPorSku = $ingreso->unidadesSerializadas->groupBy('sku');
                        @endphp
                        <tr>
                            <td><span class="code-mono">{{ $ingreso->codigo_ing }}</span></td>
                            <td><span class="code-mono">{{ $ingreso->fecha_hora->format('d/m/Y H:i') }}</span></td>
                            <td>
                                <span class="cell-main">{{ $ingreso->administrador?->nombre_completo }}</span>
                            </td>
                            <td><strong>{{ $ingreso->total_unidades }}</strong></td>
                            <td>
                                <div style="display: flex; flex-direction: column; gap: 8px;">
                                    @foreach ($ingreso->detalles as $detIng)
                                        <div>
                                            <span class="code-mono">{{ $detIng->sku }}</span>
                                            — <strong>{{ $detIng->cantidad_recibida }} u.</strong>
                                            ({{ $detIng->producto?->nombre }})
                                            @if ($seriesPorSku->has($detIng->sku))
                                                <div style="display: flex; flex-wrap: wrap; gap: 6px; margin-top: 4px;">
                                                    @foreach ($seriesPorSku->get($detIng->sku) as $unidad)
                                                        <span class="badge badge-info code-mono" style="font-size: 11px;">
                                                            S/N: {{ $unidad->numero_serie }}
                                                        </span>
                                                    @endforeach
                                                </div>
                                            @endif
                                        </div>
                                    @endforeach
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" style="text-align: center; padding: 28px; color: var(--text-muted);">
                                Aún no se han registrado ingresos físicos para esta compra.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
@endsection

@push('scripts')
<script>
    function renderizarCamposSerie(input) {
        const pendiente = parseInt(input.dataset.pendiente, 10) || 0;
        let valor = parseInt(input.value, 10) || 0;

        if (valor < 0) valor = 0;
        if (valor > pendiente) {
            valor = pendiente;
            input.value = pendiente;
        }

        if (input.dataset.requiereSerie !== '1') {
            return;
        }

        const sku = input.dataset.sku;
        const safe = input.dataset.safe;
        const row = document.getElementById(`row_sn_${safe}`);
        const container = document.getElementById(`sn_container_${safe}`);
        const badge = document.getElementById(`sn_count_${safe}`);

        if (!row || !container) return;

        // Preservar valores ya escaneados
        const existentes = Array.from(container.querySelectorAll('input')).map(el => el.value);
        container.innerHTML = '';

        if (valor <= 0) {
            row.style.display = 'none';
            return;
        }

        row.style.display = 'table-row';
        badge.textContent = `${valor} S/N requeridos`;

        for (let i = 0; i < valor; i++) {
            const inp = document.createElement('input');
            inp.type = 'text';
            inp.name = `recepcion[${sku}][series][]`;
            inp.className = 'input-control code-mono sn-hid-input';
            inp.placeholder = `Escanear S/N #${i + 1}`;
            inp.required = true;
            inp.value = existentes[i] ?? '';
            container.appendChild(inp);
        }
    }

    function rellenarTodoPendiente() {
        document.querySelectorAll('.input-cant-recibir').forEach(input => {
            input.value = input.dataset.pendiente;
            renderizarCamposSerie(input);
        });
    }

    // Soporte para lector de código de barras HID: Enter avanza al siguiente campo S/N sin enviar el formulario prematuramente
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Enter' && e.target.classList.contains('sn-hid-input')) {
            e.preventDefault();
            const inputs = Array.from(document.querySelectorAll('.sn-hid-input'));
            const idx = inputs.indexOf(e.target);
            if (idx >= 0 && idx < inputs.length - 1) {
                inputs[idx + 1].focus();
            }
        }
    });
</script>
@endpush
