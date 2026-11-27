<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DetalleCompra extends Model
{
    protected $table = 'detalle_compra';

    protected $primaryKey = 'id_detalle';

    protected $fillable = [
        'codigo_com',
        'sku',
        'cantidad_adquirida',
        'cantidad_recibida',
        'moneda',
        'costo_unitario',
    ];

    protected function casts(): array
    {
        return [
            'cantidad_adquirida' => 'integer',
            'cantidad_recibida' => 'integer',
            'costo_unitario' => 'decimal:2',
        ];
    }

    public function compra(): BelongsTo
    {
        return $this->belongsTo(Compra::class, 'codigo_com', 'codigo_com');
    }

    public function producto(): BelongsTo
    {
        return $this->belongsTo(Producto::class, 'sku', 'sku');
    }
}
