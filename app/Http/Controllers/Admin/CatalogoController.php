<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AutorizacionExcepcional;
use App\Models\Categoria;
use App\Models\Producto;
use App\Services\CodigoGeneratorService;
use App\Services\TasaCambioService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CatalogoController extends Controller
{
    public function __construct(
        private readonly CodigoGeneratorService $codigoGenerator,
        private readonly TasaCambioService $tasaCambioService
    ) {}

    public function index(Request $request): View
    {
        $termino = trim((string) $request->input('q', $request->input('buscar', '')));
        $categoriaFiltro = trim((string) $request->input('categoria', $request->input('id_categoria', '')));
        $stockFiltro = trim((string) $request->input('stock', $request->input('estado_stock', 'todos')));
        $estadoFiltro = trim((string) $request->input('estado', ''));

        $productos = $this->construirQueryCatalogo($request)
            ->paginate(10)
            ->withQueryString();

        $categorias = Categoria::orderBy('nombre')->get();
        $tasaVigente = $this->tasaCambioService->obtenerTasaVigente();
        $productosActivosSelect = Producto::where('estado', 'Activo')
            ->orderBy('nombre')
            ->get(['sku', 'nombre', 'marca', 'especificaciones', 'stock_fisico', 'stock_reservado', 'stock_disponible', 'stock_minimo']);

        // KPIs reales desde BD
        $totalProductos = Producto::where('estado', 'Activo')->count();
        $totalCategorias = $categorias->count();
        $unidadesDisponibles = (int) Producto::where('estado', 'Activo')->sum('stock_disponible');
        $unidadesFisicas = (int) Producto::where('estado', 'Activo')->sum('stock_fisico');
        $unidadesReservadas = (int) Producto::where('estado', 'Activo')->sum('stock_reservado');
        $totalCuarentena = (int) Producto::where('estado', 'Activo')->sum('stock_cuarentena');
        $productosStockBajo = Producto::where('estado', 'Activo')
            ->whereColumn('stock_disponible', '<=', 'stock_minimo')
            ->count();

        // Alias de compatibilidad
        $totalActivos = $totalProductos;
        $totalFisico = $unidadesFisicas;
        $totalReservado = $unidadesReservadas;

        return view('admin.catalogo.index', compact(
            'productos',
            'categorias',
            'tasaVigente',
            'productosActivosSelect',
            'totalProductos',
            'totalActivos',
            'totalCategorias',
            'unidadesDisponibles',
            'unidadesFisicas',
            'unidadesReservadas',
            'totalFisico',
            'totalReservado',
            'totalCuarentena',
            'productosStockBajo',
            'termino',
            'categoriaFiltro',
            'stockFiltro',
            'estadoFiltro'
        ));
    }

    public function exportar(Request $request): StreamedResponse
    {
        $productos = $this->construirQueryCatalogo($request)->get();
        $tasaVigente = $this->tasaCambioService->obtenerTasaVigente();
        $tasaUsd = $tasaVigente ? (float) $tasaVigente->tasa_usd : 0.0;
        $tasaUsdt = $tasaVigente ? (float) $tasaVigente->tasa_usdt : 0.0;

        $nombreArchivo = 'infometa_catalogo_' . now()->format('Ymd_His') . '.csv';

        return response()->streamDownload(function () use ($productos, $tasaUsd, $tasaUsdt): void {
            $out = fopen('php://output', 'w');
            // BOM UTF-8 para abrir correctamente en Excel
            fwrite($out, "\xEF\xBB\xBF");

            fputcsv($out, [
                'SKU',
                'Nombre del Producto',
                'Marca',
                'Categoría',
                'Requiere S/N',
                'Moneda Compra',
                'Precio Compra',
                'Equivalente Compra (Bs.)',
                'Moneda Venta',
                'Precio Venta',
                'Equivalente Venta (Bs.)',
                'Stock Físico',
                'Reservadas',
                'Disponibles',
                'Cuarentena',
                'Alerta Mínima',
                'Estado',
            ]);

            foreach ($productos as $prod) {
                $pCompra = (float) $prod->precio_compra;
                $equivCompra = match ($prod->moneda_compra) {
                    'USD' => $tasaUsd > 0 ? $pCompra * $tasaUsd : $pCompra,
                    'USDT' => $tasaUsdt > 0 ? $pCompra * $tasaUsdt : $pCompra,
                    default => $pCompra,
                };

                $pVenta = (float) $prod->precio_venta;
                $equivVenta = $prod->moneda_venta === 'USD' && $tasaUsd > 0
                    ? $pVenta * $tasaUsd
                    : $pVenta;

                fputcsv($out, [
                    $prod->sku,
                    $prod->nombre,
                    $prod->marca,
                    $prod->categoria?->nombre ?? 'Sin categoría',
                    $prod->requiere_serie ? 'Sí' : 'No',
                    $prod->moneda_compra,
                    number_format($pCompra, 2, '.', ''),
                    number_format($equivCompra, 2, '.', ''),
                    $prod->moneda_venta,
                    number_format($pVenta, 2, '.', ''),
                    number_format($equivVenta, 2, '.', ''),
                    $prod->stock_fisico,
                    $prod->stock_reservado,
                    $prod->stock_disponible,
                    $prod->stock_cuarentena,
                    $prod->stock_minimo,
                    $prod->estado,
                ]);
            }

            fclose($out);
        }, $nombreArchivo, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        if ($request->filled('sku_manual')) {
            $request->merge([
                'sku_manual' => strtoupper(trim((string) $request->input('sku_manual'))),
            ]);
        }

        $datos = $request->validate([
            'id_categoria' => ['required', 'exists:categoria,id_categoria'],
            'marca' => ['required', 'string', 'max:100'],
            'prefijo_marca' => ['nullable', 'string', 'min:2', 'max:3', 'regex:/^[A-Za-z0-9]+$/'],
            'sku_manual' => ['nullable', 'string', 'max:50', 'unique:producto,sku'],
            'nombre' => ['required', 'string', 'max:255'],
            'especificaciones' => ['nullable', 'string', 'max:2000'],
            'imagen' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'requiere_serie' => ['nullable', 'boolean'],
            'moneda_compra' => ['required', Rule::in(['BOB', 'USD', 'USDT'])],
            'precio_compra' => ['required', 'numeric', 'min:0', 'max:99999999.99'],
            'moneda_venta' => ['required', Rule::in(['USD', 'BOB'])],
            'precio_venta' => ['required', 'numeric', 'gt:0', 'max:99999999.99'],
            'stock_minimo' => ['required', 'integer', 'min:0', 'max:100000'],
        ], [
            'sku_manual.unique' => 'El código SKU ingresado ya existe en el catálogo.',
            'imagen.image' => 'El archivo seleccionado debe ser una imagen válida (PNG, JPG o WebP).',
            'imagen.max' => 'La imagen del producto no debe superar los 2 MB.',
            'moneda_venta.in' => 'La moneda de venta solo puede ser dólares ($us) o bolivianos (Bs.).',
            'precio_venta.gt' => 'El precio de venta debe ser mayor a 0.',
        ]);

        $categoria = Categoria::findOrFail($datos['id_categoria']);
        $rutaImagen = $this->guardarImagenProducto($request);

        $producto = DB::transaction(function () use ($datos, $categoria, $request, $rutaImagen): Producto {
            $sku = ! empty($datos['sku_manual'])
                ? strtoupper(trim($datos['sku_manual']))
                : $this->codigoGenerator->generarSku(
                    $categoria->prefijo_sku,
                    ! empty($datos['prefijo_marca']) ? $datos['prefijo_marca'] : $datos['marca']
                );

            // Todo producto nuevo nace obligatoriamente con existencias en 0
            return Producto::create([
                'sku' => $sku,
                'id_categoria' => $categoria->id_categoria,
                'nombre' => trim($datos['nombre']),
                'marca' => trim($datos['marca']),
                'especificaciones' => isset($datos['especificaciones']) ? trim((string) $datos['especificaciones']) ?: null : null,
                'imagen_url' => $rutaImagen,
                'requiere_serie' => $request->boolean('requiere_serie'),
                'moneda_compra' => $datos['moneda_compra'],
                'precio_compra' => number_format((float) $datos['precio_compra'], 2, '.', ''),
                'moneda_venta' => $datos['moneda_venta'],
                'precio_venta' => number_format((float) $datos['precio_venta'], 2, '.', ''),
                'stock_fisico' => 0,
                'stock_reservado' => 0,
                'stock_cuarentena' => 0,
                'stock_minimo' => (int) $datos['stock_minimo'],
                'estado' => 'Activo',
            ]);
        });

        return redirect()
            ->route('admin.catalogo')
            ->with('success', "Producto {$producto->sku} ({$producto->nombre}) registrado con stock inicial 0.");
    }

    public function update(Request $request, Producto $producto): RedirectResponse
    {
        // Prohibido modificar stock_fisico directamente en edición de catálogo
        $datos = $request->validate([
            'id_categoria' => ['required', 'exists:categoria,id_categoria'],
            'marca' => ['required', 'string', 'max:100'],
            'nombre' => ['required', 'string', 'max:255'],
            'especificaciones' => ['nullable', 'string', 'max:2000'],
            'imagen' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'requiere_serie' => ['nullable', 'boolean'],
            'moneda_compra' => ['required', Rule::in(['BOB', 'USD', 'USDT'])],
            'precio_compra' => ['required', 'numeric', 'min:0', 'max:99999999.99'],
            'moneda_venta' => ['required', Rule::in(['USD', 'BOB'])],
            'precio_venta' => ['required', 'numeric', 'gt:0', 'max:99999999.99'],
            'stock_minimo' => ['required', 'integer', 'min:0', 'max:100000'],
        ], [
            'imagen.image' => 'El archivo seleccionado debe ser una imagen válida (PNG, JPG o WebP).',
            'imagen.max' => 'La imagen del producto no debe superar los 2 MB.',
            'moneda_venta.in' => 'La moneda de venta solo puede ser dólares ($us) o bolivianos (Bs.).',
        ]);

        $actualizacion = [
            'id_categoria' => $datos['id_categoria'],
            'marca' => trim($datos['marca']),
            'nombre' => trim($datos['nombre']),
            'especificaciones' => isset($datos['especificaciones']) ? trim((string) $datos['especificaciones']) ?: null : null,
            'requiere_serie' => $request->boolean('requiere_serie'),
            'moneda_compra' => $datos['moneda_compra'],
            'precio_compra' => number_format((float) $datos['precio_compra'], 2, '.', ''),
            'moneda_venta' => $datos['moneda_venta'],
            'precio_venta' => number_format((float) $datos['precio_venta'], 2, '.', ''),
            'stock_minimo' => (int) $datos['stock_minimo'],
        ];

        $nuevaImagen = $this->guardarImagenProducto($request);
        if ($nuevaImagen !== null) {
            if ($producto->imagen_url && Storage::disk('public')->exists($producto->imagen_url)) {
                Storage::disk('public')->delete($producto->imagen_url);
            }
            $actualizacion['imagen_url'] = $nuevaImagen;
        }

        $producto->update($actualizacion);

        return redirect()
            ->route('admin.catalogo')
            ->with('success', "Producto {$producto->sku} actualizado correctamente.");
    }

    public function actualizarStockMinimo(Request $request, Producto $producto): RedirectResponse|JsonResponse
    {
        $datos = $request->validate([
            'stock_minimo' => ['required', 'integer', 'min:0', 'max:100000'],
        ], [
            'stock_minimo.integer' => 'La alerta mínima debe ser un número entero.',
            'stock_minimo.min' => 'La alerta mínima no puede ser negativa.',
        ]);

        $producto->update([
            'stock_minimo' => (int) $datos['stock_minimo'],
        ]);

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'sku' => $producto->sku,
                'stock_minimo' => $producto->stock_minimo,
                'stock_disponible' => $producto->stock_disponible,
            ]);
        }

        return back()->with('success', "Alerta mínima de {$producto->sku} actualizada a {$producto->stock_minimo} uds.");
    }

    public function toggleEstado(Producto $producto): RedirectResponse
    {
        $nuevoEstado = $producto->estado === 'Activo' ? 'Inactivo' : 'Activo';
        $producto->update(['estado' => $nuevoEstado]);

        $accion = $nuevoEstado === 'Activo' ? 'activado' : 'inactivado';

        return redirect()
            ->route('admin.catalogo')
            ->with('success', "El producto {$producto->sku} fue {$accion}.");
    }

    public function solicitarAjuste(Request $request): RedirectResponse
    {
        $esModoTipo = $request->filled('tipo_movimiento');

        if ($esModoTipo) {
            $datos = $request->validate([
                'sku' => ['required', 'exists:producto,sku'],
                'tipo_movimiento' => ['required', Rule::in(['disminucion', 'incremento'])],
                'cantidad_abs' => ['required', 'integer', 'min:1', 'max:100000'],
                'justificacion_solicitud' => ['required', 'string', 'min:10', 'max:1000'],
            ], [
                'sku.required' => 'Selecciona el producto afectado.',
                'cantidad_abs.min' => 'La cantidad del ajuste debe ser al menos 1 unidad.',
                'justificacion_solicitud.required' => 'Ingresa el motivo y la justificación del ajuste.',
                'justificacion_solicitud.min' => 'La justificación debe tener al menos 10 caracteres.',
            ]);

            $producto = Producto::where('sku', $datos['sku'])->firstOrFail();
            $cantidadAbs = (int) $datos['cantidad_abs'];

            if ($datos['tipo_movimiento'] === 'disminucion' && $cantidadAbs > (int) $producto->stock_disponible) {
                return back()
                    ->withInput()
                    ->withErrors([
                        'cantidad_abs' => "No puedes disminuir {$cantidadAbs} unidades porque solo existen {$producto->stock_disponible} disponibles sin reserva.",
                    ]);
            }

            $cantidadFirmada = $datos['tipo_movimiento'] === 'disminucion'
                ? -$cantidadAbs
                : $cantidadAbs;
        } else {
            $datos = $request->validate([
                'sku' => ['required', 'exists:producto,sku'],
                'cantidad' => ['required', 'integer', 'not_in:0'],
                'justificacion_solicitud' => ['required', 'string', 'min:10', 'max:1000'],
            ], [
                'cantidad.not_in' => 'La variación de cantidad debe ser positiva o negativa, distinta de 0.',
                'justificacion_solicitud.min' => 'La justificación debe tener al menos 10 caracteres.',
            ]);

            $cantidadFirmada = (int) $datos['cantidad'];
        }

        $autorizacion = DB::transaction(function () use ($datos, $cantidadFirmada): AutorizacionExcepcional {
            $codigoAut = $this->codigoGenerator->generarCodigoDocumento('AUT');

            return AutorizacionExcepcional::create([
                'codigo_aut' => $codigoAut,
                'tipo_operacion' => 'Ajuste de inventario',
                'documento_origen' => $datos['sku'],
                'sku' => $datos['sku'],
                'cantidad' => $cantidadFirmada,
                'id_solicitante' => Auth::id(),
                'justificacion_solicitud' => trim($datos['justificacion_solicitud']),
                'fecha_solicitud' => now(),
                'estado' => 'Pendiente',
            ]);
        });

        return redirect()
            ->route('admin.catalogo')
            ->with(
                'success',
                "Solicitud de ajuste {$autorizacion->codigo_aut} registrada para {$autorizacion->sku}. Quedará pendiente de aprobación en el módulo de Autorizaciones."
            );
    }

    private function construirQueryCatalogo(Request $request): Builder
    {
        $query = Producto::with('categoria')->orderBy('sku');

        $termino = trim((string) $request->input('q', $request->input('buscar', '')));
        if ($termino !== '') {
            $query->where(function ($q) use ($termino) {
                $q->where('sku', 'like', "%{$termino}%")
                    ->orWhere('nombre', 'like', "%{$termino}%")
                    ->orWhere('marca', 'like', "%{$termino}%")
                    ->orWhere('especificaciones', 'like', "%{$termino}%");
            });
        }

        $categoria = trim((string) $request->input('categoria', $request->input('id_categoria', '')));
        if ($categoria !== '' && $categoria !== 'todas') {
            $query->where('id_categoria', $categoria);
        }

        $estado = trim((string) $request->input('estado', ''));
        if (in_array($estado, ['Activo', 'Inactivo'], true)) {
            $query->where('estado', $estado);
        }

        $stock = trim((string) $request->input('stock', $request->input('estado_stock', 'todos')));
        match ($stock) {
            'disponibles' => $query->where('stock_disponible', '>', 0),
            'optimo' => $query->where('stock_disponible', '>', 0)
                ->whereColumn('stock_disponible', '>', 'stock_minimo'),
            'bajo' => $query->where('stock_disponible', '>', 0)
                ->whereColumn('stock_disponible', '<=', 'stock_minimo'),
            'agotado' => $query->where('stock_disponible', '<=', 0),
            default => null,
        };

        return $query;
    }

    private function guardarImagenProducto(Request $request): ?string
    {
        if (! $request->hasFile('imagen')) {
            return null;
        }

        $archivo = $request->file('imagen');
        $extension = strtolower($archivo->getClientOriginalExtension() ?: 'jpg');
        $nombreArchivo = now()->format('Ymd_His') . '_' . Str::lower(Str::random(8)) . '.' . $extension;

        return $archivo->storeAs('productos', $nombreArchivo, 'public');
    }
}
