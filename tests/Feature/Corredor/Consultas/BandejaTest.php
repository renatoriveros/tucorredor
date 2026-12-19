<?php

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;

/**
 * Bandeja "Consultas" del corredor (Corredor/ConsultaController): solo las de sus avisos.
 */
beforeEach(function () {
    $this->actingAs($this->user)->post($this->rutaGuardar(), $this->datosPropiedad())->assertSessionHasNoErrors();
    $this->idAviso = (int) DB::table('publicaciones_propiedad')->max('id_publicacion');

    $this->nueva = fn (string $nombre) => DB::table('consultas_aviso')->insertGetId([
        'id_publicacion' => $this->idAviso, 'nombre' => $nombre, 'correo' => 'visita@correo.cl',
        'mensaje' => 'Me interesa la propiedad.', 'leida' => false,
    ]);
    $this->bandeja = fn (array $query = []) => route('corredor.consultas.index', ['current_team' => $this->team->slug, ...$query]);
    $this->marcar = fn (int $id) => route('corredor.consultas.marcar', ['current_team' => $this->team->slug, 'consulta' => $id]);
});

test('the broker sees the questions of their listings and can mark them as read', function () {
    $id = ($this->nueva)('Ana');
    ($this->nueva)('Pedro');

    $this->actingAs($this->user)->get(($this->bandeja)())
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('corredor/consultas/index')
            ->where('consultas.total', 2)
            ->where('sinLeer', 2));

    $this->actingAs($this->user)->patch(($this->marcar)($id), ['leida' => true])->assertRedirect();

    $this->actingAs($this->user)->get(($this->bandeja)(['filtro' => 'sin_leer']))
        ->assertInertia(fn (Assert $page) => $page
            ->where('consultas.total', 1)
            ->where('consultas.data.0.nombre', 'Pedro')
            ->where('sinLeer', 1));
});

test('another broker does not see nor mark questions that are not theirs', function () {
    $id = ($this->nueva)('Ana');
    $otro = User::factory()->create();
    $this->conPerfil($otro);

    $this->actingAs($otro)->get(route('corredor.consultas.index', ['current_team' => $otro->currentTeam->slug]))
        ->assertInertia(fn (Assert $page) => $page->where('consultas.total', 0));

    $this->actingAs($otro)
        ->patch(route('corredor.consultas.marcar', ['current_team' => $otro->currentTeam->slug, 'consulta' => $id]), ['leida' => true])
        ->assertNotFound();

    expect(DB::table('consultas_aviso')->where('id_consulta_aviso', $id)->value('leida'))->toBe(0);
});
