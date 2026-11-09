<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Domain\Cms\Repositories\SiteContentRepositoryInterface;
use App\Livewire\Admin\ResourceManager;
use App\Livewire\Public\ContactIndex;
use App\Mail\ContactFormSubmitted;
use App\Models\ContactCard;
use App\Models\Modality;
use App\Models\Tutor;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class ContactTutorsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
    }

    public function test_admin_card_lists_icons_maps_and_tutor_flag(): void
    {
        $this->actingAs(User::factory()->create());

        Livewire::test(ResourceManager::class, ['resource' => 'contact-cards'])
            ->set('form.title', 'Secretaria')
            ->set('form.phones', "(65) 3688-6000\n0800 646 1210")
            ->set('form.whatsapps', '(65) 99999-8888')
            ->set('form.emails', "secretaria@univag.edu.br\n")
            ->set('form.maps_embed', 'https://evil.test/page')
            ->call('save')
            ->assertHasErrors('form.maps_embed')
            ->set('form.maps_embed', '<iframe src="https://www.google.com/maps/embed?pb=!1m18" width="600"></iframe>')
            ->set('form.icon_config.phone.color', '#ff0000')
            ->call('save')
            ->assertHasNoErrors();

        $card = ContactCard::sole();
        $this->assertSame(['(65) 3688-6000', '0800 646 1210'], $card->phones);
        $this->assertSame(['secretaria@univag.edu.br'], $card->emails);
        $this->assertSame('https://www.google.com/maps/embed?pb=!1m18', $card->maps_embed);   // only the src is kept
        $this->assertSame('#ff0000', $card->sectionStyle('phone')['color']);
        $this->assertSame('bi-telephone-fill', $card->sectionStyle('phone')['icon']);         // default kept
        $this->assertTrue($card->active);

        // Legacy JSON-encoded lists (as imported) read back as lists.
        DB::table('contact_cards')->where('id', $card->id)->update(['whatsapps' => '["+55 65 98888-7777"]']);
        $this->assertSame(['+55 65 98888-7777'], $card->fresh()->whatsapps);
    }

    public function test_public_contact_links_details_and_tutoria(): void
    {
        $content = app(SiteContentRepositoryInterface::class);
        $content->set('site.tutoria_enabled', '1');        // legacy stored a string
        $content->set('site.tutoria_button_label', 'Tutoria EAD');

        ContactCard::create([
            'title' => 'Secretaria', 'active' => true, 'sort_order' => 0,
            'phones' => ['(65) 3688-6000', '0800 646 1210', '+1 415 555 0100'], 'whatsapps' => ['(65) 99999-8888'],
            'emails' => ['secretaria@univag.edu.br'], 'hours' => "Seg a sex\n8h às 18h",
            'maps_embed' => 'https://www.google.com/maps/embed?pb=x', 'icon_config' => ['email' => ['icon' => 'bi-at', 'color' => '#000000']],
        ]);
        ContactCard::create(['title' => 'Fale com o tutor', 'active' => true, 'sort_order' => 1, 'show_tutors' => true]);
        ContactCard::create(['title' => 'Inativo', 'active' => false, 'sort_order' => 2]);
        Tutor::create(['name' => 'Maria Silva', 'email' => 'maria@univag.edu.br', 'courses' => ['Pedagogia'], 'modalities' => ['EAD'], 'active' => true, 'ava_chat_url' => 'https://ava.test/chat']);
        Tutor::create(['name' => 'Inativo Tutor', 'active' => false]);

        $html = $this->get('/contact')->assertOk()->getContent();
        $this->assertStringContainsString('href="tel:+556536886000"', $html);
        $this->assertStringContainsString('href="tel:08006461210"', $html);
        $this->assertStringContainsString('href="tel:+14155550100"', $html);
        $this->assertStringContainsString('href="https://wa.me/5565999998888"', $html);
        $this->assertStringContainsString('href="mailto:secretaria@univag.edu.br"', $html);
        $this->assertStringContainsString('Seg a sex<br />', $html);
        $this->assertStringContainsString('<iframe src="https://www.google.com/maps/embed?pb=x"', $html);
        $this->assertStringContainsString('<i class="bi bi-at"></i>', $html);
        $this->assertStringContainsString('data-show-tutors="1"', $html);
        $this->assertStringNotContainsString('>Inativo<', $html);
        $this->assertStringContainsString('id="tutoria"', $html);
        $this->assertStringContainsString('Tutoria EAD', $html);
        $this->assertStringContainsString('data-tags="Pedagogia|EAD"', $html);
        $this->assertStringContainsString('data-filter="Pedagogia"', $html);
        $this->assertStringContainsString('Chat AVA', $html);
        $this->assertStringNotContainsString('Inativo Tutor', $html);

        $content->set('site.tutoria_enabled', false);
        $this->get('/contact')->assertDontSee('id="tutoria"', false);
    }

    public function test_contact_form_fields_subject_and_rate_limit(): void
    {
        Mail::fake();
        app(SiteContentRepositoryInterface::class)->set('site.contact_emails', ['atendimento@univag.edu.br']);

        Livewire::test(ContactIndex::class)
            ->set('name', 'Ana')->set('email', 'ana@x.test')->set('messageBody', 'Oi')
            ->call('send')
            ->assertHasErrors(['topic' => 'required']);

        Livewire::test(ContactIndex::class)
            ->set('name', 'Ana')->set('lastName', 'Souza')->set('email', 'ana@x.test')
            ->set('registration', '2024001')->set('topic', 'Rematrícula')->set('messageBody', "Linha 1\nLinha 2")
            ->call('send')
            ->assertHasNoErrors()
            ->assertSet('sent', true);

        Mail::assertSent(ContactFormSubmitted::class, function (ContactFormSubmitted $mail) {
            $mail->build();
            $html = $mail->render();

            return $mail->hasTo('atendimento@univag.edu.br')
                && $mail->subject === 'Atendimento: Rematrícula'
                && $mail->hasReplyTo('ana@x.test')
                && str_contains($html, 'Ana Souza') && str_contains($html, '2024001') && str_contains($html, 'Linha 1<br />');
        });

        foreach (range(1, 4) as $i) {
            Livewire::test(ContactIndex::class)->set('name', 'A')->set('email', 'a@x.test')->set('topic', 'T')->set('messageBody', 'M')->call('send');
        }
        Livewire::test(ContactIndex::class)->set('name', 'A')->set('email', 'a@x.test')->set('topic', 'T')->set('messageBody', 'M')
            ->call('send')->assertHasErrors('messageBody');
        Mail::assertSentCount(5);
    }

    public function test_resource_manager_remove_file_toggle_and_cleanup(): void
    {
        $this->actingAs(User::factory()->create());

        $c = Livewire::test(ResourceManager::class, ['resource' => 'modalities'])
            ->set('form.title', 'EAD')
            ->set('uploads.image', UploadedFile::fake()->image('a.jpg'))
            ->call('save')->assertHasNoErrors();
        $m = Modality::sole();
        $first = $m->image_path;
        Storage::disk('public')->assertExists($first);

        // Replacing deletes the old file.
        $c->call('edit', $m->id)->set('uploads.image', UploadedFile::fake()->image('b.jpg'))->call('save');
        $second = $m->fresh()->image_path;
        Storage::disk('public')->assertMissing($first);

        // Removing clears the path and the file.
        $c->call('edit', $m->id)->set('removeFiles.image', true)->call('save');
        $this->assertNull($m->fresh()->image_path);
        Storage::disk('public')->assertMissing($second);

        $c->call('toggle', $m->id);
        $this->assertFalse($m->fresh()->active);

        $c->call('edit', $m->id)->set('uploads.image', UploadedFile::fake()->image('c.jpg'))->call('save');
        $third = $m->fresh()->image_path;
        $c->call('delete', $m->id);
        Storage::disk('public')->assertMissing($third);
    }
}
