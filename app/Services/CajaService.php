<?php

namespace App\Services;

use App\Models\AutorizacionExcepcional;
use App\Models\CajaSesion;
use App\Models\CobroPago;
use App\Models\GarantiaRma;
use App\Models\OrdenMaestra;
use App\Models\PresupuestoRep;
use App\Models\Producto;
use App\Models\Reparacion;
use App\Models\SalidaComercial;
use App\Models\Usuario;
use DomainException;
use Illuminate\Support\Facades\DB;

class CajaService
{
    private const TOLERANCIA_BS = 0.05;

    public function __construct(
        private readonly CodigoGeneratorService $codigoGenerator,
        private readonly TasaCambioService $tasaCambioService,
        private readonly BitacoraService $bitacoraService,
        private readonly PreventaService $preventaService
    ) {}

    public function obtenerTurnoAbierto(Usuario $cajero): ?CajaSesion
    {
        return CajaSesion::where('id_cajero', $cajero->id_usuario)
            ->where('estado', 'Abierto')
            ->orderByDesc('id_sesion')
            ->first();
    }

    /**
     * CU-16: Apertura de turno de Caja.
     */
    public function abrirTurno(Usuario $cajero, float $montoInicialBob, float $montoInicialUsd): CajaSesion
    {
        if ($montoInicialBob < 0 || $montoInicialUsd < 0) {
            throw new DomainException('Los montos iniciales de apertura no pueden ser negativos.');
        }

        return DB::transaction(function () use ($cajero, $montoInicialBob, $montoInicialUsd): CajaSesion {
            $abierto = CajaSesion::where('id_cajero', $cajero->id_usuario)
                ->where('estado', 'Abierto')
                ->lockForUpdate()
                ->exists();

            if ($abierto) {
                throw new DomainException('Ya tienes un turno de Caja abierto actualmente.');
            }

            return CajaSesion::create([
                'id_cajero' => $cajero->id_usuario,
                'fecha' => now()->toDateString(),
                'hora_apertura' => now()->format('H:i:s'),
                'monto_inicial_bob' => number_format($montoInicialBob, 2, '.', ''),
                'monto_inicial_usd' => number_format($montoInicialUsd, 2, '.', ''),
                'total_ingresos_bs' => 0.00,
                'total_egresos_reembolsos_bs' => 0.00,
                'estado' => 'Abierto',
            ]);
        });
    }

    /**
     * Obtiene el resumen financiero exigible de una Reparación sumando todas las versiones aprobadas (v1, v2...).
     *
     * @return array{presupuesto:?PresupuestoRep, presupuestos:\Illuminate\Database\Eloquent\Collection, total_bs:float, abonado_bs:float, saldo_bs:float}
     */
    public function obtenerResumenFinancieroRep(Reparacion $reparacion): array
    {
        $aprobados = PresupuestoRep::with('detallesRepuestos.producto')
            ->where('codigo_rep', $reparacion->codigo_rep)
            ->where('estado', 'Aprobado')
            ->orderBy('id_presupuesto')
            ->get();

        $totalBs = (float) $aprobados->sum('total_bs');
        $abonadoBs = (float) CobroPago::where('codigo_rep', $reparacion->codigo_rep)
            ->where('tipo_operacion', '!=', 'Reembolso')
            ->sum('total_consolidado_bs');

        return [
            'presupuesto' => $aprobados->last(),
            'presupuestos' => $aprobados,
            'total_bs' => round($totalBs, 2),
            'abonado_bs' => round($abonadoBs, 2),
            'saldo_bs' => max(0.0, round($totalBs - $abonadoBs, 2)),
        ];
    }

