<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Domain\Cms\Repositories\SiteContentRepositoryInterface;
use App\Domain\Cms\Services\CustomCodeService;
use App\Domain\Cms\Support\NamedImage;
use App\Livewire\Admin\SiteContentEditor;
use App\Models\SiteImage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class SiteContentItem2Test extends TestCase
{
    use RefreshDatabase;

    private SiteContentRepositoryInterface $content;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        $this->content = app(SiteContentRepositoryInterface::class);
    }

    public function test_logos_favicon_and_emec_uploads_render_on_site(): void
    {
        $this->actingAs(User::factory()->create());

        Livewire::test(SiteContentEditor::class)
            ->set('named.logo_nav', UploadedFile::fake()->createWithContent('logo.svg', '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 10 10"><rect width="10" height="10" fill="#0d1266"/></svg>'))
            ->assertHasNoErrors()
            ->set('named.favicon', UploadedFile::fake()->image('fav.png', 64, 64))
            ->set('named.emec_qr', UploadedFile::fake()->image('qr.png', 200, 200))
            ->set('content.site.emec_qr_url', 'https://emec.mec.gov.br/x')
            ->set('content.site.copyright', '© 2026 UNIVAG')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertNotNull(SiteImage::find('logo_nav'));
        $html = $this->get('/')->assertOk()->getContent();
        $this->assertStringContainsString(NamedImage::url('logo_nav'), $html);
        $this->assertStringContainsString('<link rel="icon" href="' . NamedImage::url('favicon') . '">', $html);
        $this->assertStringContainsString('href="https://emec.mec.gov.br/x" target="_blank" rel="noopener" class="footer__emec"', $html);
        $this->assertStringContainsString('<span>© 2026 UNIVAG</span>', $html);

        Livewire::test(SiteContentEditor::class)->call('removeNamed', 'emec_qr');
        $this->get('/')->assertDontSee('footer__emec-img', false);
    }

    public function test_malicious_svg_and_wrong_types_are_rejected(): void
    {
        $this->actingAs(User::factory()->create());

        Livewire::test(SiteContentEditor::class)
            ->set('named.logo_nav', UploadedFile::fake()->createWithContent('x.svg', '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>'))
            ->assertHasErrors('named.logo_nav')
            ->set('named.logo_footer', UploadedFile::fake()->createWithContent('y.svg', '<svg xmlns="http://www.w3.org/2000/svg" onload="alert(1)"/>'))
            ->assertHasErrors('named.logo_footer')
            ->set('named.emec_qr', UploadedFile::fake()->createWithContent('qr.svg', '<svg xmlns="http://www.w3.org/2000/svg"/>'))
            ->assertHasErrors('named.emec_qr') // QR doesn't accept SVG at all
            ->set('named.cookie_policy_pdf', UploadedFile::fake()->image('not-a-pdf.png'))
            ->assertHasErrors('named.cookie_policy_pdf');

        $this->assertSame(0, SiteImage::count());
    }

    public function test_social_links_footer_details_and_card_filter(): void
    {
        $this->actingAs(User::factory()->create());

        Livewire::test(SiteContentEditor::class)
            ->set('content.site.social_links', [])
            ->call('addRow', 'site.social_links')
            ->set('content.site.social_links.0.icon', 'bi-youtube')
            ->assertSet('content.site.social_links.0.label', 'YouTube')   // network defaults applied
            ->assertSet('content.site.social_links.0.color', '#FF0000')
            ->set('content.site.social_links.0.url', 'https://youtube.com/univag')
            ->call('addRow', 'site.social_links')                          // blank row (no URL) → hidden
            ->set('content.site.social_links.1.url', '')
            ->set('content.site.footer_columns.0.title_color', '#ffcc00')
            ->set('content.site.campus_cta_text', 'Como chegar')
            ->set('content.why_univag.cards.0.filter_color', 'rgba(13,18,102,.6)')
            ->call('addRow', 'site.footer_columns')                        // untitled column is dropped on save
            ->call('save')
            ->assertHasNoErrors();

        $columns = $this->content->get('site.footer_columns');
        $this->assertNotContains('', array_column($columns, 'title'));

        $html = $this->get('/')->assertOk()->getContent();
        $this->assertSame(1, substr_count($html, 'class="footer__social-btn"'));
        $this->assertStringContainsString('--sc:#FF0000;', $html);
        $this->assertMatchesRegularExpression('/<h3\s+style="color:#ffcc00"\s*>/', $html);
        $this->assertStringContainsString('footer__addr-cta', $html);
        $this->assertStringContainsString('--fc-filter:rgba(13,18,102,.6)', $html);
    }

    public function test_scholarships_section_shows_with_cover_only(): void
    {
        $this->content->set('scholarships', ['enabled' => true, 'title' => 'Bolsas', 'items' => []]);
        $this->get('/')->assertDontSee('id="bolsas"', false);

        $this->actingAs(User::factory()->create());
        Livewire::test(SiteContentEditor::class)->set('named.scholarships_cover', UploadedFile::fake()->image('capa.jpg', 160, 214));

        $this->get('/')->assertSee('id="bolsas"', false)->assertSee('bolsas__img', false)->assertDontSee('bolsas__content--full', false);
    }

    public function test_cookie_banner_policy_url_overrides_pdf(): void
    {
        $this->actingAs(User::factory()->create());
        $c = Livewire::test(SiteContentEditor::class)
            ->set('named.cookie_policy_pdf', UploadedFile::fake()->create('politica.pdf', 50, 'application/pdf'))
            ->set('content.site.cookie_banner.enabled', true)
            ->set('content.site.cookie_banner.text', 'Usamos cookies.')
            ->call('save')->assertHasNoErrors();

        $this->get('/')->assertSee('id="cookie-banner"', false)->assertSee('Usamos cookies.')
            ->assertSee(NamedImage::url('cookie_policy_pdf'), false)->assertSee('Prosseguir');

        $c->set('content.site.cookie_banner.policy_url', 'https://univag.edu.br/privacidade')->call('save');
        $this->get('/')->assertSee('https://univag.edu.br/privacidade', false)->assertDontSee(NamedImage::url('cookie_policy_pdf'), false);
    }

    public function test_custom_code_is_admin_only_and_rendered(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']));

        Livewire::test(SiteContentEditor::class)
            ->set('customScss', '.x { color: red')   // syntax error
            ->call('saveCode')
            ->assertHasErrors('customScss')
            ->set('customScss', '$marca: #0d1266; .footer { h3 { color: $marca; } }')
            ->set('customHead', '<meta name="teste-head" content="1">')
            ->set('customBody', '<div id="vlibras-teste"></div>')
            ->call('saveCode')
            ->assertHasNoErrors();

        $this->get('/custom-style')->assertOk()->assertHeader('Content-Type', 'text/css; charset=UTF-8')
            ->assertSee('.footer h3{color:#0d1266}', false);
        $this->get('/sobre')->assertOk()
            ->assertSee('<meta name="teste-head" content="1">', false)
            ->assertSee('<div id="vlibras-teste"></div>', false)
            ->assertSee('/custom-style?v=', false);

        $this->actingAs(User::factory()->create(['role' => 'editor']));
        Livewire::test(SiteContentEditor::class)
            ->assertSet('customHead', '')             // editors never even load it
            ->assertDontSee('Código personalizado')
            ->set('customHead', '<script>evil()</script>')
            ->call('saveCode')
            ->assertForbidden();
        $this->assertSame('<meta name="teste-head" content="1">', app(CustomCodeService::class)->get(CustomCodeService::HEAD));
    }

    public function test_import_moves_legacy_named_card_images_onto_cards(): void
    {
        $this->content->set('why_univag.cards', [['title' => 'A', 'image' => 'https://old.test/a.jpg'], ['title' => 'B', 'image' => '']]);
        Storage::disk('public')->put('site-images/w1.jpg', 'x');
        SiteImage::create(['image_key' => 'why_img_1', 'image_path' => 'site-images/w1.jpg']);

        $command = app(\App\Console\Commands\ImportLegacyData::class);
        (fn () => $this->importCardImages())->call($command);

        $cards = $this->content->get('why_univag.cards');
        $this->assertSame('https://old.test/a.jpg', $cards[0]['image']); // no named image → untouched
        $this->assertSame(Storage::url('site-images/w1.jpg'), $cards[1]['image']);
    }
}
