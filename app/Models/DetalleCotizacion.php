<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DetalleCotizacion extends Model
{
    protected $table = 'detalle_cotizacion';

    protected $primaryKey = 'id_detalle';

    protected $fillable = [
        'codigo_cot',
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

    public function cotizacion(): BelongsTo
    {
        return $this->belongsTo(Cotizacion::class, 'codigo_cot', 'codigo_cot');
    }

    public function producto(): BelongsTo
    {
        return $this->belongsTo(Producto::class, 'sku', 'sku');
    }
}
