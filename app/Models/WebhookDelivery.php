<?php

namespace App\Models;

use App\Enums\ActionStatus;
use Database\Factories\WebhookDeliveryFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'action_request_id',
    'http_status',
    'attempts',
    'response_body',
    'delivered_at',
    'last_error',
])]
class WebhookDelivery extends Model
{
    /** @use HasFactory<WebhookDeliveryFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'http_status' => 'integer',
            'attempts' => 'integer',
            'delivered_at' => 'datetime',
        ];
    }

    public function actionRequest(): BelongsTo
    {
        return $this->belongsTo(ActionRequest::class);
    }

    public function isDeadLetter(): bool
    {
        return $this->delivered_at === null
            && $this->actionRequest?->status === ActionStatus::FailedDlq;
    }
}
