<?php

namespace Database\Seeders;

use App\Models\Categoria;
use Illuminate\Database\Seeder;

class CategoriaSeeder extends Seeder
{
    public function run(): void
    {
        $categorias = [
            ['prefijo_sku' => 'CPU', 'nombre' => 'Procesadores'],
            ['prefijo_sku' => 'GPU', 'nombre' => 'Tarjetas Gráficas'],
            ['prefijo_sku' => 'MBD', 'nombre' => 'Placas Madre'],
            ['prefijo_sku' => 'RAM', 'nombre' => 'Memorias RAM'],
            ['prefijo_sku' => 'SSD', 'nombre' => 'Almacenamiento SSD'],
            ['prefijo_sku' => 'PSU', 'nombre' => 'Fuentes de Poder'],
            ['prefijo_sku' => 'CAS', 'nombre' => 'Gabinetes'],
            ['prefijo_sku' => 'REF', 'nombre' => 'Refrigeración'],
            ['prefijo_sku' => 'LAP', 'nombre' => 'Laptops'],
            ['prefijo_sku' => 'MON', 'nombre' => 'Monitores'],
            ['prefijo_sku' => 'TEC', 'nombre' => 'Teclados'],
            ['prefijo_sku' => 'MOU', 'nombre' => 'Mouse'],
            ['prefijo_sku' => 'IMP', 'nombre' => 'Impresoras'],
            ['prefijo_sku' => 'PCA', 'nombre' => 'PCs Armadas'],
        ];

        foreach ($categorias as $categoria) {
            Categoria::updateOrCreate(
                ['prefijo_sku' => $categoria['prefijo_sku']],
                ['nombre' => $categoria['nombre']]
            );
        }
    }
}
