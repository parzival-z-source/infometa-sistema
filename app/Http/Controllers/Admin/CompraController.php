<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Compra;
use App\Models\IngresoAlmacen;
use App\Models\Producto;
use App\Models\Proveedor;
use App\Services\CompraIngresoService;
use App\Services\TasaCambioService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CompraController extends Controller
{
    public function __construct(
        private readonly CompraIngresoService $compraIngresoService,
        private readonly TasaCambioService $tasaCambioService
    ) {}

    public function index(Request $request): View
    {
        $tasaHoy = $this->tasaCambioService->obtenerTasaHoy();
        $tasaVigente = $this->tasaCambioService->obtenerTasaVigente();

        $query = Compra::with(['proveedor', 'administrador', 'detalles', 'ingresos'])
            ->orderByDesc('fecha')
            ->orderByDesc('codigo_com');

        if ($request->filled('buscar')) {
            $termino = trim((string) $request->input('buscar'));
            $query->where(function ($q) use ($termino) {
                $q->where('codigo_com', 'like', "%{$termino}%")
                    ->orWhere('nro_factura_recibo', 'like', "%{$termino}%")
                    ->orWhereHas('proveedor', fn ($pq) => $pq->where('razon_social', 'like', "%{$termino}%"));
            });
        }

        if ($request->filled('estado')) {
            $query->where('estado', $request->input('estado'));
        }

        $compras = $query->get();

        // KPIs reales
        $comprasMes = Compra::whereYear('fecha', now()->year)
            ->whereMonth('fecha', now()->month)
            ->count();
        $pendientesRecepcion = Compra::whereIn('estado', ['Pendiente', 'Recepción Parcial'])->count();
        $totalUnidadesIngresadas = (int) IngresoAlmacen::sum('total_unidades');

        $proveedoresActivos = Proveedor::where('estado', 'Activo')->orderBy('razon_social')->get();
        $productosActivos = Producto::with('categoria')
            ->where('estado', 'Activo')
            ->orderBy('sku')
            ->get();

        return view('admin.compras.index', compact(
            'compras',
            'tasaHoy',
            'tasaVigente',
            'comprasMes',
            'pendientesRecepcion',
            'totalUnidadesIngresadas',
            'proveedoresActivos',
            'productosActivos'
        ));
    }

    public function store(Request $request): RedirectResponse
    {
        $datos = $request->validate([
            'id_proveedor' => ['required', 'exists:proveedor,id_proveedor'],
            'nro_factura_recibo' => ['required', 'string', 'max:100'],
            'fecha' => ['required', 'date'],
            'moneda_origen' => ['required', Rule::in(['BOB', 'USD', 'USDT'])],
            'items' => ['required', 'array', 'min:1'],
            'items.*.sku' => ['required', 'exists:producto,sku'],
            'items.*.cantidad_adquirida' => ['required', 'integer', 'gt:0'],
            'items.*.costo_unitario' => ['required', 'numeric', 'gt:0', 'max:99999999.99'],
        ], [
            'items.required' => 'Debes añadir al menos un producto a la compra.',
            'items.*.cantidad_adquirida.gt' => 'La cantidad adquirida debe ser mayor a 0.',
            'items.*.costo_unitario.gt' => 'El costo unitario debe ser mayor a 0.',
        ]);

        try {
            $compra = $this->compraIngresoService->crearCompra(
                Auth::user(),
                [
                    'id_proveedor' => (int) $datos['id_proveedor'],
                    'nro_factura_recibo' => $datos['nro_factura_recibo'],
                    'fecha' => $datos['fecha'],
                    'moneda_origen' => $datos['moneda_origen'],
                ],
                $datos['items']
            );
        } catch (DomainException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()
            ->route('admin.compras.show', $compra->codigo_com)
            ->with(
                'success',
                "Compra {$compra->codigo_com} registrada en estado Pendiente. Ahora puedes registrar su ingreso físico (ING-000000)."
            );
    }

    public function show(Compra $compra): View
    {
        $compra->load([
            'proveedor',
            'administrador',
            'detalles.producto.categoria',
            'ingresos' => fn ($q) => $q->orderByDesc('fecha_hora'),
            'ingresos.administrador',
            'ingresos.detalles.producto',
            'ingresos.unidadesSerializadas',
        ]);

        return view('admin.compras.show', compact('compra'));
    }

    public function registrarIngreso(Request $request, Compra $compra): RedirectResponse
    {
        $datos = $request->validate([
            'recepcion' => ['required', 'array'],
            'recepcion.*.cantidad' => ['nullable', 'integer', 'min:0'],
            'recepcion.*.series' => ['nullable', 'array'],
            'recepcion.*.series.*' => ['nullable', 'string', 'max:100'],
        ]);

        try {
            $ingreso = $this->compraIngresoService->registrarIngreso(
                Auth::user(),
                $compra,
                $datos['recepcion']
            );
        } catch (DomainException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()
            ->route('admin.compras.show', $compra->codigo_com)
            ->with(
                'success',
                "Ingreso físico {$ingreso->codigo_ing} confirmado ({$ingreso->total_unidades} unidades). Stock físico y bitácora de auditoría actualizados."
            );
    }
}
