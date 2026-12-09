<?php

namespace Tests\Unit;

use App\Services\EvmService;
use PHPUnit\Framework\TestCase;

class EvmServiceTest extends TestCase
{
    public function test_calcula_los_indicadores_del_valor_ganado(): void
    {
        $r = (new EvmService)->calcular(1000, 50, 40, 500);

        $this->assertSame(500.0, $r['pv']);
        $this->assertSame(400.0, $r['ev']);
        $this->assertSame(500.0, $r['ac']);
        $this->assertSame(0.8, $r['cpi']);
        $this->assertSame(0.8, $r['spi']);
        $this->assertSame(1250.0, $r['eac']);
        $this->assertSame(-100.0, $r['vc']);
        $this->assertSame(-100.0, $r['vp']);
        $this->assertSame('rojo', $r['semaforo_costo']);
        $this->assertSame('rojo', $r['semaforo_plazo']);
    }

    public function test_un_proyecto_eficiente_queda_en_verde(): void
    {
        $r = (new EvmService)->calcular(1000, 40, 50, 400);

        $this->assertSame(1.25, $r['cpi']);
        $this->assertSame(1.25, $r['spi']);
        $this->assertSame('verde', $r['semaforo_costo']);
        $this->assertSame('verde', $r['semaforo_plazo']);
    }

    public function test_sin_gasto_ni_plan_no_hay_indices(): void
    {
        $r = (new EvmService)->calcular(1000, 0, 0, 0);

        $this->assertNull($r['cpi']);
        $this->assertNull($r['spi']);
        $this->assertNull($r['eac']);
        $this->assertSame('sin-datos', $r['semaforo_costo']);
    }

    public function test_el_semaforo_tiene_tres_niveles(): void
    {
        $evm = new EvmService;

        $this->assertSame('verde', $evm->semaforo(1.0));
        $this->assertSame('ambar', $evm->semaforo(0.95));
        $this->assertSame('rojo', $evm->semaforo(0.5));
        $this->assertSame('sin-datos', $evm->semaforo(null));
    }
}
