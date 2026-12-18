<?php

namespace App\Services;

use App\Models\Propiedad;
use App\Models\PublicacionPropiedad;
use App\Models\TipoPropiedad;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

/**
 * "Ver inmuebles": la lista paginada de las propiedades del corredor, con filtros.
 *
 * Tablas (solo lectura): propiedades, direcciones, comunas, tipos_propiedad, publicaciones_propiedad,
 * mandatos_propiedad, propiedad_multimedia. Página: pages/corredor/propiedades/index.tsx.
 *
 * Los filtros vienen en la URL (?buscar=&tipo=&operacion=&estado=). No se validan con un Request
 * porque un filtro inválido no es un error del usuario: simplemente no se aplica.
 */
class PropiedadListadoService
{
    public const POR_PAGINA = 12;

    /**
     * @param  array<string, mixed>  $filtros
     * @return array{propiedades: LengthAwarePaginator<int, array<string, mixed>>, filtros: array<string, string>, opciones: array<string, mixed>}
     */
    public function listar(int $idPerfil, array $filtros): array
    {
        $filtros = $this->limpiar($filtros);

        $propiedades = Propiedad::query()
            ->delCorredor($idPerfil)
            ->with(['tipo:id_tipo_propiedad,nombre', 'direccion.comuna:id_comuna,nombre', 'publicacionActual', 'mandatoActual', 'portada'])
            ->when($filtros['buscar'] !== '', fn (Builder $q) => $this->buscar($q, $filtros['buscar']))
            ->when($filtros['tipo'] !== '', fn (Builder $q) => $q->where('id_tipo_propiedad', (int) $filtros['tipo']))
            ->when($filtros['operacion'] !== '', fn (Builder $q) => $q->whereHas('publicacionActual', fn (Builder $p) => $p->where('operacion', $filtros['operacion'])))
            ->when($filtros['estado'] !== '', fn (Builder $q) => $q->whereHas('publicacionActual', fn (Builder $p) => $p->where('estado_publicacion', $filtros['estado'])))
            ->orderByDesc('id_propiedad')
            ->paginate(self::POR_PAGINA)
            ->withQueryString()
            ->through(fn (Propiedad $p) => $this->fila($p));

        return [
            'propiedades' => $propiedades,
            'filtros' => $filtros,
            'opciones' => [
                'tipos' => TipoPropiedad::activos()->orderBy('nombre')->get(['id_tipo_propiedad as id', 'nombre']),
            ],
        ];
    }

    /**
     * Solo lo que la lista muestra: nada de notas confidenciales, comisiones ni datos del dueño.
     *
     * @return array<string, mixed>
     */
    private function fila(Propiedad $p): array
    {
        $direccion = $p->direccion;
        $publicacion = $p->publicacionActual;
        $mandato = $p->mandatoActual;

        return [
            'id' => $p->id_propiedad,
            'tipo' => $p->tipo->nombre,
            'titulo' => $publicacion?->titulo,
            'direccion' => trim("{$direccion->calle} {$direccion->numero}".($direccion->depto_casa_oficina ? ", {$direccion->depto_casa_oficina}" : '')),
            'comuna' => $direccion->comuna->nombre,
            'superficie_total_m2' => $p->superficie_total_m2,
            'operacion' => $publicacion?->operacion,
            'precio' => $publicacion?->precio,
            'moneda' => $publicacion?->tipo_moneda_precio,
            'estado_publicacion' => $publicacion?->estado_publicacion,
            'tipo_mandato' => $mandato?->tipo_mandato,
            'mandato_vence' => $mandato?->fecha_termino?->toDateString(),
            'portada' => $p->portada?->url,
            'creada' => $p->created_at->toDateString(),
        ];
    }

    /**
     * Busca en el título del aviso, la calle, la comuna y el rol de avalúo.
     *
     * @param  Builder<Propiedad>  $query
     */
    private function buscar(Builder $query, string $texto): void
    {
        $like = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $texto).'%';

        $query->where(fn (Builder $q) => $q
            ->where('rol_avaluo', 'like', $like)
            ->orWhereHas('direccion', fn (Builder $d) => $d->where('calle', 'like', $like)
                ->orWhereHas('comuna', fn (Builder $c) => $c->where('nombre', 'like', $like)))
            ->orWhereHas('publicacionActual', fn (Builder $p) => $p->where('titulo', 'like', $like)));
    }

    /**
     * Deja solo filtros con valores conocidos; lo demás queda vacío ("todos").
     *
     * @param  array<string, mixed>  $filtros
     * @return array{buscar: string, tipo: string, operacion: string, estado: string}
     */
    private function limpiar(array $filtros): array
    {
        $texto = fn (string $clave) => is_string($filtros[$clave] ?? null) ? trim($filtros[$clave]) : '';
        $unoDe = fn (string $clave, array $lista) => in_array($texto($clave), $lista, true) ? $texto($clave) : '';

        return [
            'buscar' => mb_substr($texto('buscar'), 0, 100),
            'tipo' => ctype_digit($texto('tipo')) ? $texto('tipo') : '',
            'operacion' => $unoDe('operacion', PublicacionPropiedad::OPERACIONES),
            'estado' => $unoDe('estado', PublicacionPropiedad::ESTADOS),
        ];
    }
}
