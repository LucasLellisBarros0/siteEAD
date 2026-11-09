<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Domain\Cms\Repositories\SiteContentRepositoryInterface;
use App\Livewire\Admin\SiteContentEditor;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class IconPickerTest extends TestCase
{
    use RefreshDatabase;

    public function test_icons_are_served_locally_not_from_cdn(): void
    {
        $this->assertFileExists(public_path('vendor/bootstrap-icons/bootstrap-icons.min.css'));
        $this->assertFileExists(public_path('vendor/bootstrap-icons/fonts/bootstrap-icons.woff2'));
        $catalog = json_decode((string) file_get_contents(public_path('vendor/bootstrap-icons/icons.json')), true);
        $this->assertContains('telephone-fill', $catalog['icons']);
        $this->assertGreaterThan(1500, count($catalog['icons']));

        $this->get('/')->assertOk()
            ->assertSee('/vendor/bootstrap-icons/bootstrap-icons.min.css', false)
            ->assertDontSee('cdn.jsdelivr.net/npm/bootstrap-icons', false);

        $this->actingAs(User::factory()->create());
        $this->get(route('admin.content.edit'))->assertOk()
            ->assertDontSee('cdn.jsdelivr.net/npm/bootstrap-icons', false)
            ->assertSee('open-icon-picker', false)       // picker fields
            ->assertSee('function iconPicker', false);   // the shared modal
    }

    public function test_picked_icons_are_saved_and_rendered(): void
    {
        $this->actingAs(User::factory()->create());

        Livewire::test(SiteContentEditor::class)
            ->set('content.why_univag.cards.0.icon', 'bi-trophy-fill')
            ->set('content.site.top_links.0.icon', 'bi-telephone-fill')
            ->call('save')
            ->assertHasNoErrors();

        $repo = app(SiteContentRepositoryInterface::class);
        $this->assertSame('bi-trophy-fill', $repo->get('why_univag.cards.0.icon'));

        $this->get('/')->assertOk()
            ->assertSee('<i class="bi bi-trophy-fill" aria-hidden="true"></i>', false)
            ->assertSee('<i class="bi bi-telephone-fill" aria-hidden="true"></i>', false);

        // Legacy single-character icons still render as text.
        $repo->set('why_univag.cards.0.icon', '★');
        $this->get('/')->assertSee('<span class="feature-card__icon">★</span>', false);
    }
}
