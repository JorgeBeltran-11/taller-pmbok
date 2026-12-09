<?php

namespace App\Policies;

use App\Models\Proyecto;
use App\Models\User;

/**
 * Aislamiento entre proyectos: el Superadmin ve todos; el Administrador solo los que gestiona.
 */
class ProyectoPolicy
{
    public function ver(User $usuario, Proyecto $proyecto): bool
    {
        return $usuario->activo && ($usuario->esSuperadmin() || $proyecto->gerente_id === $usuario->id);
    }

    /** Gestionar (editar su contenido) exige poder verlo y que no esté archivado. */
    public function gestionar(User $usuario, Proyecto $proyecto): bool
    {
        return $this->ver($usuario, $proyecto) && ! $proyecto->estaArchivado();
    }

    /** Aprobar cambios de fase y de línea base es una función de la PMO. */
    public function aprobar(User $usuario, Proyecto $proyecto): bool
    {
        return $usuario->activo && $usuario->esSuperadmin();
    }
}
