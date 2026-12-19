<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\SoloPropiedadDelCorredor;
use Illuminate\Foundation\Http\FormRequest;

/**
 * "Enviar a revisión" desde la tarjeta de "Ver inmuebles" (PropiedadController@enviarRevision).
 * No trae datos: solo revisa que la propiedad sea del corredor. Lo demás (que tenga fotos, que el
 * aviso esté en borrador o rechazado) lo revisa RevisionPublicacionService::enviar.
 */
class EnviarRevisionRequest extends FormRequest
{
    use SoloPropiedadDelCorredor;

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [];
    }
}
