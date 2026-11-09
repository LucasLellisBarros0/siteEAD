<?php

declare(strict_types=1);

namespace App\Livewire\Public;

use App\Models\News;
use Livewire\Attributes\Layout;
use Livewire\Component;

/**
 * Full news page for items without an external link. The legacy admin already
 * collected content_html ("página completa") but the site never showed it.
 */
#[Layout('components.layouts.public')]
class NewsShow extends Component
{
    public News $news;

    public function mount(News $news): void
    {
        abort_unless($news->active, 404);
        $this->news = $news;
    }

    public function render()
    {
        return view('livewire.public.news-show')->title($this->news->title);
    }
}
