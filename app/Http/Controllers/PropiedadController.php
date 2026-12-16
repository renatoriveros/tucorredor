<?php

namespace App\Http\Controllers;

use App\Http\Requests\StorePropiedadRequest;
use App\Services\PropiedadService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\UploadedFile;
use Inertia\Inertia;
use Inertia\Response;
use Throwable;

/**
 * Módulo Propiedades. Recibe la petición, llama a PropiedadService y decide qué responder.
 * Vista: resources/js/pages/propiedades/create.tsx
 */
class PropiedadController extends Controller
{
    public function __construct(private readonly PropiedadService $propiedades) {}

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
            $this->propiedades->crear($request->validated(), $fotos);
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
}
