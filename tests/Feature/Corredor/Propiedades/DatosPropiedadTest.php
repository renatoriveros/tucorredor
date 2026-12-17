<?php

use Illuminate\Support\Facades\DB;

test('a property is inserted together with its address', function () {
    $this->actingAs($this->user)
        ->post($this->rutaGuardar(), $this->datosPropiedad())
        ->assertSessionHasNoErrors()
        ->assertRedirect($this->rutaCrear());

    $direccion = DB::table('direcciones')->where('calle', 'Av. Apoquindo')->first();
    expect($direccion)->not->toBeNull()
        ->and($direccion->numero)->toBe('4700')
        ->and($direccion->depto_casa_oficina)->toBe('Of. 1204');

    $propiedad = DB::table('propiedades')->where('id_direccion', $direccion->id_direccion)->first();
    expect($propiedad)->not->toBeNull()
        ->and($propiedad->id_propietario)->toBe($this->propietarioId)
        ->and($propiedad->rol_avaluo)->toBe('123-456')
        ->and((float) $propiedad->superficie_total_m2)->toBe(75.5)
        ->and($propiedad->anio_construccion)->toBe(2020);
});

test('the owner cannot be a Demandante profile', function () {
    $demandanteId = DB::table('persona_roles')->insertGetId([
        'id_persona' => DB::table('personas')->value('id_persona'),
        'id_entidad_rol' => 3,
        'activo' => true,
    ]);

    $this->actingAs($this->user)
        ->post($this->rutaGuardar(), $this->datosPropiedad(['id_propietario' => $demandanteId]))
        ->assertSessionHasErrors('id_propietario');
});

test('useful surface cannot exceed total surface', function () {
    $this->actingAs($this->user)
        ->post($this->rutaGuardar(), $this->datosPropiedad([
            'superficie_util_m2' => 100,
            'superficie_total_m2' => 80,
        ]))
        ->assertSessionHasErrors('superficie_util_m2');
});

test('numeric fields are validated with spanish messages', function (string $campo, mixed $valor, string $mensaje) {
    $this->actingAs($this->user)
        ->post($this->rutaGuardar(), $this->datosPropiedad([$campo => $valor]))
        ->assertSessionHasErrors([$campo => $mensaje]);
})->with([
    'superficie con texto' => ['superficie_total_m2', 'cien', 'La superficie total debe ser un número.'],
    'superficie con 3 decimales' => ['superficie_total_m2', '75.123', 'La superficie total admite como máximo 2 decimales.'],
    'superficie cero' => ['superficie_total_m2', '0', 'La superficie total debe ser mayor que 0.'],
    'año muy antiguo' => ['anio_construccion', 1700, 'El año de construcción no puede ser anterior a 1800.'],
]);
