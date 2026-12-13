<?php

namespace App\Queries\Propiedades;

use App\Http\Requests\StorePropiedadRequest;
use App\Support\LimitesSubida;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Todo lo que el formulario "Crear propiedad" necesita de la base de datos:
 * cada lista desplegable sale de su tabla y solo incluye registros activos.
 */
class OpcionesFormularioPropiedad
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'propietarios' => $this->propietarios(),
            'tiposPropiedad' => $this->activos('tipos_propiedad', ['id_tipo_propiedad as id', 'nombre'], 'nombre'),
            'regiones' => $this->activos('regiones', ['id_region as id', 'numero', 'nombre'], 'orden_geografico'),
            'comunas' => $this->activos('comunas', ['id_comuna as id', 'id_region', 'nombre'], 'nombre'),
            'caracteristicas' => StorePropiedadRequest::catalogoCaracteristicas(),
            'limitesImagenes' => [
                'maxImagenes' => LimitesSubida::MAX_IMAGENES,
                'maxImagenBytes' => LimitesSubida::maxImagenBytes(),
                'maxTotalBytes' => LimitesSubida::maxTotalBytes(),
            ],
        ];
    }

    /**
     * Personas con rol "Ofertante" activo (persona_roles), con su nombre y documento.
     *
     * @return Collection<int, array{id: int, nombre: string, documento: ?string}>
     */
    private function propietarios(): Collection
    {
        return DB::table('persona_roles as pr')
            ->join('personas as p', 'p.id_persona', '=', 'pr.id_persona')
            ->where('pr.id_entidad_rol', StorePropiedadRequest::ROL_OFERTANTE)
            ->where('pr.activo', true)
            ->orderBy('p.nombres')
            ->orderBy('p.apellidos')
            ->get(['pr.id_persona_rol', 'p.nombres', 'p.apellidos', 'p.numero_documento'])
            ->map(fn ($p) => [
                'id' => (int) $p->id_persona_rol,
                'nombre' => trim("{$p->nombres} {$p->apellidos}"),
                'documento' => $p->numero_documento === null ? null : (string) $p->numero_documento,
            ]);
    }

    /**
     * @param  array<int, string>  $columnas
     * @return Collection<int, \stdClass>
     */
    private function activos(string $tabla, array $columnas, string $orden): Collection
    {
        return DB::table($tabla)
            ->where('activo', true)
            ->orderBy($orden)
            ->get($columnas);
    }
}
