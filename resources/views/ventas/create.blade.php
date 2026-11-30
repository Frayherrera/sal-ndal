@extends('layouts.app')

@section('title', 'Nueva Venta')

@section('content')
    <div class="max-w-5xl mx-auto animate-fade-in">
        <div class="flex items-center gap-3 mb-6">
            <a href="{{ route('ventas.index') }}" class="text-white/60 hover:text-white transition-colors">
                <i class="fas fa-arrow-left"></i>
            </a>
            <div>
                <h1 class="text-2xl font-bold text-white">Nueva Venta</h1>
                <p class="text-white/50 text-sm">Venta por valor total · no descuenta inventario</p>
            </div>
        </div>

        @if ($errors->any())
            <div class="glass-card rounded-xl p-4 mb-6 border border-red-500/30 bg-red-500/10">
                <div class="flex items-start gap-3">
                    <i class="fas fa-exclamation-circle text-red-400 mt-0.5"></i>
                    <ul class="text-sm text-red-200 space-y-1">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            </div>
        @endif

        <form method="POST" action="{{ route('ventas.store') }}" id="venta-form">
            @csrf

            {{-- relative z-20: la lista de clientes debe quedar encima del panel siguiente --}}
            <div class="glass rounded-2xl p-6 mb-6 relative z-20">
                <h2 class="text-lg font-semibold text-white mb-5">Datos de la venta</h2>
                <div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-5">
                    <div class="sm:col-span-2">
                        @php
                            $clienteElegido = $clientes->firstWhere('id', (int) old('cliente_id'));
                            $etiquetaCliente = fn ($c) => $c->nombre.($c->local ? ' — '.$c->local : '').($c->ciudad ? ' ('.$c->ciudad.')' : '');
                        @endphp
                        <label for="cliente_buscar" class="block text-sm font-medium text-white/80 mb-2">Cliente *</label>
                        {{-- Buscador de clientes: el texto filtra la lista y el id va en el campo oculto --}}
                        <div class="relative" id="cliente-combo">
                            <input type="hidden" id="cliente_id" name="cliente_id" value="{{ $clienteElegido?->id }}">
                            <i class="fas fa-search absolute left-4 top-1/2 -translate-y-1/2 text-white/40 pointer-events-none"></i>
                            <input type="text" id="cliente_buscar" autocomplete="off" role="combobox"
                                   aria-expanded="false" aria-controls="cliente-lista" aria-autocomplete="list"
                                   value="{{ $clienteElegido ? $etiquetaCliente($clienteElegido) : '' }}"
                                   placeholder="Buscar cliente por nombre, local o ciudad…"
                                   class="input-glass pl-11 pr-10">
                            <button type="button" id="cliente-limpiar" title="Quitar cliente" aria-label="Quitar cliente"
                                    class="absolute right-3 top-1/2 -translate-y-1/2 w-7 h-7 rounded-lg text-white/50 hover:text-white hover:bg-white/10 {{ $clienteElegido ? '' : 'hidden' }}">
                                <i class="fas fa-times"></i>
                            </button>
                            <ul id="cliente-lista" role="listbox"
                                class="hidden absolute z-30 left-0 right-0 mt-2 max-h-72 overflow-y-auto rounded-xl border border-white/15 bg-gray-900/95 shadow-2xl shadow-black/40 p-1">
                                @foreach ($clientes as $cliente)
                                    <li role="option" data-id="{{ $cliente->id }}" data-etiqueta="{{ $etiquetaCliente($cliente) }}"
                                        data-buscar="{{ \Illuminate\Support\Str::lower(\Illuminate\Support\Str::ascii(collect([$cliente->nombre, $cliente->local, $cliente->ciudad, $cliente->telefono])->filter()->implode(' '))) }}"
                                        class="cliente-opcion px-3 py-2.5 rounded-lg cursor-pointer text-sm text-white hover:bg-white/10">
                                        <span class="font-medium">{{ $cliente->nombre }}</span>
                                        @if ($cliente->local || $cliente->ciudad)
                                            <span class="block text-xs text-white/50">{{ collect([$cliente->local, $cliente->ciudad])->filter()->implode(' · ') }}</span>
                                        @endif
                                    </li>
                                @endforeach
                                <li id="cliente-sin-resultados" class="hidden px-3 py-3 text-sm text-white/50">
                                    Ningún cliente coincide. <a href="{{ route('clientes.create') }}" class="text-blue-300 hover:text-blue-200">Registrar cliente →</a>
                                </li>
                            </ul>
                        </div>
                        <p id="cliente-aviso" class="hidden text-red-400 text-xs mt-1">Elige un cliente de la lista.</p>
                        @error('cliente_id') <p class="text-red-400 text-xs mt-1">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="fecha" class="block text-sm font-medium text-white/80 mb-2">Fecha *</label>
                        <input type="date" id="fecha" name="fecha" required
                               value="{{ old('fecha', now()->toDateString()) }}" class="input-glass">
                        @error('fecha') <p class="text-red-400 text-xs mt-1">{{ $message }}</p> @enderror
                    </div>

                    <div id="vencimiento-container">
                        <label for="fecha_vencimiento" class="block text-sm font-medium text-white/80 mb-2">
                            Vencimiento del saldo
                        </label>
                        <input type="date" id="fecha_vencimiento" name="fecha_vencimiento"
                               value="{{ old('fecha_vencimiento', now()->addDays(30)->toDateString()) }}" class="input-glass">
                        @error('fecha_vencimiento') <p class="text-red-400 text-xs mt-1">{{ $message }}</p> @enderror
                    </div>

                    <div class="sm:col-span-2 lg:col-span-4">
                        <label for="observaciones" class="block text-sm font-medium text-white/80 mb-2">Descripción / observaciones</label>
                        <textarea id="observaciones" name="observaciones" rows="2" class="input-glass"
                                  placeholder="Ej: pedido de condimentos surtidos (opcional)">{{ old('observaciones') }}</textarea>
                        @error('observaciones') <p class="text-red-400 text-xs mt-1">{{ $message }}</p> @enderror
                    </div>
                </div>
            </div>

            <div class="glass rounded-2xl p-6 mb-6">
                <h2 class="text-lg font-semibold text-white mb-5">Valor y pago</h2>
                <div class="grid sm:grid-cols-2 gap-6">
                    <div class="space-y-3">
                        <div>
                            <label for="total" class="block text-sm font-medium text-white/80 mb-2">Valor total de la venta *</label>
                            <div class="relative">
                                <span class="absolute left-4 top-1/2 -translate-y-1/2 text-white/50 text-xl font-semibold">$</span>
                                <input type="number" id="total" name="total" required min="0.01" step="0.01" inputmode="decimal"
                                       value="{{ old('total') }}" placeholder="0"
                                       class="input-glass text-2xl font-bold pl-10 py-3">
                            </div>
                            @error('total') <p class="text-red-400 text-xs mt-1">{{ $message }}</p> @enderror
                        </div>

                        <div class="flex items-center justify-between border-t border-white/10 pt-3">
                            <span class="text-white font-semibold">Total</span>
                            <span id="resumen-total" class="text-white text-2xl font-bold">$0</span>
                        </div>

                        <div class="mt-4 pt-4 border-t border-white/10 space-y-2">
                            <div class="flex items-center justify-between text-sm">
                                <span class="text-white/60">Abonado</span>
                                <span id="resumen-abono" class="text-green-300 font-medium">$0</span>
                            </div>
                            <div class="flex items-center justify-between text-sm">
                                <span class="text-white/60">Saldo pendiente</span>
                                <span id="resumen-saldo" class="text-yellow-300 font-medium">$0</span>
                            </div>
                            <p id="vencimiento-hint" class="hidden text-xs text-yellow-300/80">
                                Si queda saldo, la fecha de vencimiento es obligatoria.
                            </p>
                        </div>
                    </div>

                    <div class="space-y-4">
                        <div>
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
                            <label for="abono_inicial" class="block text-sm font-medium text-white/80 mb-2">Abono inicial</label>
                            <input type="number" id="abono_inicial" name="abono_inicial" min="0" step="0.01"
                                   value="{{ old('abono_inicial', 0) }}" class="input-glass">
                            @error('abono_inicial') <p class="text-red-400 text-xs mt-1">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label for="metodo_pago" class="block text-sm font-medium text-white/80 mb-2">Método de pago</label>
                            <select id="metodo_pago" name="metodo_pago" class="input-glass bg-gray-900/60">
                                @foreach ($metodos as $key => $label)
                                    <option value="{{ $key }}" @selected(old('metodo_pago', 'efectivo') === $key)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label for="referencia_pago" class="block text-sm font-medium text-white/80 mb-2">Referencia del pago</label>
                            <input type="text" id="referencia_pago" name="referencia_pago" maxlength="100"
                                   value="{{ old('referencia_pago') }}" class="input-glass" placeholder="Opcional">
                        </div>
                    </div>
                </div>
            </div>

            <div class="flex items-center gap-3">
                <button type="submit"
                        class="flex items-center gap-2 bg-gradient-to-r from-blue-500 to-purple-600 text-white px-6 py-3 rounded-xl font-semibold hover:from-blue-600 hover:to-purple-700 transition-all shadow-lg shadow-blue-500/30">
                    <i class="fas fa-save"></i>
                    Registrar Venta
                </button>
                <a href="{{ route('ventas.index') }}" class="text-white/60 hover:text-white px-4 py-3 transition-colors text-sm">Cancelar</a>
            </div>
        </form>
    </div>
