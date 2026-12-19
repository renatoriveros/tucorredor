<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Tabla entidades_roles (catálogo): Corredor, Ofertante, Demandante, ProveedorServicio, CorredorDependiente.
 *
 * @property int $id_entidad_rol
 * @property string $nombre_rol
 * @property string|null $descripcion
 */
#[Table(name: 'entidades_roles', key: 'id_entidad_rol', timestamps: false)]
#[Fillable(['nombre_rol', 'descripcion'])]
class EntidadRol extends Model
{
    public const CORREDOR = 1;

    public const OFERTANTE = 2;

    public const DEMANDANTE = 3;

    public const PROVEEDOR_SERVICIO = 4;

    /** Corredor que trabaja para una agencia o empresa corredora. */
    public const CORREDOR_DEPENDIENTE = 5;

    /** Equipo TuCorredor: revisa y aprueba los avisos antes de que salgan en la vitrina. */
    public const ADMINISTRADOR = 6;

    /**
     * Roles que pueden ser dueño o representante de una propiedad.
     * Un corredor también puede tener propiedades propias.
     */
    public const ROLES_PROPIEDAD = [self::CORREDOR, self::CORREDOR_DEPENDIENTE, self::OFERTANTE];

    /** @return HasMany<PersonaRol, $this> */
    public function personaRoles(): HasMany
    {
        return $this->hasMany(PersonaRol::class, 'id_entidad_rol', 'id_entidad_rol');
    }
}
