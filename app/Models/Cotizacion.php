<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Cotizacion extends Model
{
    protected $table = 'cotizacion';

    protected $primaryKey = 'codigo_cot';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'codigo_cot',
        'id_cliente',
        'id_asesor',
        'fecha_hora',
        'subtotal_usd',
        'descuento_usd',
        'total_usd',
        'tasa_usd_ref',
        'total_bs_ref',
        'estado',
    ];

    protected function casts(): array
    {
        return [
            'fecha_hora' => 'datetime',
            'subtotal_usd' => 'decimal:2',
            'descuento_usd' => 'decimal:2',
            'total_usd' => 'decimal:2',
            'tasa_usd_ref' => 'decimal:2',
            'total_bs_ref' => 'decimal:2',
        ];
    }

    public function cliente(): BelongsTo
    {
        return $this->belongsTo(Cliente::class, 'id_cliente', 'id_cliente');
    }

    public function asesor(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'id_asesor', 'id_usuario');
    }

    public function detalles(): HasMany
    {
        return $this->hasMany(DetalleCotizacion::class, 'codigo_cot', 'codigo_cot');
    }

    public function ordenesMaestras(): HasMany
    {
        return $this->hasMany(OrdenMaestra::class, 'codigo_cot', 'codigo_cot');
    }

    public function ordenMaestra(): HasOne
    {
        return $this->hasOne(OrdenMaestra::class, 'codigo_cot', 'codigo_cot');
    }
}
