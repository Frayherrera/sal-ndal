@extends('layouts.app')

@section('title', 'Editar usuario')

@section('content')
    <div class="max-w-2xl mx-auto animate-fade-in">
        <div class="flex items-center gap-3 mb-6">
            <a href="{{ route('usuarios.index') }}" class="text-white/60 hover:text-white transition-colors">
                <i class="fas fa-arrow-left"></i>
            </a>
            <h1 class="text-2xl font-bold text-white">Editar usuario</h1>
        </div>

        <div class="glass rounded-2xl p-6 sm:p-8">
            <form method="POST" action="{{ route('usuarios.update', $usuario) }}">
                @csrf
                @method('PUT')
                @include('usuarios._form')
            </form>
        </div>
    </div>
@endsection
