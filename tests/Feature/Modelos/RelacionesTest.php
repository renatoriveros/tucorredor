<?php

use App\Models\Comuna;
use App\Models\EntidadRol;
use App\Models\Persona;
use App\Models\PersonaRol;
use App\Models\Propiedad;
use App\Models\User;
use App\Services\PropiedadService;
use Database\Seeders\CatalogosSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

/**
 * Comprueba que los modelos encuentran sus relaciones con las llaves id_<tabla>.
 */
beforeEach(function () {
    $this->seed(CatalogosSeeder::class);
});

test('a user reaches their persona and roles', function () {
    $user = User::factory()->create();
    $persona = Persona::create([
        'user_id' => $user->id,
        'id_tipo_documento' => 1,
        'numero_documento' => '12345678',
        'digito_verificador' => '5',
        'nombres' => 'Ana',
        'apellidos' => 'Soto',
    ]);
    $persona->roles()->create(['id_entidad_rol' => EntidadRol::OFERTANTE, 'activo' => true]);

    $rol = $user->persona->roles->first();

    expect($user->persona->nombre_completo)->toBe('Ana Soto')
        ->and($user->persona->documento_formateado)->toBe('12.345.678-5')
        ->and($user->persona->tipoDocumento->codigo)->toBe('RUT')
        ->and($rol)->toBeInstanceOf(PersonaRol::class)
        ->and($rol->entidadRol->nombre_rol)->toBe('Ofertante')
        ->and($rol->persona->is($persona))->toBeTrue();
});

test('a property created by the service reaches all its related tables', function () {
    Storage::fake('public');

    $persona = Persona::create(['id_tipo_documento' => 1, 'numero_documento' => '11111111', 'digito_verificador' => '1', 'nombres' => 'Pedro']);
    $rol = $persona->roles()->create(['id_entidad_rol' => EntidadRol::OFERTANTE, 'activo' => true]);
    $corredor = Persona::create(['id_tipo_documento' => 1, 'numero_documento' => '12345678', 'digito_verificador' => '5', 'nombres' => 'Carla'])
        ->roles()->create(['id_entidad_rol' => EntidadRol::CORREDOR, 'activo' => true]);
    $comuna = Comuna::with('region')->first();
    $caracteristica = PropiedadService::catalogoCaracteristicas()->first();

    $propiedad = app(PropiedadService::class)->crear([
        'id_propietario' => $rol->id_persona_rol,
        'id_tipo_propiedad' => 1,
        'superficie_total_m2' => 80,
        'id_comuna' => $comuna->id_comuna,
        'calle' => 'Los Leones',
        'numero' => '100',
        'caracteristicas' => [$caracteristica->id => '2'],
        'tipo_mandato' => 'abierto',
        'comision_pactada_pct' => 2,
        'permite_canje' => false,
        'fecha_inicio' => '2026-12-01',
        'operacion' => 'arriendo',
        'tipo_moneda_precio' => 'CLP',
        'precio' => 650000,
        'titulo' => 'Depto en Los Leones',
        'descripcion' => 'Departamento de 80 m² en Providencia, cerca del metro.',
        'mostrar_direccion_exacta' => false,
        'enviar_revision' => true,
    ], [UploadedFile::fake()->image('a.jpg'), UploadedFile::fake()->image('b.jpg')], $corredor->id_persona_rol);

    // Enviado a revisión: todavía no está publicado. Se aprueba a mano para revisar las relaciones.
    expect($propiedad->estaPublicada())->toBeFalse();
    $propiedad->publicaciones()->update(['estado_publicacion' => 'activa']);

    $propiedad = Propiedad::with(['propietario.persona', 'representante.persona', 'tipo', 'direccion.comuna.region', 'caracteristicas.caracteristica', 'multimedia', 'mandatos.corredor', 'publicaciones.corredor'])
        ->find($propiedad->id_propiedad);

    expect($propiedad->propietario->persona->nombres)->toBe('Pedro')
        ->and($propiedad->tipo->id_tipo_propiedad)->toBe(1)
        ->and($propiedad->direccion->comuna->region->nombre)->toBe($comuna->region->nombre)
        ->and($propiedad->caracteristicas->first()->caracteristica->nombre)->toBe($caracteristica->nombre)
        ->and($propiedad->multimedia->pluck('es_portada')->all())->toBe([true, false])
        ->and($propiedad->representante->persona->nombres)->toBe('Carla')
        ->and($propiedad->mandatos->first()->corredor->id_persona_rol)->toBe($corredor->id_persona_rol)
        ->and($propiedad->publicaciones->first()->corredor->id_persona_rol)->toBe($corredor->id_persona_rol)
        ->and($propiedad->estaPublicada())->toBeTrue()
        ->and(Propiedad::publicadas()->count())->toBe(1)
        ->and($rol->propiedades()->count())->toBe(1)
        ->and($corredor->propiedadesRepresentadas()->count())->toBe(1);
});
