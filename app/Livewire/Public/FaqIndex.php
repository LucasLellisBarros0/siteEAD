<?php

declare(strict_types=1);

namespace App\Livewire\Public;

use App\Models\Faq;
use App\Models\FaqCategory;
use Livewire\Attributes\Layout;
use Livewire\Component;

/**
 * Port of legacy app/Views/public/faq.php: active FAQs grouped by category
 * (category order, then sort_order), category tabs when there's more than one,
 * instant client-side search, answers keep their line breaks.
 * Unlike the legacy page, questions whose category no longer exists are shown
 * under "Outros" instead of silently disappearing.
 */
#[Layout('components.layouts.public')]
class FaqIndex extends Component
{
    public function render()
    {
        $categories = FaqCategory::query()->orderBy('sort_order')->orderBy('id')->pluck('name', 'slug');
        if (!$categories->has('other')) {
            $categories->put('other', 'Outros');
        }

        $faqs = Faq::query()->where('active', true)->orderBy('sort_order')->orderBy('id')->get();
        $grouped = $faqs->groupBy(fn ($f) => $categories->has($f->category) ? $f->category : 'other');

        return view('livewire.public.faq-index', [
            'categories' => $categories->filter(fn ($name, $slug) => $grouped->has($slug)),
            'grouped' => $grouped,
            'hasFaqs' => $faqs->isNotEmpty(),
        ])->title('Dúvidas Frequentes');
    }
}
