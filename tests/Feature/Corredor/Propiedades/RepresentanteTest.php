<?php

use App\Models\EntidadRol;
use App\Support\Rut;
use Illuminate\Support\Facades\DB;

/**
 * Dueño y representante de la propiedad (propiedades.id_propietario e id_representante → persona_roles).
 * El representante no viene del formulario: es el perfil Corredor con que trabaja el usuario.
 * El dueño se busca por RUT exacto (POST propiedades/buscar-propietario).
 */
function perfilDe(int $idPersona, int $idEntidadRol, bool $activo = true): int
{
    return DB::table('persona_roles')->insertGetId([
        'id_persona' => $idPersona, 'id_entidad_rol' => $idEntidadRol, 'activo' => $activo,
    ]);
}

test('the logged-in broker becomes the representative', function () {
    $this->actingAs($this->user)
        ->post($this->rutaGuardar(), $this->datosPropiedad())
        ->assertSessionHasNoErrors();

    expect(DB::table('propiedades')->value('id_representante'))->toBe($this->corredorId);
});

test('a representative sent in the form is ignored', function () {
    $otro = perfilDe($this->personaPropietaria(), EntidadRol::CORREDOR);

    $this->actingAs($this->user)
        ->post($this->rutaGuardar(), $this->datosPropiedad(['id_representante' => $otro]))
        ->assertSessionHasNoErrors();

    expect(DB::table('propiedades')->value('id_representante'))->toBe($this->corredorId);
});

test('the owner can be a broker profile', function () {
    $corredor = perfilDe($this->personaPropietaria(), EntidadRol::CORREDOR);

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

test('the owner is found by exact rut, in any format', function (string $rut) {
    $this->actingAs($this->user)
        ->postJson($this->rutaBuscarPropietario(), ['rut' => $rut])
        ->assertOk()
        ->assertExactJson(['perfiles' => [
            ['id' => $this->propietarioId, 'nombre' => 'Ana Propietaria', 'rol' => 'Propietario'],
        ]]);
})->with([
    'con puntos' => '11.111.111-1',
    'sin formato' => '111111111',
]);

test('a person with several profiles shows only those that can own a property', function () {
    $idPersona = $this->personaPropietaria();
    $corredor = perfilDe($idPersona, EntidadRol::CORREDOR);
    perfilDe($idPersona, EntidadRol::DEMANDANTE);
    perfilDe($idPersona, EntidadRol::CORREDOR_DEPENDIENTE, activo: false);

    $ids = collect($this->actingAs($this->user)
        ->postJson($this->rutaBuscarPropietario(), ['rut' => '11.111.111-1'])
        ->json('perfiles'))->pluck('id')->all();

    expect($ids)->toBe([$corredor, $this->propietarioId]);
});

test('an unknown rut returns no profiles and an invalid one is rejected', function () {
    $numero = '22222222';

    $this->actingAs($this->user)
        ->postJson($this->rutaBuscarPropietario(), ['rut' => $numero.'-'.Rut::calcularDv($numero)])
        ->assertOk()
        ->assertExactJson(['perfiles' => []]);

    $this->actingAs($this->user)
        ->postJson($this->rutaBuscarPropietario(), ['rut' => '11.111.111-2'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['rut' => 'El RUT ingresado no es válido. Revisa el número y el dígito verificador.']);
});
