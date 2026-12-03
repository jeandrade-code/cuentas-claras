@extends('layouts.app')

@section('titulo', 'Gastos · Cuentas Claras')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/gastos.css') }}">
    <link rel="stylesheet" href="{{ asset('css/barra-filtros.css') }}">
@endpush

@section('content')
    <main class="relative pt-16 w-full px-margin min-h-screen bg-surface">
        <div class="w-full max-w-7xl mx-auto py-space-lg flex flex-col gap-space-lg">

            {{-- Cabecera --}}
            <header class="flex flex-col md:flex-row md:items-center md:justify-between gap-space-md">
                <div>
                    <h1 class="font-headline-xl text-headline-xl text-on-surface">Gestión de Gastos</h1>
                    <p class="font-body-md text-body-md text-on-surface-variant mt-1">
                        Administra y visualiza todos tus egresos y consumos.
                    </p>
                </div>
                <div class="flex items-center gap-3 flex-wrap">
                    <a href="{{ route('gastos-fijos.index') }}" class="btn btn-secondary">Ver gastos fijos</a>
                    <a href="{{ route('gastos.create') }}" class="btn btn-primary">+ Nuevo gasto</a>
                </div>
            </header>

            @if (session('exito'))
                <div class="card p-space-md" role="status"
                    style="background: var(--ok-bg); color: var(--ok);">
                    {{ session('exito') }}
                </div>
            @endif

            @if ($errors->any())
                <div class="card p-space-md" role="alert"
                    style="background: var(--error-container); color: var(--on-error-container);">
                    <p class="font-bold">No se pudo completar la acción:</p>
                    <ul class="list-disc pl-5">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            {{-- FILTROS --}}
            <section class="card p-space-lg" aria-label="Filtros de gastos">
                <div class="flex items-center gap-2 mb-space-md">
                    <span class="material-symbols-outlined text-primary text-[22px]">filter_list</span>
                    <h2 class="font-headline-md text-headline-md text-on-surface">Filtrar gastos</h2>
                </div>

                <x-barra-filtros
                    :action="route('gastos.index')"
                    :categorias="$categorias"
                    :filtros="$filtros"
                    :mostrar-fechas="true"
                    :mostrar-categoria="true"
                    :mostrar-busqueda="true"
                />
            </section>

            {{-- Tarjetas de resumen (ahora filtradas) --}}
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-space-md" data-tour="gastos-resumen">
                <div class="bg-surface-container-lowest p-5 rounded-xl border border-gray-100 shadow-sm">
                    <p class="text-xs font-semibold text-secondary uppercase tracking-wider">
                        TOTAL FILTRADO
                    </p>
                    <h3 class="text-2xl font-extrabold mt-1" style="color: var(--error);">
                        $ {{ number_format($totalFiltrado, 0, ',', '.') }}
                    </h3>
                </div>
                <div class="bg-surface-container-lowest p-5 rounded-xl border border-gray-100 shadow-sm">
                    <p class="text-xs font-semibold text-secondary uppercase tracking-wider">
                        Nº DE REGISTROS
                    </p>
                    <h3 class="text-2xl font-extrabold text-on-surface mt-1">{{ $gastos->total() }}</h3>
                </div>
            </div>

            {{-- Tabla --}}
            <div class="card overflow-hidden" data-tour="gastos-tabla">
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="text-xs text-secondary uppercase tracking-wider" style="background: var(--surface-container-low);">
                                <th class="p-4">FECHA</th>
                                <th class="p-4">DESCRIPCIÓN</th>
                                <th class="p-4">CATEGORÍA</th>
                                <th class="p-4 text-right">MONTO</th>
                                <th class="p-4 text-center min-w-[180px]">ACCIONES</th>
                            </tr>
                        </thead>
                        <tbody class="text-sm text-on-surface">
                            @forelse ($gastos as $gasto)
                                <tr class="hover:bg-surface-container-low/50 transition-colors" style="border-top: 1px solid var(--line);">
                                    <td class="p-4 text-secondary">
                                        {{ $gasto->fecha->format('d/m/Y') }}
                                    </td>
                                    <td class="p-4 font-medium text-on-surface">
                                        {{ $gasto->descripcion ?? 'Sin descripción' }}
                                    </td>
                                    <td class="p-4">
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-surface-container-high text-on-surface">
                                            {{ $gasto->categoria->nombre ?? 'General' }}
                                        </span>
                                    </td>
                                    <td class="p-4 text-right font-bold" style="color: var(--error);">
                                        $ {{ number_format($gasto->monto, 0, ',', '.') }}
                                    </td>
                                    <td class="p-4 text-center">
                                        <div class="flex items-center justify-end gap-3">
                                            <a href="{{ route('gastos.edit', $gasto->id) }}"
                                                class="text-primary hover:opacity-80 text-xs font-semibold">
                                                Editar
                                            </a>
                                            <form method="POST" action="{{ route('gastos.destroy', $gasto->id) }}"
                                                onsubmit="return confirm('¿Eliminar este gasto? Esta acción no se puede deshacer.');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="text-error hover:opacity-80 text-xs font-semibold">
                                                    Eliminar
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="p-8 text-center text-on-surface-variant">
                                        @if (collect($filtros)->filter()->isNotEmpty())
                                            No hay gastos con esos filtros.
                                            <a href="{{ route('gastos.index') }}" class="text-primary underline ml-1">Limpiar filtros</a>.
                                        @else
                                            No hay gastos registrados en este periodo.
                                        @endif
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                <div class="p-4" style="border-top: 1px solid var(--line);">
                    {{ $gastos->links() }}
                </div>
            </div>
        </div>
    </main>

    <x-onboarding-tour name="gastos" :auto-start="true" />
@endsection