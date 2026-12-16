<?php

namespace App\Http\Requests\Auth;

use App\Support\Rut;
use Closure;
use Laravel\Fortify\Http\Requests\LoginRequest as FortifyLoginRequest;

/**
 * Validación del formulario de login: RUT + contraseña, con mensajes en español.
 * Reemplaza al LoginRequest de Fortify (ver FortifyServiceProvider::register()).
 * Par en el frontend: resources/js/lib/rut.ts (mismas reglas y mensaje).
 */
class LoginRequest extends FortifyLoginRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'rut' => [
                'required', 'string', 'max:12',
                // El cálculo del dígito verificador está en app/Support/Rut.php.
                function (string $campo, mixed $valor, Closure $fail): void {
                    if (! is_string($valor) || ! Rut::esValido($valor)) {
                        $fail('El RUT ingresado no es válido. Revisa el número y el dígito verificador.');
                    }
                },
            ],
            'password' => ['required', 'string'],
            'remember' => ['sometimes'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'rut.required' => 'Ingresa tu RUT.',
            'rut.string' => 'Ingresa tu RUT.',
            'rut.max' => 'El RUT no puede tener más de 12 caracteres.',
            'password.required' => 'Ingresa tu contraseña.',
            'password.string' => 'Ingresa tu contraseña.',
        ];
    }
}
