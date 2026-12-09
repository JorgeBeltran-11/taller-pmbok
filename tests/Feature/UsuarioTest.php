<?php

namespace Tests\Feature;

use App\Enums\Rol;
use App\Models\Auditoria;
use App\Models\User;
use Tests\MongoTestCase;

class UsuarioTest extends MongoTestCase
{
    public function test_el_superadmin_crea_un_usuario(): void
    {
        $super = $this->usuario(Rol::Superadmin);

        $this->actingAs($super)->post('/usuarios', [
            'name' => 'Nuevo Gerente',
            'email' => 'Nuevo@Pmbok.test',
            'password' => 'ClaveSegura1',
            'rol' => 'administrador',
        ])->assertRedirect('/usuarios');

        $creado = User::query()->where('email', 'nuevo@pmbok.test')->first();
        $this->assertNotNull($creado);
        $this->assertTrue($creado->activo);
        $this->assertTrue($creado->esAdministrador());
        $this->assertFalse($creado->esSuperadmin());
        $this->assertSame('Administrador de proyecto', $creado->etiquetaRol());
        $this->assertSame(1, Auditoria::query()->where('entidad', 'usuario')->count());
    }

    public function test_valida_el_alta_de_usuarios(): void
    {
        $super = $this->usuario(Rol::Superadmin, ['email' => 'existe@pmbok.test']);

        $this->actingAs($super)->post('/usuarios', [])
            ->assertSessionHasErrors(['name', 'email', 'password', 'rol']);
        $this->actingAs($super)->post('/usuarios', [
            'name' => 'X', 'email' => 'existe@pmbok.test', 'password' => 'ClaveSegura1', 'rol' => 'administrador',
        ])->assertSessionHasErrors('email');
        $this->actingAs($super)->post('/usuarios', [
            'name' => 'X', 'email' => 'otro@pmbok.test', 'password' => 'corta', 'rol' => 'administrador',
        ])->assertSessionHasErrors('password');
    }

    public function test_el_administrador_no_accede_a_usuarios_ni_auditoria(): void
    {
        $gerente = $this->usuario();

        $this->actingAs($gerente)->get('/usuarios')->assertForbidden();
        $this->actingAs($gerente)->post('/usuarios', [])->assertForbidden();
        $this->actingAs($gerente)->get('/auditoria')->assertForbidden();
    }

    public function test_activa_y_desactiva_usuarios(): void
    {
        $super = $this->usuario(Rol::Superadmin);
        $gerente = $this->usuario();

        $this->actingAs($super)->post("/usuarios/{$gerente->id}/alternar")->assertSessionHas('exito');
        $this->assertFalse($gerente->fresh()->activo);

        $this->actingAs($super)->post("/usuarios/{$gerente->id}/alternar")->assertSessionHas('exito');
        $this->assertTrue($gerente->fresh()->activo);
    }

    public function test_no_puede_desactivar_su_propia_cuenta(): void
    {
        $super = $this->usuario(Rol::Superadmin);

        $this->actingAs($super)->post("/usuarios/{$super->id}/alternar")->assertSessionHas('error');
        $this->assertTrue($super->fresh()->activo);
    }

    public function test_la_lista_de_usuarios_y_la_auditoria_se_muestran(): void
    {
        $super = $this->usuario(Rol::Superadmin, ['name' => 'Paola PMO']);
        $this->actingAs($super)->post('/usuarios', [
            'name' => 'Gerente Uno', 'email' => 'uno@pmbok.test', 'password' => 'ClaveSegura1', 'rol' => 'administrador',
        ]);

        $this->actingAs($super)->get('/usuarios')->assertOk()->assertSee('Gerente Uno')->assertSee('Paola PMO');
        $this->actingAs($super)->get('/auditoria')->assertOk()->assertSee('uno@pmbok.test');
    }

    public function test_la_auditoria_vacia_muestra_un_aviso(): void
    {
        $this->actingAs($this->usuario(Rol::Superadmin))->get('/auditoria')->assertOk()->assertSee('Aún no hay registros');
    }

    public function test_edita_nombre_rol_y_contrasena(): void
    {
        $super = $this->usuario(Rol::Superadmin);
        $gerente = $this->usuario(Rol::Administrador, ['email' => 'edit@pmbok.test']);

        $this->actingAs($super)->get("/usuarios/{$gerente->id}/editar")->assertOk()->assertSee('edit@pmbok.test');
        $this->actingAs($super)->put("/usuarios/{$gerente->id}", [
            'name' => 'Nombre Nuevo', 'rol' => 'superadmin', 'password' => 'OtraClave123',
        ])->assertRedirect('/usuarios');

        $gerente->refresh();
        $this->assertSame('Nombre Nuevo', $gerente->name);
        $this->assertTrue($gerente->esSuperadmin());
        $this->post('/salir');
        $this->post('/ingresar', ['email' => 'edit@pmbok.test', 'password' => 'OtraClave123'])->assertRedirect('/panel');
    }

    public function test_editar_sin_contrasena_conserva_la_actual(): void
    {
        $super = $this->usuario(Rol::Superadmin);
        $gerente = $this->usuario();
        $hash = $gerente->password;

        $this->actingAs($super)->put("/usuarios/{$gerente->id}", ['name' => 'Solo nombre', 'rol' => 'administrador'])
            ->assertRedirect('/usuarios');

        $this->assertSame($hash, $gerente->fresh()->password);
    }

    public function test_no_puede_cambiar_su_propio_rol_y_valida_la_edicion(): void
    {
        $super = $this->usuario(Rol::Superadmin);

        $this->actingAs($super)->put("/usuarios/{$super->id}", ['name' => 'Yo', 'rol' => 'administrador'])
            ->assertSessionHas('error');
        $this->assertTrue($super->fresh()->esSuperadmin());
        $this->actingAs($super)->put("/usuarios/{$super->id}", ['name' => '', 'rol' => 'x', 'password' => 'corta'])
            ->assertSessionHasErrors(['name', 'rol', 'password']);
    }

    public function test_el_administrador_no_edita_usuarios(): void
    {
        $gerente = $this->usuario();

        $this->actingAs($gerente)->get("/usuarios/{$gerente->id}/editar")->assertForbidden();
        $this->actingAs($gerente)->put("/usuarios/{$gerente->id}", ['name' => 'X', 'rol' => 'superadmin'])->assertForbidden();
    }
}
