<?php

namespace App\Providers;

use App\Mail\Transport\GmailApiTransport;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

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
        $this->configureDefaults();
        $this->configureAuthorization();
        $this->configureMailTransports();
    }

    /**
     * Gmail API transport for reviewers who signed in with Google.
     */
    protected function configureMailTransports(): void
    {
        Mail::extend('gmail_api', fn (array $config): GmailApiTransport => new GmailApiTransport(
            (string) $config['refresh_token'],
            (string) config('services.google.client_id'),
            (string) config('services.google.client_secret'),
        ));
    }

    /**
     * Define role based abilities.
     */
    protected function configureAuthorization(): void
    {
        Gate::define('manage-academic', fn (User $user): bool => $user->isAdmin());
        Gate::define('perform-reviews', fn (User $user): bool => $user->isAdmin() || $user->isReviewer());
        Gate::define('view-reports', fn (User $user): bool => $user->isAdmin() || $user->isReviewer() || $user->isCoordinator());
    }

    /**
     * Configure default behaviors for production-ready applications.
     */
    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);

        DB::prohibitDestructiveCommands(
            app()->isProduction(),
        );

        Password::defaults(fn (): ?Password => app()->isProduction()
            ? Password::min(12)
                ->mixedCase()
                ->letters()
                ->numbers()
                ->symbols()
                ->uncompromised()
            : null,
        );
    }
}
