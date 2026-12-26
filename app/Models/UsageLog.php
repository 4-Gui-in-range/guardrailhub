<?php

namespace App\Models;

use App\Enums\LlmProvider;
use Database\Factories\UsageLogFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'tenant_id',
    'provider',
    'model',
    'input_tokens',
    'output_tokens',
    'estimated_cost_cents',
    'latency_ms',
    'pii_redacted_count',
    'fallback_triggered',
])]
class UsageLog extends Model
{
    /** @use HasFactory<UsageLogFactory> */
    use HasFactory;

    public const UPDATED_AT = null;

    protected function casts(): array
    {
        return [
            'provider' => LlmProvider::class,
            'input_tokens' => 'integer',
            'output_tokens' => 'integer',
            'estimated_cost_cents' => 'integer',
            'latency_ms' => 'integer',
            'pii_redacted_count' => 'integer',
            'fallback_triggered' => 'boolean',
        ];
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }
}