    /**
     * CU-07 + CU-08: Procesa cobro sobre una Orden Maestra (ORD) bajo transacción ACID única.
     *
     * @param  array{
     *     tipo_operacion:string,
     *     monto_bs_efectivo?:float,
     *     monto_usd_fisico?:float,
     *     monto_qr_bs?:float,
     *     monto_transferencia_bs?:float,
     *     referencia_electronica?:?string
     * }  $datosPago
     */
    public function procesarCobroOrden(Usuario $cajero, OrdenMaestra $orden, array $datosPago): CobroPago
    {
        $tasaHoy = $this->tasaCambioService->obtenerTasaHoy();
        if ($tasaHoy === null) {
            throw new DomainException('No existe tasa USD configurada para hoy. Contacta al Administrador.');
        }

        $tasaUsd = (float) $tasaHoy->tasa_usd;

        return DB::transaction(function () use ($cajero, $orden, $datosPago, $tasaUsd): CobroPago {
            $sesion = $this->bloquearSesionAbierta($cajero);

            $ordBloqueada = OrdenMaestra::with('detalles')
                ->where('codigo_ord', $orden->codigo_ord)
                ->lockForUpdate()
                ->firstOrFail();

            if (! in_array($ordBloqueada->estado_financiero, ['Pendiente de Cobro', 'Anticipo Recibido'], true)) {
                throw new DomainException("La orden {$ordBloqueada->codigo_ord} no admite cobros (estado actual: {$ordBloqueada->estado_financiero}).");
            }

            $saldoPendienteUsd = (float) $ordBloqueada->saldo_pendiente_usd;
            if ($saldoPendienteUsd <= 0) {
                throw new DomainException("La orden {$ordBloqueada->codigo_ord} no tiene saldo pendiente por cobrar.");
            }

            $saldoExigibleBs = round($saldoPendienteUsd * $tasaUsd, 2);
            $montos = $this->normalizarYValidarMontosPago($datosPago, $tasaUsd);

            $tipoOperacion = $datosPago['tipo_operacion'];

            // Ajustar etiqueta cuando ya existía anticipo previo
            if ($ordBloqueada->estado_financiero === 'Anticipo Recibido' && $tipoOperacion === 'Pago Total') {
                $tipoOperacion = 'Cobro de Saldo';
            }
            if ($ordBloqueada->estado_financiero === 'Anticipo Recibido' && $tipoOperacion === 'Anticipo') {
                throw new DomainException('Esta orden ya registra un anticipo previo; corresponde realizar el Cobro de Saldo.');
            }

            if ($tipoOperacion === 'Anticipo') {
                if ($montos['total_recibido_bs'] <= 0) {
                    throw new DomainException('El monto del anticipo debe ser mayor a Bs. 0.00.');
                }
                if ($montos['total_recibido_bs'] >= ($saldoExigibleBs - self::TOLERANCIA_BS)) {
                    throw new DomainException('El monto cubre el total de la orden. Selecciona «Pago Total» para liquidarla.');
                }

                $cambioBs = 0.00;
                $consolidadoBs = $montos['total_recibido_bs'];
                $abonoUsd = round($consolidadoBs / $tasaUsd, 2);
                $nuevoSaldoUsd = max(0.01, round($saldoPendienteUsd - $abonoUsd, 2));
                $nuevoEstadoFin = 'Anticipo Recibido';
            } else {
                // Pago Total o Cobro de Saldo
                if (($montos['total_recibido_bs'] + self::TOLERANCIA_BS) < $saldoExigibleBs) {
                    $faltanteBs = round($saldoExigibleBs - $montos['total_recibido_bs'], 2);
                    throw new DomainException(
                        'Monto insuficiente para liquidar la orden. Faltan Bs. ' . number_format($faltanteBs, 2) . '.'
                    );
                }

                $cambioBs = max(0.00, round($montos['total_recibido_bs'] - $saldoExigibleBs, 2));
                $consolidadoBs = $saldoExigibleBs;
                $nuevoSaldoUsd = 0.00;
                $nuevoEstadoFin = 'Pagada';
            }

            $cobro = CobroPago::create([
                'id_sesion' => $sesion->id_sesion,
                'codigo_ord' => $ordBloqueada->codigo_ord,
                'tipo_operacion' => $tipoOperacion,
                'fecha_hora' => now(),
                'monto_bs_efectivo' => number_format($montos['efectivo_bob'], 2, '.', ''),
                'monto_usd_fisico' => number_format($montos['efectivo_usd'], 2, '.', ''),
                'monto_qr_bs' => number_format($montos['qr_bs'], 2, '.', ''),
                'monto_transferencia_bs' => number_format($montos['transferencia_bs'], 2, '.', ''),
                'referencia_electronica' => $montos['referencia'],
                'tasa_usd_aplicada' => number_format($tasaUsd, 2, '.', ''),
                'cambio_entregado_bs' => number_format($cambioBs, 2, '.', ''),
                'total_consolidado_bs' => number_format($consolidadoBs, 2, '.', ''),
            ]);

            $sesion->update([
                'total_ingresos_bs' => number_format((float) $sesion->total_ingresos_bs + $consolidadoBs, 2, '.', ''),
            ]);

            // RN-12: actualizar estado_financiero sin tocar jamás estado_entrega
            $ordBloqueada->update([
                'saldo_pendiente_usd' => number_format($nuevoSaldoUsd, 2, '.', ''),
                'estado_financiero' => $nuevoEstadoFin,
                'fecha_vencimiento_reserva' => null,
            ]);

            // CU-08: Descuento automático de stock físico solo al liquidar el total
            if ($nuevoEstadoFin === 'Pagada') {
                $this->ejecutarDescuentoStockACID($cajero, $cobro, $ordBloqueada, null);
            }

            return $cobro->load(['ordenMaestra.cliente', 'ordenMaestra.detalles.producto', 'salidasComerciales']);
        });
    }

