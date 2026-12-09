<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Un intento de ingreso al panel (correcto, fallido, bloqueado o de una cuenta inactiva). */
class RegistroIngreso extends Model
{
    protected $table = 'registro_ingresos';

    public const UPDATED_AT = null;

    protected $fillable = ['user_id', 'login', 'resultado', 'ip', 'navegador'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
