<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Domain\Cms\Repositories\EloquentSiteContentRepository;
use App\Domain\Cms\Repositories\SiteContentRepositoryInterface;
use App\Livewire\Admin\SiteContentEditor;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class SiteContentEditorTest extends TestCase
{
    use RefreshDatabase;

    public function test_lists_are_replaced_not_merged_with_defaults(): void
    {
        $merged = EloquentSiteContentRepository::mergeOverDefaults(
            ['site' => ['main_menu' => [['label' => 'A'], ['label' => 'B'], ['label' => 'C']], 'site_name' => 'X', 'new_key' => 1]],
            ['site' => ['main_menu' => [['label' => 'Só um']], 'site_name' => 'Y']],
        );

        $this->assertSame([['label' => 'Só um']], $merged['site']['main_menu']);
        $this->assertSame('Y', $merged['site']['site_name']);
        $this->assertSame(1, $merged['site']['new_key']);
    }

    public function test_deleted_default_page_does_not_come_back(): void
    {
        $merged = EloquentSiteContentRepository::mergeOverDefaults(
            ['pages' => ['campus' => ['title' => 'Campus'], 'premios' => ['title' => 'Prêmios']]],
            ['pages' => ['premios' => ['title' => 'Prêmios 2026']]],
        );

        $this->assertSame(['premios' => ['title' => 'Prêmios 2026']], $merged['pages']);
    }

    public function test_editor_edits_menus_sections_and_preserves_other_content(): void
    {
        Storage::fake('public');
        $this->actingAs(User::factory()->create());
        $repo = app(SiteContentRepositoryInterface::class);
        $sobreBefore = $repo->get('sobre');

        $component = Livewire::test(SiteContentEditor::class);
        $menuCount = count($component->get('content.site.main_menu'));

        $component
            ->call('removeRow', 'site.main_menu', 0)
            ->call('addRow', 'courses.items')
            ->set('content.courses.items.' . count($repo->get('courses.items')) . '.title', 'Tecnólogo')
            ->set('content.courses.items.' . count($repo->get('courses.items')) . '.tags', "EAD\nNoturno")
            ->set('content.scholarships.enabled', false)
            ->set('imageUploads.why_univag|cards|0|image', UploadedFile::fake()->image('card.jpg'))
            ->call('save')
            ->assertHasNoErrors();

        $this->assertCount($menuCount - 1, $repo->get('site.main_menu'));
        $this->assertSame(['EAD', 'Noturno'], collect($repo->get('courses.items'))->last()['tags']);
        $this->assertFalse($repo->get('scholarships.enabled'));
        $this->assertStringContainsString('/storage/site-content/', $repo->get('why_univag.cards.0.image'));
        $this->assertSame($sobreBefore, $repo->get('sobre'));

        // Home still renders with the edited content.
        $this->get('/')->assertOk()->assertSee('Tecnólogo');
    }

    public function test_required_fields_are_validated(): void
    {
        $this->actingAs(User::factory()->create());

        Livewire::test(SiteContentEditor::class)
            ->call('addRow', 'courses.items')
            ->call('save')
            ->assertHasErrors();
    }
}
