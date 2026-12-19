<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\RechazarPublicacionRequest;
use App\Models\PublicacionPropiedad;
use App\Services\PerfilService;
use App\Services\RevisionPublicacionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * "Revisión de avisos" del Administrador: la fila de avisos por revisar, el detalle de cada uno y
 * aprobar o rechazar. Lógica: RevisionPublicacionService.
 * Vistas: pages/admin/revisiones/index.tsx y show.tsx · Rutas: routes/admin.php (perfil:admin).
 */
class RevisionController extends Controller
{
    public function __construct(
        private readonly RevisionPublicacionService $revisiones,
        private readonly PerfilService $perfiles,
    ) {}

    public function index(): Response
    {
        return Inertia::render('admin/revisiones/index', [
            'avisos' => $this->revisiones->pendientes(),
        ]);
    }

    /** $equipo es el {current_team} de la URL: Laravel pasa los parámetros de la ruta en orden. */
    public function show(string $equipo, PublicacionPropiedad $publicacion): Response
    {
        return Inertia::render('admin/revisiones/show', [
            'aviso' => $this->revisiones->detalle($publicacion),
        ]);
    }

    public function aprobar(Request $request, string $equipo, PublicacionPropiedad $publicacion): RedirectResponse
    {
        $error = $this->revisiones->aprobar($publicacion, $this->idRevisor($request));

        return $this->responder($error, 'Aviso aprobado: ya se ve en la vitrina.');
    }

    public function rechazar(RechazarPublicacionRequest $request, string $equipo, PublicacionPropiedad $publicacion): RedirectResponse
    {
        $error = $this->revisiones->rechazar($publicacion, $this->idRevisor($request), $request->validated('motivo'));

        return $this->responder($error, 'Aviso rechazado: el corredor verá el motivo.');
    }

    /** Tras decidir vuelve a la fila de avisos; si no se pudo, se queda y explica por qué. */
    private function responder(?string $error, string $exito): RedirectResponse
    {
        Inertia::flash('toast', ['type' => $error ? 'error' : 'success', 'message' => $error ?? $exito]);

        return $error ? back() : to_route('admin.revisiones.index');
    }

    private function idRevisor(Request $request): int
    {
        return $this->perfiles->activo($request)->id_persona_rol ?? abort(403);
    }
}
