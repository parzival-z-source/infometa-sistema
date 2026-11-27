<?php

namespace App\Services;

use App\Models\TasaCambio;
use App\Models\Usuario;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use InvalidArgumentException;

class TasaCambioService
{
    /**
     * Obtiene la tasa registrada estrictamente para la fecha de hoy.
     */
    public function obtenerTasaHoy(): ?TasaCambio
    {
        return TasaCambio::with('administrador')
            ->whereDate('fecha', now()->toDateString())
            ->first();
    }

    /**
     * Obtiene la tasa vigente actual (prioriza la de hoy; si no existe, la más reciente).
     */
    public function obtenerTasaVigente(): ?TasaCambio
    {
        $hoy = $this->obtenerTasaHoy();

        if ($hoy !== null) {
            return $hoy;
        }

        return TasaCambio::with('administrador')
            ->orderByDesc('fecha')
            ->orderByDesc('id_tasa')
            ->first();
    }

    /**
     * Fija la tasa diaria de hoy o actualiza la existente exigiendo motivo de corrección (CU-14 flujo 4b).
     */
    public function fijarOActualizarTasa(
        Usuario $admin,
        float $tasaUsd,
        float $tasaUsdt,
        int $plazoReservaMinutos,
        ?string $motivoCorreccion = null
    ): TasaCambio {
        if ($tasaUsd <= 0 || $tasaUsdt <= 0 || $plazoReservaMinutos <= 0) {
            throw new InvalidArgumentException('Las tasas de cambio y el plazo de reserva deben ser mayores a 0.');
        }

        return DB::transaction(function () use ($admin, $tasaUsd, $tasaUsdt, $plazoReservaMinutos, $motivoCorreccion): TasaCambio {
            $hoy = now()->toDateString();

            // Marcar tasas de días anteriores como Histórico
            TasaCambio::whereDate('fecha', '<', $hoy)
                ->where('estado', 'Vigente · Bloqueada')
                ->update(['estado' => 'Histórico']);

            $existente = TasaCambio::whereDate('fecha', $hoy)->lockForUpdate()->first();

            if ($existente !== null) {
                $motivo = trim((string) $motivoCorreccion);
                if ($motivo === '') {
                    throw new InvalidArgumentException('Debe indicar un motivo de corrección para modificar la tasa bloqueada de hoy.');
                }

                $anterior = [
                    'tasa_usd' => $existente->tasa_usd,
                    'tasa_usdt' => $existente->tasa_usdt,
                    'plazo_reserva_minutos' => $existente->plazo_reserva_minutos,
                ];

                $existente->update([
                    'id_usuario_admin' => $admin->id_usuario,
                    'hora_registro' => now()->format('H:i:s'),
                    'tasa_usd' => number_format($tasaUsd, 2, '.', ''),
                    'tasa_usdt' => number_format($tasaUsdt, 2, '.', ''),
                    'plazo_reserva_minutos' => $plazoReservaMinutos,
                    'estado' => 'Vigente · Bloqueada',
                ]);

                Log::info('CU-14 Corrección de tasa de cambio diaria', [
                    'fecha' => $hoy,
                    'id_usuario_admin' => $admin->id_usuario,
                    'admin_correo' => $admin->correo,
                    'anterior' => $anterior,
                    'nuevo' => [
                        'tasa_usd' => $existente->tasa_usd,
                        'tasa_usdt' => $existente->tasa_usdt,
                        'plazo_reserva_minutos' => $existente->plazo_reserva_minutos,
                    ],
                    'motivo_correccion' => $motivo,
                ]);

                return $existente->fresh('administrador');
            }

            return TasaCambio::create([
                'id_usuario_admin' => $admin->id_usuario,
                'fecha' => $hoy,
                'hora_registro' => now()->format('H:i:s'),
                'tasa_usd' => number_format($tasaUsd, 2, '.', ''),
                'tasa_usdt' => number_format($tasaUsdt, 2, '.', ''),
                'plazo_reserva_minutos' => $plazoReservaMinutos,
                'estado' => 'Vigente · Bloqueada',
            ])->load('administrador');
        });
    }

    /**
     * Historial de fluctuación cambiaria del más reciente al más antiguo.
     */
    public function obtenerHistorial(): Collection
    {
        return TasaCambio::with('administrador')
            ->orderByDesc('fecha')
            ->orderByDesc('id_tasa')
            ->get();
    }
}
