<?php

namespace App\Enums;

enum EstadoProyecto: string
{
    case Activo = 'activo';
    case Pausado = 'pausado';
    case Cerrado = 'cerrado';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Activo => 'Activo',
            self::Pausado => 'Pausado',
            self::Cerrado => 'Cerrado',
        };
    }
}
