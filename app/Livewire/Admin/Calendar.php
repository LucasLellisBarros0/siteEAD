<?php

declare(strict_types=1);

namespace App\Livewire\Admin;

use App\Domain\Cms\Services\SiteImageUploader;
use App\Domain\Cms\Support\NamedImage;
use App\Domain\Shared\Events\AuditableAction;
use App\Models\CalendarCategory;
use App\Models\CalendarEvent;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithFileUploads;

/**
 * Port of legacy admin/calendar.php:
 *  - calendar PDF (site image "calendar_pdf"), offered for download on /calendar;
 *  - categories with name + color (slug "cat_{id}", see CalendarCategory);
 *  - events (title, description, start, optional end ≥ start, category, active),
 *    listed grouped by month with the category legend, quick on/off toggle and
 *    "delete all" behind a double confirmation.
 */
#[Layout('components.layouts.admin', ['title' => 'Calendário Acadêmico'])]
class Calendar extends Component
{
    use WithFileUploads;

    public const PT_MONTHS = ['', 'Janeiro', 'Fevereiro', 'Março', 'Abril', 'Maio', 'Junho', 'Julho', 'Agosto', 'Setembro', 'Outubro', 'Novembro', 'Dezembro'];

    public $pdf = null;

    public ?int $editingCategoryId = null;
    public string $categoryName = '';
    public string $categoryColor = '#6366f1';

    /** The event form is collapsed by default — revealed by the <x-admin.fab-add> button. */
    public bool $showEventForm = false;

    public ?int $editingEventId = null;
    public array $event = [];

    /** First step of the "delete all" double confirmation. */
    public bool $confirmingDeleteAll = false;

    public function mount(): void
    {
        $this->resetEvent();
    }

    public function render()
    {
        $categories = CalendarCategory::query()->orderBy('sort_order')->orderBy('id')->get();
        $events = CalendarEvent::query()->orderBy('date_start')->orderBy('id')->get();

        return view('livewire.admin.calendar', [
            'categories' => $categories,
            'eventCounts' => $events->countBy('category'),
            'grouped' => $events->groupBy(fn ($e) => $e->date_start->format('Y-m')),
            'pdfUrl' => NamedImage::url('calendar_pdf'),
        ]);
    }

    // ── PDF ──────────────────────────────────────────────────────────────

    public function updatedPdf(): void
    {
        $this->validate(['pdf' => 'file|mimes:pdf|max:20480'], ['pdf.mimes' => 'Envie um arquivo PDF.'], ['pdf' => 'PDF']);
        app(SiteImageUploader::class)->store('calendar_pdf', $this->pdf);
        $this->pdf = null;
        AuditableAction::dispatch('calendar.pdf_updated', description: 'PDF do calendário enviado');
        $this->flash('PDF do calendário atualizado.');
    }

    public function removePdf(): void
    {
        app(SiteImageUploader::class)->delete('calendar_pdf');
        AuditableAction::dispatch('calendar.pdf_removed', 'warning', description: 'PDF do calendário removido');
        $this->flash('PDF removido.');
    }

    // ── Categories ───────────────────────────────────────────────────────

    public function editCategory(int $id): void
    {
        $category = CalendarCategory::findOrFail($id);
        $this->editingCategoryId = $id;
        $this->categoryName = $category->name;
        $this->categoryColor = $category->color_primary;
    }

    public function saveCategory(): void
    {
        $this->validate([
            'categoryName' => 'required|string|max:100',
            'categoryColor' => ['required', 'regex:/^#[0-9a-fA-F]{6}$/'],
        ], [], ['categoryName' => 'nome da categoria', 'categoryColor' => 'cor']);

        $attributes = ['name' => trim($this->categoryName), 'color_primary' => $this->categoryColor, 'color_secondary' => $this->categoryColor];
        if ($this->editingCategoryId) {
            CalendarCategory::findOrFail($this->editingCategoryId)->update($attributes);
        } else {
            CalendarCategory::create($attributes + ['sort_order' => (int) CalendarCategory::max('sort_order') + 1]);
        }

        AuditableAction::dispatch('calendar.category_saved', description: "Categoria '{$this->categoryName}' salva");
        $this->flash('Categoria salva.');
        $this->resetCategory();
    }

