<?php

namespace App\Http\Controllers\Caja;

use App\Http\Controllers\Controller;
use App\Models\AutorizacionExcepcional;
use App\Models\CobroPago;
use App\Models\GarantiaRma;
use App\Models\OrdenMaestra;
use App\Models\Reparacion;
use App\Services\CajaService;
use App\Services\PreventaService;
use App\Services\TasaCambioService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CobroCajaController extends Controller
{
    public function __construct(
        private readonly CajaService $cajaService,
        private readonly PreventaService $preventaService,
        private readonly TasaCambioService $tasaCambioService
    ) {}

    public function index(Request $request): View
    {
        $cajero = Auth::user();
        $this->preventaService->liberarReservasVencidas($cajero);

        $tab = $request->input('tab') === 'historial' ? 'historial' : 'pendientes';
        $turnoAbierto = $this->cajaService->obtenerTurnoAbierto($cajero);
        $tasaHoy = $this->tasaCambioService->obtenerTasaHoy();
        $tasaVigente = $tasaHoy ?? $this->tasaCambioService->obtenerTasaVigente();
        $tasaUsd = $tasaVigente ? (float) $tasaVigente->tasa_usd : 0.0;

        // Lista unificada de pendientes de cobro (ORD + REP)
        $ordenesParaCobro = collect();

        $ordenesPendientes = OrdenMaestra::with(['cliente', 'asesor'])
            ->whereIn('estado_financiero', ['Pendiente de Cobro', 'Anticipo Recibido'])
            ->where('saldo_pendiente_usd', '>', 0)
            ->orderByDesc('fecha_hora')
            ->get();

        foreach ($ordenesPendientes as $ord) {
            $ordenesParaCobro->push([
                'ts' => $ord->fecha_hora?->timestamp ?? 0,
                'codigo' => $ord->codigo_ord,
                'tipo_ruta' => 'ord',
                'url_pos' => route('caja.cobros.pos-orden', $ord->codigo_ord),
                'cliente_nombre' => $ord->cliente?->nombre_razon_social ?? '—',
                'cliente_doc_tipo' => $ord->cliente?->tipo_documento ?: 'CI',
                'cliente_doc_num' => $ord->cliente?->ci_nit ?? '—',
                'tipo_trabajo' => $ord->tipo_orden === 'Ensamblaje' ? 'Ensamblaje PC' : 'Venta Directa',
                'estado_tecnico' => $ord->estado_tecnico,
                'monto_total_bs' => round((float) $ord->total_usd * $tasaUsd, 2),
                'saldo_pendiente_bs' => round((float) $ord->saldo_pendiente_usd * $tasaUsd, 2),
                'estado_financiero' => $ord->estado_financiero,
            ]);
        }

        $reparacionesPendientes = Reparacion::with(['cliente', 'presupuestos'])
            ->whereIn('estado_financiero', ['Pendiente de Cobro', 'Anticipo Recibido'])
            ->whereIn('estado_tecnico', ['Lista para Entrega', 'Preparada para Devolución'])
            ->orderByDesc('fecha_ingreso')
            ->get();

        foreach ($reparacionesPendientes as $rep) {
            $resumenFin = $this->cajaService->obtenerResumenFinancieroRep($rep);
            if (($resumenFin['saldo_bs'] ?? 0) <= 0) {
                continue;
            }

            $ordenesParaCobro->push([
                'ts' => $rep->fecha_ingreso?->timestamp ?? 0,
                'codigo' => $rep->codigo_rep,
                'tipo_ruta' => 'rep',
                'url_pos' => route('caja.cobros.pos-rep', $rep->codigo_rep),
                'cliente_nombre' => $rep->cliente?->nombre_razon_social ?? '—',
                'cliente_doc_tipo' => $rep->cliente?->tipo_documento ?: 'CI',
                'cliente_doc_num' => $rep->cliente?->ci_nit ?? '—',
                'tipo_trabajo' => 'Servicio Técnico',
                'estado_tecnico' => $rep->estado_tecnico,
                'monto_total_bs' => round((float) $resumenFin['total_bs'], 2),
                'saldo_pendiente_bs' => round((float) $resumenFin['saldo_bs'], 2),
                'estado_financiero' => $rep->estado_financiero,
            ]);
        }

        $ordenesParaCobro = $ordenesParaCobro->sortByDesc('ts')->values();

        // Reembolsos autorizados pendientes de ejecución
        $reembolsosAutorizados = AutorizacionExcepcional::with(['solicitante', 'administradorResolutor'])
            ->where('tipo_operacion', 'Reembolso')
            ->where('estado', 'Aprobada Pendiente')
            ->orderByDesc('fecha_resolucion')
            ->get();

        // Historial de cobros del turno abierto actual
        $cobrosRaw = $turnoAbierto
            ? CobroPago::with([
                'cajaSesion.cajero',
                'salidasComerciales',
                'ordenMaestra.cliente',
                'ordenMaestra.cotizacion',
                'ordenMaestra.detalles.producto',
                'reparacion.cliente',
                'reparacion.presupuestos' => fn ($q) => $q->where('estado', 'Aprobado')->with('detallesRepuestos.producto'),
                'autorizacionExcepcional',
            ])
                ->where('id_sesion', $turnoAbierto->id_sesion)
                ->orderByDesc('id_cobro')
                ->get()
            : collect();

        // Consultar todas las AUT de reembolso vinculadas a las órdenes/reparaciones visibles + aprobadas pendientes
        $docsRelacionados = collect();
        foreach ($cobrosRaw as $cr) {
            if ($cr->codigo_ord) {
                $docsRelacionados->push(strtoupper($cr->codigo_ord));
            }
            if ($cr->codigo_rep) {
                $docsRelacionados->push(strtoupper($cr->codigo_rep));
            }
        }
        foreach ($reembolsosAutorizados as $ra) {
            $docsRelacionados->push(strtoupper(trim((string) $ra->documento_origen)));
        }
        $docsUnicos = $docsRelacionados->filter()->unique()->values()->all();

        $autsPorDocumento = ! empty($docsUnicos)
            ? AutorizacionExcepcional::with(['solicitante', 'administradorResolutor'])
                ->where('tipo_operacion', 'Reembolso')
                ->whereIn('documento_origen', $docsUnicos)
                ->orderByDesc('fecha_solicitud')
                ->get()
                ->groupBy(fn (AutorizacionExcepcional $a) => strtoupper(trim((string) $a->documento_origen)))
                ->map(fn ($grupo) => $grupo->first())
            : collect();

        $codigosAutEjecutadas = $autsPorDocumento
            ->filter(fn (AutorizacionExcepcional $a) => $a->estado === 'Ejecutada')
            ->pluck('codigo_aut')
            ->values()
            ->all();

        $egresosPorAut = ! empty($codigosAutEjecutadas)
            ? CobroPago::with('cajaSesion.cajero')
                ->where('tipo_operacion', 'Reembolso')
                ->whereIn('codigo_aut', $codigosAutEjecutadas)
                ->orderByDesc('id_cobro')
                ->get()
                ->keyBy('codigo_aut')
            : collect();

        // Calcular total cobrado por documento (ORD/REP) para prellenar el importe exacto a devolver en el modal de ejecución
        $ordsDocs = array_values(array_filter($docsUnicos, fn (string $d) => str_starts_with($d, 'ORD-')));
        $repsDocs = array_values(array_filter($docsUnicos, fn (string $d) => str_starts_with($d, 'REP-')));
        $rmasDocs = array_values(array_filter($docsUnicos, fn (string $d) => str_starts_with($d, 'RMA-')));

        $cobradoPorDoc = [];
        if (! empty($ordsDocs)) {
            $sumasOrd = CobroPago::whereIn('codigo_ord', $ordsDocs)
                ->where('tipo_operacion', '!=', 'Reembolso')
                ->selectRaw('codigo_ord, SUM(total_consolidado_bs) as total_bs')
                ->groupBy('codigo_ord')
                ->pluck('total_bs', 'codigo_ord');
            foreach ($sumasOrd as $k => $v) {
                $cobradoPorDoc[strtoupper((string) $k)] = round((float) $v, 2);
            }
        }
        if (! empty($repsDocs)) {
            $sumasRep = CobroPago::whereIn('codigo_rep', $repsDocs)
                ->where('tipo_operacion', '!=', 'Reembolso')
                ->selectRaw('codigo_rep, SUM(total_consolidado_bs) as total_bs')
                ->groupBy('codigo_rep')
                ->pluck('total_bs', 'codigo_rep');
            foreach ($sumasRep as $k => $v) {
                $cobradoPorDoc[strtoupper((string) $k)] = round((float) $v, 2);
            }
        }

        $clientesPorDoc = [];
        if (! empty($ordsDocs)) {
            foreach (OrdenMaestra::with('cliente')->whereIn('codigo_ord', $ordsDocs)->get() as $om) {
                $clientesPorDoc[strtoupper($om->codigo_ord)] = $om->cliente?->nombre_razon_social ?? 'Cliente en caja';
            }
        }
        if (! empty($repsDocs)) {
            foreach (Reparacion::with('cliente')->whereIn('codigo_rep', $repsDocs)->get() as $rp) {
                $clientesPorDoc[strtoupper($rp->codigo_rep)] = $rp->cliente?->nombre_razon_social ?? 'Cliente en caja';
            }
        }
        if (! empty($rmasDocs)) {
            foreach (GarantiaRma::with(['cliente', 'ordenOrigen'])->whereIn('codigo_rma', $rmasDocs)->get() as $rm) {
                $docRma = strtoupper($rm->codigo_rma);
                $clientesPorDoc[$docRma] = $rm->cliente?->nombre_razon_social ?? 'Cliente en caja';
                if ($rm->codigo_ord_origen) {
                    $cobradoRma = (float) CobroPago::where('codigo_ord', $rm->codigo_ord_origen)
                        ->where('tipo_operacion', '!=', 'Reembolso')
                        ->sum('total_consolidado_bs');
                    if ($cobradoRma > 0) {
                        $cobradoPorDoc[$docRma] = round($cobradoRma, 2);
                    }
                }
            }
        }

        $reembolsosAprobadosPayloads = $reembolsosAutorizados->map(function (AutorizacionExcepcional $aut) use ($clientesPorDoc, $cobradoPorDoc) {
            $docKey = strtoupper(trim((string) $aut->documento_origen));

            return $this->construirPayloadAutReembolso(
                $aut,
                null,
                $clientesPorDoc[$docKey] ?? 'Cliente en caja',
                $cobradoPorDoc[$docKey] ?? 0.0
            );
        })->values();

        $cobrosTurno = $cobrosRaw->map(function (CobroPago $c) use ($tasaUsd, $autsPorDocumento, $egresosPorAut, $clientesPorDoc, $cobradoPorDoc) {
            $cliente = $c->ordenMaestra?->cliente ?? $c->reparacion?->cliente;
            $codigoOrden = $c->codigo_ord ?? $c->codigo_rep ?? $c->codigo_rma ?? $c->codigo_aut ?? ('#' . $c->id_cobro);
            $codigoSal = $c->salidasComerciales->first()?->codigo_sal;

            if ($c->tipo_operacion === 'Reembolso') {
                $metodoPago = $this->formatearMetodoCobro($c);
                $estadoFin = 'Reembolso';
            } else {
                $metodoPago = $this->formatearMetodoCobro($c);

                $estadoFin = $c->ordenMaestra?->estado_financiero
                    ?? $c->reparacion?->estado_financiero
                    ?? ($c->tipo_operacion === 'Anticipo' ? 'Anticipo Recibido' : 'Pagada');
            }

            $estadoTecnico = $c->ordenMaestra?->estado_tecnico
                ?? $c->reparacion?->estado_tecnico
                ?? 'No aplica';
            $estadoEntrega = $c->ordenMaestra?->estado_entrega
                ?? $c->reparacion?->estado_entrega
                ?? 'Pendiente';

            $docKey = strtoupper(trim((string) $codigoOrden));
            $autRel = ($c->tipo_operacion !== 'Reembolso' && ($c->codigo_ord !== null || $c->codigo_rep !== null))
                ? $autsPorDocumento->get($docKey)
                : null;
            $egresoRel = $autRel ? $egresosPorAut->get($autRel->codigo_aut) : null;
            $autPayload = $autRel
                ? $this->construirPayloadAutReembolso(
                    $autRel,
                    $egresoRel,
                    $cliente?->nombre_razon_social ?? ($clientesPorDoc[$docKey] ?? 'Cliente en caja'),
                    $cobradoPorDoc[$docKey] ?? (float) $c->total_consolidado_bs
                )
                : null;

            return [
                'id_cobro' => $c->id_cobro,
                'codigo_orden' => $codigoOrden,
                'codigo_sal' => $codigoSal,
                'hora' => $c->fecha_hora?->format('H:i') ?? '—',
                'cliente_nombre' => $cliente?->nombre_razon_social ?? 'Cliente en caja',
                'cliente_doc_tipo' => $cliente?->tipo_documento ?: 'CI',
                'cliente_doc_num' => $cliente?->ci_nit ?? '—',
                'metodo_pago' => $metodoPago,
                'monto_bs' => (float) $c->total_consolidado_bs,
                'monto_cobrado_total_bs' => $cobradoPorDoc[$docKey] ?? (float) $c->total_consolidado_bs,
                'es_reembolso' => $c->tipo_operacion === 'Reembolso',
                'estado_financiero' => $estadoFin,
                'estado_tecnico' => $estadoTecnico,
                'estado_entrega' => $estadoEntrega,
                'puede_solicitar_reembolso' => $c->tipo_operacion !== 'Reembolso' && ($c->codigo_ord !== null || $c->codigo_rep !== null),
                'aut_reembolso' => $autPayload,
                'ticket_payload' => $this->buildTicketPayload($c, $tasaUsd),
            ];
        })->values();

        $countPendientes = $ordenesParaCobro->count();
        $countHistorial = $cobrosTurno->count();

        return view('caja.cobros.index', compact(
            'tab',
            'turnoAbierto',
            'tasaHoy',
            'tasaVigente',
            'tasaUsd',
            'ordenesParaCobro',
            'cobrosTurno',
            'reembolsosAutorizados',
            'reembolsosAprobadosPayloads',
            'countPendientes',
            'countHistorial'
        ));
    }

    public function posOrden(OrdenMaestra $orden): View|RedirectResponse
    {
        $this->preventaService->liberarReservasVencidas(Auth::user());
        $orden->refresh();

        $orden->load(['cliente', 'asesor', 'cotizacion', 'detalles.producto.categoria', 'cobrosPagos' => fn ($q) => $q->orderBy('id_cobro')]);

        $tasaHoy = $this->tasaCambioService->obtenerTasaHoy();
        $tasaVigente = $tasaHoy ?? $this->tasaCambioService->obtenerTasaVigente();
        $tasaUsd = $tasaVigente ? (float) $tasaVigente->tasa_usd : 0.0;

        $totalUsd = (float) $orden->total_usd;
        $saldoUsd = (float) $orden->saldo_pendiente_usd;
        $abonadoUsd = max(0.0, round($totalUsd - $saldoUsd, 2));
        $saldoBs = round($saldoUsd * $tasaUsd, 2);

        $solicitudReembolsoActiva = AutorizacionExcepcional::where('tipo_operacion', 'Reembolso')
            ->where('documento_origen', $orden->codigo_ord)
            ->whereIn('estado', ['Pendiente', 'Aprobada Pendiente', 'Ejecutada', 'Rechazada'])
            ->orderByDesc('fecha_solicitud')
            ->first();

        return view('caja.cobros.pos-orden', compact(
            'orden',
            'tasaHoy',
            'tasaUsd',
            'totalUsd',
            'saldoUsd',
            'abonadoUsd',
            'saldoBs',
            'solicitudReembolsoActiva'
        ));
    }

    public function cobrarOrden(Request $request, OrdenMaestra $orden): RedirectResponse
    {
        $datos = $request->validate([
            'tipo_operacion' => ['required', Rule::in(['Pago Total', 'Anticipo', 'Cobro de Saldo'])],
            'monto_bs_efectivo' => ['nullable', 'numeric', 'min:0'],
            'monto_usd_fisico' => ['nullable', 'numeric', 'min:0'],
            'monto_qr_bs' => ['nullable', 'numeric', 'min:0'],
            'monto_transferencia_bs' => ['nullable', 'numeric', 'min:0'],
            'referencia_electronica' => ['nullable', 'string', 'max:100'],
        ]);

        try {
            $cobro = $this->cajaService->procesarCobroOrden(Auth::user(), $orden, $datos);
        } catch (DomainException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        $orden->refresh();
        $orden->load('detalles.producto');
        $salida = $cobro->salidasComerciales->first();
        $tasaUsada = (float) ($cobro->tasa_usd_aplicada ?: ($this->tasaCambioService->obtenerTasaVigente()?->tasa_usd ?? 0));
        $saldoPendBs = round((float) $orden->saldo_pendiente_usd * $tasaUsada, 2);
        $unidadesDescontadas = $salida ? (int) $orden->detalles->sum('cantidad') : 0;
        $tieneSerializados = $orden->detalles->contains(fn ($d) => (bool) $d->producto?->requiere_serie);

        return redirect()
            ->route('caja.cobros')
            ->with('pago_registrado', [
                'id_cobro' => $cobro->id_cobro,
                'documento' => $orden->codigo_ord,
                'importe_bs' => number_format((float) $cobro->total_consolidado_bs, 2, ',', '.'),
                'estado_financiero' => $orden->estado_financiero,
                'saldo_pendiente_bs' => number_format($saldoPendBs, 2, ',', '.'),
                'codigo_sal' => $salida?->codigo_sal,
                'unidades_descontadas' => $unidadesDescontadas,
                'tiene_serializados' => $tieneSerializados,
            ]);
    }

    public function posReparacion(Reparacion $reparacion): View
    {
        $reparacion->load([
            'cliente',
            'asesor',
            'tecnico',
            'presupuestos.detallesRepuestos.producto.categoria',
            'cobrosPagos' => fn ($q) => $q->orderBy('id_cobro'),
        ]);
        $resumenFin = $this->cajaService->obtenerResumenFinancieroRep($reparacion);
        $tasaHoy = $this->tasaCambioService->obtenerTasaHoy();
        $tasaVigente = $tasaHoy ?? $this->tasaCambioService->obtenerTasaVigente();
        $tasaUsd = $tasaVigente ? (float) $tasaVigente->tasa_usd : 0.0;

        $solicitudReembolsoActiva = AutorizacionExcepcional::where('tipo_operacion', 'Reembolso')
            ->where('documento_origen', $reparacion->codigo_rep)
            ->whereIn('estado', ['Pendiente', 'Aprobada Pendiente', 'Ejecutada', 'Rechazada'])
            ->orderByDesc('fecha_solicitud')
            ->first();

        return view('caja.cobros.pos-reparacion', compact(
            'reparacion',
            'resumenFin',
            'tasaHoy',
            'tasaUsd',
            'solicitudReembolsoActiva'
        ));
    }

    public function cobrarReparacion(Request $request, Reparacion $reparacion): RedirectResponse
    {
        $datos = $request->validate([
            'tipo_operacion' => ['required', Rule::in(['Pago Total', 'Anticipo', 'Cobro de Saldo'])],
            'monto_bs_efectivo' => ['nullable', 'numeric', 'min:0'],
            'monto_usd_fisico' => ['nullable', 'numeric', 'min:0'],
            'monto_qr_bs' => ['nullable', 'numeric', 'min:0'],
            'monto_transferencia_bs' => ['nullable', 'numeric', 'min:0'],
            'referencia_electronica' => ['nullable', 'string', 'max:100'],
        ]);

        try {
            $cobro = $this->cajaService->procesarCobroReparacion(Auth::user(), $reparacion, $datos);
        } catch (DomainException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        $reparacion->refresh();
        $reparacion->load('presupuestos.detallesRepuestos.producto');
        $resumenFin = $this->cajaService->obtenerResumenFinancieroRep($reparacion);
        $salida = $cobro->salidasComerciales->first();
        $presAprob = $reparacion->presupuestos->where('estado', 'Aprobado');
        $repuestosAprob = $presAprob->flatMap(fn ($p) => $p->detallesRepuestos);
        $unidadesDescontadas = $salida ? (int) $repuestosAprob->sum('cantidad') : 0;
        $tieneSerializados = $repuestosAprob->contains(fn ($d) => (bool) $d->producto?->requiere_serie);

        return redirect()
            ->route('caja.cobros')
            ->with('pago_registrado', [
                'id_cobro' => $cobro->id_cobro,
                'documento' => $reparacion->codigo_rep,
                'importe_bs' => number_format((float) $cobro->total_consolidado_bs, 2, ',', '.'),
                'estado_financiero' => $reparacion->estado_financiero,
                'saldo_pendiente_bs' => number_format((float) $resumenFin['saldo_bs'], 2, ',', '.'),
                'codigo_sal' => $salida?->codigo_sal,
                'unidades_descontadas' => $unidadesDescontadas,
                'tiene_serializados' => $tieneSerializados,
            ]);
    }

    public function anularOrden(Request $request, OrdenMaestra $orden): RedirectResponse
    {
        $datos = $request->validate([
            'motivo' => ['required', 'string', 'min:5', 'max:500'],
        ]);

        try {
            $this->cajaService->anularOrdenSinPagos(Auth::user(), $orden, $datos['motivo']);
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()
            ->route('caja.cobros')
            ->with('success', "Orden {$orden->codigo_ord} anulada y stock reservado liberado.");
    }

    public function solicitarReembolso(Request $request): RedirectResponse
    {
        $datos = $request->validate([
            'documento_origen' => ['required', 'string', 'max:20'],
            'justificacion_solicitud' => ['required', 'string', 'min:10', 'max:1000'],
        ]);

        try {
            $aut = $this->cajaService->solicitarReembolsoAut(
                Auth::user(),
                $datos['documento_origen'],
                $datos['justificacion_solicitud']
            );
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with(
            'success',
            "Solicitud de reembolso {$aut->codigo_aut} enviada al Administrador para autorización."
        );
    }

    public function ejecutarReembolso(Request $request, AutorizacionExcepcional $autorizacion): RedirectResponse
    {
        // El importe a devolver se ignora del formulario y se calcula exclusivamente desde los cobros originales en BD.
        $datos = $request->validate([
            'metodo_devolucion' => ['required', Rule::in(['Efectivo BOB', 'Efectivo USD', 'QR', 'Transferencia'])],
            'referencia_electronica' => ['nullable', 'string', 'max:100'],
        ], [
            'metodo_devolucion.required' => 'Selecciona el método de devolución de dinero.',
        ]);

        try {
            $cobro = $this->cajaService->ejecutarReembolsoAutorizado(Auth::user(), $autorizacion, [
                'metodo_devolucion' => $datos['metodo_devolucion'],
                'referencia_electronica' => $datos['referencia_electronica'] ?? null,
            ]);
        } catch (DomainException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()
            ->route('caja.comprobantes.show', $cobro->id_cobro)
            ->with('success', "Reembolso autorizado {$autorizacion->codigo_aut} ejecutado y registrado en el turno.");
    }

    public function comprobante(CobroPago $cobro): View
    {
        $cobro->load([
            'cajaSesion.cajero',
            'ordenMaestra.cliente',
            'ordenMaestra.cotizacion',
            'ordenMaestra.detalles.producto',
            'reparacion.cliente',
            'reparacion.presupuestos' => fn ($q) => $q->where('estado', 'Aprobado')->with('detallesRepuestos.producto'),
            'autorizacionExcepcional',
            'salidasComerciales',
        ]);

        $tasaVigente = $this->tasaCambioService->obtenerTasaVigente();
        $tasaFallback = $tasaVigente ? (float) $tasaVigente->tasa_usd : 0.0;
        $ticket = $this->buildTicketPayload($cobro, $tasaFallback);

        return view('caja.comprobantes.ticket', compact('cobro', 'ticket'));
    }

    /**
     * Construye el payload unificado para la Vista Previa de Ticket (80mm) y la vista imprimible.
     *
     * @return array<string, mixed>
     */
    private function buildTicketPayload(CobroPago $cobro, float $tasaFallback = 0.0): array
    {
        $orden = $cobro->ordenMaestra;
        $rep = $cobro->reparacion;
        $cliente = $orden?->cliente ?? $rep?->cliente;
        $salida = $cobro->salidasComerciales->first();
        $docCodigo = $cobro->codigo_ord ?? $cobro->codigo_rep ?? $cobro->codigo_rma ?? $cobro->codigo_aut ?? ('#' . $cobro->id_cobro);
        $docLabel = $cobro->codigo_ord
            ? 'Orden Maestra'
            : ($cobro->codigo_rep ? 'Orden Servicio' : 'Documento');

        $tasaUsada = (float) $cobro->tasa_usd_aplicada > 0
            ? (float) $cobro->tasa_usd_aplicada
            : $tasaFallback;

        $items = [];
        $subtotalBs = 0.0;
        $descuentoBs = 0.0;
        $totalPagarBs = (float) $cobro->total_consolidado_bs;
        $saldoPendienteBs = 0.0;

        if ($cobro->tipo_operacion === 'Reembolso') {
            $items[] = [
                'cantidad' => 1,
                'descripcion' => 'Reembolso autorizado (' . ($cobro->codigo_aut ?? 'AUT') . ')',
                'sku' => $docCodigo,
                'importe_bs' => (float) $cobro->total_consolidado_bs,
            ];
            $subtotalBs = (float) $cobro->total_consolidado_bs;
            $totalPagarBs = (float) $cobro->total_consolidado_bs;
            $saldoPendienteBs = 0.0;
        } elseif ($orden) {
            $sumaDetallesUsd = 0.0;
            foreach ($orden->detalles as $det) {
                $detSubUsd = (float) $det->subtotal_usd;
                $sumaDetallesUsd += $detSubUsd;
                $items[] = [
                    'cantidad' => (int) $det->cantidad,
                    'descripcion' => $det->producto?->nombre ?? $det->sku,
                    'sku' => $det->sku,
                    'importe_bs' => round($detSubUsd * $tasaUsada, 2),
                ];
            }

            $totalOrdenUsd = (float) $orden->total_usd;
            $descUsd = $orden->cotizacion
                ? (float) $orden->cotizacion->descuento_usd
                : max(0.0, round($sumaDetallesUsd - $totalOrdenUsd, 2));
            $subUsd = $orden->cotizacion && (float) $orden->cotizacion->subtotal_usd > 0
                ? (float) $orden->cotizacion->subtotal_usd
                : ($sumaDetallesUsd > 0 ? $sumaDetallesUsd : $totalOrdenUsd);

            $subtotalBs = round($subUsd * $tasaUsada, 2);
            $descuentoBs = round($descUsd * $tasaUsada, 2);
            $totalPagarBs = round($totalOrdenUsd * $tasaUsada, 2);
            $saldoPendienteBs = round((float) $orden->saldo_pendiente_usd * $tasaUsada, 2);
        } elseif ($rep) {
            $resumenRep = $this->cajaService->obtenerResumenFinancieroRep($rep);
            $presAprobados = $rep->presupuestos->where('estado', 'Aprobado');

            foreach ($presAprobados as $pres) {
                foreach ($pres->detallesRepuestos as $detRep) {
                    $subRepBs = round((float) $detRep->subtotal_bs, 2);
                    $items[] = [
                        'cantidad' => (int) $detRep->cantidad,
                        'descripcion' => $detRep->producto?->nombre ?? $detRep->sku,
                        'sku' => $detRep->sku,
                        'importe_bs' => $subRepBs,
                    ];
                }

                if ((float) $pres->costo_mano_obra_bs > 0) {
                    $items[] = [
                        'cantidad' => 1,
                        'descripcion' => 'Mano de obra técnica (' . $rep->equipo_descripcion . ')',
                        'sku' => 'SERV-TEC',
                        'importe_bs' => round((float) $pres->costo_mano_obra_bs, 2),
                    ];
                }
            }

            if (empty($items)) {
                $items[] = [
                    'cantidad' => 1,
                    'descripcion' => 'Servicio Técnico — ' . $rep->equipo_descripcion,
                    'sku' => $rep->codigo_rep,
                    'importe_bs' => (float) ($resumenRep['total_bs'] ?? $cobro->total_consolidado_bs),
                ];
            }

            $totalPagarBs = round((float) ($resumenRep['total_bs'] ?? $cobro->total_consolidado_bs), 2);
            $subtotalBs = $totalPagarBs;
            $descuentoBs = 0.0;
            $saldoPendienteBs = round((float) ($resumenRep['saldo_bs'] ?? 0), 2);
        }

        $usdFisico = (float) $cobro->monto_usd_fisico;
        $bobEfectivo = (float) $cobro->monto_bs_efectivo;
        $qrBs = (float) $cobro->monto_qr_bs;
        $transfBs = (float) $cobro->monto_transferencia_bs;
        $cambioBs = (float) $cobro->cambio_entregado_bs;

        return [
            'id_cobro' => $cobro->id_cobro,
            'recibo_nro' => '#' . str_pad((string) $cobro->id_cobro, 6, '0', STR_PAD_LEFT),
            'doc_label' => $docLabel,
            'doc_codigo' => $docCodigo,
            'codigo_sal' => $salida?->codigo_sal,
            'fecha_hora' => $cobro->fecha_hora?->format('d/m/Y H:i') ?? '—',
            'cajero' => $cobro->cajaSesion?->cajero?->nombre_completo ?? (Auth::user()?->nombre_completo ?? 'Cajero'),
            'cliente_nombre' => $cliente?->nombre_razon_social ?? 'Cliente en caja',
            'cliente_ci_nit' => $cliente ? (($cliente->tipo_documento ?: 'CI') . ': ' . $cliente->ci_nit) : '—',
            'tipo_operacion' => strtoupper((string) $cobro->tipo_operacion),
            'items' => $items,
            'subtotal_bs' => $subtotalBs,
            'descuento_bs' => $descuentoBs,
            'total_pagar_bs' => $totalPagarBs,
            'total_cobrado_bs' => (float) $cobro->total_consolidado_bs,
            'tasa_usd' => $tasaUsada,
            'monto_usd_fisico' => $usdFisico,
            'monto_usd_en_bs' => round($usdFisico * $tasaUsada, 2),
            'monto_bs_efectivo' => $bobEfectivo,
            'monto_qr_bs' => $qrBs,
            'monto_transferencia_bs' => $transfBs,
            'referencia_electronica' => $cobro->referencia_electronica,
            'cambio_entregado_bs' => $cambioBs,
            'saldo_pendiente_bs' => $saldoPendienteBs,
            'url_imprimir' => route('caja.comprobantes.show', ['cobro' => $cobro->id_cobro, 'auto_print' => 1]),
        ];
    }

    private function formatearMetodoCobro(CobroPago $c): string
    {
        $metodos = [];
        if ((float) $c->monto_usd_fisico > 0) {
            $metodos[] = 'USD';
        }
        if ((float) $c->monto_bs_efectivo > 0) {
            $metodos[] = 'BOB';
        }
        if ((float) $c->monto_qr_bs > 0) {
            $metodos[] = 'QR';
        }
        if ((float) $c->monto_transferencia_bs > 0) {
            $metodos[] = 'Transferencia';
        }

        if (count($metodos) > 1) {
            return 'Mixto (' . implode(' + ', $metodos) . ')';
        }

        if (count($metodos) === 1) {
            return match ($metodos[0]) {
                'BOB' => 'Efectivo BOB',
                'USD' => 'Efectivo USD',
                'QR' => 'QR',
                'Transferencia' => 'Transferencia',
                default => $metodos[0],
            };
        }

        return $c->tipo_operacion === 'Reembolso' ? 'Reembolso' : 'Efectivo BOB';
    }

    /**
     * @return array<string, mixed>
     */
    private function construirPayloadAutReembolso(
        AutorizacionExcepcional $aut,
        ?CobroPago $egreso,
        string $clienteNombre,
        float $importeDevolverBs
    ): array {
        return [
            'codigo_aut' => $aut->codigo_aut,
            'documento_origen' => $aut->documento_origen,
            'estado' => $aut->estado,
            'cliente_nombre' => $clienteNombre,
            'importe_devolver_bs' => round($importeDevolverBs, 2),
            'fecha_solicitud' => $aut->fecha_solicitud?->format('d/m/Y H:i') ?? '—',
            'solicitante' => $aut->solicitante?->nombre_completo ?? 'Cajero',
            'justificacion_solicitud' => (string) ($aut->justificacion_solicitud ?? ''),
            'fecha_resolucion' => $aut->fecha_resolucion?->format('d/m/Y H:i') ?? '—',
            'administrador' => $aut->administradorResolutor?->nombre_completo ?? 'Administrador',
            'justificacion_decision' => (string) ($aut->justificacion_decision ?? ''),
            'url_ejecutar' => route('caja.cobros.ejecutar-reembolso', $aut->codigo_aut),
            'egreso' => $egreso ? [
                'id_cobro' => $egreso->id_cobro,
                'fecha_hora' => $egreso->fecha_hora?->format('d/m/Y H:i') ?? '—',
                'metodo' => $this->formatearMetodoCobro($egreso),
                'monto_bs' => round((float) $egreso->total_consolidado_bs, 2),
                'referencia' => $egreso->referencia_electronica,
                'cajero' => $egreso->cajaSesion?->cajero?->nombre_completo ?? 'Cajero',
                'url_comprobante' => route('caja.comprobantes.show', $egreso->id_cobro),
            ] : null,
        ];
    }
}
