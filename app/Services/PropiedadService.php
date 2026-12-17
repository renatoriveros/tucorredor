<?php

namespace App\Services;

use App\Models\CatalogoCaracteristica;
use App\Models\Comuna;
use App\Models\Direccion;
use App\Models\EntidadRol;
use App\Models\PersonaRol;
use App\Models\Propiedad;
use App\Models\Region;
use App\Models\TipoDocumento;
use App\Models\TipoPropiedad;
use App\Support\LimitesSubida;
use App\Support\Rut;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Throwable;

/**
 * Lógica del módulo Propiedades: lo que usa PropiedadController.
 *
 *   - opcionesFormulario(): las listas desplegables del formulario "Crear propiedad".
 *   - buscarPropietario(): el dueño por RUT exacto.
 *   - crear(): guarda la propiedad completa (dirección, propiedad, características y fotos).
 *
 * Dueño (id_propietario) y representante (id_representante) son perfiles de persona_roles:
 * el dueño se busca por RUT y el representante es el corredor conectado (su perfil activo).
 */
class PropiedadService
{
    /** @var array<int, string> Rutas de fotos subidas en esta ejecución (para borrarlas si algo falla). */
    private array $fotosSubidas = [];

    // ------------------------------------------------------------------
    // Opciones del formulario
    // ------------------------------------------------------------------

    /**
     * Todo lo que el formulario necesita de la base. Cada lista incluye solo registros activos
     * y entrega su llave como "id" para el componente de lista desplegable del front.
     *
     * @return array<string, mixed>
     */
    public function opcionesFormulario(): array
    {
        return [
            'tiposPropiedad' => TipoPropiedad::activos()->orderBy('nombre')
                ->get(['id_tipo_propiedad as id', 'nombre']),
            'regiones' => Region::activas()->orderBy('orden_geografico')
                ->get(['id_region as id', 'numero', 'nombre']),
            'comunas' => Comuna::activas()->orderBy('nombre')
                ->get(['id_comuna as id', 'id_region', 'nombre']),
            'caracteristicas' => self::catalogoCaracteristicas(),
            'limitesImagenes' => [
                'maxImagenes' => LimitesSubida::MAX_IMAGENES,
                'maxImagenBytes' => LimitesSubida::maxImagenBytes(),
                'maxTotalBytes' => LimitesSubida::maxTotalBytes(),
            ],
        ];
    }

    /**
     * Características activas del catálogo, con su llave como "id".
     * También la usa StorePropiedadRequest para validar.
     *
     * @return Collection<int, CatalogoCaracteristica>
     */
    public static function catalogoCaracteristicas(): Collection
    {
        return CatalogoCaracteristica::activas()
            ->orderBy('id_caracteristica')
            ->get(['id_caracteristica as id', 'nombre', 'categoria', 'tipo_dato', 'unidad_medida'])
            ->toBase();
    }

    /**
     * Perfiles de la persona con ese RUT (persona o empresa) que pueden ser dueños: Corredor,
     * Corredor dependiente u Ofertante, activos. Se busca por RUT exacto para que el corredor
     * no vea la lista de todos los propietarios de la plataforma. Solo se entrega nombre y rol.
     *
     * @return Collection<int, array{id: int, nombre: string, rol: string}>
     */
    public function buscarPropietario(string $rut): Collection
    {
        $partes = Rut::separar($rut);

        if ($partes === null) {
            return collect();
        }

        return PersonaRol::activos()
            ->deRoles(EntidadRol::ROLES_PROPIEDAD)
            ->whereHas('persona', fn ($q) => $q
                ->where('numero_documento', $partes['cuerpo'])
                ->where('digito_verificador', $partes['dv'])
                ->whereHas('tipoDocumento', fn ($t) => $t->whereIn('codigo', [TipoDocumento::RUT, TipoDocumento::RUT_EMPRESA])))
            ->with('persona')
            ->orderBy('id_entidad_rol')
            ->get()
            ->map(fn (PersonaRol $perfil) => [
                'id' => $perfil->id_persona_rol,
                'nombre' => $perfil->persona->nombre_completo,
                'rol' => PerfilService::ROLES[$perfil->id_entidad_rol]['nombre'],
            ])
            ->toBase();
    }

