<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Comentario obligatorio al aprobar, rechazar o retroceder una fase (spec 003).
 */
class ComentarioFaseRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'comentario' => ['required', 'string', 'min:3', 'max:300'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'comentario.required' => 'Escribe un comentario o justificación para registrar la decisión.',
            'comentario.min' => 'El comentario debe tener al menos 3 caracteres.',
            'comentario.max' => 'El comentario no puede superar los 300 caracteres.',
        ];
    }

    public function comentario(): string
    {
        return trim($this->string('comentario')->toString());
    }
}
