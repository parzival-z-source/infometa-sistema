<?php

namespace App\Services;

/**
 * Generador ligero de Código QR en SVG puro (ISO/IEC 18004, Modo Byte, Nivel ECC L, Versiones 1 a 10).
 * Sin dependencias externas para Handoff Móvil en Taller (RF-13.1).
 */
class QrSvgService
{
    /**
     * Tabla de Versiones 1..10 en Nivel L:
     * [totalDataCodewords, ecCodewordsPerBlock, numBlocksGroup1, dataCwGroup1, numBlocksGroup2, dataCwGroup2]
     */
    private const VERSIONES_L = [
        1 => [19, 7, 1, 19, 0, 0],
        2 => [34, 10, 1, 34, 0, 0],
        3 => [55, 15, 1, 55, 0, 0],
        4 => [80, 20, 1, 80, 0, 0],
        5 => [108, 26, 1, 108, 0, 0],
        6 => [136, 18, 2, 68, 0, 0],
        7 => [156, 20, 2, 78, 0, 0],
        8 => [194, 24, 2, 97, 0, 0],
        9 => [232, 30, 2, 116, 0, 0],
        10 => [274, 18, 2, 68, 2, 69],
    ];

    private const ALINEAMIENTO = [
        1 => [],
        2 => [6, 18],
        3 => [6, 22],
        4 => [6, 26],
        5 => [6, 30],
        6 => [6, 34],
        7 => [6, 22, 38],
        8 => [6, 24, 42],
        9 => [6, 26, 46],
        10 => [6, 28, 50],
    ];

    private const VERSION_INFO = [
        7 => 0x07C94,
        8 => 0x085BC,
        9 => 0x09A99,
        10 => 0x0A4D3,
    ];

