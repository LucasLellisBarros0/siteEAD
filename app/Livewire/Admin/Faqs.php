<?php

declare(strict_types=1);

namespace App\Livewire\Admin;

use App\Domain\Shared\Events\AuditableAction;
use App\Models\Faq;
use App\Models\FaqCategory;
use Livewire\Attributes\Layout;
use Livewire\Component;

/**
 * Port of legacy admin/faq.php: FAQ categories (slug "faq_{id}", see
 * FaqCategory) and questions — listed by category, then order, with an answer
 * excerpt, quick on/off toggle; new questions default to active and to the
 * end of the list.
 */
#[Layout('components.layouts.admin', ['title' => 'Perguntas Frequentes'])]
class Faqs extends Component
{
    public ?int $editingCategoryId = null;
    public string $categoryName = '';

    public ?int $editingId = null;
    public array $faq = [];

    public function mount(): void
    {
        $this->resetFaq();
    }

    public function render()
    {
        $categories = FaqCategory::query()->orderBy('sort_order')->orderBy('id')->get();
        $order = $categories->pluck('slug')->flip();
        $faqs = Faq::query()->orderBy('sort_order')->orderBy('id')->get()
            ->sortBy(fn ($f) => [$order[$f->category] ?? PHP_INT_MAX, $f->sort_order, $f->id])->values();

        return view('livewire.admin.faqs', [
            'categories' => $categories,
            'names' => $categories->pluck('name', 'slug'),
            'counts' => $faqs->countBy('category'),
            'faqs' => $faqs,
        ]);
    }

    // ── Categories ───────────────────────────────────────────────────────

    public function editCategory(int $id): void
    {
        $this->editingCategoryId = $id;
        $this->categoryName = FaqCategory::findOrFail($id)->name;
    }

    public function saveCategory(): void
    {
        $this->validate(['categoryName' => 'required|string|max:100'], [], ['categoryName' => 'nome da categoria']);

        if ($this->editingCategoryId) {
            FaqCategory::findOrFail($this->editingCategoryId)->update(['name' => trim($this->categoryName)]);
        } else {
            FaqCategory::create(['name' => trim($this->categoryName), 'sort_order' => (int) FaqCategory::max('sort_order') + 1]);
        }

        AuditableAction::dispatch('faq.category_saved', description: "Categoria de FAQ '{$this->categoryName}' salva");
        $this->flash('Categoria salva.');
        $this->resetCategory();
    }

    public function deleteCategory(int $id): void
    {
        $category = FaqCategory::findOrFail($id);
        $category->delete();
        AuditableAction::dispatch('faq.category_deleted', 'warning', description: "Categoria de FAQ '{$category->name}' excluída");
        $this->flash('Categoria excluída. As perguntas dela passam a aparecer em "Outros".');
        $this->resetCategory();
    }

    public function resetCategory(): void
    {
        $this->editingCategoryId = null;
        $this->categoryName = '';
        $this->resetValidation('categoryName');
    }

    // ── FAQs ─────────────────────────────────────────────────────────────

    public function edit(int $id): void
    {
        $f = Faq::findOrFail($id);
        $this->editingId = $id;
        $this->faq = ['question' => $f->question, 'answer' => $f->answer, 'category' => $f->category, 'sort_order' => $f->sort_order, 'active' => $f->active];
    }

    public function save(): void
    {
        $this->validate([
            'faq.question' => 'required|string|max:500',
            'faq.answer' => 'required|string|max:10000',
            'faq.category' => 'required|string|max:50',
            'faq.sort_order' => 'nullable|integer',
        ], [], ['faq.question' => 'pergunta', 'faq.answer' => 'resposta', 'faq.category' => 'categoria']);

        $attributes = [
            'question' => trim($this->faq['question']),
            'answer' => trim($this->faq['answer']),
            'category' => $this->faq['category'],
            'sort_order' => (int) ($this->faq['sort_order'] ?: 0),
            'active' => (bool) $this->faq['active'],
        ];

        $this->editingId ? Faq::findOrFail($this->editingId)->update($attributes) : Faq::create($attributes);

        AuditableAction::dispatch('faq.saved', description: 'Pergunta salva: ' . \Illuminate\Support\Str::limit($attributes['question'], 80));
        $this->flash($this->editingId ? 'Pergunta atualizada.' : 'Pergunta adicionada.');
        $this->resetFaq();
    }

    public function toggle(int $id): void
    {
        $f = Faq::findOrFail($id);
        $f->update(['active' => !$f->active]);
    }

    public function delete(int $id): void
    {
        Faq::findOrFail($id)->delete();
        AuditableAction::dispatch('faq.deleted', 'warning', description: "Pergunta #{$id} excluída");
        $this->flash('Pergunta excluída.');
        if ($this->editingId === $id) {
            $this->resetFaq();
        }
    }

    public function resetFaq(): void
    {
        $this->editingId = null;
        $this->faq = [
            'question' => '', 'answer' => '',
            'category' => FaqCategory::query()->orderBy('sort_order')->value('slug') ?? 'other',
            'sort_order' => Faq::count(),
            'active' => true,
        ];
        $this->resetValidation();
    }

    private function flash(string $message): void
    {
        session()->now('flash', ['message' => $message, 'type' => 'success']);
    }
}
