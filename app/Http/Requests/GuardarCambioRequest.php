<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class GuardarCambioRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'tipo' => ['required', 'in:presupuesto,fecha_fin'],
            'valor' => ['required', 'string', 'max:20'],
            'justificacion' => ['required', 'string', 'min:10', 'max:300'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'tipo.required' => 'Elige qué quieres cambiar de la línea base.',
            'tipo.in' => 'El tipo de cambio no es válido.',
            'valor.required' => 'Indica el valor propuesto.',
            'justificacion.required' => 'Explica por qué se necesita el cambio.',
            'justificacion.min' => 'La justificación debe tener al menos 10 caracteres.',
        ];
    }
}
