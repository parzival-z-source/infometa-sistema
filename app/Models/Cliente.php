<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Cliente extends Model
{
    protected $table = 'cliente';

    protected $primaryKey = 'id_cliente';

    protected $fillable = [
        'nombre_razon_social',
        'tipo_documento',
        'ci_nit',
        'telefono',
        'correo',
        'direccion',
    ];

    public function cotizaciones(): HasMany
    {
        return $this->hasMany(Cotizacion::class, 'id_cliente', 'id_cliente');
    }

    public function ordenesMaestras(): HasMany
    {
        return $this->hasMany(OrdenMaestra::class, 'id_cliente', 'id_cliente');
    }

    public function reparaciones(): HasMany
    {
        return $this->hasMany(Reparacion::class, 'id_cliente', 'id_cliente');
    }

    public function garantiasRma(): HasMany
    {
        return $this->hasMany(GarantiaRma::class, 'id_cliente', 'id_cliente');
    }
}
