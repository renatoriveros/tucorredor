<?php

use App\Http\Controllers\Admin\RevisionController;
use App\Http\Middleware\EnsureTeamMembership;
use Illuminate\Support\Facades\Route;

/**
 * Rutas del Administrador (equipo TuCorredor): /{equipo}/admin/...  ·  nombres "admin.*"
 * Todo el archivo exige el perfil Administrador ('perfil:admin').
 * Controladores: app/Http/Controllers/Admin/  ·  Páginas: resources/js/pages/admin/
 */
Route::prefix('{current_team}/admin')
    ->middleware(['auth', 'verified', EnsureTeamMembership::class, 'perfil:admin'])
    ->name('admin.')
    ->group(function () {
        // Revisión de avisos antes de la vitrina
        Route::get('revisiones', [RevisionController::class, 'index'])->name('revisiones.index');
        Route::get('revisiones/{publicacion}', [RevisionController::class, 'show'])->name('revisiones.show');
        Route::post('revisiones/{publicacion}/aprobar', [RevisionController::class, 'aprobar'])
            ->middleware('throttle:60,1')->name('revisiones.aprobar');
        Route::post('revisiones/{publicacion}/rechazar', [RevisionController::class, 'rechazar'])
            ->middleware('throttle:60,1')->name('revisiones.rechazar');
    });
