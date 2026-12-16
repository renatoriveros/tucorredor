<?php

namespace App\Models;

use App\Support\Rut;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * Tabla personas: personas naturales y empresas (documento RUT_EMPRESA).
 * Solo las personas naturales con user_id pueden iniciar sesión.
 *
 * @property int $id_persona
 * @property int|null $user_id
 * @property int $id_tipo_documento
 * @property string $numero_documento solo el número (12345678), sin puntos ni guion
 * @property string|null $digito_verificador 0-9 o K; null en pasaporte
 * @property string $nombres
 * @property string|null $apellidos
 * @property int|null $id_direccion
 * @property Carbon|null $fecha_nacimiento
 * @property-read string $nombre_completo
 * @property-read string $documento_formateado
 */
#[Table(name: 'personas', key: 'id_persona', timestamps: false)]
#[Fillable([
    'user_id', 'id_tipo_documento', 'numero_documento', 'digito_verificador',
    'nombres', 'apellidos', 'id_direccion', 'fecha_nacimiento',
])]
class Persona extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['fecha_nacimiento' => 'date'];
    }

    /**
     * Cuenta para iniciar sesión (tabla users de Laravel).
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /** @return BelongsTo<TipoDocumento, $this> */
    public function tipoDocumento(): BelongsTo
    {
        return $this->belongsTo(TipoDocumento::class, 'id_tipo_documento', 'id_tipo_documento');
    }

    /** @return BelongsTo<Direccion, $this> */
    public function direccion(): BelongsTo
    {
        return $this->belongsTo(Direccion::class, 'id_direccion', 'id_direccion');
    }

    /**
     * Roles que cumple la persona (Corredor, Ofertante…), activos o no.
     *
     * @return HasMany<PersonaRol, $this>
     */
    public function roles(): HasMany
    {
        return $this->hasMany(PersonaRol::class, 'id_persona', 'id_persona');
    }

    /** @return HasMany<Contacto, $this> */
    public function contactos(): HasMany
    {
        return $this->hasMany(Contacto::class, 'id_persona', 'id_persona');
    }

    public function getNombreCompletoAttribute(): string
    {
        return trim("{$this->nombres} {$this->apellidos}");
    }

    /** RUT como 12.345.678-5; un pasaporte se muestra tal cual. */
    public function getDocumentoFormateadoAttribute(): string
    {
        return $this->digito_verificador !== null && $this->digito_verificador !== ''
            ? Rut::formatear($this->numero_documento, $this->digito_verificador)
            : $this->numero_documento;
    }
}
