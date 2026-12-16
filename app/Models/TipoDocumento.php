<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;

/**
 * Tabla tipos_documento (catálogo): RUT, PASAPORTE, RUT_EMPRESA.
 *
 * @property int $id_tipo_documento
 * @property string $codigo
 * @property string $nombre
 */
#[Table(name: 'tipos_documento', key: 'id_tipo_documento', timestamps: false)]
#[Fillable(['codigo', 'nombre'])]
class TipoDocumento extends Model
{
    public const RUT = 'RUT';

    public const PASAPORTE = 'PASAPORTE';

    public const RUT_EMPRESA = 'RUT_EMPRESA';

    /** true si el documento usa dígito verificador (RUT de persona o de empresa). */
    public function usaDigitoVerificador(): bool
    {
        return in_array($this->codigo, [self::RUT, self::RUT_EMPRESA], true);
    }
}
