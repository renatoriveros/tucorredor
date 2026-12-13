<?php

namespace App\Http\Requests;

use App\Support\LimitesSubida;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/**
 * Validación del formulario "Crear propiedad".
 *
 * Las mismas reglas y mensajes están replicados en el front en
 * resources/js/lib/propiedades/ (reglas.ts, validar-caracteristica.ts, validar-imagenes.ts):
 * si cambias algo aquí, cámbialo allá.
 */
class StorePropiedadRequest extends FormRequest
{
    /**
     * Id de entidades_roles para "Ofertante" (propietario / arrendador).
     */
    public const ROL_OFERTANTE = 2;

    /** Letras (con tildes y ñ), números, espacios y . , ' ° - / */
    private const TEXTO_DIRECCION = '/^[\pL\pN\s.,\'°\/-]+$/u';

    /** Letras, números, espacios y - / (ej. "4700", "S/N", "123-B") */
    private const NUMERO_CALLE = '/^[\pL\pN\s\/-]+$/u';

    /** Letras, números, espacios y . , ; : ' ( ) ° - / */
    private const TEXTO_LIBRE = '/^[\pL\pN\s.,;:\'()°\/-]+$/u';

    /** Rol SII: números, guion, números (ej. "107-074", "04182-003") */
    private const ROL_AVALUO = '/^\d{1,6}-\d{1,4}$/';

    /** Código postal chileno: 7 dígitos */
    private const CODIGO_POSTAL = '/^\d{7}$/';

    /** @var Collection<int, object{id: int, nombre: string, tipo_dato: string}>|null */
    private ?Collection $catalogo = null;

