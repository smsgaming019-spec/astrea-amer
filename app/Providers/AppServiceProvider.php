<?php

namespace App\Providers;

use App\Models\User;
use App\Services\AuditLogger;
use App\Support\Tenancy\TenantContext;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;
use Laravel\Fortify\Events\TwoFactorAuthenticationConfirmed;
use Laravel\Fortify\Events\TwoFactorAuthenticationDisabled;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->scoped(TenantContext::class);
    }

    public function boot(): void
    {
        Password::defaults(fn () => Password::min(10)->letters()->mixedCase()->numbers());

        // Super Admin has full control. Everyone else goes through policies.
        Gate::before(fn (User $user) => $user->isSuperAdmin() ? true : null);

        Gate::define('business-permission', fn (User $user, string $key) => $user->hasBusinessPermission($key));

        RateLimiter::for('public', fn (Request $request) => Limit::perMinute(60)->by($request->ip()));
        RateLimiter::for('page', fn (Request $request) => Limit::perMinute(240)->by($request->ip()));
        RateLimiter::for('loyalty', fn (Request $request) => Limit::perMinute(40)->by('loyalty|'.$request->ip()));
        RateLimiter::for('loyalty-poll', fn (Request $request) => Limit::perMinute(30)->by('loyalty-poll|'.$request->ip().'|'.$request->session()?->getId()));
        RateLimiter::for('engagement', fn (Request $request) => Limit::perMinute(40)->by('engagement|'.$request->ip()));
        RateLimiter::for('engagement-post', fn (Request $request) => Limit::perMinute(6)->by('engagement-post|'.$request->ip()));
        RateLimiter::for('uploads', fn (Request $request) => Limit::perMinute(20)->by('uploads|'.$request->user()?->id));
        RateLimiter::for('admin', fn (Request $request) => Limit::perMinute(300)->by('admin|'.$request->user()?->id));

        \Illuminate\Support\Facades\View::composer('components.layouts.admin', function ($view) {
            $user = auth()->user();
            $view->with('navCounts', [
                'requests' => \App\Models\ActivationRequest::where('status', 'pending')->count(),
                'attention' => app(\App\Support\AdminAttention::class)->total(),
                'notifications' => $user?->unreadNotifications()->count() ?? 0,
            ]);
        });

        // Owner dashboard: business, unread count and the permanent plan bar (owner and billing.view staff only).
        \Illuminate\Support\Facades\View::composer('components.layouts.owner', function ($view) {
            $user = auth()->user();
            $business = $user->business()->first();
            $view->with([
                'ownerBusiness' => $business,
                'unreadCount' => $user->unreadNotifications()->count(),
                'plan' => $user->hasBusinessPermission('billing.view') ? app(\App\Support\PlanSummary::class)->for($business) : null,
            ]);
        });

        $audit = fn () => app(AuditLogger::class);

        Event::listen(Login::class, function (Login $e) use ($audit) {
            $e->user->forceFill([
                'last_login_at' => now(),
                'last_login_ip_hash' => AuditLogger::hash((string) request()->ip()),
            ])->saveQuietly();
            $audit()->log('auth.login', $e->user, actor: $e->user);
        });

        Event::listen(Failed::class, function (Failed $e) use ($audit) {
            $audit()->log('auth.login_failed', $e->user, after: ['email' => $e->credentials['email'] ?? null], actor: $e->user);
        });

        Event::listen(Logout::class, function (Logout $e) use ($audit) {
            if ($e->user) {
                $audit()->log('auth.logout', $e->user, actor: $e->user);
            }
        });

        Event::listen(PasswordReset::class, fn (PasswordReset $e) => $audit()->log('auth.password_reset', $e->user, actor: $e->user));
        Event::listen(TwoFactorAuthenticationConfirmed::class, fn ($e) => $audit()->log('auth.two_factor_enabled', $e->user, actor: $e->user));
        Event::listen(TwoFactorAuthenticationDisabled::class, fn ($e) => $audit()->log('auth.two_factor_disabled', $e->user, actor: $e->user));
    }
}