@endsection

@push('scripts')
    <script>
        (function () {
            const totalInput = document.getElementById('total');
            const formaPagoRadios = document.querySelectorAll('input[name="forma_pago"]');
            const abonoInput = document.getElementById('abono_inicial');
            const vencimientoInput = document.getElementById('fecha_vencimiento');
            const vencimientoContainer = document.getElementById('vencimiento-container');
            const vencimientoHint = document.getElementById('vencimiento-hint');
            const abonoContainer = document.getElementById('abono-container');
            const formaPagoAyuda = document.getElementById('forma-pago-ayuda');

            const money = new Intl.NumberFormat('es-CO', {
                style: 'currency',
                currency: 'COP',
                maximumFractionDigits: 0,
            });

            const fmt = (value) => money.format(isFinite(value) ? value : 0);

            const esContado = () => {
                const seleccionado = document.querySelector('input[name="forma_pago"]:checked');
                return seleccionado && seleccionado.value === 'contado';
            };

            formaPagoRadios.forEach((radio) => {
                radio.addEventListener('change', () => {
                    if (!radio.checked) return;

                    if (radio.value === 'contado') {
                        // Contado: se cobra el total, sin vencimiento ni abono manual
                        abonoInput.value = '';
                        abonoInput.disabled = true;
                        abonoContainer.style.display = 'none';
                        vencimientoInput.value = '';
                        vencimientoInput.removeAttribute('required');
                        vencimientoContainer.style.display = 'none';
                        vencimientoHint.classList.add('hidden');
                        formaPagoAyuda.textContent = 'Contado: se cobra el 100% del total.';
                    } else {
                        // Crédito: abono opcional + vencimiento si queda saldo
                        abonoInput.disabled = false;
                        abonoContainer.style.display = '';
                        vencimientoContainer.style.display = '';
                        if (!vencimientoInput.value) {
                            const en30 = new Date();
                            en30.setDate(en30.getDate() + 30);
                            vencimientoInput.value = en30.toISOString().slice(0, 10);
                        }
                        formaPagoAyuda.textContent = 'Crédito: abono inicial opcional y saldo con vencimiento.';
                    }

                    recalcular();
                });
            });

            function recalcular() {
                const total = Math.max(parseFloat(totalInput.value || '0'), 0);
                const abono = esContado() ? total : Math.max(parseFloat(abonoInput.value || '0'), 0);
                const saldo = Math.max(total - abono, 0);

                document.getElementById('resumen-total').textContent = fmt(total);
                document.getElementById('resumen-abono').textContent = fmt(abono);
                document.getElementById('resumen-saldo').textContent = fmt(saldo);

                if (esContado()) {
                    vencimientoHint.classList.add('hidden');
                    vencimientoInput.removeAttribute('required');
                    return;
                }

                vencimientoHint.classList.toggle('hidden', saldo <= 0);

                if (saldo > 0) {
                    vencimientoInput.setAttribute('required', 'required');
                } else {
                    vencimientoInput.removeAttribute('required');
                }
            }

            totalInput.addEventListener('input', recalcular);
            abonoInput.addEventListener('input', recalcular);

            // Inicializar forma de pago (dispara recalcular y ajusta vencimiento/abono)
            const radioInicial = document.querySelector('input[name="forma_pago"]:checked');

            if (radioInicial) {
                radioInicial.dispatchEvent(new Event('change'));
            } else {
                recalcular();
            }
        })();

        // Buscador de clientes (sin distinguir tildes ni mayúsculas; todas las palabras deben aparecer)
        (function () {
            const combo = document.getElementById('cliente-combo');
            const texto = document.getElementById('cliente_buscar');
            const oculto = document.getElementById('cliente_id');
            const lista = document.getElementById('cliente-lista');
            const limpiar = document.getElementById('cliente-limpiar');
            const aviso = document.getElementById('cliente-aviso');
            const sinResultados = document.getElementById('cliente-sin-resultados');
            const opciones = Array.from(lista.querySelectorAll('.cliente-opcion'));
            let activa = -1;

            const normalizar = (t) => t.normalize('NFD').replace(/[̀-ͯ]/g, '').toLowerCase().trim();
            const visibles = () => opciones.filter((o) => o.style.display !== 'none');

            const abrir = () => { lista.classList.remove('hidden'); texto.setAttribute('aria-expanded', 'true'); };
            const cerrar = () => { lista.classList.add('hidden'); texto.setAttribute('aria-expanded', 'false'); marcar(-1); };

            const marcar = (i) => {
                const vis = visibles();
                opciones.forEach((o) => o.classList.remove('bg-white/10'));
                activa = vis.length ? Math.max(-1, Math.min(i, vis.length - 1)) : -1;
                if (activa >= 0) {
                    vis[activa].classList.add('bg-white/10');
                    vis[activa].scrollIntoView({ block: 'nearest' });
                }
            };

            const filtrar = () => {
                const palabras = normalizar(texto.value).split(/\s+/).filter(Boolean);
                let n = 0;
                opciones.forEach((o) => {
                    const ok = palabras.every((p) => o.dataset.buscar.includes(p));
                    o.style.display = ok ? '' : 'none';
                    if (ok) n++;
                });
                sinResultados.classList.toggle('hidden', n > 0);
                marcar(palabras.length ? 0 : -1);
            };

            const elegir = (opcion) => {
                oculto.value = opcion.dataset.id;
                texto.value = opcion.dataset.etiqueta;
                limpiar.classList.remove('hidden');
                aviso.classList.add('hidden');
                cerrar();
            };

            texto.addEventListener('input', () => {
                oculto.value = '';  // al escribir se suelta el cliente elegido
                limpiar.classList.toggle('hidden', texto.value === '');
                filtrar();
                abrir();
            });
            texto.addEventListener('focus', () => {
                if (!oculto.value) { filtrar(); abrir(); } else { texto.select(); }
            });
            texto.addEventListener('keydown', (e) => {
                if (e.key === 'ArrowDown') { e.preventDefault(); abrir(); marcar(activa + 1); }
                else if (e.key === 'ArrowUp') { e.preventDefault(); marcar(activa - 1); }
                else if (e.key === 'Enter' && !lista.classList.contains('hidden')) {
                    e.preventDefault();  // no enviar el formulario al elegir
                    const vis = visibles();
                    if (vis[activa] || vis.length === 1) elegir(vis[activa] || vis[0]);
                } else if (e.key === 'Escape') { cerrar(); }
            });

            // mousedown en vez de click: se elige antes de que el campo pierda el foco
            lista.addEventListener('mousedown', (e) => {
                const opcion = e.target.closest('.cliente-opcion');
                if (opcion) { e.preventDefault(); elegir(opcion); }
            });
            document.addEventListener('click', (e) => { if (!combo.contains(e.target)) cerrar(); });

            limpiar.addEventListener('click', () => {
                oculto.value = '';
                texto.value = '';
                limpiar.classList.add('hidden');
                filtrar();
                texto.focus();
            });

            document.getElementById('venta-form').addEventListener('submit', (e) => {
                if (!oculto.value) {
                    e.preventDefault();
                    aviso.classList.remove('hidden');
                    texto.focus();
                }
            });
        })();
    </script>
@endpush
