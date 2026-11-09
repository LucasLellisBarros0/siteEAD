<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Domain\Cms\Repositories\SiteContentRepositoryInterface;
use App\Domain\Cms\Services\HeroBannerService;
use App\Livewire\Admin\BannerForm;
use App\Livewire\Admin\Banners;
use App\Livewire\Admin\ResourceManager;
use App\Models\Modality;
use App\Models\News;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class BannersAndNavTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        app(SiteContentRepositoryInterface::class)->set('hero.slides', []);
    }

    public function test_banner_requires_desktop_and_stores_desktop_and_mobile_arts(): void
    {
        $this->actingAs(User::factory()->create());

        Livewire::test(BannerForm::class)
            ->set('form.cta_label', 'Inscreva-se')
            ->call('save')
            ->assertHasErrors('desktop');

        Livewire::test(BannerForm::class)
            ->set('desktop', UploadedFile::fake()->image('desk.jpg', 1920, 600))
            ->set('mobile', UploadedFile::fake()->image('mob.jpg', 1080, 1350))
            ->set('form.cta_label', 'Inscreva-se')
            ->set('form.cta_url', 'https://univag.edu.br')
            ->call('save')
            ->assertHasNoErrors()
            ->assertRedirect(route('admin.banners.index'));

        $slide = app(HeroBannerService::class)->all()[0];
        $this->assertStringStartsWith('/storage/slides/', $slide['image']);
        $this->assertStringStartsWith('/storage/slides/', $slide['image_mobile']);
        $this->assertTrue($slide['active']);

        // Home renders the mobile art in a <source> for ≤768px.
        $this->get('/')->assertOk()
            ->assertSee('media="(max-width:768px)" srcset="' . $slide['image_mobile'] . '"', false)
            ->assertSee($slide['image'], false);

        // Listing shows both previews.
        $this->get(route('admin.banners.index'))->assertOk()
            ->assertSee('banner desktop')->assertSee('banner mobile');
    }

    public function test_toggle_order_remove_mobile_and_delete(): void
    {
        $this->actingAs(User::factory()->create());
        $service = app(HeroBannerService::class);
        $slide = $service->save(null, ['order' => 0], UploadedFile::fake()->image('d.jpg'), UploadedFile::fake()->image('m.jpg'));
        $mobilePath = 'slides/' . basename($slide['image_mobile']);
        Storage::disk('public')->assertExists($mobilePath);

        Livewire::test(Banners::class)
            ->call('toggle', $slide['id'])
            ->call('setOrder', $slide['id'], 7);
        $this->assertFalse($service->find($slide['id'])['active']);
        $this->assertSame(7, $service->find($slide['id'])['order']);
        $this->get('/')->assertDontSee($slide['image'], false); // inactive → hidden on the site

        Livewire::test(BannerForm::class, ['id' => $slide['id']])
            ->set('removeMobile', true)
            ->call('save')
            ->assertHasNoErrors();
        $this->assertSame('', $service->find($slide['id'])['image_mobile']);
        Storage::disk('public')->assertMissing($mobilePath);

        Livewire::test(Banners::class)->call('delete', $slide['id']);
        $this->assertSame([], $service->all());
        Storage::disk('public')->assertMissing('slides/' . basename($slide['image']));
    }

    public function test_legacy_relative_paths_resolve_to_root(): void
    {
        $this->assertSame('/storage/media/slides/a.jpg', HeroBannerService::url('/storage/media/slides/a.jpg'));
        $this->assertSame('/media/slides/a.jpg', HeroBannerService::url('media/slides/a.jpg'));
        $this->assertSame('https://x.test/a.jpg', HeroBannerService::url('https://x.test/a.jpg'));
    }

    public function test_sidebar_is_grouped_and_opens_current_group(): void
    {
        $this->actingAs(User::factory()->create());

        $html = $this->get(route('admin.banners.index'))->assertOk()->getContent();
        $this->assertMatchesRegularExpression('/admin-nav-group is-open" id="nav-group-website"/', $html);
        $this->assertMatchesRegularExpression('/admin-nav-group " id="nav-group-zoom"/', $html);
        $this->assertStringContainsString('Reuniões agendadas', $html);

        $this->actingAs(User::factory()->create(['role' => 'editor']));
        $this->get(route('admin.dashboard'))->assertOk()
            ->assertDontSee('Backup / Restore')
            ->assertDontSee(route('admin.users.index'));
    }

    public function test_resource_manager_defaults_and_empty_fields(): void
    {
        $this->actingAs(User::factory()->create());
        Modality::create(['title' => 'Existente', 'sort_order' => 0, 'active' => true]);

        $component = Livewire::test(ResourceManager::class, ['resource' => 'modalities'])
            ->assertSet('form.active', true)
            ->assertSet('form.sort_order', 1)
            ->set('form.title', 'Nova')
            ->set('form.sort_order', '')
            ->call('save')
            ->assertHasNoErrors();
        $this->assertSame(0, Modality::where('title', 'Nova')->value('sort_order'));

        $news = News::create(['title' => 'N', 'author' => 'A', 'published_at' => '2026-03-05', 'sort_order' => 0, 'active' => true]);
        Livewire::test(ResourceManager::class, ['resource' => 'news'])
            ->call('edit', $news->id)
            ->assertSet('form.published_at', '2026-03-05')
            ->set('form.author', '')
            ->call('save')
            ->assertHasNoErrors();
        $this->assertSame('', $news->fresh()->author);
    }
}
