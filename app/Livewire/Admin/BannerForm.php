<?php

declare(strict_types=1);

namespace App\Livewire\Admin;

use App\Domain\Cms\Services\HeroBannerService;
use App\Domain\Shared\Events\AuditableAction;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithFileUploads;

/** Port of legacy admin/upload.php + edit-banner.php (banner_form view). */
#[Layout('components.layouts.admin', ['active' => 'banners'])]
class BannerForm extends Component
{
    use WithFileUploads;

    public ?string $bannerId = null;
    public array $form = [];
    public $desktop = null;
    public $mobile = null;
    public bool $removeMobile = false;

    /** Current stored images (for preview while no new file is picked). */
    public string $currentImage = '';
    public string $currentMobile = '';

    public function mount(HeroBannerService $banners, ?string $id = null): void
    {
        $slide = HeroBannerService::normalize([]);
        if ($id !== null) {
            $slide = $banners->find($id) ?? abort(404);
            $this->bannerId = $id;
        } else {
            $slide['order'] = count($banners->all());
        }

        $this->form = collect($slide)->only(['cta_label', 'cta_url', 'secondary_cta_label', 'secondary_cta_url', 'order'])->all();
        $this->form['active'] = $slide['active'] ? '1' : '0'; // <select> values are strings
        $this->currentImage = HeroBannerService::url($slide['image']);
        $this->currentMobile = HeroBannerService::url($slide['image_mobile']);
    }

    public function render()
    {
        return view('livewire.admin.banner-form')
            ->title($this->bannerId ? 'Editar Banner' : 'Novo Banner');
    }

    public function save(HeroBannerService $banners)
    {
        $this->validate([
            'desktop' => [$this->currentImage === '' ? 'required' : 'nullable', 'image', 'mimes:jpg,jpeg,png,gif,webp', 'max:8192'],
            'mobile' => ['nullable', 'image', 'mimes:jpg,jpeg,png,gif,webp', 'max:8192'],
            'form.cta_url' => ['nullable', 'string', 'max:2000'],
            'form.secondary_cta_url' => ['nullable', 'string', 'max:2000'],
            'form.cta_label' => ['nullable', 'string', 'max:120'],
            'form.secondary_cta_label' => ['nullable', 'string', 'max:120'],
            'form.order' => ['nullable', 'integer'],
        ], [
            'desktop.required' => 'A imagem desktop é obrigatória.',
        ], ['desktop' => 'imagem desktop', 'mobile' => 'imagem mobile']);

        $slide = $banners->save(
            $this->bannerId,
            $this->form + ['remove_mobile' => $this->removeMobile],
            $this->desktop,
            $this->mobile,
        );

        AuditableAction::dispatch(
            $this->bannerId ? 'banner.updated' : 'banner.created',
            description: "Banner {$slide['id']} salvo",
        );

        session()->flash('flash', ['message' => $this->bannerId ? 'Banner atualizado com sucesso.' : 'Banner adicionado com sucesso.', 'type' => 'success']);

        return $this->redirectRoute('admin.banners.index', navigate: false);
    }
}
