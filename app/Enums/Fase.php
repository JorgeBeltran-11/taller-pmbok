<?php

namespace App\Enums;

enum Fase: string
{
    case Inicio = 'inicio';
    case Planificacion = 'planificacion';
    case Ejecucion = 'ejecucion';
    case Monitoreo = 'monitoreo';
    case Cierre = 'cierre';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Inicio => 'Inicio',
            self::Planificacion => 'Planificación',
            self::Ejecucion => 'Ejecución',
            self::Monitoreo => 'Monitoreo y control',
            self::Cierre => 'Cierre',
        };
    }

    public function orden(): int
    {
        return (int) array_search($this, self::cases(), true);
    }

    public function siguiente(): ?self
    {
        return self::cases()[$this->orden() + 1] ?? null;
    }

    public function anterior(): ?self
    {
        $indice = $this->orden() - 1;

        return $indice >= 0 ? self::cases()[$indice] : null;
    }
}
