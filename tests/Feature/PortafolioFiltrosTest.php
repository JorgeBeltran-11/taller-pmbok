<?php

namespace Tests\Feature;

use App\Enums\EstadoProyecto;
use App\Enums\Fase;
use App\Enums\Rol;
use Tests\MongoTestCase;

/**
 * Spec 003: filtros del portafolio por fase, gerente y estado.
 */
class PortafolioFiltrosTest extends MongoTestCase
{
    public function test_el_superadmin_filtra_por_fase(): void
    {
        $super = $this->usuario(Rol::Superadmin);
        $gerente = $this->usuario();
        $this->proyecto($gerente, ['codigo' => 'INI-1', 'fase' => Fase::Inicio]);
        $this->proyecto($gerente, ['codigo' => 'PLA-1', 'fase' => Fase::Planificacion]);

        $this->actingAs($super)->get('/proyectos?fase=planificacion')
            ->assertOk()
            ->assertSee('PLA-1')
            ->assertDontSee('INI-1');
    }

    public function test_el_superadmin_filtra_por_estado(): void
    {
        $super = $this->usuario(Rol::Superadmin);
        $gerente = $this->usuario();
        $this->proyecto($gerente, ['codigo' => 'ACT-1', 'estado' => EstadoProyecto::Activo]);
        $this->proyecto($gerente, ['codigo' => 'PAU-1', 'estado' => EstadoProyecto::Pausado]);

        $this->actingAs($super)->get('/proyectos?estado=pausado')
            ->assertOk()
            ->assertSee('PAU-1')
            ->assertDontSee('ACT-1');
    }

    public function test_el_superadmin_filtra_por_gerente(): void
    {
        $super = $this->usuario(Rol::Superadmin);
        $ana = $this->usuario(Rol::Administrador, ['name' => 'Ana']);
        $luis = $this->usuario(Rol::Administrador, ['name' => 'Luis']);
        $this->proyecto($ana, ['codigo' => 'ANA-1']);
        $this->proyecto($luis, ['codigo' => 'LUI-1']);

        $this->actingAs($super)->get("/proyectos?gerente={$luis->id}")
            ->assertOk()
            ->assertSee('LUI-1')
            ->assertDontSee('ANA-1');
    }

    public function test_los_filtros_se_combinan(): void
    {
        $super = $this->usuario(Rol::Superadmin);
        $gerente = $this->usuario();
        $this->proyecto($gerente, ['codigo' => 'OK-1', 'fase' => Fase::Ejecucion, 'estado' => EstadoProyecto::Activo]);
        $this->proyecto($gerente, ['codigo' => 'NO-1', 'fase' => Fase::Ejecucion, 'estado' => EstadoProyecto::Pausado]);
        $this->proyecto($gerente, ['codigo' => 'NO-2', 'fase' => Fase::Inicio, 'estado' => EstadoProyecto::Activo]);

        $this->actingAs($super)->get("/proyectos?fase=ejecucion&estado=activo&gerente={$gerente->id}")
            ->assertOk()
            ->assertSee('OK-1')
            ->assertDontSee('NO-1')
            ->assertDontSee('NO-2')
            ->assertSee('1 proyecto');
    }

    public function test_el_gerente_no_ve_proyectos_ajenos_aunque_filtre_por_otro_gerente(): void
    {
        $ana = $this->usuario(Rol::Administrador, ['name' => 'Ana']);
        $luis = $this->usuario(Rol::Administrador, ['name' => 'Luis']);
        $this->proyecto($ana, ['codigo' => 'ANA-1']);
        $this->proyecto($luis, ['codigo' => 'LUI-1']);

        $this->actingAs($ana)->get("/proyectos?gerente={$luis->id}")
            ->assertOk()
            ->assertSee('ANA-1')
            ->assertDontSee('LUI-1');
    }

    public function test_el_filtro_de_gerente_solo_se_muestra_al_superadmin(): void
    {
        $super = $this->usuario(Rol::Superadmin);
        $gerente = $this->usuario();

        $this->actingAs($super)->get('/proyectos')->assertOk()->assertSee('id="filtro-gerente"', false);
        $this->actingAs($gerente)->get('/proyectos')->assertOk()->assertDontSee('id="filtro-gerente"', false);
    }

    public function test_sin_resultados_muestra_un_estado_vacio_con_quitar_filtros(): void
    {
        $super = $this->usuario(Rol::Superadmin);
        $gerente = $this->usuario();
        $this->proyecto($gerente, ['fase' => Fase::Inicio]);

        $this->actingAs($super)->get('/proyectos?fase=cierre')
            ->assertOk()
            ->assertSee('Ningún proyecto coincide con los filtros')
            ->assertSee('Quitar filtros');
    }

    public function test_rechaza_valores_de_filtro_invalidos(): void
    {
        $super = $this->usuario(Rol::Superadmin);

        $this->actingAs($super)->get('/proyectos?fase=inventada')->assertSessionHasErrors('fase');
        $this->actingAs($super)->get('/proyectos?estado=inventado')->assertSessionHasErrors('estado');
    }

    public function test_los_filtros_elegidos_quedan_seleccionados(): void
    {
        $super = $this->usuario(Rol::Superadmin);

        $this->actingAs($super)->get('/proyectos?fase=monitoreo')
            ->assertOk()
            ->assertSee('<option value="monitoreo" selected>', false);
    }
}
