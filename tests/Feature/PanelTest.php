<?php

namespace Tests\Feature;

use App\Enums\Fase;
use App\Enums\Rol;
use Tests\MongoTestCase;

class PanelTest extends MongoTestCase
{
    public function test_el_panel_resume_todo_el_portafolio_al_superadmin(): void
    {
        $super = $this->usuario(Rol::Superadmin);
        $g1 = $this->usuario();
        $g2 = $this->usuario();
        $this->proyecto($g1, ['nombre' => 'Alfa', 'fase' => Fase::Ejecucion]);
        $this->proyecto($g2, ['nombre' => 'Beta']);

        $this->actingAs($super)->get('/panel')
            ->assertOk()
            ->assertSee('todo el portafolio')
            ->assertSee('Alfa')
            ->assertSee('Beta');
    }

    public function test_el_panel_del_administrador_solo_muestra_lo_suyo(): void
    {
        $g1 = $this->usuario();
        $g2 = $this->usuario();
        $this->proyecto($g1, ['nombre' => 'Mio']);
        $this->proyecto($g2, ['nombre' => 'Ajeno']);

        $this->actingAs($g1)->get('/panel')
            ->assertOk()
            ->assertSee('Mio')
            ->assertDontSee('Ajeno');
    }

    public function test_el_panel_sin_proyectos_muestra_un_mensaje(): void
    {
        $this->actingAs($this->usuario())->get('/panel')->assertOk()->assertSee('Todavía no hay proyectos');
    }
}
