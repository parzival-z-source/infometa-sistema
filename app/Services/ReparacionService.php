<?php

namespace App\Services;

use App\Models\AutorizacionExcepcional;
use App\Models\Cliente;
use App\Models\CobroPago;
use App\Models\DetalleRepuestoRep;
use App\Models\EvidenciaFotografica;
use App\Models\IntervencionTecnica;
use App\Models\PresupuestoRep;
use App\Models\Producto;
use App\Models\Reparacion;
use App\Models\UnidadSerializada;
use App\Models\Usuario;
use DomainException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

class ReparacionService
{
    public const CHECKLIST_ITEMS_REP = [
        'diagnostico_verificado' => 'Falla reportada solucionada y verificada en banco de pruebas',
        'ensamble_limpieza' => 'Ensamblaje interno, limpieza térmica y tornillería completa',
        'puertos_perifericos' => 'Verificación de puertos, video, red y periféricos',
        'estabilidad_estres' => 'Prueba de encendido continuo y temperaturas estables',
    ];

    public function __construct(
        private readonly CodigoGeneratorService $codigoGenerator,
        private readonly TasaCambioService $tasaCambioService,
        private readonly BitacoraService $bitacoraService,
        private readonly ImagenWebpService $imagenWebpService
    ) {}

    public function obtenerIntervencionActiva(Reparacion $reparacion): ?IntervencionTecnica
    {
        return IntervencionTecnica::with('tecnico')
            ->where('codigo_rep', $reparacion->codigo_rep)
            ->orderByDesc('id_intervencion')
            ->first();
    }

    /**
     * CU-18: Recepción de equipo para servicio técnico (RN-04: ingresa directo a diagnóstico sin COT/ORD ni pago previo).
     *
     * @param  array{id_cliente:int, equipo_descripcion:string, accesorios_recibidos?:?string, falla_reportada:string}  $datos
     * @param  array<int, UploadedFile>  $fotosRecepcion
     */
    public function registrarRecepcion(Usuario $asesor, array $datos, array $fotosRecepcion = []): Reparacion
    {
        return DB::transaction(function () use ($asesor, $datos, $fotosRecepcion): Reparacion {
            $equipoDescripcion = trim($datos['equipo_descripcion']);
            $fallaReportada = trim($datos['falla_reportada']);

            // Serializa solicitudes concurrentes del mismo cliente para impedir duplicados en el mismo segundo
            Cliente::where('id_cliente', $datos['id_cliente'])->lockForUpdate()->first();

            $duplicada = Reparacion::with(['cliente', 'asesor'])
                ->where('id_cliente', $datos['id_cliente'])
                ->where('equipo_descripcion', $equipoDescripcion)
                ->where('falla_reportada', $fallaReportada)
                ->where('fecha_ingreso', '>=', now()->subSeconds(15))
                ->orderByDesc('fecha_ingreso')
                ->first();

            if ($duplicada !== null) {
                return $duplicada;
            }

            $codigoRep = $this->codigoGenerator->generarCodigoDocumento('REP');

            $reparacion = Reparacion::create([
                'codigo_rep' => $codigoRep,
                'id_cliente' => $datos['id_cliente'],
                'id_asesor' => $asesor->id_usuario,
                'id_tecnico' => null,
                'fecha_ingreso' => now(),
                'equipo_descripcion' => $equipoDescripcion,
                'accesorios_recibidos' => ! empty($datos['accesorios_recibidos']) ? trim($datos['accesorios_recibidos']) : null,
                'falla_reportada' => $fallaReportada,
                'es_sin_cargo' => false,
                'estado_tecnico' => 'Pendiente de Diagnóstico',
                'estado_financiero' => 'Pendiente de Cobro',
                'estado_entrega' => 'Pendiente',
            ]);

            foreach ($fotosRecepcion as $foto) {
                if (! $foto instanceof UploadedFile) {
                    continue;
                }
                $webp = $this->imagenWebpService->procesarYGuardar($foto, strtolower($codigoRep));
                EvidenciaFotografica::create([
                    'tipo_origen' => 'REP',
                    'codigo_origen' => $codigoRep,
                    'tipo_foto' => 'Recepción Falla',
                    'ruta_archivo_webp' => $webp['ruta_archivo_webp'],
                    'peso_kb' => $webp['peso_kb'],
                    'fecha_hora' => now(),
                ]);
            }

            return $reparacion->load(['cliente', 'asesor']);
        });
    }

