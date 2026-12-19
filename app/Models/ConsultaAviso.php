<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Tabla consultas_aviso: lo que una visita le pregunta al corredor desde la ficha pública
 * ("Contactar al corredor"). Se guarda con ConsultaAvisoService y el corredor la ve en "Consultas".
 *
 * @property int $id_consulta_aviso
 * @property int $id_publicacion
 * @property string $nombre
 * @property string $correo
 * @property string|null $telefono
 * @property string $mensaje
 * @property bool $leida
 * @property Carbon $created_at
 * @property-read PublicacionPropiedad $publicacion
 */
#[Table(name: 'consultas_aviso', key: 'id_consulta_aviso', timestamps: false)]
#[Fillable(['id_publicacion', 'nombre', 'correo', 'telefono', 'mensaje', 'leida'])]
class ConsultaAviso extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['leida' => 'boolean', 'created_at' => 'datetime'];
    }

    /** @return BelongsTo<PublicacionPropiedad, $this> */
    public function publicacion(): BelongsTo
    {
        return $this->belongsTo(PublicacionPropiedad::class, 'id_publicacion', 'id_publicacion');
    }
}
