<?php

namespace App\Models;

use App\Enums\Rol;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use MongoDB\Laravel\Auth\User as Authenticatable;

/**
 * @property string $id
 * @property string $name
 * @property string $email
 * @property string $rol
 * @property bool $activo
 */
#[Fillable(['name', 'email', 'password', 'rol', 'activo'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory;

    protected $connection = 'mongodb';

    protected $collection = 'users';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'activo' => 'boolean',
        ];
    }

    public function esSuperadmin(): bool
    {
        return $this->rol === Rol::Superadmin->value;
    }

    public function esAdministrador(): bool
    {
        return $this->rol === Rol::Administrador->value;
    }

    public function etiquetaRol(): string
    {
        return Rol::tryFrom((string) $this->rol)?->etiqueta() ?? 'Sin rol';
    }
}
