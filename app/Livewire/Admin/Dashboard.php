<?php

declare(strict_types=1);

namespace App\Livewire\Admin;

use App\Domain\Cms\Services\HeroBannerService;
use App\Domain\Cms\Services\PageService;
use App\Models\AuditLog;
use App\Models\Faq;
use App\Models\Manual;
use App\Models\Meeting;
use App\Models\Modality;
use App\Models\News;
use App\Models\User;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.admin')]
class Dashboard extends Component
{
    public function render(HeroBannerService $banners, PageService $pages)
    {
        $slides = $banners->all();

        // First four = legacy dashboard (banners, banners ativos, notícias, páginas internas).
        return view('livewire.admin.dashboard', [
            'cards' => [
                ['label' => 'Total de banners', 'value' => count($slides), 'icon' => 'bi-images', 'color' => '#6366f1', 'route' => 'admin.banners.index'],
                ['label' => 'Banners ativos', 'value' => count(array_filter($slides, fn ($s) => $s['active'])), 'icon' => 'bi-eye', 'color' => '#16a34a', 'route' => 'admin.banners.index'],
                ['label' => 'Notícias', 'value' => News::count(), 'icon' => 'bi-newspaper', 'color' => '#d97706', 'route' => 'admin.news.index'],
                ['label' => 'Páginas internas', 'value' => count($pages->all()), 'icon' => 'bi-file-earmark-text', 'color' => '#0284c7', 'route' => 'admin.pages.index'],
                ['label' => 'Manuais', 'value' => Manual::count(), 'icon' => 'bi-journal-text', 'color' => '#7c3aed', 'route' => 'admin.manuals.index'],
                ['label' => 'Modalidades', 'value' => Modality::count(), 'icon' => 'bi-mortarboard', 'color' => '#db2777', 'route' => 'admin.modalities.index'],
                ['label' => 'FAQs', 'value' => Faq::count(), 'icon' => 'bi-question-circle', 'color' => '#0d9488', 'route' => 'admin.faq.index'],
                ['label' => 'Reuniões Zoom', 'value' => Meeting::count(), 'icon' => 'bi-camera-video', 'color' => '#2563eb', 'route' => 'admin.zoom.meetings'],
                ['label' => 'Usuários', 'value' => User::count(), 'icon' => 'bi-people', 'color' => '#475569', 'route' => 'admin.users.index', 'can' => 'manage-users'],
            ],
            'recentActivity' => AuditLog::query()->latest('created_at')->limit(15)->get(),
        ]);
    }
}
