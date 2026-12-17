<?php

use App\Models\EntidadRol;
use App\Support\Rut;
use Illuminate\Support\Facades\DB;

/**
 * Buscar y registrar al dueño mientras el corredor capta una propiedad
 * (Corredor/PropietarioController → PersonaService). Ana Propietaria tiene RUT 11.111.111-1.
 * Privacidad: solo se muestra el nombre de quien ya es dueño.
 */
function rutNuevo(string $numero = '22222222'): string
{
    return $numero.'-'.Rut::calcularDv($numero);
}

/** Crea una persona con RUT y devuelve su id_persona. */
function personaConRut(string $numero, string $nombres = 'Pedro'): int
{
    return DB::table('personas')->insertGetId([
        'id_tipo_documento' => DB::table('tipos_documento')->where('codigo', 'RUT')->value('id_tipo_documento'),
        'numero_documento' => $numero,
        'digito_verificador' => Rut::calcularDv($numero),
        'nombres' => $nombres,
        'apellidos' => 'Secreto',
    ]);
}

function datosDueno(array $overrides = []): array
{
    return array_merge([
        'tipo_documento' => 'rut', 'documento' => rutNuevo(),
        'nombres' => 'José', 'apellidos' => "O'Higgins Riquelme",
        'telefono' => '+56912345678', 'email' => 'jose@correo.cl',
    ], $overrides);
}

test('the owner is found by exact rut, in any format', function (string $rut) {
    $this->actingAs($this->user)
        ->postJson($this->rutaBuscarPropietario(), ['tipo_documento' => 'rut', 'documento' => $rut])
        ->assertOk()
        ->assertExactJson(['estado' => 'encontrado', 'perfiles' => [
            ['id' => $this->propietarioId, 'nombre' => 'Ana Propietaria', 'rol' => 'Propietario'],
        ]]);
})->with([
    'con puntos' => '11.111.111-1',
    'sin formato' => '111111111',
]);

test('a person with several profiles shows only those that can own a property', function () {
    $idPersona = $this->personaPropietaria();
    $corredor = $this->perfilDe($idPersona, EntidadRol::CORREDOR);
    $this->perfilDe($idPersona, EntidadRol::DEMANDANTE);
    $this->perfilDe($idPersona, EntidadRol::CORREDOR_DEPENDIENTE, activo: false);

    $ids = collect($this->actingAs($this->user)
        ->postJson($this->rutaBuscarPropietario(), ['tipo_documento' => 'rut', 'documento' => '11.111.111-1'])
        ->json('perfiles'))->pluck('id')->all();

    expect($ids)->toBe([$corredor, $this->propietarioId]);
});

test('the search tells apart unknown, non-owner and inactive owner, without names', function () {
    $buscar = fn (string $rut) => $this->actingAs($this->user)
        ->postJson($this->rutaBuscarPropietario(), ['tipo_documento' => 'rut', 'documento' => $rut])
        ->assertOk();

    $buscar(rutNuevo())->assertExactJson(['estado' => 'no_existe', 'perfiles' => []]);

    $demandante = personaConRut('33333333');
    $this->perfilDe($demandante, EntidadRol::DEMANDANTE);
    $buscar(rutNuevo('33333333'))->assertExactJson(['estado' => 'sin_perfil', 'perfiles' => []]);

    $inactivo = personaConRut('44444444');
    $this->perfilDe($inactivo, EntidadRol::OFERTANTE, activo: false);
    $buscar(rutNuevo('44444444'))->assertExactJson(['estado' => 'perfil_inactivo', 'perfiles' => []]);
});

test('the owner can be found by passport', function () {
    $idPersona = DB::table('personas')->insertGetId([
        'id_tipo_documento' => DB::table('tipos_documento')->where('codigo', 'PASAPORTE')->value('id_tipo_documento'),
        'numero_documento' => 'AB123456', 'nombres' => 'John', 'apellidos' => 'Smith',
    ]);
    $perfil = $this->perfilDe($idPersona, EntidadRol::OFERTANTE);

    $this->actingAs($this->user)
        ->postJson($this->rutaBuscarPropietario(), ['tipo_documento' => 'pasaporte', 'documento' => 'ab-123 456'])
        ->assertOk()
        ->assertJsonPath('perfiles.0.id', $perfil);
});

