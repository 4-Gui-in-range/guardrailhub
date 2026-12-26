<?php

namespace App\Services;

use App\Models\Tenant;
use Illuminate\Support\Facades\Redis;
use Symfony\Component\HttpKernel\Exception\TooManyRequestsHttpException;

class TenantUsageLimiter
{
    private const RESERVATION_CENTS = 1;

    public function assertAllowed(Tenant $tenant): void
    {
        $this->assertRateLimit($tenant);
        $this->reserveBudget($tenant);
    }

    public function currentSpendCents(Tenant $tenant): int
    {
        return (int) Redis::get($this->budgetKey($tenant));
    }

    public function settleReservedSpend(Tenant $tenant, int $actualCents): void
    {
        $delta = $actualCents - self::RESERVATION_CENTS;

        if ($delta === 0) {
            return;
        }

        $key = $this->budgetKey($tenant);
        Redis::incrby($key, $delta);
        Redis::expire($key, 60 * 60 * 24 * 40);
    }

    public function releaseReservation(Tenant $tenant): void
    {
        $key = $this->budgetKey($tenant);
        $current = (int) Redis::get($key);

        if ($current <= 0) {
            return;
        }

        Redis::decrby($key, min(self::RESERVATION_CENTS, $current));
    }

    private function assertRateLimit(Tenant $tenant): void
    {
        $key = 'ratelimit:'.$tenant->id.':'.now()->format('YmdHi');
        $hits = (int) Redis::incr($key);

        if ($hits === 1) {
            Redis::expire($key, 60);
        }

        if ($hits > $tenant->rate_limit_rpm) {
            throw new TooManyRequestsHttpException(60, 'Limite de requisições excedido.');
        }
    }

    private function reserveBudget(Tenant $tenant): void
    {
        $reserved = (int) Redis::eval(
            <<<'LUA'
                local current = tonumber(redis.call('GET', KEYS[1]) or '0')
                local budget = tonumber(ARGV[1])

                if current >= budget then
                    return 0
                end

                redis.call('INCRBY', KEYS[1], ARGV[2])
                redis.call('EXPIRE', KEYS[1], ARGV[3])

                return 1
            LUA,
            1,
            $this->budgetKey($tenant),
            $tenant->monthly_budget_cents,
            self::RESERVATION_CENTS,
            60 * 60 * 24 * 40,
        );

        if ($reserved !== 1) {
            throw new TooManyRequestsHttpException(null, 'Orçamento mensal esgotado.');
        }
    }

    private function budgetKey(Tenant $tenant): string
    {
        return 'budget:'.$tenant->id.':'.now()->format('Y-m');
    }
}
