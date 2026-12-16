<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Tabla comunas (catálogo). Cada comuna sabe su región: por eso la dirección guarda solo la comuna.
 *
 * @property int $id_comuna
 * @property int $id_provincia
 * @property int $id_region
 * @property string $nombre
 * @property string|null $codigo_postal_default
 * @property bool $activo
 */
#[Table(name: 'comunas', key: 'id_comuna', timestamps: false)]
#[Fillable(['id_provincia', 'id_region', 'nombre', 'codigo_postal_default', 'activo'])]
class Comuna extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['activo' => 'boolean'];
    }

    /** @return BelongsTo<Region, $this> */
    public function region(): BelongsTo
    {
        return $this->belongsTo(Region::class, 'id_region', 'id_region');
    }

    /** @return BelongsTo<Provincia, $this> */
    public function provincia(): BelongsTo
    {
        return $this->belongsTo(Provincia::class, 'id_provincia', 'id_provincia');
    }

    /** @param  Builder<Comuna>  $query */
    public function scopeActivas(Builder $query): void
    {
        $query->where('activo', true);
    }
}