    /**
     * CU-06: Técnico acepta la orden para iniciar el diagnóstico.
     */
    public function aceptarOrdenDiagnostico(Usuario $tecnico, Reparacion $reparacion): IntervencionTecnica
    {
        return DB::transaction(function () use ($tecnico, $reparacion): IntervencionTecnica {
            $repBloqueada = Reparacion::where('codigo_rep', $reparacion->codigo_rep)
                ->lockForUpdate()
                ->firstOrFail();

            if ($repBloqueada->estado_tecnico !== 'Pendiente de Diagnóstico') {
                throw new DomainException('Error: Esta reparación ya fue tomada para diagnóstico por otro técnico.');
            }

            $repBloqueada->update([
                'id_tecnico' => $tecnico->id_usuario,
                'estado_tecnico' => 'En Diagnóstico',
            ]);

            return IntervencionTecnica::create([
                'codigo_rep' => $repBloqueada->codigo_rep,
                'id_tecnico' => $tecnico->id_usuario,
                'fecha_inicio' => now(),
                'actividades_realizadas' => 'Recepción en mesa técnica e inicio de diagnóstico.',
            ]);
        });
    }

    /**
     * CU-06 Opción A (flujo 4a): Escalar a Garantía RMA sin presupuesto ni reserva de repuestos.
     */
    public function escalarAGarantiaRma(Usuario $tecnico, Reparacion $reparacion, string $diagnostico): void
    {
        $diagLimpio = trim($diagnostico);
        if (mb_strlen($diagLimpio) < 10) {
            throw new DomainException('El informe técnico de diagnóstico para RMA debe tener al menos 10 caracteres.');
        }

        DB::transaction(function () use ($tecnico, $reparacion, $diagLimpio): void {
            $repBloqueada = $this->bloquearYValidarTecnico($tecnico, $reparacion, ['En Diagnóstico', 'En Reparación']);

            $repBloqueada->update([
                'diagnostico' => $diagLimpio,
                'es_sin_cargo' => true,
                'estado_tecnico' => 'Derivada a RMA',
                'estado_financiero' => 'Sin Cargo',
            ]);

            $intervencion = $this->obtenerIntervencionActiva($repBloqueada);
            if ($intervencion) {
                $intervencion->update([
                    'fecha_fin' => now(),
                    'observaciones_cierre' => "Orden derivada al módulo de Garantías y RMA:\n" . $diagLimpio,
                ]);
            }
        });
    }

