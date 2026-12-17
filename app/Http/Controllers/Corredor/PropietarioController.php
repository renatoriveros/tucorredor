<?php

namespace App\Http\Controllers\Corredor;

use App\Http\Controllers\Controller;
use App\Http\Requests\BuscarPropietarioRequest;
use App\Http\Requests\RegistrarPropietarioRequest;
use App\Services\PersonaService;
use Illuminate\Http\JsonResponse;

/**
 * El corredor busca o registra al dueño mientras capta una propiedad (responde JSON).
 * Rutas: routes/corredor.php · Frontend: components/propiedades/buscador-propietario.tsx
 * La lógica está en PersonaService.
 */
class PropietarioController extends Controller
{
    public function __construct(private readonly PersonaService $personas) {}

    public function buscar(BuscarPropietarioRequest $request): JsonResponse
    {
        return response()->json($this->personas->buscarPropietario(
            $request->string('tipo_documento')->toString(),
            $request->string('documento')->toString(),
        ));
    }

    public function store(RegistrarPropietarioRequest $request): JsonResponse
    {
        return response()->json(['perfil' => $this->personas->registrarPropietario($request->validated())], 201);
    }
}
