<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Reparacion extends Model
{
    protected $table = 'reparacion';

    protected $primaryKey = 'codigo_rep';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'codigo_rep',
        'id_cliente',
        'id_asesor',
        'id_tecnico',
        'fecha_ingreso',
        'equipo_descripcion',
        'accesorios_recibidos',
        'falla_reportada',
        'diagnostico',
        'es_sin_cargo',
        'estado_tecnico',
        'estado_financiero',
        'estado_entrega',
    ];

    protected function casts(): array
    {
        return [
            'fecha_ingreso' => 'datetime',
            'es_sin_cargo' => 'boolean',
        ];
    }

    public function cliente(): BelongsTo
    {
        return $this->belongsTo(Cliente::class, 'id_cliente', 'id_cliente');
    }

    public function asesor(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'id_asesor', 'id_usuario');
    }

    public function tecnico(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'id_tecnico', 'id_usuario');
    }

    public function presupuestos(): HasMany
    {
        return $this->hasMany(PresupuestoRep::class, 'codigo_rep', 'codigo_rep');
    }

    public function intervencionesTecnicas(): HasMany
    {
        return $this->hasMany(IntervencionTecnica::class, 'codigo_rep', 'codigo_rep');
    }

    public function garantiasRma(): HasMany
    {
        return $this->hasMany(GarantiaRma::class, 'codigo_rep_origen', 'codigo_rep');
    }

    public function unidadesSerializadas(): HasMany
    {
        return $this->hasMany(UnidadSerializada::class, 'codigo_rep', 'codigo_rep');
    }

    public function cobrosPagos(): HasMany
    {
        return $this->hasMany(CobroPago::class, 'codigo_rep', 'codigo_rep');
    }

    public function salidasComerciales(): HasMany
    {
        return $this->hasMany(SalidaComercial::class, 'codigo_rep', 'codigo_rep');
    }

    public function entregasActas(): HasMany
    {
        return $this->hasMany(EntregaActa::class, 'codigo_rep', 'codigo_rep');
    }
}
