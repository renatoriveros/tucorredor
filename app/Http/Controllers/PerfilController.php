<?php

namespace App\Http\Controllers;

use App\Http\Requests\ActivarPerfilRequest;
use App\Services\PerfilService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * "¿Con qué perfil quieres entrar?" (después del login) y el cambio de perfil desde el menú.
 * Páginas: resources/js/pages/perfiles/elegir.tsx y components/perfiles/selector-perfil.tsx.
 * La lógica está en PerfilService.
 */
class PerfilController extends Controller
{
    public function __construct(private PerfilService $perfiles) {}

    /** Con un solo perfil activo entra directo; con varios (o ninguno) muestra la pantalla. */
    public function elegir(Request $request): Response|RedirectResponse
    {
        $perfiles = $this->perfiles->perfilesDe($request->user());

        if ($perfiles->count() === 1 && $this->perfiles->activar($request, $perfiles->first()->id_persona_rol)) {
            return redirect()->route('dashboard');
        }

        return Inertia::render('perfiles/elegir', [
            'perfiles' => $perfiles->map(fn ($perfil) => PerfilService::datos($perfil))->values(),
        ]);
    }

    public function activar(ActivarPerfilRequest $request): RedirectResponse
    {
        if (! $this->perfiles->activar($request, $request->integer('id_persona_rol'))) {
            return back()->withErrors(['id_persona_rol' => 'Ese perfil no está disponible para tu cuenta.']);
        }

        // Cada perfil tiene su propio panel: al cambiar, se parte desde el dashboard.
        return redirect()->route('dashboard');
    }
}
