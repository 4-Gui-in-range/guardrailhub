@extends('panel.layout')

@section('title', 'Ação #'.$actionRequest->id)

@section('content')
    <div class="mb-6">
        <a href="{{ request('from') === 'dlq' ? route('panel.dlq.index') : route('panel.actions.index') }}" class="inline-flex cursor-pointer items-center gap-2 rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-sm font-medium text-slate-700 hover:border-slate-400 hover:bg-slate-100 hover:text-slate-900">
            <svg class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                <path fill-rule="evenodd" d="M17 10a.75.75 0 0 1-.75.75H5.612l4.158 3.96a.75.75 0 1 1-1.04 1.08l-5.5-5.25a.75.75 0 0 1 0-1.08l5.5-5.25a.75.75 0 1 1 1.04 1.08L5.612 9.25H16.25A.75.75 0 0 1 17 10Z" clip-rule="evenodd" />
            </svg>
            Voltar
        </a>
        <div class="mt-3 flex flex-wrap items-center gap-3">
            <h1 class="text-xl font-semibold tracking-tight text-slate-900">Ação <span class="font-mono">#{{ $actionRequest->id }}</span></h1>
            <x-panel.badge :value="$actionRequest->status->value" />
            <x-panel.badge :value="$actionRequest->risk_level->value" />
        </div>
        <p class="mt-1 text-sm text-slate-500">{{ $actionRequest->agent->name }} · {{ $actionRequest->action_type }}</p>
    </div>

    <div class="grid gap-6 lg:grid-cols-3">
        <div class="space-y-6 lg:col-span-2">
            <section class="rounded-lg border border-slate-200 bg-white p-6">
                <h2 class="text-sm font-medium text-slate-900">Contexto</h2>
                <dl class="mt-4 grid gap-4 sm:grid-cols-2">
                    <div>
                        <dt class="text-xs uppercase tracking-wider text-slate-500">Tipo</dt>
                        <dd class="mt-1 font-mono text-sm text-slate-900">{{ $actionRequest->action_type }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs uppercase tracking-wider text-slate-500">Valor</dt>
                        <dd class="mt-1 font-mono text-sm text-slate-900">
                            {{ $actionRequest->formattedAmount() ?? '—' }}
                        </dd>
                    </div>
                    <div>
                        <dt class="text-xs uppercase tracking-wider text-slate-500">Idempotency-Key</dt>
                        <dd class="mt-1 break-all font-mono text-sm text-slate-900">{{ $actionRequest->idempotency_key }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs uppercase tracking-wider text-slate-500">Expira em</dt>
                        <dd class="mt-1 font-mono text-sm text-slate-900">{{ $actionRequest->expires_at }}</dd>
                    </div>
                    <div class="sm:col-span-2">
                        <dt class="text-xs uppercase tracking-wider text-slate-500">Callback</dt>
                        <dd class="mt-1 break-all font-mono text-sm text-slate-900">{{ $actionRequest->callback_url }}</dd>
                    </div>
                    <div class="sm:col-span-2">
                        <dt class="text-xs uppercase tracking-wider text-slate-500">Motivo da IA</dt>
                        <dd class="mt-1 text-sm leading-6 text-slate-700">{{ $actionRequest->ai_reasoning }}</dd>
                    </div>
                    @if ($actionRequest->rejection_reason)
                        <div class="sm:col-span-2">
                            <dt class="text-xs uppercase tracking-wider text-slate-500">Justificativa</dt>
                            <dd class="mt-1 text-sm leading-6 text-slate-700">{{ $actionRequest->rejection_reason }}</dd>
                        </div>
                    @endif
                </dl>
            </section>

            <section class="rounded-lg border border-slate-200 bg-white p-6">
                <h2 class="text-sm font-medium text-slate-900">Payload</h2>
                <pre class="mt-4 overflow-x-auto rounded-lg border border-slate-200 bg-slate-50 p-4 font-mono text-xs leading-6 text-slate-700">{{ json_encode($actionRequest->payload_json, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</pre>
            </section>

            <section class="overflow-hidden rounded-lg border border-slate-200 bg-white">
                <div class="border-b border-slate-200 px-6 py-4">
                    <h2 class="text-sm font-medium text-slate-900">Auditoria</h2>
                </div>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-100">
                        <thead class="bg-slate-50/50">
                            <tr>
                                <th class="px-5 py-3 text-left text-xs font-medium uppercase tracking-wider text-slate-500">Quando</th>
                                <th class="px-5 py-3 text-left text-xs font-medium uppercase tracking-wider text-slate-500">Ator</th>
                                <th class="px-5 py-3 text-left text-xs font-medium uppercase tracking-wider text-slate-500">Evento</th>
                                <th class="px-5 py-3 text-left text-xs font-medium uppercase tracking-wider text-slate-500">IP</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse ($actionRequest->auditLogs as $log)
                                <tr class="hover:bg-slate-50">
                                    <td class="px-5 py-3.5 font-mono text-sm text-slate-500">{{ $log->created_at }}</td>
                                    <td class="px-5 py-3.5 text-sm text-slate-700">{{ $log->actor_type->value }} <span class="font-mono text-slate-500">{{ $log->actor_id }}</span></td>
                                    <td class="px-5 py-3.5 font-mono text-sm text-slate-700">{{ $log->event }}</td>
                                    <td class="px-5 py-3.5 font-mono text-sm text-slate-500">{{ $log->ip_address }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="px-5 py-10 text-center text-sm text-slate-500">Nenhum evento registrado.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>
        </div>

        <aside class="space-y-4">
            @can('approve', $actionRequest)
                <form method="POST" action="{{ route('panel.actions.approve', $actionRequest) }}" class="rounded-lg border border-slate-200 bg-white p-5">
                    @csrf
                    <h2 class="text-sm font-medium text-slate-900">Aprovar</h2>
                    <p class="mt-1 text-sm text-slate-500">Libera a execução e dispara o webhook assinado.</p>
                    <button type="submit" class="mt-4 w-full cursor-pointer rounded-lg bg-slate-900 px-3 py-2 text-sm font-medium text-white hover:bg-slate-800">
                        Aprovar
                    </button>
                </form>
            @endcan

            @can('reject', $actionRequest)
                <form method="POST" action="{{ route('panel.actions.reject', $actionRequest) }}" class="rounded-lg border border-slate-200 bg-white p-5">
                    @csrf
                    <h2 class="text-sm font-medium text-slate-900">Rejeitar</h2>
                    <p class="mt-1 text-sm text-slate-500">A justificativa é obrigatória e fica no histórico.</p>
                    <label for="reason" class="mt-4 mb-1.5 block text-sm font-medium text-slate-700">Justificativa da rejeição</label>
                    <textarea id="reason" name="reason" required rows="4"
                              class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm text-slate-900 outline-none focus:border-slate-400">{{ old('reason') }}</textarea>
                    @error('reason')
                        <p class="mt-1.5 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                    <button type="submit" class="mt-4 w-full cursor-pointer rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm font-medium text-slate-700 hover:border-slate-400 hover:bg-slate-100 hover:text-slate-900">
                        Rejeitar
                    </button>
                </form>
            @endcan
        </aside>
    </div>
@endsection
