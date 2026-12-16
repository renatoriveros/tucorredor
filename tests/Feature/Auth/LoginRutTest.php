<?php

use App\Models\EntidadRol;
use App\Models\Persona;
use App\Models\User;
use App\Services\LoginService;
use Database\Seeders\CatalogosSeeder;
use Illuminate\Support\Facades\RateLimiter;

/**
 * Inicio de sesión con RUT + contraseña (App\Services\LoginService).
 */
beforeEach(function () {
    $this->seed(CatalogosSeeder::class);

    $this->user = User::factory()->create(); // contraseña: password
    Persona::create([
        'user_id' => $this->user->id,
        'id_tipo_documento' => 1,
        'numero_documento' => '21763279',
        'digito_verificador' => 'K',
        'nombres' => 'Renato',
        'apellidos' => 'Riveros',
    ])->roles()->create(['id_entidad_rol' => EntidadRol::CORREDOR, 'activo' => true]);
});

test('a user logs in with rut and password and lands on the dashboard', function (string $rut) {
    $this->post(route('login.store'), ['rut' => $rut, 'password' => 'password'])
        ->assertRedirect(route('dashboard', ['current_team' => $this->user->currentTeam->slug]));

    $this->assertAuthenticatedAs($this->user);
})->with([
    'con puntos y guion' => '21.763.279-K',
    'k minúscula' => '21.763.279-k',
    'sin formato' => '21763279K',
]);

test('login always goes to the dashboard, not to the page visited before', function () {
    $this->get('/'.$this->user->currentTeam->slug.'/propiedades/crear'); // guarda la página "pretendida"

    $this->post(route('login.store'), ['rut' => '21.763.279-K', 'password' => 'password'])
        ->assertRedirect(route('dashboard', ['current_team' => $this->user->currentTeam->slug]));
});

test('wrong password and unknown rut show the same message', function (string $rut, string $password) {
    $this->post(route('login.store'), ['rut' => $rut, 'password' => $password])
        ->assertSessionHasErrors(['rut' => 'El RUT o la contraseña son incorrectos.']);

    $this->assertGuest();
})->with([
    'contraseña incorrecta' => ['21.763.279-K', 'otra-clave'],
    'rut sin cuenta' => ['12.345.678-5', 'password'],
]);

test('an invalid rut is rejected before looking for the user', function () {
    $this->post(route('login.store'), ['rut' => '21.763.279-5', 'password' => 'password'])
        ->assertSessionHasErrors(['rut' => 'El RUT ingresado no es válido. Revisa el número y el dígito verificador.']);

    $this->assertGuest();
});

test('empty fields show spanish messages', function () {
    $this->post(route('login.store'), ['rut' => '', 'password' => ''])
        ->assertSessionHasErrors(['rut' => 'Ingresa tu RUT.', 'password' => 'Ingresa tu contraseña.']);
});

test('a company rut cannot log in', function () {
    $empresa = User::factory()->create();
    Persona::create([
        'user_id' => $empresa->id,
        'id_tipo_documento' => 3, // RUT_EMPRESA
        'numero_documento' => '76890123',
        'digito_verificador' => '6',
        'nombres' => 'Inversiones Los Andes SpA',
    ]);

    $this->post(route('login.store'), ['rut' => '76.890.123-6', 'password' => 'password'])
        ->assertSessionHasErrors('rut');

    $this->assertGuest();
});

test('attempts are limited per rut regardless of format', function () {
    RateLimiter::increment(md5('login'.LoginService::claveLimiteIntentos('21763279K', '127.0.0.1')), amount: 5);

    $this->post(route('login.store'), ['rut' => '21.763.279-k', 'password' => 'otra-clave'])
        ->assertTooManyRequests();
});
