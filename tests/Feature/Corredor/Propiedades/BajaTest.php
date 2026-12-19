<?php

use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;

/** "Eliminar inmueble" = dar de baja: PropiedadController@destroy/@reactivar y PropiedadBajaService. */
beforeEach(function () {
    $this->ruta = fn (string $nombre, int $id) => route("corredor.propiedades.{$nombre}", ['current_team' => $this->team->slug, 'propiedad' => $id]);
    $this->listado = fn (array $filtros = []) => route('corredor.propiedades.index', ['current_team' => $this->team->slug, ...$filtros]);

    // Crea una propiedad por el formulario, con su aviso ya publicado (aprobado), y devuelve su id.
    $this->crear = function (array $datos = []): int {
        $this->actingAs($this->user)->post($this->rutaGuardar(), $this->datosPropiedad($datos))->assertSessionHasNoErrors();
        $id = (int) DB::table('propiedades')->max('id_propiedad');
        DB::table('publicaciones_propiedad')->where('id_propiedad', $id)->update(['estado_publicacion' => 'activa']);

        return $id;
    };
});

test('a property is deactivated, not deleted, and moves to the deactivated tab', function () {
    $id = ($this->crear)();

    $this->actingAs($this->user)
        ->delete(($this->ruta)('destroy', $id), ['motivo_baja' => 'El dueño desistió'])
        ->assertSessionHasNoErrors()
        ->assertRedirect();

    $propiedad = DB::table('propiedades')->where('id_propiedad', $id)->first();
    expect($propiedad->activa)->toBeFalsy()
        ->and($propiedad->motivo_baja)->toBe('El dueño desistió')
        ->and($propiedad->fecha_baja)->not->toBeNull()
        // Sus avisos se cancelan; el mandato se conserva.
        ->and(DB::table('publicaciones_propiedad')->where('id_propiedad', $id)->value('estado_publicacion'))->toBe('cancelada')
        ->and(DB::table('mandatos_propiedad')->where('id_propiedad', $id)->value('estado_mandato'))->toBe('activo');

    $this->actingAs($this->user)->get(($this->listado)())
        ->assertInertia(fn (Assert $page) => $page
            ->where('propiedades.total', 0)
            ->where('totales', ['activas' => 0, 'bajas' => 1]));

    $this->actingAs($this->user)->get(($this->listado)(['vista' => 'bajas']))
        ->assertInertia(fn (Assert $page) => $page
            ->where('propiedades.data.0.id', $id)
            ->where('propiedades.data.0.activa', false)
            ->where('propiedades.data.0.motivo_baja', 'El dueño desistió'));
});

test('reactivating brings it back with its listing as a draft', function () {
    $id = ($this->crear)();
    $this->actingAs($this->user)->delete(($this->ruta)('destroy', $id));

    $this->actingAs($this->user)->patch(($this->ruta)('reactivar', $id))->assertRedirect();

    expect(DB::table('propiedades')->where('id_propiedad', $id)->value('activa'))->toBeTruthy()
        ->and(DB::table('propiedades')->where('id_propiedad', $id)->value('motivo_baja'))->toBeNull()
        ->and(DB::table('publicaciones_propiedad')->where('id_propiedad', $id)->value('estado_publicacion'))->toBe('borrador');
});

test('a property with an open negotiation or a current lease cannot be deactivated', function () {
    $conMesa = ($this->crear)();
    DB::table('mesas_negociacion')->insert([
        'tipo_mesa' => 'captacion', 'id_corredor_persona_rol' => $this->corredorId,
        'id_contraparte_persona_rol' => $this->propietarioId, 'id_propiedad' => $conMesa, 'estado_general' => 'abierta',
    ]);

    $conContrato = ($this->crear)(['rol_avaluo' => '700-1']);
    DB::table('contratos_arriendo')->insert([
        'id_propiedad' => $conContrato, 'id_arrendatario' => $this->propietarioId, 'canon_arriendo_monto' => 500000,
        'fecha_inicio' => '2026-01-01', 'fecha_termino' => '2027-01-01', 'estado_contrato' => 'activo',
    ]);

    foreach ([$conMesa, $conContrato] as $id) {
        $this->actingAs($this->user)->delete(($this->ruta)('destroy', $id))->assertRedirect();
    }

    expect(DB::table('propiedades')->where('activa', false)->count())->toBe(0);
});

test('a deactivated property cannot be edited until reactivated', function () {
    $id = ($this->crear)();
    $this->actingAs($this->user)->delete(($this->ruta)('destroy', $id));

    $this->actingAs($this->user)->get(($this->ruta)('edit', $id))
        ->assertRedirect(($this->listado)(['vista' => 'bajas']));
    $this->actingAs($this->user)->put(($this->ruta)('update', $id), $this->datosPropiedad())->assertForbidden();
});

test('the reason follows the same rules as the frontend', function () {
    $id = ($this->crear)();

    $this->actingAs($this->user)
        ->delete(($this->ruta)('destroy', $id), ['motivo_baja' => str_repeat('a', 151)])
        ->assertSessionHasErrors(['motivo_baja' => 'El motivo puede tener como máximo 150 caracteres.']);
    $this->actingAs($this->user)
        ->delete(($this->ruta)('destroy', $id), ['motivo_baja' => '<script>'])
        ->assertSessionHasErrors(['motivo_baja' => "El motivo solo puede tener letras, números, espacios y . , ; : ' ( ) ° - /"]);
});

test('a broker cannot deactivate or reactivate a property that is not theirs', function () {
    $id = ($this->crear)();
    DB::table('propiedades')->where('id_propiedad', $id)->update(['id_representante' => $this->propietarioId]);
    DB::table('mandatos_propiedad')->where('id_propiedad', $id)->update(['id_corredor_persona_rol' => $this->propietarioId]);

    $this->actingAs($this->user)->delete(($this->ruta)('destroy', $id))->assertNotFound();
    $this->actingAs($this->user)->patch(($this->ruta)('reactivar', $id))->assertNotFound();

    expect(DB::table('propiedades')->where('id_propiedad', $id)->value('activa'))->toBeTruthy();
});
