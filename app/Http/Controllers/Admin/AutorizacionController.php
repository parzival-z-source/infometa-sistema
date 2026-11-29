<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AutorizacionExcepcional;
use App\Models\CobroPago;
use App\Models\GarantiaRma;
use App\Models\OrdenMaestra;
use App\Models\Reparacion;
use App\Services\AutorizacionService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AutorizacionController extends Controller
{
    public function __construct(
        private readonly AutorizacionService $autorizacionService
    ) {}

    public function index(Request $request): View
    {
        $termino = trim((string) $request->input('q', $request->input('buscar', '')));
        $tipoFiltro = trim((string) $request->input('tipo', $request->input('tipo_operacion', '')));
        $estadoFiltro = trim((string) $request->input('estado', ''));

        $query = AutorizacionExcepcional::with([
            'solicitante.rol',
            'administradorResolutor.rol',
            'producto',
            'cobrosPagos',
        ])
            ->orderByRaw("CASE WHEN estado = 'Pendiente' THEN 0 ELSE 1 END")
            ->orderByDesc('fecha_solicitud')
            ->orderByDesc('codigo_aut');

        if ($termino !== '') {
            $query->where(function ($q) use ($termino) {
                $q->where('codigo_aut', 'like', "%{$termino}%")
                    ->orWhere('documento_origen', 'like', "%{$termino}%")
                    ->orWhere('sku', 'like', "%{$termino}%")
                    ->orWhere('justificacion_solicitud', 'like', "%{$termino}%")
                    ->orWhereHas('solicitante', fn ($sq) => $sq->where('nombre_completo', 'like', "%{$termino}%"));
            });
        }

        if ($tipoFiltro !== '' && $tipoFiltro !== 'Todos') {
            $query->where('tipo_operacion', $tipoFiltro);
        }

        if ($estadoFiltro !== '' && $estadoFiltro !== 'Todos') {
            $estadoBd = $estadoFiltro === 'Aprobada' ? 'Aprobada Pendiente' : $estadoFiltro;
            $query->where('estado', $estadoBd);
        }

        $autorizaciones = $query->paginate(8)->withQueryString();

        // 4 KPIs reales
        $pendientes = AutorizacionExcepcional::where('estado', 'Pendiente')->count();
        $aprobadasPorEjecutar = AutorizacionExcepcional::where('estado', 'Aprobada Pendiente')->count();
        $ejecutadasMes = AutorizacionExcepcional::where('estado', 'Ejecutada')
            ->where(function ($q) {
                $q->where(function ($q1) {
                    $q1->whereYear('fecha_resolucion', now()->year)
                        ->whereMonth('fecha_resolucion', now()->month);
                })->orWhere(function ($q2) {
                    $q2->whereNull('fecha_resolucion')
                        ->whereYear('updated_at', now()->year)
                        ->whereMonth('updated_at', now()->month);
                });
            })
            ->count();
        $rechazadas = AutorizacionExcepcional::where('estado', 'Rechazada')->count();

        $solicitudesMes = AutorizacionExcepcional::whereYear('fecha_solicitud', now()->year)
            ->whereMonth('fecha_solicitud', now()->month)
            ->count();

        // Solicitud activa para el panel derecho (?aut=AUT-XXXXXX o la primera de la página)
        $autQuery = strtoupper(trim((string) $request->query('aut', '')));
        $autActiva = null;
        if ($autQuery !== '') {
            $autActiva = AutorizacionExcepcional::with([
                'solicitante.rol',
                'administradorResolutor.rol',
                'producto',
                'cobrosPagos',
            ])->find($autQuery);
        }
        if ($autActiva === null) {
            $autActiva = $autorizaciones->first();
        }

        $contextoDetalle = $autActiva ? $this->construirContextoDetalle($autActiva) : null;

        // Alias de compatibilidad
        $kpiPendientes = $pendientes;
        $kpiAprobadasPend = $aprobadasPorEjecutar;
        $kpiEjecutadas = $ejecutadasMes;

        $mesesNombre = [
            1 => 'enero', 2 => 'febrero', 3 => 'marzo', 4 => 'abril',
            5 => 'mayo', 6 => 'junio', 7 => 'julio', 8 => 'agosto',
            9 => 'septiembre', 10 => 'octubre', 11 => 'noviembre', 12 => 'diciembre',
        ];
        $mesActualNombre = ($mesesNombre[(int) now()->format('n')] ?? '') . ' ' . now()->format('Y');

        return view('admin.autorizaciones.index', compact(
            'autorizaciones',
            'autActiva',
            'contextoDetalle',
            'pendientes',
            'aprobadasPorEjecutar',
            'ejecutadasMes',
            'rechazadas',
            'solicitudesMes',
            'kpiPendientes',
            'kpiAprobadasPend',
            'kpiEjecutadas',
            'mesActualNombre',
            'termino',
            'tipoFiltro',
            'estadoFiltro'
        ));
    }

    public function resolver(Request $request, AutorizacionExcepcional $autorizacion): RedirectResponse
    {
        $datos = $request->validate([
            'accion' => ['required', Rule::in(['aprobar', 'rechazar'])],
            'justificacion_decision' => ['required', 'string', 'min:5', 'max:1000'],
        ], [
            'justificacion_decision.required' => 'La justificación administrativa de la decisión es obligatoria.',
            'justificacion_decision.min' => 'La justificación debe tener al menos 5 caracteres.',
        ]);

        try {
            $resuelta = $this->autorizacionService->resolver(
                Auth::user(),
                $autorizacion,
                $datos['accion'],
                $datos['justificacion_decision']
            );
        } catch (DomainException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        $estadoVisible = $resuelta->estado === 'Aprobada Pendiente' ? 'Aprobada · Por ejecutar' : $resuelta->estado;

        return redirect()
            ->route('admin.autorizaciones', ['aut' => $resuelta->codigo_aut])
            ->with(
                'success',
                "Autorización {$resuelta->codigo_aut} resuelta con estado «{$estadoVisible}»."
            );
    }

    /**
     * @return array{subtitulo_tipo: string, cliente_equipo: string, sn_sustituto: ?string, reembolso: ?array{importe_bs: float, metodo_original: string, saldo_texto: string}, alcance: string}
     */
    private function construirContextoDetalle(AutorizacionExcepcional $aut): array
    {
        $doc = strtoupper(trim((string) $aut->documento_origen));
        $clienteEquipo = 'Control interno · Almacén InfoMeta';
        $reembolsoInfo = null;
        $snSustituto = null;

        if (preg_match('/\[S\/N sustituto:\s*([^\]]+)\]/i', (string) $aut->justificacion_solicitud, $m)) {
            $snSustituto = trim($m[1]);
        }

        if (str_starts_with($doc, 'ORD-')) {
            $ord = OrdenMaestra::with(['cliente', 'cobrosPagos'])->find($doc);
            if ($ord) {
                $clienteEquipo = ($ord->cliente?->nombre_razon_social ?? 'Cliente') . ' · ' . $ord->tipo_orden;
                if ($aut->tipo_operacion === 'Reembolso') {
                    $reembolsoInfo = $this->resumirCobrosParaReembolso($ord->cobrosPagos, (float) $ord->saldo_pendiente_usd);
                }
            }
        } elseif (str_starts_with($doc, 'REP-')) {
            $rep = Reparacion::with(['cliente', 'cobrosPagos'])->find($doc);
            if ($rep) {
                $clienteEquipo = ($rep->cliente?->nombre_razon_social ?? 'Cliente') . ' · ' . ($rep->equipo_descripcion ?: 'Servicio Técnico');
                if ($aut->tipo_operacion === 'Reembolso') {
                    $reembolsoInfo = $this->resumirCobrosParaReembolso($rep->cobrosPagos, 0.0);
                }
            }
        } elseif (str_starts_with($doc, 'RMA-')) {
            $rma = GarantiaRma::with(['cliente', 'producto', 'ordenOrigen.cobrosPagos', 'cobrosPagos'])->find($doc);
            if ($rma) {
                $clienteEquipo = ($rma->cliente?->nombre_razon_social ?? 'Stock Propio InfoMeta') . ' · ' . ($rma->producto?->nombre ?? $rma->sku);
                if (! $snSustituto && $rma->numero_serie_reemplazo) {
                    $snSustituto = $rma->numero_serie_reemplazo;
                }
                if ($aut->tipo_operacion === 'Reembolso') {
                    $cobrosBase = $rma->ordenOrigen?->cobrosPagos ?? $rma->cobrosPagos;
                    $reembolsoInfo = $this->resumirCobrosParaReembolso($cobrosBase, 0.0);
                }
            }
        } elseif ($aut->producto) {
            $clienteEquipo = $aut->producto->nombre . ' (' . $aut->producto->sku . ')';
        }

        if ($aut->tipo_operacion === 'Reembolso' && $reembolsoInfo === null) {
            $reembolsoInfo = [
                'importe_bs' => 0.0,
                'metodo_original' => 'Verificación en Caja',
                'saldo_texto' => 'Pendiente de confirmación de monto en Caja',
            ];
        }

        $subtituloTipo = match ($aut->tipo_operacion) {
            'Consumo interno' => 'Repuesto o insumo para servicio técnico sin cargo',
            'Ajuste de inventario' => 'Corrección excepcional de existencias físicas',
            'Reembolso' => 'Devolución económica autorizada para ejecución en Caja',
            'Reemplazo RMA' => 'Sustitución de garantía con unidad de stock propio',
            default => $aut->tipo_operacion,
        };

        $alcance = match ($aut->tipo_operacion) {
            'Consumo interno' => 'La aprobación habilita el consumo interno una sola vez. No genera venta, cobro en Caja ni salida comercial (SAL).',
            'Ajuste de inventario' => 'La aprobación ejecuta la corrección de existencias una sola vez en inventario y deja traza inalterable en bitácora sin generar compra (ING) ni venta (SAL).',
            'Reembolso' => 'La aprobación cambia la solicitud a «Aprobada · Por ejecutar» para que Caja confirme la devolución económica una sola vez con respaldo auditable.',
            'Reemplazo RMA' => 'La aprobación habilita el retiro físico de 1 unidad sustituta del stock propio sin generar nueva venta ni cobro en Caja, dejando listo el expediente RMA para entrega al cliente.',
            default => 'Esta autorización es de uso único e intransferible y quedará registrada en la bitácora de auditoría.',
        };

        return [
            'subtitulo_tipo' => $subtituloTipo,
            'cliente_equipo' => $clienteEquipo,
            'sn_sustituto' => $snSustituto,
            'reembolso' => $reembolsoInfo,
            'alcance' => $alcance,
        ];
    }

    /**
     * @param  \Illuminate\Support\Collection<int, CobroPago>  $cobros
     * @return array{importe_bs: float, metodo_original: string, saldo_texto: string}
     */
    private function resumirCobrosParaReembolso($cobros, float $saldoPendienteUsd): array
    {
        $pagosValidos = $cobros->where('tipo_operacion', '!=', 'Reembolso');
        $totalPagadoBs = (float) $pagosValidos->sum('total_consolidado_bs');

        $metodos = [];
        if ((float) $pagosValidos->sum('monto_bs_efectivo') > 0) {
            $metodos[] = 'Efectivo Bs.';
        }
        if ((float) $pagosValidos->sum('monto_usd_fisico') > 0) {
            $metodos[] = 'Efectivo $us';
        }
        if ((float) $pagosValidos->sum('monto_qr_bs') > 0) {
            $metodos[] = 'QR Bs.';
        }
        if ((float) $pagosValidos->sum('monto_transferencia_bs') > 0) {
            $metodos[] = 'Transferencia Bs.';
        }

        return [
            'importe_bs' => round($totalPagadoBs, 2),
            'metodo_original' => count($metodos) > 0 ? implode(' + ', $metodos) : 'Sin cobros previos',
            'saldo_texto' => $saldoPendienteUsd > 0
                ? 'Saldo pendiente de orden: $us ' . number_format($saldoPendienteUsd, 2, ',', '.')
                : 'Orden liquidada sin saldo pendiente',
        ];
    }
}