    /**
     * CU-07 + CU-08: Procesa cobro sobre una Reparación (REP) lista para entrega o devolución.
     */
    public function procesarCobroReparacion(Usuario $cajero, Reparacion $reparacion, array $datosPago): CobroPago
    {
        $tasaHoy = $this->tasaCambioService->obtenerTasaHoy();
        $montoUsd = (float) ($datosPago['monto_usd_fisico'] ?? 0);

        if ($montoUsd > 0 && $tasaHoy === null) {
            throw new DomainException('No existe tasa USD configurada para hoy. Contacta al Administrador.');
        }

        $tasaRef = $tasaHoy ?? $this->tasaCambioService->obtenerTasaVigente();
        $tasaUsd = $tasaRef ? (float) $tasaRef->tasa_usd : 0.00;

        return DB::transaction(function () use ($cajero, $reparacion, $datosPago, $tasaUsd): CobroPago {
            $sesion = $this->bloquearSesionAbierta($cajero);

            $repBloqueada = Reparacion::where('codigo_rep', $reparacion->codigo_rep)
                ->lockForUpdate()
                ->firstOrFail();

            if (! in_array($repBloqueada->estado_financiero, ['Pendiente de Cobro', 'Anticipo Recibido'], true)) {
                throw new DomainException("La reparación {$repBloqueada->codigo_rep} no admite cobros ({$repBloqueada->estado_financiero}).");
            }

            if (! in_array($repBloqueada->estado_tecnico, ['Lista para Entrega', 'Preparada para Devolución'], true)) {
                throw new DomainException(
                    "La reparación {$repBloqueada->codigo_rep} aún está en etapa técnica ({$repBloqueada->estado_tecnico})."
                );
            }

            $resumen = $this->obtenerResumenFinancieroRep($repBloqueada);
            $saldoExigibleBs = $resumen['saldo_bs'];

            if ($saldoExigibleBs <= 0) {
                throw new DomainException("La reparación {$repBloqueada->codigo_rep} no registra saldo pendiente en Bs.");
            }

            $montos = $this->normalizarYValidarMontosPago($datosPago, $tasaUsd);
            $tipoOperacion = $datosPago['tipo_operacion'];

            if ($repBloqueada->estado_financiero === 'Anticipo Recibido' && $tipoOperacion === 'Pago Total') {
                $tipoOperacion = 'Cobro de Saldo';
            }

            if ($tipoOperacion === 'Anticipo') {
                if ($montos['total_recibido_bs'] <= 0 || $montos['total_recibido_bs'] >= ($saldoExigibleBs - self::TOLERANCIA_BS)) {
                    throw new DomainException('El anticipo debe ser mayor a 0 y menor al saldo total de la reparación.');
                }
                $cambioBs = 0.00;
                $consolidadoBs = $montos['total_recibido_bs'];
                $nuevoEstadoFin = 'Anticipo Recibido';
            } else {
                if (($montos['total_recibido_bs'] + self::TOLERANCIA_BS) < $saldoExigibleBs) {
                    $faltanteBs = round($saldoExigibleBs - $montos['total_recibido_bs'], 2);
                    throw new DomainException(
                        'Monto insuficiente para liquidar la reparación. Faltan Bs. ' . number_format($faltanteBs, 2) . '.'
                    );
                }
                $cambioBs = max(0.00, round($montos['total_recibido_bs'] - $saldoExigibleBs, 2));
                $consolidadoBs = $saldoExigibleBs;
                $nuevoEstadoFin = 'Pagada';
            }

            $cobro = CobroPago::create([
                'id_sesion' => $sesion->id_sesion,
                'codigo_rep' => $repBloqueada->codigo_rep,
                'tipo_operacion' => $tipoOperacion,
                'fecha_hora' => now(),
                'monto_bs_efectivo' => number_format($montos['efectivo_bob'], 2, '.', ''),
                'monto_usd_fisico' => number_format($montos['efectivo_usd'], 2, '.', ''),
                'monto_qr_bs' => number_format($montos['qr_bs'], 2, '.', ''),
                'monto_transferencia_bs' => number_format($montos['transferencia_bs'], 2, '.', ''),
                'referencia_electronica' => $montos['referencia'],
                'tasa_usd_aplicada' => number_format($tasaUsd, 2, '.', ''),
                'cambio_entregado_bs' => number_format($cambioBs, 2, '.', ''),
                'total_consolidado_bs' => number_format($consolidadoBs, 2, '.', ''),
            ]);

            $sesion->update([
                'total_ingresos_bs' => number_format((float) $sesion->total_ingresos_bs + $consolidadoBs, 2, '.', ''),
            ]);

            $repBloqueada->update([
                'estado_financiero' => $nuevoEstadoFin,
            ]);

            if ($nuevoEstadoFin === 'Pagada') {
                $this->ejecutarDescuentoStockACID($cajero, $cobro, null, $repBloqueada);
            }

            return $cobro->load(['reparacion.cliente', 'salidasComerciales']);
        });
    }

