<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Livewire\Admin\ResourceManager;
use App\Models\News;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class NewsTest extends TestCase
{
    public function test_legacy_page_query_url_redirects(): void
    {
        $this->get('/page?slug=premios-e-selos')->assertRedirect('/page/premios-e-selos')->assertStatus(301);
        $this->get('/page?slug=../etc')->assertNotFound();
        $this->get('/page')->assertNotFound();
    }

    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        $this->actingAs(User::factory()->create());
    }

    private function news(array $attrs = []): News
    {
        static $n = 0;
        $n++;

        return News::create($attrs + ['title' => "Notícia {$n}", 'published_at' => '2026-10-01', 'active' => true]);
    }

    public function test_form_defaults_today_and_saves_rich_content(): void
    {
        $this->travelTo('2026-11-05 10:00');

        Livewire::test(ResourceManager::class, ['resource' => 'news'])
            ->call('create')
            ->assertSet('form.published_at', '2026-11-05')
            ->assertSee('Conteúdo da notícia')
            ->set('form.title', 'Laboratório novo')
            ->set('form.url', 'javascript:alert(1)')
            ->call('save')
            ->assertHasErrors('form.url')
            ->set('form.url', '')
            ->set('form.content_html', '<p>Texto <strong>completo</strong></p>')
            ->call('save')
            ->assertHasNoErrors()
            ->assertSet('form.published_at', '2026-11-05');

        $news = News::sole();
        $this->assertSame('<p>Texto <strong>completo</strong></p>', $news->content_html);
        $this->assertSame(route('news.show', $news), $news->link());

        $this->get(route('news.show', $news))->assertOk()
            ->assertSee('<p>Texto <strong>completo</strong></p>', false)
            ->assertSee('05/11/2026');

        $news->update(['active' => false]);
        $this->get(route('news.show', $news))->assertNotFound();
    }

    public function test_only_one_featured_item(): void
    {
        $a = $this->news(['featured' => true]);
        $b = $this->news();

        $c = Livewire::test(ResourceManager::class, ['resource' => 'news'])
            ->call('markExclusive', 'featured', $b->id);
        $this->assertFalse($a->fresh()->featured);
        $this->assertTrue($b->fresh()->featured);

        // Ticking "Destaque" in the form also demotes the current one.
        $c->call('edit', $a->id)->set('form.featured', true)->call('save')->assertHasNoErrors();
        $this->assertTrue($a->fresh()->featured);
        $this->assertFalse($b->fresh()->featured);
        $this->assertSame(1, News::where('featured', true)->count());

        // Only exclusive flags can be set this way.
        $c->call('markExclusive', 'active', $b->id)->assertStatus(400);
    }

    public function test_admin_list_featured_first_with_type_column(): void
    {
        $this->news(['title' => 'Regular B', 'sort_order' => 2]);
        $this->news(['title' => 'Regular A', 'sort_order' => 1]);
        $this->news(['title' => 'Destaque X', 'sort_order' => 9, 'featured' => true]);

        Livewire::test(ResourceManager::class, ['resource' => 'news'])
            ->assertSeeInOrder(['Tipo', 'Destaque X', 'Regular A', 'Regular B'])
            ->assertSee('bi-star-fill', false)
            ->assertSee('Marcar como destaque', false);
    }

    public function test_home_order_no_limit_and_carousel_above_four(): void
    {
        $this->news(['title' => 'Em destaque', 'featured' => true, 'url' => 'https://univag.edu.br/x']);
        $this->news(['title' => 'Segunda', 'sort_order' => 2]);
        $this->news(['title' => 'Primeira', 'sort_order' => 1]);
        $this->news(['title' => 'Inativa', 'sort_order' => 0, 'active' => false]);

        $html = $this->get('/')->assertOk()->getContent();
        $this->assertMatchesRegularExpression('#class="news-featured"\s+href="https://univag.edu.br/x"\s+target="_blank"#', $html);
        $this->assertStringContainsString('news-grid', $html);
        $this->assertStringNotContainsString('class="news-carousel"', $html);
        $this->assertStringNotContainsString('Inativa', $html);
        $this->assertLessThan(strpos($html, 'Segunda'), strpos($html, 'Primeira'));
        // No link and no content: the card is not a dead "#" link.
        $this->assertMatchesRegularExpression('#<div class="news-card"\s+wire:key#', $html);

        foreach (range(3, 9) as $i) {
            $this->news(['title' => "Extra {$i}", 'sort_order' => $i]);
        }
        $html = $this->get('/')->getContent();
        $this->assertStringContainsString('class="news-carousel"', $html);
        $this->assertStringContainsString('Extra 9', $html);   // the legacy LIMIT 8 is gone
    }
}
