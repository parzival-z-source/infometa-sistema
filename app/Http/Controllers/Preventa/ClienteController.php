<?php

namespace App\Http\Controllers\Preventa;

use App\Http\Controllers\Controller;
use App\Models\Cliente;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ClienteController extends Controller
{
    public function index(Request $request): View
    {
        $query = Cliente::withCount(['cotizaciones', 'ordenesMaestras', 'reparaciones'])
            ->orderByDesc('id_cliente');

        if ($request->filled('buscar')) {
            $termino = trim((string) $request->input('buscar'));
            $query->where(function ($q) use ($termino) {
                $q->where('nombre_razon_social', 'like', "%{$termino}%")
                    ->orWhere('ci_nit', 'like', "%{$termino}%")
                    ->orWhere('telefono', 'like', "%{$termino}%")
                    ->orWhere('correo', 'like', "%{$termino}%");
            });
        }

        $clientes = $query->get();
        $totalClientes = Cliente::count();

        return view('preventa.clientes.index', compact('clientes', 'totalClientes'));
    }

    public function store(Request $request): RedirectResponse
    {
        $datos = $request->validate([
            'nombre_razon_social' => ['required', 'string', 'max:255'],
            'ci_nit' => ['required', 'string', 'max:30', 'unique:cliente,ci_nit'],
            'telefono' => ['nullable', 'string', 'max:30'],
            'correo' => ['nullable', 'email', 'max:255'],
        ], [
            'ci_nit.unique' => 'El cliente ya se encuentra registrado',
        ]);

        $cliente = Cliente::create([
            'nombre_razon_social' => trim($datos['nombre_razon_social']),
            'ci_nit' => trim($datos['ci_nit']),
            'telefono' => ! empty($datos['telefono']) ? trim($datos['telefono']) : null,
            'correo' => ! empty($datos['correo']) ? strtolower(trim($datos['correo'])) : null,
        ]);

        return redirect()
            ->route('preventa.clientes')
            ->with('success', "Cliente {$cliente->nombre_razon_social} ({$cliente->ci_nit}) registrado correctamente.");
    }

    public function update(Request $request, Cliente $cliente): RedirectResponse
    {
        $datos = $request->validate([
            'nombre_razon_social' => ['required', 'string', 'max:255'],
            'ci_nit' => [
                'required',
                'string',
                'max:30',
                Rule::unique('cliente', 'ci_nit')->ignore($cliente->id_cliente, 'id_cliente'),
            ],
            'telefono' => ['nullable', 'string', 'max:30'],
            'correo' => ['nullable', 'email', 'max:255'],
        ], [
            'ci_nit.unique' => 'El cliente ya se encuentra registrado',
        ]);

        $cliente->update([
            'nombre_razon_social' => trim($datos['nombre_razon_social']),
            'ci_nit' => trim($datos['ci_nit']),
            'telefono' => ! empty($datos['telefono']) ? trim($datos['telefono']) : null,
            'correo' => ! empty($datos['correo']) ? strtolower(trim($datos['correo'])) : null,
        ]);

        return redirect()
            ->route('preventa.clientes')
            ->with('success', "Datos de {$cliente->nombre_razon_social} actualizados correctamente.");
    }

    public function show(Cliente $cliente): View
    {
        $cliente->load([
            'cotizaciones' => fn ($q) => $q->orderByDesc('fecha_hora'),
            'ordenesMaestras' => fn ($q) => $q->orderByDesc('fecha_hora'),
            'reparaciones' => fn ($q) => $q->orderByDesc('fecha_ingreso'),
        ]);

        return view('preventa.clientes.show', compact('cliente'));
    }

    /**
     * Endpoint JSON rápido para crear un cliente sin salir del cotizador (CU-17 / CU-02).
     */
    public function storeRapido(Request $request): JsonResponse
    {
        $datos = $request->validate([
            'nombre_razon_social' => ['required', 'string', 'max:255'],
            'ci_nit' => ['required', 'string', 'max:30', 'unique:cliente,ci_nit'],
            'telefono' => ['nullable', 'string', 'max:30'],
            'correo' => ['nullable', 'email', 'max:255'],
        ], [
            'ci_nit.unique' => 'El cliente ya se encuentra registrado',
        ]);

        $cliente = Cliente::create([
            'nombre_razon_social' => trim($datos['nombre_razon_social']),
            'ci_nit' => trim($datos['ci_nit']),
            'telefono' => ! empty($datos['telefono']) ? trim($datos['telefono']) : null,
            'correo' => ! empty($datos['correo']) ? strtolower(trim($datos['correo'])) : null,
        ]);

        return response()->json([
            'ok' => true,
            'cliente' => [
                'id_cliente' => $cliente->id_cliente,
                'nombre_razon_social' => $cliente->nombre_razon_social,
                'ci_nit' => $cliente->ci_nit,
                'telefono' => $cliente->telefono,
                'correo' => $cliente->correo,
            ],
        ], 201);
    }
}
