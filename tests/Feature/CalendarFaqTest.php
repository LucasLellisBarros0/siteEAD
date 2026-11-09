<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Livewire\Admin\Calendar;
use App\Livewire\Admin\Faqs;
use App\Models\CalendarCategory;
use App\Models\CalendarEvent;
use App\Models\Faq;
use App\Models\FaqCategory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class CalendarFaqTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        Carbon::setTestNow('2026-03-10');
        $this->actingAs(User::factory()->create());
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_default_categories_are_seeded_like_the_legacy(): void
    {
        $this->assertSame(['enrollment', 'exam', 'enade', 'recess', 'financial', 'event', 'other'], CalendarCategory::orderBy('sort_order')->pluck('slug')->all());
        $this->assertSame('#ef4444', CalendarCategory::where('slug', 'exam')->value('color_primary'));
        $this->assertSame(['matricula', 'ava', 'financeiro', 'documentos', 'estagio', 'other'], FaqCategory::orderBy('sort_order')->pluck('slug')->all());
    }

    public function test_category_slugs_follow_legacy_scheme_and_stay_unique(): void
    {
        // An imported legacy category kept slug "cat_N" whose N equals the next new id.
        $nextId = (int) CalendarCategory::max('id') + 1;
        CalendarCategory::create(['slug' => 'cat_' . ($nextId + 1), 'name' => 'Importada']);

        Livewire::test(Calendar::class)
            ->set('categoryName', 'Semana acadêmica')->set('categoryColor', '#123456')
            ->call('saveCategory')->assertHasNoErrors();

        $created = CalendarCategory::where('name', 'Semana acadêmica')->sole();
        $this->assertSame('cat_' . $created->id . ($created->id === $nextId + 1 ? '_2' : ''), $created->slug);
        $this->assertSame(1, CalendarCategory::where('slug', $created->slug)->count());
    }

    public function test_calendar_admin_event_rules_toggle_and_double_confirm_delete_all(): void
    {
        $c = Livewire::test(Calendar::class)
            ->set('event.title', 'Provas N1')->set('event.date_start', '2026-03-20')->set('event.date_end', '2026-03-18')
            ->call('saveEvent')->assertHasErrors('event.date_end')
            ->set('event.date_end', '2026-03-25')->set('event.category', 'exam')
            ->call('saveEvent')->assertHasNoErrors();

        $ev = CalendarEvent::sole();
        $this->assertTrue($ev->active);
        $c->call('toggleEvent', $ev->id);
        $this->assertFalse($ev->fresh()->active);

        // Delete-all needs the first step armed.
        $c->call('deleteAllEvents');
        $this->assertSame(1, CalendarEvent::count());
        $c->call('armDeleteAll')->call('deleteAllEvents');
        $this->assertSame(0, CalendarEvent::count());
    }

    public function test_public_calendar_groups_colors_upcoming_spotlight_and_pdf(): void
    {
        CalendarEvent::create(['title' => 'Passado', 'date_start' => '2026-02-01', 'category' => 'event', 'active' => true]);
        CalendarEvent::create(['title' => 'Provas <b>N1</b>', 'date_start' => '2026-03-20', 'date_end' => '2026-03-25', 'category' => 'exam', 'active' => true]);
        CalendarEvent::create(['title' => 'Longe', 'date_start' => '2026-07-01', 'category' => 'cat_apagada', 'active' => true]);
        CalendarEvent::create(['title' => 'Oculto', 'date_start' => '2026-03-21', 'category' => 'exam', 'active' => false]);

        $html = $this->get('/calendar')->assertOk()->getContent();
        $this->assertStringContainsString('Fevereiro 2026', $html);
        $this->assertStringContainsString('Março 2026', $html);
        $this->assertStringContainsString('até 25/03/2026', $html);
        $this->assertStringContainsString('border-left-color:#ef4444', $html);              // category color
        $this->assertStringContainsString('>Outros</span>', $html);                          // deleted category → Outros
        $this->assertStringNotContainsString('Oculto', $html);                               // inactive hidden
        $this->assertStringContainsString('dates=20260320%2F20260326', $html);               // Google Calendar, end exclusive
        $this->assertStringContainsString('var focus = 1;', $html);                          // spotlight starts at next event
        $this->assertStringNotContainsString('<b>N1</b>', $html);                            // titles escaped

        // Upcoming = next 60 days only (not "Passado", not "Longe").
        preg_match('/cal-upcoming">(.*?)<\/aside>/s', $html, $m);
        $this->assertStringContainsString('Provas', $m[1]);
        $this->assertStringNotContainsString('Longe', $m[1]);

        $this->assertStringContainsString('onclick="window.print()"', $html);              // no PDF → print
        Livewire::test(Calendar::class)->set('pdf', UploadedFile::fake()->create('cal.pdf', 100, 'application/pdf'))->assertHasNoErrors();
        $this->get('/calendar')->assertSee('/storage/site-images/', false)->assertDontSee('onclick="window.print()"', false);
    }

    public function test_faq_admin_and_public_tabs_line_breaks_and_orphans(): void
    {
        Livewire::test(Faqs::class)
            ->assertSet('faq.active', true)
            ->set('categoryName', 'Diplomas')->call('saveCategory')->assertHasNoErrors();
        $slug = FaqCategory::where('name', 'Diplomas')->value('slug');
        $this->assertMatchesRegularExpression('/^faq_\d+$/', $slug);

        Livewire::test(Faqs::class)
            ->set('faq.question', 'Como pego meu diploma?')->set('faq.answer', "Linha 1\nLinha 2")->set('faq.category', $slug)
            ->call('save')->assertHasNoErrors();
        Faq::create(['question' => 'Sem categoria?', 'answer' => 'x', 'category' => 'faq_999', 'active' => true]);
        Faq::create(['question' => 'Inativa?', 'answer' => 'x', 'category' => 'ava', 'active' => false]);

        $html = $this->get('/faq')->assertOk()->getContent();
        $this->assertStringContainsString('Linha 1<br />', $html);
        $this->assertStringContainsString('data-cat="' . $slug . '">Diplomas</button>', $html);
        $this->assertStringContainsString('Sem categoria?', $html);           // orphan shown under Outros
        $this->assertStringNotContainsString('Inativa?', $html);
        $this->assertStringNotContainsString('>AVA / Plataforma</button>', $html); // no active questions → no tab
    }
}
