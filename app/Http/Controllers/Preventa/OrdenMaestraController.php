<?php

namespace App\Http\Controllers\Preventa;

use App\Http\Controllers\Controller;
use App\Models\OrdenMaestra;
use App\Services\PreventaService;
use App\Services\TasaCambioService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class OrdenMaestraController extends Controller
{
    public function __construct(
        private readonly PreventaService $preventaService,
        private readonly TasaCambioService $tasaCambioService
    ) {}

    public function index(Request $request): View
    {
        $this->preventaService->liberarReservasVencidas(Auth::user());

        $query = OrdenMaestra::with(['cliente', 'asesor', 'detalles.producto'])
            ->orderByDesc('fecha_hora')
            ->orderByDesc('codigo_ord');

        if ($request->filled('buscar')) {
            $termino = trim((string) $request->input('buscar'));
            $query->where(function ($q) use ($termino) {
                $q->where('codigo_ord', 'like', "%{$termino}%")
                    ->orWhere('codigo_cot', 'like', "%{$termino}%")
                    ->orWhereHas('cliente', fn ($cq) => $cq->where('nombre_razon_social', 'like', "%{$termino}%")->orWhere('ci_nit', 'like', "%{$termino}%"));
            });
        }

        if ($request->filled('tipo_orden')) {
            $query->where('tipo_orden', $request->input('tipo_orden'));
        }

        if ($request->filled('estado_financiero')) {
            $query->where('estado_financiero', $request->input('estado_financiero'));
        }

        $ordenes = $query->get();
        $tasaVigente = $this->tasaCambioService->obtenerTasaVigente();

        return view('preventa.ordenes.index', compact('ordenes', 'tasaVigente'));
    }

    public function anular(Request $request, OrdenMaestra $orden): RedirectResponse
    {
        $datos = $request->validate([
            'motivo' => ['required', 'string', 'min:5', 'max:500'],
        ], [
            'motivo.required' => 'Ingresa el motivo de anulación de la orden.',
            'motivo.min' => 'El motivo debe tener al menos 5 caracteres.',
        ]);

        try {
            $this->preventaService->anularOrdenAntesDeCobro(
                Auth::user(),
                $orden,
                $datos['motivo']
            );
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()
            ->route('preventa.ordenes')
            ->with('success', "Orden {$orden->codigo_ord} anulada en mostrador y stock reservado liberado.");
    }
}
