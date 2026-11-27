<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Compra extends Model
{
    protected $table = 'compra';

    protected $primaryKey = 'codigo_com';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'codigo_com',
        'id_proveedor',
        'id_admin',
        'nro_factura_recibo',
        'fecha',
        'moneda_origen',
        'total_moneda_origen',
        'total_consolidado_bs',
        'tasa_usd_hist',
        'tasa_usdt_hist',
        'estado',
    ];

    protected function casts(): array
    {
        return [
            'fecha' => 'date',
            'total_moneda_origen' => 'decimal:2',
            'total_consolidado_bs' => 'decimal:2',
            'tasa_usd_hist' => 'decimal:2',
            'tasa_usdt_hist' => 'decimal:2',
        ];
    }

    public function proveedor(): BelongsTo
    {
        return $this->belongsTo(Proveedor::class, 'id_proveedor', 'id_proveedor');
    }

    public function administrador(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'id_admin', 'id_usuario');
    }

    public function detalles(): HasMany
    {
        return $this->hasMany(DetalleCompra::class, 'codigo_com', 'codigo_com');
    }

    public function ingresos(): HasMany
    {
        return $this->hasMany(IngresoAlmacen::class, 'codigo_com', 'codigo_com');
    }
}
