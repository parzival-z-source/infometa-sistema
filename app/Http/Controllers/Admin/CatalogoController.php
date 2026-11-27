<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AutorizacionExcepcional;
use App\Models\Categoria;
use App\Models\Producto;
use App\Services\CodigoGeneratorService;
use App\Services\TasaCambioService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CatalogoController extends Controller
{
    public function __construct(
        private readonly CodigoGeneratorService $codigoGenerator,
        private readonly TasaCambioService $tasaCambioService
    ) {}

    public function index(Request $request): View
    {
        $query = Producto::with('categoria')->orderBy('sku');

        if ($request->filled('buscar')) {
            $termino = trim((string) $request->input('buscar'));
            $query->where(function ($q) use ($termino) {
                $q->where('sku', 'like', "%{$termino}%")
                    ->orWhere('nombre', 'like', "%{$termino}%")
                    ->orWhere('marca', 'like', "%{$termino}%");
            });
        }

        if ($request->filled('id_categoria')) {
            $query->where('id_categoria', $request->input('id_categoria'));
        }

        if ($request->filled('estado')) {
            $query->where('estado', $request->input('estado'));
        }

        if ($request->filled('estado_stock')) {
            match ($request->input('estado_stock')) {
                'agotado' => $query->where('stock_disponible', '<=', 0),
                'bajo' => $query->where('stock_disponible', '>', 0)
                    ->whereColumn('stock_disponible', '<=', 'stock_minimo'),
                'optimo' => $query->where('stock_disponible', '>', 0)
                    ->whereColumn('stock_disponible', '>', 'stock_minimo'),
                default => null,
            };
        }

        $productos = $query->get();
        $categorias = Categoria::orderBy('nombre')->get();
        $tasaVigente = $this->tasaCambioService->obtenerTasaVigente();
        $productosActivosSelect = Producto::where('estado', 'Activo')->orderBy('sku')->get();

        // KPIs reales desde BD
        $totalActivos = Producto::where('estado', 'Activo')->count();
        $totalCategorias = $categorias->count();
        $unidadesDisponibles = (int) Producto::where('estado', 'Activo')->sum('stock_disponible');
        $totalFisico = (int) Producto::where('estado', 'Activo')->sum('stock_fisico');
        $totalReservado = (int) Producto::where('estado', 'Activo')->sum('stock_reservado');
        $totalCuarentena = (int) Producto::where('estado', 'Activo')->sum('stock_cuarentena');
        $productosStockBajo = Producto::where('estado', 'Activo')
            ->whereColumn('stock_disponible', '<=', 'stock_minimo')
            ->count();

        return view('admin.catalogo.index', compact(
            'productos',
            'categorias',
            'tasaVigente',
            'productosActivosSelect',
            'totalActivos',
            'totalCategorias',
            'unidadesDisponibles',
            'totalFisico',
            'totalReservado',
            'totalCuarentena',
            'productosStockBajo'
        ));
    }

    public function store(Request $request): RedirectResponse
    {
        $datos = $request->validate([
            'id_categoria' => ['required', 'exists:categoria,id_categoria'],
            'marca' => ['required', 'string', 'max:100'],
            'prefijo_marca' => ['nullable', 'string', 'min:2', 'max:3', 'regex:/^[A-Za-z0-9]+$/'],
            'sku_manual' => ['nullable', 'string', 'max:50', 'unique:producto,sku'],
            'nombre' => ['required', 'string', 'max:255'],
            'especificaciones' => ['nullable', 'string', 'max:2000'],
            'requiere_serie' => ['nullable', 'boolean'],
            'moneda_compra' => ['required', Rule::in(['BOB', 'USD', 'USDT'])],
            'precio_compra' => ['required', 'numeric', 'min:0', 'max:99999999.99'],
            'moneda_venta' => ['required', Rule::in(['USD', 'BOB'])],
            'precio_venta' => ['required', 'numeric', 'gt:0', 'max:99999999.99'],
            'stock_minimo' => ['required', 'integer', 'min:0', 'max:100000'],
        ], [
            'sku_manual.unique' => 'El código SKU ingresado ya existe en el catálogo.',
            'moneda_venta.in' => 'La moneda de venta solo puede ser USD o BOB (nunca USDT según RN-09).',
            'precio_venta.gt' => 'El precio de venta debe ser mayor a 0.',
        ]);

        $categoria = Categoria::findOrFail($datos['id_categoria']);

        $producto = DB::transaction(function () use ($datos, $categoria, $request): Producto {
            $sku = ! empty($datos['sku_manual'])
                ? strtoupper(trim($datos['sku_manual']))
                : $this->codigoGenerator->generarSku(
                    $categoria->prefijo_sku,
                    ! empty($datos['prefijo_marca']) ? $datos['prefijo_marca'] : $datos['marca']
                );

            // Regla CU-10 flujo 6b: todo producto nuevo nace con stock 0
            return Producto::create([
                'sku' => $sku,
                'id_categoria' => $categoria->id_categoria,
                'nombre' => trim($datos['nombre']),
                'marca' => trim($datos['marca']),
                'especificaciones' => $datos['especificaciones'] ?? null,
                'requiere_serie' => $request->boolean('requiere_serie'),
                'moneda_compra' => $datos['moneda_compra'],
                'precio_compra' => number_format((float) $datos['precio_compra'], 2, '.', ''),
                'moneda_venta' => $datos['moneda_venta'],
                'precio_venta' => number_format((float) $datos['precio_venta'], 2, '.', ''),
                'stock_fisico' => 0,
                'stock_reservado' => 0,
                'stock_cuarentena' => 0,
                'stock_minimo' => (int) $datos['stock_minimo'],
                'estado' => 'Activo',
            ]);
        });

        return redirect()
            ->route('admin.catalogo')
            ->with('success', "Producto {$producto->sku} ({$producto->nombre}) registrado con stock inicial 0.");
    }

    public function update(Request $request, Producto $producto): RedirectResponse
    {
        // Regla CU-10 flujo 6c: prohibido modificar stock_fisico directamente
        $datos = $request->validate([
            'id_categoria' => ['required', 'exists:categoria,id_categoria'],
            'marca' => ['required', 'string', 'max:100'],
            'nombre' => ['required', 'string', 'max:255'],
            'especificaciones' => ['nullable', 'string', 'max:2000'],
            'requiere_serie' => ['nullable', 'boolean'],
            'moneda_compra' => ['required', Rule::in(['BOB', 'USD', 'USDT'])],
            'precio_compra' => ['required', 'numeric', 'min:0', 'max:99999999.99'],
            'moneda_venta' => ['required', Rule::in(['USD', 'BOB'])],
            'precio_venta' => ['required', 'numeric', 'gt:0', 'max:99999999.99'],
            'stock_minimo' => ['required', 'integer', 'min:0', 'max:100000'],
        ], [
            'moneda_venta.in' => 'La moneda de venta solo puede ser USD o BOB (nunca USDT según RN-09).',
        ]);

        $producto->update([
            'id_categoria' => $datos['id_categoria'],
            'marca' => trim($datos['marca']),
            'nombre' => trim($datos['nombre']),
            'especificaciones' => $datos['especificaciones'] ?? null,
            'requiere_serie' => $request->boolean('requiere_serie'),
            'moneda_compra' => $datos['moneda_compra'],
            'precio_compra' => number_format((float) $datos['precio_compra'], 2, '.', ''),
            'moneda_venta' => $datos['moneda_venta'],
            'precio_venta' => number_format((float) $datos['precio_venta'], 2, '.', ''),
            'stock_minimo' => (int) $datos['stock_minimo'],
        ]);

        return redirect()
            ->route('admin.catalogo')
            ->with('success', "Producto {$producto->sku} actualizado correctamente.");
    }

    public function toggleEstado(Producto $producto): RedirectResponse
    {
        $nuevoEstado = $producto->estado === 'Activo' ? 'Inactivo' : 'Activo';
        $producto->update(['estado' => $nuevoEstado]);

        $accion = $nuevoEstado === 'Activo' ? 'activado' : 'inactivado (baja lógica)';

        return redirect()
            ->route('admin.catalogo')
            ->with('success', "El producto {$producto->sku} fue {$accion}.");
    }

    public function solicitarAjuste(Request $request): RedirectResponse
    {
        $datos = $request->validate([
            'sku' => ['required', 'exists:producto,sku'],
            'cantidad' => ['required', 'integer', 'not_in:0'],
            'justificacion_solicitud' => ['required', 'string', 'min:10', 'max:1000'],
        ], [
            'cantidad.not_in' => 'La variación de cantidad debe ser positiva o negativa, distinta de 0.',
            'justificacion_solicitud.min' => 'La justificación debe tener al menos 10 caracteres.',
        ]);

        $autorizacion = DB::transaction(function () use ($datos): AutorizacionExcepcional {
            $codigoAut = $this->codigoGenerator->generarCodigoDocumento('AUT');

            return AutorizacionExcepcional::create([
                'codigo_aut' => $codigoAut,
                'tipo_operacion' => 'Ajuste de inventario',
                'documento_origen' => $datos['sku'],
                'sku' => $datos['sku'],
                'cantidad' => (int) $datos['cantidad'],
                'id_solicitante' => Auth::id(),
                'justificacion_solicitud' => trim($datos['justificacion_solicitud']),
                'fecha_solicitud' => now(),
                'estado' => 'Pendiente',
            ]);
        });

        return redirect()
            ->route('admin.catalogo')
            ->with(
                'success',
                "Solicitud de ajuste {$autorizacion->codigo_aut} registrada para {$autorizacion->sku}. Quedará pendiente de resolución en el módulo de Autorizaciones (CU-21)."
            );
    }
}
