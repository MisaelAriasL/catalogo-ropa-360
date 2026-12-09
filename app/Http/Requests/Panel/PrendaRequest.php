<?php

namespace App\Http\Requests\Panel;

use App\Models\Giro;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Validación del formulario de prenda (crear y editar).
 * No pide tallas: las nuevas reciben las de config('tienda.tallas_por_defecto') y al editar no se tocan.
 */
class PrendaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->can('administrar-tienda');
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'precio' => str_replace(',', '.', (string) $this->input('precio')),
            'nuevo' => $this->boolean('nuevo'),
            'visible' => $this->boolean('visible'),
            'quitar_fondo' => $this->boolean('quitar_fondo'),
            'quitar_espalda' => $this->boolean('quitar_espalda'),
        ]);
    }

    public function rules(): array
    {
        $creando = $this->route('producto') === null;
        $foto = ['image', 'mimes:jpg,jpeg,png,webp', 'max:10240', 'dimensions:min_width=300,min_height=300'];

        return [
            'nombre' => ['required', 'string', 'max:120'],
            'precio' => ['required', 'numeric', 'min:0', 'max:999999', 'decimal:0,2'],
            'categoria_id' => ['required', 'integer', Rule::exists('categorias', 'id')],
            'genero' => ['required', Rule::in(['hombre', 'mujer', 'unisex'])],
            'descripcion' => ['nullable', 'string', 'max:1000'],
            'composicion' => ['nullable', 'string', 'max:500'],
            'cuidados' => ['nullable', 'string', 'max:500'],
            'nuevo' => ['boolean'],
            'visible' => ['boolean'],
            // La foto de frente es obligatoria al crear; al editar, solo si quieren cambiarla.
            'foto_frente' => [$creando ? 'required' : 'nullable', ...$foto],
            'foto_espalda' => ['nullable', ...$foto],
            'quitar_fondo' => ['boolean'],
            'quitar_espalda' => ['boolean'],
            // Prenda nueva: el video de Flow del modelo (hombre y/o mujer), opcional.
            'videos' => ['nullable', 'array:hombre,mujer'],
            'videos.*.archivo' => ['nullable', 'file', GiroRequest::TIPOS_VIDEO, 'max:'.GiroRequest::MAX_VIDEO_KB],
            'videos.*.modo' => ['nullable', Rule::in(['auto', 'manual'])],
            'videos.*.claves' => ['nullable', 'array'],
            'videos.*.claves.*' => ['nullable', 'numeric', 'min:0', 'max:30.5'],
        ];
    }

    /** Con video y "marcar a mano": tienen que estar los 5 puntos, en orden. */
    public function after(): array
    {
        return [function (Validator $validator) {
            foreach ($this->gruposConVideo() as $grupo) {
                $campo = "videos.{$grupo}.claves";
                $modo = $this->input("videos.{$grupo}.modo", 'auto');
                $marcados = array_filter((array) $this->input($campo), fn ($s) => $s !== null && $s !== '');
                if ($modo === 'manual' && count($marcados) !== 5) {
                    $validator->errors()->add($campo, 'Marca los 5 puntos de la vuelta del video ('.$grupo.'), o elige "Calcular solo".');
                }
                GiroRequest::revisarOrden($validator, $modo, $this->input($campo), $campo);
            }
        }];
    }

    /**
     * Grupos (hombre / mujer) con video subido, según para quién es la prenda:
     * si es solo de hombre, un video de mujer no se usa (y al revés).
     *
     * @return list<string>
     */
    public function gruposConVideo(): array
    {
        $permitidos = in_array($this->input('genero'), Giro::GRUPOS, true) ? [$this->input('genero')] : Giro::GRUPOS;

        return array_values(array_filter($permitidos, fn ($g) => $this->hasFile("videos.{$g}.archivo")));
    }

    /** @return array<int, float>|null  los 5 puntos marcados, o null = calcular solo */
    public function clavesDe(string $grupo): ?array
    {
        return $this->input("videos.{$grupo}.modo") === 'manual'
            ? array_map('floatval', array_values((array) $this->input("videos.{$grupo}.claves")))
            : null;
    }

    public function attributes(): array
    {
        return [
            'categoria_id' => 'categoría',
            'genero' => 'para quién',
            'foto_frente' => 'foto de frente',
            'foto_espalda' => 'foto de espalda',
            'videos.*.archivo' => 'video del modelo',
            'videos.*.claves.*' => 'punto de la vuelta',
        ];
    }

    public function messages(): array
    {
        return [
            'foto_frente.required' => 'Sube la foto de frente de la prenda.',
            'foto_frente.dimensions' => 'La foto de frente es muy chica: debe medir al menos 300 × 300 píxeles.',
            'foto_espalda.dimensions' => 'La foto de espalda es muy chica: debe medir al menos 300 × 300 píxeles.',
            'foto_frente.max' => 'La foto de frente pesa más de 10 MB.',
            'foto_espalda.max' => 'La foto de espalda pesa más de 10 MB.',
        ] + GiroRequest::mensajesVideo('videos.*.archivo', 'videos.*.claves');
    }

    /** Datos de la prenda (sin fotos). */
    public function datosPrenda(): array
    {
        return $this->safe()->only([
            'nombre', 'precio', 'categoria_id', 'genero', 'nuevo', 'visible', 'descripcion', 'composicion', 'cuidados',
        ]);
    }
}
