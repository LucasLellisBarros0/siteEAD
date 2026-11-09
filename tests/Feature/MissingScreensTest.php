<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Domain\Cms\Repositories\SiteContentRepositoryInterface;
use App\Livewire\Admin\AvaGuide;
use App\Livewire\Admin\Pages;
use App\Livewire\Admin\ResourceManager;
use App\Livewire\Admin\Sobre;
use App\Livewire\Public\ContactIndex;
use App\Mail\ContactFormSubmitted;
use App\Models\SiteImage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class MissingScreensTest extends TestCase
{
    use RefreshDatabase;

    private SiteContentRepositoryInterface $content;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        $this->content = app(SiteContentRepositoryInterface::class);
        $this->actingAs(User::factory()->create());
    }

    public function test_admin_screens_render(): void
    {
        $this->get(route('admin.pages.index'))->assertOk()->assertSee('Nova Página Web');
        $this->get(route('admin.sobre.edit'))->assertOk()->assertSee('Slides do Painel Lateral');
        $this->get(route('admin.ava-guide.edit'))->assertOk()->assertSee('Passos');
        $this->get(route('admin.nivelamento.index'))->assertOk()->assertSee('Topo da página /nivelamento');
        $this->get(route('admin.contact.index'))->assertOk()->assertSee('E-mails que recebem as mensagens');
    }

    public function test_pages_crud_slug_rules_and_public_render(): void
    {
        $this->content->set('pages', []);

        $c = Livewire::test(Pages::class)
            ->set('form.title', 'Prêmios & Selos 2026')
            ->assertSet('slug', 'premios-selos-2026')
            ->set('form.content_html', '<h2>Reconhecimento</h2><p>Nota <strong>5</strong></p>')
            ->set('form.show_footer', false)
            ->set('form.bg_color', '#f0f4ff')
            ->call('save')
            ->assertHasNoErrors()
            ->assertSet('editing', 'premios-selos-2026');

        $this->get('/page/premios-selos-2026')->assertOk()
            ->assertSee('<p>Nota <strong>5</strong></p>', false)
            ->assertSee('background: #f0f4ff', false)
            ->assertDontSee('class="footer"', false)
            ->assertSee('class="header', false);

        // Rename moves the page; old URL is gone.
        $c->set('slug', 'premios')->call('save')->assertHasNoErrors();
        $this->get('/page/premios-selos-2026')->assertNotFound();
        $this->get('/page/premios')->assertOk();

        // Another page can't steal an existing slug.
        Livewire::test(Pages::class)->set('form.title', 'X')->set('slug', 'premios')->call('save')->assertHasErrors('slug');

        $c->call('delete', 'premios');
        $this->get('/page/premios')->assertNotFound();
    }

    public function test_old_format_page_is_converted_for_editing(): void
    {
        $this->content->set('pages', ['campus' => ['title' => 'Campus', 'intro' => 'Intro', 'blocks' => [['title' => 'Lab', 'content' => 'Texto']]]]);

        Livewire::test(Pages::class, ['editing' => 'campus'])
            ->assertSet('form.content_html', '<h1>Campus</h1><p>Intro</p><h2>Lab</h2><p>Texto</p>');
        $this->get('/page/campus')->assertOk()->assertSee('page-block', false); // still renders old format until saved
    }

    public function test_sobre_text_hero_and_slide_limit(): void
    {
        Livewire::test(Sobre::class)
            ->set('title', "Sobre\no UNIVAG")
            ->set('subtitle', 'Sub')
            ->set('content_html', '<p>Conteúdo rico</p>')
            ->call('saveText')
            ->assertHasNoErrors()
            ->set('hero', UploadedFile::fake()->image('hero.jpg', 1920, 1080));

        $this->assertNotNull(SiteImage::find('sobre_hero'));

        $c = Livewire::test(Sobre::class);
        foreach (range(1, 10) as $i) {
            $c->set('slide', UploadedFile::fake()->image("s{$i}.jpg"));
        }
        $c->set('slide', UploadedFile::fake()->image('s11.jpg'))->assertHasErrors('slide');
        $this->assertSame(10, SiteImage::where('image_key', 'like', 'sobre_slide_%')->count());

        // Freed slot is reused.
        $c->call('deleteSlide', 'sobre_slide_3')->set('slide', UploadedFile::fake()->image('again.jpg'))->assertHasNoErrors();
        $this->assertNotNull(SiteImage::find('sobre_slide_3'));

        $this->get('/sobre')->assertOk()
            ->assertSee('Sobre<br />', false)
            ->assertSee('<p>Conteúdo rico</p>', false)
            ->assertSee('sobre-slide is-active', false);
    }

    public function test_ava_guide_steps_images_and_toggle(): void
    {
        $this->content->set('ava_guide', ['enabled' => true, 'title' => 'AVA', 'steps' => []]);

        $c = Livewire::test(AvaGuide::class)
            ->call('addStep')->call('addStep')
            ->set('steps.0.title', 'Ative')
            ->set('steps.1.title', 'Acesse')
            ->set('steps.1.cta_label', 'Entrar')->set('steps.1.cta_url', 'https://ava.test')
            ->call('save')->assertHasNoErrors();

        $c->set('stepImages.1', UploadedFile::fake()->image('passo.gif'));
        $this->assertNotNull(SiteImage::find('ava_step_img_1'));

        // Removing step 0 keeps step "Acesse" bound to its own image (img_key 1).
        $c->call('removeStep', 0)->call('save');
        $this->assertSame('1', $this->content->get('ava_guide.steps.0.img_key'));

        $this->get('/ava-guide')->assertOk()
            ->assertSee('ava-step__num', false)
            ->assertSee('target="_blank"', false)
            ->assertSee('ava-step__img', false);

        Livewire::test(AvaGuide::class)->set('enabled', false)->call('save');
        $this->get('/ava-guide')->assertNotFound();
    }

    public function test_resource_settings_nivelamento_and_contact(): void
    {
        Livewire::test(ResourceManager::class, ['resource' => 'nivelamento'])
            ->set('settings.nivelamento|hero_title', 'Nivele-se')
            ->call('saveSettings')->assertHasNoErrors();
        $this->assertSame('Nivele-se', $this->content->get('nivelamento.hero_title'));
        $this->get('/nivelamento')->assertSee('Nivele-se');

        Livewire::test(ResourceManager::class, ['resource' => 'contact-cards'])
            ->set('settings.site|contact_emails', "ok@univag.edu.br\nnao-e-email")
            ->call('saveSettings')->assertHasErrors('settings.site|contact_emails')
            ->set('settings.site|contact_emails', "a@univag.edu.br\nb@univag.edu.br")
            ->set('settings.site|contact_form|title', 'Fale conosco')
            ->call('saveSettings')->assertHasNoErrors();

        Mail::fake();
        Livewire::test(ContactIndex::class)
            ->assertSee('Fale conosco')
            ->set('name', 'Ana')->set('email', 'ana@x.test')->set('topic', 'Dúvida')->set('messageBody', 'Oi')
            ->call('send');
        Mail::assertSent(ContactFormSubmitted::class, fn ($m) => $m->hasTo('a@univag.edu.br') && $m->hasTo('b@univag.edu.br'));

        Livewire::test(ResourceManager::class, ['resource' => 'contact-cards'])
            ->set('settings.site|contact_form|enabled', false)->call('saveSettings');
        Livewire::test(ContactIndex::class)->assertDontSee('Fale conosco');
    }

    public function test_editor_upload_accepts_images_and_pdf_but_not_svg(): void
    {
        $this->postJson(route('admin.editor.upload'), ['file' => UploadedFile::fake()->image('a.png')])
            ->assertOk()->assertJsonPath('location', fn ($url) => str_starts_with($url, '/storage/media/pages/images/'));
        $this->postJson(route('admin.editor.upload'), ['file' => UploadedFile::fake()->create('d.pdf', 100, 'application/pdf')])
            ->assertOk()->assertJsonPath('location', fn ($url) => str_starts_with($url, '/storage/media/pages/docs/'));
        $this->postJson(route('admin.editor.upload'), ['file' => UploadedFile::fake()->createWithContent('x.svg', '<svg onload="alert(1)"/>')])
            ->assertStatus(422);

        auth()->logout();
        $this->postJson(route('admin.editor.upload'), ['file' => UploadedFile::fake()->image('a.png')])->assertUnauthorized();
    }
}
