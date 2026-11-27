<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EvidenciaFotografica extends Model
{
    protected $table = 'evidencia_fotografica';

    protected $primaryKey = 'id_evidencia';

    protected $fillable = [
        'tipo_origen',
        'codigo_origen',
        'tipo_foto',
        'ruta_archivo_webp',
        'peso_kb',
        'fecha_hora',
    ];

    protected function casts(): array
    {
        return [
            'peso_kb' => 'integer',
            'fecha_hora' => 'datetime',
        ];
    }
}
