<?php

namespace App\Enums;

enum Rol: string
{
    case Superadmin = 'superadmin';
    case Administrador = 'administrador';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Superadmin => 'Superadministrador (PMO)',
            self::Administrador => 'Administrador de proyecto',
        };
    }
}
