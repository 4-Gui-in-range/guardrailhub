<?php

namespace App\Actions;

use App\Enums\ActionStatus;
use App\Enums\ActorType;
use App\Jobs\DispatchSignedWebhookJob;
use App\Models\ActionRequest;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ApproveActionRequest
{
    public function __construct(private AuditLogger $auditLogger) {}

    public function handle(ActionRequest $actionRequest, User $approver, ?string $ipAddress = null): ActionRequest
    {
        $approved = DB::transaction(function () use ($actionRequest, $approver, $ipAddress) {
            $locked = ActionRequest::query()->whereKey($actionRequest->id)->lockForUpdate()->firstOrFail();

            if ($locked->status !== ActionStatus::PendingApproval) {
                throw ValidationException::withMessages([
                    'status' => 'Somente ações pendentes podem ser aprovadas.',
                ]);
            }

            if ($locked->isExpired()) {
                throw ValidationException::withMessages([
                    'status' => 'O prazo de aprovação desta ação expirou.',
                ]);
            }

            $locked->update([
                'status' => ActionStatus::Approved,
                'decided_by' => $approver->id,
                'decided_at' => now(),
            ]);

            $this->auditLogger->record(
                $locked,
                ActorType::Human,
                $approver->id,
                'action.approved',
                $this->auditLogger->snapshot($locked->fresh()),
                $ipAddress,
            );

            return $locked->fresh();
        });

        DispatchSignedWebhookJob::dispatch($approved)->afterCommit();

        return $approved->fresh();
    }
}
