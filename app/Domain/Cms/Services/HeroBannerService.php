<?php

declare(strict_types=1);

namespace App\Domain\Cms\Services;

use App\Domain\Cms\Repositories\SiteContentRepositoryInterface;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Hero banners (content JSON `hero.slides`). Port of the legacy
 * AdminController::banners()/uploadBanner()/editBanner() rules:
 *
 *  - Each banner is an image-only "arte" in TWO formats: desktop (shown on
 *    screens > 768px, recommended 1920×600) and mobile (≤ 768px, recommended
 *    1080×1350). Mobile is optional — without it the desktop art is used on
 *    every device.
 *  - Desktop image is mandatory.
 *  - Up to two buttons; each one only renders when BOTH text and link are set.
 *  - Ordered by the numeric `order` field; inactive banners stay listed but
 *    don't render on the site.
 */
final class HeroBannerService
{
    public const UPLOAD_DIR = 'slides';

    public function __construct(private readonly SiteContentRepositoryInterface $content)
    {
    }

    /** @return list<array<string, mixed>> sorted by order */
    public function all(): array
    {
        $slides = array_map([self::class, 'normalize'], $this->content->get('hero.slides', []));
        usort($slides, fn ($a, $b) => $a['order'] <=> $b['order']);

        return $slides;
    }

    public function find(string $id): ?array
    {
        foreach ($this->all() as $slide) {
            if ($slide['id'] === $id) {
                return $slide;
            }
        }

        return null;
    }

    /**
     * Creates (id null) or updates a banner. New uploads replace the stored
     * images; the previous file is deleted when it lives on our public disk.
     */
    public function save(?string $id, array $data, ?UploadedFile $desktop = null, ?UploadedFile $mobile = null): array
    {
        $existing = $id ? $this->find($id) : null;
        if ($id && !$existing) {
            throw new RuntimeException('Banner não encontrado.');
        }

        $slide = self::normalize(array_merge($existing ?? [], $data, ['id' => $existing['id'] ?? Str::lower(Str::random(12))]));
        $slide['image'] = $existing['image'] ?? '';
        $slide['image_mobile'] = $existing['image_mobile'] ?? '';

        if ($desktop) {
            $this->deleteStoredFile($slide['image']);
            $slide['image'] = Storage::url($desktop->store(self::UPLOAD_DIR, 'public'));
        }
        if ($mobile) {
            $this->deleteStoredFile($slide['image_mobile']);
            $slide['image_mobile'] = Storage::url($mobile->store(self::UPLOAD_DIR, 'public'));
        } elseif (!empty($data['remove_mobile'])) {
            $this->deleteStoredFile($slide['image_mobile']);
            $slide['image_mobile'] = '';
        }

        if ($slide['image'] === '') {
            throw new RuntimeException('A imagem desktop é obrigatória.');
        }

        $this->write(fn (array $slides) => $existing
            ? array_map(fn ($s) => $s['id'] === $slide['id'] ? $slide : $s, $slides)
            : [...$slides, $slide]);

        return $slide;
    }

    public function toggle(string $id): void
    {
        $this->write(fn (array $slides) => array_map(
            fn ($s) => $s['id'] === $id ? ['active' => !$s['active']] + $s : $s,
            $slides,
        ));
    }

    public function setOrder(string $id, int $order): void
    {
        $this->write(fn (array $slides) => array_map(
            fn ($s) => $s['id'] === $id ? ['order' => $order] + $s : $s,
            $slides,
        ));
    }

    public function delete(string $id): void
    {
        $slide = $this->find($id);
        if (!$slide) {
            return;
        }
        $this->deleteStoredFile($slide['image']);
        $this->deleteStoredFile($slide['image_mobile']);
        $this->write(fn (array $slides) => array_values(array_filter($slides, fn ($s) => $s['id'] !== $id)));
    }

    /** Browser-usable URL for a stored image path (legacy rows may hold "media/slides/x.jpg"). */
    public static function url(?string $path): string
    {
        $path = trim((string) $path);
        if ($path === '' || preg_match('#^(https?:)?//#i', $path) || str_starts_with($path, '/') || str_starts_with($path, 'data:')) {
            return $path;
        }

        return '/' . $path;
    }

    public static function normalize(array $slide): array
    {
        return [
            'id' => (string) ($slide['id'] ?? Str::lower(Str::random(12))),
            'image' => trim((string) ($slide['image'] ?? '')),
            'image_mobile' => trim((string) ($slide['image_mobile'] ?? '')),
            'cta_label' => trim((string) ($slide['cta_label'] ?? '')),
            'cta_url' => trim((string) ($slide['cta_url'] ?? '')),
            'secondary_cta_label' => trim((string) ($slide['secondary_cta_label'] ?? '')),
            'secondary_cta_url' => trim((string) ($slide['secondary_cta_url'] ?? '')),
            'active' => (bool) ($slide['active'] ?? true),
            'order' => (int) ($slide['order'] ?? 0),
        ];
    }

    private function write(callable $transform): void
    {
        $slides = array_map([self::class, 'normalize'], $this->content->get('hero.slides', []));
        $this->content->set('hero.slides', array_values($transform($slides)));
    }

    private function deleteStoredFile(string $url): void
    {
        $prefix = Storage::url(self::UPLOAD_DIR . '/');
        if ($url !== '' && str_starts_with($url, $prefix)) {
            Storage::disk('public')->delete(self::UPLOAD_DIR . '/' . substr($url, strlen($prefix)));
        }
    }
}
