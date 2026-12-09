<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** "Mi cuenta" en /panel/cuenta. */
class ProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_se_ve_la_pagina_de_mi_cuenta(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get('/panel/cuenta')->assertOk()->assertSee('Datos de la cuenta');
    }

    public function test_se_pueden_cambiar_nombre_usuario_y_correo(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->patch('/panel/cuenta', ['name' => 'ASFALTO', 'usuario' => 'Asfalto.BO', 'email' => 'Tienda@Asfalto.com.bo'])
            ->assertSessionHasNoErrors()
            ->assertRedirect('/panel/cuenta');

        $user->refresh();
        $this->assertSame('ASFALTO', $user->name);
        $this->assertSame('asfalto.bo', $user->usuario);
        $this->assertSame('tienda@asfalto.com.bo', $user->email);
    }

    public function test_el_usuario_no_puede_tener_espacios_ni_arroba(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->patch('/panel/cuenta', ['name' => 'X', 'usuario' => 'mi tienda@', 'email' => $user->email])
            ->assertSessionHasErrors('usuario');
    }

    public function test_no_se_puede_cambiar_el_rol_desde_el_formulario(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->patch('/panel/cuenta', ['name' => 'X', 'usuario' => 'tienda1', 'email' => $user->email, 'rol' => 'administrador', 'activo' => 0]);

        $user->refresh();
        $this->assertSame('usuario', $user->rol);
        $this->assertTrue($user->activo);
    }

    public function test_no_hay_ruta_para_borrar_la_cuenta(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->delete('/panel/cuenta', ['password' => 'password'])->assertStatus(405);
        $this->assertNotNull($user->fresh());
    }
}
