<?php

declare(strict_types=1);

namespace App\Livewire\Public;

use App\Domain\Cms\Repositories\SiteContentRepositoryInterface;
use App\Domain\Cms\Services\SiteImageUploader;
use App\Domain\Cms\Support\NamedImage;
use Livewire\Attributes\Layout;
use Livewire\Component;

/** Port of legacy app/Views/public/sobre.php: fullscreen hero + sticky split with slideshow. */
#[Layout('components.layouts.public')]
class SobreIndex extends Component
{
    public function render(SiteContentRepositoryInterface $siteContent, SiteImageUploader $images)
    {
        $sobre = (array) $siteContent->get('sobre', []);

        return view('livewire.public.sobre-index', [
            'sobre' => $sobre,
            'siteName' => (string) $siteContent->get('site.site_name', 'UNIVAG EAD'),
            'heroUrl' => NamedImage::url('sobre_hero'),
            'slideUrls' => array_values(array_filter(array_map(
                fn ($key) => NamedImage::url($key),
                $images->keysWithPrefix('sobre_slide_'),
            ))),
        ])->title($sobre['title'] ?? 'Sobre')
            ->layoutData(['bodyClass' => 'sobre-page', 'headerClass' => 'sobre-header', 'headerId' => 'sobre-header']);
    }
}
