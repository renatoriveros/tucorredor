<?php

use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;

/**
 * Ficha pública /propiedades/{slug} y "Contactar al corredor" (VitrinaController@show y @consultar).
 */
beforeEach(function () {
    $this->actingAs($this->user)->post($this->rutaGuardar(), $this->datosPropiedad(['calle' => 'Pasaje Reservado']))->assertSessionHasNoErrors();
    $this->idAviso = (int) DB::table('publicaciones_propiedad')->max('id_publicacion');
    DB::table('publicaciones_propiedad')->where('id_publicacion', $this->idAviso)
        ->update(['estado_publicacion' => 'activa', 'slug' => 'oficina-venta-santiago-1', 'fecha_publicacion' => now()]);
    auth()->logout();

    $this->consulta = fn (array $datos = []) => $this->post(route('vitrina.consultar', 'oficina-venta-santiago-1'), [
        'nombre' => 'María José Pérez', 'correo' => 'maria@correo.cl', 'telefono' => '+56912345678',
        'mensaje' => 'Hola, me interesa la oficina. ¿Se puede visitar?', 'acepta' => '1', ...$datos,
    ]);
});

test('anyone can open the listing page, without private data', function () {
    $this->get(route('vitrina.show', 'oficina-venta-santiago-1'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('vitrina/show')
            ->where('aviso.slug', 'oficina-venta-santiago-1')
            ->where('aviso.calle', null))
        ->assertDontSee('Pasaje Reservado')
        ->assertDontSee('comision_pactada_pct');
});

test('a listing that is no longer published answers 404 with a friendly page', function () {
    DB::table('publicaciones_propiedad')->where('id_publicacion', $this->idAviso)->update(['estado_publicacion' => 'en_revision']);

    $this->get(route('vitrina.show', 'oficina-venta-santiago-1'))
        ->assertNotFound()
        ->assertInertia(fn (Assert $page) => $page->component('vitrina/show')->where('aviso', null));

    $this->get(route('vitrina.show', 'no-existe'))->assertNotFound();
});

test('a visitor can send a question to the broker', function () {
    ($this->consulta)()->assertSessionHasNoErrors()->assertRedirect();

    expect(DB::table('consultas_aviso')->first())
        ->id_publicacion->toBe($this->idAviso)
        ->correo->toBe('maria@correo.cl')
        ->leida->toBe(0);
});

test('the question is validated with the same spanish messages as the frontend', function (array $datos, string $campo, string $mensaje) {
    ($this->consulta)($datos)->assertSessionHasErrors([$campo => $mensaje]);

    expect(DB::table('consultas_aviso')->count())->toBe(0);
})->with([
    'sin nombre' => [['nombre' => ''], 'nombre', 'Ingresa tu nombre.'],
    'correo malo' => [['correo' => 'maria@'], 'correo', 'Ingresa un correo válido (ej. nombre@correo.cl).'],
    'teléfono malo' => [['telefono' => '1234'], 'telefono', 'El teléfono debe tener solo números, entre 8 y 15 dígitos con el código de país (ej. +56912345678).'],
    'mensaje corto' => [['mensaje' => 'Hola'], 'mensaje', 'El mensaje debe tener al menos 10 caracteres.'],
    'sin aceptar' => [['acepta' => '0'], 'acepta', 'Para enviar la consulta acepta compartir tus datos con el corredor.'],
]);

test('questions cannot be sent to a listing that is not published', function () {
    DB::table('publicaciones_propiedad')->where('id_publicacion', $this->idAviso)->update(['estado_publicacion' => 'pausada']);

    ($this->consulta)()->assertNotFound();

    expect(DB::table('consultas_aviso')->count())->toBe(0);
});
