<?php

namespace App\Http\Requests;

use App\Enums\EstadoProyecto;
use App\Enums\Rol;
use App\Models\Proyecto;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class GuardarProyectoRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $actualId = $this->route('id');

        return [
            'codigo' => [
                'required', 'string', 'max:20', 'regex:/^[A-Za-z0-9\-]+$/',
                function (string $atributo, mixed $valor, \Closure $fallar) use ($actualId): void {
                    $existente = Proyecto::query()->where('codigo', strtoupper((string) $valor))->first();
                    if ($existente !== null && $existente->id !== $actualId) {
                        $fallar('Ya existe un proyecto con ese código.');
                    }
                },
            ],
            'nombre' => ['required', 'string', 'max:120'],
            'descripcion' => ['nullable', 'string', 'max:1000'],
            'gerente_id' => [
                'required', 'string',
                function (string $atributo, mixed $valor, \Closure $fallar): void {
                    $gerente = User::find((string) $valor);
                    if ($gerente === null || $gerente->rol !== Rol::Administrador->value || ! $gerente->activo) {
                        $fallar('Elige un administrador de proyecto activo.');
                    }
                },
            ],
            'estado' => ['nullable', Rule::enum(EstadoProyecto::class)],
            'fecha_inicio' => ['nullable', 'date'],
            'fecha_fin' => ['nullable', 'date', 'after_or_equal:fecha_inicio'],
            'presupuesto' => ['required', 'numeric', 'min:0'],
            'costo_real' => ['nullable', 'numeric', 'min:0'],
            'avance_planificado' => ['nullable', 'numeric', 'between:0,100'],
            'avance_real' => ['nullable', 'numeric', 'between:0,100'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'codigo.required' => 'El código es obligatorio.',
            'codigo.regex' => 'El código solo admite letras, números y guiones.',
            'nombre.required' => 'El nombre es obligatorio.',
            'gerente_id.required' => 'Elige el administrador del proyecto.',
            'fecha_fin.after_or_equal' => 'La fecha de fin no puede ser anterior al inicio.',
            'presupuesto.required' => 'El presupuesto es obligatorio.',
            'presupuesto.numeric' => 'El presupuesto debe ser un número.',
            'presupuesto.min' => 'El presupuesto no puede ser negativo.',
            'costo_real.numeric' => 'El costo real debe ser un número.',
            'avance_planificado.between' => 'El avance planificado debe estar entre 0 y 100.',
            'avance_real.between' => 'El avance real debe estar entre 0 y 100.',
        ];
    }
}
