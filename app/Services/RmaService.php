<?php

namespace App\Services;

use App\Models\AutorizacionExcepcional;
use App\Models\CobroPago;
use App\Models\EntregaActa;
use App\Models\GarantiaRma;
use App\Models\Producto;
use App\Models\UnidadSerializada;
use App\Models\Usuario;
use DomainException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class RmaService
{
    public function __construct(
        private readonly CodigoGeneratorService $codigoGenerator,
        private readonly BitacoraService $bitacoraService
    ) {}

    /**
     * RF-18: Busca trazabilidad completa por S/N o Código de Orden (fecha de venta, cliente, proveedor origen).
     *
     * @return Collection<int, array<string, mixed>>
     */
    public function buscarTrazabilidad(string $termino): Collection
    {
        $termino = trim($termino);
        if ($termino === '') {
            return collect();
        }

        $unidades = UnidadSerializada::with([
            'producto',
            'ordenMaestra.cliente',
            'reparacion.cliente',
            'ingresoAlmacen.compra.proveedor',
        ])
            ->where('numero_serie', 'like', "%{$termino}%")
            ->orWhere('codigo_ord', 'like', "%{$termino}%")
            ->limit(15)
            ->get();

        return $unidades->map(function (UnidadSerializada $u) {
            $rmaActivo = GarantiaRma::where('numero_serie_defectuoso', $u->numero_serie)
                ->where('estado', '!=', 'Cerrado')
                ->first();

            $cliente = $u->ordenMaestra?->cliente ?? $u->reparacion?->cliente;
            $compra = $u->ingresoAlmacen?->compra;
            $proveedor = $compra?->proveedor;

            return [
                'numero_serie' => $u->numero_serie,
                'sku' => $u->sku,
                'producto_nombre' => $u->producto?->nombre,
                'estado_unidad' => $u->estado,
                'codigo_ord' => $u->codigo_ord,
                'fecha_venta' => $u->ordenMaestra?->fecha_hora?->format('d/m/Y'),
                'id_cliente' => $cliente?->id_cliente,
                'cliente_nombre' => $cliente?->nombre_razon_social,
                'id_proveedor' => $proveedor?->id_proveedor,
                'proveedor_nombre' => $proveedor?->razon_social,
                'codigo_com' => $compra?->codigo_com,
                'fecha_compra_prov' => $compra?->fecha?->format('d/m/Y'),
                'rma_activo' => $rmaActivo?->codigo_rma,
            ];
        });
    }

    /**
     * CU-12: Abre un expediente RMA aislando la unidad defectuosa en cuarentena (RN-02).
     */
    public function crearRma(Usuario $admin, array $datos): GarantiaRma
    {
        $snRaw = strtoupper(trim((string) ($datos['numero_serie_defectuoso'] ?? '')));
        $origen = $datos['origen'];

        return DB::transaction(function () use ($admin, $datos, $snRaw, $origen): GarantiaRma {
            $producto = Producto::where('sku', $datos['sku'])->lockForUpdate()->firstOrFail();

            if ($snRaw === '' && $producto->requiere_serie) {
                throw new DomainException("El producto {$producto->nombre} requiere un número de serie (S/N) obligatorio.");
            }

            $sn = $snRaw !== '' ? $snRaw : 'SIN S/N';
            $tieneSnReal = $sn !== 'SIN S/N';

            if ($tieneSnReal) {
                $duplicadoActivo = GarantiaRma::where('numero_serie_defectuoso', $sn)
                    ->where('estado', '!=', 'Cerrado')
                    ->lockForUpdate()
                    ->first();

                if ($duplicadoActivo !== null) {
                    throw new DomainException(
                        "El número de serie {$sn} ya tiene un expediente RMA activo ({$duplicadoActivo->codigo_rma} — {$duplicadoActivo->estado})."
                    );
                }
            }

            $unidad = $tieneSnReal
                ? UnidadSerializada::where('numero_serie', $sn)->lockForUpdate()->first()
                : null;

            if ($unidad !== null && $unidad->sku !== $producto->sku) {
                throw new DomainException("El S/N {$sn} está registrado bajo el SKU {$unidad->sku}, no {$producto->sku}.");
            }

            if ($origen === 'Stock Propio') {
                if ((int) $producto->stock_disponible < 1 || (int) $producto->stock_fisico < 1) {
                    throw new DomainException("El producto {$producto->sku} no tiene stock disponible en almacén para aislar por Stock Propio.");
                }
                if ($producto->requiere_serie && ($unidad === null || $unidad->estado !== 'Disponible')) {
                    throw new DomainException("Para RMA de Stock Propio en producto serializado, el S/N {$sn} debe existir en estado Disponible.");
                }
            }

            $codigoRma = $this->codigoGenerator->generarCodigoDocumento('RMA');

            $rma = GarantiaRma::create([
                'codigo_rma' => $codigoRma,
                'origen' => $origen,
                'codigo_ord_origen' => ! empty($datos['codigo_ord_origen']) ? trim($datos['codigo_ord_origen']) : null,
                'codigo_rep_origen' => ! empty($datos['codigo_rep_origen']) ? trim($datos['codigo_rep_origen']) : null,
                'id_cliente' => ! empty($datos['id_cliente']) ? (int) $datos['id_cliente'] : null,
                'sku' => $producto->sku,
                'numero_serie_defectuoso' => $sn,
                'descripcion_falla' => trim($datos['descripcion_falla']),
                'evaluacion_tecnica' => ! empty($datos['evaluacion_tecnica']) ? trim($datos['evaluacion_tecnica']) : null,
                'id_proveedor' => (int) $datos['id_proveedor'],
                'estado' => 'En Cuarentena',
                'dictamen_proveedor' => 'Pendiente',
                'id_admin' => $admin->id_usuario,
            ]);

            $anteriorFisico = (int) $producto->stock_fisico;

            if ($origen === 'Devolución de Cliente') {
                // RN-02: suma a cuarentena sin alterar jamás stock_fisico vendible
                $producto->update([
                    'stock_cuarentena' => (int) $producto->stock_cuarentena + 1,
                ]);
                $nuevoFisico = $anteriorFisico;
                $variacion = 0;
                $detalleAudit = "Ingreso a cuarentena RMA ({$codigoRma}) por devolución de cliente (S/N {$sn}). Stock cuarentena +1.";
            } else {
                // Stock Propio: retira 1 de stock_fisico y lo aísla en stock_cuarentena
                $nuevoFisico = $anteriorFisico - 1;
                $producto->update([
                    'stock_fisico' => $nuevoFisico,
                    'stock_cuarentena' => (int) $producto->stock_cuarentena + 1,
                ]);
                $variacion = -1;
                $detalleAudit = "Aislamiento de unidad defectuosa de Stock Propio en cuarentena RMA ({$codigoRma}, S/N {$sn}).";
            }

            if ($unidad !== null) {
                $unidad->update([
                    'estado' => 'En Cuarentena',
                    'codigo_rma' => $codigoRma,
                ]);
            }

            $this->bitacoraService->registrar(
                usuario: $admin,
                tipoMovimiento: 'Cuarentena RMA',
                sku: $producto->sku,
                cantidadVariacion: $variacion,
                stockFisicoAnterior: $anteriorFisico,
                stockFisicoNuevo: $nuevoFisico,
                documentoOrigen: $codigoRma,
                justificacion: $detalleAudit
            );

            return $rma;
        });
    }

    /**
     * Registra el envío físico de la pieza al proveedor mayorista y deja traza en bitácora.
     */
    public function registrarEnvioProveedor(
        Usuario $admin,
        GarantiaRma $rma,
        string $referenciaReclamo,
        ?int $idProveedor = null,
        ?string $observaciones = null
    ): void {
        $refLimpia = trim($referenciaReclamo);
        if ($refLimpia === '') {
            throw new DomainException('Ingresa el código o guía de reclamo del proveedor.');
        }

        DB::transaction(function () use ($admin, $rma, $refLimpia, $idProveedor, $observaciones): void {
            $rmaBloqueado = GarantiaRma::with('proveedor')
                ->where('codigo_rma', $rma->codigo_rma)
                ->lockForUpdate()
                ->firstOrFail();

            if ($rmaBloqueado->estado !== 'En Cuarentena') {
                throw new DomainException("Solo se puede despachar al proveedor desde «En Cuarentena» (actual: {$rmaBloqueado->estado}).");
            }

            $actualizacion = [
                'referencia_reclamo' => $refLimpia,
                'estado' => 'En Gestión con Proveedor',
            ];

            if ($idProveedor !== null) {
                $actualizacion['id_proveedor'] = $idProveedor;
            }

            $obsLimpia = trim((string) ($observaciones ?? ''));
            if ($obsLimpia !== '') {
                $previa = trim((string) ($rmaBloqueado->evaluacion_tecnica ?? ''));
                $linea = '[Envío a proveedor · ' . now()->format('d/m/Y H:i') . '] ' . $obsLimpia;
                $actualizacion['evaluacion_tecnica'] = $previa !== '' ? ($previa . "\n" . $linea) : $linea;
            }

            $rmaBloqueado->update($actualizacion);
            $rmaBloqueado->load('proveedor');

            UnidadSerializada::where('numero_serie', $rmaBloqueado->numero_serie_defectuoso)
                ->where('codigo_rma', $rmaBloqueado->codigo_rma)
                ->update(['estado' => 'En Gestión con Proveedor']);

            $producto = Producto::where('sku', $rmaBloqueado->sku)->first();
            $stockActual = (int) ($producto?->stock_fisico ?? 0);

            $this->bitacoraService->registrar(
                usuario: $admin,
                tipoMovimiento: 'Cuarentena RMA',
                sku: $rmaBloqueado->sku,
                cantidadVariacion: 0,
                stockFisicoAnterior: $stockActual,
                stockFisicoNuevo: $stockActual,
                documentoOrigen: $rmaBloqueado->codigo_rma,
                justificacion: 'Envío de unidad a proveedor (' . ($rmaBloqueado->proveedor?->razon_social ?? 'Proveedor') . ", Ref. {$refLimpia}). Estado: En Gestión con Proveedor."
            );
        });
    }

    /**
     * Solicita una autorización AUT (CU-21) para entregar un reemplazo inmediato desde stock propio o reembolsar nota de crédito.
     */
    public function solicitarAutDesdeRma(
        Usuario $admin,
        GarantiaRma $rma,
        string $tipoOperacion,
        string $justificacion
    ): AutorizacionExcepcional {
        if (! in_array($tipoOperacion, ['Reemplazo RMA', 'Reembolso'], true)) {
            throw new DomainException('Tipo de autorización RMA no válido.');
        }

        return DB::transaction(function () use ($admin, $rma, $tipoOperacion, $justificacion): AutorizacionExcepcional {
            $yaExiste = AutorizacionExcepcional::where('documento_origen', $rma->codigo_rma)
                ->where('tipo_operacion', $tipoOperacion)
                ->whereIn('estado', ['Pendiente', 'Aprobada Pendiente'])
                ->exists();

            if ($yaExiste) {
                throw new DomainException("Ya existe una autorización {$tipoOperacion} activa para {$rma->codigo_rma}.");
            }

            $codigoAut = $this->codigoGenerator->generarCodigoDocumento('AUT');

            return AutorizacionExcepcional::create([
                'codigo_aut' => $codigoAut,
                'tipo_operacion' => $tipoOperacion,
                'documento_origen' => $rma->codigo_rma,
                'sku' => $tipoOperacion === 'Reemplazo RMA' ? $rma->sku : null,
                'cantidad' => $tipoOperacion === 'Reemplazo RMA' ? 1 : 0,
                'id_solicitante' => $admin->id_usuario,
                'justificacion_solicitud' => trim($justificacion),
                'fecha_solicitud' => now(),
                'estado' => 'Pendiente',
            ]);
        });
    }

    /**
     * Ejecuta el reemplazo adelantado con unidad sana de Stock Propio usando una AUT en estado 'Aprobada Pendiente' (sin CU-08).
     */
    public function ejecutarReemplazoConStockPropio(
        Usuario $admin,
        GarantiaRma $rma,
        AutorizacionExcepcional $aut,
        string $numeroSerieSustituto
    ): void {
        $snNuevo = strtoupper(trim($numeroSerieSustituto));
        if ($snNuevo === '') {
            throw new DomainException('Indica el número de serie de la unidad sana de reemplazo.');
        }

        DB::transaction(function () use ($admin, $rma, $aut, $snNuevo): void {
            $rmaBloqueado = GarantiaRma::where('codigo_rma', $rma->codigo_rma)->lockForUpdate()->firstOrFail();
            $autBloqueada = AutorizacionExcepcional::where('codigo_aut', $aut->codigo_aut)->lockForUpdate()->firstOrFail();

            if (
                $autBloqueada->documento_origen !== $rmaBloqueado->codigo_rma
                || $autBloqueada->tipo_operacion !== 'Reemplazo RMA'
                || $autBloqueada->estado !== 'Aprobada Pendiente'
            ) {
                throw new DomainException("La autorización {$autBloqueada->codigo_aut} no está habilitada para reemplazo RMA.");
            }

            $producto = Producto::where('sku', $rmaBloqueado->sku)->lockForUpdate()->firstOrFail();
            if ((int) $producto->stock_disponible < 1 || (int) $producto->stock_fisico < 1) {
                throw new DomainException("No hay unidades disponibles en {$producto->sku} para ejecutar el reemplazo.");
            }

            if ($producto->requiere_serie) {
                $unidadSana = UnidadSerializada::where('numero_serie', $snNuevo)->lockForUpdate()->first();
                if ($unidadSana === null || $unidadSana->sku !== $producto->sku || $unidadSana->estado !== 'Disponible') {
                    throw new DomainException("El S/N {$snNuevo} no está Disponible en almacén para {$producto->sku}.");
                }
                $unidadSana->update([
                    'estado' => 'Vendida/Instalada',
                    'codigo_rma' => $rmaBloqueado->codigo_rma,
                ]);
            }

            $anteriorFisico = (int) $producto->stock_fisico;
            $nuevoFisico = $anteriorFisico - 1;

            // Descuenta la unidad sana de stock_fisico y baja cuarentena de la defectuosa reemplazada
            $producto->update([
                'stock_fisico' => $nuevoFisico,
                'stock_cuarentena' => max(0, (int) $producto->stock_cuarentena - 1),
            ]);

            UnidadSerializada::where('numero_serie', $rmaBloqueado->numero_serie_defectuoso)
                ->where('codigo_rma', $rmaBloqueado->codigo_rma)
                ->update(['estado' => 'Reemplazada']);

            $this->bitacoraService->registrar(
                usuario: $admin,
                tipoMovimiento: 'Ajuste / Consumo Interno',
                sku: $producto->sku,
                cantidadVariacion: -1,
                stockFisicoAnterior: $anteriorFisico,
                stockFisicoNuevo: $nuevoFisico,
                documentoOrigen: $autBloqueada->codigo_aut,
                justificacion: "Salida excepcional por Reemplazo RMA con stock propio ({$rmaBloqueado->codigo_rma}, S/N entregado: {$snNuevo})."
            );

            $autBloqueada->update(['estado' => 'Ejecutada']);

            $rmaBloqueado->update([
                'dictamen_proveedor' => 'Aceptado',
                'tipo_resolucion' => 'Reemplazo',
                'numero_serie_reemplazo' => $snNuevo,
                'estado' => 'Resuelto',
            ]);
        });
    }

    /**
     * Registra el dictamen oficial del proveedor y la resolución del expediente RMA.
     */
    public function registrarDictamenProveedor(Usuario $admin, GarantiaRma $rma, array $datos): void
    {
        DB::transaction(function () use ($admin, $rma, $datos): void {
            $rmaBloqueado = GarantiaRma::where('codigo_rma', $rma->codigo_rma)->lockForUpdate()->firstOrFail();

            if (! in_array($rmaBloqueado->estado, ['En Cuarentena', 'En Gestión con Proveedor'], true)) {
                throw new DomainException("El expediente {$rmaBloqueado->codigo_rma} ya se encuentra {$rmaBloqueado->estado}.");
            }

            $dictamen = $datos['dictamen_proveedor'];
            $resolucion = $datos['tipo_resolucion'];
            $producto = Producto::where('sku', $rmaBloqueado->sku)->lockForUpdate()->firstOrFail();

            if ($dictamen === 'Rechazado' || $resolucion === 'Devolución sin solución favorable') {
                // Queda Resuelto para devolver la pieza original al cliente sin sumar a stock vendible
                $nuevoCuarentena = $rmaBloqueado->origen === 'Stock Propio'
                    ? max(0, (int) $producto->stock_cuarentena - 1)
                    : (int) $producto->stock_cuarentena;

                $producto->update(['stock_cuarentena' => $nuevoCuarentena]);

                $rmaBloqueado->update([
                    'dictamen_proveedor' => 'Rechazado',
                    'tipo_resolucion' => 'Devolución sin solución favorable',
                    'evaluacion_tecnica' => $datos['evaluacion_tecnica'] ?? $rmaBloqueado->evaluacion_tecnica,
                    'estado' => 'Resuelto',
                ]);

                $this->bitacoraService->registrar(
                    usuario: $admin,
                    tipoMovimiento: 'Cuarentena RMA',
                    sku: $producto->sku,
                    cantidadVariacion: 0,
                    stockFisicoAnterior: (int) $producto->stock_fisico,
                    stockFisicoNuevo: (int) $producto->stock_fisico,
                    documentoOrigen: $rmaBloqueado->codigo_rma,
                    justificacion: "Dictamen de proveedor rechazado en {$rmaBloqueado->codigo_rma}. Expediente habilitado para devolución al cliente sin alterar stock vendible."
                );

                return;
            }

            if (in_array($resolucion, ['Reemplazo', 'Reparación'], true)) {
                $condicionApta = ! empty($datos['condicion_apta']);
                if (! $condicionApta) {
                    // Si la pieza enviada por el proveedor no es apta, se mantiene abierto en gestión
                    $prevNota = trim((string) ($datos['evaluacion_tecnica'] ?? $rmaBloqueado->evaluacion_tecnica ?? ''));
                    $etiquetaNoApta = '[Unidad recibida de proveedor observada / NO APTA, se mantiene reclamo abierto]';
                    $rmaBloqueado->update([
                        'evaluacion_tecnica' => $prevNota !== '' ? ($prevNota . "\n" . $etiquetaNoApta) : $etiquetaNoApta,
                    ]);

                    $this->bitacoraService->registrar(
                        usuario: $admin,
                        tipoMovimiento: 'Cuarentena RMA',
                        sku: $producto->sku,
                        cantidadVariacion: 0,
                        stockFisicoAnterior: (int) $producto->stock_fisico,
                        stockFisicoNuevo: (int) $producto->stock_fisico,
                        documentoOrigen: $rmaBloqueado->codigo_rma,
                        justificacion: "Unidad recibida del proveedor observada como NO APTA en {$rmaBloqueado->codigo_rma}. El reclamo permanece abierto."
                    );

                    return;
                }

                $snReemplazo = ! empty($datos['numero_serie_reemplazo'])
                    ? strtoupper(trim($datos['numero_serie_reemplazo']))
                    : $rmaBloqueado->numero_serie_defectuoso;

                $anteriorFisico = (int) $producto->stock_fisico;
                $nuevoCuarentena = max(0, (int) $producto->stock_cuarentena - 1);

                if ($rmaBloqueado->origen === 'Stock Propio') {
                    // Proveedor repuso nuestra unidad de almacén -> reingresa sana a stock_fisico
                    $nuevoFisico = $anteriorFisico + 1;
                    $producto->update([
                        'stock_fisico' => $nuevoFisico,
                        'stock_cuarentena' => $nuevoCuarentena,
                    ]);

                    $unidadOrig = UnidadSerializada::where('numero_serie', $rmaBloqueado->numero_serie_defectuoso)
                        ->lockForUpdate()
                        ->first();

                    if ($resolucion === 'Reparación' && $unidadOrig) {
                        $unidadOrig->update(['estado' => 'Disponible', 'codigo_rma' => null]);
                    } elseif ($unidadOrig) {
                        $unidadOrig->update(['estado' => 'Reemplazada']);
                        if ($snReemplazo !== $rmaBloqueado->numero_serie_defectuoso) {
                            UnidadSerializada::firstOrCreate(
                                ['numero_serie' => $snReemplazo],
                                [
                                    'sku' => $producto->sku,
                                    'estado' => 'Disponible',
                                    'codigo_ing' => $unidadOrig->codigo_ing,
                                ]
                            );
                        }
                    }

                    $this->bitacoraService->registrar(
                        usuario: $admin,
                        tipoMovimiento: 'Entrada de Stock',
                        sku: $producto->sku,
                        cantidadVariacion: 1,
                        stockFisicoAnterior: $anteriorFisico,
                        stockFisicoNuevo: $nuevoFisico,
                        documentoOrigen: $rmaBloqueado->codigo_rma,
                        justificacion: "Reingreso a stock vendible por resolución favorable de proveedor en RMA de Stock Propio ({$rmaBloqueado->codigo_rma})."
                    );
                } else {
                    // Devolución de Cliente: sale de cuarentena y queda lista para entregar al cliente sin alterar stock vendible
                    $producto->update(['stock_cuarentena' => $nuevoCuarentena]);
                    UnidadSerializada::where('numero_serie', $rmaBloqueado->numero_serie_defectuoso)
                        ->where('codigo_rma', $rmaBloqueado->codigo_rma)
                        ->update(['estado' => $resolucion === 'Reemplazo' ? 'Reemplazada' : 'Vendida/Instalada']);

                    $this->bitacoraService->registrar(
                        usuario: $admin,
                        tipoMovimiento: 'Cuarentena RMA',
                        sku: $producto->sku,
                        cantidadVariacion: 0,
                        stockFisicoAnterior: $anteriorFisico,
                        stockFisicoNuevo: $anteriorFisico,
                        documentoOrigen: $rmaBloqueado->codigo_rma,
                        justificacion: "Respuesta favorable de proveedor ({$resolucion}) en {$rmaBloqueado->codigo_rma}, S/N sustituto: {$snReemplazo}. Unidad vinculada para entrega al cliente sin ingresar a stock vendible."
                    );
                }

                $rmaBloqueado->update([
                    'dictamen_proveedor' => 'Aceptado',
                    'tipo_resolucion' => $resolucion,
                    'numero_serie_reemplazo' => $snReemplazo,
                    'evaluacion_tecnica' => $datos['evaluacion_tecnica'] ?? $rmaBloqueado->evaluacion_tecnica,
                    'estado' => 'Resuelto',
                ]);

                return;
            }

            if ($resolucion === 'Nota de Crédito') {
                $producto->update([
                    'stock_cuarentena' => max(0, (int) $producto->stock_cuarentena - 1),
                ]);

                UnidadSerializada::where('numero_serie', $rmaBloqueado->numero_serie_defectuoso)
                    ->where('codigo_rma', $rmaBloqueado->codigo_rma)
                    ->update(['estado' => 'Reemplazada']);

                $rmaBloqueado->update([
                    'dictamen_proveedor' => 'Aceptado',
                    'tipo_resolucion' => 'Nota de Crédito',
                    'evaluacion_tecnica' => $datos['evaluacion_tecnica'] ?? $rmaBloqueado->evaluacion_tecnica,
                    'estado' => 'Resuelto',
                ]);

                if ($rmaBloqueado->origen === 'Devolución de Cliente' && ! empty($datos['generar_aut_reembolso'])) {
                    $this->solicitarAutDesdeRma(
                        $admin,
                        $rmaBloqueado,
                        'Reembolso',
                        "Reembolso al cliente derivado de Nota de Crédito de proveedor en {$rmaBloqueado->codigo_rma}."
                    );
                }

                $this->bitacoraService->registrar(
                    usuario: $admin,
                    tipoMovimiento: 'Cuarentena RMA',
                    sku: $producto->sku,
                    cantidadVariacion: 0,
                    stockFisicoAnterior: (int) $producto->stock_fisico,
                    stockFisicoNuevo: (int) $producto->stock_fisico,
                    documentoOrigen: $rmaBloqueado->codigo_rma,
                    justificacion: "Resolución por Nota de Crédito del proveedor registrada en {$rmaBloqueado->codigo_rma}. Sin modificación de stock vendible."
                );
            }
        });
    }

    /**
     * Cierra definitivamente el expediente RMA verificando que la entrega física o el reembolso estén cumplidos.
     */
    public function cerrarExpediente(GarantiaRma $rma, ?Usuario $usuario = null): void
    {
        DB::transaction(function () use ($rma, $usuario): void {
            $rmaBloqueado = GarantiaRma::where('codigo_rma', $rma->codigo_rma)->lockForUpdate()->firstOrFail();

            if ($rmaBloqueado->estado !== 'Resuelto') {
                throw new DomainException('El expediente debe encontrarse en estado «Resuelto» antes de cerrarse.');
            }

            if ($rmaBloqueado->origen === 'Devolución de Cliente') {
                if ($rmaBloqueado->tipo_resolucion === 'Nota de Crédito') {
                    $reembolsoEjecutado = CobroPago::where('codigo_rma', $rmaBloqueado->codigo_rma)
                        ->where('tipo_operacion', 'Reembolso')
                        ->exists();

                    if (! $reembolsoEjecutado) {
                        throw new DomainException(
                            'No se puede cerrar el expediente RMA mientras falte ejecutar el reembolso efectivo al cliente en Caja.'
                        );
                    }
                } else {
                    $entregaRegistrada = EntregaActa::where('codigo_rma', $rmaBloqueado->codigo_rma)->exists();

                    if (! $entregaRegistrada) {
                        throw new DomainException(
                            'No se puede cerrar el expediente RMA mientras falte registrar el acta de entrega física al cliente en Preventa.'
                        );
                    }
                }
            }

            $rmaBloqueado->update(['estado' => 'Cerrado']);

            $actor = $usuario ?? \Illuminate\Support\Facades\Auth::user();
            if ($actor instanceof Usuario) {
                $producto = Producto::where('sku', $rmaBloqueado->sku)->first();
                $stockActual = (int) ($producto?->stock_fisico ?? 0);

                $this->bitacoraService->registrar(
                    usuario: $actor,
                    tipoMovimiento: 'Cuarentena RMA',
                    sku: $rmaBloqueado->sku,
                    cantidadVariacion: 0,
                    stockFisicoAnterior: $stockActual,
                    stockFisicoNuevo: $stockActual,
                    documentoOrigen: $rmaBloqueado->codigo_rma,
                    justificacion: "Cierre definitivo de expediente {$rmaBloqueado->codigo_rma} tras confirmar entrega/resolución."
                );
            }
        });
    }
}
