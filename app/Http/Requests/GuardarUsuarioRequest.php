<?php

namespace App\Http\Requests;

use App\Enums\Rol;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class GuardarUsuarioRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'email' => [
                'required', 'email', 'max:150',
                function (string $atributo, mixed $valor, \Closure $fallar): void {
                    if (User::query()->where('email', mb_strtolower((string) $valor))->exists()) {
                        $fallar('Ya existe un usuario con ese correo.');
                    }
                },
            ],
            'password' => ['required', 'string', 'min:8'],
            'rol' => ['required', Rule::enum(Rol::class)],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'El nombre es obligatorio.',
            'email.required' => 'El correo es obligatorio.',
            'email.email' => 'El correo no tiene un formato válido.',
            'password.required' => 'La contraseña es obligatoria.',
            'password.min' => 'La contraseña debe tener al menos 8 caracteres.',
            'rol.required' => 'Elige un rol.',
        ];
    }
}
