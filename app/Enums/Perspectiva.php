<?php

namespace App\Enums;

enum Perspectiva: string
{
    case Financiera = 'financiera';
    case Clientes = 'clientes';
    case Procesos = 'procesos';
    case Aprendizaje = 'aprendizaje';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Financiera => 'Financiera',
            self::Clientes => 'Clientes y usuarios',
            self::Procesos => 'Procesos internos',
            self::Aprendizaje => 'Aprendizaje y crecimiento',
        };
    }

    public function pregunta(): string
    {
        return match ($this) {
            self::Financiera => '¿Cumplimos el presupuesto y generamos valor?',
            self::Clientes => '¿Los interesados quedan satisfechos con lo entregado?',
            self::Procesos => '¿Trabajamos con calidad y a tiempo?',
            self::Aprendizaje => '¿El equipo mejora y aprende en cada proyecto?',
        };
    }
}
