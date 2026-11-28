<?php

namespace App\Services;

use App\Models\AutorizacionExcepcional;
use App\Models\Producto;
use App\Models\Reparacion;
use App\Models\Usuario;
use DomainException;
use Illuminate\Support\Facades\DB;

class AutorizacionService
{
    public function __construct(
        private readonly BitacoraService $bitacoraService
    ) {}

    /**
     * CU-21: Aprueba o rechaza una autorización excepcional en estado Pendiente bajo ACID.
     * Diferencia estrictamente 'Aprobada Pendiente' de 'Ejecutada' para impedir reutilización.
     */
    public function resolver(
        Usuario $admin,
        AutorizacionExcepcional $autorizacion,
        string $accion,
        string $justificacionDecision
    ): AutorizacionExcepcional {
        $justLimpia = trim($justificacionDecision);
        if (mb_strlen($justLimpia) < 5) {
            throw new DomainException('Debes registrar una justificación de decisión de al menos 5 caracteres.');
        }

        if (! in_array($accion, ['aprobar', 'rechazar'], true)) {
            throw new DomainException('Acción de resolución no válida.');
        }

        return DB::transaction(function () use ($admin, $autorizacion, $accion, $justLimpia): AutorizacionExcepcional {
            $autBloqueada = AutorizacionExcepcional::where('codigo_aut', $autorizacion->codigo_aut)
                ->lockForUpdate()
                ->firstOrFail();

            // CU-21 flujo 7a: prohibido resolver o reutilizar una AUT que ya no esté Pendiente
            if ($autBloqueada->estado !== 'Pendiente') {
                throw new DomainException(
                    "La autorización {$autBloqueada->codigo_aut} ya fue procesada previamente ({$autBloqueada->estado}) y no puede modificarse."
                );
            }

            if ($accion === 'rechazar') {
                $autBloqueada->update([
                    'estado' => 'Rechazada',
                    'id_admin_resolutor' => $admin->id_usuario,
                    'justificacion_decision' => $justLimpia,
                    'fecha_resolucion' => now(),
                ]);

                return $autBloqueada->fresh(['solicitante', 'administradorResolutor', 'producto']);
            }

            // APROBACIÓN SEGÚN TIPO DE OPERACIÓN
            switch ($autBloqueada->tipo_operacion) {
                case 'Ajuste de inventario':
                    $this->ejecutarAjusteInventario($admin, $autBloqueada, $justLimpia);
                    $nuevoEstado = 'Ejecutada';
                    break;

                case 'Consumo interno':
                    $this->ejecutarConsumoInterno($admin, $autBloqueada, $justLimpia);
                    $nuevoEstado = 'Ejecutada';
                    break;

                case 'Reembolso':
                    // Queda Aprobada Pendiente para ejecución única en Caja (CU-07)
                    $nuevoEstado = 'Aprobada Pendiente';
                    break;

                case 'Reemplazo RMA':
                    // Queda Aprobada Pendiente para ejecución única al asignar la serie sustituta en RMA (CU-12)
                    $nuevoEstado = 'Aprobada Pendiente';
                    break;

                default:
                    throw new DomainException("Tipo de operación no soportado: {$autBloqueada->tipo_operacion}");
            }

            $autBloqueada->update([
                'estado' => $nuevoEstado,
                'id_admin_resolutor' => $admin->id_usuario,
                'justificacion_decision' => $justLimpia,
                'fecha_resolucion' => now(),
            ]);

            return $autBloqueada->fresh(['solicitante', 'administradorResolutor', 'producto']);
        });
    }

