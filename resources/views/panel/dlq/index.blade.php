@extends('panel.layout')

@section('title', 'DLQ')

@section('content')
    <div class="mb-6">
        <h1 class="text-xl font-semibold tracking-tight text-slate-900">Dead-letter queue</h1>
        <p class="mt-1 text-sm text-slate-500">Reprocesse entregas que esgotaram as tentativas de webhook.</p>
    </div>

    <div class="overflow-hidden rounded-lg border border-slate-200 bg-white">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-100">
                <thead class="bg-slate-50/50">
                    <tr>
                        <th class="px-5 py-3 text-left text-xs font-medium uppercase tracking-wider text-slate-500">Entrega</th>
                        <th class="px-5 py-3 text-left text-xs font-medium uppercase tracking-wider text-slate-500">Ação</th>
                        <th class="px-5 py-3 text-left text-xs font-medium uppercase tracking-wider text-slate-500">Tentativas</th>
                        <th class="px-5 py-3 text-left text-xs font-medium uppercase tracking-wider text-slate-500">Erro</th>
                        <th class="px-5 py-3"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($deliveries as $delivery)
                        <tr class="hover:bg-slate-50">
                            <td class="px-5 py-3.5 font-mono text-sm text-slate-500">#{{ $delivery->id }}</td>
                            <td class="px-5 py-3.5 text-sm">
                                <a href="{{ route('panel.actions.show', ['actionRequest' => $delivery->actionRequest, 'from' => 'dlq']) }}" class="font-medium text-slate-900 hover:underline">
                                    #{{ $delivery->action_request_id }}
                                </a>
                                <span class="ml-2 font-mono text-slate-500">{{ $delivery->actionRequest->action_type }}</span>
                            </td>
                            <td class="px-5 py-3.5 font-mono text-sm text-slate-700">{{ $delivery->attempts }}</td>
                            <td class="px-5 py-3.5 text-sm text-slate-500">{{ $delivery->last_error ?: '—' }}</td>
                            <td class="px-5 py-3.5 text-right">
                                <form method="POST" action="{{ route('panel.dlq.retry', $delivery) }}">
                                    @csrf
                                    <button type="submit" class="rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-sm font-medium text-slate-700 hover:bg-slate-50">
                                        Reprocessar
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-5 py-16 text-center text-sm text-slate-500">
                                Nenhuma entrega na DLQ.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @if ($deliveries->hasPages())
        <div class="mt-4">
            {{ $deliveries->links() }}
        </div>
    @endif
@endsection
