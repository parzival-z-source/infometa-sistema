<?php

namespace Database\Seeders;

use App\Models\Categoria;
use App\Models\Producto;
use App\Models\UnidadSerializada;
use Illuminate\Database\Seeder;

class ProductoSeeder extends Seeder
{
    public function run(): void
    {
        $categorias = Categoria::pluck('id_categoria', 'prefijo_sku');

        $productos = [
            // Procesadores (CPU)
            [
                'sku' => 'CPU-AMD-000001',
                'cat' => 'CPU',
                'nombre' => 'AMD Ryzen 5 5600X 6-Core 3.7GHz AM4',
                'marca' => 'AMD',
                'especificaciones' => '6 núcleos, 12 hilos, reloj boost hasta 4.6 GHz, caché L3 32MB, socket AM4, TDP 65W.',
                'requiere_serie' => true,
                'moneda_compra' => 'USD',
                'precio_compra' => 138.00,
                'moneda_venta' => 'USD',
                'precio_venta' => 175.00,
                'stock_minimo' => 3,
                'stock_fisico' => 12,
            ],
            [
                'sku' => 'CPU-AMD-000002',
                'cat' => 'CPU',
                'nombre' => 'AMD Ryzen 7 7800X3D 8-Core 4.2GHz AM5',
                'marca' => 'AMD',
                'especificaciones' => '8 núcleos, 16 hilos, tecnología 3D V-Cache 96MB L3, boost hasta 5.0 GHz, socket AM5, TDP 120W.',
                'requiere_serie' => true,
                'moneda_compra' => 'USDT',
                'precio_compra' => 365.00,
                'moneda_venta' => 'USD',
                'precio_venta' => 435.00,
                'stock_minimo' => 3,
                'stock_fisico' => 8,
            ],
            [
                'sku' => 'CPU-INT-000001',
                'cat' => 'CPU',
                'nombre' => 'Intel Core i5-14400F 10-Core 2.5GHz LGA1700',
                'marca' => 'Intel',
                'especificaciones' => '10 núcleos (6P+4E), 16 hilos, turbo hasta 4.7 GHz, caché 20MB, socket LGA1700, soporte DDR4/DDR5.',
                'requiere_serie' => true,
                'moneda_compra' => 'USD',
                'precio_compra' => 185.00,
                'moneda_venta' => 'USD',
                'precio_venta' => 229.00,
                'stock_minimo' => 3,
                'stock_fisico' => 10,
            ],

            // Placas Madre (MBD)
            [
                'sku' => 'MBD-ASU-000001',
                'cat' => 'MBD',
                'nombre' => 'ASUS PRIME B550M-A WiFi II Micro-ATX AM4',
                'marca' => 'ASUS',
                'especificaciones' => 'Socket AM4, PCIe 4.0, doble M.2, WiFi 6, Bluetooth 5.2, 4 slots DDR4 hasta 128GB.',
                'requiere_serie' => true,
                'moneda_compra' => 'USD',
                'precio_compra' => 102.00,
                'moneda_venta' => 'USD',
                'precio_venta' => 132.00,
                'stock_minimo' => 3,
                'stock_fisico' => 10,
            ],
            [
                'sku' => 'MBD-MSI-000001',
                'cat' => 'MBD',
                'nombre' => 'MSI PRO B650M-A WiFi Micro-ATX AM5 DDR5',
                'marca' => 'MSI',
                'especificaciones' => 'Socket AM5, chipset B650, soporte DDR5 hasta 6400+ MHz, doble M.2 PCIe 4.0, LAN 2.5G y WiFi 6E.',
                'requiere_serie' => true,
                'moneda_compra' => 'USDT',
                'precio_compra' => 158.00,
                'moneda_venta' => 'USD',
                'precio_venta' => 198.00,
                'stock_minimo' => 3,
                'stock_fisico' => 7,
            ],
            [
                'sku' => 'MBD-GIG-000001',
                'cat' => 'MBD',
                'nombre' => 'Gigabyte B760M DS3H AX DDR4 LGA1700',
                'marca' => 'Gigabyte',
                'especificaciones' => 'Socket LGA1700, VRM híbrido 6+2+1 fases, doble M.2 NVMe PCIe 4.0, WiFi 6E, 4 slots DDR4.',
                'requiere_serie' => true,
                'moneda_compra' => 'USD',
                'precio_compra' => 118.00,
                'moneda_venta' => 'USD',
                'precio_venta' => 149.00,
                'stock_minimo' => 3,
                'stock_fisico' => 9,
            ],

            // Memorias RAM (RAM)
            [
                'sku' => 'RAM-KIN-000001',
                'cat' => 'RAM',
                'nombre' => 'Kingston Fury Beast 16GB DDR4 3200MHz',
                'marca' => 'Kingston',
                'especificaciones' => 'Módulo DIMM 16GB DDR4-3200 CL16, perfil XMP 2.0, disipador térmico de bajo perfil.',
                'requiere_serie' => true,
                'moneda_compra' => 'USD',
                'precio_compra' => 34.00,
                'moneda_venta' => 'USD',
                'precio_venta' => 46.00,
                'stock_minimo' => 5,
                'stock_fisico' => 18,
            ],
            [
                'sku' => 'RAM-COR-000001',
                'cat' => 'RAM',
                'nombre' => 'Corsair Vengeance 32GB (2x16GB) DDR5 6000MHz',
                'marca' => 'Corsair',
                'especificaciones' => 'Kit 32GB (2x16GB) DDR5-6000 CL36, compatible con AMD EXPO e Intel XMP 3.0, disipador de aluminio.',
                'requiere_serie' => true,
                'moneda_compra' => 'USDT',
                'precio_compra' => 108.00,
                'moneda_venta' => 'USD',
                'precio_venta' => 138.00,
                'stock_minimo' => 4,
                'stock_fisico' => 12,
            ],
            [
                'sku' => 'RAM-KIN-000002',
                'cat' => 'RAM',
                'nombre' => 'Kingston Fury Beast 16GB DDR5 5600MHz',
                'marca' => 'Kingston',
                'especificaciones' => 'Módulo individual 16GB DDR5-5600 CL36, ECC en die, compatible con Intel XMP 3.0 y AMD EXPO.',
                'requiere_serie' => true,
                'moneda_compra' => 'USD',
                'precio_compra' => 54.00,
                'moneda_venta' => 'USD',
                'precio_venta' => 72.00,
                'stock_minimo' => 4,
                'stock_fisico' => 14,
            ],

            // Almacenamiento SSD (SSD)
            [
                'sku' => 'SSD-KIN-000001',
                'cat' => 'SSD',
                'nombre' => 'Kingston NV3 1TB NVMe PCIe 4.0 M.2',
                'marca' => 'Kingston',
                'especificaciones' => 'Formato M.2 2280, interfaz PCIe 4.0 x4, lectura secuencial hasta 6000 MB/s, escritura hasta 4000 MB/s.',
                'requiere_serie' => true,
                'moneda_compra' => 'USDT',
                'precio_compra' => 56.00,
                'moneda_venta' => 'USD',
                'precio_venta' => 74.00,
                'stock_minimo' => 5,
                'stock_fisico' => 16,
            ],
            [
                'sku' => 'SSD-SAM-000001',
                'cat' => 'SSD',
                'nombre' => 'Samsung 990 PRO 1TB NVMe PCIe 4.0 M.2',
                'marca' => 'Samsung',
                'especificaciones' => 'Formato M.2 2280, controlador Samsung Pascal, lectura hasta 7450 MB/s, escritura hasta 6900 MB/s.',
                'requiere_serie' => true,
                'moneda_compra' => 'USDT',
                'precio_compra' => 94.00,
                'moneda_venta' => 'USD',
                'precio_venta' => 122.00,
                'stock_minimo' => 4,
                'stock_fisico' => 10,
            ],
            [
                'sku' => 'SSD-SAM-000002',
                'cat' => 'SSD',
                'nombre' => 'Samsung 870 EVO 500GB SATA III 2.5"',
                'marca' => 'Samsung',
                'especificaciones' => 'Unidad sólida 2.5" SATA III 6Gb/s, lectura hasta 560 MB/s, escritura hasta 530 MB/s, 300 TBW.',
                'requiere_serie' => true,
                'moneda_compra' => 'USD',
                'precio_compra' => 48.00,
                'moneda_venta' => 'USD',
                'precio_venta' => 64.00,
                'stock_minimo' => 4,
                'stock_fisico' => 12,
            ],

            // Tarjetas Gráficas (GPU)
            [
                'sku' => 'GPU-MSI-000001',
                'cat' => 'GPU',
                'nombre' => 'MSI GeForce RTX 4060 Ventus 2X Black 8GB',
                'marca' => 'MSI',
                'especificaciones' => '8GB GDDR6 128-bit, DLSS 3, Ray Tracing, 3x DisplayPort 1.4a, 1x HDMI 2.1a, doble ventilador TORX 4.0.',
                'requiere_serie' => true,
                'moneda_compra' => 'USDT',
                'precio_compra' => 295.00,
                'moneda_venta' => 'USD',
                'precio_venta' => 359.00,
                'stock_minimo' => 3,
                'stock_fisico' => 8,
            ],
            [
                'sku' => 'GPU-ASU-000001',
                'cat' => 'GPU',
                'nombre' => 'ASUS Dual GeForce RTX 4070 Super OC 12GB',
                'marca' => 'ASUS',
                'especificaciones' => '12GB GDDR6X 192-bit, ventiladores Axial-tech, modo 0dB, DLSS 3.5, 3x DP 1.4a y 1x HDMI 2.1a.',
                'requiere_serie' => true,
                'moneda_compra' => 'USDT',
                'precio_compra' => 595.00,
                'moneda_venta' => 'USD',
                'precio_venta' => 695.00,
                'stock_minimo' => 3,
                'stock_fisico' => 5,
            ],
            [
                'sku' => 'GPU-GIG-000001',
                'cat' => 'GPU',
                'nombre' => 'Gigabyte Radeon RX 7600 Gaming OC 8GB',
                'marca' => 'Gigabyte',
                'especificaciones' => '8GB GDDR6 arquitectura RDNA 3, refrigeración WINDFORCE triple ventilador, 2x DP 1.4a y 2x HDMI 2.1a.',
                'requiere_serie' => true,
                'moneda_compra' => 'USD',
                'precio_compra' => 265.00,
                'moneda_venta' => 'USD',
                'precio_venta' => 325.00,
                'stock_minimo' => 3,
                'stock_fisico' => 7,
            ],

            // Fuentes de Poder (PSU)
            [
                'sku' => 'PSU-COR-000001',
                'cat' => 'PSU',
                'nombre' => 'Corsair CX650 650W 80 Plus Bronze',
                'marca' => 'Corsair',
                'especificaciones' => '650W reales, certificación 80 Plus Bronze, ventilador silencioso 120mm, protecciones OVP/UVP/SCP/OPP.',
                'requiere_serie' => true,
                'moneda_compra' => 'USD',
                'precio_compra' => 58.00,
                'moneda_venta' => 'USD',
                'precio_venta' => 76.00,
                'stock_minimo' => 4,
                'stock_fisico' => 12,
            ],
            [
                'sku' => 'PSU-MSI-000001',
                'cat' => 'PSU',
                'nombre' => 'MSI MAG A750GL PCIe 5.0 750W 80 Plus Gold Modular',
                'marca' => 'MSI',
                'especificaciones' => '750W 80 Plus Gold Full Modular, estándar ATX 3.0 con conector nativo 12VHPWR para GPU RTX serie 40.',
                'requiere_serie' => true,
                'moneda_compra' => 'USDT',
                'precio_compra' => 92.00,
                'moneda_venta' => 'USD',
                'precio_venta' => 119.00,
                'stock_minimo' => 3,
                'stock_fisico' => 8,
            ],

            // Gabinetes (CAS)
            [
                'sku' => 'CAS-DEE-000001',
                'cat' => 'CAS',
                'nombre' => 'DeepCool CC560 V2 Mid-Tower Vidrio Templado',
                'marca' => 'DeepCool',
                'especificaciones' => 'Soporte ATX/Micro-ATX/Mini-ITX, incluye 4 ventiladores LED preinstalados, panel lateral vidrio templado.',
                'requiere_serie' => false,
                'moneda_compra' => 'BOB',
                'precio_compra' => 440.00,
                'moneda_venta' => 'BOB',
                'precio_venta' => 590.00,
                'stock_minimo' => 3,
                'stock_fisico' => 10,
            ],
            [
                'sku' => 'CAS-NZX-000001',
                'cat' => 'CAS',
                'nombre' => 'NZXT H5 Flow RGB Mid-Tower ATX',
                'marca' => 'NZXT',
                'especificaciones' => 'Frontal perforado de alto flujo, ventilador inferior inclinado para GPU, gestión de cables integrada.',
                'requiere_serie' => false,
                'moneda_compra' => 'USD',
                'precio_compra' => 88.00,
                'moneda_venta' => 'USD',
                'precio_venta' => 115.00,
                'stock_minimo' => 3,
                'stock_fisico' => 7,
            ],

            // Refrigeración (REF)
            [
                'sku' => 'REF-ARC-000001',
                'cat' => 'REF',
                'nombre' => 'Pasta Térmica Arctic MX-4 4g',
                'marca' => 'Arctic',
                'especificaciones' => 'Compuesto térmico de micropartículas de carbono, no conductor eléctrico, jeringa de 4 gramos.',
                'requiere_serie' => false,
                'moneda_compra' => 'BOB',
                'precio_compra' => 45.00,
                'moneda_venta' => 'BOB',
                'precio_venta' => 75.00,
                'stock_minimo' => 5,
                'stock_fisico' => 20,
            ],
            [
                'sku' => 'REF-DEE-000001',
                'cat' => 'REF',
                'nombre' => 'Cooler CPU DeepCool AK400 Torre 120mm',
                'marca' => 'DeepCool',
                'especificaciones' => '4 heatpipes de cobre de contacto directo, disipación hasta 220W TDP, compatible AM4/AM5/LGA1700.',
                'requiere_serie' => false,
                'moneda_compra' => 'BOB',
                'precio_compra' => 260.00,
                'moneda_venta' => 'BOB',
                'precio_venta' => 365.00,
                'stock_minimo' => 4,
                'stock_fisico' => 14,
            ],
            [
                'sku' => 'REF-COR-000001',
                'cat' => 'REF',
                'nombre' => 'Kit 3 Ventiladores Corsair AR120 RGB 120mm',
                'marca' => 'Corsair',
                'especificaciones' => 'Pack de 3 ventiladores PWM de 120mm, hasta 1850 RPM, 8 LEDs ARGB direccionables, incluye adaptador.',
                'requiere_serie' => false,
                'moneda_compra' => 'BOB',
                'precio_compra' => 290.00,
                'moneda_venta' => 'BOB',
                'precio_venta' => 410.00,
                'stock_minimo' => 4,
                'stock_fisico' => 12,
            ],

            // Monitores (MON)
            [
                'sku' => 'MON-SAM-000001',
                'cat' => 'MON',
                'nombre' => 'Samsung Odyssey G3 24" FHD 165Hz 1ms',
                'marca' => 'Samsung',
                'especificaciones' => 'Panel VA 24" Full HD (1920x1080), 165Hz, 1ms MPRT, AMD FreeSync Premium, base ergonómica pivotable.',
                'requiere_serie' => true,
                'moneda_compra' => 'USD',
                'precio_compra' => 148.00,
                'moneda_venta' => 'USD',
                'precio_venta' => 189.00,
                'stock_minimo' => 3,
                'stock_fisico' => 9,
            ],
            [
                'sku' => 'MON-ASU-000001',
                'cat' => 'MON',
                'nombre' => 'ASUS TUF Gaming VG27AQ 27" QHD IPS 165Hz',
                'marca' => 'ASUS',
                'especificaciones' => 'Panel IPS 27" WQHD (2560x1440), 165Hz, 1ms MPRT, ELMB Sync, HDR10, compatible G-SYNC.',
                'requiere_serie' => true,
                'moneda_compra' => 'USDT',
                'precio_compra' => 255.00,
                'moneda_venta' => 'USD',
                'precio_venta' => 319.00,
                'stock_minimo' => 3,
                'stock_fisico' => 6,
            ],

            // Periféricos: Teclados (TEC) y Mouse (MOU)
            [
                'sku' => 'TEC-RED-000001',
                'cat' => 'TEC',
                'nombre' => 'Teclado Mecánico Redragon Kumara K552 RGB Switch Red',
                'marca' => 'Redragon',
                'especificaciones' => 'Formato TKL compacto en español, switches mecánicos Outemu Red lineales, retroiluminación RGB.',
                'requiere_serie' => false,
                'moneda_compra' => 'BOB',
                'precio_compra' => 235.00,
                'moneda_venta' => 'BOB',
                'precio_venta' => 330.00,
                'stock_minimo' => 4,
                'stock_fisico' => 15,
            ],
            [
                'sku' => 'TEC-LOG-000001',
                'cat' => 'TEC',
                'nombre' => 'Teclado Mecánico Logitech G413 SE TKL',
                'marca' => 'Logitech',
                'especificaciones' => 'Teclas PBT de alta durabilidad, switches táctiles mecánicos, carcasa superior de aluminio cepillado.',
                'requiere_serie' => false,
                'moneda_compra' => 'USD',
                'precio_compra' => 52.00,
                'moneda_venta' => 'USD',
                'precio_venta' => 69.00,
                'stock_minimo' => 3,
                'stock_fisico' => 10,
            ],
            [
                'sku' => 'MOU-LOG-000001',
                'cat' => 'MOU',
                'nombre' => 'Mouse Gamer Logitech G203 Lightsync 8000 DPI',
                'marca' => 'Logitech',
                'especificaciones' => 'Sensor óptico gaming hasta 8000 DPI, 6 botones programables, iluminación RGB Lightsync, cable USB.',
                'requiere_serie' => false,
                'moneda_compra' => 'BOB',
                'precio_compra' => 165.00,
                'moneda_venta' => 'BOB',
                'precio_venta' => 235.00,
                'stock_minimo' => 5,
                'stock_fisico' => 18,
            ],
            [
                'sku' => 'MOU-RED-000001',
                'cat' => 'MOU',
                'nombre' => 'Mouse Gamer Redragon Cobra M711 RGB 10000 DPI',
                'marca' => 'Redragon',
                'especificaciones' => 'Sensor Pixart PMW3325 hasta 10000 DPI, 7 botones programables, 1000Hz polling rate, iluminación Chroma.',
                'requiere_serie' => false,
                'moneda_compra' => 'BOB',
                'precio_compra' => 135.00,
                'moneda_venta' => 'BOB',
                'precio_venta' => 195.00,
                'stock_minimo' => 5,
                'stock_fisico' => 16,
            ],
        ];

        foreach ($productos as $prod) {
            if (! isset($categorias[$prod['cat']])) {
                continue;
            }

            Producto::updateOrCreate(
                ['sku' => $prod['sku']],
                [
                    'id_categoria' => $categorias[$prod['cat']],
                    'nombre' => $prod['nombre'],
                    'marca' => $prod['marca'],
                    'especificaciones' => $prod['especificaciones'],
                    'imagen_url' => null,
                    'requiere_serie' => $prod['requiere_serie'],
                    'moneda_compra' => $prod['moneda_compra'],
                    'precio_compra' => $prod['precio_compra'],
                    'moneda_venta' => $prod['moneda_venta'],
                    'precio_venta' => $prod['precio_venta'],
                    'stock_fisico' => $prod['stock_fisico'],
                    'stock_reservado' => 0,
                    'stock_cuarentena' => 0,
                    'stock_minimo' => $prod['stock_minimo'],
                    'estado' => 'Activo',
                ]
            );

            if ($prod['requiere_serie'] === true && (int) $prod['stock_fisico'] > 0) {
                $existentes = UnidadSerializada::where('sku', $prod['sku'])->count();
                $faltantes = (int) $prod['stock_fisico'] - $existentes;
                $prefijoSn = 'SN-' . str_replace('-', '', $prod['sku']) . '-';
                $correlativo = 1;

                while ($faltantes > 0) {
                    $numeroSerie = $prefijoSn . str_pad((string) $correlativo, 3, '0', STR_PAD_LEFT);
                    $correlativo++;

                    $unidad = UnidadSerializada::firstOrCreate(
                        ['numero_serie' => $numeroSerie],
                        [
                            'sku' => $prod['sku'],
                            'estado' => 'Disponible',
                            'codigo_ing' => null,
                            'codigo_ord' => null,
                            'codigo_rep' => null,
                            'codigo_rma' => null,
                            'url_foto_etiqueta' => null,
                        ]
                    );

                    if ($unidad->wasRecentlyCreated) {
                        $faltantes--;
                    }
                }
            }
        }
    }
}