    /**
     * CU-08: Descuento físico automático de stock y generación de SAL-000000 bajo ACID.
     */
    private function ejecutarDescuentoStockACID(
        Usuario $cajero,
        CobroPago $cobro,
        ?OrdenMaestra $orden,
        ?Reparacion $reparacion
    ): SalidaComercial {
        if ($orden !== null) {
            $yaExiste = SalidaComercial::where('codigo_ord', $orden->codigo_ord)->lockForUpdate()->exists();
            if ($yaExiste) {
                throw new DomainException("Ya se emitió previamente una salida comercial para la orden {$orden->codigo_ord}.");
            }
        }

        if ($reparacion !== null) {
            $yaExiste = SalidaComercial::where('codigo_rep', $reparacion->codigo_rep)->lockForUpdate()->exists();
            if ($yaExiste) {
                throw new DomainException("Ya se emitió previamente una salida comercial para la reparación {$reparacion->codigo_rep}.");
            }
        }

        $codigoSal = $this->codigoGenerator->generarCodigoDocumento('SAL');

        $salida = SalidaComercial::create([
            'codigo_sal' => $codigoSal,
            'id_cobro' => $cobro->id_cobro,
            'codigo_ord' => $orden?->codigo_ord,
            'codigo_rep' => $reparacion?->codigo_rep,
            'id_cajero' => $cajero->id_usuario,
            'fecha_hora' => now(),
        ]);

        // Recolectar ítems a descontar
        $lineasDescuento = [];
        if ($orden !== null) {
            foreach ($orden->detalles as $det) {
                $lineasDescuento[$det->sku] = ($lineasDescuento[$det->sku] ?? 0) + (int) $det->cantidad;
            }
        } elseif ($reparacion !== null) {
            $presupuestosAprobados = PresupuestoRep::with('detallesRepuestos')
                ->where('codigo_rep', $reparacion->codigo_rep)
                ->where('estado', 'Aprobado')
                ->get();

            foreach ($presupuestosAprobados as $presupuesto) {
                foreach ($presupuesto->detallesRepuestos as $repDet) {
                    $lineasDescuento[$repDet->sku] = ($lineasDescuento[$repDet->sku] ?? 0) + (int) $repDet->cantidad;
                }
            }
        }

        ksort($lineasDescuento);

        foreach ($lineasDescuento as $sku => $cantidad) {
            $producto = Producto::where('sku', $sku)->lockForUpdate()->firstOrFail();

            if ((int) $producto->stock_fisico < $cantidad) {
                throw new DomainException(
                    "Error de integridad de inventario: {$producto->nombre} ({$sku}) no cuenta con stock físico suficiente ({$producto->stock_fisico} < {$cantidad})."
                );
            }

            $anteriorFisico = (int) $producto->stock_fisico;
            $nuevoFisico = $anteriorFisico - $cantidad;
            $nuevoReservado = max(0, (int) $producto->stock_reservado - $cantidad);

            // Actualización simultánea de stock_fisico y stock_reservado
            $producto->update([
                'stock_fisico' => $nuevoFisico,
                'stock_reservado' => $nuevoReservado,
            ]);

            $docRef = $orden?->codigo_ord ?? $reparacion?->codigo_rep ?? $codigoSal;

            $this->bitacoraService->registrar(
                usuario: $cajero,
                tipoMovimiento: 'Salida de Stock',
                sku: $producto->sku,
                cantidadVariacion: -$cantidad,
                stockFisicoAnterior: $anteriorFisico,
                stockFisicoNuevo: $nuevoFisico,
                documentoOrigen: $codigoSal,
                justificacion: "Salida comercial automática por liquidación total de {$docRef} en Caja."
            );
        }

        return $salida;
    }

