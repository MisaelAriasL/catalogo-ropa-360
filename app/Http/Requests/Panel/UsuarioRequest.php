<?php

namespace App\Http\Requests\Panel;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

/** Crear / editar cuentas del panel (solo administrador). */
class UsuarioRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->can('administrador');
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'usuario' => strtolower(trim((string) $this->input('usuario'))),
            'email' => strtolower(trim((string) $this->input('email'))),
            'activo' => $this->boolean('activo'),
        ]);
    }

    public function rules(): array
    {
        /** @var User|null $cuenta */
        $cuenta = $this->route('usuario');

        return [
            'name' => ['required', 'string', 'max:255'],
            'usuario' => ['required', 'string', 'min:3', 'max:50', 'regex:/^[a-z0-9._-]+$/', Rule::unique('users', 'usuario')->ignore($cuenta?->id)],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')->ignore($cuenta?->id)],
            'rol' => ['required', Rule::in([User::ROL_USUARIO, User::ROL_ADMINISTRADOR])],
            'activo' => ['boolean'],
            // Al crear es obligatoria; al editar, si se deja vacía no se cambia.
            'password' => [$cuenta ? 'nullable' : 'required', 'confirmed', Password::defaults()],
        ];
    }

    public function attributes(): array
    {
        return ['name' => 'nombre', 'rol' => 'rol', 'password' => 'contraseña'];
    }

    public function messages(): array
    {
        return [
            'usuario.regex' => 'El usuario solo puede tener letras minúsculas, números, punto, guion y guion bajo (sin espacios).',
        ];
    }
}
