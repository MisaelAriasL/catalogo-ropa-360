<?php

namespace App\Http\Requests\Panel;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Ajustes de la tienda que manejan usuario y administrador: contacto, redes, color, portada, catálogo. */
class AjustesRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->can('administrar-tienda');
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            // "+591 7000 0000" → "59170000000" (wa.me pide solo números, con el código del país)
            'whatsapp' => preg_replace('/\D/', '', (string) $this->input('whatsapp')),
            'instagram' => $this->conHttps($this->input('instagram')),
            'tiktok' => $this->conHttps($this->input('tiktok')),
            'solo_con_modelo' => $this->boolean('solo_con_modelo'),
            'equipo_mostrar' => $this->boolean('equipo_mostrar'),
        ]);
    }

    /** "instagram.com/asfalto" → "https://instagram.com/asfalto" */
    private function conHttps(mixed $url): ?string
    {
        $url = trim((string) $url);

        return $url === '' || preg_match('#^https?://#i', $url) ? ($url ?: null) : 'https://'.$url;
    }

    public function rules(): array
    {
        return [
            'whatsapp' => ['nullable', 'regex:/^\d{8,15}$/'],
            'instagram' => ['nullable', 'url:https,http', 'max:255'],
            'tiktok' => ['nullable', 'url:https,http', 'max:255'],
            'tema' => ['required', Rule::in(config('tienda.temas'))],
            'solo_con_modelo' => ['boolean'],
            'portada_antetitulo' => ['nullable', 'string', 'max:80'],
            'portada_titulo' => ['required', 'string', 'max:80'],
            'portada_bajada' => ['nullable', 'string', 'max:300'],
            'portada_mensaje' => ['nullable', 'string', 'max:200'],
            'portada_franja' => ['nullable', 'string', 'max:300'],
            'equipo_mostrar' => ['boolean'],
            'equipo_titulo' => ['nullable', 'string', 'max:80'],
            'equipo_puntos' => ['nullable', 'string', 'max:500'],
            'equipo_texto' => ['nullable', 'string', 'max:300'],
            'equipo_mensaje' => ['nullable', 'string', 'max:200'],
        ];
    }

    public function attributes(): array
    {
        return [
            'whatsapp' => 'WhatsApp', 'tema' => 'color',
            'portada_antetitulo' => 'texto de arriba', 'portada_titulo' => 'título de la portada',
            'portada_bajada' => 'texto de la portada', 'portada_mensaje' => 'mensaje de WhatsApp',
            'portada_franja' => 'franja', 'equipo_titulo' => 'título del bloque',
            'equipo_puntos' => 'puntos del bloque', 'equipo_texto' => 'texto del bloque', 'equipo_mensaje' => 'mensaje de WhatsApp del bloque',
        ];
    }

    public function messages(): array
    {
        return [
            'whatsapp.regex' => 'El WhatsApp debe tener el código del país y el número, solo números (ej. 59170000000).',
            'instagram.url' => 'El enlace de Instagram no es válido (ej. https://instagram.com/tutienda).',
            'tiktok.url' => 'El enlace de TikTok no es válido (ej. https://tiktok.com/@tutienda).',
        ];
    }
}
