@extends('layouts.app')

@section('title', 'Inicio vendedor')

@section('content')
    @php $dinero = fn ($v) => '$'.number_format($v, 0, ',', '.'); @endphp

    <div class="mb-6 animate-fade-in">
        <h1 class="text-2xl sm:text-3xl font-bold text-white mb-1">Hola, {{ \Illuminate\Support\Str::of(auth()->user()->name)->explode(' ')->first() }}</h1>
        <p class="text-white/60">Registra tus ventas a crédito y revisa lo que te deben.</p>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 mb-6 animate-fade-in">
        <a href="{{ route('vendedor.ventas.create') }}"
           class="flex items-center justify-center gap-3 bg-gradient-to-r from-blue-500 to-purple-600 text-white px-6 py-5 rounded-2xl text-lg font-semibold hover:from-blue-600 hover:to-purple-700 transition-all shadow-lg shadow-blue-500/30">
            <i class="fas fa-circle-plus text-xl"></i> Nueva venta a crédito
        </a>
        <a href="{{ route('vendedor.cartera') }}"
           class="flex items-center justify-center gap-3 glass text-white px-6 py-5 rounded-2xl text-lg font-semibold hover:bg-white/10 transition-colors">
            <i class="fas fa-wallet text-xl text-yellow-300"></i> Ver cartera
        </a>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-6">
        <div class="glass-card rounded-2xl p-5 animate-fade-in">
            <div class="text-xs text-white/50 mb-1">Vendido este mes</div>
            <div class="text-2xl font-bold text-white">{{ $dinero($ventasMesTotal) }}</div>
            <div class="text-xs text-white/40 mt-1">{{ $ventasMesCount }} {{ $ventasMesCount === 1 ? 'venta' : 'ventas' }}</div>
        </div>
        <div class="glass-card rounded-2xl p-5 animate-delay-100">
            <div class="text-xs text-white/50 mb-1">Te deben (cartera)</div>
            <div class="text-2xl font-bold text-yellow-300">{{ $dinero($carteraTotal) }}</div>
            <div class="text-xs text-white/40 mt-1">{{ $carteraCount }} {{ $carteraCount === 1 ? 'venta con saldo' : 'ventas con saldo' }}</div>
        </div>
        <div class="glass-card rounded-2xl p-5 animate-delay-200">
            <div class="text-xs text-white/50 mb-1">Vencidas</div>
            <div class="text-2xl font-bold {{ $vencidas > 0 ? 'text-red-300' : 'text-white/40' }}">{{ $vencidas }}</div>
            <div class="text-xs text-white/40 mt-1">ventas con el plazo cumplido</div>
        </div>
    </div>

    <div class="glass-card rounded-2xl p-2 animate-delay-100">
        <div class="flex items-center justify-between px-4 pt-3 pb-2">
            <h2 class="text-white font-semibold">Últimas ventas</h2>
            @if ($recientes->isNotEmpty())
                <a href="{{ route('vendedor.ventas.index') }}" class="text-sm text-blue-300 hover:text-blue-200">Ver todas →</a>
            @endif
        </div>
        @forelse ($recientes as $venta)
            @include('vendedor._venta-fila')
        @empty
            <div class="text-center py-10">
                <i class="fas fa-receipt text-3xl text-white/20 mb-3"></i>
                <p class="text-white/60 text-sm">Aún no has registrado ventas.</p>
            </div>
        @endforelse
    </div>
@endsection
