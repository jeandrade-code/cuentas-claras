<?php

namespace App\Http\Requests;

use App\Support\Monto;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Solo para el endpoint PUT /panel/ingreso-base.
 * Reutiliza el mismo saneamiento que UpdatePerfilRequest (acepta "3.500.000").
 */
class UpdateIngresoBaseRequest extends FormRequest
{
    public function authorize(): bool
    {
        $u = $this->user();

        return $u !== null && $u->rol !== 'administrador';
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'ingreso_mensual' => Monto::normalizar($this->input('ingreso_mensual')),
        ]);
    }

    public function rules(): array
    {
        return [
            'ingreso_mensual' => ['nullable', 'integer', 'min:0', 'max:999999999999'],
        ];
    }

    public function messages(): array
    {
        return [
            'ingreso_mensual.integer' => 'El ingreso mensual debe ser un número entero.',
            'ingreso_mensual.min' => 'El ingreso mensual no puede ser negativo.',
        ];
    }
}
