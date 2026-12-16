<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Tabla propiedad_multimedia: fotos de una propiedad (url relativa a /storage).
 *
 * @property int $id_propiedad_multimedia
 * @property int $id_propiedad
 * @property string $tipo_media imagen | video | tour_360 | plano_pdf
 * @property string $url
 * @property int $orden
 * @property bool $es_portada
 */
#[Table(name: 'propiedad_multimedia', key: 'id_propiedad_multimedia', timestamps: false)]
#[Fillable(['id_propiedad', 'tipo_media', 'url', 'orden', 'es_portada'])]
class PropiedadMultimedia extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['es_portada' => 'boolean', 'orden' => 'integer'];
    }

    /** @return BelongsTo<Propiedad, $this> */
    public function propiedad(): BelongsTo
    {
        return $this->belongsTo(Propiedad::class, 'id_propiedad', 'id_propiedad');
    }
}
