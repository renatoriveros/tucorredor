<?php

namespace App\Support;

/**
 * Límites de subida de archivos según la configuración real de PHP
 * (post_max_size y upload_max_filesize), para que el formulario avise
 * antes de enviar en vez de fallar con un error 413.
 */
class LimitesSubida
{
    /** Máximo de imágenes por propiedad. */
    public const MAX_IMAGENES = 10;

    /** Tope de peso por imagen aunque PHP permita más (5 MB). */
    private const MAX_IMAGEN_BYTES = 5 * 1024 * 1024;

    /** Margen para los campos de texto del formulario dentro de post_max_size. */
    private const MARGEN_FORMULARIO_BYTES = 64 * 1024;

    /** Peso máximo de una imagen, en bytes. */
    public static function maxImagenBytes(): int
    {
        $uploadMax = self::iniEnBytes((string) ini_get('upload_max_filesize'));

        return $uploadMax > 0 ? min(self::MAX_IMAGEN_BYTES, $uploadMax) : self::MAX_IMAGEN_BYTES;
    }

    /** Peso máximo de una imagen, en KB (lo que usa la regla "max" de Laravel). */
    public static function maxImagenKb(): int
    {
        return intdiv(self::maxImagenBytes(), 1024);
    }

    /** Peso máximo del total de imágenes de un envío, en bytes. */
    public static function maxTotalBytes(): int
    {
        $postMax = self::iniEnBytes((string) ini_get('post_max_size'));

        return $postMax > 0 ? max(0, $postMax - self::MARGEN_FORMULARIO_BYTES) : PHP_INT_MAX;
    }

    /** Convierte valores de php.ini como "8M" o "1G" a bytes (0 = sin límite). */
    public static function iniEnBytes(string $valor): int
    {
        $valor = trim($valor);

        if ($valor === '' || $valor === '0' || $valor === '-1') {
            return 0;
        }

        $numero = (int) $valor;

        return match (strtolower(substr($valor, -1))) {
            'g' => $numero * 1024 ** 3,
            'm' => $numero * 1024 ** 2,
            'k' => $numero * 1024,
            default => $numero,
        };
    }
}
