{{-- Formulario de usuario. Requiere $usuario (nuevo o existente). --}}
@php $editando = $usuario->exists; @endphp

<div class="grid sm:grid-cols-2 gap-5">
    <div class="sm:col-span-2">
        <label for="name" class="block text-sm font-medium text-white/80 mb-2">Nombre *</label>
        <input type="text" id="name" name="name" value="{{ old('name', $usuario->name) }}" required maxlength="120"
               class="input-glass" placeholder="Ej: Carlos Pérez">
        @error('name') <p class="text-red-400 text-xs mt-1">{{ $message }}</p> @enderror
    </div>

    <div>
        <label for="email" class="block text-sm font-medium text-white/80 mb-2">Correo (usuario para entrar) *</label>
        <input type="email" id="email" name="email" value="{{ old('email', $usuario->email) }}" required
               autocomplete="off" class="input-glass" placeholder="vendedor@santini.co">
        @error('email') <p class="text-red-400 text-xs mt-1">{{ $message }}</p> @enderror
    </div>

    <div>
        <label for="rol" class="block text-sm font-medium text-white/80 mb-2">Rol *</label>
        <select id="rol" name="rol" class="input-glass bg-gray-900/60">
            @foreach (\App\Models\User::ROLES as $valor => $etiqueta)
                <option value="{{ $valor }}" @selected(old('rol', $usuario->rol) === $valor)>{{ $etiqueta }}</option>
            @endforeach
        </select>
        <p class="text-xs text-white/40 mt-1">El vendedor solo ve su módulo: ventas de contado y crédito, abonos a sus ventas, su cartera y crear clientes.</p>
        @error('rol') <p class="text-red-400 text-xs mt-1">{{ $message }}</p> @enderror
    </div>

    <div>
        <label for="password" class="block text-sm font-medium text-white/80 mb-2">
            Contraseña {{ $editando ? '' : '*' }}
        </label>
        <input type="password" id="password" name="password" {{ $editando ? '' : 'required' }} minlength="8"
               autocomplete="new-password" class="input-glass" placeholder="{{ $editando ? 'Déjala vacía para no cambiarla' : 'Mínimo 8 caracteres' }}">
        @error('password') <p class="text-red-400 text-xs mt-1">{{ $message }}</p> @enderror
    </div>

    <div>
        <label for="password_confirmation" class="block text-sm font-medium text-white/80 mb-2">Repetir contraseña</label>
        <input type="password" id="password_confirmation" name="password_confirmation" minlength="8"
               autocomplete="new-password" class="input-glass">
    </div>

    <div class="sm:col-span-2">
        <input type="hidden" name="activo" value="0">
        <label class="flex items-center gap-2 text-sm text-white/80 cursor-pointer select-none w-fit">
            <input type="checkbox" name="activo" value="1" class="w-4 h-4 accent-blue-500"
                   @checked(old('activo', $usuario->activo ? '1' : '0') === '1')>
            Activo (puede entrar al sistema)
        </label>
    </div>
</div>

<div class="mt-8 flex items-center gap-3">
    <button type="submit"
            class="flex items-center gap-2 bg-gradient-to-r from-blue-500 to-purple-600 text-white px-6 py-3 rounded-xl font-semibold hover:from-blue-600 hover:to-purple-700 transition-all shadow-lg shadow-blue-500/30">
        <i class="fas fa-save"></i>
        {{ $editando ? 'Guardar cambios' : 'Crear usuario' }}
    </button>
    <a href="{{ route('usuarios.index') }}" class="text-white/60 hover:text-white px-4 py-3 transition-colors text-sm">Cancelar</a>
</div>
