<?php

namespace App\Policies;

use App\Enums\ActionStatus;
use App\Models\ActionRequest;
use App\Models\User;

class ActionRequestPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->is_approver;
    }

    public function view(User $user, ActionRequest $actionRequest): bool
    {
        return $user->is_approver;
    }

    public function approve(User $user, ActionRequest $actionRequest): bool
    {
        return $user->is_approver
            && $actionRequest->status === ActionStatus::PendingApproval
            && $user->canApproveAmount($actionRequest->amount());
    }

    public function reject(User $user, ActionRequest $actionRequest): bool
    {
        return $user->is_approver
            && $actionRequest->status === ActionStatus::PendingApproval;
    }

    public function retryDeadLetter(User $user, ActionRequest $actionRequest): bool
    {
        return $user->is_approver
            && $actionRequest->status === ActionStatus::FailedDlq;
    }
}
