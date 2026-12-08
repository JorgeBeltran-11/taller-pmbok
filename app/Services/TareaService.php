<?php

namespace App\Services;

use App\Models\Proyecto;
use App\Models\User;
use DomainException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * Tareas del proyecto: alimentan el tablero Kanban (por estado) y el cronograma Gantt (por fechas).
 */
class TareaService
{
    public const ESTADOS = ['pendiente' => 'Por hacer', 'en_curso' => 'En curso', 'hecha' => 'Hecha'];

    public function __construct(private readonly AuditoriaService $auditoria) {}

    /**
     * @param  array{nombre: string, responsable?: string|null, inicio: string, fin: string, hito?: bool|null}  $datos
     */
    public function agregar(User $actor, Proyecto $proyecto, array $datos): void
    {
        $proyecto->exigirEditable();

        $tareas = array_values($proyecto->tareas ?? []);
        $tareas[] = [
            'id' => (string) Str::uuid(),
            'nombre' => $datos['nombre'],
            'responsable' => $datos['responsable'] ?? '',
            'estado' => 'pendiente',
            'hito' => (bool) ($datos['hito'] ?? false),
            'inicio' => $datos['inicio'],
            'fin' => ($datos['hito'] ?? false) ? $datos['inicio'] : $datos['fin'],
        ];

        $proyecto->tareas = $tareas;
        $proyecto->save();

        $this->auditoria->registrar($actor, 'crear', 'tarea', $proyecto->id, "Tarea «{$datos['nombre']}» agregada a {$proyecto->codigo}");
    }

    /**
     * @throws DomainException
     */
    public function mover(User $actor, Proyecto $proyecto, string $tareaId, string $estado): void
    {
        $proyecto->exigirEditable();

        if (! array_key_exists($estado, self::ESTADOS)) {
            throw new DomainException('El estado de la tarea no es válido.');
        }

        $tareas = array_values($proyecto->tareas ?? []);
        $detalle = null;
        foreach ($tareas as $indice => $tarea) {
            if ($tarea['id'] === $tareaId) {
                $tareas[$indice]['estado'] = $estado;
                $detalle = "Tarea «{$tarea['nombre']}» de {$proyecto->codigo}: {$this->etiqueta((string) $tarea['estado'])} → {$this->etiqueta($estado)}";
            }
        }

        if ($detalle === null) {
            throw new DomainException('La tarea no existe en este proyecto.');
        }

        $proyecto->tareas = $tareas;
        $proyecto->save();

        $this->auditoria->registrar($actor, 'actualizar', 'tarea', $proyecto->id, $detalle);
    }

    /**
     * @throws DomainException
     */
    public function eliminar(User $actor, Proyecto $proyecto, string $tareaId): void
    {
        $proyecto->exigirEditable();

        $tareas = array_values($proyecto->tareas ?? []);
        $restantes = array_values(array_filter($tareas, fn (array $t): bool => $t['id'] !== $tareaId));
        if (count($restantes) === count($tareas)) {
            throw new DomainException('La tarea no existe en este proyecto.');
        }

        $proyecto->tareas = $restantes;
        $proyecto->save();

        $this->auditoria->registrar($actor, 'eliminar', 'tarea', $proyecto->id, "Tarea eliminada del proyecto {$proyecto->codigo}");
    }

    public function etiqueta(string $estado): string
    {
        return self::ESTADOS[$estado] ?? $estado;
    }

    /**
     * Tareas agrupadas por columna del tablero Kanban.
     *
     * @return array<string, list<array<string, mixed>>>
     */
    public function tablero(Proyecto $proyecto): array
    {
        $columnas = [];
        foreach (array_keys(self::ESTADOS) as $estado) {
            $columnas[$estado] = [];
        }

        foreach (array_values($proyecto->tareas ?? []) as $tarea) {
            $estado = array_key_exists((string) $tarea['estado'], self::ESTADOS) ? (string) $tarea['estado'] : 'pendiente';
            $columnas[$estado][] = $tarea;
        }

        return $columnas;
    }

    /**
     * Datos del cronograma Gantt: posición y ancho (en %) de cada barra dentro del rango total del proyecto.
     *
     * @return array{inicio: string, fin: string, dias: int, filas: list<array<string, mixed>>}|null
     */
    public function gantt(Proyecto $proyecto): ?array
    {
        $tareas = array_values($proyecto->tareas ?? []);
        if ($tareas === []) {
            return null;
        }

        usort($tareas, fn (array $a, array $b): int => [$a['inicio'], $a['fin']] <=> [$b['inicio'], $b['fin']]);

        $inicios = array_map(fn (array $t): int => Carbon::parse((string) $t['inicio'])->startOfDay()->getTimestamp(), $tareas);
        $fines = array_map(fn (array $t): int => Carbon::parse((string) $t['fin'])->startOfDay()->getTimestamp(), $tareas);
        $minimo = min($inicios);
        $maximo = max($fines);
        $dias = intdiv($maximo - $minimo, 86400) + 1;

        $filas = [];
        foreach ($tareas as $indice => $tarea) {
            $desde = intdiv($inicios[$indice] - $minimo, 86400);
            $duracion = intdiv($fines[$indice] - $inicios[$indice], 86400) + 1;
            $filas[] = $tarea + [
                'izquierda' => round($desde / $dias * 100, 2),
                'ancho' => round(max($duracion / $dias * 100, 1.5), 2),
            ];
        }

        return [
            'inicio' => Carbon::createFromTimestamp($minimo)->format('Y-m-d'),
            'fin' => Carbon::createFromTimestamp($maximo)->format('Y-m-d'),
            'dias' => $dias,
            'filas' => $filas,
        ];
    }
}
