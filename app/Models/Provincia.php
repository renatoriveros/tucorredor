<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Tabla provincias (catálogo).
 *
 * @property int $id_provincia
 * @property int $id_region
 * @property string $nombre
 * @property bool $activo
 */
#[Table(name: 'provincias', key: 'id_provincia', timestamps: false)]
#[Fillable(['id_region', 'nombre', 'activo'])]
class Provincia extends Model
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

    /** @return HasMany<Comuna, $this> */
    public function comunas(): HasMany
    {
        return $this->hasMany(Comuna::class, 'id_provincia', 'id_provincia');
    }
}
