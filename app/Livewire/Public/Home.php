<?php

declare(strict_types=1);

namespace App\Livewire\Public;

use App\Domain\Cms\Repositories\SiteContentRepositoryInterface;
use App\Models\Modality;
use App\Models\News;
use Livewire\Attributes\Layout;
use Livewire\Component;

/** Direct port of the legacy app/Views/public/home.php. */
#[Layout('components.layouts.public')]
class Home extends Component
{
    public function render(SiteContentRepositoryInterface $siteContent)
    {
        $content = $siteContent->all();

        return view('livewire.public.home', [
            'content' => $content,
            'heroSlides' => collect($content['hero']['slides'] ?? [])
                ->filter(fn ($slide) => $slide['active'] ?? true)
                ->sortBy('order')
                ->values(),
            'modalities' => Modality::query()->where('active', true)->orderBy('sort_order')->get(),
            // One featured item (the admin keeps it unique) + every other active item, no limit:
            // above 4 the home shows them in a carousel.
            'newsFeatured' => News::query()->publicOrder()->where('featured', true)->first(),
            'newsRegular' => News::query()->publicOrder()->where('featured', false)->get(),
        ]);
    }
}
