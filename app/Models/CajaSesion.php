<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CajaSesion extends Model
{
    protected $table = 'caja_sesion';

    protected $primaryKey = 'id_sesion';

    protected $fillable = [
        'id_cajero',
        'fecha',
        'hora_apertura',
        'hora_cierre',
        'monto_inicial_bob',
        'monto_inicial_usd',
        'total_ingresos_bs',
        'total_egresos_reembolsos_bs',
        'efectivo_declarado_bob',
        'efectivo_declarado_usd',
        'diferencia_bob',
        'diferencia_usd',
        'justificacion_descuadre',
        'estado',
    ];

    protected function casts(): array
    {
        return [
            'fecha' => 'date',
            'monto_inicial_bob' => 'decimal:2',
            'monto_inicial_usd' => 'decimal:2',
            'total_ingresos_bs' => 'decimal:2',
            'total_egresos_reembolsos_bs' => 'decimal:2',
            'efectivo_declarado_bob' => 'decimal:2',
            'efectivo_declarado_usd' => 'decimal:2',
            'diferencia_bob' => 'decimal:2',
            'diferencia_usd' => 'decimal:2',
        ];
    }

    public function cajero(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'id_cajero', 'id_usuario');
    }

    public function cobrosPagos(): HasMany
    {
        return $this->hasMany(CobroPago::class, 'id_sesion', 'id_sesion');
    }
}
