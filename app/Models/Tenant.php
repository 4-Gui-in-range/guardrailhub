<?php

namespace App\Models;

use Database\Factories\TenantFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['name', 'api_key_hash', 'monthly_budget_cents', 'rate_limit_rpm', 'active'])]
#[Hidden(['api_key_hash'])]
class Tenant extends Model
{
    /** @use HasFactory<TenantFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'monthly_budget_cents' => 'integer',
            'rate_limit_rpm' => 'integer',
            'active' => 'boolean',
        ];
    }

    public function providerConfigs(): HasMany
    {
        return $this->hasMany(ProviderConfig::class)->orderBy('priority');
    }

    public function usageLogs(): HasMany
    {
        return $this->hasMany(UsageLog::class);
    }

    public static function hashApiKey(string $plainTextKey): string
    {
        return hash('sha256', $plainTextKey);
    }
}
