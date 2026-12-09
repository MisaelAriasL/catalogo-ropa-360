<?php

namespace Database\Seeders;

use App\Models\Categoria;
use App\Models\FotoProducto;
use App\Models\Giro;
use App\Models\Producto;
use Illuminate\Database\Seeder;

/**
 * Prendas de ejemplo de ASFALTO (las de js/data.js), con sus fotos y los 2 giros del rompevientos.
 * Las fotos ya las copió ArchivosEjemploSeeder a storage/app/public/productos/<slug>/.
 */
class ProductoEjemploSeeder extends Seeder
{
    private const TALLAS_POR_DEFECTO = ['S', 'M', 'L', 'XL'];

    public function run(): void
    {
        $categorias = Categoria::all()->keyBy('slug');
        $prendas = require __DIR__.'/datos/prendas.php';

        foreach ($prendas as $orden => $p) {
            $categoria = $categorias[$p['categoria']];
            $formato = $p['formato'] ?? 'webp';
            $carpeta = "productos/{$p['slug']}";

            // El id va con forceFill porque no está en $fillable (y debe ser el mismo de data.js).
            $producto = Producto::find($p['id']) ?? (new Producto)->forceFill(['id' => $p['id']]);
            $producto->fill([
                'slug' => $p['slug'],
                'nombre' => $p['nombre'],
                'precio' => $p['precio'],
                'categoria_id' => $categoria->id,
                'genero' => $p['genero'] ?? 'unisex',
                'nuevo' => $p['nuevo'] ?? false,
                'visible' => true,
                'orden' => $orden + 1,
                'descripcion' => $p['descripcion'] ?? null,
                'composicion' => $p['composicion'] ?? $categoria->composicion,
                'cuidados' => $p['cuidados'] ?? $categoria->cuidados,
                'frames' => $p['frames'] ?? 0,
                'frames_formato' => $formato,
            ])->save();

            // Tallas
            $producto->tallas()->delete();
            foreach ($p['tallas'] ?? self::TALLAS_POR_DEFECTO as $i => $talla) {
                $producto->tallas()->create(['talla' => $talla, 'orden' => $i + 1]);
            }

            // Fotos de la prenda (ya procesadas: estado "lista")
            $lados = [FotoProducto::LADO_FRENTE => "{$carpeta}/front.{$formato}"];
            if (! empty($p['espalda'])) {
                $lados[FotoProducto::LADO_ESPALDA] = "{$carpeta}/back.{$formato}";
            }
            foreach ($lados as $lado => $ruta) {
                FotoProducto::updateOrCreate(
                    ['producto_id' => $producto->id, 'lado' => $lado],
                    ['ruta' => $ruta, 'estado' => 'lista'],
                );
            }

            // Giros 360° ya armados con video-a-giro.py (36 fotos cada uno). Su carpeta es el id del modelo.
            foreach ($p['giros'] ?? [] as $modeloId) {
                Giro::updateOrCreate(
                    ['producto_id' => $producto->id, 'carpeta' => $modeloId],
                    [
                        'modelo_id' => $modeloId,
                        'grupo' => str_starts_with($modeloId, 'mujer') ? 'mujer' : 'hombre',
                        'estado' => Giro::ESTADO_LISTO, 'cantidad_fotos' => 36, 'publicado' => true, 'publicado_en' => now(),
                    ],
                );
            }
        }

        $this->command?->info(count($prendas).' prendas de ejemplo cargadas.');
    }
}
