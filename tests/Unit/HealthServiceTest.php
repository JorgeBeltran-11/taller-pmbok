<?php

namespace Tests\Unit;

use App\Services\HealthService;
use Illuminate\Support\Facades\DB;
use Mockery;
use Tests\TestCase;

class HealthServiceTest extends TestCase
{
    private function servicio(bool $mongoOk): HealthService
    {
        return new class($mongoOk) extends HealthService
        {
            public function __construct(private readonly bool $mongoOk) {}

            protected function comprobarMongo(): bool
            {
                return $this->mongoOk;
            }
        };
    }

    public function test_esta_operativo_cuando_todos_los_componentes_responden(): void
    {
        $estado = $this->servicio(true)->estado();

        $this->assertSame('operativo', $estado['estado']);
        $this->assertSame('ok', $estado['componentes']['aplicacion']);
        $this->assertSame('ok', $estado['componentes']['mongodb']);
    }

    public function test_esta_degradado_cuando_mongodb_falla(): void
    {
        $estado = $this->servicio(false)->estado();

        $this->assertSame('degradado', $estado['estado']);
        $this->assertSame('falla', $estado['componentes']['mongodb']);
        $this->assertSame('ok', $estado['componentes']['aplicacion']);
    }

    public function test_incluye_la_version_configurada(): void
    {
        config(['app.version' => 'abc1234']);

        $this->assertSame('abc1234', $this->servicio(true)->estado()['version']);
    }

    public function test_incluye_la_fecha_de_generacion_en_formato_iso(): void
    {
        $estado = $this->servicio(true)->estado();

        $this->assertMatchesRegularExpression(
            '/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}Z$/',
            $estado['generado_en']
        );
    }

    public function test_marca_degradado_si_la_conexion_a_mongodb_lanza_una_excepcion(): void
    {
        config(['database.connections.mongodb' => ['driver' => 'inexistente']]);

        $estado = (new HealthService)->estado();

        $this->assertSame('degradado', $estado['estado']);
        $this->assertSame('falla', $estado['componentes']['mongodb']);
    }

    public function test_marca_ok_cuando_mongodb_responde_al_ping(): void
    {
        $base = Mockery::mock();
        $base->shouldReceive('command')->once()->with(['ping' => 1])->andReturn([]);

        $cliente = Mockery::mock();
        $cliente->shouldReceive('selectDatabase')->once()->with('admin')->andReturn($base);

        $conexion = Mockery::mock();
        $conexion->shouldReceive('getMongoClient')->once()->andReturn($cliente);

        DB::shouldReceive('connection')->once()->with('mongodb')->andReturn($conexion);

        $estado = (new HealthService)->estado();

        $this->assertSame('ok', $estado['componentes']['mongodb']);
        $this->assertSame('operativo', $estado['estado']);
    }
}
