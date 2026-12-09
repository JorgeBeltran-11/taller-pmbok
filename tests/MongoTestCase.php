<?php

namespace Tests;

use App\Enums\EstadoProyecto;
use App\Enums\Fase;
use App\Enums\Rol;
use App\Models\Auditoria;
use App\Models\Proyecto;
use App\Models\SolicitudCambio;
use App\Models\SolicitudFase;
use App\Models\User;

/**
 * Base de las pruebas que usan MongoDB (base de datos pmbok_test, vaciada antes de cada prueba).
 */
abstract class MongoTestCase extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        User::query()->delete();
        Proyecto::query()->delete();
        Auditoria::query()->delete();
        SolicitudFase::query()->delete();
        SolicitudCambio::query()->delete();
    }

    protected function usuario(Rol $rol = Rol::Administrador, array $atributos = []): User
    {
        static $n = 0;
        $n++;

        return User::create(array_merge([
            'name' => "Usuario {$n}",
            'email' => "usuario{$n}@pmbok.test",
            'password' => 'Secreta123!',
            'rol' => $rol->value,
            'activo' => true,
        ], $atributos));
    }

    protected function proyecto(User $gerente, array $atributos = []): Proyecto
    {
        static $n = 0;
        $n++;

        return Proyecto::create(array_merge([
            'codigo' => "PRJ-{$n}",
            'nombre' => "Proyecto {$n}",
            'descripcion' => 'Descripción',
            'gerente_id' => $gerente->id,
            'fase' => Fase::Inicio,
            'estado' => EstadoProyecto::Activo,
            'fecha_inicio' => '2026-01-01',
            'fecha_fin' => '2026-12-31',
            'presupuesto' => 1000.0,
            'costo_real' => 250.0,
            'dominios' => [],
            'indicadores' => [],
        ], $atributos));
    }
}