    private function ejecutarAjusteInventario(
        Usuario $admin,
        AutorizacionExcepcional $aut,
        string $justificacionDecision
    ): void {
        if (! $aut->sku) {
            throw new DomainException('La solicitud de ajuste no tiene un SKU asociado.');
        }

        $producto = Producto::where('sku', $aut->sku)->lockForUpdate()->firstOrFail();
        $variacion = (int) $aut->cantidad;
        $anterior = (int) $producto->stock_fisico;
        $nuevo = $anterior + $variacion;

        if ($nuevo < 0) {
            throw new DomainException(
                "No se puede aprobar el ajuste: dejaría el stock físico de {$producto->sku} en negativo ({$nuevo})."
            );
        }

        if ($nuevo < (int) $producto->stock_reservado) {
            throw new DomainException(
                "No se puede aprobar el ajuste: el nuevo stock físico ({$nuevo}) sería menor al stock reservado actual ({$producto->stock_reservado})."
            );
        }

        $producto->update([
            'stock_fisico' => $nuevo,
        ]);

        $this->bitacoraService->registrar(
            usuario: $admin,
            tipoMovimiento: 'Ajuste / Consumo Interno',
            sku: $producto->sku,
            cantidadVariacion: $variacion,
            stockFisicoAnterior: $anterior,
            stockFisicoNuevo: $nuevo,
            documentoOrigen: $aut->codigo_aut,
            justificacion: "Ajuste excepcional aprobado ({$aut->codigo_aut}): {$aut->justificacion_solicitud} | Decisión Admin: {$justificacionDecision}"
        );
    }

    private function ejecutarConsumoInterno(
        Usuario $admin,
        AutorizacionExcepcional $aut,
        string $justificacionDecision
    ): void {
        if (! $aut->sku) {
            throw new DomainException('La solicitud de consumo interno no especifica SKU.');
        }

        $producto = Producto::where('sku', $aut->sku)->lockForUpdate()->firstOrFail();
        $cantidad = abs((int) $aut->cantidad);

        if ($cantidad <= 0) {
            throw new DomainException('La cantidad de consumo interno debe ser mayor a 0.');
        }

        if ((int) $producto->stock_disponible < $cantidad || (int) $producto->stock_fisico < $cantidad) {
            throw new DomainException(
                "Stock disponible insuficiente en {$producto->sku} ({$producto->stock_disponible} < {$cantidad}) para ejecutar el consumo interno."
            );
        }

        $anterior = (int) $producto->stock_fisico;
        $nuevo = $anterior - $cantidad;

        // RN-03: Descuenta stock_fisico directamente sin ejecutar CU-08 ni generar ingresos en Caja
        $producto->update([
            'stock_fisico' => $nuevo,
        ]);

        $this->bitacoraService->registrar(
            usuario: $admin,
            tipoMovimiento: 'Ajuste / Consumo Interno',
            sku: $producto->sku,
            cantidadVariacion: -$cantidad,
            stockFisicoAnterior: $anterior,
            stockFisicoNuevo: $nuevo,
            documentoOrigen: $aut->documento_origen ?: $aut->codigo_aut,
            justificacion: "Consumo interno autorizado ({$aut->codigo_aut}) para {$aut->documento_origen}: {$justificacionDecision}"
        );

        // Si pertenece a una REP sin cargo y ya no quedan AUT pendientes ni rechazadas, habilitar paso a En Reparación
        if (str_starts_with($aut->documento_origen, 'REP-')) {
            $rep = Reparacion::where('codigo_rep', $aut->documento_origen)->lockForUpdate()->first();
            if ($rep && $rep->es_sin_cargo && $rep->estado_tecnico === 'Pendiente de Autorización') {
                $otrasBloqueantes = AutorizacionExcepcional::where('tipo_operacion', 'Consumo interno')
                    ->where('documento_origen', $rep->codigo_rep)
                    ->where('codigo_aut', '!=', $aut->codigo_aut)
                    ->whereIn('estado', ['Pendiente', 'Rechazada'])
                    ->exists();

                if (! $otrasBloqueantes) {
                    $rep->update(['estado_tecnico' => 'En Reparación']);
                }
            }
        }
    }
}