    /**
     * CU-06 Opción B (RF-12.1 / RN-13): Emitir presupuesto con costo (v1, v2...) sin reservar stock todavía (RF-13).
     *
     * @param  array<int, array{sku:string, cantidad:int}>  $repuestos
     */
    public function emitirPresupuesto(
        Usuario $tecnico,
        Reparacion $reparacion,
        string $diagnostico,
        float $costoManoObraBs,
        array $repuestos = []
    ): PresupuestoRep {
        $diagLimpio = trim($diagnostico);
        if (mb_strlen($diagLimpio) < 8) {
            throw new DomainException('Debes detallar el diagnóstico técnico antes de emitir un presupuesto.');
        }

        if ($costoManoObraBs < 0) {
            throw new DomainException('El costo de mano de obra no puede ser negativo.');
        }

        $tasaRef = $this->tasaCambioService->obtenerTasaVigente();
        $tasaUsd = $tasaRef ? (float) $tasaRef->tasa_usd : 0.0;

        return DB::transaction(function () use ($tecnico, $reparacion, $diagLimpio, $costoManoObraBs, $repuestos, $tasaUsd): PresupuestoRep {
            $repBloqueada = $this->bloquearYValidarTecnico(
                $tecnico,
                $reparacion,
                ['En Diagnóstico', 'En Reparación', 'Pendiente de Autorización']
            );

            $pendientePrevio = PresupuestoRep::where('codigo_rep', $repBloqueada->codigo_rep)
                ->where('estado', 'Pendiente de Autorización')
                ->exists();

            if ($pendientePrevio) {
                throw new DomainException('Ya existe una versión de presupuesto pendiente de decisión del cliente en Preventa.');
            }

            // Consolidar repuestos solicitados
            $consolidados = [];
            foreach ($repuestos as $r) {
                $sku = trim((string) ($r['sku'] ?? ''));
                $cant = (int) ($r['cantidad'] ?? 0);
                if ($sku !== '' && $cant > 0) {
                    $consolidados[$sku] = ($consolidados[$sku] ?? 0) + $cant;
                }
            }

            $lineas = [];
            $costoRepuestosBs = 0.0;

            foreach ($consolidados as $sku => $cant) {
                $prod = Producto::where('sku', $sku)->firstOrFail();

                if ($prod->estado !== 'Activo' || $prod->stock_disponible < $cant) {
                    throw new DomainException(
                        "El repuesto {$prod->nombre} ({$prod->sku}) no cuenta con stock disponible suficiente ({$prod->stock_disponible} < {$cant})."
                    );
                }

                $precioUnitBs = $prod->moneda_venta === 'USD'
                    ? round((float) $prod->precio_venta * $tasaUsd, 2)
                    : round((float) $prod->precio_venta, 2);

                $costoRepuestosBs += round($precioUnitBs * $cant, 2);

                // Si requiere serie, desglosamos de 1 en 1 para que cada unidad tenga su propio numero_serie_asignado
                if ($prod->requiere_serie) {
                    for ($i = 0; $i < $cant; $i++) {
                        $lineas[] = [
                            'sku' => $prod->sku,
                            'cantidad' => 1,
                            'precio_unitario_bs' => $precioUnitBs,
                        ];
                    }
                } else {
                    $lineas[] = [
                        'sku' => $prod->sku,
                        'cantidad' => $cant,
                        'precio_unitario_bs' => $precioUnitBs,
                    ];
                }
            }

            $totalBs = round($costoManoObraBs + $costoRepuestosBs, 2);
            if ($totalBs <= 0) {
                throw new DomainException('El total del presupuesto con costo debe ser mayor a Bs. 0.00. Si es sin costo, usa «Servicio Gratuito».');
            }

            $numVersion = PresupuestoRep::where('codigo_rep', $repBloqueada->codigo_rep)->count() + 1;
            $version = 'v' . $numVersion;

            $presupuesto = PresupuestoRep::create([
                'codigo_rep' => $repBloqueada->codigo_rep,
                'version' => $version,
                'fecha_hora' => now(),
                'costo_mano_obra_bs' => number_format($costoManoObraBs, 2, '.', ''),
                'costo_repuestos_bs' => number_format($costoRepuestosBs, 2, '.', ''),
                'total_bs' => number_format($totalBs, 2, '.', ''),
                'estado' => 'Pendiente de Autorización',
            ]);

            foreach ($lineas as $l) {
                DetalleRepuestoRep::create([
                    'id_presupuesto' => $presupuesto->id_presupuesto,
                    'sku' => $l['sku'],
                    'cantidad' => $l['cantidad'],
                    'precio_unitario_bs' => number_format($l['precio_unitario_bs'], 2, '.', ''),
                ]);
            }

            $repBloqueada->update([
                'diagnostico' => $diagLimpio,
                'es_sin_cargo' => false,
                'estado_tecnico' => 'Pendiente de Autorización',
                'estado_financiero' => $repBloqueada->estado_financiero === 'Sin Cargo'
                    ? 'Pendiente de Cobro'
                    : $repBloqueada->estado_financiero,
            ]);

            return $presupuesto->load('detallesRepuestos.producto');
        });
    }

