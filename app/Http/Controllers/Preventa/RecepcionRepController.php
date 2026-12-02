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
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class RecepcionRepController extends Controller
{
    public function __construct(
        private readonly ReparacionService $reparacionService
    ) {}

    public function index(Request $request): View
    {
        $totalRecepciones = Reparacion::count();
        $enTallerCount = Reparacion::whereIn('estado_tecnico', [
            'Pendiente de Diagnóstico',
            'En Diagnóstico',
            'Pendiente de Autorización',
            'En Reparación',
            'Control de Calidad',
        ])->count();
        $listasEntregaCount = Reparacion::whereIn('estado_tecnico', [
            'Lista para Entrega',
            'Preparada para Devolución',
        ])
            ->where('estado_entrega', 'Pendiente')
            ->count();

        $query = Reparacion::with(['cliente', 'asesor', 'tecnico', 'presupuestos'])
            ->orderByDesc('fecha_ingreso')
            ->orderByDesc('codigo_rep');

        if ($request->filled('buscar')) {
            $termino = trim((string) $request->input('buscar'));
            $query->where(function ($q) use ($termino) {
                $q->where('codigo_rep', 'like', "%{$termino}%")
                    ->orWhere('equipo_descripcion', 'like', "%{$termino}%")
                    ->orWhere('falla_reportada', 'like', "%{$termino}%")
                    ->orWhereHas('cliente', fn ($cq) => $cq
                        ->where('nombre_razon_social', 'like', "%{$termino}%")
                        ->orWhere('ci_nit', 'like', "%{$termino}%"));
            });
        }

        if ($request->filled('estado_tecnico')) {
            $query->where('estado_tecnico', $request->input('estado_tecnico'));
        }

        $reparaciones = $query->paginate(12)->withQueryString();

        return view('preventa.reparaciones.index', compact(
            'reparaciones',
            'totalRecepciones',
            'enTallerCount',
            'listasEntregaCount'
        ));
    }

    public function create(): View
    {
        $clientes = Cliente::orderBy('nombre_razon_social')->get();

        return view('preventa.reparaciones.create', compact('clientes'));
    }

    public function store(Request $request): RedirectResponse
    {
        $datos = $request->validate([
            'id_cliente' => ['required', 'exists:cliente,id_cliente'],
            'tipo_equipo' => ['required', Rule::in(['PC de escritorio', 'Laptop', 'Otro'])],
            'marca' => ['required', 'string', 'max:80'],
            'modelo' => ['required', 'string', 'max:120'],
            'numero_serie_equipo' => ['nullable', 'string', 'max:80'],
            'falla_reportada' => ['required', 'string', 'min:5', 'max:2000'],
            'estado_fisico_inicial' => ['required', 'string', 'min:3', 'max:1000'],
            'accesorios_recibidos' => ['required', 'string', 'max:1000'],
        ], [
            'id_cliente.required' => 'Selecciona o registra el cliente propietario del equipo.',
            'tipo_equipo.required' => 'Selecciona el tipo de equipo recibido.',
            'marca.required' => 'Ingresa la marca del equipo.',
            'modelo.required' => 'Ingresa el modelo del equipo.',
            'falla_reportada.required' => 'Registra la falla reportada por el cliente.',
            'estado_fisico_inicial.required' => 'Describe el estado físico inicial del equipo.',
            'accesorios_recibidos.required' => 'Indica los accesorios entregados (o escribe "Ninguno").',
        ]);

        $tipo = trim($datos['tipo_equipo']);
        $marca = trim($datos['marca']);
        $modelo = trim($datos['modelo']);
        $sn = trim((string) ($datos['numero_serie_equipo'] ?? ''));

        $equipoDescripcion = Str::limit(
            "{$tipo} · {$marca} {$modelo}" . ($sn !== '' ? " (S/N: {$sn})" : ''),
            255,
            ''
        );

        $accesoriosEstructurados = 'Estado físico inicial: ' . trim($datos['estado_fisico_inicial'])
            . ' | Accesorios: ' . trim($datos['accesorios_recibidos']);

        try {
            $reparacion = $this->reparacionService->registrarRecepcion(
                Auth::user(),
                [
                    'id_cliente' => (int) $datos['id_cliente'],
                    'equipo_descripcion' => $equipoDescripcion,
                    'accesorios_recibidos' => $accesoriosEstructurados,
                    'falla_reportada' => trim($datos['falla_reportada']),
                ],
                []
            );
        } catch (DomainException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        $cliente = Cliente::find((int) $datos['id_cliente']);

        return redirect()
            ->route('preventa.reparaciones')
            ->with('success', "Orden {$reparacion->codigo_rep} registrada correctamente y enviada a Taller.")
            ->with('rep_creada', [
                'codigo_rep' => $reparacion->codigo_rep,
                'cliente' => $cliente?->nombre_razon_social ?? '',
                'equipo' => "{$marca} · {$modelo}",
            ]);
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
