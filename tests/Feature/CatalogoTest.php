<?php

namespace Tests\Feature;

use App\Models\Ajuste;
use App\Models\Producto;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Etapa 2: catálogo público desde la base, y la barra + "✎ Editar" solo con sesión. */
class CatalogoTest extends TestCase
{
    public function test_las_paginas_llevan_cabeceras_de_seguridad_y_los_scripts_su_nonce(): void
    {
        foreach (['/', '/panel'] as $url) {
            $respuesta = $this->get($url)
                ->assertHeader('X-Content-Type-Options', 'nosniff')
                ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
                ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');

            $csp = $respuesta->headers->get('Content-Security-Policy');
            $this->assertStringContainsString("object-src 'none'", $csp);
            $this->assertStringContainsString("frame-ancestors 'self'", $csp);
            $this->assertStringNotContainsString("script-src 'self' 'unsafe-inline'", $csp);
        }

        // El script de adentro del catálogo (window.TIENDA…) lleva el mismo nonce que la política.
        $respuesta = $this->get('/');
        preg_match("/'nonce-([^']+)'/", $respuesta->headers->get('Content-Security-Policy'), $m);
        $respuesta->assertSee('<script nonce="'.$m[1].'">', false);
    }

    public function test_el_nombre_de_una_prenda_con_codigo_se_muestra_como_texto(): void
    {
        $this->seed();
        \App\Models\Producto::query()->first()->update(['nombre' => '<script>alert(1)</script>']);

        $html = $this->get('/')->getContent();
        $this->assertStringNotContainsString('<script>alert(1)</script>', $html);
    }

    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    /** Lo que se le manda a main.js en window.DATOS. */
    private function datos(string $url, ?User $user = null): array
    {
        $html = ($user ? $this->actingAs($user) : $this)->get($url)->assertOk()->getContent();
        preg_match("/window\\.DATOS = JSON\\.parse\\('(.*?)'\\);/s", $html, $m);
        $this->assertNotEmpty($m, 'No se encontró window.DATOS en la página');

        return json_decode(json_decode('"'.$m[1].'"'), true);
    }

    public function test_la_portada_trae_las_prendas_de_la_base_con_la_forma_de_data_js(): void
    {
        $datos = $this->datos('/');
        $this->assertCount(27, $datos);

        $rompevientos = $datos[0];
        $this->assertSame(28, $rompevientos['id']);
        $this->assertSame('rompevientos-rojo-blanco', $rompevientos['slug']);
        $this->assertSame('deportivos', $rompevientos['categoria']);
        $this->assertEquals(300, $rompevientos['precio']);
        $this->assertSame(['hombre-03', 'mujer-05'], $rompevientos['giros']);
        $this->assertSame(['hombre-03', 'mujer-05'], $rompevientos['enModelos']);
        $this->assertSame(['S', 'M', 'L', 'XL'], $rompevientos['tallas']);
        $this->assertStringEndsWith('/storage/productos/rompevientos-rojo-blanco/front.webp', $rompevientos['front']);
        // Sin foto de espalda, "back" repite la de frente (como en data.js).
        $this->assertSame($rompevientos['front'], $rompevientos['back']);
    }

    public function test_el_comprador_no_ve_la_barra_ni_los_botones_de_editar(): void
    {
        $html = $this->get('/')->assertOk()->getContent();

        $this->assertStringNotContainsString('barra-tienda', $html);
        $this->assertStringNotContainsString('tienda.css', $html);
        $this->assertStringNotContainsString('/panel', $html);
        $this->assertStringNotContainsString('Cuenta', $html);
        $this->assertArrayNotHasKey('editar', $this->datos('/')[0]);
    }

    public function test_con_sesion_se_ve_la_barra_y_cada_prenda_trae_editar(): void
    {
        $tienda = User::where('rol', 'usuario')->first();

        $this->actingAs($tienda)->get('/')
            ->assertOk()
            ->assertSee('barra-tienda', false)
            ->assertSee('+ Nueva', false)
            ->assertSee(route('panel.prendas.create'), false)
            ->assertSee('<meta name="robots" content="noindex, nofollow">', false);

        $datos = $this->datos('/', $tienda);
        $this->assertSame(route('panel.prendas.edit', 'rompevientos-rojo-blanco'), $datos[0]['editar']);
    }

