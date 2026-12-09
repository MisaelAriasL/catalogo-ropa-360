<?php

namespace Tests\Feature;

use App\Models\Ajuste;
use App\Models\Categoria;
use App\Models\Producto;
use App\Models\User;
use Database\Seeders\CategoriaSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Etapa 5: ajustes de la tienda, marca/logo (solo administrador) y categorías. */
class PanelAjustesTest extends TestCase
{
    use RefreshDatabase;

    private User $usuario;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        $this->seed(CategoriaSeeder::class);
        $this->usuario = User::factory()->create();
        $this->admin = User::factory()->administrador()->create();
    }

    private function ajustes(array $cambios = []): array
    {
        return array_merge([
            'whatsapp' => '59170000000', 'instagram' => '', 'tiktok' => '', 'tema' => 'dorado',
            'portada_antetitulo' => 'Envíos a todo el país', 'portada_titulo' => "Ropa para\nganar *siempre*",
            'portada_bajada' => 'Texto de prueba', 'portada_mensaje' => 'Hola, quiero info', 'portada_franja' => 'Uno ✦ Dos',
            'equipo_mostrar' => '1', 'equipo_titulo' => 'Tu *equipo*', 'equipo_puntos' => "Punto A\nPunto B",
            'equipo_texto' => 'Escríbenos', 'equipo_mensaje' => 'Quiero cotizar',
        ], $cambios);
    }

    // ------------------------------------------------------------------ ajustes generales

    public function test_usuario_y_administrador_entran_a_ajustes(): void
    {
        $this->get('/panel/ajustes')->assertRedirect('/panel');
        $this->actingAs($this->usuario)->get('/panel/ajustes')->assertOk()->assertSee('WhatsApp y redes');
        $this->actingAs($this->admin)->get('/panel/ajustes')->assertOk();
    }

    public function test_guardar_ajustes_y_se_ven_en_el_catalogo(): void
    {
        $this->actingAs($this->usuario)->put('/panel/ajustes', $this->ajustes([
            'whatsapp' => '+591 7123-4567', 'instagram' => 'instagram.com/mitienda', 'tema' => 'atardecer',
        ]))->assertRedirect('/panel/ajustes')->assertSessionHasNoErrors();

        $this->assertSame('59171234567', Ajuste::valor('whatsapp'));
        $this->assertSame('https://instagram.com/mitienda', Ajuste::valor('instagram'));

        auth()->logout();
        $this->get('/')
            ->assertSee('data-tema="atardecer"', false)
            ->assertSee('Envíos a todo el país')
            ->assertSee('Ropa para<br>ganar <em>siempre</em>', false)
            ->assertSee('Uno ✦ Dos')
            ->assertSee('Punto B')
            ->assertSee('data-wa="Quiero cotizar"', false);
    }

    public function test_en_los_textos_no_se_puede_meter_codigo(): void
    {
        $this->actingAs($this->usuario)->put('/panel/ajustes', $this->ajustes([
            'portada_titulo' => '<script>alert(1)</script> *hola*',
        ]))->assertSessionHasNoErrors();

        auth()->logout();
        $this->get('/')
            ->assertDontSee('<script>alert(1)</script>', false)
            ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt; <em>hola</em>', false);
    }

    public function test_esconder_el_bloque_de_equipo(): void
    {
        $this->actingAs($this->usuario)->put('/panel/ajustes', $this->ajustes(['equipo_mostrar' => null]));

        auth()->logout();
        $this->get('/')->assertDontSee('id="titulo-equipo"', false);
    }

    public function test_whatsapp_invalido(): void
    {
        $this->actingAs($this->usuario)->put('/panel/ajustes', $this->ajustes(['whatsapp' => '123']))
            ->assertSessionHasErrors('whatsapp');
    }

    // ------------------------------------------------------------------ marca y logo (solo administrador)

    public function test_el_usuario_no_cambia_la_marca_ni_el_logo(): void
    {
        $this->actingAs($this->usuario)->get('/panel/ajustes')
            ->assertSee('El nombre y el logo los cambia el administrador')
            ->assertDontSee('name="marca"', false);

        $this->actingAs($this->usuario)->post('/panel/ajustes/marca', ['marca' => 'OTRA'])->assertForbidden();
        $this->assertNotSame('OTRA', Ajuste::valor('marca'));
    }

    public function test_el_administrador_cambia_la_marca_y_sube_el_logo(): void
    {
        $this->actingAs($this->admin)->post('/panel/ajustes/marca', [
            'marca' => 'ASFALTO BOLIVIA',
            'logo' => UploadedFile::fake()->image('logo de la empresa.png', 400, 120),
        ])->assertRedirect('/panel/ajustes')->assertSessionHasNoErrors();

        $logo = Ajuste::valor('logo');
        $this->assertSame('ASFALTO BOLIVIA', Ajuste::valor('marca'));
        $this->assertStringStartsWith('marca/logo-', $logo);   // nombre puesto por el sistema
        Storage::disk('public')->assertExists($logo);

        auth()->logout();
        $this->get('/')->assertSee('class="logo-imagen" src="'.asset('storage/'.$logo).'"', false);
        $this->get('/panel')->assertSee(asset('storage/'.$logo), false);   // pantalla de ingreso

        // Quitar el logo: vuelve el nombre escrito y se borra el archivo.
        $this->actingAs($this->admin)->post('/panel/ajustes/marca', ['marca' => 'ASFALTO BOLIVIA', 'quitar_logo' => '1']);
        $this->assertSame('', Ajuste::valor('logo'));
        Storage::disk('public')->assertMissing($logo);
    }

    public function test_el_logo_no_puede_ser_svg_ni_otra_cosa(): void
    {
        $svg = UploadedFile::fake()->createWithContent('logo.svg', '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>');

        $this->actingAs($this->admin)->post('/panel/ajustes/marca', ['marca' => 'X', 'logo' => $svg])
            ->assertSessionHasErrors('logo');
    }

    // ------------------------------------------------------------------ categorías

    public function test_crear_y_editar_categoria(): void
    {
        $this->actingAs($this->usuario)->post('/panel/categorias', ['nombre' => 'Poleras de entrenamiento', 'cuidados' => 'Agua fría'])
            ->assertRedirect('/panel/categorias');

        $categoria = Categoria::where('nombre', 'Poleras de entrenamiento')->firstOrFail();
        $this->assertSame('poleras-de-entrenamiento', $categoria->slug);
        $this->assertSame(4, $categoria->orden);   // va al final

        // Cambiar el nombre no cambia la dirección (los filtros del catálogo usan el slug).
        $this->actingAs($this->usuario)->put("/panel/categorias/{$categoria->id}", ['nombre' => 'Poleras']);
        $this->assertSame('Poleras', $categoria->fresh()->nombre);
        $this->assertSame('poleras-de-entrenamiento', $categoria->fresh()->slug);
    }

    public function test_no_se_repite_el_nombre_de_una_categoria(): void
    {
        $this->actingAs($this->usuario)->post('/panel/categorias', ['nombre' => 'Deportivos'])
            ->assertSessionHasErrors('nombre');
    }

    public function test_borrar_categoria_solo_si_no_tiene_prendas(): void
    {
        $vacia = Categoria::create(['slug' => 'vacia', 'nombre' => 'Vacía', 'orden' => 9]);
        $conPrendas = Categoria::where('slug', 'deportivos')->firstOrFail();
        Producto::create(['slug' => 'p', 'nombre' => 'P', 'precio' => 1, 'categoria_id' => $conPrendas->id, 'genero' => 'unisex', 'orden' => 1]);

        $this->actingAs($this->usuario)->delete("/panel/categorias/{$conPrendas->id}")
            ->assertSessionHasErrors('categoria');
        $this->assertModelExists($conPrendas);

        $this->actingAs($this->usuario)->delete("/panel/categorias/{$vacia->id}")->assertRedirect('/panel/categorias');
        $this->assertModelMissing($vacia);
    }

    public function test_la_lista_de_categorias_muestra_cuales_se_pueden_borrar(): void
    {
        Producto::create(['slug' => 'p', 'nombre' => 'P', 'precio' => 1, 'categoria_id' => 1, 'genero' => 'unisex', 'orden' => 1]);

        $this->actingAs($this->usuario)->get('/panel/categorias')
            ->assertOk()->assertSee('Deportivos')->assertSee('No se puede borrar')->assertSee('1 prenda');
    }

    public function test_roles_con_nombres_nuevos(): void
    {
        $this->assertSame('Administrador', $this->admin->nombreRol());
        $this->assertSame('Usuario', $this->usuario->nombreRol());
        $this->actingAs($this->admin)->get('/panel')->assertSee('Administrador');
    }
}
