<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/** Etapa 3: soporte crea cuentas y cambia contraseñas. */
class PanelUsuariosTest extends TestCase
{
    use RefreshDatabase;

    private User $soporte;

    protected function setUp(): void
    {
        parent::setUp();
        $this->soporte = User::factory()->administrador()->create(['usuario' => 'soporte']);
    }

    public function test_solo_soporte_entra_a_usuarios(): void
    {
        $this->get('/panel/usuarios')->assertRedirect('/panel');
        $this->actingAs(User::factory()->create())->get('/panel/usuarios')->assertForbidden();
        $this->actingAs(User::factory()->create())->post('/panel/usuarios', [])->assertForbidden();
        $this->actingAs($this->soporte)->get('/panel/usuarios')->assertOk()->assertSee('Últimos intentos de ingreso');
    }

    public function test_el_menu_de_la_tienda_no_muestra_usuarios(): void
    {
        $this->actingAs(User::factory()->create())->get('/panel')->assertDontSee('/panel/usuarios');
        $this->actingAs($this->soporte)->get('/panel')->assertSee('/panel/usuarios');
    }

    public function test_soporte_crea_una_cuenta_con_contrasena_simple(): void
    {
        $this->actingAs($this->soporte)->post('/panel/usuarios', [
            'name' => 'Vendedor', 'usuario' => 'Vendedor', 'email' => 'v@asfalto.com.bo',
            'rol' => 'usuario', 'activo' => '1',
            'password' => 'venta', 'password_confirmation' => 'venta',
        ])->assertRedirect('/panel/usuarios')->assertSessionHasNoErrors();

        $cuenta = User::where('usuario', 'vendedor')->firstOrFail();
        $this->assertSame('usuario', $cuenta->rol);
        $this->assertTrue(Hash::check('venta', $cuenta->password));

        // Y puede ingresar.
        auth()->logout();
        $this->post('/panel', ['login' => 'vendedor', 'password' => 'venta']);
        $this->assertAuthenticatedAs($cuenta);
    }

    public function test_cambiar_contrasena_cierra_sus_sesiones(): void
    {
        $cuenta = User::factory()->create();
        DB::table('sessions')->insert(['id' => 'abc', 'user_id' => $cuenta->id, 'payload' => 'x', 'last_activity' => time()]);

        $this->actingAs($this->soporte)->put("/panel/usuarios/{$cuenta->id}", [
            'name' => $cuenta->name, 'usuario' => $cuenta->usuario, 'email' => $cuenta->email,
            'rol' => 'usuario', 'activo' => '1',
            'password' => 'nueva', 'password_confirmation' => 'nueva',
        ])->assertRedirect('/panel/usuarios');

        $this->assertTrue(Hash::check('nueva', $cuenta->fresh()->password));
        $this->assertDatabaseMissing('sessions', ['id' => 'abc']);
    }

    public function test_dejar_la_contrasena_vacia_no_la_cambia(): void
    {
        $cuenta = User::factory()->create();
        $antes = $cuenta->password;

        $this->actingAs($this->soporte)->put("/panel/usuarios/{$cuenta->id}", [
            'name' => 'Otro nombre', 'usuario' => $cuenta->usuario, 'email' => $cuenta->email,
            'rol' => 'usuario', 'activo' => '1', 'password' => '', 'password_confirmation' => '',
        ])->assertSessionHasNoErrors();

        $this->assertSame($antes, $cuenta->fresh()->password);
        $this->assertSame('Otro nombre', $cuenta->fresh()->name);
    }

    public function test_desactivar_una_cuenta(): void
    {
        $cuenta = User::factory()->create();

        $this->actingAs($this->soporte)->put("/panel/usuarios/{$cuenta->id}", [
            'name' => $cuenta->name, 'usuario' => $cuenta->usuario, 'email' => $cuenta->email, 'rol' => 'usuario',
        ]); // sin "activo" = desmarcado

        $this->assertFalse($cuenta->fresh()->activo);
    }

    public function test_soporte_no_puede_quitarse_su_propio_rol_ni_desactivarse(): void
    {
        $this->actingAs($this->soporte)->put("/panel/usuarios/{$this->soporte->id}", [
            'name' => 'S', 'usuario' => 'soporte', 'email' => $this->soporte->email, 'rol' => 'usuario', 'activo' => '1',
        ])->assertSessionHasErrors('rol');

        $this->assertSame('administrador', $this->soporte->fresh()->rol);
    }

    public function test_usuario_y_correo_repetidos(): void
    {
        $otra = User::factory()->create(['usuario' => 'asfalto']);

        $this->actingAs($this->soporte)->post('/panel/usuarios', [
            'name' => 'X', 'usuario' => 'asfalto', 'email' => $otra->email, 'rol' => 'usuario',
            'password' => 'abcd', 'password_confirmation' => 'abcd',
        ])->assertSessionHasErrors(['usuario', 'email']);
    }

    public function test_las_contrasenas_deben_coincidir(): void
    {
        $this->actingAs($this->soporte)->post('/panel/usuarios', [
            'name' => 'X', 'usuario' => 'nuevo', 'email' => 'n@x.com', 'rol' => 'usuario',
            'password' => 'abcd', 'password_confirmation' => 'otra',
        ])->assertSessionHasErrors('password');
    }
}