    // ------------------------------------------------------------------
    // Crear propiedad
    // ------------------------------------------------------------------

    /**
     * Guarda la propiedad en una sola transacción. Si algo falla, la base vuelve atrás
     * y se borran las fotos que alcanzaron a subirse.
     *
     * @param  array<string, mixed>  $datos  Datos ya validados por StorePropiedadRequest.
     * @param  array<int, UploadedFile>  $fotos  La primera es la portada.
     * @param  int  $idRepresentante  Perfil activo del corredor que la está captando.
     *
     * @throws Throwable
     */
    public function crear(array $datos, array $fotos, int $idRepresentante): Propiedad
    {
        $this->fotosSubidas = [];

        try {
            return DB::transaction(function () use ($datos, $fotos, $idRepresentante) {
                $direccion = Direccion::create($this->datosDireccion($datos));

                $propiedad = Propiedad::create([
                    'id_propietario' => $datos['id_propietario'],
                    'id_representante' => $idRepresentante,
                    'id_tipo_propiedad' => $datos['id_tipo_propiedad'],
                    'id_direccion' => $direccion->id_direccion,
                    'rol_avaluo' => $datos['rol_avaluo'] ?? null,
                    'superficie_util_m2' => $datos['superficie_util_m2'] ?? null,
                    'superficie_total_m2' => $datos['superficie_total_m2'],
                    'anio_construccion' => $datos['anio_construccion'] ?? null,
                ]);

                $this->guardarCaracteristicas($propiedad, $datos['caracteristicas'] ?? []);
                $this->guardarFotos($propiedad, $fotos);

                return $propiedad;
            });
        } catch (Throwable $e) {
            Storage::disk('public')->delete($this->fotosSubidas);

            throw $e;
        }
    }

    /**
     * Sección "Dirección". La región no se guarda: se deduce de la comuna.
     *
     * @param  array<string, mixed>  $datos
     * @return array<string, mixed>
     */
    private function datosDireccion(array $datos): array
    {
        $opcionales = ['depto_casa_oficina', 'villa_condominio', 'codigo_postal', 'referencia', 'latitud', 'longitud'];

        return [
            'id_comuna' => $datos['id_comuna'],
            'calle' => $datos['calle'],
            'numero' => $datos['numero'],
            ...array_combine($opcionales, array_map(fn ($campo) => $datos[$campo] ?? null, $opcionales)),
        ];
    }

    /**
     * Sección "Características": solo se guardan las que se completaron.
     *
     * @param  array<int|string, mixed>  $caracteristicas  id del catálogo => valor
     */
    private function guardarCaracteristicas(Propiedad $propiedad, array $caracteristicas): void
    {
        $filas = collect($caracteristicas)
            ->reject(fn ($valor) => $valor === null || $valor === '')
            ->map(fn ($valor, $id) => ['id_caracteristica' => (int) $id, 'valor' => (string) $valor])
            ->values()
            ->all();

        $propiedad->caracteristicas()->createMany($filas);
    }

    /**
     * Sección "Imágenes": se guardan en storage/app/public/propiedades/{id}/.
     *
     * @param  array<int, UploadedFile>  $fotos
     */
    private function guardarFotos(Propiedad $propiedad, array $fotos): void
    {
        foreach (array_values($fotos) as $i => $foto) {
            $ruta = $foto->store("propiedades/{$propiedad->id_propiedad}", 'public');

            if ($ruta === false) {
                throw new RuntimeException("No se pudo guardar la imagen {$foto->getClientOriginalName()}.");
            }

            $this->fotosSubidas[] = $ruta;

            $propiedad->multimedia()->create([
                'tipo_media' => 'imagen',
                // Ruta relativa: funciona igual en tucorredor.test y en localhost:8000.
                'url' => '/storage/'.$ruta,
                'orden' => $i + 1,
                'es_portada' => $i === 0,
            ]);
        }
    }
}
