<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Qué foto del giro (1…36) se usa como foto de FRENTE y de ESPALDA del modelo.
 * Las elige el sistema al armar el giro; la tienda las puede cambiar a mano en la vista previa.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('giros', function (Blueprint $table) {
            $table->unsignedTinyInteger('foto_frente')->nullable()->after('cantidad_fotos');
            $table->unsignedTinyInteger('foto_espalda')->nullable()->after('foto_frente');
        });
    }

    public function down(): void
    {
        Schema::table('giros', function (Blueprint $table) {
            $table->dropColumn(['foto_frente', 'foto_espalda']);
        });
    }
};
