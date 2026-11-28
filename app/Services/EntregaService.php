<?php

namespace App\Services;

use App\Models\EntregaActa;
use App\Models\EvidenciaFotografica;
use App\Models\GarantiaRma;
use App\Models\OrdenMaestra;
use App\Models\Producto;
use App\Models\Reparacion;
use App\Models\UnidadSerializada;
use App\Models\Usuario;
use DomainException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;

class EntregaService
{
    public function __construct(
        private readonly ImagenWebpService $imagenWebpService,
        private readonly BitacoraService $bitacoraService
    ) {}

    /**
     * Evalúa por qué un documento está listo o bloqueado para entrega en mostrador (CU-19 flujos 4a y 4b).
     *
     * @return array{habilitado: bool, motivo: string}
     */
    public function diagnosticarEstadoEntrega(string $tipo, string $codigo): array
    {
        $tipo = strtoupper($tipo);
        $codigo = strtoupper(trim($codigo));

        if ($tipo === 'ORD') {
            $ord = OrdenMaestra::where('codigo_ord', $codigo)->first();
            if (! $ord) {
                return ['habilitado' => false, 'motivo' => "No existe la orden {$codigo}."];
            }
            if ($ord->estado_entrega === 'Entregada') {
                return ['habilitado' => false, 'motivo' => "La orden {$codigo} ya fue entregada previamente."];
            }
            if ($ord->estado_financiero !== 'Pagada') {
                return [
                    'habilitado' => false,
                    'motivo' => "Bloqueo financiero (CU-19 flujo 4a): la orden tiene estado «{$ord->estado_financiero}» (Saldo: \$us {$ord->saldo_pendiente_usd}). Debe liquidarse al 100% en Caja.",
                ];
            }
            if ($ord->tipo_orden === 'Ensamblaje' && $ord->estado_tecnico !== 'Lista para Entrega') {
                return [
                    'habilitado' => false,
                    'motivo' => "Bloqueo técnico (CU-19 flujo 4b): el ensamblaje aún está en estado «{$ord->estado_tecnico}» en Taller.",
                ];
            }

            return ['habilitado' => true, 'motivo' => 'Lista para entrega en mostrador.'];
        }

        if ($tipo === 'REP') {
            $rep = Reparacion::where('codigo_rep', $codigo)->first();
            if (! $rep) {
                return ['habilitado' => false, 'motivo' => "No existe la reparación {$codigo}."];
            }
            if ($rep->estado_entrega !== 'Pendiente') {
                return ['habilitado' => false, 'motivo' => "La reparación {$codigo} ya registra entrega ({$rep->estado_entrega})."];
            }
            if (! in_array($rep->estado_tecnico, ['Lista para Entrega', 'Preparada para Devolución'], true)) {
                return [
                    'habilitado' => false,
                    'motivo' => "Bloqueo técnico (flujo 4b): el equipo continúa en Taller con estado «{$rep->estado_tecnico}».",
                ];
            }
            if (! in_array($rep->estado_financiero, ['Pagada', 'Sin Cargo'], true)) {
                return [
                    'habilitado' => false,
                    'motivo' => "Bloqueo financiero (flujo 4a): estado financiero «{$rep->estado_financiero}». Debe cobrarse en Caja antes de entregar.",
                ];
            }

            return ['habilitado' => true, 'motivo' => 'Lista para entrega / devolución en mostrador.'];
        }

        if ($tipo === 'RMA') {
            $rma = GarantiaRma::with('entregasActas')->where('codigo_rma', $codigo)->first();
            if (! $rma) {
                return ['habilitado' => false, 'motivo' => "No existe el expediente {$codigo}."];
            }
            if ($rma->origen !== 'Devolución de Cliente') {
                return ['habilitado' => false, 'motivo' => 'Este expediente corresponde a Stock Propio de almacén, no a cliente.'];
            }
            if ($rma->entregasActas->isNotEmpty()) {
                return ['habilitado' => false, 'motivo' => "El expediente {$codigo} ya cuenta con acta de entrega registrada."];
            }
            if ($rma->tipo_resolucion === 'Nota de Crédito') {
                return ['habilitado' => false, 'motivo' => 'Resuelto mediante Nota de Crédito (corresponde reembolso en Caja, no entrega física).'];
            }
            if ($rma->estado !== 'Resuelto') {
                return ['habilitado' => false, 'motivo' => "El expediente RMA aún está «{$rma->estado}»."];
            }

            return ['habilitado' => true, 'motivo' => 'Resuelto y listo para entrega física al cliente.'];
        }

        return ['habilitado' => false, 'motivo' => 'Tipo de documento desconocido.'];
    }

