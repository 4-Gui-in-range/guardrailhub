<?php

namespace App\Console\Commands;

use App\Actions\ExpirePendingActionRequests;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('guardrail:expire-pending-actions')]
#[Description('Rejeita ações pendentes cujo SLA expirou')]
class ExpirePendingActionRequestsCommand extends Command
{
    public function handle(ExpirePendingActionRequests $expirePendingActionRequests): int
    {
        $expired = $expirePendingActionRequests->handle();

        $this->info("Ações expiradas: {$expired}");

        return self::SUCCESS;
    }
}
