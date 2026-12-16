<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Tabla catalogo_caracteristicas (catálogo): Dormitorios, Baños, Piscina…
 *
 * @property int $id_caracteristica
 * @property string $nombre
 * @property string $categoria distribucion | equipamiento | seguridad | reglas
 * @property string $tipo_dato entero | decimal | booleano | texto
 * @property string|null $unidad_medida
 * @property bool $activo
 */
#[Table(name: 'catalogo_caracteristicas', key: 'id_caracteristica', timestamps: false)]
#[Fillable(['nombre', 'categoria', 'tipo_dato', 'unidad_medida', 'activo'])]
class CatalogoCaracteristica extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['activo' => 'boolean'];
    }

    /** @param  Builder<CatalogoCaracteristica>  $query */
    public function scopeActivas(Builder $query): void
    {
        $query->where('activo', true);
    }
}
