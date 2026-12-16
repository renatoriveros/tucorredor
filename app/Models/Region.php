<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Tabla regiones (catálogo): las 16 regiones de Chile.
 *
 * @property int $id_region
 * @property string $numero
 * @property string $nombre
 * @property int $orden_geografico
 * @property bool $activo
 */
#[Table(name: 'regiones', key: 'id_region', timestamps: false)]
#[Fillable(['numero', 'nombre', 'orden_geografico', 'activo'])]
class Region extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['activo' => 'boolean'];
    }

    /** @return HasMany<Comuna, $this> */
    public function comunas(): HasMany
    {
        return $this->hasMany(Comuna::class, 'id_region', 'id_region');
    }

    /** @param  Builder<Region>  $query */
    public function scopeActivas(Builder $query): void
    {
        $query->where('activo', true);
    }
}
