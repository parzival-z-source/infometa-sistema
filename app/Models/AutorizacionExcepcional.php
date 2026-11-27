<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AutorizacionExcepcional extends Model
{
    protected $table = 'autorizacion_excepcional';

    protected $primaryKey = 'codigo_aut';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'codigo_aut',
        'tipo_operacion',
        'documento_origen',
        'sku',
        'cantidad',
        'id_solicitante',
        'justificacion_solicitud',
        'fecha_solicitud',
        'estado',
        'id_admin_resolutor',
        'justificacion_decision',
        'fecha_resolucion',
    ];

    protected function casts(): array
    {
        return [
            'cantidad' => 'integer',
            'fecha_solicitud' => 'datetime',
            'fecha_resolucion' => 'datetime',
        ];
    }

    public function producto(): BelongsTo
    {
        return $this->belongsTo(Producto::class, 'sku', 'sku');
    }

    public function solicitante(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'id_solicitante', 'id_usuario');
    }

    public function administradorResolutor(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'id_admin_resolutor', 'id_usuario');
    }

    public function cobrosPagos(): HasMany
    {
        return $this->hasMany(CobroPago::class, 'codigo_aut', 'codigo_aut');
    }
}
