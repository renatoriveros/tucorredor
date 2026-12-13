<?php

namespace App\Actions\Propiedades;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * Guarda una propiedad completa en una sola transacción, una tabla por categoría del formulario:
 * direcciones → propiedades → propiedad_caracteristicas → propiedad_multimedia.
 *
 * Si algo falla, la base vuelve atrás y se borran las imágenes que alcanzaron a subirse.
 */
class CrearPropiedad
{
    /** @var array<int, string> Rutas de imágenes guardadas en esta ejecución (para limpiar si falla). */
    private array $imagenesGuardadas = [];

    /**
     * @param  array<string, mixed>  $datos  Datos ya validados por StorePropiedadRequest.
     * @param  array<int, UploadedFile>  $imagenes  La primera es la portada.
     * @return int id de la propiedad creada.
     *
     * @throws Throwable
     */
    public function handle(array $datos, array $imagenes = []): int
    {
        $this->imagenesGuardadas = [];

        try {
            return DB::transaction(function () use ($datos, $imagenes) {
                $direccionId = $this->crearDireccion($datos);
                $propiedadId = $this->crearPropiedad($datos, $direccionId);

                $this->guardarCaracteristicas($propiedadId, $datos['caracteristicas'] ?? []);
                $this->guardarImagenes($propiedadId, $imagenes);

                return $propiedadId;
            });
        } catch (Throwable $e) {
            Storage::disk('public')->delete($this->imagenesGuardadas);

            throw $e;
        }
    }

    /**
     * Sección "Dirección". La región no se guarda: se deduce de la comuna.
     *
     * @param  array<string, mixed>  $datos
     */
    private function crearDireccion(array $datos): int
    {
        return DB::table('direcciones')->insertGetId([
            'id_comuna' => $datos['id_comuna'],
            'calle' => $datos['calle'],
            'numero' => $datos['numero'],
            'depto_casa_oficina' => $datos['depto_casa_oficina'] ?? null,
            'villa_condominio' => $datos['villa_condominio'] ?? null,
            'codigo_postal' => $datos['codigo_postal'] ?? null,
            'referencia' => $datos['referencia'] ?? null,
            'latitud' => $datos['latitud'] ?? null,
            'longitud' => $datos['longitud'] ?? null,
        ]);
    }

    /**
     * Sección "Datos de la propiedad".
     *
     * @param  array<string, mixed>  $datos
     */
    private function crearPropiedad(array $datos, int $direccionId): int
    {
        return DB::table('propiedades')->insertGetId([
            'id_propietario' => $datos['id_propietario'],
            'id_tipo_propiedad' => $datos['id_tipo_propiedad'],
            'id_direccion' => $direccionId,
            'rol_avaluo' => $datos['rol_avaluo'] ?? null,
            'superficie_util_m2' => $datos['superficie_util_m2'] ?? null,
            'superficie_total_m2' => $datos['superficie_total_m2'],
            'anio_construccion' => $datos['anio_construccion'] ?? null,
        ]);
    }

    /**
     * Sección "Características": solo se guardan las que se completaron.
     *
     * @param  array<int|string, mixed>  $caracteristicas  id del catálogo => valor
     */
    private function guardarCaracteristicas(int $propiedadId, array $caracteristicas): void
    {
        $filas = collect($caracteristicas)
            ->reject(fn ($valor) => $valor === null || $valor === '')
            ->map(fn ($valor, $id) => [
                'id_propiedad' => $propiedadId,
                'id_caracteristica' => $id,
                'valor' => (string) $valor,
            ])
            ->values()
            ->all();

        if ($filas !== []) {
            DB::table('propiedad_caracteristicas')->insert($filas);
        }
    }

    /**
     * Sección "Imágenes": se guardan en storage/app/public/propiedades/{id}/.
     *
     * @param  array<int, UploadedFile>  $imagenes
     */
    private function guardarImagenes(int $propiedadId, array $imagenes): void
    {
        foreach (array_values($imagenes) as $i => $imagen) {
            $ruta = $imagen->store("propiedades/{$propiedadId}", 'public');

            if ($ruta === false) {
                throw new \RuntimeException("No se pudo guardar la imagen {$imagen->getClientOriginalName()}.");
            }

            $this->imagenesGuardadas[] = $ruta;

            DB::table('propiedad_multimedia')->insert([
                'id_propiedad' => $propiedadId,
                'tipo_media' => 'imagen',
                // Ruta relativa: funciona igual en tucorredor.test y en localhost:8000.
                'url' => '/storage/'.$ruta,
                'orden' => $i + 1,
                'es_portada' => $i === 0,
            ]);
        }
    }
}
