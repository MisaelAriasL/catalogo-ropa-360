<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * El modelo del giro es la PERSONA DEL VIDEO de Flow (no uno de los 10 modelos fijos).
 *
 *  - grupo:   hombre / mujer (en el catálogo, botones HOMBRE · MUJER).
 *  - carpeta: nombre de su carpeta de fotos (productos/<slug>/giro/<carpeta>/ y modelos/<carpeta>-frente.webp).
 *             Los giros de ejemplo conservan la suya (ej. "hombre-03").
 *  - modelo_id queda opcional (solo lo tienen los giros de ejemplo).
 *  - Una prenda puede tener varios videos por grupo ("Modelo 1", "Modelo 2"): se muestra el publicado (uno por grupo).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('giros', function (Blueprint $table) {
            $table->enum('grupo', ['hombre', 'mujer'])->nullable()->after('modelo_id');
            $table->string('carpeta', 40)->nullable()->after('grupo');
        });

        // Los giros que ya existen: grupo según su modelo fijo y carpeta = id del modelo.
        foreach (DB::table('giros')->get(['id', 'modelo_id']) as $giro) {
            DB::table('giros')->where('id', $giro->id)->update([
                'grupo' => DB::table('modelos')->where('id', $giro->modelo_id)->value('genero') ?? 'hombre',
                'carpeta' => $giro->modelo_id,
            ]);
        }

        Schema::table('giros', function (Blueprint $table) {
            // Primero el índice nuevo (la clave foránea de producto_id necesita uno), después se quita el viejo.
            $table->unique(['producto_id', 'carpeta']);
            $table->dropUnique(['producto_id', 'modelo_id']);
            $table->string('modelo_id', 40)->nullable()->change();
            $table->index(['producto_id', 'grupo']);
        });
    }

    public function down(): void
    {
        Schema::table('giros', function (Blueprint $table) {
            $table->dropIndex(['producto_id', 'grupo']);
            $table->unique(['producto_id', 'modelo_id']);
            $table->dropUnique(['producto_id', 'carpeta']);
            $table->dropColumn(['grupo', 'carpeta']);
        });
    }
};
