<?php

namespace App\Http\Requests\Concerns;

use App\Models\Propiedad;
use App\Services\PerfilService;
use App\Services\PropiedadEdicionService;

/**
 * Autorización común a las acciones del corredor sobre una propiedad de la URL ({propiedad}):
 * solo la puede tocar el corredor que la representa o tiene su mandato. Si no es suya responde
 * 404 (no 403), para no revelar que la propiedad existe. Se revisa antes de validar.
 */
trait SoloPropiedadDelCorredor
{
    public function authorize(): bool
    {
        /** @var Propiedad $propiedad */
        $propiedad = $this->route('propiedad');
        $perfil = app(PerfilService::class)->activo($this)->id_persona_rol ?? 0;

        abort_unless(app(PropiedadEdicionService::class)->esDelCorredor($propiedad, $perfil), 404);

        return true;
    }
}
