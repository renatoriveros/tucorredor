<?php

use App\Services\PropiedadService;
use Illuminate\Database\QueryException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Manejo de errores al guardar una propiedad: si algo falla, no queda nada guardado a medias,
 * se borran las fotos subidas y el usuario recibe un aviso en español.
 */
test('a database failure rolls back the address and the property', function () {
    Storage::fake('public');

    // La característica 9999 no existe: el insert de propiedad_caracteristicas falla por la llave foránea,
    // después de que la dirección y la propiedad ya se insertaron dentro de la transacción.
    $datos = $this->datosPropiedad(['caracteristicas' => [9999 => '1']]);

    expect(fn () => app(PropiedadService::class)->crear($datos, [UploadedFile::fake()->image('foto.jpg')], $this->corredorId))
        ->toThrow(QueryException::class);

    expect(DB::table('direcciones')->count())->toBe(0)
        ->and(DB::table('propiedades')->count())->toBe(0)
        ->and(Storage::disk('public')->allFiles())->toBe([]);
});

test('an image that cannot be stored rolls everything back', function () {
    Storage::fake('public');

    $buena = UploadedFile::fake()->image('buena.jpg');
    $mala = Mockery::mock(UploadedFile::class);
    $mala->shouldReceive('store')->andReturn(false);
    $mala->shouldReceive('getClientOriginalName')->andReturn('mala.jpg');

    expect(fn () => app(PropiedadService::class)->crear($this->datosPropiedad(), [$buena, $mala], $this->corredorId))
        ->toThrow(RuntimeException::class, 'No se pudo guardar la imagen mala.jpg.');

    expect(DB::table('propiedades')->count())->toBe(0)
        ->and(DB::table('propiedad_multimedia')->count())->toBe(0)
        ->and(Storage::disk('public')->allFiles())->toBe([]);
});

test('an unexpected error shows a friendly message and saves nothing', function () {
    $servicio = $this->mock(PropiedadService::class);
    // La validación pregunta si el rol está repetido antes de llegar a crear().
    $servicio->shouldReceive('rolRegistrado')->andReturn(false);
    $servicio->shouldReceive('crear')->andThrow(new RuntimeException('La base de datos no responde'));

    $this->actingAs($this->user)
        ->from($this->rutaCrear())
        ->post($this->rutaGuardar(), $this->datosPropiedad())
        ->assertRedirect($this->rutaCrear())
        ->assertSessionHasNoErrors();

    expect(session('inertia.flash_data.toast'))->toBe([
        'type' => 'error',
        'message' => 'No se pudo guardar la propiedad. No se guardó nada; inténtalo de nuevo.',
    ]);
    expect(DB::table('propiedades')->count())->toBe(0);
});

test('guardar propiedades tiene un límite de 20 envíos por minuto', function () {
    $ruta = app('router')->getRoutes()->getByName('corredor.propiedades.store');

    expect($ruta->gatherMiddleware())->toContain('throttle:20,1');
});