    public function test_pagina_de_la_prenda(): void
    {
        $this->get('/prenda/rompevientos-rojo-blanco')
            ->assertOk()
            ->assertSee('<title>Rompevientos Rojo y Blanco — ASFALTO</title>', false)
            ->assertSee('data-slug="rompevientos-rojo-blanco"', false)
            ->assertDontSee('Editar esta prenda');

        $this->actingAs(User::where('rol', 'usuario')->first())
            ->get('/prenda/rompevientos-rojo-blanco')
            ->assertSee('Editar esta prenda');
    }

    public function test_prenda_que_no_existe_da_404(): void
    {
        $this->get('/prenda/no-existe')->assertNotFound();
    }

    public function test_prenda_oculta_solo_la_ve_la_tienda(): void
    {
        Producto::where('slug', 'buzo-gris-rojo')->update(['visible' => false]);

        $this->get('/prenda/buzo-gris-rojo')->assertNotFound();
        $this->assertNotContains('buzo-gris-rojo', array_column($this->datos('/'), 'slug'));

        $this->actingAs(User::where('rol', 'usuario')->first())
            ->get('/prenda/buzo-gris-rojo')
            ->assertOk()
            ->assertSee('está <strong>oculta</strong>', false);
    }

    public function test_regla_mostrar_solo_prendas_con_modelo(): void
    {
        Ajuste::guardar('solo_con_modelo', '1');

        $slugs = array_column($this->datos('/'), 'slug');

        // Quedan el rompevientos (tiene modelo) y la gorra (giro propio); las de ropa gris se ocultan.
        $this->assertSame(['rompevientos-rojo-blanco', 'gorra-cinco-paneles'], $slugs);
    }

    public function test_el_tema_y_la_marca_salen_de_ajustes(): void
    {
        Ajuste::guardar('tema', 'esmeralda');
        Ajuste::guardar('marca', 'OTRA TIENDA');

        $this->get('/')
            ->assertSee('data-tema="esmeralda"', false)
            ->assertSee('OTRA TIENDA');
    }

    public function test_el_boton_color_solo_lo_ve_quien_tiene_sesion(): void
    {
        $tiendaJs = fn ($r) => json_decode(json_decode('"'.(preg_match("/window\\.TIENDA = JSON\\.parse\\('(.*?)'\\);/s", $r->getContent(), $m) ? $m[1] : '').'"'), true);

        $this->assertFalse($tiendaJs($this->get('/'))['botonColor']);
        $this->assertTrue($tiendaJs($this->actingAs(User::where('rol', 'usuario')->first())->get('/'))['botonColor']);
    }

    public function test_el_color_elegido_se_guarda_para_toda_la_tienda(): void
    {
        $this->postJson('/panel/tema', ['tema' => 'atardecer'])->assertUnauthorized();

        $this->actingAs(User::where('rol', 'usuario')->first())
            ->postJson('/panel/tema', ['tema' => 'atardecer'])
            ->assertOk();
        $this->actingAs(User::where('rol', 'usuario')->first())
            ->postJson('/panel/tema', ['tema' => 'rojo-chillon'])
            ->assertUnprocessable();

        auth()->logout();
        $this->get('/')->assertSee('data-tema="atardecer"', false);      // compradores
        $this->get('/panel')->assertSee('data-tema="atardecer"', false); // pantalla de ingreso
    }

    public function test_editar_y_nueva_prenda_piden_sesion(): void
    {
        $this->get('/panel/prendas/nueva')->assertRedirect('/panel');
        $this->get('/panel/prendas/rompevientos-rojo-blanco/editar')->assertRedirect('/panel');

        $this->actingAs(User::where('rol', 'usuario')->first())
            ->get('/panel/prendas/rompevientos-rojo-blanco/editar')
            ->assertOk()
            ->assertSee('Rompevientos Rojo y Blanco');
    }
}
