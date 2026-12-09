<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\File;

/**
 * Copia las fotos de ejemplo (modelos, prendas y giros) de database/seeders/archivos
 * a storage/app/public, que se ve en la web como /storage/... (php artisan storage:link).
 *
 * Los archivos que ya estén en storage se reemplazan por los de ejemplo, pero no se borra nada más.
 */
class ArchivosEjemploSeeder extends Seeder
{
    public function run(): void
    {
        $origen = database_path('seeders/archivos');
        $destino = storage_path('app/public');

        File::ensureDirectoryExists($destino);
        File::copyDirectory($origen, $destino);

        $this->command?->info('Fotos de ejemplo copiadas a storage/app/public ('.count(File::allFiles($origen)).' archivos).');
    }
}
