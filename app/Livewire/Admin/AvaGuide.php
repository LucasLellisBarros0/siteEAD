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
 * "Como Acessar o AVA" (/ava-guide). Port of the legacy section inside
 * admin/content.php: page on/off, title, subtitle and numbered steps, each
 * with an optional image/GIF (site image "ava_step_img_{img_key}" — img_key
 * is stable, so adding/removing steps never swaps images between them) and
 * an optional button (shown only with text AND link).
 */
#[Layout('components.layouts.admin', ['title' => 'Como Acessar o AVA'])]
class AvaGuide extends Component
{
    use WithFileUploads;

    public bool $enabled = true;
    public string $title = '';
    public string $subtitle = '';
    public array $steps = [];

    /** Pending uploads keyed by step img_key. */
    public array $stepImages = [];

    /** img_keys of steps removed since the last save — their images are deleted on save. */
    public array $removedKeys = [];

    public function mount(SiteContentRepositoryInterface $content): void
    {
        $guide = (array) $content->get('ava_guide', []);
        $this->enabled = (bool) ($guide['enabled'] ?? true);
        $this->title = (string) ($guide['title'] ?? 'Como Acessar o AVA');
        $this->subtitle = (string) ($guide['subtitle'] ?? '');
        $this->steps = array_values(array_map(fn ($step, $i) => [
            'img_key' => (string) ($step['img_key'] ?? $i),
            'title' => (string) ($step['title'] ?? ''),
            'description' => (string) ($step['description'] ?? ''),
            'cta_label' => (string) ($step['cta_label'] ?? ''),
            'cta_url' => (string) ($step['cta_url'] ?? ''),
            'icon' => (string) ($step['icon'] ?? ''),
        ], (array) ($guide['steps'] ?? []), array_keys((array) ($guide['steps'] ?? []))));
    }

    public function render()
    {
        return view('livewire.admin.ava-guide', [
            'imageUrls' => collect($this->steps)->mapWithKeys(fn ($s) => [$s['img_key'] => NamedImage::url('ava_step_img_' . $s['img_key'])])->all(),
        ]);
    }

    public function addStep(): void
    {
        $keys = array_map(fn ($s) => (int) $s['img_key'], $this->steps);
        $this->steps[] = [
            'img_key' => (string) ($keys === [] ? 0 : max($keys) + 1),
            'title' => '', 'description' => '', 'cta_label' => '', 'cta_url' => '', 'icon' => '',
        ];
    }

    public function removeStep(int $index): void
    {
        if (!isset($this->steps[$index])) {
            return;
        }
        $this->removedKeys[] = $this->steps[$index]['img_key'];
        unset($this->steps[$index]);
        $this->steps = array_values($this->steps);
    }

    public function moveStep(int $index, int $direction): void
    {
        $target = $index + ($direction < 0 ? -1 : 1);
        if (isset($this->steps[$index], $this->steps[$target])) {
            [$this->steps[$index], $this->steps[$target]] = [$this->steps[$target], $this->steps[$index]];
        }
    }

    public function updatedStepImages($file, string $imgKey): void
    {
        $this->validateOnly("stepImages.{$imgKey}", [
            "stepImages.{$imgKey}" => 'image|mimes:jpg,jpeg,png,webp,gif|max:8192',
        ], [], ["stepImages.{$imgKey}" => 'imagem do passo']);

        abort_unless(collect($this->steps)->contains('img_key', $imgKey), 400);
        app(SiteImageUploader::class)->store('ava_step_img_' . preg_replace('/[^a-z0-9]/', '', $imgKey), $file);
        unset($this->stepImages[$imgKey]);
    }

    public function removeImage(string $imgKey): void
    {
        app(SiteImageUploader::class)->delete('ava_step_img_' . preg_replace('/[^a-z0-9]/', '', $imgKey));
    }

    public function save(): void
    {
        $this->validate([
            'title' => 'required|string|max:255',
            'subtitle' => 'nullable|string|max:500',
            'steps.*.title' => 'required|string|max:255',
            'steps.*.description' => 'nullable|string|max:2000',
            'steps.*.cta_url' => 'nullable|string|max:2000',
        ], [], ['title' => 'título', 'steps.*.title' => 'título do passo']);

        $this->persist();
        $kept = array_column($this->steps, 'img_key');
        foreach (array_diff($this->removedKeys, $kept) as $key) {
            app(SiteImageUploader::class)->delete('ava_step_img_' . preg_replace('/[^a-z0-9]/', '', $key));
        }
        $this->removedKeys = [];
        AuditableAction::dispatch('ava_guide.updated', description: 'Guia "Como acessar o AVA" salvo');
        session()->now('flash', ['message' => 'Guia do AVA salvo.', 'type' => 'success']);
    }

    private function persist(): void
    {
        app(SiteContentRepositoryInterface::class)->set('ava_guide', [
            'enabled' => $this->enabled,
            'title' => trim($this->title),
            'subtitle' => trim($this->subtitle),
            'steps' => array_map(fn ($s) => array_map('trim', $s), $this->steps),
        ]);
    }
}
