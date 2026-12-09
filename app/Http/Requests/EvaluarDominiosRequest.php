<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class EvaluarDominiosRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'dominios' => ['required', 'array'],
            'dominios.*.nivel' => ['nullable', 'integer', 'between:1,5'],
            'dominios.*.nota' => ['nullable', 'string', 'max:300'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'dominios.*.nivel.between' => 'El nivel debe estar entre 1 y 5.',
            'dominios.*.nivel.integer' => 'El nivel debe ser un número entero.',
        ];
    }
}
