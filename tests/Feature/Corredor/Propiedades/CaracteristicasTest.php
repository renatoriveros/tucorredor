<?php

use Illuminate\Support\Facades\DB;

test('only filled characteristics are saved', function () {
    $dormitorios = DB::table('catalogo_caracteristicas')->where('tipo_dato', 'entero')->value('id_caracteristica');
    $piscina = DB::table('catalogo_caracteristicas')->where('tipo_dato', 'booleano')->value('id_caracteristica');
    $texto = DB::table('catalogo_caracteristicas')->where('tipo_dato', 'texto')->value('id_caracteristica');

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
    $entero = $c('entero');
    $booleano = $c('booleano');
    $texto = $c('texto');

    $this->actingAs($this->user)
        ->post($this->rutaGuardar(), $this->datosPropiedad([
            'caracteristicas' => [$entero->id_caracteristica => '2.5', $booleano->id_caracteristica => 'quizas', $texto->id_caracteristica => 'Full #$%'],
        ]))
        ->assertSessionHasErrors([
            "caracteristicas.{$entero->id_caracteristica}" => "{$entero->nombre} debe ser un número entero.",
            "caracteristicas.{$booleano->id_caracteristica}" => "Elige Sí o No en {$booleano->nombre}.",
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
