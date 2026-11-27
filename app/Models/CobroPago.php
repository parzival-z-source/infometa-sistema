<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CobroPago extends Model
{
    protected $table = 'cobro_pago';

    protected $primaryKey = 'id_cobro';

    protected $fillable = [
        'id_sesion',
        'codigo_ord',
        'codigo_rep',
        'codigo_rma',
        'codigo_aut',
        'tipo_operacion',
        'fecha_hora',
        'monto_bs_efectivo',
        'monto_usd_fisico',
        'monto_qr_bs',
        'monto_transferencia_bs',
        'referencia_electronica',
        'tasa_usd_aplicada',
        'cambio_entregado_bs',
        'total_consolidado_bs',
    ];

    protected function casts(): array
    {
        return [
            'fecha_hora' => 'datetime',
            'monto_bs_efectivo' => 'decimal:2',
            'monto_usd_fisico' => 'decimal:2',
            'monto_qr_bs' => 'decimal:2',
            'monto_transferencia_bs' => 'decimal:2',
            'tasa_usd_aplicada' => 'decimal:2',
            'cambio_entregado_bs' => 'decimal:2',
            'total_consolidado_bs' => 'decimal:2',
        ];
    }

    public function cajaSesion(): BelongsTo
    {
        return $this->belongsTo(CajaSesion::class, 'id_sesion', 'id_sesion');
    }

    public function ordenMaestra(): BelongsTo
    {
        return $this->belongsTo(OrdenMaestra::class, 'codigo_ord', 'codigo_ord');
    }

    public function reparacion(): BelongsTo
    {
        return $this->belongsTo(Reparacion::class, 'codigo_rep', 'codigo_rep');
    }

    public function garantiaRma(): BelongsTo
    {
        return $this->belongsTo(GarantiaRma::class, 'codigo_rma', 'codigo_rma');
    }

    public function autorizacionExcepcional(): BelongsTo
    {
        return $this->belongsTo(AutorizacionExcepcional::class, 'codigo_aut', 'codigo_aut');
    }

    public function salidasComerciales(): HasMany
    {
        return $this->hasMany(SalidaComercial::class, 'id_cobro', 'id_cobro');
    }
}
