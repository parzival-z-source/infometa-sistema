<?php

namespace Database\Seeders;

use App\Models\Rol;
use App\Models\Usuario;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UsuarioSeeder extends Seeder
{
    public function run(): void
    {
        $roles = Rol::pluck('id_rol', 'nombre');

        $usuarios = [
            [
                'rol' => 'Administrador',
                'nombre_completo' => 'Administrador InfoMeta',
                'ci' => '6245101 SC',
                'ubicacion' => 'Alto San Pedro · Santa Cruz',
                'correo' => 'admin@infometa.bo',
            ],
            [
                'rol' => 'Asesor de Ventas',
                'nombre_completo' => 'Asesor de Ventas InfoMeta',
                'ci' => '7389204 SC',
                'ubicacion' => 'Alto San Pedro · Santa Cruz',
                'correo' => 'asesor@infometa.bo',
            ],
            [
                'rol' => 'Cajero',
                'nombre_completo' => 'Cajero InfoMeta',
                'ci' => '8154309 SC',
                'ubicacion' => 'Alto San Pedro · Santa Cruz',
                'correo' => 'caja@infometa.bo',
            ],
            [
                'rol' => 'Técnico de Ensamblaje',
                'nombre_completo' => 'Técnico de Ensamblaje InfoMeta',
                'ci' => '9021456 SC',
                'ubicacion' => 'Taller Central · Alto San Pedro',
                'correo' => 'tecnico@infometa.bo',
            ],
        ];

        $passwordHash = Hash::make('password123');

        foreach ($usuarios as $u) {
            Usuario::updateOrCreate(
                ['correo' => $u['correo']],
                [
                    'id_rol' => $roles[$u['rol']],
                    'nombre_completo' => $u['nombre_completo'],
                    'ci' => $u['ci'],
                    'ubicacion' => $u['ubicacion'],
                    'password_hash' => $passwordHash,
                    'estado' => 'Activo',
                ]
            );
        }
    }
}
