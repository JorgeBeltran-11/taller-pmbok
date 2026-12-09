<?php

namespace Tests\Feature;

use App\Enums\EstadoProyecto;
use App\Enums\Fase;
use App\Enums\Rol;
use App\Models\Auditoria;
use App\Models\Proyecto;
use Tests\MongoTestCase;

class ProyectoTest extends MongoTestCase
{
    /** @return array<string, mixed> */
    private function datos(string $gerenteId, array $extra = []): array
    {
        return array_merge([
            'codigo' => 'web-01',
            'nombre' => 'Sitio web',
            'descripcion' => 'Rediseño',
            'gerente_id' => $gerenteId,
            'fecha_inicio' => '2026-02-01',
            'fecha_fin' => '2026-08-01',
            'presupuesto' => '5000',
            'costo_real' => '100',
        ], $extra);
    }

    public function test_el_superadmin_crea_un_proyecto_en_fase_inicio(): void
    {
        $super = $this->usuario(Rol::Superadmin);
        $gerente = $this->usuario();

        $respuesta = $this->actingAs($super)->post('/proyectos', $this->datos($gerente->id));

        $proyecto = Proyecto::query()->where('codigo', 'WEB-01')->first();
        $this->assertNotNull($proyecto);
        $respuesta->assertRedirect("/proyectos/{$proyecto->id}");
        $this->assertSame(Fase::Inicio, $proyecto->fase);
        $this->assertSame(EstadoProyecto::Activo, $proyecto->estado);
        $this->assertSame(5000.0, $proyecto->presupuesto);
        $this->assertSame(1, Auditoria::query()->where('entidad', 'proyecto')->count());
    }

    public function test_el_administrador_no_puede_crear_proyectos(): void
    {
        $gerente = $this->usuario();

        $this->actingAs($gerente)->get('/proyectos/nuevo')->assertForbidden();
        $this->actingAs($gerente)->post('/proyectos', $this->datos($gerente->id))->assertForbidden();
        $this->assertSame(0, Proyecto::query()->count());
    }

    public function test_el_formulario_de_creacion_lista_a_los_gerentes_activos(): void
    {
        $super = $this->usuario(Rol::Superadmin);
        $this->usuario(Rol::Administrador, ['name' => 'Gerente Activo']);
        $this->usuario(Rol::Administrador, ['name' => 'Gerente Inactivo', 'activo' => false]);

        $this->actingAs($super)->get('/proyectos/nuevo')
            ->assertOk()
            ->assertSee('Gerente Activo')
            ->assertDontSee('Gerente Inactivo');
    }

    public function test_valida_los_datos_del_proyecto(): void
    {
        $super = $this->usuario(Rol::Superadmin);

        $this->actingAs($super)->post('/proyectos', [])
            ->assertSessionHasErrors(['codigo', 'nombre', 'gerente_id', 'presupuesto']);

        $this->actingAs($super)->post('/proyectos', $this->datos($super->id))
            ->assertSessionHasErrors('gerente_id');

        $gerente = $this->usuario();
        $this->actingAs($super)->post('/proyectos', $this->datos($gerente->id, ['fecha_fin' => '2025-01-01']))
            ->assertSessionHasErrors('fecha_fin');
        $this->actingAs($super)->post('/proyectos', $this->datos($gerente->id, ['presupuesto' => '-5']))
            ->assertSessionHasErrors('presupuesto');
    }

    public function test_no_permite_codigos_duplicados(): void
    {
        $super = $this->usuario(Rol::Superadmin);
        $gerente = $this->usuario();
        $this->proyecto($gerente, ['codigo' => 'WEB-01']);

        $this->actingAs($super)->post('/proyectos', $this->datos($gerente->id))
            ->assertSessionHasErrors('codigo');
    }

