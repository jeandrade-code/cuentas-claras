<?php

namespace App\Http\Controllers;

use App\Models\Ingreso;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class IngresoController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $this->authorize('create', Ingreso::class);

        $datos = $this->validar($request);

        $request->user()->ingresos()->create($datos);

        return redirect()
            ->route('panel')
            ->with('exito', 'Ingreso adicional registrado.');
    }

    public function update(Request $request, Ingreso $ingreso): RedirectResponse
    {
        $this->authorize('update', $ingreso);

        $ingreso->update($this->validar($request));

        return redirect()
            ->route('panel')
            ->with('exito', 'Ingreso adicional actualizado.');
    }

    public function destroy(Ingreso $ingreso): RedirectResponse
    {
        $this->authorize('delete', $ingreso);

        $ingreso->delete();

        return redirect()
            ->route('panel')
            ->with('exito', 'Ingreso adicional eliminado.');
    }

    /** @return array<string,mixed> */
    private function validar(Request $request): array
    {
        return $request->validate([
            'monto'       => ['required', 'integer', 'min:1', 'max:999999999999'],
            'fecha'       => ['required', 'date', 'before_or_equal:today'],
            'descripcion' => ['nullable', 'string', 'max:150'],
            'fuente'      => ['nullable', Rule::in(array_keys(Ingreso::FUENTES))],
        ]);
    }
}