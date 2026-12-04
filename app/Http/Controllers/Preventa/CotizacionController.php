<?php

namespace App\Http\Controllers\Preventa;

use App\Http\Controllers\Controller;
use App\Models\Cliente;
use App\Models\Cotizacion;
use App\Models\Producto;
use App\Services\CompatibilidadService;
use App\Services\PreventaService;
use App\Services\TasaCambioService;
use Carbon\Carbon;
use DomainException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CotizacionController extends Controller
{
    public function __construct(
        private readonly PreventaService $preventaService,
        private readonly CompatibilidadService $compatibilidadService,
        private readonly TasaCambioService $tasaCambioService
    ) {}

    public function index(Request $request): View
    {
        $this->preventaService->liberarReservasVencidas(Auth::user());

        $viendoTodoHistorial = $request->has('mes') && trim((string) $request->input('mes')) === '';
        $mesInput = trim((string) $request->input('mes', ''));

        if (! $viendoTodoHistorial && preg_match('/^\d{4}-\d{2}$/', $mesInput)) {
            $mesSeleccionado = $mesInput;
        } else {
            $mesSeleccionado = now()->format('Y-m');
        }

        $fechaMesKpi = Carbon::createFromFormat('Y-m', $mesSeleccionado)->startOfMonth();
        $mesesNombreEs = [
            'Enero', 'Febrero', 'Marzo', 'Abril', 'Mayo', 'Junio',
            'Julio', 'Agosto', 'Septiembre', 'Octubre', 'Noviembre', 'Diciembre',
        ];
        $etiquetaMesKpi = $mesesNombreEs[(int) $fechaMesKpi->format('n') - 1] . ' ' . $fechaMesKpi->format('Y');

        $query = Cotizacion::with(['cliente', 'asesor', 'ordenMaestra'])
            ->orderByDesc('fecha_hora')
            ->orderByDesc('codigo_cot');

        if (! $viendoTodoHistorial) {
            $query->whereYear('fecha_hora', $fechaMesKpi->year)
                ->whereMonth('fecha_hora', $fechaMesKpi->month);
        }

        if ($request->filled('buscar')) {
            $termino = trim((string) $request->input('buscar'));
            $query->where(function ($q) use ($termino) {
                $q->where('codigo_cot', 'like', "%{$termino}%")
                    ->orWhereHas('cliente', fn ($cq) => $cq->where('nombre_razon_social', 'like', "%{$termino}%")->orWhere('ci_nit', 'like', "%{$termino}%"));
            });
        }

        if ($request->filled('estado')) {
            $query->where('estado', $request->input('estado'));
        }

        $cotizaciones = $query->paginate(10)->withQueryString();

        $proformasDelMes = Cotizacion::whereYear('fecha_hora', $fechaMesKpi->year)
            ->whereMonth('fecha_hora', $fechaMesKpi->month)
            ->count();

        $confirmadasDelMes = Cotizacion::whereYear('fecha_hora', $fechaMesKpi->year)
            ->whereMonth('fecha_hora', $fechaMesKpi->month)
            ->where('estado', 'Confirmada')
            ->count();

        return view('preventa.cotizaciones.index', compact(
            'cotizaciones',
            'proformasDelMes',
            'confirmadasDelMes',
            'mesSeleccionado',
            'viendoTodoHistorial',
            'etiquetaMesKpi'
        ));
    }

    public function create(Request $request): View
    {
        $this->preventaService->liberarReservasVencidas(Auth::user());

        return $this->renderBuilderView(null, $request->query('sku'));
    }

    public function edit(Cotizacion $cotizacion): View|RedirectResponse
    {
        $this->preventaService->liberarReservasVencidas(Auth::user());

        if ($cotizacion->estado !== 'Borrador') {
            return redirect()
                ->route('preventa.cotizaciones.show', $cotizacion->codigo_cot)
                ->with('error', "La cotización {$cotizacion->codigo_cot} ya no puede editarse porque está {$cotizacion->estado}.");
        }

        $cotizacion->load(['cliente', 'detalles.producto.categoria']);

        return $this->renderBuilderView($cotizacion, null);
    }

    public function store(Request $request): RedirectResponse
    {
        return $this->procesarGuardado($request, null);
    }

    public function update(Request $request, Cotizacion $cotizacion): RedirectResponse
    {
        return $this->procesarGuardado($request, $cotizacion);
    }

    public function show(Cotizacion $cotizacion): View
    {
        $this->preventaService->liberarReservasVencidas(Auth::user());

        $cotizacion->load(['cliente', 'asesor', 'detalles.producto.categoria', 'ordenesMaestras']);
        $modalidad = $this->preventaService->obtenerModalidadCotizacion($cotizacion);

        return view('preventa.cotizaciones.show', compact('cotizacion', 'modalidad'));
    }

    public function confirmarDirecto(Request $request, Cotizacion $cotizacion): RedirectResponse
    {
        $datos = $request->validate([
            'tipo_orden' => ['required', Rule::in(['Venta Directa', 'Ensamblaje'])],
        ]);

        try {
            $orden = $this->preventaService->confirmarCotizacionAOrden(
                Auth::user(),
                $cotizacion,
                $datos['tipo_orden']
            );
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()
            ->route('preventa.cotizaciones')
            ->with('orden_confirmada', [
                'codigo_ord' => $orden->codigo_ord,
                'codigo_cot' => $cotizacion->codigo_cot,
                'tipo_orden' => $orden->tipo_orden,
            ]);
    }

    public function anular(Cotizacion $cotizacion): RedirectResponse
    {
        try {
            $this->preventaService->anularCotizacionBorrador($cotizacion);
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()
            ->route('preventa.cotizaciones')
            ->with('success', "Cotización {$cotizacion->codigo_cot} anulada.");
    }

    /**
     * Endpoint AJAX para validación en vivo de compatibilidad RF-08 y completitud de Ensamblaje.
     */
    public function validarCompatibilidad(Request $request): JsonResponse
    {
        $skus = array_values(array_filter((array) $request->input('skus', [])));

        $productos = empty($skus)
            ? collect()
            : Producto::with('categoria')->whereIn('sku', $skus)->get();

        return response()->json($this->compatibilidadService->analizarSeleccion($productos));
    }

    private function procesarGuardado(Request $request, ?Cotizacion $existente): RedirectResponse
    {
        $datos = $request->validate([
            'id_cliente' => ['required', 'exists:cliente,id_cliente'],
            'tipo_orden' => ['required', Rule::in(['Venta Directa', 'Ensamblaje'])],
            'descuento_bs' => ['nullable', 'numeric', 'min:0', 'max:99999999.99'],
            'descuento_usd' => ['nullable', 'numeric', 'min:0', 'max:99999999.99'],
            'accion' => ['required', Rule::in(['borrador', 'confirmar'])],
            'items' => ['required', 'array', 'min:1'],
            'items.*.sku' => ['required', 'exists:producto,sku'],
            'items.*.cantidad' => ['required', 'integer', 'gt:0'],
        ], [
            'id_cliente.required' => 'Selecciona un cliente para la cotización.',
            'items.required' => 'Agrega al menos un producto a la cotización.',
            'descuento_bs.min' => 'El descuento en Bs. no puede ser negativo.',
        ]);

        $tasaHoy = $this->tasaCambioService->obtenerTasaHoy() ?? $this->tasaCambioService->obtenerTasaVigente();
        $tasaUsd = $tasaHoy ? (float) $tasaHoy->tasa_usd : 0.0;

        $payloadCotizacion = [
            'id_cliente' => (int) $datos['id_cliente'],
            'tipo_orden' => $datos['tipo_orden'],
        ];

        if ($request->has('descuento_bs')) {
            $descuentoBs = round((float) ($datos['descuento_bs'] ?? 0), 2);
            $payloadCotizacion['descuento_bs'] = $descuentoBs;
            $payloadCotizacion['descuento_usd'] = $tasaUsd > 0
                ? round($descuentoBs / $tasaUsd, 2)
                : 0.0;
        } else {
            $payloadCotizacion['descuento_usd'] = round((float) ($datos['descuento_usd'] ?? 0), 2);
        }

        try {
            if ($datos['accion'] === 'confirmar') {
                [$cotConfirmada, $orden] = DB::transaction(function () use ($datos, $payloadCotizacion, $existente) {
                    $cot = $this->preventaService->guardarCotizacionBorrador(
                        Auth::user(),
                        $payloadCotizacion,
                        $datos['items'],
                        $existente
                    );

                    $ord = $this->preventaService->confirmarCotizacionAOrden(
                        Auth::user(),
                        $cot,
                        $datos['tipo_orden']
                    );

                    return [$cot, $ord];
                });

                return redirect()
                    ->route('preventa.cotizaciones')
                    ->with('orden_confirmada', [
                        'codigo_ord' => $orden->codigo_ord,
                        'codigo_cot' => $cotConfirmada->codigo_cot,
                        'tipo_orden' => $orden->tipo_orden,
                    ]);
            }

            $cotizacion = $this->preventaService->guardarCotizacionBorrador(
                Auth::user(),
                $payloadCotizacion,
                $datos['items'],
                $existente
            );
        } catch (DomainException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()
            ->route('preventa.cotizaciones.show', $cotizacion->codigo_cot)
            ->with('success', "Borrador {$cotizacion->codigo_cot} guardado correctamente.");
    }

    private function renderBuilderView(?Cotizacion $cotizacion, ?string $skuInicial): View
    {
        $clientes = Cliente::orderBy('nombre_razon_social')->get();
        $tasaHoy = $this->tasaCambioService->obtenerTasaHoy();
        $tasaVigente = $tasaHoy ?? $this->tasaCambioService->obtenerTasaVigente();
        $tasaUsd = $tasaVigente ? (float) $tasaVigente->tasa_usd : 0.0;

        $productos = Producto::with('categoria')
            ->where('estado', 'Activo')
            ->orderBy('sku')
            ->get();

        $catalogoJs = $productos->map(function (Producto $p) use ($tasaUsd) {
            $precioUsd = $tasaUsd > 0
                ? $this->preventaService->calcularPrecioUnitarioUsd($p, $tasaUsd)
                : (float) $p->precio_venta;

            return [
                'sku' => $p->sku,
                'nombre' => $p->nombre,
                'marca' => $p->marca,
                'especificaciones' => $p->especificaciones ?? '',
                'id_categoria' => $p->id_categoria,
                'prefijo_cat' => $p->categoria?->prefijo_sku ?? 'OTR',
                'categoria_nombre' => $p->categoria?->nombre ?? 'General',
                'precio_usd' => round($precioUsd, 2),
                'stock_disponible' => (int) $p->stock_disponible,
                'requiere_serie' => (bool) $p->requiere_serie,
            ];
        })->values();

        $modalidadInicial = $cotizacion
            ? $this->preventaService->obtenerModalidadCotizacion($cotizacion)
            : 'Venta Directa';

        $itemsIniciales = [];
        if ($cotizacion !== null) {
            foreach ($cotizacion->detalles as $det) {
                $itemsIniciales[] = [
                    'sku' => $det->sku,
                    'cantidad' => (int) $det->cantidad,
                ];
            }
        } elseif ($skuInicial) {
            $prodPre = $productos->firstWhere('sku', $skuInicial);
            if ($prodPre && $prodPre->stock_disponible > 0) {
                $itemsIniciales[] = [
                    'sku' => $prodPre->sku,
                    'cantidad' => 1,
                ];
            }
        }

        return view('preventa.cotizaciones.builder', compact(
            'cotizacion',
            'clientes',
            'tasaHoy',
            'tasaVigente',
            'tasaUsd',
            'catalogoJs',
            'modalidadInicial',
            'itemsIniciales'
        ));
    }
}
