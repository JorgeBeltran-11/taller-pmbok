<?php

namespace Tests\Feature;

use App\Enums\Rol;
use Tests\MongoTestCase;

class AutenticacionTest extends MongoTestCase
{
    public function test_un_invitado_es_enviado_a_ingresar(): void
    {
        $this->get('/panel')->assertRedirect('/ingresar');
        $this->get('/')->assertRedirect('/panel');
    }

    public function test_la_pantalla_de_ingreso_se_muestra_en_espanol(): void
    {
        $this->get('/ingresar')->assertOk()->assertSee('Ingresar')->assertSee('Contraseña');
    }

    public function test_ingresa_con_credenciales_correctas(): void
    {
        $this->usuario(Rol::Superadmin, ['email' => 'jefe@pmbok.test']);

        $this->post('/ingresar', ['email' => 'JEFE@pmbok.test', 'password' => 'Secreta123!'])
            ->assertRedirect('/panel');

        $this->assertAuthenticated();
    }

    public function test_rechaza_una_contrasena_incorrecta(): void
    {
        $this->usuario(Rol::Superadmin, ['email' => 'jefe@pmbok.test']);

        $this->from('/ingresar')
            ->post('/ingresar', ['email' => 'jefe@pmbok.test', 'password' => 'mala'])
            ->assertRedirect('/ingresar')
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_una_cuenta_desactivada_no_puede_ingresar(): void
    {
        $this->usuario(Rol::Administrador, ['email' => 'baja@pmbok.test', 'activo' => false]);

        $this->post('/ingresar', ['email' => 'baja@pmbok.test', 'password' => 'Secreta123!'])
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_exige_correo_y_contrasena(): void
    {
        $this->post('/ingresar', [])->assertSessionHasErrors(['email', 'password']);
    }

    public function test_un_usuario_autenticado_no_ve_el_ingreso(): void
    {
        $this->actingAs($this->usuario())->get('/ingresar')->assertRedirect('/panel');
    }

    public function test_puede_salir(): void
    {
        $this->actingAs($this->usuario())->post('/salir')->assertRedirect('/ingresar');

        $this->assertGuest();
    }

    public function test_credenciales_invalidas_muestran_resumen_de_errores_accesible(): void
    {
        $this->from('/ingresar')->post('/ingresar', ['email' => 'nadie@pmbok.test', 'password' => 'incorrecta'])
            ->assertRedirect('/ingresar');

        $this->get('/ingresar')
            ->assertSee('role="alert"', false)
            ->assertSee('id="contenido" tabindex="-1"', false);
    }
}
