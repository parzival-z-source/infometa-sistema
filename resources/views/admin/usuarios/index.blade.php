@extends('layouts.app')

@section('title', 'Usuarios y Roles (CU-13) — InfoMeta')
@section('breadcrumb-parent', 'Panel de Administrador')
@section('breadcrumb-current', 'Usuarios y Roles')

@section('content')
    <div class="page-header">
        <div class="page-title-group">
            <span class="page-eyebrow">Seguridad y Acceso · CU-13</span>
            <h1 class="page-title">Gestión de Usuarios y Roles</h1>
            <p class="page-subtitle">
                Administra las cuentas del personal bajo el principio de rol único (RN-06) y baja lógica sin eliminación física.
            </p>
        </div>
        <div class="header-actions">
            <button type="button" class="btn btn-primary" onclick="abrirModalCrear()">
                + Nuevo Usuario
            </button>
        </div>
    </div>

    <!-- KPIs -->
    <section class="kpi-grid">
        <div class="kpi-card">
            <div class="kpi-info">
                <span class="kpi-label">Total de cuentas</span>
                <span class="kpi-value">{{ $totalUsuarios }}</span>
                <span class="kpi-meta">4 roles institucionales disponibles</span>
            </div>
            <div class="kpi-icon blue">USR</div>
        </div>

        <div class="kpi-card">
            <div class="kpi-info">
                <span class="kpi-label">Cuentas activas</span>
                <span class="kpi-value">{{ $usuariosActivos }}</span>
                <span class="kpi-meta positive">Con acceso habilitado al sistema</span>
            </div>
            <div class="kpi-icon green">ACT</div>
        </div>

        <div class="kpi-card">
            <div class="kpi-info">
                <span class="kpi-label">Cuentas inactivas</span>
                <span class="kpi-value" style="color: {{ $usuariosInactivos > 0 ? 'var(--warning-accent)' : 'var(--text-primary)' }};">{{ $usuariosInactivos }}</span>
                <span class="kpi-meta {{ $usuariosInactivos > 0 ? 'warning' : '' }}">Bloqueadas por baja lógica</span>
            </div>
            <div class="kpi-icon amber">INA</div>
        </div>
    </section>

    <!-- Tabla de Usuarios -->
    <section class="card">
        <form method="GET" action="{{ route('admin.usuarios.index') }}" class="toolbar">
            <input
                type="text"
                name="buscar"
                value="{{ request('buscar') }}"
                class="input-control search-input"
                placeholder="Buscar por nombre completo, CI o correo..."
            />
            <div class="toolbar-filters">
                <select name="id_rol" class="input-control">
                    <option value="">Todos los roles</option>
                    @foreach ($roles as $rol)
                        <option value="{{ $rol->id_rol }}" @selected((string) request('id_rol') === (string) $rol->id_rol)>
                            {{ $rol->nombre }}
                        </option>
                    @endforeach
                </select>
                <select name="estado" class="input-control">
                    <option value="">Estado: Todos</option>
                    <option value="Activo" @selected(request('estado') === 'Activo')>Activo</option>
                    <option value="Inactivo" @selected(request('estado') === 'Inactivo')>Inactivo</option>
                </select>
                <button type="submit" class="btn btn-secondary">Filtrar</button>
                @if (request()->hasAny(['buscar', 'id_rol', 'estado']))
                    <a href="{{ route('admin.usuarios.index') }}" class="btn btn-secondary">Limpiar</a>
                @endif
            </div>
        </form>

        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>CI</th>
                        <th>Usuario</th>
                        <th>Rol Único</th>
                        <th>Estado</th>
                        <th>Último Acceso</th>
                        <th style="text-align: right;">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($usuarios as $usuario)
                        <tr>
                            <td><span class="code-mono">{{ $usuario->ci }}</span></td>
                            <td>
                                <span class="cell-main">{{ $usuario->nombre_completo }}</span>
                                <span class="cell-sub">{{ $usuario->correo }}</span>
                            </td>
                            <td>
                                <span class="badge badge-info">{{ $usuario->rol?->nombre ?? 'Sin rol' }}</span>
                            </td>
                            <td>
                                @if ($usuario->estado === 'Activo')
                                    <span class="badge badge-success">● Activo</span>
                                @else
                                    <span class="badge badge-danger">● Inactivo</span>
                                @endif
                            </td>
                            <td>
                                @if ($usuario->ultimo_acceso)
                                    <span class="code-mono">{{ $usuario->ultimo_acceso->format('d/m/Y H:i') }}</span>
                                @else
                                    <span class="cell-sub">Sin accesos registrados</span>
                                @endif
                            </td>
                            <td style="text-align: right; white-space: nowrap;">
                                @php
                                    $usuarioPayload = [
                                        'id_usuario' => $usuario->id_usuario,
                                        'nombre_completo' => $usuario->nombre_completo,
                                        'ci' => $usuario->ci,
                                        'correo' => $usuario->correo,
                                        'id_rol' => $usuario->id_rol,
                                    ];
                                @endphp
                                <div style="display: inline-flex; gap: 8px; align-items: center;">
                                    <button
                                        type="button"
                                        class="btn btn-secondary btn-sm"
                                        data-payload="{{ json_encode($usuarioPayload, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) }}"
                                        onclick="abrirModalEditar(JSON.parse(this.dataset.payload))"
                                    >
                                        Editar
                                    </button>

                                    @if ($usuario->id_usuario === auth()->id())
                                        <span class="badge badge-neutral">Sesión actual</span>
                                    @else
                                        <form
                                            method="POST"
                                            action="{{ route('admin.usuarios.toggle-estado', $usuario) }}"
                                            style="display: inline;"
                                            onsubmit="return confirm('¿Confirmas {{ $usuario->estado === 'Activo' ? 'inactivar' : 'reactivar' }} la cuenta de {{ addslashes($usuario->nombre_completo) }}?');"
                                        >
                                            @csrf
                                            @method('PATCH')
                                            @if ($usuario->estado === 'Activo')
                                                <button type="submit" class="btn btn-danger-outline btn-sm">Inactivar</button>
                                            @else
                                                <button type="submit" class="btn btn-success-outline btn-sm">Activar</button>
                                            @endif
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" style="text-align: center; padding: 28px; color: var(--text-muted);">
                                No se encontraron usuarios con los criterios aplicados.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <div class="banner-info">
        <strong>Política de seguridad (RN-06 y RNF-08):</strong> Cada usuario posee un único rol asignado sin privilegios cruzados. Las cuentas inactivadas conservan su historial auditable y no pueden eliminarse físicamente.
    </div>

    <!-- MODAL CREAR USUARIO -->
    <div id="modalCrearUsuario" class="modal-backdrop">
        <div class="modal-card">
            <div class="modal-header">
                <div>
                    <h2 class="modal-title">Registrar Nuevo Usuario</h2>
                    <p class="cell-sub">Crea una cuenta institucional con un único rol asignado.</p>
                </div>
                <button type="button" class="modal-close" onclick="cerrarModales()">×</button>
            </div>

            <form method="POST" action="{{ route('admin.usuarios.store') }}" style="display: flex; flex-direction: column; gap: 16px;">
                @csrf
                <input type="hidden" name="_modal" value="crear" />

                <div class="form-group">
                    <label for="crear_nombre_completo" class="form-label">Nombre Completo *</label>
                    <input
                        id="crear_nombre_completo"
                        type="text"
                        name="nombre_completo"
                        value="{{ old('_modal') === 'crear' ? old('nombre_completo') : '' }}"
                        class="input-control"
                        placeholder="Ej. Carlos Mendoza Rojas"
                        required
                    />
                </div>

                <div class="form-grid-2">
                    <div class="form-group">
                        <label for="crear_ci" class="form-label">Cédula de Identidad (CI) *</label>
                        <input
                            id="crear_ci"
                            type="text"
                            name="ci"
                            value="{{ old('_modal') === 'crear' ? old('ci') : '' }}"
                            class="input-control"
                            placeholder="Ej. 8945123"
                            required
                        />
                    </div>
                    <div class="form-group">
                        <label for="crear_id_rol" class="form-label">Rol Único *</label>
                        <select id="crear_id_rol" name="id_rol" class="input-control" required>
                            <option value="">Selecciona un rol</option>
                            @foreach ($roles as $rol)
                                <option value="{{ $rol->id_rol }}" @selected(old('_modal') === 'crear' && (string) old('id_rol') === (string) $rol->id_rol)>
                                    {{ $rol->nombre }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="form-grid-2">
                    <div class="form-group">
                        <label for="crear_correo" class="form-label">Correo Institucional *</label>
                        <input
                            id="crear_correo"
                            type="email"
                            name="correo"
                            value="{{ old('_modal') === 'crear' ? old('correo') : '' }}"
                            class="input-control"
                            placeholder="empleado@infometa.bo"
                            required
                        />
                    </div>
                    <div class="form-group">
                        <label for="crear_password" class="form-label">Contraseña (mín. 8 caract.) *</label>
                        <input
                            id="crear_password"
                            type="password"
                            name="password"
                            class="input-control"
                            minlength="8"
                            placeholder="••••••••"
                            required
                        />
                    </div>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" onclick="cerrarModales()">Cancelar</button>
                    <button type="submit" class="btn btn-primary">Guardar Usuario</button>
                </div>
            </form>
        </div>
    </div>

    <!-- MODAL EDITAR USUARIO -->
    <div id="modalEditarUsuario" class="modal-backdrop">
        <div class="modal-card">
            <div class="modal-header">
                <div>
                    <h2 class="modal-title">Editar Usuario</h2>
                    <p class="cell-sub">Actualiza datos personales, rol único o contraseña opcional.</p>
                </div>
                <button type="button" class="modal-close" onclick="cerrarModales()">×</button>
            </div>

            <form id="formEditarUsuario" method="POST" action="" style="display: flex; flex-direction: column; gap: 16px;">
                @csrf
                @method('PUT')

                <div class="form-group">
                    <label for="editar_nombre_completo" class="form-label">Nombre Completo *</label>
                    <input
                        id="editar_nombre_completo"
                        type="text"
                        name="nombre_completo"
                        class="input-control"
                        required
                    />
                </div>

                <div class="form-grid-2">
                    <div class="form-group">
                        <label for="editar_ci" class="form-label">Cédula de Identidad (CI) *</label>
                        <input
                            id="editar_ci"
                            type="text"
                            name="ci"
                            class="input-control"
                            required
                        />
                    </div>
                    <div class="form-group">
                        <label for="editar_id_rol" class="form-label">Rol Único *</label>
                        <select id="editar_id_rol" name="id_rol" class="input-control" required>
                            @foreach ($roles as $rol)
                                <option value="{{ $rol->id_rol }}">{{ $rol->nombre }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="form-grid-2">
                    <div class="form-group">
                        <label for="editar_correo" class="form-label">Correo Institucional *</label>
                        <input
                            id="editar_correo"
                            type="email"
                            name="correo"
                            class="input-control"
                            required
                        />
                    </div>
                    <div class="form-group">
                        <label for="editar_password" class="form-label">Nueva Contraseña (opcional)</label>
                        <input
                            id="editar_password"
                            type="password"
                            name="password"
                            class="input-control"
                            minlength="8"
                            placeholder="Dejar vacío para mantener"
                        />
                    </div>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" onclick="cerrarModales()">Cancelar</button>
                    <button type="submit" class="btn btn-primary">Guardar Cambios</button>
                </div>
            </form>
        </div>
    </div>
@endsection

@push('scripts')
<script>
    const baseUpdateUrl = "{{ url('/admin/usuarios') }}";

    function abrirModalCrear() {
        cerrarModales();
        document.getElementById('modalCrearUsuario').classList.add('open');
    }

    function abrirModalEditar(usuario) {
        cerrarModales();
        document.getElementById('formEditarUsuario').action = `${baseUpdateUrl}/${usuario.id_usuario}`;
        document.getElementById('editar_nombre_completo').value = usuario.nombre_completo;
        document.getElementById('editar_ci').value = usuario.ci;
        document.getElementById('editar_correo').value = usuario.correo;
        document.getElementById('editar_id_rol').value = usuario.id_rol;
        document.getElementById('editar_password').value = '';
        document.getElementById('modalEditarUsuario').classList.add('open');
    }

    function cerrarModales() {
        document.getElementById('modalCrearUsuario').classList.remove('open');
        document.getElementById('modalEditarUsuario').classList.remove('open');
    }

    @if ($errors->any() && old('_modal') === 'crear')
        abrirModalCrear();
    @endif
</script>
@endpush
