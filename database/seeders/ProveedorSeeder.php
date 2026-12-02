<?php

namespace Database\Seeders;

use App\Models\Proveedor;
use Illuminate\Database\Seeder;

class ProveedorSeeder extends Seeder
{
    public function run(): void
    {
        $proveedores = [
            [
                'nit' => '314589021',
                'razon_social' => 'TecnoGlobal Bolivia S.R.L.',
                'telefono' => '3-3428910',
                'estado' => 'Activo',
            ],
            [
                'nit' => '409821015',
                'razon_social' => 'Kingston Bolivia',
                'telefono' => '3-3519044',
                'estado' => 'Activo',
            ],
            [
                'nit' => '1028475029',
                'razon_social' => 'Samsung Bolivia',
                'telefono' => '3-3367200',
                'estado' => 'Activo',
            ],
            [
                'nit' => '289341018',
                'razon_social' => 'ASUS Bolivia',
                'telefono' => '3-3481190',
                'estado' => 'Activo',
            ],
            [
                'nit' => '376512024',
                'razon_social' => 'Importadora Nexo S.R.L.',
                'telefono' => '3-3554820',
                'estado' => 'Activo',
            ],
        ];

        foreach ($proveedores as $prov) {
            Proveedor::updateOrCreate(
                ['nit' => $prov['nit']],
                [
                    'razon_social' => $prov['razon_social'],
                    'telefono' => $prov['telefono'],
                    'estado' => $prov['estado'],
                ]
            );
        }
    }
}
