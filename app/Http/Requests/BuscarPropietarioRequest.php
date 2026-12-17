<?php

namespace App\Http\Requests;

use App\Support\Rut;
use Closure;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Buscar al dueño de una propiedad por RUT (persona o empresa).
 * Par en el frontend: resources/js/lib/rut.ts (rutValido) en components/propiedades/buscador-propietario.tsx.
 */
class BuscarPropietarioRequest extends FormRequest
{
    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'rut' => [
                'required', 'string', 'max:12',
                function (string $campo, mixed $valor, Closure $fail): void {
                    if (! is_string($valor) || ! Rut::esValido($valor)) {
                        $fail('El RUT ingresado no es válido. Revisa el número y el dígito verificador.');
                    }
                },
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'rut.required' => 'Ingresa el RUT del propietario.',
            'rut.max' => 'El RUT no puede superar los 12 caracteres.',
        ];
    }
}
