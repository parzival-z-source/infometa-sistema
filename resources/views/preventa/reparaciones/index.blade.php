@extends('layouts.app')

@section('title', 'Recepción Servicio Técnico (CU-18) — InfoMeta')
@section('breadcrumb-parent', 'Panel de Preventa')
@section('breadcrumb-current', 'Recepción Servicio Técnico')

@section('content')
    <div class="page-header">
        <div class="page-title-group">
            <span class="page-eyebrow">Ingreso de Equipos a Taller · CU-18 · RN-04</span>
            <h1 class="page-title">Recepción de Servicio Técnico (REP)</h1>
            <p class="page-subtitle">
                Registra equipos de clientes para diagnóstico directo en Taller sin generar COT ni ORD ni exigir pago previo.
            </p>
        </div>
        <div class="header-actions">
            <a href="{{ route('preventa.presupuestos') }}" class="btn btn-secondary">Presupuestos por Autorizar</a>
            <button type="button" class="btn btn-primary" onclick="document.getElementById('modalNuevaRecepcion').classList.add('open')">
                + Nueva Recepción REP
            </button>
        </div>
    </div>

    <section class="card">
        <form method="GET" action="{{ route('preventa.reparaciones') }}" class="toolbar">
            <input
                type="text"
                name="buscar"
                value="{{ request('buscar') }}"
                class="input-control search-input"
                placeholder="Buscar por código REP, cliente, CI/NIT o descripción del equipo..."
            />
            <div class="toolbar-filters">
                <select name="estado_tecnico" class="input-control">
                    <option value="">Estado Técnico: Todos</option>
                    @foreach ([
                        'Pendiente de Diagnóstico',
                        'En Diagnóstico',
                        'Pendiente de Autorización',
                        'En Reparación',
                        'Control de Calidad',
                        'Lista para Entrega',
                        'Preparada para Devolución',
                        'Derivada a RMA',
                    ] as $est)
                        <option value="{{ $est }}" @selected(request('estado_tecnico') === $est)>{{ $est }}</option>
                    @endforeach
                </select>
                <button type="submit" class="btn btn-secondary">Filtrar</button>
                @if (request()->hasAny(['buscar', 'estado_tecnico']))
                    <a href="{{ route('preventa.reparaciones') }}" class="btn btn-secondary">Limpiar</a>
                @endif
            </div>
        </form>

        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Código REP</th>
                        <th>Cliente</th>
                        <th>Equipo y Falla Reportada</th>
                        <th>Est. Financiero</th>
                        <th>Est. Técnico</th>
                        <th>Est. Entrega</th>
                        <th style="text-align: right;">Comprobante</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($reparaciones as $rep)
                        <tr>
                            <td>
                                <span class="code-mono">{{ $rep->codigo_rep }}</span>
                                <span class="cell-sub">{{ $rep->fecha_ingreso->format('d/m/Y H:i') }}</span>
                            </td>
                            <td>
                                <span class="cell-main">{{ $rep->cliente?->nombre_razon_social }}</span>
                                <span class="cell-sub">CI/NIT: {{ $rep->cliente?->ci_nit }}</span>
                            </td>
                            <td style="max-width: 310px;">
                                <span class="cell-main">{{ $rep->equipo_descripcion }}</span>
                                <span class="cell-sub">{{ \Illuminate\Support\Str::limit($rep->falla_reportada, 75) }}</span>
                            </td>
                            <td>
                                <span class="badge {{ in_array($rep->estado_financiero, ['Pagada', 'Sin Cargo'], true) ? 'badge-success' : 'badge-warning' }}">
                                    {{ $rep->estado_financiero }}
                                </span>
                            </td>
                            <td>
                                <span class="badge {{ $rep->estado_tecnico === 'Lista para Entrega' ? 'badge-success' : ($rep->estado_tecnico === 'Pendiente de Autorización' ? 'badge-warning' : 'badge-info') }}">
                                    {{ $rep->estado_tecnico }}
                                </span>
                            </td>
                            <td>
                                <span class="badge {{ $rep->estado_entrega === 'Pendiente' ? 'badge-neutral' : 'badge-success' }}">
                                    {{ $rep->estado_entrega }}
                                </span>
                            </td>
                            <td style="text-align: right;">
                                <a href="{{ route('preventa.reparaciones.comprobante', $rep->codigo_rep) }}" class="btn btn-secondary btn-sm">
                                    Imprimir Orden
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" style="text-align: center; padding: 28px; color: var(--text-muted);">
                                No existen órdenes de reparación registradas todavía.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <!-- MODAL NUEVA RECEPCIÓN REP -->
    <div id="modalNuevaRecepcion" class="modal-backdrop">
        <div class="modal-card" style="max-width: 640px;">
            <div class="modal-header">
                <div>
                    <h2 class="modal-title">Registrar Recepción de Equipo (CU-18)</h2>
                    <p class="cell-sub">Genera código <span class="code-mono">REP-000000</span> e ingresa directo a la bandeja del Técnico.</p>
                </div>
                <button type="button" class="modal-close" onclick="document.getElementById('modalNuevaRecepcion').classList.remove('open')">×</button>
            </div>

            <form method="POST" action="{{ route('preventa.reparaciones.store') }}" enctype="multipart/form-data" style="display: flex; flex-direction: column; gap: 14px;">
                @csrf

                <div class="form-group">
                    <div style="display: flex; justify-content: space-between; align-items: center;">
                        <label class="form-label">Cliente Propietario *</label>
                        <button type="button" class="btn btn-secondary btn-sm" style="height: 26px; font-size: 11.5px;" onclick="document.getElementById('modalCliRapRep').classList.add('open')">
                            + Nuevo Cliente
                        </button>
                    </div>
                    <select id="rep_id_cliente" name="id_cliente" class="input-control" required>
                        <option value="">Selecciona cliente...</option>
                        @foreach ($clientes as $cli)
                            <option value="{{ $cli->id_cliente }}" @selected((string) old('id_cliente') === (string) $cli->id_cliente)>
                                {{ $cli->ci_nit }} — {{ $cli->nombre_razon_social }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="form-group">
                    <label class="form-label">Descripción del Equipo (Tipo, Marca, Modelo y S/N si aplica) *</label>
                    <input
                        type="text"
                        name="equipo_descripcion"
                        value="{{ old('equipo_descripcion') }}"
                        class="input-control"
                        placeholder="Ej. Laptop ASUS TUF F15 FX506 · S/N M8NRKD012345"
                        required
                    />
                </div>

                <div class="form-group">
                    <label class="form-label">Accesorios Recibidos y Estado Físico Externo</label>
                    <input
                        type="text"
                        name="accesorios_recibidos"
                        value="{{ old('accesorios_recibidos') }}"
                        class="input-control"
                        placeholder="Ej. Cargador original 180W, bolso negro, rayón leve en tapa"
                    />
                </div>

                <div class="form-group">
                    <label class="form-label">Falla Reportada por el Cliente *</label>
                    <textarea
                        name="falla_reportada"
                        rows="3"
                        class="input-control"
                        placeholder="Describe el síntoma reportado (ej. se apaga a los 10 minutos de uso, no da video HDMI)..."
                        required
                    >{{ old('falla_reportada') }}</textarea>
                </div>

                <div class="form-group">
                    <label class="form-label">Fotografías Opcionales de Recepción (se comprimen a WebP &lt; 500 KB)</label>
                    <input type="file" name="fotos_recepcion[]" accept="image/*" multiple class="input-control" style="padding-top: 7px;" />
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" onclick="document.getElementById('modalNuevaRecepcion').classList.remove('open')">Cancelar</button>
                    <button type="submit" class="btn btn-primary">Registrar Ingreso REP</button>
                </div>
            </form>
        </div>
    </div>

    <!-- MODAL CLIENTE RÁPIDO INLINE -->
    <div id="modalCliRapRep" class="modal-backdrop">
        <div class="modal-card">
            <div class="modal-header">
                <h2 class="modal-title">Nuevo Cliente Rápido</h2>
                <button type="button" class="modal-close" onclick="document.getElementById('modalCliRapRep').classList.remove('open')">×</button>
            </div>
            <div id="errCliRapRep" class="banner-danger" style="display: none;"></div>
            <div style="display: flex; flex-direction: column; gap: 12px;">
                <input id="crr_nombre" type="text" class="input-control" placeholder="Nombre completo o razón social *" />
                <div class="form-grid-2">
                    <input id="crr_ci" type="text" class="input-control code-mono" placeholder="CI / NIT *" />
                    <input id="crr_tel" type="text" class="input-control" placeholder="Teléfono" />
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-primary" onclick="crearClienteRapidoRep()">Guardar y Seleccionar</button>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
<script>
    async function crearClienteRapidoRep() {
        const err = document.getElementById('errCliRapRep');
        err.style.display = 'none';
        const resp = await fetch("{{ route('preventa.clientes.rapido') }}", {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
            },
            body: JSON.stringify({
                nombre_razon_social: document.getElementById('crr_nombre').value,
                ci_nit: document.getElementById('crr_ci').value,
                telefono: document.getElementById('crr_tel').value,
            }),
        });
        const data = await resp.json();
        if (!resp.ok) {
            err.textContent = data?.errors ? Object.values(data.errors)[0][0] : 'Error al registrar cliente.';
            err.style.display = 'block';
            return;
        }
        const sel = document.getElementById('rep_id_cliente');
        const opt = document.createElement('option');
        opt.value = data.cliente.id_cliente;
        opt.textContent = `${data.cliente.ci_nit} — ${data.cliente.nombre_razon_social}`;
        opt.selected = true;
        sel.appendChild(opt);
        document.getElementById('modalCliRapRep').classList.remove('open');
    }
</script>
@endpush
