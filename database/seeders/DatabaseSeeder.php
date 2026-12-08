<?php

namespace Database\Seeders;

use App\Enums\Fase;
use App\Enums\Rol;
use App\Models\Auditoria;
use App\Models\Proyecto;
use App\Models\User;
use App\Services\CmiService;
use App\Services\ProyectoService;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Datos de demostración. Se puede ejecutar varias veces sin duplicar nada.
     */
    public function run(): void
    {
        $super = $this->usuario('Jorge Beltran', 'superadmin@pmbok.test', Rol::Superadmin);
        $gerente = $this->usuario('Jorge Beltran (Administrador)', 'gerente@pmbok.test', Rol::Administrador);
        $otro = $this->usuario('Jorge Beltran (Administrador 2)', 'ana@pmbok.test', Rol::Administrador);

        $this->proyecto('PRJ-001', 'Portal de matrículas', $gerente, Fase::Ejecucion, 45000, 21000, 50, 46, [
            ['financiera', 'Desviación de costo', 100, 92, '%'],
            ['clientes', 'Satisfacción de usuarios', 90, 78, '%'],
            ['procesos', 'Entregables a tiempo', 20, 17, 'uds'],
            ['aprendizaje', 'Horas de capacitación', 40, 24, 'h'],
        ], $super);
        $this->proyecto('PRJ-002', 'App móvil de seguimiento', $gerente, Fase::Planificacion, 28000, 3500, 15, 12, [
            ['financiera', 'Presupuesto ejecutado según plan', 100, 55, '%'],
            ['procesos', 'Historias de usuario aprobadas', 30, 12, 'uds'],
        ], $super);
        $this->proyecto('PRJ-003', 'Migración a la nube', $otro, Fase::Inicio, 60000, 0, 0, 0, [], $super);
    }

    /**
     * Entregables por defecto, con los de las fases ya superadas marcados como completos.
     *
     * @return array<int, array<string, mixed>>
     */
    private function entregables(Fase $faseActual): array
    {
        $entregables = app(ProyectoService::class)->entregablesPorDefecto();

        foreach ($entregables as $indice => $entregable) {
            $entregables[$indice]['completado'] = Fase::from($entregable['fase'])->orden() < $faseActual->orden();
        }

        return $entregables;
    }

    private function usuario(string $nombre, string $correo, Rol $rol): User
    {
        $usuario = User::query()->where('email', $correo)->first();
        if ($usuario !== null) {
            $usuario->update(['name' => $nombre]);
            Auditoria::query()->where('usuario_id', $usuario->id)->update(['usuario_nombre' => $nombre]);

            return $usuario;
        }

        return User::create(['name' => $nombre, 'email' => $correo, 'password' => 'Pmbok2026!', 'rol' => $rol->value, 'activo' => true]);
    }

    /**
     * @param  list<array{0: string, 1: string, 2: int, 3: int, 4: string}>  $indicadores
     */
    private function proyecto(string $codigo, string $nombre, User $gerente, Fase $fase, float $presupuesto, float $costo, float $avancePlan, float $avanceReal, array $indicadores, User $actor): void
    {
        $existente = Proyecto::query()->where('codigo', $codigo)->first();
        if ($existente !== null) {
            if (empty($existente->entregables)) {
                $existente->entregables = $this->entregables($existente->fase);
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
            'estado' => 'activo',
            'fecha_inicio' => '2026-09-01',
            'fecha_fin' => '2027-03-31',
            'presupuesto' => $presupuesto,
            'costo_real' => $costo,
            'avance_planificado' => $avancePlan,
            'avance_real' => $avanceReal,
            'dominios' => [],
            'indicadores' => [],
            'entregables' => $this->entregables($fase),
        ]);

        $cmi = app(CmiService::class);
        foreach ($indicadores as [$perspectiva, $indicador, $meta, $actual, $unidad]) {
            $cmi->agregar($actor, $proyecto, ['perspectiva' => $perspectiva, 'nombre' => $indicador, 'meta' => $meta, 'actual' => $actual, 'unidad' => $unidad]);
        }
    }
}
