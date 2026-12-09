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
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;

class ProyectoService
{
    public function __construct(private readonly AuditoriaService $auditoria) {}

    /**
     * Proyectos que el usuario puede ver: todos para el Superadmin, solo los suyos para el resto.
     * Acepta filtros opcionales y combinables por fase, estado y gerente (spec 003); el filtro
     * de gerente solo se aplica al Superadmin, porque un administrador nunca ve proyectos ajenos.
     *
     * @param  array{fase?: string, estado?: string, gerente?: string}  $filtros
     * @return Collection<int, Proyecto>
     */
    public function visiblesPara(User $usuario, array $filtros = []): Collection
    {
        $consulta = Proyecto::query()->orderBy('created_at', 'desc');

        if (! $usuario->esSuperadmin()) {
            $consulta->where('gerente_id', $usuario->id);
        } elseif (isset($filtros['gerente'])) {
            $consulta->where('gerente_id', $filtros['gerente']);
        }

        if (isset($filtros['fase'])) {
            $consulta->where('fase', $filtros['fase']);
        }

        if (isset($filtros['estado'])) {
            $consulta->where('estado', $filtros['estado']);
        }

        return $consulta->get();
    }

    /** Busca un proyecto visible para el usuario; si no existe o es ajeno responde 404. */
    public function encontrarVisible(User $usuario, string $id): Proyecto
    {
        $proyecto = Proyecto::find($id);

        if ($proyecto === null || ! Gate::forUser($usuario)->allows('ver', $proyecto)) {
            throw new ModelNotFoundException;
        }

        return $proyecto;
    }

    /**
     * @param  array{codigo: string, nombre: string, descripcion?: string|null, gerente_id: string, fecha_inicio?: string|null, fecha_fin?: string|null, presupuesto: float|int|string, costo_real?: float|int|string|null, avance_planificado?: float|int|string|null, avance_real?: float|int|string|null}  $datos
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
            'avance_planificado' => (float) ($datos['avance_planificado'] ?? 0),
            'avance_real' => (float) ($datos['avance_real'] ?? 0),
            'dominios' => [],
            'indicadores' => [],
            'entregables' => $this->entregablesPorDefecto(),
            'riesgos' => [],
            'tareas' => [],
            'raci' => [],
            'linea_base' => [
                'version' => 1,
                'presupuesto' => (float) $datos['presupuesto'],
                'fecha_fin' => $datos['fecha_fin'] ?? null,
                'actualizada_en' => now()->toIso8601String(),
            ],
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
            'avance_planificado' => (float) ($datos['avance_planificado'] ?? 0),
            'avance_real' => (float) ($datos['avance_real'] ?? 0),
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

    /**
     * Comprueba que el proyecto puede pasar a la fase siguiente y la devuelve.
     *
     * @throws DomainException
     */
    public function verificarPuedeAvanzar(Proyecto $proyecto): Fase
    {
        if ($proyecto->estado === EstadoProyecto::Cerrado) {
            throw new DomainException('El proyecto está cerrado y no admite cambios de fase.');
        }

        $siguiente = $proyecto->fase->siguiente();
        if ($siguiente === null) {
            throw new DomainException('El proyecto ya está en la última fase (Cierre).');
        }

        $pendientes = count(array_filter(
            $proyecto->entregables ?? [],
            fn (array $e): bool => $e['fase'] === $proyecto->fase->value && ! $e['completado'],
        ));
        if ($pendientes > 0) {
            throw new DomainException("Faltan {$pendientes} entregables por completar en la fase {$proyecto->fase->etiqueta()}.");
        }

        return $siguiente;
    }

    public function avanzarFase(User $actor, Proyecto $proyecto): Proyecto
    {
        return $this->cambiarFase($actor, $proyecto, $this->verificarPuedeAvanzar($proyecto));
    }

