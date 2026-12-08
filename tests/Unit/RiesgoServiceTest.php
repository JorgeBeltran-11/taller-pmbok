<?php

namespace Tests\Unit;

use App\Services\AuditoriaService;
use App\Services\RiesgoService;
use PHPUnit\Framework\TestCase;

class RiesgoServiceTest extends TestCase
{
    private function servicio(): RiesgoService
    {
        return new RiesgoService(new AuditoriaService);
    }

    public function test_el_puntaje_es_probabilidad_por_impacto(): void
    {
        $this->assertSame(20, $this->servicio()->puntaje(4, 5));
        $this->assertSame(1, $this->servicio()->puntaje(1, 1));
    }

    public function test_el_nivel_depende_del_puntaje(): void
    {
        $this->assertSame('alto', $this->servicio()->nivel(15));
        $this->assertSame('alto', $this->servicio()->nivel(25));
        $this->assertSame('medio', $this->servicio()->nivel(8));
        $this->assertSame('medio', $this->servicio()->nivel(14));
        $this->assertSame('bajo', $this->servicio()->nivel(7));
    }
}
