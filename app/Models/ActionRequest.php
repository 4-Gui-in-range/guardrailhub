<?php

namespace App\Models;

use App\Enums\ActionStatus;
use App\Enums\RiskLevel;
use Database\Factories\ActionRequestFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'agent_id',
    'idempotency_key',
    'action_type',
    'payload_json',
    'ai_reasoning',
    'risk_level',
    'status',
    'callback_url',
    'decided_by',
    'decided_at',
    'expires_at',
    'rejection_reason',
])]
class ActionRequest extends Model
{
    /** @use HasFactory<ActionRequestFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'payload_json' => 'array',
            'risk_level' => RiskLevel::class,
            'status' => ActionStatus::class,
            'decided_at' => 'datetime',
            'expires_at' => 'datetime',
        ];
    }

    public function agent(): BelongsTo
    {
        return $this->belongsTo(Agent::class);
    }

    public function decidedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'decided_by');
    }

    public function webhookDeliveries(): HasMany
    {
        return $this->hasMany(WebhookDelivery::class);
    }

    public function auditLogs(): HasMany
    {
        return $this->hasMany(AuditLog::class);
    }

    public function amount(): ?string
    {
        $amount = $this->payload_json['amount'] ?? null;

        return $amount === null ? null : (string) $amount;
    }

    public function formattedAmount(): ?string
    {
        $amount = $this->amount();

        if ($amount === null || ! is_numeric($amount)) {
            return null;
        }

        return 'R$ '.number_format((float) $amount, 2, ',', '.');
    }

    public function isExpired(): bool
    {
        return $this->expires_at !== null && $this->expires_at->isPast();
    }
}