    /**
     * CU-07 flujo 6a: Anulación desde Caja si la ORD está Pendiente de Cobro sin pagos ni trabajo iniciado.
     */
    public function anularOrdenSinPagos(Usuario $cajero, OrdenMaestra $orden, string $motivo): void
    {
        if (! in_array($orden->estado_tecnico, ['No Aplica', 'Pendiente'], true)) {
            throw new DomainException('No se puede anular una orden con intervención técnica iniciada.');
        }

        $this->preventaService->anularOrdenAntesDeCobro($cajero, $orden, $motivo);
    }

    /**
     * CU-07 flujo 6b: Solicita autorización excepcional AUT de Reembolso para una ORD o REP con pagos.
     */
    public function solicitarReembolsoAut(Usuario $cajero, string $documentoOrigen, string $justificacion): AutorizacionExcepcional
    {
        $documentoOrigen = strtoupper(trim($documentoOrigen));
        $justificacion = trim($justificacion);
        if (mb_strlen($justificacion) < 10) {
            throw new DomainException('La justificación para solicitar reembolso debe tener al menos 10 caracteres.');
        }

        return DB::transaction(function () use ($cajero, $documentoOrigen, $justificacion): AutorizacionExcepcional {
            $existente = AutorizacionExcepcional::where('tipo_operacion', 'Reembolso')
                ->where('documento_origen', $documentoOrigen)
                ->whereIn('estado', ['Pendiente', 'Aprobada Pendiente', 'Ejecutada', 'Rechazada'])
                ->orderByDesc('fecha_solicitud')
                ->lockForUpdate()
                ->first();

            if ($existente !== null) {
                throw new DomainException(
                    "Ya existe una solicitud de reembolso ({$existente->codigo_aut}) para {$documentoOrigen} en estado «{$existente->estado}». No se permiten solicitudes duplicadas."
                );
            }

            $codigoAut = $this->codigoGenerator->generarCodigoDocumento('AUT');

            return AutorizacionExcepcional::create([
                'codigo_aut' => $codigoAut,
                'tipo_operacion' => 'Reembolso',
                'documento_origen' => $documentoOrigen,
                'sku' => null,
                'cantidad' => 0,
                'id_solicitante' => $cajero->id_usuario,
                'justificacion_solicitud' => $justificacion,
                'fecha_solicitud' => now(),
                'estado' => 'Pendiente',
            ]);
        });
    }

    /**
     * Obtiene el importe exacto a devolver en Bs. directamente desde los cobros originales en base de datos.
     */
    public function calcularImporteReembolsoAutorizado(AutorizacionExcepcional $autorizacion): float
    {
        $doc = strtoupper(trim((string) $autorizacion->documento_origen));
        $tiposCobro = ['Pago Total', 'Anticipo', 'Cobro de Saldo'];

        if (str_starts_with($doc, 'ORD-')) {
            return round((float) CobroPago::where('codigo_ord', $doc)
                ->whereIn('tipo_operacion', $tiposCobro)
                ->sum('total_consolidado_bs'), 2);
        }

        if (str_starts_with($doc, 'REP-')) {
            return round((float) CobroPago::where('codigo_rep', $doc)
                ->whereIn('tipo_operacion', $tiposCobro)
                ->sum('total_consolidado_bs'), 2);
        }

        if (str_starts_with($doc, 'RMA-')) {
            $rma = GarantiaRma::where('codigo_rma', $doc)->first();
            if ($rma?->codigo_ord_origen) {
                return round((float) CobroPago::where('codigo_ord', $rma->codigo_ord_origen)
                    ->whereIn('tipo_operacion', $tiposCobro)
                    ->sum('total_consolidado_bs'), 2);
            }
            if ($rma?->codigo_rep_origen) {
                return round((float) CobroPago::where('codigo_rep', $rma->codigo_rep_origen)
                    ->whereIn('tipo_operacion', $tiposCobro)
                    ->sum('total_consolidado_bs'), 2);
            }
        }

        return 0.0;
    }

