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
 * @property string $categoria distribucion | equipamiento | seguridad | edificio | reglas
 * @property string $tipo_dato entero | decimal | booleano | texto | opciones
 * @property string|null $unidad_medida
 * @property list<string>|null $opciones valores permitidos cuando tipo_dato es "opciones"
 * @property bool $activo
 */
#[Table(name: 'catalogo_caracteristicas', key: 'id_caracteristica', timestamps: false)]
#[Fillable(['nombre', 'categoria', 'tipo_dato', 'unidad_medida', 'opciones', 'activo'])]
class CatalogoCaracteristica extends Model
{
    /** Opciones de "Orientación Solar" (se guarda el texto tal cual). */
    public const ORIENTACIONES = ['Norte', 'Sur', 'Oriente', 'Poniente', 'Nororiente', 'Norponiente', 'Suroriente', 'Surponiente'];

    /** Opciones de "Amoblado". */
    public const AMOBLADO = ['Sí', 'No', 'Semiamoblado'];

    /** Opciones de "Cocina". */
    public const COCINA = ['Americana', 'Cerrada'];

    /** Opciones de "Calefacción". */
    public const CALEFACCION = ['Central', 'Losa radiante', 'Eléctrica', 'Gas', 'Leña o pellet', 'Sin calefacción'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['activo' => 'boolean', 'opciones' => 'array'];
    }

    /** @param  Builder<CatalogoCaracteristica>  $query */
    public function scopeActivas(Builder $query): void
    {
        $query->where('activo', true);
    }
}
