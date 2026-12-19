<?php

namespace App\Services;

use App\Models\Propiedad;
use App\Models\PublicacionPropiedad;
use App\Models\RevisionPublicacion;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Revisión de avisos antes de la vitrina:
 *
 *   borrador ─[enviar]─► en_revision ─[aprobar]─► activa (se ve en la vitrina)
 *                             └─[rechazar + motivo]─► rechazada ─[corregir y reenviar]─► en_revision
 *
 * Tablas: publicaciones_propiedad (estado, slug, fechas), revisiones_publicacion (historial).
 * Controladores: Corredor/PropiedadController@enviarRevision y Admin/RevisionController.
 * Cada método devuelve null si se pudo, o el motivo por el que no (se muestra como aviso).
 */
class RevisionPublicacionService
{
    public const POR_PAGINA = 15;

    /**
     * El corredor envía (o reenvía, tras un rechazo) el aviso más reciente de una propiedad.
     */
    public function enviar(Propiedad $propiedad): ?string
    {
        $aviso = $propiedad->publicacionActual;

        if ($aviso === null) {
            return 'Esta propiedad no tiene aviso. Edítala y completa «Operación y precio».';
        }

        if (! in_array($aviso->estado_publicacion, PublicacionPropiedad::ENVIABLES, true)) {
            return 'Este aviso no se puede enviar a revisión en su estado actual.';
        }

        if (! $propiedad->multimedia()->where('tipo_media', 'imagen')->exists()) {
            return 'Para enviar el aviso a revisión sube al menos una foto (edita la propiedad).';
        }

        $aviso->update(['estado_publicacion' => PublicacionPropiedad::EN_REVISION, 'fecha_envio_revision' => now()]);

        return null;
    }

    /**
     * Aprueba el aviso: pasa a activa, recibe su URL pública y queda registrado quién lo aprobó.
     */
    public function aprobar(PublicacionPropiedad $aviso, int $idRevisor): ?string
    {
        if ($aviso->estado_publicacion !== PublicacionPropiedad::EN_REVISION) {
            return 'Este aviso ya no está en revisión.';
        }

        if (! $aviso->propiedad->activa) {
            return 'La propiedad fue dada de baja: no se puede publicar.';
        }

        DB::transaction(function () use ($aviso, $idRevisor) {
            $aviso->update([
                'estado_publicacion' => PublicacionPropiedad::ACTIVA,
                'fecha_publicacion' => now(),
                'slug' => $aviso->slug ?? $this->slug($aviso),
            ]);
            $this->registrar($aviso, $idRevisor, 'aprobada', null);
        });

        return null;
    }

    /**
     * Rechaza el aviso con un motivo que el corredor verá para corregirlo.
     */
    public function rechazar(PublicacionPropiedad $aviso, int $idRevisor, string $motivo): ?string
    {
        if ($aviso->estado_publicacion !== PublicacionPropiedad::EN_REVISION) {
            return 'Este aviso ya no está en revisión.';
        }

        DB::transaction(function () use ($aviso, $idRevisor, $motivo) {
            $aviso->update(['estado_publicacion' => PublicacionPropiedad::RECHAZADA]);
            $this->registrar($aviso, $idRevisor, 'rechazada', $motivo);
        });

        return null;
    }

    /**
     * Fila del revisor: los avisos en revisión, el que lleva más tiempo esperando primero.
     *
     * @return LengthAwarePaginator<int, array<string, mixed>>
     */
    public function pendientes(): LengthAwarePaginator
    {
        return PublicacionPropiedad::query()
            ->where('estado_publicacion', PublicacionPropiedad::EN_REVISION)
            ->with(['propiedad.tipo', 'propiedad.direccion.comuna', 'propiedad.portada', 'corredor.persona'])
            ->withCount('revisiones')
            ->orderBy('fecha_envio_revision')
            ->orderBy('id_publicacion')
            ->paginate(self::POR_PAGINA)
            ->through(fn (PublicacionPropiedad $a) => $this->fila($a));
    }