    public function generarUrlMovilEntrega(OrdenMaestra $orden, Usuario $asesor): string
    {
        return URL::temporarySignedRoute(
            'preventa.entregas.ord.movil',
            now()->addMinutes(30),
            [
                'orden' => $orden->codigo_ord,
                'asesor' => $asesor->id_usuario,
            ]
        );
    }

    /**
     * Calcula el progreso de S/N + fotos WebP para órdenes de Venta Directa con ítems serializados (RF-07.4 / RN-01).
     */
    public function calcularProgresoSeriesVentaDirecta(OrdenMaestra $orden): array
    {
        $orden->loadMissing('detalles.producto');

        $asignadas = UnidadSerializada::where('codigo_ord', $orden->codigo_ord)
            ->orderBy('id_unidad')
            ->get()
            ->groupBy('sku');

        $totalReq = 0;
        $totalReg = 0;
        $items = [];

        foreach ($orden->detalles as $det) {
            $reqSerie = (bool) $det->producto?->requiere_serie;
            $cant = (int) $det->cantidad;
            $regs = collect();

            if ($reqSerie) {
                $totalReq += $cant;
                $regs = ($asignadas->get($det->sku) ?? collect())
                    ->filter(fn (UnidadSerializada $u) => ! empty($u->url_foto_etiqueta))
                    ->values();
                $totalReg += min($cant, $regs->count());
            }

            $items[] = [
                'sku' => $det->sku,
                'nombre' => $det->producto?->nombre ?? $det->sku,
                'marca' => $det->producto?->marca ?? '',
                'requiere_serie' => $reqSerie,
                'cantidad_requerida' => $cant,
                'unidades_registradas' => $regs->all(),
                'pendientes' => $reqSerie ? max(0, $cant - $regs->count()) : 0,
            ];
        }

        return [
            'total_requeridos' => $totalReq,
            'total_registrados' => $totalReg,
            'completo' => $totalReg >= $totalReq,
            'items' => $items,
        ];
    }

    /**
     * RF-07.4 / RN-01: Registra S/N + foto WebP (< 500 KB) en Ventas Directas pagadas antes de confirmar entrega.
     */
    public function registrarSerieVentaDirecta(
        OrdenMaestra $orden,
        string $sku,
        string $numeroSerie,
        UploadedFile $fotoEtiqueta
    ): UnidadSerializada {
        $snLimpio = strtoupper(trim($numeroSerie));
        if ($snLimpio === '') {
            throw new DomainException('Escanea o ingresa un número de serie válido.');
        }

        return DB::transaction(function () use ($orden, $sku, $snLimpio, $fotoEtiqueta): UnidadSerializada {
            $ordBloqueada = OrdenMaestra::with('detalles.producto')
                ->where('codigo_ord', $orden->codigo_ord)
                ->lockForUpdate()
                ->firstOrFail();

            if ($ordBloqueada->estado_financiero !== 'Pagada' || $ordBloqueada->estado_entrega !== 'Pendiente') {
                throw new DomainException('Solo se pueden vincular series de despacho en órdenes Pagadas pendientes de entrega.');
            }

            $detalle = $ordBloqueada->detalles->firstWhere('sku', $sku);
            if (! $detalle || ! $detalle->producto?->requiere_serie) {
                throw new DomainException("El SKU {$sku} no requiere número de serie en esta orden.");
            }

            $unidad = UnidadSerializada::where('numero_serie', $snLimpio)->lockForUpdate()->first();
            if (! $unidad || $unidad->sku !== $sku) {
                throw new DomainException("El S/N {$snLimpio} no existe en almacén para el producto {$sku}.");
            }

            if (
                ($unidad->codigo_ord !== null && $unidad->codigo_ord !== $ordBloqueada->codigo_ord)
                || $unidad->codigo_rep !== null
                || $unidad->codigo_rma !== null
                || in_array($unidad->estado, ['En Cuarentena', 'En Gestión con Proveedor', 'Reemplazada'], true)
                || ($unidad->estado === 'Vendida/Instalada' && $unidad->codigo_ord !== $ordBloqueada->codigo_ord)
            ) {
                throw new DomainException("El S/N {$snLimpio} no está disponible para entrega (estado: {$unidad->estado}).");
            }

            if ($unidad->codigo_ord !== $ordBloqueada->codigo_ord) {
                $yaAsignadas = UnidadSerializada::where('codigo_ord', $ordBloqueada->codigo_ord)
                    ->where('sku', $sku)
                    ->whereNotNull('url_foto_etiqueta')
                    ->count();

                if ($yaAsignadas >= (int) $detalle->cantidad) {
                    throw new DomainException("Ya se completaron las {$detalle->cantidad} series requeridas para {$sku}.");
                }
            }

            $webp = $this->imagenWebpService->procesarYGuardar($fotoEtiqueta, strtolower($ordBloqueada->codigo_ord));

            EvidenciaFotografica::create([
                'tipo_origen' => 'ORD',
                'codigo_origen' => $ordBloqueada->codigo_ord,
                'tipo_foto' => 'Etiqueta S/N',
                'ruta_archivo_webp' => $webp['ruta_archivo_webp'],
                'peso_kb' => $webp['peso_kb'],
                'fecha_hora' => now(),
            ]);

            $unidad->update([
                'codigo_ord' => $ordBloqueada->codigo_ord,
                'url_foto_etiqueta' => $webp['ruta_archivo_webp'],
                'estado' => 'Vendida/Instalada',
            ]);

            return $unidad;
        });
    }

