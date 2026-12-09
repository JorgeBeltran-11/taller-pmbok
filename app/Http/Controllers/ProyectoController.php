<?php

namespace App\Http\Controllers;

use App\Enums\DominioDesempeno;
use App\Enums\EstadoProyecto;
use App\Enums\Fase;
use App\Enums\Perspectiva;
use App\Exceptions\ProyectoArchivadoException;
use App\Http\Requests\ComentarioFaseRequest;
use App\Http\Requests\EvaluarDominiosRequest;
use App\Http\Requests\FiltrarProyectosRequest;
use App\Http\Requests\GuardarEntregableRequest;
use App\Http\Requests\GuardarProyectoRequest;
use App\Models\User;
use App\Services\CambioService;
use App\Services\CmiService;
use App\Services\EvmService;
use App\Services\ProyectoService;
use App\Services\RiesgoService;
use App\Services\SolicitudFaseService;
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
        private readonly EvmService $evm,
        private readonly SolicitudFaseService $solicitudes,
        private readonly RiesgoService $riesgos,
        private readonly CambioService $cambios,
    ) {}

    private function actor(Request $request): User
    {
        /** @var User $usuario */
        $usuario = $request->user();

        return $usuario;
    }

    public function index(FiltrarProyectosRequest $request): View
    {
        $actor = $this->actor($request);
        $filtros = $request->filtros();

        return view('proyectos.index', [
            'proyectos' => $this->proyectos->visiblesPara($actor, $filtros),
            'filtros' => $filtros,
            'fases' => Fase::cases(),
            'estados' => EstadoProyecto::cases(),
            'gerentes' => $actor->esSuperadmin() ? $this->usuarios->gerentesDisponibles() : collect(),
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
            'evm' => $this->evm->calcular((float) $proyecto->presupuesto, (float) $proyecto->avance_planificado, (float) $proyecto->avance_real, (float) $proyecto->costo_real),
            'solicitudPendiente' => $this->solicitudes->pendienteDe($proyecto),
            'fases' => Fase::cases(),
            'riesgos' => $this->riesgos->listar($proyecto),
            'cambios' => $this->cambios->deProyecto($proyecto),
            'lineaBase' => $proyecto->lineaBase(),
            'tiposCambio' => CambioService::TIPOS,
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
        return $this->cambiarFase($request, $id, null);
    }

    public function retroceder(ComentarioFaseRequest $request, string $id): RedirectResponse
    {
        return $this->cambiarFase($request, $id, $request->comentario());
    }

    /** Con justificación retrocede; sin ella (null) avanza. */
    private function cambiarFase(Request $request, string $id, ?string $justificacion): RedirectResponse
    {
        $actor = $this->actor($request);
        $proyecto = $this->proyectos->encontrarVisible($actor, $id);

        try {
            if ($justificacion === null) {
                $this->proyectos->avanzarFase($actor, $proyecto);
            } else {
                $this->proyectos->retrocederFase($actor, $proyecto, $justificacion);
            }
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('exito', 'La fase del proyecto se actualizó.');
    }

    public function solicitarCambioFase(Request $request, string $id): RedirectResponse
    {
        $actor = $this->actor($request);
        $proyecto = $this->proyectos->encontrarVisible($actor, $id);

        try {
            $this->solicitudes->solicitar($actor, $proyecto);
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('exito', 'Solicitud enviada al Superadmin para su aprobación.');
    }

    public function agregarEntregable(GuardarEntregableRequest $request, string $id): RedirectResponse
    {
        $actor = $this->actor($request);
        $proyecto = $this->proyectos->encontrarVisible($actor, $id);
        $this->proyectos->agregarEntregable($actor, $proyecto, $request->string('fase')->toString(), $request->string('nombre')->toString());

        return back()->with('exito', 'Entregable agregado.');
    }

    public function alternarEntregable(Request $request, string $id, string $entregable): RedirectResponse
    {
        $actor = $this->actor($request);
        $proyecto = $this->proyectos->encontrarVisible($actor, $id);

        try {
            $this->proyectos->alternarEntregable($actor, $proyecto, $entregable);
        } catch (ProyectoArchivadoException $e) {
            return back()->with('error', $e->getMessage());
        } catch (DomainException) {
            abort(404);
        }

        return back()->with('exito', 'Entregable actualizado.');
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
