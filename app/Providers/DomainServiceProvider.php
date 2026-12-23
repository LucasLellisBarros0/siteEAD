<?php

declare(strict_types=1);

namespace App\Providers;

use App\Domain\Cms\Repositories\EloquentSiteContentRepository;
use App\Domain\Cms\Repositories\SiteContentRepositoryInterface;
use App\Domain\Shared\Events\AuditableAction;
use App\Domain\Shared\Listeners\WriteAuditLog;
use App\Domain\Zoom\Repositories\EloquentMeetingRepository;
use App\Domain\Zoom\Repositories\MeetingRepositoryInterface;
use App\Domain\Zoom\Services\ZoomClient;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

/**
 * Binds every repository interface to its Eloquent implementation (DIP) and
 * wires cross-cutting domain events, so AppServiceProvider stays untouched
 * by domain concerns (SRP).
 */
class DomainServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(SiteContentRepositoryInterface::class, EloquentSiteContentRepository::class);
        $this->app->bind(MeetingRepositoryInterface::class, EloquentMeetingRepository::class);
        $this->app->singleton(ZoomClient::class, fn () => ZoomClient::fromConfig());
    }

    public function boot(): void
    {
        Event::listen(AuditableAction::class, WriteAuditLog::class);

        // Only 'admin' manages other users — 'editor' can use every other CMS screen.
        Gate::define('manage-users', fn ($user) => $user->role === 'admin');
        // Restore wipes and rewrites every CMS table — admin only too.
        Gate::define('manage-backups', fn ($user) => $user->role === 'admin');
        // Custom <head>/<body> HTML and CSS run on every public page — admin only.
        Gate::define('manage-custom-code', fn ($user) => $user->role === 'admin');
        // Audit log + cache clearing — operational/sensitive, admin only.
        Gate::define('manage-system', fn ($user) => $user->role === 'admin');

        // NB: every paginated admin screen uses Livewire's WithPagination, which
        // re-applies its own default view around each render — setting
        // Paginator::defaultView() here would have no effect on them. See
        // App\Livewire\Concerns\UsesAdminPaginationView instead.
    }
}
