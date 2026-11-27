<?php

namespace App\Services;

use App\Models\BitacoraAuditoria;
use App\Models\Usuario;

class BitacoraService
{
    /**
     * Registro INSERT ONLY e inmutable en bitacora_auditoria (RNF-08, RN-07).
     * Prohibido actualizar o eliminar registros de auditoría.
     */
    public function registrar(
        Usuario $usuario,
        string $tipoMovimiento,
        string $sku,
        int $cantidadVariacion,
        int $stockFisicoAnterior,
        int $stockFisicoNuevo,
        string $documentoOrigen,
        string $justificacion
    ): BitacoraAuditoria {
        $usuario->loadMissing('rol');

        return BitacoraAuditoria::create([
            'fecha_hora' => now(),
            'id_usuario' => $usuario->id_usuario,
            'rol_activo' => $usuario->rol?->nombre ?? 'Desconocido',
            'tipo_movimiento' => $tipoMovimiento,
            'sku' => $sku,
            'cantidad_variacion' => $cantidadVariacion,
            'stock_fisico_anterior' => $stockFisicoAnterior,
            'stock_fisico_nuevo' => $stockFisicoNuevo,
            'documento_origen' => $documentoOrigen,
            'justificacion' => trim($justificacion),
        ]);
    }
}