    /**
     * CU-06 Opción C (flujos 5b y 5c / RN-03): Servicio Gratuito (Sin Cargo).
     * Si requiere repuestos, genera solicitudes AUT-000000 ('Consumo interno') y espera aprobación Admin (CU-21).
     *
     * @param  array<int, array{sku:string, cantidad:int}>  $repuestosInternos
     */
    public function registrarServicioSinCargo(
        Usuario $tecnico,
        Reparacion $reparacion,
        string $diagnostico,
        string $justificacionSinCargo,
        array $repuestosInternos = []
    ): void {
        $diagLimpio = trim($diagnostico);
        $justLimpia = trim($justificacionSinCargo);

        if (mb_strlen($diagLimpio) < 8 || mb_strlen($justLimpia) < 10) {
            throw new DomainException('Debes completar el diagnóstico y una justificación de servicio gratuito (mín. 10 caracteres).');
        }

        DB::transaction(function () use ($tecnico, $reparacion, $diagLimpio, $justLimpia, $repuestosInternos): void {
            $repBloqueada = $this->bloquearYValidarTecnico($tecnico, $reparacion, ['En Diagnóstico']);

            $consolidados = [];
            foreach ($repuestosInternos as $r) {
                $sku = trim((string) ($r['sku'] ?? ''));
                $cant = (int) ($r['cantidad'] ?? 0);
                if ($sku !== '' && $cant > 0) {
                    $consolidados[$sku] = ($consolidados[$sku] ?? 0) + $cant;
                }
            }

            if (empty($consolidados)) {
                // Sin repuestos: pasa directo a En Reparación con estado_financiero = Sin Cargo
                $repBloqueada->update([
                    'diagnostico' => $diagLimpio . "\n[Sin Cargo]: " . $justLimpia,
                    'es_sin_cargo' => true,
                    'estado_financiero' => 'Sin Cargo',
                    'estado_tecnico' => 'En Reparación',
                ]);

                return;
            }

            // Con repuestos internos: requiere autorización AUT (CU-21)
            foreach ($consolidados as $sku => $cant) {
                $prod = Producto::where('sku', $sku)->firstOrFail();
                if ($prod->stock_disponible < $cant) {
                    throw new DomainException("No hay stock disponible de {$prod->nombre} ({$sku}) para solicitar consumo interno.");
                }

                $codigoAut = $this->codigoGenerator->generarCodigoDocumento('AUT');
                AutorizacionExcepcional::create([
                    'codigo_aut' => $codigoAut,
                    'tipo_operacion' => 'Consumo interno',
                    'documento_origen' => $repBloqueada->codigo_rep,
                    'sku' => $sku,
                    'cantidad' => $cant,
                    'id_solicitante' => $tecnico->id_usuario,
                    'justificacion_solicitud' => "Consumo interno en reparación gratuita {$repBloqueada->codigo_rep}: {$justLimpia}",
                    'fecha_solicitud' => now(),
                    'estado' => 'Pendiente',
                ]);
            }

            $repBloqueada->update([
                'diagnostico' => $diagLimpio . "\n[Sin Cargo c/Repuestos AUT]: " . $justLimpia,
                'es_sin_cargo' => true,
                'estado_financiero' => 'Sin Cargo',
                'estado_tecnico' => 'Pendiente de Autorización',
            ]);
        });
    }

    /**
     * CU-22: Asesor registra la aprobación del cliente, reservando stock una única vez para esa versión (RF-13).
     */
    public function aprobarPresupuesto(
        Usuario $asesor,
        PresupuestoRep $presupuesto,
        ?string $observacionCliente = null,
        ?string $medioComunicacion = null
    ): void {
        DB::transaction(function () use ($asesor, $presupuesto, $observacionCliente, $medioComunicacion): void {
            $presBloqueado = PresupuestoRep::with('detallesRepuestos')
                ->where('id_presupuesto', $presupuesto->id_presupuesto)
                ->lockForUpdate()
                ->firstOrFail();

            if ($presBloqueado->estado !== 'Pendiente de Autorización') {
                throw new DomainException("El presupuesto {$presBloqueado->version} ya fue procesado ({$presBloqueado->estado}).");
            }

            $repBloqueada = Reparacion::where('codigo_rep', $presBloqueado->codigo_rep)
                ->lockForUpdate()
                ->firstOrFail();

            // Agrupar cantidades por SKU en esta versión adicional para bloquear en orden y reservar una sola vez
            $porSku = [];
            foreach ($presBloqueado->detallesRepuestos as $det) {
                $porSku[$det->sku] = ($porSku[$det->sku] ?? 0) + (int) $det->cantidad;
            }
            ksort($porSku);

            foreach ($porSku as $sku => $cantRequerida) {
                $producto = Producto::where('sku', $sku)->lockForUpdate()->firstOrFail();

                // CU-22 flujo 7a / RN-05: revalidar disponibilidad exacta
                if ($producto->estado !== 'Activo' || $producto->stock_disponible < $cantRequerida) {
                    throw new DomainException(
                        "No se puede aprobar el presupuesto: el repuesto {$producto->sku} ({$producto->nombre}) se encuentra agotado o sin stock suficiente ({$producto->stock_disponible} < {$cantRequerida})."
                    );
                }

                $producto->update([
                    'stock_reservado' => (int) $producto->stock_reservado + $cantRequerida,
                ]);

                $this->bitacoraService->registrar(
                    usuario: $asesor,
                    tipoMovimiento: 'Reserva de Stock',
                    sku: $producto->sku,
                    cantidadVariacion: $cantRequerida,
                    stockFisicoAnterior: (int) $producto->stock_fisico,
                    stockFisicoNuevo: (int) $producto->stock_fisico,
                    documentoOrigen: $repBloqueada->codigo_rep,
                    justificacion: "Reserva automática de repuesto por aprobación de presupuesto {$presBloqueado->version} en {$repBloqueada->codigo_rep}."
                );
            }

            $presBloqueado->update([
                'estado' => 'Aprobado',
                'id_asesor_decision' => $asesor->id_usuario,
                'fecha_decision' => now(),
                'medio_comunicacion' => $medioComunicacion,
                'observacion_cliente' => $observacionCliente ? trim($observacionCliente) : 'Presupuesto aprobado por el cliente.',
            ]);

            $repBloqueada->update([
                'es_sin_cargo' => false,
                'estado_tecnico' => 'En Reparación',
            ]);
        });
    }

