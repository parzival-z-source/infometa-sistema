<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PresupuestoRep extends Model
{
    protected $table = 'presupuesto_rep';

    protected $primaryKey = 'id_presupuesto';

    protected $fillable = [
        'codigo_rep',
        'version',
        'fecha_hora',
        'costo_mano_obra_bs',
        'costo_repuestos_bs',
        'total_bs',
        'estado',
        'id_asesor_decision',
        'fecha_decision',
        'medio_comunicacion',
        'observacion_cliente',
    ];

    protected function casts(): array
    {
        return [
            'fecha_hora' => 'datetime',
            'fecha_decision' => 'datetime',
            'costo_mano_obra_bs' => 'decimal:2',
            'costo_repuestos_bs' => 'decimal:2',
            'total_bs' => 'decimal:2',
        ];
    }

    public function reparacion(): BelongsTo
    {
        return $this->belongsTo(Reparacion::class, 'codigo_rep', 'codigo_rep');
    }

    public function asesorDecision(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'id_asesor_decision', 'id_usuario');
    }

    public function detallesRepuestos(): HasMany
    {
        return $this->hasMany(DetalleRepuestoRep::class, 'id_presupuesto', 'id_presupuesto');
    }
}
