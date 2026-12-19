<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\ReglasLegal;
use App\Http\Requests\Concerns\ReglasPublicacion;
use App\Models\CatalogoCaracteristica;
use App\Models\EntidadRol;
use App\Models\Propiedad;
use App\Services\PropiedadService;
use App\Support\LimitesSubida;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Exists;

/**
 * Validación del formulario "Crear propiedad".
 *
 * Las mismas reglas y mensajes están replicados en el front en
 * resources/js/lib/propiedades/ (reglas.ts, validar-caracteristica.ts, validar-imagenes.ts):
 * si cambias algo aquí, cámbialo allá. Operación y precio: Concerns\ReglasPublicacion; paso 3 (legal): Concerns\ReglasLegal.
 */
class StorePropiedadRequest extends FormRequest
{
    use ReglasLegal;
    use ReglasPublicacion;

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

    /** @var Collection<int, CatalogoCaracteristica>|null */
    private ?Collection $catalogo = null;

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            // propiedades
            // Dueño: perfil activo de Corredor, Corredor dependiente u Ofertante (se busca por RUT).
            // El representante no viene del formulario: es el perfil activo del corredor (PropiedadController).
            'id_propietario' => ['required', 'integer', $this->perfilPropiedad()],
            'id_tipo_propiedad' => [
                'required', 'integer',
                Rule::exists('tipos_propiedad', 'id_tipo_propiedad')->where('activo', true),
            ],
            'rol_avaluo' => ['required', 'string', 'max:11', 'regex:'.self::ROL_AVALUO, $this->rolNoRepetido(...)],
            'superficie_total_m2' => ['required', 'numeric', 'decimal:0,2', 'gt:0', 'max:999999.99'],
            'superficie_util_m2' => ['nullable', 'numeric', 'decimal:0,2', 'gt:0', 'max:999999.99', 'lte:superficie_total_m2'],
            'anio_construccion' => ['nullable', 'integer', 'min:1800', 'max:'.$this->anioMaximo()],
            'estado_conservacion' => ['nullable', Rule::in(Propiedad::CONSERVACION)],
            'estado_ocupacion' => ['nullable', Rule::in(Propiedad::OCUPACION)],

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

            // mandatos_propiedad: lo acordado con el dueño al captar
            'tipo_mandato' => ['required', Rule::in(['exclusivo', 'abierto'])],
            'comision_pactada_pct' => ['required', 'numeric', 'decimal:0,2', 'gt:0', 'max:100'],
            'permite_canje' => ['required', 'boolean'],
            // Sin canje no se reparte la comisión: el porcentaje no se pide ni se guarda.
            'split_canje_pct' => ['exclude_unless:permite_canje,true', 'required', 'numeric', 'decimal:0,2', 'min:0', 'max:100'],
            'fecha_inicio' => ['required', 'date_format:Y-m-d'],
            // La exclusividad siempre tiene plazo (sin máximo); un mandato abierto puede no tenerlo.
            'fecha_termino' => ['required_if:tipo_mandato,exclusivo', 'nullable', 'date_format:Y-m-d', 'after:fecha_inicio'],
            'codigo_interno_corredor' => ['nullable', 'string', 'max:50', 'regex:/^\d+$/'],
            'notas_confidenciales_llaves' => ['nullable', 'string', 'max:1000', 'not_regex:/[%=!]/'],

            // publicaciones_propiedad: la oferta (se guarda como borrador o activa)
            ...$this->reglasPublicacion(),

            // Paso 3: inscripción, avalúo, seguros y servicios (todo opcional)
            ...$this->reglasLegal(),

            // propiedad_caracteristicas: solo ids del catálogo, cada una según su tipo de dato
            'caracteristicas' => ['nullable', 'array:'.$this->catalogo()->pluck('id')->implode(',')],
            ...$this->reglasCaracteristicas(),

            // propiedad_multimedia: la primera imagen es la portada
            // Para ir a revisión el aviso necesita al menos una foto.
            'imagenes' => ['required_if_accepted:enviar_revision', 'nullable', 'array', 'max:'.LimitesSubida::MAX_IMAGENES],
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
            'id_propietario.required' => 'Busca al propietario por su RUT y selecciónalo.',
            'id_propietario.integer' => 'Selecciona un propietario válido.',
            'id_propietario.exists' => 'El propietario seleccionado no existe o no tiene un perfil activo.',

            'id_tipo_propiedad.required' => 'Selecciona el tipo de propiedad.',
            'id_tipo_propiedad.integer' => 'Selecciona un tipo de propiedad válido.',
            'id_tipo_propiedad.exists' => 'El tipo de propiedad seleccionado no es válido.',

            'rol_avaluo.required' => 'Ingresa el rol de avalúo (SII).',
            'rol_avaluo.max' => 'El rol de avalúo no puede superar los 11 caracteres.',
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
            'estado_conservacion.in' => 'Elige un estado de conservación de la lista.',
            'estado_ocupacion.in' => 'Elige una ocupación de la lista.',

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

