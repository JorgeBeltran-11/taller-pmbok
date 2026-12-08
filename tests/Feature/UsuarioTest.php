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
}
