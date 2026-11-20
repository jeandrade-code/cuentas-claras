<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateIngresoBaseRequest;
use App\Models\Categoria;
use App\Models\Gasto;
use App\Models\Ingreso;
use App\Models\Meta;
use App\Models\Notificacion;
use App\Models\PagoGastoFijo;
use App\Models\User;
use App\Services\GeneradorInforme;
use App\Services\ServicioGastosFijos;
use App\Services\ServicioIngresos;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(
        Request $request,
        GeneradorInforme $generador,
        ServicioGastosFijos $gastosFijos,
        ServicioIngresos $ingresos
    ): View {
        $usuario = $request->user();
        $hoy = Carbon::today();

        $gastosFijos->generarPagosDelPeriodo($usuario, $hoy);
        $gastosFijos->marcarVencidos($usuario, $hoy);

        // ── Gastos del mes = variables + fijos pagados ──
        $inicioMes = $hoy->copy()->startOfMonth()->toDateString();
        $finMes = $hoy->copy()->endOfMonth()->toDateString();

        $gastosVariables = (int) Gasto::delUsuario((int) $usuario->id)
            ->delPeriodo($hoy->year, $hoy->month)
            ->sum('monto');

        $gastosFijosPagados = (int) PagoGastoFijo::delUsuario((int) $usuario->id)
            ->where('estado', 'pagado')
            ->whereBetween('fecha_pago', [$inicioMes, $finMes])
            ->sum('monto');

        $totalGastadoMes = $gastosVariables + $gastosFijosPagados;

        // ── Ingreso = base + adicionales ──
        $desglose = $ingresos->desgloseDelMes($usuario, $hoy);
        $ingreso = $desglose['total'];
        $ingresoBase = $desglose['base'];
        $ingresoAdicional = $desglose['adicionales'];

        $disponible = $ingreso - $totalGastadoMes;

        $fijosPendientes = PagoGastoFijo::delUsuario((int) $usuario->id)
            ->where('periodo', $hoy->format('Y-m'))
            ->whereIn('estado', ['pendiente', 'vencido'])
            ->count();

        $metricas = [
            ['clave' => 'ingreso', 'titulo' => 'Ingreso del mes', 'valor' => $ingreso, 'es_dinero' => true],
            ['clave' => 'gastos', 'titulo' => 'Gastos del mes', 'valor' => $totalGastadoMes, 'es_dinero' => true],
            ['clave' => 'disponible', 'titulo' => 'Disponible del mes', 'valor' => $disponible, 'es_dinero' => true],
            ['clave' => 'fijos_pendientes', 'titulo' => 'Gastos fijos pendientes', 'valor' => $fijosPendientes, 'es_dinero' => false],
        ];

        $totalesPorBloque = $this->totalesPorBloque($usuario, $hoy);
        $calculos = $generador->generar($ingreso, $totalesPorBloque);
        $distribucion = $calculos['bloques'];

        $proximos = $gastosFijos->proximosAVencer($usuario, $hoy, 3)->take(5);

        // NUEVO: Contamos el total de gastos del mes para el botón "Ver todos"
        $totalGastosCount = Gasto::delUsuario((int) $usuario->id)
            ->delPeriodo($hoy->year, $hoy->month)
            ->count();

        // CAMBIO: Ahora traemos solo los últimos 3
        $ultimosGastos = Gasto::delUsuario((int) $usuario->id)
            ->with('categoria')
            ->orderByDesc('fecha')
            ->orderByDesc('id')
            ->take(3)
            ->get();

        $notificaciones = Notificacion::delUsuario((int) $usuario->id)
            ->where('estado', 'pendiente')
            ->orderByDesc('created_at')
            ->take(3)
            ->get();

        $metas = collect();
        if ($usuario->rol === 'familiar') {
            $metas = Meta::query()
                ->where('estado', 'activa')
                ->delParticipante((int) $usuario->id)
                ->withSum('aportes', 'monto')
                ->orderByDesc('created_at')
                ->take(3)
                ->get();
        }

        $esUsuarioNuevo = $ingreso === 0
            && $usuario->gastos()->count() === 0
            && $usuario->gastosFijos()->count() === 0;

        $historicoMensual = $this->historicoMensual($usuario, 12, $ingresos);

        $consultaIngresos = Ingreso::delUsuario((int) $usuario->id)
            ->delPeriodo($hoy->year, $hoy->month);

        // Contamos el total antes de limitar a 3
        $totalIngresosCount = $consultaIngresos->count();

        // Traemos solo los últimos 3
        $ingresosAdicionalesDelMes = $consultaIngresos
            ->orderByDesc('fecha')
            ->orderByDesc('id')
            ->take(3)
            ->get();

        return view('app.dashboard', compact(
            'metricas',
            'distribucion',
            'proximos',
            'ultimosGastos',
            'totalGastosCount',  
            'notificaciones',
            'metas',
            'esUsuarioNuevo',
            'ingresoBase',
            'ingresoAdicional',
            'ingresosAdicionalesDelMes',
            'totalIngresosCount', 
            'historicoMensual',
        ));
    }

    /**
     * PUT /panel/ingreso-base — edición inline del ingreso mensual desde la KPI.
     */
    public function actualizarIngresoBase(UpdateIngresoBaseRequest $request): RedirectResponse
    {
        $request->user()->update([
            'ingreso_mensual' => $request->validated('ingreso_mensual'),
        ]);

        return redirect()
            ->route('panel')
            ->with('exito', 'Ingreso mensual actualizado.');
    }

    /**
     * Histórico mensual (12 meses) con ingresos y gastos totales por mes.
     * Gastos = variables + fijos pagados (mismo criterio que el Informe).
     *
     * @return array<int, array{mes:string, ingresos:int, gastos:int}>
     */
    private function historicoMensual(User $usuario, int $meses, ServicioIngresos $ingresos): array
    {
        $resultado = [];
        $hoy = now()->startOfMonth();

        for ($i = $meses - 1; $i >= 0; $i--) {
            $mes = $hoy->copy()->subMonths($i);
            $inicio = $mes->copy()->startOfMonth()->toDateString();
            $fin = $mes->copy()->endOfMonth()->toDateString();

            $ing = $ingresos->ingresoTotalDelMes($usuario, $mes);

            $gVariables = (int) Gasto::delUsuario((int) $usuario->id)
                ->delPeriodo($mes->year, $mes->month)
                ->sum('monto');

            $gFijos = (int) PagoGastoFijo::delUsuario((int) $usuario->id)
                ->where('estado', 'pagado')
                ->whereBetween('fecha_pago', [$inicio, $fin])
                ->sum('monto');

            $resultado[] = [
                'mes' => $mes->locale('es')->translatedFormat('M Y'),
                'ingresos' => $ing,
                'gastos' => $gVariables + $gFijos,
            ];
        }

        return $resultado;
    }

    /**
     * Totales del mes por bloque 50/30/20.
     * IMPORTANTE: incluye gastos fijos PAGADOS para que la distribución
     * sea consistente con la KPI "Gastos del mes".
     *
     * @return array{necesidades:int, discrecionales:int, ahorro:int, sin_clasificar:int}
     */
    private function totalesPorBloque(User $usuario, Carbon $fecha): array
    {
        $totales = [
            'necesidades' => 0,
            'discrecionales' => 0,
            'ahorro' => 0,
            'sin_clasificar' => 0,
        ];

        $inicio = $fecha->copy()->startOfMonth()->toDateString();
        $fin = $fecha->copy()->endOfMonth()->toDateString();

        // Gastos variables
        $gastos = Gasto::delUsuario((int) $usuario->id)
            ->delPeriodo($fecha->year, $fecha->month)
            ->with('categoria')
            ->get();

        foreach ($gastos as $gasto) {
            $bloque = $gasto->categoria && in_array(
                $gasto->categoria->bloque,
                Categoria::BLOQUES,
                true
            ) ? $gasto->categoria->bloque : 'sin_clasificar';

            $totales[$bloque] += (int) $gasto->monto;
        }

        // Gastos fijos pagados
        $pagosFijos = PagoGastoFijo::delUsuario((int) $usuario->id)
            ->where('estado', 'pagado')
            ->whereBetween('fecha_pago', [$inicio, $fin])
            ->with('gastoFijo.categoria')
            ->get();

        foreach ($pagosFijos as $pago) {
            $categoria = $pago->gastoFijo?->categoria;

            $bloque = $categoria && in_array(
                $categoria->bloque,
                Categoria::BLOQUES,
                true
            ) ? $categoria->bloque : 'sin_clasificar';

            $totales[$bloque] += (int) $pago->monto;
        }

        return $totales;
    }
}