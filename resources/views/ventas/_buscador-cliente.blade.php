{{--
    Buscador de clientes para formularios de venta: el texto filtra la lista (sin tildes
    ni mayúsculas) y el id del cliente va en el campo oculto cliente_id.
    Requiere $clientes. Opcionales: $clienteId (cliente ya elegido; por defecto old('cliente_id'))
    y $urlNuevoCliente (enlace cuando no hay coincidencias). El contenedor del formulario
    debe quedar por encima de los paneles siguientes (p. ej. relative z-20) para que la lista se vea.
--}}
@php
    $clienteElegido = $clientes->firstWhere('id', (int) ($clienteId ?? old('cliente_id')));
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
        class="hidden absolute z-30 left-0 right-0 mt-2 max-h-72 overflow-y-auto rounded-xl menu-glass p-1">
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
            Ningún cliente coincide. <a href="{{ $urlNuevoCliente ?? route('clientes.create') }}" class="text-blue-300 hover:text-blue-200">Registrar cliente →</a>
        </li>
    </ul>
</div>
<p id="cliente-aviso" class="hidden text-red-400 text-xs mt-1">Elige un cliente de la lista.</p>

@push('scripts')
<script>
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

        texto.form.addEventListener('submit', (e) => {
            if (!oculto.value) {
                e.preventDefault();
                aviso.classList.remove('hidden');
                texto.focus();
            }
        });
    })();
</script>
@endpush
