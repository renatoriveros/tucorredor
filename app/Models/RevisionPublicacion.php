<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Tabla revisiones_publicacion: cada decisión del Administrador sobre un aviso (aprobado o rechazado
 * y por qué). Queda el historial completo; el estado vigente está en publicaciones_propiedad.
 *
 * @property int $id_revision_publicacion
 * @property int $id_publicacion
 * @property int $id_revisor_persona_rol persona_roles: el perfil Administrador que decidió
 * @property string $resultado aprobada | rechazada
 * @property string|null $motivo Obligatorio al rechazar: el corredor lo ve para corregir.
 * @property Carbon $created_at
 */
#[Table(name: 'revisiones_publicacion', key: 'id_revision_publicacion', timestamps: false)]
#[Fillable(['id_publicacion', 'id_revisor_persona_rol', 'resultado', 'motivo'])]
class RevisionPublicacion extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['created_at' => 'datetime'];
    }

    /** @return BelongsTo<PublicacionPropiedad, $this> */
    public function publicacion(): BelongsTo
    {
        return $this->belongsTo(PublicacionPropiedad::class, 'id_publicacion', 'id_publicacion');
    }

    /** @return BelongsTo<PersonaRol, $this> */
    public function revisor(): BelongsTo
    {
        return $this->belongsTo(PersonaRol::class, 'id_revisor_persona_rol', 'id_persona_rol');
    }
}
