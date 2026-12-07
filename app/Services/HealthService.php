<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use MongoDB\Laravel\Connection as MongoConnection;
use Throwable;

class HealthService
{
    /**
     * Resultado de la comprobación de salud del sistema.
     *
     * @return array{estado: string, version: string, componentes: array<string, string>, generado_en: string}
     */
    public function estado(): array
    {
        $componentes = [
            'aplicacion' => 'ok',
            'mongodb' => $this->comprobarMongo() ? 'ok' : 'falla',
        ];

        $operativo = ! in_array('falla', $componentes, true);

        return [
            'estado' => $operativo ? 'operativo' : 'degradado',
            'version' => (string) config('app.version', 'dev'),
            'componentes' => $componentes,
            'generado_en' => now()->utc()->format('Y-m-d\TH:i:s\Z'),
        ];
    }

    protected function comprobarMongo(): bool
    {
        try {
            /** @var MongoConnection $conexion */
            $conexion = DB::connection('mongodb');

            $conexion->getMongoClient()
                ->selectDatabase('admin')
                ->command(['ping' => 1]);

            return true;
        } catch (Throwable) {
            return false;
        }
    }
}
