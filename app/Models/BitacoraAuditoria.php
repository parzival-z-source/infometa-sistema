<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BitacoraAuditoria extends Model
{
    protected $table = 'bitacora_auditoria';

    protected $primaryKey = 'id_movimiento';

    protected $fillable = [
        'fecha_hora',
        'id_usuario',
        'rol_activo',
        'tipo_movimiento',
        'sku',
        'cantidad_variacion',
        'stock_fisico_anterior',
        'stock_fisico_nuevo',
        'documento_origen',
        'justificacion',
    ];

    protected function casts(): array
    {
        return [
            'fecha_hora' => 'datetime',
            'cantidad_variacion' => 'integer',
            'stock_fisico_anterior' => 'integer',
            'stock_fisico_nuevo' => 'integer',
        ];
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'id_usuario', 'id_usuario');
    }

    public function producto(): BelongsTo
    {
        return $this->belongsTo(Producto::class, 'sku', 'sku');
    }
}
