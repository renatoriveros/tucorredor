<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Tabla seguros_propiedad: las pólizas de la propiedad (incendio y sismo, arriendo garantizado…).
 * Se cargan en el paso 3 de "Crear inmueble" (PropiedadService::guardarLegal).
 *
 * @property int $id_seguro
 * @property int $id_propiedad
 * @property string $tipo_seguro incendio_sismo | arriendo_garantizado | responsabilidad_civil
 * @property string $compania_aseguradora
 * @property string $numero_poliza
 * @property string $monto_cobertura
 * @property string $moneda CLP | UF
 * @property Carbon $fecha_inicio
 * @property Carbon $fecha_vencimiento
 * @property string $estado vigente | vencido | en_tramite | cancelado
 */
#[Table(name: 'seguros_propiedad', key: 'id_seguro', timestamps: false)]
#[Fillable(['tipo_seguro', 'compania_aseguradora', 'numero_poliza', 'monto_cobertura', 'moneda', 'fecha_inicio', 'fecha_vencimiento', 'estado'])]
class SeguroPropiedad extends Model
{
    public const TIPOS = ['incendio_sismo', 'arriendo_garantizado', 'responsabilidad_civil'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['monto_cobertura' => 'decimal:2', 'fecha_inicio' => 'date', 'fecha_vencimiento' => 'date'];
    }

    /** @return BelongsTo<Propiedad, $this> */
    public function propiedad(): BelongsTo
    {
        return $this->belongsTo(Propiedad::class, 'id_propiedad', 'id_propiedad');
    }
}
