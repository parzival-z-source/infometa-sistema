<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SalidaComercial extends Model
{
    protected $table = 'salida_comercial';

    protected $primaryKey = 'codigo_sal';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'codigo_sal',
        'id_cobro',
        'codigo_ord',
        'codigo_rep',
        'id_cajero',
        'fecha_hora',
    ];

    protected function casts(): array
    {
        return [
            'fecha_hora' => 'datetime',
        ];
    }

    public function cobroPago(): BelongsTo
    {
        return $this->belongsTo(CobroPago::class, 'id_cobro', 'id_cobro');
    }

    public function ordenMaestra(): BelongsTo
    {
        return $this->belongsTo(OrdenMaestra::class, 'codigo_ord', 'codigo_ord');
    }

    public function reparacion(): BelongsTo
    {
        return $this->belongsTo(Reparacion::class, 'codigo_rep', 'codigo_rep');
    }

    public function cajero(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'id_cajero', 'id_usuario');
    }
}
