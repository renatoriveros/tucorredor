<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;

/**
 * Tabla publicaciones_propiedad: la oferta de una propiedad (venta o arriendo, precio, aviso).
 * El precio vive solo aquí, no en propiedades: una propiedad puede tener varias ofertas en el
 * tiempo (venta y luego arriendo) o a la vez (varios corredores, venta y arriendo).
 * Al captar se crea en "borrador"; para salir en la vitrina pasa por revisión (RevisionPublicacionService):
 * borrador → en_revision → activa (aprobada) o rechazada (con motivo, se corrige y se reenvía).
 *
 * @property int $id_publicacion
 * @property int $id_propiedad
 * @property int|null $id_corredor_persona_rol Corredor del aviso; vacío = lo publica el dueño.
 * @property int $id_publicador_persona_rol Quien creó el aviso.
 * @property string $operacion venta | arriendo | arriendo_con_opcion_compra
 * @property string $titulo
 * @property string $descripcion
 * @property string $precio
 * @property string $tipo_moneda_precio CLP | UF (la columna también admite USD, que no se ofrece)
 * @property string $gastos_comunes_referenciales En pesos.
 * @property bool $mostrar_direccion_exacta Si no, el aviso muestra solo la comuna.
 * @property string|null $slug URL pública ("departamento-arriendo-nunoa-114"); se crea al aprobarlo.
 * @property string $estado_publicacion borrador | en_revision | rechazada | activa | pausada | cerrada_exito | cancelada
 * @property Carbon|null $fecha_envio_revision
 * @property bool $es_destacada
 * @property Carbon|null $fecha_publicacion Cuándo se aprobó (vacía mientras no se publique).
 * @property Carbon|null $fecha_cierre
 */
#[Table(name: 'publicaciones_propiedad', key: 'id_publicacion', timestamps: false)]
#[Fillable([
    'id_propiedad', 'id_corredor_persona_rol', 'id_publicador_persona_rol', 'operacion', 'titulo',
    'descripcion', 'precio', 'tipo_moneda_precio', 'gastos_comunes_referenciales',
    'mostrar_direccion_exacta', 'estado_publicacion', 'slug', 'fecha_envio_revision', 'fecha_publicacion',
])]
class PublicacionPropiedad extends Model
{
    public const OPERACIONES = ['venta', 'arriendo', 'arriendo_con_opcion_compra'];

    /** Monedas que se ofrecen en el formulario. */
    public const MONEDAS = ['CLP', 'UF'];

    /** Todos los estados del aviso (filtro de "Ver inmuebles"). */
    public const ESTADOS = ['borrador', 'en_revision', 'rechazada', 'activa', 'pausada', 'cerrada_exito', 'cancelada'];

    public const BORRADOR = 'borrador';

    public const EN_REVISION = 'en_revision';

    public const RECHAZADA = 'rechazada';

    /** Aprobada: se ve en la vitrina. */
    public const ACTIVA = 'activa';

    /** Estados desde los que el corredor puede enviar (o reenviar) el aviso a revisión. */
    public const ENVIABLES = [self::BORRADOR, self::RECHAZADA];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            // Texto con 2 decimales ("5250.50") en MySQL y en SQLite; el front lo formatea.
            'precio' => 'decimal:2',
            'gastos_comunes_referenciales' => 'decimal:2',
            'mostrar_direccion_exacta' => 'boolean',
            'es_destacada' => 'boolean',
            'fecha_publicacion' => 'datetime',
            'fecha_envio_revision' => 'datetime',
            'fecha_cierre' => 'datetime',
        ];
    }

    /** @return BelongsTo<Propiedad, $this> */
    public function propiedad(): BelongsTo
    {
        return $this->belongsTo(Propiedad::class, 'id_propiedad', 'id_propiedad');
    }

    /** @return HasMany<ConsultaAviso, $this> */
    public function consultas(): HasMany
    {
        return $this->hasMany(ConsultaAviso::class, 'id_publicacion', 'id_publicacion');
    }

    /** @return HasMany<RevisionPublicacion, $this> */
    public function revisiones(): HasMany
    {
        return $this->hasMany(RevisionPublicacion::class, 'id_publicacion', 'id_publicacion');
    }

    /**
     * La última decisión del revisor (para mostrar el motivo de un rechazo).
     *
     * @return HasOne<RevisionPublicacion, $this>
     */
    public function ultimaRevision(): HasOne
    {
        return $this->hasOne(RevisionPublicacion::class, 'id_publicacion', 'id_publicacion')->latestOfMany('id_revision_publicacion');
    }

    /** @return BelongsTo<PersonaRol, $this> */
    public function corredor(): BelongsTo
    {
        return $this->belongsTo(PersonaRol::class, 'id_corredor_persona_rol', 'id_persona_rol');
    }
}
