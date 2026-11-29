<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Compra;
use App\Models\DetalleIngreso;
use App\Models\IngresoAlmacen;
use App\Models\Producto;
use App\Models\Proveedor;
use App\Models\UnidadSerializada;
use App\Services\CompraIngresoService;
use App\Services\TasaCambioService;
use Carbon\Carbon;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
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
        $tasaUsdRef = $tasaVigente ? (float) $tasaVigente->tasa_usd : 0.0;

        $termino = trim((string) $request->input('q', $request->input('buscar', '')));
        $estadoFiltro = trim((string) $request->input('estado', ''));
        $mesFiltro = trim((string) $request->input('mes', ''));

        $query = Compra::with([
            'proveedor',
            'administrador',
            'detalles.producto',
            'ingresos' => fn ($q) => $q->orderByDesc('fecha_hora'),
            'ingresos.administrador',
            'ingresos.detalles.producto',
            'ingresos.unidadesSerializadas',
        ])
            ->orderByDesc('fecha')
            ->orderByDesc('codigo_com');

        if ($termino !== '') {
            $query->where(function ($q) use ($termino) {
                $q->where('codigo_com', 'like', "%{$termino}%")
                    ->orWhere('nro_factura_recibo', 'like', "%{$termino}%")
                    ->orWhereHas('proveedor', fn ($pq) => $pq->where('razon_social', 'like', "%{$termino}%"))
                    ->orWhereHas('ingresos', fn ($iq) => $iq->where('codigo_ing', 'like', "%{$termino}%"));
            });
        }

        if (in_array($estadoFiltro, ['Completada', 'Recepción Parcial', 'Pendiente'], true)) {
            $query->where('estado', $estadoFiltro);
        }

        if ($mesFiltro !== '' && preg_match('/^\d{4}-\d{2}$/', $mesFiltro) === 1) {
            [$anio, $mes] = explode('-', $mesFiltro);
            $query->whereYear('fecha', (int) $anio)->whereMonth('fecha', (int) $mes);
        }

        $compras = $query->paginate(10)->withQueryString();

        // KPIs reales del período (mes seleccionado o mes actual si no se filtra)
        $mesKpiIso = ($mesFiltro !== '' && preg_match('/^\d{4}-\d{2}$/', $mesFiltro) === 1)
            ? $mesFiltro
            : now()->format('Y-m');
        [$anioKpi, $numMesKpi] = explode('-', $mesKpiIso);

        $comprasPeriodoQuery = Compra::whereYear('fecha', (int) $anioKpi)
            ->whereMonth('fecha', (int) $numMesKpi);

        $comprasMes = (clone $comprasPeriodoQuery)->count();
        $totalInvertidoBs = (float) (clone $comprasPeriodoQuery)->sum('total_consolidado_bs');
        $equivalenteUsdRef = $tasaUsdRef > 0 ? round($totalInvertidoBs / $tasaUsdRef, 2) : 0.0;

        $recepcionesParcialesCount = Compra::where('estado', 'Recepción Parcial')->count();
        $pendientesIngresoCount = Compra::where('estado', 'Pendiente')->count();
        $recepcionesPendientes = $recepcionesParcialesCount + $pendientesIngresoCount;

        // Opciones de meses disponibles (últimos 12 meses)
        $mesesNombre = [
            1 => 'Enero', 2 => 'Febrero', 3 => 'Marzo', 4 => 'Abril',
            5 => 'Mayo', 6 => 'Junio', 7 => 'Julio', 8 => 'Agosto',
            9 => 'Septiembre', 10 => 'Octubre', 11 => 'Noviembre', 12 => 'Diciembre',
        ];
        $periodoLabel = ($mesesNombre[(int) $numMesKpi] ?? '') . ' ' . $anioKpi;

        $opcionesMes = [];
        for ($i = 0; $i < 12; $i++) {
            $fechaMes = Carbon::now()->startOfMonth()->subMonths($i);
            $opcionesMes[] = [
                'valor' => $fechaMes->format('Y-m'),
                'etiqueta' => ($mesesNombre[(int) $fechaMes->format('n')] ?? '') . ' ' . $fechaMes->format('Y'),
            ];
        }

        $proveedoresActivos = Proveedor::where('estado', 'Activo')->orderBy('razon_social')->get();
        $productosActivos = Producto::with('categoria')
            ->where('estado', 'Activo')
            ->orderBy('nombre')
            ->get();

        // Alias de compatibilidad
        $pendientesRecepcion = $recepcionesPendientes;
        $totalUnidadesIngresadas = (int) IngresoAlmacen::sum('total_unidades');

        return view('admin.compras.index', compact(
            'compras',
            'tasaHoy',
            'tasaVigente',
            'tasaUsdRef',
            'comprasMes',
            'totalInvertidoBs',
            'equivalenteUsdRef',
            'recepcionesPendientes',
            'recepcionesParcialesCount',
            'pendientesIngresoCount',
            'pendientesRecepcion',
            'totalUnidadesIngresadas',
            'periodoLabel',
            'opcionesMes',
            'proveedoresActivos',
            'productosActivos',
            'termino',
            'estadoFiltro',
            'mesFiltro'
        ));
    }

    public function create(Request $request): View
    {
        $tasaHoy = $this->tasaCambioService->obtenerTasaHoy();
        $tasaVigente = $this->tasaCambioService->obtenerTasaVigente();
        $tasaUsd = $tasaVigente ? (float) $tasaVigente->tasa_usd : 0.0;
        $tasaUsdt = $tasaVigente ? (float) $tasaVigente->tasa_usdt : 0.0;

        $proveedores = Proveedor::where('estado', 'Activo')
            ->orderBy('razon_social')
            ->get(['id_proveedor', 'razon_social', 'nit']);

        $productos = Producto::with('categoria')
            ->where('estado', 'Activo')
            ->orderBy('nombre')
            ->get(['sku', 'id_categoria', 'nombre', 'marca', 'especificaciones', 'requiere_serie', 'precio_compra', 'moneda_compra']);

        $comprasPendientes = Compra::with(['proveedor', 'detalles.producto'])
            ->whereIn('estado', ['Pendiente', 'Recepción Parcial'])
            ->orderByDesc('fecha')
            ->orderByDesc('codigo_com')
            ->get();

        $compraQuery = strtoupper(trim((string) $request->query('compra', '')));
        $compraPreseleccionada = $compraQuery !== '' && $comprasPendientes->contains('codigo_com', $compraQuery)
            ? $compraQuery
            : '';

        $proximoCom = $this->previsualizarSiguienteCodigo('compra', 'codigo_com', 'COM');
        $proximoIng = $this->previsualizarSiguienteCodigo('ingreso_almacen', 'codigo_ing', 'ING');

        return view('admin.compras.create', compact(
            'proveedores',
            'productos',
            'comprasPendientes',
            'compraPreseleccionada',
            'tasaHoy',
            'tasaVigente',
            'tasaUsd',
            'tasaUsdt',
            'proximoCom',
            'proximoIng'
        ));
    }

    public function store(Request $request): RedirectResponse
    {
        $modo = (string) $request->input('modo', '');

        if ($modo === 'existente') {
            $datos = $request->validate([
                'codigo_com_existente' => ['required', 'exists:compra,codigo_com'],
                'items' => ['required', 'array', 'min:1'],
                'items.*.sku' => ['required', 'exists:producto,sku'],
                'items.*.cantidad_adquirida' => ['required', 'integer', 'min:0'],
                'items.*.series' => ['nullable', 'array'],
                'items.*.series.*' => ['nullable', 'string', 'max:100'],
                'items.*.diferir_series' => ['nullable', 'boolean'],
            ], [
                'codigo_com_existente.required' => 'Selecciona la compra pendiente a recibir.',
                'items.required' => 'Debes mantener al menos un producto a recibir.',
            ]);

            $compra = Compra::findOrFail($datos['codigo_com_existente']);
            $recepciones = [];
            foreach ($datos['items'] as $item) {
                $cant = (int) ($item['cantidad_adquirida'] ?? 0);
                if ($cant <= 0) {
                    continue;
                }
                $recepciones[$item['sku']] = [
                    'cantidad' => $cant,
                    'series' => $item['series'] ?? [],
                    'diferir_series' => ! empty($item['diferir_series']),
                ];
            }

            try {
                $ingreso = $this->compraIngresoService->registrarIngreso(Auth::user(), $compra, $recepciones);
            } catch (DomainException $e) {
                return back()->withInput()->with('error', $e->getMessage());
            }

            return redirect()
                ->route('admin.compras')
                ->with(
                    'success',
                    "Ingreso físico {$ingreso->codigo_ing} confirmado sobre {$compra->codigo_com} ({$ingreso->total_unidades} unidades sumadas al stock vendible)."
                );
        }

        if ($modo === 'nuevo_ingreso') {
            $datos = $request->validate([
                'id_proveedor' => ['required', 'exists:proveedor,id_proveedor'],
                'nro_factura_recibo' => ['required', 'string', 'max:100'],
                'fecha' => ['required', 'date'],
                'items' => ['required', 'array', 'min:1'],
                'items.*.sku' => ['required', 'exists:producto,sku'],
                'items.*.cantidad_adquirida' => ['required', 'integer', 'gt:0'],
                'items.*.costo_unitario' => ['required', 'numeric', 'gt:0', 'max:99999999.99'],
                'items.*.moneda' => ['required', Rule::in(['BOB', 'USD', 'USDT'])],
                'items.*.series' => ['nullable', 'array'],
                'items.*.series.*' => ['nullable', 'string', 'max:100'],
                'items.*.diferir_series' => ['nullable', 'boolean'],
            ], [
                'id_proveedor.required' => 'Selecciona un proveedor activo.',
                'nro_factura_recibo.required' => 'Ingresa el número de factura o recibo de respaldo.',
                'items.required' => 'Agrega al menos un producto para registrar el ingreso.',
                'items.*.cantidad_adquirida.gt' => 'La cantidad debe ser mayor a 0.',
                'items.*.costo_unitario.gt' => 'El costo unitario debe ser mayor a 0.',
            ]);

            $itemsCompra = [];
            $recepciones = [];
            foreach ($datos['items'] as $item) {
                $sku = $item['sku'];
                $cant = (int) $item['cantidad_adquirida'];
                $itemsCompra[] = [
                    'sku' => $sku,
                    'cantidad_adquirida' => $cant,
                    'costo_unitario' => (float) $item['costo_unitario'],
                    'moneda' => $item['moneda'],
                ];
                $recepciones[$sku] = [
                    'cantidad' => $cant,
                    'series' => $item['series'] ?? [],
                    'diferir_series' => ! empty($item['diferir_series']),
                ];
            }

            try {
                $resultado = $this->compraIngresoService->crearCompraConIngreso(
                    Auth::user(),
                    [
                        'id_proveedor' => (int) $datos['id_proveedor'],
                        'nro_factura_recibo' => $datos['nro_factura_recibo'],
                        'fecha' => $datos['fecha'],
                        'moneda_origen' => $itemsCompra[0]['moneda'] ?? 'USD',
                    ],
                    $itemsCompra,
                    $recepciones
                );
            } catch (DomainException $e) {
                return back()->withInput()->with('error', $e->getMessage());
            }

            return redirect()
                ->route('admin.compras')
                ->with(
                    'success',
                    "Compra {$resultado['compra']->codigo_com} e ingreso {$resultado['ingreso']->codigo_ing} confirmados ({$resultado['ingreso']->total_unidades} unidades sumadas al stock físico vendible)."
                );
        }

        // Flujo heredado de creación directa en estado Pendiente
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
                "Compra {$compra->codigo_com} registrada en estado Pendiente. Ahora puedes registrar su ingreso físico."
            );
    }

    private function previsualizarSiguienteCodigo(string $tabla, string $columna, string $prefijo): string
    {
        $ultimo = DB::table($tabla)
            ->where($columna, 'like', "{$prefijo}-%")
            ->orderByDesc($columna)
            ->value($columna);

        $siguiente = 1;
        if ($ultimo !== null) {
            $parte = substr((string) $ultimo, strlen($prefijo) + 1);
            if (ctype_digit($parte)) {
                $siguiente = ((int) $parte) + 1;
            }
        }

        return sprintf('%s-%06d', $prefijo, $siguiente);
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
                "Ingreso físico {$ingreso->codigo_ing} confirmado ({$ingreso->total_unidades} unidades). Stock físico y bitácora actualizados."
            );
    }

    public function guardarSeries(Request $request, IngresoAlmacen $ingreso): RedirectResponse
    {
        $datos = $request->validate([
            'sku' => ['required', 'exists:producto,sku'],
            'series' => ['nullable', 'array'],
            'series.*' => ['nullable', 'string', 'max:100'],
            'diferir_restantes' => ['nullable', 'boolean'],
        ]);

        $detalle = DetalleIngreso::where('codigo_ing', $ingreso->codigo_ing)
            ->where('sku', $datos['sku'])
            ->firstOrFail();

        $requeridos = (int) $detalle->cantidad_recibida;
        $seriesLimpias = [];
        foreach ($datos['series'] ?? [] as $raw) {
            $sn = strtoupper(trim((string) $raw));
            if ($sn !== '' && ! in_array($sn, $seriesLimpias, true)) {
                $seriesLimpias[] = $sn;
            }
        }

        if (count($seriesLimpias) > $requeridos) {
            return back()->with('error', "No puedes cargar más de {$requeridos} números de serie para este ingreso.");
        }

        $diferir = $request->boolean('diferir_restantes');
        if (count($seriesLimpias) < $requeridos && ! $diferir) {
            return back()->with('error', "Faltan " . ($requeridos - count($seriesLimpias)) . " números de serie por registrar. Complétalos o marca la opción de diferir los restantes.");
        }

        try {
            DB::transaction(function () use ($ingreso, $datos, $seriesLimpias): void {
                // Validar unicidad global contra cualquier otro ingreso o SKU
                if (! empty($seriesLimpias)) {
                    $conflictos = UnidadSerializada::whereIn('numero_serie', $seriesLimpias)
                        ->where(function ($q) use ($ingreso, $datos) {
                            $q->where('codigo_ing', '!=', $ingreso->codigo_ing)
                                ->orWhere('sku', '!=', $datos['sku']);
                        })
                        ->pluck('numero_serie')
                        ->all();

                    if (! empty($conflictos)) {
                        throw new DomainException('Los siguientes números de serie ya existen en el inventario: ' . implode(', ', $conflictos) . '.');
                    }
                }

                $existentes = UnidadSerializada::where('codigo_ing', $ingreso->codigo_ing)
                    ->where('sku', $datos['sku'])
                    ->lockForUpdate()
                    ->get()
                    ->keyBy('numero_serie');

                // Eliminar solo los S/N que el usuario quitó y que siguen Disponibles sin vínculo documental
                foreach ($existentes as $snExist => $unidad) {
                    if (! in_array($snExist, $seriesLimpias, true)) {
                        if ($unidad->estado === 'Disponible' && ! $unidad->codigo_ord && ! $unidad->codigo_rep && ! $unidad->codigo_rma) {
                            $unidad->delete();
                        }
                    }
                }

                // Insertar los nuevos S/N únicos
                foreach ($seriesLimpias as $sn) {
                    if (! $existentes->has($sn)) {
                        UnidadSerializada::create([
                            'numero_serie' => $sn,
                            'sku' => $datos['sku'],
                            'estado' => 'Disponible',
                            'codigo_ing' => $ingreso->codigo_ing,
                        ]);
                    }
                }
            });
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        $cargados = count($seriesLimpias);
        $restantes = max(0, $requeridos - $cargados);
        $extra = $restantes > 0
            ? " ({$restantes} diferidos hasta antes de su primera salida)."
            : ' (100% identificados).';

        return redirect()
            ->route('admin.compras')
            ->with('success', "Números de serie guardados para {$ingreso->codigo_ing} ({$cargados}/{$requeridos}){$extra}");
    }
}
