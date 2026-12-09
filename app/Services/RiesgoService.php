<?php

namespace App\Services;

use App\Models\Proyecto;
use App\Models\User;
use DomainException;
use Illuminate\Support\Str;

/**
 * Registro de riesgos del proyecto (probabilidad × impacto).
 */
class RiesgoService
{
    public function __construct(private readonly AuditoriaService $auditoria) {}

    public function puntaje(int $probabilidad, int $impacto): int
    {
        return $probabilidad * $impacto;
    }

    /** Nivel según el puntaje: alto desde 15, medio desde 8, bajo en otro caso. */
    public function nivel(int $puntaje): string
    {
        return match (true) {
            $puntaje >= 15 => 'alto',
            $puntaje >= 8 => 'medio',
            default => 'bajo',
        };
    }

    /**
     * Riesgos del proyecto con puntaje y nivel calculados, de mayor a menor puntaje.
     *
     * @return array<int, array<string, mixed>>
     */
    public function listar(Proyecto $proyecto): array
    {
        $riesgos = array_map(function (array $riesgo): array {
            $puntaje = $this->puntaje((int) $riesgo['probabilidad'], (int) $riesgo['impacto']);

            return $riesgo + ['puntaje' => $puntaje, 'nivel' => $this->nivel($puntaje)];
        }, array_values($proyecto->riesgos ?? []));

        usort($riesgos, fn (array $a, array $b): int => $b['puntaje'] <=> $a['puntaje']);

        return $riesgos;
    }

    /** Cantidad de riesgos de nivel alto que siguen abiertos. */
    public function abiertosAltos(Proyecto $proyecto): int
    {
        return count(array_filter(
            $this->listar($proyecto),
            fn (array $r): bool => $r['nivel'] === 'alto' && $r['estado'] === 'abierto',
        ));
    }

    /**
     * @param  array{descripcion: string, probabilidad: int|string, impacto: int|string, respuesta?: string|null, responsable?: string|null}  $datos
     */
    public function agregar(User $actor, Proyecto $proyecto, array $datos): void
    {
        $proyecto->exigirEditable();

        $riesgos = array_values($proyecto->riesgos ?? []);
        $riesgos[] = [
            'id' => (string) Str::uuid(),
            'descripcion' => $datos['descripcion'],
            'probabilidad' => (int) $datos['probabilidad'],
            'impacto' => (int) $datos['impacto'],
            'respuesta' => $datos['respuesta'] ?? '',
            'responsable' => $datos['responsable'] ?? '',
            'estado' => 'abierto',
        ];

        $proyecto->riesgos = $riesgos;
        $proyecto->save();

        $this->auditoria->registrar($actor, 'crear', 'riesgo', $proyecto->id, "Riesgo «{$datos['descripcion']}» registrado en {$proyecto->codigo}");
    }

    public function alternarEstado(User $actor, Proyecto $proyecto, string $riesgoId): void
    {
        $proyecto->exigirEditable();

        $riesgos = array_values($proyecto->riesgos ?? []);
        $detalle = null;

        foreach ($riesgos as $indice => $riesgo) {
            if ($riesgo['id'] === $riesgoId) {
                $riesgos[$indice]['estado'] = $riesgo['estado'] === 'abierto' ? 'cerrado' : 'abierto';
                $detalle = "Riesgo «{$riesgo['descripcion']}» de {$proyecto->codigo} pasó a {$riesgos[$indice]['estado']}";
            }
        }

        if ($detalle === null) {
            throw new DomainException('El riesgo no existe en este proyecto.');
        }

        $proyecto->riesgos = $riesgos;
        $proyecto->save();

        $this->auditoria->registrar($actor, 'actualizar', 'riesgo', $proyecto->id, $detalle);
    }

    public function eliminar(User $actor, Proyecto $proyecto, string $riesgoId): void
    {
        $proyecto->exigirEditable();

        $riesgos = array_values($proyecto->riesgos ?? []);
        $restantes = array_values(array_filter($riesgos, fn (array $r): bool => $r['id'] !== $riesgoId));

        if (count($restantes) === count($riesgos)) {
            throw new DomainException('El riesgo no existe en este proyecto.');
        }

        $proyecto->riesgos = $restantes;
        $proyecto->save();

        $this->auditoria->registrar($actor, 'eliminar', 'riesgo', $proyecto->id, "Riesgo eliminado del proyecto {$proyecto->codigo}");
    }
}
