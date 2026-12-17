<?php

namespace App\Http\Middleware;

use App\Services\PerfilService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Exige un perfil activo en la sesión (ver PerfilService). Si no hay uno válido, lleva a
 * "¿Con qué perfil quieres entrar?".
 *
 * Con vistas, además limita la ruta a esos perfiles:
 *   ->middleware('perfil')             cualquier perfil
 *   ->middleware('perfil:corredor')    solo Corredor y Corredor dependiente
 */
class RequierePerfil
{
    public function __construct(private PerfilService $perfiles) {}

    public function handle(Request $request, Closure $next, string ...$vistas): Response
    {
        $perfil = $this->perfiles->activo($request);

        if ($perfil === null) {
            $request->session()->forget(PerfilService::SESION);

            return redirect()->route('perfiles.elegir');
        }

        if ($vistas !== [] && ! in_array(PerfilService::vista($perfil), $vistas, true)) {
            abort(403, 'Tu perfil actual no tiene acceso a esta sección. Cambia de perfil en el menú.');
        }

        return $next($request);
    }
}
