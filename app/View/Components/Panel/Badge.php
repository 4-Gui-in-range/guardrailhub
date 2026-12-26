<?php

namespace App\View\Components\Panel;

use Closure;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;

class Badge extends Component
{
    public function __construct(public string $value) {}

    public function toneClasses(): string
    {
        return match ($this->value) {
            'PENDING_APPROVAL', 'HIGH' => 'bg-amber-50 text-amber-800',
            'APPROVED', 'AUTO_APPROVED', 'DELIVERED', 'LOW' => 'bg-emerald-50 text-emerald-800',
            'REJECTED', 'FAILED_DLQ' => 'bg-red-50 text-red-700',
            default => 'bg-slate-100 text-slate-600',
        };
    }

    public function render(): View|Closure|string
    {
        return view('components.panel.badge');
    }
}
