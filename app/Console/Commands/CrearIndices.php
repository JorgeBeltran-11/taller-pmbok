<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use MongoDB\Laravel\Connection as MongoConnection;

class CrearIndices extends Command
{
    protected $signature = 'pmbok:indices';

    protected $description = 'Crea los índices de MongoDB que usa la aplicación (es seguro ejecutarlo varias veces)';

    public function handle(): int
    {
        /** @var MongoConnection $conexion */
        $conexion = DB::connection('mongodb');

        $indices = [
            'users' => [[['email' => 1], ['unique' => true]]],
            'proyectos' => [
                [['codigo' => 1], ['unique' => true]],
                [['gerente_id' => 1], []],
                [['fase' => 1, 'estado' => 1], []],
            ],
            'solicitudes_fase' => [[['proyecto_id' => 1, 'estado' => 1], []]],
            'solicitudes_cambio' => [[['proyecto_id' => 1, 'estado' => 1], []]],
            'auditorias' => [[['created_at' => -1], []]],
        ];

        foreach ($indices as $coleccion => $lista) {
            foreach ($lista as [$claves, $opciones]) {
                $conexion->getCollection($coleccion)->createIndex($claves, $opciones);
            }
            $this->line("Índices listos en «{$coleccion}».");
        }

        return self::SUCCESS;
    }
}
