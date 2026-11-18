<?php

namespace App\Http\Requests;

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
        $ingreso = $this->input('ingreso_mensual');

        if ($ingreso === null || trim((string) $ingreso) === '') {
            $this->merge(['ingreso_mensual' => null]);
        } elseif (
            is_string($ingreso)
            && preg_match('/^(?:\d+|\d{1,3}(?:[.\s]\d{3})+)$/', trim($ingreso))
        ) {
            $this->merge([
                'ingreso_mensual' => str_replace(['.', ' '], '', trim($ingreso)),
            ]);
        }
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
            'ingreso_mensual.min'     => 'El ingreso mensual no puede ser negativo.',
        ];
    }
}