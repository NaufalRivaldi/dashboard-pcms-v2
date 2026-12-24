<?php

namespace App\Providers;

use App\Enums\UserRole;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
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
        $this->configureGates();
        $this->configureRoutePatterns();
    }

    /**
     * Postgres reports an error for an id that is not a valid number, so those URLs do not match a route.
     */
    private function configureRoutePatterns(): void
    {
        Route::patterns(array_fill_keys(
            ['branch', 'education_level', 'passkey', 'payment', 'region', 'report', 'sub_region', 'subject', 'user'],
            '[0-9]{1,18}',
        ));
    }

    private function configureGates(): void
    {
        Gate::define('manage-master-data', fn (User $user): bool => $user->isAdmin());
        Gate::define('view-analysis', fn (User $user): bool => $user->role !== UserRole::BranchUser);
        Gate::define('compare-branches', fn (User $user): bool => in_array($user->role, [UserRole::Admin, UserRole::Owner], true));
        Gate::define('view-missing-reports', fn (User $user): bool => in_array($user->role, [UserRole::Admin, UserRole::Approver], true));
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