    /**
     * Devuelve el proyecto a la fase anterior. La justificación es obligatoria y queda en la auditoría (spec 003).
     *
     * @throws DomainException
     */
    public function retrocederFase(User $actor, Proyecto $proyecto, string $justificacion): Proyecto
    {
        $justificacion = trim($justificacion);
        if ($justificacion === '') {
            throw new DomainException('Para retroceder de fase hace falta una justificación.');
        }

        if ($proyecto->estado === EstadoProyecto::Cerrado) {
            throw new DomainException('El proyecto está cerrado y no admite cambios de fase.');
        }

        $anterior = $proyecto->fase->anterior();
        if ($anterior === null) {
            throw new DomainException('El proyecto ya está en la primera fase (Inicio).');
        }

        return $this->cambiarFase($actor, $proyecto, $anterior, $justificacion);
    }

    private function cambiarFase(User $actor, Proyecto $proyecto, Fase $destino, string $motivo = ''): Proyecto
    {
        $origen = $proyecto->fase;
        $proyecto->fase = $destino;
        $proyecto->save();

        $detalle = "Proyecto {$proyecto->codigo}: fase {$origen->etiqueta()} → {$destino->etiqueta()}";
        if ($motivo !== '') {
            $detalle .= ". Motivo: {$motivo}";
        }

        $this->auditoria->registrar($actor, 'actualizar', 'proyecto', $proyecto->id, $detalle);

        return $proyecto;
    }

    /**
     * Guarda la evaluación de los dominios de desempeño (nivel 1 a 5 y nota opcional).
     *
     * @param  array<string, array{nivel?: int|string|null, nota?: string|null}>  $evaluacion
     */
    public function evaluarDominios(User $actor, Proyecto $proyecto, array $evaluacion): Proyecto
    {
        $proyecto->exigirEditable();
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
     * Entregables que se crean con cada proyecto, uno o dos por fase.
     *
     * @return array<int, array{id: string, fase: string, nombre: string, completado: bool}>
     */
    public function entregablesPorDefecto(): array
    {
        $plantilla = [
            'inicio' => ['Acta de constitución del proyecto', 'Registro de interesados'],
            'planificacion' => ['Plan de gestión del proyecto', 'Cronograma y presupuesto aprobados'],
            'ejecucion' => ['Incremento de software entregado'],
            'monitoreo' => ['Informe de avance y de calidad'],
            'cierre' => ['Aceptación del cliente', 'Informe de lecciones aprendidas'],
        ];

        $entregables = [];
        foreach ($plantilla as $fase => $nombres) {
            foreach ($nombres as $nombre) {
                $entregables[] = ['id' => (string) Str::uuid(), 'fase' => $fase, 'nombre' => $nombre, 'completado' => false];
            }
        }

        return $entregables;
    }

    public function agregarEntregable(User $actor, Proyecto $proyecto, string $fase, string $nombre): void
    {
        $proyecto->exigirEditable();
        $entregables = array_values($proyecto->entregables ?? []);
        $entregables[] = ['id' => (string) Str::uuid(), 'fase' => $fase, 'nombre' => $nombre, 'completado' => false];

        $proyecto->entregables = $entregables;
        $proyecto->save();

        $this->auditoria->registrar($actor, 'crear', 'entregable', $proyecto->id, "Entregable «{$nombre}» agregado a {$proyecto->codigo}");
    }

    public function alternarEntregable(User $actor, Proyecto $proyecto, string $entregableId): void
    {
        $proyecto->exigirEditable();
        $entregables = array_values($proyecto->entregables ?? []);
        $detalle = null;

        foreach ($entregables as $indice => $entregable) {
            if ($entregable['id'] === $entregableId) {
                $entregables[$indice]['completado'] = ! $entregable['completado'];
                $estado = $entregables[$indice]['completado'] ? 'completado' : 'pendiente';
                $detalle = "Entregable «{$entregable['nombre']}» de {$proyecto->codigo} marcado como {$estado}";
            }
        }

        if ($detalle === null) {
            throw new DomainException('El entregable no existe en este proyecto.');
        }

        $proyecto->entregables = $entregables;
        $proyecto->save();

        $this->auditoria->registrar($actor, 'actualizar', 'entregable', $proyecto->id, $detalle);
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
