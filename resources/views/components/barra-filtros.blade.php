@props([
    'action',
    'filtros' => [],
    'categorias' => collect(),
    'mostrarFechas' => true,
    'mostrarBusqueda' => true,
    'mostrarCategoria' => true,
    'mostrarEstado' => false,
    'mostrarMes' => false,
    'estados' => [],
])

@php
    $filtros = array_merge([
        'desde' => '',
        'hasta' => '',
        'categoria_id' => '',
        'q' => '',
        'estado' => '',
        'mes' => '',
    ], $filtros);

    $hayFiltros = collect($filtros)->filter(fn ($v) => filled($v))->isNotEmpty();
@endphp

<form method="GET" action="{{ $action }}" class="filtros" role="search">
    <div class="filtros__grid">

        @if ($mostrarMes)
            <div class="filtros__campo">
                <label for="f-mes">Mes</label>
                <input type="month" id="f-mes" name="mes" value="{{ $filtros['mes'] }}" class="input">
            </div>
        @endif

        @if ($mostrarFechas)
            <div class="filtros__campo">
                <label for="f-desde">Desde</label>
                <input type="date" id="f-desde" name="desde" value="{{ $filtros['desde'] }}" class="input">
            </div>
            <div class="filtros__campo">
                <label for="f-hasta">Hasta</label>
                <input type="date" id="f-hasta" name="hasta" value="{{ $filtros['hasta'] }}" class="input">
            </div>
        @endif

        @if ($mostrarCategoria)
            <div class="filtros__campo">
                <label for="f-categoria">Categoría</label>
                <select id="f-categoria" name="categoria_id" class="input">
                    <option value="">Todas</option>
                    @foreach ($categorias as $cat)
                        <option value="{{ $cat->id }}" @selected((string) $filtros['categoria_id'] === (string) $cat->id)>
                            {{ $cat->nombre }}
                        </option>
                    @endforeach
                </select>
            </div>
        @endif

        @if ($mostrarEstado && !empty($estados))
            <div class="filtros__campo">
                <label for="f-estado">Estado</label>
                <select id="f-estado" name="estado" class="input">
                    <option value="">Todos</option>
                    @foreach ($estados as $clave => $etiqueta)
                        <option value="{{ $clave }}" @selected($filtros['estado'] === $clave)>{{ $etiqueta }}</option>
                    @endforeach
                </select>
            </div>
        @endif

        @if ($mostrarBusqueda)
            <div class="filtros__campo filtros__campo--busqueda">
                <label for="f-q">Buscar</label>
                <input type="search" id="f-q" name="q" value="{{ $filtros['q'] }}"
                    placeholder="Nombre o descripción…" class="input">
            </div>
        @endif

    </div>

    <div class="filtros__acciones">
        <button type="submit" class="btn btn-primary inline-flex items-center gap-2">
            <span class="material-symbols-outlined text-[18px]">filter_alt</span>
            <span>Filtrar</span>
        </button>

        @if ($hayFiltros)
            <a href="{{ $action }}" class="btn btn-secondary inline-flex items-center gap-2">
                <span class="material-symbols-outlined text-[18px]">filter_alt_off</span>
                <span>Limpiar filtros</span>
            </a>
        @endif
    </div>

    @if ($hayFiltros)
        <div class="filtros__chips">
            @if (!empty($filtros['mes']))
                <span class="filtros__chip">Mes: {{ $filtros['mes'] }}</span>
            @endif
            @if (!empty($filtros['desde']))
                <span class="filtros__chip">Desde: {{ $filtros['desde'] }}</span>
            @endif
            @if (!empty($filtros['hasta']))
                <span class="filtros__chip">Hasta: {{ $filtros['hasta'] }}</span>
            @endif
            @if (!empty($filtros['categoria_id']))
                <span class="filtros__chip">
                    Categoría: {{ $categorias->firstWhere('id', $filtros['categoria_id'])?->nombre ?? '—' }}
                </span>
            @endif
            @if (!empty($filtros['estado']))
                <span class="filtros__chip">Estado: {{ $estados[$filtros['estado']] ?? $filtros['estado'] }}</span>
            @endif
            @if (!empty($filtros['q']))
                <span class="filtros__chip">Búsqueda: "{{ $filtros['q'] }}"</span>
            @endif
        </div>
    @endif
</form>