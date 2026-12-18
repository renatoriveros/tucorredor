<?php

use Illuminate\Support\Facades\DB;

/** El catálogo ya no trae características de texto libre: se crea una para probar ese tipo. */
function caracteristicaDeTexto(): int
{
    return DB::table('catalogo_caracteristicas')->insertGetId([
        'nombre' => 'Vista', 'categoria' => 'equipamiento', 'tipo_dato' => 'texto', 'activo' => 1,
    ]);
}

test('only filled characteristics are saved', function () {
    $dormitorios = DB::table('catalogo_caracteristicas')->where('tipo_dato', 'entero')->value('id_caracteristica');
    $piscina = DB::table('catalogo_caracteristicas')->where('tipo_dato', 'booleano')->value('id_caracteristica');
    $texto = caracteristicaDeTexto();

    $this->actingAs($this->user)
        ->post($this->rutaGuardar(), $this->datosPropiedad([
            'caracteristicas' => [$dormitorios => '3', $piscina => 'si', $texto => ''],
        ]))
        ->assertSessionHasNoErrors();

    $propiedadId = DB::table('propiedades')->latest('id_propiedad')->value('id_propiedad');
    $guardadas = DB::table('propiedad_caracteristicas')->where('id_propiedad', $propiedadId)->pluck('valor', 'id_caracteristica');

    expect($guardadas->all())->toBe([$dormitorios => '3', $piscina => 'si']);
});

test('characteristics are validated by data type', function () {
    $c = fn (string $tipo) => DB::table('catalogo_caracteristicas')->where('tipo_dato', $tipo)->first();
    caracteristicaDeTexto();
    $entero = $c('entero');
    $booleano = $c('booleano');
    $texto = $c('texto');

    $this->actingAs($this->user)
        ->post($this->rutaGuardar(), $this->datosPropiedad([
            'caracteristicas' => [$entero->id_caracteristica => '2.5', $booleano->id_caracteristica => 'quizas', $texto->id_caracteristica => 'Full #$%'],
        ]))
        ->assertSessionHasErrors([
            "caracteristicas.{$entero->id_caracteristica}" => "{$entero->nombre} debe ser un número entero.",
            "caracteristicas.{$booleano->id_caracteristica}" => "Elige una de las opciones de {$booleano->nombre}.",
            "caracteristicas.{$texto->id_caracteristica}" => "{$texto->nombre} solo puede tener letras, números, espacios y . , ; : ' ( ) ° - /",
        ]);
});

test('unknown characteristics are rejected', function () {
    $this->actingAs($this->user)
        ->post($this->rutaGuardar(), $this->datosPropiedad([
            'caracteristicas' => [9999 => '1'],
        ]))
        ->assertSessionHasErrors(['caracteristicas' => 'Hay características que no existen en el catálogo.']);
});

test('characteristics with options accept only values from their list', function () {
    $orientacion = DB::table('catalogo_caracteristicas')->where('nombre', 'Orientación Solar')->value('id_caracteristica');
    $amoblado = DB::table('catalogo_caracteristicas')->where('nombre', 'Amoblado')->value('id_caracteristica');

    $this->actingAs($this->user)
        ->post($this->rutaGuardar(), $this->datosPropiedad([
            'caracteristicas' => [$orientacion => 'Nor-Poniente', $amoblado => 'quizás'],
        ]))
        ->assertSessionHasErrors([
            "caracteristicas.{$orientacion}" => 'Elige una de las opciones de Orientación Solar.',
            "caracteristicas.{$amoblado}" => 'Elige una de las opciones de Amoblado.',
        ]);

    $this->actingAs($this->user)
        ->post($this->rutaGuardar(), $this->datosPropiedad([
            'caracteristicas' => [$orientacion => 'Norponiente', $amoblado => 'Semiamoblado'],
        ]))
        ->assertSessionHasNoErrors();

    expect(DB::table('propiedad_caracteristicas')->pluck('valor')->sort()->values()->all())
        ->toBe(['Norponiente', 'Semiamoblado']);
});

test('the catalog includes security, building and the new options', function () {
    $id = fn (string $nombre) => DB::table('catalogo_caracteristicas')->where('nombre', $nombre)->value('id_caracteristica');

    $this->actingAs($this->user)
        ->post($this->rutaGuardar(), $this->datosPropiedad([
            'caracteristicas' => [
                $id('Conserjería 24 h') => 'si',
                $id('Gimnasio') => 'no',
                $id('Cocina') => 'Americana',
                $id('Calefacción') => 'Losa radiante',
                $id('Terraza') => '12.5',
            ],
        ]))
        ->assertSessionHasNoErrors();

    expect(DB::table('catalogo_caracteristicas')->where('categoria', 'seguridad')->count())->toBe(5)
        ->and(DB::table('catalogo_caracteristicas')->where('categoria', 'edificio')->count())->toBe(4)
        ->and(DB::table('propiedad_caracteristicas')->count())->toBe(5);
});

test('decimal characteristics have a maximum', function () {
    $terraza = DB::table('catalogo_caracteristicas')->where('nombre', 'Terraza')->value('id_caracteristica');

    $this->actingAs($this->user)
        ->post($this->rutaGuardar(), $this->datosPropiedad([
            'caracteristicas' => [$terraza => '10000'],
        ]))
        ->assertSessionHasErrors(["caracteristicas.{$terraza}" => 'Terraza supera el máximo permitido (9999.99).']);
});
