<?php
declare(strict_types=1);
namespace App\Controllers;

use App\Core\View;
use App\Models\ContentModel;
use App\Models\NivelamentoModel;

final class NivelamentoController
{
    public function index(): void
    {
        $content = (new ContentModel())->getAll();
        $model   = new NivelamentoModel();
        $courses = $model->allActive();

        View::render('public.nivelamento', [
            'site'        => $content['site'],
            'courses'     => $courses,
            'nivelamento' => $content['nivelamento'] ?? [],
        ]);
    }
}
