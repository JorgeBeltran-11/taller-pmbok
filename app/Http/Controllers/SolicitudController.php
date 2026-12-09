<?php

namespace App\Http\Controllers;

use App\Http\Requests\ComentarioFaseRequest;
use App\Models\SolicitudFase;
use App\Models\User;
use App\Services\SolicitudFaseService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class SolicitudController extends Controller
{
    public function __construct(private readonly SolicitudFaseService $solicitudes) {}

    public function index(): View
    {
        return view('solicitudes.index', [
            'pendientes' => $this->solicitudes->pendientes(),
            'resueltas' => $this->solicitudes->resueltas(),
        ]);
    }

    public function aprobar(ComentarioFaseRequest $request, string $id): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();

        try {
            $this->solicitudes->aprobar($actor, SolicitudFase::findOrFail($id), $request->comentario());
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('exito', 'Solicitud aprobada: el proyecto avanzó de fase.');
    }

    public function rechazar(ComentarioFaseRequest $request, string $id): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();

        try {
            $this->solicitudes->rechazar($actor, SolicitudFase::findOrFail($id), $request->comentario());
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('exito', 'Solicitud rechazada.');
    }
}
