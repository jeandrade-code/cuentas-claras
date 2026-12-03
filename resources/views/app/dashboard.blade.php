@extends('layouts.app')
@section('titulo', 'Dashboard principal · Cuentas Claras')

@push('styles')
  <link rel="stylesheet" href="{{ asset('css/dashboard-principal.css') }}">
  <link rel="stylesheet" href="{{ asset('css/notificaciones.css') }}">
  <link rel="stylesheet" href="{{ asset('css/dashboard-ingresos.css') }}">
@endpush

@section('content')
  <main class="relative pt-5 w-full px-margin min-h-screen bg-surface">
    <div class="flex flex-col w-full pb-space-xl">

      {{-- A) Saludo y acciones rápidas
           - Escritorio: los botones "Nuevo Gasto" y "Nuevo Ingreso" viven en el topbar.
           - Móvil: se muestran aquí, lado a lado, ocupando todo el ancho. --}}
      <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-space-md py-space-md mb-space-md">
        <div class="flex flex-col gap-1 min-w-0">
          <h1 class="font-headline-xl text-headline-xl text-on-surface tracking-tight break-words">
            Hola, {{ auth()->user()->nombre }}
          </h1>
          <div class="flex items-center gap-2 text-on-surface-variant font-body-sm text-body-sm">
            <span class="material-symbols-outlined text-[16px]">calendar_today</span>
            <span>{{ now()->locale('es')->translatedFormat('F Y') }} • Período en curso</span>
          </div>
        </div>

        <div class="grid grid-cols-2 gap-space-sm w-full md:hidden" data-tour="nuevo-gasto-movil">
          <a href="{{ route('gastos.create') }}"
            class="inline-flex items-center justify-center gap-1.5 px-space-sm py-2.5 rounded-lg bg-primary text-on-primary font-label-md text-label-md whitespace-nowrap shadow-sm hover:opacity-95 transition-all active:scale-[0.98]">
            <span class="material-symbols-outlined text-[20px]">add_circle</span>
            <span>Nuevo Gasto</span>
          </a>
          <button type="button" data-tour="nuevo-ingreso-movil"
            onclick="document.getElementById('modal-ingreso-adicional').showModal()"
            class="inline-flex items-center justify-center gap-1.5 px-space-sm py-2.5 rounded-lg bg-surface-container text-primary font-label-md text-label-md whitespace-nowrap hover:bg-surface-container-high transition-all active:scale-[0.98]">
            <span class="material-symbols-outlined text-[20px]">payments</span>
            <span>Nuevo Ingreso</span>
          </button>
        </div>
      </div>

      {{-- B) Tarjeta de bienvenida --}}
      @if ($esUsuarioNuevo)
        <section id="welcome-card"
          class="bg-surface-container-lowest rounded-xl p-space-md sm:p-space-lg shadow-sm mb-space-lg" role="status"
          style="display: none;">
          <div class="flex items-start gap-space-md">
            <div class="p-2.5 rounded-xl bg-primary/10 text-primary flex items-center justify-center shrink-0">
              <span class="material-symbols-outlined text-[24px]">rocket_launch</span>
            </div>
            <div class="flex-1 min-w-0">
              <h2 class="font-headline-md text-headline-md text-on-surface mb-space-sm">
                Bienvenido a Cuentas Claras
              </h2>
              <p class="font-body-md text-body-md text-on-surface-variant mb-space-md">
                Para empezar, sigue estos tres pasos:
              </p>
              <ol class="flex flex-col gap-2 font-body-md text-body-md">
                <li class="flex items-start gap-2">
                  <span
                    class="shrink-0 inline-flex items-center justify-center w-6 h-6 rounded-full bg-primary text-on-primary font-label-sm text-label-sm">1</span>
                  <span class="min-w-0">Registrar tu ingreso en
                    <a href="{{ route('ajustes.perfil') }}" class="text-primary underline">Ajustes &gt; Perfil</a>.
                  </span>
                </li>
                <li class="flex items-start gap-2">
                  <span
                    class="shrink-0 inline-flex items-center justify-center w-6 h-6 rounded-full bg-primary text-on-primary font-label-sm text-label-sm">2</span>
                  <span class="min-w-0">Crear tu primer
                    <a href="{{ route('gastos.create') }}" class="text-primary underline">gasto</a>.
                  </span>
                </li>
                <li class="flex items-start gap-2">
                  <span
                    class="shrink-0 inline-flex items-center justify-center w-6 h-6 rounded-full bg-primary text-on-primary font-label-sm text-label-sm">3</span>
                  <span class="min-w-0">Registrar tu primer
                    <a href="{{ route('gastos-fijos.index') }}" class="text-primary underline">gasto fijo</a>.
                  </span>
                </li>
              </ol>
            </div>
          </div>
        </section>
      @endif

      {{-- C) Métricas KPI --}}
      <div data-tour="metricas" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-space-md mb-space-lg">
        @foreach ($metricas as $item)
          @php
            $esIngreso = $item['clave'] === 'ingreso';
            $esGastos = $item['clave'] === 'gastos';
            $esDisponible = $item['clave'] === 'disponible';
            $esFijos = $item['clave'] === 'fijos_pendientes';

            $icono = match ($item['clave']) {
              'ingreso' => 'payments',
              'gastos' => 'receipt_long',
              'disponible' => 'account_balance_wallet',
              'fijos_pendientes' => 'schedule',
              default => 'analytics',
            };

            $colorIcono = match ($item['clave']) {
              'ingreso' => 'text-primary',
              'gastos' => 'text-secondary',
              'disponible' => 'text-primary',
              'fijos_pendientes' => 'text-error',
              default => 'text-secondary',
            };

            $porcentajeGasto = null;
            $porcentajeDisponible = null;
            if ($esGastos && $metricas[0]['valor'] > 0) {
              $porcentajeGasto = round(($item['valor'] / $metricas[0]['valor']) * 100, 1);
            }
            if ($esDisponible && $metricas[0]['valor'] > 0) {
              $porcentajeDisponible = round(($item['valor'] / $metricas[0]['valor']) * 100, 1);
            }
          @endphp

          <div
            class="bg-surface-container-lowest rounded-xl p-space-md shadow-sm flex flex-col justify-between min-w-0 hover:shadow-md transition-shadow">
            <div class="flex items-center justify-between gap-2 mb-space-xs">
              <span class="font-label-md text-label-md text-secondary">{{ $item['titulo'] }}</span>
              <div class="flex items-center gap-1">
                @if ($esIngreso)
                  <button type="button" class="dash-kpi-edit"
                    onclick="document.getElementById('modal-ingreso-base').showModal()" title="Editar ingreso mensual"
                    aria-label="Editar ingreso mensual">
                    <span class="material-symbols-outlined text-[16px]">edit</span>
                  </button>
                @endif
                <span class="p-1 rounded-lg bg-surface-container shrink-0 {{ $colorIcono }}">
                  <span class="material-symbols-outlined text-[18px]">{{ $icono }}</span>
                </span>
              </div>
            </div>

            <div class="flex flex-col gap-1 min-w-0">
              <div
                class="flex flex-wrap items-baseline gap-x-1 font-numeric-lg text-numeric-lg tracking-tight {{ $esFijos ? 'text-error' : 'text-on-surface' }}">
                @if ($item['es_dinero'])
                  <span>${{ number_format((int) $item['valor'], 0, ',', '.') }}</span>
                  <span class="font-label-sm text-label-sm text-secondary font-normal">COP</span>
                @else
                  {{ (int) $item['valor'] }}
                @endif
              </div>

              {{-- Desglose ingreso (base + adicionales) --}}
              @if ($esIngreso && $ingresoAdicional > 0)
                <div class="dash-kpi-desglose">
                  <span>Base: ${{ number_format($ingresoBase, 0, ',', '.') }}</span>
                  <span class="dash-kpi-desglose__sep">·</span>
                  <span>Adicionales: <strong>+${{ number_format($ingresoAdicional, 0, ',', '.') }}</strong></span>
                </div>
              @elseif ($esIngreso)
                <div class="flex items-center gap-1.5 font-label-sm text-label-sm text-primary mt-1">
                  <span class="material-symbols-outlined text-[16px]">verified</span>
                  <span>Base mensual</span>
                </div>
              @elseif ($esGastos && $porcentajeGasto !== null)
                <div class="flex items-center gap-1.5 font-label-sm text-label-sm text-secondary mt-1">
                  <div class="w-16 shrink-0 bg-surface-container-high rounded-full h-1.5 overflow-hidden">
                    <div class="bg-secondary h-full rounded-full" style="width: {{ min(100, $porcentajeGasto) }}%"></div>
                  </div>
                  <span>{{ $porcentajeGasto }}% del total mensual</span>
                </div>
              @elseif ($esDisponible && $porcentajeDisponible !== null)
                <div class="flex items-center gap-1 font-label-sm text-label-sm text-primary mt-1 font-semibold">
                  <span class="material-symbols-outlined text-[16px]">trending_up</span>
                  <span>{{ $porcentajeDisponible }}% en caja</span>
                </div>
              @elseif ($esFijos && $item['valor'] > 0)
                <div class="flex items-center gap-1 font-label-sm text-label-sm text-error mt-1">
                  <span class="material-symbols-outlined text-[16px]">notifications_active</span>
                  <span>Por vencer este mes</span>
                </div>
              @endif
            </div>
          </div>
        @endforeach
      </div>

      {{-- D) GRÁFICA: Ingresos vs Gastos (12 meses, full width) --}}
      <section class="card p-space-md sm:p-space-lg mb-space-lg" data-tour="ingresos-gastos">
        <div class="flex items-center justify-between gap-space-sm mb-space-md flex-wrap">
          <div class="min-w-0">
            <h2 class="font-headline-md text-headline-md text-on-surface">Ingresos vs Gastos</h2>
            <p class="font-body-sm text-body-sm text-secondary">Compara tus ingresos y gastos de los últimos 12 meses.</p>
          </div>
          <div class="flex items-center gap-3 font-label-sm text-label-sm text-secondary">
            <span class="flex items-center gap-1.5">
              <span class="dash-grafica-leyenda__punto" style="background: var(--primary);"></span>
              Ingresos
            </span>
            <span class="flex items-center gap-1.5">
              <span class="dash-grafica-leyenda__punto" style="background: var(--error);"></span>
              Gastos
            </span>
          </div>
        </div>
        <div class="dash-grafica-container">
          <canvas data-chart-ingresos-gastos data-chart-data="{{ json_encode($historicoMensual) }}" role="img"
            aria-label="Gráfica de barras comparando ingresos y gastos de los últimos 12 meses">
          </canvas>
        </div>
      </section>

      {{-- E) Contenido principal: dos columnas --}}
      <div class="grid grid-cols-1 lg:grid-cols-12 gap-space-lg items-start">

        {{-- Columna izquierda (8/12) --}}
        <div class="lg:col-span-8 flex flex-col gap-space-lg min-w-0">

          {{-- E.0 Ingresos adicionales --}}
          <div
            class="bg-surface-container-lowest rounded-xl p-space-md sm:p-space-lg shadow-sm flex flex-col gap-space-md"
            data-tour="ingresos-adicionales">
            <div class="flex items-center justify-between gap-2 flex-wrap">
              <div class="flex items-center gap-2 min-w-0">
                <span class="material-symbols-outlined text-primary text-[22px] shrink-0">savings</span>
                <div class="min-w-0">
                  <h2 class="font-headline-sm text-headline-sm text-on-surface">Ingresos adicionales</h2>
                  <p class="font-body-sm text-body-sm text-secondary">
                    Este mes: <strong class="text-primary">${{ number_format($ingresoAdicional, 0, ',', '.') }}</strong>
                  </p>
                </div>
              </div>
              <div class="flex items-center gap-2 shrink-0">
                {{-- Botón "Ver todos" (visible siempre que haya ingresos) --}}
                @if ($totalIngresosCount > 0)
                  <a href="{{ route('ingresos.index') }}"
                    class="inline-flex items-center gap-1 text-primary hover:opacity-80 font-label-md text-label-md transition-colors">
                    <span>Ver todos ({{ $totalIngresosCount }})</span>
                    <span class="material-symbols-outlined text-[18px]">arrow_forward</span>
                  </a>
                @endif
              </div>
            </div>

            @if ($ingresosAdicionalesDelMes->isEmpty())
              <p class="font-body-md text-body-md text-on-surface-variant py-space-md">
                Aún no registras ingresos adicionales este mes. Con el botón "Nuevo Ingreso" puedes sumar freelance,
                bonos, ventas, etc.
              </p>
            @else
              <div class="flex flex-col gap-2">
                @foreach ($ingresosAdicionalesDelMes as $ing)
                  <div class="dash-ing-adicional">
                    <div class="min-w-0 flex-1">
                      <p class="font-body-md text-body-md text-on-surface truncate">
                        {{ $ing->descripcion ?: ($ing->fuente ? (\App\Models\Ingreso::FUENTES[$ing->fuente] ?? 'Ingreso') : 'Ingreso') }}
                      </p>
                      <p class="font-label-sm text-label-sm text-secondary">
                        {{ $ing->fecha->format('d/m/Y') }}
                        @if ($ing->fuente)
                          · {{ \App\Models\Ingreso::FUENTES[$ing->fuente] ?? $ing->fuente }}
                        @endif
                      </p>
                    </div>
                    <div class="flex items-center gap-2 shrink-0">
                      <span class="font-numeric-md text-numeric-md text-primary font-semibold tracking-tight">
                        +${{ number_format($ing->monto, 0, ',', '.') }}
                      </span>
                      <form method="POST" action="{{ route('ingresos.destroy', $ing) }}"
                        onsubmit="return confirm('¿Eliminar este ingreso adicional?')">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="dash-ing-adicional__btn-eliminar" title="Eliminar"
                          aria-label="Eliminar ingreso adicional">
                          <span class="material-symbols-outlined text-[18px]">delete</span>
                        </button>
                      </form>
                    </div>
                  </div>
                @endforeach
              </div>

              @if ($totalIngresosCount > 3)
                <div class="text-center pt-2">
                  <a href="{{ route('ingresos.index') }}"
                    class="font-label-sm text-label-sm text-secondary hover:text-primary transition-colors">
                    Ver los {{ $totalIngresosCount }} ingresos del mes &rarr;
                  </a>
                </div>
              @endif
            @endif
          </div>

          {{-- E.1 Próximos vencimientos --}}
          <div data-tour="proximos" class="bg-surface-container-lowest rounded-xl p-space-md sm:p-space-lg shadow-sm">
            <div class="flex items-start gap-space-md">
              {{-- El recuadro del ícono se oculta en móvil para dar más ancho al contenido --}}
              <div
                class="hidden sm:flex p-2.5 rounded-xl bg-error-container text-on-error-container items-center justify-center shrink-0">
                <span class="material-symbols-outlined text-[24px]">crisis_alert</span>
              </div>
              <div class="flex-1 min-w-0">
                <div class="flex items-center justify-between flex-wrap gap-2 mb-1">
                  <span class="font-headline-sm text-headline-sm text-on-surface">
                    Vencimientos Próximos
                  </span>
                  <span
                    class="px-2.5 py-0.5 rounded-full bg-error-container text-on-error-container font-label-sm text-label-sm font-semibold flex items-center gap-1">
                    <span class="w-1.5 h-1.5 rounded-full bg-error animate-ping"></span>
                    {{ $proximos->count() }} en &lt; 3 días
                  </span>
                </div>
                <p class="font-body-sm text-body-sm text-on-surface-variant mb-space-md">
                  Confirma los pagos próximos para evitar recargos e intereses de mora.
                </p>

                <div class="flex flex-col gap-space-sm">
                  @forelse ($proximos as $pago)
                    <div
                      class="flex flex-col sm:flex-row sm:items-center justify-between p-space-md rounded-lg bg-surface-container-low gap-space-sm">
                      <div class="flex items-center gap-space-md min-w-0">
                        <div
                          class="w-10 h-10 rounded-lg bg-surface-container flex items-center justify-center text-on-surface-variant shrink-0">
                          <span class="material-symbols-outlined text-[20px]">event</span>
                        </div>
                        <div class="min-w-0">
                          <div class="font-headline-sm text-headline-sm text-on-surface truncate">
                            {{ $pago->gastoFijo?->nombre ?? 'Gasto fijo' }}
                          </div>
                          <div class="flex flex-wrap items-center gap-2 mt-0.5">
                            <span
                              class="px-2 py-0.5 rounded-md bg-error-container text-on-error-container font-label-sm text-label-sm font-semibold">
                              Vence el {{ $pago->fecha_vencimiento->format('d/m/Y') }}
                            </span>
                          </div>
                        </div>
                      </div>
                      <div class="flex items-center justify-between sm:justify-end gap-space-md">
                        <span class="font-numeric-md text-numeric-md text-on-surface font-semibold tracking-tight">
                          ${{ number_format((int) $pago->monto, 0, ',', '.') }}
                        </span>
                        <form method="POST" action="{{ route('gastos-fijos.pagar', $pago->gastoFijo) }}">
                          @csrf
                          <button type="submit"
                            class="px-space-md py-1.5 rounded-lg bg-primary text-on-primary font-label-md text-label-md hover:opacity-95 transition-all active:scale-[0.98] shadow-sm flex items-center gap-1 shrink-0">
                            <span class="material-symbols-outlined text-[16px]">check_circle</span>
                            <span>Pagar</span>
                          </button>
                        </form>
                      </div>
                    </div>
                  @empty
                    <p class="font-body-md text-body-md text-on-surface-variant py-space-md">
                      No tienes vencimientos próximos
                    </p>
                  @endforelse
                </div>
              </div>
            </div>
          </div>

          {{-- E.2 Gastos recientes --}}
          <div data-tour="ultimos"
            class="bg-surface-container-lowest rounded-xl p-space-md sm:p-space-lg shadow-sm flex flex-col gap-space-md">
            <div class="flex items-center justify-between gap-2 flex-wrap">
              <div class="flex items-center gap-2 min-w-0">
                <span class="material-symbols-outlined text-primary text-[22px] shrink-0">receipt_long</span>
                <div class="min-w-0">
                  <h2 class="font-headline-sm text-headline-sm text-on-surface">Gastos Recientes</h2>
                  <p class="font-body-sm text-body-sm text-secondary">Registro en tiempo real de tus salidas</p>
                </div>
              </div>
              <div class="flex items-center gap-2 shrink-0">
                {{-- Botón "Ver todos" (visible siempre que haya gastos) --}}
                @if ($totalGastosCount > 0)
                  <a href="{{ route('gastos.index') }}"
                    class="inline-flex items-center gap-1 text-primary hover:opacity-80 font-label-md text-label-md transition-colors">
                    <span>Ver todos ({{ $totalGastosCount }})</span>
                    <span class="material-symbols-outlined text-[18px]">arrow_forward</span>
                  </a>
                @endif
              </div>
            </div>

            <div class="flex flex-col gap-2">
              @forelse ($ultimosGastos as $gasto)
                <div
                  class="flex items-center justify-between gap-space-sm p-3 rounded-lg hover:bg-surface-container-low transition-colors group">
                  <div class="flex items-center gap-space-md min-w-0">
                    <div
                      class="w-10 h-10 rounded-lg bg-surface-container flex items-center justify-center text-primary shrink-0">
                      <span class="material-symbols-outlined text-[20px]">receipt_long</span>
                    </div>
                    <div class="min-w-0">
                      <div class="font-headline-sm text-headline-sm text-on-surface truncate">
                        {{ $gasto->descripcion ?: ($gasto->categoria?->nombre ?? 'Gasto') }}
                      </div>
                      <div class="flex flex-wrap items-center gap-x-2 gap-y-1 text-secondary font-body-sm text-body-sm">
                        <span>{{ $gasto->fecha->format('d/m/Y') }}</span>
                        @if ($gasto->categoria)
                          <span>•</span>
                          <span
                            class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded bg-surface-container-high text-on-surface font-label-sm text-label-sm">
                            {{ $gasto->categoria->nombre }}
                          </span>
                        @endif
                      </div>
                      <div class="sm:hidden mt-1 font-numeric-md text-numeric-md text-error font-semibold tracking-tight">
                        -${{ number_format((int) $gasto->monto, 0, ',', '.') }}
                      </div>
                    </div>
                  </div>
                  <div class="hidden sm:flex items-center gap-space-md shrink-0">
                    <span class="font-numeric-md text-numeric-md text-error font-semibold tracking-tight">
                      -${{ number_format((int) $gasto->monto, 0, ',', '.') }}
                    </span>
                  </div>
                </div>
              @empty
                <p class="font-body-md text-body-md text-on-surface-variant py-space-md">
                  No hay gastos registrados en este periodo
                </p>
              @endforelse
            </div>
          </div>

        </div> <!-- FIN COLUMNA IZQUIERDA -->

        {{-- Columna derecha (4/12) --}}
        <div class="lg:col-span-4 flex flex-col gap-space-lg min-w-0">

          {{-- Regla 50/30/20 --}}
          <div data-tour="distribucion"
            class="bg-surface-container-lowest rounded-xl p-space-md sm:p-space-lg shadow-sm flex flex-col gap-space-md">
            <div class="flex items-center justify-between gap-2">
              <div class="flex items-center gap-2 min-w-0">
                <span class="material-symbols-outlined text-primary text-[22px] shrink-0">pie_chart</span>
                <h2 class="font-headline-sm text-headline-sm text-on-surface">Regla 50 / 30 / 20</h2>
              </div>
              <span
                class="font-label-sm text-label-sm px-2 py-0.5 rounded bg-surface-container text-secondary font-medium shrink-0">
                {{ now()->locale('es')->translatedFormat('F') }}
              </span>
            </div>

            @php
              $nec = $distribucion['necesidades'] ?? null;
              $dis = $distribucion['discrecionales'] ?? null;
              $aho = $distribucion['ahorro'] ?? null;

              $pNec = $nec['porcentaje_real'] ?? 0;
              $pDis = $dis['porcentaje_real'] ?? 0;
              $pAho = $aho['porcentaje_real'] ?? 0;

              $suma = max(1, (float) $pNec + (float) $pDis + (float) $pAho);
              $wNec = $pNec / $suma * 100;
              $wDis = $pDis / $suma * 100;
              $wAho = $pAho / $suma * 100;
            @endphp

            <div class="flex flex-col gap-1.5">
              <div class="w-full h-3 bg-surface-container rounded-full flex overflow-hidden">
                <div class="bg-primary h-full" style="width: {{ $wNec }}%" title="Necesidades"></div>
                <div class="bg-tertiary-container h-full" style="width: {{ $wDis }}%" title="Discrecionales"></div>
                <div class="bg-secondary-fixed-dim h-full" style="width: {{ $wAho }}%" title="Ahorro"></div>
              </div>
              <div class="flex justify-between gap-1 text-[11px] text-secondary font-medium px-0.5">
                <span>{{ round($pNec) }}% Nec.</span>
                <span>{{ round($pDis) }}% Disc.</span>
                <span>{{ round($pAho) }}% Ahorro</span>
              </div>
            </div>

            <div class="flex flex-col gap-2.5">
              @foreach (['necesidades' => 'primary', 'discrecionales' => 'tertiary-container', 'ahorro' => 'secondary-fixed-dim'] as $clave => $color)
                @php
                  $bloque = $distribucion[$clave] ?? null;
                  $recomendado = $bloque['porcentaje_recomendado'] ?? 0;
                  $real = $bloque['porcentaje_real'] ?? null;
                  $excede = ($bloque['estado'] ?? null) === 'excede';
                @endphp
                <div class="flex items-center justify-between gap-2 p-2 rounded-lg bg-surface-container-low">
                  <div class="flex items-center gap-2 min-w-0">
                    <span class="w-2.5 h-2.5 rounded-full shrink-0 bg-{{ $color }}"></span>
                    <div class="min-w-0">
                      <div class="font-label-md text-label-md text-on-surface">
                        {{ $bloque['nombre'] ?? $clave }} ({{ $recomendado }}%)
                      </div>
                      <div class="font-body-sm text-body-sm text-secondary">
                        ${{ number_format((int) ($bloque['monto_real'] ?? 0), 0, ',', '.') }} COP
                      </div>
                    </div>
                  </div>
                  @if ($real === null)
                    <span
                      class="shrink-0 px-2 py-0.5 rounded bg-surface-container text-secondary font-label-sm text-label-sm font-semibold">—</span>
                  @elseif ($excede)
                    <span
                      class="shrink-0 px-2 py-0.5 rounded bg-error-container text-on-error-container font-label-sm text-label-sm font-semibold">
                      Excede +{{ number_format(abs($bloque['diferencia_porcentual']), 0) }}%
                    </span>
                  @else
                    <span class="shrink-0 px-2 py-0.5 rounded chip-ok font-label-sm text-label-sm font-semibold">Óptimo</span>
                  @endif
                </div>
              @endforeach
            </div>
          </div>

          {{-- Metas (familiar) --}}
          @if (auth()->user()->rol === 'familiar')
            <div
              class="bg-surface-container-lowest rounded-xl p-space-md sm:p-space-lg shadow-sm flex flex-col gap-space-md">
              <div class="flex items-center justify-between gap-2">
                <div class="flex items-center gap-2">
                  <span class="material-symbols-outlined text-primary text-[22px]">diversity_1</span>
                  <h2 class="font-headline-sm text-headline-sm text-on-surface">Mis metas</h2>
                </div>
                <a href="{{ route('metas.index') }}"
                  class="font-label-sm text-label-sm text-secondary hover:text-primary shrink-0">Ver todas</a>
              </div>

              @forelse ($metas as $meta)
                <div class="p-space-md rounded-xl bg-surface-container-low flex flex-col gap-space-sm">
                  <div class="flex items-center justify-between gap-2">
                    <div class="min-w-0">
                      <h3 class="font-headline-sm text-headline-sm text-on-surface truncate">{{ $meta->nombre }}</h3>
                      <p class="font-body-sm text-body-sm text-secondary">
                        {{ $meta->esCompartida() ? 'Compartida' : 'Individual' }}
                      </p>
                    </div>
                    <span class="font-numeric-md text-numeric-md text-primary font-bold shrink-0">
                      {{ $meta->porcentaje() }}%
                    </span>
                  </div>
                  <div class="w-full bg-surface-container-high rounded-full h-2 overflow-hidden my-1">
                    <div class="bg-primary h-full rounded-full" style="width: {{ $meta->porcentaje() }}%"></div>
                  </div>
                  <div
                    class="flex flex-wrap justify-between items-center gap-x-space-sm gap-y-1 font-label-sm text-label-sm text-secondary">
                    <span>Ahorrado: ${{ number_format($meta->totalConjunto(), 0, ',', '.') }}</span>
                    <span class="font-medium text-on-surface">
                      Objetivo: ${{ number_format((int) $meta->monto_objetivo, 0, ',', '.') }}
                    </span>
                  </div>
                </div>
              @empty
                <p class="font-body-md text-body-md text-on-surface-variant">
                  Aún no tienes metas activas
                </p>
              @endforelse

              <a href="{{ route('metas.index') }}"
                class="w-full py-2.5 rounded-lg bg-surface-container text-on-surface font-label-md text-label-md hover:bg-surface-container-high transition-colors flex items-center justify-center gap-2">
                <span class="material-symbols-outlined text-[18px] text-primary">add</span>
                <span>Ir a metas</span>
              </a>
            </div>
          @endif

          {{-- Notificaciones --}}
          <div data-tour="notificaciones"
            class="bg-surface-container-lowest rounded-xl p-space-md sm:p-space-lg shadow-sm flex flex-col gap-space-md">
            <div class="flex items-center justify-between gap-2">
              <div class="flex items-center gap-2">
                <span class="material-symbols-outlined text-primary text-[22px]">notifications</span>
                <h2 class="font-headline-sm text-headline-sm text-on-surface">Notificaciones</h2>
              </div>
              @if ($notificaciones->isNotEmpty())
                <a href="{{ route('notificaciones.index') }}"
                  class="inline-flex items-center gap-1 shrink-0 font-label-sm text-label-sm text-secondary hover:text-primary transition-colors">
                  <span>Ver todas</span>
                  <span class="material-symbols-outlined text-[16px]">arrow_forward</span>
                </a>
              @endif
            </div>

            <div class="flex flex-col">
              @forelse ($notificaciones as $notif)
                <a href="{{ route('notificaciones.index') }}"
                  class="notificacion-item notificacion-item--compacta notificacion-item--{{ $notif->tipo }}"
                  aria-label="Abrir notificaciones">
                  @include('app.notificaciones._icono', ['tipo' => $notif->tipo])
                  <div class="notificacion-cuerpo">
                    <p class="font-body-sm text-body-sm text-on-surface">{{ $notif->mensaje }}</p>
                    <p class="font-label-sm text-label-sm text-on-surface-variant mt-1">
                      {{ $notif->created_at->locale('es')->diffForHumans() }}
                    </p>
                  </div>
                  <span class="notificacion-punto" aria-label="No leída" title="No leída">●</span>
                </a>
              @empty
                <p class="font-body-sm text-body-sm text-on-surface-variant py-2">
                  No tienes notificaciones pendientes
                </p>
              @endforelse
            </div>
          </div>

          {{-- Simulador --}}
          <div
            class="bg-surface-container-lowest rounded-xl p-space-md sm:p-space-lg shadow-sm flex flex-col gap-space-sm">
            <div class="flex items-center gap-2.5">
              <div class="w-9 h-9 rounded-lg bg-surface-container flex items-center justify-center text-primary shrink-0">
                <span class="material-symbols-outlined text-[20px]">calculate</span>
              </div>
              <div class="min-w-0">
                <h3 class="font-headline-sm text-headline-sm text-on-surface">Simulador de Créditos</h3>
                <p class="font-body-sm text-body-sm text-secondary">Evalúa cuotas y sobreendeudamiento</p>
              </div>
            </div>
            <a href="{{ route('creditos.simulador') }}"
              class="mt-space-xs inline-flex items-center justify-between gap-2 p-2.5 rounded-lg bg-surface-container text-on-surface hover:bg-surface-container-high transition-colors font-label-md text-label-md">
              <span>Calcular nueva cuota segura</span>
              <span class="material-symbols-outlined text-[18px] shrink-0">chevron_right</span>
            </a>
          </div>

        </div> <!-- FIN COLUMNA DERECHA -->

      </div> <!-- FIN GRID PRINCIPAL -->
    </div> <!-- FIN FLEX COL -->
  </main>

  {{-- MODALES --}}

  {{-- Editar ingreso base --}}
  <dialog id="modal-ingreso-base" class="cc-modal">
    <form method="POST" action="{{ route('panel.ingreso-base.update') }}" class="cc-modal__form">
      @csrf
      @method('PUT')
      <h3 class="cc-modal__titulo">Editar ingreso mensual</h3>
      <p class="cc-modal__texto">
        Este es el ingreso recurrente que recibes cada mes. Los ingresos extra (freelance, bonos, etc.) se registran
        aparte en la tarjeta "Ingresos adicionales".
      </p>
      <label class="cc-modal__label" for="ingreso_mensual_input">Ingreso mensual (COP)</label>
      <input type="text" inputmode="numeric" id="ingreso_mensual_input" name="ingreso_mensual"
        value="{{ old('ingreso_mensual', $ingresoBase > 0 ? number_format($ingresoBase, 0, ',', '.') : '') }}"
        placeholder="Ej: 3.500.000" class="input w-full" data-ingreso-input>
      @error('ingreso_mensual')
        <p class="cc-modal__error">{{ $message }}</p>
      @enderror
      <div class="cc-modal__acciones">
        <button type="button" class="btn btn-secondary"
          onclick="document.getElementById('modal-ingreso-base').close()">Cancelar</button>
        <button type="submit" class="btn btn-primary">Guardar</button>
      </div>
    </form>
  </dialog>

  {{-- Nuevo ingreso adicional --}}
  <dialog id="modal-ingreso-adicional" class="cc-modal">
    <form method="POST" action="{{ route('ingresos.store') }}" class="cc-modal__form">
      @csrf
      <h3 class="cc-modal__titulo">Nuevo ingreso adicional</h3>
      <p class="cc-modal__texto">
        Registra un ingreso extra del mes (freelance, bono, venta, regalo). Se sumará a tu ingreso para el informe
        50/30/20.
      </p>

      <label class="cc-modal__label" for="ing_monto">Monto (COP)</label>
      <input type="number" id="ing_monto" name="monto" min="1" step="1" required class="input w-full" placeholder="0">

      <label class="cc-modal__label" for="ing_fecha">Fecha</label>
      <input type="date" id="ing_fecha" name="fecha" value="{{ now()->toDateString() }}" max="{{ now()->toDateString() }}"
        required class="input w-full">

      <label class="cc-modal__label" for="ing_fuente">Fuente</label>
      <select id="ing_fuente" name="fuente" class="input w-full">
        <option value="">— Sin especificar —</option>
        @foreach (\App\Models\Ingreso::FUENTES as $key => $label)
          <option value="{{ $key }}">{{ $label }}</option>
        @endforeach
      </select>

      <label class="cc-modal__label" for="ing_descripcion">Descripción (opcional)</label>
      <input type="text" id="ing_descripcion" name="descripcion" maxlength="150" class="input w-full"
        placeholder="Ej: Proyecto web cliente A">

      <div class="cc-modal__acciones">
        <button type="button" class="btn btn-secondary"
          onclick="document.getElementById('modal-ingreso-adicional').close()">Cancelar</button>
        <button type="submit" class="btn btn-primary">Guardar</button>
      </div>
    </form>
  </dialog>

  <x-onboarding-tour name="dashboard" />
