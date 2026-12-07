<?php

namespace App\Http\Controllers;

use App\Services\HealthService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class EstadoController extends Controller
{
    public function __invoke(Request $request, HealthService $salud): Response|JsonResponse
    {
        $estado = $salud->estado();
        $codigo = $estado['estado'] === 'operativo' ? 200 : 503;

        if ($request->expectsJson()) {
            return response()->json($estado, $codigo);
        }

        return response()->view('estado', ['estado' => $estado], $codigo);
    }
}
