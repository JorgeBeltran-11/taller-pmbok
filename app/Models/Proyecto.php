<?php

namespace App\Models;

use App\Enums\EstadoProyecto;
use App\Enums\Fase;
use App\Exceptions\ProyectoArchivadoException;
use MongoDB\Laravel\Eloquent\Model;

/**
 * @property string $id
 * @property string $codigo
 * @property string $nombre
 * @property string|null $descripcion
 * @property string $gerente_id
 * @property Fase $fase
 * @property EstadoProyecto $estado
 * @property string|null $fecha_inicio
 * @property string|null $fecha_fin
 * @property float $presupuesto
 * @property float $costo_real
 * @property array<string, array<string, mixed>> $dominios
 * @property array<int, array<string, mixed>> $indicadores
 * @property array<int, array<string, mixed>> $entregables
 * @property array<int, array<string, mixed>> $riesgos
 * @property float $avance_planificado
 * @property float $avance_real
 * @property array<string, mixed>|null $linea_base
 * @property array<int, array<string, mixed>> $tareas
 * @property array<int, array<string, mixed>> $raci
 */
class Proyecto extends Model
{
    protected $connection = 'mongodb';

    protected $collection = 'proyectos';

    /** @var list<string> */
    protected $fillable = [
        'codigo', 'nombre', 'descripcion', 'gerente_id', 'fase', 'estado',
        'fecha_inicio', 'fecha_fin', 'presupuesto', 'costo_real', 'dominios', 'indicadores',
        'entregables', 'riesgos', 'avance_planificado', 'avance_real', 'linea_base', 'tareas', 'raci',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'fase' => Fase::class,
            'estado' => EstadoProyecto::class,
            'presupuesto' => 'float',
            'costo_real' => 'float',
            'avance_planificado' => 'float',
            'avance_real' => 'float',
        ];
    }

    public function estaArchivado(): bool
    {
        return $this->estado === EstadoProyecto::Cerrado;
    }

    /**
     * @throws ProyectoArchivadoException
     */
    public function exigirEditable(): void
    {
        if ($this->estaArchivado()) {
            throw new ProyectoArchivadoException;
        }
    }

    /**
     * Línea base vigente (presupuesto y fecha de fin aprobados). Si nunca se modificó, coincide con los datos del proyecto.
     *
     * @return array{version: int, presupuesto: float, fecha_fin: string|null, actualizada_en: string|null}
     */
    public function lineaBase(): array
    {
        $base = $this->linea_base ?? [];

        return [
            'version' => (int) ($base['version'] ?? 1),
            'presupuesto' => (float) ($base['presupuesto'] ?? $this->presupuesto),
            'fecha_fin' => array_key_exists('fecha_fin', $base) ? $base['fecha_fin'] : $this->fecha_fin,
            'actualizada_en' => $base['actualizada_en'] ?? null,
        ];
    }

    public function gerente(): ?User
    {
        return User::find($this->gerente_id);
    }

    /** Porcentaje del presupuesto ya consumido (0 si no hay presupuesto). */
    public function consumoPresupuesto(): float
    {
        if ($this->presupuesto <= 0) {
            return 0.0;
        }

        return round($this->costo_real / $this->presupuesto * 100, 1);
    }
}
