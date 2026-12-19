<?php

namespace App\Http\Requests;

use App\Models\ConsultaAviso;
use App\Services\ConsultaAvisoService;
use App\Services\PerfilService;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Marcar una consulta como leída o no leída (Corredor/ConsultaController@marcar). Solo el corredor
 * de la propiedad puede: si no es suya responde 404, antes de validar.
 * Par en el front: pages/corredor/consultas/index.tsx (un botón; no hay campos que escribir).
 */
class MarcarConsultaRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var ConsultaAviso $consulta */
        $consulta = $this->route('consulta');
        $perfil = app(PerfilService::class)->activo($this)->id_persona_rol ?? 0;

        abort_unless(app(ConsultaAvisoService::class)->esDelCorredor($consulta, $perfil), 404);

        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return ['leida' => ['required', 'boolean']];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['leida.required' => 'Indica si la consulta queda leída o no.', 'leida.boolean' => 'Indica si la consulta queda leída o no.'];
    }
}
