<?php

namespace App\Http\Requests\Panel;

use App\Models\Giro;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Subir un video de Flow (o volver a procesarlo) y cómo se arma la vuelta.
 *  - grupo: hombre / mujer (el modelo es la persona del video; si la prenda es solo de uno, va ese)
 *  - modo "auto":   el sistema calcula la vuelta (videos parejos)
 *  - modo "manual": los 5 segundos marcados con el deslizador (frente, perfil, espalda, perfil, frente)
 */
class GiroRequest extends FormRequest
{
    public const MAX_VIDEO_KB = 102400; // 100 MB

    public const TIPOS_VIDEO = 'mimetypes:video/mp4,video/quicktime,video/webm';

    public function authorize(): bool
    {
        return (bool) $this->user()?->can('administrar-tienda');
    }

    /** Si la prenda es solo de hombre o solo de mujer, el grupo es ese (no hace falta elegir). */
    protected function prepareForValidation(): void
    {
        $genero = $this->route('producto')?->genero;
        if (in_array($genero, Giro::GRUPOS, true)) {
            $this->merge(['grupo' => $genero]);
        }
    }

    public function rules(): array
    {
        $subiendo = $this->routeIs('panel.prendas.giros.store');

        return [
            'grupo' => $subiendo ? ['required', Rule::in(Giro::GRUPOS)] : ['prohibited'],
            'video' => $subiendo
                ? ['required', 'file', self::TIPOS_VIDEO, 'max:'.self::MAX_VIDEO_KB]
                : ['prohibited'],
            'modo' => ['required', Rule::in(['auto', 'manual'])],
            'claves' => ['exclude_unless:modo,manual', 'required', 'array', 'size:5'],
            'claves.*' => ['numeric', 'min:0', 'max:30.5'],
        ];
    }

    public function after(): array
    {
        return [fn (Validator $v) => self::revisarOrden($v, $this->input('modo'), $this->input('claves'), 'claves')];
    }

    /** Los 5 puntos deben ir en orden (también lo usa el formulario de prenda nueva). */
    public static function revisarOrden(Validator $validator, ?string $modo, mixed $claves, string $campo): void
    {
        if ($modo !== 'manual' || ! is_array($claves) || $validator->errors()->has($campo) || $validator->errors()->has($campo.'.*')) {
            return;
        }
        $claves = array_map('floatval', array_values($claves));
        for ($i = 1; $i < count($claves); $i++) {
            if ($claves[$i] <= $claves[$i - 1]) {
                $validator->errors()->add($campo, 'Los puntos de la vuelta deben ir en orden: frente → perfil → espalda → otro perfil → frente.');

                return;
            }
        }
    }

    public function attributes(): array
    {
        return ['grupo' => 'hombre o mujer', 'video' => 'video', 'claves' => 'puntos de la vuelta'];
    }

    public function messages(): array
    {
        return self::mensajesVideo('video', 'claves') + [
            'grupo.required' => 'Elige si el modelo del video es hombre o mujer.',
        ];
    }

    /** Mensajes del video y de los puntos (compartidos con el formulario de prenda nueva). */
    public static function mensajesVideo(string $video, string $claves): array
    {
        return [
            "{$video}.required" => 'Elige el video de Flow.',
            "{$video}.mimetypes" => 'El video debe ser MP4, MOV o WEBM (el que descargas de Flow es MP4).',
            "{$video}.max" => 'El video pesa más de 100 MB.',
            "{$video}.uploaded" => 'No se pudo subir el video (¿pesa más de 100 MB?).',
            "{$claves}.required" => 'Marca los 5 puntos de la vuelta, o elige "Calcular solo".',
            "{$claves}.size" => 'Marca los 5 puntos de la vuelta, o elige "Calcular solo".',
        ];
    }

    /** @return array<int, float>|null */
    public function claves(): ?array
    {
        return $this->input('modo') === 'manual' ? array_map('floatval', array_values($this->validated('claves'))) : null;
    }
}
