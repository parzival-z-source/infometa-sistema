<?php

namespace Database\Seeders;

use App\Models\Rol;
use Illuminate\Database\Seeder;

class RolSeeder extends Seeder
{
    public function run(): void
    {
        $roles = [
            [
                'nombre' => 'Administrador',
                'descripcion' => 'Control total de parámetros, catálogo, compras, ingresos, autorizaciones excepcionales y auditoría.',
            ],
            [
                'nombre' => 'Asesor de Ventas',
                'descripcion' => 'Gestión de clientes, cotizaciones, órdenes maestras, presupuestos de reparación y actas de entrega.',
            ],
            [
                'nombre' => 'Cajero',
                'descripcion' => 'Apertura y cierre de sesiones de caja, cobros en BOB/USD, liquidaciones y salidas comerciales.',
            ],
            [
                'nombre' => 'Técnico de Ensamblaje',
                'descripcion' => 'Ensamblaje de órdenes con pago confirmado, diagnóstico y reparación de equipos, trazabilidad S/N y control de calidad.',
            ],
        ];

        foreach ($roles as $rol) {
            Rol::updateOrCreate(
                ['nombre' => $rol['nombre']],
                ['descripcion' => $rol['descripcion']]
            );
        }
    }
}
