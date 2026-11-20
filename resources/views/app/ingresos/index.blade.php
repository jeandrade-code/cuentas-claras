@extends('layouts.app')

@section('titulo', 'Historial de Ingresos · Cuentas Claras')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/barra-filtros.css') }}">
@endpush

@section('content')
    <main class="relative pt-16 w-full px-margin min-h-screen bg-surface">
        <div class="w-full max-w-7xl mx-auto py-space-lg flex flex-col gap-space-lg">

            {{-- Cabecera --}}
            <header class="flex flex-col md:flex-row md:items-center md:justify-between gap-space-md">
                <div>
                    <h1 class="font-headline-xl text-headline-xl text-on-surface">Ingresos Adicionales</h1>
                    <p class="font-body-md text-body-md text-on-surface-variant mt-1">
                        Historial completo de todos tus ingresos extra.
                    </p>
                </div>
            </header>

            @if (session('exito'))
                <div class="card p-space-md" role="status"
                    style="background: var(--ok-bg); color: var(--ok);">
                    {{ session('exito') }}
                </div>
            @endif

            {{-- FILTROS --}}
            <section class="card p-space-lg" aria-label="Filtros de ingresos">
                <div class="flex items-center gap-2 mb-space-md">
                    <span class="material-symbols-outlined text-primary text-[22px]">filter_list</span>
                    <h2 class="font-headline-md text-headline-md text-on-surface">Filtrar ingresos</h2>
                </div>

                <x-barra-filtros
                    :action="route('ingresos.index')"
                    :categorias="collect()"
                    :filtros="$filtros"
                    :mostrar-fechas="true"
                    :mostrar-categoria="false"
                    :mostrar-busqueda="true"
                />
            </section>

            {{-- Tarjetas de resumen --}}
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-space-md">
                <div class="bg-surface-container-lowest p-5 rounded-xl border border-gray-100 shadow-sm">
                    <p class="text-xs font-semibold text-secondary uppercase tracking-wider">
                        TOTAL FILTRADO
                    </p>
                    <h3 class="text-2xl font-extrabold mt-1" style="color: var(--primary);">
                        +$ {{ number_format($totalFiltrado, 0, ',', '.') }}
                    </h3>
                </div>
                <div class="bg-surface-container-lowest p-5 rounded-xl border border-gray-100 shadow-sm">
                    <p class="text-xs font-semibold text-secondary uppercase tracking-wider">
                        Nº DE REGISTROS
                    </p>
                    <h3 class="text-2xl font-extrabold text-on-surface mt-1">{{ $ingresos->total() }}</h3>
                </div>
            </div>

            {{-- Tabla --}}
            <div class="card overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="text-xs text-secondary uppercase tracking-wider" style="background: var(--surface-container-low);">
                                <th class="p-4">FECHA</th>
                                <th class="p-4">DESCRIPCIÓN</th>
                                <th class="p-4">FUENTE</th>
                                <th class="p-4 text-right">MONTO</th>
                                <th class="p-4 text-center min-w-[100px]">ACCIONES</th>
                            </tr>
                        </thead>
                        <tbody class="text-sm text-on-surface">
                            @forelse ($ingresos as $ingreso)
                                <tr class="hover:bg-surface-container-low/50 transition-colors" style="border-top: 1px solid var(--line);">
                                    <td class="p-4 text-secondary">
                                        {{ $ingreso->fecha->format('d/m/Y') }}
                                    </td>
                                    <td class="p-4 font-medium text-on-surface">
                                        {{ $ingreso->descripcion ?: 'Sin descripción' }}
                                    </td>
                                    <td class="p-4">
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-surface-container-high text-on-surface">
                                            {{ \App\Models\Ingreso::FUENTES[$ingreso->fuente] ?? '—' }}
                                        </span>
                                    </td>
                                    <td class="p-4 text-right font-bold" style="color: var(--primary);">
                                        +$ {{ number_format($ingreso->monto, 0, ',', '.') }}
                                    </td>
                                    <td class="p-4 text-center">
                                        <form method="POST" action="{{ route('ingresos.destroy', $ingreso) }}"
                                            onsubmit="return confirm('¿Eliminar este ingreso adicional?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="text-error hover:opacity-80 text-xs font-semibold">
                                                Eliminar
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="p-8 text-center text-on-surface-variant">
                                        @if (collect($filtros)->filter()->isNotEmpty())
                                            No hay ingresos con esos filtros.
                                            <a href="{{ route('ingresos.index') }}" class="text-primary underline ml-1">Limpiar filtros</a>.
                                        @else
                                            Aún no has registrado ingresos adicionales.
                                        @endif
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                <div class="p-4" style="border-top: 1px solid var(--line);">
                    {{ $ingresos->links() }}
                </div>
            </div>
        </div>
    </main>
@endsection