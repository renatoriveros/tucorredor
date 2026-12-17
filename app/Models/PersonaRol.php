<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Tabla persona_roles: el rol que cumple una persona (su "perfil"). Una persona puede tener varios.
 *
 * @property int $id_persona_rol
 * @property int $id_persona
 * @property int $id_entidad_rol
 * @property bool $activo
 */
#[Table(name: 'persona_roles', key: 'id_persona_rol', timestamps: false)]
#[Fillable(['id_persona', 'id_entidad_rol', 'activo'])]
class PersonaRol extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['activo' => 'boolean'];
    }

    /** @return BelongsTo<Persona, $this> */
    public function persona(): BelongsTo
    {
        return $this->belongsTo(Persona::class, 'id_persona', 'id_persona');
    }

    /** @return BelongsTo<EntidadRol, $this> */
    public function entidadRol(): BelongsTo
    {
        return $this->belongsTo(EntidadRol::class, 'id_entidad_rol', 'id_entidad_rol');
    }

    /**
     * Propiedades de las que este perfil es dueño.
     *
     * @return HasMany<Propiedad, $this>
     */
    public function propiedades(): HasMany
    {
        return $this->hasMany(Propiedad::class, 'id_propietario', 'id_persona_rol');
    }

    /**
     * Propiedades que este perfil vende o arrienda como representante.
     *
     * @return HasMany<Propiedad, $this>
     */
    public function propiedadesRepresentadas(): HasMany
    {
        return $this->hasMany(Propiedad::class, 'id_representante', 'id_persona_rol');
    }

    /** @param  Builder<PersonaRol>  $query */
    public function scopeActivos(Builder $query): void
    {
        $query->where('activo', true);
    }

    /** @param  Builder<PersonaRol>  $query */
    public function scopeDeRol(Builder $query, int $idEntidadRol): void
    {
        $query->where('id_entidad_rol', $idEntidadRol);
    }

    /**
     * @param  Builder<PersonaRol>  $query
     * @param  array<int, int>  $idsEntidadRol
     */
    public function scopeDeRoles(Builder $query, array $idsEntidadRol): void
    {
        $query->whereIn('id_entidad_rol', $idsEntidadRol);
    }
}
