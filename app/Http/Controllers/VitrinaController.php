<?php

namespace App\Http\Controllers;

use App\Services\VitrinaService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Portada pública "/": la vitrina de avisos aprobados con su filtro. No pide iniciar sesión.
 * Lógica: VitrinaService · Página: pages/vitrina/index.tsx.
 */
class VitrinaController extends Controller
{
    public function __invoke(Request $request, VitrinaService $vitrina): Response
    {
        return Inertia::render('vitrina/index', $vitrina->buscar($request->query()));
    }
}
