<?php

namespace App\Http\Controllers;

use App\Exceptions\ProyectoArchivadoException;
use App\Http\Requests\GuardarCambioRequest;
use App\Models\SolicitudCambio;
use App\Models\User;
use App\Services\CambioService;
use App\Services\ProyectoService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class CambioController extends Controller
{
    public function __construct(
        private readonly ProyectoService $proyectos,
        private readonly CambioService $cambios,
    ) {}

    private function actor(Request $request): User
    {
        /** @var User $usuario */
        $usuario = $request->user();

        return $usuario;
    }

    public function solicitar(GuardarCambioRequest $request, string $id): RedirectResponse
    {
        $actor = $this->actor($request);
        $proyecto = $this->proyectos->encontrarVisible($actor, $id);

        try {
            $this->cambios->solicitar($actor, $proyecto, $request->string('tipo')->toString(), $request->string('valor')->toString(), $request->string('justificacion')->toString());
        } catch (ProyectoArchivadoException|DomainException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return back()->with('exito', 'Solicitud de cambio enviada al Superadmin.');
    }

    public function aprobar(Request $request, string $id): RedirectResponse
    {
        $datos = $request->validate(['comentario' => ['nullable', 'string', 'max:300']]);

        try {
            $this->cambios->aprobar($this->actor($request), SolicitudCambio::findOrFail($id), (string) ($datos['comentario'] ?? ''));
        } catch (ProyectoArchivadoException|DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('exito', 'Cambio aprobado: la línea base se actualizó.');
    }

    public function rechazar(Request $request, string $id): RedirectResponse
    {
        $datos = $request->validate(['comentario' => ['nullable', 'string', 'max:300']]);

        try {
            $this->cambios->rechazar($this->actor($request), SolicitudCambio::findOrFail($id), (string) ($datos['comentario'] ?? ''));
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('exito', 'Solicitud de cambio rechazada.');
    }
}
