<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class IngresoAlmacen extends Model
{
    protected $table = 'ingreso_almacen';

    protected $primaryKey = 'codigo_ing';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'codigo_ing',
        'codigo_com',
        'id_admin',
        'fecha_hora',
        'total_unidades',
    ];

    protected function casts(): array
    {
        return [
            'fecha_hora' => 'datetime',
            'total_unidades' => 'integer',
        ];
    }

    public function compra(): BelongsTo
    {
        return $this->belongsTo(Compra::class, 'codigo_com', 'codigo_com');
    }

    public function administrador(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'id_admin', 'id_usuario');
    }

    public function detalles(): HasMany
    {
        return $this->hasMany(DetalleIngreso::class, 'codigo_ing', 'codigo_ing');
    }

    public function unidadesSerializadas(): HasMany
    {
        return $this->hasMany(UnidadSerializada::class, 'codigo_ing', 'codigo_ing');
    }
}
