<?php

declare(strict_types=1);

namespace App\Livewire\Public;

use App\Models\ManualCategory;
use App\Models\ManualPageConfig;
use Livewire\Attributes\Layout;
use Livewire\Component;

/** Direct port of the legacy app/Views/public/manuals.php (+ manuais/index.php, same view). */
#[Layout('components.layouts.public')]
class Manuals extends Component
{
    public string $activeCategory = '';

    public function mount(): void
    {
        $this->activeCategory = (string) (ManualCategory::query()->orderBy('sort_order')->value('category_key') ?? '');
    }

    public function selectCategory(string $key): void
    {
        $this->activeCategory = $key;
    }

    public function render()
    {
        $pageConfig = ManualPageConfig::query()->pluck('config_value', 'config_key');
        $categories = ManualCategory::with(['manuals', 'videos'])->orderBy('sort_order')->get();

        return view('livewire.public.manuals', [
            'categories' => $categories,
            'activeCategoryModel' => $categories->firstWhere('category_key', $this->activeCategory),
            'pageTitle' => $pageConfig->get('title') ?: 'Manuais e Tutoriais',
            'pageIntro' => $pageConfig->get('intro', ''),
        ])->layoutData(['bodyClass' => 'manuals-page']);
    }
}
