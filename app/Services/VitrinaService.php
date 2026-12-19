<?php

namespace App\Services;

use App\Models\Comuna;
use App\Models\Direccion;
use App\Models\Propiedad;
use App\Models\PublicacionPropiedad;
use App\Models\TipoPropiedad;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

/**
 * Vitrina pública: la portada con los avisos aprobados por un Administrador y su filtro simple
 * (operación, tipo y comuna), y la ficha de cada aviso. La ve cualquiera, sin iniciar sesión.
 *
 * Tablas: publicaciones_propiedad (estado activa) → propiedades (activa) → tipos_propiedad,
 * direcciones → comunas, propiedad_multimedia (portada).
 * Controlador: VitrinaController · Páginas: pages/vitrina/index.tsx y show.tsx.
 * Privacidad: nunca sale el corredor, el dueño ni la calle si el corredor no autorizó mostrarla.
 */
class VitrinaService
{
    public const POR_PAGINA = 12;

    /**
     * @param  array<string, mixed>  $filtros  Tal como vienen en la URL (se limpian aquí).
     * @return array{avisos: LengthAwarePaginator<int, array<string, mixed>>, filtros: array<string, string>, opciones: array<string, mixed>}
     */
    public function buscar(array $filtros): array
    {
        $filtros = $this->limpiar($filtros);

        $avisos = $this->publicados()
            ->when($filtros['operacion'], fn (Builder $q, string $op) => $q->where('operacion', $op))
            ->when($filtros['tipo'], fn (Builder $q, string $tipo) => $q->whereHas('propiedad', fn (Builder $p) => $p->where('id_tipo_propiedad', (int) $tipo)))
            ->when($filtros['comuna'], fn (Builder $q, string $comuna) => $q->whereHas('propiedad.direccion', fn (Builder $d) => $d->where('id_comuna', (int) $comuna)))
            ->with(['propiedad.tipo', 'propiedad.direccion.comuna', 'propiedad.portada'])
            ->orderByDesc('fecha_publicacion')
            ->orderByDesc('id_publicacion')
            ->paginate(self::POR_PAGINA)
            ->withQueryString()
            ->through(fn (PublicacionPropiedad $a) => $this->tarjeta($a));

        return ['avisos' => $avisos, 'filtros' => $filtros, 'opciones' => $this->opciones()];
    }

    /**
     * ¿El aviso se puede ver en público? Si no (dado de baja, de vuelta en revisión o cerrado), su
     * ficha muestra "ya no está disponible" en vez de sus datos.
     */
    public function avisoPublico(PublicacionPropiedad $aviso): bool
    {
        return $this->publicados()->whereKey($aviso->id_publicacion)->exists();
    }

    /**
     * La ficha pública: lo que cualquiera ve de un aviso. La vista previa del Administrador
     * (RevisionPublicacionService::detalle) parte de aquí y le suma los datos privados.
     *
     * @return array<string, mixed>
     */
    public function ficha(PublicacionPropiedad $aviso): array
    {
        $aviso->loadMissing(['propiedad.tipo', 'propiedad.direccion.comuna.region', 'propiedad.multimedia', 'propiedad.caracteristicas.caracteristica']);
        $p = $aviso->propiedad;
        $d = $p->direccion;

        return [
            'slug' => $aviso->slug,
            'titulo' => $aviso->titulo,
            'descripcion' => $aviso->descripcion,
            'operacion' => $aviso->operacion,
            'precio' => $aviso->precio,
            'moneda' => $aviso->tipo_moneda_precio,
            'gastos_comunes' => $aviso->gastos_comunes_referenciales,
            'tipo' => $p->tipo->nombre,
            'superficie_total_m2' => $p->superficie_total_m2,
            'superficie_util_m2' => $p->superficie_util_m2,
            'calle' => $aviso->mostrar_direccion_exacta ? $d->calle : null,
            'comuna' => $d->comuna->nombre,
            'region' => $d->comuna->region->nombre,
            'publicado' => $aviso->fecha_publicacion?->toIso8601String(),
            'fotos' => $p->multimedia->where('tipo_media', 'imagen')->sortBy('orden')->pluck('url')->values()->all(),
            'caracteristicas' => $p->caracteristicas
                ->sortBy(fn ($c) => [$c->caracteristica->categoria, $c->caracteristica->nombre])
                ->map(fn ($c) => [
                    'categoria' => $c->caracteristica->categoria,
                    'nombre' => $c->caracteristica->nombre,
                    'valor' => $c->valor,
                    'unidad' => $c->caracteristica->unidad_medida,
                ])->values()->all(),
        ];
    }

