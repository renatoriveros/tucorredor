<?php

namespace App\Http\Requests;

use App\Support\Pasaporte;
use App\Support\Rut;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Buscar al dueño de una propiedad por documento: RUT (persona o empresa) o pasaporte.
 * Par en el frontend: resources/js/lib/personas/documento.ts (mismas reglas y mensajes).
 * RegistrarPropietarioRequest reutiliza estas reglas.
 */
class BuscarPropietarioRequest extends FormRequest
{
    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'tipo_documento' => ['required', Rule::in(['rut', 'pasaporte'])],
            'documento' => [
                'required', 'string', 'max:20',
                function (string $campo, mixed $valor, Closure $fail): void {
                    if (! is_string($valor)) {
                        return;
                    }

                    if ($this->input('tipo_documento') === 'pasaporte' && ! Pasaporte::esValido($valor)) {
                        $fail('El pasaporte debe tener entre 5 y 20 letras o números.');
                    }

                    if ($this->input('tipo_documento') === 'rut' && ! Rut::esValido($valor)) {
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
            'tipo_documento.required' => 'Elige si buscas por RUT o por pasaporte.',
            'tipo_documento.in' => 'Elige si buscas por RUT o por pasaporte.',
            'documento.required' => 'Ingresa el RUT o pasaporte del propietario.',
            'documento.max' => 'El documento no puede superar los 20 caracteres.',
        ];
    }
}