    public function deleteCategory(int $id): void
    {
        $category = CalendarCategory::findOrFail($id);
        $category->delete();
        AuditableAction::dispatch('calendar.category_deleted', 'warning', description: "Categoria '{$category->name}' excluída");
        $this->flash("Categoria excluída. Eventos dela passam a aparecer como \"Outros\".");
        $this->resetCategory();
    }

    public function resetCategory(): void
    {
        $this->editingCategoryId = null;
        $this->categoryName = '';
        $this->categoryColor = '#6366f1';
        $this->resetValidation(['categoryName', 'categoryColor']);
    }

    // ── Events ───────────────────────────────────────────────────────────

    /** Opens the (collapsed-by-default) event form empty — bound to <x-admin.fab-add>. */
    public function newEvent(): void
    {
        $this->resetEvent();
        $this->showEventForm = true;
    }

    public function editEvent(int $id): void
    {
        $e = CalendarEvent::findOrFail($id);
        $this->editingEventId = $id;
        $this->event = [
            'title' => $e->title,
            'description' => (string) $e->description,
            'date_start' => $e->date_start->format('Y-m-d'),
            'date_end' => $e->date_end?->format('Y-m-d') ?? '',
            'category' => $e->category,
            'active' => $e->active,
        ];
        $this->showEventForm = true;
    }

    /** Resets the form and hides it again — distinct from newEvent(), which resets it but keeps it open. */
    public function cancelEvent(): void
    {
        $this->resetEvent();
        $this->showEventForm = false;
    }

    public function saveEvent(): void
    {
        $this->validate([
            'event.title' => 'required|string|max:255',
            'event.description' => 'nullable|string|max:5000',
            'event.date_start' => 'required|date',
            'event.date_end' => 'nullable|date|after_or_equal:event.date_start',
            'event.category' => 'required|string|max:50',
        ], [
            'event.date_end.after_or_equal' => 'A data final não pode ser anterior à inicial.',
        ], ['event.title' => 'título', 'event.date_start' => 'data inicial', 'event.date_end' => 'data final', 'event.category' => 'categoria']);

        $attributes = [
            'title' => trim($this->event['title']),
            'description' => trim((string) $this->event['description']) ?: null,
            'date_start' => $this->event['date_start'],
            'date_end' => $this->event['date_end'] ?: null,
            'category' => $this->event['category'],
            'active' => (bool) $this->event['active'],
        ];

        if ($this->editingEventId) {
            CalendarEvent::findOrFail($this->editingEventId)->update($attributes);
        } else {
            CalendarEvent::create($attributes);
        }

        AuditableAction::dispatch('calendar.event_saved', description: "Evento '{$attributes['title']}' salvo");
        $this->flash($this->editingEventId ? 'Evento atualizado.' : 'Evento adicionado.');
        $this->resetEvent();
        $this->showEventForm = false;
    }

    public function toggleEvent(int $id): void
    {
        $e = CalendarEvent::findOrFail($id);
        $e->update(['active' => !$e->active]);
    }

    public function deleteEvent(int $id): void
    {
        CalendarEvent::findOrFail($id)->delete();
        AuditableAction::dispatch('calendar.event_deleted', 'warning', description: "Evento #{$id} excluído");
        $this->flash('Evento excluído.');
        if ($this->editingEventId === $id) {
            $this->resetEvent();
            $this->showEventForm = false;
        }
    }

    /** Legacy asked twice before wiping the calendar: step 1 arms, step 2 (with its own confirm) deletes. */
    public function armDeleteAll(): void
    {
        $this->confirmingDeleteAll = true;
    }

    public function deleteAllEvents(): void
    {
        if (!$this->confirmingDeleteAll) {
            return;
        }
        $this->confirmingDeleteAll = false;
        $count = CalendarEvent::query()->count();
        CalendarEvent::query()->delete();
        AuditableAction::dispatch('calendar.all_deleted', 'warning', description: "Todos os eventos do calendário excluídos ({$count})");
        $this->flash("{$count} evento(s) excluído(s).");
        $this->resetEvent();
        $this->showEventForm = false;
    }

    public function resetEvent(): void
    {
        $this->editingEventId = null;
        $this->event = ['title' => '', 'description' => '', 'date_start' => '', 'date_end' => '', 'category' => 'other', 'active' => true];
        $this->resetValidation();
    }

    private function flash(string $message): void
    {
        session()->now('flash', ['message' => $message, 'type' => 'success']);
    }
}
