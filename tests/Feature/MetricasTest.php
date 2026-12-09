<?php

namespace Tests\Feature;

use App\Enums\Rol;
use Tests\MongoTestCase;

class MetricasTest extends MongoTestCase
{
    public function test_expone_las_metricas_en_formato_prometheus(): void
    {
        $gerente = $this->usuario();
        $this->proyecto($gerente);
        $this->usuario(Rol::Superadmin);

        $respuesta = $this->get('/metrics');

        $respuesta->assertOk();
        $this->assertStringContainsString('text/plain', (string) $respuesta->headers->get('Content-Type'));
        $respuesta->assertSee('# TYPE pmbok_up gauge', false)
            ->assertSee('pmbok_mongodb_up 1', false)
            ->assertSee('pmbok_proyectos{fase="inicio"} 1', false)
            ->assertSee('pmbok_usuarios_activos 2', false)
            ->assertSee('pmbok_solicitudes_pendientes 0', false)
            ->assertSee('pmbok_cmi_cumplimiento_promedio{perspectiva="financiera"}', false)
            ->assertSee('pmbok_http_requests_total', false);
    }

    public function test_cuenta_las_peticiones_atendidas(): void
    {
        $this->get('/ingresar');
        $this->get('/ingresar');

        $this->get('/metrics')->assertSee('pmbok_http_requests_total 2', false);
    }

    public function test_publica_el_histograma_de_latencia_y_la_memoria(): void
    {
        $this->get('/ingresar');
        $this->get('/ingresar');

        $respuesta = $this->get('/metrics');

        $respuesta->assertSee('# TYPE pmbok_http_request_duration_seconds_bucket counter', false)
            ->assertSee('pmbok_http_request_duration_seconds_bucket{le="5"}', false)
            ->assertSee('pmbok_http_request_duration_seconds_bucket{le="+Inf"} 2', false)
            ->assertSee('pmbok_memory_peak_bytes', false);
    }
}
