<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * "Contactar al corredor" en la ficha pública (VitrinaController@consultar). Es público: lo puede
 * enviar cualquiera, por eso además la ruta limita los envíos por minuto.
 * Par en el front: resources/js/lib/vitrina/reglas-consulta.ts (mismas reglas y mensajes).
 */
class StoreConsultaAvisoRequest extends FormRequest
{
    public const MAX_NOMBRE = 60;

    public const MAX_CORREO = 80;

    public const MIN_MENSAJE = 10;

    public const MAX_MENSAJE = 1000;

    private const NOMBRE = '/^[\pL\s\'-]+$/u';

    private const TELEFONO = '/^\+[0-9]{8,15}$/';

    private const CORREO = '/^[A-Za-z0-9._+-]+@[A-Za-z0-9-]+(\.[A-Za-z0-9-]+)*\.[A-Za-z]{2,}$/';

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'nombre' => ['required', 'string', 'max:'.self::MAX_NOMBRE, 'regex:'.self::NOMBRE],
            'correo' => ['required', 'string', 'max:'.self::MAX_CORREO, 'regex:'.self::CORREO],
            'telefono' => ['nullable', 'string', 'regex:'.self::TELEFONO],
            'mensaje' => ['required', 'string', 'min:'.self::MIN_MENSAJE, 'max:'.self::MAX_MENSAJE, 'not_regex:/[<>{}]/'],
            'acepta' => ['accepted'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'nombre.required' => 'Ingresa tu nombre.',
            'nombre.max' => 'El nombre no puede superar los '.self::MAX_NOMBRE.' caracteres.',
            'nombre.regex' => 'El nombre solo puede tener letras, espacios, apóstrofo y guion.',
            'correo.required' => 'Ingresa tu correo para que el corredor te responda.',
            'correo.max' => 'El correo no puede superar los '.self::MAX_CORREO.' caracteres.',
            'correo.regex' => 'Ingresa un correo válido (ej. nombre@correo.cl).',
            'telefono.regex' => 'El teléfono debe tener solo números, entre 8 y 15 dígitos con el código de país (ej. +56912345678).',
            'mensaje.required' => 'Escribe tu mensaje.',
            'mensaje.min' => 'El mensaje debe tener al menos '.self::MIN_MENSAJE.' caracteres.',
            'mensaje.max' => 'El mensaje no puede superar los '.self::MAX_MENSAJE.' caracteres.',
            'mensaje.not_regex' => 'El mensaje no puede tener < > { }',
            'acepta.accepted' => 'Para enviar la consulta acepta compartir tus datos con el corredor.',
            '*.string' => 'Este dato no se envió correctamente.',
        ];
    }
}
