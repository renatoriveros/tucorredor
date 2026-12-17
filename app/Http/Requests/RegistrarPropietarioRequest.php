<?php

namespace App\Http\Requests;

use App\Services\PersonaService;
use Illuminate\Validation\Rule;

/**
 * Registrar al dueño de una propiedad (persona nueva o una persona existente sin perfil de dueño).
 * Si la persona ya existe solo se necesita su documento: nombre y contactos se piden solo a una nueva.
 * Par en el frontend: resources/js/lib/personas/reglas-propietario.ts (mismas reglas y mensajes).
 */
class RegistrarPropietarioRequest extends BuscarPropietarioRequest
{
    /** Largo máximo de nombres, apellidos, razón social y correo (se ve con un contador en el front). */
    public const LARGO_MAXIMO = 50;

    /** Personas: letras (con tildes y ñ), espacios, apóstrofo y guion (O'Higgins, Pérez-Cotapos). */
    private const NOMBRE = '/^[\pL\s\'-]+$/u';

    /** Empresas: lo anterior más números, punto y coma (Inversiones Sur 2 Ltda.). */
    private const RAZON_SOCIAL = '/^[\pL\pN\s.,\'-]+$/u';

    /** "+" y solo números: código de país + número, de 8 a 15 dígitos (+56912345678). */
    private const TELEFONO = '/^\+[0-9]{8,15}$/';

    /** Correo sin símbolos raros: letras, números y . _ + - antes de la @. */
    private const EMAIL = '/^[A-Za-z0-9._+-]+@[A-Za-z0-9-]+(\.[A-Za-z0-9-]+)*\.[A-Za-z]{2,}$/';

    private ?bool $esNueva = null;

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        $nueva = fn () => $this->esPersonaNueva();
        $persona = fn () => $nueva() && ! $this->boolean('es_empresa');

        return [
            ...parent::rules(),
            'es_empresa' => ['sometimes', 'boolean'],
            'nombres' => [Rule::requiredIf($nueva), 'nullable', 'string', 'max:'.self::LARGO_MAXIMO,
                'regex:'.($this->boolean('es_empresa') ? self::RAZON_SOCIAL : self::NOMBRE)],
            'apellidos' => [Rule::requiredIf($persona), 'nullable', 'string', 'max:'.self::LARGO_MAXIMO, 'regex:'.self::NOMBRE],
            'telefono' => [Rule::requiredIf($nueva), 'nullable', 'string', 'regex:'.self::TELEFONO],
            'email' => ['nullable', 'string', 'max:'.self::LARGO_MAXIMO, 'regex:'.self::EMAIL],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        $empresa = $this->boolean('es_empresa');

        return [
            ...parent::messages(),
            'nombres.required' => $empresa ? 'Ingresa la razón social.' : 'Ingresa los nombres.',
            'nombres.max' => $empresa ? 'La razón social no puede superar los 50 caracteres.' : 'Los nombres no pueden superar los 50 caracteres.',
            'nombres.regex' => $empresa
                ? 'La razón social solo puede tener letras, números, espacios y . , \' -'
                : 'Los nombres solo pueden tener letras, espacios, apóstrofo y guion.',
            'apellidos.required' => 'Ingresa los apellidos.',
            'apellidos.max' => 'Los apellidos no pueden superar los 50 caracteres.',
            'apellidos.regex' => 'Los apellidos solo pueden tener letras, espacios, apóstrofo y guion.',
            'telefono.required' => 'Ingresa un teléfono de contacto.',
            'telefono.regex' => 'El teléfono debe tener solo números, entre 8 y 15 dígitos con el código de país (ej. +56912345678).',
            'email.regex' => 'Ingresa un correo válido (ej. nombre@correo.cl).',
            'email.max' => 'El correo no puede superar los 50 caracteres.',
        ];
    }

    /** Solo a una persona nueva se le piden nombre y contactos. */
    private function esPersonaNueva(): bool
    {
        return $this->esNueva ??= app(PersonaService::class)->buscarPorDocumento(
            (string) $this->input('tipo_documento'),
            (string) $this->input('documento'),
        ) === null;
    }
}
