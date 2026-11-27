<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DocumentoTecnico extends Model
{
    protected $table = 'documento_tecnico';

    protected $primaryKey = 'id_doc';

    protected $fillable = [
        'titulo',
        'categoria',
        'ruta_pdf',
        'fecha_actualizacion',
        'id_admin',
    ];

    protected function casts(): array
    {
        return [
            'fecha_actualizacion' => 'datetime',
        ];
    }

    public function administrador(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'id_admin', 'id_usuario');
    }
}
