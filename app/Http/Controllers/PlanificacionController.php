<?php

namespace App\Http\Controllers;

use App\Exceptions\ProyectoArchivadoException;
use App\Http\Requests\GuardarRaciRequest;
use App\Http\Requests\GuardarTareaRequest;
use App\Models\User;
use App\Services\ProyectoService;
use App\Services\RaciService;
use App\Services\TareaService;
use Closure;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Planificación y ejecución del proyecto: tablero Kanban, cronograma Gantt y matriz RACI.
 */
class PlanificacionController extends Controller
{
    public function __construct(
        private readonly ProyectoService $proyectos,
        private readonly TareaService $tareas,
        private readonly RaciService $raci,
    ) {}

    private function actor(Request $request): User
    {
        /** @var User $usuario */
        $usuario = $request->user();

        return $usuario;
    }

    public function mostrar(Request $request, string $id): View
    {
        $proyecto = $this->proyectos->encontrarVisible($this->actor($request), $id);

        return view('proyectos.planificacion', [
            'proyecto' => $proyecto,
            'tablero' => $this->tareas->tablero($proyecto),
            'estados' => TareaService::ESTADOS,
            'gantt' => $this->tareas->gantt($proyecto),
            'roles' => RaciService::ROLES,
            'letras' => RaciService::LETRAS,
            'filasRaci' => array_values($proyecto->raci ?? []),
        ]);
    }

    public function agregarTarea(GuardarTareaRequest $request, string $id): RedirectResponse
    {
        $actor = $this->actor($request);
        $proyecto = $this->proyectos->encontrarVisible($actor, $id);
        /** @var array{nombre: string, responsable?: string|null, inicio: string, fin: string, hito?: bool|null} $datos */
        $datos = $request->validated();

        return $this->ejecutar(fn () => $this->tareas->agregar($actor, $proyecto, $datos), 'Tarea agregada.');
    }

    public function moverTarea(Request $request, string $id, string $tarea): RedirectResponse
    {
        $datos = $request->validate(['estado' => ['required', 'string']]);
        $actor = $this->actor($request);
        $proyecto = $this->proyectos->encontrarVisible($actor, $id);

        return $this->ejecutar(fn () => $this->tareas->mover($actor, $proyecto, $tarea, $datos['estado']), 'Tarea actualizada.');
    }

    public function eliminarTarea(Request $request, string $id, string $tarea): RedirectResponse
    {
        $actor = $this->actor($request);
        $proyecto = $this->proyectos->encontrarVisible($actor, $id);

        return $this->ejecutar(fn () => $this->tareas->eliminar($actor, $proyecto, $tarea), 'Tarea eliminada.');
    }

    public function agregarRaci(GuardarRaciRequest $request, string $id): RedirectResponse
    {
        $actor = $this->actor($request);
        $proyecto = $this->proyectos->encontrarVisible($actor, $id);
        /** @var array<string, string|null> $asignaciones */
        $asignaciones = $request->validated('asignaciones');

        return $this->ejecutar(fn () => $this->raci->agregar($actor, $proyecto, $request->string('actividad')->toString(), $asignaciones), 'Actividad agregada a la matriz RACI.');
    }

    public function eliminarRaci(Request $request, string $id, string $fila): RedirectResponse
    {
        $actor = $this->actor($request);
        $proyecto = $this->proyectos->encontrarVisible($actor, $id);

        return $this->ejecutar(fn () => $this->raci->eliminar($actor, $proyecto, $fila), 'Actividad eliminada de la matriz RACI.');
    }

    private function ejecutar(Closure $accion, string $exito): RedirectResponse
    {
        try {
            $accion();
        } catch (ProyectoArchivadoException|DomainException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return back()->with('exito', $exito);
    }
}
