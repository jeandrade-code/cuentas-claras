<?php

namespace App\Http\Controllers;

use App\Models\Ingreso;
use App\Support\Monto;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class IngresoController extends Controller
{
    /**
     * Muestra el historial de ingresos adicionales con filtros.
     */
    public function index(Request $request)
    {
        $usuario = $request->user();

        $filtros = $request->validate([
            'desde' => ['nullable', 'date'],
            'hasta' => ['nullable', 'date', 'after_or_equal:desde'],
            'q' => ['nullable', 'string', 'max:100'],
        ]);

        $consulta = Ingreso::delUsuario((int) $usuario->id);

        if (! empty($filtros['desde'])) {
            $consulta->where('fecha', '>=', $filtros['desde']);
        }
        if (! empty($filtros['hasta'])) {
            $consulta->where('fecha', '<=', $filtros['hasta']);
        }
        if (! empty($filtros['q'])) {
            $consulta->where(function ($q) use ($filtros) {
                $q->where('descripcion', 'like', '%'.$filtros['q'].'%')
                    ->orWhere('fuente', 'like', '%'.$filtros['q'].'%');
            });
        }

        $totalFiltrado = (int) (clone $consulta)->sum('monto');

        $ingresos = $consulta
            ->orderByDesc('fecha')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        return view('app.ingresos.index', compact(
            'ingresos',
            'totalFiltrado',
            'filtros'
        ));
    }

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
        $request->merge(['monto' => Monto::normalizar($request->input('monto'))]);

        return $request->validate([
            'monto' => ['required', 'integer', 'min:1', 'max:999999999999'],
            'fecha' => ['required', 'date', 'before_or_equal:today'],
            'descripcion' => ['nullable', 'string', 'max:150'],
            'fuente' => ['nullable', Rule::in(array_keys(Ingreso::FUENTES))],
        ]);
    }
}
