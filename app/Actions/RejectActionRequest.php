<?php

namespace App\Actions;

use App\Enums\ActionStatus;
use App\Enums\ActorType;
use App\Models\ActionRequest;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class RejectActionRequest
{
    public function __construct(private AuditLogger $auditLogger) {}

    public function handle(ActionRequest $actionRequest, User $approver, string $reason, ?string $ipAddress = null): ActionRequest
    {
        return DB::transaction(function () use ($actionRequest, $approver, $reason, $ipAddress) {
            $locked = ActionRequest::query()->whereKey($actionRequest->id)->lockForUpdate()->firstOrFail();

            if ($locked->status !== ActionStatus::PendingApproval) {
                throw ValidationException::withMessages([
                    'status' => 'Somente ações pendentes podem ser rejeitadas.',
                ]);
            }

            $locked->update([
                'status' => ActionStatus::Rejected,
                'decided_by' => $approver->id,
                'decided_at' => now(),
                'rejection_reason' => $reason,
            ]);

            $this->auditLogger->record(
                $locked,
                ActorType::Human,
                $approver->id,
                'action.rejected',
                $this->auditLogger->snapshot($locked->fresh()),
                $ipAddress,
            );

            return $locked->fresh();
        });
    }
}
