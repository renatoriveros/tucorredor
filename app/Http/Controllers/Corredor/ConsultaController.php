<?php

namespace App\Http\Controllers\Corredor;

use App\Http\Controllers\Controller;
use App\Http\Requests\MarcarConsultaRequest;
use App\Models\ConsultaAviso;
use App\Services\ConsultaAvisoService;
use App\Services\PerfilService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * "Consultas" del corredor: lo que preguntaron las visitas desde la ficha pública de sus avisos.
 * Lógica: ConsultaAvisoService · Página: pages/corredor/consultas/index.tsx · Rutas: routes/corredor.php.
 */
class ConsultaController extends Controller
{
    public function __construct(
        private readonly ConsultaAvisoService $consultas,
        private readonly PerfilService $perfiles,
    ) {}

    public function index(Request $request): Response
    {
        return Inertia::render('corredor/consultas/index', $this->consultas->bandeja(
            $this->perfiles->activo($request)->id_persona_rol ?? 0,
            (string) $request->query('filtro', ''),
        ));
    }

    /** $equipo es el {current_team} de la URL: Laravel pasa los parámetros de la ruta en orden. */
    public function marcar(MarcarConsultaRequest $request, string $equipo, ConsultaAviso $consulta): RedirectResponse
    {
        $this->consultas->marcarLeida($consulta, $request->boolean('leida'));

        return back();
    }
}
