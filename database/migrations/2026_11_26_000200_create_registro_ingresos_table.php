<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Registro de ingresos al panel: cada intento (bueno o fallido) y cada bloqueo por demasiados intentos.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('registro_ingresos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('login', 255);                       // lo que escribió en "usuario o correo"
            $table->enum('resultado', ['correcto', 'fallido', 'bloqueado', 'inactivo']);
            $table->string('ip', 45)->nullable();
            $table->string('navegador', 255)->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['resultado', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('registro_ingresos');
    }
};
