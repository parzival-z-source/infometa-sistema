<?php

namespace Database\Seeders;

use App\Models\TasaCambio;
use App\Models\Usuario;
use Illuminate\Database\Seeder;

class TasaCambioSeeder extends Seeder
{
    public function run(): void
    {
        $admin = Usuario::where('correo', 'admin@infometa.bo')->firstOrFail();

        TasaCambio::updateOrCreate(
            ['fecha' => now()->toDateString()],
            [
                'id_usuario_admin' => $admin->id_usuario,
                'hora_registro' => now()->format('H:i:s'),
                'tasa_usd' => 12.50,
                'tasa_usdt' => 12.40,
                'plazo_reserva_minutos' => 120,
                'estado' => 'Vigente · Bloqueada',
            ]
        );
    }
}
