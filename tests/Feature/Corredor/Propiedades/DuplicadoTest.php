<?php

use Illuminate\Support\Facades\DB;

/**
 * Aviso de propiedad duplicada: en el SII el rol de avalúo es único dentro de cada comuna
 * (StorePropiedadRequest::rolNoRepetido → PropiedadService::rolRegistrado).
 */
function otraComuna(int $distintaDe): object
{
    return DB::table('comunas')->where('activo', true)->where('id_comuna', '!=', $distintaDe)->first();
}

test('the same rol in the same comuna is rejected and nothing is saved', function () {
    $this->actingAs($this->user)->post($this->rutaGuardar(), $this->datosPropiedad())->assertSessionHasNoErrors();

    $this->actingAs($this->user)
        ->post($this->rutaGuardar(), $this->datosPropiedad())
        ->assertSessionHasErrors(['rol_avaluo' => 'Esta propiedad ya está registrada en TuCorredor: hay otra con el rol de avalúo 123-456 en la misma comuna. Revisa el rol y la comuna.']);

    expect(DB::table('propiedades')->count())->toBe(1)
        ->and(DB::table('mandatos_propiedad')->count())->toBe(1)
        ->and(DB::table('direcciones')->count())->toBe(1);
});

test('leading zeros do not hide a duplicate', function () {
    $this->actingAs($this->user)->post($this->rutaGuardar(), $this->datosPropiedad(['rol_avaluo' => '04182-003']));

    $this->actingAs($this->user)
        ->post($this->rutaGuardar(), $this->datosPropiedad(['rol_avaluo' => '4182-3']))
        ->assertSessionHasErrors('rol_avaluo');
});

test('the same rol in another comuna is a different property', function () {
    $datos = $this->datosPropiedad();
    $this->actingAs($this->user)->post($this->rutaGuardar(), $datos)->assertSessionHasNoErrors();

    $otra = otraComuna($datos['id_comuna']);

    $this->actingAs($this->user)
        ->post($this->rutaGuardar(), $this->datosPropiedad(['id_region' => $otra->id_region, 'id_comuna' => $otra->id_comuna]))
        ->assertSessionHasNoErrors();

    expect(DB::table('propiedades')->count())->toBe(2);
});

test('properties without rol are not compared', function () {
    $this->actingAs($this->user)->post($this->rutaGuardar(), $this->datosPropiedad(['rol_avaluo' => '']))->assertSessionHasNoErrors();
    $this->actingAs($this->user)->post($this->rutaGuardar(), $this->datosPropiedad(['rol_avaluo' => '']))->assertSessionHasNoErrors();

    expect(DB::table('propiedades')->count())->toBe(2);
});
