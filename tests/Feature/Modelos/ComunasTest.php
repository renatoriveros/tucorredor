<?php

use Database\Seeders\CatalogosSeeder;
use Database\Seeders\ComunasSeeder;
use Illuminate\Support\Facades\DB;

/**
 * Catálogo territorial: 16 regiones, 56 provincias y 346 comunas (CatalogosSeeder + ComunasSeeder).
 */
beforeEach(function () {
    $this->seed(CatalogosSeeder::class);
});

test('the catalog has every region, province and comuna of Chile', function () {
    expect(DB::table('regiones')->count())->toBe(16)
        ->and(DB::table('provincias')->count())->toBe(56)
        ->and(DB::table('comunas')->count())->toBe(346);

    $regionesSinComunas = DB::table('regiones')
        ->whereNotExists(fn ($q) => $q->from('comunas')->whereColumn('comunas.id_region', 'regiones.id_region'))
        ->pluck('nombre');

    expect($regionesSinComunas)->toBeEmpty();
});

test('each comuna belongs to a province of its own region', function () {
    $desordenadas = DB::table('comunas')
        ->join('provincias', 'provincias.id_provincia', '=', 'comunas.id_provincia')
        ->whereColumn('provincias.id_region', '!=', 'comunas.id_region')
        ->count();

    expect($desordenadas)->toBe(0);
});

test('running the seeder again keeps ids and adds nothing', function () {
    $antes = DB::table('comunas')->pluck('nombre', 'id_comuna')->all();

    $this->seed(ComunasSeeder::class);

    expect(DB::table('comunas')->pluck('nombre', 'id_comuna')->all())->toBe($antes)
        ->and(DB::table('comunas')->where('id_comuna', 4)->value('nombre'))->toBe('Santiago')
        ->and(DB::table('provincias')->count())->toBe(56);
});
