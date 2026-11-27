<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SesionActiva extends Model
{
    protected $table = 'sesion_activa';

    protected $primaryKey = 'id_sesion';

    protected $fillable = [
        'id_usuario',
        'token_jwt',
        'fecha_expiracion',
    ];

    protected function casts(): array
    {
        return [
            'fecha_expiracion' => 'datetime',
        ];
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'id_usuario', 'id_usuario');
    }
}
