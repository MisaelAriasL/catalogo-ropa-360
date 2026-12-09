<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tablas del catálogo: lo que antes estaba en js/data.js y js/modelos.js.
 *
 * Las rutas de archivos se guardan relativas al disco "public"
 * (storage/app/public), por ejemplo "productos/rompevientos-rojo-blanco/front.webp".
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('categorias', function (Blueprint $table) {
            $table->id();
            $table->string('slug', 60)->unique();     // deportivos, futbol, accesorios (lo usan los filtros de main.js)
            $table->string('nombre', 80);
            $table->text('composicion')->nullable();   // texto por defecto para las prendas nuevas de esta categoría
            $table->text('cuidados')->nullable();
            $table->unsignedInteger('orden')->default(0);
            $table->timestamps();
        });

        // Los maniquíes fijos del sistema (Hombre 01…05, Mujer 01…05), con su ropa gris de base.
        Schema::create('modelos', function (Blueprint $table) {
            $table->string('id', 40)->primary();       // ej. "hombre-03"
            $table->string('nombre', 60);              // ej. "Hombre 03"
            $table->enum('genero', ['hombre', 'mujer']);
            $table->string('foto_frente');
            $table->string('foto_espalda');
            $table->boolean('activo')->default(true);
            $table->unsignedInteger('orden')->default(0);
            $table->timestamps();
        });

        Schema::create('productos', function (Blueprint $table) {
            $table->id();
            $table->string('slug', 120)->unique();
            $table->string('nombre', 120);
            $table->decimal('precio', 10, 2);
            $table->foreignId('categoria_id')->constrained('categorias')->restrictOnDelete();
            $table->enum('genero', ['hombre', 'mujer', 'unisex'])->default('unisex');
            $table->boolean('nuevo')->default(false);
            $table->boolean('visible')->default(true);
            $table->unsignedInteger('orden')->default(0);
            $table->text('descripcion')->nullable();
            $table->text('composicion')->nullable();
            $table->text('cuidados')->nullable();
            // Giro 360° de la prenda sola (sin modelo), como los ejemplos dibujados de la gorra.
            $table->unsignedSmallInteger('frames')->default(0);
            $table->string('frames_formato', 5)->default('webp');
            $table->timestamps();

            $table->index(['visible', 'orden']);
        });

        Schema::create('producto_tallas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('producto_id')->constrained('productos')->cascadeOnDelete();
            $table->string('talla', 20);
            $table->unsignedSmallInteger('orden')->default(0);

            $table->unique(['producto_id', 'talla']);
        });

        // Fotos de la prenda sola: frente y (si tiene) espalda. Original subida + versión sin fondo.
        Schema::create('fotos_producto', function (Blueprint $table) {
            $table->id();
            $table->foreignId('producto_id')->constrained('productos')->cascadeOnDelete();
            $table->enum('lado', ['frente', 'espalda']);
            $table->string('ruta_original')->nullable();   // privada, la que subió la tienda
            $table->string('ruta')->nullable();            // pública, procesada (sin fondo y recortada)
            $table->enum('estado', ['pendiente', 'procesando', 'lista', 'error'])->default('pendiente');
            $table->text('error')->nullable();
            $table->timestamps();

            $table->unique(['producto_id', 'lado']);
        });

        // Un giro = la prenda puesta en un modelo, armado desde un video de Flow.
        // Cuando está "listo" deja 36 fotos del giro + foto de frente y de espalda del modelo con la prenda.
        Schema::create('giros', function (Blueprint $table) {
            $table->id();
            $table->foreignId('producto_id')->constrained('productos')->cascadeOnDelete();
            $table->string('modelo_id', 40);
            $table->foreign('modelo_id')->references('id')->on('modelos')->restrictOnDelete();
            $table->string('video_original')->nullable();  // privado (storage/app/private)
            $table->json('puntos_clave')->nullable();      // segundos de frente / perfil / espalda / perfil / frente
            $table->enum('estado', ['pendiente', 'procesando', 'listo', 'error'])->default('pendiente');
            $table->text('error')->nullable();
            $table->unsignedSmallInteger('cantidad_fotos')->default(0);
            $table->boolean('publicado')->default(false);
            $table->timestamp('publicado_en')->nullable();
            $table->timestamps();

            $table->unique(['producto_id', 'modelo_id']);
            $table->index(['estado', 'publicado']);
        });

        // Ajustes de la tienda (marca, WhatsApp, redes, tema, textos…) como pares clave → valor.
        Schema::create('ajustes', function (Blueprint $table) {
            $table->string('clave', 60)->primary();
            $table->text('valor')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ajustes');
        Schema::dropIfExists('giros');
        Schema::dropIfExists('fotos_producto');
        Schema::dropIfExists('producto_tallas');
        Schema::dropIfExists('productos');
        Schema::dropIfExists('modelos');
        Schema::dropIfExists('categorias');
    }
};