    /**
     * Lo único que se ve en público: aprobado (activa) y con la propiedad sin dar de baja.
     *
     * @return Builder<PublicacionPropiedad>
     */
    private function publicados(): Builder
    {
        return PublicacionPropiedad::query()
            ->where('estado_publicacion', PublicacionPropiedad::ACTIVA)
            ->whereHas('propiedad', fn (Builder $p) => $p->where('activa', true));
    }

    /**
     * @return array<string, mixed>
     */
    private function tarjeta(PublicacionPropiedad $a): array
    {
        $p = $a->propiedad;
        $d = $p->direccion;

        return [
            'slug' => $a->slug,
            'titulo' => $a->titulo,
            'operacion' => $a->operacion,
            'precio' => $a->precio,
            'moneda' => $a->tipo_moneda_precio,
            'gastos_comunes' => $a->gastos_comunes_referenciales,
            'tipo' => $p->tipo->nombre,
            'comuna' => $d->comuna->nombre,
            // Sin número ni depto: la calle basta para ubicarse y no expone la vivienda exacta.
            'calle' => $a->mostrar_direccion_exacta ? $d->calle : null,
            'superficie_total_m2' => $p->superficie_total_m2,
            'portada' => $p->portada?->url,
        ];
    }

    /**
     * Opciones del filtro: solo tipos y comunas que tienen algún aviso publicado
     * (así ningún filtro lleva a una lista vacía).
     *
     * @return array<string, mixed>
     */
    private function opciones(): array
    {
        // Subconsulta: propiedades vigentes con un aviso aprobado.
        $publicadas = Propiedad::query()->publicadas()->where('activa', true);

        return [
            'tipos' => TipoPropiedad::query()
                ->whereIn('id_tipo_propiedad', (clone $publicadas)->select('id_tipo_propiedad'))
                ->orderBy('nombre')
                ->get(['id_tipo_propiedad', 'nombre'])
                ->map(fn (TipoPropiedad $t) => ['id' => $t->id_tipo_propiedad, 'nombre' => $t->nombre])
                ->all(),
            'comunas' => Comuna::query()
                ->whereIn('id_comuna', Direccion::query()->whereIn('id_direccion', (clone $publicadas)->select('id_direccion'))->select('id_comuna'))
                ->orderBy('nombre')
                ->get(['id_comuna', 'nombre'])
                ->map(fn (Comuna $c) => ['id' => $c->id_comuna, 'nombre' => $c->nombre])
                ->all(),
        ];
    }

    /**
     * Solo valores conocidos: lo que no calce se ignora (la URL la puede escribir cualquiera).
     *
     * @param  array<string, mixed>  $filtros
     * @return array{operacion: string, tipo: string, comuna: string}
     */
    private function limpiar(array $filtros): array
    {
        $texto = fn (string $clave) => is_string($filtros[$clave] ?? null) ? trim($filtros[$clave]) : '';
        $id = fn (string $clave) => ctype_digit($texto($clave)) && strlen($texto($clave)) <= 9 ? $texto($clave) : '';

        return [
            'operacion' => in_array($texto('operacion'), PublicacionPropiedad::OPERACIONES, true) ? $texto('operacion') : '',
            'tipo' => $id('tipo'),
            'comuna' => $id('comuna'),
        ];
    }
}
