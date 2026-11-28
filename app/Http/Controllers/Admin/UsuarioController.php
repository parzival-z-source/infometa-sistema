<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Rol;
use App\Models\Usuario;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class UsuarioController extends Controller
{
    private const UBICACION_DEFAULT = 'Alto San Pedro · Santa Cruz';

    public function index(Request $request): View
    {
        $query = Usuario::with('rol')->orderBy('id_usuario');

        $termino = trim((string) $request->input('q', $request->input('buscar', '')));
        if ($termino !== '') {
            $query->where(function ($q) use ($termino) {
                $q->where('nombre_completo', 'like', "%{$termino}%")
                    ->orWhere('ci', 'like', "%{$termino}%")
                    ->orWhere('correo', 'like', "%{$termino}%");
            });
        }

        $rolFiltro = trim((string) $request->input('rol', $request->input('id_rol', '')));
        if ($rolFiltro !== '' && $rolFiltro !== 'Todos') {
            if (ctype_digit($rolFiltro)) {
                $query->where('id_rol', (int) $rolFiltro);
            } else {
                $query->whereHas('rol', fn ($r) => $r->where('nombre', $rolFiltro));
            }
        }

        $estadoFiltro = trim((string) $request->input('estado', ''));
        if (in_array($estadoFiltro, ['Activo', 'Inactivo'], true)) {
            $query->where('estado', $estadoFiltro);
        }

        $usuarios = $query->paginate(10)->withQueryString();

        $ordenRoles = [
            'Asesor de Ventas' => 1,
            'Técnico de Ensamblaje' => 2,
            'Cajero' => 3,
            'Administrador' => 4,
        ];
        $roles = Rol::all()->sortBy(fn (Rol $r) => $ordenRoles[$r->nombre] ?? 99)->values();

        $totalEmpleados = Usuario::count();
        $accesosActivos = Usuario::where('estado', 'Activo')->count();
        $accesosInactivos = Usuario::where('estado', 'Inactivo')->count();

        // Alias de compatibilidad
        $totalUsuarios = $totalEmpleados;
        $usuariosActivos = $accesosActivos;
        $usuariosInactivos = $accesosInactivos;

        return view('admin.usuarios.index', compact(
            'usuarios',
            'roles',
            'totalEmpleados',
            'accesosActivos',
            'accesosInactivos',
            'totalUsuarios',
            'usuariosActivos',
            'usuariosInactivos',
            'termino',
            'rolFiltro',
            'estadoFiltro'
        ));
    }

    public function store(Request $request): RedirectResponse
    {
        $ciLimpio = trim((string) $request->input('ci', ''));
        $ubicacionLimpia = trim((string) $request->input('ubicacion', ''));

        $request->merge([
            'ci' => $ciLimpio !== '' ? $ciLimpio : null,
            'correo' => strtolower(trim((string) $request->input('correo', ''))),
            'ubicacion' => $ubicacionLimpia !== '' ? $ubicacionLimpia : self::UBICACION_DEFAULT,
        ]);

        $datos = $request->validate([
            'nombre_completo' => ['required', 'string', 'max:255'],
            'ci' => ['nullable', 'string', 'max:30', 'unique:usuario,ci'],
            'correo' => ['required', 'email', 'max:255', 'unique:usuario,correo'],
            'password' => ['required', 'string', 'min:8'],
            'id_rol' => ['required', 'exists:rol,id_rol'],
            'ubicacion' => ['nullable', 'string', 'max:120'],
        ], [
            'nombre_completo.required' => 'Ingresa el nombre completo del empleado.',
            'ci.unique' => 'Ya existe un empleado registrado con ese CI.',
            'correo.required' => 'Ingresa el correo corporativo del empleado.',
            'correo.email' => 'Ingresa un correo electrónico válido.',
            'correo.unique' => 'Ya existe un empleado registrado con ese correo.',
            'password.required' => 'Ingresa una contraseña temporal.',
            'password.min' => 'La contraseña debe tener al menos 8 caracteres.',
            'id_rol.required' => 'Selecciona un rol asignado para la cuenta.',
        ]);

        Usuario::create([
            'nombre_completo' => trim($datos['nombre_completo']),
            'ci' => $datos['ci'],
            'ubicacion' => $datos['ubicacion'] ?: self::UBICACION_DEFAULT,
            'correo' => $datos['correo'],
            'password_hash' => Hash::make($datos['password']),
            'id_rol' => $datos['id_rol'],
            'estado' => 'Activo',
        ]);

        return redirect()
            ->route('admin.usuarios.index')
            ->with('success', "Cuenta de {$datos['nombre_completo']} creada correctamente con estado Activo.");
    }

    public function update(Request $request, Usuario $usuario): RedirectResponse
    {
        $ciLimpio = trim((string) $request->input('ci', ''));
        $ubicacionLimpia = trim((string) $request->input('ubicacion', ''));

        $request->merge([
            'ci' => $ciLimpio !== '' ? $ciLimpio : null,
            'correo' => strtolower(trim((string) $request->input('correo', ''))),
            'ubicacion' => $ubicacionLimpia !== '' ? $ubicacionLimpia : self::UBICACION_DEFAULT,
        ]);

        $datos = $request->validate([
            'nombre_completo' => ['required', 'string', 'max:255'],
            'ci' => ['nullable', 'string', 'max:30', Rule::unique('usuario', 'ci')->ignore($usuario->id_usuario, 'id_usuario')],
            'correo' => ['required', 'email', 'max:255', Rule::unique('usuario', 'correo')->ignore($usuario->id_usuario, 'id_usuario')],
            'password' => ['nullable', 'string', 'min:8'],
            'id_rol' => ['required', 'exists:rol,id_rol'],
            'ubicacion' => ['nullable', 'string', 'max:120'],
        ], [
            'nombre_completo.required' => 'Ingresa el nombre completo del empleado.',
            'ci.unique' => 'Ya existe otro empleado con ese CI.',
            'correo.required' => 'Ingresa el correo corporativo del empleado.',
            'correo.email' => 'Ingresa un correo electrónico válido.',
            'correo.unique' => 'Ya existe otro empleado con ese correo.',
            'password.min' => 'La nueva contraseña debe tener al menos 8 caracteres.',
            'id_rol.required' => 'Selecciona un rol asignado para la cuenta.',
        ]);

        $actualizacion = [
            'nombre_completo' => trim($datos['nombre_completo']),
            'ci' => $datos['ci'],
            'ubicacion' => $datos['ubicacion'] ?: self::UBICACION_DEFAULT,
            'correo' => $datos['correo'],
            'id_rol' => $datos['id_rol'],
        ];

        if (! empty($datos['password'])) {
            $actualizacion['password_hash'] = Hash::make($datos['password']);
        }

        $usuario->update($actualizacion);

        return redirect()
            ->route('admin.usuarios.index')
            ->with('success', "Datos de {$usuario->nombre_completo} actualizados correctamente.");
    }

    public function toggleEstado(Usuario $usuario): RedirectResponse
    {
        if ($usuario->id_usuario === Auth::id()) {
            return redirect()
                ->route('admin.usuarios.index')
                ->with('error', 'No puedes desactivar tu propia cuenta mientras tienes sesión activa.');
        }

        $nuevoEstado = $usuario->estado === 'Activo' ? 'Inactivo' : 'Activo';
        $usuario->update(['estado' => $nuevoEstado]);

        $accion = $nuevoEstado === 'Activo' ? 'activada' : 'desactivada';

        return redirect()
            ->route('admin.usuarios.index')
            ->with('success', "La cuenta de {$usuario->nombre_completo} fue {$accion}.");
    }
}
