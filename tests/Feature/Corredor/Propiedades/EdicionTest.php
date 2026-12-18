<?php

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

/** "Editar inmueble": PropiedadController@edit/@update, UpdatePropiedadRequest y PropiedadEdicionService. */
beforeEach(function () {
    $this->rutas = fn (int $id) => [
        route('corredor.propiedades.edit', ['current_team' => $this->team->slug, 'propiedad' => $id]),
        route('corredor.propiedades.update', ['current_team' => $this->team->slug, 'propiedad' => $id]),
    ];

    // Crea una propiedad por el formulario y devuelve su id.
    $this->crear = function (array $datos = []): int {
        $this->actingAs($this->user)->post($this->rutaGuardar(), $this->datosPropiedad($datos))->assertSessionHasNoErrors();

        return (int) DB::table('propiedades')->max('id_propiedad');
    };
});

test('the edit page loads the property in the form format', function () {
    $id = ($this->crear)([
        'caracteristicas' => [1 => '3'],
        'seguros' => [['tipo_seguro' => 'incendio_sismo', 'compania_aseguradora' => 'BCI Seguros', 'numero_poliza' => 'POL-1',
            'moneda' => 'UF', 'monto_cobertura' => '4500.50', 'fecha_inicio' => '2026-01-01', 'fecha_vencimiento' => '2027-01-01']],
    ]);

    $this->actingAs($this->user)->get(($this->rutas)($id)[0])
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('corredor/propiedades/edit')
            ->where('idPropiedad', $id)
            ->where('propiedad.rol_avaluo', '123-456')
            ->where('propiedad.precio', '5250.50')
            ->where('propiedad.comision_pactada_pct', '2')
            ->where('propiedad.fecha_termino', '2027-06-01')
            ->where('propiedad.caracteristicas.1', '3')
            ->where('propiedad.seguros.0.monto_cobertura', '4500.50')
            ->where('propietario.nombre', 'Ana Propietaria')
            ->has('regiones')
            ->has('fotos', 0));
});

test('changes are saved and the property keeps its own tax roll number', function () {
    $id = ($this->crear)(['caracteristicas' => [1 => '3']]);

    $this->actingAs($this->user)
        ->put(($this->rutas)($id)[1], $this->datosPropiedad([
            'titulo' => 'Oficina remodelada en Apoquindo',
            'precio' => '5900',
            'publicar_ahora' => '1',
            'caracteristicas' => [2 => '2'],
            'servicios' => [['tipo_servicio' => 'luz', 'proveedor_nombre' => 'Enel', 'identificador_cliente' => 'NIS 1',
                'estado_deuda' => 'al_dia', 'monto_deuda' => '', 'fecha_vencimiento' => '']],
        ]))
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('corredor.propiedades.index', ['current_team' => $this->team->slug]));

    $publicacion = DB::table('publicaciones_propiedad')->where('id_propiedad', $id)->first();
    expect(DB::table('propiedades')->count())->toBe(1)
        ->and($publicacion->titulo)->toBe('Oficina remodelada en Apoquindo')
        ->and((float) $publicacion->precio)->toBe(5900.0)
        ->and($publicacion->estado_publicacion)->toBe('activa')
        // Las listas se reemplazan por lo que trae el formulario.
        ->and(DB::table('propiedad_caracteristicas')->where('id_propiedad', $id)->pluck('id_caracteristica')->all())->toBe([2])
        ->and(DB::table('servicios_basicos_propiedad')->where('id_propiedad', $id)->count())->toBe(1);
});

test('the tax roll number of another property is still a duplicate', function () {
    ($this->crear)(['rol_avaluo' => '999-1']);
    $id = ($this->crear)();

    $this->actingAs($this->user)
        ->put(($this->rutas)($id)[1], $this->datosPropiedad(['rol_avaluo' => '999-1']))
        ->assertSessionHasErrors('rol_avaluo');
});

test('a broker cannot open or change a property that is not theirs', function () {
    $id = ($this->crear)();
    DB::table('propiedades')->where('id_propiedad', $id)->update(['id_representante' => $this->propietarioId]);
    DB::table('mandatos_propiedad')->where('id_propiedad', $id)->update(['id_corredor_persona_rol' => $this->propietarioId]);

    [$editar, $guardar] = ($this->rutas)($id);
    $this->actingAs($this->user)->get($editar)->assertNotFound();
    $this->actingAs($this->user)->put($guardar, $this->datosPropiedad(['titulo' => 'Cambiado']))->assertNotFound();

    expect(DB::table('publicaciones_propiedad')->value('titulo'))->toBe('Oficina en Av. Apoquindo, piso alto');
});

test('photos are kept, reordered, removed and added', function () {
    Storage::fake('public');
    $id = ($this->crear)(['imagenes' => [UploadedFile::fake()->image('a.jpg'), UploadedFile::fake()->image('b.jpg')]]);
    [$a, $b] = DB::table('propiedad_multimedia')->orderBy('orden')->get()->all();

    // Se quita "a", la nueva queda de portada y "b" pasa segunda.
    $this->actingAs($this->user)
        ->put(($this->rutas)($id)[1], $this->datosPropiedad([
            'imagenes' => [UploadedFile::fake()->image('c.jpg')],
            'orden_fotos' => ['n:0', "g:{$b->id_propiedad_multimedia}"],
        ]))
        ->assertSessionHasNoErrors();

    $fotos = DB::table('propiedad_multimedia')->orderBy('orden')->get();
    expect($fotos)->toHaveCount(2)
        ->and($fotos[0]->es_portada)->toBeTruthy()
        ->and($fotos[0]->id_propiedad_multimedia)->not->toBe($b->id_propiedad_multimedia)
        ->and($fotos[1]->id_propiedad_multimedia)->toBe($b->id_propiedad_multimedia)
        ->and($fotos[1]->es_portada)->toBeFalsy();
    Storage::disk('public')->assertMissing(str_replace('/storage/', '', $a->url));
    Storage::disk('public')->assertExists(str_replace('/storage/', '', $b->url));
});

test('photo order only accepts photos of the same property', function () {
    Storage::fake('public');
    $otra = ($this->crear)(['rol_avaluo' => '500-1', 'imagenes' => [UploadedFile::fake()->image('x.jpg')]]);
    $id = ($this->crear)();
    $ajena = DB::table('propiedad_multimedia')->where('id_propiedad', $otra)->value('id_propiedad_multimedia');

    $this->actingAs($this->user)
        ->put(($this->rutas)($id)[1], $this->datosPropiedad(['orden_fotos' => ["g:{$ajena}"]]))
        ->assertSessionHasErrors('orden_fotos.0');

    expect(DB::table('propiedad_multimedia')->where('id_propiedad', $otra)->count())->toBe(1);
});
