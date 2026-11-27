<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class IntervencionTecnica extends Model
{
    protected $table = 'intervencion_tecnica';

    protected $primaryKey = 'id_intervencion';

    protected $fillable = [
        'codigo_ord',
        'codigo_rep',
        'id_tecnico',
        'fecha_inicio',
        'fecha_fin',
        'actividades_realizadas',
        'programas_instalados',
        'incidencias',
        'observaciones_cierre',
        'checklist_calidad_json',
        'resultado_calidad',
    ];

    protected function casts(): array
    {
        return [
            'fecha_inicio' => 'datetime',
            'fecha_fin' => 'datetime',
            'checklist_calidad_json' => 'array',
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

    public function tecnico(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'id_tecnico', 'id_usuario');
    }
}
