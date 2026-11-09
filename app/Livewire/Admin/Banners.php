<?php

declare(strict_types=1);

namespace App\Livewire\Admin;

use App\Domain\Cms\Services\HeroBannerService;
use App\Domain\Shared\Events\AuditableAction;
use Livewire\Attributes\Layout;
use Livewire\Component;

/** Port of legacy admin/banners.php — list with desktop + mobile previews. */
#[Layout('components.layouts.admin', ['title' => 'Gerenciar Banners', 'active' => 'banners'])]
class Banners extends Component
{
    public function render(HeroBannerService $banners)
    {
        $slides = $banners->all();

        return view('livewire.admin.banners', [
            'slides' => $slides,
            'stats' => [
                'Total' => count($slides),
                'Ativos' => count(array_filter($slides, fn ($s) => $s['active'])),
                'Com mobile' => count(array_filter($slides, fn ($s) => $s['image_mobile'] !== '')),
                'Com CTA secundário' => count(array_filter($slides, fn ($s) => $s['secondary_cta_label'] !== '')),
            ],
        ]);
    }

    public function toggle(HeroBannerService $banners, string $id): void
    {
        $banners->toggle($id);
        AuditableAction::dispatch('banner.toggled', description: "Banner {$id} ativado/desativado");
        $this->flash('Banners atualizados com sucesso.');
    }

    public function setOrder(HeroBannerService $banners, string $id, $order): void
    {
        $banners->setOrder($id, (int) $order);
        $this->flash('Ordem atualizada.');
    }

    public function delete(HeroBannerService $banners, string $id): void
    {
        $banners->delete($id);
        AuditableAction::dispatch('banner.deleted', 'warning', description: "Banner {$id} excluído");
        $this->flash('Banner excluído.');
    }

    private function flash(string $message): void
    {
        session()->now('flash', ['message' => $message, 'type' => 'success']);
    }
}
