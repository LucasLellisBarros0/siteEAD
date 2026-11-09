<?php

declare(strict_types=1);

namespace App\Livewire\Admin;

use App\Domain\Cms\Repositories\SiteContentRepositoryInterface;
use App\Domain\Cms\Services\SiteImageUploader;
use App\Domain\Cms\Support\NamedImage;
use App\Domain\Shared\Events\AuditableAction;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithFileUploads;

/**
 * Port of legacy admin/sobre.php: title/subtitle/rich content of /sobre,
 * the fullscreen hero background (site image "sobre_hero", min 1920×1080)
 * and up to 10 side-panel slides ("sobre_slide_N", free slots reused).
 */
#[Layout('components.layouts.admin', ['title' => 'Página Sobre'])]
class Sobre extends Component
{
    use WithFileUploads;

    public const MAX_SLIDES = 10;
    private const SLIDE_PREFIX = 'sobre_slide_';

    public string $title = '';
    public string $subtitle = '';
    public string $content_html = '';

    public $hero = null;
    public $slide = null;

    public function mount(SiteContentRepositoryInterface $content): void
    {
        $sobre = (array) $content->get('sobre', []);
        $this->title = (string) ($sobre['title'] ?? '');
        $this->subtitle = (string) ($sobre['subtitle'] ?? '');
        $this->content_html = (string) ($sobre['content_html'] ?? '');
    }

    public function render(SiteImageUploader $images)
    {
        return view('livewire.admin.sobre', [
            'heroUrl' => NamedImage::url('sobre_hero'),
            'slides' => collect($images->keysWithPrefix(self::SLIDE_PREFIX))
                ->mapWithKeys(fn ($key) => [$key => NamedImage::url($key)])->all(),
        ]);
    }

    public function saveText(SiteContentRepositoryInterface $content): void
    {
        $this->validate([
            'title' => 'required|string|max:255',
            'subtitle' => 'nullable|string|max:500',
        ], [], ['title' => 'título', 'subtitle' => 'subtítulo']);

        $content->set('sobre', array_merge((array) $content->get('sobre', []), [
            'title' => trim($this->title),
            'subtitle' => trim($this->subtitle),
            'content_html' => $this->content_html,
        ]));

        AuditableAction::dispatch('sobre.updated', description: 'Conteúdo da página Sobre salvo');
        $this->flash('Conteúdo salvo.');
    }

    public function updatedHero(SiteImageUploader $images): void
    {
        $this->validate(['hero' => 'image|mimes:jpg,jpeg,png,webp,gif|max:8192'], [
            'hero.mimes' => 'Formato inválido. Use JPG, PNG ou WebP.',
        ], ['hero' => 'imagem de fundo']);

        $images->store('sobre_hero', $this->hero);
        $this->hero = null;
        $this->flash('Imagem de fundo atualizada.');
    }

    public function removeHero(SiteImageUploader $images): void
    {
        $images->delete('sobre_hero');
        $this->flash('Imagem removida.');
    }

    public function updatedSlide(SiteImageUploader $images): void
    {
        $this->validate(['slide' => 'image|mimes:jpg,jpeg,png,webp,gif|max:8192'], [], ['slide' => 'slide']);

        $existing = $images->keysWithPrefix(self::SLIDE_PREFIX);
        $n = 1;
        while (in_array(self::SLIDE_PREFIX . $n, $existing, true)) {
            $n++;
        }
        if ($n > self::MAX_SLIDES) {
            $this->slide = null;
            $this->addError('slide', 'Máximo de ' . self::MAX_SLIDES . ' slides atingido.');

            return;
        }

        $images->store(self::SLIDE_PREFIX . $n, $this->slide);
        $this->slide = null;
        $this->flash('Slide adicionado.');
    }

    public function deleteSlide(SiteImageUploader $images, string $key): void
    {
        abort_unless((bool) preg_match('/^sobre_slide_\d+$/', $key), 400, 'Chave inválida.');
        $images->delete($key);
        $this->flash('Slide removido.');
    }

    private function flash(string $message): void
    {
        session()->now('flash', ['message' => $message, 'type' => 'success']);
    }
}
