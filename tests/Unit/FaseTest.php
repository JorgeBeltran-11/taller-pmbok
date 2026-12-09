<?php

namespace Tests\Unit;

use App\Enums\Fase;
use PHPUnit\Framework\TestCase;

class FaseTest extends TestCase
{
    public function test_el_orden_de_las_fases_es_el_del_ciclo_de_vida(): void
    {
        $this->assertSame(0, Fase::Inicio->orden());
        $this->assertSame(4, Fase::Cierre->orden());
        $this->assertSame(Fase::Planificacion, Fase::Inicio->siguiente());
        $this->assertSame(Fase::Ejecucion, Fase::Planificacion->siguiente());
    }

    public function test_los_limites_no_tienen_fase_vecina(): void
    {
        $this->assertNull(Fase::Cierre->siguiente());
        $this->assertNull(Fase::Inicio->anterior());
        $this->assertSame(Fase::Monitoreo, Fase::Cierre->anterior());
    }

    public function test_las_etiquetas_estan_en_espanol(): void
    {
        $this->assertSame('Planificación', Fase::Planificacion->etiqueta());
        $this->assertSame('Monitoreo y control', Fase::Monitoreo->etiqueta());
    }
}
