<?php

namespace App\Support;

/**
 * RUT chileno (personas y empresas): cuerpo numérico + dígito verificador (0-9 o K, módulo 11).
 *
 * En la base se guardan por separado: personas.numero_documento = "12345678"
 * y personas.digito_verificador = "5". Para mostrarlo se usa formatear(): "12.345.678-5".
 */
final class Rut
{
    /** Cuerpo de 1 a 8 dígitos sin ceros a la izquierda (hasta 99.999.999). */
    private const CUERPO = '/^[1-9]\d{0,7}$/';

    /** Calcula el dígito verificador de un cuerpo de RUT ("12345678" → "5"). */
    public static function calcularDv(string $cuerpo): string
    {
        $suma = 0;
        $multiplicador = 2;

        for ($i = strlen($cuerpo) - 1; $i >= 0; $i--) {
            $suma += (int) $cuerpo[$i] * $multiplicador;
            $multiplicador = $multiplicador === 7 ? 2 : $multiplicador + 1;
        }

        $resto = 11 - ($suma % 11);

        return match ($resto) {
            11 => '0',
            10 => 'K',
            default => (string) $resto,
        };
    }

    /**
     * Separa un RUT escrito de cualquier forma ("12.345.678-5", "12345678-5", "123456785", "12.345.678-k").
     *
     * @return array{cuerpo: string, dv: string}|null null si no tiene forma de RUT.
     */
    public static function separar(string $rut): ?array
    {
        $limpio = strtoupper((string) preg_replace('/[^0-9kK]/', '', $rut));

        if (strlen($limpio) < 2) {
            return null;
        }

        $cuerpo = substr($limpio, 0, -1);
        $dv = substr($limpio, -1);

        if (! preg_match(self::CUERPO, $cuerpo)) {
            return null;
        }

        return ['cuerpo' => $cuerpo, 'dv' => $dv];
    }

    /** true si el RUT tiene forma válida y su dígito verificador corresponde al cuerpo. */
    public static function esValido(string $rut): bool
    {
        $partes = self::separar($rut);

        return $partes !== null && self::calcularDv($partes['cuerpo']) === $partes['dv'];
    }

    /** Formato para mostrar: ("12345678", "5") → "12.345.678-5". */
    public static function formatear(string $cuerpo, string $dv): string
    {
        return number_format((int) $cuerpo, 0, ',', '.').'-'.strtoupper($dv);
    }
}
