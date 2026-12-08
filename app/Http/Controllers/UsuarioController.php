<?php

namespace App\Http\Controllers;

use App\Enums\Rol;
use App\Http\Requests\GuardarUsuarioRequest;
use App\Models\User;
use App\Services\UsuarioService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class UsuarioController extends Controller
{
    public function __construct(private readonly UsuarioService $usuarios) {}

    public function index(): View
    {
        return view('usuarios.index', ['usuarios' => $this->usuarios->listar(), 'roles' => Rol::cases()]);
    }

    public function guardar(GuardarUsuarioRequest $request): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        /** @var array{name: string, email: string, password: string, rol: string} $datos */
        $datos = $request->validated();
        $this->usuarios->crear($actor, $datos);

        return redirect()->route('usuarios.index')->with('exito', 'Usuario creado correctamente.');
    }

    public function alternar(Request $request, string $id): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        $usuario = User::findOrFail($id);

        try {
            $this->usuarios->alternarActivo($actor, $usuario);
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('exito', 'Estado del usuario actualizado.');
    }
}
