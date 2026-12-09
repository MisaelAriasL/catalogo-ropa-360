<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Cache;

/**
 * php artisan migrate:fresh --seed   → base de datos limpia con todo lo de ejemplo.
 *
 * Base (toda tienda nueva la necesita): categorías, modelos (maniquíes), ajustes y cuentas.
 * Ejemplo (solo para probar/demostrar): las prendas de ASFALTO con sus fotos y giros.
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            ArchivosEjemploSeeder::class,
            CategoriaSeeder::class,
            ModeloSeeder::class,
            AjusteSeeder::class,
            UsuarioSeeder::class,
            ProductoEjemploSeeder::class,
        ]);

        Cache::forget('ajustes.todos');
    }
}
