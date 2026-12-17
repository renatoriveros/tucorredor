<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Elegir o cambiar el perfil activo: solo llega el id_persona_rol de la tarjeta o del menú.
 * Que ese perfil sea del usuario y esté activo lo comprueba PerfilService::activar().
 * Par en el frontend: no tiene campos que escribir (pages/perfiles/elegir.tsx y selector-perfil.tsx).
 */
class ActivarPerfilRequest extends FormRequest
{
    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'id_persona_rol' => ['required', 'integer'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'id_persona_rol.required' => 'Elige un perfil para continuar.',
            'id_persona_rol.integer' => 'Elige un perfil válido.',
        ];
    }
}
