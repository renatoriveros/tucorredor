<?php

use Illuminate\Support\Facades\DB;

test('text fields reject special characters with a spanish message', function (string $campo, string $valor, string $mensaje) {
    $this->actingAs($this->user)
        ->post($this->rutaGuardar(), $this->datosPropiedad([$campo => $valor]))
        ->assertSessionHasErrors([$campo => $mensaje]);
})->with([
    'calle con #' => ['calle', 'Av. Apoquindo #$%', "La calle solo puede tener letras, números, espacios y . , ' ° - /"],
    'calle con = ? ¡ "' => ['calle', 'Av. ¡Apoquindo? = "4500"', "La calle solo puede tener letras, números, espacios y . , ' ° - /"],
    'referencia con $ %' => ['referencia', 'Frente al 50% $ off', "La referencia solo puede tener letras, números, espacios y . , ; : ' ( ) ° - /"],
    'numero con &' => ['numero', '47&00', 'El número solo puede tener letras, números, espacios y - / (ej. 4700 o S/N).'],
    'depto con %' => ['depto_casa_oficina', 'Depto 50%', "El depto / casa / oficina solo puede tener letras, números, espacios y . , ' ° - /"],
    'villa con $' => ['villa_condominio', 'Villa $ol', "La villa / condominio solo puede tener letras, números, espacios y . , ' ° - /"],
    'referencia con <script>' => ['referencia', '<script>alert(1)</script>', "La referencia solo puede tener letras, números, espacios y . , ; : ' ( ) ° - /"],
    'rol con letras' => ['rol_avaluo', 'ABC-12', 'El rol de avalúo debe tener el formato 12345-678 (solo números y un guion).'],
    'codigo postal corto' => ['codigo_postal', '12345', 'El código postal debe tener exactamente 7 dígitos.'],
]);

test('fields over their character limit are rejected', function (string $campo, int $largo, string $mensaje) {
    $this->actingAs($this->user)
        ->post($this->rutaGuardar(), $this->datosPropiedad([$campo => str_repeat('a', $largo)]))
        ->assertSessionHasErrors([$campo => $mensaje]);
})->with([
    'calle' => ['calle', 151, 'La calle no puede superar los 150 caracteres.'],
    'numero' => ['numero', 31, 'El número no puede superar los 30 caracteres.'],
    'referencia' => ['referencia', 256, 'La referencia no puede superar los 255 caracteres.'],
]);

test('valid addresses with accents, ñ and allowed symbols are accepted', function () {
    $this->actingAs($this->user)
        ->post($this->rutaGuardar(), $this->datosPropiedad([
            'calle' => "Avenida Ñuñoa O'Higgins",
            'numero' => 'S/N',
            'depto_casa_oficina' => 'Depto. 3°-B',
            'referencia' => 'Frente al metro (salida norte), esquina: Los Leones.',
            'codigo_postal' => '7550000',
            'superficie_total_m2' => '120.25',
        ]))
        ->assertSessionHasNoErrors();

    expect(DB::table('direcciones')->where('calle', "Avenida Ñuñoa O'Higgins")->exists())->toBeTrue();
});

test('the comuna must belong to the selected region', function () {
    $comuna = DB::table('comunas')->orderBy('id_comuna')->first();
    $otraRegion = DB::table('regiones')->where('id_region', '!=', $comuna->id_region)->value('id_region');

    $this->actingAs($this->user)
        ->post($this->rutaGuardar(), $this->datosPropiedad([
            'id_region' => $otraRegion,
            'id_comuna' => $comuna->id_comuna,
        ]))
        ->assertSessionHasErrors(['id_comuna' => 'La comuna seleccionada no pertenece a la región elegida.']);
});

test('coordinates are saved and validated as a pair', function () {
    $ruta = $this->rutaGuardar();

    $this->actingAs($this->user)
        ->post($ruta, $this->datosPropiedad(['latitud' => '-33.4489']))
        ->assertSessionHasErrors(['longitud' => 'Si ingresas la latitud, ingresa también la longitud.']);

    $this->actingAs($this->user)
        ->post($ruta, $this->datosPropiedad(['latitud' => '-95', 'longitud' => '-70.6693']))
        ->assertSessionHasErrors(['latitud' => 'La latitud debe estar entre -90 y 90.']);

    $this->actingAs($this->user)
        ->post($ruta, $this->datosPropiedad(['latitud' => '-33.4489', 'longitud' => '-70.6693']))
        ->assertSessionHasNoErrors();

    $direccion = DB::table('direcciones')->latest('id_direccion')->first();
    expect((float) $direccion->latitud)->toBe(-33.4489)
        ->and((float) $direccion->longitud)->toBe(-70.6693);
});
