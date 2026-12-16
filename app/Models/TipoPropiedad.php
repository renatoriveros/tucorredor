<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Tabla tipos_propiedad (catálogo): Casa, Departamento, Bodega…
 *
 * @property int $id_tipo_propiedad
 * @property string $nombre
 * @property bool $activo
 */
#[Table(name: 'tipos_propiedad', key: 'id_tipo_propiedad', timestamps: false)]
#[Fillable(['nombre', 'activo'])]
class TipoPropiedad extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['activo' => 'boolean'];
    }

    /** @param  Builder<TipoPropiedad>  $query */
    public function scopeActivos(Builder $query): void
    {
        $query->where('activo', true);
    }
}
