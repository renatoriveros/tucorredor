<?php

use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;

/** "Ver inmuebles": PropiedadController@index + PropiedadListadoService. */
beforeEach(function () {
    $this->listado = fn (array $filtros = []) => route('corredor.propiedades.index', ['current_team' => $this->team->slug, ...$filtros]);

    // Crea una propiedad por el formulario y devuelve su id.
    $this->crear = function (array $datos = []): int {
        $this->actingAs($this->user)->post($this->rutaGuardar(), $this->datosPropiedad($datos))->assertSessionHasNoErrors();

        return (int) DB::table('propiedades')->max('id_propiedad');
    };
});

test('the broker sees the properties they represent or hold a mandate for', function () {
    $propia = ($this->crear)(['titulo' => 'Depto propio en Las Condes']);

    // Cargada antes del formulario: sin representante, pero con mandato del corredor.
    $antigua = ($this->crear)(['rol_avaluo' => '200-1']);
    DB::table('propiedades')->where('id_propiedad', $antigua)->update(['id_representante' => null]);

    // De otro corredor: ni la representa ni tiene su mandato.
    $ajena = ($this->crear)(['rol_avaluo' => '300-1']);
    DB::table('propiedades')->where('id_propiedad', $ajena)->update(['id_representante' => $this->propietarioId]);
    DB::table('mandatos_propiedad')->where('id_propiedad', $ajena)->update(['id_corredor_persona_rol' => $this->propietarioId]);

    $this->actingAs($this->user)->get(($this->listado)())
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('corredor/propiedades/index')
            ->where('propiedades.total', 2)
            ->where('propiedades.data.0.id', $antigua)
            ->where('propiedades.data.1.id', $propia)
            ->where('propiedades.data.1.titulo', 'Depto propio en Las Condes')
            ->where('propiedades.data.1.precio', '5250.50')
            ->where('propiedades.data.1.estado_publicacion', 'borrador'));
});

test('the list does not expose confidential data', function () {
    ($this->crear)(['notas_confidenciales_llaves' => 'Llaves con el conserje']);

    $this->actingAs($this->user)->get(($this->listado)())
        ->assertOk()
        ->assertDontSee('Llaves con el conserje')
        ->assertDontSee('comision_pactada_pct')
        ->assertDontSee('11111111');
});

test('filters narrow the list and unknown values are ignored', function () {
    ($this->crear)(['titulo' => 'Casa con jardín en Ñuñoa', 'operacion' => 'arriendo', 'tipo_moneda_precio' => 'CLP', 'precio' => '900000']);
    $publicada = ($this->crear)(['titulo' => 'Oficina en Providencia', 'rol_avaluo' => '400-1']);
    DB::table('publicaciones_propiedad')->where('id_propiedad', $publicada)->update(['estado_publicacion' => 'activa']);

    $total = fn (array $filtros) => $this->actingAs($this->user)->get(($this->listado)($filtros))
        ->assertOk()->inertiaProps('propiedades.total');

    expect($total(['buscar' => 'jardín']))->toBe(1)
        ->and($total(['operacion' => 'venta']))->toBe(1)
        ->and($total(['estado' => 'activa']))->toBe(1)
        ->and($total(['estado' => 'inventado', 'operacion' => "'; DROP TABLE"]))->toBe(2);
});

test('the list is paginated 12 by 12', function () {
    foreach (range(1, 13) as $i) {
        ($this->crear)(['rol_avaluo' => "500-{$i}"]);
    }

    $this->actingAs($this->user)->get(($this->listado)(['page' => 2]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('propiedades.total', 13)
            ->where('propiedades.current_page', 2)
            ->has('propiedades.data', 1));
});
