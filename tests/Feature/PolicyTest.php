<?php

namespace Tests\Feature;

use App\Enums\EstadoProyecto;
use App\Enums\Rol;
use Illuminate\Support\Facades\Gate;
use Tests\MongoTestCase;

class PolicyTest extends MongoTestCase
{
    public function test_el_gerente_solo_ve_y_gestiona_sus_proyectos(): void
    {
        $gerente = $this->usuario();
        $propio = $this->proyecto($gerente);
        $ajeno = $this->proyecto($this->usuario());

        $this->assertTrue(Gate::forUser($gerente)->allows('ver', $propio));
        $this->assertTrue(Gate::forUser($gerente)->allows('gestionar', $propio));
        $this->assertFalse(Gate::forUser($gerente)->allows('ver', $ajeno));
        $this->assertFalse(Gate::forUser($gerente)->allows('gestionar', $ajeno));
    }

    public function test_el_superadmin_ve_todo_y_aprueba(): void
    {
        $super = $this->usuario(Rol::Superadmin);
        $proyecto = $this->proyecto($this->usuario());

        $this->assertTrue(Gate::forUser($super)->allows('ver', $proyecto));
        $this->assertTrue(Gate::forUser($super)->allows('aprobar', $proyecto));
    }

    public function test_el_gerente_no_puede_aprobar(): void
    {
        $gerente = $this->usuario();

        $this->assertFalse(Gate::forUser($gerente)->allows('aprobar', $this->proyecto($gerente)));
    }

    public function test_un_proyecto_archivado_no_se_gestiona(): void
    {
        $gerente = $this->usuario();
        $archivado = $this->proyecto($gerente, ['estado' => EstadoProyecto::Cerrado]);

        $this->assertTrue(Gate::forUser($gerente)->allows('ver', $archivado));
        $this->assertFalse(Gate::forUser($gerente)->allows('gestionar', $archivado));
    }

    public function test_un_usuario_inactivo_no_ve_nada(): void
    {
        $inactivo = $this->usuario(Rol::Superadmin, ['activo' => false]);

        $this->assertFalse(Gate::forUser($inactivo)->allows('ver', $this->proyecto($this->usuario())));
    }
}
