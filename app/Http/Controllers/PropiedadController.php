<?php

namespace App\Http\Controllers;

use App\Http\Requests\BuscarPropietarioRequest;
use App\Http\Requests\StorePropiedadRequest;
use App\Services\PerfilService;
use App\Services\PropiedadService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\UploadedFile;
use Inertia\Inertia;
use Inertia\Response;
use Throwable;

/**
 * Módulo Propiedades. Recibe la petición, llama a PropiedadService y decide qué responder.
 * Vista: resources/js/pages/propiedades/create.tsx
 * Solo para perfiles de corredor (rutas con middleware 'perfil:corredor').
 */
class PropiedadController extends Controller
{
    public function __construct(
        private readonly PropiedadService $propiedades,
        private readonly PerfilService $perfiles,
    ) {}

    /**
     * Formulario de creación, con todas sus opciones cargadas desde la base.
     */
    public function create(): Response
    {
        return Inertia::render('propiedades/create', $this->propiedades->opcionesFormulario());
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

        return to_route('propiedades.create');
    }

    /**
     * Busca al dueño por RUT exacto. Responde JSON con sus perfiles (puede ser corredor y propietario a la vez).
     */
    public function buscarPropietario(BuscarPropietarioRequest $request): JsonResponse
    {
        return response()->json([
            'perfiles' => $this->propiedades->buscarPropietario($request->string('rut')->toString()),
        ]);
    }
}
