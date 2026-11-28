<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EntregaActa extends Model
{
    protected $table = 'entrega_acta';

    protected $primaryKey = 'id_entrega';

    protected $fillable = [
        'codigo_ord',
        'codigo_rep',
        'codigo_rma',
        'id_asesor',
        'fecha_hora',
        'receptor_nombre',
        'receptor_ci',
        'tipo_receptor',
        'tipo_acta',
        'observaciones',
    ];

    protected function casts(): array
    {
        return [
            'fecha_hora' => 'datetime',
        ];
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

    public function asesor(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'id_asesor', 'id_usuario');
    }
}