test('invalid documents are rejected with spanish messages', function (array $datos, string $mensaje) {
    $this->actingAs($this->user)
        ->postJson($this->rutaBuscarPropietario(), $datos)
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['documento' => $mensaje]);
})->with([
    'rut mal' => [['tipo_documento' => 'rut', 'documento' => '11.111.111-2'], 'El RUT ingresado no es válido. Revisa el número y el dígito verificador.'],
    'pasaporte corto' => [['tipo_documento' => 'pasaporte', 'documento' => 'AB1'], 'El pasaporte debe tener entre 5 y 20 letras o números.'],
    'vacío' => [['tipo_documento' => 'rut', 'documento' => ''], 'Ingresa el RUT o pasaporte del propietario.'],
]);

test('a new owner is registered with profile and contacts in one go', function () {
    $respuesta = $this->actingAs($this->user)
        ->postJson($this->rutaRegistrarPropietario(), datosDueno())
        ->assertCreated()
        ->assertJsonPath('perfil.nombre', "José O'Higgins Riquelme")
        ->assertJsonPath('perfil.rol', 'Propietario');

    $persona = DB::table('personas')->where('numero_documento', '22222222')->first();
    expect($persona->digito_verificador)->toBe(Rut::calcularDv('22222222'))
        ->and(DB::table('persona_roles')->where('id_persona_rol', $respuesta->json('perfil.id'))->value('id_entidad_rol'))->toBe(EntidadRol::OFERTANTE)
        ->and(DB::table('contactos')->where('id_persona', $persona->id_persona)->orderBy('tipo_contacto')->pluck('valor_contacto', 'tipo_contacto')->all())
        ->toBe(['email' => 'jose@correo.cl', 'telefono_movil' => '+56912345678']);
});

test('a company is registered with its business name and no surname', function () {
    $this->actingAs($this->user)
        ->postJson($this->rutaRegistrarPropietario(), datosDueno([
            'documento' => rutNuevo('76543210'), 'es_empresa' => true,
            'nombres' => 'Inversiones Sur SpA', 'apellidos' => '',
        ]))
        ->assertCreated();

    $persona = DB::table('personas')->where('numero_documento', '76543210')->first();
    expect($persona->apellidos)->toBeNull()
        ->and(DB::table('tipos_documento')->where('id_tipo_documento', $persona->id_tipo_documento)->value('codigo'))->toBe('RUT_EMPRESA');
});

test('an existing person only gets the owner profile, and their name is not revealed', function () {
    $idPersona = personaConRut('33333333', 'Pedro');
    $this->perfilDe($idPersona, EntidadRol::DEMANDANTE);

    $this->actingAs($this->user)
        ->postJson($this->rutaRegistrarPropietario(), ['tipo_documento' => 'rut', 'documento' => '33.333.333-3', 'nombres' => 'Otro Nombre'])
        ->assertCreated()
        ->assertJsonPath('perfil.nombre', 'RUT 33.333.333-3');

    expect(DB::table('personas')->where('id_persona', $idPersona)->value('nombres'))->toBe('Pedro')
        ->and(DB::table('personas')->count())->toBe(3) // corredor, Ana y Pedro: no se duplicó
        ->and(DB::table('persona_roles')->where('id_persona', $idPersona)->where('id_entidad_rol', EntidadRol::OFERTANTE)->exists())->toBeTrue();
});

