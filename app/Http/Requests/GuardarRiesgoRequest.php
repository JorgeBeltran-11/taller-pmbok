<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class GuardarRiesgoRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'descripcion' => ['required', 'string', 'max:200'],
            'probabilidad' => ['required', 'integer', 'between:1,5'],
            'impacto' => ['required', 'integer', 'between:1,5'],
            'respuesta' => ['nullable', 'string', 'max:200'],
            'responsable' => ['nullable', 'string', 'max:100'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'descripcion.required' => 'Describe el riesgo.',
            'probabilidad.required' => 'Indica la probabilidad (1 a 5).',
            'probabilidad.between' => 'La probabilidad debe estar entre 1 y 5.',
            'impacto.required' => 'Indica el impacto (1 a 5).',
            'impacto.between' => 'El impacto debe estar entre 1 y 5.',
        ];
    }
}
