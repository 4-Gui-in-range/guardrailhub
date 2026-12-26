<?php

namespace App\Models;

use App\Enums\LlmProvider;
use Database\Factories\ProviderConfigFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['tenant_id', 'priority', 'provider', 'model', 'timeout_ms'])]
class ProviderConfig extends Model
{
    /** @use HasFactory<ProviderConfigFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'priority' => 'integer',
            'provider' => LlmProvider::class,
            'timeout_ms' => 'integer',
        ];
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }
}