@endsection

@push('scripts')
  <script>
    (function () {
      /* Welcome card (sin cambios) */
      var card = document.getElementById('welcome-card');
      if (card) {
        var yaVioTour = false;
        try { yaVioTour = localStorage.getItem('cc-tour:dashboard') === '1'; } catch (e) { }
        if (yaVioTour) {
          card.style.display = '';
        } else {
          document.addEventListener('cc-tour:finished', function onTourDone(e) {
            if (e.detail && e.detail.name !== 'dashboard') return;
            card.style.display = '';
            card.classList.add('welcome-card--reveal');
            document.removeEventListener('cc-tour:finished', onTourDone);
          });
        }
      }

      /* Formato de ingreso en el modal de editar base */
      document.querySelectorAll('[data-ingreso-input]').forEach(function (input) {
        input.addEventListener('input', function () {
          var valor = this.value.replace(/\D/g, '');
          this.value = valor.replace(/\B(?=(\d{3})+(?!\d))/g, '.');
        });
      });

      /* Abrir modal si venimos desde el topbar */
      if (sessionStorage.getItem('abrir_modal_ingreso') === '1') {
        // Un pequeño delay para asegurar que el navegador terminó de renderizar
        setTimeout(function () {
          var modalIngreso = document.getElementById('modal-ingreso-adicional');
          if (modalIngreso) {
            modalIngreso.showModal();
            // Limpiamos la bandera para que no se vuelva a abrir si recarga
            sessionStorage.removeItem('abrir_modal_ingreso');
          }
        }, 150);
      }
    })();
  </script>
@endpush