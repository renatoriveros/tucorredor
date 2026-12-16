<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Tabla contactos: email y teléfonos de una persona. Solo uno puede ser el principal.
 *
 * @property int $id_contacto
 * @property int $id_persona
 * @property string $tipo_contacto email | telefono_movil | telefono_fijo | whatsapp
 * @property string $valor_contacto
 * @property bool $es_principal
 * @property bool $activo
 */
#[Table(name: 'contactos', key: 'id_contacto', timestamps: false)]
#[Fillable(['id_persona', 'tipo_contacto', 'valor_contacto', 'es_principal', 'activo'])]
class Contacto extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['es_principal' => 'boolean', 'activo' => 'boolean'];
    }

    /** @return BelongsTo<Persona, $this> */
    public function persona(): BelongsTo
    {
        return $this->belongsTo(Persona::class, 'id_persona', 'id_persona');
    }
}
