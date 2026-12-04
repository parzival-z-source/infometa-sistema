<?php

namespace App\Services;

use App\Models\Compra;
use App\Models\DetalleCompra;
use App\Models\DetalleIngreso;
use App\Models\IngresoAlmacen;
use App\Models\Producto;
use App\Models\UnidadSerializada;
use App\Models\Usuario;
use DomainException;
use Illuminate\Support\Facades\DB;

class CompraIngresoService
{
    public function __construct(
        private readonly CodigoGeneratorService $codigoGenerator,
        private readonly TasaCambioService $tasaCambioService,
        private readonly BitacoraService $bitacoraService
    ) {}

    /**
     * Registra una nueva compra a proveedor en estado 'Pendiente' sin alterar stock físico (RF-05, CU-11).
     *
     * @param  array{id_proveedor:int, nro_factura_recibo:string, fecha:string, moneda_origen:string}  $datos
     * @param  array<int, array{sku:string, cantidad_adquirida:int, costo_unitario:float}>  $items
     */
    public function crearCompra(Usuario $admin, array $datos, array $items): Compra
    {
        $monedaDefault = $datos['moneda_origen'] ?? 'USD';
        $tasaHoy = $this->tasaCambioService->obtenerTasaHoy();

        // Consolidar líneas repetidas del mismo SKU y verificar monedas usadas
        $lineasConsolidadas = [];
        $monedasUsadas = [];
        foreach ($items as $item) {
            $sku = $item['sku'];
            $cantidad = (int) $item['cantidad_adquirida'];
            $costo = (float) $item['costo_unitario'];
            $monedaLinea = in_array($item['moneda'] ?? '', ['BOB', 'USD', 'USDT'], true)
                ? (string) $item['moneda']
                : $monedaDefault;

            if ($cantidad <= 0 || $costo <= 0) {
                throw new DomainException("Cantidad y costo unitario deben ser mayores a 0 para el producto {$sku}.");
            }

            $monedasUsadas[$monedaLinea] = true;

            if (isset($lineasConsolidadas[$sku])) {
                $lineasConsolidadas[$sku]['cantidad_adquirida'] += $cantidad;
                $lineasConsolidadas[$sku]['costo_unitario'] = $costo;
                $lineasConsolidadas[$sku]['moneda'] = $monedaLinea;
            } else {
                $lineasConsolidadas[$sku] = [
                    'sku' => $sku,
                    'cantidad_adquirida' => $cantidad,
                    'costo_unitario' => $costo,
                    'moneda' => $monedaLinea,
                ];
            }
        }

        if (empty($lineasConsolidadas)) {
            throw new DomainException('Debes agregar al menos un producto a la compra.');
        }

        $tasaReferencia = $tasaHoy ?? $this->tasaCambioService->obtenerTasaVigente();

        $tieneTasaUsdCustom = isset($datos['tasa_usd_compra']) && is_numeric($datos['tasa_usd_compra']) && (float) $datos['tasa_usd_compra'] > 0;
        $tieneTasaUsdtCustom = isset($datos['tasa_usdt_compra']) && is_numeric($datos['tasa_usdt_compra']) && (float) $datos['tasa_usdt_compra'] > 0;

        $tasaUsdHist = $tieneTasaUsdCustom
            ? round((float) $datos['tasa_usd_compra'], 2)
            : ($tasaReferencia ? (float) $tasaReferencia->tasa_usd : 0.00);

        $tasaUsdtHist = $tieneTasaUsdtCustom
            ? round((float) $datos['tasa_usdt_compra'], 2)
            : ($tasaReferencia ? (float) $tasaReferencia->tasa_usdt : 0.00);

        $usaDivisa = isset($monedasUsadas['USD']) || isset($monedasUsadas['USDT']);
        if ($usaDivisa && $tasaHoy === null && ! $tieneTasaUsdCustom && ! $tieneTasaUsdtCustom) {
            throw new DomainException('No existe un tipo de cambio fijado para hoy. Configúralo antes de registrar compras en USD o USDT.');
        }

        if (isset($monedasUsadas['USD']) && $tasaUsdHist <= 0) {
            throw new DomainException('Debes ingresar un tipo de cambio USD mayor a 0 para registrar productos en USD.');
        }

        if (isset($monedasUsadas['USDT']) && $tasaUsdtHist <= 0) {
            throw new DomainException('Debes ingresar un tipo de cambio USDT mayor a 0 para registrar productos en USDT.');
        }

        $monedasUnicas = array_keys($monedasUsadas);
        $monedaCompra = count($monedasUnicas) === 1 ? $monedasUnicas[0] : 'BOB';

        $totalMonedaOrigen = 0.0;
        $totalConsolidadoBs = 0.0;
        foreach ($lineasConsolidadas as $linea) {
            $subOrigen = $linea['cantidad_adquirida'] * $linea['costo_unitario'];
            $subBs = match ($linea['moneda']) {
                'USD' => $subOrigen * $tasaUsdHist,
                'USDT' => $subOrigen * $tasaUsdtHist,
                default => $subOrigen,
            };
            $totalConsolidadoBs += $subBs;
            $totalMonedaOrigen += ($monedaCompra === $linea['moneda']) ? $subOrigen : $subBs;
        }

        return DB::transaction(function () use (
            $admin,
            $datos,
            $monedaCompra,
            $lineasConsolidadas,
            $totalMonedaOrigen,
            $totalConsolidadoBs,
            $tasaUsdHist,
            $tasaUsdtHist
        ): Compra {
            $codigoCom = $this->codigoGenerator->generarCodigoDocumento('COM');

            $compra = Compra::create([
                'codigo_com' => $codigoCom,
                'id_proveedor' => $datos['id_proveedor'],
                'id_admin' => $admin->id_usuario,
                'nro_factura_recibo' => trim($datos['nro_factura_recibo']),
                'fecha' => $datos['fecha'],
                'moneda_origen' => $monedaCompra,
                'total_moneda_origen' => number_format($totalMonedaOrigen, 2, '.', ''),
                'total_consolidado_bs' => number_format($totalConsolidadoBs, 2, '.', ''),
                'tasa_usd_hist' => number_format($tasaUsdHist, 2, '.', ''),
                'tasa_usdt_hist' => number_format($tasaUsdtHist, 2, '.', ''),
                'estado' => 'Pendiente',
            ]);

            foreach ($lineasConsolidadas as $linea) {
                DetalleCompra::create([
                    'codigo_com' => $codigoCom,
                    'sku' => $linea['sku'],
                    'cantidad_adquirida' => $linea['cantidad_adquirida'],
                    'cantidad_recibida' => 0,
                    'moneda' => $linea['moneda'],
                    'costo_unitario' => number_format($linea['costo_unitario'], 2, '.', ''),
                ]);
            }

            return $compra->load(['proveedor', 'detalles.producto']);
        });
    }

