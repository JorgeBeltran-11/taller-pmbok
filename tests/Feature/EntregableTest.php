<?php

namespace Tests\Feature;

use App\Enums\Fase;
use App\Enums\Rol;
use Tests\MongoTestCase;

class EntregableTest extends MongoTestCase
{
    /** @return array<int, array<string, mixed>> */
    private function entregables(): array
    {
        return [
            ['id' => 'e1', 'fase' => 'inicio', 'nombre' => 'Acta de constitución', 'completado' => false],
            ['id' => 'e2', 'fase' => 'planificacion', 'nombre' => 'Plan del proyecto', 'completado' => false],
        ];
    }

    public function test_marca_y_reabre_un_entregable(): void
    {
        $gerente = $this->usuario();
        $proyecto = $this->proyecto($gerente, ['entregables' => $this->entregables()]);

        $this->actingAs($gerente)->post("/proyectos/{$proyecto->id}/entregables/e1/alternar")->assertSessionHas('exito');
        $this->assertTrue($proyecto->fresh()->entregables[0]['completado']);

        $this->actingAs($gerente)->post("/proyectos/{$proyecto->id}/entregables/e1/alternar")->assertSessionHas('exito');
        $this->assertFalse($proyecto->fresh()->entregables[0]['completado']);
    }

    public function test_un_entregable_inexistente_da_404(): void
    {
        $gerente = $this->usuario();
        $proyecto = $this->proyecto($gerente, ['entregables' => $this->entregables()]);

        $this->actingAs($gerente)->post("/proyectos/{$proyecto->id}/entregables/nada/alternar")->assertNotFound();
    }

    public function test_agrega_un_entregable(): void
    {
        $gerente = $this->usuario();
        $proyecto = $this->proyecto($gerente, ['entregables' => $this->entregables()]);

        $this->actingAs($gerente)->post("/proyectos/{$proyecto->id}/entregables", ['fase' => 'cierre', 'nombre' => 'Manual de usuario'])
            ->assertSessionHas('exito');

        $entregables = $proyecto->fresh()->entregables;
        $this->assertCount(3, $entregables);
        $this->assertSame('cierre', $entregables[2]['fase']);
        $this->assertFalse($entregables[2]['completado']);
    }

    public function test_valida_el_entregable_nuevo(): void
    {
        $gerente = $this->usuario();
        $proyecto = $this->proyecto($gerente);

        $this->actingAs($gerente)->post("/proyectos/{$proyecto->id}/entregables", [])->assertSessionHasErrors(['fase', 'nombre']);
    }

    public function test_no_se_tocan_entregables_ajenos(): void
    {
        $g1 = $this->usuario();
        $ajeno = $this->proyecto($this->usuario(), ['entregables' => $this->entregables()]);

        $this->actingAs($g1)->post("/proyectos/{$ajeno->id}/entregables/e1/alternar")->assertNotFound();
        $this->actingAs($g1)->post("/proyectos/{$ajeno->id}/entregables", ['fase' => 'inicio', 'nombre' => 'X'])->assertNotFound();
    }

    public function test_la_ficha_muestra_entregables_y_valor_ganado(): void
    {
        $gerente = $this->usuario();
        $proyecto = $this->proyecto($gerente, [
            'entregables' => $this->entregables(),
            'presupuesto' => 1000.0,
            'costo_real' => 500.0,
            'avance_planificado' => 50.0,
            'avance_real' => 60.0,
        ]);

        $this->actingAs($gerente)->get("/proyectos/{$proyecto->id}")
            ->assertOk()
            ->assertSee('Acta de constitución')
            ->assertSee('Valor ganado (EVM)')
            ->assertSee('1.2');
        $this->assertSame(Fase::Inicio, $proyecto->fresh()->fase);
    }

    public function test_el_superadmin_ve_los_botones_de_cambio_directo(): void
    {
        $super = $this->usuario(Rol::Superadmin);
        $proyecto = $this->proyecto($this->usuario());

        $this->actingAs($super)->get("/proyectos/{$proyecto->id}")->assertOk()->assertSee('Avanzar de fase');
    }
}
