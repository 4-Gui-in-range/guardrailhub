<?php

namespace App\Providers;

use App\Models\ActionRequest;
use App\Models\User;
use App\Policies\ActionRequestPolicy;
use App\View\Composers\PanelLayoutComposer;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Gate::policy(ActionRequest::class, ActionRequestPolicy::class);

        Gate::define('viewApiDocs', function (?User $user = null): bool {
            return app()->environment(['local', 'testing']) || ($user?->is_approver ?? false);
        });

        RateLimiter::for('actions', function (Request $request) {
            $agent = $request->attributes->get('agent');

            return Limit::perMinute((int) config('guardrail.rate_limit.actions_per_minute'))
                ->by(($agent?->id ?: 'guest').'|'.$request->ip());
        });

        RateLimiter::for('login', function (Request $request) {
            return Limit::perMinute((int) config('guardrail.rate_limit.login_per_minute'))
                ->by(Str::transliterate(Str::lower($request->string('email')).'|'.$request->ip()));
        });

        RateLimiter::for('api', function (Request $request) {
            return Limit::perMinute(60)->by($request->user()?->id ?: $request->ip());
        });

        View::composer('panel.layout', PanelLayoutComposer::class);
    }
}
