<?php

namespace Tests\Feature;

use App\Services\HealthService;
use Tests\TestCase;

class EstadoTest extends TestCase
{
    private function simularMongo(bool $ok): void
    {
        $this->app->instance(HealthService::class, new class($ok) extends HealthService
        {
            public function __construct(private readonly bool $ok) {}

            protected function comprobarMongo(): bool
            {
                return $this->ok;
            }
        });
    }

    public function test_la_pagina_de_estado_muestra_sistema_operativo(): void
    {
        $this->simularMongo(true);

        $this->get('/estado')
            ->assertOk()
            ->assertSee('Sistema operativo')
            ->assertSee('lang="es"', false);
    }

    public function test_la_pagina_de_estado_indica_el_componente_que_falla(): void
    {
        $this->simularMongo(false);

        $this->get('/estado')
            ->assertStatus(503)
            ->assertSee('Sistema degradado')
            ->assertSee('MongoDB');
    }

    public function test_el_estado_en_json_cuando_todo_funciona(): void
    {
        $this->simularMongo(true);

        $this->getJson('/estado')
            ->assertOk()
            ->assertJson([
                'estado' => 'operativo',
                'componentes' => ['aplicacion' => 'ok', 'mongodb' => 'ok'],
            ])
            ->assertJsonStructure(['estado', 'version', 'componentes', 'generado_en']);
    }

    public function test_el_estado_en_json_devuelve_503_cuando_algo_falla(): void
    {
        $this->simularMongo(false);

        $this->getJson('/estado')
            ->assertStatus(503)
            ->assertJson([
                'estado' => 'degradado',
                'componentes' => ['mongodb' => 'falla'],
            ]);
    }

    public function test_la_raiz_redirige_a_la_pagina_de_estado(): void
    {
        $this->get('/')->assertRedirect('/estado');
    }
}
