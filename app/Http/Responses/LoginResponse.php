<?php

namespace App\Http\Responses;

use App\Services\PerfilService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Laravel\Fortify\Contracts\LoginResponse as LoginResponseContract;
use Symfony\Component\HttpFoundation\Response;

/**
 * A dónde va el usuario después de iniciar sesión: siempre a "¿Con qué perfil quieres entrar?"
 * (con un solo perfil, esa pantalla lo deja pasar directo al dashboard). Ver PerfilController.
 */
class LoginResponse implements LoginResponseContract
{
    public function toResponse($request): Response
    {
        return $request->wantsJson()
            ? new JsonResponse(['two_factor' => false], 200)
            : $this->elegirPerfil($request);
    }

    private function elegirPerfil(Request $request): RedirectResponse
    {
        // Cada inicio de sesión parte sin perfil: se vuelve a elegir.
        $request->session()->forget(PerfilService::SESION);

        return redirect()->route('perfiles.elegir');
    }
}
