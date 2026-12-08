<?php

namespace App\Http\Controllers;

use App\Models\Proyecto;
use App\Models\User;
use App\Services\CmiService;
use App\Services\ProyectoService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CmiController extends Controller
{
    public function __construct(
        private readonly ProyectoService $proyectos,
        private readonly CmiService $cmi,
    ) {}

    public function __invoke(Request $request): View
    {
        /** @var User $usuario */
        $usuario = $request->user();
        $visibles = $this->proyectos->visiblesPara($usuario);

        return view('cmi.index', [
            'resumen' => $this->cmi->resumen($visibles),
            'detalle' => $visibles->map(fn (Proyecto $p): array => [
                'proyecto' => $p,
                'indicadores' => $this->cmi->indicadoresDe($p),
            ]),
        ]);
    }
}
