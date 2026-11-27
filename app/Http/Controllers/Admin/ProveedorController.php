<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Proveedor;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ProveedorController extends Controller
{
    public function index(Request $request): View
    {
        $query = Proveedor::withCount('compras')->orderBy('razon_social');

        if ($request->filled('buscar')) {
            $termino = trim((string) $request->input('buscar'));
            $query->where(function ($q) use ($termino) {
                $q->where('razon_social', 'like', "%{$termino}%")
                    ->orWhere('nit', 'like', "%{$termino}%")
                    ->orWhere('telefono', 'like', "%{$termino}%");
            });
        }

        if ($request->filled('estado')) {
            $query->where('estado', $request->input('estado'));
        }

        $proveedores = $query->get();
        $totalProveedores = Proveedor::count();
        $proveedoresActivos = Proveedor::where('estado', 'Activo')->count();
        $proveedoresInactivos = Proveedor::where('estado', 'Inactivo')->count();

        return view('admin.proveedores.index', compact(
            'proveedores',
            'totalProveedores',
            'proveedoresActivos',
            'proveedoresInactivos'
        ));
    }

    public function store(Request $request): RedirectResponse
    {
        $datos = $request->validate([
            'razon_social' => ['required', 'string', 'max:255'],
            'nit' => ['required', 'string', 'max:30', 'unique:proveedor,nit'],
            'telefono' => ['nullable', 'string', 'max:30'],
            'estado' => ['nullable', Rule::in(['Activo', 'Inactivo'])],
        ], [
            'nit.unique' => 'Ya existe un proveedor registrado con ese NIT.',
        ]);

        $proveedor = Proveedor::create([
            'razon_social' => trim($datos['razon_social']),
            'nit' => trim($datos['nit']),
            'telefono' => $datos['telefono'] ? trim($datos['telefono']) : null,
            'estado' => $datos['estado'] ?? 'Activo',
        ]);

        return back()->with('success', "Proveedor {$proveedor->razon_social} registrado correctamente.");
    }

    public function update(Request $request, Proveedor $proveedor): RedirectResponse
    {
        $datos = $request->validate([
            'razon_social' => ['required', 'string', 'max:255'],
            'nit' => [
                'required',
                'string',
                'max:30',
                Rule::unique('proveedor', 'nit')->ignore($proveedor->id_proveedor, 'id_proveedor'),
            ],
            'telefono' => ['nullable', 'string', 'max:30'],
            'estado' => ['required', Rule::in(['Activo', 'Inactivo'])],
        ], [
            'nit.unique' => 'Ya existe otro proveedor registrado con ese NIT.',
        ]);

        $proveedor->update([
            'razon_social' => trim($datos['razon_social']),
            'nit' => trim($datos['nit']),
            'telefono' => $datos['telefono'] ? trim($datos['telefono']) : null,
            'estado' => $datos['estado'],
        ]);

        return back()->with('success', "Proveedor {$proveedor->razon_social} actualizado correctamente.");
    }
}
