<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class CodigoGeneratorService
{
    /**
     * Mapa oficial de prefijos a [tabla, columna_pk].
     */
    private const MAPA_DOCUMENTOS = [
        'COT' => ['cotizacion', 'codigo_cot'],
        'ORD' => ['orden_maestra', 'codigo_ord'],
        'COM' => ['compra', 'codigo_com'],
        'ING' => ['ingreso_almacen', 'codigo_ing'],
        'SAL' => ['salida_comercial', 'codigo_sal'],
        'REP' => ['reparacion', 'codigo_rep'],
        'RMA' => ['garantia_rma', 'codigo_rma'],
        'AUT' => ['autorizacion_excepcional', 'codigo_aut'],
    ];

    /**
     * Genera el siguiente código correlativo seguro (ej. COT-000001, ORD-000001).
     * Debe invocarse idealmente dentro de una transacción DB::transaction() para mantener el bloqueo.
     */
    public function generarCodigoDocumento(string $prefijo): string
    {
        $prefijo = strtoupper(trim($prefijo));

        if (! array_key_exists($prefijo, self::MAPA_DOCUMENTOS)) {
            throw new InvalidArgumentException("Prefijo de documento no válido: {$prefijo}");
        }

        [$tabla, $columna] = self::MAPA_DOCUMENTOS[$prefijo];

        return DB::transaction(function () use ($tabla, $columna, $prefijo): string {
            $ultimo = DB::table($tabla)
                ->where($columna, 'like', "{$prefijo}-%")
                ->orderByDesc($columna)
                ->lockForUpdate()
                ->value($columna);

            $siguiente = 1;

            if ($ultimo !== null) {
                $parteNumerica = substr($ultimo, strlen($prefijo) + 1);
                if (ctype_digit($parteNumerica)) {
                    $siguiente = ((int) $parteNumerica) + 1;
                }
            }

            return sprintf('%s-%06d', $prefijo, $siguiente);
        });
    }

    /**
     * Genera el siguiente SKU oficial con formato CAT-MAR-000001.
     */
    public function generarSku(string $prefijoCategoria, string $marca): string
    {
        $cat = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $prefijoCategoria));
        $marLimpia = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $marca));
        $mar = str_pad(substr($marLimpia, 0, 3), 3, 'X');

        if ($cat === '') {
            throw new InvalidArgumentException('El prefijo de categoría no puede estar vacío.');
        }

        $base = "{$cat}-{$mar}";

        return DB::transaction(function () use ($base): string {
            $ultimo = DB::table('producto')
                ->where('sku', 'like', "{$base}-%")
                ->orderByDesc('sku')
                ->lockForUpdate()
                ->value('sku');

            $siguiente = 1;

            if ($ultimo !== null) {
                $parteNumerica = substr($ultimo, strlen($base) + 1);
                if (ctype_digit($parteNumerica)) {
                    $siguiente = ((int) $parteNumerica) + 1;
                }
            }

            return sprintf('%s-%06d', $base, $siguiente);
        });
    }
}
