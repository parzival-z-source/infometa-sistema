<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class GarantiaRma extends Model
{
    protected $table = 'garantia_rma';

    protected $primaryKey = 'codigo_rma';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'codigo_rma',
        'origen',
        'codigo_ord_origen',
        'codigo_rep_origen',
        'id_cliente',
        'sku',
        'numero_serie_defectuoso',
        'descripcion_falla',
        'evaluacion_tecnica',
        'id_proveedor',
        'referencia_reclamo',
        'estado',
        'dictamen_proveedor',
        'tipo_resolucion',
        'numero_serie_reemplazo',
        'id_admin',
    ];

    public function ordenOrigen(): BelongsTo
    {
        return $this->belongsTo(OrdenMaestra::class, 'codigo_ord_origen', 'codigo_ord');
    }

    public function reparacionOrigen(): BelongsTo
    {
        return $this->belongsTo(Reparacion::class, 'codigo_rep_origen', 'codigo_rep');
    }

    public function cliente(): BelongsTo
    {
        return $this->belongsTo(Cliente::class, 'id_cliente', 'id_cliente');
    }

    public function producto(): BelongsTo
    {
        return $this->belongsTo(Producto::class, 'sku', 'sku');
    }

    public function proveedor(): BelongsTo
    {
        return $this->belongsTo(Proveedor::class, 'id_proveedor', 'id_proveedor');
    }

    public function administrador(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'id_admin', 'id_usuario');
    }

    public function unidadesSerializadas(): HasMany
    {
        return $this->hasMany(UnidadSerializada::class, 'codigo_rma', 'codigo_rma');
    }

    public function cobrosPagos(): HasMany
    {
        return $this->hasMany(CobroPago::class, 'codigo_rma', 'codigo_rma');
    }

    public function entregasActas(): HasMany
    {
        return $this->hasMany(EntregaActa::class, 'codigo_rma', 'codigo_rma');
    }
}
