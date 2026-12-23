<?php

declare(strict_types=1);

namespace App\Livewire\Admin;

use App\Domain\Cms\Services\PageService;
use App\Domain\Shared\Events\AuditableAction;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;

/** Port of legacy admin/pages.php — see PageService for the rules. */
#[Layout('components.layouts.admin', ['title' => 'Páginas'])]
class Pages extends Component
{
    /** Slug being edited (null = new page). Kept in the URL like the legacy ?edit=slug. */
    #[Url(as: 'edit')]
    public ?string $editing = null;

    public array $form = [];
    public string $slug = '';
    public bool $slugTouched = false;

    /** The editor is collapsed by default — revealed by the <x-admin.fab-add> button
     *  (or automatically when the URL already points at a page, e.g. a bookmarked ?edit=). */
    public bool $showForm = false;

    /** Bumped on every load so the rich editor re-initializes with the new content. */
    public int $editorKey = 0;

    public function mount(PageService $pages): void
    {
        // A bookmarked/shared ?edit=slug link should open the editor right away.
        $this->showForm = $this->editing !== null;
        $this->load($pages, $this->editing);
    }

    public function render(PageService $pages)
    {
        return view('livewire.admin.pages', ['pages' => $pages->all()]);
    }

    public function create(PageService $pages): void
    {
        $this->load($pages, null);
        $this->showForm = true;
    }

    public function edit(PageService $pages, string $slug): void
    {
        $this->load($pages, $slug);
        $this->showForm = true;
    }

    /** Hides the editor again without discarding anything already saved. */
    public function closeForm(): void
    {
        $this->showForm = false;
    }

    /** New pages: slug follows the title until the admin edits the slug by hand. */
    public function updatedFormTitle(string $title): void
    {
        if ($this->editing === null && !$this->slugTouched) {
            $this->slug = PageService::slugify($title);
        }
    }

    public function updatedSlug(): void
    {
        $this->slugTouched = true;
    }

    public function save(PageService $pages): void
    {
        $this->slug = PageService::slugify($this->slug);
        $this->validate([
            'form.title' => 'required|string|max:255',
            'slug' => ['required', 'regex:/^[a-z0-9-]+$/', 'max:120'],
            'form.bg_color' => ['nullable', 'regex:/^#[0-9a-fA-F]{6}$/'],
        ], [
            'slug.regex' => 'Use somente letras minúsculas, números e -.',
        ], ['form.title' => 'título', 'form.bg_color' => 'cor de fundo']);

        try {
            $slug = $pages->save($this->editing, $this->slug, $this->form);
        } catch (\RuntimeException $e) {
            $this->addError('slug', $e->getMessage());

            return;
        }

        AuditableAction::dispatch('page.saved', description: "Página '{$slug}' salva");
        $wasNew = $this->editing === null;
        $this->editing = $slug;
        session()->now('flash', ['message' => 'Página salva. URL: ' . route('page.show', $slug), 'type' => 'success']);
        if ($wasNew) {
            $this->slugTouched = true;
        }
    }

    public function delete(PageService $pages, string $slug): void
    {
        $pages->delete($slug);
        AuditableAction::dispatch('page.deleted', 'warning', description: "Página '{$slug}' excluída");
        session()->now('flash', ['message' => 'Página excluída.', 'type' => 'success']);
        if ($this->editing === $slug) {
            $this->load($pages, null);
            $this->showForm = false;
        }
    }

    private function load(PageService $pages, ?string $slug): void
    {
        $page = $slug !== null ? $pages->find($slug) : null;
        $this->editing = $page ? $slug : null;
        $this->slug = $page ? $slug : '';
        $this->slugTouched = $page !== null;
        $this->form = PageService::normalize($page ?? []);

        // Old-format pages (intro + blocks, no rich content): convert to HTML so the
        // editor shows them — saving stores content_html and drops the old fields, as the legacy did.
        if ($this->form['content_html'] === '' && ($this->form['intro'] !== '' || $this->form['blocks'] !== [])) {
            $html = '<h1>' . e($this->form['title']) . '</h1>';
            $html .= $this->form['intro'] !== '' ? '<p>' . e($this->form['intro']) . '</p>' : '';
            foreach ($this->form['blocks'] as $block) {
                $html .= '<h2>' . e($block['title'] ?? '') . '</h2><p>' . nl2br(e($block['content'] ?? '')) . '</p>';
            }
            $this->form['content_html'] = $html;
        }
        unset($this->form['intro'], $this->form['blocks']);
        $this->editorKey++;
        $this->resetValidation();
    }
}
