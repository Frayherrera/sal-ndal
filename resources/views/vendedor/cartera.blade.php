@extends('layouts.app')

@section('title', 'Mi cartera')

@section('content')
    <div class="mb-6 animate-fade-in">
        <h1 class="text-2xl sm:text-3xl font-bold text-white mb-1">Cartera</h1>
        <p class="text-white/60">Lo que te deben los clientes por tus ventas a crédito, de la más próxima a vencer a la más lejana.</p>
    </div>

    <div class="grid grid-cols-2 gap-4 mb-6">
        <div class="glass-card rounded-2xl p-5 animate-fade-in">
            <div class="text-xs text-white/50 mb-1">Total por cobrar</div>
            <div class="text-2xl sm:text-3xl font-bold text-yellow-300">${{ number_format($total, 0, ',', '.') }}</div>
            <div class="text-xs text-white/40 mt-1">{{ $ventas->count() }} {{ $ventas->count() === 1 ? 'venta' : 'ventas' }}</div>
        </div>
        <div class="glass-card rounded-2xl p-5 animate-delay-100">
            <div class="text-xs text-white/50 mb-1">Vencidas</div>
            <div class="text-2xl sm:text-3xl font-bold {{ $vencidas > 0 ? 'text-red-300' : 'text-white/40' }}">{{ $vencidas }}</div>
            <div class="text-xs text-white/40 mt-1">para cobrar ya</div>
        </div>
    </div>

    <div class="glass-card rounded-2xl p-2 animate-delay-100">
        @forelse ($ventas as $venta)
            @include('vendedor._venta-fila')
        @empty
            <div class="text-center py-12">
                <i class="fas fa-circle-check text-3xl text-green-300/60 mb-3"></i>
                <p class="text-white/60 text-sm">No tienes ventas con saldo pendiente.</p>
            </div>
        @endforelse
    </div>
@endsection
