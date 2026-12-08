<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class GuardarTareaRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'nombre' => ['required', 'string', 'max:120'],
            'responsable' => ['nullable', 'string', 'max:80'],
            'inicio' => ['required', 'date_format:Y-m-d'],
            'fin' => ['required', 'date_format:Y-m-d', 'after_or_equal:inicio'],
            'hito' => ['nullable', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'nombre.required' => 'Escribe el nombre de la tarea.',
            'inicio.required' => 'Indica la fecha de inicio.',
            'inicio.date_format' => 'La fecha de inicio debe tener el formato AAAA-MM-DD.',
            'fin.required' => 'Indica la fecha de fin.',
            'fin.date_format' => 'La fecha de fin debe tener el formato AAAA-MM-DD.',
            'fin.after_or_equal' => 'La fecha de fin no puede ser anterior a la de inicio.',
        ];
    }
}
