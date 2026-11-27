<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UnidadSerializada extends Model
{
    protected $table = 'unidad_serializada';

    protected $primaryKey = 'id_unidad';

    protected $fillable = [
        'numero_serie',
        'sku',
        'estado',
        'codigo_ing',
        'codigo_ord',
        'codigo_rep',
        'codigo_rma',
        'url_foto_etiqueta',
    ];

    public function producto(): BelongsTo
    {
        return $this->belongsTo(Producto::class, 'sku', 'sku');
    }

    public function ingresoAlmacen(): BelongsTo
    {
        return $this->belongsTo(IngresoAlmacen::class, 'codigo_ing', 'codigo_ing');
    }

    public function ordenMaestra(): BelongsTo
    {
        return $this->belongsTo(OrdenMaestra::class, 'codigo_ord', 'codigo_ord');
    }

    public function reparacion(): BelongsTo
    {
        return $this->belongsTo(Reparacion::class, 'codigo_rep', 'codigo_rep');
    }

    public function garantiaRma(): BelongsTo
    {
        return $this->belongsTo(GarantiaRma::class, 'codigo_rma', 'codigo_rma');
    }
}
