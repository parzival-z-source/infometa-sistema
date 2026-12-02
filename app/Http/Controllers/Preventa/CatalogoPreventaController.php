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

        $tasaVigente = $this->tasaCambioService->obtenerTasaVigente();
        $tasaUsd = $tasaVigente ? (float) $tasaVigente->tasa_usd : 0.0;

        $query = Producto::with('categoria')
            ->where('estado', 'Activo');

        // Búsqueda principal (q o buscar por compatibilidad)
        $termino = trim((string) $request->input('q', $request->input('buscar', '')));
        if ($termino !== '') {
            $query->where(function ($q) use ($termino) {
                $q->where('sku', 'like', "%{$termino}%")
                    ->orWhere('nombre', 'like', "%{$termino}%")
                    ->orWhere('marca', 'like', "%{$termino}%")
                    ->orWhere('especificaciones', 'like', "%{$termino}%")
                    ->orWhereHas('categoria', fn ($cq) => $cq
                        ->where('nombre', 'like', "%{$termino}%")
                        ->orWhere('prefijo_sku', 'like', "%{$termino}%"));
            });
        }

        // Filtro por categoría (categoria o id_categoria)
        $categoriaFiltro = $request->input('categoria', $request->input('id_categoria'));
        if ($categoriaFiltro !== null && $categoriaFiltro !== '') {
            $query->where('id_categoria', $categoriaFiltro);
        }

        // Filtro por marca
        if ($request->filled('marca')) {
            $query->where('marca', $request->input('marca'));
        }

        // Filtro solo disponibles
        if ($request->boolean('solo_disponibles') || $request->input('disponibilidad') === 'disponible') {
            $query->where('stock_disponible', '>', 0);
        } elseif ($request->input('disponibilidad') === 'agotado') {
            $query->where('stock_disponible', '<=', 0);
        }

        // Ordenamiento
        $orden = (string) $request->input('orden', 'recomendados');
        if ($orden === 'precio_asc') {
            if ($tasaUsd > 0) {
                $query->orderByRaw("CASE WHEN moneda_venta = 'BOB' THEN precio_venta ELSE precio_venta * ? END ASC", [$tasaUsd]);
            } else {
                $query->orderBy('precio_venta', 'asc');
            }
            $query->orderBy('nombre', 'asc');
        } elseif ($orden === 'precio_desc') {
            if ($tasaUsd > 0) {
                $query->orderByRaw("CASE WHEN moneda_venta = 'BOB' THEN precio_venta ELSE precio_venta * ? END DESC", [$tasaUsd]);
            } else {
                $query->orderBy('precio_venta', 'desc');
            }
            $query->orderBy('nombre', 'asc');
        } elseif ($orden === 'stock_desc') {
            $query->orderByDesc('stock_disponible')
                ->orderBy('nombre', 'asc');
        } else {
            // recomendados: disponibles primero, luego nombre
            $query->orderByRaw('CASE WHEN stock_disponible > 0 THEN 0 ELSE 1 END ASC')
                ->orderBy('nombre', 'asc');
        }

        $productos = $query->paginate(10)->withQueryString();
        $totalEncontrados = $productos->total();

        $hayFiltros = $termino !== ''
            || ($categoriaFiltro !== null && $categoriaFiltro !== '')
            || $request->filled('marca')
            || $request->boolean('solo_disponibles')
            || $request->input('disponibilidad') === 'disponible'
            || $request->input('disponibilidad') === 'agotado'
            || $orden !== 'recomendados';

        if ($request->ajax() || $request->boolean('ajax') || $request->header('X-Requested-With') === 'XMLHttpRequest') {
            return view('preventa.catalogo._resultados', compact(
                'productos',
                'totalEncontrados',
                'tasaUsd',
                'hayFiltros'
            ));
        }

        $totalUnidadesDisponibles = (int) Producto::where('estado', 'Activo')
            ->sum('stock_disponible');

        $categorias = Categoria::orderBy('nombre')->get();

        $marcas = Producto::where('estado', 'Activo')
            ->whereNotNull('marca')
            ->where('marca', '!=', '')
            ->distinct()
            ->orderBy('marca')
            ->pluck('marca');

        // Mapa de alternativas disponibles por categoría (RF-03)
        $sustitutosPorCategoria = Producto::with('categoria')
            ->where('estado', 'Activo')
            ->where('stock_disponible', '>', 0)
            ->orderByDesc('stock_disponible')
            ->orderBy('nombre')
            ->get()
            ->groupBy('id_categoria')
            ->map(function ($grupo) use ($tasaUsd) {
                return $grupo->map(function (Producto $p) use ($tasaUsd) {
                    $precioUsd = $p->moneda_venta === 'BOB'
                        ? ($tasaUsd > 0 ? round((float) $p->precio_venta / $tasaUsd, 2) : (float) $p->precio_venta)
                        : (float) $p->precio_venta;
                    $precioBs = $p->moneda_venta === 'BOB'
                        ? (float) $p->precio_venta
                        : ($tasaUsd > 0 ? round($precioUsd * $tasaUsd, 2) : 0.0);

                    return [
                        'sku' => $p->sku,
                        'nombre' => $p->nombre,
                        'marca' => $p->marca,
                        'categoria_prefijo' => $p->categoria?->prefijo_sku ?? 'PRD',
                        'categoria_nombre' => $p->categoria?->nombre ?? 'Catálogo',
                        'especificaciones' => (string) ($p->especificaciones ?? ''),
                        'requiere_serie' => (bool) $p->requiere_serie,
                        'stock_disponible' => (int) $p->stock_disponible,
                        'precio_usd' => number_format($precioUsd, 2, ',', '.'),
                        'precio_bs' => number_format($precioBs, 2, ',', '.'),
                    ];
                })->values();
            });

        return view('preventa.catalogo.index', compact(
            'productos',
            'totalEncontrados',
            'totalUnidadesDisponibles',
            'marcas',
            'categorias',
            'tasaVigente',
            'tasaUsd',
            'sustitutosPorCategoria'
        ));
    }
}
