<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Tabla direcciones: la usan propiedades y personas. La región se obtiene desde la comuna.
 *
 * @property int $id_direccion
 * @property int $id_comuna
 * @property string $calle
 * @property string $numero
 * @property string|null $depto_casa_oficina
 * @property string|null $villa_condominio
 * @property string|null $codigo_postal
 * @property string|null $latitud
 * @property string|null $longitud
 * @property string|null $referencia
 */
#[Table(name: 'direcciones', key: 'id_direccion', timestamps: false)]
#[Fillable([
    'id_comuna', 'calle', 'numero', 'depto_casa_oficina', 'villa_condominio',
    'codigo_postal', 'latitud', 'longitud', 'referencia',
])]
class Direccion extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['latitud' => 'decimal:8', 'longitud' => 'decimal:8'];
    }

    /** @return BelongsTo<Comuna, $this> */
    public function comuna(): BelongsTo
    {
        return $this->belongsTo(Comuna::class, 'id_comuna', 'id_comuna');
    }
}