    public function test_el_superadmin_edita_un_proyecto_conservando_su_codigo(): void
    {
        $super = $this->usuario(Rol::Superadmin);
        $gerente = $this->usuario();
        $proyecto = $this->proyecto($gerente, ['codigo' => 'WEB-01']);

        $this->actingAs($super)->get("/proyectos/{$proyecto->id}/editar")->assertOk()->assertSee('Editar proyecto');

        $this->actingAs($super)
            ->put("/proyectos/{$proyecto->id}", $this->datos($gerente->id, ['nombre' => 'Nuevo nombre', 'estado' => 'pausado']))
            ->assertRedirect("/proyectos/{$proyecto->id}");

        $proyecto->refresh();
        $this->assertSame('Nuevo nombre', $proyecto->nombre);
        $this->assertSame(EstadoProyecto::Pausado, $proyecto->estado);
    }

    public function test_el_administrador_solo_ve_sus_proyectos_y_los_ajenos_dan_404(): void
    {
        $g1 = $this->usuario();
        $g2 = $this->usuario();
        $mio = $this->proyecto($g1, ['nombre' => 'Proyecto mío']);
        $ajeno = $this->proyecto($g2, ['nombre' => 'Proyecto ajeno']);

        $this->actingAs($g1)->get('/proyectos')->assertOk()->assertSee('Proyecto mío')->assertDontSee('Proyecto ajeno');
        $this->actingAs($g1)->get("/proyectos/{$mio->id}")->assertOk();
        $this->actingAs($g1)->get("/proyectos/{$ajeno->id}")->assertNotFound();
        $this->actingAs($g1)->post("/proyectos/{$ajeno->id}/fase/solicitar")->assertNotFound();
        $this->actingAs($g1)->get('/proyectos/no-existe')->assertNotFound();
    }

    public function test_el_superadmin_ve_todos_los_proyectos(): void
    {
        $super = $this->usuario(Rol::Superadmin);
        $this->proyecto($this->usuario(), ['nombre' => 'Uno']);
        $this->proyecto($this->usuario(), ['nombre' => 'Dos']);

        $this->actingAs($super)->get('/proyectos')->assertOk()->assertSee('Uno')->assertSee('Dos');
    }

    public function test_el_superadmin_elimina_un_proyecto(): void
    {
        $super = $this->usuario(Rol::Superadmin);
        $proyecto = $this->proyecto($this->usuario());

        $this->actingAs($super)->delete("/proyectos/{$proyecto->id}")->assertRedirect('/proyectos');

        $this->assertSame(0, Proyecto::query()->count());
        $this->assertSame(1, Auditoria::query()->where('accion', 'eliminar')->count());
    }

    public function test_el_administrador_no_puede_eliminar(): void
    {
        $gerente = $this->usuario();
        $proyecto = $this->proyecto($gerente);

        $this->actingAs($gerente)->delete("/proyectos/{$proyecto->id}")->assertForbidden();
        $this->assertSame(1, Proyecto::query()->count());
    }

    public function test_avanza_y_retrocede_de_fase_registrando_auditoria(): void
    {
        $gerente = $this->usuario(Rol::Superadmin);
        $proyecto = $this->proyecto($gerente);

        $this->actingAs($gerente)->post("/proyectos/{$proyecto->id}/fase/avanzar")->assertSessionHas('exito');
        $this->assertSame(Fase::Planificacion, $proyecto->fresh()->fase);

        $this->actingAs($gerente)->post("/proyectos/{$proyecto->id}/fase/retroceder", ['comentario' => 'Corrección de fase'])->assertSessionHas('exito');
        $this->assertSame(Fase::Inicio, $proyecto->fresh()->fase);
        $this->assertSame(2, Auditoria::query()->count());
    }

    public function test_no_se_puede_retroceder_desde_inicio_ni_avanzar_desde_cierre(): void
    {
        $gerente = $this->usuario(Rol::Superadmin);
        $inicio = $this->proyecto($gerente);
        $cierre = $this->proyecto($gerente, ['fase' => Fase::Cierre]);

        $this->actingAs($gerente)->post("/proyectos/{$inicio->id}/fase/retroceder", ['comentario' => 'Corrección de fase'])->assertSessionHas('error');
        $this->actingAs($gerente)->post("/proyectos/{$cierre->id}/fase/avanzar")->assertSessionHas('error');
        $this->assertSame(Fase::Inicio, $inicio->fresh()->fase);
        $this->assertSame(Fase::Cierre, $cierre->fresh()->fase);
    }

