<?php

namespace App\Services;

use App\Models\Producto;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Collection;

class CompatibilidadService
{
    public const CATEGORIAS_ESENCIALES_ENSAMBLAJE = [
        'CPU' => 'Procesador (CPU)',
        'MBD' => 'Placa Madre (MBD)',
        'RAM' => 'Memoria RAM (RAM)',
        'SSD' => 'Almacenamiento (SSD)',
        'PSU' => 'Fuente de Poder (PSU)',
        'CAS' => 'Gabinete / Case (CAS)',
    ];

    private const SOCKETS_CONOCIDOS = [
        'AM4',
        'AM5',
        'LGA1700',
        'LGA1200',
        'LGA1851',
        'LGA1151',
        'TR4',
    ];

    private const MEMORIAS_CONOCIDAS = [
        'DDR5',
        'DDR4',
        'DDR3',
    ];

    /**
     * Detecta el socket (AM4, AM5, LGA1700, etc.) a partir de nombre + especificaciones.
     */
    public function detectarSocket(string $texto): ?string
    {
        $norm = strtoupper(preg_replace('/[\s\-]+/', '', $texto));

        foreach (self::SOCKETS_CONOCIDOS as $socket) {
            if (str_contains($norm, $socket)) {
                return $socket;
            }
        }

        return null;
    }

    /**
     * Detecta generación de memoria RAM de sistema (DDR4, DDR5, DDR3) evitando falsos positivos con GDDR6.
     */
    public function detectarTipoMemoria(string $texto): ?string
    {
        foreach (self::MEMORIAS_CONOCIDAS as $ddr) {
            if (preg_match('/(?<![A-Z])' . $ddr . '(?![0-9A-Z])/i', $texto)) {
                return $ddr;
            }
        }

        return null;
    }

    /**
     * Evalúa compatibilidad básica entre CPU, MBD y RAM y completitud de Ensamblaje (RF-08, CU-02, CU-03).
     *
     * @param  Collection<int, Producto>  $productos
     * @return array{
     *     compatible: bool,
     *     alertas: array<int, array{tipo:string, mensaje:string, sugerencia:?array{sku:string, nombre:string, precio_venta:string, moneda_venta:string, stock_disponible:int}}>,
     *     checklist: array<string, array{codigo:string, nombre:string, presente:bool}>,
     *     faltantes: array<int, string>,
     *     ensamblaje_completo: bool
     * }
     */
    public function analizarSeleccion(Collection $productos): array
    {
        $productos = new EloquentCollection(
            $productos->filter(static fn ($item): bool => $item instanceof Producto)->values()->all()
        );
        $productos->loadMissing('categoria');

        $presentesPorPrefijo = [];
        foreach ($productos as $prod) {
            $pref = $prod->categoria?->prefijo_sku;
            if ($pref) {
                $presentesPorPrefijo[$pref][] = $prod;
            }
        }

        // Checklist de las 6 categorías esenciales de Ensamblaje
        $checklist = [];
        $faltantes = [];
        foreach (self::CATEGORIAS_ESENCIALES_ENSAMBLAJE as $prefijo => $etiqueta) {
            $presente = ! empty($presentesPorPrefijo[$prefijo]);
            $checklist[$prefijo] = [
                'codigo' => $prefijo,
                'nombre' => $etiqueta,
                'presente' => $presente,
            ];
            if (! $presente) {
                $faltantes[] = $prefijo;
            }
        }

        $alertas = [];

        $cpus = $presentesPorPrefijo['CPU'] ?? [];
        $mbds = $presentesPorPrefijo['MBD'] ?? [];
        $rams = $presentesPorPrefijo['RAM'] ?? [];

        // 1. Validación Socket CPU <-> MBD
        foreach ($cpus as $cpu) {
            $socketCpu = $this->detectarSocket($cpu->nombre . ' ' . ($cpu->especificaciones ?? ''));
            if (! $socketCpu) {
                continue;
            }

            foreach ($mbds as $mbd) {
                $socketMbd = $this->detectarSocket($mbd->nombre . ' ' . ($mbd->especificaciones ?? ''));
                if ($socketMbd && $socketCpu !== $socketMbd) {
                    $sugerencia = $this->buscarSustitutoCompatible('MBD', $socketCpu);
                    $alertas[] = [
                        'tipo' => 'socket',
                        'mensaje' => "Incompatibilidad de Socket: el procesador {$cpu->nombre} ({$socketCpu}) no es compatible con la placa madre {$mbd->nombre} ({$socketMbd}).",
                        'sugerencia' => $sugerencia,
                    ];
                }
            }
        }

        // 2. Validación Generación Memoria MBD <-> RAM
        foreach ($mbds as $mbd) {
            $ddrMbd = $this->detectarTipoMemoria($mbd->nombre . ' ' . ($mbd->especificaciones ?? ''));
            if (! $ddrMbd) {
                continue;
            }

            foreach ($rams as $ram) {
                $ddrRam = $this->detectarTipoMemoria($ram->nombre . ' ' . ($ram->especificaciones ?? ''));
                if ($ddrRam && $ddrMbd !== $ddrRam) {
                    $sugerencia = $this->buscarSustitutoCompatible('RAM', $ddrMbd);
                    $alertas[] = [
                        'tipo' => 'memoria',
                        'mensaje' => "Incompatibilidad de Memoria: la placa madre {$mbd->nombre} soporta {$ddrMbd}, pero la memoria {$ram->nombre} es {$ddrRam}.",
                        'sugerencia' => $sugerencia,
                    ];
                }
            }
        }

        return [
            'compatible' => empty($alertas),
            'alertas' => $alertas,
            'checklist' => $checklist,
            'faltantes' => $faltantes,
            'ensamblaje_completo' => empty($faltantes),
        ];
    }

    /**
     * Busca en catálogo una pieza activa con stock disponible > 0 que contenga el estándar requerido.
     *
     * @return array{sku:string, nombre:string, precio_venta:string, moneda_venta:string, stock_disponible:int}|null
     */
    private function buscarSustitutoCompatible(string $prefijoCategoria, string $patronRequerido): ?array
    {
        $candidatos = Producto::with('categoria')
            ->where('estado', 'Activo')
            ->where('stock_disponible', '>', 0)
            ->whereHas('categoria', fn ($q) => $q->where('prefijo_sku', $prefijoCategoria))
            ->get();

        foreach ($candidatos as $cand) {
            $texto = $cand->nombre . ' ' . ($cand->especificaciones ?? '');
            $match = in_array($patronRequerido, self::SOCKETS_CONOCIDOS, true)
                ? $this->detectarSocket($texto) === $patronRequerido
                : $this->detectarTipoMemoria($texto) === $patronRequerido;

            if ($match) {
                return [
                    'sku' => $cand->sku,
                    'nombre' => $cand->nombre,
                    'precio_venta' => (string) $cand->precio_venta,
                    'moneda_venta' => $cand->moneda_venta,
                    'stock_disponible' => (int) $cand->stock_disponible,
                ];
            }
        }

        return null;
    }
}
