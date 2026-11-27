<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DetalleIngreso extends Model
{
    protected $table = 'detalle_ingreso';

    protected $primaryKey = 'id_detalle';

    protected $fillable = [
        'codigo_ing',
        'sku',
        'cantidad_recibida',
    ];

    protected function casts(): array
    {
        return [
            'cantidad_recibida' => 'integer',
        ];
    }

    public function ingresoAlmacen(): BelongsTo
    {
        return $this->belongsTo(IngresoAlmacen::class, 'codigo_ing', 'codigo_ing');
    }

    public function producto(): BelongsTo
    {
        return $this->belongsTo(Producto::class, 'sku', 'sku');
    }
}
