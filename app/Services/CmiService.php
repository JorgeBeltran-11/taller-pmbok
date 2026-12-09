<?php

namespace App\Services;

use App\Enums\Perspectiva;
use App\Models\Proyecto;
use App\Models\User;
use DomainException;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

class CmiService
{
    public function __construct(private readonly AuditoriaService $auditoria) {}

    /** Porcentaje de cumplimiento de un indicador, entre 0 y 100. */
    public function cumplimiento(float $meta, float $actual): float
    {
        if ($meta <= 0 || $actual <= 0) {
            return 0.0;
        }

        return round(min(100.0, $actual / $meta * 100), 1);
    }

    /** Semáforo según el cumplimiento: verde, ambar o rojo. */
    public function semaforo(float $cumplimiento): string
    {
        return match (true) {
            $cumplimiento >= 90 => 'verde',
            $cumplimiento >= 60 => 'ambar',
            default => 'rojo',
        };
    }

    /**
     * Indicadores del proyecto con su cumplimiento calculado.
     *
     * @return array<int, array<string, mixed>>
     */
    public function indicadoresDe(Proyecto $proyecto): array
    {
        return array_map(function (array $indicador): array {
            $cumplimiento = $this->cumplimiento((float) $indicador['meta'], (float) $indicador['actual']);

            return $indicador + [
                'cumplimiento' => $cumplimiento,
                'semaforo' => $this->semaforo($cumplimiento),
            ];
        }, array_values($proyecto->indicadores ?? []));
    }

    /**
     * Resumen del CMI por perspectiva para un conjunto de proyectos.
     *
     * @param  Collection<int, Proyecto>  $proyectos
     * @return array<string, array{perspectiva: Perspectiva, total: int, promedio: float, semaforo: string}>
     */
    public function resumen(Collection $proyectos): array
    {
        $resultado = [];

        foreach (Perspectiva::cases() as $perspectiva) {
            $valores = [];
            foreach ($proyectos as $proyecto) {
                foreach ($this->indicadoresDe($proyecto) as $indicador) {
                    if ($indicador['perspectiva'] === $perspectiva->value) {
                        $valores[] = $indicador['cumplimiento'];
                    }
                }
            }

            $promedio = $valores === [] ? 0.0 : round(array_sum($valores) / count($valores), 1);
            $resultado[$perspectiva->value] = [
                'perspectiva' => $perspectiva,
                'total' => count($valores),
                'promedio' => $promedio,
                'semaforo' => $this->semaforo($promedio),
            ];
        }

        return $resultado;
    }

    /**
     * @param  array{perspectiva: string, nombre: string, meta: float|int|string, actual: float|int|string, unidad?: string|null}  $datos
     */
    public function agregar(User $actor, Proyecto $proyecto, array $datos): void
    {
        $proyecto->exigirEditable();
        $indicadores = array_values($proyecto->indicadores ?? []);
        $indicadores[] = [
            'id' => (string) Str::uuid(),
            'perspectiva' => $datos['perspectiva'],
            'nombre' => $datos['nombre'],
            'meta' => (float) $datos['meta'],
            'actual' => (float) $datos['actual'],
            'unidad' => $datos['unidad'] ?? '',
        ];

        $proyecto->indicadores = $indicadores;
        $proyecto->save();

        $this->auditoria->registrar($actor, 'crear', 'indicador', $proyecto->id, "Indicador «{$datos['nombre']}» agregado al proyecto {$proyecto->codigo}");
    }

    public function actualizarValor(User $actor, Proyecto $proyecto, string $indicadorId, float $actual): void
    {
        $proyecto->exigirEditable();
        $indicadores = array_values($proyecto->indicadores ?? []);
        $encontrado = false;
        $nombre = '';

        foreach ($indicadores as $indice => $indicador) {
            if ($indicador['id'] === $indicadorId) {
                $indicadores[$indice]['actual'] = $actual;
                $encontrado = true;
                $nombre = $indicador['nombre'];
            }
        }

        if (! $encontrado) {
            throw new DomainException('El indicador no existe en este proyecto.');
        }

        $proyecto->indicadores = $indicadores;
        $proyecto->save();

        $this->auditoria->registrar($actor, 'actualizar', 'indicador', $proyecto->id, "Valor del indicador «{$nombre}» actualizado a {$actual} en {$proyecto->codigo}");
    }

    public function eliminar(User $actor, Proyecto $proyecto, string $indicadorId): void
    {
        $proyecto->exigirEditable();
        $indicadores = array_values($proyecto->indicadores ?? []);
        $restantes = array_values(array_filter($indicadores, fn (array $i): bool => $i['id'] !== $indicadorId));

        if (count($restantes) === count($indicadores)) {
            throw new DomainException('El indicador no existe en este proyecto.');
        }

        $proyecto->indicadores = $restantes;
        $proyecto->save();

        $this->auditoria->registrar($actor, 'eliminar', 'indicador', $proyecto->id, "Indicador eliminado del proyecto {$proyecto->codigo}");
    }
}
