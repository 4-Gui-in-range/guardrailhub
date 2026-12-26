@extends('panel.layout')

@section('title', 'Entrar')

@section('content')
    <div class="mx-auto w-full max-w-sm">
        <div class="mb-6">
            <h1 class="text-xl font-semibold tracking-tight text-slate-900">Entrar</h1>
            <p class="mt-1 text-sm text-slate-500">Acesse o painel para revisar ações pendentes.</p>
        </div>

        <div class="rounded-lg border border-slate-200 bg-white p-6">
            <form method="POST" action="{{ route('login.store') }}" class="space-y-4">
                @csrf

                <div>
                    <label for="email" class="mb-1.5 block text-sm font-medium text-slate-700">E-mail</label>
                    <input id="email" name="email" type="email" value="{{ old('email') }}" required
                           class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm text-slate-900 outline-none focus:border-slate-400">
                    @error('email')
                        <p class="mt-1.5 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="password" class="mb-1.5 block text-sm font-medium text-slate-700">Senha</label>
                    <input id="password" name="password" type="password" required
                           class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm text-slate-900 outline-none focus:border-slate-400">
                    @error('password')
                        <p class="mt-1.5 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <button type="submit" class="w-full rounded-lg bg-slate-900 px-3 py-2 text-sm font-medium text-white hover:bg-slate-800">
                    Entrar
                </button>
            </form>
        </div>
    </div>
@endsection
