<?php

namespace App\Services;

use App\Models\Cotizacion;
use App\Models\DetalleCotizacion;
use App\Models\DetalleOrden;
use App\Models\OrdenMaestra;
use App\Models\Producto;
use App\Models\Usuario;
use DomainException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class PreventaService
{
    public function __construct(
        private readonly CodigoGeneratorService $codigoGenerator,
        private readonly TasaCambioService $tasaCambioService,
        private readonly BitacoraService $bitacoraService,
        private readonly CompatibilidadService $compatibilidadService
    ) {}

    /**
     * Convierte el precio de venta del producto a USD usando la tasa vigente si está expresado en BOB.
     */
    public function calcularPrecioUnitarioUsd(Producto $producto, float $tasaUsd): float
    {
        $precio = (float) $producto->precio_venta;

        if ($producto->moneda_venta === 'BOB') {
            if ($tasaUsd <= 0) {
                throw new DomainException('No existe una tasa USD válida para convertir precios en BOB.');
            }

            return round($precio / $tasaUsd, 2);
        }

        return round($precio, 2);
    }

    public function obtenerModalidadCotizacion(Cotizacion $cotizacion): string
    {
        $guardada = Cache::get("cot_modalidad:{$cotizacion->codigo_cot}");
        if (in_array($guardada, ['Venta Directa', 'Ensamblaje'], true)) {
            return $guardada;
        }

        $cotizacion->loadMissing('detalles.producto.categoria');
        $prefijos = $cotizacion->detalles
            ->map(fn ($d) => $d->producto?->categoria?->prefijo_sku)
            ->filter()
            ->unique();

        return $prefijos->intersect(['CPU', 'MBD', 'PSU', 'CAS'])->count() >= 2
            ? 'Ensamblaje'
            : 'Venta Directa';
    }

    /**
     * Guarda o actualiza una cotización en estado Borrador (CU-02).
     *
     * @param  array{id_cliente:int, tipo_orden:string, descuento_usd?:float}  $datos
     * @param  array<int, array{sku:string, cantidad:int}>  $items
     */
    public function guardarCotizacionBorrador(
        Usuario $asesor,
        array $datos,
        array $items,
        ?Cotizacion $cotizacionExistente = null
    ): Cotizacion {
        $tasaHoy = $this->tasaCambioService->obtenerTasaHoy() ?? $this->tasaCambioService->obtenerTasaVigente();
        if ($tasaHoy === null || (float) $tasaHoy->tasa_usd <= 0) {
            throw new DomainException('No existe tasa USD vigente registrada. Solicita al Administrador fijar la tasa diaria.');
        }

        $tasaUsd = (float) $tasaHoy->tasa_usd;

        // Consolidar cantidades por SKU
        $consolidados = [];
        foreach ($items as $item) {
            $sku = trim((string) ($item['sku'] ?? ''));
            $cant = (int) ($item['cantidad'] ?? 0);
            if ($sku === '' || $cant <= 0) {
                continue;
            }
            $consolidados[$sku] = ($consolidados[$sku] ?? 0) + $cant;
        }

        if (empty($consolidados)) {
            throw new DomainException('Debes añadir al menos un producto con cantidad mayor a 0.');
        }

        return DB::transaction(function () use ($asesor, $datos, $consolidados, $tasaUsd, $cotizacionExistente): Cotizacion {
            if ($cotizacionExistente !== null) {
                $cot = Cotizacion::where('codigo_cot', $cotizacionExistente->codigo_cot)
                    ->lockForUpdate()
                    ->firstOrFail();

                if ($cot->estado !== 'Borrador') {
                    throw new DomainException("Solo se pueden editar cotizaciones en estado Borrador ({$cot->codigo_cot} está {$cot->estado}).");
                }
            }

            $lineasPreparadas = [];
            $subtotalUsd = 0.0;

            foreach ($consolidados as $sku => $cantidad) {
                $producto = Producto::where('sku', $sku)->firstOrFail();

                if ($producto->estado !== 'Activo') {
                    throw new DomainException("El producto {$producto->nombre} ({$producto->sku}) se encuentra inactivo.");
                }

                // RN-05: prohibido cotizar/vender productos sin stock disponible
                if ($producto->stock_disponible < $cantidad) {
                    if ($producto->stock_disponible <= 0) {
                        throw new DomainException("El producto {$producto->nombre} ya no tiene stock disponible.");
                    }
                    throw new DomainException(
                        "Stock insuficiente para {$producto->nombre}: solicitaste {$cantidad} y solo hay {$producto->stock_disponible} disponibles."
                    );
                }

                $precioUnitUsd = $this->calcularPrecioUnitarioUsd($producto, $tasaUsd);
                $subLinea = round($precioUnitUsd * $cantidad, 2);
                $subtotalUsd += $subLinea;

                $lineasPreparadas[] = [
                    'sku' => $producto->sku,
                    'cantidad' => $cantidad,
                    'precio_unitario_usd' => $precioUnitUsd,
                    'subtotal_usd' => $subLinea,
                ];
            }

            $subtotalBs = round($subtotalUsd * $tasaUsd, 2);

            if (array_key_exists('descuento_bs', $datos)) {
                $descuentoBs = round((float) $datos['descuento_bs'], 2);
                if ($descuentoBs < 0) {
                    throw new DomainException('El descuento en Bs. no puede ser negativo.');
                }
                if ($descuentoBs > $subtotalBs) {
                    throw new DomainException(
                        'El descuento en Bs. no puede ser mayor al subtotal de la cotización (Bs. ' . number_format($subtotalBs, 2, ',', '.') . ').'
                    );
                }

                $descuentoUsd = min($subtotalUsd, round($descuentoBs / $tasaUsd, 2));
                $totalBsRef = round(max(0.0, $subtotalBs - $descuentoBs), 2);
                $totalUsd = round(max(0.0, $subtotalUsd - $descuentoUsd), 2);
            } else {
                $descuentoUsdRaw = round((float) ($datos['descuento_usd'] ?? 0), 2);
                if ($descuentoUsdRaw < 0) {
                    throw new DomainException('El descuento no puede ser negativo.');
                }
                if ($descuentoUsdRaw > $subtotalUsd) {
                    throw new DomainException('El descuento no puede ser mayor al subtotal de la cotización.');
                }

                $descuentoUsd = $descuentoUsdRaw;
                $totalUsd = round(max(0.0, $subtotalUsd - $descuentoUsd), 2);
                $totalBsRef = round($totalUsd * $tasaUsd, 2);
            }

            if ($cotizacionExistente !== null) {
                $cot->update([
                    'id_cliente' => $datos['id_cliente'],
                    'id_asesor' => $asesor->id_usuario,
                    'fecha_hora' => now(),
                    'subtotal_usd' => number_format($subtotalUsd, 2, '.', ''),
                    'descuento_usd' => number_format($descuentoUsd, 2, '.', ''),
                    'total_usd' => number_format($totalUsd, 2, '.', ''),
                    'tasa_usd_ref' => number_format($tasaUsd, 2, '.', ''),
                    'total_bs_ref' => number_format($totalBsRef, 2, '.', ''),
                ]);

                DetalleCotizacion::where('codigo_cot', $cot->codigo_cot)->delete();
                $codigoCot = $cot->codigo_cot;
            } else {
                $codigoCot = $this->codigoGenerator->generarCodigoDocumento('COT');
                $cot = Cotizacion::create([
                    'codigo_cot' => $codigoCot,
                    'id_cliente' => $datos['id_cliente'],
                    'id_asesor' => $asesor->id_usuario,
                    'fecha_hora' => now(),
                    'subtotal_usd' => number_format($subtotalUsd, 2, '.', ''),
                    'descuento_usd' => number_format($descuentoUsd, 2, '.', ''),
                    'total_usd' => number_format($totalUsd, 2, '.', ''),
                    'tasa_usd_ref' => number_format($tasaUsd, 2, '.', ''),
                    'total_bs_ref' => number_format($totalBsRef, 2, '.', ''),
                    'estado' => 'Borrador',
                ]);
            }

            foreach ($lineasPreparadas as $linea) {
                DetalleCotizacion::create([
                    'codigo_cot' => $codigoCot,
                    'sku' => $linea['sku'],
                    'cantidad' => $linea['cantidad'],
                    'precio_unitario_usd' => number_format($linea['precio_unitario_usd'], 2, '.', ''),
                    'subtotal_usd' => number_format($linea['subtotal_usd'], 2, '.', ''),
                ]);
            }

            Cache::forever("cot_modalidad:{$codigoCot}", $datos['tipo_orden']);

            return $cot->fresh(['cliente', 'asesor', 'detalles.producto.categoria']);
        });
    }

    /**
     * Confirma una Cotización convirtiéndola en Orden Maestra (ORD-000000) y reservando stock (CU-03).
     * Nunca descuenta stock_fisico (RN-03).
     */
    public function confirmarCotizacionAOrden(
        Usuario $asesor,
        Cotizacion $cotizacion,
        string $tipoOrden
    ): OrdenMaestra {
        $tasaHoy = $this->tasaCambioService->obtenerTasaHoy();
        if ($tasaHoy === null) {
            throw new DomainException('No existe tasa USD vigente fijada para hoy. Solicita al Administrador registrarla antes de confirmar órdenes.');
        }

        $plazoMinutos = (int) ($tasaHoy->plazo_reserva_minutos ?: 120);

        return DB::transaction(function () use ($asesor, $cotizacion, $tipoOrden, $plazoMinutos): OrdenMaestra {
            $cotBloqueada = Cotizacion::with('detalles')
                ->where('codigo_cot', $cotizacion->codigo_cot)
                ->lockForUpdate()
                ->firstOrFail();

            if ($cotBloqueada->estado !== 'Borrador') {
                throw new DomainException("La cotización {$cotBloqueada->codigo_cot} ya fue procesada ({$cotBloqueada->estado}).");
            }

            if ($cotBloqueada->detalles->isEmpty()) {
                throw new DomainException('La cotización no contiene productos.');
            }

            // Bloquear cada producto en orden de SKU para evitar deadlocks (RNF-04)
            $detallesOrdenados = $cotBloqueada->detalles->sortBy('sku')->values();
            $productosBloqueados = collect();

            foreach ($detallesOrdenados as $detalle) {
                $producto = Producto::with('categoria')
                    ->where('sku', $detalle->sku)
                    ->lockForUpdate()
                    ->firstOrFail();

                if ($producto->estado !== 'Activo' || $producto->stock_disponible < $detalle->cantidad) {
                    throw new DomainException("El producto {$producto->nombre} ya no tiene stock disponible");
                }

                $productosBloqueados->put($producto->sku, $producto);
            }

            // Si es Ensamblaje, validar las 6 categorías esenciales (CU-03 flujo 6a)
            if ($tipoOrden === 'Ensamblaje') {
                $analisis = $this->compatibilidadService->analizarSeleccion($productosBloqueados->values());

                if (! $analisis['ensamblaje_completo']) {
                    $listaFaltantes = implode(', ', $analisis['faltantes']);
                    throw new DomainException(
                        "No se puede confirmar la orden de Ensamblaje porque faltan las categorías esenciales: {$listaFaltantes}."
                    );
                }

                if (! $analisis['compatible']) {
                    $mensajes = implode(' ', array_column($analisis['alertas'], 'mensaje'));
                    throw new DomainException("Existen incompatibilidades técnicas en el armado: {$mensajes}");
                }
            }

            $codigoOrd = $this->codigoGenerator->generarCodigoDocumento('ORD');

            $orden = OrdenMaestra::create([
                'codigo_ord' => $codigoOrd,
                'codigo_cot' => $cotBloqueada->codigo_cot,
                'id_cliente' => $cotBloqueada->id_cliente,
                'id_asesor' => $asesor->id_usuario,
                'fecha_hora' => now(),
                'fecha_vencimiento_reserva' => now()->addMinutes($plazoMinutos),
                'tipo_orden' => $tipoOrden,
                'total_usd' => $cotBloqueada->total_usd,
                'saldo_pendiente_usd' => $cotBloqueada->total_usd,
                'estado_tecnico' => $tipoOrden === 'Ensamblaje' ? 'Pendiente' : 'No Aplica',
                'estado_financiero' => 'Pendiente de Cobro',
                'estado_entrega' => 'Pendiente',
            ]);

            foreach ($detallesOrdenados as $detalle) {
                /** @var Producto $producto */
                $producto = $productosBloqueados->get($detalle->sku);

                DetalleOrden::create([
                    'codigo_ord' => $codigoOrd,
                    'sku' => $detalle->sku,
                    'cantidad' => $detalle->cantidad,
                    'precio_unitario_usd' => $detalle->precio_unitario_usd,
                    'subtotal_usd' => $detalle->subtotal_usd,
                ]);

                // RN-03: solo aumentar stock_reservado, NUNCA tocar stock_fisico
                $producto->update([
                    'stock_reservado' => (int) $producto->stock_reservado + (int) $detalle->cantidad,
                ]);

                $this->bitacoraService->registrar(
                    usuario: $asesor,
                    tipoMovimiento: 'Reserva de Stock',
                    sku: $producto->sku,
                    cantidadVariacion: (int) $detalle->cantidad,
                    stockFisicoAnterior: (int) $producto->stock_fisico,
                    stockFisicoNuevo: (int) $producto->stock_fisico,
                    documentoOrigen: $codigoOrd,
                    justificacion: "Reserva de stock ({$detalle->cantidad} u.) al confirmar cotización {$cotBloqueada->codigo_cot} en orden {$codigoOrd}."
                );
            }

            $cotBloqueada->update(['estado' => 'Confirmada']);

            return $orden->load(['cliente', 'detalles.producto']);
        });
    }

    /**
     * Anula un borrador de cotización sin impacto en inventario.
     */
    public function anularCotizacionBorrador(Cotizacion $cotizacion): void
    {
        if ($cotizacion->estado !== 'Borrador') {
            throw new DomainException('Solo se pueden anular cotizaciones en estado Borrador.');
        }

        $cotizacion->update(['estado' => 'Anulada']);
    }

    /**
     * Anula una Orden Maestra en mostrador antes del cobro y libera su stock reservado (CU-03 flujo 6b / RN-10).
     */
    public function anularOrdenAntesDeCobro(Usuario $asesor, OrdenMaestra $orden, string $motivo): void
    {
        $motivoLimpio = trim($motivo);
        if ($motivoLimpio === '') {
            throw new DomainException('Debes ingresar un motivo para anular la orden.');
        }

        DB::transaction(function () use ($asesor, $orden, $motivoLimpio): void {
            $ordBloqueada = OrdenMaestra::with(['detalles', 'cobrosPagos'])
                ->where('codigo_ord', $orden->codigo_ord)
                ->lockForUpdate()
                ->firstOrFail();

            if ($ordBloqueada->estado_financiero !== 'Pendiente de Cobro' || $ordBloqueada->cobrosPagos->isNotEmpty()) {
                throw new DomainException('Solo se pueden anular órdenes en estado Pendiente de Cobro sin pagos registrados.');
            }

            foreach ($ordBloqueada->detalles->sortBy('sku') as $detalle) {
                $producto = Producto::where('sku', $detalle->sku)->lockForUpdate()->firstOrFail();
                $nuevoReservado = max(0, (int) $producto->stock_reservado - (int) $detalle->cantidad);

                $producto->update([
                    'stock_reservado' => $nuevoReservado,
                ]);

                $this->bitacoraService->registrar(
                    usuario: $asesor,
                    tipoMovimiento: 'Reserva de Stock',
                    sku: $producto->sku,
                    cantidadVariacion: -((int) $detalle->cantidad),
                    stockFisicoAnterior: (int) $producto->stock_fisico,
                    stockFisicoNuevo: (int) $producto->stock_fisico,
                    documentoOrigen: $ordBloqueada->codigo_ord,
                    justificacion: "Liberación de reserva por anulación en mostrador de {$ordBloqueada->codigo_ord}: {$motivoLimpio}"
                );
            }

            $ordBloqueada->update([
                'estado_financiero' => 'Anulada',
                'saldo_pendiente_usd' => 0.00,
            ]);
        });
    }

    /**
     * Vencimiento automático de reservas impagas (CU-03 flujo 6a / RN-10).
     * Nunca toca órdenes con Anticipo Recibido, Pagada o con trabajo técnico iniciado.
     */
    public function liberarReservasVencidas(?Usuario $actor = null): int
    {
        $candidatas = OrdenMaestra::where('estado_financiero', 'Pendiente de Cobro')
            ->whereIn('estado_tecnico', ['No Aplica', 'Pendiente'])
            ->whereNotNull('fecha_vencimiento_reserva')
            ->where('fecha_vencimiento_reserva', '<', now())
            ->pluck('codigo_ord');

        if ($candidatas->isEmpty()) {
            return 0;
        }

        $liberadas = 0;

        foreach ($candidatas as $codigoOrd) {
            DB::transaction(function () use ($codigoOrd, $actor, &$liberadas): void {
                $ord = OrdenMaestra::with(['detalles', 'cobrosPagos', 'asesor.rol'])
                    ->where('codigo_ord', $codigoOrd)
                    ->lockForUpdate()
                    ->first();

                if (
                    $ord === null
                    || $ord->estado_financiero !== 'Pendiente de Cobro'
                    || ! in_array($ord->estado_tecnico, ['No Aplica', 'Pendiente'], true)
                    || $ord->cobrosPagos->isNotEmpty()
                    || $ord->fecha_vencimiento_reserva === null
                    || $ord->fecha_vencimiento_reserva->isFuture()
                ) {
                    return;
                }

                $usuarioAuditoria = $actor
                    ?? $ord->asesor
                    ?? Usuario::with('rol')->where('estado', 'Activo')->first();

                foreach ($ord->detalles->sortBy('sku') as $detalle) {
                    $producto = Producto::where('sku', $detalle->sku)->lockForUpdate()->firstOrFail();
                    $nuevoReservado = max(0, (int) $producto->stock_reservado - (int) $detalle->cantidad);

                    $producto->update([
                        'stock_reservado' => $nuevoReservado,
                    ]);

                    if ($usuarioAuditoria !== null) {
                        $this->bitacoraService->registrar(
                            usuario: $usuarioAuditoria,
                            tipoMovimiento: 'Reserva de Stock',
                            sku: $producto->sku,
                            cantidadVariacion: -((int) $detalle->cantidad),
                            stockFisicoAnterior: (int) $producto->stock_fisico,
                            stockFisicoNuevo: (int) $producto->stock_fisico,
                            documentoOrigen: $ord->codigo_ord,
                            justificacion: "Liberación automática de stock reservado por vencimiento de plazo de reserva ({$ord->codigo_ord})."
                        );
                    }
                }

                $ord->update([
                    'estado_financiero' => 'Anulada',
                    'saldo_pendiente_usd' => 0.00,
                ]);

                $liberadas++;
            });
        }

        return $liberadas;
    }
}