    /**
     * Una fila de la lista del revisor.
     *
     * @return array<string, mixed>
     */
    private function fila(PublicacionPropiedad $a): array
    {
        return [
            'id' => $a->id_publicacion,
            'titulo' => $a->titulo,
            'tipo' => $a->propiedad->tipo->nombre,
            'comuna' => $a->propiedad->direccion->comuna->nombre,
            'operacion' => $a->operacion,
            'precio' => $a->precio,
            'moneda' => $a->tipo_moneda_precio,
            'portada' => $a->propiedad->portada?->url,
            'corredor' => $a->corredor?->persona->nombre_completo,
            'enviado' => $a->fecha_envio_revision?->toIso8601String(),
            // Si ya estuvo publicado, el revisor sabe que es un cambio y no un aviso nuevo.
            'reenvio' => $a->getAttribute('revisiones_count') > 0,
        ];
    }

    /**
     * Todo lo que el revisor necesita para decidir: el aviso como se verá en la vitrina, más la
     * dirección exacta y el corredor (que el público no ve) y el historial de revisiones.
     *
     * @return array<string, mixed>
     */
    public function detalle(PublicacionPropiedad $aviso): array
    {
        $aviso->load(['propiedad.tipo', 'propiedad.direccion.comuna.region', 'propiedad.multimedia', 'propiedad.caracteristicas.caracteristica', 'corredor.persona', 'revisiones.revisor.persona']);
        $p = $aviso->propiedad;
        $d = $p->direccion;

        return [
            'id' => $aviso->id_publicacion,
            'estado' => $aviso->estado_publicacion,
            'titulo' => $aviso->titulo,
            'descripcion' => $aviso->descripcion,
            'operacion' => $aviso->operacion,
            'precio' => $aviso->precio,
            'moneda' => $aviso->tipo_moneda_precio,
            'gastos_comunes' => $aviso->gastos_comunes_referenciales,
            'mostrar_direccion_exacta' => $aviso->mostrar_direccion_exacta,
            'tipo' => $p->tipo->nombre,
            'superficie_total_m2' => $p->superficie_total_m2,
            'superficie_util_m2' => $p->superficie_util_m2,
            'direccion' => trim("{$d->calle} {$d->numero}".($d->depto_casa_oficina ? ", {$d->depto_casa_oficina}" : '')),
            'comuna' => $d->comuna->nombre,
            'region' => $d->comuna->region->nombre,
            'corredor' => $aviso->corredor?->persona->nombre_completo,
            'fotos' => $p->multimedia->where('tipo_media', 'imagen')->pluck('url')->values()->all(),
            'caracteristicas' => $p->caracteristicas
                ->sortBy(fn ($c) => [$c->caracteristica->categoria, $c->caracteristica->nombre])
                ->map(fn ($c) => [
                    'categoria' => $c->caracteristica->categoria,
                    'nombre' => $c->caracteristica->nombre,
                    'valor' => $c->valor,
                    'unidad' => $c->caracteristica->unidad_medida,
                ])->values()->all(),
            'historial' => $aviso->revisiones->sortByDesc('id_revision_publicacion')->map(fn (RevisionPublicacion $r) => [
                'resultado' => $r->resultado,
                'motivo' => $r->motivo,
                'revisor' => $r->revisor->persona->nombre_completo,
                'fecha' => $r->created_at->toIso8601String(),
            ])->values()->all(),
        ];
    }

    private function registrar(PublicacionPropiedad $aviso, int $idRevisor, string $resultado, ?string $motivo): void
    {
        $aviso->revisiones()->create([
            'id_revisor_persona_rol' => $idRevisor,
            'resultado' => $resultado,
            'motivo' => $motivo,
        ]);
    }

    /** "departamento-arriendo-nunoa-114": se lee en la URL y es único por el id al final. */
    private function slug(PublicacionPropiedad $aviso): string
    {
        $p = $aviso->propiedad()->with(['tipo', 'direccion.comuna'])->firstOrFail();

        return Str::slug("{$p->tipo->nombre} {$aviso->operacion} {$p->direccion->comuna->nombre}").'-'.$aviso->id_publicacion;
    }
}
