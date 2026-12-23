<?php

declare(strict_types=1);

namespace App\Livewire\Concerns;

/**
 * Every admin Livewire component that paginates should use this alongside
 * `Livewire\WithPagination`. Livewire re-applies its own default pagination
 * view (`livewire::tailwind`) around every render — see
 * Livewire\Features\SupportPagination\SupportPagination::paginationView(),
 * which checks for these exact method names on the component — so setting
 * `Illuminate\Pagination\Paginator::defaultView()` globally in a service
 * provider has no effect here; it gets overridden per render.
 *
 * The admin area reuses the legacy admin.css, not Tailwind, so that default
 * view renders unstyled (its arrow <svg>, sized only by Tailwind's w-5/h-5
 * utility classes, shows up at native — huge — size). See resources/views/
 * pagination/admin.blade.php.
 */
trait UsesAdminPaginationView
{
    public function paginationView(): string
    {
        return 'pagination.admin';
    }

    public function paginationSimpleView(): string
    {
        return 'pagination.admin';
    }
}
