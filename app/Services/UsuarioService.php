<?php

namespace App\Services;

use App\Enums\Rol;
use App\Models\User;
use DomainException;
use Illuminate\Support\Collection;

class UsuarioService
{
    public function __construct(private readonly AuditoriaService $auditoria) {}

    /**
     * @return Collection<int, User>
     */
    public function listar(): Collection
    {
        return User::query()->orderBy('name')->get();
    }

    /**
     * Administradores activos, candidatos a gerente de proyecto.
     *
     * @return Collection<int, User>
     */
    public function gerentesDisponibles(): Collection
    {
        return User::query()
            ->where('rol', Rol::Administrador->value)
            ->where('activo', true)
            ->orderBy('name')
            ->get();
    }

    /**
     * @param  array{name: string, email: string, password: string, rol: string}  $datos
     */
    public function crear(User $actor, array $datos): User
    {
        $usuario = User::create([
            'name' => $datos['name'],
            'email' => mb_strtolower($datos['email']),
            'password' => $datos['password'],
            'rol' => $datos['rol'],
            'activo' => true,
        ]);

        $this->auditoria->registrar($actor, 'crear', 'usuario', $usuario->id, "Se creó el usuario {$usuario->email} con rol {$usuario->rol}");

        return $usuario;
    }

    /**
     * @param  array{name: string, rol: string, password?: string|null}  $datos
     */
    public function actualizar(User $actor, User $usuario, array $datos): User
    {
        if ($actor->id === $usuario->id && $datos['rol'] !== $usuario->rol) {
            throw new DomainException('No puedes cambiar tu propio rol.');
        }

        $usuario->name = $datos['name'];
        $usuario->rol = $datos['rol'];
        if (! empty($datos['password'])) {
            $usuario->password = $datos['password'];
        }
        $usuario->save();

        $this->auditoria->registrar($actor, 'actualizar', 'usuario', $usuario->id, "Se actualizaron los datos del usuario {$usuario->email}");

        return $usuario;
    }

    public function alternarActivo(User $actor, User $usuario): User
    {
        if ($actor->id === $usuario->id) {
            throw new DomainException('No puedes desactivar tu propia cuenta.');
        }

        $usuario->activo = ! $usuario->activo;
        $usuario->save();

        $estado = $usuario->activo ? 'activó' : 'desactivó';
        $this->auditoria->registrar($actor, 'actualizar', 'usuario', $usuario->id, "Se {$estado} al usuario {$usuario->email}");

        return $usuario;
    }
}
