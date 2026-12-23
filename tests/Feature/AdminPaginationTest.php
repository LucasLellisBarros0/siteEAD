<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Meeting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * The admin area reuses the legacy admin.css, not Tailwind — Laravel's
 * default pagination view ("pagination::tailwind") renders unstyled there,
 * which made its arrow <svg> (classes w-5/h-5, meaningless without Tailwind)
 * show up at native size. See App\Providers\DomainServiceProvider::boot().
 */
class AdminPaginationTest extends TestCase
{
    use RefreshDatabase;

    public function test_meetings_panel_pagination_does_not_use_the_tailwind_view(): void
    {
        $this->actingAs(User::factory()->create());

        Meeting::factory()->count(25)->create();

        $html = Livewire::test(\App\Livewire\Admin\Zoom\MeetingsPanel::class)->html();

        $this->assertStringNotContainsString('w-5 h-5', $html);
        $this->assertStringContainsString('admin-pagination', $html);
    }

    public function test_pagination_controls_are_livewire_actions_not_relative_links(): void
    {
        $this->actingAs(User::factory()->create());

        Meeting::factory()->count(45)->create();

        $component = Livewire::test(\App\Livewire\Admin\Zoom\MeetingsPanel::class)->call('gotoPage', 2);
        $html = $component->html();

        $this->assertStringContainsString("wire:click=\"nextPage('page')\"", $html);
        $this->assertStringNotContainsString('?page=', $html);
    }
}
