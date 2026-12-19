<?php

namespace App\Http\Controllers\Corredor;

use App\Http\Controllers\Controller;
use App\Http\Requests\BajaPropiedadRequest;
use App\Http\Requests\EnviarRevisionRequest;
use App\Http\Requests\StorePropiedadRequest;
use App\Http\Requests\UpdatePropiedadRequest;
use App\Models\Propiedad;
use App\Services\PerfilService;
use App\Services\PropiedadBajaService;
use App\Services\PropiedadEdicionService;
use App\Services\PropiedadListadoService;
use App\Services\PropiedadService;
use App\Services\RevisionPublicacionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Inertia\Inertia;
use Inertia\Response;
use Throwable;

/**
 * Módulo Propiedades. Recibe la petición, llama a PropiedadService y decide qué responder.
 * Vistas: pages/corredor/propiedades/index.tsx (Ver inmuebles), create.tsx y edit.tsx · Rutas: routes/corredor.php
 * (solo perfiles Corredor y Corredor dependiente).
 */
class PropiedadController extends Controller
{
    public function __construct(
        private readonly PropiedadService $propiedades,
        private readonly PerfilService $perfiles,
        private readonly PropiedadListadoService $listado,
        private readonly PropiedadEdicionService $edicion,
        private readonly PropiedadBajaService $baja,
        private readonly RevisionPublicacionService $revision,
    ) {}

    /**
     * "Ver inmuebles": las propiedades del corredor conectado, paginadas y con filtros.
     */
    public function index(Request $request): Response
    {
        return Inertia::render('corredor/propiedades/index', $this->listado->listar(
            $this->perfiles->activo($request)->id_persona_rol ?? 0,
            $request->only(['buscar', 'tipo', 'operacion', 'estado', 'vista']),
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

    /**
     * "Editar inmueble": el mismo formulario de crear, con los datos de la propiedad.
     * $equipo es el {current_team} de la URL: Laravel pasa los parámetros de la ruta en orden.
     */
    public function edit(Request $request, string $equipo, Propiedad $propiedad): Response|RedirectResponse
    {
        // Si no es suya responde 404, para no revelar que existe.
        abort_unless($this->edicion->esDelCorredor($propiedad, $this->perfiles->activo($request)->id_persona_rol ?? 0), 404);

        if (! $propiedad->activa) {
            Inertia::flash('toast', ['type' => 'error', 'message' => 'Esta propiedad está dada de baja. Reactívala para editarla.']);

            return to_route('corredor.propiedades.index', ['vista' => 'bajas']);
        }

        return Inertia::render('corredor/propiedades/edit', [
            ...$this->propiedades->opcionesFormulario(),
            ...$this->edicion->datosEdicion($propiedad),
            'idPropiedad' => $propiedad->id_propiedad,
        ]);
    }

    /** Que la propiedad sea del corredor lo revisa UpdatePropiedadRequest::authorize, antes de validar. */
    public function update(UpdatePropiedadRequest $request, string $equipo, Propiedad $propiedad): RedirectResponse
    {
        /** @var array<int, UploadedFile> $fotos */
        $fotos = $request->file('imagenes', []);

        try {
            $this->edicion->actualizar($propiedad, $request->validated(), $fotos, $request->input('orden_fotos', []));
        } catch (Throwable $e) {
            report($e);

            Inertia::flash('toast', [
                'type' => 'error',
                'message' => 'No se pudieron guardar los cambios. No se cambió nada; inténtalo de nuevo.',
            ]);

            return back();
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Propiedad actualizada correctamente.']);

        return to_route('corredor.propiedades.index');
    }

    /**
     * "Eliminar inmueble": la da de baja (no la borra). Si tiene un contrato vigente o una mesa
     * abierta, no se puede y se explica por qué.
     */
    public function destroy(BajaPropiedadRequest $request, string $equipo, Propiedad $propiedad): RedirectResponse
    {
        $impedimento = $this->baja->impedimento($propiedad);

        if ($impedimento !== null) {
            Inertia::flash('toast', ['type' => 'error', 'message' => $impedimento]);

            return back();
        }

        $this->baja->darDeBaja($propiedad, $request->validated('motivo_baja'));
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Propiedad dada de baja. Puedes reactivarla desde «Dadas de baja».']);

        return back();
    }

    public function reactivar(BajaPropiedadRequest $request, string $equipo, Propiedad $propiedad): RedirectResponse
    {
        $this->baja->reactivar($propiedad);
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Propiedad reactivada. Su aviso quedó en borrador.']);

        return back();
    }

    /** "Enviar a revisión" desde la tarjeta: el aviso va a la fila del Administrador. */
    public function enviarRevision(EnviarRevisionRequest $request, string $equipo, Propiedad $propiedad): RedirectResponse
    {
        $error = $this->revision->enviar($propiedad);

        Inertia::flash('toast', $error
            ? ['type' => 'error', 'message' => $error]
            : ['type' => 'success', 'message' => 'Aviso enviado a revisión. Saldrá en la vitrina cuando un administrador lo apruebe.']);

        return back();
    }
}
