<?php

namespace App\Enums;

enum DominioDesempeno: string
{
    case Interesados = 'interesados';
    case Equipo = 'equipo';
    case EnfoqueDesarrollo = 'enfoque_desarrollo';
    case Planificacion = 'planificacion';
    case TrabajoProyecto = 'trabajo_proyecto';
    case Entrega = 'entrega';
    case Medicion = 'medicion';
    case Incertidumbre = 'incertidumbre';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Interesados => 'Interesados',
            self::Equipo => 'Equipo',
            self::EnfoqueDesarrollo => 'Enfoque de desarrollo y ciclo de vida',
            self::Planificacion => 'Planificación',
            self::TrabajoProyecto => 'Trabajo del proyecto',
            self::Entrega => 'Entrega',
            self::Medicion => 'Medición',
            self::Incertidumbre => 'Incertidumbre',
        };
    }
}
