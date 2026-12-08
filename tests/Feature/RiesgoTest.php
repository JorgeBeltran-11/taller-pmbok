<?php

namespace Tests\Feature;

use App\Enums\EstadoProyecto;
use App\Services\RiesgoService;
use Tests\MongoTestCase;

class RiesgoTest extends MongoTestCase
{
    /** @return array<string, string> */
    private function riesgo(array $extra = []): array
    {
        return array_merge([
            'descripcion' => 'Retraso del proveedor',
            'probabilidad' => '4',
            'impacto' => '5',
            'respuesta' => 'Proveedor alterno',
            'responsable' => 'Julio Maldonado',
        ], $extra);
    }

    public function test_registra_un_riesgo_con_su_puntaje(): void
    {
        $gerente = $this->usuario();
        $proyecto = $this->proyecto($gerente);

        $this->actingAs($gerente)->post("/proyectos/{$proyecto->id}/riesgos", $this->riesgo())->assertSessionHas('exito');

        $proyecto = $proyecto->fresh();
        $lista = app(RiesgoService::class)->listar($proyecto);
        $this->assertCount(1, $lista);
        $this->assertSame(20, $lista[0]['puntaje']);
        $this->assertSame('alto', $lista[0]['nivel']);
        $this->assertSame('abierto', $lista[0]['estado']);
        $this->assertSame(1, app(RiesgoService::class)->abiertosAltos($proyecto));
    }

    public function test_valida_el_riesgo(): void
    {
        $gerente = $this->usuario();
        $proyecto = $this->proyecto($gerente);

        $this->actingAs($gerente)->post("/proyectos/{$proyecto->id}/riesgos", [])
            ->assertSessionHasErrors(['descripcion', 'probabilidad', 'impacto']);
        $this->actingAs($gerente)->post("/proyectos/{$proyecto->id}/riesgos", $this->riesgo(['probabilidad' => '9']))
            ->assertSessionHasErrors('probabilidad');
    }

    public function test_los_riesgos_se_ordenan_por_puntaje_y_se_cierran_y_reabren(): void
    {
        $gerente = $this->usuario();
        $proyecto = $this->proyecto($gerente);
        $this->actingAs($gerente)->post("/proyectos/{$proyecto->id}/riesgos", $this->riesgo(['descripcion' => 'Bajo', 'probabilidad' => '1', 'impacto' => '1']));
        $this->actingAs($gerente)->post("/proyectos/{$proyecto->id}/riesgos", $this->riesgo(['descripcion' => 'Alto']));
        $servicio = app(RiesgoService::class);

        $lista = $servicio->listar($proyecto->fresh());
        $this->assertSame('Alto', $lista[0]['descripcion']);

        $this->actingAs($gerente)->post("/proyectos/{$proyecto->id}/riesgos/{$lista[0]['id']}/alternar")->assertSessionHas('exito');
        $this->assertSame(0, $servicio->abiertosAltos($proyecto->fresh()));
        $this->actingAs($gerente)->post("/proyectos/{$proyecto->id}/riesgos/{$lista[0]['id']}/alternar");
        $this->assertSame(1, $servicio->abiertosAltos($proyecto->fresh()));
    }

    public function test_elimina_un_riesgo_y_el_inexistente_da_404(): void
    {
        $gerente = $this->usuario();
        $proyecto = $this->proyecto($gerente);
        $this->actingAs($gerente)->post("/proyectos/{$proyecto->id}/riesgos", $this->riesgo());
        $id = app(RiesgoService::class)->listar($proyecto->fresh())[0]['id'];

        $this->actingAs($gerente)->delete("/proyectos/{$proyecto->id}/riesgos/{$id}")->assertSessionHas('exito');
        $this->assertCount(0, app(RiesgoService::class)->listar($proyecto->fresh()));
        $this->actingAs($gerente)->delete("/proyectos/{$proyecto->id}/riesgos/{$id}")->assertNotFound();
        $this->actingAs($gerente)->post("/proyectos/{$proyecto->id}/riesgos/nada/alternar")->assertNotFound();
    }

    public function test_no_se_tocan_riesgos_de_proyectos_ajenos(): void
    {
        $g1 = $this->usuario();
        $ajeno = $this->proyecto($this->usuario());

        $this->actingAs($g1)->post("/proyectos/{$ajeno->id}/riesgos", $this->riesgo())->assertNotFound();
    }

    public function test_la_ficha_muestra_los_riesgos(): void
    {
        $gerente = $this->usuario();
        $proyecto = $this->proyecto($gerente);
        $this->actingAs($gerente)->post("/proyectos/{$proyecto->id}/riesgos", $this->riesgo());

        $this->actingAs($gerente)->get("/proyectos/{$proyecto->id}")
            ->assertOk()
            ->assertSee('Registro de riesgos')
            ->assertSee('Retraso del proveedor')
            ->assertSee('Alto (20)');
    }

    public function test_un_proyecto_cerrado_es_de_solo_lectura(): void
    {
        $gerente = $this->usuario();
        $proyecto = $this->proyecto($gerente, [
            'estado' => EstadoProyecto::Cerrado,
            'entregables' => [['id' => 'e1', 'fase' => 'inicio', 'nombre' => 'Acta', 'completado' => false]],
            'indicadores' => [['id' => 'i1', 'perspectiva' => 'financiera', 'nombre' => 'CPI', 'meta' => 1.0, 'actual' => 0.5, 'unidad' => '']],
            'riesgos' => [['id' => 'r1', 'descripcion' => 'X', 'probabilidad' => 2, 'impacto' => 2, 'respuesta' => '', 'responsable' => '', 'estado' => 'abierto']],
        ]);
        $base = "/proyectos/{$proyecto->id}";
        $actor = $this->actingAs($gerente);

        $actor->post("$base/riesgos", $this->riesgo())->assertSessionHas('error');
        $actor->post("$base/riesgos/r1/alternar")->assertSessionHas('error');
        $actor->delete("$base/riesgos/r1")->assertSessionHas('error');
        $actor->post("$base/entregables", ['fase' => 'inicio', 'nombre' => 'Nuevo'])->assertSessionHas('error');
        $actor->post("$base/entregables/e1/alternar")->assertSessionHas('error');
        $actor->post("$base/indicadores", ['perspectiva' => 'financiera', 'nombre' => 'N', 'meta' => '1', 'actual' => '1'])->assertSessionHas('error');
        $actor->put("$base/indicadores/i1", ['actual' => '1'])->assertSessionHas('error');
        $actor->delete("$base/indicadores/i1")->assertSessionHas('error');
        $actor->put("$base/dominios", ['dominios' => ['equipo' => ['nivel' => '3']]])->assertSessionHas('error');

        $fresco = $proyecto->fresh();
        $this->assertCount(1, $fresco->riesgos);
        $this->assertFalse($fresco->entregables[0]['completado']);
        $this->assertSame(0.5, $fresco->indicadores[0]['actual']);
        $this->assertSame([], $fresco->dominios);
        $actor->get($base)->assertOk()->assertSee('Proyecto archivado');
    }
}
