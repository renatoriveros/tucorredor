<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Tabla propiedades: el inmueble. Precio y operación van en publicaciones_propiedad.
 *
 * @property int $id_propiedad
 * @property int $id_propietario persona_roles: el dueño (Corredor, Corredor dependiente u Ofertante)
 * @property int|null $id_representante persona_roles: quien la vende o arrienda; vacío = el propio dueño
 * @property int $id_tipo_propiedad
 * @property int $id_direccion
 * @property string|null $rol_avaluo
 * @property string|null $superficie_util_m2
 * @property string $superficie_total_m2
 * @property int|null $anio_construccion
 * @property string|null $estado_conservacion nueva | usada | para_remodelar (null = sin informar)
 * @property string|null $estado_ocupacion habitada_dueno | arrendada | desocupada (null = sin informar)
 */
#[Table(name: 'propiedades', key: 'id_propiedad', timestamps: false)]
#[Fillable([
    'id_propietario', 'id_representante', 'id_tipo_propiedad', 'id_direccion', 'rol_avaluo',
    'superficie_util_m2', 'superficie_total_m2', 'anio_construccion', 'estado_conservacion', 'estado_ocupacion',
])]
class Propiedad extends Model
{
    /** Cómo está la propiedad. Textos en lib/propiedades/reglas.ts (ESTADOS_CONSERVACION). */
    public const CONSERVACION = ['nueva', 'usada', 'para_remodelar'];

    /** Quién la ocupa hoy: arrendada avisa que hay un arrendatario al vender y al coordinar visitas. */
    public const OCUPACION = ['habitada_dueno', 'arrendada', 'desocupada'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'superficie_util_m2' => 'decimal:2',
            'superficie_total_m2' => 'decimal:2',
            'anio_construccion' => 'integer',
        ];
    }

    /** @return BelongsTo<PersonaRol, $this> */
    public function propietario(): BelongsTo
    {
        return $this->belongsTo(PersonaRol::class, 'id_propietario', 'id_persona_rol');
    }

    /** @return BelongsTo<PersonaRol, $this> */
    public function representante(): BelongsTo
    {
        return $this->belongsTo(PersonaRol::class, 'id_representante', 'id_persona_rol');
    }

    /** @return BelongsTo<TipoPropiedad, $this> */
    public function tipo(): BelongsTo
    {
        return $this->belongsTo(TipoPropiedad::class, 'id_tipo_propiedad', 'id_tipo_propiedad');
    }

    /** @return BelongsTo<Direccion, $this> */
    public function direccion(): BelongsTo
    {
        return $this->belongsTo(Direccion::class, 'id_direccion', 'id_direccion');
    }

    /** @return HasMany<MandatoPropiedad, $this> */
    public function mandatos(): HasMany
    {
        return $this->hasMany(MandatoPropiedad::class, 'id_propiedad', 'id_propiedad');
    }

    /** @return HasMany<PublicacionPropiedad, $this> */
    public function publicaciones(): HasMany
    {
        return $this->hasMany(PublicacionPropiedad::class, 'id_propiedad', 'id_propiedad');
    }

    /**
     * ¿Está publicada? Se calcula (tiene alguna publicación activa) en vez de guardarse en una
     * columna, para que nunca contradiga a publicaciones_propiedad.
     */
    public function estaPublicada(): bool
    {
        return $this->publicaciones()->where('estado_publicacion', PublicacionPropiedad::ACTIVA)->exists();
    }

    /**
     * Solo las propiedades con alguna publicación activa.
     *
     * @param  Builder<Propiedad>  $query
     */
    public function scopePublicadas(Builder $query): void
    {
        $query->whereHas('publicaciones', fn (Builder $q) => $q->where('estado_publicacion', PublicacionPropiedad::ACTIVA));
    }

    /** @return HasMany<PropiedadCaracteristica, $this> */
    public function caracteristicas(): HasMany
    {
        return $this->hasMany(PropiedadCaracteristica::class, 'id_propiedad', 'id_propiedad');
    }

    /**
     * Fotos ordenadas; la primera es la portada.
     *
     * @return HasMany<PropiedadMultimedia, $this>
     */
    public function multimedia(): HasMany
    {
        return $this->hasMany(PropiedadMultimedia::class, 'id_propiedad', 'id_propiedad')->orderBy('orden');
    }
}
