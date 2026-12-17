<?php

use App\Http\Controllers\Corredor\PropiedadController;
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
        Route::get('propiedades/crear', [PropiedadController::class, 'create'])->name('propiedades.create');
        Route::post('propiedades', [PropiedadController::class, 'store'])->name('propiedades.store');
        // Máximo 30 búsquedas por minuto: evita recorrer la base probando RUT.
        Route::post('propiedades/buscar-propietario', [PropiedadController::class, 'buscarPropietario'])
            ->middleware('throttle:30,1')->name('propiedades.buscar-propietario');
    });
