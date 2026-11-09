<?php

declare(strict_types=1);

namespace App\Livewire\Public;

use App\Domain\Cms\Repositories\SiteContentRepositoryInterface;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.public')]
class AvaGuideIndex extends Component
{
    public function render(SiteContentRepositoryInterface $siteContent)
    {
        $guide = $siteContent->get('ava_guide', []);
        abort_unless($guide['enabled'] ?? true, 404);

        return view('livewire.public.ava-guide-index', ['guide' => $guide]);
    }
}
