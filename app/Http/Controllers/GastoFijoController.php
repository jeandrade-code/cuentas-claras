<?php

namespace App\Http\Controllers;

use App\Models\Categoria;
use App\Models\GastoFijo;
use App\Services\ServicioGastosFijos;
use App\Services\ServicioNotificaciones;
use App\Support\Monto;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class GastoFijoController extends Controller
{
    /**
     * Lista los gastos fijos y el estado de los pagos del mes actual.
     */
    public function index(Request $request, ServicioGastosFijos $servicio): View
    {
        $usuario = $request->user();

        $filtros = $request->validate([
            'estado' => ['nullable', 'in:pagado,pendiente,vencido,inactivo'],
            'categoria_id' => ['nullable', 'integer', 'exists:categorias,id'],
            'q' => ['nullable', 'string', 'max:100'],
        ]);

        // Fijamos el periodo siempre al mes actual
        $periodo = now()->format('Y-m');
        $fecha = now();

        // Regenera pagos del período actual
        $servicio->generarPagosDelPeriodo($usuario, $fecha);
        $servicio->marcarVencidos($usuario, $fecha);

        $consulta = GastoFijo::delUsuario((int) $usuario->id)
            ->with([
                'categoria',
                'pagos' => fn ($q) => $q->where('periodo', $periodo),
            ]);

        if (! empty($filtros['categoria_id'])) {
            $consulta->where('categoria_id', $filtros['categoria_id']);
        }

        if (! empty($filtros['q'])) {
            $consulta->where(function ($q) use ($filtros) {
                $q->where('nombre', 'like', '%'.$filtros['q'].'%')
                    ->orWhere('descripcion', 'like', '%'.$filtros['q'].'%');
            });
        }

        // Filtro por estado
        if (! empty($filtros['estado'])) {
            if ($filtros['estado'] === 'inactivo') {
                $consulta->where('activo', false);
            } else {
                $consulta->where('activo', true)
                    ->whereHas('pagos', function ($q) use ($periodo, $filtros) {
                        $q->where('periodo', $periodo)
                            ->where('estado', $filtros['estado']);
                    });
            }
        }

        $gastosFijos = $consulta
            ->orderBy('dia_vencimiento')
            ->get();

        $pagos = $gastosFijos->pluck('pagos')->flatten();

        $resumen = [
            ['titulo' => 'Pagados', 'cantidad' => $pagos->where('estado', 'pagado')->count(), 'estado' => 'pagado'],
            ['titulo' => 'Próximos y pendientes', 'cantidad' => $pagos->where('estado', 'pendiente')->count(), 'estado' => 'pendiente'],
            ['titulo' => 'Vencidos', 'cantidad' => $pagos->where('estado', 'vencido')->count(), 'estado' => 'vencido'],
        ];

        $categorias = Categoria::query()
            ->where(function ($q) use ($usuario) {
                $q->whereNull('user_id')
                    ->orWhere('user_id', $usuario->id);
            })
            ->where('activa', true)
            ->orderBy('nombre')
            ->get();

        return view('app.gastos-fijos.index', compact(
            'gastosFijos',
            'categorias',
            'resumen',
            'periodo',
            'filtros'
        ));
    }

    /**
     * Crea un gasto fijo para el usuario autenticado.
     */
    public function store(Request $request): RedirectResponse
    {
        $this->authorize('create', GastoFijo::class);

        $request->merge(['monto' => Monto::normalizar($request->input('monto'))]);

        $datos = $request->validate([
            'nombre' => ['required', 'string', 'max:100'],
            'monto' => ['required', 'integer', 'min:1'],
            'dia_vencimiento' => ['required', 'integer', 'between:1,31'],
            'categoria_id' => ['required', 'integer', 'exists:categorias,id'],
            'periodicidad' => ['required', 'in:mensual'],
            'descripcion' => ['nullable', 'string', 'max:100'],
            'activo' => ['sometimes', 'boolean'],
        ]);

        $categoria = Categoria::findOrFail($datos['categoria_id']);
        $this->authorize('usar', $categoria);

        $datos['user_id'] = auth()->id();
        $datos['activo'] = $request->boolean('activo', true);

        GastoFijo::create($datos);

        return redirect()
            ->route('gastos-fijos.index')
            ->with('exito', 'Gasto fijo creado correctamente.');
    }

    /**
     * Actualiza un gasto fijo propio y cancela sus notificaciones pendientes.
     */
    public function update(
        Request $request,
        GastoFijo $gastoFijo
    ): RedirectResponse {
        $this->authorize('update', $gastoFijo);

        $request->merge(['monto' => Monto::normalizar($request->input('monto'))]);

        $datos = $request->validate([
            'nombre' => ['required', 'string', 'max:100'],
            'monto' => ['required', 'integer', 'min:1'],
            'dia_vencimiento' => ['required', 'integer', 'between:1,31'],
            'categoria_id' => ['required', 'integer', 'exists:categorias,id'],
            'periodicidad' => ['required', 'in:mensual'],
            'descripcion' => ['nullable', 'string', 'max:100'],
            'activo' => ['sometimes', 'boolean'],
        ]);

        $categoria = Categoria::findOrFail($datos['categoria_id']);
        $this->authorize('usar', $categoria);

        $datos['activo'] = $request->boolean('activo');

        DB::transaction(function () use ($gastoFijo, $datos) {
            $this->cancelarNotificacionesPendientes($gastoFijo);

            $gastoFijo->update($datos);
        });

        return redirect()
            ->route('gastos-fijos.index')
            ->with('exito', 'Gasto fijo actualizado correctamente.');
    }

    /**
     * Elimina un gasto fijo propio y cancela sus notificaciones pendientes.
     */
    public function destroy(GastoFijo $gastoFijo): RedirectResponse
    {
        $this->authorize('delete', $gastoFijo);

        DB::transaction(function () use ($gastoFijo) {
            $this->cancelarNotificacionesPendientes($gastoFijo);

            $gastoFijo->delete();
        });

        return redirect()
            ->route('gastos-fijos.index')
            ->with('exito', 'Gasto fijo eliminado correctamente.');
    }

    /**
     * Marca como pagado el gasto fijo del periodo actual.
     */
    public function pagar(
        GastoFijo $gastoFijo,
        ServicioGastosFijos $servicio
    ): RedirectResponse {
        $this->authorize('pagar', $gastoFijo);

        $servicio->marcarPagado(
            auth()->user(),
            $gastoFijo,
            Carbon::today()
        );

        return redirect()
            ->route('gastos-fijos.index')
            ->with('exito', 'Gasto fijo pagado');
    }

    /**
     * Cancela las alertas pendientes asociadas a los pagos del gasto fijo.
     */
    private function cancelarNotificacionesPendientes(
        GastoFijo $gastoFijo
    ): void {
        app(ServicioNotificaciones::class)
            ->cancelarPorGastoFijo(auth()->user(), $gastoFijo);
    }
}
