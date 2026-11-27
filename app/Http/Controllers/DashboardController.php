<?php

namespace App\Http\Controllers;

use App\Models\Categoria;
use App\Models\Cliente;
use App\Models\Cotizacion;
use App\Models\OrdenMaestra;
use App\Models\Producto;
use App\Models\Usuario;
use App\Services\PreventaService;
use App\Services\TasaCambioService;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(
        private readonly TasaCambioService $tasaCambioService,
        private readonly PreventaService $preventaService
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
        $this->preventaService->liberarReservasVencidas(Auth::user());

        $tasaVigente = $this->tasaCambioService->obtenerTasaVigente();
        $cotizacionesBorrador = Cotizacion::where('estado', 'Borrador')->count();
        $ordenesPendientesCobro = OrdenMaestra::where('estado_financiero', 'Pendiente de Cobro')->count();
        $clientesRegistrados = Cliente::count();
        $productosAgotados = Producto::where('estado', 'Activo')
            ->where('stock_disponible', '<=', 0)
            ->count();

        return view('dashboards.preventa', compact(
            'tasaVigente',
            'cotizacionesBorrador',
            'ordenesPendientesCobro',
            'clientesRegistrados',
            'productosAgotados'
        ));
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
