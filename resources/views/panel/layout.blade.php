<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    @auth
        <meta name="vapid-public-key" content="{{ $vapidPublicKey }}">
    @endauth
    <title>@yield('title', 'GuardrailHub')</title>
    @fonts
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-50 font-sans text-slate-900 antialiased">
    <header class="border-b border-slate-200 bg-white">
        <div class="mx-auto flex max-w-6xl flex-wrap items-center justify-between gap-x-4 gap-y-3 px-4 py-4 sm:px-6">
            <div class="flex min-w-0 flex-wrap items-center gap-4 sm:gap-8">
                <a href="{{ auth()->check() ? route('panel.actions.index') : route('login') }}" class="text-sm font-semibold tracking-tight text-slate-900">
                    GuardrailHub
                </a>
                @auth
                    <nav class="flex flex-wrap items-center gap-1">
                        <a href="{{ route('panel.actions.index') }}"
                           class="rounded-md px-3 py-1.5 text-sm {{ request()->routeIs('panel.actions.*') ? 'bg-slate-100 font-medium text-slate-900' : 'text-slate-500 hover:text-slate-900' }}">
                            Pendências
                        </a>
                        <a href="{{ route('panel.dlq.index') }}"
                           class="rounded-md px-3 py-1.5 text-sm {{ request()->routeIs('panel.dlq.*') ? 'bg-slate-100 font-medium text-slate-900' : 'text-slate-500 hover:text-slate-900' }}">
                            DLQ
                        </a>
                        <a href="{{ url('/docs/api') }}"
                           class="rounded-md px-1.5 py-1.5 text-sm text-slate-500 hover:text-slate-900 sm:px-3">
                            API
                        </a>
                    </nav>
                @endauth
            </div>
            @auth
                <div class="flex flex-wrap items-center gap-2">
                    <button type="button"
                            id="enable-webpush"
                            class="rounded-md px-3 py-1.5 text-sm text-slate-500 hover:bg-slate-50 hover:text-slate-900">
                        Ativar alertas
                    </button>
                    <details class="relative">
                        <summary class="cursor-pointer list-none rounded-md px-3 py-1.5 text-sm text-slate-500 hover:bg-slate-50 hover:text-slate-900">
                            Avisos
                            @if ($unreadNotifications->isNotEmpty())
                                <span class="ml-1 rounded-full bg-slate-900 px-1.5 py-0.5 text-xs text-white">{{ $unreadNotifications->count() }}</span>
                            @endif
                        </summary>
                        <div class="absolute right-0 z-10 mt-2 w-80 rounded-lg border border-slate-200 bg-white p-2 shadow-sm">
                            @forelse ($unreadNotifications as $notification)
                                <form method="POST" action="{{ route('panel.notifications.read', $notification->id) }}">
                                    @csrf
                                    <button type="submit" class="w-full rounded-md px-3 py-2 text-left text-sm text-slate-700 hover:bg-slate-50">
                                        {{ $notification->data['body'] ?? 'Nova ação pendente.' }}
                                    </button>
                                </form>
                            @empty
                                <p class="px-3 py-2 text-sm text-slate-500">Nenhum aviso novo.</p>
                            @endforelse
                            @if ($unreadNotifications->isNotEmpty())
                                <form method="POST" action="{{ route('panel.notifications.read-all') }}" class="border-t border-slate-100 pt-2">
                                    @csrf
                                    <button type="submit" class="w-full rounded-md px-3 py-2 text-left text-sm text-slate-500 hover:bg-slate-50 hover:text-slate-900">
                                        Marcar todos como lidos
                                    </button>
                                </form>
                            @endif
                        </div>
                    </details>
                    <form action="{{ route('panel.logout') }}" method="POST">
                        @csrf
                        <button type="submit" class="rounded-md px-3 py-1.5 text-sm text-slate-500 hover:bg-slate-50 hover:text-slate-900">
                            Sair
                        </button>
                    </form>
                </div>
            @endauth
        </div>
    </header>

    <main class="mx-auto max-w-6xl px-4 py-8 sm:px-6">
        @if (session('status'))
            <div class="mb-6 rounded-lg border border-slate-200 bg-white px-4 py-3 text-sm text-slate-700">
                {{ session('status') }}
            </div>
        @endif

        @yield('content')
    </main>
</body>
</html>
