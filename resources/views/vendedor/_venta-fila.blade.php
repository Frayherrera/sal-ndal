{{-- Tarjeta de una venta del vendedor (requiere $venta con cliente y withSum('pagos','monto')). --}}
@php
    $estado = $venta->estadoPago();
    $badge = [
        'pagada' => 'bg-green-500/20 text-green-300',
        'pendiente' => 'bg-yellow-500/20 text-yellow-300',
        'vencida' => 'bg-red-500/20 text-red-300',
        'anulada' => 'bg-white/10 text-white/50',
    ][$estado] ?? 'bg-white/10 text-white/60';
    $saldo = $venta->saldo();
@endphp
<a href="{{ route('vendedor.ventas.show', $venta) }}"
   class="flex items-center gap-4 p-4 rounded-xl hover:bg-white/5 transition-colors border-b border-white/5 last:border-b-0">
    <div class="min-w-0 flex-1">
        <div class="flex items-center gap-2 flex-wrap">
            <span class="text-white font-medium truncate">{{ $venta->cliente?->nombre ?? 'Sin cliente' }}</span>
            <span class="px-2 py-0.5 rounded-full text-xs {{ $badge }}">{{ \App\Models\Venta::ESTADO_PAGO_LABELS[$estado] ?? $estado }}</span>
        </div>
        <div class="text-xs text-white/50 mt-0.5">
            <span class="font-mono">{{ $venta->numero }}</span> · {{ $venta->fecha->format('d/m/Y') }}
            @if ($venta->cliente?->local) · {{ $venta->cliente->local }} @endif
            @if ($saldo > 0 && $venta->fecha_vencimiento && $venta->estado === \App\Models\Venta::ESTADO_CONFIRMADA)
                · <span class="{{ $estado === 'vencida' ? 'text-red-300' : '' }}">vence {{ $venta->fecha_vencimiento->format('d/m/Y') }}</span>
            @endif
        </div>
    </div>
    <div class="text-right flex-shrink-0">
        <div class="text-white font-semibold">${{ number_format((float) $venta->total, 0, ',', '.') }}</div>
        @if ($saldo > 0 && $venta->estado === \App\Models\Venta::ESTADO_CONFIRMADA)
            <div class="text-xs text-yellow-300">Debe ${{ number_format($saldo, 0, ',', '.') }}</div>
        @endif
    </div>
    <i class="fas fa-chevron-right text-white/30 text-xs"></i>
</a>
