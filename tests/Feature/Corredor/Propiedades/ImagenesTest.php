<?php

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

test('images are stored and the first one is the cover', function () {
    Storage::fake('public');

    $this->actingAs($this->user)
        ->post($this->rutaGuardar(), $this->datosPropiedad([
            'imagenes' => [
                UploadedFile::fake()->image('living.jpg', 800, 600),
                UploadedFile::fake()->image('cocina.png', 800, 600),
            ],
        ]))
        ->assertSessionHasNoErrors();

    $propiedadId = DB::table('propiedades')->latest('id_propiedad')->value('id_propiedad');
    $media = DB::table('propiedad_multimedia')->where('id_propiedad', $propiedadId)->orderBy('orden')->get();

    expect($media)->toHaveCount(2)
        ->and($media[0]->es_portada)->toBe(1)
        ->and($media[1]->es_portada)->toBe(0)
        ->and($media[0]->orden)->toBe(1)
        ->and($media[1]->orden)->toBe(2)
        ->and($media[0]->tipo_media)->toBe('imagen')
        ->and($media[0]->url)->toStartWith("/storage/propiedades/{$propiedadId}/");

    Storage::disk('public')->assertExists(str_replace('/storage/', '', $media[0]->url));
});

test('images are validated by type, size and count', function () {
    Storage::fake('public');
    $ruta = $this->rutaGuardar();

    $this->actingAs($this->user)
        ->post($ruta, $this->datosPropiedad(['imagenes' => [
            UploadedFile::fake()->image('ok.jpg'),
            UploadedFile::fake()->create('documento.pdf', 100, 'application/pdf'),
        ]]))
        ->assertSessionHasErrors(['imagenes.1' => 'La imagen 2 debe ser JPG, PNG o WebP.']);

    $this->actingAs($this->user)
        ->post($ruta, $this->datosPropiedad(['imagenes' => [
            UploadedFile::fake()->image('enorme.jpg')->size(6 * 1024),
        ]]))
        ->assertSessionHasErrors('imagenes.0');

    $this->actingAs($this->user)
        ->post($ruta, $this->datosPropiedad(['imagenes' => array_map(
            fn ($i) => UploadedFile::fake()->image("foto{$i}.jpg"),
            range(1, 11),
        )]))
        ->assertSessionHasErrors(['imagenes' => 'Puedes subir como máximo 10 imágenes.']);

    expect(DB::table('propiedades')->count())->toBe(0)
        ->and(Storage::disk('public')->allFiles())->toBe([]);
});
