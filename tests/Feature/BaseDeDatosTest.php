<?php

namespace Tests\Feature;

use App\Models\Ajuste;
use App\Models\Producto;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Tests\TestCase;

/** Etapa 1: tablas, seeders y roles. */
class BaseDeDatosTest extends TestCase
{
    use RefreshDatabase;

    public function test_los_seeders_cargan_el_catalogo_de_ejemplo(): void
    {
        $this->seed();

        $this->assertSame(27, Producto::count());
        $this->assertDatabaseCount('modelos', 10);
        $this->assertDatabaseCount('categorias', 3);

        $rompevientos = Producto::where('slug', 'rompevientos-rojo-blanco')->firstOrFail();
        $this->assertSame(28, $rompevientos->id);                       // mismo id que en data.js
        $this->assertSame('deportivos', $rompevientos->categoria->slug);
        $this->assertEqualsCanonicalizing(['hombre-03', 'mujer-05'], $rompevientos->girosPublicados->pluck('modelo_id')->all());
        $this->assertSame(['S', 'M', 'L', 'XL'], $rompevientos->tallas->pluck('talla')->all());

        $gorra = Producto::where('slug', 'gorra-cinco-paneles')->firstOrFail();
        $this->assertSame(36, $gorra->frames);
        $this->assertSame(['ÚNICA'], $gorra->tallas->pluck('talla')->all());

        $this->assertSame('ASFALTO', Ajuste::valor('marca'));
        $this->assertTrue(User::where('rol', 'administrador')->exists());
        $this->assertTrue(User::where('rol', 'usuario')->exists());
    }

    public function test_los_archivos_de_ejemplo_existen_para_cada_foto(): void
    {
        $origen = database_path('seeders/archivos/');
        $prendas = require database_path('seeders/datos/prendas.php');

        foreach ($prendas as $p) {
            $formato = $p['formato'] ?? 'webp';
            $this->assertFileExists($origen."productos/{$p['slug']}/front.{$formato}");
            if (! empty($p['espalda'])) {
                $this->assertFileExists($origen."productos/{$p['slug']}/back.{$formato}");
            }
            foreach ($p['giros'] ?? [] as $modelo) {
                $this->assertFileExists($origen."productos/{$p['slug']}/giro/{$modelo}/036.webp");
                $this->assertFileExists($origen."productos/{$p['slug']}/modelos/{$modelo}-frente.webp");
            }
        }
    }

    public function test_solo_soporte_tiene_permiso_de_soporte(): void
    {
        $tienda = User::factory()->create();
        $soporte = User::factory()->administrador()->create();

        $this->assertFalse(Gate::forUser($tienda)->allows('administrador'));
        $this->assertTrue(Gate::forUser($soporte)->allows('administrador'));
        $this->assertTrue(Gate::forUser($tienda)->allows('administrar-tienda'));
    }

    public function test_ajuste_cambiado_se_lee_al_momento(): void
    {
        Ajuste::guardar('tema', 'esmeralda');
        $this->assertSame('esmeralda', Ajuste::valor('tema'));

        Ajuste::guardar('tema', 'orquidea');
        $this->assertSame('orquidea', Ajuste::valor('tema'));
    }
}
