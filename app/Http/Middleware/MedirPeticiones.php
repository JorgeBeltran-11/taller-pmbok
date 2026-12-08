<?php

namespace App\Http\Middleware;

use App\Services\MetricasService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class MedirPeticiones
{
    public function __construct(private readonly MetricasService $metricas) {}

    public function handle(Request $request, Closure $next): Response
    {
        $request->attributes->set('inicio_medicion', microtime(true));

        return $next($request);
    }

    public function terminate(Request $request, Response $response): void
    {
        if ($request->is('metrics')) {
            return;
        }

        $inicio = (float) $request->attributes->get('inicio_medicion', microtime(true));
        $this->metricas->registrarPeticion($response->getStatusCode(), (microtime(true) - $inicio) * 1000);
    }
}
