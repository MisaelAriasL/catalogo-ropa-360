<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Los roles se llaman como los piensa el dueño del sistema:
 *   "tienda"  → "usuario"        (los clientes: manejan su catálogo)
 *   "soporte" → "administrador"  (el dueño del sistema: además usuarios, logo, nombre de la marca)
 */
return new class extends Migration
{
    public function up(): void
    {
        // 1) Texto libre por un momento, 2) se cambian los valores, 3) vuelve a ser una lista cerrada.
        Schema::table('users', fn (Blueprint $t) => $t->string('rol', 20)->default('usuario')->change());
        DB::table('users')->where('rol', 'tienda')->update(['rol' => 'usuario']);
        DB::table('users')->where('rol', 'soporte')->update(['rol' => 'administrador']);
        Schema::table('users', fn (Blueprint $t) => $t->enum('rol', ['usuario', 'administrador'])->default('usuario')->change());
    }

    public function down(): void
    {
        Schema::table('users', fn (Blueprint $t) => $t->string('rol', 20)->default('tienda')->change());
        DB::table('users')->where('rol', 'usuario')->update(['rol' => 'tienda']);
        DB::table('users')->where('rol', 'administrador')->update(['rol' => 'soporte']);
        Schema::table('users', fn (Blueprint $t) => $t->enum('rol', ['tienda', 'soporte'])->default('tienda')->change());
    }
};
