<?php

namespace App\Enums;

enum ActionStatus: string
{
    case AutoApproved = 'AUTO_APPROVED';
    case PendingApproval = 'PENDING_APPROVAL';
    case Approved = 'APPROVED';
    case Rejected = 'REJECTED';
    case Delivered = 'DELIVERED';
    case FailedDlq = 'FAILED_DLQ';

    public function canDispatchWebhook(): bool
    {
        return in_array($this, [self::AutoApproved, self::Approved], true);
    }

    public function isTerminal(): bool
    {
        return in_array($this, [self::Rejected, self::Delivered], true);
    }
}
