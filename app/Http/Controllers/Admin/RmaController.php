<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AutorizacionExcepcional;
use App\Models\Cliente;
use App\Models\GarantiaRma;
use App\Models\Producto;
use App\Models\Proveedor;
use App\Models\Reparacion;
use App\Models\UnidadSerializada;
use App\Services\RmaService;
use DomainException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class RmaController extends Controller
{
    public function __construct(
        private readonly RmaService $rmaService
    ) {}

    public function index(Request $request): View
    {
        $query = GarantiaRma::with(['cliente', 'producto', 'proveedor', 'entregasActas', 'cobrosPagos'])
            ->orderByDesc('codigo_rma');

        if ($request->filled('buscar')) {
            $termino = trim((string) $request->input('buscar'));
            $query->where(function ($q) use ($termino) {
                $q->where('codigo_rma', 'like', "%{$termino}%")
                    ->orWhere('numero_serie_defectuoso', 'like', "%{$termino}%")
                    ->orWhere('sku', 'like', "%{$termino}%")
                    ->orWhere('codigo_ord_origen', 'like', "%{$termino}%")
                    ->orWhere('codigo_rep_origen', 'like', "%{$termino}%");
            });
        }

        if ($request->filled('estado')) {
            $query->where('estado', $request->input('estado'));
        }

        if ($request->filled('origen')) {
            $query->where('origen', $request->input('origen'));
        }

        $expedientes = $query->get();

        // Órdenes REP escaladas por Taller sin RMA abierto aún
        $repEscaladas = Reparacion::with('cliente')
            ->where('estado_tecnico', 'Derivada a RMA')
            ->whereDoesntHave('garantiasRma')
            ->orderByDesc('fecha_ingreso')
            ->get();

        $kpiCuarentena = GarantiaRma::where('estado', 'En Cuarentena')->count();
        $kpiProveedor = GarantiaRma::where('estado', 'En Gestión con Proveedor')->count();
        $kpiResueltos = GarantiaRma::where('estado', 'Resuelto')->count();
        $kpiCerrados = GarantiaRma::where('estado', 'Cerrado')->count();

        $proveedores = Proveedor::where('estado', 'Activo')->orderBy('razon_social')->get();
        $productos = Producto::where('estado', 'Activo')->orderBy('sku')->get();
        $clientes = Cliente::orderBy('nombre_razon_social')->get();

        return view('admin.rma.index', compact(
            'expedientes',
            'repEscaladas',
            'kpiCuarentena',
            'kpiProveedor',
            'kpiResueltos',
            'kpiCerrados',
            'proveedores',
            'productos',
            'clientes'
        ));
    }

    public function trazabilidad(Request $request): JsonResponse
    {
        $resultados = $this->rmaService->buscarTrazabilidad((string) $request->query('q', ''));

        return response()->json(['resultados' => $resultados]);
    }

    public function store(Request $request): RedirectResponse
    {
        $datos = $request->validate([
            'origen' => ['required', Rule::in(['Devolución de Cliente', 'Stock Propio'])],
            'codigo_ord_origen' => ['nullable', 'exists:orden_maestra,codigo_ord'],
            'codigo_rep_origen' => ['nullable', 'exists:reparacion,codigo_rep'],
            'id_cliente' => ['nullable', 'exists:cliente,id_cliente'],
            'sku' => ['required', 'exists:producto,sku'],
            'numero_serie_defectuoso' => ['required', 'string', 'max:100'],
            'id_proveedor' => ['required', 'exists:proveedor,id_proveedor'],
            'descripcion_falla' => ['required', 'string', 'min:5', 'max:2000'],
            'evaluacion_tecnica' => ['nullable', 'string', 'max:2000'],
        ]);

        if ($datos['origen'] === 'Devolución de Cliente' && empty($datos['id_cliente'])) {
            return back()->withInput()->with('error', 'Debes seleccionar el cliente titular cuando el origen es Devolución de Cliente.');
        }

        try {
            $rma = $this->rmaService->crearRma(Auth::user(), $datos);
        } catch (DomainException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()
            ->route('admin.rma.show', $rma->codigo_rma)
            ->with('success', "Expediente {$rma->codigo_rma} abierto y unidad aislada en cuarentena (RN-02).");
    }

    public function show(GarantiaRma $rma): View
    {
        $rma->load([
            'cliente',
            'producto',
            'proveedor',
            'administrador',
            'ordenOrigen',
            'reparacionOrigen',
            'entregasActas.asesor',
            'cobrosPagos',
        ]);

        $autorizaciones = AutorizacionExcepcional::where('documento_origen', $rma->codigo_rma)
            ->orderByDesc('fecha_solicitud')
            ->get();

        $seriesSanasDisponibles = UnidadSerializada::where('sku', $rma->sku)
            ->where('estado', 'Disponible')
            ->orderBy('numero_serie')
            ->get();

        return view('admin.rma.show', compact('rma', 'autorizaciones', 'seriesSanasDisponibles'));
    }

    public function enviarProveedor(Request $request, GarantiaRma $rma): RedirectResponse
    {
        $datos = $request->validate([
            'referencia_reclamo' => ['required', 'string', 'max:100'],
        ]);

        try {
            $this->rmaService->registrarEnvioProveedor(Auth::user(), $rma, $datos['referencia_reclamo']);
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()
            ->route('admin.rma.show', $rma->codigo_rma)
            ->with('success', 'Despacho al proveedor registrado («En Gestión con Proveedor»).');
    }

    public function dictamen(Request $request, GarantiaRma $rma): RedirectResponse
    {
        $datos = $request->validate([
            'dictamen_proveedor' => ['required', Rule::in(['Aceptado', 'Rechazado'])],
            'tipo_resolucion' => ['required', Rule::in([
                'Reemplazo',
                'Reparación',
                'Nota de Crédito',
                'Devolución sin solución favorable',
            ])],
            'numero_serie_reemplazo' => ['nullable', 'string', 'max:100'],
            'evaluacion_tecnica' => ['nullable', 'string', 'max:2000'],
            'condicion_apta' => ['nullable', 'boolean'],
            'generar_aut_reembolso' => ['nullable', 'boolean'],
        ]);

        try {
            $this->rmaService->registrarDictamenProveedor(Auth::user(), $rma, $datos);
        } catch (DomainException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()
            ->route('admin.rma.show', $rma->codigo_rma)
            ->with('success', 'Dictamen y resolución de proveedor actualizados.');
    }

    public function solicitarAut(Request $request, GarantiaRma $rma): RedirectResponse
    {
        $datos = $request->validate([
            'tipo_operacion' => ['required', Rule::in(['Reemplazo RMA', 'Reembolso'])],
            'justificacion_solicitud' => ['required', 'string', 'min:10', 'max:1000'],
        ]);

        try {
            $aut = $this->rmaService->solicitarAutDesdeRma(
                Auth::user(),
                $rma,
                $datos['tipo_operacion'],
                $datos['justificacion_solicitud']
            );
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()
            ->route('admin.rma.show', $rma->codigo_rma)
            ->with('success', "Solicitud {$aut->codigo_aut} ({$aut->tipo_operacion}) creada en Autorizaciones (CU-21).");
    }

    public function ejecutarReemplazoAut(
        Request $request,
        GarantiaRma $rma,
        AutorizacionExcepcional $autorizacion
    ): RedirectResponse {
        $datos = $request->validate([
            'numero_serie_reemplazo' => ['required', 'string', 'max:100'],
        ]);

        try {
            $this->rmaService->ejecutarReemplazoConStockPropio(
                Auth::user(),
                $rma,
                $autorizacion,
                $datos['numero_serie_reemplazo']
            );
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()
            ->route('admin.rma.show', $rma->codigo_rma)
            ->with('success', 'Reemplazo desde stock propio ejecutado sin CU-08. Habilitado para entrega en CU-19.');
    }

    public function cerrar(GarantiaRma $rma): RedirectResponse
    {
        try {
            $this->rmaService->cerrarExpediente($rma);
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()
            ->route('admin.rma.show', $rma->codigo_rma)
            ->with('success', "Expediente {$rma->codigo_rma} cerrado definitivamente.");
    }
}