    /**
     * CU-19: Confirma la entrega física de una Orden Maestra (jamás ejecuta CU-08 ni altera estado_financiero).
     */
    public function confirmarEntregaOrden(
        Usuario $asesor,
        OrdenMaestra $orden,
        string $receptorNombre,
        string $receptorCi,
        string $tipoReceptor = 'Titular',
        ?string $observaciones = null
    ): EntregaActa {
        return DB::transaction(function () use ($asesor, $orden, $receptorNombre, $receptorCi, $tipoReceptor, $observaciones): EntregaActa {
            $ordBloqueada = OrdenMaestra::with('detalles.producto')
                ->where('codigo_ord', $orden->codigo_ord)
                ->lockForUpdate()
                ->firstOrFail();

            if ($ordBloqueada->estado_entrega !== 'Pendiente') {
                throw new DomainException("La orden {$ordBloqueada->codigo_ord} ya fue entregada.");
            }

            if ($ordBloqueada->estado_financiero !== 'Pagada') {
                throw new DomainException('No se puede registrar la entrega: la orden tiene saldo pendiente en Caja.');
            }

            if ($ordBloqueada->tipo_orden === 'Ensamblaje' && $ordBloqueada->estado_tecnico !== 'Lista para Entrega') {
                throw new DomainException('No se puede registrar la entrega: el ensamblaje aún no está en estado «Lista para Entrega».');
            }

            $progreso = $this->calcularProgresoSeriesVentaDirecta($ordBloqueada);
            if (! $progreso['completo']) {
                throw new DomainException('Faltan números de serie y fotografías de etiqueta WebP por registrar antes de confirmar la entrega (RN-01).');
            }

            // Asegurar que todas las unidades vinculadas queden en estado Vendida/Instalada
            UnidadSerializada::where('codigo_ord', $ordBloqueada->codigo_ord)
                ->update(['estado' => 'Vendida/Instalada']);

            $acta = EntregaActa::create([
                'codigo_ord' => $ordBloqueada->codigo_ord,
                'id_asesor' => $asesor->id_usuario,
                'fecha_hora' => now(),
                'receptor_nombre' => trim($receptorNombre),
                'receptor_ci' => trim($receptorCi),
                'tipo_receptor' => $tipoReceptor,
                'tipo_acta' => 'Entrega Comercial/Técnica',
                'observaciones' => $observaciones !== null && trim($observaciones) !== '' ? trim($observaciones) : null,
            ]);

            $ordBloqueada->update([
                'estado_entrega' => 'Entregada',
            ]);

            return $acta;
        });
    }

