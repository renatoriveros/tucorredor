<?php

namespace App\Http\Responses;

use App\Http\Responses\Concerns\RedirectsToCurrentTeam;
use Illuminate\Http\JsonResponse;
use Laravel\Fortify\Contracts\LoginResponse as LoginResponseContract;
use Laravel\Fortify\Fortify;
use Symfony\Component\HttpFoundation\Response;

/**
 * A dónde va el usuario después de iniciar sesión: siempre al dashboard de su equipo actual,
 * aunque antes haya intentado abrir otra página.
 */
class LoginResponse implements LoginResponseContract
{
    use RedirectsToCurrentTeam;

    public function toResponse($request): Response
    {
        return $request->wantsJson()
            ? new JsonResponse(['two_factor' => false], 200)
            : redirect($this->redirectPathForCurrentTeam($request, Fortify::redirects('login'))); // siempre al dashboard
    }
}
