<?php

namespace App\Http\Controllers\Caja;

use App\Http\Controllers\Controller;
use App\Models\AutorizacionExcepcional;
use App\Models\CobroPago;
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

        $turnoAbierto = $this->cajaService->obtenerTurnoAbierto($cajero);
        $tasaHoy = $this->tasaCambioService->obtenerTasaHoy();
        $tasaVigente = $tasaHoy ?? $this->tasaCambioService->obtenerTasaVigente();

        // Órdenes Maestras pendientes de cobro o con anticipo
        $ordenesQuery = OrdenMaestra::with(['cliente', 'asesor'])
            ->whereIn('estado_financiero', ['Pendiente de Cobro', 'Anticipo Recibido'])
            ->where('saldo_pendiente_usd', '>', 0)
            ->orderByDesc('fecha_hora');

        if ($request->filled('buscar')) {
            $termino = trim((string) $request->input('buscar'));
            $ordenesQuery->where(function ($q) use ($termino) {
                $q->where('codigo_ord', 'like', "%{$termino}%")
                    ->orWhereHas('cliente', fn ($cq) => $cq->where('nombre_razon_social', 'like', "%{$termino}%")->orWhere('ci_nit', 'like', "%{$termino}%"));
            });
        }

        $ordenesPendientes = $ordenesQuery->get();

        // Reparaciones listas para cobrar
        $reparacionesPendientes = Reparacion::with(['cliente', 'presupuestos'])
            ->whereIn('estado_financiero', ['Pendiente de Cobro', 'Anticipo Recibido'])
            ->whereIn('estado_tecnico', ['Lista para Entrega', 'Preparada para Devolución'])
            ->orderByDesc('fecha_ingreso')
            ->get()
            ->map(function (Reparacion $rep) {
                $rep->resumen_fin = $this->cajaService->obtenerResumenFinancieroRep($rep);

                return $rep;
            })
            ->filter(fn (Reparacion $rep) => $rep->resumen_fin['saldo_bs'] > 0)
            ->values();

        // Reembolsos autorizados pendientes de ejecución (CU-07 flujo 6c)
        $reembolsosAutorizados = AutorizacionExcepcional::with(['solicitante', 'administradorResolutor'])
            ->where('tipo_operacion', 'Reembolso')
            ->where('estado', 'Aprobada Pendiente')
            ->orderByDesc('fecha_resolucion')
            ->get();

        // Movimientos del turno actual
        $movimientosTurno = $turnoAbierto
            ? CobroPago::with(['salidasComerciales'])
                ->where('id_sesion', $turnoAbierto->id_sesion)
                ->orderByDesc('id_cobro')
                ->get()
            : collect();

        return view('caja.cobros.index', compact(
            'turnoAbierto',
            'tasaHoy',
            'tasaVigente',
            'ordenesPendientes',
            'reparacionesPendientes',
            'reembolsosAutorizados',
            'movimientosTurno'
        ));
    }

    public function posOrden(OrdenMaestra $orden): View|RedirectResponse
    {
        $this->preventaService->liberarReservasVencidas(Auth::user());
        $orden->refresh();

        $orden->load(['cliente', 'asesor', 'detalles.producto', 'cobrosPagos' => fn ($q) => $q->orderBy('id_cobro')]);

        $tasaHoy = $this->tasaCambioService->obtenerTasaHoy();
        $tasaVigente = $tasaHoy ?? $this->tasaCambioService->obtenerTasaVigente();
        $tasaUsd = $tasaVigente ? (float) $tasaVigente->tasa_usd : 0.0;

        $totalUsd = (float) $orden->total_usd;
        $saldoUsd = (float) $orden->saldo_pendiente_usd;
        $abonadoUsd = max(0.0, round($totalUsd - $saldoUsd, 2));
        $saldoBs = round($saldoUsd * $tasaUsd, 2);

        $solicitudReembolsoActiva = AutorizacionExcepcional::where('tipo_operacion', 'Reembolso')
            ->where('documento_origen', $orden->codigo_ord)
            ->whereIn('estado', ['Pendiente', 'Aprobada Pendiente'])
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

        $salida = $cobro->salidasComerciales->first();
        $extraSal = $salida ? " Se generó salida automática {$salida->codigo_sal} (CU-08)." : '';

        return redirect()
            ->route('caja.comprobantes.show', $cobro->id_cobro)
            ->with('success', "Cobro #{$cobro->id_cobro} ({$cobro->tipo_operacion}) procesado correctamente.{$extraSal}");
    }

    public function posReparacion(Reparacion $reparacion): View
    {
        $reparacion->load(['cliente', 'asesor', 'tecnico', 'cobrosPagos' => fn ($q) => $q->orderBy('id_cobro')]);
        $resumenFin = $this->cajaService->obtenerResumenFinancieroRep($reparacion);
        $tasaHoy = $this->tasaCambioService->obtenerTasaHoy();
        $tasaVigente = $tasaHoy ?? $this->tasaCambioService->obtenerTasaVigente();
        $tasaUsd = $tasaVigente ? (float) $tasaVigente->tasa_usd : 0.0;

        $solicitudReembolsoActiva = AutorizacionExcepcional::where('tipo_operacion', 'Reembolso')
            ->where('documento_origen', $reparacion->codigo_rep)
            ->whereIn('estado', ['Pendiente', 'Aprobada Pendiente'])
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

        return redirect()
            ->route('caja.comprobantes.show', $cobro->id_cobro)
            ->with('success', "Cobro #{$cobro->id_cobro} sobre {$reparacion->codigo_rep} procesado correctamente.");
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
            "Solicitud de reembolso {$aut->codigo_aut} enviada al Administrador para autorización (CU-21)."
        );
    }

    public function ejecutarReembolso(Request $request, AutorizacionExcepcional $autorizacion): RedirectResponse
    {
        $datos = $request->validate([
            'monto_bs_efectivo' => ['nullable', 'numeric', 'min:0'],
            'monto_usd_fisico' => ['nullable', 'numeric', 'min:0'],
            'monto_qr_bs' => ['nullable', 'numeric', 'min:0'],
            'monto_transferencia_bs' => ['nullable', 'numeric', 'min:0'],
            'referencia_electronica' => ['nullable', 'string', 'max:100'],
        ]);

        try {
            $cobro = $this->cajaService->ejecutarReembolsoAutorizado(Auth::user(), $autorizacion, $datos);
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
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
            'ordenMaestra.detalles.producto',
            'reparacion.cliente',
            'reparacion.presupuestos' => fn ($q) => $q->where('estado', 'Aprobado')->with('detallesRepuestos.producto'),
            'autorizacionExcepcional',
            'salidasComerciales',
        ]);

        $resumenRep = $cobro->reparacion
            ? $this->cajaService->obtenerResumenFinancieroRep($cobro->reparacion)
            : null;

        return view('caja.comprobantes.ticket', compact('cobro', 'resumenRep'));
    }
}
