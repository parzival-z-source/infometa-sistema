<?php

namespace App\Http\Controllers\Preventa;

use App\Http\Controllers\Controller;
use App\Models\Categoria;
use App\Models\Producto;
use App\Services\PreventaService;
use App\Services\TasaCambioService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class CatalogoPreventaController extends Controller
{
    public function __construct(
        private readonly PreventaService $preventaService,
        private readonly TasaCambioService $tasaCambioService
    ) {}

    public function index(Request $request): View
    {
        $this->preventaService->liberarReservasVencidas(Auth::user());

        $query = Producto::with('categoria')
            ->where('estado', 'Activo')
            ->orderBy('sku');

        if ($request->filled('buscar')) {
            $termino = trim((string) $request->input('buscar'));
            $query->where(function ($q) use ($termino) {
                $q->where('sku', 'like', "%{$termino}%")
                    ->orWhere('nombre', 'like', "%{$termino}%")
                    ->orWhere('marca', 'like', "%{$termino}%")
                    ->orWhere('especificaciones', 'like', "%{$termino}%")
                    ->orWhereHas('categoria', fn ($cq) => $cq->where('nombre', 'like', "%{$termino}%")->orWhere('prefijo_sku', 'like', "%{$termino}%"));
            });
        }

        if ($request->filled('id_categoria')) {
            $query->where('id_categoria', $request->input('id_categoria'));
        }

        if ($request->filled('disponibilidad')) {
            if ($request->input('disponibilidad') === 'disponible') {
                $query->where('stock_disponible', '>', 0);
            } elseif ($request->input('disponibilidad') === 'agotado') {
                $query->where('stock_disponible', '<=', 0);
            }
        }

        $productos = $query->get();
        $categorias = Categoria::orderBy('nombre')->get();
        $tasaVigente = $this->tasaCambioService->obtenerTasaVigente();
        $tasaUsd = $tasaVigente ? (float) $tasaVigente->tasa_usd : 0.0;

        // Mapa de alternativas disponibles por categoría (RF-03)
        $sustitutosPorCategoria = Producto::with('categoria')
            ->where('estado', 'Activo')
            ->where('stock_disponible', '>', 0)
            ->orderByDesc('stock_disponible')
            ->get()
            ->groupBy('id_categoria')
            ->map(function ($grupo) use ($tasaUsd) {
                return $grupo->map(function (Producto $p) use ($tasaUsd) {
                    $precioUsd = $tasaUsd > 0
                        ? $this->preventaService->calcularPrecioUnitarioUsd($p, $tasaUsd)
                        : (float) $p->precio_venta;

                    return [
                        'sku' => $p->sku,
                        'nombre' => $p->nombre,
                        'marca' => $p->marca,
                        'especificaciones' => $p->especificaciones,
                        'stock_disponible' => (int) $p->stock_disponible,
                        'precio_usd' => number_format($precioUsd, 2, '.', ''),
                        'precio_bs' => number_format($tasaUsd > 0 ? $precioUsd * $tasaUsd : (float) $p->precio_venta, 2, '.', ''),
                    ];
                })->values();
            });

        return view('preventa.catalogo.index', compact(
            'productos',
            'categorias',
            'tasaVigente',
            'sustitutosPorCategoria'
        ));
    }
}
