<?php

namespace App\Http\Controllers\Preventa;

use App\Http\Controllers\Controller;
use App\Models\Cliente;
use App\Models\EvidenciaFotografica;
use App\Models\Reparacion;
use App\Services\ReparacionService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class RecepcionRepController extends Controller
{
    public function __construct(
        private readonly ReparacionService $reparacionService
    ) {}

    public function index(Request $request): View
    {
        $query = Reparacion::with(['cliente', 'asesor', 'tecnico', 'presupuestos'])
            ->orderByDesc('fecha_ingreso')
            ->orderByDesc('codigo_rep');

        if ($request->filled('buscar')) {
            $termino = trim((string) $request->input('buscar'));
            $query->where(function ($q) use ($termino) {
                $q->where('codigo_rep', 'like', "%{$termino}%")
                    ->orWhere('equipo_descripcion', 'like', "%{$termino}%")
                    ->orWhereHas('cliente', fn ($cq) => $cq->where('nombre_razon_social', 'like', "%{$termino}%")->orWhere('ci_nit', 'like', "%{$termino}%"));
            });
        }

        if ($request->filled('estado_tecnico')) {
            $query->where('estado_tecnico', $request->input('estado_tecnico'));
        }

        $reparaciones = $query->get();
        $clientes = Cliente::orderBy('nombre_razon_social')->get();

        return view('preventa.reparaciones.index', compact('reparaciones', 'clientes'));
    }

    public function store(Request $request): RedirectResponse
    {
        $datos = $request->validate([
            'id_cliente' => ['required', 'exists:cliente,id_cliente'],
            'equipo_descripcion' => ['required', 'string', 'max:255'],
            'accesorios_recibidos' => ['nullable', 'string', 'max:1000'],
            'falla_reportada' => ['required', 'string', 'min:5', 'max:2000'],
            'fotos_recepcion' => ['nullable', 'array', 'max:5'],
            'fotos_recepcion.*' => ['image', 'max:15360'],
        ], [
            'id_cliente.required' => 'Selecciona o registra el cliente propietario del equipo.',
            'equipo_descripcion.required' => 'Describe el equipo recibido (tipo, marca, modelo y S/N si aplica).',
            'falla_reportada.required' => 'Registra la falla reportada por el cliente.',
        ]);

        try {
            $reparacion = $this->reparacionService->registrarRecepcion(
                Auth::user(),
                [
                    'id_cliente' => (int) $datos['id_cliente'],
                    'equipo_descripcion' => $datos['equipo_descripcion'],
                    'accesorios_recibidos' => $datos['accesorios_recibidos'] ?? null,
                    'falla_reportada' => $datos['falla_reportada'],
                ],
                $request->file('fotos_recepcion', [])
            );
        } catch (DomainException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()
            ->route('preventa.reparaciones.comprobante', $reparacion->codigo_rep)
            ->with(
                'success',
                "Orden de servicio técnico {$reparacion->codigo_rep} registrada e ingresada directamente a Taller para diagnóstico (RN-04)."
            );
    }

    public function comprobante(Reparacion $reparacion): View
    {
        $reparacion->load(['cliente', 'asesor']);
        $fotos = EvidenciaFotografica::where('tipo_origen', 'REP')
            ->where('codigo_origen', $reparacion->codigo_rep)
            ->where('tipo_foto', 'Recepción Falla')
            ->get();

        return view('preventa.reparaciones.comprobante', compact('reparacion', 'fotos'));
    }
}
