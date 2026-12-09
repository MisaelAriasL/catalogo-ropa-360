<?php

namespace App\Support;

use Illuminate\Support\HtmlString;

/** Ayudas para mostrar los textos que escribe la tienda en Ajustes. */
class Texto
{
    /**
     * "Viste a\ntu *equipo*"  →  "Viste a<br>tu <em>equipo</em>"
     * Primero se escapa TODO (la tienda no puede meter HTML); después solo se agregan <em> y <br>.
     */
    public static function resaltar(?string $texto): HtmlString
    {
        $seguro = e(trim((string) $texto));
        $seguro = preg_replace('/\*(.+?)\*/u', '<em>$1</em>', $seguro);
        $seguro = preg_replace('/\r?\n/', '<br>', $seguro);

        return new HtmlString($seguro);
    }

    /** Un texto de varios renglones → lista de renglones sin vacíos. */
    public static function renglones(?string $texto): array
    {
        return array_values(array_filter(array_map('trim', preg_split('/\r?\n/', (string) $texto))));
    }
}
