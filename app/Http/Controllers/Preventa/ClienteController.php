<?php

namespace App\Http\Controllers\Preventa;

use App\Http\Controllers\Controller;
use App\Models\Cliente;
use App\Services\TasaCambioService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ClienteController extends Controller
{
    public function __construct(
        private readonly TasaCambioService $tasaCambioService
    ) {}

    public function index(Request $request): View
    {
        $tasaVigente = $this->tasaCambioService->obtenerTasaVigente();
        $tasaUsd = $tasaVigente ? (float) $tasaVigente->tasa_usd : 0.0;

        $query = Cliente::with([
            'ordenesMaestras' => fn ($q) => $q->with('detalles.producto')->orderByDesc('fecha_hora'),
            'cotizaciones' => fn ($q) => $q->with('detalles.producto')->orderByDesc('fecha_hora'),
            'reparaciones' => fn ($q) => $q->with('presupuestos')->orderByDesc('fecha_ingreso'),
        ])
            ->withCount(['cotizaciones', 'ordenesMaestras', 'reparaciones'])
            ->orderByDesc('id_cliente');

        $termino = trim((string) $request->input('q', $request->input('buscar', '')));
        if ($termino !== '') {
            $query->where(function ($q) use ($termino) {
                $q->where('nombre_razon_social', 'like', "%{$termino}%")
                    ->orWhere('ci_nit', 'like', "%{$termino}%")
                    ->orWhere('telefono', 'like', "%{$termino}%")
                    ->orWhere('correo', 'like', "%{$termino}%");
            });
        }

        $clientes = $query->paginate(10)->withQueryString();
        $totalClientes = Cliente::count();

        $clientesMeta = [];

        foreach ($clientes as $cli) {
            // Última compra (orden_maestra más reciente no anulada)
            $ultimaOrden = $cli->ordenesMaestras
                ->first(fn ($ord) => $ord->estado_financiero !== 'Anulada');

            $ultimaCompraFecha = $ultimaOrden?->fecha_hora
                ? $ultimaOrden->fecha_hora->format('d/m/Y')
                : 'Sin compras';

            $ultimaCompraBs = $ultimaOrden
                ? number_format((float) $ultimaOrden->total_usd * $tasaUsd, 2, ',', '.')
                : '0,00';

            // Historial unificado (ORD + COT + REP ordenado de más reciente a más antiguo)
            $operaciones = [];

            foreach ($cli->ordenesMaestras as $ord) {
                $primerProd = $ord->detalles->first()?->producto?->nombre;
                $cantItems = $ord->detalles->count();
                $descripcion = $primerProd
                    ? ($cantItems > 1 ? "{$primerProd} (+ " . ($cantItems - 1) . ' más)' : $primerProd)
                    : $ord->tipo_orden;

                $estado = $ord->estado_entrega === 'Entregada'
                    ? 'Entregada'
                    : $ord->estado_financiero;

                $operaciones[] = [
                    'ts' => $ord->fecha_hora?->timestamp ?? 0,
                    'tipo' => 'ORD',
                    'codigo' => $ord->codigo_ord,
                    'fecha' => $ord->fecha_hora?->format('d/m/Y H:i') ?? '—',
                    'estado' => $estado,
                    'descripcion' => $descripcion,
                    'monto_bs' => number_format((float) $ord->total_usd * $tasaUsd, 2, ',', '.'),
                ];
            }

            foreach ($cli->cotizaciones as $cot) {
                $primerProd = $cot->detalles->first()?->producto?->nombre;
                $cantItems = $cot->detalles->count();
                $descripcion = $primerProd
                    ? ($cantItems > 1 ? "{$primerProd} (+ " . ($cantItems - 1) . ' más)' : $primerProd)
                    : 'Proforma comercial';

                $operaciones[] = [
                    'ts' => $cot->fecha_hora?->timestamp ?? 0,
                    'tipo' => 'COT',
                    'codigo' => $cot->codigo_cot,
                    'fecha' => $cot->fecha_hora?->format('d/m/Y H:i') ?? '—',
                    'estado' => $cot->estado,
                    'descripcion' => $descripcion,
                    'monto_bs' => number_format((float) $cot->total_bs_ref, 2, ',', '.'),
                ];
            }

            foreach ($cli->reparaciones as $rep) {
                $presAprobado = $rep->presupuestos->where('estado', 'Aprobado')->last()
                    ?? $rep->presupuestos->last();
                $montoRepBs = $rep->es_sin_cargo
                    ? 0.0
                    : (float) ($presAprobado?->total_bs ?? 0.0);

                $estado = $rep->estado_entrega === 'Entregada'
                    ? 'Entregada'
                    : $rep->estado_tecnico;

                $operaciones[] = [
                    'ts' => $rep->fecha_ingreso?->timestamp ?? 0,
                    'tipo' => 'REP',
                    'codigo' => $rep->codigo_rep,
                    'fecha' => $rep->fecha_ingreso?->format('d/m/Y H:i') ?? '—',
                    'estado' => $estado,
                    'descripcion' => $rep->equipo_descripcion,
                    'monto_bs' => number_format($montoRepBs, 2, ',', '.'),
                ];
            }

            usort($operaciones, fn ($a, $b) => $b['ts'] <=> $a['ts']);

            $clientesMeta[$cli->id_cliente] = [
                'ultima_compra_fecha' => $ultimaCompraFecha,
                'ultima_compra_bs' => $ultimaCompraBs,
                'historial' => array_map(function ($op) {
                    unset($op['ts']);
                    return $op;
                }, $operaciones),
            ];
        }

        return view('preventa.clientes.index', compact(
            'clientes',
            'totalClientes',
            'clientesMeta'
        ));
    }

    public function store(Request $request): RedirectResponse
    {
        $datos = $request->validate([
            'tipo_documento' => ['nullable', Rule::in(['CI', 'NIT'])],
            'nombre_razon_social' => ['required', 'string', 'max:255'],
            'ci_nit' => ['required', 'string', 'max:30', 'unique:cliente,ci_nit'],
            'telefono' => ['nullable', 'string', 'max:30'],
            'correo' => ['nullable', 'email', 'max:255'],
        ], [
            'ci_nit.unique' => 'El cliente ya se encuentra registrado',
        ]);

        $cliente = Cliente::create([
            'tipo_documento' => $datos['tipo_documento'] ?? 'CI',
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
            'tipo_documento' => ['nullable', Rule::in(['CI', 'NIT'])],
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
            'tipo_documento' => $datos['tipo_documento'] ?? ($cliente->tipo_documento ?: 'CI'),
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
     * Verificación instantánea de CI/NIT duplicado para modales de registro y edición.
     */
    public function verificarCi(Request $request): JsonResponse
    {
        $ci = trim((string) $request->query('ci', ''));
        $ignorarId = $request->query('ignorar_id');

        if ($ci === '') {
            return response()->json([
                'existe' => false,
                'cliente' => null,
            ]);
        }

        $query = Cliente::whereRaw('LOWER(TRIM(ci_nit)) = ?', [mb_strtolower($ci)]);

        if ($ignorarId !== null && $ignorarId !== '' && is_numeric($ignorarId)) {
            $query->where('id_cliente', '!=', (int) $ignorarId);
        }

        $existente = $query->first();

        if (! $existente) {
            return response()->json([
                'existe' => false,
                'cliente' => null,
            ]);
        }

        return response()->json([
            'existe' => true,
            'cliente' => [
                'id' => $existente->id_cliente,
                'nombre_razon_social' => $existente->nombre_razon_social,
                'ci_nit' => $existente->ci_nit,
                'url_historial' => route('preventa.clientes.show', $existente->id_cliente),
            ],
        ]);
    }

    /**
     * Endpoint JSON rápido para crear un cliente sin salir del cotizador o recepción.
     */
    public function storeRapido(Request $request): JsonResponse
    {
        $datos = $request->validate([
            'tipo_documento' => ['nullable', Rule::in(['CI', 'NIT'])],
            'nombre_razon_social' => ['required', 'string', 'max:255'],
            'ci_nit' => ['required', 'string', 'max:30', 'unique:cliente,ci_nit'],
            'telefono' => ['nullable', 'string', 'max:30'],
            'correo' => ['nullable', 'email', 'max:255'],
        ], [
            'ci_nit.unique' => 'El cliente ya se encuentra registrado',
        ]);

        $cliente = Cliente::create([
            'tipo_documento' => $datos['tipo_documento'] ?? 'CI',
            'nombre_razon_social' => trim($datos['nombre_razon_social']),
            'ci_nit' => trim($datos['ci_nit']),
            'telefono' => ! empty($datos['telefono']) ? trim($datos['telefono']) : null,
            'correo' => ! empty($datos['correo']) ? strtolower(trim($datos['correo'])) : null,
        ]);

        return response()->json([
            'ok' => true,
            'cliente' => [
                'id_cliente' => $cliente->id_cliente,
                'tipo_documento' => $cliente->tipo_documento,
                'nombre_razon_social' => $cliente->nombre_razon_social,
                'ci_nit' => $cliente->ci_nit,
                'telefono' => $cliente->telefono,
                'correo' => $cliente->correo,
            ],
        ], 201);
    }
}
