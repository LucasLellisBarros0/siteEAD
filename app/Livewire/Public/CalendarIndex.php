<?php

declare(strict_types=1);

namespace App\Livewire\Public;

use App\Domain\Cms\Support\NamedImage;
use App\Models\CalendarCategory;
use App\Models\CalendarEvent;
use Illuminate\Support\Carbon;
use Livewire\Attributes\Layout;
use Livewire\Component;

/**
 * Port of legacy app/Views/public/calendar.php (+ CalendarController/CalendarModel):
 * active events grouped by month, category colors with "Outros" fallback,
 * "próximos eventos" (next 60 days, up to 5), spotlight carousel focused on the
 * next event from today, Google Calendar links, client-side category filter and
 * a print layout. The PDF button downloads the uploaded calendar PDF when there
 * is one (the legacy page always printed), otherwise prints the page.
 */
#[Layout('components.layouts.public')]
class CalendarIndex extends Component
{
    public const PT_MONTHS = ['', 'Janeiro', 'Fevereiro', 'Março', 'Abril', 'Maio', 'Junho', 'Julho', 'Agosto', 'Setembro', 'Outubro', 'Novembro', 'Dezembro'];
    public const PT_SHORT = ['', 'Jan', 'Fev', 'Mar', 'Abr', 'Mai', 'Jun', 'Jul', 'Ago', 'Set', 'Out', 'Nov', 'Dez'];

    public function render()
    {
        $categories = CalendarCategory::query()->orderBy('sort_order')->orderBy('id')->get()
            ->mapWithKeys(fn ($c) => [$c->slug => ['label' => $c->name, 'color' => $c->color_primary]]);
        $fallback = $categories->get('other', ['label' => 'Outros', 'color' => '#6b7280']);
        $catOf = fn (string $slug) => $categories->get($slug, $fallback);

        $events = CalendarEvent::query()->where('active', true)->orderBy('date_start')->orderBy('id')->get();
        $today = Carbon::today();

        $spotlight = $events->map(fn ($e) => [
            'title' => $e->title,
            'start' => $e->date_start->format('Y-m-d'),
            'end' => ($e->date_end ?? $e->date_start)->format('Y-m-d'),
            'cat' => $catOf($e->category)['label'],
            'color' => $catOf($e->category)['color'],
            'desc' => (string) $e->description,
            'gcal' => self::googleCalendarUrl($e),
        ])->values();
        // Focus the first event from today on; if all are past, the last one.
        $focus = $events->search(fn ($e) => $e->date_start->gte($today));
        $focus = $focus === false ? max(0, $events->count() - 1) : $focus;

        return view('livewire.public.calendar-index', [
            'categories' => $categories,
            'catOf' => $catOf,
            'grouped' => $events->groupBy(fn ($e) => $e->date_start->format('Y-m')),
            'upcoming' => $events->filter(fn ($e) => $e->date_start->between($today, $today->copy()->addDays(60)))->take(5),
            'spotlight' => $spotlight,
            'spotFocus' => $focus,
            'pdfUrl' => NamedImage::url('calendar_pdf'),
            'printLogo' => NamedImage::url('logo_footer'),
        ])->title('Calendário Acadêmico');
    }

    /** Google Calendar "add event" link — all-day, end date exclusive (+1 day), like the legacy page. */
    public static function googleCalendarUrl(CalendarEvent $e): string
    {
        $end = ($e->date_end && !$e->date_end->equalTo($e->date_start)) ? $e->date_end : $e->date_start;

        return 'https://calendar.google.com/calendar/render?' . http_build_query([
            'action' => 'TEMPLATE',
            'text' => $e->title,
            'dates' => $e->date_start->format('Ymd') . '/' . $end->copy()->addDay()->format('Ymd'),
            'details' => (string) $e->description,
        ]);
    }
}
