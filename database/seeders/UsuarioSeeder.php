<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * Cuentas iniciales: una de administrador y una de usuario (la tienda).
 * Los datos salen del .env (config/tienda.php → cuentas_iniciales).
 * Si falta la contraseña, se inventa una al azar y se muestra en la consola.
 */
class UsuarioSeeder extends Seeder
{
    public function run(): void
    {
        foreach (config('tienda.cuentas_iniciales') as $rol => $datos) {
            $clave = $datos['password'] ?: Str::password(14, symbols: false);

            $cuenta = User::firstOrNew(['usuario' => $datos['usuario']]);
            $cuenta->fill(['name' => $datos['nombre'], 'email' => $datos['email'], 'password' => $clave]);
            $cuenta->forceFill(['rol' => $rol, 'activo' => true, 'email_verified_at' => now()])->save();

            $this->command?->info("Cuenta {$rol}: usuario \"{$cuenta->usuario}\"".($datos['password'] ? ' (contraseña del .env)' : " · contraseña: {$clave}"));
        }
    }
}
