<?php
declare(strict_types=1);
namespace App\Controllers;

use App\Core\View;
use App\Models\ContentModel;
use App\Models\SiteImageModel;

final class SobreController
{
    public function index(): void
    {
        $content = (new ContentModel())->getAll();
        $siteImg = new SiteImageModel();

        View::render('public.sobre', [
            'site'      => $content['site'],
            'sobre'     => $content['sobre'] ?? [],
            'hasHero'   => $siteImg->exists('sobre_hero'),
            'slideKeys' => $siteImg->listByPrefix('sobre_slide_'),
        ]);
    }
}