    /**
     * CU-22: Asesor registra rechazo del presupuesto sin reservar stock.
     */
    public function rechazarPresupuesto(
        Usuario $asesor,
        PresupuestoRep $presupuesto,
        string $observacionCliente,
        ?string $medioComunicacion = null
    ): void {
        $obsLimpia = trim($observacionCliente);
        if (mb_strlen($obsLimpia) < 5) {
            throw new DomainException('Debes registrar el motivo u observación del rechazo del cliente.');
        }

        DB::transaction(function () use ($asesor, $presupuesto, $obsLimpia, $medioComunicacion): void {
            $presBloqueado = PresupuestoRep::where('id_presupuesto', $presupuesto->id_presupuesto)
                ->lockForUpdate()
                ->firstOrFail();

            if ($presBloqueado->estado !== 'Pendiente de Autorización') {
                throw new DomainException("El presupuesto {$presBloqueado->version} ya fue procesado.");
            }

            $repBloqueada = Reparacion::where('codigo_rep', $presBloqueado->codigo_rep)
                ->lockForUpdate()
                ->firstOrFail();

            $presBloqueado->update([
                'estado' => 'Rechazado',
                'id_asesor_decision' => $asesor->id_usuario,
                'fecha_decision' => now(),
                'medio_comunicacion' => $medioComunicacion,
                'observacion_cliente' => $obsLimpia,
            ]);

            // Si ya tenía una v1 aprobada sigue En Reparación con v1; si no tiene ningún presupuesto aprobado vuelve a Taller para preparar devolución
            $tieneAlgunAprobado = PresupuestoRep::where('codigo_rep', $repBloqueada->codigo_rep)
                ->where('estado', 'Aprobado')
                ->exists();

            $repBloqueada->update([
                'estado_tecnico' => $tieneAlgunAprobado ? 'En Reparación' : 'En Diagnóstico',
            ]);
        });
    }

    /**
     * CU-06 flujo 7a: Preparar devolución sin reparación cuando el presupuesto fue rechazado.
     */
    public function prepararDevolucionSinReparacion(
        Usuario $tecnico,
        Reparacion $reparacion,
        float $cargoDiagnosticoBs,
        string $observacionesDevolucion
    ): void {
        if ($cargoDiagnosticoBs < 0) {
            throw new DomainException('El cargo de diagnóstico no puede ser negativo.');
        }

        DB::transaction(function () use ($tecnico, $reparacion, $cargoDiagnosticoBs, $observacionesDevolucion): void {
            $repBloqueada = $this->bloquearYValidarTecnico(
                $tecnico,
                $reparacion,
                ['En Diagnóstico', 'Pendiente de Autorización']
            );

            $tieneRechazo = PresupuestoRep::where('codigo_rep', $repBloqueada->codigo_rep)
                ->where('estado', 'Rechazado')
                ->exists();

            if (! $tieneRechazo) {
                throw new DomainException('Solo se prepara devolución sin reparación cuando el cliente rechazó el presupuesto.');
            }

            if ($cargoDiagnosticoBs > 0) {
                PresupuestoRep::create([
                    'codigo_rep' => $repBloqueada->codigo_rep,
                    'version' => 'DIAG',
                    'fecha_hora' => now(),
                    'costo_mano_obra_bs' => number_format($cargoDiagnosticoBs, 2, '.', ''),
                    'costo_repuestos_bs' => '0.00',
                    'total_bs' => number_format($cargoDiagnosticoBs, 2, '.', ''),
                    'estado' => 'Aprobado',
                    'fecha_decision' => now(),
                    'observacion_cliente' => 'Cargo de revisión/diagnóstico aplicable en devolución sin reparación.',
                ]);

                $nuevoEstadoFin = 'Pendiente de Cobro';
                $esSinCargo = false;
            } else {
                $nuevoEstadoFin = 'Sin Cargo';
                $esSinCargo = true;
            }

            $repBloqueada->update([
                'es_sin_cargo' => $esSinCargo,
                'estado_financiero' => $nuevoEstadoFin,
                'estado_tecnico' => 'Preparada para Devolución',
            ]);

            $intervencion = $this->obtenerIntervencionActiva($repBloqueada);
            if ($intervencion) {
                $intervencion->update([
                    'fecha_fin' => now(),
                    'observaciones_cierre' => "Equipo verificado y cerrado para devolución sin reparación:\n" . trim($observacionesDevolucion),
                ]);
            }
        });
    }

