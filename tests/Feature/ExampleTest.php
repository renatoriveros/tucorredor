<?php

use App\Models\User;

/**
 * La raíz "/" es la vitrina pública: la ven las visitas y también quien ya inició sesión
 * (la barra le ofrece "Ir a mi panel"). Detalle de la vitrina: tests/Feature/Vitrina/.
 */
test('guests visiting the root see the public listings', function () {
    $this->get(route('home'))->assertOk()->assertInertia(fn ($page) => $page->component('vitrina/index'));
});

test('authenticated users visiting the root also see the public listings', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('home'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page->component('vitrina/index'));
});
