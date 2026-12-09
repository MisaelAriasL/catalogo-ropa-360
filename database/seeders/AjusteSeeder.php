<?php

namespace Database\Seeders;

use App\Models\Ajuste;
use Illuminate\Database\Seeder;

/** Ajustes de la tienda de ejemplo (ASFALTO). Cada tienda los cambia en el panel (etapa 5). */
class AjusteSeeder extends Seeder
{
    public function run(): void
    {
        $ajustes = [
            'marca' => 'ASFALTO',
            'lema' => 'Ropa deportiva para fútbol y futsal',
            'tema' => 'dorado',
            'moneda' => 'Bs',
            'whatsapp' => '59170000000',
            'instagram' => 'https://instagram.com/',
            'tiktok' => 'https://tiktok.com/',
            'solo_con_modelo' => '0',
        ];

        foreach ($ajustes as $clave => $valor) {
            Ajuste::guardar($clave, $valor);
        }
    }
}
