<?php

namespace App\Http\Controllers;

use App\Services\MetricasService;
use Illuminate\Http\Response;

class MetricasController extends Controller
{
    public function __invoke(MetricasService $metricas): Response
    {
        return response($metricas->generar(), 200, ['Content-Type' => 'text/plain; version=0.0.4; charset=utf-8']);
    }
}
