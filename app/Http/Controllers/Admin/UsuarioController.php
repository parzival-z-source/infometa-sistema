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
    public function index(Request $request): View
    {
        $query = Usuario::with('rol')->orderBy('id_usuario');

        if ($request->filled('buscar')) {
            $termino = trim((string) $request->input('buscar'));
            $query->where(function ($q) use ($termino) {
                $q->where('nombre_completo', 'like', "%{$termino}%")
                    ->orWhere('ci', 'like', "%{$termino}%")
                    ->orWhere('correo', 'like', "%{$termino}%");
            });
        }

        if ($request->filled('id_rol')) {
            $query->where('id_rol', $request->input('id_rol'));
        }

        if ($request->filled('estado')) {
            $query->where('estado', $request->input('estado'));
        }

        $usuarios = $query->get();
        $roles = Rol::orderBy('id_rol')->get();

        $totalUsuarios = Usuario::count();
        $usuariosActivos = Usuario::where('estado', 'Activo')->count();
        $usuariosInactivos = Usuario::where('estado', 'Inactivo')->count();

        return view('admin.usuarios.index', compact(
            'usuarios',
            'roles',
            'totalUsuarios',
            'usuariosActivos',
            'usuariosInactivos'
        ));
    }

    public function store(Request $request): RedirectResponse
    {
        $datos = $request->validate([
            'nombre_completo' => ['required', 'string', 'max:255'],
            'ci' => ['required', 'string', 'max:30', 'unique:usuario,ci'],
            'correo' => ['required', 'email', 'max:255', 'unique:usuario,correo'],
            'password' => ['required', 'string', 'min:8'],
            'id_rol' => ['required', 'exists:rol,id_rol'],
        ], [
            'ci.unique' => 'Ya existe un usuario registrado con ese CI.',
            'correo.unique' => 'Ya existe un usuario registrado con ese correo.',
            'password.min' => 'La contraseña debe tener al menos 8 caracteres.',
        ]);

        Usuario::create([
            'nombre_completo' => $datos['nombre_completo'],
            'ci' => $datos['ci'],
            'correo' => strtolower(trim($datos['correo'])),
            'password_hash' => Hash::make($datos['password']),
            'id_rol' => $datos['id_rol'],
            'estado' => 'Activo',
        ]);

        return redirect()
            ->route('admin.usuarios.index')
            ->with('success', "Usuario {$datos['nombre_completo']} creado correctamente con estado Activo.");
    }

    public function update(Request $request, Usuario $usuario): RedirectResponse
    {
        $datos = $request->validate([
            'nombre_completo' => ['required', 'string', 'max:255'],
            'ci' => ['required', 'string', 'max:30', Rule::unique('usuario', 'ci')->ignore($usuario->id_usuario, 'id_usuario')],
            'correo' => ['required', 'email', 'max:255', Rule::unique('usuario', 'correo')->ignore($usuario->id_usuario, 'id_usuario')],
            'password' => ['nullable', 'string', 'min:8'],
            'id_rol' => ['required', 'exists:rol,id_rol'],
        ], [
            'ci.unique' => 'Ya existe otro usuario con ese CI.',
            'correo.unique' => 'Ya existe otro usuario con ese correo.',
            'password.min' => 'La nueva contraseña debe tener al menos 8 caracteres.',
        ]);

        $actualizacion = [
            'nombre_completo' => $datos['nombre_completo'],
            'ci' => $datos['ci'],
            'correo' => strtolower(trim($datos['correo'])),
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
                ->with('error', 'No puedes inactivar tu propia cuenta de Administrador mientras tienes sesión activa.');
        }

        $nuevoEstado = $usuario->estado === 'Activo' ? 'Inactivo' : 'Activo';
        $usuario->update(['estado' => $nuevoEstado]);

        $accion = $nuevoEstado === 'Activo' ? 'reactivada' : 'inactivada (baja lógica)';

        return redirect()
            ->route('admin.usuarios.index')
            ->with('success', "La cuenta de {$usuario->nombre_completo} fue {$accion}.");
    }
}
