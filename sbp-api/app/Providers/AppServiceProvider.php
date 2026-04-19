<?php

namespace App\Providers;

use App\Domain\DailyReport\Models\DailyReport;
use App\Domain\Finance\Models\JournalEntry;
use App\Domain\Master\Models\Material;
use App\Domain\Master\Models\Project;
use App\Domain\Master\Models\Vendor;
use App\Domain\RAP\Models\RAPHeader;
use App\Models\Sanctum\PersonalAccessToken;
use App\Models\Team;
use App\Models\User;
use App\Observers\AuditObserver;
use App\Observers\DailyReportObserver;
use App\Observers\JournalEntryObserver;
use App\Observers\ProjectObserver;
use App\Policies\ProjectPolicy;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Laravel\Sanctum\Sanctum;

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
        Sanctum::usePersonalAccessTokenModel(PersonalAccessToken::class);

        // Super admin always bypasses ability checks, including permission middleware.
        Gate::before(function (User $user): ?bool {
            return $user->hasRole('super_admin') ? true : null;
        });

        // Team-based permission gates
        Gate::define('team.view', function (User $user, Team $team): bool {
            // Admins can view all teams
            if ($user->hasRole(['super_admin', 'admin'])) {
                return true;
            }

            // Team members can view their team
            return $user->isTeamMember($team);
        });

        Gate::define('team.manage', function (User $user, Team $team): bool {
            // Admins can manage all teams
            if ($user->hasRole(['super_admin', 'admin'])) {
                return true;
            }

            // Team leaders/admins can manage their team
            return $user->canManageTeam($team);
        });

        Gate::policy(Project::class, ProjectPolicy::class);

        // Register AuditObserver for automatic audit logging
        Project::observe(AuditObserver::class);
        DailyReport::observe(AuditObserver::class);
        JournalEntry::observe(AuditObserver::class);
        Vendor::observe(AuditObserver::class);
        Material::observe(AuditObserver::class);
        RAPHeader::observe(AuditObserver::class);

        // Register domain event observers for webhook system
        Project::observe(ProjectObserver::class);
        DailyReport::observe(DailyReportObserver::class);
        JournalEntry::observe(JournalEntryObserver::class);

        // Configure per-version API rate limiting
        $this->configureRateLimiting();
    }

    /**
     * Configure the per-version API rate limiters.
     */
    protected function configureRateLimiting(): void
    {
        // More restrictive for deprecated v1 API: 60 requests per minute
        RateLimiter::for('api_v1', function (Request $request) {
            return Limit::perMinute(60)
                ->by($request->user()?->id ?: $request->ip())
                ->response(function () {
                    return response()->json([
                        'message' => 'Too many requests to v1 API. Please migrate to v2.',
                        'retry_after' => 60,
                    ], 429);
                });
        });

        // Standard limit for v2 API: 120 requests per minute
        RateLimiter::for('api_v2', function (Request $request) {
            return Limit::perMinute(120)
                ->by($request->user()?->id ?: $request->ip());
        });
    }
}
