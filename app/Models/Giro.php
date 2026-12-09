<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

/**
 * Giro 360° de una prenda: la persona del video de Flow girando con la prenda puesta.
 * Cada giro es de un GRUPO (hombre / mujer). Una prenda puede tener varios videos por grupo
 * ("Modelo 1", "Modelo 2"…) y la tienda elige cuál se muestra: el PUBLICADO (uno por grupo).
 *
 * Dos cosas separadas:
 *  - El BORRADOR: estado pendiente → procesando → listo (o error). Se ve solo en el panel (vista previa).
 *      archivos: productos/<slug>/borradores/<carpeta>/001…036.webp, frente.webp, espalda.webp
 *  - Lo PUBLICADO (publicado = true): lo que ven los compradores.
 *      archivos: productos/<slug>/giro/<carpeta>/001…036.webp
 *                productos/<slug>/modelos/<carpeta>-frente.webp y -espalda.webp
 */
class Giro extends Model
{
    protected $table = 'giros';

    public const ESTADO_PENDIENTE = 'pendiente';
    public const ESTADO_PROCESANDO = 'procesando';
    public const ESTADO_LISTO = 'listo';
    public const ESTADO_ERROR = 'error';

    public const GRUPOS = ['hombre', 'mujer'];

    /** Los 5 puntos de la vuelta que se marcan en el video (ángulo en grados). */
    public const ANGULOS = [0, 90, 180, 270, 360];

    protected $fillable = [
        'producto_id', 'modelo_id', 'grupo', 'carpeta', 'video_original', 'puntos_clave',
        'estado', 'progreso', 'error', 'avisos', 'duracion', 'ancho_video', 'alto_video', 'sin_pies',
        'cantidad_fotos', 'procesado_en', 'publicado', 'publicado_en',
    ];

    protected function casts(): array
    {
        return [
            'puntos_clave' => 'array',
            'avisos' => 'array',
            'progreso' => 'integer',
            'duracion' => 'float',
            'ancho_video' => 'integer',
            'alto_video' => 'integer',
            'sin_pies' => 'boolean',
            'cantidad_fotos' => 'integer',
            'procesado_en' => 'datetime',
            'publicado' => 'boolean',
            'publicado_en' => 'datetime',
            'foto_frente' => 'integer',
            'foto_espalda' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        // Carpeta propia para cada video nuevo (ej. "hombre-k3x9q2"): nunca choca con otra.
        static::creating(function (Giro $giro) {
            $giro->carpeta ??= $giro->grupo.'-'.Str::lower(Str::random(6));
        });
    }

    public function producto(): BelongsTo
    {
        return $this->belongsTo(Producto::class);
    }

    /** Solo los giros de ejemplo usan uno de los 10 modelos fijos. */
    public function modelo(): BelongsTo
    {
        return $this->belongsTo(Modelo::class);
    }

    public function enProceso(): bool
    {
        return in_array($this->estado, [self::ESTADO_PENDIENTE, self::ESTADO_PROCESANDO], true);
    }

    /** Se volvió a armar después de publicarlo (o nunca se publicó): la vista previa es distinta a lo publicado. */
    public function tieneBorradorNuevo(): bool
    {
        return $this->estado === self::ESTADO_LISTO && $this->procesado_en
            && (! $this->publicado || ! $this->publicado_en || $this->procesado_en->gt($this->publicado_en));
    }

    /** "Modelo 1", "Modelo 2"… dentro de su grupo, en la prenda (por orden de subida). */
    public function numero(): int
    {
        return static::where('producto_id', $this->producto_id)->where('grupo', $this->grupo)
            ->where('id', '<=', $this->id)->count();
    }

    /** Para mostrar: "Hombre", o "Hombre · Modelo 2" si ese grupo tiene más de un video. */
    public function etiqueta(): string
    {
        $grupo = ucfirst((string) $this->grupo);
        $varios = static::where('producto_id', $this->producto_id)->where('grupo', $this->grupo)->count() > 1;

        return $varios ? "{$grupo} · Modelo {$this->numero()}" : $grupo;
    }

    /** Carpeta del borrador (vista previa), dentro del disco "public". */
    public function carpetaBorrador(): string
    {
        return "productos/{$this->producto->slug}/borradores/{$this->carpeta}";
    }

    /** Carpeta del giro publicado (la que lee main.js). */
    public function carpetaPublicada(): string
    {
        return "productos/{$this->producto->slug}/giro/{$this->carpeta}";
    }

    /** Foto del modelo con la prenda puesta (publicada): frente o espalda. */
    public function fotoPublicada(string $lado): string
    {
        return "productos/{$this->producto->slug}/modelos/{$this->carpeta}-{$lado}.webp";
    }

    /** "0:2.2,90:3,…" para el script de Python (o null = calcular solo). */
    public function clavesComoTexto(): ?string
    {
        if (! $this->puntos_clave) {
            return null;
        }

        return collect(self::ANGULOS)
            ->map(fn ($angulo, $i) => $angulo.':'.round((float) $this->puntos_clave[$i], 2))
            ->join(',');
    }
}
