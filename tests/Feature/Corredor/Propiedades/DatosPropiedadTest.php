<?php

use Illuminate\Support\Facades\DB;

test('a property is inserted together with its address', function () {
    $this->actingAs($this->user)
        ->post($this->rutaGuardar(), $this->datosPropiedad())
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('corredor.propiedades.index', ['current_team' => $this->team->slug]));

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
    'año muy lejano' => ['anio_construccion', now()->year + 6, 'El año de construcción no puede ser posterior a '.(now()->year + 5).'.'],
    'superficie sobre el máximo' => ['superficie_total_m2', '1000000', 'La superficie total no puede superar los 999.999,99 m².'],
    'superficie con coma' => ['superficie_total_m2', '75,5', 'La superficie total debe ser un número.'],
    'rol de 12 caracteres' => ['rol_avaluo', '1234567-1234', 'El rol de avalúo no puede superar los 11 caracteres.'],
    'rol sin guion' => ['rol_avaluo', '123456', 'El rol de avalúo debe tener el formato 12345-678 (solo números y un guion).'],
    'rol con letras' => ['rol_avaluo', '12A-34', 'El rol de avalúo debe tener el formato 12345-678 (solo números y un guion).'],
    'rol con dos guiones' => ['rol_avaluo', '12-34-5', 'El rol de avalúo debe tener el formato 12345-678 (solo números y un guion).'],
]);

test('the longest valid rol (6 digits, hyphen, 4 digits) is accepted', function () {
    $this->actingAs($this->user)
        ->post($this->rutaGuardar(), $this->datosPropiedad(['rol_avaluo' => '123456-1234']))
        ->assertSessionHasNoErrors();

    expect(DB::table('propiedades')->value('rol_avaluo'))->toBe('123456-1234');
});

test('the property state is saved and is optional', function () {
    $this->actingAs($this->user)
        ->post($this->rutaGuardar(), $this->datosPropiedad([
            'estado_conservacion' => 'para_remodelar',
            'estado_ocupacion' => 'arrendada',
        ]))
        ->assertSessionHasNoErrors();

    $this->actingAs($this->user)
        ->post($this->rutaGuardar(), $this->datosPropiedad(['rol_avaluo' => '123-457']))
        ->assertSessionHasNoErrors();

    expect(DB::table('propiedades')->orderBy('id_propiedad')->get(['estado_conservacion', 'estado_ocupacion'])->map(fn ($p) => (array) $p)->all())
        ->toBe([
            ['estado_conservacion' => 'para_remodelar', 'estado_ocupacion' => 'arrendada'],
            ['estado_conservacion' => null, 'estado_ocupacion' => null],
        ]);
});

test('the property state only accepts values from its list', function () {
    $this->actingAs($this->user)
        ->post($this->rutaGuardar(), $this->datosPropiedad([
            'estado_conservacion' => 'impecable',
            'estado_ocupacion' => 'okupada',
        ]))
        ->assertSessionHasErrors([
            'estado_conservacion' => 'Elige un estado de conservación de la lista.',
            'estado_ocupacion' => 'Elige una ocupación de la lista.',
        ]);
});
