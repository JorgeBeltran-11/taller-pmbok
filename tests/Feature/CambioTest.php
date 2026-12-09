<?php

namespace Tests\Feature;

use App\Enums\EstadoProyecto;
use App\Enums\EstadoSolicitud;
use App\Enums\Rol;
use App\Models\Auditoria;
use App\Models\SolicitudCambio;
use Tests\MongoTestCase;

class CambioTest extends MongoTestCase
{
    /** @return array<string, string> */
    private function datos(array $extra = []): array
    {
        return array_merge(['tipo' => 'presupuesto', 'valor' => '2500', 'justificacion' => 'Ampliación del alcance acordada'], $extra);
    }

    public function test_el_gerente_solicita_un_cambio_de_presupuesto(): void
    {
        $gerente = $this->usuario();
        $proyecto = $this->proyecto($gerente);

        $this->actingAs($gerente)->post("/proyectos/{$proyecto->id}/cambios", $this->datos())->assertSessionHas('exito');

        $solicitud = SolicitudCambio::query()->first();
        $this->assertNotNull($solicitud);
        $this->assertSame(EstadoSolicitud::Pendiente, $solicitud->estado);
        $this->assertSame('1000', $solicitud->valor_anterior);
        $this->assertSame('2500', $solicitud->valor_nuevo);
        $this->assertSame(1, Auditoria::query()->where('entidad', 'cambio')->count());
    }

    public function test_aprobar_actualiza_la_linea_base_y_la_auditoria(): void
    {
        $gerente = $this->usuario();
        $super = $this->usuario(Rol::Superadmin, ['name' => 'Jorge Beltran']);
        $proyecto = $this->proyecto($gerente);
        $this->actingAs($gerente)->post("/proyectos/{$proyecto->id}/cambios", $this->datos());
        $solicitud = SolicitudCambio::query()->firstOrFail();

        $this->actingAs($super)->post("/cambios/{$solicitud->id}/aprobar", ['comentario' => 'Aprobado'])->assertSessionHas('exito');

        $proyecto = $proyecto->fresh();
        $this->assertNotNull($proyecto);
        $this->assertSame(2500.0, $proyecto->presupuesto);
        $base = $proyecto->lineaBase();
        $this->assertSame(2, $base['version']);
        $this->assertSame(2500.0, $base['presupuesto']);
        $this->assertSame(EstadoSolicitud::Aprobada, $solicitud->fresh()?->estado);

        $registro = Auditoria::query()->where('entidad', 'linea_base')->first();
        $this->assertNotNull($registro);
        $this->assertStringContainsString('1000 → 2500', $registro->detalle);
        $this->assertStringContainsString('v2', $registro->detalle);
        $this->assertSame('Jorge Beltran', $registro->usuario_nombre);
    }

    public function test_aprobar_un_cambio_de_fecha_de_fin(): void
    {
        $gerente = $this->usuario();
        $super = $this->usuario(Rol::Superadmin);
        $proyecto = $this->proyecto($gerente);
        $this->actingAs($gerente)->post("/proyectos/{$proyecto->id}/cambios", $this->datos(['tipo' => 'fecha_fin', 'valor' => '2027-02-15']));

        $this->actingAs($super)->post('/cambios/'.SolicitudCambio::query()->firstOrFail()->id.'/aprobar');

        $proyecto = $proyecto->fresh();
        $this->assertNotNull($proyecto);
        $this->assertSame('2027-02-15', $proyecto->fecha_fin);
        $this->assertSame('2027-02-15', $proyecto->lineaBase()['fecha_fin']);
    }

    public function test_rechazar_no_modifica_la_linea_base(): void
    {
        $gerente = $this->usuario();
        $super = $this->usuario(Rol::Superadmin);
        $proyecto = $this->proyecto($gerente);
        $this->actingAs($gerente)->post("/proyectos/{$proyecto->id}/cambios", $this->datos());
        $solicitud = SolicitudCambio::query()->firstOrFail();

        $this->actingAs($super)->post("/cambios/{$solicitud->id}/rechazar", ['comentario' => 'Sin fondos'])->assertSessionHas('exito');

        $this->assertSame(EstadoSolicitud::Rechazada, $solicitud->fresh()?->estado);
        $this->assertSame(1000.0, $proyecto->fresh()?->presupuesto);
        $this->assertSame(1, $proyecto->fresh()?->lineaBase()['version']);
    }

