<?php

namespace Tests\Unit;

use App\Enums\Perspectiva;
use App\Services\AuditoriaService;
use App\Services\CmiService;
use PHPUnit\Framework\TestCase;

class CmiServiceTest extends TestCase
{
    private function servicio(): CmiService
    {
        return new CmiService(new AuditoriaService);
    }

    public function test_el_cumplimiento_es_actual_sobre_meta(): void
    {
        $this->assertSame(50.0, $this->servicio()->cumplimiento(100, 50));
        $this->assertSame(66.7, $this->servicio()->cumplimiento(30, 20));
    }

    public function test_el_cumplimiento_no_supera_cien_ni_baja_de_cero(): void
    {
        $this->assertSame(100.0, $this->servicio()->cumplimiento(10, 25));
        $this->assertSame(0.0, $this->servicio()->cumplimiento(10, 0));
        $this->assertSame(0.0, $this->servicio()->cumplimiento(0, 5));
    }

    public function test_el_semaforo_segun_el_cumplimiento(): void
    {
        $this->assertSame('verde', $this->servicio()->semaforo(95));
        $this->assertSame('verde', $this->servicio()->semaforo(90));
        $this->assertSame('ambar', $this->servicio()->semaforo(75));
        $this->assertSame('rojo', $this->servicio()->semaforo(10));
    }

    public function test_las_perspectivas_tienen_etiqueta_y_pregunta(): void
    {
        foreach (Perspectiva::cases() as $perspectiva) {
            $this->assertNotSame('', $perspectiva->etiqueta());
            $this->assertStringEndsWith('?', $perspectiva->pregunta());
        }
    }
}
