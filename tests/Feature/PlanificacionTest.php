<?php

namespace Tests\Feature;

use App\Enums\EstadoProyecto;
use App\Services\TareaService;
use Tests\MongoTestCase;

class PlanificacionTest extends MongoTestCase
{
    /** @return array<string, string> */
    private function tarea(array $extra = []): array
    {
        return array_merge(['nombre' => 'Diseñar la API', 'responsable' => 'David Leon', 'inicio' => '2026-10-01', 'fin' => '2026-10-10'], $extra);
    }

    public function test_agrega_una_tarea_y_aparece_en_el_tablero_y_el_cronograma(): void
    {
        $gerente = $this->usuario();
        $proyecto = $this->proyecto($gerente);

        $this->actingAs($gerente)->post("/proyectos/{$proyecto->id}/tareas", $this->tarea())->assertSessionHas('exito');

        $this->actingAs($gerente)->get("/proyectos/{$proyecto->id}/planificacion")
            ->assertOk()
            ->assertSee('Tablero Kanban')
            ->assertSee('Diseñar la API')
            ->assertSee('Cronograma (Gantt)')
            ->assertSee('gantt__barra', false)
            ->assertSee('Matriz RACI');
    }

    public function test_valida_las_fechas_de_la_tarea(): void
    {
        $gerente = $this->usuario();
        $proyecto = $this->proyecto($gerente);
        $ruta = "/proyectos/{$proyecto->id}/tareas";

        $this->actingAs($gerente)->post($ruta, [])->assertSessionHasErrors(['nombre', 'inicio', 'fin']);
        $this->actingAs($gerente)->post($ruta, $this->tarea(['fin' => '2026-09-01']))->assertSessionHasErrors('fin');
        $this->actingAs($gerente)->post($ruta, $this->tarea(['inicio' => '01/10/2026']))->assertSessionHasErrors('inicio');
    }

    public function test_un_hito_dura_un_solo_dia(): void
    {
        $gerente = $this->usuario();
        $proyecto = $this->proyecto($gerente);

        $this->actingAs($gerente)->post("/proyectos/{$proyecto->id}/tareas", $this->tarea(['nombre' => 'Entrega', 'hito' => '1', 'fin' => '2026-10-20']));

        $tarea = $proyecto->fresh()?->tareas[0] ?? [];
        $this->assertTrue($tarea['hito']);
        $this->assertSame('2026-10-01', $tarea['fin']);
    }

    public function test_mueve_una_tarea_entre_columnas_del_kanban(): void
    {
        $gerente = $this->usuario();
        $proyecto = $this->proyecto($gerente);
        $this->actingAs($gerente)->post("/proyectos/{$proyecto->id}/tareas", $this->tarea());
        $id = $proyecto->fresh()?->tareas[0]['id'];

        $this->actingAs($gerente)->post("/proyectos/{$proyecto->id}/tareas/{$id}/mover", ['estado' => 'en_curso'])->assertSessionHas('exito');
        $tablero = app(TareaService::class)->tablero($proyecto->fresh());
        $this->assertCount(0, $tablero['pendiente']);
        $this->assertCount(1, $tablero['en_curso']);

        $this->actingAs($gerente)->post("/proyectos/{$proyecto->id}/tareas/{$id}/mover", ['estado' => 'hecha']);
        $this->assertCount(1, app(TareaService::class)->tablero($proyecto->fresh())['hecha']);
    }

    public function test_rechaza_estados_y_tareas_invalidos(): void
    {
        $gerente = $this->usuario();
        $proyecto = $this->proyecto($gerente);
        $this->actingAs($gerente)->post("/proyectos/{$proyecto->id}/tareas", $this->tarea());
        $id = $proyecto->fresh()?->tareas[0]['id'];

        $this->actingAs($gerente)->post("/proyectos/{$proyecto->id}/tareas/{$id}/mover", ['estado' => 'volando'])->assertSessionHas('error');
        $this->actingAs($gerente)->post("/proyectos/{$proyecto->id}/tareas/nada/mover", ['estado' => 'hecha'])->assertSessionHas('error');
        $this->actingAs($gerente)->delete("/proyectos/{$proyecto->id}/tareas/nada")->assertSessionHas('error');
    }

    public function test_elimina_una_tarea(): void
    {
        $gerente = $this->usuario();
        $proyecto = $this->proyecto($gerente);
        $this->actingAs($gerente)->post("/proyectos/{$proyecto->id}/tareas", $this->tarea());
        $id = $proyecto->fresh()?->tareas[0]['id'];

        $this->actingAs($gerente)->delete("/proyectos/{$proyecto->id}/tareas/{$id}")->assertSessionHas('exito');
        $this->assertCount(0, $proyecto->fresh()?->tareas ?? []);
    }

