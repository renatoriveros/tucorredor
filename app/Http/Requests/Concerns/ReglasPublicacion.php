<?php

namespace App\Http\Requests\Concerns;

use App\Models\PublicacionPropiedad;
use Illuminate\Validation\Rule;

/**
 * Reglas y mensajes del aviso (publicaciones_propiedad) del formulario "Crear propiedad": operación y
 * precio (tarjeta "Lo esencial") y título, descripción y envío a revisión (tarjeta "Aviso").
 * Va aparte para que StorePropiedadRequest no pase de 300 líneas.
 *
 * Par en el front: resources/js/lib/propiedades/reglas-publicacion.ts (mismas reglas y mensajes).
 */
trait ReglasPublicacion
{
    /** Descripción: texto libre con puntuación de un aviso (¡! ¿? " % $ +), sin < > { } # & * = … */
    private const DESCRIPCION = '/^[\pL\pN\s.,;:\'"()°\/%$+¡!¿?-]+$/u';

    /** Un aviso sin fotos no se revisa ni se publica en la vitrina. */
    public const FOTO_PARA_REVISION = 'Para enviar el aviso a revisión sube al menos una foto.';

    /** Hasta 99.999.999.999 (11 enteros): cabe en decimal(14,2) y en cualquier precio real. */
    private const PRECIO_MAXIMO = 99999999999;

    /**
     * @return array<string, array<int, mixed>>
     */
    protected function reglasPublicacion(): array
    {
        return [
            'operacion' => ['required', Rule::in(PublicacionPropiedad::OPERACIONES)],
            'tipo_moneda_precio' => ['required', Rule::in(PublicacionPropiedad::MONEDAS)],
            // En pesos no hay decimales; en UF, hasta 2 (ej. 5.250,50 UF).
            'precio' => ['required', 'numeric', 'gt:0', 'max:'.self::PRECIO_MAXIMO, $this->enPesos() ? 'decimal:0' : 'decimal:0,2'],
            'gastos_comunes_referenciales' => ['nullable', 'integer', 'min:0', 'max:9999999'],
            // Un borrador se puede guardar sin título ni descripción: se piden al enviarlo a revisión.
            'titulo' => [Rule::requiredIf($this->avisoCompleto(...)), 'nullable', 'string', 'min:10', 'max:200', 'regex:'.self::TEXTO_LIBRE],
            'descripcion' => [Rule::requiredIf($this->avisoCompleto(...)), 'nullable', 'string', 'min:30', 'max:3000', 'regex:'.self::DESCRIPCION],
            'mostrar_direccion_exacta' => ['required', 'boolean'],
            'enviar_revision' => ['required', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function mensajesPublicacion(): array
    {
        return [
            'operacion.required' => 'Elige la operación: venta o arriendo.',
            'operacion.in' => 'Elige una operación válida.',
            'tipo_moneda_precio.required' => 'Elige la moneda del precio.',
            'tipo_moneda_precio.in' => 'La moneda debe ser pesos (CLP) o UF.',
            'precio.required' => 'Ingresa el precio.',
            'precio.numeric' => 'El precio debe ser un número.',
            'precio.gt' => 'El precio debe ser mayor que 0.',
            'precio.max' => 'El precio no puede superar 99.999.999.999.',
            'precio.decimal' => $this->enPesos()
                ? 'En pesos (CLP) el precio va sin decimales.'
                : 'En UF el precio admite como máximo 2 decimales.',
            'gastos_comunes_referenciales.integer' => 'Los gastos comunes van en pesos, sin decimales.',
            'gastos_comunes_referenciales.min' => 'Los gastos comunes no pueden ser negativos.',
            'gastos_comunes_referenciales.max' => 'Los gastos comunes no pueden superar $9.999.999.',
            'titulo.required' => 'Para enviar el aviso a revisión ingresa el título.',
            'titulo.min' => 'El título debe tener al menos 10 caracteres.',
            'titulo.max' => 'El título no puede superar los 200 caracteres.',
            'titulo.regex' => "El título solo puede tener letras, números, espacios y . , ; : ' ( ) ° - /",
            'descripcion.required' => 'Para enviar el aviso a revisión ingresa la descripción.',
            'descripcion.min' => 'La descripción debe tener al menos 30 caracteres.',
            'descripcion.max' => 'La descripción no puede superar los 3.000 caracteres.',
            'descripcion.regex' => 'La descripción no puede tener < > { } [ ] # & * = | ~ ^ @ _ \\ ni `',
            'mostrar_direccion_exacta.required' => 'Indica si se muestra la dirección exacta.',
            'mostrar_direccion_exacta.boolean' => 'Indica si se muestra la dirección exacta.',
            'enviar_revision.required' => 'Indica si el aviso se envía a revisión o queda como borrador.',
            'enviar_revision.boolean' => 'Indica si el aviso se envía a revisión o queda como borrador.',
            'imagenes.required_if_accepted' => self::FOTO_PARA_REVISION,
        ];
    }

    /**
     * El aviso debe estar completo (título y descripción) si va a revisión.
     * UpdatePropiedadRequest también lo exige si el aviso ya está publicado.
     */
    protected function avisoCompleto(): bool
    {
        return $this->boolean('enviar_revision');
    }

    private function enPesos(): bool
    {
        return $this->input('tipo_moneda_precio') === 'CLP';
    }
}
