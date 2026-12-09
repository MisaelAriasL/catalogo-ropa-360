<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Etapa 4: datos del procesamiento del video de Flow.
 *
 * Cómo se usan los estados:
 *  - estado / progreso / avisos: el BORRADOR (lo último que se procesó, todavía sin publicar).
 *  - publicado: hay un giro publicado y los compradores lo ven. Aunque se vuelva a procesar
 *    un video nuevo, el publicado sigue visible hasta que se publique el nuevo.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('giros', function (Blueprint $table) {
            $table->unsignedTinyInteger('progreso')->default(0)->after('estado');   // 0 a 100
            $table->json('avisos')->nullable()->after('error');                    // revisiones (video chico, sin pies, vuelta incompleta…)
            $table->decimal('duracion', 5, 2)->nullable()->after('puntos_clave');  // segundos
            $table->unsignedSmallInteger('ancho_video')->nullable()->after('duracion');
            $table->unsignedSmallInteger('alto_video')->nullable()->after('ancho_video');
            $table->boolean('sin_pies')->default(false)->after('alto_video');
            $table->timestamp('procesado_en')->nullable()->after('cantidad_fotos');
        });
    }

    public function down(): void
    {
        Schema::table('giros', function (Blueprint $table) {
            $table->dropColumn(['progreso', 'avisos', 'duracion', 'ancho_video', 'alto_video', 'sin_pies', 'procesado_en']);
        });
    }
};
