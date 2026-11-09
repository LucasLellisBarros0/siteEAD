<?php
declare(strict_types=1);
namespace App\Controllers;

use App\Core\View;
use App\Models\ContentModel;
use App\Models\CalendarModel;
use App\Models\SiteImageModel;

final class CalendarController
{
    public function index(): void
    {
        $content       = (new ContentModel())->getAll();
        $calendarModel = new CalendarModel();
        $siteImg       = new SiteImageModel();

        $events    = $calendarModel->active();
        $upcoming  = $calendarModel->upcoming(60);
        $grouped   = $calendarModel->groupedByMonth($events);
        $hasPdf    = $siteImg->exists('calendar_pdf');

        View::render('public.calendar', [
            'site'          => $content['site'],
            'events'        => $events,
            'upcoming'      => $upcoming,
            'grouped'       => $grouped,
            'hasPdf'        => $hasPdf,
            'categories'    => $calendarModel->getCategories(),
            'filterCat'     => $_GET['cat'] ?? '',
        ]);
    }
}
