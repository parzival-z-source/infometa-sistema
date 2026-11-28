@extends('layouts.app')

@section('title', 'Directorio de Clientes (CU-17) — InfoMeta')
@section('breadcrumb-parent', 'Panel de Preventa')
@section('breadcrumb-current', 'Clientes')

@section('content')
    <div class="page-header">
        <div class="page-title-group">
            <span class="page-eyebrow">Mostrador Comercial · CU-17</span>
            <h1 class="page-title">Directorio de Clientes</h1>
            <p class="page-subtitle">Registra clientes con CI/NIT único y consulta su historial consolidado de cotizaciones, órdenes y reparaciones.</p>
        </div>
        <div class="header-actions">
            <button type="button" class="btn btn-primary" onclick="abrirModalCrearCliente()">+ Nuevo Cliente</button>
        </div>
    </div>

    <section class="card">
        <form method="GET" action="{{ route('preventa.clientes') }}" class="toolbar">
            <input
                type="text"
                name="buscar"
                value="{{ request('buscar') }}"
                class="input-control search-input"
                placeholder="Buscar por nombre/razón social, CI/NIT, teléfono o correo..."
            />
            <div class="toolbar-filters">
                <span class="badge badge-neutral">{{ $totalClientes }} registrados</span>
                <button type="submit" class="btn btn-secondary">Buscar</button>
                @if (request()->filled('buscar'))
                    <a href="{{ route('preventa.clientes') }}" class="btn btn-secondary">Limpiar</a>
                @endif
            </div>
        </form>

        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>CI / NIT</th>
                        <th>Nombre o Razón Social</th>
                        <th>Contacto</th>
                        <th>Actividad</th>
                        <th style="text-align: right;">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($clientes as $cli)
                        <tr>
                            <td><span class="code-mono">{{ $cli->ci_nit }}</span></td>
                            <td><span class="cell-main">{{ $cli->nombre_razon_social }}</span></td>
                            <td>
                                <span class="cell-main">{{ $cli->telefono ?? 'Sin teléfono' }}</span>
                                <span class="cell-sub">{{ $cli->correo ?? 'Sin correo' }}</span>
                            </td>
                            <td>
                                <div style="display: flex; gap: 6px; flex-wrap: wrap;">
                                    <span class="badge badge-neutral">{{ $cli->cotizaciones_count }} COT</span>
                                    <span class="badge badge-info">{{ $cli->ordenes_maestras_count }} ORD</span>
                                    <span class="badge badge-warning">{{ $cli->reparaciones_count }} REP</span>
                                </div>
                            </td>
                            <td style="text-align: right; white-space: nowrap;">
                                @php
                                    $clientePayload = [
                                        'id_cliente' => $cli->id_cliente,
                                        'nombre_razon_social' => $cli->nombre_razon_social,
                                        'ci_nit' => $cli->ci_nit,
                                        'telefono' => $cli->telefono,
                                        'correo' => $cli->correo,
                                    ];
                                @endphp
                                <div style="display: inline-flex; gap: 6px;">
                                    <a href="{{ route('preventa.clientes.show', $cli->id_cliente) }}" class="btn btn-secondary btn-sm">
                                        Historial
                                    </a>
                                    <button
                                        type="button"
                                        class="btn btn-secondary btn-sm"
                                        data-payload="{{ json_encode($clientePayload, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) }}"
                                        onclick="abrirModalEditarCliente(JSON.parse(this.dataset.payload))"
                                    >
                                        Editar
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" style="text-align: center; padding: 28px; color: var(--text-muted);">
                                No se encontraron clientes registrados.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <!-- MODAL CREAR CLIENTE -->
    <div id="modalCrearCliente" class="modal-backdrop">
        <div class="modal-card">
            <div class="modal-header">
                <div>
                    <h2 class="modal-title">Registrar Nuevo Cliente</h2>
                    <p class="cell-sub">Se valida unicidad estricta de CI / NIT (CU-17 flujo 6b).</p>
                </div>
                <button type="button" class="modal-close" onclick="cerrarModalesCliente()">×</button>
            </div>

            <form method="POST" action="{{ route('preventa.clientes.store') }}" style="display: flex; flex-direction: column; gap: 14px;">
                @csrf
                <input type="hidden" name="_modal" value="crear_cliente" />

                <div class="form-group">
                    <label class="form-label">Nombre Completo o Razón Social *</label>
                    <input type="text" name="nombre_razon_social" value="{{ old('_modal') === 'crear_cliente' ? old('nombre_razon_social') : '' }}" class="input-control" placeholder="Ej. Fernanda Gutiérrez / Empresa Constructora S.R.L." required />
                </div>

                <div class="form-grid-2">
                    <div class="form-group">
                        <label class="form-label">CI / NIT *</label>
                        <input type="text" name="ci_nit" value="{{ old('_modal') === 'crear_cliente' ? old('ci_nit') : '' }}" class="input-control code-mono" placeholder="Ej. 7845120" required />
                    </div>
                    <div class="form-group">
                        <label class="form-label">Teléfono / Celular</label>
                        <input type="text" name="telefono" value="{{ old('_modal') === 'crear_cliente' ? old('telefono') : '' }}" class="input-control" placeholder="Ej. 76012345" />
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label">Correo Electrónico</label>
                    <input type="email" name="correo" value="{{ old('_modal') === 'crear_cliente' ? old('correo') : '' }}" class="input-control" placeholder="cliente@correo.com" />
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" onclick="cerrarModalesCliente()">Cancelar</button>
                    <button type="submit" class="btn btn-primary">Guardar Cliente</button>
                </div>
            </form>
        </div>
    </div>

    <!-- MODAL EDITAR CLIENTE -->
    <div id="modalEditarCliente" class="modal-backdrop">
        <div class="modal-card">
            <div class="modal-header">
                <div>
                    <h2 class="modal-title">Editar Cliente</h2>
                    <p class="cell-sub">Actualiza datos de identificación y contacto.</p>
                </div>
                <button type="button" class="modal-close" onclick="cerrarModalesCliente()">×</button>
            </div>

            <form id="formEditarCliente" method="POST" action="" style="display: flex; flex-direction: column; gap: 14px;">
                @csrf
                @method('PUT')

                <div class="form-group">
                    <label class="form-label">Nombre Completo o Razón Social *</label>
                    <input id="ec_nombre" type="text" name="nombre_razon_social" class="input-control" required />
                </div>

                <div class="form-grid-2">
                    <div class="form-group">
                        <label class="form-label">CI / NIT *</label>
                        <input id="ec_ci_nit" type="text" name="ci_nit" class="input-control code-mono" required />
                    </div>
                    <div class="form-group">
                        <label class="form-label">Teléfono / Celular</label>
                        <input id="ec_telefono" type="text" name="telefono" class="input-control" />
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label">Correo Electrónico</label>
                    <input id="ec_correo" type="email" name="correo" class="input-control" />
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" onclick="cerrarModalesCliente()">Cancelar</button>
                    <button type="submit" class="btn btn-primary">Guardar Cambios</button>
                </div>
            </form>
        </div>
    </div>
@endsection

@push('scripts')
<script>
    const clienteBaseUrl = "{{ url('/preventa/clientes') }}";

    function abrirModalCrearCliente() {
        cerrarModalesCliente();
        document.getElementById('modalCrearCliente').classList.add('open');
    }

    function abrirModalEditarCliente(cli) {
        cerrarModalesCliente();
        document.getElementById('formEditarCliente').action = `${clienteBaseUrl}/${cli.id_cliente}`;
        document.getElementById('ec_nombre').value = cli.nombre_razon_social;
        document.getElementById('ec_ci_nit').value = cli.ci_nit;
        document.getElementById('ec_telefono').value = cli.telefono ?? '';
        document.getElementById('ec_correo').value = cli.correo ?? '';
        document.getElementById('modalEditarCliente').classList.add('open');
    }

    function cerrarModalesCliente() {
        document.getElementById('modalCrearCliente').classList.remove('open');
        document.getElementById('modalEditarCliente').classList.remove('open');
    }

    @if ($errors->any() && old('_modal') === 'crear_cliente')
        abrirModalCrearCliente();
    @endif
</script>
@endpush
