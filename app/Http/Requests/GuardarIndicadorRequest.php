<?php

namespace App\Http\Requests;

use App\Enums\Perspectiva;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class GuardarIndicadorRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'perspectiva' => ['required', Rule::enum(Perspectiva::class)],
            'nombre' => ['required', 'string', 'max:120'],
            'meta' => ['required', 'numeric', 'gt:0'],
            'actual' => ['required', 'numeric', 'min:0'],
            'unidad' => ['nullable', 'string', 'max:20'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'perspectiva.required' => 'Elige la perspectiva del indicador.',
            'nombre.required' => 'El nombre del indicador es obligatorio.',
            'meta.required' => 'La meta es obligatoria.',
            'meta.gt' => 'La meta debe ser mayor que cero.',
            'actual.required' => 'El valor actual es obligatorio.',
            'actual.min' => 'El valor actual no puede ser negativo.',
        ];
    }
}