            'tipo_mandato.required' => 'Elige el tipo de mandato.',
            'tipo_mandato.in' => 'Elige el tipo de mandato.',
            'comision_pactada_pct.required' => 'Ingresa la comisión pactada.',
            'comision_pactada_pct.numeric' => 'La comisión debe ser un número.',
            'comision_pactada_pct.decimal' => 'La comisión admite como máximo 2 decimales.',
            'comision_pactada_pct.gt' => 'La comisión debe ser mayor que 0.',
            'comision_pactada_pct.max' => 'La comisión no puede superar el 100%.',
            'permite_canje.*' => 'Indica si el mandato permite canje.',
            'split_canje_pct.required' => 'Ingresa el porcentaje de canje.',
            'split_canje_pct.numeric' => 'El porcentaje de canje debe ser un número.',
            'split_canje_pct.decimal' => 'El porcentaje de canje admite como máximo 2 decimales.',
            'split_canje_pct.min' => 'El porcentaje de canje debe estar entre 0 y 100.',
            'split_canje_pct.max' => 'El porcentaje de canje debe estar entre 0 y 100.',
            'fecha_inicio.required' => 'Ingresa la fecha de inicio del mandato.',
            'fecha_inicio.date_format' => 'La fecha de inicio no es válida.',
            'fecha_termino.required_if' => 'Un mandato exclusivo necesita fecha de término: indica hasta cuándo dura la exclusividad.',
            'fecha_termino.date_format' => 'La fecha de término no es válida.',
            'fecha_termino.after' => 'La fecha de término debe ser posterior a la de inicio.',
            'codigo_interno_corredor.max' => 'El código interno no puede superar los 50 caracteres.',
            'codigo_interno_corredor.regex' => 'El código interno solo puede tener números.',
            'notas_confidenciales_llaves.max' => 'Las notas no pueden superar los 1.000 caracteres.',
            'notas_confidenciales_llaves.not_regex' => 'Las notas no pueden tener los caracteres % = !',

            ...$this->mensajesPublicacion(),
            ...$this->mensajesLegal(),

            'caracteristicas.array' => 'Hay características que no existen en el catálogo.',
            'caracteristicas.*.integer' => ':attribute debe ser un número entero.',
            'caracteristicas.*.numeric' => ':attribute debe ser un número.',
            'caracteristicas.*.decimal' => ':attribute admite como máximo 2 decimales.',
            'caracteristicas.*.min' => ':attribute no puede ser negativo.',
            'caracteristicas.*.max' => ':attribute supera el máximo permitido (:max).',
            'caracteristicas.*.in' => 'Elige una de las opciones de :attribute.',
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
                'decimal' => ['nullable', 'numeric', 'decimal:0,2', 'min:0', 'max:9999.99'],
                'booleano' => ['nullable', 'in:si,no'],
                'opciones' => ['nullable', Rule::in($c->opciones ?? [])],
                default => ['nullable', 'string', 'max:255', 'regex:'.self::TEXTO_LIBRE],
            }])
            ->all();
    }

    /**
     * Características activas del catálogo (se consulta una sola vez por petición).
     *
     * @return Collection<int, CatalogoCaracteristica>
     */
    private function catalogo(): Collection
    {
        return $this->catalogo ??= PropiedadService::catalogoCaracteristicas();
    }

    /**
     * Duplicado: depende de la base, así que solo se puede revisar aquí (no en el front).
     * Se revisa solo si la comuna viene; si falta, ya lo avisa la regla de id_comuna.
     */
    protected function rolNoRepetido(string $campo, mixed $valor, \Closure $fail): void
    {
        if (! is_string($valor) || ! $this->filled('id_comuna')) {
            return;
        }

        // Al editar (UpdatePropiedadRequest) la ruta trae la propiedad: ella misma no es duplicado.
        $editando = $this->route('propiedad');
        $excepto = $editando instanceof Propiedad ? $editando->id_propiedad : null;

        if (app(PropiedadService::class)->rolRegistrado($valor, $this->integer('id_comuna'), $excepto)) {
            $fail('Esta propiedad ya está registrada en TuCorredor: hay otra con el rol de avalúo '.$valor
                .' en la misma comuna. Revisa el rol y la comuna.');
        }
    }

    /** El id debe ser un perfil activo que pueda ser dueño (ver EntidadRol::ROLES_PROPIEDAD). */
    private function perfilPropiedad(): Exists
    {
        return Rule::exists('persona_roles', 'id_persona_rol')
            ->whereIn('id_entidad_rol', EntidadRol::ROLES_PROPIEDAD)
            ->where('activo', true);
    }

    private function anioMaximo(): int
    {
        return now()->year + 5;
    }
}
