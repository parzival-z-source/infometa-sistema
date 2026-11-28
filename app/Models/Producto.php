<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Producto extends Model
{
    protected $table = 'producto';

    protected $primaryKey = 'sku';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'sku',
        'id_categoria',
        'nombre',
        'marca',
        'especificaciones',
        'imagen_url',
        'requiere_serie',
        'moneda_compra',
        'precio_compra',
        'moneda_venta',
        'precio_venta',
        'stock_fisico',
        'stock_reservado',
        'stock_cuarentena',
        'stock_minimo',
        'estado',
    ];

    protected function casts(): array
    {
        return [
            'requiere_serie' => 'boolean',
            'precio_compra' => 'decimal:2',
            'precio_venta' => 'decimal:2',
            'stock_fisico' => 'integer',
            'stock_reservado' => 'integer',
            'stock_cuarentena' => 'integer',
            'stock_disponible' => 'integer',
            'stock_minimo' => 'integer',
        ];
    }

    public function categoria(): BelongsTo
    {
        return $this->belongsTo(Categoria::class, 'id_categoria', 'id_categoria');
    }

    public function detallesCompra(): HasMany
    {
        return $this->hasMany(DetalleCompra::class, 'sku', 'sku');
    }

    public function detallesIngreso(): HasMany
    {
        return $this->hasMany(DetalleIngreso::class, 'sku', 'sku');
    }

    public function detallesCotizacion(): HasMany
    {
        return $this->hasMany(DetalleCotizacion::class, 'sku', 'sku');
    }

    public function detallesOrden(): HasMany
    {
        return $this->hasMany(DetalleOrden::class, 'sku', 'sku');
    }

    public function detallesRepuestoRep(): HasMany
    {
        return $this->hasMany(DetalleRepuestoRep::class, 'sku', 'sku');
    }

    public function garantiasRma(): HasMany
    {
        return $this->hasMany(GarantiaRma::class, 'sku', 'sku');
    }

    public function unidadesSerializadas(): HasMany
    {
        return $this->hasMany(UnidadSerializada::class, 'sku', 'sku');
    }

    public function bitacoraAuditoria(): HasMany
    {
        return $this->hasMany(BitacoraAuditoria::class, 'sku', 'sku');
    }
}
