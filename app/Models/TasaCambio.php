<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TasaCambio extends Model
{
    protected $table = 'tasa_cambio';

    protected $primaryKey = 'id_tasa';

    protected $fillable = [
        'id_usuario_admin',
        'fecha',
        'hora_registro',
        'tasa_usd',
        'tasa_usdt',
        'plazo_reserva_minutos',
        'estado',
    ];

    protected function casts(): array
    {
        return [
            'fecha' => 'date',
            'tasa_usd' => 'decimal:2',
            'tasa_usdt' => 'decimal:2',
            'plazo_reserva_minutos' => 'integer',
        ];
    }

    public function administrador(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'id_usuario_admin', 'id_usuario');
    }
}
