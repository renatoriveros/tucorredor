<?php

namespace Database\Seeders;

use Database\Seeders\Datos\TerritorioChile;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Completa las provincias y comunas de Chile (Datos\TerritorioChile) en cada región.
 *
 * Tablas: provincias, comunas (necesita regiones ya cargadas).
 * Idempotente: busca cada provincia y comuna por región + nombre; si ya existe conserva su id
 * (hay direcciones que apuntan a él) y solo corrige su provincia, si falta la inserta.
 * Lo llama CatalogosSeeder y la migración 2026_12_18_000002_completar_comunas_de_chile.
 */
class ComunasSeeder extends Seeder
{
    /** Nombres antiguos que se corrigen al oficial antes de comparar. */
    private const RENOMBRES = ['Santiago Centro' => 'Santiago'];

    public function run(): void
    {
        foreach (self::RENOMBRES as $antiguo => $oficial) {
            DB::table('comunas')->where('nombre', $antiguo)->update(['nombre' => $oficial]);
        }

        $regiones = DB::table('regiones')->pluck('id_region')->all();

        foreach (TerritorioChile::PROVINCIAS as $idRegion => $provincias) {
            if (in_array($idRegion, $regiones)) {
                $this->completarRegion($idRegion, $provincias);
            }
        }
    }

    /**
     * @param  array<string, list<string>>  $provincias
     */
    private function completarRegion(int $idRegion, array $provincias): void
    {
        $idsProvincia = DB::table('provincias')->where('id_region', $idRegion)->pluck('id_provincia', 'nombre');
        $comunasExistentes = DB::table('comunas')->where('id_region', $idRegion)->pluck('id_provincia', 'nombre');
        $nuevas = [];

        foreach ($provincias as $provincia => $comunas) {
            $idProvincia = $idsProvincia[$provincia] ?? DB::table('provincias')->insertGetId([
                'id_region' => $idRegion,
                'nombre' => $provincia,
                'activo' => 1,
            ]);

            foreach ($comunas as $comuna) {
                if (! $comunasExistentes->has($comuna)) {
                    $nuevas[] = ['id_provincia' => $idProvincia, 'id_region' => $idRegion, 'nombre' => $comuna, 'activo' => 1];
                } elseif ((int) $comunasExistentes[$comuna] !== (int) $idProvincia) {
                    DB::table('comunas')->where('id_region', $idRegion)->where('nombre', $comuna)
                        ->update(['id_provincia' => $idProvincia]);
                }
            }
        }

        DB::table('comunas')->insert($nuevas);
    }
}
