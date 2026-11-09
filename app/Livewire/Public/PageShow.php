<?php

declare(strict_types=1);

namespace App\Livewire\Public;

use App\Domain\Cms\Services\PageService;
use Livewire\Attributes\Layout;
use Livewire\Component;

/** Generic CMS page (content.pages.{slug}) — replaces legacy page.php?slug=... */
#[Layout('components.layouts.public')]
class PageShow extends Component
{
    public string $slug;

    public function mount(string $slug): void
    {
        $this->slug = $slug;
    }

    public function render(PageService $pages)
    {
        $page = $pages->find($this->slug);
        abort_unless($page, 404);

        return view('livewire.public.page-show', ['page' => $page])
            ->title($page['title'])
            ->layoutData([
                'showNav' => $page['show_nav'],
                'showFooter' => $page['show_footer'],
                'bgColor' => $page['bg_color'],
            ]);
    }
}
