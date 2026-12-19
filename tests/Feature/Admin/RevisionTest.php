<?php

use App\Models\EntidadRol;
use App\Models\User;
use App\Services\PerfilService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

/**
 * Revisión de avisos: el corredor envía (RevisionPublicacionService::enviar, PropiedadEdicionService)
 * y el Administrador aprueba o rechaza (Admin/RevisionController).
 */
beforeEach(function () {
    Storage::fake('public');

    $this->admin = User::factory()->create();
    $this->idAdmin = $this->conPerfil($this->admin, EntidadRol::ADMINISTRADOR);

    // Cada petición entra con el perfil que corresponde (la sesión guarda uno solo).
    $this->comoCorredor = fn () => $this->actingAs($this->user)->withSession([PerfilService::SESION => $this->corredorId]);
    $this->comoAdmin = fn () => $this->actingAs($this->admin)->withSession([PerfilService::SESION => $this->idAdmin]);

    $this->admin_ = fn (string $ruta, ?int $id = null) => route("admin.revisiones.{$ruta}", array_filter([
        'current_team' => $this->admin->currentTeam->slug, 'publicacion' => $id,
    ]));
    $this->rutaEditar = fn (int $id) => route('corredor.propiedades.update', ['current_team' => $this->team->slug, 'propiedad' => $id]);

    // Crea una propiedad con una foto y el aviso en revisión; devuelve el id del aviso.
    $this->enviada = function (array $datos = []): int {
        ($this->comoCorredor)()->post($this->rutaGuardar(), $this->datosPropiedad([
            'enviar_revision' => '1', 'imagenes' => [UploadedFile::fake()->image('a.jpg')], ...$datos,
        ]))->assertSessionHasNoErrors();

        return (int) DB::table('publicaciones_propiedad')->max('id_publicacion');
    };
    $this->aviso = fn (int $id) => DB::table('publicaciones_propiedad')->where('id_publicacion', $id)->first();
});

test('the administrator sees the pending listings, oldest first', function () {
    $primero = ($this->enviada)(['titulo' => 'Primer aviso por revisar']);
    ($this->enviada)(['rol_avaluo' => '200-1']);
    ($this->comoCorredor)()->post($this->rutaGuardar(), $this->datosPropiedad(['rol_avaluo' => '300-1']));

    ($this->comoAdmin)()->get(($this->admin_)('index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/revisiones/index')
            ->where('avisos.total', 2)
            ->where('avisos.data.0.id', $primero)
            ->where('avisos.data.0.titulo', 'Primer aviso por revisar'));

    ($this->comoAdmin)()->get(($this->admin_)('show', $primero))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->where('aviso.id', $primero)->has('aviso.fotos', 1));
});

test('approving publishes the listing with its public url and records who approved it', function () {
    $id = ($this->enviada)();

    ($this->comoAdmin)()->post(($this->admin_)('aprobar', $id))
        ->assertRedirect(($this->admin_)('index'));

    $aviso = ($this->aviso)($id);
    expect($aviso->estado_publicacion)->toBe('activa')
        ->and($aviso->fecha_publicacion)->not->toBeNull()
        ->and($aviso->slug)->toEndWith("-{$id}")
        ->and(DB::table('revisiones_publicacion')->where('id_publicacion', $id)->first())
        ->resultado->toBe('aprobada')
        ->id_revisor_persona_rol->toBe($this->idAdmin);
});

test('rejecting needs a reason, which the broker then sees', function () {
    $id = ($this->enviada)();

    ($this->comoAdmin)()->post(($this->admin_)('rechazar', $id), ['motivo' => 'corta'])
        ->assertSessionHasErrors(['motivo' => 'El motivo debe tener al menos 10 caracteres.']);

    ($this->comoAdmin)()->post(($this->admin_)('rechazar', $id), ['motivo' => 'Las fotos están borrosas, sube otras.'])
        ->assertRedirect(($this->admin_)('index'));

    expect(($this->aviso)($id)->estado_publicacion)->toBe('rechazada');

    ($this->comoCorredor)()->get(route('corredor.propiedades.index', ['current_team' => $this->team->slug]))
        ->assertInertia(fn (Assert $page) => $page
            ->where('propiedades.data.0.estado_publicacion', 'rechazada')
            ->where('propiedades.data.0.motivo_rechazo', 'Las fotos están borrosas, sube otras.'));
});

