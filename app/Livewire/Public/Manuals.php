<?php

declare(strict_types=1);

namespace App\Livewire\Public;

use App\Models\ManualCategory;
use App\Models\ManualPageConfig;
use Livewire\Attributes\Layout;
use Livewire\Component;

/** Replaces legacy app/Views/public/manuals.php + manuais/index.php. */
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

        return view('livewire.public.manuals', [
            'categories' => ManualCategory::with(['manuals' => fn ($q) => $q->orderBy('sort_order'), 'videos' => fn ($q) => $q->orderBy('sort_order')])
                ->orderBy('sort_order')->get(),
            'pageTitle' => $pageConfig->get('title', 'Manuais e Tutoriais'),
            'pageIntro' => $pageConfig->get('intro', ''),
        ]);
    }
}
