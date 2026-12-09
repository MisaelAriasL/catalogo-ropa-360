<?php

namespace Tests\Feature\Auth;

use App\Models\RegistroIngreso;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Ingreso al panel: solo por /panel, con usuario o correo, límite de intentos y registro. */
class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_panel_sin_sesion_muestra_el_ingreso_con_noindex(): void
    {
        $this->get('/panel')
            ->assertOk()
            ->assertSee('Acceso tienda')
            ->assertSee('<meta name="robots" content="noindex, nofollow">', false)
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow');
    }

    public function test_no_existen_login_ni_registro_publicos(): void
    {
        $this->get('/login')->assertNotFound();
        $this->get('/register')->assertNotFound();
        $this->post('/register', ['email' => 'x@x.com'])->assertNotFound();
        $this->get('/forgot-password')->assertNotFound();
    }

    public function test_la_pagina_publica_no_enlaza_al_panel(): void
    {
        $this->get('/')->assertOk()->assertDontSee('/panel')->assertDontSee('Iniciar sesión');
    }

    public function test_robots_txt_bloquea_el_panel(): void
    {
        $this->assertStringContainsString('Disallow: /panel', file_get_contents(public_path('robots.txt')));
    }

    public function test_ingresa_con_el_correo_y_va_al_catalogo(): void
    {
        $user = User::factory()->create();

        $this->post('/panel', ['login' => $user->email, 'password' => 'password'])
            ->assertRedirect('/');

        $this->assertAuthenticatedAs($user);
        $this->assertNotNull($user->fresh()->ultimo_ingreso_en);
        $this->assertDatabaseHas('registro_ingresos', ['user_id' => $user->id, 'resultado' => 'correcto']);
    }

    public function test_ingresa_con_el_usuario_sin_importar_mayusculas(): void
    {
        $user = User::factory()->create(['usuario' => 'asfalto']);

        $this->post('/panel', ['login' => '  ASFALTO ', 'password' => 'password']);

        $this->assertAuthenticatedAs($user);
    }

    public function test_con_sesion_panel_muestra_el_inicio(): void
    {
        $user = User::factory()->create(['name' => 'ASFALTO']);

        $this->actingAs($user)->get('/panel')
            ->assertOk()
            ->assertSee('Hola, ASFALTO')
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow');
    }

    public function test_contrasena_incorrecta_no_ingresa_y_queda_registrado(): void
    {
        $user = User::factory()->create();

        $this->from('/panel')->post('/panel', ['login' => $user->email, 'password' => 'otra-clave'])
            ->assertRedirect('/panel')
            ->assertSessionHasErrors(['login' => 'El usuario o la contraseña no son correctos.']);

        $this->assertGuest();
        $this->assertDatabaseHas('registro_ingresos', ['user_id' => $user->id, 'resultado' => 'fallido']);
    }

    public function test_usuario_que_no_existe_tambien_queda_registrado(): void
    {
        $this->post('/panel', ['login' => 'nadie', 'password' => 'x']);

        $this->assertGuest();
        $this->assertDatabaseHas('registro_ingresos', ['user_id' => null, 'login' => 'nadie', 'resultado' => 'fallido']);
    }

    public function test_se_bloquea_despues_de_5_intentos_fallidos(): void
    {
        $user = User::factory()->create();

        for ($i = 0; $i < 5; $i++) {
            $this->post('/panel', ['login' => $user->email, 'password' => 'mala']);
        }

        // Aunque ahora ponga la contraseña correcta, sigue bloqueado.
        $this->post('/panel', ['login' => $user->email, 'password' => 'password'])
            ->assertSessionHasErrors('login');

        $this->assertGuest();
        $this->assertSame(1, RegistroIngreso::where('resultado', 'bloqueado')->count());
        $this->assertStringContainsString('Demasiados intentos', session('errors')->first('login'));
    }

    public function test_cuenta_inactiva_no_puede_ingresar(): void
    {
        $user = User::factory()->inactivo()->create();

        $this->post('/panel', ['login' => $user->email, 'password' => 'password'])
            ->assertSessionHasErrors(['login' => 'Esta cuenta está desactivada. Escribe al administrador.']);

        $this->assertGuest();
        $this->assertDatabaseHas('registro_ingresos', ['user_id' => $user->id, 'resultado' => 'inactivo']);
    }

    public function test_cuenta_desactivada_con_sesion_abierta_se_cierra(): void
    {
        $user = User::factory()->inactivo()->create();

        $this->actingAs($user)->get('/panel/cuenta')->assertRedirect('/panel');

        $this->assertGuest();
    }

    public function test_cerrar_sesion_vuelve_al_ingreso(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post('/panel/salir')->assertRedirect('/panel');

        $this->assertGuest();
    }

    public function test_paginas_del_panel_sin_sesion_mandan_al_ingreso(): void
    {
        $this->get('/panel/cuenta')->assertRedirect('/panel');
    }
}
