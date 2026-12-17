<?php

namespace App\Support;

/**
 * Pasaporte: se guarda en personas.numero_documento solo con letras mayúsculas y números
 * ("ab-123 456" → "AB123456"), sin dígito verificador. Es la misma regla que usó la migración
 * que separó el dígito verificador. Par en el frontend: resources/js/lib/personas/documento.ts.
 */
class Pasaporte
{
    public static function normalizar(string $pasaporte): string
    {
        return (string) preg_replace('/[^A-Z0-9]/', '', strtoupper($pasaporte));
    }

    /** Entre 5 y 20 letras o números (20 es el largo de la columna). */
    public static function esValido(string $pasaporte): bool
    {
        return preg_match('/^[A-Z0-9]{5,20}$/', self::normalizar($pasaporte)) === 1;
    }
}
