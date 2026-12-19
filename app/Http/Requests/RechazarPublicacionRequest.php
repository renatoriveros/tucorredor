<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * El Administrador rechaza un aviso (Admin/RevisionController@rechazar). El motivo es obligatorio:
 * el corredor lo ve en su lista y en el formulario para saber qué corregir.
 * El acceso lo limita la ruta (perfil:admin). Par en el front: lib/revisiones/reglas.ts.
 */
class RechazarPublicacionRequest extends FormRequest
{
    public const MIN_MOTIVO = 10;

    public const MAX_MOTIVO = 500;

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'motivo' => ['required', 'string', 'min:'.self::MIN_MOTIVO, 'max:'.self::MAX_MOTIVO, 'not_regex:/[<>{}]/'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'motivo.required' => 'Escribe el motivo del rechazo: el corredor lo verá para corregir el aviso.',
            'motivo.string' => 'El motivo no se envió correctamente.',
            'motivo.min' => 'El motivo debe tener al menos '.self::MIN_MOTIVO.' caracteres.',
            'motivo.max' => 'El motivo puede tener como máximo '.self::MAX_MOTIVO.' caracteres.',
            'motivo.not_regex' => 'El motivo no puede tener < > { }',
        ];
    }
}
