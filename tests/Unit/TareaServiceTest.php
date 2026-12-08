<?php

namespace Tests\Unit;

use App\Models\Proyecto;
use App\Services\AuditoriaService;
use App\Services\TareaService;
use Tests\TestCase;

class TareaServiceTest extends TestCase
{
    private function servicio(): TareaService
    {
        return new TareaService(new AuditoriaService);
    }

    public function test_sin_tareas_no_hay_cronograma(): void
    {
        $this->assertNull($this->servicio()->gantt(new Proyecto(['tareas' => []])));
    }

    public function test_calcula_posicion_y_ancho_de_las_barras(): void
    {
        $proyecto = new Proyecto(['tareas' => [
            ['id' => 'b', 'nombre' => 'Segunda', 'estado' => 'pendiente', 'hito' => false, 'inicio' => '2026-01-11', 'fin' => '2026-01-20'],
            ['id' => 'a', 'nombre' => 'Primera', 'estado' => 'hecha', 'hito' => false, 'inicio' => '2026-01-01', 'fin' => '2026-01-10'],
        ]]);

        $gantt = $this->servicio()->gantt($proyecto);

        $this->assertNotNull($gantt);
        $this->assertSame('2026-01-01', $gantt['inicio']);
        $this->assertSame('2026-01-20', $gantt['fin']);
        $this->assertSame(20, $gantt['dias']);
        $this->assertSame('Primera', $gantt['filas'][0]['nombre']);
        $this->assertSame(0.0, $gantt['filas'][0]['izquierda']);
        $this->assertSame(50.0, $gantt['filas'][0]['ancho']);
        $this->assertSame(50.0, $gantt['filas'][1]['izquierda']);
        $this->assertSame(50.0, $gantt['filas'][1]['ancho']);
    }

    public function test_un_hito_tiene_un_ancho_minimo_visible(): void
    {
        $proyecto = new Proyecto(['tareas' => [
            ['id' => 'a', 'nombre' => 'Trabajo', 'estado' => 'pendiente', 'hito' => false, 'inicio' => '2026-01-01', 'fin' => '2026-03-31'],
            ['id' => 'h', 'nombre' => 'Hito', 'estado' => 'pendiente', 'hito' => true, 'inicio' => '2026-02-01', 'fin' => '2026-02-01'],
        ]]);

        $gantt = $this->servicio()->gantt($proyecto);

        $this->assertNotNull($gantt);
        $this->assertSame(1.5, $gantt['filas'][1]['ancho']);
    }

    public function test_el_tablero_agrupa_por_estado_y_corrige_estados_desconocidos(): void
    {
        $proyecto = new Proyecto(['tareas' => [
            ['id' => '1', 'nombre' => 'A', 'estado' => 'hecha'],
            ['id' => '2', 'nombre' => 'B', 'estado' => 'rara'],
            ['id' => '3', 'nombre' => 'C', 'estado' => 'en_curso'],
        ]]);

        $tablero = $this->servicio()->tablero($proyecto);

        $this->assertCount(1, $tablero['hecha']);
        $this->assertCount(1, $tablero['en_curso']);
        $this->assertSame('B', $tablero['pendiente'][0]['nombre']);
        $this->assertSame('En curso', $this->servicio()->etiqueta('en_curso'));
    }
}
