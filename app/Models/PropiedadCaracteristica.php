<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Tabla propiedad_caracteristicas: valor de una característica del catálogo para una propiedad.
 *
 * @property int $id_propiedad_caracteristica
 * @property int $id_propiedad
 * @property int $id_caracteristica
 * @property string $valor
 */
#[Table(name: 'propiedad_caracteristicas', key: 'id_propiedad_caracteristica', timestamps: false)]
#[Fillable(['id_propiedad', 'id_caracteristica', 'valor'])]
class PropiedadCaracteristica extends Model
{
    /** @return BelongsTo<Propiedad, $this> */
    public function propiedad(): BelongsTo
    {
        return $this->belongsTo(Propiedad::class, 'id_propiedad', 'id_propiedad');
    }

    /** @return BelongsTo<CatalogoCaracteristica, $this> */
    public function caracteristica(): BelongsTo
    {
        return $this->belongsTo(CatalogoCaracteristica::class, 'id_caracteristica', 'id_caracteristica');
    }
}
