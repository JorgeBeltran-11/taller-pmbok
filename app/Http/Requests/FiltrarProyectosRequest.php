<?php

namespace App\Http\Requests;

use App\Enums\EstadoProyecto;
use App\Enums\Fase;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Filtros del portafolio (spec 003): fase, estado y gerente, todos opcionales y combinables.
 */
class FiltrarProyectosRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'fase' => ['nullable', Rule::enum(Fase::class)],
            'estado' => ['nullable', Rule::enum(EstadoProyecto::class)],
            'gerente' => ['nullable', 'string', 'max:64'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'fase.enum' => 'La fase elegida no existe.',
            'estado.enum' => 'El estado elegido no existe.',
        ];
    }

    /**
     * Filtros con valor, sin los vacíos.
     *
     * @return array{fase?: string, estado?: string, gerente?: string}
     */
    public function filtros(): array
    {
        /** @var array{fase?: string, estado?: string, gerente?: string} $filtros */
        $filtros = array_filter(
            $this->safe()->only(['fase', 'estado', 'gerente']),
            fn (mixed $valor): bool => is_string($valor) && $valor !== '',
        );

        return $filtros;
    }
}