    /**
     * CU-07 flujo 6c: Ejecuta un reembolso autorizado (AUT en estado 'Aprobada Pendiente') de uso único.
     * El monto a devolver siempre se calcula directamente desde los cobros originales registrados en BD.
     */
    public function ejecutarReembolsoAutorizado(
        Usuario $cajero,
        AutorizacionExcepcional $autorizacion,
        array $datosEgreso
    ): CobroPago {
        $metodo = (string) ($datosEgreso['metodo_devolucion'] ?? 'Efectivo BOB');
        $referencia = trim((string) ($datosEgreso['referencia_electronica'] ?? ''));

        if (! in_array($metodo, ['Efectivo BOB', 'Efectivo USD', 'QR', 'Transferencia'], true)) {
            throw new DomainException('Selecciona un método de devolución válido.');
        }

        if (in_array($metodo, ['QR', 'Transferencia'], true) && $referencia === '') {
            throw new DomainException('Debes registrar la referencia electrónica obligatoria para devoluciones por QR o Transferencia bancaria.');
        }

        $tasaHoy = $this->tasaCambioService->obtenerTasaHoy();
        $tasaRef = $tasaHoy ?? $this->tasaCambioService->obtenerTasaVigente();
        $tasaUsd = $tasaRef ? (float) $tasaRef->tasa_usd : 0.00;

        if ($metodo === 'Efectivo USD' && $tasaUsd <= 0) {
            throw new DomainException('No existe tasa USD vigente para calcular la devolución en dólares.');
        }

        return DB::transaction(function () use ($cajero, $autorizacion, $metodo, $referencia, $tasaUsd): CobroPago {
            $sesion = $this->bloquearSesionAbierta($cajero);

            $autBloqueada = AutorizacionExcepcional::where('codigo_aut', $autorizacion->codigo_aut)
                ->lockForUpdate()
                ->firstOrFail();

            if ($autBloqueada->tipo_operacion !== 'Reembolso' || $autBloqueada->estado !== 'Aprobada Pendiente') {
                throw new DomainException("La autorización {$autBloqueada->codigo_aut} no está habilitada para reembolso ({$autBloqueada->estado}).");
            }

            $importeBs = $this->calcularImporteReembolsoAutorizado($autBloqueada);
            if ($importeBs <= 0) {
                throw new DomainException("No se encontraron cobros previos válidos para devolver en {$autBloqueada->documento_origen}.");
            }

            $efectivoBob = $metodo === 'Efectivo BOB' ? $importeBs : 0.0;
            $efectivoUsd = $metodo === 'Efectivo USD' ? round($importeBs / $tasaUsd, 2) : 0.0;
            $qrBs = $metodo === 'QR' ? $importeBs : 0.0;
            $transferenciaBs = $metodo === 'Transferencia' ? $importeBs : 0.0;

            $doc = strtoupper(trim($autBloqueada->documento_origen));
            $codigoOrd = str_starts_with($doc, 'ORD-') ? $doc : null;
            $codigoRep = str_starts_with($doc, 'REP-') ? $doc : null;
            $codigoRma = str_starts_with($doc, 'RMA-') ? $doc : null;

            $cobroReembolso = CobroPago::create([
                'id_sesion' => $sesion->id_sesion,
                'codigo_ord' => $codigoOrd,
                'codigo_rep' => $codigoRep,
                'codigo_rma' => $codigoRma,
                'codigo_aut' => $autBloqueada->codigo_aut,
                'tipo_operacion' => 'Reembolso',
                'fecha_hora' => now(),
                'monto_bs_efectivo' => number_format($efectivoBob, 2, '.', ''),
                'monto_usd_fisico' => number_format($efectivoUsd, 2, '.', ''),
                'monto_qr_bs' => number_format($qrBs, 2, '.', ''),
                'monto_transferencia_bs' => number_format($transferenciaBs, 2, '.', ''),
                'referencia_electronica' => $referencia !== '' ? $referencia : null,
                'tasa_usd_aplicada' => number_format($tasaUsd, 2, '.', ''),
                'cambio_entregado_bs' => '0.00',
                'total_consolidado_bs' => number_format($importeBs, 2, '.', ''),
            ]);

            $sesion->update([
                'total_egresos_reembolsos_bs' => number_format(
                    (float) $sesion->total_egresos_reembolsos_bs + $importeBs,
                    2,
                    '.',
                    ''
                ),
            ]);

            $autBloqueada->update([
                'estado' => 'Ejecutada',
            ]);

            if ($codigoOrd !== null) {
                OrdenMaestra::where('codigo_ord', $codigoOrd)
                    ->lockForUpdate()
                    ->update([
                        'estado_financiero' => 'Anulada',
                        'fecha_vencimiento_reserva' => null,
                    ]);
            } elseif ($codigoRep !== null) {
                Reparacion::where('codigo_rep', $codigoRep)
                    ->lockForUpdate()
                    ->update([
                        'estado_financiero' => 'Anulada',
                    ]);
            }

            return $cobroReembolso;
        });
    }

