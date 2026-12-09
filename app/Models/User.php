<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

/**
 * Persona que entra al panel por /panel.
 * - rol "usuario": el cliente que compró el sistema (prendas, videos, ajustes de su tienda).
 * - rol "administrador": el dueño del sistema; puede todo lo del usuario y además
 *   usuarios (crear cuentas, contraseñas), el logo y el nombre de la marca.
 *
 * "rol" y "activo" NO están en $fillable a propósito: nadie puede cambiarse el rol
 * mandando un campo extra en un formulario. Se asignan a mano (seeders, comando tienda:usuario, panel de usuarios).
 */
class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, Notifiable;

    public const ROL_USUARIO = 'usuario';
    public const ROL_ADMINISTRADOR = 'administrador';

    /** @var list<string> */
    protected $fillable = [
        'name',
        'usuario',
        'email',
        'password',
    ];

    /** @var list<string> */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'ultimo_ingreso_en' => 'datetime',
            'activo' => 'boolean',
            'password' => 'hashed',
        ];
    }

    public function esAdministrador(): bool
    {
        return $this->rol === self::ROL_ADMINISTRADOR;
    }

    public function esUsuario(): bool
    {
        return $this->rol === self::ROL_USUARIO;
    }

    /** "Administrador" / "Usuario", para mostrar. */
    public function nombreRol(): string
    {
        return $this->esAdministrador() ? 'Administrador' : 'Usuario';
    }
}
