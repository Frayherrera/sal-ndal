@extends('layouts.app')

@section('title', 'Editar venta '.$venta->numero)

@section('content')
    <div class="max-w-3xl mx-auto animate-fade-in">
        <div class="flex items-center gap-3 mb-6">
            <a href="{{ route('vendedor.ventas.show', $venta) }}" class="text-white/60 hover:text-white transition-colors">
                <i class="fas fa-arrow-left"></i>
            </a>
            <div>
                <h1 class="text-2xl font-bold text-white">Editar venta <span class="font-mono">{{ $venta->numero }}</span></h1>
                <p class="text-white/50 text-sm">Corrige los datos de la venta. Los abonos se registran desde el detalle.</p>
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

        <form method="POST" action="{{ route('vendedor.ventas.update', $venta) }}" id="venta-vendedor-form">
            @csrf
            @method('PUT')

            {{-- relative z-20: la lista de clientes debe quedar encima del panel siguiente --}}
            <div class="glass rounded-2xl p-5 sm:p-6 mb-5 relative z-20">
                <div class="grid sm:grid-cols-2 gap-5">
                    <div class="sm:col-span-2">
                        @include('ventas._buscador-cliente', [
                            'clienteId' => old('cliente_id', $venta->cliente_id),
                            'urlNuevoCliente' => route('vendedor.clientes.create'),
                        ])
                    </div>

                    <div>
                        <label for="fecha" class="block text-sm font-medium text-white/80 mb-2">Fecha de la venta *</label>
                        <input type="date" id="fecha" name="fecha" required max="{{ now()->toDateString() }}"
                               value="{{ old('fecha', $venta->fecha->toDateString()) }}" class="input-glass">
                    </div>

                    <div id="vencimiento-container">
                        <label for="fecha_vencimiento" class="block text-sm font-medium text-white/80 mb-2">Vencimiento del saldo</label>
                        <input type="date" id="fecha_vencimiento" name="fecha_vencimiento"
                               value="{{ old('fecha_vencimiento', $venta->fecha_vencimiento?->toDateString() ?? now()->addDays(30)->toDateString()) }}" class="input-glass">
                        <p class="text-xs text-white/40 mt-1">Obligatorio si queda saldo.</p>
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
                                   value="{{ old('total', (float) $venta->total) }}" placeholder="0" class="input-glass text-2xl font-bold pl-10 py-3">
                        </div>
                    </div>

                    <div class="sm:col-span-2">
                        <span class="block text-sm font-medium text-white/80 mb-2">Forma de pago</span>
                        <div class="inline-flex p-1 rounded-xl bg-white/5 border border-white/10" id="forma-pago-switch">
                            <label class="cursor-pointer select-none">
                                <input type="radio" name="forma_pago" value="contado"
                                       class="peer sr-only forma-pago-radio"
                                       {{ old('forma_pago', $venta->forma_pago ?: 'credito') === 'contado' ? 'checked' : '' }}>
                                <span class="block px-6 py-2 rounded-lg text-sm font-medium text-white/60 transition-all peer-checked:text-white peer-checked:bg-gradient-to-r peer-checked:from-blue-500 peer-checked:to-purple-600 peer-checked:shadow-lg peer-checked:shadow-blue-500/30">
                                    <i class="fas fa-money-bill-wave mr-1"></i> Contado
                                </span>
                            </label>
                            <label class="cursor-pointer select-none">
                                <input type="radio" name="forma_pago" value="credito"
                                       class="peer sr-only forma-pago-radio"
                                       {{ old('forma_pago', $venta->forma_pago ?: 'credito') === 'credito' ? 'checked' : '' }}>
                                <span class="block px-6 py-2 rounded-lg text-sm font-medium text-white/60 transition-all peer-checked:text-white peer-checked:bg-gradient-to-r peer-checked:from-blue-500 peer-checked:to-purple-600 peer-checked:shadow-lg peer-checked:shadow-blue-500/30">
                                    <i class="fas fa-credit-card mr-1"></i> Crédito
                                </span>
                            </label>
                        </div>
                        <p class="text-xs text-white/40 mt-2" id="forma-pago-ayuda"></p>
                    </div>

                    <div id="metodo-container" class="hidden">
                        <label for="metodo_pago" class="block text-sm font-medium text-white/80 mb-2">¿Cómo se pagó la diferencia?</label>
                        <select id="metodo_pago" name="metodo_pago" class="input-glass bg-gray-900/60">
                            @foreach ($metodos as $clave => $etiqueta)
                                <option value="{{ $clave }}" @selected(old('metodo_pago', 'efectivo') === $clave)>{{ $etiqueta }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div id="referencia-container" class="hidden">
                        <label for="referencia_pago" class="block text-sm font-medium text-white/80 mb-2">Referencia del pago</label>
                        <input type="text" id="referencia_pago" name="referencia_pago" maxlength="100"
                               value="{{ old('referencia_pago') }}" class="input-glass" placeholder="Opcional">
                    </div>

                    <div class="sm:col-span-2">
                        <label for="observaciones" class="block text-sm font-medium text-white/80 mb-2">Descripción</label>
                        <textarea id="observaciones" name="observaciones" rows="2" maxlength="1000" class="input-glass"
                                  placeholder="Ej: 10 paquetes de comino y 5 de canela (opcional)">{{ old('observaciones', $venta->observaciones) }}</textarea>
                    </div>
                </div>

                <div class="mt-5 pt-4 border-t border-white/10 grid grid-cols-3 gap-3 text-center">
                    <div>
                        <div class="text-xs text-white/50">Total</div>
                        <div id="resumen-total" class="text-lg font-bold text-white">$0</div>
                    </div>
                    <div>
                        <div class="text-xs text-white/50">Abonado</div>
                        <div id="resumen-abono" class="text-lg font-bold text-green-300">$0</div>
                    </div>
                    <div>
                        <div class="text-xs text-white/50">Queda debiendo</div>
                        <div id="resumen-saldo" class="text-lg font-bold text-yellow-300">$0</div>
                    </div>
                </div>
                <p id="aviso-total" class="hidden text-red-400 text-xs mt-3 text-center">
                    El total no puede ser menor a lo ya abonado (${{ number_format($pagado, 0, ',', '.') }}).
                </p>
                <p id="ayuda-pago" class="hidden text-yellow-300/80 text-xs mt-3 text-center"></p>
            </div>

            <div class="flex items-center gap-3">
                <button type="submit"
                        class="flex items-center justify-center gap-2 bg-gradient-to-r from-blue-500 to-purple-600 text-white px-6 py-4 rounded-2xl text-lg font-semibold hover:from-blue-600 hover:to-purple-700 transition-all shadow-lg shadow-blue-500/30">
                    <i class="fas fa-save"></i> Guardar cambios
                </button>
                <a href="{{ route('vendedor.ventas.show', $venta) }}" class="text-white/60 hover:text-white px-4 py-3 transition-colors text-sm">Cancelar</a>
            </div>
        </form>
    </div>
@endsection

@push('scripts')
<script>
(function () {
    const pagado = Number({{ number_format((float) $pagado, 2, '.', '') }});
    const total = document.getElementById('total');
    const metodo = document.getElementById('metodo-container');
    const referencia = document.getElementById('referencia-container');
    const vencimiento = document.getElementById('fecha_vencimiento');
    const vencimientoContainer = document.getElementById('vencimiento-container');
    const ayuda = document.getElementById('forma-pago-ayuda');
    const aviso = document.getElementById('aviso-total');
    const ayudaPago = document.getElementById('ayuda-pago');
    const radios = document.querySelectorAll('input[name="forma_pago"]');
    const fmt = (v) => '$' + Math.round(v).toLocaleString('es-CO');

    const esContado = () => {
        const r = document.querySelector('input[name="forma_pago"]:checked');
        return r && r.value === 'contado';
    };

    const recalcular = () => {
        const contado = esContado();
        const t = Math.max(parseFloat(total.value) || 0, 0);
        const abonado = contado ? t : pagado;
        const saldo = Math.max(t - abonado, 0);
        const diferencia = Math.max(t - pagado, 0);

        document.getElementById('resumen-total').textContent = fmt(t);
        document.getElementById('resumen-abono').textContent = fmt(abonado);
        document.getElementById('resumen-saldo').textContent = fmt(saldo);

        aviso.classList.toggle('hidden', t >= pagado - 0.001);

        // En contado hay que cobrar la diferencia si el total supera lo ya abonado
        const cobrarDiferencia = contado && diferencia > 0.001;
        metodo.classList.toggle('hidden', !cobrarDiferencia);
        referencia.classList.toggle('hidden', !cobrarDiferencia);
        ayudaPago.classList.toggle('hidden', !cobrarDiferencia);
        if (cobrarDiferencia) {
            ayudaPago.textContent = 'Al guardar se registrará un abono de ' + fmt(diferencia) + ' para que la venta quede pagada.';
        }
    };

    radios.forEach((radio) => {
        radio.addEventListener('change', () => {
            if (!radio.checked) return;
            const contado = radio.value === 'contado';

            if (contado) {
                vencimientoContainer.style.display = 'none';
                vencimiento.disabled = true;
                ayuda.textContent = 'Contado: se cobra el 100% del total.';
            } else {
                vencimientoContainer.style.display = '';
                vencimiento.disabled = false;
                if (!vencimiento.value) {
                    const en30 = new Date();
                    en30.setDate(en30.getDate() + 30);
                    vencimiento.value = en30.toISOString().slice(0, 10);
                }
                ayuda.textContent = 'Crédito: el saldo pendiente vence en la fecha indicada.';
            }

            recalcular();
        });
    });

    total.addEventListener('input', recalcular);

    const inicial = document.querySelector('input[name="forma_pago"]:checked');
    if (inicial) inicial.dispatchEvent(new Event('change'));
    recalcular();
})();
</script>
@endpush
