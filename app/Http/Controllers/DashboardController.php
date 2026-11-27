<?php

namespace App\Http\Controllers;

use App\Models\Categoria;
use App\Models\Producto;
use App\Models\Usuario;
use App\Services\TasaCambioService;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(
        private readonly TasaCambioService $tasaCambioService
    ) {}

    public function admin(): View
    {
        $totalUsuarios = Usuario::count();
        $usuariosActivos = Usuario::where('estado', 'Activo')->count();
        $usuariosInactivos = Usuario::where('estado', 'Inactivo')->count();
        $totalCategorias = Categoria::count();
        $totalProductosActivos = Producto::where('estado', 'Activo')->count();
        $unidadesDisponibles = (int) Producto::where('estado', 'Activo')->sum('stock_disponible');
        $productosStockBajo = Producto::where('estado', 'Activo')
            ->whereColumn('stock_disponible', '<=', 'stock_minimo')
            ->count();
        $tasaHoy = $this->tasaCambioService->obtenerTasaHoy();
        $tasaVigente = $this->tasaCambioService->obtenerTasaVigente();

        return view('dashboards.admin', compact(
            'totalUsuarios',
            'usuariosActivos',
            'usuariosInactivos',
            'totalCategorias',
            'totalProductosActivos',
            'unidadesDisponibles',
            'productosStockBajo',
            'tasaHoy',
            'tasaVigente'
        ));
    }

    public function preventa(): View
    {
        $tasaVigente = $this->tasaCambioService->obtenerTasaVigente();

        return view('dashboards.preventa', compact('tasaVigente'));
    }

    public function caja(): View
    {
        $tasaVigente = $this->tasaCambioService->obtenerTasaVigente();

        return view('dashboards.caja', compact('tasaVigente'));
    }

    public function taller(): View
    {
        return view('dashboards.taller');
    }

    public function placeholder(string $titulo, string $eyebrow = 'Próxima Fase', string $descripcion = 'Este módulo se habilitará en las siguientes fases de implementación del sistema InfoMeta.'): View
    {
        return view('placeholders.modulo', compact('titulo', 'eyebrow', 'descripcion'));
    }
}