    public function test_una_solicitud_resuelta_no_se_puede_resolver_otra_vez(): void
    {
        $gerente = $this->usuario();
        $super = $this->usuario(Rol::Superadmin);
        $proyecto = $this->proyecto($gerente);
        $this->actingAs($gerente)->post("/proyectos/{$proyecto->id}/cambios", $this->datos());
        $id = SolicitudCambio::query()->firstOrFail()->id;
        $this->actingAs($super)->post("/cambios/{$id}/aprobar");

        $this->actingAs($super)->post("/cambios/{$id}/aprobar")->assertSessionHas('error');
        $this->actingAs($super)->post("/cambios/{$id}/rechazar")->assertSessionHas('error');
        $this->assertSame(2, $proyecto->fresh()?->lineaBase()['version']);
    }

    public function test_el_gerente_no_puede_resolver_solicitudes(): void
    {
        $gerente = $this->usuario();
        $proyecto = $this->proyecto($gerente);
        $this->actingAs($gerente)->post("/proyectos/{$proyecto->id}/cambios", $this->datos());
        $id = SolicitudCambio::query()->firstOrFail()->id;

        $this->actingAs($gerente)->post("/cambios/{$id}/aprobar")->assertForbidden();
        $this->actingAs($gerente)->post("/cambios/{$id}/rechazar")->assertForbidden();
    }

    public function test_valida_la_solicitud(): void
    {
        $gerente = $this->usuario();
        $proyecto = $this->proyecto($gerente);
        $ruta = "/proyectos/{$proyecto->id}/cambios";

        $this->actingAs($gerente)->post($ruta, [])->assertSessionHasErrors(['tipo', 'valor', 'justificacion']);
        $this->actingAs($gerente)->post($ruta, $this->datos(['justificacion' => 'corta']))->assertSessionHasErrors('justificacion');
        $this->actingAs($gerente)->post($ruta, $this->datos(['valor' => '-5']))->assertSessionHas('error');
        $this->actingAs($gerente)->post($ruta, $this->datos(['valor' => 'abc']))->assertSessionHas('error');
        $this->actingAs($gerente)->post($ruta, $this->datos(['valor' => '1000']))->assertSessionHas('error');
        $this->actingAs($gerente)->post($ruta, $this->datos(['tipo' => 'fecha_fin', 'valor' => '2027-02-30']))->assertSessionHas('error');
        $this->actingAs($gerente)->post($ruta, $this->datos(['tipo' => 'fecha_fin', 'valor' => '2026-12-31']))->assertSessionHas('error');
        $this->assertSame(0, SolicitudCambio::query()->count());
    }

    public function test_no_se_piden_cambios_en_proyectos_ajenos_ni_archivados(): void
    {
        $gerente = $this->usuario();
        $ajeno = $this->proyecto($this->usuario());
        $archivado = $this->proyecto($gerente, ['estado' => EstadoProyecto::Cerrado]);

        $this->actingAs($gerente)->post("/proyectos/{$ajeno->id}/cambios", $this->datos())->assertNotFound();
        $this->actingAs($gerente)->post("/proyectos/{$archivado->id}/cambios", $this->datos())->assertSessionHas('error');
        $this->assertSame(0, SolicitudCambio::query()->count());
    }

    public function test_la_ficha_muestra_la_linea_base_y_el_historial(): void
    {
        $gerente = $this->usuario();
        $proyecto = $this->proyecto($gerente);
        $this->actingAs($gerente)->post("/proyectos/{$proyecto->id}/cambios", $this->datos());

        $this->actingAs($gerente)->get("/proyectos/{$proyecto->id}")
            ->assertOk()
            ->assertSee('Línea base y solicitudes de cambio')
            ->assertSee('v1')
            ->assertSee('Ampliación del alcance acordada')
            ->assertSee('Solicitar un cambio');
    }

    public function test_un_proyecto_sin_linea_base_guardada_usa_sus_datos(): void
    {
        $proyecto = $this->proyecto($this->usuario(), ['fecha_fin' => '2026-12-31']);

        $this->assertSame(['version' => 1, 'presupuesto' => 1000.0, 'fecha_fin' => '2026-12-31', 'actualizada_en' => null], $proyecto->lineaBase());
    }
}
