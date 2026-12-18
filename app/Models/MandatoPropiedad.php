<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Tabla mandatos_propiedad: lo que el dueño acordó con el corredor que capta la propiedad
 * (exclusivo o abierto, comisión, canje con otros corredores y vigencia).
 * Una propiedad puede tener varios en el tiempo; vale el último activo.
 *
 * @property int $id_mandato
 * @property int $id_propiedad
 * @property int $id_corredor_persona_rol Perfil del corredor (persona_roles).
 * @property string|null $codigo_interno_corredor
 * @property string $tipo_mandato exclusivo | abierto
 * @property string $comision_pactada_pct
 * @property string|null $notas_confidenciales_llaves Solo para el corredor.
 * @property bool $permite_canje
 * @property string|null $split_canje_pct % de la comisión para el corredor que trae al cliente; null si no hay canje.
 * @property string $estado_mandato activo | revocado | finalizado_exito | vencido
 * @property Carbon $fecha_inicio
 * @property Carbon|null $fecha_termino
 */
#[Table(name: 'mandatos_propiedad', key: 'id_mandato', timestamps: false)]
#[Fillable([
    'id_propiedad', 'id_corredor_persona_rol', 'codigo_interno_corredor', 'tipo_mandato',
    'comision_pactada_pct', 'notas_confidenciales_llaves', 'permite_canje', 'split_canje_pct',
    'estado_mandato', 'fecha_inicio', 'fecha_termino',
])]
class MandatoPropiedad extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['permite_canje' => 'boolean', 'fecha_inicio' => 'date', 'fecha_termino' => 'date'];
    }

    /** @return BelongsTo<Propiedad, $this> */
    public function propiedad(): BelongsTo
    {
        return $this->belongsTo(Propiedad::class, 'id_propiedad', 'id_propiedad');
    }

    /** @return BelongsTo<PersonaRol, $this> */
    public function corredor(): BelongsTo
    {
        return $this->belongsTo(PersonaRol::class, 'id_corredor_persona_rol', 'id_persona_rol');
    }
}