    /**
     * Vincula un número de serie y etiqueta WebP a una línea de repuesto serializado aprobado en la reparación.
     */
    public function asignarSerieRepuesto(
        Usuario $tecnico,
        Reparacion $reparacion,
        DetalleRepuestoRep $detalleRepuesto,
        string $numeroSerie,
        UploadedFile $fotoEtiqueta
    ): void {
        $snLimpio = strtoupper(trim($numeroSerie));
        if ($snLimpio === '') {
            throw new DomainException('Ingresa un número de serie válido.');
        }

        DB::transaction(function () use ($tecnico, $reparacion, $detalleRepuesto, $snLimpio, $fotoEtiqueta): void {
            $repBloqueada = $this->bloquearYValidarTecnico($tecnico, $reparacion, ['En Reparación', 'Control de Calidad']);

            $detBloqueado = DetalleRepuestoRep::with(['presupuesto', 'producto'])
                ->where('id_detalle', $detalleRepuesto->id_detalle)
                ->lockForUpdate()
                ->firstOrFail();

            if (
                $detBloqueado->presupuesto?->codigo_rep !== $repBloqueada->codigo_rep
                || $detBloqueado->presupuesto?->estado !== 'Aprobado'
            ) {
                throw new DomainException('Este repuesto no pertenece a un presupuesto aprobado de la reparación.');
            }

            $unidad = UnidadSerializada::where('numero_serie', $snLimpio)->lockForUpdate()->first();
            if ($unidad === null || $unidad->sku !== $detBloqueado->sku) {
                throw new DomainException("El S/N {$snLimpio} no existe en almacén para el SKU {$detBloqueado->sku}.");
            }

            if (
                $unidad->codigo_ord !== null
                || ($unidad->codigo_rep !== null && $unidad->codigo_rep !== $repBloqueada->codigo_rep)
                || $unidad->codigo_rma !== null
                || in_array($unidad->estado, ['Vendida/Instalada', 'En Cuarentena', 'En Gestión con Proveedor', 'Reemplazada'], true)
            ) {
                throw new DomainException("El S/N {$snLimpio} no se encuentra disponible (estado: {$unidad->estado}).");
            }

            $webp = $this->imagenWebpService->procesarYGuardar($fotoEtiqueta, strtolower($repBloqueada->codigo_rep));

            EvidenciaFotografica::create([
                'tipo_origen' => 'REP',
                'codigo_origen' => $repBloqueada->codigo_rep,
                'tipo_foto' => 'Etiqueta S/N',
                'ruta_archivo_webp' => $webp['ruta_archivo_webp'],
                'peso_kb' => $webp['peso_kb'],
                'fecha_hora' => now(),
            ]);

            $unidad->update([
                'codigo_rep' => $repBloqueada->codigo_rep,
                'url_foto_etiqueta' => $webp['ruta_archivo_webp'],
                'estado' => $repBloqueada->estado_financiero === 'Pagada' ? 'Vendida/Instalada' : 'Reservada',
            ]);

            $detBloqueado->update([
                'numero_serie_asignado' => $snLimpio,
            ]);
        });
    }

