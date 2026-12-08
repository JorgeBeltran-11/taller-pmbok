<?php

namespace App\Services;

use App\Enums\DominioDesempeno;
use App\Enums\EstadoProyecto;
use App\Enums\Fase;
use App\Models\Proyecto;
use App\Models\User;
use DomainException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Collection;

class ProyectoService
{
    public function __construct(private readonly AuditoriaService $auditoria) {}

    /**
     * Proyectos que el usuario puede ver: todos para el Superadmin, solo los suyos para el resto.
     *
     * @return Collection<int, Proyecto>
     */
    public function visiblesPara(User $usuario): Collection
    {
        $consulta = Proyecto::query()->orderBy('created_at', 'desc');

        if (! $usuario->esSuperadmin()) {
            $consulta->where('gerente_id', $usuario->id);
        }

        return $consulta->get();
    }

    /** Busca un proyecto visible para el usuario; si no existe o es ajeno responde 404. */
    public function encontrarVisible(User $usuario, string $id): Proyecto
    {
        $proyecto = Proyecto::find($id);

        if ($proyecto === null || (! $usuario->esSuperadmin() && $proyecto->gerente_id !== $usuario->id)) {
            throw new ModelNotFoundException;
        }

        return $proyecto;
    }

    /**
     * @param  array{codigo: string, nombre: string, descripcion?: string|null, gerente_id: string, fecha_inicio?: string|null, fecha_fin?: string|null, presupuesto: float|int|string, costo_real?: float|int|string|null}  $datos
     */
    public function crear(User $actor, array $datos): Proyecto
    {
        $proyecto = Proyecto::create([
            'codigo' => strtoupper($datos['codigo']),
            'nombre' => $datos['nombre'],
            'descripcion' => $datos['descripcion'] ?? '',
            'gerente_id' => $datos['gerente_id'],
            'fase' => Fase::Inicio,
            'estado' => EstadoProyecto::Activo,
            'fecha_inicio' => $datos['fecha_inicio'] ?? null,
            'fecha_fin' => $datos['fecha_fin'] ?? null,
            'presupuesto' => (float) $datos['presupuesto'],
            'costo_real' => (float) ($datos['costo_real'] ?? 0),
            'dominios' => [],
            'indicadores' => [],
        ]);

        $this->auditoria->registrar($actor, 'crear', 'proyecto', $proyecto->id, "Proyecto {$proyecto->codigo} creado");

        return $proyecto;
    }

    /**
     * @param  array<string, mixed>  $datos
     */
    public function actualizar(User $actor, Proyecto $proyecto, array $datos): Proyecto
    {
        $proyecto->fill([
            'codigo' => strtoupper((string) $datos['codigo']),
            'nombre' => $datos['nombre'],
            'descripcion' => $datos['descripcion'] ?? '',
            'gerente_id' => $datos['gerente_id'],
            'estado' => $datos['estado'] ?? $proyecto->estado,
            'fecha_inicio' => $datos['fecha_inicio'] ?? null,
            'fecha_fin' => $datos['fecha_fin'] ?? null,
            'presupuesto' => (float) $datos['presupuesto'],
            'costo_real' => (float) ($datos['costo_real'] ?? 0),
        ]);
        $proyecto->save();

        $this->auditoria->registrar($actor, 'actualizar', 'proyecto', $proyecto->id, "Proyecto {$proyecto->codigo} actualizado");

        return $proyecto;
    }

    public function eliminar(User $actor, Proyecto $proyecto): void
    {
        $codigo = $proyecto->codigo;
        $id = $proyecto->id;
        $proyecto->delete();

        $this->auditoria->registrar($actor, 'eliminar', 'proyecto', $id, "Proyecto {$codigo} eliminado");
    }

    public function avanzarFase(User $actor, Proyecto $proyecto): Proyecto
    {
        if ($proyecto->estado === EstadoProyecto::Cerrado) {
            throw new DomainException('El proyecto está cerrado y no admite cambios de fase.');
        }

        $siguiente = $proyecto->fase->siguiente();
        if ($siguiente === null) {
            throw new DomainException('El proyecto ya está en la última fase (Cierre).');
        }

        return $this->cambiarFase($actor, $proyecto, $siguiente);
    }

    public function retrocederFase(User $actor, Proyecto $proyecto): Proyecto
    {
        if ($proyecto->estado === EstadoProyecto::Cerrado) {
            throw new DomainException('El proyecto está cerrado y no admite cambios de fase.');
        }

        $anterior = $proyecto->fase->anterior();
        if ($anterior === null) {
            throw new DomainException('El proyecto ya está en la primera fase (Inicio).');
        }

        return $this->cambiarFase($actor, $proyecto, $anterior);
    }

    private function cambiarFase(User $actor, Proyecto $proyecto, Fase $destino): Proyecto
    {
        $origen = $proyecto->fase;
        $proyecto->fase = $destino;
        $proyecto->save();

        $this->auditoria->registrar($actor, 'actualizar', 'proyecto', $proyecto->id, "Proyecto {$proyecto->codigo}: fase {$origen->etiqueta()} → {$destino->etiqueta()}");

        return $proyecto;
    }

    /**
     * Guarda la evaluación de los dominios de desempeño (nivel 1 a 5 y nota opcional).
     *
     * @param  array<string, array{nivel?: int|string|null, nota?: string|null}>  $evaluacion
     */
    public function evaluarDominios(User $actor, Proyecto $proyecto, array $evaluacion): Proyecto
    {
        $dominios = [];
        foreach (DominioDesempeno::cases() as $dominio) {
            $dato = $evaluacion[$dominio->value] ?? [];
            if (! isset($dato['nivel']) || $dato['nivel'] === '') {
                continue;
            }
            $dominios[$dominio->value] = [
                'nivel' => (int) $dato['nivel'],
                'nota' => (string) ($dato['nota'] ?? ''),
            ];
        }

        $proyecto->dominios = $dominios;
        $proyecto->save();

        $this->auditoria->registrar($actor, 'actualizar', 'proyecto', $proyecto->id, "Dominios de desempeño evaluados en {$proyecto->codigo}");

        return $proyecto;
    }

    /**
     * Cifras para el panel principal.
     *
     * @param  Collection<int, Proyecto>  $proyectos
     * @return array{total: int, activos: int, presupuesto: float, costo: float, por_fase: array<string, int>}
     */
    public function resumen(Collection $proyectos): array
    {
        $porFase = [];
        foreach (Fase::cases() as $fase) {
            $porFase[$fase->value] = $proyectos->filter(fn (Proyecto $p): bool => $p->fase === $fase)->count();
        }

        return [
            'total' => $proyectos->count(),
            'activos' => $proyectos->filter(fn (Proyecto $p): bool => $p->estado === EstadoProyecto::Activo)->count(),
            'presupuesto' => (float) $proyectos->sum('presupuesto'),
            'costo' => (float) $proyectos->sum('costo_real'),
            'por_fase' => $porFase,
        ];
    }
}
