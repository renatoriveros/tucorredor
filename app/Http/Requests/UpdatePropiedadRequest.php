<?php

namespace App\Http\Requests;

use App\Models\Propiedad;
use App\Models\PublicacionPropiedad;
use App\Services\PerfilService;
use App\Services\PropiedadEdicionService;
use App\Support\LimitesSubida;
use Closure;
use Illuminate\Validation\Validator;

/**
 * Editar una propiedad: las mismas reglas y mensajes que crearla (StorePropiedadRequest), más el
 * orden de las fotos, que mezcla las que ya estaban con las nuevas.
 *
 * orden_fotos: lista como ["g:12", "n:0", "g:15"]: "g:<id>" es una foto guardada que se conserva
 * (propiedad_multimedia de esta propiedad) y "n:<i>" la imagen nueva i. La primera es la portada;
 * las guardadas que no aparecen se borran. Par en el front: el formulario arma esta lista al enviar
 * (hooks/propiedades/use-formulario-propiedad.ts).
 */
class UpdatePropiedadRequest extends StorePropiedadRequest
{
    /**
     * Solo el corredor de la propiedad la cambia. Se revisa antes de validar y responde 404
     * (no 403), para no revelar que la propiedad existe.
     */
    public function authorize(): bool
    {
        /** @var Propiedad $propiedad */
        $propiedad = $this->route('propiedad');
        $perfil = app(PerfilService::class)->activo($this)->id_persona_rol ?? 0;

        abort_unless(app(PropiedadEdicionService::class)->esDelCorredor($propiedad, $perfil), 404);

        // Una propiedad dada de baja no se edita: primero se reactiva.
        return $propiedad->activa;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            ...parent::rules(),
            'imagenes' => ['nullable', 'array', $this->maximoFotos(...)],
            'orden_fotos' => ['nullable', 'array'],
            'orden_fotos.*' => ['string', 'distinct', 'regex:/^[gn]:\d+$/', $this->fotoValida(...)],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            ...parent::messages(),
            'orden_fotos.*' => 'Las fotos no se enviaron correctamente. Recarga la página e inténtalo de nuevo.',
        ];
    }

    /**
     * Si el aviso va a revisión o ya está publicado, debe quedar con al menos una foto
     * (sumando las guardadas que se conservan y las nuevas).
     *
     * @return array<int, Closure>
     */
    public function after(): array
    {
        return [function (Validator $validator) {
            $fotos = count($this->fotosConservadas()) + count((array) $this->file('imagenes', []));

            if ($this->avisoCompleto() && $fotos === 0) {
                $validator->errors()->add('imagenes', self::FOTO_PARA_REVISION);
            }
        }];
    }

    /** Un aviso ya publicado sigue completo al editarlo, aunque no se marque "Enviar a revisión". */
    protected function avisoCompleto(): bool
    {
        /** @var Propiedad $propiedad */
        $propiedad = $this->route('propiedad');

        return parent::avisoCompleto()
            || $propiedad->publicacionActual?->estado_publicacion === PublicacionPropiedad::ACTIVA;
    }

    /**
     * ids de las fotos guardadas que se conservan, en el orden elegido.
     *
     * @return list<int>
     */
    public function fotosConservadas(): array
    {
        /** @var array<int, mixed> $orden */
        $orden = (array) $this->input('orden_fotos', []);

        return array_values(collect($orden)
            ->filter(fn ($clave) => is_string($clave) && str_starts_with($clave, 'g:'))
            ->map(fn (string $clave) => (int) substr($clave, 2))
            ->all());
    }

    /** Guardadas que se conservan + nuevas: no más de LimitesSubida::MAX_IMAGENES. */
    private function maximoFotos(string $campo, mixed $valor, Closure $fail): void
    {
        $total = count($this->fotosConservadas()) + (is_array($valor) ? count($valor) : 0);

        if ($total > LimitesSubida::MAX_IMAGENES) {
            $fail('Puedes subir como máximo '.LimitesSubida::MAX_IMAGENES.' imágenes.');
        }
    }

    /** "g:<id>" debe ser una foto de esta misma propiedad; "n:<i>", una imagen nueva que sí vino. */
    private function fotoValida(string $campo, mixed $valor, Closure $fail): void
    {
        if (! is_string($valor) || ! preg_match('/^([gn]):(\d+)$/', $valor, $m)) {
            return;
        }

        /** @var Propiedad $propiedad */
        $propiedad = $this->route('propiedad');

        $existe = $m[1] === 'g'
            ? $propiedad->multimedia()->whereKey((int) $m[2])->exists()
            : (int) $m[2] < count($this->file('imagenes', []));

        if (! $existe) {
            $fail('Las fotos no se enviaron correctamente. Recarga la página e inténtalo de nuevo.');
        }
    }
}
