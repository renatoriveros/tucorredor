<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\SoloPropiedadDelCorredor;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Dar de baja o reactivar una propiedad (PropiedadController@destroy y @reactivar).
 *
 * Solo el corredor de la propiedad puede hacerlo: si no es suya responde 404 (no revela que existe).
 * El motivo es opcional. Par en el front: lib/propiedades/reglas-baja.ts (mismos mensajes).
 */
class BajaPropiedadRequest extends FormRequest
{
    public const MAX_MOTIVO = 150;

    use SoloPropiedadDelCorredor;

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'motivo_baja' => ['nullable', 'string', 'max:'.self::MAX_MOTIVO, 'regex:/^[\pL\pN\s.,;:\'()°\/-]+$/u'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'motivo_baja.string' => 'El motivo no se envió correctamente.',
            'motivo_baja.max' => 'El motivo puede tener como máximo '.self::MAX_MOTIVO.' caracteres.',
            'motivo_baja.regex' => "El motivo solo puede tener letras, números, espacios y . , ; : ' ( ) ° - /",
        ];
    }
}
