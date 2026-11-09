<?php
declare(strict_types=1);
namespace App\Controllers;

use App\Core\View;
use App\Models\ContentModel;
use App\Models\FaqModel;

final class FaqController
{
    public function index(): void
    {
        $content  = (new ContentModel())->getAll();
        $faqModel = new FaqModel();
        $faqs     = $faqModel->active();

        // Group by category
        $grouped = [];
        foreach ($faqs as $faq) {
            $grouped[$faq['category']][] = $faq;
        }

        View::render('public.faq', [
            'site'       => $content['site'],
            'faqs'       => $faqs,
            'grouped'    => $grouped,
            'categories' => $faqModel->getCategories(),
        ]);
    }
}