    /**
     * CU-09: Calcula el desglose detallado para el Arqueo Diario del turno.
     */
    public function calcularResumenArqueo(CajaSesion $sesion): array
    {
        $movimientos = CobroPago::where('id_sesion', $sesion->id_sesion)->get();

        $ingresos = $movimientos->whereIn('tipo_operacion', ['Pago Total', 'Anticipo', 'Cobro de Saldo']);
        $reembolsos = $movimientos->where('tipo_operacion', 'Reembolso');

        $efectivoBobCobrado = (float) $ingresos->sum('monto_bs_efectivo');
        $cambioEntregadoBob = (float) $ingresos->sum('cambio_entregado_bs');
        $efectivoUsdCobrado = (float) $ingresos->sum('monto_usd_fisico');
        $qrBsCobrado = (float) $ingresos->sum('monto_qr_bs');
        $transferenciaBsCobrado = (float) $ingresos->sum('monto_transferencia_bs');
        $totalIngresosConsolidadosBs = (float) $ingresos->sum('total_consolidado_bs');

        $reembolsosEfectivoBob = (float) $reembolsos->sum('monto_bs_efectivo');
        $reembolsosEfectivoUsd = (float) $reembolsos->sum('monto_usd_fisico');
        $reembolsosQrBs = (float) $reembolsos->sum('monto_qr_bs');
        $reembolsosTransferenciaBs = (float) $reembolsos->sum('monto_transferencia_bs');
        $totalReembolsosBs = (float) $reembolsos->sum('total_consolidado_bs');

        $efectivoBobNeto = round($efectivoBobCobrado - $cambioEntregadoBob - $reembolsosEfectivoBob, 2);
        $efectivoUsdNeto = round($efectivoUsdCobrado - $reembolsosEfectivoUsd, 2);
        $qrBsNeto = round($qrBsCobrado - $reembolsosQrBs, 2);
        $transferenciaBsNeto = round($transferenciaBsCobrado - $reembolsosTransferenciaBs, 2);
        $ingresosNetosBs = round($totalIngresosConsolidadosBs - $totalReembolsosBs, 2);

        $efectivoEsperadoBob = round(
            (float) $sesion->monto_inicial_bob + $efectivoBobCobrado - $cambioEntregadoBob - $reembolsosEfectivoBob,
            2
        );

        $efectivoEsperadoUsd = round(
            (float) $sesion->monto_inicial_usd + $efectivoUsdCobrado - $reembolsosEfectivoUsd,
            2
        );

        return [
            'cantidad_cobros' => $ingresos->count(),
            'cantidad_reembolsos' => $reembolsos->count(),
            'efectivo_bob_cobrado' => round($efectivoBobCobrado, 2),
            'cambio_entregado_bob' => round($cambioEntregadoBob, 2),
            'efectivo_bob_neto' => $efectivoBobNeto,
            'efectivo_usd_cobrado' => round($efectivoUsdCobrado, 2),
            'efectivo_usd_neto' => $efectivoUsdNeto,
            'qr_bs_cobrado' => round($qrBsCobrado, 2),
            'qr_bs_neto' => $qrBsNeto,
            'transferencia_bs_cobrado' => round($transferenciaBsCobrado, 2),
            'transferencia_bs_neto' => $transferenciaBsNeto,
            'cobros_brutos_bs' => round($totalIngresosConsolidadosBs, 2),
            'total_ingresos_bs' => round($totalIngresosConsolidadosBs, 2),
            'reembolsos_efectivo_bob' => round($reembolsosEfectivoBob, 2),
            'reembolsos_efectivo_usd' => round($reembolsosEfectivoUsd, 2),
            'reembolsos_qr_bs' => round($reembolsosQrBs, 2),
            'reembolsos_transferencia_bs' => round($reembolsosTransferenciaBs, 2),
            'total_reembolsos_bs' => round($totalReembolsosBs, 2),
            'ingresos_netos_bs' => $ingresosNetosBs,
            'efectivo_esperado_bob' => $efectivoEsperadoBob,
            'efectivo_esperado_usd' => $efectivoEsperadoUsd,
        ];
    }

