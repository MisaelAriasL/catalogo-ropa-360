<?php

namespace Tests\Feature;

use App\Jobs\ProcesarGiro;
use App\Models\Categoria;
use App\Models\Giro;
use App\Models\Producto;
use App\Models\User;
use App\Services\GirosPrenda;
use App\Support\Catalogo;
use Database\Seeders\CategoriaSeeder;
use Database\Seeders\ModeloSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

/**
 * Etapa 4: video de Flow → giro 360°. El modelo es la PERSONA DEL VIDEO (hombre o mujer),
 * no uno de los 10 modelos fijos. Puede haber varios por grupo y se muestra el publicado.
 */
class PanelGirosTest extends TestCase
{
    use RefreshDatabase;

    private User $tienda;

    private Producto $producto;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        Storage::fake('local');
        Queue::fake();
        $this->seed([CategoriaSeeder::class, ModeloSeeder::class]);
        $this->tienda = User::factory()->create();
        $this->producto = Producto::create([
            'slug' => 'buzo-prueba', 'nombre' => 'Buzo Prueba', 'precio' => 250,
            'categoria_id' => 1, 'genero' => 'unisex', 'visible' => true, 'orden' => 1,
        ]);
    }

    /** Un "video" chiquito que el sistema reconoce como MP4 (por su cabecera). */
    private function video(string $nombre = 'giro.mp4'): UploadedFile
    {
        $ruta = tempnam(sys_get_temp_dir(), 'vid');
        file_put_contents($ruta, "\x00\x00\x00\x20ftypisom\x00\x00\x02\x00isomiso2avc1mp41".str_repeat("\x00", 2048));

        return new UploadedFile($ruta, $nombre, 'video/mp4', null, true);
    }

    private function subir(array $datos = []): TestResponse
    {
        return $this->actingAs($this->tienda)->post('/panel/prendas/buzo-prueba/giros', array_merge([
            'grupo' => 'hombre',
            'video' => $this->video(),
            'modo' => 'manual',
            'claves' => [0.9, 2.5, 4.2, 5.8, 7.5],
        ], $datos));
    }

    /** Python simulado: deja las fotos del borrador y responde como el script real. */
    private function pythonSimulado(array $avisos = [], ?bool $revisar = null): void
    {
        $revisar ??= ! empty($avisos);
        Process::fake(function ($proceso) use ($avisos, $revisar) {
            $salida = $proceso->command[3];
            @mkdir($salida, 0777, true);
            foreach (range(1, 36) as $n) {
                file_put_contents(sprintf('%s/%03d.webp', $salida, $n), 'webp');
            }
            file_put_contents("{$salida}/frente.webp", 'frente');
            file_put_contents("{$salida}/espalda.webp", 'espalda');

            return Process::result("PROGRESO 38 38\nRESULTADO ".json_encode([
                'duracion' => 8.0, 'ancho' => 720, 'alto' => 1280,
                'claves' => [[0, 0.9], [90, 2.5], [180, 4.2], [270, 5.8], [360, 7.5]],
                'fotos' => 36, 'sin_pies' => false, 'avisos' => $avisos, 'revisar' => $revisar,
            ]));
        });
    }

    /** Sube un video y lo procesa (con Python simulado). */
    private function giroProcesado(string $grupo = 'hombre', array $avisos = [], ?bool $revisar = null): Giro
    {
        $this->subir(['grupo' => $grupo]);
        $giro = Giro::latest('id')->firstOrFail();
        $this->pythonSimulado($avisos, $revisar);
        app(GirosPrenda::class)->procesar($giro);

        return $giro->refresh();
    }

    private function datosCatalogo(): array
    {
        return collect(app(Catalogo::class)->productos())->firstWhere('slug', 'buzo-prueba');
    }

    // ------------------------------------------------------------------ subir

    public function test_subir_video_va_directo_al_archivo_sin_elegir_entre_los_modelos_fijos(): void
    {
        $this->get('/panel/prendas/buzo-prueba/giros/nuevo')->assertRedirect('/panel');

        $this->actingAs($this->tienda)->get('/panel/prendas/buzo-prueba/giros/nuevo')
            ->assertOk()
            ->assertSee('name="video"', false)
            ->assertSee('name="grupo"', false)          // prenda para los dos: elegir hombre o mujer
            ->assertDontSee('name="modelo_id"', false)
            ->assertDontSee('Hombre 03');

        // Prenda solo de mujer: no se pregunta, va "mujer".
        $this->producto->update(['genero' => 'mujer']);
        $this->actingAs($this->tienda)->get('/panel/prendas/buzo-prueba/giros/nuevo')
            ->assertDontSee('name="grupo"', false)->assertSee('Mujer');
    }

    public function test_subir_video_crea_un_giro_con_carpeta_propia_y_lo_manda_a_la_cola(): void
    {
        $this->subir()->assertRedirect()->assertSessionHasNoErrors();

        $giro = Giro::firstOrFail();
        $this->assertSame('hombre', $giro->grupo);
        $this->assertNull($giro->modelo_id);
        $this->assertMatchesRegularExpression('/^hombre-[a-z0-9]{6}$/', $giro->carpeta);
        $this->assertSame([0.9, 2.5, 4.2, 5.8, 7.5], $giro->puntos_clave);
        $this->assertStringStartsWith("videos/productos/{$this->producto->id}/{$giro->carpeta}-", $giro->video_original);
        Storage::disk('local')->assertExists($giro->video_original);
        Queue::assertPushed(ProcesarGiro::class);
    }

    public function test_cambiar_modelo_muestra_todos_los_videos_subidos_y_se_pueden_borrar_ahi_mismo(): void
    {
        $primero = $this->giroProcesado();
        $segundo = $this->giroProcesado();

        $this->actingAs($this->tienda)->get('/panel/prendas/buzo-prueba/giros/nuevo?grupo=hombre')
            ->assertOk()
            ->assertSee('Videos que ya subiste')
            ->assertSee('Modelo 1')->assertSee('Modelo 2')
            ->assertSee("/panel/prendas/buzo-prueba/giros/{$primero->id}/video", false)
            ->assertSee("/panel/prendas/buzo-prueba/giros/{$segundo->id}/video", false)
            ->assertSee('Usar este');   // el segundo quedó sin publicar

        $this->actingAs($this->tienda)->delete("/panel/prendas/buzo-prueba/giros/{$segundo->id}?desde=subir")
            ->assertRedirect('/panel/prendas/buzo-prueba/giros/nuevo?grupo=hombre');
        $this->assertModelMissing($segundo);
        Storage::disk('local')->assertMissing($segundo->video_original);
    }

    public function test_en_una_prenda_solo_de_mujer_el_video_es_de_mujer_aunque_manden_otra_cosa(): void
    {
        $this->producto->update(['genero' => 'mujer']);

        $this->subir(['grupo' => 'hombre'])->assertSessionHasNoErrors();

        $this->assertSame('mujer', Giro::firstOrFail()->grupo);
    }

    public function test_calcular_solo_no_guarda_puntos(): void
    {
        $this->subir(['modo' => 'auto', 'claves' => null])->assertSessionHasNoErrors();

        $this->assertNull(Giro::firstOrFail()->puntos_clave);
    }

    public function test_validaciones_del_video_y_de_los_puntos(): void
    {
        $this->subir(['video' => null])->assertSessionHasErrors('video');
        $this->subir(['video' => UploadedFile::fake()->image('foto.jpg')])->assertSessionHasErrors('video');
        $this->subir(['grupo' => 'nino'])->assertSessionHasErrors('grupo');
        $this->subir(['claves' => [1, 2, 3]])->assertSessionHasErrors('claves');
        $this->subir(['claves' => [1, 3, 2, 4, 5]])->assertSessionHasErrors('claves'); // desordenados

        $this->assertSame(0, Giro::count());
    }

    // ------------------------------------------------------------------ procesar y publicar

    public function test_el_primer_video_de_un_grupo_se_publica_solo_si_las_revisiones_salen_bien(): void
    {
        $giro = $this->giroProcesado();

        $this->assertSame('listo', $giro->estado);
        $this->assertTrue($giro->publicado);
        Storage::disk('public')->assertExists("productos/buzo-prueba/giro/{$giro->carpeta}/036.webp");
        Storage::disk('public')->assertExists("productos/buzo-prueba/modelos/{$giro->carpeta}-frente.webp");

        // En el catálogo, la prenda trae SU modelo (la persona del video), no uno de los 10 fijos.
        $datos = $this->datosCatalogo();
        $this->assertSame([$giro->carpeta], $datos['giros']);
        $this->assertSame($giro->carpeta, $datos['modelosPropios'][0]['id']);
        $this->assertSame('hombre', $datos['modelosPropios'][0]['genero']);
        $this->assertStringContainsString("modelos/{$giro->carpeta}-frente.webp?v=", $datos['modelosPropios'][0]['frente']);
    }

    public function test_se_puede_corregir_a_mano_la_foto_de_espalda_y_de_frente(): void
    {
        $giro = $this->giroProcesado();               // publicado solo
        $disco = Storage::disk('public');
        $disco->put($giro->carpetaBorrador().'/020.webp', 'foto-20');
        $disco->put($giro->carpetaPublicada().'/020.webp', 'foto-20');
        $antes = $giro->publicado_en;
        $this->travel(1)->minutes();

        $this->actingAs($this->tienda)->get("/panel/prendas/buzo-prueba/giros/{$giro->id}")
            ->assertOk()->assertSee('Usar como foto de espalda');

        $this->actingAs($this->tienda)
            ->post("/panel/prendas/buzo-prueba/giros/{$giro->id}/foto", ['lado' => 'espalda', 'numero' => 20])
            ->assertRedirect()->assertSessionHasNoErrors();

        $giro->refresh();
        $this->assertSame(20, $giro->foto_espalda);
        $this->assertSame('foto-20', $disco->get($giro->carpetaBorrador().'/espalda.webp'));  // vista previa
        $this->assertSame('foto-20', $disco->get($giro->fotoPublicada('espalda')));            // catálogo
        $this->assertTrue($giro->publicado_en->gt($antes));   // nueva versión: el navegador no muestra la vieja

        // Validaciones: lado y número de foto que exista.
        $this->actingAs($this->tienda)->post("/panel/prendas/buzo-prueba/giros/{$giro->id}/foto", ['lado' => 'costado', 'numero' => 3])
            ->assertSessionHasErrors('lado');
        $this->actingAs($this->tienda)->post("/panel/prendas/buzo-prueba/giros/{$giro->id}/foto", ['lado' => 'frente', 'numero' => 99])
            ->assertSessionHasErrors('giro');
        $this->post("/panel/prendas/buzo-prueba/giros/{$giro->id}/foto", ['lado' => 'frente', 'numero' => 1]); // sin sesión
        $this->assertSame(20, $giro->refresh()->foto_espalda);
    }

    public function test_los_consejos_como_sin_pies_no_frenan_la_publicacion(): void
    {
        $giro = $this->giroProcesado('hombre', ['No se ven los pies del modelo'], revisar: false);

        $this->assertTrue($giro->publicado);
        $this->assertSame(['No se ven los pies del modelo'], $giro->avisos); // el consejo igual se muestra
    }

    public function test_con_avisos_no_se_publica_solo(): void
    {
        $giro = $this->giroProcesado('hombre', ['La vuelta parece incompleta']);

        $this->assertSame('listo', $giro->estado);
        $this->assertFalse($giro->publicado);
        $this->assertSame(['La vuelta parece incompleta'], $giro->avisos);
        $this->assertArrayNotHasKey('modelosPropios', $this->datosCatalogo());

        $this->actingAs($this->tienda)->post("/panel/prendas/buzo-prueba/giros/{$giro->id}/publicar")
            ->assertRedirect('/prenda/buzo-prueba');
        $this->assertTrue($giro->refresh()->publicado);
    }

    public function test_modelo_2_se_elige_cual_se_muestra_y_solo_uno_por_grupo(): void
    {
        $modelo1 = $this->giroProcesado();
        $modelo2 = $this->giroProcesado(); // otro video de hombre

        // El segundo no reemplaza solo al primero: la tienda elige.
        $this->assertTrue($modelo1->refresh()->publicado);
        $this->assertFalse($modelo2->publicado);
        $this->assertSame('Hombre · Modelo 2', $modelo2->etiqueta());

        $this->actingAs($this->tienda)->post("/panel/prendas/buzo-prueba/giros/{$modelo2->id}/usar")->assertRedirect();

        $this->assertFalse($modelo1->refresh()->publicado);
        $this->assertTrue($modelo2->refresh()->publicado);
        $this->assertSame([$modelo2->carpeta], $this->datosCatalogo()['giros']);

        // Y se puede volver al Modelo 1 (sus fotos siguen guardadas).
        $this->actingAs($this->tienda)->post("/panel/prendas/buzo-prueba/giros/{$modelo1->id}/usar");
        $this->assertSame([$modelo1->carpeta], $this->datosCatalogo()['giros']);
    }

    public function test_hombre_y_mujer_se_muestran_a_la_vez(): void
    {
        $hombre = $this->giroProcesado('hombre');
        $mujer = $this->giroProcesado('mujer');

        $this->assertTrue($hombre->refresh()->publicado);
        $this->assertTrue($mujer->refresh()->publicado);
        $this->assertSame(['hombre', 'mujer'], array_column($this->datosCatalogo()['modelosPropios'], 'genero'));
    }

    public function test_si_python_falla_el_giro_queda_con_error_y_el_motivo(): void
    {
        $this->subir();
        $giro = Giro::firstOrFail();
        Process::fake(fn () => Process::result('', 'ErrorVideo: el video dura 45 s; el máximo es 30 s', 1));

        $job = new ProcesarGiro($giro);
        try {
            $job->handle(app(GirosPrenda::class));
            $this->fail('Debía fallar');
        } catch (\RuntimeException $e) {
            $job->failed($e);
        }

        $giro->refresh();
        $this->assertSame('error', $giro->estado);
        $this->assertSame('el video dura 45 s; el máximo es 30 s', $giro->error);
    }

    public function test_volver_a_procesar_no_saca_del_catalogo_el_giro_publicado(): void
    {
        $giro = $this->giroProcesado();

        $this->actingAs($this->tienda)
            ->post("/panel/prendas/buzo-prueba/giros/{$giro->id}/reprocesar", ['modo' => 'manual', 'claves' => [1, 2, 3, 4, 5]])
            ->assertRedirect();

        $giro->refresh();
        $this->assertSame('pendiente', $giro->estado);
        $this->assertEquals([1, 2, 3, 4, 5], $giro->puntos_clave);
        $this->assertTrue($giro->publicado);   // los compradores lo siguen viendo
        $this->assertSame([$giro->carpeta], $this->datosCatalogo()['giros']);
    }

    public function test_dejar_de_mostrar_y_borrar(): void
    {
        $giro = $this->giroProcesado();
        $video = $giro->video_original;

        $this->actingAs($this->tienda)->post("/panel/prendas/buzo-prueba/giros/{$giro->id}/despublicar");
        $this->assertFalse($giro->refresh()->publicado);
        $this->assertArrayNotHasKey('modelosPropios', $this->datosCatalogo());

        $this->actingAs($this->tienda)->delete("/panel/prendas/buzo-prueba/giros/{$giro->id}")
            ->assertRedirect('/panel/prendas/buzo-prueba/editar');
        $this->assertModelMissing($giro);
        Storage::disk('local')->assertMissing($video);
        Storage::disk('public')->assertMissing('productos/buzo-prueba/giro');
        Storage::disk('public')->assertMissing('productos/buzo-prueba/borradores');
        Storage::disk('public')->assertMissing('productos/buzo-prueba/modelos');
    }

    // ------------------------------------------------------------------ prenda nueva con su video

    public function test_prenda_nueva_con_la_foto_y_el_video_del_modelo_juntos(): void
    {
        $this->actingAs($this->tienda)->post('/panel/prendas', [
            'nombre' => 'Buzo Celeste y Negro', 'precio' => '280',
            'categoria_id' => Categoria::where('slug', 'deportivos')->value('id'), 'genero' => 'hombre',
            'visible' => '1', 'quitar_fondo' => '1',
            'foto_frente' => UploadedFile::fake()->image('buzo.jpg', 800, 1000),
            'videos' => [
                'hombre' => ['archivo' => $this->video(), 'modo' => 'manual', 'claves' => [0.5, 2, 4, 6, 7.8]],
                'mujer' => ['archivo' => $this->video(), 'modo' => 'auto'], // la prenda es solo de hombre: se ignora
            ],
        ])->assertRedirect('/panel/prendas/buzo-celeste-y-negro/editar')->assertSessionHasNoErrors();

        $producto = Producto::where('slug', 'buzo-celeste-y-negro')->firstOrFail();
        $this->assertSame(['hombre'], $producto->giros->pluck('grupo')->all());
        $this->assertEquals([0.5, 2, 4, 6, 7.8], $producto->giros->first()->puntos_clave);
        Queue::assertPushed(ProcesarGiro::class, 1);
    }

    public function test_prenda_nueva_la_pestana_sin_video_no_molesta(): void
    {
        // Lo que manda la página si se marcó el video de hombre y la pestaña "mujer" quedó sin video.
        $this->actingAs($this->tienda)->post('/panel/prendas', [
            'nombre' => 'Con un solo video', 'precio' => '100', 'categoria_id' => 1, 'genero' => 'unisex',
            'foto_frente' => UploadedFile::fake()->image('x.jpg', 800, 1000),
            'videos' => [
                'hombre' => ['archivo' => $this->video(), 'modo' => 'manual', 'claves' => [1, 2, 3, 4, 5]],
                'mujer' => ['modo' => 'manual', 'claves' => ['', '', '', '', '']],
            ],
        ])->assertSessionHasNoErrors();

        $this->assertSame(['hombre'], Giro::pluck('grupo')->all());
    }

    public function test_prenda_nueva_con_video_marcado_a_mano_incompleto(): void
    {
        $this->actingAs($this->tienda)->post('/panel/prendas', [
            'nombre' => 'X', 'precio' => '1', 'categoria_id' => 1, 'genero' => 'unisex',
            'foto_frente' => UploadedFile::fake()->image('x.jpg', 800, 1000),
            'videos' => ['hombre' => ['archivo' => $this->video(), 'modo' => 'manual', 'claves' => [1, 2]]],
        ])->assertSessionHasErrors('videos.hombre.claves');

        $this->assertSame(0, Giro::count());
    }

    // ------------------------------------------------------------------ permisos y varios

    public function test_un_giro_no_se_puede_ver_desde_otra_prenda(): void
    {
        $giro = $this->giroProcesado();
        Producto::create(['slug' => 'otra', 'nombre' => 'Otra', 'precio' => 1, 'categoria_id' => 1, 'genero' => 'unisex', 'orden' => 2]);

        $this->actingAs($this->tienda)->get("/panel/prendas/otra/giros/{$giro->id}")->assertNotFound();
        $this->actingAs($this->tienda)->get("/panel/prendas/buzo-prueba/giros/{$giro->id}")->assertOk()->assertSee('En uso');
    }

    public function test_el_video_solo_se_ve_con_sesion(): void
    {
        $giro = $this->giroProcesado();
        auth()->logout();

        $this->get("/panel/prendas/buzo-prueba/giros/{$giro->id}/video")->assertRedirect('/panel');
        $this->actingAs($this->tienda)->get("/panel/prendas/buzo-prueba/giros/{$giro->id}/video")->assertOk();
    }

    public function test_el_formulario_de_editar_muestra_los_modelos_de_la_prenda(): void
    {
        $this->giroProcesado();
        $this->giroProcesado();

        $this->actingAs($this->tienda)->get('/panel/prendas/buzo-prueba/editar')
            ->assertOk()
            ->assertSee('Modelo 1')->assertSee('Modelo 2')->assertSee('En uso')->assertSee('Usar este')
            ->assertSee('Cambiar modelo (subir otro video)');
    }

    public function test_guia_de_flow(): void
    {
        $this->actingAs($this->tienda)->get('/panel/guia-flow')
            ->assertOk()->assertSee('Texto para pegar en Flow')->assertSee('360-degree rotation');
    }
}
