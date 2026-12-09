<?php

namespace Tests\Feature;

use App\Enums\Rol;
use Tests\MongoTestCase;

class CmiTest extends MongoTestCase
{
    /** @return array<string, string> */
    private function indicador(array $extra = []): array
    {
        return array_merge([
            'perspectiva' => 'financiera',
            'nombre' => 'Costo dentro del plan',
            'meta' => '100',
            'actual' => '80',
            'unidad' => '%',
        ], $extra);
    }

    public function test_agrega_un_indicador_a_su_proyecto(): void
    {
        $gerente = $this->usuario();
        $proyecto = $this->proyecto($gerente);

        $this->actingAs($gerente)->post("/proyectos/{$proyecto->id}/indicadores", $this->indicador())
            ->assertSessionHas('exito');

        $indicadores = $proyecto->fresh()->indicadores;
        $this->assertCount(1, $indicadores);
        $this->assertSame('Costo dentro del plan', $indicadores[0]['nombre']);
        $this->assertSame(80.0, $indicadores[0]['actual']);
        $this->assertNotEmpty($indicadores[0]['id']);
    }

    public function test_valida_el_indicador(): void
    {
        $gerente = $this->usuario();
        $proyecto = $this->proyecto($gerente);

        $this->actingAs($gerente)->post("/proyectos/{$proyecto->id}/indicadores", [])
            ->assertSessionHasErrors(['perspectiva', 'nombre', 'meta', 'actual']);
        $this->actingAs($gerente)->post("/proyectos/{$proyecto->id}/indicadores", $this->indicador(['meta' => '0']))
            ->assertSessionHasErrors('meta');
        $this->assertCount(0, $proyecto->fresh()->indicadores);
    }

    public function test_actualiza_el_valor_actual(): void
    {
        $gerente = $this->usuario();
        $proyecto = $this->proyecto($gerente);
        $this->actingAs($gerente)->post("/proyectos/{$proyecto->id}/indicadores", $this->indicador());
        $id = $proyecto->fresh()->indicadores[0]['id'];

        $this->actingAs($gerente)->put("/proyectos/{$proyecto->id}/indicadores/{$id}", ['actual' => '95'])
            ->assertSessionHas('exito');

        $this->assertSame(95.0, $proyecto->fresh()->indicadores[0]['actual']);
    }

    public function test_actualizar_un_indicador_inexistente_da_404_y_valida_el_valor(): void
    {
        $gerente = $this->usuario();
        $proyecto = $this->proyecto($gerente);

        $this->actingAs($gerente)->put("/proyectos/{$proyecto->id}/indicadores/nada", ['actual' => '5'])->assertNotFound();
        $this->actingAs($gerente)->put("/proyectos/{$proyecto->id}/indicadores/nada", ['actual' => 'x'])
            ->assertSessionHasErrors('actual');
    }

    public function test_elimina_un_indicador(): void
    {
        $gerente = $this->usuario();
        $proyecto = $this->proyecto($gerente);
        $this->actingAs($gerente)->post("/proyectos/{$proyecto->id}/indicadores", $this->indicador());
        $id = $proyecto->fresh()->indicadores[0]['id'];

        $this->actingAs($gerente)->delete("/proyectos/{$proyecto->id}/indicadores/{$id}")->assertSessionHas('exito');
        $this->assertCount(0, $proyecto->fresh()->indicadores);

        $this->actingAs($gerente)->delete("/proyectos/{$proyecto->id}/indicadores/{$id}")->assertNotFound();
    }

    public function test_no_se_puede_tocar_indicadores_de_proyectos_ajenos(): void
    {
        $g1 = $this->usuario();
        $g2 = $this->usuario();
        $ajeno = $this->proyecto($g2);

        $this->actingAs($g1)->post("/proyectos/{$ajeno->id}/indicadores", $this->indicador())->assertNotFound();
        $this->assertCount(0, $ajeno->fresh()->indicadores);
    }

    public function test_el_cuadro_de_mando_calcula_cumplimiento_y_semaforo(): void
    {
        $gerente = $this->usuario();
        $proyecto = $this->proyecto($gerente, ['nombre' => 'Con CMI']);
        $this->actingAs($gerente)->post("/proyectos/{$proyecto->id}/indicadores", $this->indicador(['actual' => '95']));
        $this->actingAs($gerente)->post("/proyectos/{$proyecto->id}/indicadores", $this->indicador([
            'perspectiva' => 'clientes', 'nombre' => 'Satisfacción', 'actual' => '30',
        ]));

        $this->actingAs($gerente)->get('/cmi')
            ->assertOk()
            ->assertSee('Con CMI')
            ->assertSee('95 %')
            ->assertSee('insignia--verde', false)
            ->assertSee('insignia--rojo', false);
    }

    public function test_el_cuadro_de_mando_sin_indicadores_muestra_un_aviso(): void
    {
        $gerente = $this->usuario();
        $this->proyecto($gerente);

        $this->actingAs($gerente)->get('/cmi')->assertOk()->assertSee('Sin indicadores definidos');
    }

    public function test_el_cuadro_de_mando_del_superadmin_incluye_todos_los_proyectos(): void
    {
        $super = $this->usuario(Rol::Superadmin);
        $this->proyecto($this->usuario(), ['nombre' => 'Visible para PMO']);

        $this->actingAs($super)->get('/cmi')->assertOk()->assertSee('Visible para PMO');
    }

    public function test_exporta_los_indicadores_a_csv_para_excel(): void
    {
        $gerente = $this->usuario();
        $proyecto = $this->proyecto($gerente, ['codigo' => 'EXP-1', 'nombre' => 'Proyecto exportado']);
        $this->actingAs($gerente)->post("/proyectos/{$proyecto->id}/indicadores", $this->indicador(['actual' => '50']));
        $this->proyecto($this->usuario(), ['codigo' => 'AJENO-1']);

        $respuesta = $this->actingAs($gerente)->get('/cmi/exportar');

        $respuesta->assertOk()->assertDownload('cmi-portafolio.csv');
        $contenido = $respuesta->streamedContent();
        $this->assertStringStartsWith("\xEF\xBB\xBF", $contenido);
        $this->assertStringContainsString('Código;Proyecto;Fase', $contenido);
        $this->assertStringContainsString('EXP-1;"Proyecto exportado"', $contenido);
        $this->assertStringContainsString('Financiera;"Costo dentro del plan"', $contenido);
        $this->assertStringNotContainsString('AJENO-1', $contenido);
    }

    public function test_la_pagina_del_cmi_ofrece_exportar_e_imprimir(): void
    {
        $this->actingAs($this->usuario())->get('/cmi')
            ->assertOk()
            ->assertSee('Exportar a Excel')
            ->assertSee('Exportar a PDF')
            ->assertSee('Imprimir')
            ->assertSee('grafica-cmi', false);
    }
}