test('a rejected listing can be sent again from the list', function () {
    $id = ($this->enviada)();
    ($this->comoAdmin)()->post(($this->admin_)('rechazar', $id), ['motivo' => 'Falta una foto del baño.']);
    $propiedad = ($this->aviso)($id)->id_propiedad;

    ($this->comoCorredor)()->post(route('corredor.propiedades.enviar-revision', ['current_team' => $this->team->slug, 'propiedad' => $propiedad]))
        ->assertRedirect();

    expect(($this->aviso)($id)->estado_publicacion)->toBe('en_revision');
});

test('a draft without title cannot be sent from the list', function () {
    ($this->comoCorredor)()->post($this->rutaGuardar(), $this->datosPropiedad([
        'titulo' => '', 'descripcion' => '', 'imagenes' => [UploadedFile::fake()->image('a.jpg')],
    ]))->assertSessionHasNoErrors();
    $aviso = DB::table('publicaciones_propiedad')->first();

    ($this->comoCorredor)()->post(route('corredor.propiedades.enviar-revision', ['current_team' => $this->team->slug, 'propiedad' => $aviso->id_propiedad]));

    expect(($this->aviso)($aviso->id_publicacion)->estado_publicacion)->toBe('borrador');
});

test('a listing that is not under review cannot be approved', function () {
    ($this->comoCorredor)()->post($this->rutaGuardar(), $this->datosPropiedad());
    $borrador = (int) DB::table('publicaciones_propiedad')->max('id_publicacion');

    ($this->comoAdmin)()->post(($this->admin_)('aprobar', $borrador))->assertRedirect();

    expect(($this->aviso)($borrador)->estado_publicacion)->toBe('borrador')
        ->and(DB::table('revisiones_publicacion')->count())->toBe(0);
});

test('only administrators can review', function () {
    $id = ($this->enviada)();

    ($this->comoCorredor)()->get(route('admin.revisiones.index', ['current_team' => $this->team->slug]))->assertForbidden();
    ($this->comoCorredor)()->post(route('admin.revisiones.aprobar', ['current_team' => $this->team->slug, 'publicacion' => $id]))->assertForbidden();

    expect(($this->aviso)($id)->estado_publicacion)->toBe('en_revision');
});

test('a published listing goes back to review if its text or photos change, but not its price', function () {
    $id = ($this->enviada)();
    ($this->comoAdmin)()->post(($this->admin_)('aprobar', $id));
    $aviso = ($this->aviso)($id);
    $foto = DB::table('propiedad_multimedia')->where('id_propiedad', $aviso->id_propiedad)->value('id_propiedad_multimedia');
    $guardar = fn (array $cambios) => ($this->comoCorredor)()
        ->put(($this->rutaEditar)($aviso->id_propiedad), $this->datosPropiedad(['enviar_revision' => '1', 'orden_fotos' => ["g:{$foto}"], ...$cambios]))
        ->assertSessionHasNoErrors();

    $guardar(['precio' => '6100']);
    expect(($this->aviso)($id)->estado_publicacion)->toBe('activa')
        ->and((float) ($this->aviso)($id)->precio)->toBe(6100.0);

    $guardar(['titulo' => 'Oficina renovada en Apoquindo']);
    expect(($this->aviso)($id)->estado_publicacion)->toBe('en_revision');
});

test('a published listing cannot be left without photos', function () {
    $id = ($this->enviada)();
    ($this->comoAdmin)()->post(($this->admin_)('aprobar', $id));

    ($this->comoCorredor)()
        ->put(($this->rutaEditar)(($this->aviso)($id)->id_propiedad), $this->datosPropiedad(['enviar_revision' => '0', 'orden_fotos' => []]))
        ->assertSessionHasErrors(['imagenes' => 'Para enviar el aviso a revisión sube al menos una foto.']);
});
