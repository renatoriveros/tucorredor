<?php

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\PerfilController;
use App\Http\Controllers\PropiedadController;
use App\Http\Controllers\Teams\TeamInvitationController;
use App\Http\Middleware\EnsureTeamMembership;
use Illuminate\Support\Facades\Route;

// La raíz no tiene página propia: invitados van al login y usuarios autenticados a su dashboard.
Route::get('/', fn () => auth()->check()
    ? redirect()->route('dashboard')
    : redirect()->route('login'))->name('home');

// "¿Con qué perfil quieres entrar?" y cambio de perfil desde el menú (ver ROLES_Y_PERFILES.md).
Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('elegir-perfil', [PerfilController::class, 'elegir'])->name('perfiles.elegir');
    Route::post('elegir-perfil', [PerfilController::class, 'activar'])->name('perfiles.activar');
});

// Todo lo de aquí exige un perfil activo; 'perfil:corredor' además limita a Corredor y Corredor dependiente.
Route::prefix('{current_team}')
    ->middleware(['auth', 'verified', EnsureTeamMembership::class, 'perfil'])
    ->group(function () {
        Route::get('dashboard', DashboardController::class)->name('dashboard');

        Route::middleware('perfil:corredor')->group(function () {
            Route::get('propiedades/crear', [PropiedadController::class, 'create'])->name('propiedades.create');
            Route::post('propiedades', [PropiedadController::class, 'store'])->name('propiedades.store');
            // Máximo 30 búsquedas por minuto: evita recorrer la base probando RUT.
            Route::post('propiedades/buscar-propietario', [PropiedadController::class, 'buscarPropietario'])
                ->middleware('throttle:30,1')->name('propiedades.buscar-propietario');
        });
    });

Route::middleware(['auth'])->group(function () {
    Route::post('invitations/{invitation}/accept', [TeamInvitationController::class, 'accept'])->name('invitations.accept');
    Route::delete('invitations/{invitation}', [TeamInvitationController::class, 'decline'])->name('invitations.decline');
});

require __DIR__.'/settings.php';