    /**
     * CU-09: Cierra formalmente la sesión de caja validando diferencias y justificación de descuadre.
     */
    public function cerrarTurno(
        Usuario $cajero,
        CajaSesion $sesion,
        float $efectivoDeclaradoBob,
        float $efectivoDeclaradoUsd,
        ?string $justificacionDescuadre = null
    ): CajaSesion {
        if ($efectivoDeclaradoBob < 0 || $efectivoDeclaradoUsd < 0) {
            throw new DomainException('El efectivo físico declarado no puede ser negativo.');
        }

        return DB::transaction(function () use (
            $cajero,
            $sesion,
            $efectivoDeclaradoBob,
            $efectivoDeclaradoUsd,
            $justificacionDescuadre
        ): CajaSesion {
            $sesionBloqueada = CajaSesion::where('id_sesion', $sesion->id_sesion)
                ->where('id_cajero', $cajero->id_usuario)
                ->lockForUpdate()
                ->firstOrFail();

            if ($sesionBloqueada->estado !== 'Abierto') {
                throw new DomainException('Este turno de Caja ya fue cerrado previamente.');
            }

            $resumen = $this->calcularResumenArqueo($sesionBloqueada);

            $diferenciaBob = round($efectivoDeclaradoBob - $resumen['efectivo_esperado_bob'], 2);
            $diferenciaUsd = round($efectivoDeclaradoUsd - $resumen['efectivo_esperado_usd'], 2);

            $hayDescuadre = abs($diferenciaBob) >= 0.01 || abs($diferenciaUsd) >= 0.01;
            $justificacionLimpia = trim((string) $justificacionDescuadre);

            if ($hayDescuadre && $justificacionLimpia === '') {
                throw new DomainException(
                    'Existe diferencia entre el efectivo esperado y el declarado (BOB: ' .
                    number_format($diferenciaBob, 2) . ' / USD: ' . number_format($diferenciaUsd, 2) .
                    '). Es obligatorio registrar la justificación del descuadre.'
                );
            }

            $sesionBloqueada->update([
                'hora_cierre' => now()->format('H:i:s'),
                'total_ingresos_bs' => number_format($resumen['total_ingresos_bs'], 2, '.', ''),
                'total_egresos_reembolsos_bs' => number_format($resumen['total_reembolsos_bs'], 2, '.', ''),
                'efectivo_declarado_bob' => number_format($efectivoDeclaradoBob, 2, '.', ''),
                'efectivo_declarado_usd' => number_format($efectivoDeclaradoUsd, 2, '.', ''),
                'diferencia_bob' => number_format($diferenciaBob, 2, '.', ''),
                'diferencia_usd' => number_format($diferenciaUsd, 2, '.', ''),
                'justificacion_descuadre' => $justificacionLimpia !== '' ? $justificacionLimpia : null,
                'estado' => 'Cerrado',
            ]);

            return $sesionBloqueada->fresh('cajero');
        });
    }

    private function bloquearSesionAbierta(Usuario $cajero): CajaSesion
    {
        $sesion = CajaSesion::where('id_cajero', $cajero->id_usuario)
            ->where('estado', 'Abierto')
            ->lockForUpdate()
            ->first();

        if ($sesion === null) {
            throw new DomainException('No tienes un turno de Caja abierto para procesar esta operación.');
        }

        return $sesion;
    }

    /**
     * @return array{efectivo_bob:float, efectivo_usd:float, qr_bs:float, transferencia_bs:float, referencia:?string, total_recibido_bs:float}
     */
    private function normalizarYValidarMontosPago(array $datosPago, float $tasaUsd): array
    {
        $efectivoBob = max(0.0, round((float) ($datosPago['monto_bs_efectivo'] ?? 0), 2));
        $efectivoUsd = max(0.0, round((float) ($datosPago['monto_usd_fisico'] ?? 0), 2));
        $qrBs = max(0.0, round((float) ($datosPago['monto_qr_bs'] ?? 0), 2));
        $transferenciaBs = max(0.0, round((float) ($datosPago['monto_transferencia_bs'] ?? 0), 2));
        $referencia = isset($datosPago['referencia_electronica']) ? trim((string) $datosPago['referencia_electronica']) : '';

        if ($efectivoUsd > 0 && $tasaUsd <= 0) {
            throw new DomainException('No existe tasa USD vigente para calcular el monto recibido en dólares.');
        }

        // CU-07 flujo 5c: referencia electrónica obligatoria si hay QR o Transferencia
        if (($qrBs > 0 || $transferenciaBs > 0) && $referencia === '') {
            throw new DomainException('Debes registrar la referencia electrónica obligatoria para pagos por QR o Transferencia bancaria.');
        }

        $totalRecibidoBs = round(
            $efectivoBob + ($efectivoUsd * $tasaUsd) + $qrBs + $transferenciaBs,
            2
        );

        return [
            'efectivo_bob' => $efectivoBob,
            'efectivo_usd' => $efectivoUsd,
            'qr_bs' => $qrBs,
            'transferencia_bs' => $transferenciaBs,
            'referencia' => $referencia !== '' ? $referencia : null,
            'total_recibido_bs' => $totalRecibidoBs,
        ];
    }
}
