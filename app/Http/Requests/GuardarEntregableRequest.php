<?php

namespace App\Http\Requests;

use App\Enums\Fase;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class GuardarEntregableRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'fase' => ['required', Rule::enum(Fase::class)],
            'nombre' => ['required', 'string', 'max:120'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'fase.required' => 'Elige la fase del entregable.',
            'nombre.required' => 'El nombre del entregable es obligatorio.',
        ];
    }
}
