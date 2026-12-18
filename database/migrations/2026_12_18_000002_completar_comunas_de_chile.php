<?php

use Database\Seeders\ComunasSeeder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Completa las 56 provincias y 346 comunas de Chile en las bases que ya existen (antes había solo
 * 14 comunas de 3 regiones). Las comunas existentes conservan su id; "Santiago Centro" pasa a
 * llamarse "Santiago", su nombre oficial.
 *
 * Tablas: provincias, comunas. Datos en database/seeders/Datos/TerritorioChile.php.
 * En una base sin regiones (nueva, o la de los tests) no hace nada: ahí lo carga CatalogosSeeder.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (DB::table('regiones')->exists()) {
            (new ComunasSeeder)->run();
        }
    }

    /** Los datos se dejan: borrar comunas rompería las direcciones que ya las usan. */
    public function down(): void
    {
        //
    }
};
