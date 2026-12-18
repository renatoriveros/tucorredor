<?php

namespace App\Http\Controllers\Corredor;

use App\Http\Controllers\Controller;
use App\Http\Requests\StorePropiedadRequest;
use App\Services\PerfilService;
use App\Services\PropiedadListadoService;
use App\Services\PropiedadService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Inertia\Inertia;
use Inertia\Response;
use Throwable;

/**
 * Módulo Propiedades. Recibe la petición, llama a PropiedadService y decide qué responder.
 * Vistas: pages/corredor/propiedades/index.tsx (Ver inmuebles) y create.tsx · Rutas: routes/corredor.php
 * (solo perfiles Corredor y Corredor dependiente).
 */
class PropiedadController extends Controller
{
    public function __construct(
        private readonly PropiedadService $propiedades,
        private readonly PerfilService $perfiles,
        private readonly PropiedadListadoService $listado,
    ) {}

    /**
     * "Ver inmuebles": las propiedades del corredor conectado, paginadas y con filtros.
     */
    public function index(Request $request): Response
    {
        return Inertia::render('corredor/propiedades/index', $this->listado->listar(
            $this->perfiles->activo($request)->id_persona_rol ?? 0,
            $request->only(['buscar', 'tipo', 'operacion', 'estado']),
        ));
    }

    /**
     * Formulario de creación, con todas sus opciones cargadas desde la base.
     */
    public function create(): Response
    {
        return Inertia::render('corredor/propiedades/create', $this->propiedades->opcionesFormulario());
    }

    /**
     * Guarda la propiedad. Los errores de validación los maneja StorePropiedadRequest (se muestran
     * bajo cada campo); cualquier otro error se registra en el log y se avisa sin perder lo escrito.
     */
    public function store(StorePropiedadRequest $request): RedirectResponse
    {
        /** @var array<int, UploadedFile> $fotos */
        $fotos = $request->file('imagenes', []);

        try {
            // El corredor que la está captando queda como representante.
            $representante = $this->perfiles->activo($request)->id_persona_rol
                ?? throw new \RuntimeException('Sin perfil activo al crear una propiedad.');

            $this->propiedades->crear($request->validated(), $fotos, $representante);
        } catch (Throwable $e) {
            report($e);

            Inertia::flash('toast', [
                'type' => 'error',
                'message' => 'No se pudo guardar la propiedad. No se guardó nada; inténtalo de nuevo.',
            ]);

            return back();
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Propiedad creada correctamente.']);

        // Recién creada aparece primera en "Ver inmuebles".
        return to_route('corredor.propiedades.index');
    }
}
