<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Tabla servicios_basicos_propiedad: agua, luz, gas, gasto común, contribuciones y aseo, con su
 * número de cliente y si tienen deuda. Se cargan en el paso 3 de "Crear inmueble".
 *
 * @property int $id_servicio_basico
 * @property int $id_propiedad
 * @property string $tipo_servicio agua | luz | gas | gasto_comun | contribuciones | aseo_municipal
 * @property string $proveedor_nombre
 * @property string $identificador_cliente número de cliente, cuenta, NIS…
 * @property string $estado_deuda al_dia | pendiente | en_mora | no_enlazado
 * @property string $monto_deuda en pesos; 0 si está al día
 * @property Carbon|null $fecha_vencimiento
 */
#[Table(name: 'servicios_basicos_propiedad', key: 'id_servicio_basico', timestamps: false)]
#[Fillable(['tipo_servicio', 'proveedor_nombre', 'identificador_cliente', 'estado_deuda', 'monto_deuda', 'fecha_vencimiento'])]
class ServicioBasicoPropiedad extends Model
{
    public const TIPOS = ['agua', 'luz', 'gas', 'gasto_comun', 'contribuciones', 'aseo_municipal'];

    /** "no_enlazado" lo usará la conexión automática con cada empresa; a mano se elige uno de estos. */
    public const ESTADOS_DEUDA = ['al_dia', 'pendiente', 'en_mora'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['monto_deuda' => 'decimal:2', 'fecha_vencimiento' => 'date'];
    }

    /** @return BelongsTo<Propiedad, $this> */
    public function propiedad(): BelongsTo
    {
        return $this->belongsTo(Propiedad::class, 'id_propiedad', 'id_propiedad');
    }
}
