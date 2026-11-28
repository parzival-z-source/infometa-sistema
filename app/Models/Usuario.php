<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class Usuario extends Authenticatable
{
    use Notifiable;

    protected $table = 'usuario';

    protected $primaryKey = 'id_usuario';

    protected $fillable = [
        'id_rol',
        'nombre_completo',
        'ci',
        'ubicacion',
        'correo',
        'password_hash',
        'estado',
        'ultimo_acceso',
    ];

    protected $hidden = [
        'password_hash',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'ultimo_acceso' => 'datetime',
        ];
    }

    public function getAuthPassword(): string
    {
        return $this->password_hash;
    }

    public function getEmailForPasswordReset(): string
    {
        return $this->correo;
    }

    public function rol(): BelongsTo
    {
        return $this->belongsTo(Rol::class, 'id_rol', 'id_rol');
    }

    public function sesionesActivas(): HasMany
    {
        return $this->hasMany(SesionActiva::class, 'id_usuario', 'id_usuario');
    }

    public function tasasRegistradas(): HasMany
    {
        return $this->hasMany(TasaCambio::class, 'id_usuario_admin', 'id_usuario');
    }

    public function compras(): HasMany
    {
        return $this->hasMany(Compra::class, 'id_admin', 'id_usuario');
    }

    public function ingresosAlmacen(): HasMany
    {
        return $this->hasMany(IngresoAlmacen::class, 'id_admin', 'id_usuario');
    }

    public function cotizaciones(): HasMany
    {
        return $this->hasMany(Cotizacion::class, 'id_asesor', 'id_usuario');
    }

    public function ordenesMaestras(): HasMany
    {
        return $this->hasMany(OrdenMaestra::class, 'id_asesor', 'id_usuario');
    }

    public function reparacionesAsesor(): HasMany
    {
        return $this->hasMany(Reparacion::class, 'id_asesor', 'id_usuario');
    }

    public function reparacionesTecnico(): HasMany
    {
        return $this->hasMany(Reparacion::class, 'id_tecnico', 'id_usuario');
    }

    public function intervencionesTecnicas(): HasMany
    {
        return $this->hasMany(IntervencionTecnica::class, 'id_tecnico', 'id_usuario');
    }

    public function cajaSesiones(): HasMany
    {
        return $this->hasMany(CajaSesion::class, 'id_cajero', 'id_usuario');
    }

    public function salidasComerciales(): HasMany
    {
        return $this->hasMany(SalidaComercial::class, 'id_cajero', 'id_usuario');
    }

    public function entregasActas(): HasMany
    {
        return $this->hasMany(EntregaActa::class, 'id_asesor', 'id_usuario');
    }

    public function bitacoraAuditoria(): HasMany
    {
        return $this->hasMany(BitacoraAuditoria::class, 'id_usuario', 'id_usuario');
    }

    public function documentosTecnicos(): HasMany
    {
        return $this->hasMany(DocumentoTecnico::class, 'id_admin', 'id_usuario');
    }
}
