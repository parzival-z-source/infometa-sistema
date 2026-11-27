<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DetalleOrden extends Model
{
    protected $table = 'detalle_orden';

    protected $primaryKey = 'id_detalle';

    protected $fillable = [
        'codigo_ord',
        'sku',
        'cantidad',
        'precio_unitario_usd',
        'subtotal_usd',
    ];

    protected function casts(): array
    {
        return [
            'cantidad' => 'integer',
            'precio_unitario_usd' => 'decimal:2',
            'subtotal_usd' => 'decimal:2',
        ];
    }

    public function ordenMaestra(): BelongsTo
    {
        return $this->belongsTo(OrdenMaestra::class, 'codigo_ord', 'codigo_ord');
    }

    public function producto(): BelongsTo
    {
        return $this->belongsTo(Producto::class, 'sku', 'sku');
    }
}
