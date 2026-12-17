<?php

use App\Models\EntidadRol;
use App\Models\User;
use App\Services\PerfilService;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;

/**
 * "¿Con qué perfil quieres entrar?" (PerfilController, PerfilService, middleware RequierePerfil).
 */
beforeEach(function () {
    $this->withoutVite();
    $this->user = User::factory()->create();
});

/** Crea un perfil más para la persona del usuario, sin dejarlo elegido. */
function otroPerfil(User $user, int $rol, bool $activo = true): int
{
    return DB::table('persona_roles')->insertGetId([
        'id_persona' => DB::table('personas')->where('user_id', $user->id)->value('id_persona'),
        'id_entidad_rol' => $rol,
        'activo' => $activo,
    ]);
}

test('pages need a chosen profile', function () {
    $this->actingAs($this->user)
        ->get(route('dashboard'))
        ->assertRedirect(route('perfiles.elegir'));
});

test('with a single active profile it goes straight to the dashboard', function () {
    $corredor = $this->conPerfil($this->user);
    session()->forget(PerfilService::SESION);

    $this->actingAs($this->user)
        ->get(route('perfiles.elegir'))
        ->assertRedirect(route('dashboard'))
        ->assertSessionHas(PerfilService::SESION, $corredor);
});

test('with several profiles it shows one card per active profile', function () {
    $this->conPerfil($this->user);
    otroPerfil($this->user, EntidadRol::OFERTANTE);
    otroPerfil($this->user, EntidadRol::DEMANDANTE, activo: false);

    $this->actingAs($this->user)
        ->get(route('perfiles.elegir'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('perfiles/elegir')
            ->has('perfiles', 2)
            ->where('perfiles.0.nombre', 'Corredor')
            ->where('perfiles.1.nombre', 'Propietario')
            ->where('perfiles.1.vista', 'propietario'));
});

test('choosing a profile saves it in the session and opens the dashboard', function () {
    $this->conPerfil($this->user);
    $propietario = otroPerfil($this->user, EntidadRol::OFERTANTE);

    $this->actingAs($this->user)
        ->post(route('perfiles.activar'), ['id_persona_rol' => $propietario])
        ->assertRedirect(route('dashboard'))
        ->assertSessionHas(PerfilService::SESION, $propietario);

    $this->actingAs($this->user)
        ->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page->where('perfil.vista', 'propietario')->has('perfiles', 2));
});

test('a profile of another person or an inactive one cannot be chosen', function () {
    $propio = $this->conPerfil($this->user);
    $inactivo = otroPerfil($this->user, EntidadRol::OFERTANTE, activo: false);
    $ajeno = $this->conPerfil(User::factory()->create());
    $this->withSession([PerfilService::SESION => $propio]); // vuelve a su perfil propio

    foreach ([$inactivo, $ajeno] as $id) {
        $this->actingAs($this->user)
            ->from(route('perfiles.elegir'))
            ->post(route('perfiles.activar'), ['id_persona_rol' => $id])
            ->assertSessionHasErrors(['id_persona_rol' => 'Ese perfil no está disponible para tu cuenta.']);
    }
});

test('if the chosen profile is deactivated, the next page asks again', function () {
    $corredor = $this->conPerfil($this->user);
    DB::table('persona_roles')->where('id_persona_rol', $corredor)->update(['activo' => false]);

    $this->actingAs($this->user)
        ->get(route('dashboard'))
        ->assertRedirect(route('perfiles.elegir'));
});

test('a user without active profiles sees the explanation', function () {
    $this->actingAs($this->user)
        ->get(route('perfiles.elegir'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('perfiles/elegir')->has('perfiles', 0));
});

test('each profile sees the dashboard page of its role', function (int $rol, string $pagina) {
    $this->conPerfil($this->user, $rol);

    $this->actingAs($this->user)
        ->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page->component($pagina));
})->with([
    'corredor' => [EntidadRol::CORREDOR, 'corredor/dashboard'],
    'corredor dependiente' => [EntidadRol::CORREDOR_DEPENDIENTE, 'corredor/dashboard'],
    'propietario' => [EntidadRol::OFERTANTE, 'propietario/dashboard'],
    'demandante' => [EntidadRol::DEMANDANTE, 'demandante/dashboard'],
    'proveedor' => [EntidadRol::PROVEEDOR_SERVICIO, 'proveedor/dashboard'],
]);

test('profile data is read once per page', function () {
    $this->conPerfil($this->user);
    DB::enableQueryLog();

    $this->actingAs($this->user)->get(route('dashboard'))->assertOk();

    $consultas = collect(DB::getQueryLog())->filter(fn ($q) => str_contains($q['query'], 'persona_roles'));
    expect($consultas)->toHaveCount(1);
});
