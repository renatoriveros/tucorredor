<?php

use App\Models\EntidadRol;
use Illuminate\Support\Facades\DB;

/**
 * Dueño y representante de la propiedad (propiedades.id_propietario e id_representante → persona_roles).
 * El representante no viene del formulario: es el perfil Corredor con que trabaja el usuario.
 * Buscar y registrar al dueño: PropietarioTest.php.
 */
test('the logged-in broker becomes the representative', function () {
    $this->actingAs($this->user)
        ->post($this->rutaGuardar(), $this->datosPropiedad())
        ->assertSessionHasNoErrors();

    expect(DB::table('propiedades')->value('id_representante'))->toBe($this->corredorId);
});

test('a representative sent in the form is ignored', function () {
    $otro = $this->perfilDe($this->personaPropietaria(), EntidadRol::CORREDOR);

    $this->actingAs($this->user)
        ->post($this->rutaGuardar(), $this->datosPropiedad(['id_representante' => $otro]))
        ->assertSessionHasNoErrors();

    expect(DB::table('propiedades')->value('id_representante'))->toBe($this->corredorId);
});

test('the owner can be a broker profile', function () {
    $corredor = $this->perfilDe($this->personaPropietaria(), EntidadRol::CORREDOR);

    $this->actingAs($this->user)
        ->post($this->rutaGuardar(), $this->datosPropiedad(['id_propietario' => $corredor]))
        ->assertSessionHasNoErrors();

    expect(DB::table('propiedades')->value('id_propietario'))->toBe($corredor);
});

test('only broker profiles can open the property module', function () {
    $this->conPerfil($this->user, EntidadRol::OFERTANTE);

    $this->actingAs($this->user)->get($this->rutaCrear())->assertForbidden();
    $this->actingAs($this->user)->post($this->rutaGuardar(), $this->datosPropiedad())->assertForbidden();

    expect(DB::table('propiedades')->count())->toBe(0);
});

test('the create form does not list the platform owners', function () {
    $this->actingAs($this->user)
        ->get($this->rutaCrear())
        ->assertOk()
        // "perfiles" son solo los del propio usuario (selector del menú), no los de la plataforma.
        ->assertInertia(fn ($page) => $page->missing('propietarios')
            ->has('perfiles', 1)
            ->where('perfiles.0.id', $this->corredorId));
});
