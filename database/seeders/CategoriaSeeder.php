<?php

namespace Database\Seeders;

use App\Models\Categoria;
use Illuminate\Database\Seeder;

class CategoriaSeeder extends Seeder
{
    public function run(): void
    {
        // El slug lo usan los filtros del catálogo (main.js): no cambiarlo.
        $categorias = [
            [
                'slug' => 'deportivos',
                'nombre' => 'Deportivos',
                'composicion' => 'Poliéster tipo micro o franela deportiva, cierre y puños elásticos.',
                'cuidados' => 'Cerrar los cierres antes de lavar. Agua fría, sin secadora.',
            ],
            [
                'slug' => 'futbol',
                'nombre' => 'Juegos de fútbol',
                'composicion' => 'Polera y short en poliéster deportivo sublimado. Short con elástico y cordón.',
                'cuidados' => 'Lavar al revés en agua fría, por separado las primeras veces. Secar a la sombra.',
            ],
            [
                'slug' => 'accesorios',
                'nombre' => 'Accesorios',
                'composicion' => '—',
                'cuidados' => 'Limpiar con un paño húmedo.',
            ],
        ];

        foreach ($categorias as $orden => $categoria) {
            Categoria::updateOrCreate(['slug' => $categoria['slug']], $categoria + ['orden' => $orden + 1]);
        }
    }
}
