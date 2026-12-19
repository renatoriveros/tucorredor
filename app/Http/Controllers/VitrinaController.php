<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreConsultaAvisoRequest;
use App\Models\PublicacionPropiedad;
use App\Services\ConsultaAvisoService;
use App\Services\VitrinaService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as HttpResponse;

/**
 * Vitrina pública, sin iniciar sesión: la portada "/" con el filtro, la ficha de cada aviso
 * (/propiedades/{slug}) y "Contactar al corredor".
 * Lógica: VitrinaService y ConsultaAvisoService · Páginas: pages/vitrina/index.tsx y show.tsx.
 */
class VitrinaController extends Controller
{
    public function __construct(
        private readonly VitrinaService $vitrina,
        private readonly ConsultaAvisoService $consultas,
    ) {}

    public function index(Request $request): Response
    {
        return Inertia::render('vitrina/index', $this->vitrina->buscar($request->query()));
    }

    /** Un aviso que ya no está publicado responde 404 con un mensaje amable (no sus datos). */
    public function show(Request $request, PublicacionPropiedad $publicacion): HttpResponse
    {
        $disponible = $this->vitrina->avisoPublico($publicacion);

        return Inertia::render('vitrina/show', [
            'aviso' => $disponible ? $this->vitrina->ficha($publicacion) : null,
        ])->toResponse($request)->setStatusCode($disponible ? 200 : 404);
    }

    public function consultar(StoreConsultaAvisoRequest $request, PublicacionPropiedad $publicacion): RedirectResponse
    {
        abort_unless($this->vitrina->avisoPublico($publicacion), 404);

        $this->consultas->registrar($publicacion, $request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Consulta enviada. El corredor te responderá a tu correo.']);

        return back();
    }
}
