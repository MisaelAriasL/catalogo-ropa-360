<?php

namespace App\Http\Requests\Auth;

use App\Models\RegistroIngreso;
use App\Models\User;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Ingreso al panel (/panel) con "usuario o correo" + contraseña.
 *
 * - Máximo 5 intentos fallidos por minuto para el mismo usuario desde la misma IP.
 * - Cada intento queda en la tabla registro_ingresos (correcto / fallido / bloqueado / inactivo).
 * - Una cuenta desactivada por el administrador no puede entrar aunque la contraseña sea correcta.
 */
class LoginRequest extends FormRequest
{
    public const MAX_INTENTOS = 5;

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'login' => ['required', 'string', 'max:255'],
            'password' => ['required', 'string', 'max:255'],
        ];
    }

    /**
     * @throws ValidationException
     */
    public function authenticate(): void
    {
        $this->ensureIsNotRateLimited();

        $credenciales = [$this->campoLogin() => $this->login(), 'password' => $this->string('password')->value()];
        $proveedor = Auth::getProvider();
        $usuario = $proveedor->retrieveByCredentials($credenciales);

        if (! $usuario || ! $proveedor->validateCredentials($usuario, $credenciales)) {
            RateLimiter::hit($this->throttleKey());
            $this->registrar('fallido', $usuario);

            throw ValidationException::withMessages(['login' => trans('auth.failed')]);
        }

        /** @var User $usuario */
        if (! $usuario->activo) {
            RateLimiter::hit($this->throttleKey());
            $this->registrar('inactivo', $usuario);

            throw ValidationException::withMessages(['login' => trans('auth.inactive')]);
        }

        // Si cambió la configuración de cifrado, se actualiza la contraseña guardada.
        $proveedor->rehashPasswordIfRequired($usuario, $credenciales);

        Auth::login($usuario, $this->boolean('remember'));
        RateLimiter::clear($this->throttleKey());

        $usuario->forceFill(['ultimo_ingreso_en' => now()])->save();
        $this->registrar('correcto', $usuario);
    }

    /**
     * @throws ValidationException
     */
    public function ensureIsNotRateLimited(): void
    {
        if (! RateLimiter::tooManyAttempts($this->throttleKey(), self::MAX_INTENTOS)) {
            return;
        }

        event(new Lockout($this));
        $this->registrar('bloqueado');

        $seconds = RateLimiter::availableIn($this->throttleKey());

        throw ValidationException::withMessages([
            'login' => trans('auth.throttle', [
                'seconds' => $seconds,
                'minutes' => ceil($seconds / 60),
            ]),
        ]);
    }

    public function throttleKey(): string
    {
        return Str::transliterate($this->login().'|'.$this->ip());
    }

    /** Lo escrito en "usuario o correo", sin espacios y en minúsculas. */
    private function login(): string
    {
        return Str::lower(trim($this->string('login')->value()));
    }

    /** Si tiene "@" se busca por correo; si no, por usuario. */
    private function campoLogin(): string
    {
        return str_contains($this->login(), '@') ? 'email' : 'usuario';
    }

    private function registrar(string $resultado, ?object $usuario = null): void
    {
        RegistroIngreso::create([
            'user_id' => $usuario?->getAuthIdentifier(),
            'login' => Str::limit($this->login(), 250, ''),
            'resultado' => $resultado,
            'ip' => $this->ip(),
            'navegador' => Str::limit((string) $this->userAgent(), 250, ''),
        ]);
    }
}