    public function generarSvg(string $texto, int $tamanoPx = 210): string
    {
        $bytes = array_values(unpack('C*', $texto));
        $len = count($bytes);

        $version = 1;
        foreach (self::VERSIONES_L as $v => $cfg) {
            $bitsCabecera = $v <= 9 ? 12 : 20; // 4 modo + (8 o 16 longitud)
            $capacidadBytes = (int) floor(($cfg[0] * 8 - $bitsCabecera) / 8);
            if ($len <= $capacidadBytes) {
                $version = $v;
                break;
            }
        }

        [$totalDataCw, $ecPerBlock, $b1, $d1, $b2, $d2] = self::VERSIONES_L[$version];

        // 1. Codificar bitstream Modo Byte (0100)
        $bits = '0100';
        $bits .= str_pad(decbin($len), $version <= 9 ? 8 : 16, '0', STR_PAD_LEFT);
        foreach ($bytes as $b) {
            $bits .= str_pad(decbin($b), 8, '0', STR_PAD_LEFT);
        }

        $maxBits = $totalDataCw * 8;
        $bits .= str_repeat('0', min(4, $maxBits - strlen($bits)));
        if (strlen($bits) % 8 !== 0) {
            $bits .= str_repeat('0', 8 - (strlen($bits) % 8));
        }

        $dataCodewords = [];
        for ($i = 0; $i < strlen($bits); $i += 8) {
            $dataCodewords[] = bindec(substr($bits, $i, 8));
        }

        $pads = [0xEC, 0x11];
        $padIdx = 0;
        while (count($dataCodewords) < $totalDataCw) {
            $dataCodewords[] = $pads[$padIdx % 2];
            $padIdx++;
        }

        // 2. Dividir en bloques y calcular Reed-Solomon
        $bloquesDatos = [];
        $bloquesEc = [];
        $offset = 0;

        for ($i = 0; $i < $b1; $i++) {
            $bloque = array_slice($dataCodewords, $offset, $d1);
            $offset += $d1;
            $bloquesDatos[] = $bloque;
            $bloquesEc[] = $this->calcularReedSolomon($bloque, $ecPerBlock);
        }
        for ($i = 0; $i < $b2; $i++) {
            $bloque = array_slice($dataCodewords, $offset, $d2);
            $offset += $d2;
            $bloquesDatos[] = $bloque;
            $bloquesEc[] = $this->calcularReedSolomon($bloque, $ecPerBlock);
        }

        // Intercalar codewords
        $finalCw = [];
        $maxDataLen = max($d1, $d2);
        for ($col = 0; $col < $maxDataLen; $col++) {
            foreach ($bloquesDatos as $bl) {
                if (isset($bl[$col])) {
                    $finalCw[] = $bl[$col];
                }
            }
        }
        for ($col = 0; $col < $ecPerBlock; $col++) {
            foreach ($bloquesEc as $ec) {
                $finalCw[] = $ec[$col];
            }
        }

        $streamFinal = '';
        foreach ($finalCw as $cw) {
            $streamFinal .= str_pad(decbin($cw), 8, '0', STR_PAD_LEFT);
        }
        // Remainder bits para versiones 2..6
        if ($version >= 2 && $version <= 6) {
            $streamFinal .= '0000000';
        }

        // 3. Construir matriz
        $size = 17 + 4 * $version;
        $matriz = array_fill(0, $size, array_fill(0, $size, null));
        $reservado = array_fill(0, $size, array_fill(0, $size, false));

        $this->colocarFinder($matriz, $reservado, 0, 0, $size);
        $this->colocarFinder($matriz, $reservado, $size - 7, 0, $size);
        $this->colocarFinder($matriz, $reservado, 0, $size - 7, $size);

        // Patrones de alineamiento
        $centros = self::ALINEAMIENTO[$version];
        foreach ($centros as $r) {
            foreach ($centros as $c) {
                if ($reservado[$r][$c]) {
                    continue;
                }
                for ($dr = -2; $dr <= 2; $dr++) {
                    for ($dc = -2; $dc <= 2; $dc++) {
                        $oscuro = max(abs($dr), abs($dc)) !== 1;
                        $matriz[$r + $dr][$c + $dc] = $oscuro;
                        $reservado[$r + $dr][$c + $dc] = true;
                    }
                }
            }
        }

        // Timing patterns
        for ($i = 8; $i < $size - 8; $i++) {
            if (! $reservado[6][$i]) {
                $matriz[6][$i] = ($i % 2 === 0);
                $reservado[6][$i] = true;
            }
            if (! $reservado[$i][6]) {
                $matriz[$i][6] = ($i % 2 === 0);
                $reservado[$i][6] = true;
            }
        }

        // Módulo oscuro fijo y reserva de áreas de formato
        $matriz[4 * $version + 9][8] = true;
        $reservado[4 * $version + 9][8] = true;

        for ($i = 0; $i < 9; $i++) {
            if ($i < $size) {
                $reservado[8][$i] = true;
                $reservado[$i][8] = true;
            }
        }
        for ($i = 0; $i < 8; $i++) {
            $reservado[8][$size - 1 - $i] = true;
            $reservado[$size - 1 - $i][8] = true;
        }

        // Información de versión (v7..v10)
        if ($version >= 7) {
            $vInfo = self::VERSION_INFO[$version];
            for ($i = 0; $i < 18; $i++) {
                $bit = (($vInfo >> $i) & 1) === 1;
                $a = (int) floor($i / 3);
                $b = ($i % 3) + $size - 11;
                $matriz[$a][$b] = $bit;
                $reservado[$a][$b] = true;
                $matriz[$b][$a] = $bit;
                $reservado[$b][$a] = true;
            }
        }

        // 4. Colocar bits en zigzag con máscara 0 ((r + c) % 2 === 0)
        $bitIdx = 0;
        $arriba = true;
        for ($col = $size - 1; $col >= 1; $col -= 2) {
            if ($col === 6) {
                $col--;
            }
            for ($step = 0; $step < $size; $step++) {
                $r = $arriba ? ($size - 1 - $step) : $step;
                for ($dx = 0; $dx < 2; $dx++) {
                    $c = $col - $dx;
                    if ($reservado[$r][$c]) {
                        continue;
                    }
                    $bit = ($bitIdx < strlen($streamFinal)) && ($streamFinal[$bitIdx] === '1');
                    $bitIdx++;
                    if (($r + $c) % 2 === 0) {
                        $bit = ! $bit;
                    }
                    $matriz[$r][$c] = $bit;
                }
            }
            $arriba = ! $arriba;
        }

        // 5. Bits de formato para Nivel L (01) + Máscara 0 (000) => 0x77C4
        $fmt = 0x77C4;
        $posicionesA = [
            [8, 0], [8, 1], [8, 2], [8, 3], [8, 4], [8, 5], [8, 7], [8, 8],
            [7, 8], [5, 8], [4, 8], [3, 8], [2, 8], [1, 8], [0, 8],
        ];
        for ($i = 0; $i < 15; $i++) {
            $bit = (($fmt >> (14 - $i)) & 1) === 1;
            [$ra, $ca] = $posicionesA[$i];
            $matriz[$ra][$ca] = $bit;

            if ($i < 7) {
                $matriz[$size - 1 - $i][8] = $bit;
            } else {
                $matriz[8][$size - 15 + $i] = $bit;
            }
        }

        // 6. Renderizar SVG con margen quiet-zone de 4 módulos
        $margen = 4;
        $viewSize = $size + $margen * 2;
        $paths = '';

        for ($r = 0; $r < $size; $r++) {
            for ($c = 0; $c < $size; $c++) {
                if ($matriz[$r][$c]) {
                    $x = $c + $margen;
                    $y = $r + $margen;
                    $paths .= "M{$x},{$y}h1v1h-1z";
                }
            }
        }

        return sprintf(
            '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 %d %d" width="%d" height="%d" shape-rendering="crispEdges"><rect width="100%%" height="100%%" fill="#FFFFFF"/><path d="%s" fill="#121D30"/></svg>',
            $viewSize,
            $viewSize,
            $tamanoPx,
            $tamanoPx,
            $paths
        );
    }

