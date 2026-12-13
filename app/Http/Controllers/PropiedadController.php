<?php

namespace App\Http\Controllers;

use App\Actions\Propiedades\CrearPropiedad;
use App\Http\Requests\StorePropiedadRequest;
use App\Queries\Propiedades\OpcionesFormularioPropiedad;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\UploadedFile;
use Inertia\Inertia;
use Inertia\Response;
use Throwable;

class PropiedadController extends Controller
{
    /**
     * Formulario de creación de una propiedad, con todas sus opciones cargadas desde la base.
     */
    public function create(OpcionesFormularioPropiedad $opciones): Response
    {
        return Inertia::render('propiedades/create', $opciones->toArray());
    }

    /**
     * Guarda la propiedad. Los errores de validación los maneja StorePropiedadRequest (se muestran
     * bajo cada campo); cualquier otro error se registra en el log y se avisa sin perder lo escrito.
     */
    public function store(StorePropiedadRequest $request, CrearPropiedad $crearPropiedad): RedirectResponse
    {
        /** @var array<int, UploadedFile> $imagenes */
        $imagenes = $request->file('imagenes', []);

        try {
            $crearPropiedad->handle($request->validated(), $imagenes);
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
