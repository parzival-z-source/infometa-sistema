<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DetalleRepuestoRep extends Model
{
    protected $table = 'detalle_repuesto_rep';

    protected $primaryKey = 'id_detalle';

    protected $fillable = [
        'id_presupuesto',
        'sku',
        'cantidad',
        'precio_unitario_bs',
        'numero_serie_asignado',
    ];

    protected function casts(): array
    {
        return [
            'cantidad' => 'integer',
            'precio_unitario_bs' => 'decimal:2',
        ];
    }

    public function presupuesto(): BelongsTo
    {
        return $this->belongsTo(PresupuestoRep::class, 'id_presupuesto', 'id_presupuesto');
    }

    public function producto(): BelongsTo
    {
        return $this->belongsTo(Producto::class, 'sku', 'sku');
    }
}