    private function colocarFinder(array &$matriz, array &$reservado, int $top, int $left, int $size): void
    {
        for ($r = -1; $r <= 7; $r++) {
            for ($c = -1; $c <= 7; $c++) {
                $rr = $top + $r;
                $cc = $left + $c;
                if ($rr < 0 || $rr >= $size || $cc < 0 || $cc >= $size) {
                    continue;
                }
                $enBordeSeparador = ($r === -1 || $r === 7 || $c === -1 || $c === 7);
                if ($enBordeSeparador) {
                    $matriz[$rr][$cc] = false;
                } else {
                    $oscuro = ($r === 0 || $r === 6 || $c === 0 || $c === 6 || ($r >= 2 && $r <= 4 && $c >= 2 && $c <= 4));
                    $matriz[$rr][$cc] = $oscuro;
                }
                $reservado[$rr][$cc] = true;
            }
        }
    }

    /**
     * Calcula bytes de corrección de errores Reed-Solomon en GF(256) con polinomio primitivo 0x11D.
     *
     * @param  array<int, int>  $datos
     * @return array<int, int>
     */
    private function calcularReedSolomon(array $datos, int $gradoEc): array
    {
        [$exp, $log] = $this->tablasGf256();

        $gen = [1];
        for ($i = 0; $i < $gradoEc; $i++) {
            $siguiente = array_fill(0, count($gen) + 1, 0);
            for ($j = 0; $j < count($gen); $j++) {
                $siguiente[$j] ^= $gen[$j];
                $siguiente[$j + 1] ^= $this->gfMul($gen[$j], $exp[$i], $exp, $log);
            }
            $gen = $siguiente;
        }

        $residuo = array_fill(0, $gradoEc, 0);
        foreach ($datos as $byte) {
            $factor = $byte ^ array_shift($residuo);
            $residuo[] = 0;
            if ($factor !== 0) {
                for ($j = 0; $j < $gradoEc; $j++) {
                    $residuo[$j] ^= $this->gfMul($gen[$j + 1], $factor, $exp, $log);
                }
            }
        }

        return $residuo;
    }

    private function tablasGf256(): array
    {
        static $cache = null;
        if ($cache !== null) {
            return $cache;
        }

        $exp = array_fill(0, 512, 0);
        $log = array_fill(0, 256, 0);
        $x = 1;
        for ($i = 0; $i < 255; $i++) {
            $exp[$i] = $x;
            $log[$x] = $i;
            $x <<= 1;
            if ($x & 0x100) {
                $x ^= 0x11D;
            }
        }
        for ($i = 255; $i < 512; $i++) {
            $exp[$i] = $exp[$i - 255];
        }

        return $cache = [$exp, $log];
    }

    private function gfMul(int $a, int $b, array $exp, array $log): int
    {
        if ($a === 0 || $b === 0) {
            return 0;
        }

        return $exp[$log[$a] + $log[$b]];
    }
}
