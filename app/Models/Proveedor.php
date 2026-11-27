<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Proveedor extends Model
{
    protected $table = 'proveedor';

    protected $primaryKey = 'id_proveedor';

    protected $fillable = [
        'razon_social',
        'nit',
        'telefono',
        'estado',
    ];

    public function compras(): HasMany
    {
        return $this->hasMany(Compra::class, 'id_proveedor', 'id_proveedor');
    }

    public function garantiasRma(): HasMany
    {
        return $this->hasMany(GarantiaRma::class, 'id_proveedor', 'id_proveedor');
    }
}
