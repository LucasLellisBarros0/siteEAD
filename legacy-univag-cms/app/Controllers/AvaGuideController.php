<?php
declare(strict_types=1);
namespace App\Controllers;

use App\Core\View;
use App\Models\ContentModel;

final class AvaGuideController
{
    public function index(): void
    {
        $content = (new ContentModel())->getAll();

        View::render('public.ava-guide', [
            'site'     => $content['site'],
            'guide'    => $content['ava_guide'] ?? [],
        ]);
    }
}
