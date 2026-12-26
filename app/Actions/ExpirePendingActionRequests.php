<?php

namespace App\Actions;

use App\Enums\ActionStatus;
use App\Enums\ActorType;
use App\Models\ActionRequest;
use App\Services\AuditLogger;
use Illuminate\Support\Facades\DB;

class ExpirePendingActionRequests
{
    public function __construct(private AuditLogger $auditLogger) {}

    public function handle(): int
    {
        $expired = 0;

        ActionRequest::query()
            ->where('status', ActionStatus::PendingApproval)
            ->whereNotNull('expires_at')
            ->where('expires_at', '<=', now())
            ->orderBy('id')
            ->chunkById(100, function ($actionRequests) use (&$expired): void {
                foreach ($actionRequests as $actionRequest) {
                    DB::transaction(function () use ($actionRequest, &$expired): void {
                        $locked = ActionRequest::query()->whereKey($actionRequest->id)->lockForUpdate()->first();

                        if ($locked === null || $locked->status !== ActionStatus::PendingApproval || ! $locked->isExpired()) {
                            return;
                        }

                        $locked->update([
                            'status' => ActionStatus::Rejected,
                            'decided_at' => now(),
                            'rejection_reason' => 'SLA expirado sem decisão humana.',
                        ]);

                        $this->auditLogger->record(
                            $locked,
                            ActorType::System,
                            null,
                            'action.expired',
                            $this->auditLogger->snapshot($locked->fresh()),
                        );

                        $expired++;
                    });
                }
            });

        return $expired;
    }
}
