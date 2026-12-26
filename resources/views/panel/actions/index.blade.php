@extends('panel.layout')

@section('title', 'Ações')

@php
    $currentFilter = request('status', 'PENDING_APPROVAL');
    $filters = [
        'PENDING_APPROVAL' => 'Pendentes',
        'APPROVED' => 'Aprovadas',
        'REJECTED' => 'Rejeitadas',
        'all' => 'Todas',
    ];
@endphp

@section('content')
    <div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <h1 class="text-xl font-semibold tracking-tight text-slate-900">Fila de aprovação</h1>
            <p class="mt-1 text-sm text-slate-500">Revise ações de alto risco antes da execução.</p>
        </div>

        <div class="flex flex-wrap gap-1 rounded-lg border border-slate-200 bg-white p-1">
            @foreach ($filters as $value => $label)
                <a href="{{ route('panel.actions.index', ['status' => $value]) }}"
                   class="rounded-md px-3 py-1.5 text-sm {{ $currentFilter === $value ? 'bg-slate-100 font-medium text-slate-900' : 'text-slate-500 hover:text-slate-900' }}">
                    {{ $label }}
                </a>
            @endforeach
        </div>
    </div>

    <div class="overflow-hidden rounded-lg border border-slate-200 bg-white">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-100">
                <thead class="bg-slate-50/50">
                    <tr>
                        <th class="px-5 py-3 text-left text-xs font-medium uppercase tracking-wider text-slate-500">ID</th>
                        <th class="px-5 py-3 text-left text-xs font-medium uppercase tracking-wider text-slate-500">Agente</th>
                        <th class="px-5 py-3 text-left text-xs font-medium uppercase tracking-wider text-slate-500">Tipo</th>
                        <th class="px-5 py-3 text-left text-xs font-medium uppercase tracking-wider text-slate-500">Valor</th>
                        <th class="px-5 py-3 text-left text-xs font-medium uppercase tracking-wider text-slate-500">Risco</th>
                        <th class="px-5 py-3 text-left text-xs font-medium uppercase tracking-wider text-slate-500">Status</th>
                        <th class="px-5 py-3"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($actions as $action)
                        <tr class="hover:bg-slate-50">
                            <td class="px-5 py-3.5 font-mono text-sm text-slate-500">#{{ $action->id }}</td>
                            <td class="px-5 py-3.5 text-sm text-slate-900">{{ $action->agent->name }}</td>
                            <td class="px-5 py-3.5 font-mono text-sm text-slate-700">{{ $action->action_type }}</td>
                            <td class="px-5 py-3.5 font-mono text-sm text-slate-900">
                                {{ $action->amount() !== null ? 'R$ '.$action->amount() : '—' }}
                            </td>
                            <td class="px-5 py-3.5">
                                <x-panel.badge :value="$action->risk_level->value" />
                            </td>
                            <td class="px-5 py-3.5">
                                <x-panel.badge :value="$action->status->value" />
                            </td>
                            <td class="px-5 py-3.5 text-right">
                                <a href="{{ route('panel.actions.show', $action) }}" class="text-sm font-medium text-slate-700 hover:text-slate-900">
                                    Abrir
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-5 py-16 text-center text-sm text-slate-500">
                                Nenhuma ação neste filtro.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @if ($actions->hasPages())
        <div class="mt-4">
            {{ $actions->links() }}
        </div>
    @endif
@endsection
