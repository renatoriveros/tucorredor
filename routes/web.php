<?php

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\PerfilController;
use App\Http\Controllers\Teams\TeamInvitationController;
use App\Http\Controllers\VitrinaController;
use App\Http\Middleware\EnsureTeamMembership;
use Illuminate\Support\Facades\Route;

// La raíz es la vitrina pública: los avisos aprobados, sin iniciar sesión (VitrinaController).
Route::get('/', VitrinaController::class)->middleware('throttle:120,1')->name('home');

// "¿Con qué perfil quieres entrar?" y cambio de perfil desde el menú (ver docs/ROLES_Y_PERFILES.md).
Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('elegir-perfil', [PerfilController::class, 'elegir'])->name('perfiles.elegir');
    Route::post('elegir-perfil', [PerfilController::class, 'activar'])->name('perfiles.activar');
});

// Dashboard común: muestra la página del rol del perfil activo (DashboardController).
Route::prefix('{current_team}')
    ->middleware(['auth', 'verified', EnsureTeamMembership::class, 'perfil'])
    ->group(function () {
        Route::get('dashboard', DashboardController::class)->name('dashboard');
    });

// Módulos de cada rol: un archivo de rutas por rol (ver docs/ESTRUCTURA.md).
require __DIR__.'/corredor.php';
require __DIR__.'/admin.php';

Route::middleware(['auth'])->group(function () {
    Route::post('invitations/{invitation}/accept', [TeamInvitationController::class, 'accept'])->name('invitations.accept');
    Route::delete('invitations/{invitation}', [TeamInvitationController::class, 'decline'])->name('invitations.decline');
});

require __DIR__.'/settings.php';