    public function test_un_proyecto_cerrado_no_cambia_de_fase(): void
    {
        $gerente = $this->usuario(Rol::Superadmin);
        $proyecto = $this->proyecto($gerente, ['estado' => EstadoProyecto::Cerrado]);

        $this->actingAs($gerente)->post("/proyectos/{$proyecto->id}/fase/avanzar")->assertSessionHas('error');
        $this->actingAs($gerente)->post("/proyectos/{$proyecto->id}/fase/retroceder", ['comentario' => 'Corrección de fase'])->assertSessionHas('error');
        $this->assertSame(Fase::Inicio, $proyecto->fresh()->fase);
    }

    public function test_guarda_la_evaluacion_de_dominios(): void
    {
        $gerente = $this->usuario();
        $proyecto = $this->proyecto($gerente);

        $this->actingAs($gerente)->put("/proyectos/{$proyecto->id}/dominios", [
            'dominios' => [
                'interesados' => ['nivel' => '4', 'nota' => 'Buena comunicación'],
                'equipo' => ['nivel' => '', 'nota' => ''],
                'entrega' => ['nivel' => '2', 'nota' => ''],
            ],
        ])->assertSessionHas('exito');

        $dominios = $proyecto->fresh()->dominios;
        $this->assertSame(4, $dominios['interesados']['nivel']);
        $this->assertSame('Buena comunicación', $dominios['interesados']['nota']);
        $this->assertSame(2, $dominios['entrega']['nivel']);
        $this->assertArrayNotHasKey('equipo', $dominios);
    }

    public function test_rechaza_niveles_de_dominio_fuera_de_rango(): void
    {
        $gerente = $this->usuario();
        $proyecto = $this->proyecto($gerente);

        $this->actingAs($gerente)->put("/proyectos/{$proyecto->id}/dominios", [
            'dominios' => ['equipo' => ['nivel' => '9']],
        ])->assertSessionHasErrors('dominios.equipo.nivel');
    }

    public function test_la_ficha_del_proyecto_muestra_fases_y_dominios(): void
    {
        $gerente = $this->usuario(Rol::Administrador, ['name' => 'Laura Gómez']);
        $proyecto = $this->proyecto($gerente, ['nombre' => 'Ficha']);

        $this->actingAs($gerente)->get("/proyectos/{$proyecto->id}")
            ->assertOk()
            ->assertSee('Ficha')
            ->assertSee('Laura Gómez')
            ->assertSee('Dominios de desempeño PMBOK 7')
            ->assertSee('Monitoreo y control');
    }

    public function test_el_administrador_no_cambia_de_fase_directamente(): void
    {
        $gerente = $this->usuario();
        $proyecto = $this->proyecto($gerente);

        $this->actingAs($gerente)->post("/proyectos/{$proyecto->id}/fase/avanzar")->assertForbidden();
        $this->actingAs($gerente)->post("/proyectos/{$proyecto->id}/fase/retroceder")->assertForbidden();
        $this->assertSame(Fase::Inicio, $proyecto->fresh()->fase);
    }

    public function test_no_avanza_si_faltan_entregables_de_la_fase_actual(): void
    {
        $super = $this->usuario(Rol::Superadmin);
        $proyecto = $this->proyecto($this->usuario(), ['entregables' => [
            ['id' => 'e1', 'fase' => 'inicio', 'nombre' => 'Acta', 'completado' => false],
        ]]);

        $this->actingAs($super)->post("/proyectos/{$proyecto->id}/fase/avanzar")->assertSessionHas('error');
        $this->assertSame(Fase::Inicio, $proyecto->fresh()->fase);
    }

    public function test_los_proyectos_nuevos_traen_entregables_por_fase(): void
    {
        $super = $this->usuario(Rol::Superadmin);
        $gerente = $this->usuario();

        $this->actingAs($super)->post('/proyectos', $this->datos($gerente->id));

        $proyecto = Proyecto::query()->where('codigo', 'WEB-01')->first();
        $this->assertNotNull($proyecto);
        $this->assertGreaterThanOrEqual(5, count($proyecto->entregables));
        $this->assertSame('inicio', $proyecto->entregables[0]['fase']);
    }
}
