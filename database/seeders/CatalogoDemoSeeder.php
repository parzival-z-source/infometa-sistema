<?php

namespace Database\Seeders;

use App\Models\Categoria;
use App\Models\Producto;
use App\Models\Proveedor;
use Illuminate\Database\Seeder;

class CatalogoDemoSeeder extends Seeder
{
    public function run(): void
    {
        // 2 proveedores de prueba idempotentes
        $proveedores = [
            [
                'nit' => '314589021',
                'razon_social' => 'TechDist Bolivia S.R.L.',
                'telefono' => '3-3428910',
                'estado' => 'Activo',
            ],
            [
                'nit' => '409821015',
                'razon_social' => 'Importadora Andina Hardware S.A.',
                'telefono' => '3-3519044',
                'estado' => 'Activo',
            ],
        ];

        foreach ($proveedores as $prov) {
            Proveedor::firstOrCreate(
                ['nit' => $prov['nit']],
                [
                    'razon_social' => $prov['razon_social'],
                    'telefono' => $prov['telefono'],
                    'estado' => $prov['estado'],
                ]
            );
        }

        // 8 productos variados con stock inicial 0 (CU-10 flujo 6b)
        $categorias = Categoria::pluck('id_categoria', 'prefijo_sku');

        $productos = [
            [
                'sku' => 'CPU-AMD-000001',
                'cat' => 'CPU',
                'nombre' => 'AMD Ryzen 5 5600X 6-Core 3.7GHz AM4',
                'marca' => 'AMD',
                'especificaciones' => '6 núcleos, 12 hilos, reloj boost hasta 4.6 GHz, caché L3 32MB, TDP 65W.',
                'requiere_serie' => true,
                'moneda_compra' => 'USD',
                'precio_compra' => 138.00,
                'moneda_venta' => 'USD',
                'precio_venta' => 175.00,
                'stock_minimo' => 3,
            ],
            [
                'sku' => 'MBD-ASU-000001',
                'cat' => 'MBD',
                'nombre' => 'ASUS PRIME B550M-A WiFi II Micro-ATX',
                'marca' => 'ASUS',
                'especificaciones' => 'Socket AM4, PCIe 4.0, doble M.2, WiFi 6, 4 slots DDR4 hasta 128GB.',
                'requiere_serie' => true,
                'moneda_compra' => 'USD',
                'precio_compra' => 102.00,
                'moneda_venta' => 'USD',
                'precio_venta' => 132.00,
                'stock_minimo' => 3,
            ],
            [
                'sku' => 'RAM-KIN-000001',
                'cat' => 'RAM',
                'nombre' => 'Kingston Fury Beast 16GB DDR4 3200MHz',
                'marca' => 'Kingston',
                'especificaciones' => 'Módulo DIMM 16GB DDR4-3200 CL16 con disipador de perfil bajo.',
                'requiere_serie' => true,
                'moneda_compra' => 'USD',
                'precio_compra' => 34.00,
                'moneda_venta' => 'USD',
                'precio_venta' => 46.00,
                'stock_minimo' => 5,
            ],
            [
                'sku' => 'SSD-KIN-000001',
                'cat' => 'SSD',
                'nombre' => 'Kingston NV2 1TB NVMe PCIe 4.0 M.2',
                'marca' => 'Kingston',
                'especificaciones' => 'Formato M.2 2280, lectura hasta 3500 MB/s, escritura hasta 2100 MB/s.',
                'requiere_serie' => true,
                'moneda_compra' => 'USDT',
                'precio_compra' => 52.00,
                'moneda_venta' => 'USD',
                'precio_venta' => 68.00,
                'stock_minimo' => 5,
            ],
            [
                'sku' => 'GPU-MSI-000001',
                'cat' => 'GPU',
                'nombre' => 'MSI GeForce RTX 4060 Ventus 2X Black 8GB',
                'marca' => 'MSI',
                'especificaciones' => '8GB GDDR6, DLSS 3, 3x DisplayPort 1.4a, 1x HDMI 2.1a, doble ventilador.',
                'requiere_serie' => true,
                'moneda_compra' => 'USDT',
                'precio_compra' => 295.00,
                'moneda_venta' => 'USD',
                'precio_venta' => 355.00,
                'stock_minimo' => 2,
            ],
            [
                'sku' => 'PSU-COR-000001',
                'cat' => 'PSU',
                'nombre' => 'Corsair CX650 650W 80 Plus Bronze',
                'marca' => 'Corsair',
                'especificaciones' => 'Certificación 80+ Bronze, ventilador silencioso 120mm, protecciones OVP/UVP/SCP.',
                'requiere_serie' => true,
                'moneda_compra' => 'USD',
                'precio_compra' => 58.00,
                'moneda_venta' => 'USD',
                'precio_venta' => 76.00,
                'stock_minimo' => 3,
            ],
            [
                'sku' => 'CAS-DEE-000001',
                'cat' => 'CAS',
                'nombre' => 'DeepCool CC560 Mid-Tower Vidrio Templado',
                'marca' => 'DeepCool',
                'especificaciones' => 'Soporte ATX/Micro-ATX, incluye 4 ventiladores LED preinstalados, panel lateral templado.',
                'requiere_serie' => false,
                'moneda_compra' => 'BOB',
                'precio_compra' => 420.00,
                'moneda_venta' => 'BOB',
                'precio_venta' => 560.00,
                'stock_minimo' => 2,
            ],
            [
                'sku' => 'REF-ARC-000001',
                'cat' => 'REF',
                'nombre' => 'Pasta Térmica Arctic MX-4 4g',
                'marca' => 'Arctic',
                'especificaciones' => 'Compuesto térmico de alta conductividad sin metal, no conductor eléctrico, jeringa de 4g.',
                'requiere_serie' => false,
                'moneda_compra' => 'BOB',
                'precio_compra' => 45.00,
                'moneda_venta' => 'BOB',
                'precio_venta' => 75.00,
                'stock_minimo' => 6,
            ],
        ];

        foreach ($productos as $prod) {
            if (! isset($categorias[$prod['cat']])) {
                continue;
            }

            Producto::firstOrCreate(
                ['sku' => $prod['sku']],
                [
                    'id_categoria' => $categorias[$prod['cat']],
                    'nombre' => $prod['nombre'],
                    'marca' => $prod['marca'],
                    'especificaciones' => $prod['especificaciones'],
                    'requiere_serie' => $prod['requiere_serie'],
                    'moneda_compra' => $prod['moneda_compra'],
                    'precio_compra' => $prod['precio_compra'],
                    'moneda_venta' => $prod['moneda_venta'],
                    'precio_venta' => $prod['precio_venta'],
                    'stock_fisico' => 0,
                    'stock_reservado' => 0,
                    'stock_cuarentena' => 0,
                    'stock_minimo' => $prod['stock_minimo'],
                    'estado' => 'Activo',
                ]
            );
        }
    }
}
