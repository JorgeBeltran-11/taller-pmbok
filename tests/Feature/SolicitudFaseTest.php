<?php

namespace Tests\Feature;

use App\Enums\EstadoSolicitud;
use App\Enums\Fase;
use App\Enums\Rol;
use App\Models\SolicitudFase;
use Tests\MongoTestCase;

class SolicitudFaseTest extends MongoTestCase
{
    public function test_el_administrador_solicita_el_paso_de_fase(): void
    {
        $gerente = $this->usuario();
        $proyecto = $this->proyecto($gerente);

        $this->actingAs($gerente)->post("/proyectos/{$proyecto->id}/fase/solicitar")->assertSessionHas('exito');

        $solicitud = SolicitudFase::query()->first();
        $this->assertNotNull($solicitud);
        $this->assertSame(EstadoSolicitud::Pendiente, $solicitud->estado);
        $this->assertSame(Fase::Planificacion, $solicitud->fase_destino);
        $this->assertSame(Fase::Inicio, $proyecto->fresh()->fase);
    }

    public function test_no_permite_dos_solicitudes_pendientes_del_mismo_proyecto(): void
    {
        $gerente = $this->usuario();
        $proyecto = $this->proyecto($gerente);

        $this->actingAs($gerente)->post("/proyectos/{$proyecto->id}/fase/solicitar");
        $this->actingAs($gerente)->post("/proyectos/{$proyecto->id}/fase/solicitar")->assertSessionHas('error');

        $this->assertSame(1, SolicitudFase::query()->count());
        $this->actingAs($gerente)->get("/proyectos/{$proyecto->id}")->assertSee('solicitud pendiente');
    }

    public function test_no_solicita_si_faltan_entregables(): void
    {
        $gerente = $this->usuario();
        $proyecto = $this->proyecto($gerente, ['entregables' => [
            ['id' => 'e1', 'fase' => 'inicio', 'nombre' => 'Acta', 'completado' => false],
        ]]);

        $this->actingAs($gerente)->post("/proyectos/{$proyecto->id}/fase/solicitar")->assertSessionHas('error');
        $this->assertSame(0, SolicitudFase::query()->count());
    }

    public function test_el_superadmin_aprueba_y_el_proyecto_avanza(): void
    {
        $super = $this->usuario(Rol::Superadmin);
        $gerente = $this->usuario();
        $proyecto = $this->proyecto($gerente);
        $this->actingAs($gerente)->post("/proyectos/{$proyecto->id}/fase/solicitar");
        $solicitud = SolicitudFase::query()->firstOrFail();

        $this->actingAs($super)->get('/solicitudes')->assertOk()->assertSee($proyecto->codigo);
        $this->actingAs($super)->post("/solicitudes/{$solicitud->id}/aprobar", ['comentario' => 'Entregables revisados'])->assertSessionHas('exito');

        $this->assertSame(Fase::Planificacion, $proyecto->fresh()->fase);
        $this->assertSame(EstadoSolicitud::Aprobada, $solicitud->fresh()->estado);
        $this->actingAs($super)->post("/solicitudes/{$solicitud->id}/aprobar", ['comentario' => 'Entregables revisados'])->assertSessionHas('error');
    }

    public function test_el_superadmin_rechaza_con_un_motivo(): void
    {
        $super = $this->usuario(Rol::Superadmin);
        $gerente = $this->usuario();
        $proyecto = $this->proyecto($gerente);
        $this->actingAs($gerente)->post("/proyectos/{$proyecto->id}/fase/solicitar");
        $solicitud = SolicitudFase::query()->firstOrFail();

        $this->actingAs($super)->post("/solicitudes/{$solicitud->id}/rechazar", ['comentario' => 'Falta el acta firmada'])
            ->assertSessionHas('exito');

        $this->assertSame(EstadoSolicitud::Rechazada, $solicitud->fresh()->estado);
        $this->assertSame(Fase::Inicio, $proyecto->fresh()->fase);
        $this->actingAs($super)->get('/solicitudes')->assertSee('Falta el acta firmada');
        $this->actingAs($super)->post("/solicitudes/{$solicitud->id}/rechazar", ['comentario' => 'Otro motivo'])->assertSessionHas('error');
    }

    public function test_no_aprueba_si_el_proyecto_ya_cambio_de_fase(): void
    {
        $super = $this->usuario(Rol::Superadmin);
        $gerente = $this->usuario();
        $proyecto = $this->proyecto($gerente);
        $this->actingAs($gerente)->post("/proyectos/{$proyecto->id}/fase/solicitar");
        $solicitud = SolicitudFase::query()->firstOrFail();
        $this->actingAs($super)->post("/proyectos/{$proyecto->id}/fase/avanzar");

        $this->actingAs($super)->post("/solicitudes/{$solicitud->id}/aprobar", ['comentario' => 'Entregables revisados'])->assertSessionHas('error');
        $this->assertSame(EstadoSolicitud::Pendiente, $solicitud->fresh()->estado);
    }

    public function test_el_administrador_no_accede_a_las_solicitudes(): void
    {
        $gerente = $this->usuario();

        $this->actingAs($gerente)->get('/solicitudes')->assertForbidden();
        $this->actingAs($gerente)->post('/solicitudes/x/aprobar')->assertForbidden();
        $this->actingAs($gerente)->post('/solicitudes/x/rechazar')->assertForbidden();
    }

    public function test_el_panel_del_superadmin_cuenta_las_solicitudes_pendientes(): void
    {
        $super = $this->usuario(Rol::Superadmin);
        $gerente = $this->usuario();
        $proyecto = $this->proyecto($gerente);
        $this->actingAs($gerente)->post("/proyectos/{$proyecto->id}/fase/solicitar");

        $this->actingAs($super)->get('/panel')->assertOk()->assertSee('Solicitudes pendientes');
        $this->actingAs($gerente)->get('/panel')->assertOk()->assertDontSee('Solicitudes pendientes');
    }

    public function test_la_aprobacion_registra_responsable_fecha_y_comentario(): void
    {
        $super = $this->usuario(Rol::Superadmin, ['name' => 'Jorge Beltran']);
        $gerente = $this->usuario();
        $proyecto = $this->proyecto($gerente);
        $this->actingAs($gerente)->post("/proyectos/{$proyecto->id}/fase/solicitar");
        $solicitud = SolicitudFase::query()->firstOrFail();

        $this->actingAs($super)->post("/solicitudes/{$solicitud->id}/aprobar", ['comentario' => 'Acta firmada por el sponsor'])
            ->assertSessionHas('exito');

        $solicitud = $solicitud->fresh();
        $this->assertSame('Jorge Beltran', $solicitud->resuelto_por);
        $this->assertNotEmpty($solicitud->resuelto_en);
        $this->assertSame('Acta firmada por el sponsor', $solicitud->comentario);
        $this->actingAs($super)->get('/solicitudes')
            ->assertSee('por Jorge Beltran')
            ->assertSee('Acta firmada por el sponsor');
    }
}
