<?php

use App\Http\Controllers\Corredor\ConsultaController;
use App\Http\Controllers\Corredor\PropiedadController;
use App\Http\Controllers\Corredor\PropietarioController;
use App\Http\Middleware\EnsureTeamMembership;
use Illuminate\Support\Facades\Route;

/**
 * Rutas del corredor: /{equipo}/corredor/...  ·  nombres "corredor.*"
 * Todo el archivo exige un perfil Corredor o Corredor dependiente ('perfil:corredor').
 * Controladores: app/Http/Controllers/Corredor/  ·  Páginas: resources/js/pages/corredor/
 */
Route::prefix('{current_team}/corredor')
    ->middleware(['auth', 'verified', EnsureTeamMembership::class, 'perfil:corredor'])
    ->name('corredor.')
    ->group(function () {
        // Propiedades
        Route::get('propiedades', [PropiedadController::class, 'index'])->name('propiedades.index');
        Route::get('propiedades/crear', [PropiedadController::class, 'create'])->name('propiedades.create');
        // Cada envío puede subir hasta 10 fotos: se limita por minuto para que nadie llene el disco.
        Route::post('propiedades', [PropiedadController::class, 'store'])
            ->middleware('throttle:20,1')->name('propiedades.store');
        Route::get('propiedades/{propiedad}/editar', [PropiedadController::class, 'edit'])->name('propiedades.edit');
        // PUT con fotos: el formulario lo envía como POST con _method=PUT (multipart no admite PUT).
        Route::put('propiedades/{propiedad}', [PropiedadController::class, 'update'])
            ->middleware('throttle:20,1')->name('propiedades.update');
        // "Eliminar inmueble" la da de baja (no la borra); se puede reactivar.
        Route::delete('propiedades/{propiedad}', [PropiedadController::class, 'destroy'])
            ->middleware('throttle:20,1')->name('propiedades.destroy');
        Route::patch('propiedades/{propiedad}/reactivar', [PropiedadController::class, 'reactivar'])
            ->middleware('throttle:20,1')->name('propiedades.reactivar');
        // Consultas que dejan las visitas en la ficha pública de sus avisos.
        Route::get('consultas', [ConsultaController::class, 'index'])->name('consultas.index');
        Route::patch('consultas/{consulta}', [ConsultaController::class, 'marcar'])
            ->middleware('throttle:60,1')->name('consultas.marcar');

        // El aviso va a la fila del Administrador; sale en la vitrina cuando lo aprueba.
        Route::post('propiedades/{propiedad}/enviar-revision', [PropiedadController::class, 'enviarRevision'])
            ->middleware('throttle:20,1')->name('propiedades.enviar-revision');

        // Dueños: buscar por RUT o pasaporte y registrar. Límites por minuto para que nadie
        // pueda recorrer la base probando documentos.
        Route::post('propietarios/buscar', [PropietarioController::class, 'buscar'])
            ->middleware('throttle:30,1')->name('propietarios.buscar');
        Route::post('propietarios', [PropietarioController::class, 'store'])
            ->middleware('throttle:10,1')->name('propietarios.store');
    });
