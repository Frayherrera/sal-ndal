@extends('layouts.app')

@section('title', 'Venta '.$venta->numero)

@section('content')
    @php
        $estado = $venta->estadoPago();
        $badge = [
            'pagada' => 'bg-green-500/20 text-green-300',
            'pendiente' => 'bg-yellow-500/20 text-yellow-300',
            'vencida' => 'bg-red-500/20 text-red-300',
            'anulada' => 'bg-white/10 text-white/50',
        ][$estado] ?? 'bg-white/10 text-white/60';
        $pagado = $venta->totalPagado();
        $saldo = $venta->saldo();
        $dinero = fn ($v) => '$'.number_format($v, 0, ',', '.');
    @endphp

    <div class="max-w-3xl mx-auto animate-fade-in">
        <div class="flex flex-wrap items-center justify-between gap-3 mb-6">
            <div class="flex items-center gap-3">
                <a href="{{ route('vendedor.ventas.index') }}" class="text-white/60 hover:text-white transition-colors"><i class="fas fa-arrow-left"></i></a>
                <div>
                    <div class="flex items-center gap-3 flex-wrap">
                        <h1 class="text-2xl font-bold text-white font-mono">{{ $venta->numero }}</h1>
                        <span class="px-2.5 py-0.5 rounded-full text-xs {{ $badge }}">{{ \App\Models\Venta::ESTADO_PAGO_LABELS[$estado] ?? $estado }}</span>
                        <span class="px-2.5 py-0.5 rounded-full text-xs bg-white/10 text-white/60">{{ $venta->formaPago() }}</span>
                    </div>
                    <p class="text-white/50 text-sm">{{ $venta->fecha->format('d/m/Y') }}</p>
                </div>
            </div>

            <div class="flex items-center gap-2 flex-shrink-0">
                @if ($venta->estado === \App\Models\Venta::ESTADO_CONFIRMADA)
                    <a href="{{ route('vendedor.ventas.edit', $venta) }}"
                       class="flex items-center gap-2 glass-card text-white/70 px-4 py-2.5 rounded-xl font-medium hover:text-white transition-colors">
                        <i class="fas fa-pen"></i> Editar
                    </a>
                @endif

                @if ($venta->estado === \App\Models\Venta::ESTADO_CONFIRMADA && $saldo > 0)
                    <a href="{{ route('vendedor.ventas.abonos.create', $venta) }}"
                       class="flex items-center gap-2 bg-green-500/20 text-green-300 px-4 py-2.5 rounded-xl font-medium hover:bg-green-500/30 transition-colors">
                        <i class="fas fa-hand-holding-dollar"></i> Registrar abono
                    </a>
                @endif
            </div>
        </div>

        <div class="glass rounded-2xl p-6 mb-6">
            <div class="text-xs text-white/50 mb-1">Cliente</div>
            <div class="text-lg text-white font-semibold">{{ $venta->cliente?->nombre }}</div>
            <div class="text-sm text-white/60">
                {{ collect([$venta->cliente?->local, $venta->cliente?->ciudad])->filter()->implode(' · ') }}
                @if ($venta->cliente?->telefono)
                    · <a href="tel:{{ $venta->cliente->telefono }}" class="text-blue-300 hover:text-blue-200">{{ $venta->cliente->telefono }}</a>
                @endif
            </div>

            <div class="grid grid-cols-3 gap-4 mt-6 pt-5 border-t border-white/10">
                <div>
                    <div class="text-xs text-white/50">Total</div>
                    <div class="text-xl font-bold text-white">{{ $dinero((float) $venta->total) }}</div>
                </div>
                <div>
                    <div class="text-xs text-white/50">Abonado</div>
                    <div class="text-xl font-bold text-green-300">{{ $dinero($pagado) }}</div>
                </div>
                <div>
                    <div class="text-xs text-white/50">Saldo</div>
                    <div class="text-xl font-bold {{ $saldo > 0 ? 'text-yellow-300' : 'text-white/40' }}">{{ $dinero(max(0, $saldo)) }}</div>
                </div>
            </div>

            @if ($venta->fecha_vencimiento && $saldo > 0)
                <p class="mt-4 text-sm {{ $estado === 'vencida' ? 'text-red-300' : 'text-white/60' }}">
                    <i class="fas fa-calendar-day"></i> Vence el {{ $venta->fecha_vencimiento->format('d/m/Y') }}
                </p>
            @endif

            @if ($venta->observaciones)
                <p class="mt-4 text-sm text-white/60 whitespace-pre-line">{{ $venta->observaciones }}</p>
            @endif

            @if ($venta->estado === \App\Models\Venta::ESTADO_ANULADA)
                <p class="mt-4 text-sm text-red-300">Venta anulada: {{ $venta->motivo_anulacion }}</p>
            @endif
        </div>

        <div class="glass-card rounded-2xl p-2">
            <div class="flex items-center justify-between px-4 pt-3 pb-2">
                <h2 class="text-white font-semibold">Abonos</h2>
                @if ($venta->estado === \App\Models\Venta::ESTADO_CONFIRMADA && $saldo > 0)
                    <a href="{{ route('vendedor.ventas.abonos.create', $venta) }}" class="text-sm text-green-300 hover:text-green-200">
                        <i class="fas fa-plus"></i> Registrar abono
                    </a>
                @endif
            </div>
            @forelse ($venta->pagos as $pago)
                <div class="flex items-center justify-between px-4 py-3 border-b border-white/5 last:border-b-0 text-sm">
                    <div>
                        <div class="text-white">{{ $pago->fecha->format('d/m/Y') }} · {{ \App\Models\PagoVenta::METODOS[$pago->metodo] ?? $pago->metodo }}</div>
                        @if ($pago->nota || $pago->referencia)
                            <div class="text-xs text-white/50">{{ collect([$pago->nota, $pago->referencia])->filter()->implode(' · ') }}</div>
                        @endif
                    </div>
                    <div class="text-green-300 font-semibold">{{ $dinero((float) $pago->monto) }}</div>
                </div>
            @empty
                <p class="px-4 pb-4 text-sm text-white/50">Sin abonos todavía.</p>
            @endforelse
        </div>
    </div>
@endsection
