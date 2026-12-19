<?php

namespace App\Services;

use App\Models\ConsultaAviso;
use App\Models\PublicacionPropiedad;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Arr;

/**
 * "Contactar al corredor": la visita deja su consulta en la ficha pública de un aviso y el corredor
 * del aviso la ve en su bandeja "Consultas".
 *
 * Tablas: consultas_aviso → publicaciones_propiedad → propiedades (para saber de qué corredor es).
 * Controladores: VitrinaController@consultar (público) y Corredor/ConsultaController (bandeja).
 * Request: StoreConsultaAvisoRequest ↔ lib/vitrina/reglas-consulta.ts.
 */
class ConsultaAvisoService
{
    public const POR_PAGINA = 15;

    /**
     * @param  array<string, mixed>  $datos  Validados por StoreConsultaAvisoRequest ("acepta" no se guarda).
     */
    public function registrar(PublicacionPropiedad $aviso, array $datos): ConsultaAviso
    {
        return $aviso->consultas()->create(Arr::only($datos, ['nombre', 'correo', 'telefono', 'mensaje']));
    }

    /**
     * Bandeja del corredor: consultas de los avisos de sus propiedades, las más nuevas primero.
     *
     * @return array{consultas: LengthAwarePaginator<int, array<string, mixed>>, filtro: string, sinLeer: int}
     */
    public function bandeja(int $idPerfil, string $filtro): array
    {
        $filtro = $filtro === 'sin_leer' ? 'sin_leer' : 'todas';

        $consultas = $this->delCorredor($idPerfil)
            ->when($filtro === 'sin_leer', fn (Builder $q) => $q->where('leida', false))
            ->with('publicacion')
            ->orderByDesc('created_at')
            ->orderByDesc('id_consulta_aviso')
            ->paginate(self::POR_PAGINA)
            ->withQueryString()
            ->through(fn (ConsultaAviso $c) => $this->fila($c));

        return [
            'consultas' => $consultas,
            'filtro' => $filtro,
            'sinLeer' => $this->delCorredor($idPerfil)->where('leida', false)->count(),
        ];
    }

    public function esDelCorredor(ConsultaAviso $consulta, int $idPerfil): bool
    {
        return $this->delCorredor($idPerfil)->whereKey($consulta->id_consulta_aviso)->exists();
    }

    public function marcarLeida(ConsultaAviso $consulta, bool $leida): void
    {
        $consulta->update(['leida' => $leida]);
    }

    /**
     * Mismo criterio que "Ver inmuebles": la propiedad es del corredor si la representa o tiene su mandato.
     *
     * @return Builder<ConsultaAviso>
     */
    private function delCorredor(int $idPerfil): Builder
    {
        return ConsultaAviso::query()->whereHas('publicacion.propiedad', fn (Builder $p) => $p->delCorredor($idPerfil));
    }

    /**
     * @return array<string, mixed>
     */
    private function fila(ConsultaAviso $c): array
    {
        return [
            'id' => $c->id_consulta_aviso,
            'nombre' => $c->nombre,
            'correo' => $c->correo,
            'telefono' => $c->telefono,
            'mensaje' => $c->mensaje,
            'leida' => $c->leida,
            'fecha' => $c->created_at->toIso8601String(),
            'aviso' => [
                'titulo' => $c->publicacion->titulo,
                // Solo si sigue publicado tiene sentido enlazar a su ficha.
                'slug' => $c->publicacion->estado_publicacion === PublicacionPropiedad::ACTIVA ? $c->publicacion->slug : null,
            ],
        ];
    }
}
