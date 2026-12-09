<?php

namespace Database\Seeders;

use App\Models\Modelo;
use Illuminate\Database\Seeder;

/** Los 10 maniquíes fijos del sistema, con su ropa gris de base (storage: modelos/<id>/frente.webp). */
class ModeloSeeder extends Seeder
{
    public function run(): void
    {
        $orden = 0;

        foreach (['hombre', 'mujer'] as $genero) {
            for ($n = 1; $n <= 5; $n++) {
                $id = sprintf('%s-%02d', $genero, $n);

                Modelo::updateOrCreate(['id' => $id], [
                    'nombre' => sprintf('%s %02d', ucfirst($genero), $n),
                    'genero' => $genero,
                    'foto_frente' => "modelos/{$id}/frente.webp",
                    'foto_espalda' => "modelos/{$id}/espalda.webp",
                    'activo' => true,
                    'orden' => ++$orden,
                ]);
            }
        }
    }
}
