@extends('layouts.app')

@section('title', 'Mis ventas')

@section('content')
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6 animate-fade-in">
        <div>
            <h1 class="text-2xl sm:text-3xl font-bold text-white mb-1">Mis ventas</h1>
            <p class="text-white/60">Las ventas que has registrado.</p>
        </div>
        <a href="{{ route('vendedor.ventas.create') }}"
           class="flex items-center justify-center gap-2 bg-gradient-to-r from-blue-500 to-purple-600 text-white px-4 py-2.5 rounded-xl font-semibold hover:from-blue-600 hover:to-purple-700 transition-all shadow-lg shadow-blue-500/30">
            <i class="fas fa-plus"></i> Nueva venta
        </a>
    </div>

    <form method="GET" class="glass-card rounded-2xl p-3 mb-4 flex flex-col sm:flex-row gap-3 animate-delay-100">
        <div class="relative flex-1">
            <i class="fas fa-search absolute left-4 top-1/2 -translate-y-1/2 text-white/40"></i>
            <input type="search" name="q" value="{{ request('q') }}" class="input-glass pl-11" placeholder="Buscar por cliente o número…">
        </div>
        <select name="estado" class="input-glass bg-gray-900/60 sm:max-w-[200px]" onchange="this.form.submit()">
            <option value="">Todos los estados</option>
            @foreach ($estados as $valor => $etiqueta)
                <option value="{{ $valor }}" @selected(request('estado') === $valor)>{{ $etiqueta }}</option>
            @endforeach
        </select>
        <button type="submit" class="flex items-center justify-center gap-2 bg-blue-500/20 text-blue-300 px-4 py-3 rounded-xl font-medium hover:bg-blue-500/30 transition-colors">
            <i class="fas fa-filter"></i> Filtrar
        </button>
    </form>

    <div class="glass-card rounded-2xl p-2 animate-delay-100">
        @forelse ($ventas as $venta)
            @include('vendedor._venta-fila')
        @empty
            <div class="text-center py-12">
                <i class="fas fa-receipt text-3xl text-white/20 mb-3"></i>
                <p class="text-white/60 text-sm">
                    {{ request()->hasAny(['q', 'estado']) ? 'Ninguna venta coincide con la búsqueda.' : 'Aún no has registrado ventas.' }}
                </p>
            </div>
        @endforelse
    </div>

    @if ($ventas->hasPages())
        <div class="mt-4">{{ $ventas->links() }}</div>
    @endif
@endsection
