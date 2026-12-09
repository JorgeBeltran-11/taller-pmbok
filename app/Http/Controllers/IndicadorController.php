<?php

namespace App\Http\Controllers;

use App\Exceptions\ProyectoArchivadoException;
use App\Http\Requests\GuardarIndicadorRequest;
use App\Models\User;
use App\Services\CmiService;
use App\Services\ProyectoService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class IndicadorController extends Controller
{
    public function __construct(
        private readonly ProyectoService $proyectos,
        private readonly CmiService $cmi,
    ) {}

    private function actor(Request $request): User
    {
        /** @var User $usuario */
        $usuario = $request->user();

        return $usuario;
    }

    public function guardar(GuardarIndicadorRequest $request, string $id): RedirectResponse
    {
        $actor = $this->actor($request);
        $proyecto = $this->proyectos->encontrarVisible($actor, $id);
        /** @var array{perspectiva: string, nombre: string, meta: string, actual: string, unidad?: string|null} $datos */
        $datos = $request->validated();
        $this->cmi->agregar($actor, $proyecto, $datos);

        return back()->with('exito', 'Indicador agregado al cuadro de mando.');
    }

    public function actualizar(Request $request, string $id, string $indicador): RedirectResponse
    {
        $datos = $request->validate(
            ['actual' => ['required', 'numeric', 'min:0']],
            ['actual.required' => 'Escribe el valor actual.', 'actual.numeric' => 'El valor actual debe ser un número.', 'actual.min' => 'El valor actual no puede ser negativo.'],
        );

        $actor = $this->actor($request);
        $proyecto = $this->proyectos->encontrarVisible($actor, $id);

        try {
            $this->cmi->actualizarValor($actor, $proyecto, $indicador, (float) $datos['actual']);
        } catch (ProyectoArchivadoException $e) {
            return back()->with('error', $e->getMessage());
        } catch (DomainException) {
            abort(404);
        }

        return back()->with('exito', 'Valor del indicador actualizado.');
    }

    public function eliminar(Request $request, string $id, string $indicador): RedirectResponse
    {
        $actor = $this->actor($request);
        $proyecto = $this->proyectos->encontrarVisible($actor, $id);

        try {
            $this->cmi->eliminar($actor, $proyecto, $indicador);
        } catch (ProyectoArchivadoException $e) {
            return back()->with('error', $e->getMessage());
        } catch (DomainException) {
            abort(404);
        }

        return back()->with('exito', 'Indicador eliminado.');
    }
}
