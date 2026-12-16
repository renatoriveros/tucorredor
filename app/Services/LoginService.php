<?php

namespace App\Services;

use App\Models\TipoDocumento;
use App\Models\User;
use App\Support\Rut;
use Illuminate\Support\Facades\Hash;

/**
 * Inicio de sesión con RUT y contraseña.
 *
 * Tablas: personas (numero_documento + digito_verificador, tipo RUT) → users (password).
 * Las empresas (RUT_EMPRESA) no inician sesión: entran las personas que trabajan para ellas.
 */
class LoginService
{
    /**
     * Devuelve el usuario si el RUT y la contraseña coinciden; null en cualquier otro caso
     * (RUT inexistente, persona sin cuenta o contraseña incorrecta), sin decir cuál fue.
     */
    public function autenticarPorRut(string $rut, string $password): ?User
    {
        $partes = Rut::separar($rut);

        if ($partes === null) {
            return null;
        }

        $user = User::query()
            ->whereHas('persona', fn ($persona) => $persona
                ->where('numero_documento', $partes['cuerpo'])
                ->where('digito_verificador', $partes['dv'])
                ->whereHas('tipoDocumento', fn ($tipo) => $tipo->where('codigo', TipoDocumento::RUT)))
            ->first();

        return $user !== null && Hash::check($password, $user->password) ? $user : null;
    }

    /** Clave para limitar intentos: el mismo RUT escrito con o sin puntos cuenta como uno solo. */
    public static function claveLimiteIntentos(string $rut, string $ip): string
    {
        $partes = Rut::separar($rut);
        $normalizado = $partes !== null ? $partes['cuerpo'].$partes['dv'] : strtolower(trim($rut));

        return $normalizado.'|'.$ip;
    }
}
