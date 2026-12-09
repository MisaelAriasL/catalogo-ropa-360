<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

/**
 * Ajustes de la tienda guardados como clave → valor (marca, whatsapp, tema, textos…).
 *
 * Uso:  Ajuste::valor('marca')   ·   Ajuste::todos()   ·   Ajuste::guardar('tema', 'esmeralda')
 * Los valores por defecto están en config/tienda.php.
 */
class Ajuste extends Model
{
    protected $table = 'ajustes';

    protected $primaryKey = 'clave';
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = ['clave', 'valor'];

    private const CACHE = 'ajustes.todos';

    /** Todos los ajustes, con los valores por defecto para lo que no esté guardado. */
    public static function todos(): array
    {
        $guardados = Cache::rememberForever(self::CACHE, fn () => static::query()->pluck('valor', 'clave')->all());

        return array_merge(config('tienda.ajustes', []), $guardados);
    }

    public static function valor(string $clave, mixed $porDefecto = null): mixed
    {
        return static::todos()[$clave] ?? $porDefecto;
    }

    public static function guardar(string $clave, ?string $valor): void
    {
        static::query()->updateOrCreate(['clave' => $clave], ['valor' => $valor]);
    }

    protected static function booted(): void
    {
        // Cualquier cambio borra la copia en caché para que se lea de nuevo.
        static::saved(fn () => Cache::forget(self::CACHE));
        static::deleted(fn () => Cache::forget(self::CACHE));
    }
}
