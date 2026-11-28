@extends('layouts.app')

@section('title', 'Proveedores — InfoMeta')
@section('breadcrumb-parent', 'Panel de Administrador')
@section('breadcrumb-current', 'Proveedores')

@section('content')
    <div class="page-header">
        <div class="page-title-group">
            <span class="page-eyebrow">Abastecimiento · CU-11</span>
            <h1 class="page-title">Gestión de Proveedores</h1>
            <p class="page-subtitle">Administra distribuidores oficiales de hardware y garantías RMA.</p>
        </div>
        <div class="header-actions">
            <a href="{{ route('admin.compras') }}" class="btn btn-secondary">← Volver a Compras</a>
            <button type="button" class="btn btn-primary" onclick="abrirModalCrearProveedor()">+ Nuevo Proveedor</button>
        </div>
    </div>

    <!-- KPIs -->
    <section class="kpi-grid">
        <div class="kpi-card">
            <div class="kpi-info">
                <span class="kpi-label">Proveedores registrados</span>
                <span class="kpi-value">{{ $totalProveedores }}</span>
                <span class="kpi-meta">Directorio de abastecimiento</span>
            </div>
            <div class="kpi-icon blue">PRV</div>
        </div>
        <div class="kpi-card">
            <div class="kpi-info">
                <span class="kpi-label">Proveedores activos</span>
                <span class="kpi-value">{{ $proveedoresActivos }}</span>
                <span class="kpi-meta positive">Habilitados para compras y RMA</span>
            </div>
            <div class="kpi-icon green">ACT</div>
        </div>
        <div class="kpi-card">
            <div class="kpi-info">
                <span class="kpi-label">Proveedores inactivos</span>
                <span class="kpi-value">{{ $proveedoresInactivos }}</span>
                <span class="kpi-meta">Conservan historial de compras</span>
            </div>
            <div class="kpi-icon amber">INA</div>
        </div>
    </section>

    <!-- Tabla de Proveedores -->
    <section class="card">
        <form method="GET" action="{{ route('admin.proveedores.index') }}" class="toolbar">
            <input
                type="text"
                name="buscar"
                value="{{ request('buscar') }}"
                class="input-control search-input"
                placeholder="Buscar por razón social, NIT o teléfono..."
            />
            <div class="toolbar-filters">
                <select name="estado" class="input-control">
                    <option value="">Estado: Todos</option>
                    <option value="Activo" @selected(request('estado') === 'Activo')>Activo</option>
                    <option value="Inactivo" @selected(request('estado') === 'Inactivo')>Inactivo</option>
                </select>
                <button type="submit" class="btn btn-secondary">Filtrar</button>
                @if (request()->hasAny(['buscar', 'estado']))
                    <a href="{{ route('admin.proveedores.index') }}" class="btn btn-secondary">Limpiar</a>
                @endif
            </div>
        </form>

        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>NIT</th>
                        <th>Razón Social</th>
                        <th>Teléfono</th>
                        <th>Compras</th>
                        <th>Estado</th>
                        <th style="text-align: right;">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($proveedores as $prov)
                        <tr>
                            <td><span class="code-mono">{{ $prov->nit }}</span></td>
                            <td><span class="cell-main">{{ $prov->razon_social }}</span></td>
                            <td>{{ $prov->telefono ?? '—' }}</td>
                            <td><span class="code-mono">{{ $prov->compras_count }}</span></td>
                            <td>
                                @if ($prov->estado === 'Activo')
                                    <span class="badge badge-success">● Activo</span>
                                @else
                                    <span class="badge badge-danger">● Inactivo</span>
                                @endif
                            </td>
                            <td style="text-align: right;">
                                @php
                                    $provPayload = [
                                        'id_proveedor' => $prov->id_proveedor,
                                        'razon_social' => $prov->razon_social,
                                        'nit' => $prov->nit,
                                        'telefono' => $prov->telefono,
                                        'estado' => $prov->estado,
                                    ];
                                @endphp
                                <button
                                    type="button"
                                    class="btn btn-secondary btn-sm"
                                    data-payload="{{ json_encode($provPayload, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) }}"
                                    onclick="abrirModalEditarProveedor(JSON.parse(this.dataset.payload))"
                                >
                                    Editar
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" style="text-align: center; padding: 28px; color: var(--text-muted);">
                                No hay proveedores registrados todavía.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <!-- MODAL CREAR PROVEEDOR -->
    <div id="modalCrearProveedor" class="modal-backdrop">
        <div class="modal-card">
            <div class="modal-header">
                <div>
                    <h2 class="modal-title">Nuevo Proveedor</h2>
                    <p class="cell-sub">Registra un distribuidor mayorista con NIT único.</p>
                </div>
                <button type="button" class="modal-close" onclick="cerrarModalesProveedor()">×</button>
            </div>

            <form method="POST" action="{{ route('admin.proveedores.store') }}" style="display: flex; flex-direction: column; gap: 14px;">
                @csrf
                <div class="form-group">
                    <label for="p_razon_social" class="form-label">Razón Social *</label>
                    <input id="p_razon_social" type="text" name="razon_social" class="input-control" placeholder="Ej. TechDist Bolivia S.R.L." required />
                </div>
                <div class="form-grid-2">
                    <div class="form-group">
                        <label for="p_nit" class="form-label">NIT *</label>
                        <input id="p_nit" type="text" name="nit" class="input-control code-mono" placeholder="Ej. 324567028" required />
                    </div>
                    <div class="form-group">
                        <label for="p_telefono" class="form-label">Teléfono</label>
                        <input id="p_telefono" type="text" name="telefono" class="input-control" placeholder="Ej. 3-3456789" />
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" onclick="cerrarModalesProveedor()">Cancelar</button>
                    <button type="submit" class="btn btn-primary">Guardar Proveedor</button>
                </div>
            </form>
        </div>
    </div>

    <!-- MODAL EDITAR PROVEEDOR -->
    <div id="modalEditarProveedor" class="modal-backdrop">
        <div class="modal-card">
            <div class="modal-header">
                <div>
                    <h2 class="modal-title">Editar Proveedor</h2>
                    <p class="cell-sub">Actualiza datos de contacto o estado del proveedor.</p>
                </div>
                <button type="button" class="modal-close" onclick="cerrarModalesProveedor()">×</button>
            </div>

            <form id="formEditarProveedor" method="POST" action="" style="display: flex; flex-direction: column; gap: 14px;">
                @csrf
                @method('PUT')
                <div class="form-group">
                    <label for="ep_razon_social" class="form-label">Razón Social *</label>
                    <input id="ep_razon_social" type="text" name="razon_social" class="input-control" required />
                </div>
                <div class="form-grid-2">
                    <div class="form-group">
                        <label for="ep_nit" class="form-label">NIT *</label>
                        <input id="ep_nit" type="text" name="nit" class="input-control code-mono" required />
                    </div>
                    <div class="form-group">
                        <label for="ep_telefono" class="form-label">Teléfono</label>
                        <input id="ep_telefono" type="text" name="telefono" class="input-control" />
                    </div>
                </div>
                <div class="form-group">
                    <label for="ep_estado" class="form-label">Estado *</label>
                    <select id="ep_estado" name="estado" class="input-control" required>
                        <option value="Activo">Activo</option>
                        <option value="Inactivo">Inactivo</option>
                    </select>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" onclick="cerrarModalesProveedor()">Cancelar</button>
                    <button type="submit" class="btn btn-primary">Guardar Cambios</button>
                </div>
            </form>
        </div>
    </div>
@endsection

@push('scripts')
<script>
    const proveedorBaseUrl = "{{ url('/admin/proveedores') }}";

    function abrirModalCrearProveedor() {
        cerrarModalesProveedor();
        document.getElementById('modalCrearProveedor').classList.add('open');
    }

    function abrirModalEditarProveedor(prov) {
        cerrarModalesProveedor();
        document.getElementById('formEditarProveedor').action = `${proveedorBaseUrl}/${prov.id_proveedor}`;
        document.getElementById('ep_razon_social').value = prov.razon_social;
        document.getElementById('ep_nit').value = prov.nit;
        document.getElementById('ep_telefono').value = prov.telefono ?? '';
        document.getElementById('ep_estado').value = prov.estado;
        document.getElementById('modalEditarProveedor').classList.add('open');
    }

    function cerrarModalesProveedor() {
        document.getElementById('modalCrearProveedor').classList.remove('open');
        document.getElementById('modalEditarProveedor').classList.remove('open');
    }
</script>
@endpush
