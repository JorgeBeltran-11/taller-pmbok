<?php

namespace App\Http\Controllers;

use App\Enums\DominioDesempeno;
use App\Enums\EstadoProyecto;
use App\Enums\Perspectiva;
use App\Http\Requests\EvaluarDominiosRequest;
use App\Http\Requests\GuardarProyectoRequest;
use App\Models\User;
use App\Services\CmiService;
use App\Services\ProyectoService;
use App\Services\UsuarioService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProyectoController extends Controller
{
    public function __construct(
        private readonly ProyectoService $proyectos,
        private readonly UsuarioService $usuarios,
        private readonly CmiService $cmi,
    ) {}

    private function actor(Request $request): User
    {
        /** @var User $usuario */
        $usuario = $request->user();

        return $usuario;
    }

    public function index(Request $request): View
    {
        return view('proyectos.index', [
            'proyectos' => $this->proyectos->visiblesPara($this->actor($request)),
        ]);
    }

    public function crear(): View
    {
        return view('proyectos.formulario', [
            'proyecto' => null,
            'gerentes' => $this->usuarios->gerentesDisponibles(),
            'estados' => EstadoProyecto::cases(),
        ]);
    }

    public function guardar(GuardarProyectoRequest $request): RedirectResponse
    {
        /** @var array{codigo: string, nombre: string, gerente_id: string, presupuesto: string} $datos */
        $datos = $request->validated();
        $proyecto = $this->proyectos->crear($this->actor($request), $datos);

        return redirect()->route('proyectos.mostrar', $proyecto->id)->with('exito', 'Proyecto creado correctamente.');
    }

    public function mostrar(Request $request, string $id): View
    {
        $proyecto = $this->proyectos->encontrarVisible($this->actor($request), $id);

        return view('proyectos.mostrar', [
            'proyecto' => $proyecto,
            'gerente' => $proyecto->gerente(),
            'dominios' => DominioDesempeno::cases(),
            'perspectivas' => Perspectiva::cases(),
            'indicadores' => $this->cmi->indicadoresDe($proyecto),
        ]);
    }

    public function editar(Request $request, string $id): View
    {
        $proyecto = $this->proyectos->encontrarVisible($this->actor($request), $id);

        return view('proyectos.formulario', [
            'proyecto' => $proyecto,
            'gerentes' => $this->usuarios->gerentesDisponibles(),
            'estados' => EstadoProyecto::cases(),
        ]);
    }

    public function actualizar(GuardarProyectoRequest $request, string $id): RedirectResponse
    {
        $actor = $this->actor($request);
        $proyecto = $this->proyectos->encontrarVisible($actor, $id);
        $this->proyectos->actualizar($actor, $proyecto, $request->validated());

        return redirect()->route('proyectos.mostrar', $proyecto->id)->with('exito', 'Proyecto actualizado.');
    }

    public function eliminar(Request $request, string $id): RedirectResponse
    {
        $actor = $this->actor($request);
        $proyecto = $this->proyectos->encontrarVisible($actor, $id);
        $this->proyectos->eliminar($actor, $proyecto);

        return redirect()->route('proyectos.index')->with('exito', 'Proyecto eliminado.');
    }

    public function avanzar(Request $request, string $id): RedirectResponse
    {
        return $this->cambiarFase($request, $id, true);
    }

    public function retroceder(Request $request, string $id): RedirectResponse
    {
        return $this->cambiarFase($request, $id, false);
    }

    private function cambiarFase(Request $request, string $id, bool $avanzar): RedirectResponse
    {
        $actor = $this->actor($request);
        $proyecto = $this->proyectos->encontrarVisible($actor, $id);

        try {
            if ($avanzar) {
                $this->proyectos->avanzarFase($actor, $proyecto);
            } else {
                $this->proyectos->retrocederFase($actor, $proyecto);
            }
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('exito', 'La fase del proyecto se actualizó.');
    }

    public function evaluarDominios(EvaluarDominiosRequest $request, string $id): RedirectResponse
    {
        $actor = $this->actor($request);
        $proyecto = $this->proyectos->encontrarVisible($actor, $id);
        /** @var array<string, array{nivel?: int|string|null, nota?: string|null}> $dominios */
        $dominios = $request->validated('dominios');
        $this->proyectos->evaluarDominios($actor, $proyecto, $dominios);

        return back()->with('exito', 'Evaluación de dominios guardada.');
    }
}
