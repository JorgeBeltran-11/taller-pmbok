<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class GuardarRaciRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'actividad' => ['required', 'string', 'max:150'],
            'asignaciones' => ['required', 'array'],
            'asignaciones.*' => ['nullable', 'in:R,A,C,I'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'actividad.required' => 'Escribe el nombre de la actividad.',
            'asignaciones.required' => 'Asigna una letra RACI al menos a un rol.',
            'asignaciones.*.in' => 'Las letras permitidas son R, A, C e I.',
        ];
    }
}
