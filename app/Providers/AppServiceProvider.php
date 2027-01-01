<?php

namespace App\Providers;

use App\Models\Absence;
use App\Models\Institution;
use App\Models\Task;
use App\Models\User;
use App\Models\WorkSession;
use App\Models\WorkSite;
use App\Notifications\FilamentResetPasswordNotification;
use App\Observers\ActivityObserver;
use Filament\Auth\Notifications\ResetPassword as FilamentResetPasswordNotificationContract;
use Illuminate\Http\Request;
use Illuminate\Session\Middleware\AuthenticateSession;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password as PasswordRule;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(
            FilamentResetPasswordNotificationContract::class,
            FilamentResetPasswordNotification::class,
        );
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        PasswordRule::defaults(function (): PasswordRule {
            $rule = PasswordRule::min(8);

            if ($this->app->isProduction()) {
                $rule->mixedCase()->numbers()->symbols();
            }

            return $rule;
        });

        AuthenticateSession::redirectUsing(
            fn (Request $request): string => $request->is('admin', 'admin/*')
                ? route('filament.admin.auth.login')
                : route('login'),
        );

        User::observe(ActivityObserver::class);
        Institution::observe(ActivityObserver::class);
        WorkSession::observe(ActivityObserver::class);
        WorkSite::observe(ActivityObserver::class);
        Absence::observe(ActivityObserver::class);
        Task::observe(ActivityObserver::class);
    }
}
