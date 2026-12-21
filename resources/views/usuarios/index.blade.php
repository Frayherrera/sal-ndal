@extends('layouts.app')

@section('title', 'Usuarios')

@section('content')
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-8 animate-fade-in">
        <div>
            <h1 class="text-3xl font-bold text-white mb-2">Usuarios</h1>
            <p class="text-white/60">Administradores y vendedores. Los vendedores solo ven su módulo de ventas, abonos y cartera.</p>
        </div>
        <a href="{{ route('usuarios.create') }}"
           class="flex items-center gap-2 bg-gradient-to-r from-blue-500 to-purple-600 text-white px-4 py-2.5 rounded-xl font-semibold hover:from-blue-600 hover:to-purple-700 transition-all shadow-lg shadow-blue-500/30 w-fit">
            <i class="fas fa-user-plus"></i>
            <span>Nuevo usuario</span>
        </a>
    </div>

    @error('rol')
        <div class="glass-card rounded-xl p-4 mb-6 border border-red-500/30 bg-red-500/10 text-sm text-red-200">{{ $message }}</div>
    @enderror

    <div class="glass-card rounded-2xl p-2 animate-delay-100 overflow-x-auto">
        <table class="w-full text-sm">
            <thead>
                <tr class="text-left text-white/50 border-b border-white/10">
                    <th class="p-4">Nombre</th>
                    <th class="p-4 hidden md:table-cell">Correo</th>
                    <th class="p-4">Rol</th>
                    <th class="p-4 text-right hidden sm:table-cell">Ventas</th>
                    <th class="p-4 text-right">Acciones</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($usuarios as $u)
                    <tr class="border-b border-white/5 hover:bg-white/5 transition-colors {{ $u->activo ? '' : 'opacity-60' }}">
                        <td class="p-4">
                            <span class="text-white font-medium">{{ $u->name }}</span>
                            @if ($u->is(auth()->user()))
                                <span class="text-xs text-white/40">(tú)</span>
                            @endif
                            <span class="block md:hidden text-xs text-white/50 mt-0.5">{{ $u->email }}</span>
                            @unless ($u->activo)
                                <span class="inline-block mt-1 px-2 py-0.5 rounded-full text-xs bg-white/10 text-white/50">Inactivo</span>
                            @endunless
                        </td>
                        <td class="p-4 text-white/60 hidden md:table-cell">{{ $u->email }}</td>
                        <td class="p-4">
                            <span class="px-2.5 py-0.5 rounded-full text-xs {{ $u->esVendedor() ? 'bg-purple-500/20 text-purple-300' : 'bg-blue-500/20 text-blue-300' }}">
                                {{ $u->rolNombre() }}
                            </span>
                        </td>
                        <td class="p-4 text-right text-white/60 hidden sm:table-cell">{{ $u->ventas_count }}</td>
                        <td class="p-4">
                            <div class="flex items-center justify-end gap-2">
                                <a href="{{ route('usuarios.edit', $u) }}"
                                   class="w-9 h-9 inline-flex items-center justify-center rounded-lg glass text-white/60 hover:text-white transition-colors"
                                   title="Editar">
                                    <i class="fas fa-pen text-sm"></i>
                                </a>
                                @unless ($u->is(auth()->user()))
                                    <form method="POST" action="{{ route('usuarios.toggle', $u) }}"
                                          onsubmit="return confirm('{{ $u->activo ? '¿Desactivar a '.e($u->name).'? Ya no podrá entrar.' : '¿Activar a '.e($u->name).'?' }}')">
                                        @csrf
                                        <button type="submit"
                                                class="w-9 h-9 inline-flex items-center justify-center rounded-lg glass transition-colors {{ $u->activo ? 'text-red-300 hover:text-red-200 hover:bg-red-500/10' : 'text-green-300 hover:text-green-200' }}"
                                                title="{{ $u->activo ? 'Desactivar' : 'Activar' }}">
                                            <i class="fas {{ $u->activo ? 'fa-user-slash' : 'fa-user-check' }} text-sm"></i>
                                        </button>
                                    </form>
                                @endunless
                            </div>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
@endsection