test('new owner data is validated like the frontend', function (array $cambios, string $campo, string $mensaje) {
    $this->actingAs($this->user)
        ->postJson($this->rutaRegistrarPropietario(), datosDueno($cambios))
        ->assertUnprocessable()
        ->assertJsonValidationErrors([$campo => $mensaje]);

    expect(DB::table('personas')->where('numero_documento', '22222222')->exists())->toBeFalse();
})->with([
    'sin nombres' => [['nombres' => ''], 'nombres', 'Ingresa los nombres.'],
    'nombre con números' => [['nombres' => 'José 2'], 'nombres', 'Los nombres solo pueden tener letras, espacios, apóstrofo y guion.'],
    'sin apellidos' => [['apellidos' => ''], 'apellidos', 'Ingresa los apellidos.'],
    'empresa sin razón social' => [['es_empresa' => true, 'nombres' => ''], 'nombres', 'Ingresa la razón social.'],
    'sin teléfono' => [['telefono' => ''], 'telefono', 'Ingresa un teléfono de contacto.'],
    'teléfono corto' => [['telefono' => '+1234'], 'telefono', 'El teléfono debe tener solo números, entre 8 y 15 dígitos con el código de país (ej. +56912345678).'],
    'teléfono sin +' => [['telefono' => '56912345678'], 'telefono', 'El teléfono debe tener solo números, entre 8 y 15 dígitos con el código de país (ej. +56912345678).'],
    'teléfono con espacios' => [['telefono' => '+56 9 1234 5678'], 'telefono', 'El teléfono debe tener solo números, entre 8 y 15 dígitos con el código de país (ej. +56912345678).'],
    'teléfono con letras' => [['telefono' => '+56912345abc'], 'telefono', 'El teléfono debe tener solo números, entre 8 y 15 dígitos con el código de país (ej. +56912345678).'],
    'nombre con símbolos' => [['nombres' => 'José!'], 'nombres', 'Los nombres solo pueden tener letras, espacios, apóstrofo y guion.'],
    'apellido con símbolos' => [['apellidos' => 'Pérez (hijo)'], 'apellidos', 'Los apellidos solo pueden tener letras, espacios, apóstrofo y guion.'],
    'razón social con &' => [['es_empresa' => true, 'nombres' => 'Soto & Cía'], 'nombres', "La razón social solo puede tener letras, números, espacios y . , ' -"],
    'nombres de 51' => [['nombres' => str_repeat('a', 51)], 'nombres', 'Los nombres no pueden superar los 50 caracteres.'],
    'apellidos de 51' => [['apellidos' => str_repeat('a', 51)], 'apellidos', 'Los apellidos no pueden superar los 50 caracteres.'],
    'correo de 51' => [['email' => str_repeat('a', 41).'@correo.cl'], 'email', 'El correo no puede superar los 50 caracteres.'],
    'correo inválido' => [['email' => 'jose@'], 'email', 'Ingresa un correo válido (ej. nombre@correo.cl).'],
    'correo con símbolos' => [['email' => 'jo%se#@correo.cl'], 'email', 'Ingresa un correo válido (ej. nombre@correo.cl).'],
]);

test('names and emails of exactly 50 characters are accepted', function () {
    $this->actingAs($this->user)
        ->postJson($this->rutaRegistrarPropietario(), datosDueno([
            'nombres' => str_repeat('a', 50), 'apellidos' => str_repeat('b', 50),
            'email' => str_repeat('c', 40).'@correo.cl',
        ]))
        ->assertCreated();
});

test('an inactive owner profile is not reactivated by the broker', function () {
    $idPersona = personaConRut('44444444');
    $this->perfilDe($idPersona, EntidadRol::OFERTANTE, activo: false);

    $this->actingAs($this->user)
        ->postJson($this->rutaRegistrarPropietario(), ['tipo_documento' => 'rut', 'documento' => rutNuevo('44444444')])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['documento']);
});

test('only broker profiles can search or register owners', function () {
    $this->conPerfil($this->user, EntidadRol::OFERTANTE);

    $this->actingAs($this->user)->postJson($this->rutaBuscarPropietario(), ['tipo_documento' => 'rut', 'documento' => '11.111.111-1'])->assertForbidden();
    $this->actingAs($this->user)->postJson($this->rutaRegistrarPropietario(), datosDueno())->assertForbidden();
});
