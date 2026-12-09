<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;
use MongoDB\Laravel\Connection as MongoConnection;
use Tests\MongoTestCase;

class IndicesTest extends MongoTestCase
{
    public function test_el_comando_crea_los_indices_y_se_puede_repetir(): void
    {
        $this->artisan('pmbok:indices')->assertSuccessful();
        $this->artisan('pmbok:indices')->assertSuccessful();

        /** @var MongoConnection $conexion */
        $conexion = DB::connection('mongodb');
        $nombres = [];
        foreach ($conexion->getCollection('proyectos')->listIndexes() as $indice) {
            $nombres[] = $indice->getName();
        }

        $this->assertContains('codigo_1', $nombres);
        $this->assertContains('gerente_id_1', $nombres);
    }
}
