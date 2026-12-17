<?php

namespace App\Http\Controllers;

use App\Models\TeamInvitation;
use App\Services\PerfilService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Dashboard: uno por rol (pages/corredor/dashboard.tsx, pages/propietario/dashboard.tsx…).
 * La ruta es común (/{equipo}/dashboard) porque la usan el login, el cambio de perfil y los equipos;
 * según la vista del perfil activo se muestra la página de ese rol.
 */
class DashboardController extends Controller
{
    public function __construct(private PerfilService $perfiles) {}

    public function __invoke(Request $request): Response
    {
        $email = strtolower($request->user()->email);

        $pendingInvitations = TeamInvitation::query()
            ->with(['inviter', 'team'])
            ->whereRaw('LOWER(email) = ?', [$email])
            ->whereNull('accepted_at')
            ->where(fn ($query) => $query
                ->whereNull('expires_at')
                ->orWhere('expires_at', '>=', now()))
            ->latest()
            ->get()
            ->map(fn (TeamInvitation $invitation) => [
                'code' => $invitation->code,
                'inviterName' => $invitation->inviter->name,
                'team' => [
                    'name' => $invitation->team->name,
                    'slug' => $invitation->team->slug,
                ],
            ]);

        // La ruta exige perfil (middleware 'perfil'), así que aquí siempre hay uno activo.
        $vista = PerfilService::vista($this->perfiles->activo($request) ?? abort(403));

        return Inertia::render("{$vista}/dashboard", [
            'pendingInvitations' => $pendingInvitations,
        ]);
    }
}
