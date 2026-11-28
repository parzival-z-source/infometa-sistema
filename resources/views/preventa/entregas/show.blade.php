@extends('layouts.app')

@section('title', 'Registrar Entrega ' . $codigo . ' (CU-19) — InfoMeta')
@section('breadcrumb-parent', 'Entregas')
@section('breadcrumb-current', $codigo)

@section('content')
    @php
        $seriesListas = $progresoSeries ? $progresoSeries['completo'] : true;
        $puedeConfirmar = $diagnostico['habilitado'] && $seriesListas;
    @endphp

    <div class="page-header">
        <div class="page-title-group">
            <span class="page-eyebrow">Formalización de Entrega · CU-19 · RN-01 · RN-12</span>
            <h1 class="page-title">Entrega de <span class="code-mono" style="font-size: 26px; color: var(--primary);">{{ $codigo }}</span></h1>
            <p class="page-subtitle">Titular: <strong>{{ $clienteNombre }}</strong> (CI/NIT: <span class="code-mono">{{ $clienteCi }}</span>)</p>
        </div>
        <div class="header-actions">
            <a href="{{ route('preventa.entregas') }}" class="btn btn-secondary">← Volver a Entregas</a>
        </div>
    </div>

    @if (! $diagnostico['habilitado'])
        <div class="banner-danger">
            <strong>Entrega bloqueada:</strong> {{ $diagnostico['motivo'] }}
        </div>
    @endif

    <!-- RF-07.4 / RN-01: Trazabilidad S/N + WebP obligatoria en Venta Directa antes de entregar -->
    @if ($orden && $orden->tipo_orden === 'Venta Directa' && $progresoSeries['total_requeridos'] > 0 && $diagnostico['habilitado'])
        <div class="form-grid-2" style="align-items: start;">
            <section class="card">
                <div class="toolbar">
                    <div>
                        <span class="cell-main" style="font-size: 15px;">Registro Obligatorio de S/N y Foto Etiqueta (Venta Directa)</span>
                        <span class="cell-sub">Progreso: {{ $progresoSeries['total_registrados'] }} de {{ $progresoSeries['total_requeridos'] }} unidades serializadas respaldadas.</span>
                    </div>
                    <span class="badge {{ $progresoSeries['completo'] ? 'badge-success' : 'badge-warning' }}">
                        {{ $progresoSeries['completo'] ? '● Completo' : 'Pendiente' }}
                    </span>
                </div>

                @if (! $progresoSeries['completo'])
                    <form method="POST" action="{{ route('preventa.entregas.ord.series', $orden->codigo_ord) }}" enctype="multipart/form-data" class="card-body" style="display: flex; flex-direction: column; gap: 14px;">
                        @csrf
                        <div class="form-group">
                            <label class="form-label">Producto Serializado *</label>
                            <select id="ent_sku" name="sku" class="input-control" onchange="cargarDatalistEntrega()" required>
                                @foreach ($progresoSeries['items'] as $it)
                                    @if ($it['requiere_serie'] && $it['pendientes'] > 0)
                                        <option value="{{ $it['sku'] }}">{{ $it['sku'] }} — {{ $it['nombre'] }} (Faltan {{ $it['pendientes'] }})</option>
                                    @endif
                                @endforeach
                            </select>
                        </div>

                        <div class="form-grid-2">
                            <div class="form-group">
                                <label class="form-label">Número de Serie (S/N) *</label>
                                <input type="text" name="numero_serie" list="dlEntSeries" class="input-control code-mono" placeholder="Escanear S/N..." required />
                                <datalist id="dlEntSeries"></datalist>
                            </div>
                            <div class="form-group">
                                <label class="form-label">Fotografía Etiqueta (&lt; 500 KB WebP) *</label>
                                <input type="file" name="foto_etiqueta" accept="image/*" class="input-control" style="padding-top: 7px;" required />
                            </div>
                        </div>

                        <div style="display: flex; justify-content: flex-end;">
                            <button type="submit" class="btn btn-primary btn-sm">Vincular S/N y Foto WebP</button>
                        </div>
                    </form>
                @else
                    <div class="card-body">
                        <div class="banner-success">Todas las unidades serializadas de esta Venta Directa ya tienen S/N y fotografía WebP registrada.</div>
                    </div>
                @endif
            </section>

            @if ($urlMovil && $qrSvg)
                <section class="card">
                    <div class="toolbar">
                        <span class="cell-main" style="font-size: 15px;">Captura Móvil Opcional por QR</span>
                    </div>
                    <div class="card-body" style="display: flex; align-items: center; gap: 18px; flex-wrap: wrap;">
                        <div style="padding: 6px; border: 1px solid var(--border-light); border-radius: var(--radius-md); background: #FFF;">
                            {!! $qrSvg !!}
                        </div>
                        <div style="flex: 1; min-width: 190px;">
                            <p class="cell-sub" style="margin-bottom: 10px;">Escanea el QR para tomar fotos de etiquetas S/N en mostrador desde tu celular.</p>
                            <a href="{{ $urlMovil }}" target="_blank" class="btn btn-secondary btn-sm">Abrir vista móvil</a>
                        </div>
                    </div>
                </section>
            @endif
        </div>
    @endif

    <!-- Resumen de Ítems / Equipo a Entregar -->
    <section class="card">
        <div class="toolbar">
            <span class="cell-main" style="font-size: 15px;">Detalle Físico a Entregar</span>
        </div>
        <div class="card-body">
            @if ($orden && $progresoSeries)
                <div class="table-responsive">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>SKU</th>
                                <th>Producto</th>
                                <th>Cant.</th>
                                <th>Series Respaldadas</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($progresoSeries['items'] as $it)
                                <tr>
                                    <td><span class="code-mono">{{ $it['sku'] }}</span></td>
                                    <td>{{ $it['nombre'] }}</td>
                                    <td><strong>{{ $it['cantidad_requerida'] }}</strong></td>
                                    <td>
                                        @if (! $it['requiere_serie'])
                                            <span class="cell-sub">Sin serie</span>
                                        @elseif (! empty($it['unidades_registradas']))
                                            @foreach ($it['unidades_registradas'] as $u)
                                                <span class="badge badge-info code-mono">{{ $u->numero_serie }}</span>
                                            @endforeach
                                        @else
                                            <span class="badge badge-warning">Falta S/N</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @elseif ($reparacion)
                <p><strong>Equipo:</strong> {{ $reparacion->equipo_descripcion }} · <strong>Estado Técnico:</strong> {{ $reparacion->estado_tecnico }}</p>
            @elseif ($rma)
                <p>
                    <strong>Producto RMA:</strong> {{ $rma->producto?->nombre }} ({{ $rma->sku }}) ·
                    <strong>Resolución:</strong> {{ $rma->tipo_resolucion }} ·
                    <strong>S/N entregado:</strong> <span class="code-mono">{{ $rma->numero_serie_reemplazo ?? $rma->numero_serie_defectuoso }}</span>
                </p>
            @endif
        </div>
    </section>

    <!-- Formulario de Confirmación de Receptor -->
    @if ($diagnostico['habilitado'])
        <section class="card">
            <div class="toolbar">
                <span class="cell-main" style="font-size: 15px;">Datos del Receptor y Emisión de Acta</span>
            </div>
            <form method="POST" action="{{ route('preventa.entregas.confirmar', [$tipo, $codigo]) }}" class="card-body" style="display: flex; flex-direction: column; gap: 16px;">
                @csrf
                @if (! $seriesListas)
                    <div class="banner-warning">
                        <strong>Requisito previo (RN-01):</strong> Completa arriba el escaneo de S/N y fotografía WebP de cada producto serializado para habilitar «Confirmar Entrega».
                    </div>
                @endif

                <div class="form-grid-2">
                    <div class="form-group">
                        <label class="form-label">Nombre Completo del Receptor *</label>
                        <input type="text" name="receptor_nombre" value="{{ old('receptor_nombre', $clienteNombre) }}" class="input-control" required />
                    </div>
                    <div class="form-group">
                        <label class="form-label">Cédula de Identidad (CI) del Receptor *</label>
                        <input type="text" name="receptor_ci" value="{{ old('receptor_ci', $clienteCi) }}" class="input-control code-mono" required />
                    </div>
                </div>

                <div style="display: flex; justify-content: flex-end;">
                    <button
                        type="submit"
                        class="btn btn-primary"
                        @disabled(! $puedeConfirmar)
                        style="{{ ! $puedeConfirmar ? 'opacity: 0.5; cursor: not-allowed;' : '' }}"
                    >
                        Confirmar Entrega y Emitir Acta Imprimible
                    </button>
                </div>
            </form>
        </section>
    @endif
@endsection

@push('scripts')
@php
    $seriesDispEntregaJs = $seriesDisponiblesPorSku->map(fn ($c) => $c->pluck('numero_serie')->values());
@endphp
<script>
    const seriesDispEntrega = {!! json_encode($seriesDispEntregaJs, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!};
    function cargarDatalistEntrega() {
        const sku = document.getElementById('ent_sku')?.value;
        const dl = document.getElementById('dlEntSeries');
        if (!dl) return;
        const arr = (sku && seriesDispEntrega[sku]) ? seriesDispEntrega[sku] : [];
        dl.innerHTML = arr.map(s => `<option value="${s}"></option>`).join('');
    }
    cargarDatalistEntrega();
</script>
@endpush