    public function subirFotoTrabajo(Usuario $tecnico, Reparacion $reparacion, UploadedFile $foto): EvidenciaFotografica
    {
        return DB::transaction(function () use ($tecnico, $reparacion, $foto): EvidenciaFotografica {
            $repBloqueada = $this->bloquearYValidarTecnico(
                $tecnico,
                $reparacion,
                ['En Diagnóstico', 'En Reparación', 'Control de Calidad']
            );

            $webp = $this->imagenWebpService->procesarYGuardar($foto, strtolower($repBloqueada->codigo_rep));

            return EvidenciaFotografica::create([
                'tipo_origen' => 'REP',
                'codigo_origen' => $repBloqueada->codigo_rep,
                'tipo_foto' => 'Instalación/Trabajo',
                'ruta_archivo_webp' => $webp['ruta_archivo_webp'],
                'peso_kb' => $webp['peso_kb'],
                'fecha_hora' => now(),
            ]);
        });
    }

    public function guardarAvanceYCalidad(Usuario $tecnico, Reparacion $reparacion, array $datos): void
    {
        DB::transaction(function () use ($tecnico, $reparacion, $datos): void {
            $repBloqueada = $this->bloquearYValidarTecnico($tecnico, $reparacion, ['En Reparación', 'Control de Calidad']);

            $nuevaFase = $datos['estado_tecnico'] ?? $repBloqueada->estado_tecnico;
            if (! in_array($nuevaFase, ['En Reparación', 'Control de Calidad'], true)) {
                throw new DomainException('Fase técnica seleccionada no válida.');
            }

            $intervencion = $this->obtenerIntervencionActiva($repBloqueada);

            $checklistNormalizado = $intervencion?->checklist_calidad_json ?? [];
            if (array_key_exists('checklist', $datos)) {
                $checklistNormalizado = [];
                $enviados = (array) ($datos['checklist'] ?? []);
                foreach (array_keys(self::CHECKLIST_ITEMS_REP) as $clave) {
                    $checklistNormalizado[$clave] = ! empty($enviados[$clave]);
                }
            }

            $resultadoCalidad = array_key_exists('resultado_calidad', $datos)
                ? ($datos['resultado_calidad'] ?: null)
                : ($intervencion?->resultado_calidad ?? null);

            if ($resultadoCalidad === 'Control Aprobado') {
                $todosOk = count($checklistNormalizado) === count(self::CHECKLIST_ITEMS_REP)
                    && collect(array_keys(self::CHECKLIST_ITEMS_REP))->every(
                        fn (string $clave) => ! empty($checklistNormalizado[$clave])
                    );
                if (! $todosOk) {
                    throw new DomainException('Debes marcar las 4 pruebas obligatorias de Control de Calidad para aprobar y finalizar.');
                }
            }

            $repBloqueada->update([
                'estado_tecnico' => $nuevaFase,
            ]);

            if ($intervencion) {
                $actualizacion = [
                    'checklist_calidad_json' => $checklistNormalizado,
                    'resultado_calidad' => $resultadoCalidad,
                ];

                if (array_key_exists('actividades_realizadas', $datos)) {
                    $actualizacion['actividades_realizadas'] = $datos['actividades_realizadas'];
                }
                if (array_key_exists('programas_instalados', $datos)) {
                    $actualizacion['programas_instalados'] = $datos['programas_instalados'];
                }
                if (array_key_exists('incidencias', $datos)) {
                    $actualizacion['incidencias'] = $datos['incidencias'];
                }
                if (array_key_exists('observaciones_cierre', $datos)) {
                    $actualizacion['observaciones_cierre'] = trim((string) ($datos['observaciones_cierre'] ?? '')) ?: null;
                }

                $intervencion->update($actualizacion);
            }
        });
    }

