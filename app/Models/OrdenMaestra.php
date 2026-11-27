<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class OrdenMaestra extends Model
{
    protected $table = 'orden_maestra';

    protected $primaryKey = 'codigo_ord';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'codigo_ord',
        'codigo_cot',
        'id_cliente',
        'id_asesor',
        'fecha_hora',
        'fecha_vencimiento_reserva',
        'tipo_orden',
        'total_usd',
        'saldo_pendiente_usd',
        'estado_tecnico',
        'estado_financiero',
        'estado_entrega',
    ];

    protected function casts(): array
    {
        return [
            'fecha_hora' => 'datetime',
            'fecha_vencimiento_reserva' => 'datetime',
            'total_usd' => 'decimal:2',
            'saldo_pendiente_usd' => 'decimal:2',
        ];
    }

    public function cotizacion(): BelongsTo
    {
        return $this->belongsTo(Cotizacion::class, 'codigo_cot', 'codigo_cot');
    }

    public function cliente(): BelongsTo
    {
        return $this->belongsTo(Cliente::class, 'id_cliente', 'id_cliente');
    }

    public function asesor(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'id_asesor', 'id_usuario');
    }

    public function detalles(): HasMany
    {
        return $this->hasMany(DetalleOrden::class, 'codigo_ord', 'codigo_ord');
    }

    public function intervencionesTecnicas(): HasMany
    {
        return $this->hasMany(IntervencionTecnica::class, 'codigo_ord', 'codigo_ord');
    }

    public function garantiasRma(): HasMany
    {
        return $this->hasMany(GarantiaRma::class, 'codigo_ord_origen', 'codigo_ord');
    }

    public function unidadesSerializadas(): HasMany
    {
        return $this->hasMany(UnidadSerializada::class, 'codigo_ord', 'codigo_ord');
    }

    public function cobrosPagos(): HasMany
    {
        return $this->hasMany(CobroPago::class, 'codigo_ord', 'codigo_ord');
    }

    public function salidasComerciales(): HasMany
    {
        return $this->hasMany(SalidaComercial::class, 'codigo_ord', 'codigo_ord');
    }

    public function entregasActas(): HasMany
    {
        return $this->hasMany(EntregaActa::class, 'codigo_ord', 'codigo_ord');
    }
}
