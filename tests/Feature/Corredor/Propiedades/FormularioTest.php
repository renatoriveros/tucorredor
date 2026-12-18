<?php

use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;

test('guests cannot see the create form', function () {
    $this->get($this->rutaCrear())
        ->assertRedirect(route('login'));
});

test('the create form lists property types and comunas', function () {
    $this->actingAs($this->user)
        ->get($this->rutaCrear())
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('corredor/propiedades/create')
            ->has('tiposPropiedad')
            ->has('regiones')
            ->has('comunas.0.id_region')
            ->has('caracteristicas')
            ->has('limitesImagenes.maxTotalBytes'));
});

test('regions are listed alphabetically by name, without their number', function () {
    $this->actingAs($this->user)
        ->get($this->rutaCrear())
        ->assertInertia(fn (Assert $page) => $page
            ->has('regiones', 16)
            ->where('regiones.0.nombre', 'Antofagasta')
            ->where('regiones.1.nombre', 'Arica y Parinacota')
            ->missing('regiones.0.numero'));
});

test('required fields are validated and nothing is inserted', function () {
    $this->actingAs($this->user)
        ->post($this->rutaGuardar(), [])
        ->assertSessionHasErrors(['id_propietario', 'id_tipo_propiedad', 'superficie_total_m2', 'id_region', 'id_comuna', 'calle', 'numero']);

    expect(DB::table('propiedades')->count())->toBe(0)
        ->and(DB::table('direcciones')->count())->toBe(0);
});
