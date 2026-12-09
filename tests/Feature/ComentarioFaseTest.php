<?php

namespace Tests\Feature;

use App\Enums\EstadoSolicitud;
use App\Enums\Fase;
use App\Enums\Rol;
use App\Models\Auditoria;
use App\Models\SolicitudFase;
use App\Services\ProyectoService;
use App\Services\SolicitudFaseService;
use DomainException;
use Tests\MongoTestCase;

/**
 * Spec 003: comentario obligatorio al aprobar, rechazar o retroceder una fase.
 */
class ComentarioFaseTest extends MongoTestCase
{
    private function solicitudPendiente(): SolicitudFase
    {
        $gerente = $this->usuario();
        $proyecto = $this->proyecto($gerente);
        $this->actingAs($gerente)->post("/proyectos/{$proyecto->id}/fase/solicitar");

        return SolicitudFase::query()->firstOrFail();
    }

    public function test_no_se_aprueba_sin_comentario(): void
    {
        $super = $this->usuario(Rol::Superadmin);
        $solicitud = $this->solicitudPendiente();

        $this->actingAs($super)->post("/solicitudes/{$solicitud->id}/aprobar")->assertSessionHasErrors('comentario');
        $this->actingAs($super)->post("/solicitudes/{$solicitud->id}/aprobar", ['comentario' => '   '])->assertSessionHasErrors('comentario');

        $this->assertSame(EstadoSolicitud::Pendiente, $solicitud->fresh()->estado);
    }

    public function test_no_se_rechaza_sin_motivo(): void
    {
        $super = $this->usuario(Rol::Superadmin);
        $solicitud = $this->solicitudPendiente();

        $this->actingAs($super)->post("/solicitudes/{$solicitud->id}/rechazar")->assertSessionHasErrors('comentario');

        $this->assertSame(EstadoSolicitud::Pendiente, $solicitud->fresh()->estado);
    }

    public function test_el_comentario_tiene_longitud_minima_y_maxima(): void
    {
        $super = $this->usuario(Rol::Superadmin);
        $solicitud = $this->solicitudPendiente();

        $this->actingAs($super)->post("/solicitudes/{$solicitud->id}/aprobar", ['comentario' => 'ok'])->assertSessionHasErrors('comentario');
        $this->actingAs($super)->post("/solicitudes/{$solicitud->id}/aprobar", ['comentario' => str_repeat('a', 301)])->assertSessionHasErrors('comentario');
    }

    public function test_no_se_retrocede_sin_justificacion(): void
    {
        $super = $this->usuario(Rol::Superadmin);
        $proyecto = $this->proyecto($super, ['fase' => Fase::Planificacion]);

        $this->actingAs($super)->post("/proyectos/{$proyecto->id}/fase/retroceder")->assertSessionHasErrors('comentario');

        $this->assertSame(Fase::Planificacion, $proyecto->fresh()->fase);
    }

    public function test_el_retroceso_guarda_la_justificacion_en_la_auditoria(): void
    {
        $super = $this->usuario(Rol::Superadmin);
        $proyecto = $this->proyecto($super, ['fase' => Fase::Planificacion]);

        $this->actingAs($super)->post("/proyectos/{$proyecto->id}/fase/retroceder", ['comentario' => 'El acta no estaba firmada'])
            ->assertSessionHas('exito');

        $this->assertSame(Fase::Inicio, $proyecto->fresh()->fase);
        $registro = Auditoria::query()->where('entidad', 'proyecto')->first();
        $this->assertNotNull($registro);
        $this->assertStringContainsString('El acta no estaba firmada', (string) $registro->detalle);
    }

    public function test_la_ficha_pide_la_justificacion_para_retroceder(): void
    {
        $super = $this->usuario(Rol::Superadmin);
        $proyecto = $this->proyecto($super, ['fase' => Fase::Planificacion]);

        $this->actingAs($super)->get("/proyectos/{$proyecto->id}")
            ->assertOk()
            ->assertSee('Justificación del retroceso');
    }

    public function test_los_servicios_exigen_comentario(): void
    {
        $super = $this->usuario(Rol::Superadmin);
        $solicitud = $this->solicitudPendiente();
        $proyecto = $this->proyecto($super, ['fase' => Fase::Ejecucion]);

        try {
            app(SolicitudFaseService::class)->aprobar($super, $solicitud, ' ');
            $this->fail('Debía exigir comentario al aprobar.');
        } catch (DomainException $e) {
            $this->assertStringContainsString('comentario', $e->getMessage());
        }

        try {
            app(SolicitudFaseService::class)->rechazar($super, $solicitud, '');
            $this->fail('Debía exigir comentario al rechazar.');
        } catch (DomainException $e) {
            $this->assertStringContainsString('comentario', $e->getMessage());
        }

        try {
            app(ProyectoService::class)->retrocederFase($super, $proyecto, '');
            $this->fail('Debía exigir justificación al retroceder.');
        } catch (DomainException $e) {
            $this->assertStringContainsString('justificación', $e->getMessage());
        }

        $this->assertSame(EstadoSolicitud::Pendiente, $solicitud->fresh()->estado);
        $this->assertSame(Fase::Ejecucion, $proyecto->fresh()->fase);
    }
}
