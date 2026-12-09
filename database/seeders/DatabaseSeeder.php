<?php

namespace Database\Seeders;

use App\Enums\EstadoProyecto;
use App\Enums\Fase;
use App\Enums\Rol;
use App\Models\Auditoria;
use App\Models\Proyecto;
use App\Models\SolicitudCambio;
use App\Models\User;
use App\Services\CambioService;
use App\Services\CmiService;
use App\Services\ProyectoService;
use App\Services\RaciService;
use App\Services\RiesgoService;
use App\Services\TareaService;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Datos de demostración: 1 superadmin, 3 gerentes y 5 proyectos con distinta fase y salud.
     * Se puede ejecutar varias veces sin duplicar nada.
     */
    /** @var list<User> Equipo de demostración; el orden rota quién figura como autor en la auditoría. */
    private array $equipo = [];

    public function run(): void
    {
        $super = $this->usuario('Jorge Beltran', 'superadmin@pmbok.test', Rol::Superadmin);
        $julio = $this->usuario('Julio Maldonado', 'julio@pmbok.test', Rol::Administrador, 'gerente@pmbok.test');
        $david = $this->usuario('David Leon', 'david@pmbok.test', Rol::Administrador, 'ana@pmbok.test');
        $leonardo = $this->usuario('Leonardo Mendieta', 'leonardo@pmbok.test', Rol::Administrador);
        $this->equipo = [$julio, $david, $leonardo, $super];

        // Salud verde: va mejor de lo planificado.
        $this->proyecto($super, 'PRJ-001', 'Portal de matrículas', $julio, Fase::Ejecucion, EstadoProyecto::Activo, 45000, 20000, 50, 54, [
            ['financiera', 'Cumplimiento del presupuesto', 100, 96, '%'],
            ['clientes', 'Satisfacción de usuarios', 90, 88, '%'],
            ['procesos', 'Entregables a tiempo', 20, 19, 'uds'],
            ['aprendizaje', 'Horas de capacitación', 40, 38, 'h'],
        ], [['Cambio de requisitos de matrícula', 3, 3, 'Congelar alcance por sprint', 'Julio Maldonado']]);

        // Salud ámbar: leve retraso.
        $this->proyecto($super, 'PRJ-002', 'App móvil de seguimiento', $julio, Fase::Planificacion, EstadoProyecto::Activo, 28000, 3500, 15, 13, [
            ['financiera', 'Presupuesto ejecutado según plan', 100, 80, '%'],
            ['procesos', 'Historias de usuario aprobadas', 30, 22, 'uds'],
            ['aprendizaje', 'Talleres de buenas prácticas', 6, 4, 'uds'],
        ], [['Disponibilidad limitada del equipo móvil', 4, 3, 'Contratar apoyo externo', 'Julio Maldonado']]);

        // Recién iniciado, sin datos aún.
        $this->proyecto($super, 'PRJ-003', 'Migración a la nube', $david, Fase::Inicio, EstadoProyecto::Activo, 60000, 0, 0, 0, [], []);

        // Salud roja: sobrecosto y retraso.
        $this->proyecto($super, 'PRJ-004', 'Sistema de facturación electrónica', $david, Fase::Monitoreo, EstadoProyecto::Activo, 52000, 49000, 80, 55, [
            ['financiera', 'Cumplimiento del presupuesto', 100, 45, '%'],
            ['clientes', 'Facturas emitidas sin error', 100, 52, '%'],
            ['procesos', 'Hitos cumplidos', 10, 4, 'uds'],
            ['aprendizaje', 'Lecciones aprendidas registradas', 8, 2, 'uds'],
        ], [
            ['Integración con el SRI inestable', 5, 5, 'Plan de contingencia con proveedor alterno', 'David Leon'],
            ['Sobrecosto por horas extra', 4, 4, 'Replanificar alcance con el sponsor', 'David Leon'],
        ]);

        // Proyecto cerrado y archivado (solo lectura).
        $this->proyecto($super, 'PRJ-005', 'Portal de egresados', $leonardo, Fase::Cierre, EstadoProyecto::Cerrado, 30000, 28500, 100, 100, [
            ['financiera', 'Cumplimiento del presupuesto', 100, 100, '%'],
            ['clientes', 'Satisfacción del sponsor', 90, 92, '%'],
            ['procesos', 'Hitos cumplidos', 8, 8, 'uds'],
            ['aprendizaje', 'Lecciones aprendidas registradas', 5, 6, 'uds'],
        ], []);

        $this->planificacion();
        $this->repartirAuditoria($this->equipo);
    }

    /**
     * Tareas (Kanban y Gantt), matriz RACI y solicitudes de cambio de demostración.
     * Cada proyecto se completa una sola vez; los autores rotan entre el equipo.
     */
    private function planificacion(): void
    {
        $tareas = app(TareaService::class);
        $raci = app(RaciService::class);
        $nombres = ['Julio Maldonado' => $this->equipo[0], 'David Leon' => $this->equipo[1], 'Leonardo Mendieta' => $this->equipo[2], 'Jorge Beltran' => $this->equipo[3]];

        $plan = [
            'PRJ-001' => [
                ['Levantamiento de requisitos', 'Julio Maldonado', '2026-09-01', '2026-09-20', 'hecha', false],
                ['Diseño de la base de datos', 'David Leon', '2026-09-21', '2026-10-10', 'hecha', false],
                ['Módulo de matrículas', 'Leonardo Mendieta', '2026-10-11', '2026-12-15', 'en_curso', false],
                ['Pruebas de aceptación', 'Julio Maldonado', '2026-12-16', '2027-01-15', 'pendiente', false],
                ['Puesta en producción', 'Jorge Beltran', '2027-01-20', '2027-01-20', 'pendiente', true],
            ],
            'PRJ-002' => [
                ['Historias de usuario', 'Julio Maldonado', '2026-09-01', '2026-10-15', 'en_curso', false],
                ['Prototipo de interfaz', 'David Leon', '2026-10-16', '2026-11-30', 'pendiente', false],
                ['Plan de lanzamiento', 'Jorge Beltran', '2026-12-15', '2026-12-15', 'pendiente', true],
            ],
            'PRJ-003' => [
                ['Inventario de servicios', 'David Leon', '2026-12-01', '2026-12-20', 'en_curso', false],
                ['Aprobación del acta de constitución', 'Jorge Beltran', '2026-12-21', '2026-12-21', 'pendiente', true],
            ],
            'PRJ-004' => [
                ['Integración con el SRI', 'David Leon', '2026-09-01', '2026-11-15', 'en_curso', false],
                ['Emisión y firma de comprobantes', 'Leonardo Mendieta', '2026-10-01', '2026-12-10', 'en_curso', false],
                ['Pruebas de carga', 'Julio Maldonado', '2026-12-11', '2027-01-10', 'pendiente', false],
                ['Hito de certificación', 'Jorge Beltran', '2027-01-15', '2027-01-15', 'pendiente', true],
            ],
        ];
        $matrices = [
            'PRJ-001' => [['Aprobar el alcance', ['gerente' => 'R', 'sponsor' => 'A', 'equipo' => 'C', 'cliente' => 'I']], ['Desarrollar el módulo de matrículas', ['gerente' => 'A', 'sponsor' => 'I', 'equipo' => 'R', 'cliente' => 'C']]],
            'PRJ-002' => [['Validar las historias de usuario', ['gerente' => 'R', 'sponsor' => 'A', 'equipo' => 'C', 'cliente' => 'C']]],
            'PRJ-003' => [['Aprobar el acta de constitución', ['gerente' => 'R', 'sponsor' => 'A', 'equipo' => 'I', 'cliente' => 'I']]],
            'PRJ-004' => [['Aceptar la integración con el SRI', ['gerente' => 'R', 'sponsor' => 'A', 'equipo' => 'C', 'cliente' => 'I']], ['Ejecutar las pruebas de carga', ['gerente' => 'A', 'sponsor' => 'I', 'equipo' => 'R', 'cliente' => 'I']]],
        ];

        foreach ($plan as $codigo => $filas) {
            $proyecto = Proyecto::query()->where('codigo', $codigo)->first();
            if ($proyecto === null) {
                continue;
            }

            if (empty($proyecto->tareas)) {
                foreach ($filas as [$nombre, $responsable, $inicio, $fin, $estado, $hito]) {
                    $actor = $nombres[$responsable];
                    $tareas->agregar($actor, $proyecto, ['nombre' => $nombre, 'responsable' => $responsable, 'inicio' => $inicio, 'fin' => $fin, 'hito' => $hito]);
                    $proyecto = $proyecto->fresh() ?? $proyecto;
                    if ($estado !== 'pendiente') {
                        $creada = array_values(array_filter($proyecto->tareas, fn (array $t): bool => $t['nombre'] === $nombre))[0];
                        $tareas->mover($actor, $proyecto, $creada['id'], $estado);
                        $proyecto = $proyecto->fresh() ?? $proyecto;
                    }
                }
            }

            if (empty($proyecto->raci)) {
                foreach ($matrices[$codigo] as [$actividad, $asignaciones]) {
                    $raci->agregar($proyecto->gerente() ?? $this->equipo[3], $proyecto, $actividad, $asignaciones);
                    $proyecto = $proyecto->fresh() ?? $proyecto;
                }
            }
        }

        $this->cambios();
    }

    private function cambios(): void
    {
        $servicio = app(CambioService::class);
        [$julio, $david, , $jorge] = $this->equipo;

        $pmo = Proyecto::query()->where('codigo', 'PRJ-002')->first();
        if ($pmo !== null && SolicitudCambio::query()->where('proyecto_codigo', 'PRJ-002')->count() === 0) {
            $solicitud = $servicio->solicitar($julio, $pmo, 'fecha_fin', '2027-04-15', 'Se amplía el plazo por la disponibilidad del equipo móvil');
            $servicio->aprobar($jorge, $solicitud, 'Aprobado por la PMO');
        }

        $facturacion = Proyecto::query()->where('codigo', 'PRJ-004')->first();
        if ($facturacion !== null && SolicitudCambio::query()->where('proyecto_codigo', 'PRJ-004')->count() === 0) {
            $servicio->solicitar($david, $facturacion, 'presupuesto', '56000', 'Horas extra necesarias para cumplir la integración con el SRI');
        }
    }

    /**
     * Las bases ya sembradas tienen todo el historial a nombre del Superadmin: se reparte entre el equipo.
     * Solo actúa si un único usuario figura como autor de los registros de indicadores y riesgos.
     *
     * @param  list<User>  $equipo
     */
    private function repartirAuditoria(array $equipo): void
    {
        $registros = Auditoria::query()->where('accion', 'crear')->whereIn('entidad', ['indicador', 'riesgo'])->orderBy('created_at')->orderBy('_id')->get();
        if ($registros->pluck('usuario_id')->unique()->count() !== 1) {
            return;
        }

        foreach ($registros->values() as $posicion => $registro) {
            $usuario = $equipo[$posicion % count($equipo)];
            $registro->update(['usuario_id' => $usuario->id, 'usuario_nombre' => $usuario->name]);
        }
    }

    /**
     * Entregables por defecto; los de fases ya superadas (o todos, si el proyecto está cerrado) quedan completos.
     *
     * @return array<int, array<string, mixed>>
     */
    private function entregables(Fase $faseActual, bool $todos): array
    {
        $entregables = app(ProyectoService::class)->entregablesPorDefecto();

        foreach ($entregables as $indice => $entregable) {
            $entregables[$indice]['completado'] = $todos || Fase::from($entregable['fase'])->orden() < $faseActual->orden();
        }

        return $entregables;
    }

    private function usuario(string $nombre, string $correo, Rol $rol, ?string $correoAnterior = null): User
    {
        $usuario = User::query()->where('email', $correo)->first();
        if ($usuario === null && $correoAnterior !== null) {
            $usuario = User::query()->where('email', $correoAnterior)->first();
        }

        if ($usuario !== null) {
            $usuario->update(['name' => $nombre, 'email' => $correo]);
            Auditoria::query()->where('usuario_id', $usuario->id)->update(['usuario_nombre' => $nombre]);

            return $usuario;
        }

        return User::create(['name' => $nombre, 'email' => $correo, 'password' => 'Pmbok2026!', 'rol' => $rol->value, 'activo' => true]);
    }

    /**
     * @param  list<array{0: string, 1: string, 2: int, 3: int, 4: string}>  $indicadores
     * @param  list<array{0: string, 1: int, 2: int, 3: string, 4: string}>  $riesgos
     */
    private function proyecto(User $actor, string $codigo, string $nombre, User $gerente, Fase $fase, EstadoProyecto $estado, float $presupuesto, float $costo, float $avancePlan, float $avanceReal, array $indicadores, array $riesgos): void
    {
        $cerrado = $estado === EstadoProyecto::Cerrado;
        $equipo = $this->equipo;

        $existente = Proyecto::query()->where('codigo', $codigo)->first();
        if ($existente !== null) {
            if (empty($existente->entregables)) {
                $existente->entregables = $this->entregables($fase, $cerrado);
                $existente->avance_planificado = $avancePlan;
                $existente->avance_real = $avanceReal;
                $existente->save();
            }

            return;
        }

        $proyecto = Proyecto::create([
            'codigo' => $codigo,
            'nombre' => $nombre,
            'descripcion' => 'Proyecto de demostración del gestor PMBOK.',
            'gerente_id' => $gerente->id,
            'fase' => $fase,
            'estado' => EstadoProyecto::Activo,
            'fecha_inicio' => '2026-09-01',
            'fecha_fin' => '2027-03-31',
            'presupuesto' => $presupuesto,
            'costo_real' => $costo,
            'avance_planificado' => $avancePlan,
            'avance_real' => $avanceReal,
            'dominios' => [],
            'indicadores' => [],
            'entregables' => $this->entregables($fase, $cerrado),
            'riesgos' => [],
        ]);

        $cmi = app(CmiService::class);
        foreach ($indicadores as $posicion => [$perspectiva, $indicador, $meta, $actual, $unidad]) {
            $cmi->agregar($equipo[$posicion % count($equipo)], $proyecto, ['perspectiva' => $perspectiva, 'nombre' => $indicador, 'meta' => $meta, 'actual' => $actual, 'unidad' => $unidad]);
        }

        $servicioRiesgos = app(RiesgoService::class);
        foreach ($riesgos as $posicion => [$descripcion, $probabilidad, $impacto, $respuesta, $responsable]) {
            $servicioRiesgos->agregar($equipo[($posicion + 1) % count($equipo)], $proyecto, [
                'descripcion' => $descripcion, 'probabilidad' => $probabilidad, 'impacto' => $impacto,
                'respuesta' => $respuesta, 'responsable' => $responsable,
            ]);
        }

        if ($cerrado) {
            $proyecto->estado = EstadoProyecto::Cerrado;
            $proyecto->save();
        }
    }
}
