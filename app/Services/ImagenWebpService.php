<?php

namespace App\Services;

use DomainException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ImagenWebpService
{
    private const MAX_DIMENSION_PX = 1280;

    private const MAX_PESO_BYTES = 500 * 1024; // 500 KB estricto (RNF-11)

    /**
     * Procesa una imagen subida con GD nativo, la redimensiona proporcionalmente (máx 1280px)
     * y la comprime en WebP garantizando un peso menor o igual a 500 KB.
     *
     * @return array{ruta_archivo_webp: string, peso_kb: int}
     */
    public function procesarYGuardar(UploadedFile $archivo, string $subcarpeta = 'ord'): array
    {
        if (! function_exists('imagewebp') || ! function_exists('imagecreatefromstring')) {
            throw new DomainException('La extensión GD con soporte WebP no está disponible en el servidor PHP.');
        }

        $bytesOriginales = @file_get_contents($archivo->getRealPath());
        if ($bytesOriginales === false) {
            throw new DomainException('No se pudo leer el archivo de imagen subido.');
        }

        $imagen = @imagecreatefromstring($bytesOriginales);
        if ($imagen === false) {
            throw new DomainException('Formato de imagen no válido o archivo corrupto. Sube una imagen JPG, PNG o WebP legible.');
        }

        imagepalettetotruecolor($imagen);
        imagealphablending($imagen, true);
        imagesavealpha($imagen, true);

        $anchoOrig = imagesx($imagen);
        $altoOrig = imagesy($imagen);

        if ($anchoOrig > self::MAX_DIMENSION_PX || $altoOrig > self::MAX_DIMENSION_PX) {
            $escala = min(self::MAX_DIMENSION_PX / $anchoOrig, self::MAX_DIMENSION_PX / $altoOrig);
            $nuevoAncho = max(1, (int) round($anchoOrig * $escala));
            $nuevoAlto = max(1, (int) round($altoOrig * $escala));
            $imagen = $this->redimensionar($imagen, $anchoOrig, $altoOrig, $nuevoAncho, $nuevoAlto);
        }

        $webpBinario = $this->comprimirIterativamente($imagen);

        // Si aún supera 500 KB en imágenes extremadamente densas, reducir dimensiones al 75% y recomprimir
        while (strlen($webpBinario) > self::MAX_PESO_BYTES && imagesx($imagen) > 320) {
            $w = imagesx($imagen);
            $h = imagesy($imagen);
            $imagen = $this->redimensionar($imagen, $w, $h, max(320, (int) round($w * 0.75)), max(240, (int) round($h * 0.75)));
            $webpBinario = $this->comprimirIterativamente($imagen);
        }

        imagedestroy($imagen);

        if (strlen($webpBinario) > self::MAX_PESO_BYTES) {
            throw new DomainException('No fue posible comprimir la fotografía por debajo de 500 KB (RNF-11). Intenta con otra toma.');
        }

        $carpetaLimpia = trim(strtolower(preg_replace('/[^a-zA-Z0-9_\-]/', '', $subcarpeta)), '/') ?: 'general';
        $nombreArchivo = now()->format('Ymd_His') . '_' . Str::lower(Str::random(8)) . '.webp';
        $rutaRelativa = "evidencias/{$carpetaLimpia}/{$nombreArchivo}";

        Storage::disk('public')->put($rutaRelativa, $webpBinario);

        $pesoKb = max(1, (int) ceil(strlen($webpBinario) / 1024));

        return [
            'ruta_archivo_webp' => $rutaRelativa,
            'peso_kb' => $pesoKb,
        ];
    }

    /**
     * @param  \GdImage  $origen
     * @return \GdImage
     */
    private function redimensionar($origen, int $wOrig, int $hOrig, int $wNuevo, int $hNuevo)
    {
        $lienzo = imagecreatetruecolor($wNuevo, $hNuevo);
        imagealphablending($lienzo, false);
        imagesavealpha($lienzo, true);
        imagecopyresampled($lienzo, $origen, 0, 0, 0, 0, $wNuevo, $hNuevo, $wOrig, $hOrig);
        imagedestroy($origen);

        return $lienzo;
    }

    /**
     * @param  \GdImage  $imagen
     */
    private function comprimirIterativamente($imagen): string
    {
        $ultimoBinario = '';

        for ($calidad = 82; $calidad >= 22; $calidad -= 10) {
            ob_start();
            imagewebp($imagen, null, $calidad);
            $ultimoBinario = (string) ob_get_clean();

            if ($ultimoBinario !== '' && strlen($ultimoBinario) <= self::MAX_PESO_BYTES) {
                return $ultimoBinario;
            }
        }

        return $ultimoBinario;
    }
}
