<?php

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Sección "Operación y precio" de "Crear propiedad" → publicaciones_propiedad (misma transacción).
 * Reglas: Requests/Concerns/ReglasPublicacion ↔ resources/js/lib/propiedades/reglas-publicacion.ts.
 */
test('the offer is saved as a draft for the broker who captures it', function () {
    $this->actingAs($this->user)
        ->post($this->rutaGuardar(), $this->datosPropiedad())
        ->assertSessionHasNoErrors();

    $publicacion = DB::table('publicaciones_propiedad')->first();

    expect($publicacion->id_propiedad)->toBe(DB::table('propiedades')->value('id_propiedad'))
        ->and($publicacion->id_corredor_persona_rol)->toBe($this->corredorId)
        ->and($publicacion->id_publicador_persona_rol)->toBe($this->corredorId)
        ->and($publicacion->operacion)->toBe('venta')
        ->and($publicacion->tipo_moneda_precio)->toBe('UF')
        ->and((float) $publicacion->precio)->toBe(5250.5)
        ->and((float) $publicacion->gastos_comunes_referenciales)->toBe(120000.0)
        ->and((bool) $publicacion->mostrar_direccion_exacta)->toBeFalse()
        ->and($publicacion->estado_publicacion)->toBe('borrador');
});

test('sending to review leaves the offer waiting for approval, and common expenses default to 0', function () {
    Storage::fake('public');

    $this->actingAs($this->user)
        ->post($this->rutaGuardar(), $this->datosPropiedad([
            'enviar_revision' => '1',
            'imagenes' => [UploadedFile::fake()->image('living.jpg')],
            'operacion' => 'arriendo',
            'tipo_moneda_precio' => 'CLP',
            'precio' => '650000',
            'gastos_comunes_referenciales' => '',
        ]))
        ->assertSessionHasNoErrors();

    $publicacion = DB::table('publicaciones_propiedad')->first();

    // Nunca se publica directo: queda en revisión hasta que la apruebe un Administrador.
    expect($publicacion->estado_publicacion)->toBe('en_revision')
        ->and($publicacion->fecha_envio_revision)->not->toBeNull()
        ->and($publicacion->fecha_publicacion)->toBeNull()
        ->and((float) $publicacion->gastos_comunes_referenciales)->toBe(0.0);
});

test('an offer without photos cannot be sent to review', function () {
    $this->actingAs($this->user)
        ->post($this->rutaGuardar(), $this->datosPropiedad(['enviar_revision' => '1']))
        ->assertSessionHasErrors(['imagenes' => 'Para enviar el aviso a revisión sube al menos una foto.']);

    expect(DB::table('propiedades')->count())->toBe(0);
});

test('a quick draft can be saved without title or description', function () {
    $this->actingAs($this->user)
        ->post($this->rutaGuardar(), $this->datosPropiedad(['titulo' => '', 'descripcion' => '', 'enviar_revision' => '0']))
        ->assertSessionHasNoErrors();

    $aviso = DB::table('publicaciones_propiedad')->first();

    expect($aviso->estado_publicacion)->toBe('borrador')
        ->and($aviso->titulo)->toBeNull()
        ->and($aviso->descripcion)->toBeNull();
});

test('title and description are required to send the listing to review', function () {
    $this->actingAs($this->user)
        ->post($this->rutaGuardar(), $this->datosPropiedad(['titulo' => '', 'descripcion' => '', 'enviar_revision' => '1']))
        ->assertSessionHasErrors([
            'titulo' => 'Para enviar el aviso a revisión ingresa el título.',
            'descripcion' => 'Para enviar el aviso a revisión ingresa la descripción.',
        ]);

    expect(DB::table('propiedades')->count())->toBe(0);
});

test('offer fields are validated with spanish messages and nothing is saved', function (array $datos, string $campo, string $mensaje) {
    $this->actingAs($this->user)
        ->post($this->rutaGuardar(), $this->datosPropiedad($datos))
        ->assertSessionHasErrors([$campo => $mensaje]);

    expect(DB::table('propiedades')->count())->toBe(0)
        ->and(DB::table('publicaciones_propiedad')->count())->toBe(0);
})->with([
    'sin operación' => [['operacion' => ''], 'operacion', 'Elige la operación: venta o arriendo.'],
    'operación inventada' => [['operacion' => 'permuta'], 'operacion', 'Elige una operación válida.'],
    'dólares' => [['tipo_moneda_precio' => 'USD'], 'tipo_moneda_precio', 'La moneda debe ser pesos (CLP) o UF.'],
    'sin precio' => [['precio' => ''], 'precio', 'Ingresa el precio.'],
    'precio cero' => [['precio' => '0'], 'precio', 'El precio debe ser mayor que 0.'],
    'pesos con decimales' => [['tipo_moneda_precio' => 'CLP', 'precio' => '650000.5'], 'precio', 'En pesos (CLP) el precio va sin decimales.'],
    'UF con 3 decimales' => [['precio' => '5250.505'], 'precio', 'En UF el precio admite como máximo 2 decimales.'],
    'gastos con decimales' => [['gastos_comunes_referenciales' => '1000.5'], 'gastos_comunes_referenciales', 'Los gastos comunes van en pesos, sin decimales.'],
    'título corto' => [['titulo' => 'Depto'], 'titulo', 'El título debe tener al menos 10 caracteres.'],
    'título con símbolos' => [['titulo' => 'Depto $$$ = oferta!'], 'titulo', "El título solo puede tener letras, números, espacios y . , ; : ' ( ) ° - /"],
    'descripción corta' => [['descripcion' => 'Muy bonito.'], 'descripcion', 'La descripción debe tener al menos 30 caracteres.'],
    'descripción con <script>' => [['descripcion' => str_repeat('Departamento amplio ', 3).'<script>'], 'descripcion', 'La descripción no puede tener < > { } [ ] # & * = | ~ ^ @ _ \\ ni `'],
]);
