<?php

namespace App\Http\Controllers;

use App\Models\Categoria;
use App\Models\Gasto;
use App\Support\Monto;
use Illuminate\Http\Request;

class GastoController extends Controller
{
    public function index(Request $request)
    {
        $usuario = $request->user();

        $filtros = $request->validate([
            'desde' => ['nullable', 'date'],
            'hasta' => ['nullable', 'date', 'after_or_equal:desde'],
            'categoria_id' => ['nullable', 'integer', 'exists:categorias,id'],
            'q' => ['nullable', 'string', 'max:100'],
        ]);

        $consulta = Gasto::delUsuario((int) $usuario->id)->with('categoria');

        if (! empty($filtros['desde'])) {
            $consulta->where('fecha', '>=', $filtros['desde']);
        }
        if (! empty($filtros['hasta'])) {
            $consulta->where('fecha', '<=', $filtros['hasta']);
        }
        if (! empty($filtros['categoria_id'])) {
            $consulta->where('categoria_id', $filtros['categoria_id']);
        }
        if (! empty($filtros['q'])) {
            $consulta->where('descripcion', 'like', '%'.$filtros['q'].'%');
        }

        // Total filtrado ANTES de paginar (mismo query).
        $totalFiltrado = (int) (clone $consulta)->sum('monto');

        $gastos = $consulta
            ->orderByDesc('fecha')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        $categorias = Categoria::query()
            ->where(function ($q) use ($usuario) {
                $q->where('user_id', $usuario->id)
                    ->orWhereNull('user_id');
            })
            ->where('activa', true)
            ->orderBy('nombre')
            ->get();

        return view('app.gastos.index', compact(
            'gastos',
            'categorias',
            'totalFiltrado',
            'filtros'
        ));
    }

    public function create(Request $request)
    {
        $usuario = $request->user();

        $categorias = Categoria::query()
            ->where(function ($q) use ($usuario) {
                $q->where('user_id', $usuario->id)
                    ->orWhereNull('user_id');
            })
            ->where('activa', true)
            ->orderBy('nombre')
            ->get();

        return view('app.gastos.create', compact('categorias'));
    }

    public function store(Request $request)
    {
        $request->merge(['monto' => Monto::normalizar($request->input('monto'))]);

        $request->validate([
            'monto' => 'required|integer|min:1',
            'categoria_id' => 'required|exists:categorias,id',
            'fecha' => 'required|date|before_or_equal:today',
            'descripcion' => 'nullable|string|max:255',
        ]);

        Gasto::create([
            'user_id' => $request->user()->id,
            'categoria_id' => $request->categoria_id,
            'monto' => $request->monto,
            'fecha' => $request->fecha,
            'descripcion' => $request->descripcion,
        ]);

        return redirect()
            ->route('gastos.index')
            ->with('exito', 'Gasto guardado correctamente.');
    }

    public function edit(Request $request, Gasto $gasto)
    {
        $this->authorize('update', $gasto);

        $categorias = Categoria::query()
            ->where(function ($q) use ($request) {
                $q->where('user_id', $request->user()->id)
                    ->orWhereNull('user_id');
            })
            ->where('activa', true)
            ->orderBy('nombre')
            ->get();

        return view('app.gastos.edit', compact('gasto', 'categorias'));
    }

    public function update(Request $request, Gasto $gasto)
    {
        $this->authorize('update', $gasto);

        $request->merge(['monto' => Monto::normalizar($request->input('monto'))]);

        $request->validate([
            'monto' => 'required|integer|min:1',
            'categoria_id' => 'required|exists:categorias,id',
            'fecha' => 'required|date|before_or_equal:today',
            'descripcion' => 'nullable|string|max:200',
        ]);

        $gasto->update([
            'categoria_id' => $request->categoria_id,
            'monto' => $request->monto,
            'fecha' => $request->fecha,
            'descripcion' => $request->descripcion,
        ]);

        return redirect()
            ->route('gastos.index')
            ->with('exito', 'Gasto actualizado correctamente.');
    }

    public function destroy(Request $request, Gasto $gasto)
    {
        $this->authorize('delete', $gasto);

        $gasto->delete();

        return redirect()
            ->route('gastos.index')
            ->with('exito', 'Gasto eliminado correctamente.');
    }
}
