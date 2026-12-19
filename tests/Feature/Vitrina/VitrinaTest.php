<?php

use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;

/**
 * Vitrina pública "/" (VitrinaController, VitrinaService): solo avisos aprobados de propiedades
 * vigentes, con filtro simple y sin datos privados.
 */
beforeEach(function () {
    // Crea una propiedad por el formulario y deja su aviso en el estado pedido; devuelve el id del aviso.
    $this->aviso = function (string $estado = 'activa', array $datos = []): int {
        $this->actingAs($this->user)->post($this->rutaGuardar(), $this->datosPropiedad($datos))->assertSessionHasNoErrors();
        $id = (int) DB::table('publicaciones_propiedad')->max('id_publicacion');
        DB::table('publicaciones_propiedad')->where('id_publicacion', $id)->update(['estado_publicacion' => $estado, 'slug' => "aviso-{$id}"]);

        return $id;
    };
});

test('guests see only approved listings of active properties', function () {
    ($this->aviso)('activa', ['titulo' => 'Oficina publicada en Apoquindo']);
    ($this->aviso)('en_revision', ['rol_avaluo' => '200-1']);
    ($this->aviso)('borrador', ['rol_avaluo' => '300-1']);
    $deBaja = ($this->aviso)('activa', ['rol_avaluo' => '400-1']);
    DB::table('propiedades')->where('id_propiedad', DB::table('publicaciones_propiedad')->where('id_publicacion', $deBaja)->value('id_propiedad'))->update(['activa' => false]);

    auth()->logout();

    $this->get(route('home'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('vitrina/index')
            ->where('avisos.total', 1)
            ->where('avisos.data.0.titulo', 'Oficina publicada en Apoquindo'));
});

test('the street is shown only if the broker allowed it, and private data never is', function () {
    ($this->aviso)('activa', ['mostrar_direccion_exacta' => '0', 'calle' => 'Pasaje Reservado']);
    auth()->logout();

    $this->get(route('home'))
        ->assertInertia(fn (Assert $page) => $page->where('avisos.data.0.calle', null))
        ->assertDontSee('Pasaje Reservado')
        ->assertDontSee('comision_pactada_pct')
        ->assertDontSee('id_corredor_persona_rol');
});

test('filters narrow the results and unknown values are ignored', function () {
    ($this->aviso)('activa', ['operacion' => 'arriendo', 'tipo_moneda_precio' => 'CLP', 'precio' => '900000']);
    ($this->aviso)('activa', ['rol_avaluo' => '200-1']);
    auth()->logout();

    $total = fn (array $filtros) => $this->get(route('home', $filtros))->assertOk()->inertiaProps('avisos.total');

    expect($total(['operacion' => 'arriendo']))->toBe(1)
        ->and($total(['operacion' => 'venta']))->toBe(1)
        ->and($total(['comuna' => '999999']))->toBe(0)
        ->and($total(['operacion' => "'; DROP TABLE", 'tipo' => 'abc', 'comuna' => ['x']]))->toBe(2);
});
