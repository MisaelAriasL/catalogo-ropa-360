<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;

use function Laravel\Prompts\password;
use function Laravel\Prompts\select;
use function Laravel\Prompts\text;

/**
 * Crea una cuenta del panel o le pone una contraseña nueva (no hay registro público).
 *
 *   php artisan tienda:usuario                       → pregunta todo
 *   php artisan tienda:usuario asfalto --rol=tienda  → crea o reinicia "asfalto"
 *   php artisan tienda:usuario asfalto --desactivar  → la cuenta ya no puede entrar
 */
class UsuarioTienda extends Command
{
    protected $signature = 'tienda:usuario
                            {usuario? : Usuario para ingresar (sin espacios ni @)}
                            {--rol= : usuario o administrador}
                            {--desactivar : Bloquea la cuenta}
                            {--activar : Vuelve a habilitar la cuenta}';

    protected $description = 'Crea una cuenta del panel o reinicia su contraseña';

    public function handle(): int
    {
        $usuario = Str::lower($this->argument('usuario') ?? text('Usuario para ingresar', required: true));

        if (! preg_match('/^[a-z0-9._-]{3,50}$/', $usuario)) {
            $this->error('El usuario solo puede tener letras minúsculas, números, punto, guion y guion bajo (3 a 50).');

            return self::FAILURE;
        }

        $cuenta = User::where('usuario', $usuario)->first();

        if ($this->option('desactivar') || $this->option('activar')) {
            if (! $cuenta) {
                $this->error("No existe la cuenta \"{$usuario}\".");

                return self::FAILURE;
            }
            $cuenta->forceFill(['activo' => (bool) $this->option('activar')])->save();
            $this->info($cuenta->activo ? 'Cuenta activada.' : 'Cuenta desactivada: ya no puede ingresar.');

            return self::SUCCESS;
        }

        $nueva = ! $cuenta;
        $cuenta ??= new User(['usuario' => $usuario]);

        if ($nueva) {
            $cuenta->name = text('Nombre (ej. ASFALTO)', required: true);
            $cuenta->email = Str::lower(text('Correo', required: true, validate: fn ($v) => filter_var($v, FILTER_VALIDATE_EMAIL) ? null : 'Correo no válido.'));
            if (User::where('email', $cuenta->email)->exists()) {
                $this->error('Ya hay otra cuenta con ese correo.');

                return self::FAILURE;
            }
        }

        $rol = $this->option('rol') ?? ($nueva ? select('Rol', [User::ROL_USUARIO => 'Usuario', User::ROL_ADMINISTRADOR => 'Administrador'], User::ROL_USUARIO) : $cuenta->rol);
        if (! in_array($rol, [User::ROL_USUARIO, User::ROL_ADMINISTRADOR], true)) {
            $this->error('El rol debe ser "usuario" o "administrador".');

            return self::FAILURE;
        }

        $clave = password(
            $nueva ? 'Contraseña' : 'Contraseña nueva',
            required: true,
            validate: fn ($v) => validator(['clave' => $v], ['clave' => Password::defaults()])->errors()->first('clave') ?: null,
        );

        $cuenta->password = $clave;
        $cuenta->forceFill(['rol' => $rol, 'activo' => true])->save();

        $this->info(($nueva ? 'Cuenta creada' : 'Contraseña cambiada')." · usuario: {$cuenta->usuario} · rol: {$cuenta->rol}");

        return self::SUCCESS;
    }
}
