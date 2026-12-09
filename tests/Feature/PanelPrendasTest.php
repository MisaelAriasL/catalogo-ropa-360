<?php

namespace Tests\Feature;

use App\Jobs\ProcesarFotoPrenda;
use App\Models\Categoria;
use App\Models\FotoProducto;
use App\Models\Producto;
use App\Models\User;
use App\Services\FotosPrenda;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Etapa 3: panel de prendas. */
class PanelPrendasTest extends TestCase
{
    use RefreshDatabase;

    private User $tienda;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        Storage::fake('local');
        Queue::fake();
        $this->seed([\Database\Seeders\CategoriaSeeder::class, \Database\Seeders\ModeloSeeder::class]);
        $this->tienda = User::factory()->create();
    }

    private function datos(array $cambios = []): array
    {
        return array_merge([
            'nombre' => 'Buzo Celeste',
            'precio' => '275,50',
            'categoria_id' => Categoria::where('slug', 'deportivos')->value('id'),
            'genero' => 'unisex',
            'descripcion' => 'Buzo de prueba',
            'visible' => '1',
            'quitar_fondo' => '1',
            'foto_frente' => UploadedFile::fake()->image('mi foto.jpg', 800, 1000),
        ], $cambios);
    }

    public function test_la_lista_pide_sesion_y_muestra_las_prendas(): void
    {
        $this->get('/panel/prendas')->assertRedirect('/panel');

        $this->actingAs($this->tienda)->post('/panel/prendas', $this->datos());

        $this->actingAs($this->tienda)->get('/panel/prendas')->assertOk()->assertSee('Buzo Celeste');
    }

    public function test_crear_prenda_guarda_datos_y_manda_la_foto_a_la_cola(): void
    {
        $this->actingAs($this->tienda)->post('/panel/prendas', $this->datos())
            ->assertRedirect('/panel/prendas/buzo-celeste/editar')
            ->assertSessionHasNoErrors();

        $producto = Producto::where('slug', 'buzo-celeste')->firstOrFail();
        $this->assertEquals(275.5, (float) $producto->precio);
        $this->assertSame(1, $producto->orden);   // las nuevas van primero
        // El formulario no pide tallas: van las de siempre.
        $this->assertSame(['S', 'M', 'L', 'XL'], $producto->tallas->pluck('talla')->all());

        $foto = $producto->fotos()->firstOrFail();
        $this->assertSame('frente', $foto->lado);
        $this->assertSame('pendiente', $foto->estado);
        // El nombre lo inventa el sistema (no "mi foto.jpg") y el original queda privado.
        $this->assertStringStartsWith("originales/productos/{$producto->id}/frente-", $foto->ruta_original);
        $this->assertStringNotContainsString('mi foto', $foto->ruta_original);
        Storage::disk('local')->assertExists($foto->ruta_original);

        Queue::assertPushed(ProcesarFotoPrenda::class, fn ($job) => $job->foto->is($foto) && $job->quitarFondo);
    }

    public function test_el_slug_no_se_repite(): void
    {
        $this->actingAs($this->tienda)->post('/panel/prendas', $this->datos());
        $this->actingAs($this->tienda)->post('/panel/prendas', $this->datos());

        $this->assertDatabaseHas('productos', ['slug' => 'buzo-celeste-2']);
    }

    public function test_validaciones(): void
    {
        $this->actingAs($this->tienda)
            ->post('/panel/prendas', $this->datos(['nombre' => '', 'precio' => 'gratis', 'categoria_id' => '', 'foto_frente' => null]))
            ->assertSessionHasErrors(['nombre', 'precio', 'categoria_id', 'foto_frente']);

        $this->assertSame(0, Producto::count());
    }

    public function test_no_acepta_archivos_que_no_son_imagenes_ni_fotos_muy_grandes(): void
    {
        $this->actingAs($this->tienda)
            ->post('/panel/prendas', $this->datos(['foto_frente' => UploadedFile::fake()->create('virus.php', 10, 'application/x-php')]))
            ->assertSessionHasErrors('foto_frente');

        $this->actingAs($this->tienda)
            ->post('/panel/prendas', $this->datos(['foto_frente' => UploadedFile::fake()->image('grande.jpg', 800, 800)->size(11000)]))
            ->assertSessionHasErrors('foto_frente');

        $this->actingAs($this->tienda)
            ->post('/panel/prendas', $this->datos(['foto_frente' => UploadedFile::fake()->image('chica.jpg', 100, 100)]))
            ->assertSessionHasErrors('foto_frente');
    }

    public function test_editar_sin_foto_nueva_vuelve_al_catalogo_y_no_toca_slug_ni_tallas(): void
    {
        $this->actingAs($this->tienda)->post('/panel/prendas', $this->datos());
        $producto = Producto::firstOrFail();
        $producto->tallas()->delete();
        $producto->tallas()->create(['talla' => 'ÚNICA', 'orden' => 1]);
        Queue::fake();

        // Sin foto nueva: vuelve a la página de la prenda en el catálogo, con el aviso.
        $this->actingAs($this->tienda)
            ->put('/panel/prendas/buzo-celeste', $this->datos(['nombre' => 'Buzo Celeste Nuevo', 'precio' => '300', 'foto_frente' => null]))
            ->assertRedirect('/prenda/buzo-celeste')
            ->assertSessionHas('aviso', 'Cambios guardados ✓');

        $producto->refresh();
        $this->assertSame('Buzo Celeste Nuevo', $producto->nombre);
        $this->assertSame('buzo-celeste', $producto->slug);
        $this->assertSame(['ÚNICA'], $producto->tallas->pluck('talla')->all());
        Queue::assertNothingPushed();
    }

    public function test_editar_con_foto_nueva_se_queda_en_el_formulario(): void
    {
        $this->actingAs($this->tienda)->post('/panel/prendas', $this->datos());

        $this->actingAs($this->tienda)
            ->put('/panel/prendas/buzo-celeste', $this->datos())
            ->assertRedirect('/panel/prendas/buzo-celeste/editar');
    }

    public function test_el_formulario_no_pide_tallas_y_cancelar_va_al_catalogo(): void
    {
        $this->actingAs($this->tienda)->get('/panel/prendas/nueva')
            ->assertOk()
            ->assertDontSee('name="tallas', false)
            ->assertSee('href="'.route('inicio').'#catalogo"', false);
    }

    public function test_quitar_la_foto_de_espalda(): void
    {
        $this->actingAs($this->tienda)->post('/panel/prendas', $this->datos([
            'foto_espalda' => UploadedFile::fake()->image('espalda.jpg', 800, 1000),
        ]));
        $espalda = FotoProducto::where('lado', 'espalda')->firstOrFail();

        $this->actingAs($this->tienda)->put('/panel/prendas/buzo-celeste', $this->datos(['foto_frente' => null, 'quitar_espalda' => '1']));

        $this->assertModelMissing($espalda);
        Storage::disk('local')->assertMissing($espalda->ruta_original);
    }

    public function test_procesar_foto_llama_a_python_y_deja_la_foto_lista(): void
    {
        $this->actingAs($this->tienda)->post('/panel/prendas', $this->datos());
        $foto = FotoProducto::firstOrFail();

        // Python simulado: "crea" el archivo de salida y responde bien.
        Process::fake(function ($proceso) {
            @mkdir(dirname($proceso->command[3]), 0777, true); // el script real también crea la carpeta
            file_put_contents($proceso->command[3], 'webp');

            return Process::result('listo');
        });

        app(FotosPrenda::class)->procesar($foto);

        $foto->refresh();
        $this->assertSame('lista', $foto->estado);
        $this->assertStringStartsWith('productos/buzo-celeste/frente-', $foto->ruta);
        Process::assertRan(fn ($proceso) => str_ends_with($proceso->command[1], 'procesar-foto.py') && ! in_array('--sin-quitar-fondo', $proceso->command, true));
    }

    public function test_si_python_falla_la_foto_queda_con_error(): void
    {
        $this->actingAs($this->tienda)->post('/panel/prendas', $this->datos());
        $foto = FotoProducto::firstOrFail();
        Process::fake(fn () => Process::result('', 'ValueError: no se encontró la prenda en la foto', 1));

        $job = new ProcesarFotoPrenda($foto);
        try {
            $job->handle(app(FotosPrenda::class));
            $this->fail('Debía fallar');
        } catch (\RuntimeException $e) {
            $job->failed($e);
        }

        $foto->refresh();
        $this->assertSame('error', $foto->estado);
        $this->assertStringContainsString('no se encontró la prenda', $foto->error);
    }

    public function test_estado_de_las_fotos_en_json(): void
    {
        $this->actingAs($this->tienda)->post('/panel/prendas', $this->datos());

        $this->actingAs($this->tienda)->getJson('/panel/prendas/buzo-celeste/fotos')
            ->assertOk()
            ->assertJsonPath('frente.estado', 'pendiente');
    }

    public function test_ocultar_y_mostrar(): void
    {
        $this->actingAs($this->tienda)->post('/panel/prendas', $this->datos());

        $this->actingAs($this->tienda)->patchJson('/panel/prendas/buzo-celeste/visible')->assertJson(['visible' => false]);
        $this->assertFalse(Producto::firstOrFail()->visible);
        $this->get('/prenda/buzo-celeste')->assertOk(); // la tienda la ve (sesión)

        auth()->logout();
        $this->get('/prenda/buzo-celeste')->assertNotFound(); // el comprador no
    }

    public function test_ordenar_arrastrando(): void
    {
        foreach (['Uno', 'Dos', 'Tres'] as $nombre) {
            $this->actingAs($this->tienda)->post('/panel/prendas', $this->datos(['nombre' => $nombre]));
        }
        // Las nuevas van primero: el orden actual es Tres, Dos, Uno.
        $ids = Producto::orderBy('orden')->pluck('id', 'nombre');

        $this->actingAs($this->tienda)
            ->postJson('/panel/prendas/orden', ['ids' => [$ids['Uno'], $ids['Tres'], $ids['Dos']]])
            ->assertOk();

        $this->assertSame(['Uno', 'Tres', 'Dos'], Producto::orderBy('orden')->pluck('nombre')->all());
    }

    public function test_borrar_quita_la_prenda_y_sus_archivos(): void
    {
        $this->actingAs($this->tienda)->post('/panel/prendas', $this->datos());
        $producto = Producto::firstOrFail();
        Storage::disk('public')->put('productos/buzo-celeste/frente-x.webp', 'x');

        $this->actingAs($this->tienda)->delete('/panel/prendas/buzo-celeste')->assertRedirect('/panel/prendas');

        $this->assertModelMissing($producto);
        $this->assertDatabaseCount('fotos_producto', 0);
        $this->assertDatabaseCount('producto_tallas', 0);
        Storage::disk('public')->assertMissing('productos/buzo-celeste');
        Storage::disk('local')->assertMissing("originales/productos/{$producto->id}");
    }
}
