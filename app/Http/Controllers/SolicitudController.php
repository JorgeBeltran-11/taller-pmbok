<?php

namespace App\Http\Controllers;

use App\Models\SolicitudFase;
use App\Models\User;
use App\Services\SolicitudFaseService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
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

    public function aprobar(Request $request, string $id): RedirectResponse
    {
        $datos = $request->validate(['comentario' => ['nullable', 'string', 'max:300']]);
        /** @var User $actor */
        $actor = $request->user();

        try {
            $this->solicitudes->aprobar($actor, SolicitudFase::findOrFail($id), (string) ($datos['comentario'] ?? ''));
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('exito', 'Solicitud aprobada: el proyecto avanzó de fase.');
    }

    public function rechazar(Request $request, string $id): RedirectResponse
    {
        $datos = $request->validate(['comentario' => ['nullable', 'string', 'max:300']]);
        /** @var User $actor */
        $actor = $request->user();

        try {
            $this->solicitudes->rechazar($actor, SolicitudFase::findOrFail($id), (string) ($datos['comentario'] ?? ''));
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('exito', 'Solicitud rechazada.');
    }
}