    public function test_registra_una_actividad_raci_valida(): void
    {
        $gerente = $this->usuario();
        $proyecto = $this->proyecto($gerente);
        $datos = ['actividad' => 'Aprobar el diseño', 'asignaciones' => ['gerente' => 'R', 'sponsor' => 'A', 'equipo' => 'C', 'cliente' => 'I']];

        $this->actingAs($gerente)->post("/proyectos/{$proyecto->id}/raci", $datos)->assertSessionHas('exito');

        $fila = $proyecto->fresh()?->raci[0] ?? [];
        $this->assertSame('Aprobar el diseño', $fila['actividad']);
        $this->assertSame('A', $fila['asignaciones']['sponsor']);

        $this->actingAs($gerente)->get("/proyectos/{$proyecto->id}/planificacion")->assertSee('Aprobar el diseño');
    }

    public function test_exige_un_aprobador_y_un_responsable_en_el_raci(): void
    {
        $gerente = $this->usuario();
        $proyecto = $this->proyecto($gerente);
        $ruta = "/proyectos/{$proyecto->id}/raci";

        $this->actingAs($gerente)->post($ruta, ['actividad' => 'X', 'asignaciones' => ['gerente' => 'R', 'sponsor' => 'C']])->assertSessionHas('error');
        $this->actingAs($gerente)->post($ruta, ['actividad' => 'X', 'asignaciones' => ['gerente' => 'A', 'sponsor' => 'A', 'equipo' => 'R']])->assertSessionHas('error');
        $this->actingAs($gerente)->post($ruta, ['actividad' => 'X', 'asignaciones' => ['gerente' => 'A', 'sponsor' => 'I']])->assertSessionHas('error');
        $this->actingAs($gerente)->post($ruta, ['actividad' => 'X', 'asignaciones' => ['gerente' => 'Z']])->assertSessionHasErrors('asignaciones.gerente');
        $this->actingAs($gerente)->post($ruta, [])->assertSessionHasErrors(['actividad', 'asignaciones']);
        $this->assertCount(0, $proyecto->fresh()?->raci ?? []);
    }

    public function test_elimina_una_actividad_raci(): void
    {
        $gerente = $this->usuario();
        $proyecto = $this->proyecto($gerente);
        $this->actingAs($gerente)->post("/proyectos/{$proyecto->id}/raci", ['actividad' => 'Plan', 'asignaciones' => ['gerente' => 'R', 'sponsor' => 'A']]);
        $id = $proyecto->fresh()?->raci[0]['id'];

        $this->actingAs($gerente)->delete("/proyectos/{$proyecto->id}/raci/{$id}")->assertSessionHas('exito');
        $this->assertCount(0, $proyecto->fresh()?->raci ?? []);
        $this->actingAs($gerente)->delete("/proyectos/{$proyecto->id}/raci/{$id}")->assertSessionHas('error');
    }

    public function test_aislamiento_entre_gerentes(): void
    {
        $g1 = $this->usuario();
        $ajeno = $this->proyecto($this->usuario());

        $this->actingAs($g1)->get("/proyectos/{$ajeno->id}/planificacion")->assertNotFound();
        $this->actingAs($g1)->post("/proyectos/{$ajeno->id}/tareas", $this->tarea())->assertNotFound();
        $this->actingAs($g1)->post("/proyectos/{$ajeno->id}/raci", ['actividad' => 'X', 'asignaciones' => ['gerente' => 'R', 'sponsor' => 'A']])->assertNotFound();
    }

    public function test_un_proyecto_archivado_es_solo_lectura(): void
    {
        $gerente = $this->usuario();
        $proyecto = $this->proyecto($gerente, ['estado' => EstadoProyecto::Cerrado]);

        $this->actingAs($gerente)->post("/proyectos/{$proyecto->id}/tareas", $this->tarea())->assertSessionHas('error');
        $this->actingAs($gerente)->get("/proyectos/{$proyecto->id}/planificacion")
            ->assertOk()
            ->assertSee('Proyecto archivado')
            ->assertDontSee('Agregar tarea o hito');
    }

    public function test_la_ficha_enlaza_con_la_planificacion(): void
    {
        $gerente = $this->usuario();
        $proyecto = $this->proyecto($gerente);

        $this->actingAs($gerente)->get("/proyectos/{$proyecto->id}")->assertSee('Tablero, cronograma y RACI');
    }
}