    /**
     * Características activas del catálogo (dormitorios, baños, piscina…).
     *
     * @return Collection<int, object{id: int, nombre: string, categoria: string, tipo_dato: string, unidad_medida: ?string}>
     */
    public static function catalogoCaracteristicas(): Collection
    {
        return DB::table('catalogo_caracteristicas')
            ->where('activo', true)
            ->orderBy('id_caracteristica')
            ->get(['id_caracteristica as id', 'nombre', 'categoria', 'tipo_dato', 'unidad_medida']);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            // propiedades
            'id_propietario' => [
                'required', 'integer',
                Rule::exists('persona_roles', 'id_persona_rol')
                    ->where('id_entidad_rol', self::ROL_OFERTANTE)
                    ->where('activo', true),
            ],
            'id_tipo_propiedad' => [
                'required', 'integer',
                Rule::exists('tipos_propiedad', 'id_tipo_propiedad')->where('activo', true),
            ],
            'rol_avaluo' => ['nullable', 'string', 'max:50', 'regex:'.self::ROL_AVALUO],
            'superficie_total_m2' => ['required', 'numeric', 'decimal:0,2', 'gt:0', 'max:999999.99'],
            'superficie_util_m2' => ['nullable', 'numeric', 'decimal:0,2', 'gt:0', 'max:999999.99', 'lte:superficie_total_m2'],
            'anio_construccion' => ['nullable', 'integer', 'min:1800', 'max:'.$this->anioMaximo()],

            // direcciones (la región no se guarda: se deduce de la comuna)
            'id_region' => [
                'required', 'integer',
                Rule::exists('regiones', 'id_region')->where('activo', true),
            ],
            'id_comuna' => [
                'required', 'integer',
                Rule::exists('comunas', 'id_comuna')
                    ->where('activo', true)
                    ->where('id_region', $this->integer('id_region')),
            ],
            'calle' => ['required', 'string', 'min:2', 'max:150', 'regex:'.self::TEXTO_DIRECCION],
            'numero' => ['required', 'string', 'max:30', 'regex:'.self::NUMERO_CALLE],
            'depto_casa_oficina' => ['nullable', 'string', 'max:50', 'regex:'.self::TEXTO_DIRECCION],
            'villa_condominio' => ['nullable', 'string', 'max:150', 'regex:'.self::TEXTO_DIRECCION],
            'codigo_postal' => ['nullable', 'string', 'regex:'.self::CODIGO_POSTAL],
            'referencia' => ['nullable', 'string', 'max:255', 'regex:'.self::TEXTO_LIBRE],
            'latitud' => ['nullable', 'required_with:longitud', 'numeric', 'between:-90,90', 'decimal:0,8'],
            'longitud' => ['nullable', 'required_with:latitud', 'numeric', 'between:-180,180', 'decimal:0,8'],

            // propiedad_caracteristicas: solo ids del catálogo, cada una según su tipo de dato
            'caracteristicas' => ['nullable', 'array:'.$this->catalogo()->pluck('id')->implode(',')],
            ...$this->reglasCaracteristicas(),

            // propiedad_multimedia: la primera imagen es la portada
            'imagenes' => ['nullable', 'array', 'max:'.LimitesSubida::MAX_IMAGENES],
            'imagenes.*' => ['file', 'mimes:jpg,jpeg,png,webp', 'max:'.LimitesSubida::maxImagenKb()],
        ];
    }

    /**
     * Mensajes en español por campo y regla (iguales a los del front).
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        $anioMaximo = $this->anioMaximo();
        $maxImagenMb = round(LimitesSubida::maxImagenBytes() / 1024 / 1024, 1);
        $maxImagenes = LimitesSubida::MAX_IMAGENES;

        return [
            'id_propietario.required' => 'Selecciona un propietario.',
            'id_propietario.integer' => 'Selecciona un propietario válido.',
            'id_propietario.exists' => 'El propietario seleccionado no existe o no tiene el rol de ofertante.',

            'id_tipo_propiedad.required' => 'Selecciona el tipo de propiedad.',
            'id_tipo_propiedad.integer' => 'Selecciona un tipo de propiedad válido.',
            'id_tipo_propiedad.exists' => 'El tipo de propiedad seleccionado no es válido.',

            'rol_avaluo.max' => 'El rol de avalúo no puede superar los 50 caracteres.',
            'rol_avaluo.regex' => 'El rol de avalúo debe tener el formato 12345-678 (solo números y un guion).',

            'superficie_total_m2.required' => 'Ingresa la superficie total.',
            'superficie_total_m2.numeric' => 'La superficie total debe ser un número.',
            'superficie_total_m2.decimal' => 'La superficie total admite como máximo 2 decimales.',
            'superficie_total_m2.gt' => 'La superficie total debe ser mayor que 0.',
            'superficie_total_m2.max' => 'La superficie total no puede superar los 999.999,99 m².',

            'superficie_util_m2.numeric' => 'La superficie útil debe ser un número.',
            'superficie_util_m2.decimal' => 'La superficie útil admite como máximo 2 decimales.',
            'superficie_util_m2.gt' => 'La superficie útil debe ser mayor que 0.',
            'superficie_util_m2.max' => 'La superficie útil no puede superar los 999.999,99 m².',
            'superficie_util_m2.lte' => 'La superficie útil no puede ser mayor que la superficie total.',

            'anio_construccion.integer' => 'El año de construcción debe ser un número entero.',
            'anio_construccion.min' => 'El año de construcción no puede ser anterior a 1800.',
            'anio_construccion.max' => "El año de construcción no puede ser posterior a {$anioMaximo}.",

            'id_region.required' => 'Selecciona una región.',
            'id_region.integer' => 'Selecciona una región válida.',
            'id_region.exists' => 'La región seleccionada no es válida.',

            'id_comuna.required' => 'Selecciona una comuna.',
            'id_comuna.integer' => 'Selecciona una comuna válida.',
            'id_comuna.exists' => 'La comuna seleccionada no pertenece a la región elegida.',

            'calle.required' => 'Ingresa la calle.',
            'calle.min' => 'La calle debe tener al menos 2 caracteres.',
            'calle.max' => 'La calle no puede superar los 150 caracteres.',
            'calle.regex' => "La calle solo puede tener letras, números, espacios y . , ' ° - /",

            'numero.required' => 'Ingresa el número.',
            'numero.max' => 'El número no puede superar los 30 caracteres.',
            'numero.regex' => 'El número solo puede tener letras, números, espacios y - / (ej. 4700 o S/N).',

            'depto_casa_oficina.max' => 'El depto / casa / oficina no puede superar los 50 caracteres.',
            'depto_casa_oficina.regex' => "El depto / casa / oficina solo puede tener letras, números, espacios y . , ' ° - /",

            'villa_condominio.max' => 'La villa / condominio no puede superar los 150 caracteres.',
            'villa_condominio.regex' => "La villa / condominio solo puede tener letras, números, espacios y . , ' ° - /",

            'codigo_postal.regex' => 'El código postal debe tener exactamente 7 dígitos.',

            'referencia.max' => 'La referencia no puede superar los 255 caracteres.',
            'referencia.regex' => "La referencia solo puede tener letras, números, espacios y . , ; : ' ( ) ° - /",

            'latitud.required_with' => 'Si ingresas la longitud, ingresa también la latitud.',
            'latitud.numeric' => 'La latitud debe ser un número (ej. -33.4489).',
            'latitud.between' => 'La latitud debe estar entre -90 y 90.',
            'latitud.decimal' => 'La latitud admite como máximo 8 decimales.',
            'longitud.required_with' => 'Si ingresas la latitud, ingresa también la longitud.',
            'longitud.numeric' => 'La longitud debe ser un número (ej. -70.6693).',
            'longitud.between' => 'La longitud debe estar entre -180 y 180.',
            'longitud.decimal' => 'La longitud admite como máximo 8 decimales.',

            'caracteristicas.array' => 'Hay características que no existen en el catálogo.',
            'caracteristicas.*.integer' => ':attribute debe ser un número entero.',
            'caracteristicas.*.numeric' => ':attribute debe ser un número.',
            'caracteristicas.*.decimal' => ':attribute admite como máximo 2 decimales.',
            'caracteristicas.*.min' => ':attribute no puede ser negativo.',
            'caracteristicas.*.max' => ':attribute supera el máximo permitido (:max).',
            'caracteristicas.*.in' => 'Elige Sí o No en :attribute.',
            'caracteristicas.*.regex' => ":attribute solo puede tener letras, números, espacios y . , ; : ' ( ) ° - /",

            'imagenes.array' => 'Las imágenes no se enviaron correctamente.',
            'imagenes.max' => "Puedes subir como máximo {$maxImagenes} imágenes.",
            'imagenes.*.file' => 'La imagen :position no se pudo subir.',
            'imagenes.*.uploaded' => "La imagen :position no se pudo subir: puede pesar como máximo {$maxImagenMb} MB.",
            'imagenes.*.mimes' => 'La imagen :position debe ser JPG, PNG o WebP.',
            'imagenes.*.max' => "La imagen :position no puede pesar más de {$maxImagenMb} MB.",

            '*.string' => 'Este campo debe ser texto.',
        ];
    }

    /**
     * Nombres legibles para las características (para :attribute).
     *
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return $this->catalogo()
            ->mapWithKeys(fn ($c) => ["caracteristicas.{$c->id}" => $c->nombre])
            ->all();
    }

    /**
     * @return array<string, array<int, string>>
     */
    private function reglasCaracteristicas(): array
    {
        return $this->catalogo()
            ->mapWithKeys(fn ($c) => ["caracteristicas.{$c->id}" => match ($c->tipo_dato) {
                'entero' => ['nullable', 'integer', 'min:0', 'max:99'],
                'decimal' => ['nullable', 'numeric', 'decimal:0,2', 'min:0', 'max:999999.99'],
                'booleano' => ['nullable', 'in:si,no'],
                default => ['nullable', 'string', 'max:255', 'regex:'.self::TEXTO_LIBRE],
            }])
            ->all();
    }

    /**
     * @return Collection<int, object{id: int, nombre: string, tipo_dato: string}>
     */
    private function catalogo(): Collection
    {
        return $this->catalogo ??= self::catalogoCaracteristicas();
    }

    private function anioMaximo(): int
    {
        return now()->year + 5;
    }
}
