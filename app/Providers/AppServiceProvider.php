<?php

namespace App\Providers;

use App\Models\ArchiveYear;
use App\Models\PendingUpload;
use App\Models\User;
use App\Observers\AuditLogObserver;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\Vite;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        ArchiveYear::observe(AuditLogObserver::class);
        PendingUpload::observe(AuditLogObserver::class);
        User::observe(AuditLogObserver::class);

        Gate::before(function (User $user, string $ability): ?bool {
            return $user->hasRole('Super Admin') ? true : null;
        });

        Vite::prefetch(concurrency: 3);

        if ($this->app->environment('production') || env('FORCE_HTTPS', false)) {
            URL::forceScheme('https');
        }
    }
}
