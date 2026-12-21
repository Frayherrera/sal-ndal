@extends('layouts.app')

@section('title', 'Nueva venta')

@section('content')
    <div class="max-w-3xl mx-auto animate-fade-in">
        <div class="flex items-center gap-3 mb-6">
            <a href="{{ route('vendedor.inicio') }}" class="text-white/60 hover:text-white transition-colors">
                <i class="fas fa-arrow-left"></i>
            </a>
            <div>
                <h1 class="text-2xl font-bold text-white">Nueva venta</h1>
                <p class="text-white/50 text-sm">Queda a tu nombre. Puedes registrarla de contado o a crédito.</p>
            </div>
        </div>

        @if ($errors->any())
            <div class="glass-card rounded-xl p-4 mb-6 border border-red-500/30 bg-red-500/10">
                <ul class="text-sm text-red-200 space-y-1">
                    @foreach ($errors->all() as $error)
                        <li><i class="fas fa-exclamation-circle text-red-400 mr-1"></i>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form method="POST" action="{{ route('vendedor.ventas.store') }}" id="venta-vendedor-form">
            @csrf

            {{-- relative z-20: la lista de clientes debe quedar encima del panel siguiente --}}
            <div class="glass rounded-2xl p-5 sm:p-6 mb-5 relative z-20">
                <div class="grid sm:grid-cols-2 gap-5">
                    <div class="sm:col-span-2">
                        @include('ventas._buscador-cliente', [
                            'clienteId' => $clienteId,
                            'urlNuevoCliente' => route('vendedor.clientes.create'),
                        ])
                        <a href="{{ route('vendedor.clientes.create') }}" class="inline-flex items-center gap-1 text-xs text-blue-300 hover:text-blue-200 mt-2">
                            <i class="fas fa-user-plus"></i> ¿No está? Registrar cliente nuevo
                        </a>
                    </div>

                    <div>
                        <label for="fecha" class="block text-sm font-medium text-white/80 mb-2">Fecha de la venta *</label>
                        <input type="date" id="fecha" name="fecha" required max="{{ now()->toDateString() }}"
                               value="{{ old('fecha', now()->toDateString()) }}" class="input-glass">
                    </div>

                    <div id="vencimiento-container">
                        <label for="fecha_vencimiento" class="block text-sm font-medium text-white/80 mb-2">Vencimiento del saldo</label>
                        <input type="date" id="fecha_vencimiento" name="fecha_vencimiento"
                               value="{{ old('fecha_vencimiento', now()->addDays(30)->toDateString()) }}" class="input-glass">
                        <p class="text-xs text-white/40 mt-1">Por defecto, 30 días.</p>
                    </div>
                </div>
            </div>

            <div class="glass rounded-2xl p-5 sm:p-6 mb-5">
                <div class="grid sm:grid-cols-2 gap-5">
                    <div class="sm:col-span-2">
                        <label for="total" class="block text-sm font-medium text-white/80 mb-2">Valor total de la venta *</label>
                        <div class="relative">
                            <span class="absolute left-4 top-1/2 -translate-y-1/2 text-white/50 text-xl font-semibold">$</span>
                            <input type="number" id="total" name="total" required min="0.01" step="0.01" inputmode="decimal"
                                   value="{{ old('total') }}" placeholder="0" class="input-glass text-2xl font-bold pl-10 py-3">
                        </div>
                    </div>

                    <div class="sm:col-span-2">
                        <span class="block text-sm font-medium text-white/80 mb-2">Forma de pago</span>
                        <div class="inline-flex p-1 rounded-xl bg-white/5 border border-white/10" id="forma-pago-switch">
                            <label class="cursor-pointer select-none">
                                <input type="radio" name="forma_pago" value="contado"
                                       class="peer sr-only forma-pago-radio"
                                       {{ old('forma_pago', 'contado') === 'contado' ? 'checked' : '' }}>
                                <span class="block px-6 py-2 rounded-lg text-sm font-medium text-white/60 transition-all peer-checked:text-white peer-checked:bg-gradient-to-r peer-checked:from-blue-500 peer-checked:to-purple-600 peer-checked:shadow-lg peer-checked:shadow-blue-500/30">
                                    <i class="fas fa-money-bill-wave mr-1"></i> Contado
                                </span>
                            </label>
                            <label class="cursor-pointer select-none">
                                <input type="radio" name="forma_pago" value="credito"
                                       class="peer sr-only forma-pago-radio"
                                       {{ old('forma_pago', 'contado') === 'credito' ? 'checked' : '' }}>
                                <span class="block px-6 py-2 rounded-lg text-sm font-medium text-white/60 transition-all peer-checked:text-white peer-checked:bg-gradient-to-r peer-checked:from-blue-500 peer-checked:to-purple-600 peer-checked:shadow-lg peer-checked:shadow-blue-500/30">
                                    <i class="fas fa-credit-card mr-1"></i> Crédito
                                </span>
                            </label>
                        </div>
                        <p class="text-xs text-white/40 mt-2" id="forma-pago-ayuda">
                            Contado: se cobra el 100% del total.
                        </p>
                    </div>

                    <div id="abono-container">
                        <label for="abono_inicial" class="block text-sm font-medium text-white/80 mb-2">Abono inicial (opcional)</label>
                        <input type="number" id="abono_inicial" name="abono_inicial" min="0" step="0.01" inputmode="decimal"
                               value="{{ old('abono_inicial') }}" placeholder="0" class="input-glass">
                    </div>

                    <div id="metodo-container" class="hidden">
                        <label for="metodo_pago" class="block text-sm font-medium text-white/80 mb-2">¿Cómo pagó?</label>
                        <select id="metodo_pago" name="metodo_pago" class="input-glass bg-gray-900/60">
                            @foreach ($metodos as $clave => $etiqueta)
                                <option value="{{ $clave }}" @selected(old('metodo_pago', 'efectivo') === $clave)>{{ $etiqueta }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="sm:col-span-2">
                        <label for="referencia_pago" class="block text-sm font-medium text-white/80 mb-2">Referencia del pago</label>
                        <input type="text" id="referencia_pago" name="referencia_pago" maxlength="100"
                               value="{{ old('referencia_pago') }}" class="input-glass" placeholder="Opcional">
                    </div>

                    <div class="sm:col-span-2">
                        <label for="observaciones" class="block text-sm font-medium text-white/80 mb-2">Descripción</label>
                        <textarea id="observaciones" name="observaciones" rows="2" maxlength="1000" class="input-glass"
                                  placeholder="Ej: 10 paquetes de comino y 5 de canela (opcional)">{{ old('observaciones') }}</textarea>
                    </div>
                </div>

                <div class="mt-5 pt-4 border-t border-white/10 grid grid-cols-3 gap-3 text-center">
                    <div>
                        <div class="text-xs text-white/50">Total</div>
                        <div id="resumen-total" class="text-lg font-bold text-white">$0</div>
                    </div>
                    <div>
                        <div class="text-xs text-white/50">Abono</div>
                        <div id="resumen-abono" class="text-lg font-bold text-green-300">$0</div>
                    </div>
                    <div>
                        <div class="text-xs text-white/50">Queda debiendo</div>
                        <div id="resumen-saldo" class="text-lg font-bold text-yellow-300">$0</div>
                    </div>
                </div>
                <p id="aviso-abono" class="hidden text-red-400 text-xs mt-3 text-center">El abono no puede ser mayor que el total.</p>
            </div>

            <button type="submit"
                    class="w-full flex items-center justify-center gap-2 bg-gradient-to-r from-blue-500 to-purple-600 text-white px-6 py-4 rounded-2xl text-lg font-semibold hover:from-blue-600 hover:to-purple-700 transition-all shadow-lg shadow-blue-500/30">
                <i class="fas fa-check"></i> Registrar venta
            </button>
        </form>
    </div>
@endsection

@push('scripts')
<script>
(function () {
    const total = document.getElementById('total');
    const abono = document.getElementById('abono_inicial');
    const metodo = document.getElementById('metodo-container');
    const abonoContainer = document.getElementById('abono-container');
    const vencimiento = document.getElementById('fecha_vencimiento');
    const vencimientoContainer = document.getElementById('vencimiento-container');
    const ayuda = document.getElementById('forma-pago-ayuda');
    const aviso = document.getElementById('aviso-abono');
    const radios = document.querySelectorAll('input[name="forma_pago"]');
    const fmt = (v) => '$' + Math.round(v).toLocaleString('es-CO');

    const esContado = () => {
        const r = document.querySelector('input[name="forma_pago"]:checked');
        return r && r.value === 'contado';
    };

    const recalcular = () => {
        const contado = esContado();
        const t = Math.max(parseFloat(total.value) || 0, 0);
        const a = contado ? t : Math.max(parseFloat(abono.value) || 0, 0);
        document.getElementById('resumen-total').textContent = fmt(t);
        document.getElementById('resumen-abono').textContent = fmt(a);
        document.getElementById('resumen-saldo').textContent = fmt(Math.max(t - a, 0));
        // En contado se cobra todo: siempre se elige el método; en crédito solo si hay abono
        metodo.classList.toggle('hidden', !contado && a <= 0);
        aviso.classList.toggle('hidden', contado || a <= t || t === 0);
    };

    radios.forEach((radio) => {
        radio.addEventListener('change', () => {
            if (!radio.checked) return;
            const contado = radio.value === 'contado';

            if (contado) {
                // Contado: se cobra el total, sin abono manual ni vencimiento
                abono.value = '';
                abono.disabled = true;
                abonoContainer.style.display = 'none';
                vencimientoContainer.style.display = 'none';
                vencimiento.disabled = true;
                ayuda.textContent = 'Contado: se cobra el 100% del total.';
            } else {
                // Crédito: abono inicial opcional + vencimiento si queda saldo
                abono.disabled = false;
                abonoContainer.style.display = '';
                vencimientoContainer.style.display = '';
                vencimiento.disabled = false;
                if (!vencimiento.value) {
                    const en30 = new Date();
                    en30.setDate(en30.getDate() + 30);
                    vencimiento.value = en30.toISOString().slice(0, 10);
                }
                ayuda.textContent = 'Crédito: abono inicial opcional y saldo con vencimiento.';
            }

            recalcular();
        });
    });

    total.addEventListener('input', recalcular);
    abono.addEventListener('input', recalcular);

    const inicial = document.querySelector('input[name="forma_pago"]:checked');
    if (inicial) inicial.dispatchEvent(new Event('change'));
    recalcular();
})();
</script>
@endpush