    /**
     * CU-19: Confirma entrega o devolución de una Reparación (REP).
     */
    public function confirmarEntregaReparacion(
        Usuario $asesor,
        Reparacion $reparacion,
        string $receptorNombre,
        string $receptorCi,
        string $tipoReceptor = 'Titular',
        ?string $observaciones = null
    ): EntregaActa {
        return DB::transaction(function () use ($asesor, $reparacion, $receptorNombre, $receptorCi, $tipoReceptor, $observaciones): EntregaActa {
            $repBloqueada = Reparacion::where('codigo_rep', $reparacion->codigo_rep)
                ->lockForUpdate()
                ->firstOrFail();

            if ($repBloqueada->estado_entrega !== 'Pendiente') {
                throw new DomainException("La reparación {$repBloqueada->codigo_rep} ya fue entregada.");
            }

            if (! in_array($repBloqueada->estado_financiero, ['Pagada', 'Sin Cargo'], true)) {
                throw new DomainException('No se puede entregar el equipo: existe saldo pendiente en Caja.');
            }

            if ($repBloqueada->estado_tecnico === 'Lista para Entrega') {
                $tipoActa = 'Entrega Comercial/Técnica';
                $nuevoEstadoEntrega = 'Entregada';
            } elseif ($repBloqueada->estado_tecnico === 'Preparada para Devolución') {
                $tipoActa = 'Devolución sin Reparación';
                $nuevoEstadoEntrega = 'Devuelto sin Reparación';
            } else {
                throw new DomainException("El equipo no está listo en Taller (estado actual: {$repBloqueada->estado_tecnico}).");
            }

            UnidadSerializada::where('codigo_rep', $repBloqueada->codigo_rep)
                ->update(['estado' => 'Vendida/Instalada']);

            $acta = EntregaActa::create([
                'codigo_rep' => $repBloqueada->codigo_rep,
                'id_asesor' => $asesor->id_usuario,
                'fecha_hora' => now(),
                'receptor_nombre' => trim($receptorNombre),
                'receptor_ci' => trim($receptorCi),
                'tipo_receptor' => $tipoReceptor,
                'tipo_acta' => $tipoActa,
                'observaciones' => $observaciones !== null && trim($observaciones) !== '' ? trim($observaciones) : null,
            ]);

            $repBloqueada->update([
                'estado_entrega' => $nuevoEstadoEntrega,
            ]);

            return $acta;
        });
    }

    /**
     * CU-19: Confirma la entrega física de una Garantía RMA resuelta al cliente.
     */
    public function confirmarEntregaRma(
        Usuario $asesor,
        GarantiaRma $rma,
        string $receptorNombre,
        string $receptorCi,
        string $tipoReceptor = 'Titular',
        ?string $observaciones = null
    ): EntregaActa {
        return DB::transaction(function () use ($asesor, $rma, $receptorNombre, $receptorCi, $tipoReceptor, $observaciones): EntregaActa {
            $rmaBloqueado = GarantiaRma::where('codigo_rma', $rma->codigo_rma)
                ->lockForUpdate()
                ->firstOrFail();

            if ($rmaBloqueado->origen !== 'Devolución de Cliente' || $rmaBloqueado->estado !== 'Resuelto') {
                throw new DomainException("El expediente {$rmaBloqueado->codigo_rma} no está habilitado para entrega a cliente.");
            }

            if (EntregaActa::where('codigo_rma', $rmaBloqueado->codigo_rma)->exists()) {
                throw new DomainException("Ya se emitió el acta de entrega para {$rmaBloqueado->codigo_rma}.");
            }

            // Flujo 4f / RN-12: si es devolución sin solución favorable de unidad en cuarentena, restar 1 de stock_cuarentena sin sumar a stock_fisico
            if ($rmaBloqueado->tipo_resolucion === 'Devolución sin solución favorable') {
                $producto = Producto::where('sku', $rmaBloqueado->sku)->lockForUpdate()->firstOrFail();
                $fisicoActual = (int) $producto->stock_fisico;

                $producto->update([
                    'stock_cuarentena' => max(0, (int) $producto->stock_cuarentena - 1),
                ]);

                UnidadSerializada::where('numero_serie', $rmaBloqueado->numero_serie_defectuoso)
                    ->where('codigo_rma', $rmaBloqueado->codigo_rma)
                    ->update(['estado' => 'Vendida/Instalada']);

                $this->bitacoraService->registrar(
                    usuario: $asesor,
                    tipoMovimiento: 'Cuarentena RMA',
                    sku: $producto->sku,
                    cantidadVariacion: 0,
                    stockFisicoAnterior: $fisicoActual,
                    stockFisicoNuevo: $fisicoActual,
                    documentoOrigen: $rmaBloqueado->codigo_rma,
                    justificacion: "Salida de custodia de cuarentena RMA ({$rmaBloqueado->codigo_rma}) por devolución física sin solución favorable al cliente (CU-19)."
                );
            }

            return EntregaActa::create([
                'codigo_rma' => $rmaBloqueado->codigo_rma,
                'id_asesor' => $asesor->id_usuario,
                'fecha_hora' => now(),
                'receptor_nombre' => trim($receptorNombre),
                'receptor_ci' => trim($receptorCi),
                'tipo_receptor' => $tipoReceptor,
                'tipo_acta' => 'Entrega Garantía RMA',
                'observaciones' => $observaciones !== null && trim($observaciones) !== '' ? trim($observaciones) : null,
            ]);
        });
    }
}
