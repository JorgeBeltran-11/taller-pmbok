<?php

namespace App\Http\Controllers;

use App\Enums\Rol;
use App\Http\Requests\ActualizarUsuarioRequest;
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

    public function editar(string $id): View
    {
        return view('usuarios.editar', ['usuario' => User::findOrFail($id), 'roles' => Rol::cases()]);
    }

    public function actualizar(ActualizarUsuarioRequest $request, string $id): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        $usuario = User::findOrFail($id);
        /** @var array{name: string, rol: string, password?: string|null} $datos */
        $datos = $request->validated();

        try {
            $this->usuarios->actualizar($actor, $usuario, $datos);
        } catch (DomainException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->route('usuarios.index')->with('exito', 'Usuario actualizado.');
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