    /**
     * Crea una nueva compra (COM) y, si hay unidades recibidas hoy, registra su ingreso físico inicial (ING)
     * en una sola transacción atómica. Si todas las cantidades recibidas son 0, queda en estado Pendiente sin crear ING.
     *
     * @return array{compra: Compra, ingreso: ?IngresoAlmacen}
     */
    public function crearCompraConIngreso(Usuario $admin, array $datos, array $items, array $recepciones): array
    {
        return DB::transaction(function () use ($admin, $datos, $items, $recepciones): array {
            $compra = $this->crearCompra($admin, $datos, $items);

            $totalARecibir = 0;
            foreach ($recepciones as $rec) {
                $totalARecibir += max(0, (int) ($rec['cantidad'] ?? 0));
            }

            $ingreso = $totalARecibir > 0
                ? $this->registrarIngreso($admin, $compra, $recepciones)
                : null;

            return [
                'compra' => $compra->fresh(['proveedor', 'detalles.producto', 'ingresos']),
                'ingreso' => $ingreso,
            ];
        });
    }

    /**
     * Registra un ingreso físico (parcial o total) de mercadería (ING-000000) bajo transacción ACID.
     *
     * @param  array<string, array{cantidad:int, series:array<int, string>}>  $recepciones  Indexado por SKU
     */
    public function registrarIngreso(Usuario $admin, Compra $compra, array $recepciones): IngresoAlmacen
    {
        return DB::transaction(function () use ($admin, $compra, $recepciones): IngresoAlmacen {
            $compraBloqueada = Compra::where('codigo_com', $compra->codigo_com)
                ->lockForUpdate()
                ->firstOrFail();

            if ($compraBloqueada->estado === 'Completada') {
                throw new DomainException("La compra {$compraBloqueada->codigo_com} ya fue completada en su totalidad.");
            }

            $detalles = DetalleCompra::where('codigo_com', $compraBloqueada->codigo_com)
                ->lockForUpdate()
                ->get()
                ->keyBy('sku');

            $itemsAProcesar = [];
            $seriesEnLote = [];
            $totalUnidades = 0;

            foreach ($recepciones as $sku => $data) {
                $cantidad = (int) ($data['cantidad'] ?? 0);
                if ($cantidad <= 0) {
                    continue;
                }

                if (! $detalles->has($sku)) {
                    throw new DomainException("El producto {$sku} no pertenece a la compra {$compraBloqueada->codigo_com}.");
                }

                /** @var DetalleCompra $detalle */
                $detalle = $detalles->get($sku);
                $pendiente = $detalle->cantidad_adquirida - $detalle->cantidad_recibida;

                if ($cantidad > $pendiente) {
                    throw new DomainException(
                        "La cantidad a recibir ({$cantidad}) para {$sku} supera la cantidad pendiente ({$pendiente})."
                    );
                }

                $producto = Producto::where('sku', $sku)->lockForUpdate()->firstOrFail();
                $seriesLimpias = [];

                if ($producto->requiere_serie) {
                    $rawSeries = is_array($data['series'] ?? null) ? $data['series'] : [];
                    $diferirSeries = ! empty($data['diferir_series']);

                    foreach ($rawSeries as $sn) {
                        $snLimpio = strtoupper(trim((string) $sn));
                        if ($snLimpio === '') {
                            continue;
                        }

                        if (isset($seriesEnLote[$snLimpio])) {
                            throw new DomainException("El número de serie {$snLimpio} está repetido en el formulario de ingreso.");
                        }

                        $seriesEnLote[$snLimpio] = true;
                        $seriesLimpias[] = $snLimpio;
                    }

                    if (count($seriesLimpias) > $cantidad) {
                        throw new DomainException(
                            "Se cargaron más números de serie (" . count($seriesLimpias) . ") que las unidades recibidas ({$cantidad}) para {$sku}."
                        );
                    }

                    if (! $diferirSeries && count($seriesLimpias) !== $cantidad) {
                        throw new DomainException(
                            "El producto {$sku} ({$producto->nombre}) requiere {$cantidad} números de serie (S/N) o marcar la opción de diferir los restantes."
                        );
                    }
                }

                $itemsAProcesar[] = [
                    'detalle' => $detalle,
                    'producto' => $producto,
                    'cantidad' => $cantidad,
                    'series' => $seriesLimpias,
                ];
                $totalUnidades += $cantidad;
            }

            if ($totalUnidades <= 0) {
                throw new DomainException('Debes ingresar una cantidad mayor a 0 en al menos un producto para registrar el ingreso.');
            }

            // Verificar que ningún S/N exista previamente en unidad_serializada
            if (! empty($seriesEnLote)) {
                $duplicadosBd = UnidadSerializada::whereIn('numero_serie', array_keys($seriesEnLote))
                    ->pluck('numero_serie')
                    ->all();

                if (! empty($duplicadosBd)) {
                    $lista = implode(', ', $duplicadosBd);
                    throw new DomainException("Los siguientes números de serie ya están registrados en el sistema: {$lista}.");
                }
            }

            $codigoIng = $this->codigoGenerator->generarCodigoDocumento('ING');

            $ingreso = IngresoAlmacen::create([
                'codigo_ing' => $codigoIng,
                'codigo_com' => $compraBloqueada->codigo_com,
                'id_admin' => $admin->id_usuario,
                'fecha_hora' => now(),
                'total_unidades' => $totalUnidades,
            ]);

            foreach ($itemsAProcesar as $item) {
                /** @var DetalleCompra $detalle */
                $detalle = $item['detalle'];
                /** @var Producto $producto */
                $producto = $item['producto'];
                $cantidad = $item['cantidad'];

                DetalleIngreso::create([
                    'codigo_ing' => $codigoIng,
                    'sku' => $producto->sku,
                    'cantidad_recibida' => $cantidad,
                ]);

                $detalle->cantidad_recibida += $cantidad;
                $detalle->save();

                $stockAnterior = (int) $producto->stock_fisico;
                $stockNuevo = $stockAnterior + $cantidad;

                $producto->update([
                    'stock_fisico' => $stockNuevo,
                    'precio_compra' => $detalle->costo_unitario,
                    'moneda_compra' => $detalle->moneda,
                ]);

                foreach ($item['series'] as $sn) {
                    UnidadSerializada::create([
                        'numero_serie' => $sn,
                        'sku' => $producto->sku,
                        'estado' => 'Disponible',
                        'codigo_ing' => $codigoIng,
                    ]);
                }

                $this->bitacoraService->registrar(
                    usuario: $admin,
                    tipoMovimiento: 'Entrada de Stock',
                    sku: $producto->sku,
                    cantidadVariacion: $cantidad,
                    stockFisicoAnterior: $stockAnterior,
                    stockFisicoNuevo: $stockNuevo,
                    documentoOrigen: $codigoIng,
                    justificacion: "Ingreso físico de mercadería desde {$compraBloqueada->codigo_com} (Doc. proveedor: {$compraBloqueada->nro_factura_recibo})."
                );
            }

            // Recalcular estado de la compra
            $todosCompletos = $detalles->every(
                fn (DetalleCompra $d): bool => $d->cantidad_recibida >= $d->cantidad_adquirida
            );

            $compraBloqueada->update([
                'estado' => $todosCompletos ? 'Completada' : 'Recepción Parcial',
            ]);

            return $ingreso->load(['detalles.producto', 'unidadesSerializadas']);
        });
    }
}
