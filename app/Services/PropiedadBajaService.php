<?php

namespace App\Services;

use App\Models\Propiedad;
use App\Models\PublicacionPropiedad;
use Illuminate\Support\Facades\DB;

/**
 * "Eliminar inmueble" = dar de baja: la propiedad deja de verse en la lista y sus avisos se cancelan,
 * pero no se borra nada (borrarla arrastraría sus contratos y mesas de negociación). Se puede reactivar.
 *
 * Tablas: propiedades (activa, fecha_baja, motivo_baja), publicaciones_propiedad (estado_publicacion).
 * Revisa contratos_arriendo y mesas_negociacion. El mandato no se toca: es un acuerdo con el dueño.
 * Request: BajaPropiedadRequest ↔ lib/propiedades/reglas-baja.ts.
 */
class PropiedadBajaService
{
    /** Contratos que siguen corriendo: con uno así la propiedad no se puede dar de baja. */
    private const CONTRATOS_VIGENTES = ['activo', 'en_mora', 'en_negociacion'];

    /** Avisos que todavía se pueden publicar o están publicados: al dar de baja se cancelan. */
    private const AVISOS_ABIERTOS = [
        PublicacionPropiedad::BORRADOR, PublicacionPropiedad::EN_REVISION, PublicacionPropiedad::RECHAZADA,
        PublicacionPropiedad::ACTIVA, 'pausada',
    ];

    /**
     * Por qué no se puede dar de baja (null = sí se puede).
     */
    public function impedimento(Propiedad $propiedad): ?string
    {
        $contratos = DB::table('contratos_arriendo')
            ->where('id_propiedad', $propiedad->id_propiedad)
            ->whereIn('estado_contrato', self::CONTRATOS_VIGENTES)
            ->exists();

        if ($contratos) {
            return 'No se puede dar de baja: tiene un contrato de arriendo vigente. Finalízalo primero.';
        }

        $mesas = DB::table('mesas_negociacion')
            ->where('id_propiedad', $propiedad->id_propiedad)
            ->where('estado_general', 'abierta')
            ->exists();

        if ($mesas) {
            return 'No se puede dar de baja: tiene una mesa de negociación abierta. Ciérrala primero.';
        }

        return null;
    }

    /**
     * Marca la propiedad como inactiva y cancela sus avisos abiertos, en una transacción.
     * Quien llama revisa antes impedimento().
     */
    public function darDeBaja(Propiedad $propiedad, ?string $motivo): void
    {
        DB::transaction(function () use ($propiedad, $motivo) {
            $propiedad->update(['activa' => false, 'fecha_baja' => now(), 'motivo_baja' => $motivo]);

            $propiedad->publicaciones()
                ->whereIn('estado_publicacion', self::AVISOS_ABIERTOS)
                ->update(['estado_publicacion' => 'cancelada']);
        });
    }

    /**
     * La vuelve a activar. Su último aviso, si quedó cancelado, vuelve a borrador para que el
     * corredor lo revise y lo publique de nuevo cuando quiera.
     */
    public function reactivar(Propiedad $propiedad): void
    {
        DB::transaction(function () use ($propiedad) {
            $propiedad->update(['activa' => true, 'fecha_baja' => null, 'motivo_baja' => null]);

            $aviso = $propiedad->publicacionActual;

            if ($aviso?->estado_publicacion === 'cancelada') {
                $aviso->update(['estado_publicacion' => PublicacionPropiedad::BORRADOR]);
            }
        });
    }
}
