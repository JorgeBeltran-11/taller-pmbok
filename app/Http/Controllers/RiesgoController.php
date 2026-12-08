<?php

namespace App\Http\Controllers;

use App\Exceptions\ProyectoArchivadoException;
use App\Http\Requests\GuardarRiesgoRequest;
use App\Models\User;
use App\Services\ProyectoService;
use App\Services\RiesgoService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class RiesgoController extends Controller
{
    public function __construct(
        private readonly ProyectoService $proyectos,
        private readonly RiesgoService $riesgos,
    ) {}

    private function actor(Request $request): User
    {
        /** @var User $usuario */
        $usuario = $request->user();

        return $usuario;
    }

    public function guardar(GuardarRiesgoRequest $request, string $id): RedirectResponse
    {
        $actor = $this->actor($request);
        $proyecto = $this->proyectos->encontrarVisible($actor, $id);
        /** @var array{descripcion: string, probabilidad: string, impacto: string, respuesta?: string|null, responsable?: string|null} $datos */
        $datos = $request->validated();
        $this->riesgos->agregar($actor, $proyecto, $datos);

        return back()->with('exito', 'Riesgo registrado.');
    }

    public function alternar(Request $request, string $id, string $riesgo): RedirectResponse
    {
        $actor = $this->actor($request);
        $proyecto = $this->proyectos->encontrarVisible($actor, $id);

        try {
            $this->riesgos->alternarEstado($actor, $proyecto, $riesgo);
        } catch (ProyectoArchivadoException $e) {
            return back()->with('error', $e->getMessage());
        } catch (DomainException) {
            abort(404);
        }

        return back()->with('exito', 'Estado del riesgo actualizado.');
    }

    public function eliminar(Request $request, string $id, string $riesgo): RedirectResponse
    {
        $actor = $this->actor($request);
        $proyecto = $this->proyectos->encontrarVisible($actor, $id);

        try {
            $this->riesgos->eliminar($actor, $proyecto, $riesgo);
        } catch (ProyectoArchivadoException $e) {
            return back()->with('error', $e->getMessage());
        } catch (DomainException) {
            abort(404);
        }

        return back()->with('exito', 'Riesgo eliminado.');
    }
}