    /**
     * Finaliza el trabajo de reparación cambiando estado_tecnico = 'Lista para Entrega' (RN-12).
     */
    public function finalizarReparacion(
        Usuario $tecnico,
        Reparacion $reparacion,
        ?string $observacionesCierre = null
    ): void {
        DB::transaction(function () use ($tecnico, $reparacion, $observacionesCierre): void {
            $repBloqueada = $this->bloquearYValidarTecnico($tecnico, $reparacion, ['En Reparación', 'Control de Calidad']);

            // Verificar que no haya ningún presupuesto pendiente de decisión
            $tienePresPendiente = PresupuestoRep::where('codigo_rep', $repBloqueada->codigo_rep)
                ->where('estado', 'Pendiente de Autorización')
                ->exists();
            if ($tienePresPendiente) {
                throw new DomainException('Existe una versión de presupuesto pendiente de autorización del cliente.');
            }

            // Verificar que todos los repuestos serializados aprobados tengan S/N asignado
            $faltanSeries = DetalleRepuestoRep::whereHas('presupuesto', function ($q) use ($repBloqueada) {
                $q->where('codigo_rep', $repBloqueada->codigo_rep)->where('estado', 'Aprobado');
            })
                ->whereHas('producto', fn ($pq) => $pq->where('requiere_serie', true))
                ->whereNull('numero_serie_asignado')
                ->exists();

            if ($faltanSeries) {
                throw new DomainException('Faltan números de serie y etiquetas WebP por asignar en los repuestos utilizados.');
            }

            $intervencion = $this->obtenerIntervencionActiva($repBloqueada);
            if (! $intervencion || $intervencion->resultado_calidad !== 'Control Aprobado') {
                throw new DomainException('La reparación debe contar con dictamen «Control Aprobado» antes de finalizar.');
            }

            // Determinar estado financiero sin alterar estado_entrega (RN-12)
            if ($repBloqueada->es_sin_cargo) {
                $estadoFin = 'Sin Cargo';
            } else {
                $totalAprobado = (float) PresupuestoRep::where('codigo_rep', $repBloqueada->codigo_rep)
                    ->where('estado', 'Aprobado')
                    ->sum('total_bs');
                $abonado = (float) CobroPago::where('codigo_rep', $repBloqueada->codigo_rep)
                    ->where('tipo_operacion', '!=', 'Reembolso')
                    ->sum('total_consolidado_bs');

                $estadoFin = $abonado >= ($totalAprobado - 0.05)
                    ? 'Pagada'
                    : ($abonado > 0 ? 'Anticipo Recibido' : 'Pendiente de Cobro');
            }

            $repBloqueada->update([
                'estado_tecnico' => 'Lista para Entrega',
                'estado_financiero' => $estadoFin,
            ]);

            $intervencion->update([
                'fecha_fin' => now(),
                'observaciones_cierre' => $observacionesCierre ? trim($observacionesCierre) : $intervencion->observaciones_cierre,
            ]);
        });
    }

    /**
     * Si una REP sin cargo tenía solicitudes AUT de Consumo Interno y ya fueron ejecutadas por Admin, permite pasar a En Reparación.
     */
    public function reanudarSinCargoConAutAprobada(Usuario $tecnico, Reparacion $reparacion): void
    {
        DB::transaction(function () use ($tecnico, $reparacion): void {
            $repBloqueada = $this->bloquearYValidarTecnico($tecnico, $reparacion, ['Pendiente de Autorización']);

            if (! $repBloqueada->es_sin_cargo) {
                throw new DomainException('Esta orden no es un servicio gratuito con consumo interno.');
            }

            $pendientes = AutorizacionExcepcional::where('tipo_operacion', 'Consumo interno')
                ->where('documento_origen', $repBloqueada->codigo_rep)
                ->where('estado', 'Pendiente')
                ->exists();

            if ($pendientes) {
                throw new DomainException('Aún existen solicitudes AUT de consumo interno pendientes de resolución del Administrador.');
            }

            $rechazadas = AutorizacionExcepcional::where('tipo_operacion', 'Consumo interno')
                ->where('documento_origen', $repBloqueada->codigo_rep)
                ->where('estado', 'Rechazada')
                ->exists();

            if ($rechazadas) {
                throw new DomainException('Una solicitud AUT de consumo interno fue rechazada. Evalúa nuevamente el diagnóstico.');
            }

            $repBloqueada->update([
                'estado_tecnico' => 'En Reparación',
            ]);
        });
    }

    private function bloquearYValidarTecnico(Usuario $tecnico, Reparacion $reparacion, array $estadosPermitidos): Reparacion
    {
        $rep = Reparacion::where('codigo_rep', $reparacion->codigo_rep)
            ->lockForUpdate()
            ->firstOrFail();

        if ((int) $rep->id_tecnico !== (int) $tecnico->id_usuario) {
            throw new DomainException('Solo el técnico asignado a esta orden REP puede registrar esta operación.');
        }

        if (! in_array($rep->estado_tecnico, $estadosPermitidos, true)) {
            throw new DomainException("Operación no permitida en el estado técnico actual ({$rep->estado_tecnico}).");
        }

        return $rep;
    }
}
