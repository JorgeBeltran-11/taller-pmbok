<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\CmiService;
use App\Services\ProyectoService;
use App\Services\SolicitudFaseService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PanelController extends Controller
{
    public function __construct(
        private readonly ProyectoService $proyectos,
        private readonly CmiService $cmi,
        private readonly SolicitudFaseService $solicitudes,
    ) {}

    public function __invoke(Request $request): View
    {
        /** @var User $usuario */
        $usuario = $request->user();
        $visibles = $this->proyectos->visiblesPara($usuario);

        return view('panel', [
            'resumen' => $this->proyectos->resumen($visibles),
            'cmi' => $this->cmi->resumen($visibles),
            'recientes' => $visibles->take(5),
            'solicitudesPendientes' => $usuario->esSuperadmin() ? $this->solicitudes->pendientes()->count() : null,
        ]);
    }
}
